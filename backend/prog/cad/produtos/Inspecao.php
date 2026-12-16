<?php

namespace Fx\Prog\Cad\Produtos;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Prog\Fin\Receber\Titulos;

/**
 * O produto no inspetor da bancada (modelo F, ADR 0053) e na ficha: as fotos, os quadros de
 * ESTOQUE, CUSTOS e PREÇO como o cadastro do legado (cad002 form2Comum) e, no painel, o histórico
 * de movimentações (T001, a aba Histórico do cad002), os pedidos em aberto, os orçamentos e as
 * OC do produto. Tudo da D009 da empresa da sessão.
 */
final class Inspecao
{
    public const LINHAS = 100;

    /** @return array<string, mixed>|null */
    public static function doProduto(Contexto $contexto, string $id): ?array
    {
        if (!ctype_digit($id) || $contexto->banco === null) {
            return null;
        }
        $banco = $contexto->banco;
        $linhas = $banco->consultar(
            'SELECT D001_Codigo_Produto, D001_Descricao_Produto, D001_Codigo_Barras, D001_Flag_Ativo, D037_Unidade, D005_Classificacao_Fiscal, D003_Nome_Linha, D082_Marca,'
            . ' D009_Id, D009_Preco_1, D009_IPV_1, D009_ICF_1, D009_Valor_Custo_Unitario, D009_Valor_Custo_Medio_Unitario, D009_Valor_Custo_Ultima_Compra,'
            . ' D009_Valor_Custo_Tabela, D009_Valor_Preco_Tabela, D009_Data_Atualizacao_Custo_Fornecedor, D009_Data_Atualizacao_Preco_Tabela,'
            . ' D009_Quantidade_Estoque, D009_Quantidade_Estoque_Liquido, D009_Quantidade_Estoque_Loja, D009_Quantidade_Estoque_Fora,'
            . ' D009_Quantidade_Estoque_Similar, D009_Quantidade_OC, D009_Data_Ultima_Entrada, D009_Data_Ultima_Venda'
            . ' FROM D001 LEFT JOIN D049 ON D049_D001_Id = D001_Id LEFT JOIN D009 ON D009_D049_Id = D049_Id AND D009_C004_Id = ' . $contexto->empresa
            . ' LEFT JOIN D037 ON D037_Id = D001_D037_Id LEFT JOIN D005 ON D005_Id = D001_D005_Id LEFT JOIN D003 ON D003_Id = D001_D003_Id'
            . ' LEFT JOIN D082 ON D082_Id = D049_D082_Id'
            . ' WHERE D001_Id = ' . $id . ' LIMIT 1'
        );
        if (!is_array($linhas) || !isset($linhas[0])) {
            return null;
        }
        $p = $linhas[0];
        $texto = static fn (string $coluna): string => trim((string) ($p[$coluna] ?? ''));
        $d009 = $texto('D009_Id');
        $temD009 = ctype_digit($d009);

        // As funções da lista de rotinas do Hardness (D009_Quantidade_Pedido, _Separado_3), como o
        // form2Comum (cad002/form.php:1294). Sem elas na base, os quadros seguem sem as duas linhas.
        $reservas = $temD009 ? $banco->consultar('SELECT D009_Quantidade_Pedido(' . $d009 . ', 1) AS pedido, D009_Quantidade_Separado_3(' . $d009 . ') AS separado') : false;
        $reserva = is_array($reservas) && isset($reservas[0]) ? $reservas[0] : null;

        $preco = (float) ($p['D009_Preco_1'] ?? 0);
        $custo = (float) ($p['D009_Valor_Custo_Unitario'] ?? 0);
        $margem = $preco > 0 && $custo > 0 ? round(($preco - $custo) / $preco * 100, 1) : null;
        $livre = (float) ($p['D009_Quantidade_Estoque_Liquido'] ?? 0);
        $oc = (float) ($p['D009_Quantidade_OC'] ?? 0);

        $secoes = array(
            array('titulo' => 'Estoque', 'linhas' => array_values(array_filter(array(
                array('rotulo' => 'Físico', 'valor' => self::quantidade($p['D009_Quantidade_Estoque'] ?? 0)),
                $reserva !== null ? array('rotulo' => 'Pedidos', 'valor' => self::quantidade($reserva['pedido'] ?? 0)) : null,
                $reserva !== null ? array('rotulo' => 'Separado', 'valor' => self::quantidade($reserva['separado'] ?? 0)) : null,
                array('rotulo' => 'Loja', 'valor' => self::quantidade($p['D009_Quantidade_Estoque_Loja'] ?? 0)),
                array('rotulo' => 'Fora', 'valor' => self::quantidade($p['D009_Quantidade_Estoque_Fora'] ?? 0)),
                array('rotulo' => 'Similares', 'valor' => self::quantidade($p['D009_Quantidade_Estoque_Similar'] ?? 0)),
                array('rotulo' => 'Em compra (OC)', 'valor' => self::quantidade($oc)) + ($oc > 0 ? array('tom' => 'info') : array()),
                array('rotulo' => 'Livre', 'valor' => self::quantidade($livre), 'destaque' => true, 'tom' => $livre > 0 ? 'sucesso' : 'perigo'),
            )))),
            array('titulo' => 'Custos', 'linhas' => array_values(array_filter(array(
                array('rotulo' => 'Última compra', 'valor' => self::custo($p['D009_Valor_Custo_Ultima_Compra'] ?? 0)),
                self::linha('Comprado em', Titulos::data($texto('D009_Data_Ultima_Entrada'))),
                array('rotulo' => 'Médio', 'valor' => self::custo($p['D009_Valor_Custo_Medio_Unitario'] ?? 0)),
                array('rotulo' => 'Tabela', 'valor' => self::custo($p['D009_Valor_Custo_Tabela'] ?? 0)),
                self::linha('Tabela alterada em', Titulos::data($texto('D009_Data_Atualizacao_Custo_Fornecedor'))),
                array('rotulo' => 'Manual', 'valor' => self::custo($p['D009_Valor_Preco_Tabela'] ?? 0)),
                self::linha('Manual alterado em', Titulos::data($texto('D009_Data_Atualizacao_Preco_Tabela'))),
                array('rotulo' => 'ICF', 'valor' => self::custo($p['D009_ICF_1'] ?? 0)),
                array('rotulo' => 'Custo × ICF', 'valor' => self::custo($custo), 'destaque' => true),
            )))),
            array('titulo' => 'Preço', 'linhas' => array_values(array_filter(array(
                array('rotulo' => 'Preço', 'valor' => self::custo($preco)),
                array('rotulo' => 'IPV', 'valor' => number_format((float) ($p['D009_IPV_1'] ?? 0), 6, ',', '.')),
                self::linha('Última venda', Titulos::data($texto('D009_Data_Ultima_Venda'))),
                $margem !== null ? array('rotulo' => 'Margem', 'valor' => number_format($margem, 1, ',', '.') . '%', 'destaque' => true, 'tom' => $margem < 0 ? 'perigo' : 'sucesso') : null,
            )))),
            array('titulo' => 'Produto', 'linhas' => array_values(array_filter(array(
                self::linha('Código', $texto('D001_Codigo_Produto')),
                self::linha('EAN', $texto('D001_Codigo_Barras')),
                self::linha('Unidade', $texto('D037_Unidade')),
                self::linha('NCM', $texto('D005_Classificacao_Fiscal')),
                self::linha('Linha', $texto('D003_Nome_Linha')),
                self::linha('Marca', $texto('D082_Marca')),
            )))),
        );

        $selos = array();
        if ($texto('D001_Flag_Ativo') === 'N') {
            $selos[] = 'Inativo';
        }
        $resumo = array_values(array_filter(array(
            self::linha('Marca', $texto('D082_Marca')),
            self::linha('Unidade', $texto('D037_Unidade')),
            self::linha('NCM', $texto('D005_Classificacao_Fiscal')),
        )));

        $envio = Fotos::envio($contexto, $id);
        return ($envio === null ? array() : array('fotos' => $envio)) + array(
            'cabecalho' => array(
                'titulo' => trim($texto('D001_Codigo_Produto') . ' · ' . $texto('D001_Descricao_Produto'), ' ·'),
                'selos' => $selos,
                'resumo' => $resumo,
            ),
            'imagens' => array_merge(Fotos::lista($contexto, $id), self::imagens($banco, $id, $contexto->dados)),
            'secoes' => $secoes,
            'tabelas' => $temD009 ? array(
                self::movimentacoes($banco, $d009),
                self::pedidos($banco, $d009, $contexto->empresa),
                self::orcamentos($banco, $d009, $contexto->empresa),
                self::compras($banco, $d009),
            ) : array(),
        );
    }

