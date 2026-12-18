<?php

// Contas a Receber novo (fin/receber): as filas pela situação do título, os totais do rodapé,
// a C031 que mostra o reparcelado e a consulta que alimenta a janela livre do título.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fin', 'receber', '', 'pagina=1', permissoes: array(14));
exigir($status === 403, 'sem a C029 35 nao le');

$banco = new BancoFalso();
[$status, $lista] = pedirJson('fin', 'receber', '', 'pagina=1', permissoes: array(35), banco: $banco);
exigir($status === 200, 'a lista abre: ' . $status);
exigir(array_column($lista['abas'], 'rotulo') === array('Em aberto', 'Vencidos', 'Cobrança', 'Perdidos', 'Recebidos', 'Todos'), 'as filas: ' . json_encode(array_column($lista['abas'] ?? array(), 'rotulo')));
exigir(($lista['incluir']['permitido'] ?? true) === false, 'o titulo nasce na nota, a lista nao inclui');
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T002_C004_Id = 3') && str_contains($sql, "IFNULL(T002_Flag_Cancelada, 'N') <> 'S'"), 'da empresa e sem cancelado: ' . $sql);
exigir(str_contains($sql, "T002_Data_Recebimento = '0000-00-00'") && str_contains($sql, "IFNULL(T002_Flag_Status, '1') <> '2'"), 'em aberto, sem o perdido');
exigir(str_contains($sql, 'T002_T002_Id_Agrupado <= 0'), 'sem a C031 o reparcelado fica de fora');
exigir(str_contains($sql, 'ORDER BY T002_Data_Vencimento ASC'), 'o vencimento mais antigo primeiro');
$situacao = array_values(array_filter($lista['colunas'], static fn (array $c): bool => $c['rotulo'] === 'Situação'))[0] ?? array();
exigir(($situacao['tons']['vencido'] ?? '') === 'perigo' && ($situacao['tons']['recebido'] ?? '') === 'sucesso', 'a situacao tem etiqueta: ' . json_encode($situacao));
exigir(str_contains(implode("\n", $banco->consultas), 'SUM('), 'o rodape soma Total, Recebido e Saldo');

$banco = new BancoFalso();
pedirJson('fin', 'receber', '', 'pagina=1', permissoes: array(35), banco: $banco, hardness: array('C031' => array('exibirTitulosReceberAgrupados' => 'S')));
exigir(!str_contains($banco->ultima('LIMIT'), 'T002_T002_Id_Agrupado <= 0'), 'com a C031 o reparcelado aparece');

foreach (array(
    'vencidos' => 'T002_Data_Vencimento < CURDATE()',
    'cobranca' => "T002_Flag_Status = '3'",
    'perdidos' => "T002_Flag_Status = '2'",
    'recebidos' => "T002_Data_Recebimento <> '0000-00-00'",
) as $fila => $filtro) {
    $banco = new BancoFalso();
    [$status] = pedirJson('fin', 'receber', 'lista/' . $fila, 'pagina=1', permissoes: array(35), banco: $banco);
    exigir($status === 200 && str_contains($banco->ultima('LIMIT'), $filtro), 'a fila ' . $fila . ' filtra: ' . $banco->ultima('LIMIT'));
}
exigir(str_contains($banco->ultima('LIMIT'), 'ORDER BY T002_Data_Recebimento DESC'), 'recebidos do mais recente');

// A janela do título: textos prontos, acréscimos e lançamentos (o mais recente primeiro).
$banco = (new BancoFalso())
    ->quando('FROM T002 LEFT JOIN D024', array(array(
        'T002_Id' => '41', 'T002_Numero_Duplicata' => '1200A', 'Situacao' => 'Vencido', 'Saldo' => '90', 'Atraso' => '3',
        'T002_Numero_Parcela' => '1', 'T002_Total_Parcelas' => '3', 'T002_Data_Vencimento' => '2026-12-11',
        'T002_Data_Vencimento_Original' => '2026-12-01', 'T002_Data_Recebimento' => null, 'T002_Valor_Total' => '1234.5',
        'D024_Nome_Fantasia' => 'ACME', 'T007_T005_Id' => '77',
    )))
    ->quando('FROM T020', array(array('T020_Id' => '1', 'T020_Historico' => 'TAXA', 'T020_Valor' => '10', 'T020_Flag_Deb_Cred' => 'D', 'T020_Data_Lancamento' => '2026-12-01')))
    ->quando('FROM T019', array(
        array('T019_Data_Lancamento' => '2026-12-02', 'T019_Valor_Lancamento' => '100', 'D007_Nome_Banco' => 'ITAU', 'D027_Portador' => 'BOLETO'),
        array('T019_Data_Lancamento' => '2026-12-03', 'T019_Valor_Lancamento' => '-100', 'D007_Nome_Banco' => 'ITAU', 'T019_Obs_Estorno' => 'ERRO'),
    ));
[$status, $titulo] = pedirJson('fin', 'receber', 'consulta/titulo', 'id=41', permissoes: array(35), banco: $banco);
exigir($status === 200 && ($titulo['duplicata'] ?? '') === '1200A' && $titulo['parcela'] === '1 de 3', 'a consulta traz o titulo: ' . json_encode($titulo));
exigir($titulo['vencimento'] === '11/12/2026' && $titulo['vencimentoOriginal'] === '01/12/2026' && $titulo['recebimento'] === '', 'datas no formato da tela');
exigir($titulo['valores']['total'] === '1.234,50' && $titulo['atraso'] === '3 dias' && $titulo['pedido'] === '77', 'valores e origem');
exigir($titulo['acrescimos'][0]['tipo'] === 'Desconto', 'o D da T020 e desconto');
exigir(str_starts_with($titulo['eventos'][1]['texto'], 'Estorno de 100,00') && str_contains($titulo['eventos'][1]['texto'], 'ERRO') && $titulo['eventos'][1]['sinal'] === 'estorno', 'o estorno, com o motivo: ' . json_encode($titulo['eventos']));
exigir(array_column($titulo['eventos'], 'sinal') === array('alerta', 'estorno', 'baixa'), 'lancamentos e o vencimento que passou, do mais novo: ' . json_encode($titulo['eventos']));
$conta = array_column($titulo['contaCorrente'], 'valor', 'rotulo');
exigir(($conta['− Recebido em 1 vez'] ?? '') === '100,00' && ($conta['+ Estornado'] ?? '') === '100,00' && ($conta['= Saldo'] ?? '') === '90,00', 'a conta corrente do titulo: ' . json_encode($titulo['contaCorrente']));
exigir($titulo['resumo'] === null && $titulo['percentual'] === 0, 'sem cliente nao ha resumo: ' . json_encode($titulo['resumo']));
exigir(str_contains($banco->ultima('FROM T002 LEFT JOIN D024'), 'T002_C004_Id = 3'), 'so o titulo da empresa');
$comResumo = (new BancoFalso())
    ->quando('FROM T002 LEFT JOIN D024', array(array('T002_Id' => '41', 'T002_D024_Id' => '9', 'Saldo' => '60', 'T002_Valor_Total' => '100', 'T002_Valor_Recebido' => '40', 'T002_Data_Emissao' => '2026-11-01', 'T007_Numero_Nota_Fiscal' => 'A1')))
    ->quando('AS Limite', array(array('Quantos' => '2', 'Aberto' => '160', 'Vencidos' => '1', 'Vencido' => '60', 'Limite' => '150')));
