<?php

// Relatório Resumo do vendedor (rel/resumovendedor; prog/rel/ven/grid.php:2370, C029 177): três meses
// até o escolhido, com a cota da programação de vendas, e as semanas e os dias do mês escolhido.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Rel\Resumovendedor\Programacao;

$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);
$pedir = static function (string $aba, array $filtro, ?BancoFalso $banco = null): array {
    $banco ??= new BancoFalso();
    [$status, $lista] = pedirJson('rel', 'resumovendedor', $aba === '' ? '' : 'lista/' . $aba, 'pagina=1&' . http_build_query($filtro), permissoes: array(177), banco: $banco);
    return array($banco->ultima(' Periodo'), $lista, $status, $banco);
};
$novembro = array('Mes' => '11', 'Ano' => '2026');

[$status] = pedirJson('rel', 'resumovendedor', '', 'pagina=1', permissoes: array(164));
exigir($status === 403, 'sem a C029 177 nao le');

// Sem programação, o mês é o do calendário e não há cota.
[$sql, $lista, $status, $banco] = $pedir('', $novembro);
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array(
    'Mês', 'De', 'Até', 'Dias úteis', 'Cota', 'Realizado', '% atingido', 'Clientes atendidos', 'Clientes novos', 'Valor dos novos',
    'Notas emitidas', 'Devoluções', 'Valor devolvido', 'Margem média %', 'Prazo médio',
), 'as colunas: ' . $texto(array_column($lista['colunas'] ?? array(), 'rotulo')));
exigir(array_column($lista['filtros'], 'rotulo') === array('Mês', 'Ano', 'Vendedor', 'Cargo', 'Supervisor'), 'os filtros: ' . $texto($lista['filtros']));
foreach (array("'Setembro 2026'", "'2026-09-01'", "'2026-09-30'", "'2026-10-31'", "'2026-11-01'", "'2026-11-30'", 'NULL AS Cota', 'T007_C004_Id = 3', "T007_Flag_Cancelada <> 'S'") as $trecho) {
    exigir(str_contains($sql, $trecho), "o resumo tem {$trecho}: " . $sql);
}
exigir(array_column($lista['colunas'], 'total') === array(), 'o total é a quarta linha, não o rodapé');

// O ano vira junto; sem escolher, é o mês de hoje.
[$sql] = $pedir('', array('Mes' => '1', 'Ano' => '2026'));
exigir(str_contains($sql, "'2025-11-01'") && str_contains($sql, "'2026-01-31'"), 'janeiro começa em novembro: ' . $sql);
[$sql] = $pedir('', array());
exigir(str_contains($sql, "'" . date('Y-m-01') . "'"), 'sem filtro, o mês atual: ' . $sql);

// Com programação: as datas dela, a cota somada de quem está no filtro, e o começo no ano anterior.
$programa = "12/2025 29/11-28/12 1.000,00\r\n01/2026 29/12-04/01 1.500,50\r\n01/2026 05/01-25/01 2.000,00\r\nrascunho 01/2026 99/99-1/1 7";
$meses = Programacao::ler(array($programa, $programa), 1, 2026);
exigir($meses[2]['inicio'] === '2025-12-29' && $meses[2]['fim'] === '2026-01-25' && $meses[2]['cota'] === 7001.0, 'janeiro da programação: ' . $texto($meses[2]));
exigir($meses[1]['inicio'] === '2025-11-29' && $meses[1]['cota'] === 2000.0, 'dezembro da programação: ' . $texto($meses[1]));
exigir($meses[0]['inicio'] === '2025-11-01' && $meses[0]['fim'] === '2025-11-30' && $meses[0]['cota'] === null, 'novembro sem programação é o do calendário: ' . $texto($meses[0]));
exigir(array_column($meses[2]['semanas'], 'cota') === array(3001.0, 4000.0) && $meses[2]['semanas'][0]['fim'] === '2026-01-04', 'as semanas: ' . $texto($meses[2]['semanas']));
exigir(Programacao::diasUteis('2025-12-29', '2026-01-04') === 5, 'dias úteis são de segunda a sexta');
$semanas = Programacao::ler(array(), 11, 2026)[2]['semanas'];
exigir(count($semanas) === 6 && $semanas[0] === array('inicio' => '2026-11-01', 'fim' => '2026-11-01', 'cota' => null) && $semanas[1]['inicio'] === '2026-11-02' && $semanas[5]['fim'] === '2026-11-30', 'as semanas do calendário: ' . $texto($semanas));
exigir(Programacao::ler(array("11/2026 31/11-30/11 5,00"), 11, 2026)[2]['cota'] === null, 'a data que não existe não entra no SQL');

