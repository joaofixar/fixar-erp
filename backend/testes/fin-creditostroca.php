<?php

// Créditos Troca (fin/creditostroca): o saldo de crédito troca por cliente, gerado e utilizado
// pelos títulos de portador de crédito antecipado (fin001GridCreditoTrocaCentral), a janela do
// cliente com os lançamentos e o Recalcular (CALL D024_Gravar_Totalizacao). C029 35.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Ir;

[$status] = pedirJson('fin', 'creditostroca', '', 'pagina=1', permissoes: array(39));
exigir($status === 403, 'sem a C029 35 nao le');

$banco = new BancoFalso();
[$status, $lista] = pedirJson('fin', 'creditostroca', '', 'pagina=1', permissoes: array(35), banco: $banco);
$sql = $banco->ultima('LIMIT');
foreach (array("D024_Flag_Ativo = 'S'", "D024_Flag_Cliente = 'S'", "D027_Flag_Credito_Antecipado IN ('2', '4')", "D031_Flag_Credito_Antecipado IN ('2', '4')", "T002_Flag_Cancelada", 'T015_T015_Id_Agrupado') as $trecho) {
    exigir($status === 200 && str_contains($sql, $trecho), 'a lista dos clientes com crédito troca (' . $trecho . '): ' . $sql);
}
exigir(array_column($lista['colunas'] ?? array(), 'rotulo') === array('Código', 'Razão social', 'Nome fantasia', 'CPF/CNPJ', 'Crédito gerado', 'Utilizado', 'Saldo em aberto'), 'as colunas: ' . json_encode(array_column($lista['colunas'] ?? array(), 'rotulo')));
exigir(array_column($lista['filtros'] ?? array(), 'rotulo') === array('Código', 'Razão social', 'Nome fantasia', 'CPF/CNPJ'), 'os filtros: ' . json_encode($lista['filtros'] ?? null));

$cliente = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM D024', array(array('D024_Id' => '8', 'D024_Nome_Empresa' => 'ACME LTDA', 'D024_Nome_Fantasia' => 'ACME', 'Documento' => '12345678000199', 'Credito_Gerado' => '300', 'Credito_Utilizado' => '120.5', 'D024_Valor_Credito_Troca' => '150')))
    ->quando('FROM T002', array(
        array('Origem' => 'R', 'Id' => '41', 'Duplicata' => '1200A', 'Parcela' => '1/1', 'Emissao' => '2026-11-02', 'Vencimento' => '2026-11-30', 'Baixa' => '2026-11-30', 'Total' => '300', 'Saldo' => '0', 'Portador' => 'CRED TROCA', 'Flag_Credito' => '2', 'Observacao' => 'devolução'),
        array('Origem' => 'P', 'Id' => '9', 'Duplicata' => 'P9', 'Parcela' => '1/1', 'Emissao' => '2026-12-01', 'Vencimento' => '2026-12-01', 'Baixa' => '', 'Total' => '120.5', 'Saldo' => '120.5', 'Portador' => 'ABAT TROCA', 'Flag_Credito' => '4', 'Observacao' => ''),
    ));
$banco = $cliente();
[$status, $janela] = pedirJson('fin', 'creditostroca', 'consulta/cliente', 'id=8', permissoes: array(35), banco: $banco);
exigir($status === 200 && $janela['nome'] === 'ACME LTDA' && $janela['gerado'] === '300,00' && $janela['utilizado'] === '120,50' && $janela['saldo'] === '179,50', 'a janela do cliente: ' . json_encode($janela));
exigir(count($janela['lancamentos']) === 2 && $janela['lancamentos'][0]['movimento'] === 'Gerado' && $janela['lancamentos'][1]['movimento'] === 'Utilizado' && $janela['lancamentos'][1]['origem'] === 'Pagar', 'os lançamentos: ' . json_encode($janela['lancamentos']));
$lancamentos = $banco->ultima('FROM T002');
exigir(str_contains($lancamentos, 'T002_D024_Id = 8') && str_contains($lancamentos, 'T015_D024_Id = 8') && str_contains($lancamentos, 'UNION ALL'), 'os lançamentos do cliente nas duas pontas: ' . $lancamentos);
exigir(array_column($janela['comandos'], 'nome') === array('recalcularCreditoTroca'), 'o comando: ' . json_encode($janela['comandos']));
$banco = $cliente();
[, $invalida] = pedirJson('fin', 'creditostroca', 'consulta/cliente', 'id=8%20or%201', permissoes: array(35), banco: $banco);
exigir(isset($invalida['erro']) && $banco->consultas === array(), 'a chave inválida não chega ao SQL');

$banco = $cliente();
[, $recalculou] = pedirJson('fin', 'creditostroca', 'comando/recalcularCreditoTroca', post: array('chave' => '8'), envio: true, permissoes: array(35), banco: $banco);
exigir(($recalculou['ok'] ?? false) === true && in_array("CALL D024_Gravar_Totalizacao('8')", $banco->passos, true), 'recalcula o cliente: ' . json_encode($recalculou) . implode("\n", $banco->passos));
$banco = new BancoFalso();
[, $recusa] = pedirJson('fin', 'creditostroca', 'comando/recalcularCreditoTroca', post: array('chave' => '99'), envio: true, permissoes: array(35), banco: $banco);
exigir(($recusa['ok'] ?? null) !== true && $banco->passos === array(), 'cliente fora da lista não recalcula');

$banco = $cliente();
pedirJson('fin', 'creditostroca', 'consulta/cliente', 'id=8', permissoes: array(35), banco: $banco, hardness: array('C031' => array('separarClientePorEmpresa' => 'S')));
exigir(str_contains($banco->ultima('FROM D024'), "IFNULL(D024_C004_Id,0) = '3'"), 'cliente por empresa: ' . $banco->ultima('FROM D024'));

$menu = require dirname(__DIR__) . '/menu/entradas.php';
$ctr = array_values(array_filter($menu, static fn (array $e): bool => ($e['codigo'] ?? '') === 'CTR'));
exigir(count($ctr) === 1 && ($ctr[0]['tela'] ?? '') === 'fin/creditostroca' && !isset($ctr[0]['legado']) && $ctr[0]['c029'] === 35, 'o menu abre a tela nova');
foreach (array('CTR', 'fin001CreditoTroca') as $codigo) {
    $ir = Ir::resolver($menu, $codigo, static fn () => null);
    exigir(($ir['dados']['tela'] ?? '') === 'fin/creditostroca', 'Ir para ' . $codigo . ': ' . json_encode($ir));
}

echo "ok\n";
