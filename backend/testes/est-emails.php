<?php

// E-mail do S.R.M., só leitura. Na faixa (C029 13, srm001/tab.php:63-65): os e-mails do usuário, enviados e
// lixeira (etc006GridSent e etc006GridDump, src/hardness3/prog/etc/etc006/grid.php:123-153). Na visão do
// fornecedor (C029 133, srm001/tab.php:110-112): os enviados do fornecedor (etc006GridSentCliente, 173-188).
// A leitura sai por consulta, com o corpo guardado na T139 (sistema/comunicacaoEmail.php:399-409).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('est', 'emails', '', 'pagina=1', permissoes: array());
exigir($status === 403, 'sem a C029 13 nao le: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T139', array(array('T139_Id' => '900', 'Lido' => 'Sim', 'T139_Data_Hora' => '2026-11-03 10:00:00', 'T139_Para' => 'compras@aco.com')));
[$status, $lista] = pedirJson('est', 'emails', '', 'pagina=1', permissoes: array(13), banco: $banco);
exigir($status === 200, 'com a 13 le: ' . $status . ' ' . json_encode($lista));
exigir(array_column($lista['colunas'], 'rotulo') === array('Lido', 'Tarefa', 'Para', 'Título', 'Cliente/Fornecedor', 'Data/Hora', 'Usuário'), 'as colunas dos enviados: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir($lista['linhas'][0]['chave'] === '900' && $lista['linhas'][0]['celulas'][0] === 'Sim', 'a linha: ' . json_encode($lista['linhas'][0]));
exigir($lista['incluir']['permitido'] === false, 'enviar e-mail e no Hardness');
exigir(array_column($lista['abas'], 'rotulo') === array('Enviados', 'Lixeira'), 'as abas: ' . json_encode($lista['abas']));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T139_Pasta = 'S'") && str_contains($sql, 'T139_Flag_Excluir = 0') && str_contains($sql, 'T139_C007_Id = 7') && str_contains($sql, 'GROUP BY T139_Id'), 'os enviados do usuario (grid.php:132): ' . $sql);
$filtros = array_column($lista['filtros'] ?? array(), 'rotulo');
exigir(in_array('Para', $filtros, true) && !in_array('De', $filtros, true), 'nos enviados ha Para e nao De (grid.php:360-361): ' . json_encode($filtros));

$banco = new BancoFalso();
[, $lixeira] = pedirJson('est', 'emails', 'lista/lixeira', 'pagina=1', permissoes: array(13), banco: $banco);
exigir(array_column($lixeira['colunas'], 'rotulo') === array('Lido', 'Tarefa', 'De', 'Para', 'Título', 'Cliente/Fornecedor', 'Data/Hora', 'Usuário'), 'as colunas da lixeira: ' . json_encode(array_column($lixeira['colunas'], 'rotulo')));
exigir(in_array('De', array_column($lixeira['filtros'] ?? array(), 'rotulo'), true), 'na lixeira ha o filtro De');
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T139_Flag_Excluir = 1') && str_contains($sql, 'T139_C007_Id = 7') && !str_contains($sql, 'T139_Pasta'), 'a lixeira do usuario (grid.php:148): ' . $sql);

// A leitura: cabeçalho e corpo, só do e-mail do usuário.
$email = array('T139_Titulo' => 'Cotação 12', 'T139_De' => 'eu@fixar.com', 'T139_Para' => 'compras@aco.com', 'T139_Cc' => '', 'T139_Cco' => '', 'T139_Data_Hora' => '2026-11-03 10:00:00', 'T139_Mensagem_Corpo' => '<p>Segue</p>');
$banco = (new BancoFalso())->quando('T139_Mensagem_Corpo', array($email));
[$status, $leitura] = pedirJson('est', 'emails', 'consulta/leitura', 'id=900', permissoes: array(13), banco: $banco);
exigir($status === 200 && $leitura === array('email' => array('titulo' => 'Cotação 12', 'de' => 'eu@fixar.com', 'para' => 'compras@aco.com', 'cc' => '', 'cco' => '', 'data' => '2026-11-03 10:00:00', 'corpo' => '<p>Segue</p>')), 'a leitura: ' . $status . ' ' . json_encode($leitura));
$sql = $banco->ultima('T139_Mensagem_Corpo');
exigir(str_contains($sql, "T139_Id = '900'") && str_contains($sql, "T139_C007_Id = '7'"), 'so o e-mail do usuario: ' . $sql);
[$status] = pedirJson('est', 'emails', 'consulta/leitura', 'id=900', permissoes: array(13), banco: new BancoFalso());
exigir($status === 404, 'e-mail de outro usuario ou inexistente: ' . $status);
[$status] = pedirJson('est', 'emails', 'consulta/leitura', 'id=x', permissoes: array(13), banco: $banco);
exigir($status === 404, 'id invalido: ' . $status);

// A faixa do S.R.M.
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 13), banco: new BancoFalso());
exigir(array_column($srm['abas'] ?? array(), 'rota', 'rotulo') === array('Email' => '/fx/est/emails/'), 'a faixa do S.R.M.: ' . json_encode($srm['abas'] ?? null));

