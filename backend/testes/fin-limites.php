<?php

// Limite de crédito (fin/limites): a lista dos clientes com limite e saldo, a janela do cliente
// e o Alterar limite (C029 39), com a carteira do vendedor.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fin', 'limites', '', 'pagina=1', permissoes: array(35));
exigir($status === 403, 'sem a C029 39 nao le');

$banco = new BancoFalso();
[$status] = pedirJson('fin', 'limites', '', 'pagina=1', permissoes: array(39), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, "D024_Flag_Cliente = 'S'") && str_contains($sql, 'as SaldoLimite'), 'a lista dos clientes com o saldo do limite: ' . $sql);

$cliente = static fn (array $mais = array()): BancoFalso => (new BancoFalso())
    ->quando('FROM D024 WHERE D024_Id = 8', array($mais + array('D024_Id' => '8', 'D024_Nome_Empresa' => 'ACME LTDA', 'D024_Flag_Liberado' => 'S', 'D024_Valor_Limite' => '500', 'Aberto' => '633.68', 'Vencido' => '0')))
    ->quando('FROM T002 WHERE T002_D024_Id = 8', array(array('T002_Id' => '41', 'T002_Numero_Duplicata' => '1200A', 'T002_Data_Vencimento' => '2027-01-10', 'T002_Valor_Saldo' => '633.68')));
[$status, $janela] = pedirJson('fin', 'limites', 'consulta/cliente', 'id=8', permissoes: array(39), banco: $cliente());
exigir($status === 200 && $janela['saldo'] === '-133,68' && $janela['saldoNegativo'] === true && count($janela['titulos']) === 1, 'a janela do cliente: ' . json_encode($janela));
exigir(array_column($janela['comandos'], 'nome') === array('alterarLimite'), 'o comando');

$banco = $cliente();
[, $alterou] = pedirJson('fin', 'limites', 'comando/alterarLimite', post: array('chave' => '8', 'limite' => '1.000,00', 'liberado' => 'S', 'comercial' => 'ok', 'administracao' => ''), envio: true, permissoes: array(39), banco: $banco);
exigir(($alterou['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "D024_Valor_Limite = '1000.00', D024_Flag_Liberado = 'S'"), 'grava o limite: ' . implode("\n", $banco->passos));
[, $recusa] = pedirJson('fin', 'limites', 'comando/alterarLimite', post: array('chave' => '8', 'limite' => '-1', 'liberado' => 'X'), envio: true, permissoes: array(39), banco: $cliente());
exigir(count($recusa['erros'] ?? array()) === 2, 'recusa campo a campo');

$banco = $cliente()->quando('SELECT C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V')));
pedirJson('fin', 'limites', 'consulta/cliente', 'id=8', permissoes: array(39), banco: $banco);
exigir(str_contains($banco->ultima('FROM D024 WHERE D024_Id = 8'), 'D024_C007_Vendedor_Interno = 7'), 'o vendedor so ve a carteira');

echo "ok\n";
