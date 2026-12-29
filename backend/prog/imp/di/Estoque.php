<?php

namespace Fx\Prog\Imp\Di;

use Fx\Dominio\Estoque\Historico;
use Fx\Dominio\Estoque\Recalculo;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Literal;

/**
 * A entrada da D.I. no estoque (imp007Finalizar, IMP003.php:1145-1398) e o Atualizar custo (imp003AtualizarCusto,
 * IMP003.php:1405-1460).
 *
 * Diferenças: a opção desligada deixa o botão à vista, com o motivo; a entrada já leva o custo final do item, quando a CFOP atualiza custo (no Hardness ele só chegava pelo
 * Atualizar custo, na linha da nota); recusa também o item sem produto ou com produto de
 * outra empresa, a locação de outro produto, duas validades na
 * mesma locação e o cálculo pendente; a data entra antes do recálculo, para a OC deixar de contar a D.I.; o
 * Atualizar custo casa a linha pelo item, e não pelo produto, que pode se repetir, refaz só saldo e custo e recusa
 * quando nenhuma linha atualiza custo; e as medidas do item não voltam ao
 * cadastro do produto: a ficha não as edita, e a cópia velha desfaria a correção feita lá.
 */
final class Estoque
{
    public const FALHA = 'Não foi possível dar entrada no estoque. Nada foi gravado.';
    public const FALHA_CUSTO = 'Não foi possível atualizar o custo. Nada foi gravado.';

    private const PENDENTE = 'O cálculo está pendente: use Calcular.';
    /** O item que já está no histórico não entra de novo, nem repete locação e série (IMP003.php:1250). */
    private const LANCADO = "SELECT 1 FROM T001 AS ja WHERE ja.T001_T055_Id = T055_Id AND IFNULL(ja.T001_Flag_Operacao, '') != 'C' AND ja.T001_Descricao_Operacao LIKE 'IMP-%'";
    /** O item sem CFOP leva a da D.I. */
    private const CFOP = 'LEFT JOIN D006 ON D006_Id = IF(T055_D006_Id > 0, T055_D006_Id, T075_D006_Id)';
    private const DESLIGADA = 'A opção "Habilitar botão entrada estoque" está desligada nas Opções.';

    /** Os botões da ficha (content.php:84-88). @return list<array{nome: string, rotulo: string, motivo?: string}> */
    public static function comandos(Contexto $contexto, string $di): array
    {
        $estoque = array('nome' => 'estoque', 'rotulo' => 'Entrada no estoque', 'motivo' => self::usa($contexto) ? self::jaEntrou(self::di($contexto, $di)) : self::DESLIGADA);
        $custo = array('nome' => 'custo', 'rotulo' => 'Atualizar custo', 'motivo' => self::semHistorico($contexto->banco, $di));
        return array_map(static fn (array $c): array => array_filter($c, static fn (?string $v): bool => $v !== null), array($estoque, $custo));
    }

    /** @return array{ok: bool, geral?: string, confirmar?: string, chave?: string, mensagem?: string} */
    public static function entrar(Contexto $contexto, string $di, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !(new Regras())->pertence($contexto, $di)) {
            return array('ok' => false, 'geral' => Regras::SEM_DI);
        }
        if (!self::usa($contexto)) {
            return array('ok' => false, 'geral' => self::DESLIGADA);
        }
        if (!$confirmado) {
            $lido = self::conferir($contexto, $banco, $di);
            return is_string($lido) ? array('ok' => false, 'geral' => $lido) : array('ok' => false, 'confirmar' => self::pergunta($lido['di'], $lido['itens']));
        }
        // Antes da transação, senão o recálculo leria o que havia antes da espera (Recalculo::travar).
        $pedidos = self::pedidos($banco, $di);
        if ($pedidos === false || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $produtos = self::travar($banco, $di, $pedidos);
        $lido = $produtos === false ? self::FALHA : self::conferir($contexto, $banco, $di);
        $erro = is_string($lido) ? $lido : self::gravar($contexto, $banco, $di, $lido['itens'], $produtos);
        if ($erro !== null || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => $erro ?? self::FALHA);
        }
        $auditoria = Auditoria::sql('U', 'T075', $di, array('T075_Data_Estoque' => array(null, date('Y-m-d'))), 'entrada da D.I. no estoque', $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        $n = count($lido['itens']);
        return array('ok' => true, 'chave' => $di, 'mensagem' => 'Entrada no estoque feita: ' . $n . ($n === 1 ? ' item.' : ' itens.'));
    }

