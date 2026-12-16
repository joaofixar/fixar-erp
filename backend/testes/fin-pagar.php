<?php

// Contas a Pagar novo (fin/pagar): filas, a C031 do unificado, a janela do título e os comandos
// pagar, estornar e excluir portados do FIN002.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fin', 'pagar', '', 'pagina=1', permissoes: array(35));
exigir($status === 403, 'sem a C029 36 nao le');

$banco = new BancoFalso();
[$status, $lista] = pedirJson('fin', 'pagar', '', 'pagina=1', permissoes: array(36), banco: $banco);
exigir($status === 200, 'a lista abre: ' . $status);
exigir(array_column($lista['abas'], 'rotulo') === array('Em aberto', 'Vencidos', 'Vence hoje', 'Pagos', 'Todos'), 'as filas: ' . json_encode(array_column($lista['abas'] ?? array(), 'rotulo')));
exigir(($lista['incluir']['permitido'] ?? true) === false, 'a lista nao inclui');
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T015_C004_Id = 3') && str_contains($sql, "IFNULL(T015_Flag_Cancelada, 'N') <> 'S'"), 'da empresa e sem cancelado: ' . $sql);
exigir(str_contains($sql, 'T015_T015_Id_Agrupado <= 0') && str_contains($sql, 'ORDER BY T015_Data_Vencimento ASC'), 'sem reparcelado, vencimento mais antigo primeiro');
exigir(!in_array('Empresa', array_column($lista['colunas'], 'rotulo'), true), 'sem unificado nao mostra a empresa');

$banco = new BancoFalso();
[, $lista] = pedirJson('fin', 'pagar', '', 'pagina=1', permissoes: array(36), banco: $banco, hardness: array('C031' => array('contasPagarUnificado' => 'S', 'exibirTitulosPagarAgrupados' => 'S')));
$sql = $banco->ultima('LIMIT');
exigir(!str_contains($sql, 'T015_C004_Id = 3') && !str_contains($sql, 'T015_T015_Id_Agrupado <= 0'), 'unificado le todas as empresas e o reparcelado: ' . $sql);
exigir(in_array('Empresa', array_column($lista['colunas'], 'rotulo'), true), 'unificado mostra a empresa');

foreach (array('vencidos' => 'T015_Data_Vencimento < CURDATE()', 'hoje' => 'T015_Data_Vencimento = CURDATE()', 'pagos' => "T015_Data_Pagamento <> '0000-00-00'") as $fila => $filtro) {
    $banco = new BancoFalso();
    [$status] = pedirJson('fin', 'pagar', 'lista/' . $fila, 'pagina=1', permissoes: array(36), banco: $banco);
    exigir($status === 200 && str_contains($banco->ultima('LIMIT'), $filtro), 'a fila ' . $fila . ' filtra: ' . $banco->ultima('LIMIT'));
}

$aberto = static fn (array $mais = array()): array => array($mais + array(
    'T015_Id' => '51', 'T015_C004_Id' => '3', 'T015_D024_Id' => '8', 'T015_D014_Id' => '2', 'T015_D031_Id' => '4',
    'T015_Observacao' => 'ALUGUEL', 'T015_Observacao_1' => '', 'T015_Numero_Agencia' => '0', 'T015_Numero_Conta' => '', 'T015_Numero_Cheque' => '',
    'T015_Numero_Duplicata' => 'NF 77', 'T015_Valor_Saldo' => '200.00', 'Saldo' => '200.00', 'T015_Data_Pagamento' => null,
    'T015_Valor_Pago' => '0', 'T015_T015_Id_Agrupado' => '0', 'Lancamentos' => '0', 'T015_T013_Id' => '0', 'T015_T007_Id' => '0',
    'T015_Data_Vencimento' => '2026-12-10', 'Situacao' => 'Vencido', 'D024_Nome_Fantasia' => 'IMOBILIARIA',
));
$bancoDoPagar = static fn (array $titulo = array()): BancoFalso => (new BancoFalso(array(), '900'))
    ->quando('FROM D007', array(array('D007_Id' => '1', 'D007_Nome_Banco' => 'ITAU')))
    ->quando('FROM D031', array(array('D031_Id' => '4', 'D031_Portador' => 'BOLETO')))
    ->quando('FOR UPDATE', $aberto($titulo))
    ->quando('FROM T015 LEFT JOIN D024', $aberto($titulo));

