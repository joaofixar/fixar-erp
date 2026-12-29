<?php

namespace Fx\Prog\Imp\Compras;

use Fx\Dominio\Comex\Compra;
use Fx\Dominio\Comex\ProdutoDaImportacao;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Est\Comprasestoque\Geracao as DoEstoque;
use Fx\Prog\Est\Emergencia\Escrita;
use Fx\Prog\Imp\Quotation\Regras as DaQuotation;
use Fx\Prog\Imp\Quotationprodutos\Incluir;

/**
 * As compras internacionais viram Quotation (EST019.php:59-895 e 1456-1700): uma nova por fornecedor do produto (T241), no
 * mesmo grupo para comparar, ou todas numa que já existe.
 *
 * Diferenças: gera com as linhas marcadas na lista, e não com a marca de cotar, que a compra nacional também usa; junta os
 * iguais num item só, com a soma (ADR 0074); recusa item sem quantidade, que lá entrava com zero; e o item leva o peso e
 * os impostos do cadastro. Como lá, o item do estoque sai com o preço base do produto, tomado como moeda estrangeira.
 */
final class Gerar
{
    public const NENHUM = 'Marque ao menos uma linha.';
    public const SAIU = 'Há linha marcada que não está mais na lista. Atualize a lista e marque de novo.';
    public const FALHA = 'Não foi possível gerar a Quotation. Tente de novo.';

    public const ATUALIZAR = array('nome' => 'calcular', 'rotulo' => 'Atualizar estoque', 'onde' => 'selecao');

    /** @return list<array<string, mixed>> os comandos da lista */
    public static function comandos(Origem $origem): array
    {
        $juntar = $origem === Origem::Estoque ? array() : array(
            array('id' => 'juntar', 'rotulo' => 'Juntar produtos iguais', 'tipo' => 'escolha', 'opcoes' => array('S' => 'Sim, somar a quantidade', 'N' => 'Não, um item por linha'), 'valor' => 'S'),
        );
        return array(
            array('nome' => 'automaticas', 'rotulo' => 'Gerar Quotation por fornecedor', 'onde' => 'selecao') + ($juntar === array() ? array() : array('campos' => $juntar)),
            array('nome' => 'manual', 'rotulo' => 'Incluir na Quotation', 'onde' => 'selecao', 'campos' => array(
                // O número, e não a busca: a imp/quotation pede a C029 260, que quem compra pode não ter.
                array('id' => 'quotation', 'rotulo' => 'Número da Quotation', 'tipo' => 'texto', 'obrigatorio' => true), ...$juntar,
            )),
        );
    }

    /**
     * Os comandos das listas: gerar, e atualizar o cálculo do estoque dos produtos marcados.
     *
     * @param array<string, mixed> $dados
     */
    public static function comando(Origem $origem, string $nome, Contexto $contexto, array $dados): ?array
    {
        $chaves = self::chaves($dados);
        return match ($nome) {
            'automaticas' => self::executar($contexto, $origem, $chaves, null, ($dados['juntar'] ?? '') === 'S', ($dados['confirmado'] ?? '') === 'S'),
            'manual' => self::executar($contexto, $origem, $chaves, (string) ($dados['quotation'] ?? ''), ($dados['juntar'] ?? '') === 'S', ($dados['confirmado'] ?? '') === 'S'),
            'calcular' => $origem === Origem::Estoque ? DoEstoque::calcular($contexto, $chaves) : self::calcular($contexto, $origem->value, $chaves),
            default => null,
        };
    }