[, $titulo] = pedirJson('fin', 'receber', 'consulta/titulo', 'id=41', permissoes: array(35), banco: $comResumo);
exigir($titulo['resumo']['aberto'] === '160,00' && $titulo['resumo']['livre'] === '-10,00' && $titulo['resumo']['livreNegativo'] === true && $titulo['resumo']['vencidos'] === '1 título', 'o resumo do cliente com limite: ' . json_encode($titulo['resumo']));
exigir(str_contains($comResumo->ultima('AS Limite'), 'T002_D024_Id = 9 AND T002_C004_Id = 3'), 'o resumo e do cliente nesta empresa');
exigir(($titulo['contaCorrente'][5]['rotulo'] ?? '') === '− Recebido sem lançamento' && $titulo['percentual'] === 40, 'recebido sem T019 aparece a parte: ' . json_encode($titulo['contaCorrente']));
exigir(end($titulo['eventos'])['texto'] === 'Título gerado pela NF A1', 'a emissao fecha a linha do tempo');
exigir(str_contains($banco->ultima('FROM T019 LEFT JOIN D007'), "IFNULL(T019_Flag_Excluido, 'N') <> 'S'"), 'sem lancamento excluido');

[$status, $recusa] = pedirJson('fin', 'receber', 'consulta/documento', 'tipo=orcamento&id=9', permissoes: array(35), banco: new BancoFalso());
exigir($status === 500 && str_contains((string) json_encode($recusa), 'pedido'), 'daqui nao se abre orcamento: ' . $status);

[$status] = pedirJson('fin', 'receber', 'consulta/titulo', 'id=x', permissoes: array(35), banco: new BancoFalso());
exigir($status === 500, 'id invalido nao consulta: ' . $status);

// Baixa: o banco ativo, o título aberto da empresa, o lote, T020, T019 e as rotinas da base.
$aberto = static fn (array $mais = array()): array => array($mais + array(
    'T002_Id' => '41', 'T002_C004_Id' => '3', 'T002_D024_Id' => '8', 'T002_D014_Id' => '2', 'T002_D027_Id' => '5',
    'T002_Nome_Cliente' => 'ACME LTDA', 'T002_Numero_Agencia' => '0', 'T002_Numero_Conta' => '', 'T002_Numero_Cheque' => '',
    'T002_Numero_Duplicata' => '1200A', 'T002_Valor_Saldo' => '100.00', 'Saldo' => '100.00', 'T002_Data_Recebimento' => null,
    'T002_Valor_Recebido' => '0', 'T002_T002_Id_Agrupado' => '0',
));
$bancoDaBaixa = static fn (array $titulo = array()): BancoFalso => (new BancoFalso(array(), '900'))
    ->quando('FROM D007', array(array('D007_Id' => '1', 'D007_Nome_Banco' => 'ITAU')))
    ->quando('FROM D027', array(array('D027_Id' => '5', 'D027_Portador' => 'BOLETO')))
    ->quando('FOR UPDATE', $aberto($titulo))
    ->quando('FROM T002 LEFT JOIN D024', $aberto($titulo));

$banco = $bancoDaBaixa();
[, $baixou] = pedirJson('fin', 'receber', 'comando/baixarTitulo', post: array('chave' => '41', 'valor' => '60,00', 'juros' => '2,50', 'desconto' => '', 'portador' => '', 'banco' => '1', 'recebimento' => '10/12/2026', 'baixa' => '11/12/2026'), envio: true, permissoes: array(35), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($baixou['ok'] ?? false) === true, 'a baixa parcial anda: ' . json_encode($baixou));
exigir(str_contains($passos, 'INSERT INTO T045') && str_contains($passos, "T002_T045_Id = '900'"), 'o lote liga o titulo: ' . $passos);
exigir(str_contains($passos, "VALUES ('2.50', 'JUROS', 'C'") && !str_contains($passos, "'DESCONTO'"), 'so os juros viram T020');
exigir(str_contains($passos, "'2026-12-10', 'DUPLI . No. 1200A', '62.50', '1')"), 'o T019 leva valor + juros na data do recebimento: ' . $passos);
exigir(str_contains($passos, "'1', '5', '3', '8', '2', 'ACME LTDA'"), 'banco, portador do titulo, empresa, cliente e conta');
exigir(str_contains($passos, "CALL T002_Gravar_Totalizacao('41')") && str_contains($passos, "CALL T002_Baixar_Titulo('41', '2026-12-11')") && str_contains($passos, "SET T002_Data_Recebimento = '0000-00-00' WHERE T002_Id = '41' AND T002_Data_Recebimento IS NULL"), 'as rotinas da base com a data da baixa');
exigir(str_contains($passos, 'DELETE FROM T103') && end($banco->passos) === 'COMMIT', 'limpa a T103 e confirma');
exigir(!str_contains($passos, 'SET T002_D027_Id'), 'sem a C031 o portador do titulo fica');

$banco = $bancoDaBaixa();
[, $recusa] = pedirJson('fin', 'receber', 'comando/baixarTitulo', post: array('chave' => '41', 'valor' => '100,01', 'banco' => '1', 'recebimento' => '10/12/2026', 'baixa' => '10/12/2026'), envio: true, permissoes: array(35), banco: $banco);
exigir(($recusa['erros']['valor'] ?? '') !== '' && end($banco->passos) === 'ROLLBACK', 'acima do saldo desfaz: ' . json_encode($recusa));

$banco = $bancoDaBaixa(array('T002_D027_Id' => null));
[, $recusa] = pedirJson('fin', 'receber', 'comando/baixarTitulo', post: array('chave' => '41', 'valor' => '10', 'banco' => '1', 'recebimento' => '10/12/2026', 'baixa' => '10/12/2026'), envio: true, permissoes: array(35), banco: $banco);
exigir(str_contains((string) ($recusa['geral'] ?? ''), 'Falta o portador'), 'sem portador nao baixa');

