<?php

// Relatório Inventário (rel/inventario; prog/rel/est/grid.php:5, C029 153): o estoque da empresa numa
// data base, com o saldo, o custo escolhido, o total, o crédito de ICMS e o peso.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);
$pedir = static function (array $filtro): array {
    $banco = new BancoFalso();
    [$status, $lista] = pedirJson('rel', 'inventario', '', 'pagina=1&' . http_build_query($filtro), permissoes: array(153), banco: $banco);
    exigir($status === 200, 'le: ' . $status);
    return array($banco->ultima('FROM D009'), $lista);
};
$tem = static function (string $sql, string ...$trechos): void {
    foreach ($trechos as $trecho) {
        exigir(str_contains($sql, $trecho), "tem {$trecho}: " . $sql);
    }
};

[$status] = pedirJson('rel', 'inventario', '', 'pagina=1', permissoes: array(198));
exigir($status === 403, 'sem a C029 153 nao le');

// Sem filtro nenhum não lê a base inteira.
[$sql, $lista] = $pedir(array());
exigir(($lista['pedeFiltro'] ?? false) === true && $sql === '', 'sem filtro não lê: ' . $sql);
exigir(array_column($lista['filtros'], 'rotulo') === array(
    'Data base (um dia)', 'Departamento', 'Setor', 'Grupo', 'Subgrupo', 'Código', 'Descrição', 'Nac/Imp', 'Custo', 'Estoque', 'NCM ST', 'Marca', 'Categoria',
), 'os filtros: ' . $texto(array_column($lista['filtros'], 'rotulo')));

// Numa data passada: o último movimento até a data, e o cadastro de quem não se moveu depois dela.
[$sql, $lista] = $pedir(array('DataBase' => '15/10/2026'));
$tem($sql, 'D009_C004_Id = 3', "T001_Data_Lancamento > '2026-10-15'", "T001_Data_Lancamento <= '2026-10-15'", 'D009_Quantidade_Estoque', 'D009_Valor_Custo_Ultima_Compra', 'T001_Valor_ICMS');
exigir(!str_contains($sql, 'Mes_Anterior'), 'não usa o fechamento do mês anterior: ' . $sql);
$colunas = array('Código', 'NCM', 'Descrição', 'UN', 'Saldo', 'Custo', 'Total custo', 'ICMS créd', 'Peso kg', 'Total kg', 'NCM ST', 'Marca', 'Categoria');
exigir(array_column($lista['colunas'], 'rotulo') === $colunas, 'as colunas: ' . $texto(array_column($lista['colunas'], 'rotulo')));

// A data é uma só: o período e a comparação não servem.
foreach (array('01/10/2026..15/10/2026', '>=15/10/2026', 'xx') as $data) {
    [$sql, $lista] = $pedir(array('DataBase' => $data, 'D082_Marca' => 'SKF'));
    exigir(($lista['pedeFiltro'] ?? false) === true || str_contains($sql, '1 = 0'), "{$data} não lê: " . $sql);
}

// Só com outro filtro vale hoje, e hoje o crédito de ICMS sai zero, como no legado (:113).
[$sql] = $pedir(array('D082_Marca' => 'SKF'));
$tem($sql, "T001_Data_Lancamento <= '" . date('Y-m-d') . "'", 'D082_Marca LIKE');
exigir(!str_contains($sql, 'T001_Valor_ICMS'), 'hoje não busca o ICMS: ' . $sql);

// O custo escolhido.
foreach (array('medio' => 'D009_Valor_Custo_Medio_Unitario', 'tabela' => 'D009_Valor_Custo_Tabela', 'manual' => 'D009_Valor_Preco_Tabela', 'preenchido' => 'D009_Valor_Custo_Compra') as $custo => $coluna) {
    [$sql, $lista] = $pedir(array('DataBase' => '15/10/2026', 'Custo' => $custo));
    $tem($sql, $coluna);
    exigir(in_array('Tipo custo', array_column($lista['colunas'], 'rotulo'), true) === ($custo === 'preenchido'), "{$custo}: o tipo do custo");
}
[, $lista] = $pedir(array('DataBase' => '15/10/2026', 'Custo' => 'sem'));
exigir(array_values(array_diff($colunas, array_column($lista['colunas'], 'rotulo'))) === array('Custo', 'Total custo'), 'sem custo: ' . $texto(array_column($lista['colunas'], 'rotulo')));

foreach (array('positivo' => '> 0', 'zero' => '= 0', 'negativo' => '< 0') as $estoque => $compara) {
    [$sql] = $pedir(array('DataBase' => '15/10/2026', 'Estoque' => $estoque));
    $tem(substr($sql, (int) strrpos($sql, 'WHERE')), $compara);
}

// A origem agrupa os códigos; a categoria lê a coluna que existe (a do legado, D001_Flag_Tipo_Categoria, não).
[$sql] = $pedir(array('DataBase' => '15/10/2026', 'D049_Origem_Mercadoria' => '1;2;6;7', 'D001_Flag_Tipo_Item' => '01', "IFNULL(D149_Flag_ST, 'N')" => 'N'));
$tem($sql, "D049_Origem_Mercadoria = '1' OR", "D049_Origem_Mercadoria = '7'", "D001_Flag_Tipo_Item LIKE '%01%'", "IFNULL(D149_Flag_ST, 'N') = 'N'");

echo "ok\n";
