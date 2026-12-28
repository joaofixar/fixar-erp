<?php

// Pagar do S.R.M. (est/pagar), só leitura: o srm001GridContasPagar (src/hardness3/prog/srm/srm001/grid.php:2227-2411)
// na faixa e, na visão do fornecedor, o srm002GridContasPagarFornecedor (srm002/grid.php:8-191), que é a mesma
// grade filtrada pelo fornecedor. O saldo projetado da T018 sai por consulta. Só a C029 36 (a 139 do legado não existe na produção) vê (srm001/tab.php:66 e 107).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('est', 'pagar', '', 'pagina=1', permissoes: array());
exigir($status === 403, 'sem a C029 36 nao le: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T015', array(array('T015_Id' => '500', 'T015_Data_Vencimento' => '2026-11-10', 'Pagamento' => null, 'T015_Valor_Saldo' => '300')));
[$status, $lista] = pedirJson('est', 'pagar', '', 'pagina=1', permissoes: array(36), banco: $banco);
exigir($status === 200, 'com a 36 le: ' . $status . ' ' . json_encode($lista));
exigir(array_column($lista['colunas'], 'rotulo') === array(
    'ID', 'CNPJ/CPF', 'Cód', 'Fornecedor', 'Conta', 'N. dupli.', 'Parc.', 'Emissão', 'Prazo', 'Vencimento', 'Pagamento', 'Valor', 'Juros',
    'Desconto', 'Pago', 'Total', 'Saldo', 'Portador', 'Centro custo', 'Observação', 'ID nota',
), 'as colunas do srm001GridContasPagar, sem excluir: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
$linha = $lista['linhas'][0];
exigir($linha['chave'] === '500' && $linha['celulas'][9] === '10/11/2026' && $linha['celulas'][10] === '' && $linha['celulas'][16] === '300,00', 'a linha vem pronta: ' . json_encode($linha));
exigir($lista['incluir']['permitido'] === false, 'incluir titulo e no financeiro');
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T015_C004_Id = 3') && str_contains($sql, '(T015_T015_Id_Agrupado <= 0 OR T015_T015_Id_Agrupado IS NULL)'), 'da empresa, sem os agrupados (grid.php:2274-2275): ' . $sql);
// ADR 0049: toda coluna de valor soma (duplicata, juros, desconto, pago, total e saldo).
exigir(str_contains($banco->ultima('fx_totais'), 'T015_Valor_Pago AS') && str_contains($banco->ultima('fx_totais'), 'T015_Valor_Saldo AS'), 'o rodape soma pago e saldo: ' . $banco->ultima('fx_totais'));

// O saldo projetado: a T018 da empresa no período de vencimento (grid.php:2334-2349).
$banco = (new BancoFalso())->quando('FROM T018', array(array('Saldo' => '1250.75')));
[$status, $projetado] = pedirJson('est', 'pagar', 'consulta/projetado', 'T015_Data_Vencimento[0]=01/11/2026&T015_Data_Vencimento[1]=30/11/2026', permissoes: array(36), banco: $banco);
exigir($status === 200 && $projetado === array('projetado' => '1250.75'), 'o projetado: ' . $status . ' ' . json_encode($projetado));
$sql = $banco->ultima('FROM T018');
exigir(str_contains($sql, "T018_C004_Id = '3'") && str_contains($sql, 'T018_Valor_Saldo > 0') && str_contains($sql, 'T018_Ano > 0 AND T018_Mes > 0 AND D014_Dia_Vencimento > 0'), 'a condicao do legado: ' . $sql);
exigir(str_contains($sql, ">= '2026-11-01'") && str_contains($sql, "<= '2026-11-30'"), 'o periodo: ' . $sql);
$banco = (new BancoFalso())->quando('FROM T018', array(array('Saldo' => '9')));
[, $projetado] = pedirJson('est', 'pagar', 'consulta/projetado', 'T015_Data_Vencimento[0]=01/11/2026', permissoes: array(36), banco: $banco);
exigir($projetado === array('projetado' => '9') && str_contains($banco->ultima('FROM T018'), ">= '2026-11-01'") && !str_contains($banco->ultima('FROM T018'), '<='), 'so o inicio: ' . $banco->ultima('FROM T018'));
$banco = new BancoFalso();
[, $projetado] = pedirJson('est', 'pagar', 'consulta/projetado', '', permissoes: array(36), banco: $banco);
exigir($projetado === array('projetado' => '0') && $banco->ultima('FROM T018') === '', 'sem periodo o projetado e zero e nao consulta (grid.php:2350)');
[$status, $projetado] = pedirJson('est', 'pagar', 'consulta/projetado', 'T015_Data_Vencimento[0]=xx', permissoes: array(36), banco: $banco);
exigir($status === 200 && $projetado === array('projetado' => '0') && $banco->ultima('FROM T018') === '', 'data invalida fica fora, como no filtro da lista: ' . $status);
[$status] = pedirJson('est', 'pagar', 'consulta/projetado', 'T015_Data_Vencimento[0]=01/11/2026', permissoes: array(), banco: $banco);
exigir($status === 403, 'sem a 36 nao le o projetado: ' . $status);

// A faixa do S.R.M. e a visão do fornecedor.
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 36), banco: new BancoFalso());
exigir(array_column($srm['abas'] ?? array(), 'rota', 'rotulo') === array('Pagar' => '/fx/est/pagar/'), 'a faixa do S.R.M.: ' . json_encode($srm['abas'] ?? null));
$banco = (new BancoFalso())->quando('FROM D024 WHERE', array(array('1' => '1')));
[$status, $doFornecedor] = pedirJson('est', 'srm', 'filha/pagar/55', 'pagina=1', permissoes: array(181, 36), banco: $banco);
exigir($status === 200 && array_column($doFornecedor['colunas'], 'rotulo') === array_column($lista['colunas'], 'rotulo'), 'o pagar do fornecedor e a mesma grade: ' . $status);
exigir(str_contains($banco->ultima('LIMIT'), "T015_D024_Id = '55'"), 'do fornecedor (srm002/grid.php:56): ' . $banco->ultima('LIMIT'));
[$status] = pedirJson('est', 'srm', 'filha/pagar/55', 'pagina=1', permissoes: array(181), banco: $banco);
exigir($status === 403, 'sem a 36 nao le o pagar do fornecedor: ' . $status);
$banco = (new BancoFalso())->quando('FROM D024', array(array('D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO')));
[, $fornecedor] = pedirJson('est', 'srm', 'consulta/fornecedor', 'id=55', permissoes: array(181, 36), banco: $banco);
exigir(array_column($fornecedor['listas'], 'rotulo') === array('Pagar'), 'as listas do fornecedor: ' . json_encode($fornecedor['listas']));

// A recusa aponta para onde se lança e se baixa hoje (fin/pagar), não para o Hardness.
exigir(str_contains(Fx\Prog\Est\Pagar\Regras::RECUSA, 'Financeiro > Contas a Pagar (nova)'), 'aponta a tela nova');

echo "ok\n";
