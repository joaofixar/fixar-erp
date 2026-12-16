<?php

// Caixa e Bancos novo (fin/caixa): as contas com saldo, a janela da conta com o extrato e o
// saldo corrido a partir do saldo guardado, e os comandos Lançar e Transferir (fin003).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fin', 'caixa', '', 'pagina=1', permissoes: array(35));
exigir($status === 403, 'sem a C029 37 nao le');

$banco = new BancoFalso();
[$status, $lista] = pedirJson('fin', 'caixa', '', 'pagina=1', permissoes: array(37), banco: $banco);
exigir($status === 200 && ($lista['incluir']['permitido'] ?? true) === false, 'a lista abre e nao inclui');
exigir(str_contains($banco->ultima('LIMIT'), 'D007_C004_Id = 3') && str_contains($banco->ultima('LIMIT'), "IFNULL(D007_Flag_Ativo, 'S') = 'S'"), 'so as contas ativas da empresa');

$conta = array(array('D007_Id' => '1', 'D007_Nome_Banco' => 'ITAU', 'D007_Numero_Agencia' => '123', 'D007_Numero_conta' => '4567', 'D007_Valor_Saldo' => '150.00', 'D007_C004_Id' => '3'));
$bancoDaConta = static fn (string $movimento = '50.00'): BancoFalso => (new BancoFalso(array(), '700'))
    ->quando('FROM D007 WHERE D007_Id = 1', $conta)
    ->quando('T019_Data_Lancamento >=', array(array('Movimento' => $movimento)))
    ->quando('FROM T019 LEFT JOIN D014', array(
        array('T019_Id' => '10', 'T019_Data_Lancamento' => '2026-12-01', 'T019_Referente' => 'DUPLI . No. 1', 'T019_Valor_Lancamento' => '80', 'T019_T002_Id' => '41'),
        array('T019_Id' => '11', 'T019_Data_Lancamento' => '2026-12-02', 'T019_Referente' => 'TARIFA', 'T019_Valor_Lancamento' => '-30', 'D014_SubConta' => 'DESPESAS BANCARIAS'),
    ))
    ->quando('FROM D014', array(array('D014_Id' => '9', 'Nome' => 'DESPESAS BANCARIAS')))
    ->quando('FROM D007 LEFT JOIN C004', array(array('D007_Id' => '1', 'D007_Nome_Banco' => 'ITAU'), array('D007_Id' => '2', 'D007_Nome_Banco' => 'CAIXA', 'C004_Nome_Abreviado' => 'FIXAR')))
    ->quando('SELECT D007_C004_Id FROM D007', array(array('D007_C004_Id' => '5')));

$banco = $bancoDaConta();
[$status, $janela] = pedirJson('fin', 'caixa', 'consulta/conta', 'id=1&de=2026-12-01&ate=2026-12-31', permissoes: array(37), banco: $banco);
exigir($status === 200 && $janela['nome'] === 'ITAU' && $janela['saldo'] === '150,00', 'a janela da conta: ' . json_encode($janela));
exigir($janela['saldoAnterior'] === '100,00' && $janela['entradas'] === '80,00' && $janela['saidas'] === '30,00' && $janela['saldoFinal'] === '150,00', 'o resumo do periodo');
exigir($janela['extrato'][0]['id'] === '11' && $janela['extrato'][0]['saldo'] === '150,00' && $janela['extrato'][1]['saldo'] === '180,00', 'o mais novo em cima com o saldo corrido');
exigir($janela['extrato'][1]['origem'] === 'Receber 41' && !isset($janela['saldoDivergente']), 'a origem, sem aviso de divergencia');
exigir(str_contains($banco->ultima('AS Movimento'), "T019_Data_Lancamento >= '2026-12-01'"), 'o anterior e o guardado menos o movimento desde o inicio');
exigir(str_contains($banco->ultima('FROM T019 LEFT JOIN D014'), "BETWEEN '2026-12-01' AND '2026-12-31'"), 'o periodo filtra');
exigir(array_column($janela['comandos'], 'nome') === array('lancar', 'transferir'), 'os comandos da conta, sem Atualizar saldo');
[, $janela] = pedirJson('fin', 'caixa', 'consulta/conta', 'id=1', permissoes: array(37), banco: $bancoDaConta());
exigir($janela['ate'] === date('Y-m-d'), 'sem periodo, os ultimos 30 dias');

[$status] = pedirJson('fin', 'caixa', 'consulta/conta', 'id=99', permissoes: array(37), banco: $bancoDaConta());
exigir($status === 500, 'conta de fora nao abre: ' . $status);