$banco = $bancoDaBaixa();
[, $recusa] = pedirJson('fin', 'receber', 'comando/baixarTitulo', post: array('chave' => '41', 'valor' => '10', 'banco' => '7', 'recebimento' => '10/12/2026', 'baixa' => '10/12/2026'), envio: true, permissoes: array(35), banco: $banco);
exigir(isset($recusa['erros']['banco']) && $banco->passos === array(), 'banco inativo ou de fora nao baixa');

$banco = $bancoDaBaixa();
[, $recusa] = pedirJson('fin', 'receber', 'comando/baixarTitulo', post: array('chave' => '41', 'valor' => '10', 'banco' => '1', 'recebimento' => '10/12/2026', 'baixa' => '10/12/2026'), envio: true, permissoes: array(35), banco: $banco, hardness: array('C031' => array('baixaTitulos' => 'S')));
exigir(str_contains((string) ($recusa['geral'] ?? ''), 'personalizada'), 'a baixa personalizada fica no legado');

$banco = $bancoDaBaixa();
pedirJson('fin', 'receber', 'comando/baixarTitulo', post: array('chave' => '41', 'valor' => '10', 'portador' => '5', 'banco' => '1', 'recebimento' => '10/12/2026', 'baixa' => '10/12/2026'), envio: true, permissoes: array(35), banco: $banco, hardness: array('C031' => array('atualizaPortadorPagamentoTitulo' => 'S')));
exigir(str_contains(implode("\n", $banco->passos), "UPDATE T002 SET T002_D027_Id = '5'"), 'com a C031 o portador da baixa vai para o titulo');

// C029 267: hoje e no banco do usuário, sem escolher data.
$banco = $bancoDaBaixa();
pedirJson('fin', 'receber', 'comando/baixarTitulo', post: array('chave' => '41', 'valor' => '10', 'banco' => '1', 'recebimento' => '01/01/2020', 'baixa' => '01/01/2020'), envio: true, permissoes: array(35, 267), banco: $banco);
exigir(str_contains($banco->ultima('FROM D007'), 'C007_D007_Id FROM C007 WHERE C007_Id = 7'), 'o banco do usuario');
exigir(str_contains($banco->ultima('FROM D007'), 'NOT EXISTS (SELECT 1 FROM C007 WHERE C007_Id = 7 AND IFNULL(C007_D007_Id, 0) > 0)'), 'usuario sem banco ve todos os ativos');
exigir(str_contains(implode("\n", $banco->passos), "'" . date('Y-m-d') . "', 'DUPLI"), 'a data e hoje');