    /**
     * As fotos do produto, como o cad002FotoProduto (CAD002.php:12012): as da T172, guardadas em
     * dados_usuarios/{base}/produtos/{D001}/fotos/{T172_Id}.{extensão} e servidas pelo nginx; sem
     * nenhuma, os links da T144. Vídeo e PDF ficam de fora: aqui só imagem.
     *
     * @return list<array{url: string, titulo: string}>
     */
    public static function imagens(Conexao $banco, string $id, string $dados): array
    {
        $imagens = array();
        $base = basename(rtrim($dados, '/\\'));
        $fotos = $banco->consultar("SELECT T172_Id, T172_Nome_Arquivo FROM T172 WHERE T172_D001_Id = " . $id . " AND IFNULL(T172_Link_Video, '') = '' ORDER BY T172_Nome_Arquivo DESC LIMIT 12");
        foreach (is_array($fotos) ? $fotos : array() as $foto) {
            $extensao = strtolower(pathinfo((string) ($foto['T172_Nome_Arquivo'] ?? ''), PATHINFO_EXTENSION));
            $foto_id = (string) ($foto['T172_Id'] ?? '');
            if ($base === '' || !ctype_digit($foto_id) || !in_array($extensao, array('jpg', 'jpeg', 'png', 'gif', 'webp'), true)) {
                continue;
            }
            $relativo = 'produtos/' . $id . '/fotos/' . $foto_id . '.' . pathinfo((string) $foto['T172_Nome_Arquivo'], PATHINFO_EXTENSION);
            if (!is_file(rtrim($dados, '/\\') . '/' . $relativo)) {
                continue;
            }
            $imagens[] = array('url' => '/hardness3/dados_usuarios/' . rawurlencode($base) . '/' . $relativo, 'titulo' => (string) $foto['T172_Nome_Arquivo']);
        }
        if ($imagens !== array()) {
            return $imagens;
        }
        $links = $banco->consultar('SELECT T144_Url, T144_Descricao FROM T144 WHERE T144_D001_Id = ' . $id . " AND IFNULL(T144_Url, '') <> '' ORDER BY T144_Id LIMIT 12");
        foreach (is_array($links) ? $links : array() as $link) {
            $url = trim((string) ($link['T144_Url'] ?? ''));
            if (preg_match('#^https?://#i', $url) === 1) {
                $imagens[] = array('url' => $url, 'titulo' => trim((string) ($link['T144_Descricao'] ?? '')));
            }
        }
        return $imagens;
    }

