<?php

// Relatório Faturamento (rel/faturamento; prog/rel/ven/grid.php:5, C029 164): notas de venda por data,
// perfil, UF, vendedor e departamento.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);
$pedir = static function (string $aba, array $filtro, ?BancoFalso $banco = null): array {
    $banco ??= new BancoFalso();
    [$status, $lista] = pedirJson('rel', 'faturamento', $aba === '' ? '' : 'lista/' . $aba, 'pagina=1&' . http_build_query($filtro), permissoes: array(164), banco: $banco);
    return array($banco->ultima('FROM T007'), $lista, $status);
};
$periodo = array('T007_Data_Emissao' => '01/11/2026..30/11/2026');

[$status] = pedirJson('rel', 'faturamento', '', 'pagina=1', permissoes: array(162));
exigir($status === 403, 'sem a C029 164 nao le');

$medidas = array('Notas emitidas', 'Clientes atendidos', 'Produtos vendidos', 'Quantidade vendida', 'Valor total');
$abas = array(
    '' => array('Emissão', ...$medidas),
    'perfil' => array('Perfil', ...$medidas, '%'),
    'uf' => array('UF', ...$medidas, '%'),
    'vendedor' => array('Vendedor', ...$medidas, '%'),
    'departamento' => array('Departamento', 'Setor', 'Grupo', 'Subgrupo', 'Clientes atendidos', 'Produtos vendidos', 'Quantidade vendida', 'Valor total', '%'),
);
foreach ($abas as $aba => $colunas) {
    // Sem filtro, ou só com o agrupamento, não lê a base inteira.
    [$sql, $lista, $status] = $pedir($aba, array('Agrupar' => 'ano'));
    exigir($status === 200 && $sql === '' && ($lista['pedeFiltro'] ?? false) === true, "{$aba}: sem filtro não lê: " . $sql);
    $filtros = array('Data', 'Expedição', 'Vendedor', 'Empresa');
    if ($aba === '' || $aba === 'departamento') {
        $filtros[] = 'Agrupar por';
    }
    exigir(array_column($lista['filtros'], 'rotulo') === $filtros, "{$aba}: os filtros: " . $texto($lista['filtros']));

    [$sql, $lista] = $pedir($aba, $periodo + array('T007_C004_Id' => '3', 'T007_Flag_Expedicao' => '2', 'C007_Primeiro_Nome' => 'ana'));
    exigir(array_column($lista['colunas'], 'rotulo') === $colunas, "{$aba}: as colunas: " . $texto(array_column($lista['colunas'], 'rotulo')));
    foreach (array(
        "D006.D006_Flag_Venda_Compra_Outros = 'V'", "D006.D006_Flag_Devolucao = 'N'", "T007_Flag_Cancelada <> 'S'",
        "T007_Data_Emissao >= '2026-11-01' AND T007_Data_Emissao < '2026-12-01'", "T007_C004_Id = '3'", "T007_Flag_Expedicao = '2'", "C007_Primeiro_Nome LIKE '%ana%'",
    ) as $trecho) {
        exigir(str_contains($sql, $trecho), "{$aba}: tem {$trecho}: " . $sql);
    }
    exigir(!str_contains($sql, 'D024_C007_Vendedor_Interno'), "{$aba}: quem não é vendedor vê tudo: " . $sql);

    // O vendedor de fato só vê a carteira dele.
    [$sql] = $pedir($aba, $periodo, (new BancoFalso())->quando('C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V'))));
    exigir(str_contains($sql, 'D024_C007_Vendedor_Interno = 7'), "{$aba}: a carteira: " . $sql);
}

// Por data: dia, mês ou ano.
foreach (array('' => array('Emissão', 'GROUP BY T007_Data_Emissao'), 'mes' => array('Mês', "GROUP BY DATE_FORMAT(T007_Data_Emissao, '%Y-%m')"), 'ano' => array('Ano', 'GROUP BY YEAR(T007_Data_Emissao)'), 'x' => array('Emissão', 'GROUP BY T007_Data_Emissao')) as $valor => [$rotulo, $grupo]) {
    [$sql, $lista] = $pedir('', $periodo + array('Agrupar' => $valor));
    exigir($lista['colunas'][0]['rotulo'] === $rotulo && str_contains($sql, $grupo), "por data em {$rotulo}: " . $sql);
}

// Por departamento: o nível escolhido é a última coluna do caminho.
foreach (array('' => 4, 'grupo' => 3, 'setor' => 2, 'departamento' => 1) as $valor => $niveis) {
    [, $lista] = $pedir('departamento', $periodo + array('Agrupar' => $valor));
    exigir(array_slice(array_column($lista['colunas'], 'rotulo'), 0, $niveis + 1) === array(...array_slice($abas['departamento'], 0, $niveis), 'Clientes atendidos'), "departamento por {$valor}: " . $texto(array_column($lista['colunas'], 'rotulo')));
}

// Os valores e o rodapé: clientes não soma, porque o mesmo cliente está em mais de uma linha.
$banco = (new BancoFalso())
    ->quando('fx_totais', array(array('3', '5', '12.50000', '1500.00')))
    ->quando('FROM T007', array(array('Chave' => '9', 'C007_Primeiro_Nome' => 'ANA', 'Notas' => '3', 'Clientes' => '2', 'Itens' => '5', 'Quantidade' => '12.50000', 'Valor' => '1500.00', 'Percentual' => '100.000000')));
[, $lista] = $pedir('vendedor', $periodo, $banco);
exigir(($lista['linhas'][0]['celulas'] ?? null) === array('ANA', '3', '2', '5', '12,50', '1.500,00', '100,00'), 'a linha: ' . $texto($lista['linhas'] ?? null));
exigir(array_column($lista['colunas'], 'total', 'rotulo') === array('Notas emitidas' => '3', 'Produtos vendidos' => '5', 'Quantidade vendida' => '12,50', 'Valor total' => '1.500,00'), 'o rodapé: ' . $texto($lista['colunas']));

echo "ok\n";
