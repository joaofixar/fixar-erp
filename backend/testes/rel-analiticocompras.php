<?php

// Relatório Analítico de compras (rel/analiticocompras; prog/rel/ven/grid.php:1202, :1541, :1874 e
// :2198, C029 226): compras por fornecedor e por produto, em reais e em quantidade, um mês por coluna.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);
$pedir = static function (string $aba, array $filtro, ?BancoFalso $banco = null): array {
    $banco ??= new BancoFalso();
    [$status, $lista] = pedirJson('rel', 'analiticocompras', $aba === '' ? '' : 'lista/' . $aba, 'pagina=1&' . http_build_query($filtro), permissoes: array(226), banco: $banco);
    return array($banco->ultima(') Soma ON'), $lista, $status, $banco);
};
$periodo = array('Periodo' => '15/10/2026..30/11/2026');
$meses = static fn (int $quantos): array => array_map(static fn (int $n): array => array('Mes' => date('Ym', mktime(0, 0, 0, 10 + $n, 1, 2026))), range(0, $quantos - 1));

// A C029 195, das vendas, não abre as compras.
[$status] = pedirJson('rel', 'analiticocompras', '', 'pagina=1', permissoes: array(195));
exigir($status === 403, 'sem a C029 226 nao le');
[, $lista] = $pedir('', array());
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Fornecedor R$', 'Fornecedor Qtde', 'Produto R$', 'Produto Qtde'), 'as abas: ' . $texto($lista['abas'] ?? null));

$fornecedor = array('Código', 'Fornecedor', 'Cidade', 'UF', 'Comprador', 'Comercial', '10/2026', '11/2026');
$produto = array('Código', 'Descrição', 'Grupo', '10/2026', '11/2026', 'Total Qtde', 'Preço R$', 'Preço médio', 'Mix %');
$abas = array(
    '' => array(array(...$fornecedor, 'Total R$'), 'T013_Valor_Total', "D024_Flag_Fornecedor = 'S'"),
    'fornecedorqtde' => array(array(...$fornecedor, 'Total Qtde', 'Total R$'), 'T014_Quantidade', "D024_Flag_Fornecedor = 'S'"),
    'produto' => array($produto, 'T014_Valor_Total_Custo_Final', "D001_Flag_Ativo = 'S'"),
    'produtoqtde' => array($produto, 'T014_Quantidade', "D001_Flag_Ativo = 'S'"),
);
foreach ($abas as $aba => [$colunas, $valor, $quem]) {
    [$sql, $lista, $status] = $pedir($aba, array());
    exigir($status === 200 && ($lista['pedeFiltro'] ?? false) === true && $sql === '', "{$aba}: sem período não lê: " . $sql);
    $filtros = str_starts_with($aba, 'produto')
        ? array('Compras (até 24 meses)', 'Código', 'Descrição', 'Grupo')
        : array('Compras (até 24 meses)', 'Comprador', 'Supervisor', 'Supervisor 2', 'Fornecedor', 'Bairro', 'Cidade', 'UF', 'Comercial');
    exigir(array_column($lista['filtros'], 'rotulo') === $filtros, "{$aba}: os filtros: " . $texto($lista['filtros']));

    [$sql, $lista] = $pedir($aba, $periodo, (new BancoFalso())->quando('SELECT DISTINCT', $meses(2)));
    exigir(array_column($lista['colunas'], 'rotulo') === $colunas, "{$aba}: as colunas: " . $texto(array_column($lista['colunas'], 'rotulo')));
    foreach (array(
        $quem, "'202610', {$valor}", "'202611', {$valor}", "D006_Flag_Gera_Contas = 'P'", "D006_Flag_Entrada_Saida = 'E'", "D006_Flag_Venda_Compra_Outros = 'C'", "D006_Flag_Devolucao <> 'S'",
        "T013_Flag_Cancelada <> 'S'", "T013_Data_Emissao >= '2026-10-15' AND T013_Data_Emissao < '2026-12-01'",
    ) as $trecho) {
        exigir(str_contains($sql, $trecho), "{$aba}: tem {$trecho}: " . $sql);
    }
    // Uma consulta agrupada, e nada das tabelas de venda (o mix do legado lia a T008).
    exigir(substr_count($sql, 'FROM T013') === 1 && !str_contains($sql, 'T008') && !str_contains($sql, 'T007'), "{$aba}: só as compras: " . $sql);

    foreach (array(24 => false, 25 => true) as $quantos => $recusa) {
        [$sql, $lista] = $pedir($aba, array('Periodo' => '01/10/2026..31/12/2030'), (new BancoFalso())->quando('SELECT DISTINCT', $meses($quantos)));
        exigir(($lista['pedeFiltro'] ?? false) === $recusa && ($sql === '') === $recusa, "{$aba}: {$quantos} meses: " . $sql);
    }

    [$sql] = $pedir($aba, $periodo, (new BancoFalso())->quando('SELECT C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V'))));
    exigir(str_contains($sql, 'D024_C007_Vendedor_Interno = 7'), "{$aba}: a carteira: " . $sql);
}

[$sql] = $pedir('produto', $periodo);
exigir(!str_contains($sql, 'T013_Valor_Total'), 'por produto não soma a nota: ' . $sql);
[$sql] = $pedir('', $periodo + array('D024_Flag_Comercial' => 'I'));
exigir(str_contains($sql, "D024_Flag_Comercial = 'I'"), 'o filtro comercial: ' . $sql);

echo "ok\n";