    /**
     * Atualizar estoque dos produtos dos itens (est019/grid_func-ajax.php:680).
     *
     * @param list<string> $chaves ids da $tabela
     */
    public static function calcular(Contexto $contexto, string $tabela, array $chaves): array
    {
        $linhas = $chaves === array() ? array() : $contexto->banco?->consultar(
            "SELECT 'fx_comprar_produtos' AS fx_origem, " . $tabela . '_D009_Id AS Produto FROM ' . $tabela . ' WHERE ' . $tabela . '_Id IN (' . self::marcas($chaves) . ') GROUP BY ' . $tabela . '_D009_Id',
            $chaves
        );
        return is_array($linhas) ? DoEstoque::calcular($contexto, array_map(static fn (array $l): string => (string) $l['Produto'], $linhas)) : self::recusa(Escrita::LEITURA);
    }

    /** @param array<string, mixed> $dados @return list<string> */
    public static function chaves(array $dados): array
    {
        return is_array($dados['chaves'] ?? null) ? array_values(array_unique(array_filter(array_map('strval', $dados['chaves']), 'ctype_digit'))) : array();
    }

    /**
     * @param list<string> $chaves
     * @param string|null $quotation a que recebe os itens; null gera uma por fornecedor
     */
    private static function executar(Contexto $contexto, Origem $origem, array $chaves, ?string $quotation, bool $juntar, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($chaves === array() || $banco === null) {
            return self::recusa(self::NENHUM);
        }
        if ($quotation !== null && !Compra::Quotation->pertence($contexto, $quotation)) {
            return array('ok' => false, 'erros' => array('quotation' => Compra::SEM_QUOTATION));
        }
        if (!$confirmado) {
            $grupos = self::grupos($contexto, $origem, $chaves, $quotation, $juntar);
            return is_string($grupos) ? self::recusa($grupos) : array('ok' => false, 'confirmar' => self::pergunta($grupos, $quotation));
        }
        if (!$banco->iniciar()) {
            return self::recusa(self::FALHA);
        }
        // Trava só as linhas marcadas, antes de ler a lista: quem gerar as mesmas ao mesmo tempo espera, e não as acha mais.
        $travou = $banco->consultar('SELECT ' . $origem->chave() . ' FROM ' . $origem->value . ' WHERE ' . $origem->chave() . ' IN (' . self::marcas($chaves) . ') FOR UPDATE', $chaves);
        $grupos = $travou === false ? self::FALHA : ($quotation !== null && !self::trava($contexto, $quotation) ? Compra::SEM_QUOTATION : self::grupos($contexto, $origem, $chaves, $quotation, $juntar));
        $geradas = is_string($grupos) ? null : self::gravar($contexto, $banco, $origem, $chaves, $grupos, $quotation);
        if ($geradas === null || !$banco->confirmar()) {
            $banco->desfazer();
            return self::recusa(is_string($grupos) ? $grupos : self::FALHA);
        }
        foreach ($geradas as $id) {
            $auditoria = Auditoria::sql($quotation === null ? 'I' : 'U', 'T293', $id, array(), 'itens das compras internacionais, ' . $origem->value . ' ' . implode(', ', $chaves), $contexto->usuario, $contexto->ip);
            if ($auditoria !== '') {
                $banco->executar($auditoria);
            }
        }
        $quais = implode(', ', $geradas);
        return array('ok' => true, 'chave' => '', 'mensagem' => ($quotation !== null ? 'Itens incluídos na Quotation ' . $quais : (count($geradas) === 1 ? 'Quotation gerada: ' : 'Quotations geradas: ') . $quais) . '. Falta calcular.')
            + (count($geradas) === 1 && $contexto->pode(Compra::Quotation->permissao()) ? array('abrir' => array('chave' => $geradas[0], 'titulo' => 'Quotation', 'rota' => '/fx/imp/quotation/')) : array());
    }

