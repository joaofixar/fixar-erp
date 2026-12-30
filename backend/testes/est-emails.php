<?php

// A caixa de e-mails (C029 13): os enviados do usuário, da T139 e do framework (fx_email_envio), e a lixeira
// (etc006GridSent e etc006GridDump, src/hardness3/prog/etc/etc006/grid.php:123-153). Abrir marca como lido
// (etc006/form.php:25). Na visão do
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
exigir(array_column($lista['colunas'], 'rotulo') === array('Documento', 'Lido', 'Tarefa', 'Para', 'Título', 'Cliente/Fornecedor', 'Data/Hora', 'Usuário'), 'as colunas dos enviados: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir($lista['linhas'][0]['chave'] === '900' && $lista['linhas'][0]['celulas'][1] === 'Sim', 'a linha: ' . json_encode($lista['linhas'][0]));
exigir($lista['incluir']['permitido'] === false, 'enviar e-mail e no Hardness');
exigir(array_column($lista['abas'], 'rotulo') === array('Enviados', 'Lixeira'), 'as abas: ' . json_encode($lista['abas']));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T139_Pasta = 'S'") && str_contains($sql, 'T139_Flag_Excluir = 0') && str_contains($sql, 'T139_C007_Id = 7') && str_contains($sql, 'GROUP BY T139_Id'), 'os enviados do usuario (grid.php:132): ' . $sql);
$filtros = array_column($lista['filtros'] ?? array(), 'rotulo');
exigir(array_diff(array('Cliente', 'Para', 'Título', 'Data', 'Orçamento', 'Pedido', 'Status'), $filtros) === array(), 'os filtros: ' . json_encode($filtros));
exigir(in_array('Para', $filtros, true) && !in_array('De', $filtros, true), 'nos enviados ha Para e nao De (grid.php:360-361): ' . json_encode($filtros));


// Os envios do framework entram na mesma lista, com a chave negativa; os recusados não são enviados, e o que
// a cotação, a ordem e a D.I. também gravam na T139 não aparece duas vezes.
exigir(str_contains($sql, 'UNION ALL') && str_contains($sql, 'fx_email_envio') && str_contains($sql, 'e.usuario = 7') && str_contains($sql, 'e.enviado = 1') && str_contains($sql, 'NOT EXISTS'), 'os envios do framework, do mesmo usuario: ' . $sql);
$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '2')))
    ->quando('fx_email_envio', array(
        array('Documento' => 'VEN 174688', 'T139_Id' => '-12', 'Lido' => 'Sim', 'T139_Para' => 'ana@acme.test', 'T139_Titulo' => 'Orçamento 174688', 'T139_Data_Hora' => '2026-12-20 09:00:00'),
        array('Documento' => 'PED 5', 'T139_Id' => '900', 'Lido' => '', 'T139_Para' => 'compras@aco.com', 'T139_Titulo' => 'Pedido', 'T139_Data_Hora' => '2026-11-03 10:00:00'),
    ));
[, $lista] = pedirJson('est', 'emails', '', 'pagina=1&T139_T003_Id=174688', permissoes: array(13), banco: $banco);
exigir(array_column($lista['linhas'], 'chave') === array('-12', '900') && $lista['linhas'][0]['celulas'][0] === 'VEN 174688', 'os dois historicos: ' . json_encode($lista['linhas']));

// Recebidos e spam não existem com o recebimento desligado (etc006/tab.php:24-27).
[, $desligado] = pedirJson('est', 'emails', '', 'pagina=1', permissoes: array(13), hardness: array('C031' => array('recebimentoEmail' => 'N')));
exigir(array_column($desligado['abas'], 'rotulo') === array('Enviados', 'Lixeira'), 'sem recebidos nem spam: ' . json_encode($desligado['abas']));
foreach (array('recebidos', 'spam') as $pasta) {
    [$status] = pedirJson('est', 'emails', 'lista/' . $pasta, 'pagina=1', permissoes: array(13), hardness: array('C031' => array('recebimentoEmail' => 'N')));
    exigir($status === 404, $pasta . ' nao abre: ' . $status);
}

$banco = new BancoFalso();
[, $lixeira] = pedirJson('est', 'emails', 'lista/lixeira', 'pagina=1', permissoes: array(13), banco: $banco);
exigir(array_column($lixeira['colunas'], 'rotulo') === array('Lido', 'Tarefa', 'De', 'Para', 'Título', 'Cliente/Fornecedor', 'Data/Hora', 'Usuário'), 'as colunas da lixeira: ' . json_encode(array_column($lixeira['colunas'], 'rotulo')));
exigir(in_array('De', array_column($lixeira['filtros'] ?? array(), 'rotulo'), true), 'na lixeira ha o filtro De');
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T139_Flag_Excluir = 1') && str_contains($sql, 'T139_C007_Id = 7') && !str_contains($sql, 'T139_Pasta'), 'a lixeira do usuario (grid.php:148): ' . $sql);