// Baixar marcados: o saldo inteiro de cada um.
$banco = $bancoDaBaixa();
[, $lote] = pedirJson('fin', 'receber', 'comando/baixarMarcados', post: array('chaves' => array('41'), 'aba' => '', 'banco' => '1', 'recebimento' => '10/12/2026', 'baixa' => '10/12/2026'), envio: true, permissoes: array(35), banco: $banco);
exigir(($lote['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "'100.00', '1')"), 'o lote baixa o saldo: ' . json_encode($lote));

[$status] = pedirJson('fin', 'receber', 'comando/estornar', post: array('chave' => '41', 'motivo' => 'x', 'data' => '10/12/2026'), envio: true, permissoes: array(14), banco: $bancoDaBaixa());
exigir($status === 403, 'sem a C029 35 nao estorna: ' . $status);

// Estorno: o recebido de volta, negativo, com o motivo; recusa em bancos diferentes.
$bancoDoEstorno = static fn (string $bancos = '1'): BancoFalso => (new BancoFalso())
    ->quando('FOR UPDATE', $aberto(array('T002_Valor_Recebido' => '62.50')))
    ->quando('COUNT(DISTINCT T019_D007_Id)', array(array('Bancos' => $bancos, 'Ultimo' => '77')))
    ->quando('WHERE T019_Id', array(array('T019_D007_Id' => '1', 'T019_D027_Id' => '5')))
    ->quando('FROM T002 LEFT JOIN D024', $aberto(array('T002_Valor_Recebido' => '62.50')));
$banco = $bancoDoEstorno();
[, $estornou] = pedirJson('fin', 'receber', 'comando/estornar', post: array('chave' => '41', 'motivo' => 'Cheque devolvido', 'data' => '12/12/2026'), envio: true, permissoes: array(35), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($estornou['ok'] ?? false) === true, 'o estorno anda: ' . json_encode($estornou));
exigir(str_contains($passos, "'2026-12-12', 'ESTORNO DUPLI . No. 1200A', '-62.50', '0', 'Cheque devolvido', '5')"), 'o T019 negativo com o motivo: ' . $passos);
exigir(str_contains($passos, "T002_Data_Recebimento = '0000-00-00'") && str_contains($passos, "CALL T002_Gravar_Totalizacao('41')") && end($banco->passos) === 'COMMIT', 'reabre e recalcula');

$banco = $bancoDoEstorno('2');
[, $recusa] = pedirJson('fin', 'receber', 'comando/estornar', post: array('chave' => '41', 'motivo' => 'x', 'data' => '12/12/2026'), envio: true, permissoes: array(35), banco: $banco);
exigir(str_contains((string) ($recusa['geral'] ?? ''), 'bancos diferentes') && end($banco->passos) === 'ROLLBACK', 'bancos diferentes nao estorna');

[, $recusa] = pedirJson('fin', 'receber', 'comando/estornar', post: array('chave' => '41', 'motivo' => ' ', 'data' => '12/12/2026'), envio: true, permissoes: array(35), banco: $bancoDoEstorno());
exigir(isset($recusa['erros']['motivo']), 'sem motivo nao estorna');

$banco = $bancoDoEstorno();
pedirJson('fin', 'receber', 'comando/estornar', post: array('chave' => '41', 'motivo' => 'x', 'data' => '01/01/2020'), envio: true, permissoes: array(35), banco: $banco, hardness: array('C031' => array('HabilitarDataAtualEstornoReceber' => 'S')));
exigir(str_contains(implode("\n", $banco->passos), "'" . date('Y-m-d') . "', 'ESTORNO"), 'com a C031 o estorno e de hoje');

// A janela traz os comandos pelo estado do título.
[, $janela] = pedirJson('fin', 'receber', 'consulta/titulo', 'id=41', permissoes: array(35), banco: $bancoDaBaixa());
exigir(array_column($janela['comandos'] ?? array(), 'nome') === array('baixarTitulo', 'alterarTitulo', 'cancelar', 'registrarCobranca'), 'aberto sem lancamento baixa e cancela: ' . json_encode(array_column($janela['comandos'] ?? array(), 'nome')));
[, $janela] = pedirJson('fin', 'receber', 'consulta/titulo', 'id=41', permissoes: array(35), banco: $bancoDaBaixa(array('T002_Valor_Recebido' => '10', 'Lancamentos' => '1')));
exigir(array_column($janela['comandos'], 'nome') === array('baixarTitulo', 'estornar', 'alterarTitulo', 'registrarCobranca'), 'parcial baixa e estorna');
[, $janela] = pedirJson('fin', 'receber', 'consulta/titulo', 'id=41', permissoes: array(35), banco: $bancoDaBaixa(array('T002_Valor_Recebido' => '100', 'T002_Data_Recebimento' => '2026-12-10', 'Lancamentos' => '1')));
exigir(array_column($janela['comandos'], 'nome') === array('estornar', 'alterarTitulo', 'registrarCobranca'), 'recebido so estorna');

// Cancelar: C029 190, sem lançamento; motivo, T020 CANCELADO pelo total e a marca.
$bancoDoCancelar = static fn (string $lancamentos = '0', string $agrupado = '0'): BancoFalso => (new BancoFalso())
    ->quando('FOR UPDATE', array(array('T002_Id' => '41', 'T002_Valor_Total' => '100.00', 'Agrupado' => $agrupado, 'Lancamentos' => $lancamentos)))
    ->quando('FROM T002 LEFT JOIN D024', $aberto());
$banco = $bancoDoCancelar();
[, $cancelou] = pedirJson('fin', 'receber', 'comando/cancelar', post: array('chave' => '41', 'motivo' => 'Nota devolvida'), envio: true, permissoes: array(35, 190), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($cancelou['ok'] ?? false) === true && str_contains($passos, "T002_Motivo_Cancelamento = 'Nota devolvida'"), 'cancela com motivo: ' . json_encode($cancelou));
exigir(str_contains($passos, "'100.00', 'D', 'CANCELADO')") && str_contains($passos, "T002_Flag_Cancelada = 'S'") && end($banco->passos) === 'COMMIT', 'o total vira desconto e marca');
[, $recusa] = pedirJson('fin', 'receber', 'comando/cancelar', post: array('chave' => '41', 'motivo' => 'x'), envio: true, permissoes: array(35), banco: $bancoDoCancelar());
exigir(str_contains((string) ($recusa['geral'] ?? ''), '190'), 'sem a C029 190 nao cancela');
$banco = $bancoDoCancelar('2');
[, $recusa] = pedirJson('fin', 'receber', 'comando/cancelar', post: array('chave' => '41', 'motivo' => 'x'), envio: true, permissoes: array(35, 190), banco: $banco);
exigir(str_contains((string) ($recusa['geral'] ?? ''), 'estorne') && end($banco->passos) === 'ROLLBACK', 'com lancamento nao cancela');

// Incluir título à mão: o cliente, a taxa do portador, as rotinas e a T002A.
$bancoDoCadastro = static fn (array $titulo = array()): BancoFalso => (new BancoFalso(array(), '555'))
    ->quando('FROM D027', array(array('D027_Id' => '5', 'D027_Portador' => 'BOLETO')))
    ->quando('FROM D014', array(array('D014_Id' => '9', 'Nome' => 'VENDAS')))
    ->quando('SELECT D024_Nome_Empresa FROM D024', array(array('D024_Nome_Empresa' => 'ACME LTDA')))
    ->quando('FROM T002 LEFT JOIN D024', $aberto($titulo + array('T002_Valor_Duplicata' => '100', 'T002_D027_Id' => '5', 'T002_D014_Id' => '9')));
$banco = $bancoDoCadastro();
[, $lista] = pedirJson('fin', 'receber', '', 'pagina=1', permissoes: array(35), banco: $banco);
exigir(in_array('incluirTitulo', array_column($lista['comandos'] ?? array(), 'nome'), true), 'a lista oferece Incluir titulo: ' . json_encode(array_column($lista['comandos'] ?? array(), 'nome')));
$banco = $bancoDoCadastro();
[, $incluiu] = pedirJson('fin', 'receber', 'comando/incluirTitulo', post: array('cliente' => '8', 'duplicata' => 'AV-1', 'documento' => '', 'emissao' => '14/12/2026', 'vencimento' => '14/01/2027', 'valor' => '1.000,00', 'portador' => '5', 'plano' => '9', 'observacao' => 'avulso'), envio: true, permissoes: array(35), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($incluiu['ok'] ?? false) === true && ($incluiu['chave'] ?? '') === '555', 'inclui: ' . json_encode($incluiu));
exigir(str_contains($passos, "VALUES ('8', '5', '9', (SELECT D014_D032_Id FROM D014 WHERE D014_Id = '9'), '3', 'ACME LTDA', 'AV-1', '', '2026-12-14', '2027-01-14', '2027-01-14', '0000-00-00', '1000.00', '1000.00'"), 'o insert da T002: ' . $passos);
exigir(str_contains($passos, "'T'") && str_contains($passos, "CALL T002_Gravar_Totalizacao('555')") && str_contains($passos, 'INSERT INTO T002A') && end($banco->passos) === 'COMMIT', 'taxa do portador, rotinas e T002A');
[, $recusa] = pedirJson('fin', 'receber', 'comando/incluirTitulo', post: array('cliente' => '', 'duplicata' => '', 'emissao' => 'x', 'vencimento' => '', 'valor' => '0', 'portador' => '77', 'plano' => ''), envio: true, permissoes: array(35), banco: $bancoDoCadastro());
exigir(count($recusa['erros'] ?? array()) === 7, 'recusa campo a campo: ' . json_encode($recusa));

// Alterar: C029 190; com recebimento o valor não muda.
$banco = $bancoDoCadastro();
[, $alterou] = pedirJson('fin', 'receber', 'comando/alterarTitulo', post: array('chave' => '41', 'duplicata' => '1200A', 'documento' => '', 'emissao' => '01/12/2026', 'vencimento' => '20/12/2026', 'valor' => '120', 'portador' => '5', 'plano' => '9', 'observacao' => ''), envio: true, permissoes: array(35, 190), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($alterou['ok'] ?? false) === true && str_contains($passos, "T002_Valor_Duplicata = '120.00' WHERE T002_Id = '41'") && str_contains($passos, "CALL T002_Baixar_Titulo('41'") && !str_contains($passos, 'T002A'), 'altera e recalcula: ' . $passos);
[, $recusa] = pedirJson('fin', 'receber', 'comando/alterarTitulo', post: array('chave' => '41'), envio: true, permissoes: array(35), banco: $bancoDoCadastro());
exigir(str_contains((string) ($recusa['geral'] ?? ''), '190'), 'sem a C029 190 nao altera');
$banco = $bancoDoCadastro(array('T002_Valor_Recebido' => '10'));
pedirJson('fin', 'receber', 'comando/alterarTitulo', post: array('chave' => '41', 'duplicata' => '1200A', 'emissao' => '01/12/2026', 'vencimento' => '20/12/2026', 'valor' => '999', 'portador' => '5', 'plano' => '9'), envio: true, permissoes: array(35, 190), banco: $banco);
exigir(!str_contains(implode("\n", $banco->passos), 'T002_Valor_Duplicata ='), 'com recebimento o valor fica');

// Renegociar: dois títulos do mesmo cliente em 3 parcelas, com acréscimo repartido.
$doisTitulos = static fn (string $pessoa2 = '8'): BancoFalso => (new BancoFalso(array(), '600'))
    ->quando('FROM D027', array(array('D027_Id' => '5', 'D027_Portador' => 'BOLETO')))
    ->quando('_Id_Agrupado, 0) <= 0', array(
        array('Id' => '41', 'Pessoa' => '8', 'Empresa' => '3', 'Plano' => '9', 'Grupo' => '1', 'Portador' => '5', 'Duplicata' => '1200A', 'Documento' => '1200', 'NotaId' => '0', 'Saldo' => '60.00', 'Nome' => 'ACME LTDA', 'Comissao' => '0'),
        array('Id' => '42', 'Pessoa' => $pessoa2, 'Empresa' => '3', 'Plano' => '9', 'Grupo' => '1', 'Portador' => '5', 'Duplicata' => '1200B', 'Documento' => '1200', 'NotaId' => '0', 'Saldo' => '40.00', 'Nome' => 'ACME LTDA', 'Comissao' => '0'),
    ))
    ->quando('FROM T002 LEFT JOIN D024', $aberto());
exigir(Fx\Prog\Fin\Receber\Renegociacao::repartir(100, 3) === array(33.33, 33.33, 33.34), 'reparte com os centavos na ultima');
$banco = $doisTitulos();
[, $renegociou] = pedirJson('fin', 'receber', 'comando/renegociar', post: array('chaves' => array('41', '42'), 'aba' => '', 'parcelas' => '3', 'vencimento' => '10/01/2027', 'intervalo' => '30', 'portador' => '', 'acrescimo' => '3,00', 'desconto' => ''), envio: true, permissoes: array(35), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($renegociou['ok'] ?? false) === true, 'renegocia: ' . json_encode($renegociou));
exigir(str_contains((string) $banco->ultima('T002_Id IN'), 'FOR UPDATE'), 'renegociar trava os titulos');
exigir(substr_count($passos, 'INSERT INTO T002 (') === 3 && str_contains($passos, "'1200A', '1200', CURDATE(), '2027-01-10', '2027-01-10', '33.33'") && str_contains($passos, "'1200C', '1200', CURDATE(), '2027-03-11', '2027-03-11', '33.34'"), 'tres parcelas com letras e intervalo: ' . $passos);
exigir(substr_count($passos, "'Acréscimo reparcelamento', '1.00', 'C'") === 3 && !str_contains($passos, 'Desconto reparcelamento'), 'o acrescimo repartido');
exigir(str_contains($passos, 'INSERT INTO T166') && substr_count($passos, 'INSERT INTO T244') === 5, 'historico e ligacoes');
exigir(str_contains($passos, "T002_T002_Id_Agrupado = '600'") && substr_count($passos, 'UPDATE T002 SET T002_Data_Recebimento = CURDATE()') === 2 && end($banco->passos) === 'COMMIT', 'os de origem presos ao ultimo novo');
$banco = $doisTitulos();
pedirJson('fin', 'receber', 'comando/renegociar', post: array('chaves' => array('41', '42'), 'aba' => '', 'parcelas' => '1', 'vencimento' => '10/01/2027', 'intervalo' => '30'), envio: true, permissoes: array(35), banco: $banco);
exigir(str_contains(implode("\n", $banco->passos), "'AG 1200A,1200B'"), 'uma parcela agrupa');
$banco = $doisTitulos('9');
[, $recusa] = pedirJson('fin', 'receber', 'comando/renegociar', post: array('chaves' => array('41', '42'), 'aba' => '', 'parcelas' => '2', 'vencimento' => '10/01/2027', 'intervalo' => '30'), envio: true, permissoes: array(35), banco: $banco);
exigir(str_contains((string) ($recusa['geral'] ?? ''), 'mesmo cliente') && end($banco->passos) === 'ROLLBACK', 'clientes diferentes nao');
[, $recusa] = pedirJson('fin', 'receber', 'comando/renegociar', post: array('chaves' => array('41'), 'aba' => '', 'parcelas' => '0', 'vencimento' => '', 'intervalo' => '0'), envio: true, permissoes: array(35), banco: $doisTitulos());
exigir(count($recusa['erros'] ?? array()) === 3, 'recusa campo a campo: ' . json_encode($recusa));

// Simular renegociação (o Simular da Cobranças antiga): as mesmas parcelas, sem gravar nada.
$simular = array('chaves' => array('41', '42'), 'aba' => '', 'parcelas' => '3', 'vencimento' => '10/01/2027', 'intervalo' => '30', 'portador' => '', 'acrescimo' => '3,00', 'desconto' => '');
$daLista = array_column(pedirJson('fin', 'receber', 'lista/cobranca', 'pagina=1', permissoes: array(35), banco: new BancoFalso())[1]['comandos'] ?? array(), null, 'nome');
exigir(($daLista['simularRenegociacao']['onde'] ?? '') === 'selecao' && ($daLista['simularRenegociacao']['leitura'] ?? false) === true && !isset($daLista['renegociar']['leitura']) && array_column($daLista['simularRenegociacao']['campos'] ?? array(), 'id') === array_column($daLista['renegociar']['campos'] ?? array(), 'id'), 'o simular pede os campos do renegociar: ' . json_encode($daLista['simularRenegociacao'] ?? null));
$banco = $doisTitulos();
[, $simulou] = pedirJson('fin', 'receber', 'comando/simularRenegociacao', post: $simular, envio: true, permissoes: array(35), banco: $banco);
exigir(($simulou['ok'] ?? false) === true && $banco->passos === array(), 'simula sem escrever: ' . json_encode($simulou) . ' ' . json_encode($banco->passos));
exigir(($simulou['mensagem'] ?? '') === "Simulação; nada foi gravado. 2 títulos de ACME LTDA, saldo 100,00, em 3 parcelas:\n1/3 · 10/01/2027 · 34,33\n2/3 · 09/02/2027 · 34,33\n3/3 · 11/03/2027 · 34,34\nTotal 103,00", 'as parcelas simuladas: ' . json_encode($simulou['mensagem'] ?? null));
exigir(!str_contains((string) $banco->ultima('T002_Id IN'), 'FOR UPDATE'), 'simular nao trava os titulos');
$banco = $doisTitulos('9');
[, $recusa] = pedirJson('fin', 'receber', 'comando/simularRenegociacao', post: $simular, envio: true, permissoes: array(35), banco: $banco);
exigir(($recusa['geral'] ?? '') === 'Só se renegociam juntos títulos do mesmo cliente.' && $banco->passos === array(), 'simular recusa como o renegociar: ' . json_encode($recusa));
$banco = $doisTitulos();
[, $recusa] = pedirJson('fin', 'receber', 'comando/simularRenegociacao', post: array('chaves' => array('41'), 'parcelas' => '0', 'vencimento' => '', 'intervalo' => '0'), envio: true, permissoes: array(35), banco: $banco);
exigir(count($recusa['erros'] ?? array()) === 3 && $banco->passos === array(), 'simular recusa campo a campo: ' . json_encode($recusa));
$banco = $doisTitulos();
[, $recusa] = pedirJson('fin', 'receber', 'comando/simularRenegociacao', post: $simular, envio: true, permissoes: array(157), banco: $banco);
exigir(($recusa['geral'] ?? $recusa['erro'] ?? '') !== '' && ($recusa['ok'] ?? null) !== true && $banco->passos === array(), 'sem a 35 nao simula: ' . json_encode($recusa));

// Recebido sem lançamento em banco: não estorna nem cancela pela tela nova.
[, $janela] = pedirJson('fin', 'receber', 'consulta/titulo', 'id=41', permissoes: array(35), banco: $bancoDaBaixa(array('T002_Valor_Recebido' => '100', 'T002_Data_Recebimento' => '2026-12-10', 'Lancamentos' => '0')));
exigir(array_column($janela['comandos'], 'nome') === array('alterarTitulo', 'registrarCobranca'), 'recebido sem lancamento so altera: ' . json_encode(array_column($janela['comandos'], 'nome')));
$banco = (new BancoFalso())->quando('FOR UPDATE', $aberto(array('T002_Valor_Recebido' => '62.50')))->quando('COUNT(DISTINCT T019_D007_Id)', array(array('Bancos' => '0', 'Ultimo' => null)))->quando('FROM T002 LEFT JOIN D024', $aberto());
[, $recusa] = pedirJson('fin', 'receber', 'comando/estornar', post: array('chave' => '41', 'motivo' => 'x', 'data' => '12/12/2026'), envio: true, permissoes: array(35), banco: $banco);
exigir(str_contains((string) ($recusa['geral'] ?? ''), 'legado') && end($banco->passos) === 'ROLLBACK', 'sem lancamento nao estorna');

// Vendedor de fato (C007_Flag_Vendedor 'V'): só os títulos dos clientes da carteira dele.
$vendedor = static fn (): BancoFalso => (new BancoFalso())->quando('SELECT C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V')));
$banco = $vendedor();
pedirJson('fin', 'receber', '', 'pagina=1', permissoes: array(35), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), 'T002_D024_Id IN (SELECT D024_Id FROM D024 WHERE D024_C007_Vendedor_Interno = 7)'), 'a lista do vendedor fica na carteira: ' . $banco->ultima('LIMIT'));
$banco = $vendedor();
pedirJson('fin', 'receber', 'consulta/titulo', 'id=41', permissoes: array(35), banco: $banco);
exigir(str_contains($banco->ultima('FROM T002 LEFT JOIN D024'), 'D024_C007_Vendedor_Interno = 7'), 'o titulo do vendedor fica na carteira');
$banco = $vendedor();
[, $recusa] = pedirJson('fin', 'receber', 'comando/estornar', post: array('chave' => '41', 'motivo' => 'x', 'data' => '12/12/2026'), envio: true, permissoes: array(35), banco: $banco);
exigir(($recusa['ok'] ?? true) === false && $banco->passos === array(), 'fora da carteira nao estorna');
$banco = new BancoFalso();
pedirJson('fin', 'receber', '', 'pagina=1', permissoes: array(35), banco: $banco);
exigir(!str_contains($banco->ultima('LIMIT'), 'D024_C007_Vendedor_Interno'), 'quem nao e vendedor ve tudo');

