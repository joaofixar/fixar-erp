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

// O envio do framework: o texto gravado é simples e sai como HTML escapado; abrir marca como lido.
$envio = array('assunto' => 'Orçamento 174688', 'remetente' => 'eu@fixar.com', 'para' => 'ana@acme.test', 'cc' => 'x@acme.test', 'cco' => '', 'criado_em' => '2026-12-20 09:00:00', 'texto' => "Olá <Ana>\nSegue.", 'anexos' => 'Orcamento.pdf, Ficha.pdf', 'documento' => 'VEN 174688');
$banco = (new BancoFalso())->quando('FROM fx_email_envio', array($envio));
[, $aberto] = $abrir($banco, '-12');
exigir(($aberto['email']['corpo'] ?? '') === "Olá &lt;Ana&gt;<br>\nSegue." && $aberto['email']['documento'] === 'VEN 174688' && array_column($aberto['email']['anexos'], 'nome') === array('Orcamento.pdf', 'Ficha.pdf'), 'o envio do framework: ' . json_encode($aberto));
exigir($banco->passos === array("UPDATE fx_email_envio SET lido = 1 WHERE id = '12' AND usuario = '7'"), 'o envio do framework fica lido: ' . json_encode($banco->passos));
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

// A lixeira junta os dois históricos do usuário, como os enviados; a lista confere antes as colunas da nossa tabela.
$banco = new BancoFalso();
[, $lixeira] = pedirJson('est', 'emails', 'lista/lixeira', 'pagina=1', permissoes: array(13), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'UNION ALL') && str_contains($sql, 'e.usuario = 7') && str_contains($sql, 'e.lixeira = 1'), 'a lixeira tem os envios do framework que a pessoa excluiu: ' . $sql);
exigir(array_column($lixeira['comandos'] ?? array(), 'nome') === array('lidas', 'naolidas'), 'os comandos da lixeira: ' . json_encode($lixeira['comandos'] ?? null));
$banco = new BancoFalso();
[, $lista] = pedirJson('est', 'emails', '', 'pagina=1', permissoes: array(13), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), 'e.lixeira = 0'), 'o excluido sai dos enviados: ' . $banco->ultima('LIMIT'));
exigir(array_column($lista['comandos'] ?? array(), 'nome') === array('lidas', 'naolidas', 'lixeira'), 'os comandos dos enviados: ' . json_encode($lista['comandos'] ?? null));
// O deploy que troca só o web acha a tabela antiga: a lista completa as colunas antes de ler.
Fx\Dominio\Email\Estrutura::esquecer();
$banco = (new BancoFalso())->quando('SELECT lido, lixeira FROM fx_email_envio', static fn (string $sql): array|false => false);
[$status] = pedirJson('est', 'emails', '', 'pagina=1', permissoes: array(13), banco: $banco);
exigir($status === 200 && str_contains(implode("\n", $banco->passos), 'ADD COLUMN IF NOT EXISTS lixeira'), 'a tabela antiga ganha as colunas: ' . json_encode($banco->passos));

// Marcar e mandar para a lixeira: nas selecionadas, dos dois históricos, só do usuário.
$comando = static fn (BancoFalso $banco, string $nome, array $post, array $permissoes = array(13)): array => pedirJson('est', 'emails', 'comando/' . $nome, post: $post, envio: true, permissoes: $permissoes, banco: $banco);
$donas = static fn (): BancoFalso => (new BancoFalso())
    ->quando('SELECT T139_Id FROM T139', array(array('T139_Id' => '900'), array('T139_Id' => '901')))
    ->quando('SELECT id, lixeira FROM fx_email_envio', array(array('id' => '12', 'lixeira' => '0')));
$marcadas = array('chaves' => array('900', '901', '-12'));
foreach (array('lidas' => '1', 'naolidas' => '0') as $nome => $valor) {
    $banco = $donas();
    [$status, $feito] = $comando($banco, $nome, $marcadas);
    exigir($status === 200 && $feito['ok'] === true, $nome . ': ' . json_encode($feito));
    exigir($banco->passos === array(
        "UPDATE T139 SET T139_Flag_Lido = {$valor} WHERE T139_C007_Id = '7' AND T139_Id IN ('900', '901')",
        "UPDATE fx_email_envio SET lido = {$valor} WHERE usuario = '7' AND id IN ('12')",
        'COMMIT',
    ), $nome . ' grava: ' . json_encode($banco->passos));
}
$banco = $donas();
[, $feito] = $comando($banco, 'lixeira', $marcadas);
$passos = implode("\n", $banco->passos);
exigir($feito['ok'] === true && str_contains($passos, "UPDATE T139 SET T139_Flag_Excluir = 1 WHERE T139_C007_Id = '7' AND T139_Id IN ('900', '901')")
    && str_contains($passos, "UPDATE fx_email_envio SET lixeira = 1 WHERE usuario = '7' AND id IN ('12')") && end($banco->passos) === 'COMMIT', 'a lixeira grava: ' . $passos);
// A cotação, a ordem e a D.I. têm a mesma mensagem nos dois: quando o Hardness apaga a da T139
// (scripts/crontab/scripts-emails.php), a nossa não pode voltar aos enviados.
exigir(str_contains($passos, 'UPDATE fx_email_envio e JOIN T139 g ON') && str_contains($passos, "g.T139_Id IN ('900', '901')"), 'o par da T139 vai junto: ' . $passos);