// A janela: mesmo formato do receber, com tipo pagar.
$banco = $bancoDoPagar()->quando('FROM T019', array(array('T019_Data_Lancamento' => '2026-12-02', 'T019_Valor_Lancamento' => '-50', 'D007_Nome_Banco' => 'ITAU')));
[$status, $titulo] = pedirJson('fin', 'pagar', 'consulta/titulo', 'id=51', permissoes: array(36), banco: $banco);
exigir($status === 200 && ($titulo['tipo'] ?? '') === 'pagar' && $titulo['cliente'] === 'IMOBILIARIA', 'a janela do titulo: ' . json_encode($titulo));
exigir(str_starts_with($titulo['eventos'][0]['texto'], 'Pago 50,00') && $titulo['eventos'][0]['sinal'] === 'baixa', 'o pagamento negativo aparece como Pago: ' . json_encode($titulo['eventos']));
$conta = array_column($titulo['contaCorrente'], 'valor', 'rotulo');
exigir(($conta['− Pago em 1 vez'] ?? '') === '50,00' && !isset($conta['− Taxas do portador']), 'a conta corrente do pagar, sem taxas: ' . json_encode($titulo['contaCorrente']));
$banco = $bancoDoPagar(array('T015_D024_Id' => '8'))->quando('AS Vencidos', array(array('Quantos' => '3', 'Aberto' => '900', 'Vencidos' => '0', 'Vencido' => '0')));
[, $comResumo] = pedirJson('fin', 'pagar', 'consulta/titulo', 'id=51', permissoes: array(36), banco: $banco);
exigir($comResumo['resumo']['abertos'] === '3 títulos' && $comResumo['resumo']['limite'] === '' && str_contains($banco->ultima('AS Vencidos'), 'T015_D024_Id = 8 AND T015_C004_Id = 3'), 'o resumo do fornecedor, sem limite: ' . json_encode($comResumo['resumo']));
exigir(array_column($titulo['comandos'], 'nome') === array('baixarTitulo', 'alterarTitulo', 'excluir'), 'aberto sem lancamento paga e exclui: ' . json_encode(array_column($titulo['comandos'], 'nome')));
[, $janela] = pedirJson('fin', 'pagar', 'consulta/titulo', 'id=51', permissoes: array(36), banco: $bancoDoPagar(array('T015_T007_Id' => '9')));
exigir(array_column($janela['comandos'], 'nome') === array('baixarTitulo', 'alterarTitulo'), 'o que veio da nota nao exclui');
[, $janela] = pedirJson('fin', 'pagar', 'consulta/titulo', 'id=51', permissoes: array(36), banco: $bancoDoPagar(array('T015_Valor_Pago' => '200', 'T015_Data_Pagamento' => '2026-12-10', 'Lancamentos' => '1')));
exigir(array_column($janela['comandos'], 'nome') === array('estornar', 'alterarTitulo'), 'pago so estorna');

// Pagar parcial com juros e desconto.
$banco = $bancoDoPagar();
[, $pagou] = pedirJson('fin', 'pagar', 'comando/baixarTitulo', post: array('chave' => '51', 'valor' => '150,00', 'juros' => '3', 'desconto' => '1,50', 'portador' => '', 'banco' => '1', 'baixa' => '11/12/2026'), envio: true, permissoes: array(36), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($pagou['ok'] ?? false) === true, 'o pagamento anda: ' . json_encode($pagou));
exigir(str_contains($passos, "INSERT INTO T045") && str_contains($passos, "T015_T045_Id = '900'"), 'o lote liga o titulo');
exigir(str_contains($passos, "VALUES ('1.50', 'DESCONTO', 'D'") && str_contains($passos, "VALUES ('3.00', 'JUROS', 'C'"), 'juros e desconto em T033');
exigir(str_contains($passos, "'2026-12-11', 'DUPLI . No. NF 77', '0', '', '-151.50')"), 'o T019 negativo: valor + juros - desconto: ' . $passos);
exigir(str_contains($passos, "'51', '1', '4', '3', '8', '2', 'ALUGUEL'"), 'banco, portador do titulo, empresa, fornecedor, conta e a observacao no complemento');
exigir(str_contains($passos, "CALL T015_Gravar_Totalizacao('51')") && str_contains($passos, "CALL T015_Baixar_Titulo('51', '2026-12-11')") && end($banco->passos) === 'COMMIT', 'as rotinas da base');

