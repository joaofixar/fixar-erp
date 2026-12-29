<?php

namespace Fx\Prog\Imp\Di;

use Closure;
use DomainException;
use Fx\Dominio\Comex\Duimp;
use Fx\Dominio\Comex\PortalUnico;
use Fx\Dominio\Comex\ProdutoDaImportacao;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Imp\Diprodutos\Itens;
use Fx\Prog\Imp\Diprodutos\Regras as DoItem;

/**
 * A consulta da DUIMP pelo número da D.I. (IMP006.php), em três etapas: o cabeçalho, os itens um a um e a gravação. O que
 * já veio fica guardado no servidor, sem o acesso nem o token; a consulta que para continua dali, também no clique de
 * outra pessoa.
 *
 * Diferenças: grava tudo de uma vez no fim (o Hardness gravava os itens de cinco em cinco, e a falha deixava a D.I. pela
 * metade); recusa a D.I. com nota ou no estoque; o item cujo produto o catálogo não diz mantém o que foi associado à
 * mão, enquanto a mercadoria for a mesma; avisa dos itens que não estão na DUIMP.
 */
final class ConsultarDuimp
{
    public const FALHA = 'Não foi possível gravar a DUIMP. Nada foi gravado; consulte de novo para tentar outra vez.';
    public const SEM_NUMERO = 'Preencha e grave o número da DUIMP na ficha.';
    public const SEM_ITENS = 'A DUIMP não tem itens.';
    public const MUDOU = 'O número da ficha mudou durante a consulta. Consulte de novo.';
    public const SEM_VERSAO = 'O Portal Único não disse a versão vigente da DUIMP.';

    /** Segundos buscando itens antes de perguntar se continua: abaixo do limite do servidor (php.prod.ini, nginx.conf). */
    private const PRAZO = 60;
    /** T168_Tipo_Despesa => a descrição e o T168_Tipo da despesa que a D.I. ainda não tem (IMP006.php:1175-1191). */
    private const DESPESAS = array(3 => array('Seguro DUIMP', '3'), 4 => array('Siscomex DUIMP', '2'), 6 => array('Frete DUIMP', '3'));

    public static function comando(Contexto $contexto, string $di): array
    {
        $motivo = self::motivo($contexto, $di, self::alvo($contexto, $di));
        return array('nome' => 'consultarDuimp', 'rotulo' => 'Consultar DUIMP') + ($motivo === null ? array() : array('motivo' => $motivo));
    }