// Recusas: mensagem de outro usuário no meio (com ou sem a aba no envio), chave torta, nada marcado e sem a 13.
foreach (array(array('900', '901', '902'), array('-12', '-13'), array('900 OR 1=1'), array('')) as $chaves) {
    foreach (array('', 'inexistente') as $aba) {
        $banco = $donas();
        [, $feito] = $comando($banco, 'lixeira', array('chaves' => $chaves, 'aba' => $aba));
        exigir(($feito['ok'] ?? true) === false && $banco->passos === array(), 'recusa ' . json_encode($chaves) . ': ' . json_encode($feito));
    }
}
[, $feito] = $comando($donas(), 'lidas', array('aba' => 'inexistente'));
exigir(($feito['ok'] ?? true) === false, 'nada marcado: ' . json_encode($feito));
$banco = $donas();
[$status] = $comando($banco, 'lixeira', $marcadas, array());
exigir($status === 403 && $banco->passos === array(), 'sem a 13 nao exclui: ' . $status);
$banco = $donas();
$banco->recusar = array('UPDATE fx_email_envio SET');
[, $feito] = $comando($banco, 'lidas', $marcadas);
exigir($feito['ok'] === false && end($banco->passos) === 'ROLLBACK', 'a falha desfaz tudo: ' . json_encode($banco->passos));

// Baixar o anexo: {dados}/anexosEmail/{T139_Id}-{número} (etc006/form.php:1110-1115 e form_func-ajax.php:25).
$pasta = sys_get_temp_dir() . '/fx-emails-' . bin2hex(random_bytes(6));
mkdir($pasta . '/dados/anexosEmail', 0770, true);
file_put_contents($pasta . '/dados/anexosEmail/900-0', '%PDF gravado');
file_put_contents($pasta . '/dados/anexosEmail/900-7', 'fora da estrutura');
file_put_contents($pasta . '/dados/segredo', 'x');
$anexo = static fn (BancoFalso $banco, string $chave, string $numero, array $permissoes = array(13)): array => pedirJson('est', 'emails', 'comando/anexo', post: array('chave' => $chave, 'anexo' => $numero), envio: true, permissoes: $permissoes, banco: $banco, entregas: $pasta . '/entregas', dados: $pasta . '/dados');
$comEmail = static fn (array $campos = array()): BancoFalso => (new BancoFalso())->quando('T139_Mensagem_Corpo', array($campos + $email));
$banco = $comEmail();
[, $baixado] = $anexo($banco, '900', '0');
exigir(($baixado['ok'] ?? false) === true && $baixado['arquivo']['nome'] === 'Cotacao 12.pdf', 'o anexo: ' . json_encode($baixado));
$entregue = Fx\Framework\Servico\Entrega::tirar($pasta . '/entregas', basename($baixado['arquivo']['rota']));
exigir(($entregue['conteudo'] ?? '') === '%PDF gravado', 'o arquivo gravado sai inteiro');
exigir(str_contains($banco->ultima('T139_Mensagem_Corpo'), "T139_C007_Id = '7'") && $banco->passos === array(), 'so do dono, sem gravar');
foreach (array('7', '1', '', 'x', '../segredo', '0/../../segredo') as $numero) {
    [, $recusado] = $anexo($comEmail(), '900', $numero);
    exigir(($recusado['ok'] ?? true) === false && ($recusado['geral'] ?? '') !== '' && !isset($recusado['arquivo']), 'anexo ' . $numero . ' recusado: ' . json_encode($recusado));
}
foreach (array('../900', '900-0', '', '900/../900') as $chave) {
    [, $recusado] = $anexo($comEmail(), $chave, '0');
    exigir(($recusado['ok'] ?? true) === false && !isset($recusado['arquivo']), 'chave ' . $chave . ' recusada: ' . json_encode($recusado));
}
[, $recusado] = $anexo(new BancoFalso(), '900', '0');
exigir(($recusado['ok'] ?? true) === false && !isset($recusado['arquivo']), 'o anexo de outro usuario: ' . json_encode($recusado));
[$status] = $anexo($comEmail(), '900', '0', array());
exigir($status === 403, 'sem a 13 nao baixa: ' . $status);
// Só o nome, sem arquivo: o envio do framework, e o da T139 que perdeu o arquivo ou nunca o teve em disco.
[, $recusado] = $anexo((new BancoFalso())->quando('FROM fx_email_envio', array($envio)), '-12', '0');
exigir($recusado === array('ok' => false, 'geral' => Fx\Prog\Est\Emails\Leitura::SEM_ARQUIVO), 'o envio do framework so tem o nome: ' . json_encode($recusado));
[, $recusado] = $anexo($comEmail(array('T139_Estrutura' => serialize($mime))), '900', '2');
exigir($recusado === array('ok' => false, 'geral' => Fx\Prog\Est\Emails\Leitura::SEM_ARQUIVO), 'o anexo sem arquivo: ' . json_encode($recusado));
array_map('unlink', array_filter(glob($pasta . '/{dados,entregas,dados/anexosEmail}/*', GLOB_BRACE) ?: array(), 'is_file'));
array_map('rmdir', array($pasta . '/dados/anexosEmail', $pasta . '/dados', $pasta . '/entregas', $pasta));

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