// Modelo F (ADR 0053): a faixa de indicadores sobre a lista, no recorte da grade.
$banco = (new BancoFalso())->quando('AS VencidosQ', array(array('VencidosQ' => '23', 'VencidosS' => '58230.75', 'HojeQ' => '0', 'HojeS' => '0', 'SeteQ' => '4', 'SeteS' => '10', 'TrintaQ' => '9', 'TrintaS' => '20', 'MesQ' => '12', 'MesS' => '1500')));
[$status, $lista] = pedirJson('fin', 'receber', '', 'pagina=1', permissoes: array(35), banco: $banco);
$indicadores = $lista['indicadores'] ?? array();
exigir(array_column($indicadores, 'rotulo') === array('Vencidos', 'Hoje', '7 dias', '30 dias', 'Recebido no mês'), 'os indicadores: ' . json_encode($indicadores));
exigir($indicadores[0]['quantidade'] === 23 && $indicadores[0]['soma'] === '58.230,75' && $indicadores[0]['tom'] === 'perigo' && $indicadores[0]['aba'] === 'vencidos', 'vencidos com soma e fila: ' . json_encode($indicadores[0]));
exigir(!isset($indicadores[1]['tom']) && !isset($indicadores[1]['aba']), 'hoje sem titulo nao pinta e nao tem fila no receber');
exigir(($indicadores[4]['aba'] ?? '') === 'recebidos' && $indicadores[4]['soma'] === '1.500,00', 'recebido no mes leva aos recebidos');
$sql = $banco->ultima('AS VencidosQ');
exigir(str_contains($sql, 'T002_C004_Id = 3') && str_contains($sql, 'T002_T002_Id_Agrupado <= 0') && str_contains($sql, "T002_Flag_Cancelada"), 'o recorte da grade: ' . $sql);
$banco = $vendedor();
pedirJson('fin', 'receber', '', 'pagina=1', permissoes: array(35), banco: $banco);
exigir(str_contains($banco->ultima('AS VencidosQ'), 'D024_C007_Vendedor_Interno = 7'), 'os indicadores do vendedor ficam na carteira');