// A leitura: cabeçalho e corpo, só do e-mail do usuário.
$email = array('T139_Titulo' => 'Cotação 12', 'T139_De' => 'eu@fixar.com', 'T139_Para' => 'compras@aco.com', 'T139_Cc' => '', 'T139_Cco' => '', 'T139_Data_Hora' => '2026-11-03 10:00:00', 'T139_Mensagem_Corpo' => '<p>Segue</p>', 'T139_Estrutura' => serialize(array('anexosManual' => array('Cotacao 12.pdf', ''))), 'Documento' => 'COT 12');
$lido = array('titulo' => 'Cotação 12', 'de' => 'eu@fixar.com', 'para' => 'compras@aco.com', 'cc' => '', 'cco' => '', 'data' => '2026-11-03 10:00:00', 'documento' => 'COT 12', 'corpo' => '<p>Segue</p>', 'aviso' => '', 'anexos' => array(array('id' => '0', 'nome' => 'Cotacao 12.pdf')));
$banco = (new BancoFalso())->quando('T139_Mensagem_Corpo', array($email));
[$status, $leitura] = pedirJson('est', 'emails', 'consulta/leitura', 'id=900', permissoes: array(13), banco: $banco);
exigir($status === 200 && $leitura === array('email' => $lido), 'a leitura: ' . $status . ' ' . json_encode($leitura));
exigir($banco->passos === array(), 'a consulta nao grava');
$sql = $banco->ultima('T139_Mensagem_Corpo');
exigir(str_contains($sql, "T139_Id = '900'") && str_contains($sql, "T139_C007_Id = '7'"), 'so o e-mail do usuario: ' . $sql);
[$status] = pedirJson('est', 'emails', 'consulta/leitura', 'id=900', permissoes: array(13), banco: new BancoFalso());
exigir($status === 404, 'e-mail de outro usuario ou inexistente: ' . $status);
[$status] = pedirJson('est', 'emails', 'consulta/leitura', 'id=x', permissoes: array(13), banco: $banco);
exigir($status === 404, 'id invalido: ' . $status);

// Abrir: a mesma leitura, e a mensagem fica lida; só na caixa do usuário.
$abrir = static fn (BancoFalso $banco, string $chave, array $permissoes = array(13)): array => pedirJson('est', 'emails', 'comando/abrir', post: array('chave' => $chave), envio: true, permissoes: $permissoes, banco: $banco);
$banco = (new BancoFalso())->quando('T139_Mensagem_Corpo', array($email));
[$status] = $abrir($banco, '900', array());
exigir($status === 403 && $banco->passos === array(), 'sem a 13 nao abre: ' . $status);
[$status, $aberto] = $abrir($banco, '900');
exigir($status === 200 && $aberto === array('ok' => true, 'chave' => '900', 'email' => $lido), 'abrir: ' . json_encode($aberto));
exigir($banco->passos === array("UPDATE T139 SET T139_Flag_Lido = 1 WHERE T139_Id = '900' AND T139_C007_Id = '7'"), 'marca como lido: ' . json_encode($banco->passos));
$banco = new BancoFalso();
[, $aberto] = $abrir($banco, '900');
exigir(($aberto['ok'] ?? true) === false && $banco->passos === array(), 'o de outro usuario nao abre nem marca: ' . json_encode($aberto));
$banco = (new BancoFalso())->quando('T139_Mensagem_Corpo', array($email));
$banco->recusar = array('UPDATE T139');
[, $aberto] = $abrir($banco, '900');
exigir(($aberto['ok'] ?? true) === false && ($aberto['geral'] ?? '') !== '', 'a falha ao marcar aparece: ' . json_encode($aberto));

