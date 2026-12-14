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
exigir(($lista['incluir']['permitido'] ?? true) === false, 'a fatia 1 nao inclui titulo');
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
exigir(str_starts_with($titulo['lancamentos'][0]['texto'], 'Estorno de 100,00') && str_contains($titulo['lancamentos'][0]['texto'], 'ERRO'), 'o estorno vem primeiro, com o motivo: ' . json_encode($titulo['lancamentos']));
exigir(str_contains($banco->ultima('FROM T002'), 'T002_C004_Id = 3'), 'so o titulo da empresa');
exigir(str_contains($banco->ultima('FROM T019'), "IFNULL(T019_Flag_Excluido, 'N') <> 'S'"), 'sem lancamento excluido');

[$status, $recusa] = pedirJson('fin', 'receber', 'consulta/documento', 'tipo=orcamento&id=9', permissoes: array(35), banco: new BancoFalso());
exigir($status === 500 && str_contains((string) json_encode($recusa), 'pedido'), 'daqui nao se abre orcamento: ' . $status);

[$status] = pedirJson('fin', 'receber', 'consulta/titulo', 'id=x', permissoes: array(35), banco: new BancoFalso());
exigir($status === 500, 'id invalido nao consulta: ' . $status);

echo "ok\n";