// O inspetor do título: TÍTULO, SALDO, CLIENTE e a tabela MOVIMENTOS com saldo corrido.
$banco = (new BancoFalso())
    ->quando('LIMIT', array(array('T002_Id' => '41')))
    ->quando('FROM T002 LEFT JOIN D024', array(array(
        'T002_Id' => '41', 'T002_Numero_Duplicata' => '1200A', 'Situacao' => 'Vencido', 'Saldo' => '90', 'Atraso' => '3',
        'T002_Data_Emissao' => '2026-11-01', 'T002_Data_Vencimento' => '2026-12-11', 'T002_Valor_Duplicata' => '100',
        'T002_Valor_Total' => '100', 'T002_Valor_Recebido' => '10', 'D024_Nome_Fantasia' => 'ACME', 'T002_D024_Id' => '5',
    )))
    ->quando('FROM T020', array())
    ->quando('FROM T019', array(array('T019_Data_Lancamento' => '2026-12-02', 'T019_Valor_Lancamento' => '10', 'D007_Nome_Banco' => 'ITAU', 'D027_Portador' => 'BOLETO')));
[$status, $inspetor] = pedirJson('fin', 'receber', 'inspetor/41', permissoes: array(35), banco: $banco);
exigir($status === 200, 'o inspetor do titulo abre: ' . $status);
exigir(array_column($inspetor['secoes'] ?? array(), 'titulo') === array('Título', 'Saldo', 'Cliente'), 'as secoes: ' . json_encode($inspetor['secoes'] ?? null));
$saldo = end($inspetor['secoes'][1]['linhas']);
exigir($saldo['rotulo'] === 'Saldo' && $saldo['valor'] === '90,00' && $saldo['destaque'] === true && $saldo['tom'] === 'perigo', 'o saldo vencido em destaque: ' . json_encode($saldo));
$movimentos = $inspetor['tabelas'][0] ?? array();
exigir(($movimentos['id'] ?? '') === 'movimentos' && count($movimentos['colunas']) === 6, 'a tabela movimentos');
exigir($movimentos['linhas'][0] === array('01/11/2026', 'Emissão do título', '', '100,00', '', '100,00'), 'a emissao debita: ' . json_encode($movimentos['linhas'][0]));
exigir($movimentos['linhas'][1] === array('02/12/2026', 'Recebido · ITAU', 'BOLETO', '', '10,00', '90,00'), 'a baixa credita com saldo corrido: ' . json_encode($movimentos['linhas'][1]));
exigir(count($movimentos['linhas']) === 2, 'saldo fecha sem linha de diferenca');