    private static function trava(Contexto $contexto, string $quotation): bool
    {
        $linhas = $contexto->banco?->consultar("SELECT 'fx_quotation_fornecedor' AS fx_origem, T293_Id FROM T293 WHERE T293_Id = ? AND T293_C004_Id = ? FOR UPDATE", array($quotation, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }

    /**
     * Os itens de cada fornecedor, ou a recusa.
     *
     * @param non-empty-list<string> $chaves
     * @return array<int, array{nome: string, itens: list<array{produto: string, quantidade: float, livre: float, custo: string, origens: non-empty-list<string>}>}>|string
     */
    private static function grupos(Contexto $contexto, Origem $origem, array $chaves, ?string $quotation, bool $juntar): array|string
    {
        $linhas = $contexto->banco?->consultar(Escrita::comColunas(
            $origem->grade($contexto),
            "'fx_comprar_itens' AS fx_origem, " . $origem->chave() . ' AS Chave, D009_Id, D001_Id, D001_Codigo_Produto, D049_Flag_Tipo, ' . $origem->quantidade() . ' AS Quantidade, ' . $origem->livre() . ' AS Livre, ' . $origem->custo() . ' AS Custo, ' . $origem->digitada() . ' AS Digitada',
            $origem->chave() . ' IN (' . self::marcas($chaves) . ')'
        ), $chaves);
        if (!is_array($linhas)) {
            return Escrita::LEITURA;
        }
        if (count($linhas) !== count($chaves)) {
            return self::SAIU;
        }
        $sem = array_unique(array_column(array_filter($linhas, static fn (array $l): bool => (float) $l['Quantidade'] <= 0), 'D001_Codigo_Produto'));
        if ($sem !== array()) {
            return 'Sem quantidade a comprar: ' . implode(', ', $sem) . '.' . ($origem === Origem::Estoque ? ' Informe a Qtde comprar.' : '');
        }
        $cotados = $origem === Origem::Estoque ? self::cotados($contexto, array_values($linhas)) : null;
        if ($cotados !== null) {
            return $cotados;
        }
        $grupos = self::fornecedores($contexto, array_values($linhas), $quotation);
        if (is_string($grupos)) {
            return $grupos;
        }
        // O produzido na empresa entra pelos componentes: o pedido é do produto pronto.
        $componentes = $origem === Origem::Pedido ? self::componentes($contexto, array_values($linhas), $quotation !== null) : array();
        if (is_string($componentes)) {
            return $componentes;
        }
        foreach ($grupos as $fornecedor => $grupo) {
            $itens = array();
            foreach ($grupo['linhas'] as $linha) {
                foreach ($componentes[(int) $linha['D001_Id']] ?? array(array('D009_Id' => $linha['D009_Id'], 'D074_Quantidade' => 1)) as $parte) {
                    $produto = (string) $parte['D009_Id'];
                    $quantidade = round((float) $linha['Quantidade'] * (float) $parte['D074_Quantidade'], 5);
                    $onde = $juntar ? $produto : count($itens);
                    if (isset($itens[$onde])) {
                        $itens[$onde]['quantidade'] += $quantidade;
                        $itens[$onde]['origens'][] = (string) $linha['Chave'];
                    } else {
                        $itens[$onde] = array('produto' => $produto, 'quantidade' => $quantidade, 'livre' => (float) ($linha['Livre'] ?? 0), 'custo' => (string) ($linha['Custo'] ?? '0'), 'origens' => array((string) $linha['Chave']));
                    }
                }
            }
            // O estoque livre é um só para os orçamentos juntados. Se ele cobre tudo, cota o total, como a Falta da lista.
            $grupos[$fornecedor] = array('nome' => $grupo['nome'], 'itens' => array_map(static fn (array $i): array => array('quantidade' => $i['quantidade'] > $i['livre'] ? $i['quantidade'] - $i['livre'] : $i['quantidade']) + $i, array_values($itens)));
        }
        return $grupos;
    }

    /**
     * O estoque não sai da lista ao cotar, e a sugestão continua até a compra chegar. Sem isto, gerar de novo repetiria a
     * mesma quantidade; no Hardness, a marca de cotar se gastava (EST019.php:1456).
     *
     * @param non-empty-list<array<string, mixed>> $linhas
     * @return string|null a recusa
     */
    private static function cotados(Contexto $contexto, array $linhas): ?string
    {
        $sugeridos = array_column(array_filter($linhas, static fn (array $l): bool => (float) ($l['Digitada'] ?? 0) <= 0), 'D001_Codigo_Produto', 'D009_Id');
        if ($sugeridos === array()) {
            return null;
        }
        $ids = array_map('strval', array_keys($sugeridos));
        $ja = $contexto->banco?->consultar(
            "SELECT 'fx_comprar_cotados' AS fx_origem, T294_D009_Id, GROUP_CONCAT(DISTINCT T293_Id ORDER BY T293_Id SEPARATOR ', ') AS Quotations FROM T294 JOIN T293 ON T293_Id = T294_T293_Id"
            . " WHERE T294_D009_Id IN (" . self::marcas($ids) . ") AND T293_C004_Id = ? AND T294_Quantidade_Saldo > 0 AND IFNULL(T294_Flag_Finalizar_Compra, 'N') != 'S' GROUP BY T294_D009_Id",
            array(...$ids, $contexto->empresa)
        );
        if (!is_array($ja)) {
            return Escrita::LEITURA;
        }
        return $ja === array() ? null : 'Já cotado e com saldo: ' . implode('; ', array_map(static fn (array $l): string => $sugeridos[$l['T294_D009_Id']] . ' (Quotation ' . $l['Quotations'] . ')', $ja)) . '. Para cotar de novo, informe a Qtde comprar.';
    }

    /**
     * As linhas de cada fornecedor do produto. O produto com dois entra nas duas Quotations, para comparar.
     *
     * @param non-empty-list<array<string, mixed>> $linhas
     * @return array<int, array{nome: string, linhas: list<array<string, mixed>>}>|string
     */
    private static function fornecedores(Contexto $contexto, array $linhas, ?string $quotation): array|string
    {
        if ($quotation !== null) {
            $dono = $contexto->banco?->consultar("SELECT 'fx_quotation_fornecedor' AS fx_origem, IFNULL(T293_D024_Id, 0) AS T293_D024_Id FROM T293 WHERE T293_Id = ?", array($quotation));
            return is_array($dono) && isset($dono[0]) ? array((int) $dono[0]['T293_D024_Id'] => array('nome' => '', 'linhas' => $linhas)) : Escrita::LEITURA;
        }
        $produtos = array_values(array_unique(array_map(static fn (array $l): string => (string) $l['D001_Id'], $linhas)));
        $deles = $contexto->banco?->consultar(
            "SELECT DISTINCT 'fx_comprar_fornecedores' AS fx_origem, T241_D001_Id, D024_Id, D024_Nome_Empresa FROM T241 JOIN D024 ON D024_Id = T241_D024_Id WHERE T241_D001_Id IN (" . self::marcas($produtos) . ') ORDER BY D024_Nome_Empresa, D024_Id',
            $produtos
        );
        if (!is_array($deles)) {
            return Escrita::LEITURA;
        }
        $sem = count(array_diff($produtos, array_map('strval', array_column($deles, 'T241_D001_Id'))));
        if ($sem > 0) {
            return $sem === 1 ? Escrita::SEM_FORNECEDOR : sprintf(Escrita::SEM_FORNECEDORES, $sem);
        }
        $grupos = array();
        foreach ($deles as $dele) {
            $id = (int) $dele['D024_Id'];
            $grupos[$id] ??= array('nome' => (string) $dele['D024_Nome_Empresa'], 'linhas' => array());
            array_push($grupos[$id]['linhas'], ...array_filter($linhas, static fn (array $l): bool => (int) $l['D001_Id'] === (int) $dele['T241_D001_Id']));
        }
        return $grupos;
    }

    /**
     * A engenharia dos produzidos (EST019.php:481-640 e 645-895). Só a manual fica nos comprados, como lá.
     *
     * @param non-empty-list<array<string, mixed>> $linhas
     * @return array<int, non-empty-list<array<string, mixed>>>|string por produto (D001)
     */
    private static function componentes(Contexto $contexto, array $linhas, bool $manual): array|string
    {
        $produzidos = array_values(array_unique(array_map(static fn (array $l): string => (string) $l['D001_Id'], array_filter($linhas, static fn (array $l): bool => in_array($l['D049_Flag_Tipo'], array('PD', 'IN'), true)))));
        if ($produzidos === array()) {
            return array();
        }
        $partes = $contexto->banco?->consultar(
            "SELECT 'fx_comprar_componentes' AS fx_origem, D074_D001_Id, D009_Id, D074_Quantidade FROM D074 JOIN D049 ON D049_D001_Id = D074_D001_Id_Composicao JOIN D009 ON D009_D049_Id = D049_Id"
            . ' WHERE D074_D001_Id IN (' . self::marcas($produzidos) . ') AND D009_C004_Id = ?' . ($manual ? " AND D049_Flag_Tipo = 'CP'" : '') . ' ORDER BY D074_Id, D009_Id',
            array(...$produzidos, $contexto->empresa)
        );
        if (!is_array($partes)) {
            return Escrita::LEITURA;
        }
        $porProduto = array();
        foreach ($partes as $parte) {
            $porProduto[(int) $parte['D074_D001_Id']][] = $parte;
        }
        $sem = count($produzidos) - count($porProduto);
        return $sem === 0 ? $porProduto : ($sem === 1 ? Escrita::SEM_ENGENHARIA : Escrita::SEM_ENGENHARIAS);
    }

    /** @param array<int, array{nome: string, itens: list<mixed>}> $grupos */
    private static function pergunta(array $grupos, ?string $quotation): string
    {
        $itens = static fn (array $grupo): string => count($grupo['itens']) . (count($grupo['itens']) === 1 ? ' item' : ' itens');
        if ($quotation !== null) {
            return 'Incluir ' . $itens(array_values($grupos)[0]) . ' na Quotation ' . $quotation . '?';
        }
        return 'Gerar ' . (count($grupos) === 1 ? 'a Quotation: ' : count($grupos) . ' Quotations: ')
            . implode(', ', array_map(static fn (array $grupo): string => $grupo['nome'] . ' (' . $itens($grupo) . ')', $grupos)) . '?';
    }

    /**
     * @param list<string> $chaves
     * @param array<int, array{nome: string, itens: list<array{produto: string, quantidade: float, livre: float, custo: string, origens: non-empty-list<string>}>}> $grupos
     * @return list<string>|null as Quotations que receberam itens
     */
    private static function gravar(Contexto $contexto, Conexao $banco, Origem $origem, array $chaves, array $grupos, ?string $quotation): ?array
    {
        $geradas = array();
        $cadastros = array();
        foreach ($grupos as $fornecedor => $grupo) {
            $id = $quotation ?? self::nova($contexto, $banco, $fornecedor, $geradas[0] ?? null);
            if ($id === null) {
                return null;
            }
            $icms = ProdutoDaImportacao::icms($contexto, 'T294', 'T293', $id);
            $novos = array();
            foreach ($grupo['itens'] as $item) {
                $cadastro = $cadastros[$item['produto']] ??= ProdutoDaImportacao::cadastro($contexto, $item['produto']);
                $novo = $cadastro === null ? null : self::item($contexto, $banco, $origem, $id, $fornecedor, $item, $cadastro, $icms);
                if ($novo === null) {
                    return null;
                }
                $novos[] = $novo;
            }
            if ($novos === array() || !Incluir::fechar($banco, $id, $novos)) {
                return null;
            }
            $geradas[] = $id;
        }
        // O produto cotado sai da marca, inclusive a da compra nacional, e a quantidade pedida zera (EST019.php:1554).
        if ($origem === Origem::Estoque && $banco->executar("UPDATE D009 SET D009_Flag_Cotar = 'N', D009_C007_Id_Comprar = 0, D009_Quantidade_Comprar = 0 WHERE D009_Id IN (" . self::marcas($chaves) . ')', $chaves) === false) {
            return null;
        }
        return $geradas;
    }

    /** @param string|null $primeira a Quotation que dá o número do grupo */
    private static function nova(Contexto $contexto, Conexao $banco, int $fornecedor, ?string $primeira): ?string
    {
        $id = $banco->executar('INSERT INTO T293 (T293_D024_Id, T293_Data_Emissao) VALUES (?, CURDATE())', array($fornecedor));
        if (!is_string($id) || (int) $id <= 0) {
            return null;
        }
        foreach ((new DaQuotation())->depoisDeIncluir($contexto, $id) as $passo) {
            if ($banco->executar($passo) === false) {
                return null;
            }
        }
        return $primeira === null || $banco->executar('UPDATE T293 SET T293_Grupo = ? WHERE T293_Id = ?', array($primeira, $id)) !== false ? $id : null;
    }

    /**
     * @param array{produto: string, quantidade: float, livre: float, custo: string, origens: non-empty-list<string>} $item
     * @param array<string, mixed> $cadastro
     * @param array<string, ?string> $icms
     */
    private static function item(Contexto $contexto, Conexao $banco, Origem $origem, string $quotation, int $fornecedor, array $item, array $cadastro, array $icms): ?int
    {
        $codigo = $banco->consultar("SELECT 'fx_comprar_codigo' AS fx_origem, D083_Codigo_Produto_Fornecedor FROM D083 WHERE D083_D001_Id = ? AND D083_D024_Id = ? LIMIT 1", array($cadastro['D001_Id'], $fornecedor));
        if ($codigo === false) {
            return null;
        }
        $campos = array(
            'T294_T293_Id' => $quotation, 'T294_C004_Id' => $contexto->empresa, 'T294_D009_Id' => $item['produto'], 'T294_D005_Id' => $cadastro['D005_Id'], 'T294_D037_Id' => $cadastro['D001_D037_Id'],
            'T294_Codigo_Produto' => $cadastro['D001_Codigo_Produto'], 'T294_Codigo_Produto_Fornecedor' => mb_substr((string) ($codigo[0]['D083_Codigo_Produto_Fornecedor'] ?? ''), 0, 20),
            'T294_Descricao_Produto' => (string) $cadastro['D001_Descricao_Ingles'], 'T294_Quantidade' => (string) $item['quantidade'], 'T294_Valor_Custo_Unitario' => $item['custo'],
            'T294_Peso_Kg_Liquido_Unitario' => $cadastro['D001_Peso_Unitario_Kg'], 'T294_Aliquota_Imposto_Importacao' => $cadastro['D149_Imposto_Importacao'], 'T294_Aliquota_IPI' => $cadastro['D149_Importacao_IPI'],
            'T294_Aliquota_PIS' => $cadastro['D149_Importacao_PIS'], 'T294_Aliquota_COFINS' => $cadastro['D149_Importacao_COFINS'],
        ) + $icms;
        if ($origem !== Origem::Estoque) {
            $campos['T294_' . $origem->chave()] = $item['origens'][0];
        }
        $novo = Incluir::item($banco, $campos);
        // O mesmo pedido pode trazer o componente duas vezes; o primeiro já está na T294.
        foreach ($novo === null ? array() : array_diff(array_unique($item['origens']), array($item['origens'][0])) as $outra) {
            if ($banco->executar('INSERT INTO fx_quotation_junta (item, tabela, origem) VALUES (?, ?, ?)', array($novo, $origem->value, $outra)) === false) {
                return null;
            }
        }
        return $novo;
    }

    /** @param list<string> $chaves */
    private static function marcas(array $chaves): string
    {
        return implode(', ', array_fill(0, count($chaves), '?'));
    }

    /** @return array{ok: false, geral: string} */
    private static function recusa(string $motivo): array
    {
        return array('ok' => false, 'geral' => $motivo);
    }
}