    /** A aba Histórico do cad002 (grid.php:1332, case historico): a T001 do produto, da mais nova. */
    private static function movimentacoes(Conexao $banco, string $d009): array
    {
        $linhas = $banco->consultar(
            "SELECT T001_Data_Lancamento, T001_Flag_Operacao, T001_Descricao_Operacao, D006_Codigo_CFOP, T001_Quantidade, T001_Quantidade_Saldo,"
            . " T001_Valor_Custo_Unitario, T001_Valor_Custo_Medio_Unitario, T001_Valor_Preco_Unitario,"
            . " IF(T001_Flag_Operacao IN ('E', 'B', 'N') AND IFNULL(T001_T008_Id, 0) = 0, Forn.D024_Id, Cli.D024_Id) AS codigo,"
            . " IF(T001_Flag_Operacao IN ('E', 'B', 'N') AND IFNULL(T001_T008_Id, 0) = 0, Forn.D024_Nome_Empresa, Cli.D024_Nome_Empresa) AS nome"
            . ' FROM T001 LEFT JOIN D024 AS Forn ON Forn.D024_Id = T001_D024_Id LEFT JOIN D024 AS Cli ON Cli.D024_Id = T001_D024_Id_Cliente'
            . ' LEFT JOIN D006 ON D006_Id = T001_D006_Id'
            . ' WHERE T001_D009_Id = ' . $d009 . ' ORDER BY T001_Data_Lancamento DESC, T001_Id DESC LIMIT ' . self::LINHAS
        );
        return array(
            'id' => 'movimentacoes',
            'titulo' => 'Movimentações',
            'colunas' => array(
                array('rotulo' => 'Data'),
                array('rotulo' => 'Cód.', 'numero' => true),
                array('rotulo' => 'Cliente / fornecedor'),
                array('rotulo' => 'Descrição'),
                array('rotulo' => 'CFOP'),
                array('rotulo' => 'Op.'),
                array('rotulo' => 'Qtde', 'numero' => true),
                array('rotulo' => 'Saldo', 'numero' => true),
                array('rotulo' => 'Custo', 'numero' => true),
                array('rotulo' => 'Médio', 'numero' => true),
                array('rotulo' => 'Preço', 'numero' => true),
            ),
            'linhas' => array_map(static function (array $l): array {
                $operacao = trim((string) ($l['T001_Flag_Operacao'] ?? ''));
                // A saída sai com sinal, como o legado (T001_Quantidade * -1 quando S).
                $quantidade = (float) ($l['T001_Quantidade'] ?? 0) * ($operacao === 'S' ? -1 : 1);
                return array(
                    Titulos::data((string) ($l['T001_Data_Lancamento'] ?? '')),
                    (string) ($l['codigo'] ?? ''),
                    trim((string) ($l['nome'] ?? '')),
                    trim((string) ($l['T001_Descricao_Operacao'] ?? '')),
                    trim((string) ($l['D006_Codigo_CFOP'] ?? '')),
                    $operacao,
                    self::quantidade($quantidade),
                    self::quantidade($l['T001_Quantidade_Saldo'] ?? 0),
                    self::custo($l['T001_Valor_Custo_Unitario'] ?? 0),
                    self::custo($l['T001_Valor_Custo_Medio_Unitario'] ?? 0),
                    // O ajuste e a entrada não têm preço de venda: vazio em vez de 0,0000.
                    (float) ($l['T001_Valor_Preco_Unitario'] ?? 0) > 0 ? self::custo($l['T001_Valor_Preco_Unitario']) : '',
                );
            }, is_array($linhas) ? $linhas : array()),
            // A operação pinta a linha como o gridLinha do legado: E entrada, S saída, B ajuste, C devolução.
            'tons' => array('coluna' => 5, 'valores' => array('E' => 'sucesso', 'S' => 'perigo', 'B' => 'info', 'C' => 'atencao')),
        );
    }