    /** @param Closure|null $transporte o pedido HTTP ao portal (PortalUnico). Os testes trocam. */
    public static function consultar(Contexto $contexto, string $di, bool $confirmado, ?Closure $transporte = null, int $prazo = self::PRAZO): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !(new Regras())->pertence($contexto, $di)) {
            return self::recusa(Regras::SEM_DI);
        }
        $alvo = self::alvo($contexto, $di);
        $motivo = self::motivo($contexto, $di, $alvo) ?? ($contexto->dados === '' ? self::FALHA : null);
        if ($motivo !== null) {
            return self::recusa($motivo);
        }
        // Pasta oculta: só o PHP a lê.
        $pasta = rtrim($contexto->dados, "/\\") . '/tmp/.duimp';
        // A espera pelo portal não segura as outras telas do usuário.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $arquivo = $pasta . '/' . $di . '.json';
        $estado = array();
        try {
            $portal = PortalUnico::abrir($contexto, $pasta, $transporte);
            $origem = array('ambiente' => PortalUnico::ambiente($contexto), 'consultado' => self::numero($alvo));
            $antes = self::guardado($arquivo, $origem);
            if (!$confirmado || $antes === null) {
                $estado = self::cabecalho($portal, $origem, $antes);
                self::guardar($arquivo, $estado);
                return array('ok' => false, 'confirmar' => self::pergunta($banco, $di, $estado));
            }
            $estado = $antes;
            $fim = microtime(true) + $prazo;
            foreach ($estado['lista'] as $numero => $daLista) {
                if (isset($estado['itens'][$numero])) {
                    continue;
                }
                $estado = self::item($portal, $estado, $numero, $daLista);
                self::guardar($arquivo, $estado);
                if (microtime(true) >= $fim && count($estado['itens']) < count($estado['lista'])) {
                    return array('ok' => false, 'confirmar' => 'Vieram ' . self::andamento($estado) . ' da DUIMP ' . $estado['numero'] . '. Continuar?');
                }
            }
        } catch (DomainException $parada) {
            return self::recusa(($estado === array() ? '' : 'A consulta parou em ' . self::andamento($estado) . '; o que veio está guardado, e consultar de novo continua dali. ') . $parada->getMessage());
        }
        try {
            $pendencias = self::gravar($contexto, $banco, $di, $estado);
        } catch (DomainException $recusa) {
            $banco->desfazer();
            return self::recusa($recusa->getMessage());
        }
        @unlink($arquivo);
        $auditoria = Auditoria::sql('U', 'T075', $di, array(), 'consultar a DUIMP ' . $estado['numero'], $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        $calculado = Calculo::gravar($contexto, $di, true);
        return array('ok' => true, 'chave' => $di, 'mensagem' => self::resumo($estado, ...$pendencias) . ' ' . ($calculado['mensagem'] ?? 'Falta calcular: ' . ($calculado['geral'] ?? '')));
    }

    private static function alvo(Contexto $contexto, string $di): ?array
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_di_duimp_alvo' AS fx_origem, T075_Numero_DI, T075_Modelo_Calculos, EXISTS (SELECT 1 FROM C004 WHERE C004_Id = T075_C004_Id AND IFNULL(C004_Certificado_Digital, '') != '') AS TemCertificado FROM T075 WHERE T075_Id = ? AND T075_C004_Id = ?",
            array($di, $contexto->empresa)
        );
        return is_array($linhas) ? ($linhas[0] ?? null) : null;
    }

    /** Por que a D.I. não pode consultar a DUIMP, ou null. */
    private static function motivo(Contexto $contexto, string $di, ?array $alvo): ?string
    {
        return Regras::fechada($contexto, $di, 'A DUIMP não pode ser consultada') ?? match (true) {
            $alvo === null => Regras::FALHA,
            !PortalUnico::configurado($contexto) => PortalUnico::SEM_ACESSO,
            (int) $alvo['TemCertificado'] !== 1 => PortalUnico::SEM_CERTIFICADO,
            self::numero($alvo) === '' => self::SEM_NUMERO,
            default => null,
        };
    }

    private static function numero(array $alvo): string
    {
        return (string) preg_replace('/[^A-Za-z0-9]/', '', (string) $alvo['T075_Numero_DI']);
    }

    /** O andamento guardado, se ainda é da mesma DUIMP e do mesmo ambiente. */
    private static function guardado(string $arquivo, array $origem): ?array
    {
        $estado = is_file($arquivo) ? json_decode((string) file_get_contents($arquivo), true) : null;
        return is_array($estado) && isset($estado['lista'], $estado['itens']) && array_intersect_key($estado, $origem) === $origem ? $estado : null;
    }

    private static function guardar(string $arquivo, array $estado): void
    {
        if (!PortalUnico::guardar($arquivo, $estado)) {
            throw new DomainException('Não foi possível guardar o andamento da consulta no servidor.');
        }
    }

    /** Etapa 1: a versão vigente, o cabeçalho e a lista de itens. Os itens que já vieram valem se a versão é a mesma. */
    private static function cabecalho(PortalUnico $portal, array $origem, ?array $antes): array
    {
        $numero = $origem['consultado'];
        $versao = Duimp::versao($portal->versoes($numero));
        if ($versao <= 0) {
            throw new DomainException(self::SEM_VERSAO);
        }
        $cabecalho = $portal->duimp($numero, $versao);
        if (!is_array($cabecalho['identificacao'] ?? null)) {
            throw new DomainException('O Portal Único respondeu sem o cabeçalho da DUIMP.');
        }
        $versao = Duimp::versao($cabecalho['identificacao']) ?: $versao;
        $lista = Duimp::lista($cabecalho) ?: Duimp::lista($portal->itens($numero, $versao));
        if ($lista === array()) {
            throw new DomainException(self::SEM_ITENS);
        }
        $mesma = $antes !== null && $antes['versao'] === $versao;
        return $origem + array(
            'numero' => $numero, 'versao' => $versao, 'em' => date('Y-m-d H:i:s'), 'cabecalho' => $cabecalho, 'lista' => $lista,
            'itens' => $mesma ? array_intersect_key($antes['itens'], $lista) : array(), 'catalogo' => $mesma ? $antes['catalogo'] : array(),
        );
    }

    /** Etapa 2: um item e o produto dele no catálogo, que diz o nosso código. */
    private static function item(PortalUnico $portal, array $estado, int $numero, array $daLista): array
    {
        $item = $portal->item($estado['consultado'], $estado['versao'], $numero);
        $produto = Duimp::produto($item);
        $chave = $produto === null ? '' : implode('|', $produto);
        if ($produto !== null && !isset($estado['catalogo'][$chave])) {
            $estado['catalogo'][$chave] = Duimp::codigoInterno($portal->produto(...$produto));
        }
        $estado['itens'][$numero] = Duimp::item($item, Duimp::adicao($numero, $item, $daLista, $estado['cabecalho']), $estado['catalogo'][$chave] ?? '');
        return $estado;
    }

    /** Etapa 3, numa transação. @return array{int, list<string>} quantos itens ficaram sem produto e as NCM que não estão no cadastro */
    private static function gravar(Contexto $contexto, Conexao $banco, string $di, array $estado): array
    {
        if (!$banco->iniciar()) {
            throw new DomainException(self::FALHA);
        }
        $travada = $banco->consultar("SELECT 'fx_di_duimp_trava' AS fx_origem, T075_Modelo_Calculos, T075_Numero_DI FROM T075 WHERE T075_Id = ? FOR UPDATE", array($di));
        $fechada = Regras::fechada($contexto, $di, 'A DUIMP não pode ser gravada');
        if (!isset($travada[0]) || $fechada !== null) {
            throw new DomainException($fechada ?? self::FALHA);
        }
        if (self::numero($travada[0]) !== $estado['consultado']) {
            throw new DomainException(self::MUDOU);
        }
        ksort($estado['itens']);
        $cabecalho = Duimp::cabecalho($estado['cabecalho'], $estado['itens']) + array('T075_Duimp_Versao' => $estado['versao'], 'T075_Duimp_Data_Consulta' => $estado['em']);
        self::executar($banco, 'UPDATE T075 SET ' . implode(' = ?, ', array_keys($cabecalho)) . ' = ? WHERE T075_Id = ?', array(...array_values($cabecalho), $di));

        $daDi = array_column(self::itensDaDi($banco, $di), null, 'Numero');
        $semProduto = 0;
        $icms = ProdutoDaImportacao::icms($contexto, 'T055', 'T075', $di);
        $ncms = $sequencia = array();
        foreach ($estado['itens'] as $numero => $item) {
            $sequencia[$item['adicao']] = ($sequencia[$item['adicao']] ?? 0) + 1;
            $ncms[$item['ncm']] ??= Itens::ncm($banco, $item['ncm']) ?? 0;
            $campos = $item['campos'] + $icms + array(
                'T055_D005_Id' => $ncms[$item['ncm']] ?: null, 'T055_Valor_Adicao' => mb_substr($item['adicao'], 0, 10), 'T055_Adicao_Item' => $sequencia[$item['adicao']], 'T055_Flag_Calculo_Manual' => 'I', 'T055_Flag_Frete' => 'S',
                'T055_Valor_ICMS' => 0, 'T055_Valor_ICMS_Presumido' => 0, 'T055_Valor_ICMS_Pagar' => 0, 'T055_Valor_Extra' => 0, 'T055_Cotacao_CC' => 0,
            );
            $produto = self::produto($contexto, $banco, $item['codigoInterno']);
            $antes = $daDi[$numero] ?? array();
            // A versão nova pode pôr outra mercadoria no mesmo número.
            $mantem = $produto === null && (int) ($antes['T055_D009_Id'] ?? 0) > 0 && (string) ($antes['Produto'] ?? '') === $item['produto'];
            $semProduto += $produto === null && !$mantem ? 1 : 0;
            self::gravarItem($banco, $di, (string) ($antes['T055_Id'] ?? ''), $numero, $item, $produto, $mantem, $campos);
        }
        if ((string) $travada[0]['T075_Modelo_Calculos'] === '2') {
            self::despesas($banco, $di, Duimp::despesas($estado['cabecalho'], $estado['itens']));
        }
        self::executar($banco, Regras::refazerOc('SELECT T055_D009_Id FROM T055 WHERE T055_T075_Id = ' . (int) $di));
        if (!$banco->confirmar()) {
            throw new DomainException(self::FALHA);
        }
        return array($semProduto, array_map('strval', array_keys(array_filter($ncms, static fn (int $id): bool => $id === 0))));
    }

    /** @param string $id o item que a consulta anterior trouxe, ou vazio para incluir */
    private static function gravarItem(Conexao $banco, string $di, string $id, int $numero, array $item, ?array $produto, bool $mantem, array $campos): void
    {
        $descricao = mb_substr(Itens::latino($item['descricao']), 0, 200);
        $medidas = array();
        if ($produto !== null) {
            $campos += array('T055_D009_Id' => $produto['D009_Id'], 'T055_D037_Id' => $produto['D037_Id'], 'T055_Codigo_Produto' => $produto['D001_Codigo_Produto'], 'T055_Descricao_Produto' => $produto['D001_Descricao_Produto'] ?: $descricao);
            $medidas = array('T055A_Largura' => $produto['D001A_Largura'] ?? 0, 'T055A_Altura' => $produto['D001A_Altura'] ?? 0, 'T055A_Comprimento' => $produto['D001A_Comprimento'] ?? 0);
        } elseif (!$mantem) {
            $campos += array('T055_D009_Id' => 0, 'T055_Codigo_Produto' => mb_substr(Itens::latino($item['codigoInterno']), 0, 30), 'T055_Descricao_Produto' => $descricao);
        }
        if ($id === '') {
            $id = (string) Itens::incluir($banco, array('T055_T075_Id' => $di) + $campos);
        } else {
            self::executar($banco, 'UPDATE T055 SET ' . implode(' = ?, ', array_keys($campos)) . ' = ? WHERE T055_Id = ?', array(...array_values($campos), $id));
            self::executar($banco, DoItem::totais((string) (int) $id));
        }
        if ($id === '') {
            throw new DomainException(self::FALHA);
        }
        $complemento = $medidas + array(
            'T055A_Descricao_Produto_Fornecedor' => $descricao, 'T055A_Duimp_Numero_Item' => $numero, 'T055A_Duimp_Codigo_Produto' => mb_substr($item['produto'], 0, 60),
            'T055A_Duimp_Versao_Produto' => mb_substr($item['versaoProduto'], 0, 20), 'T055A_Duimp_Codigo_Interno' => mb_substr($item['codigoInterno'], 0, 60),
        );
        $colunas = array_keys($complemento);
        self::executar(
            $banco,
            'INSERT INTO T055A (T055A_T055_Id, ' . implode(', ', $colunas) . ') VALUES (?' . str_repeat(', ?', count($colunas)) . ') ON DUPLICATE KEY UPDATE '
            . implode(', ', array_map(static fn (string $c): string => $c . ' = VALUES(' . $c . ')', $colunas)),
            array($id, ...array_values($complemento))
        );
    }

    /** O produto da empresa com o código; o código que está em dois não decide (IMP006.php:1277-1326). */
    private static function produto(Contexto $contexto, Conexao $banco, string $codigo): ?array
    {
        $linhas = $codigo === '' ? array() : Itens::linhas(
            $banco,
            "SELECT 'fx_di_duimp_produto' AS fx_origem, D009_Id, D001_D037_Id AS D037_Id, D001_Codigo_Produto, D001_Descricao_Produto, D001A_Largura, D001A_Altura, D001A_Comprimento"
            . ' FROM D009 JOIN D049 ON D049_Id = D009_D049_Id JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN D001A ON D001A_D001_Id = D001_Id WHERE D001_Codigo_Produto = ? AND D009_C004_Id = ? LIMIT 2',
            array($codigo, $contexto->empresa)
        );
        return count($linhas) === 1 ? $linhas[0] : null;
    }

    /** Inclui as que faltam e grava os valores em reais (IMP006.php:1080-1257). @param array<int, string> $valores */
    private static function despesas(Conexao $banco, string $di, array $valores): void
    {
        $tem = array_column(Itens::linhas($banco, 'SELECT T168_Tipo_Despesa FROM T168 WHERE T168_T075_Id = ?', array($di)), 'T168_Tipo_Despesa');
        foreach (self::DESPESAS as $tipo => [$descricao, $grupo]) {
            if (!in_array((string) $tipo, array_map('strval', $tem), true)) {
                self::executar(
                    $banco,
                    'INSERT INTO T168 (T168_T075_Id, T168_D190_Id, T168_Descricao, T168_Tipo_Despesa, T168_Tipo, T168_Flag_Tipo, T168_Formula, T168_Flag_Soma_Custo, T168_Flag_Soma_Preco_NFe, T168_Flag_Tipo_Rateio, T168_Flag_Base_Rateio, T168_Data, T168_Ordem)'
                    . " SELECT ?, 0, ?, ?, ?, 'V', '', 'S', 'S', 'C', '1', CURDATE(), IFNULL(MAX(T168_Ordem), 0) + 1 FROM T168 WHERE T168_T075_Id = ?",
                    array($di, $descricao, $tipo, $grupo, $di)
                );
            }
            self::executar(
                $banco,
                "UPDATE T168 SET T168_Valor = ?, T168_Valor_Confirmado = ?, T168_Cotacao_ME = 0, T168_Flag_ME = 'N' WHERE T168_T075_Id = ? AND T168_Tipo_Despesa = ?",
                array($valores[$tipo], $valores[$tipo], $di, $tipo)
            );
        }
    }

    /** @return list<array{T055_Id: string, T055_D009_Id: string, Numero: string, Produto: string}> Numero 0 é o item que não veio da DUIMP */
    private static function itensDaDi(Conexao $banco, string $di): array
    {
        return Itens::linhas($banco, "SELECT 'fx_di_duimp_itens' AS fx_origem, T055_Id, T055_D009_Id, IFNULL(T055A_Duimp_Numero_Item, 0) AS Numero, IFNULL(T055A_Duimp_Codigo_Produto, '') AS Produto FROM T055 LEFT JOIN T055A ON T055A_T055_Id = T055_Id WHERE T055_T075_Id = ? ORDER BY T055_Id DESC", array($di));
    }

    private static function pergunta(Conexao $banco, string $di, array $estado): string
    {
        $fora = count(array_filter(self::itensDaDi($banco, $di), static fn (array $item): bool => !isset($estado['lista'][(int) $item['Numero']])));
        $situacao = Duimp::situacao($estado['cabecalho']);
        return 'DUIMP ' . $estado['numero'] . ', versão ' . $estado['versao'] . ($situacao === '' ? '' : ', situação ' . $situacao) . ', ' . self::itens(count($estado['lista'])) . '.'
            . ($estado['itens'] === array() ? '' : ' Já vieram ' . self::andamento($estado) . '.')
            . ' A data, o importador, o peso, o frete, o seguro e os impostos da ficha passam a ser os da DUIMP.'
            . ($fora === 0 ? '' : ' A D.I. tem ' . self::itens($fora) . ($fora === 1 ? ' que não está nesta versão e fica' : ' que não estão nesta versão e ficam') . ' como ' . ($fora === 1 ? 'está' : 'estão') . ': confira se não é repetido.')
            . ' Trazer os itens?';
    }

    /** @param list<string> $semNcm */
    private static function resumo(array $estado, int $semProduto, array $semNcm): string
    {
        return 'DUIMP ' . $estado['numero'] . ', versão ' . $estado['versao'] . ': ' . self::itens(count($estado['itens']))
            . ($semProduto === 0 ? '.' : ', ' . $semProduto . ' sem produto. Associe cada um antes da nota.')
            . ($semNcm === array() ? '' : ' NCM que não está no cadastro: ' . implode(', ', $semNcm) . '.');
    }

    private static function andamento(array $estado): string
    {
        return count($estado['itens']) . ' de ' . self::itens(count($estado['lista']));
    }

    private static function itens(int $quantos): string
    {
        return $quantos . ($quantos === 1 ? ' item' : ' itens');
    }

    private static function executar(Conexao $banco, string $sql, array $valores = array()): void
    {
        if ($banco->executar($sql, $valores) === false) {
            throw new DomainException(self::FALHA);
        }
    }

    /** @return array{ok: false, geral: string} */
    private static function recusa(string $texto): array
    {
        return array('ok' => false, 'geral' => $texto);
    }
}
