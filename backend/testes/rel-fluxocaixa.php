<?php

// Relatório Fluxo de Caixa (rel/fluxocaixa; prog/rel/fin/grid.php:647, C029 149): por dia, o que há a
// receber e a pagar, as projeções, o realizado e os saldos corridos.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Servico\Json;

$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);
$pedir = static function (array $filtro): array {
    $banco = new BancoFalso();
    [$status, $lista] = pedirJson('rel', 'fluxocaixa', '', 'pagina=1&' . http_build_query($filtro), permissoes: array(149), banco: $banco);
    return array($banco->ultima(') Fluxo'), $lista, $status, $banco);
};

[$status] = pedirJson('rel', 'fluxocaixa', '', 'pagina=1', permissoes: array(162));
exigir($status === 403, 'sem a C029 149 nao le');

// Sem período não consulta, mesmo com a empresa escolhida.
foreach (array(array(), array('Empresa' => '3'), array('Periodo' => 'xx')) as $filtro) {
    [$sql, $lista, $status] = $pedir($filtro);
    exigir($status === 200 && $sql === '' && ($lista['pedeFiltro'] ?? false) === true, 'sem período pede o filtro: ' . $texto($filtro) . $sql);
}
exigir(array_column($lista['filtros'], 'rotulo') === array('Data', 'Empresa', 'Incluir saldo bancário', 'Incluir títulos em cobrança'), 'os filtros: ' . $texto($lista['filtros']));

$periodo = array('Periodo' => '01/11/2026..30/11/2026');
[$sql, $lista] = $pedir($periodo);
exigir(array_column($lista['colunas'], 'rotulo') === array('Vencimento', 'Dia', 'A receber (+)', 'Projeção (+)', 'A pagar (-)', 'Projeção (-)', 'Saldo projetado', 'Saldo real', 'Recebido (+)', 'Pago (-)', 'Saldo realizado'), 'as colunas: ' . $texto($lista['colunas']));
// O período entra em cada leitura: título, pedido, conta, projeção e lançamento.
exigir(substr_count($sql, "< '2026-12-01'") === 5, 'o período em cada leitura: ' . substr_count($sql, "< '2026-12-01'") . $sql);
foreach (array(
    "IFNULL(T002_Flag_Cancelada, 'N') <> 'S'", "IFNULL(T015_Flag_Cancelada, 'N') <> 'S'", "IFNULL(T002_Flag_Status, '1') <> '2'",
    "T005_Flag_Status = '7'", "IFNULL(T019_Flag_Excluido, 'N') <> 'S'", "D007_Flag_Fluxo_Caixa = 'S'", 'D014_Dia_Vencimento > 0',
) as $trecho) {
    exigir(str_contains($sql, $trecho), 'tem ' . $trecho . ': ' . $sql);
}
exigir(!str_contains($sql, '_C004_Id = 3') && !str_contains($sql, "<> '3'"), 'todas as empresas e a cobrança entram: ' . $sql);

[$sql] = $pedir($periodo + array('Empresa' => '3', 'SaldoBancario' => 'N', 'Cobranca' => 'N'));
foreach (array('T002', 'T005', 'T015', 'T018', 'T019') as $tabela) {
    exigir(str_contains($sql, $tabela . '_C004_Id = 3'), 'a empresa atual na ' . $tabela . ': ' . $sql);
}
exigir(!str_contains($sql, 'FROM D007') && str_contains($sql, "IFNULL(T002_Flag_Status, '1') <> '3'"), 'sem saldo bancário e sem cobrança: ' . $sql);
[$sql] = $pedir($periodo + array('Empresa' => '3'));
exigir(str_contains($sql, 'D007_C004_Id = 3'), 'o saldo bancário é da empresa escolhida: ' . $sql);
// Só a empresa da sessão: outra não entra no SQL.
[$sql] = $pedir($periodo + array('Empresa' => "9' OR 1=1"));
exigir(!str_contains($sql, '1=1') && str_contains($sql, 'T002_C004_Id = 3'), 'empresa de fora vira a da sessão: ' . $sql);

// O CSV usa o mesmo filtro.
$banco = new BancoFalso();
Json::csv(new Fx\Prog\Rel\Fluxocaixa\Tela(), new Fx\Framework\Contexto(banco: $banco, permissoes: array(149), empresa: 3), 'Periodo=' . rawurlencode($periodo['Periodo']) . '&Empresa=3', '');
exigir(str_contains($banco->ultima('FROM T002'), 'T002_C004_Id = 3'), 'o CSV filtra igual: ' . $banco->ultima('FROM T002'));

echo "ok\n";