// Textos com número diferente de semanas: as datas são as do último, e a cota do mês soma todos.
$mes = Programacao::ler(array("11/2026 01/11-15/11 10,00\n11/2026 16/11-22/11 20,00\n11/2026 23/11-30/11 30,00", "11/2026 02/11-15/11 1,00\n11/2026 16/11-29/11 2,00"), 11, 2026)[2];
exigir($mes['inicio'] === '2026-11-02' && $mes['fim'] === '2026-11-29' && $mes['cota'] === 63.0 && array_column($mes['semanas'], 'cota') === array(11.0, 22.0), 'as semanas do último: ' . $texto($mes));
// A virada do ano, nos dois sentidos; a semana que termina antes de começar não entra.
$mes = Programacao::ler(array("12/2025 22/12-28/12 1,00\n12/2025 29/12-02/01 1,00"), 12, 2025)[2];
exigir($mes['inicio'] === '2025-12-22' && $mes['fim'] === '2026-01-02', 'dezembro termina em janeiro: ' . $texto($mes));
$mes = Programacao::ler(array("01/2026 22/12-28/12 1,00\n01/2026 29/12-25/01 1,00\n01/2026 20/01-10/01 9,00"), 1, 2026)[2];
exigir($mes['inicio'] === '2025-12-22' && $mes['fim'] === '2026-01-25' && $mes['cota'] === 2.0, 'janeiro com semana toda em dezembro: ' . $texto($mes));

// O total é um período só: novembro do calendário (até 30/11) e dezembro da programação (desde 29/11)
// se cruzam, e a nota de 30/11 e os dias úteis contam uma vez.
[$sql] = $pedir('', array('Mes' => '1', 'Ano' => '2026'), (new BancoFalso())->quando('C007_Programacao_Vendas', array(array('C007_Programacao_Vendas' => $programa))));
exigir(str_contains($sql, "'Total' AS Nome, '2025-11-01' AS Inicio, '2026-01-25' AS Fim, 60 AS Uteis"), 'o total de ponta a ponta: ' . $sql);
exigir(substr_count($sql, 'WITH ROLLUP') === 1, 'só o cliente novo soma os meses: ' . $sql);

// Os filtros valem na venda, na devolução e na programação.
[$sql, , , $banco] = $pedir('', $novembro + array('Vendedor' => 'ana', 'Cargo' => 'interno', 'Supervisor' => 'bia'));
foreach (array("C007.C007_Primeiro_Nome LIKE '%ana%'", "C007.C007_Cargo LIKE '%interno%'", "Chefe.C007_Primeiro_Nome LIKE '%bia%'") as $trecho) {
    exigir(substr_count($sql, $trecho) === 5 && str_contains($banco->ultima('C007_Programacao_Vendas'), $trecho), "o filtro {$trecho}: " . $sql);
}

// O vendedor de fato só vê os números e a cota dele, em todas as abas.
foreach (array('', 'semanas', 'dias') as $aba) {
    [$sql, , , $banco] = $pedir($aba, $novembro, (new BancoFalso())->quando('SELECT C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V'))));
    exigir(str_contains($sql, 'C007.C007_Id IN (7)') && str_contains($banco->ultima('C007_Programacao_Vendas'), 'C007.C007_Id IN (7)'), "{$aba}: só o dele: " . $sql);
}

[$sql, $lista] = $pedir('semanas', $novembro, (new BancoFalso())->quando('C007_Programacao_Vendas', array(array('C007_Programacao_Vendas' => '11/2026 26/10-08/11 100,00'))));
exigir(array_column($lista['colunas'], 'rotulo') === array('Semana', 'De', 'Até', 'Vendas', 'Devoluções', 'Líquido', 'Cota', '% atingido'), 'as semanas: ' . $texto($lista['colunas']));
exigir(str_contains($sql, "'2026-10-26'") && str_contains($sql, "'2026-11-08'") && !str_contains($sql, "'2026-11-30'"), 'a semana é a da programação: ' . $sql);
[$sql, $lista] = $pedir('dias', $novembro);
exigir(array_column($lista['colunas'], 'rotulo') === array('Dia', '', 'Vendas', 'Devoluções', 'Líquido') && str_contains($sql, "'2026-11-17'"), 'os dias: ' . $texto($lista['colunas']));

echo "ok\n";