    /**
     * Os pedidos que ainda seguram o produto: os que o D009_Quantidade_Pedido conta, sem a
     * regra de CFOP e de estoque por empresa (cad002 pedidosProduto mostra todos).
     */
    private static function pedidos(Conexao $banco, string $d009, int $empresa): array
    {
        $linhas = $banco->consultar(
            'SELECT T005_Id, T005_Data_Emissao, D024_Nome_Fantasia, C007_Primeiro_Nome, T005_Status_Pedido(T005_Flag_Status, 1) AS situacao,'
            . ' T006_Quantidade, T006_Quantidade_Separacao, T006_Valor_Preco_Unitario, T006_Valor_Total_Preco'
            . ' FROM T006 JOIN T005 ON T005_Id = T006_T005_Id LEFT JOIN D024 ON D024_Id = T005_D024_Id'
            . ' LEFT JOIN C007 ON C007_Id = T005_C007_Id_Vendedor_Interno'
            . ' WHERE T006_D009_Id = ' . $d009 . ' AND T005_C004_Id = ' . $empresa
            . " AND IFNULL(T005_T005_Id_Agrupado, 0) <= 0 AND IFNULL(T005_Flag_Status, '') NOT IN ('4', '5', '7', '8', '11', '26')"
            . ' ORDER BY T005_Id DESC LIMIT ' . self::LINHAS
        );
        return array(
            'id' => 'pedidos',
            'titulo' => 'Pedidos em aberto',
            'colunas' => array(
                array('rotulo' => 'Pedido', 'numero' => true),
                array('rotulo' => 'Emissão'),
                array('rotulo' => 'Cliente'),
                array('rotulo' => 'Vendedor'),
                array('rotulo' => 'Situação'),
                array('rotulo' => 'Qtde', 'numero' => true),
                array('rotulo' => 'Separado', 'numero' => true),
                array('rotulo' => 'Unitário', 'numero' => true),
                array('rotulo' => 'Total', 'numero' => true),
            ),
            'linhas' => array_map(static fn (array $l): array => array(
                (string) ($l['T005_Id'] ?? ''),
                Titulos::data((string) ($l['T005_Data_Emissao'] ?? '')),
                trim((string) ($l['D024_Nome_Fantasia'] ?? '')),
                trim((string) ($l['C007_Primeiro_Nome'] ?? '')),
                trim((string) ($l['situacao'] ?? '')),
                self::quantidade($l['T006_Quantidade'] ?? 0),
                self::quantidade($l['T006_Quantidade_Separacao'] ?? 0),
                self::custo($l['T006_Valor_Preco_Unitario'] ?? 0),
                Titulos::valor($l['T006_Valor_Total_Preco'] ?? 0),
            ), is_array($linhas) ? $linhas : array()),
        );
    }

