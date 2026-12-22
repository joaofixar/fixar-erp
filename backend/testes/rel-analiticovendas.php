<?php

// Relatório Analítico de vendas (rel/analiticovendas; prog/rel/ven/grid.php:1034, :1379, :1710 e :2036,
// C029 195): vendas por cliente e por produto, em reais e em quantidade, com um mês por coluna.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);
$pedir = static function (string $aba, array $filtro, ?BancoFalso $banco = null): array {
    $banco ??= new BancoFalso();
    [$status, $lista] = pedirJson('rel', 'analiticovendas', $aba === '' ? '' : 'lista/' . $aba, 'pagina=1&' . http_build_query($filtro), permissoes: array(195), banco: $banco);
    return array($banco->ultima(') Venda ON'), $lista, $status, $banco);
};
$periodo = array('Periodo' => '15/10/2026..30/11/2026');
$meses = static fn (int $quantos): array => array_map(static fn (int $n): array => array('Mes' => date('Ym', mktime(0, 0, 0, 10 + $n, 1, 2026))), range(0, $quantos - 1));

[$status, $lista] = pedirJson('rel', 'analiticovendas', '', 'pagina=1', permissoes: array(164));
exigir($status === 403, 'sem a C029 195 nao le');
[, $lista] = $pedir('', array());
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Cliente R$', 'Cliente Qtde', 'Produto R$', 'Produto Qtde'), 'as abas: ' . $texto($lista['abas'] ?? null));

$cliente = array('Código', 'Cliente', 'Cidade', 'UF', 'Vendedor', '10/2026', '11/2026');
$produto = array('Código', 'Descrição', 'Grupo', '10/2026', '11/2026', 'Total Qtde', 'Preço R$', 'Preço médio', 'Mix %');
$abas = array(
    '' => array(array(...$cliente, 'Total R$'), 'T007_Valor_Total', "D024_Flag_Comercial <> 'I'"),
    'clienteqtde' => array(array(...$cliente, 'Total Qtde', 'Total R$'), 'T008_Quantidade', "D024_Flag_Comercial = 'A'"),
    'produto' => array($produto, 'T008_Valor_Total_Preco', "D001_Flag_Ativo = 'S'"),
    'produtoqtde' => array($produto, 'T008_Quantidade', "D001_Flag_Ativo = 'S'"),
);
foreach ($abas as $aba => [$colunas, $valor, $quem]) {
    [$sql, $lista, $status] = $pedir($aba, array());
    exigir($status === 200 && ($lista['pedeFiltro'] ?? false) === true && $sql === '', "{$aba}: sem período não lê: " . $sql);
    $filtros = str_starts_with($aba, 'produto')
        ? array('Vendas (até 24 meses)', 'Código', 'Descrição', 'Grupo')
        : array('Vendas (até 24 meses)', 'Vendedor', 'Supervisor', 'Supervisor 2', 'Cliente', 'Bairro', 'Cidade', 'UF');
    exigir(array_column($lista['filtros'], 'rotulo') === $filtros, "{$aba}: os filtros: " . $texto($lista['filtros']));

    [$sql, $lista] = $pedir($aba, $periodo, (new BancoFalso())->quando('SELECT DISTINCT', $meses(2)));
    exigir(array_column($lista['colunas'], 'rotulo') === $colunas, "{$aba}: as colunas: " . $texto(array_column($lista['colunas'], 'rotulo')));
    foreach (array(
        $quem, "'202610', {$valor}", "'202611', {$valor}", "D006_Flag_Gera_Contas = 'R'", "D006_Flag_Entrada_Saida = 'S'", "D006_Flag_Venda_Compra_Outros = 'V'", "D006_Flag_Devolucao <> 'S'",
        "T007_Flag_Cancelada <> 'S'", "T007_Data_Emissao >= '2026-10-15' AND T007_Data_Emissao < '2026-12-01'",
    ) as $trecho) {
        exigir(str_contains($sql, $trecho), "{$aba}: tem {$trecho}: " . $sql);
    }
    // Uma consulta agrupada, não uma por célula.
    exigir(substr_count($sql, 'FROM T007') === 1, "{$aba}: lê as notas uma vez: " . $sql);

    // Até 24 meses; além disso não consulta.
    foreach (array(24 => false, 25 => true) as $quantos => $recusa) {
        [$sql, $lista] = $pedir($aba, array('Periodo' => '01/10/2026..31/12/2030'), (new BancoFalso())->quando('SELECT DISTINCT', $meses($quantos)));
        exigir(($lista['pedeFiltro'] ?? false) === $recusa && ($sql === '') === $recusa, "{$aba}: {$quantos} meses: " . $sql);
    }

    // O vendedor de fato só vê as vendas da carteira dele.
    [$sql] = $pedir($aba, $periodo, (new BancoFalso())->quando('SELECT C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V'))));
    exigir(str_contains($sql, 'D024_C007_Vendedor_Interno = 7'), "{$aba}: a carteira: " . $sql);
}

// Por produto, os reais são os do item: a nota inteira se repetiria em cada produto dela.
[$sql] = $pedir('produto', $periodo + array('D001_Codigo_Produto' => 'PAR', 'D001_Descricao_Produto' => 'sextavado', 'D003_Nome_Linha' => 'fixa'));
exigir(!str_contains($sql, 'T007_Valor_Total'), 'por produto não soma a nota: ' . $sql);
foreach (array("D001_Codigo_Produto LIKE '%PAR%'", "D001_Descricao_Produto LIKE '%sextavado%'", "D003_Nome_Linha LIKE '%fixa%'") as $trecho) {
    exigir(str_contains($sql, $trecho), "por produto tem {$trecho}: " . $sql);
}

echo "ok\n";