$banco = $bancoDoPagar();
[, $recusa] = pedirJson('fin', 'pagar', 'comando/baixarTitulo', post: array('chave' => '51', 'valor' => '200,01', 'banco' => '1', 'baixa' => '11/12/2026'), envio: true, permissoes: array(36), banco: $banco);
exigir(isset($recusa['erros']['valor']) && end($banco->passos) === 'ROLLBACK', 'acima do saldo desfaz');

$banco = $bancoDoPagar(array('T015_D031_Id' => null));
[, $recusa] = pedirJson('fin', 'pagar', 'comando/baixarTitulo', post: array('chave' => '51', 'valor' => '10', 'banco' => '1', 'baixa' => '11/12/2026'), envio: true, permissoes: array(36), banco: $banco);
exigir(str_contains((string) ($recusa['geral'] ?? ''), 'portador'), 'sem portador nao paga');

$banco = $bancoDoPagar();
[, $recusa] = pedirJson('fin', 'pagar', 'comando/baixarTitulo', post: array('chave' => '51', 'valor' => '10', 'banco' => '7', 'baixa' => '11/12/2026'), envio: true, permissoes: array(36), banco: $banco);
exigir(isset($recusa['erros']['banco']) && $banco->passos === array(), 'banco de fora nao paga');

$banco = $bancoDoPagar();
[, $lote] = pedirJson('fin', 'pagar', 'comando/baixarMarcados', post: array('chaves' => array('51'), 'aba' => '', 'banco' => '1', 'baixa' => '11/12/2026'), envio: true, permissoes: array(36), banco: $banco);
exigir(($lote['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "'-200.00')"), 'marcados pagam o saldo: ' . json_encode($lote));

[$status] = pedirJson('fin', 'pagar', 'comando/estornar', post: array('chave' => '51', 'motivo' => 'x', 'data' => '10/12/2026'), envio: true, permissoes: array(35), banco: $bancoDoPagar());
exigir($status === 403, 'sem a C029 36 nao estorna: ' . $status);

// Estorno: o pago de volta, positivo, no banco do título.
$bancoDoEstorno = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FOR UPDATE', $aberto(array('T015_Valor_Pago' => '151.50', 'T015_D007_Id' => '1', 'T015_Nome_Cliente' => 'IMOBILIARIA')));
$banco = $bancoDoEstorno();
[, $estornou] = pedirJson('fin', 'pagar', 'comando/estornar', post: array('chave' => '51', 'motivo' => 'Pago errado', 'data' => '12/12/2026'), envio: true, permissoes: array(36), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($estornou['ok'] ?? false) === true && str_contains($passos, "'2026-12-12', 'ESTORNO DUPLI . No. NF 77', '151.50', '1', 'Pago errado')"), 'o T019 positivo com o motivo: ' . $passos);
exigir(str_contains($passos, "T015_Data_Pagamento = '0000-00-00'") && str_contains($passos, "CALL T015_Gravar_Totalizacao('51')") && end($banco->passos) === 'COMMIT', 'reabre e recalcula');
$banco = $bancoDoEstorno();
pedirJson('fin', 'pagar', 'comando/estornar', post: array('chave' => '51', 'motivo' => 'x', 'data' => '01/01/2020'), envio: true, permissoes: array(36), banco: $banco, hardness: array('C031' => array('HabilitarDataAtualEstornoPagar' => 'S')));
exigir(str_contains(implode("\n", $banco->passos), "'" . date('Y-m-d') . "', 'ESTORNO"), 'com a C031 o estorno e de hoje');
[, $recusa] = pedirJson('fin', 'pagar', 'comando/estornar', post: array('chave' => '51', 'motivo' => '', 'data' => '12/12/2026'), envio: true, permissoes: array(36), banco: $bancoDoEstorno());
exigir(isset($recusa['erros']['motivo']), 'sem motivo nao estorna');

// Excluir: C029 111, sem lançamento e sem nota; devolve os agrupados.
$bancoDoExcluir = static fn (array $mais = array()): BancoFalso => (new BancoFalso())
    ->quando('FOR UPDATE', array($mais + array('T015_Id' => '51', 'Entrada' => '0', 'Nota' => '0', 'Lancamentos' => '0')));
$banco = $bancoDoExcluir();
[, $excluiu] = pedirJson('fin', 'pagar', 'comando/excluir', post: array('chave' => '51'), envio: true, permissoes: array(36, 111), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($excluiu['ok'] ?? false) === true && str_contains($passos, "T015_Flag_Cancelada = 'S'") && str_contains($passos, "WHERE T015_T015_Id_Agrupado = '51'"), 'exclui e devolve os agrupados: ' . $passos);
[, $recusa] = pedirJson('fin', 'pagar', 'comando/excluir', post: array('chave' => '51'), envio: true, permissoes: array(36), banco: $bancoDoExcluir());
exigir(str_contains((string) ($recusa['geral'] ?? ''), '111'), 'sem a C029 111 nao exclui');
$banco = $bancoDoExcluir(array('Lancamentos' => '1'));
[, $recusa] = pedirJson('fin', 'pagar', 'comando/excluir', post: array('chave' => '51'), envio: true, permissoes: array(36, 111), banco: $banco);
exigir(str_contains((string) ($recusa['geral'] ?? ''), 'lançamentos') && end($banco->passos) === 'ROLLBACK', 'com lancamento nao exclui');
$banco = $bancoDoExcluir(array('Entrada' => '3'));
[, $recusa] = pedirJson('fin', 'pagar', 'comando/excluir', post: array('chave' => '51'), envio: true, permissoes: array(36, 111), banco: $banco);
exigir(str_contains((string) ($recusa['geral'] ?? ''), 'recebida'), 'da entrada de nota nao exclui');

// Incluir e alterar à mão.
$bancoDoCadastro = static fn (array $titulo = array()): BancoFalso => $bancoDoPagar($titulo + array('T015_Valor_Duplicata' => '200', 'T015_D014_Id' => '9'))
    ->quando('FROM D014', array(array('D014_Id' => '9', 'Nome' => 'ALUGUEL')))
    ->quando('FROM D073', array(array('D073_Id' => '2', 'D073_Nome' => 'ADM')))
    ->quando('SELECT D024_Nome_Empresa FROM D024', array(array('D024_Nome_Empresa' => 'IMOBILIARIA LTDA')));
$banco = $bancoDoCadastro();
[, $lista] = pedirJson('fin', 'pagar', '', 'pagina=1', permissoes: array(36), banco: $banco);
exigir(in_array('incluirTitulo', array_column($lista['comandos'] ?? array(), 'nome'), true), 'a lista oferece Incluir titulo');
$banco = $bancoDoCadastro();
[, $incluiu] = pedirJson('fin', 'pagar', 'comando/incluirTitulo', post: array('fornecedor' => '8', 'duplicata' => 'ALUG-12', 'emissao' => '14/12/2026', 'vencimento' => '05/01/2027', 'valor' => '2.500,00', 'portador' => '4', 'plano' => '9', 'centro' => '2', 'codigo' => '123', 'observacao' => ''), envio: true, permissoes: array(36), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($incluiu['ok'] ?? false) === true && str_contains($passos, "VALUES ('8', '4', '9', (SELECT D014_D032_Id FROM D014 WHERE D014_Id = '9'), '2', '3', 'IMOBILIARIA LTDA', 'ALUG-12', '', '2026-12-14', '2027-01-05', '2027-01-05', '2500.00', '2500.00'"), 'o insert da T015: ' . $passos);
exigir(str_contains($passos, 'CALL T015_Gravar_Totalizacao') && end($banco->passos) === 'COMMIT', 'as rotinas');
[, $recusa] = pedirJson('fin', 'pagar', 'comando/incluirTitulo', post: array('fornecedor' => 'x', 'centro' => '99'), envio: true, permissoes: array(36), banco: $bancoDoCadastro());
exigir(count($recusa['erros'] ?? array()) === 8, 'recusa campo a campo: ' . json_encode($recusa));
$banco = $bancoDoCadastro();
[, $alterou] = pedirJson('fin', 'pagar', 'comando/alterarTitulo', post: array('chave' => '51', 'duplicata' => 'NF 77', 'emissao' => '01/12/2026', 'vencimento' => '20/12/2026', 'valor' => '210', 'portador' => '4', 'plano' => '9', 'centro' => ''), envio: true, permissoes: array(36, 191), banco: $banco);
exigir(($alterou['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "T015_D073_Id = NULL") && str_contains(implode("\n", $banco->passos), "T015_Valor_Duplicata = '210.00'"), 'altera: ' . implode("\n", $banco->passos));
[, $recusa] = pedirJson('fin', 'pagar', 'comando/alterarTitulo', post: array('chave' => '51'), envio: true, permissoes: array(36), banco: $bancoDoCadastro());
exigir(str_contains((string) ($recusa['geral'] ?? ''), '191'), 'sem a C029 191 nao altera');

// Renegociar no pagar: os de origem ficam cancelados, histórico em T196/T248.
$banco = (new BancoFalso(array(), '700'))->quando('FOR UPDATE', array(
    array('Id' => '51', 'Pessoa' => '8', 'Empresa' => '3', 'Plano' => '9', 'Grupo' => '1', 'Portador' => '4', 'Duplicata' => 'NF 77', 'Documento' => '', 'NotaId' => '0', 'Saldo' => '200.00', 'Nome' => 'IMOBILIARIA', 'Centro' => '2'),
))->quando('FROM T015 LEFT JOIN D024', $aberto());
[, $dividiu] = pedirJson('fin', 'pagar', 'comando/renegociar', post: array('chaves' => array('51'), 'aba' => '', 'parcelas' => '2', 'vencimento' => '10/01/2027', 'intervalo' => '15'), envio: true, permissoes: array(36), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($dividiu['ok'] ?? false) === true && substr_count($passos, 'INSERT INTO T015 (') === 2 && str_contains($passos, "'51B', '51', CURDATE(), '2027-01-25'"), 'divide em dois: ' . $passos);
exigir(str_contains($passos, 'INSERT INTO T196') && str_contains($passos, "T015_Flag_Cancelada = 'S'") && end($banco->passos) === 'COMMIT', 'cancela o de origem e guarda o historico');

// Modelo F (ADR 0053): indicadores e inspetor do título a pagar.
$banco = (new BancoFalso())->quando('AS VencidosQ', array(array('VencidosQ' => '2', 'VencidosS' => '300', 'HojeQ' => '1', 'HojeS' => '50', 'SeteQ' => '0', 'SeteS' => '0', 'TrintaQ' => '0', 'TrintaS' => '0', 'MesQ' => '0', 'MesS' => '0')));
[, $lista] = pedirJson('fin', 'pagar', '', 'pagina=1', permissoes: array(36), banco: $banco);
$indicadores = $lista['indicadores'] ?? array();
exigir(array_column($indicadores, 'rotulo') === array('Vencidos', 'Hoje', '7 dias', '30 dias', 'Pago no mês'), 'os indicadores do pagar: ' . json_encode($indicadores));
exigir(($indicadores[1]['aba'] ?? '') === 'hoje' && ($indicadores[1]['tom'] ?? '') === 'atencao' && ($indicadores[4]['aba'] ?? '') === 'pagos', 'hoje e pago levam as filas');
$banco = (new BancoFalso())
    ->quando('LIMIT', array(array('T015_Id' => '9')))
    ->quando('FROM T015 LEFT JOIN D024', array(array('T015_Id' => '9', 'Situacao' => 'A vencer', 'Saldo' => '50', 'T015_Valor_Duplicata' => '50', 'T015_Valor_Total' => '50', 'T015_Data_Emissao' => '2026-12-01', 'D024_Nome_Fantasia' => 'FORN')));
[$status, $inspetor] = pedirJson('fin', 'pagar', 'inspetor/9', permissoes: array(36), banco: $banco);
exigir($status === 200 && array_column($inspetor['secoes'] ?? array(), 'titulo') === array('Título', 'Saldo', 'Fornecedor'), 'o inspetor do pagar: ' . json_encode($inspetor));

echo "ok\n";