    /** A aba Orçamentos do cad002 (grid.php, case orcamentosProduto), da empresa da sessão. */
    private static function orcamentos(Conexao $banco, string $d009, int $empresa): array
    {
        $linhas = $banco->consultar(
            'SELECT T003_Id, T003_Data_Emissao, D024_Nome_Fantasia, C007_Primeiro_Nome, T003_Status_Orcamento(T003_Flag_Status_Orcamento) AS situacao,'
            . ' T004_Quantidade, T004_Valor_Preco_Unitario'
            . ' FROM T004 JOIN T003 ON T003_Id = T004_T003_Id LEFT JOIN D024 ON D024_Id = T003_D024_Id'
            . ' LEFT JOIN C007 ON C007_Id = T003_C007_Id_Vendedor_Interno'
            . ' WHERE T004_D009_Id = ' . $d009 . ' AND T003_C004_Id = ' . $empresa
            . ' ORDER BY T003_Data_Emissao DESC, T003_Id DESC LIMIT ' . self::LINHAS
        );
        return array(
            'id' => 'orcamentos',
            'titulo' => 'Orçamentos',
            'colunas' => array(
                array('rotulo' => 'Orçamento', 'numero' => true),
                array('rotulo' => 'Emissão'),
                array('rotulo' => 'Cliente'),
                array('rotulo' => 'Vendedor'),
                array('rotulo' => 'Situação'),
                array('rotulo' => 'Qtde', 'numero' => true),
                array('rotulo' => 'Unitário', 'numero' => true),
            ),
            'linhas' => array_map(static fn (array $l): array => array(
                (string) ($l['T003_Id'] ?? ''),
                Titulos::data((string) ($l['T003_Data_Emissao'] ?? '')),
                trim((string) ($l['D024_Nome_Fantasia'] ?? '')),
                trim((string) ($l['C007_Primeiro_Nome'] ?? '')),
                trim((string) ($l['situacao'] ?? '')),
                self::quantidade($l['T004_Quantidade'] ?? 0),
                self::custo($l['T004_Valor_Preco_Unitario'] ?? 0),
            ), is_array($linhas) ? $linhas : array()),
        );
    }

    /** A aba OC do cad002 (grid.php, case cad002GridOrdemCompraNovo). */
    private static function compras(Conexao $banco, string $d009): array
    {
        $linhas = $banco->consultar(
            "SELECT T224_Id, T224_Data_Emissao, D024_Nome_Empresa, T224_Nome_Status, T225_Quantidade, T225_Quantidade_Pendente_3(T225_Id) AS pendente,"
            . " T225_Valor_Custo_Unitario, IF(T225_Flag_Cancelada = 'S' OR T224_Flag_Status = '11', 'S', 'N') AS cancelado"
            . ' FROM T225 LEFT JOIN T224 ON T224_Id = T225_T224_Id LEFT JOIN D024 ON D024_Id = T224_D024_Id'
            . ' WHERE T225_D009_Id = ' . $d009 . ' ORDER BY T224_Data_Emissao DESC, T225_Id DESC LIMIT ' . self::LINHAS
        );
        return array(
            'id' => 'oc',
            'titulo' => 'OC',
            'colunas' => array(
                array('rotulo' => 'OC', 'numero' => true),
                array('rotulo' => 'Emissão'),
                array('rotulo' => 'Fornecedor'),
                array('rotulo' => 'Situação'),
                array('rotulo' => 'Qtde', 'numero' => true),
                array('rotulo' => 'Pendente', 'numero' => true),
                array('rotulo' => 'Custo', 'numero' => true),
            ),
            'linhas' => array_map(static fn (array $l): array => array(
                (string) ($l['T224_Id'] ?? ''),
                Titulos::data((string) ($l['T224_Data_Emissao'] ?? '')),
                trim((string) ($l['D024_Nome_Empresa'] ?? '')),
                ($l['cancelado'] ?? '') === 'S' ? 'Cancelada' : trim((string) ($l['T224_Nome_Status'] ?? '')),
                self::quantidade($l['T225_Quantidade'] ?? 0),
                self::quantidade($l['pendente'] ?? 0),
                self::custo($l['T225_Valor_Custo_Unitario'] ?? 0),
            ), is_array($linhas) ? $linhas : array()),
        );
    }

    private static function quantidade(mixed $valor): string
    {
        return number_format((float) $valor, 2, ',', '.');
    }

    /** Custo e preço com 4 casas, como o cadastro do legado mostra (0,7900). */
    private static function custo(mixed $valor): string
    {
        return number_format((float) $valor, 4, ',', '.');
    }

    /** @return array{rotulo: string, valor: string}|null */
    private static function linha(string $rotulo, string $valor): ?array
    {
        return trim($valor) === '' ? null : array('rotulo' => $rotulo, 'valor' => trim($valor));
    }
}