// Conta sem nenhum lançamento (a carga da produção não trouxe a T019): o saldo segue o guardado.
[, $janela] = pedirJson('fin', 'caixa', 'consulta/conta', 'id=1&de=2026-12-01&ate=2026-12-31', permissoes: array(37), banco: (new BancoFalso())->quando('FROM D007 WHERE D007_Id = 1', $conta)->quando('AS Movimento', array(array('Movimento' => '0'))));
exigir($janela['extrato'] === array() && $janela['saldoAnterior'] === '150,00' && $janela['saldoFinal'] === '150,00', 'sem lancamento, anterior e final sao o guardado');
[$status, $recusa] = pedirJson('fin', 'caixa', 'comando/atualizarSaldo', post: array('chave' => '1'), envio: true, permissoes: array(37), banco: $banco = $bancoDaConta());
exigir($banco->passos === array() && ($recusa['ok'] ?? false) !== true, 'nao existe Atualizar saldo: ' . $status);

// Lançar: saída negativa, com a conta do plano.
$banco = $bancoDaConta();
[, $lancou] = pedirJson('fin', 'caixa', 'comando/lancar', post: array('chave' => '1', 'tipo' => 'D', 'data' => '14/12/2026', 'valor' => '12,90', 'descricao' => 'Tarifa', 'plano' => '9', 'observacao' => ''), envio: true, permissoes: array(37), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($lancou['ok'] ?? false) === true && str_contains($passos, "VALUES ('1', '3', '9', '2026-12-14', 'Tarifa', '', '-12.90', '0', '')") && end($banco->passos) === 'COMMIT', 'a saida entra negativa: ' . $passos);
[, $recusa] = pedirJson('fin', 'caixa', 'comando/lancar', post: array('chave' => '1', 'tipo' => 'X', 'data' => '', 'valor' => '0', 'descricao' => '', 'plano' => '77'), envio: true, permissoes: array(37), banco: $bancoDaConta());
exigir(count($recusa['erros'] ?? array()) === 5, 'recusa campo a campo: ' . json_encode($recusa));
$banco = $bancoDaConta();
[, $recusa] = pedirJson('fin', 'caixa', 'comando/lancar', post: array('chave' => '99', 'tipo' => 'C', 'data' => '14/12/2026', 'valor' => '1', 'descricao' => 'x', 'plano' => '9'), envio: true, permissoes: array(37), banco: $banco);
exigir(($recusa['ok'] ?? true) === false && $banco->passos === array(), 'conta de fora nao lanca');

// Transferir: sai da origem e entra no destino, na empresa do destino.
$banco = $bancoDaConta();
[, $transferiu] = pedirJson('fin', 'caixa', 'comando/transferir', post: array('chave' => '1', 'destino' => '2', 'data' => '14/12/2026', 'valor' => '50', 'descricao' => 'TRANSFERENCIA', 'plano' => ''), envio: true, permissoes: array(37), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($transferiu['ok'] ?? false) === true, 'a transferencia anda: ' . json_encode($transferiu));
exigir(str_contains($passos, "VALUES ('1', '3', NULL, '2026-12-14', 'TRANSFERENCIA', '', '-50.00', '0'") && str_contains($passos, "VALUES ('2', '5', NULL, '2026-12-14', 'TRANSFERENCIA', '', '50.00', '1'"), 'origem negativa, destino positivo na empresa dele: ' . $passos);
[, $recusa] = pedirJson('fin', 'caixa', 'comando/transferir', post: array('chave' => '1', 'destino' => '1', 'data' => '14/12/2026', 'valor' => '50', 'descricao' => 'X'), envio: true, permissoes: array(37), banco: $bancoDaConta());
exigir(isset($recusa['erros']['destino']), 'nao transfere para a propria conta');

[$status] = pedirJson('fin', 'caixa', 'comando/lancar', post: array('chave' => '1'), envio: true, permissoes: array(35), banco: $bancoDaConta());
exigir($status === 403, 'sem a C029 37 nao lanca: ' . $status);

// Modelo F (ADR 0053): a conta no inspetor e o EXTRATO no painel.
$banco = $bancoDaConta()->quando('LIMIT 0, 1', array(array('D007_Id' => '1')));
[$status, $inspetor] = pedirJson('fin', 'caixa', 'inspetor/1', permissoes: array(37), banco: $banco);
exigir($status === 200 && array_column($inspetor['secoes'] ?? array(), 'titulo') === array('Conta', 'Últimos 30 dias'), 'o inspetor da conta: ' . $status . json_encode($inspetor));
exigir(($inspetor['tabelas'][0]['id'] ?? '') === 'extrato' && $inspetor['tabelas'][0]['linhas'][0][6] === '150,00', 'o extrato com saldo corrido no painel');

echo "ok\n";