// Agenda de cobrança (fin001GridCobrancas, grid.php): a última observação do título, o boleto e
// a previsão na lista, com os filtros da Cobranças antiga.
$banco = new BancoFalso();
[, $lista] = pedirJson('fin', 'receber', 'lista/cobranca', 'pagina=1', permissoes: array(35), banco: $banco);
$rotulos = array_column($lista['colunas'], 'rotulo');
foreach (array('Cobrança', 'Contato', 'Retornar', 'Boleto', 'Previsão', 'Vendedor', 'Atraso') as $rotulo) {
    exigir(in_array($rotulo, $rotulos, true), 'a lista tem a coluna ' . $rotulo . ': ' . json_encode($rotulos));
}
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'D085_Id = (SELECT MAX(D085_Id) FROM D085 WHERE D085_T002_Id = T002_Id)'), 'so a ultima observacao do titulo: ' . $sql);
exigir(str_contains($sql, "T117_Flag_Cancelado, 'N') <> 'S'"), 'o boleto que vale e o nao cancelado');
$filtros = array_column($lista['filtros'], 'rotulo');
foreach (array('Retornar', 'Contato', 'Observação', 'Previsão', 'Grupo', 'Nosso número') as $rotulo) {
    exigir(in_array($rotulo, $filtros, true), 'o Receber filtra por ' . $rotulo . ': ' . json_encode($filtros));
}
$banco = new BancoFalso();
pedirJson('fin', 'receber', 'lista/cobranca', 'pagina=1&D085_Data_Previsao_Retorno[0]=18/12/2026&D085_Data_Previsao_Retorno[1]=18/12/2026&D085_Mensagem=promete', permissoes: array(35), banco: $banco);
$onde = substr($banco->ultima('LIMIT'), (int) strrpos($banco->ultima('LIMIT'), 'WHERE'));
exigir(str_contains($onde, "D085_Data_Previsao_Retorno >= '2026-12-18'") && str_contains($onde, "D085_Mensagem LIKE '%promete%'"), 'filtra por retornar e pela observacao: ' . $onde);

// A previsão de recebimento se edita na célula, em qualquer fila (grid.php: colunaEditar); nada mais do título.
$previsao = array_column($lista['colunas'], null, 'id')['T002_Data_Previsao_Recebimento'] ?? array();
exigir(($previsao['editavel']['tipo'] ?? '') === 'data', 'a previsao e editavel como data: ' . json_encode($previsao));
$doTitulo = static fn (): BancoFalso => (new BancoFalso())->quando('FROM T002 LEFT JOIN D024', $aberto());
[, $r, $banco] = pedirJson('fin', 'receber', 'lista/cobranca/celula', post: array('chave' => '41', 'campo' => 'T002_Data_Previsao_Recebimento', 'valor' => '20/12/2026'), envio: true, permissoes: array(35), banco: $doTitulo());
exigir(($r['ok'] ?? null) === true && str_contains(implode(' ', $banco->passos), "T002_Data_Previsao_Recebimento = '2026-12-20'") && str_contains(implode(' ', $banco->passos), "T002_Id = '41'"), 'grava a previsao: ' . json_encode($r) . json_encode($banco->passos));
[, $r, $banco] = pedirJson('fin', 'receber', 'celula', post: array('chave' => '41', 'campo' => 'T002_Valor_Duplicata', 'valor' => '1'), envio: true, permissoes: array(35), banco: $doTitulo());
exigir(($r['ok'] ?? null) !== true && $banco->passos === array(), 'o valor do titulo nao se edita na celula: ' . json_encode($r));
[, $r, $banco] = pedirJson('fin', 'receber', 'form', post: array('T002_Data_Previsao_Recebimento' => '20/12/2026'), envio: true, permissoes: array(35), banco: $doTitulo());
exigir(($r['ok'] ?? null) === false && $banco->passos === array(), 'a ficha continua sem incluir titulo: ' . json_encode($r));
[, $r, $banco] = pedirJson('fin', 'receber', 'celula', post: array('chave' => '41', 'campo' => 'T002_Data_Previsao_Recebimento', 'valor' => '20/12/2026'), envio: true, permissoes: array(35), banco: new BancoFalso());
exigir(($r['ok'] ?? null) !== true && $banco->passos === array(), 'titulo de fora da empresa nao se edita: ' . json_encode($r));