    /** A D.I. recalculada depois da entrada leva o custo novo ao histórico e ao cadastro. @return array{ok: bool, geral?: string, confirmar?: string, chave?: string, mensagem?: string} */
    public static function atualizarCusto(Contexto $contexto, string $di, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !(new Regras())->pertence($contexto, $di)) {
            return array('ok' => false, 'geral' => Regras::SEM_DI);
        }
        if ($confirmado && !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA_CUSTO);
        }
        $produtos = $confirmado ? self::travar($banco, $di, array()) : array();
        $erro = $produtos === false ? self::FALHA_CUSTO : self::semHistorico($banco, $di) ?? self::pendente($contexto, $banco, $di);
        if ($erro === null && !$confirmado) {
            return array('ok' => false, 'confirmar' => 'Atualizar o custo dos produtos com o custo final dos itens da D.I.?');
        }
        if ($erro === null && !Nota::rodar($banco, array(
            array("UPDATE T001 JOIN T055 ON T055_Id = T001_T055_Id SET T001_Valor_Custo_Unitario = T055_Valor_Custo_Final_Unitario WHERE T055_T075_Id = ? AND T001_Flag_Atualiza_Custo = 'S' AND IFNULL(T001_Flag_Operacao, '') != 'C'", array($di)),
            array('UPDATE T075 SET T075_Data_Atualizacao_Custo = NOW() WHERE T075_Id = ?', array($di)),
        ))) {
            $erro = self::FALHA_CUSTO;
        }
        foreach ($erro === null ? $produtos : array() as $produto) {
            // O histórico inteiro: a entrada pode estar antes das últimas linhas.
            $erro ??= Historico::reprocessarEntrada($banco, $contexto, $produto, PHP_INT_MAX);
        }
        if ($erro !== null || !$banco->confirmar()) {
            if ($confirmado) {
                $banco->desfazer();
            }
            return array('ok' => false, 'geral' => $erro ?? self::FALHA_CUSTO);
        }
        return array('ok' => true, 'chave' => $di, 'mensagem' => 'Custo dos produtos da D.I. atualizado.');
    }

    private static function usa(Contexto $contexto): bool
    {
        return $contexto->configuracao('DIUsarBotaoEntradaEstoque') === 'S';
    }

    /** A D.I. e a CFOP dela. @return array<string, mixed>|null */
    private static function di(Contexto $contexto, string $di): ?array
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_di_estoque_di' AS fx_origem, T075_Id, T075_Numero_DI, " . Regras::ESTOQUE . ' AS Estoque, D006_Codigo_CFOP, D006_Flag_Estoque'
            . ' FROM T075 LEFT JOIN D006 ON D006_Id = T075_D006_Id WHERE T075_Id = ?',
            array($di)
        );
        return is_array($linhas) ? $linhas[0] ?? null : null;
    }

    private static function jaEntrou(?array $di): ?string
    {
        return match (true) {
            $di === null => Regras::FALHA,
            (string) $di['Estoque'] !== '' => 'A D.I. já deu entrada no estoque em ' . $di['Estoque'] . '.',
            default => null,
        };
    }

    private static function semHistorico(Conexao $banco, string $di): ?string
    {
        $linhas = $banco->consultar(
            "SELECT 'fx_di_estoque_historico' AS fx_origem, COUNT(*) AS Linhas, SUM(T001_Flag_Atualiza_Custo = 'S') AS Atualizam FROM T001 JOIN T055 ON T055_Id = T001_T055_Id WHERE T055_T075_Id = ? AND IFNULL(T001_Flag_Operacao, '') != 'C'",
            array($di)
        );
        return match (true) {
            !is_array($linhas) => Regras::FALHA,
            (int) ($linhas[0]['Linhas'] ?? 0) === 0 => 'A D.I. ainda não está no histórico dos produtos.',
            // O recálculo só lê o custo das linhas marcadas; a entrada feita no Hardness vai sem a marca.
            (int) $linhas[0]['Atualizam'] === 0 => 'A entrada da D.I. no histórico não atualiza custo.',
            default => null,
        };
    }

    /** Com nota, os valores são os dela (ADR 0073). */
    private static function pendente(Contexto $contexto, Conexao $banco, string $di): ?string
    {
        $nota = Nota::jaTem($banco, $di);
        if ($nota === Nota::FALHA) {
            return Regras::FALHA;
        }
        return $nota !== null || Calculo::emDia($contexto, $di) ? null : self::PENDENTE;
    }

    /** @return array{di: array<string, mixed>, itens: non-empty-list<array<string, mixed>>}|string o que entra, ou tudo o que falta */
    private static function conferir(Contexto $contexto, Conexao $banco, string $di): array|string
    {
        $cabecalho = self::di($contexto, $di);
        $recusa = self::jaEntrou($cabecalho);
        if ($cabecalho === null || $recusa !== null) {
            return $recusa ?? self::FALHA;
        }
        $itens = $banco->consultar(
            "SELECT 'fx_di_estoque_itens' AS fx_origem, T055_Id, T055_D009_Id, T055_Codigo_Produto, T055_Descricao_Produto, T055_Quantidade, T055_T066_Id, T055A_Data_Validade, D001A_Flag_Validade,"
            . ' D001_Flag_Produto_Serie, D009_C004_Id, D009_D049_Id, T066_D004_Id, T066_D009_Id, T066_Quantidade_Estoque, T066A_Data_Validade, D006_Codigo_CFOP, D006_Flag_Atualiza_Custo,'
            . ' EXISTS (' . self::LANCADO . ') AS Lancado'
            . ' FROM T055 JOIN T075 ON T075_Id = T055_T075_Id ' . self::CFOP . ' LEFT JOIN T055A ON T055A_T055_Id = T055_Id LEFT JOIN D009 ON D009_Id = T055_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D001A ON D001A_D001_Id = D001_Id LEFT JOIN T066 ON T066_Id = T055_T066_Id LEFT JOIN T066A ON T066A_T066_Id = T066_Id WHERE T055_T075_Id = ? GROUP BY T055_Id ORDER BY T055_Id',
            array($di)
        );
        if (!is_array($itens)) {
            return self::FALHA;
        }
        if ($itens === array()) {
            return 'A D.I. não tem itens.';
        }
        $automatica = $contexto->configuracao('incluirLocacaoAutomaticaItemDiComValidade') === 'S';
        $falta = array_merge(...array_map(static fn (array $item): array => Locacao::falta($item, $contexto->empresa, automatica: $automatica), $itens));
        $pendente = self::pendente($contexto, $banco, $di);
        array_push($falta, ...($automatica ? array() : Locacao::repetidas($itens)), ...($pendente === null ? array() : array($pendente)));
        return $falta === array() ? array('di' => $cabecalho, 'itens' => $itens) : "A D.I. não pode dar entrada no estoque:\n- " . implode("\n- ", $falta);
    }

    /**
     * @param array<string, mixed> $di
     * @param non-empty-list<array<string, mixed>> $itens
     */
    private static function pergunta(array $di, array $itens): string
    {
        $semCusto = array_filter($itens, static fn (array $item): bool => (string) $item['D006_Flag_Atualiza_Custo'] !== 'S');
        $cfops = implode(', ', array_unique(array_map(static fn (array $item): string => trim((string) $item['D006_Codigo_CFOP']) ?: 'não informada', $semCusto)));
        return 'Dar entrada no estoque da D.I. ' . ($di['T075_Numero_DI'] ?: $di['T075_Id']) . ' com ' . count($itens) . (count($itens) === 1 ? ' item' : ' itens') . '? Isso só acontece uma vez.'
            // VEN003.php:8792-8796: a nota, que leva a CFOP da D.I., também credita, e o Hardness não confere a entrada já feita; a Finalização daqui confere (EstoqueDaDi).
            . ((string) $di['D006_Flag_Estoque'] === 'C' ? ' Atenção: a CFOP ' . trim((string) $di['D006_Codigo_CFOP']) . ' também credita o estoque. Finalize a nota da D.I. por aqui, que não soma de novo; no sistema antigo, a quantidade entra outra vez.' : '')
            . ($semCusto === array() ? '' : ' O custo de ' . count($semCusto) . (count($semCusto) === 1 ? ' item' : ' itens') . ' não vai ao cadastro: a CFOP (' . $cfops . ') não atualiza custo.');
    }

    /** Os pedidos em aberto dos produtos e os que esperam esta D.I. @return list<string>|false */
    private static function pedidos(Conexao $banco, string $di): array|false
    {
        $linhas = $banco->consultar("SELECT DISTINCT 'fx_di_estoque_pedidos' AS fx_origem, T006_T005_Id AS T005_Id FROM T006 WHERE T006_T075_Id = ?", array($di));
        $produtos = $banco->consultar("SELECT DISTINCT 'fx_di_estoque_produtos' AS fx_origem, T055_D009_Id FROM T055 WHERE T055_T075_Id = ? AND T055_D009_Id > 0", array($di));
        if ($linhas === false || $produtos === false) {
            return false;
        }
        $ids = array_column($linhas, 'T005_Id');
        foreach ($produtos as $p) {
            $doProduto = Recalculo::pedidosEmAberto($banco, (string) $p['T055_D009_Id']);
            if ($doProduto === false) {
                return false;
            }
            array_push($ids, ...$doProduto);
        }
        return array_values(array_unique(array_map(strval(...), $ids)));
    }

    /**
     * A D.I. põe dois cliques em fila, e os itens não mudam no meio; depois os pedidos e os produtos, na ordem do
     * Recalculo::travar. Tudo antes de qualquer leitura comum, que fixaria a foto do banco.
     *
     * @param list<string> $pedidos
     * @return list<string>|false os produtos da D.I.
     */
    private static function travar(Conexao $banco, string $di, array $pedidos): array|false
    {
        $trava = $banco->consultar('SELECT T075_Id FROM T075 WHERE T075_Id = ? FOR UPDATE', array($di));
        $itens = $trava === false ? false : $banco->consultar("SELECT 'fx_di_estoque_travas' AS fx_origem, T055_Id, T055_D009_Id FROM T055 WHERE T055_T075_Id = ? FOR UPDATE", array($di));
        if ($itens === false) {
            return false;
        }
        $produtos = array_values(array_unique(array_filter(array_map(intval(...), array_column($itens, 'T055_D009_Id')))));
        sort($produtos);
        $produtos = array_map(strval(...), $produtos);
        foreach ($produtos as $i => $produto) {
            if (!Recalculo::travar($banco, $produto, $i === 0 ? $pedidos : array())) {
                return false;
            }
        }
        return $produtos;
    }

    /**
     * @param list<array<string, mixed>> $itens
     * @param list<string> $produtos
     * @return string|null o motivo quando não gravou (quem chama desfaz)
     */
    private static function gravar(Contexto $contexto, Conexao $banco, string $di, array $itens, array $produtos): ?string
    {
        $itens = self::locar($banco, array_values(array_filter($itens, static fn (array $item): bool => (int) $item['Lancado'] === 0)));
        if ($itens === null) {
            return self::FALHA;
        }
        $passos = array(
            array("INSERT INTO T001 (T001_Descricao_Operacao, T001_Flag_Operacao, T001_Quantidade, T001_Data_Lancamento, T001_T055_Id, T001_D009_Id, T001_C004_Id, T001_D006_Id, T001_D024_Id,"
                . ' T001_D004_Id, T001_T066_Id, T001_Codigo_Produto, T001_Numero_Controle, T001_Valor_Custo_Unitario, T001_Flag_Atualiza_Custo)'
                . " SELECT CONCAT('IMP-', T055_T075_Id), IF(T055A_Flag_Credita_Estoque = 'N', 'N', 'E'), T055_Quantidade, CURDATE(), T055_Id, T055_D009_Id, T075_C004_Id, D006_Id, T075_D024_Id,"
                . " T066_D004_Id, T066_Id, T055_Codigo_Produto, '', T055_Valor_Custo_Final_Unitario,"
                // O item que não credita o estoque não pesa no custo médio.
                . " IF(D006_Flag_Atualiza_Custo = 'S' AND T055_Valor_Custo_Final_Unitario > 0 AND IFNULL(T055A_Flag_Credita_Estoque, '') != 'N', 'S', 'N')"
                . ' FROM T055 JOIN T075 ON T075_Id = T055_T075_Id JOIN T066 ON T066_Id = T055_T066_Id LEFT JOIN T055A ON T055A_T055_Id = T055_Id'
                . ' ' . self::CFOP . ' WHERE T055_T075_Id = ? AND NOT EXISTS (' . self::LANCADO . ') ORDER BY T055_Id', array($di)),
            // O pedido que esperava a D.I. passa a disputar o estoque, na reserva do recálculo.
            array('UPDATE T006 SET T006_T075_Id = 0 WHERE T006_T075_Id = ? AND T006_D009_Id IN (SELECT T055_D009_Id FROM T055 WHERE T055_T075_Id = ?)', array($di, $di)),
            array('UPDATE T075 SET T075_Data_Estoque = CURDATE(), T075_C007_Id_Finalizou_Estoque = ? WHERE T075_Id = ?', array((string) $contexto->usuario, $di)),
        );
        foreach ($itens as $item) {
            if (!Locacao::semData($item['T055A_Data_Validade'])) {
                array_push($passos, ...Locacao::gravarValidade((string) $item['T055_T066_Id'], (string) $item['T055A_Data_Validade']));
            }
            if ((string) $item['D001_Flag_Produto_Serie'] === 'S' && (int) $item['T055_Quantidade'] > 0) {
                $serie = '(' . Literal::texto((string) $item['D009_D049_Id']) . ', ' . Literal::texto((string) $item['T055_Id']) . ')';
                $passos[] = array('INSERT INTO D144 (D144_D049_Id, D144_T055_Id) VALUES ' . implode(', ', array_fill(0, (int) $item['T055_Quantidade'], $serie)), array());
            }
        }
        if (!Nota::rodar($banco, $passos)) {
            return self::FALHA;
        }
        foreach ($produtos as $produto) {
            $erro = Recalculo::produto($banco, $contexto, $produto);
            if ($erro !== null) {
                return $erro;
            }
        }
        return null;
    }

    /**
     * Com incluirLocacaoAutomaticaItemDiComValidade, o item de validade diferente da que está na locação ganha uma nova
     * no mesmo local (IMP003.php:1254-1260). Sem a opção, a conferência já recusou.
     *
     * @param list<array<string, mixed>> $itens
     * @return list<array<string, mixed>>|null
     */
    private static function locar(Conexao $banco, array $itens): ?array
    {
        $nela = $novas = array();
        foreach ($itens as $i => $item) {
            $data = (string) $item['T055A_Data_Validade'];
            $locacao = (string) $item['T055_T066_Id'];
            if (Locacao::semData($data)) {
                continue;
            }
            $nela[$locacao] ??= (float) $item['T066_Quantidade_Estoque'] > 0 ? (string) $item['T066A_Data_Validade'] : $data;
            if ($nela[$locacao] === $data) {
                continue;
            }
            $novas[$locacao][$data] ??= $banco->executar('INSERT INTO T066 (T066_D009_Id, T066_D004_Id) VALUES (?, ?)', array((string) $item['T055_D009_Id'], (string) $item['T066_D004_Id']));
            $nova = $novas[$locacao][$data];
            if ($nova === false || $banco->executar('UPDATE T055 SET T055_T066_Id = ? WHERE T055_Id = ?', array($nova, (string) $item['T055_Id'])) === false) {
                return null;
            }
            $itens[$i]['T055_T066_Id'] = $nova;
        }
        return $itens;
    }
}