// O envio do framework: o texto gravado é simples e sai como HTML escapado; não há o que marcar.
$envio = array('assunto' => 'Orçamento 174688', 'remetente' => 'eu@fixar.com', 'para' => 'ana@acme.test', 'cc' => 'x@acme.test', 'cco' => '', 'criado_em' => '2026-12-20 09:00:00', 'texto' => "Olá <Ana>\nSegue.", 'anexos' => 'Orcamento.pdf, Ficha.pdf', 'documento' => 'VEN 174688');
$banco = (new BancoFalso())->quando('FROM fx_email_envio', array($envio));
[, $aberto] = $abrir($banco, '-12');
exigir(($aberto['email']['corpo'] ?? '') === "Olá &lt;Ana&gt;<br>\nSegue." && $aberto['email']['documento'] === 'VEN 174688' && array_column($aberto['email']['anexos'], 'nome') === array('Orcamento.pdf', 'Ficha.pdf'), 'o envio do framework: ' . json_encode($aberto));
exigir($banco->passos === array(), 'o envio do framework nao tem lido: ' . json_encode($banco->passos));
$sql = $banco->ultima('FROM fx_email_envio');
exigir(str_contains($sql, "id = '12'") && str_contains($sql, "usuario = '7'") && str_contains($sql, 'enviado = 1'), 'so o envio aceito do usuario: ' . $sql);

// Sem o corpo gravado, diz que não há; os anexos do e-mail recebido saem da estrutura MIME, menos os do corpo.
$parte = static fn (array $campos): stdClass => (object) $campos;
$atributo = static fn (string $nome, string $valor): stdClass => (object) array('attribute' => $nome, 'value' => $valor);
$mime = (object) array('parts' => array(
    $parte(array('subtype' => 'HTML')),
    $parte(array('disposition' => 'attachment', 'parameters' => array($atributo('name', '=?UTF-8?B?UGXDp2EucGRm?=')))),
    $parte(array('disposition' => 'INLINE', 'parameters' => array($atributo('name', 'logo.png')))),
    $parte(array('disposition' => 'attachment', 'parameters' => new stdClass(), 'dparameters' => array($atributo('filename', 'peça.xml')))),
    $parte(array('disposition' => 'attachment', 'parameters' => array($atributo('charset', 'utf-8'), $atributo('name', 'leia.txt')))),
));
$banco = (new BancoFalso())->quando('T139_Mensagem_Corpo', array(array('T139_Mensagem_Corpo' => '', 'T139_Estrutura' => serialize($mime)) + $email));
[, $vazio] = $abrir($banco, '900');
exigir($vazio['email']['corpo'] === '' && str_contains($vazio['email']['aviso'], 'não está disponível'), 'sem corpo: ' . json_encode($vazio));
exigir($vazio['email']['anexos'] === array(array('id' => '0', 'nome' => 'Peça.pdf'), array('id' => '2', 'nome' => 'peça.xml'), array('id' => '3', 'nome' => 'leia.txt')), 'os anexos da estrutura: ' . json_encode($vazio['email']['anexos']));
// A estrutura que não é serializada (a cotação grava o texto nela) não tem anexo.
$banco = (new BancoFalso())->quando('T139_Mensagem_Corpo', array(array('T139_Estrutura' => 'Segue a cotação') + $email));
exigir($abrir($banco, '900')[1]['email']['anexos'] === array(), 'estrutura em texto');

// O inspetor lê a mensagem em texto, sem marcar.
$banco = (new BancoFalso())
    ->quando('T139_Mensagem_Corpo', array(array('T139_Mensagem_Corpo' => '<style>p{}</style><p>Segue &amp; anexo</p><div>Obrigado</div>') + $email))
    ->quando('FROM (SELECT T139_Id', array(array('T139_Id' => '900')));
[$status, $inspetor] = pedirJson('est', 'emails', 'inspetor/900', permissoes: array(13), banco: $banco);
exigir($status === 200 && array_column($inspetor['secoes'], 'titulo') === array('Mensagem', 'Anexos'), 'o inspetor: ' . $status . ' ' . json_encode($inspetor));
exigir(array_column($inspetor['secoes'][0]['linhas'], 'valor', 'rotulo')['Data'] === '03/11/2026 10:00', 'a data como na lista');
exigir($inspetor['tabelas'][0]['linhas'] === array(array('Segue & anexo'), array('Obrigado')), 'o conteudo em texto: ' . json_encode($inspetor['tabelas']));
exigir($banco->passos === array(), 'andar na lista nao marca como lido');

// O menu Emails continua no Hardness até a troca.
$menu = array_values(array_filter(require dirname(__DIR__) . '/menu/entradas.php', static fn (array $entrada): bool => ($entrada['codigo'] ?? '') === 'EML'));
exigir(count($menu) === 1 && isset($menu[0]['legado']) && !isset($menu[0]['tela']) && $menu[0]['c029'] === 13, 'o menu Emails: ' . json_encode($menu));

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