// Registrar cobrança (crm001FormEditarAgenda, aberto pela agenda do título): só com a C029 157;
// sem ela o comando aparece desabilitado, como o Cancelar sem a 190.
$doComando = static fn (array $permissoes): array => array_column(pedirJson('fin', 'receber', 'consulta/titulo', 'id=41', permissoes: $permissoes, banco: $bancoDaBaixa())[1]['comandos'] ?? array(), null, 'nome')['registrarCobranca'] ?? array();
exigir(($doComando(array(35, 157))['permitido']['permitido'] ?? null) === true, 'com a 157 a janela registra cobranca: ' . json_encode($doComando(array(35, 157))));
exigir(($doComando(array(35))['permitido']['permitido'] ?? null) === false, 'sem a 157 o comando fica desabilitado: ' . json_encode($doComando(array(35))));
exigir(array_column($doComando(array(35, 157))['campos'] ?? array(), 'tipo', 'id') === array('mensagem' => 'area', 'retornar' => 'data', 'hora' => 'tempo'), 'mensagem, data e hora de retornar');
$registrar = array('chave' => '41', 'mensagem' => 'Prometeu pagar sexta', 'retornar' => '20/12/2026', 'hora' => '14:30');
[, $r, $banco] = pedirJson('fin', 'receber', 'comando/registrarCobranca', post: $registrar, envio: true, permissoes: array(35, 157), banco: $bancoDaBaixa());
$passos = implode("\n", $banco->passos);
exigir(($r['ok'] ?? false) === true && ($r['chave'] ?? '') === '41', 'registra: ' . json_encode($r));
exigir(str_contains($passos, 'INSERT INTO D085') && str_contains($passos, "'8', '41', '7', '7', CURDATE(), CURTIME(), 'Prometeu pagar sexta', '2026-12-20', '14:30:00', 'S', 0"), 'a agenda do titulo, do cliente e do usuario: ' . $passos);
[, $r, $banco] = pedirJson('fin', 'receber', 'comando/registrarCobranca', post: array('mensagem' => '  ') + $registrar, envio: true, permissoes: array(35, 157), banco: $bancoDaBaixa());
exigir(isset($r['erros']['mensagem']) && $banco->passos === array(), 'sem mensagem nao registra: ' . json_encode($r));
[, $r, $banco] = pedirJson('fin', 'receber', 'comando/registrarCobranca', post: array('retornar' => '31/02/2026') + $registrar, envio: true, permissoes: array(35, 157), banco: $bancoDaBaixa());
exigir(isset($r['erros']['retornar']) && $banco->passos === array(), 'data de retornar invalida: ' . json_encode($r));
[, $r, $banco] = pedirJson('fin', 'receber', 'comando/registrarCobranca', post: array('retornar' => '', 'hora' => '') + $registrar, envio: true, permissoes: array(35, 157), banco: $bancoDaBaixa());
exigir(($r['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "'Prometeu pagar sexta', '0000-00-00', '00:00:00'"), 'sem retornar grava zerado, como o legado: ' . implode("\n", $banco->passos));
[, $r, $banco] = pedirJson('fin', 'receber', 'comando/registrarCobranca', post: $registrar, envio: true, permissoes: array(35), banco: $bancoDaBaixa());
exigir(($r['ok'] ?? true) === false && str_contains((string) ($r['geral'] ?? ''), 'Cobranças') && $banco->passos === array(), 'sem a 157 nao registra: ' . json_encode($r));
[, $r, $banco] = pedirJson('fin', 'receber', 'comando/registrarCobranca', post: $registrar, envio: true, permissoes: array(157), banco: $bancoDaBaixa());
exigir(($r['ok'] ?? null) !== true && $banco->passos === array(), 'sem a 35 do Receber nao registra: ' . json_encode($r));
[, $r, $banco] = pedirJson('fin', 'receber', 'comando/registrarCobranca', post: $registrar, envio: true, permissoes: array(35, 157), banco: new BancoFalso());
exigir(($r['ok'] ?? true) === false && $banco->passos === array(), 'titulo de fora nao registra: ' . json_encode($r));

// O histórico da agenda do título no painel do inspetor (fin001GridAgendaCobranca: só o título, do mais novo).
$banco = (new BancoFalso())
    ->quando('FROM D085 LEFT JOIN C007', array(array('D085_Data' => '2026-12-17', 'D085_Hora' => '09:10:00', 'Usuario' => 'ANA', 'D085_Data_Previsao_Retorno' => '2026-12-20', 'D085_Hora_Previsao_Retorno' => '14:30:00', 'D085_Mensagem' => 'Prometeu pagar sexta')))
    ->quando('LIMIT', array(array('T002_Id' => '41')))
    ->quando('FROM T002 LEFT JOIN D024', $aberto());
[, $inspetor] = pedirJson('fin', 'receber', 'inspetor/41', permissoes: array(35), banco: $banco);
$cobranca = array_column($inspetor['tabelas'] ?? array(), null, 'id')['cobranca'] ?? array();
exigir(array_column($cobranca['colunas'] ?? array(), 'rotulo') === array('Data', 'Usuário', 'Retornar', 'Mensagem'), 'a tabela cobranca: ' . json_encode($cobranca));
exigir(($cobranca['linhas'][0] ?? null) === array('17/12/2026 09:10', 'ANA', '20/12/2026 14:30', 'Prometeu pagar sexta'), 'a linha da agenda: ' . json_encode($cobranca['linhas'] ?? null));
$sql = $banco->ultima('FROM D085 LEFT JOIN C007');
exigir(str_contains($sql, "D085_T002_Id = '41'") && str_contains($sql, 'ORDER BY D085_Data DESC, D085_Id DESC'), 'so a agenda do titulo, do mais novo: ' . $sql);
// A mesma agenda vai para a aba Cobrança da janela do título.
[, $janela] = pedirJson('fin', 'receber', 'consulta/titulo', 'id=41', permissoes: array(35), banco: $banco);
exigir(($janela['cobranca'] ?? null) === array(array('17/12/2026 09:10', 'ANA', '20/12/2026 14:30', 'Prometeu pagar sexta')), 'a agenda na janela: ' . json_encode($janela['cobranca'] ?? null));

// Receber, Pagar, Caixa e Cobranças antigos saíram do menu; os códigos deles abrem as telas novas.
$fonte = require dirname(__DIR__) . '/menu/entradas.php';
foreach ($fonte as $entrada) {
    exigir(!preg_match("/menuId\\('fin00[123]_?'\\)/", (string) ($entrada['legado'] ?? '')), 'o Hardness do financeiro saiu do menu: ' . ($entrada['nome'] ?? ''));
    exigir(($entrada['codigo'] ?? '') !== 'COB', 'a Cobrancas saiu do menu');
}
foreach (array('RCL' => 'fin/receber', 'FIN001' => 'fin/receber', 'COB' => 'fin/receber', 'FIN001_' => 'fin/receber', 'PGL' => 'fin/pagar', 'FIN002' => 'fin/pagar', 'CXL' => 'fin/caixa', 'FIN003' => 'fin/caixa') as $codigo => $tela) {
    $foi = \Fx\Framework\Rota\Ir::resolver($fonte, $codigo, static fn (): ?string => null);
    exigir(($foi['dados']['tela'] ?? '') === $tela, "o Ir para $codigo abre $tela: " . json_encode($foi['dados'] ?? null));
}

echo "ok\n";