// Na visão do fornecedor: os enviados dele, de qualquer usuário.
$banco = (new BancoFalso())->quando('FROM D024 WHERE', array(array('1' => '1')));
[$status, $doFornecedor] = pedirJson('est', 'srm', 'filha/emails/55', 'pagina=1', permissoes: array(181, 133), banco: $banco);
exigir($status === 200 && array_column($doFornecedor['colunas'], 'rotulo') === array('Lido', 'Tarefa', 'Para', 'Título', 'Cliente/Fornecedor', 'Data/Hora', 'Usuário'), 'os e-mails do fornecedor: ' . $status . ' ' . json_encode($doFornecedor));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T139_D024_Id = '55'") && str_contains($sql, "T139_Pasta = 'S'") && str_contains($sql, 'T139_Flag_Excluir = 0') && !str_contains($sql, 'T139_C007_Id ='), 'do fornecedor, sem o usuario (grid.php:182-183): ' . $sql);
[$status] = pedirJson('est', 'srm', 'filha/emails/55', 'pagina=1', permissoes: array(181, 13), banco: $banco);
exigir($status === 403, 'sem a 133 nao le os e-mails do fornecedor: ' . $status);
$banco = (new BancoFalso())->quando('T139_Mensagem_Corpo', array($email));
[$status, $leitura] = pedirJson('est', 'emailsdofornecedor', 'consulta/leitura', 'id=900&fornecedor=55', permissoes: array(133), banco: $banco);
exigir($status === 200 && ($leitura['email']['corpo'] ?? '') === '<p>Segue</p>', 'a leitura do fornecedor: ' . $status);
exigir(str_contains($banco->ultima('T139_Mensagem_Corpo'), "T139_D024_Id = '55'") && !str_contains($banco->ultima('T139_Mensagem_Corpo'), 'T139_C007_Id'), 'le e-mail do fornecedor aberto: ' . $banco->ultima('T139_Mensagem_Corpo'));
[$status] = pedirJson('est', 'emailsdofornecedor', 'consulta/leitura', 'id=900', permissoes: array(133), banco: $banco);
exigir($status === 404, 'sem o fornecedor nao le: ' . $status);
$banco = (new BancoFalso())->quando('FROM D024', array(array('D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO')));
[, $fornecedor] = pedirJson('est', 'srm', 'consulta/fornecedor', 'id=55', permissoes: array(181, 133), banco: $banco);
exigir(array_column($fornecedor['listas'], 'rotulo') === array('E-mail'), 'as listas do fornecedor: ' . json_encode($fornecedor['listas']));

echo "ok\n";
