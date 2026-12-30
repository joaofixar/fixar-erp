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

use Fx\Dominio\Email\CaixaRemota;
use Fx\Dominio\Email\Envio;
use Fx\Prog\Est\Emails\Escrita;
use Fx\Prog\Est\Emails\Recebimento;
use Fx\Prog\Etc\Email\Tela as TelaDeEnvio;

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
exigir(array_column($lixeira['comandos'] ?? array(), 'nome') === array('novo', 'responder', 'lidas', 'naolidas', 'restaurar'), 'os comandos da lixeira: ' . json_encode($lixeira['comandos'] ?? null));
$banco = new BancoFalso();
[, $lista] = pedirJson('est', 'emails', '', 'pagina=1', permissoes: array(13), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), 'e.lixeira = 0'), 'o excluido sai dos enviados: ' . $banco->ultima('LIMIT'));
exigir(array_column($lista['comandos'] ?? array(), 'nome') === array('novo', 'responder', 'lidas', 'naolidas', 'lixeira'), 'os comandos dos enviados: ' . json_encode($lista['comandos'] ?? null));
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
        "UPDATE fx_email_envio SET lido = {$valor} WHERE usuario = '7' AND id IN ('12')",
        "UPDATE T139 SET T139_Flag_Lido = {$valor} WHERE T139_C007_Id = '7' AND T139_Id IN ('900', '901')",
        'COMMIT',
    ), $nome . ' grava: ' . json_encode($banco->passos));
}
// Restaurar é o caminho de volta. A cotação, a ordem e a D.I. têm a mesma mensagem nos dois: quando o Hardness apaga
// a da T139 (scripts/crontab/scripts-emails.php), a nossa tem de estar do mesmo lado. A T139 (MyISAM) é sempre a última.
foreach (array('lixeira' => '1', 'restaurar' => '0') as $nome => $valor) {
    $banco = $donas();
    [$status, $feito] = $comando($banco, $nome, $marcadas);
    exigir($status === 200 && ($feito['ok'] ?? false) === true && count($banco->passos) === 4, $nome . ' grava: ' . $status . ' ' . json_encode($banco->passos));
    exigir(str_contains($banco->passos[0], 'UPDATE fx_email_envio e JOIN T139 g ON') && str_contains($banco->passos[0], "SET e.lixeira = {$valor}") && str_contains($banco->passos[0], "g.T139_C007_Id = '7' AND g.T139_Id IN ('900', '901')"), $nome . ', o par da T139 vai junto: ' . $banco->passos[0]);
    exigir(array_slice($banco->passos, 1) === array(
        "UPDATE fx_email_envio SET lixeira = {$valor} WHERE usuario = '7' AND id IN ('12')",
        "UPDATE T139 SET T139_Flag_Excluir = {$valor} WHERE T139_C007_Id = '7' AND T139_Id IN ('900', '901')",
        'COMMIT',
    ), $nome . ', dos dois historicos: ' . json_encode($banco->passos));
}

// Recusas: mensagem de outro usuário no meio (com ou sem a aba no envio), chave torta, nada marcado e sem a 13.
foreach (array(array('900', '901', '902'), array('-12', '-13'), array('900 OR 1=1'), array('')) as $chaves) {
    foreach (array('', 'inexistente') as $aba) {
        foreach (array('lixeira', 'restaurar') as $nome) {
            $banco = $donas();
            [, $feito] = $comando($banco, $nome, array('chaves' => $chaves, 'aba' => $aba));
            exigir(($feito['ok'] ?? true) === false && $banco->passos === array(), $nome . ' recusa ' . json_encode($chaves) . ': ' . json_encode($feito));
        }
    }
}
[, $feito] = $comando($donas(), 'lidas', array('aba' => 'inexistente'));
exigir(($feito['ok'] ?? true) === false, 'nada marcado: ' . json_encode($feito));
$banco = $donas();
[$status] = $comando($banco, 'lixeira', $marcadas, array());
exigir($status === 403 && $banco->passos === array(), 'sem a 13 nao exclui: ' . $status);
[$status] = $comando($banco, 'restaurar', $marcadas, array());
exigir($status === 403 && $banco->passos === array(), 'sem a 13 nao restaura: ' . $status);
// A T139 não volta no ROLLBACK: a falha na outra tabela não pode achar a T139 já marcada.
foreach (array('lidas', 'naolidas', 'lixeira', 'restaurar') as $nome) {
    $banco = $donas();
    $banco->recusar = array('UPDATE fx_email_envio SET');
    [, $feito] = $comando($banco, $nome, $marcadas);
    exigir($feito['ok'] === false && end($banco->passos) === 'ROLLBACK' && !str_contains(implode("\n", $banco->passos), 'UPDATE T139'), $nome . ', a falha nao deixa marcacao parcial: ' . json_encode($banco->passos));
}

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
// E-mail novo: sai pela caixa do usuário e fica em fx_email_envio, que a lista de enviados lê. O envio é injetado.
$enviados = array();
$recusaDoServidor = null;
Escrita::$carteiro = static function (array $caixa, array $mensagem) use (&$enviados, &$recusaDoServidor): ?string {
    $enviados[] = array($caixa, $mensagem);
    return $recusaDoServidor;
};
$comCaixa = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM C004', array(array('C004_Nome_Abreviado' => 'FIXAR', 'C004_Nome_Empresa' => 'FIXAR LTDA')))
    ->quando('C007_Email_SMTP_Senha', array(array('C007_Email' => 'eu@fixar.com', 'C007_Primeiro_Nome' => 'Bia', 'C007_Email_SMTP_Usuario' => '', 'C007_Email_SMTP_Senha' => 'x', 'C007_Email_Assinatura' => '<p>Bia</p>')));
$comandar = static fn (string $nome, BancoFalso $banco, array $post, array $permissoes = array(13)): array => pedirJson('est', 'emails', 'comando/' . $nome, post: $post + array('chave' => ''), envio: true, permissoes: $permissoes, banco: $banco);
$mensagemNova = array('para' => 'ana@acme.test', 'cc' => 'caio@acme.test', 'assunto' => 'Visita', 'mensagem' => 'Passo aí <amanhã>.');
$banco = $comCaixa();
[$status, $feito] = $comandar('novo', $banco, $mensagemNova);
exigir($status === 200 && $feito === array('ok' => true, 'chave' => '', 'mensagem' => 'Visita: e-mail enviado para ana@acme.test.'), 'e-mail novo: ' . $status . ' ' . json_encode($feito));
exigir($enviados[0][0]['endereco'] === 'eu@fixar.com' && $enviados[0][0]['servidor'] !== '' && $enviados[0][1]['para'] === array('ana@acme.test') && $enviados[0][1]['cc'] === array('caio@acme.test'), 'a caixa do usuario: ' . json_encode($enviados));
exigir(str_contains($enviados[0][1]['html'], 'Passo aí &lt;amanhã&gt;.') && str_contains($enviados[0][1]['html'], '<p>Bia</p>') && str_contains($enviados[0][1]['html'], 'FIXAR'), 'o corpo no layout: ' . $enviados[0][1]['html']);
exigir(count($banco->passos) === 1 && str_contains($banco->passos[0], "INSERT INTO fx_email_envio") && str_contains($banco->passos[0], "'mensagem', '0', '', 'eu@fixar.com', 'ana@acme.test'") && str_contains($banco->passos[0], "'1', ''"), 'o aceito entra como enviado, e so no historico do framework: ' . json_encode($banco->passos));

// As recusas não enviam nem gravam.
$enviados = array();
foreach (array(
    array('novo', array(), new BancoFalso(), array('geral' => TelaDeEnvio::SEM_CAIXA)),
    array('novo', array('para' => ''), $comCaixa(), array('erros' => array('para' => Envio::SEM_PARA))),
    array('novo', array('para' => 'ana'), $comCaixa(), array('erros' => array('para' => Envio::INVALIDO . 'ana'))),
    array('novo', array('assunto' => ' '), $comCaixa(), array('erros' => array('assunto' => Envio::SEM_ASSUNTO))),
    array('novo', array('mensagem' => ' '), $comCaixa(), array('erros' => array('mensagem' => Escrita::SEM_MENSAGEM))),
) as [$nome, $troca, $banco, $recusa]) {
    [, $feito] = $comandar($nome, $banco, $troca + $mensagemNova);
    exigir($feito === array('ok' => false) + $recusa && $enviados === array() && $banco->passos === array(), 'recusa: ' . json_encode(array($troca, $feito)));
}
[$status] = $comandar('novo', $comCaixa(), $mensagemNova, array());
exigir($status === 403 && $enviados === array(), 'sem a 13 nao envia: ' . $status);

// A falha do servidor aparece, e o histórico a guarda como recusada: a lista só traz enviado = 1.
$recusaDoServidor = 'SMTP Error: Could not authenticate.';
$banco = $comCaixa();
[, $feito] = $comandar('novo', $banco, $mensagemNova);
exigir($feito === array('ok' => false, 'geral' => Envio::NAO_SAIU . $recusaDoServidor), 'a falha aparece: ' . json_encode($feito));
exigir(count($banco->passos) === 1 && str_contains($banco->passos[0], "'0', 'SMTP Error: Could not authenticate.'"), 'a falha nao entra como enviado: ' . json_encode($banco->passos));
$recusaDoServidor = null;

// Responder: vai a quem escreveu, com Re:, no mesmo fio, e o corpo de fora entra como texto, sem as marcas dele.
$recebido = array('T139_Pasta' => 'E', 'T139_Titulo' => 'Preço', 'T139_De' => '"Silva, Ana" <ana@acme.test>', 'T139_Para' => 'eu@fixar.com', 'T139_Mensagem_Corpo' => '<p onclick="x()">Qual o <b>preço</b>?</p><script>mau()</script><img src="https://rastro.test/a.gif">',
    'T139_Estrutura' => serialize((object) array('hardnessThreadHeaders' => array('message_id' => '<m2@acme.test>', 'references' => '<m1@fixar.com>', 'in_reply_to' => '<m1@fixar.com>')))) + $email;
$comMensagem = static fn (array $linha): BancoFalso => $comCaixa()->quando('SELECT T139_Pasta', array($linha))->quando('T139_Mensagem_Corpo', array($linha));
$resposta = array('chaves' => array('900'), 'para' => '', 'cc' => '', 'assunto' => '', 'mensagem' => 'Dez reais.');
$enviados = array();
$banco = $comMensagem($recebido);
[$status, $feito] = $comandar('responder', $banco, $resposta);
exigir($status === 200 && $feito['ok'] === true && $enviados[0][1]['para'] === array('ana@acme.test') && $enviados[0][1]['assunto'] === 'Re: Preço', 'responder: ' . $status . ' ' . json_encode($feito));
exigir($enviados[0][1]['cabecalhos'] === array('In-Reply-To' => '<m2@acme.test>', 'References' => '<m1@fixar.com> <m2@acme.test>'), 'no mesmo fio: ' . json_encode($enviados[0][1]['cabecalhos'] ?? null));
$html = $enviados[0][1]['html'];
exigir(str_contains($html, 'Dez reais.') && str_contains($html, 'escreveu em 03/11/2026 10:00') && str_contains($html, 'Qual o preço?'), 'a mensagem original vai citada: ' . $html);
exigir(!str_contains($html, 'onclick') && !str_contains($html, 'mau()') && !str_contains($html, 'rastro.test') && !str_contains($html, '<script'), 'o HTML de fora nao segue: ' . $html);
exigir(count($banco->passos) === 1 && str_contains($banco->passos[0], 'INSERT INTO fx_email_envio') && str_contains($banco->passos[0], "'1', ''"), 'a resposta aceita entra nos enviados: ' . json_encode($banco->passos));
exigir(str_contains($banco->ultima('T139_Mensagem_Corpo'), "T139_C007_Id = '7'"), 'so mensagem da propria caixa: ' . $banco->ultima('T139_Mensagem_Corpo'));

// A que a própria pessoa enviou é respondida para o destinatário, sem repetir o Re:; o digitado vale.
$comandar('responder', $comMensagem(array('T139_Pasta' => 'S', 'T139_Titulo' => 'RE: Preço') + $email), $resposta);
exigir($enviados[1][1]['para'] === array('compras@aco.com') && $enviados[1][1]['assunto'] === 'RE: Preço' && $enviados[1][1]['cabecalhos'] === array(), 'a propria mensagem enviada: ' . json_encode($enviados[1][1]));
$comandar('responder', $comMensagem($recebido), array('para' => 'outro@acme.test', 'assunto' => 'Tabela') + $resposta);
exigir($enviados[2][1]['para'] === array('outro@acme.test') && $enviados[2][1]['assunto'] === 'Tabela', 'o digitado vale: ' . json_encode($enviados[2][1]));
$comandar('responder', $comCaixa()->quando('FROM fx_email_envio', array($envio)), array('chaves' => array('-12')) + $resposta);
exigir($enviados[3][1]['para'] === array('ana@acme.test') && $enviados[3][1]['assunto'] === 'Re: Orçamento 174688', 'o envio do framework: ' . json_encode($enviados[3][1]));


// A resposta guarda o id do documento da mensagem respondida, para os filtros da lista a acharem; o modelo segue
// 'mensagem', e a ficha do documento não a conta como envio dele. A NF-e tem o número no código, e não o id.
$daNota = array('Documento' => 'NFE 555', 'T139_T007_Id' => '88') + $recebido;
foreach (array(
    array($comMensagem($daNota), '900', "'mensagem', '88', 'NFE 555'"),
    array($comMensagem(array('Documento' => 'VEN 174688', 'T139_T003_Id' => '174688') + $recebido), '900', "'mensagem', '174688', 'VEN 174688'"),
    array($comMensagem(array('Documento' => '') + $recebido), '900', "'mensagem', '0', ''"),
    array($comCaixa()->quando('SELECT documento_id', array(array('documento_id' => '174688')))->quando('FROM fx_email_envio', array($envio)), '-12', "'mensagem', '174688', 'VEN 174688'"),
) as [$banco, $chave, $gravado]) {
    $comandar('responder', $banco, array('chaves' => array($chave)) + $resposta);
    exigir(str_contains(implode("\n", $banco->passos), $gravado), 'a resposta guarda o documento: ' . $gravado . ' em ' . json_encode($banco->passos));
}
foreach (array('', 'lista/lixeira') as $lista) {
    $banco = new BancoFalso();
    pedirJson('est', 'emails', $lista, 'pagina=1&T139_T003_Id=174688', permissoes: array(13), banco: $banco);
    $sql = $banco->ultima('LIMIT');
    foreach (array('VEN' => 'T003', 'PED' => 'T005', 'NFE' => 'T007', 'COT' => 'T218', 'OC' => 'T224', 'DI' => 'T075') as $codigo => $tabela) {
        exigir(str_contains($sql, "LEFT JOIN {$tabela} ON e.documento LIKE '{$codigo} %' AND {$tabela}_Id = e.documento_id"), 'o cliente vem do documento, tambem na resposta: ' . $sql);
    }
    exigir(str_contains($sql, "IF(e.documento LIKE 'VEN %', e.documento_id, NULL)") && str_contains($sql, "IF(e.documento LIKE 'PED %', e.documento_id, NULL)"), 'orcamento e pedido, tambem na resposta: ' . $sql);
}

$enviados = array();
foreach (array(
    array($comCaixa(), array(), array('geral' => Escrita::NAO_ACHADA)),
    array($comMensagem($recebido), array('chaves' => array('900', '901')), array('geral' => Escrita::UMA_SO)),
    array($comMensagem(array('T139_De' => 'Whatsapp: +5511') + $recebido), array(), array('erros' => array('para' => Envio::SEM_PARA))),
    array((new BancoFalso())->quando('SELECT T139_Pasta', array($recebido))->quando('T139_Mensagem_Corpo', array($recebido)), array(), array('geral' => TelaDeEnvio::SEM_CAIXA)),
) as [$banco, $troca, $recusa]) {
    [, $feito] = $comandar('responder', $banco, $troca + $resposta);
    exigir($feito === array('ok' => false) + $recusa && $enviados === array() && $banco->passos === array(), 'recusa da resposta: ' . json_encode(array($troca, $feito)));
}

// Os botões, com o motivo quando falta a caixa.
[, $lista] = pedirJson('est', 'emails', '', 'pagina=1', permissoes: array(13), banco: $comCaixa());
exigir(array_column($lista['comandos'], 'onde', 'nome') === array('novo' => 'lista', 'responder' => 'selecao', 'lidas' => 'selecao', 'naolidas' => 'selecao', 'lixeira' => 'selecao') && $lista['comandos'][0]['permitido'] === array('permitido' => true), 'os botoes: ' . json_encode($lista['comandos']));
[, $lista] = pedirJson('est', 'emails', 'lista/lixeira', 'pagina=1', permissoes: array(13), banco: new BancoFalso());
exigir($lista['comandos'][1]['permitido'] === array('permitido' => false, 'motivo' => TelaDeEnvio::SEM_CAIXA), 'sem caixa, o motivo: ' . json_encode($lista['comandos']));

// Com o recebimento ligado (etc006/tab.php:24-27) há recebidos e spam, só do usuário.
$ligado = array('C031' => array('recebimentoEmail' => 'S'));
[, $lista] = pedirJson('est', 'emails', '', 'pagina=1', permissoes: array(13), banco: $comCaixa(), hardness: $ligado);
exigir(array_column($lista['abas'], 'rotulo', 'id') === array('' => 'Enviados', 'recebidos' => 'Recebidos', 'spam' => 'Spam', 'lixeira' => 'Lixeira'), 'as abas com o recebimento: ' . json_encode($lista['abas']));
$pastas = array(
    'recebidos' => array('N', array('buscar', 'novo', 'responder', 'lidas', 'naolidas', 'lixeira')),
    'spam' => array('S', array('buscar', 'lidas', 'naolidas', 'apagarspam')),
);
foreach ($pastas as $pasta => [$spam, $botoes]) {
    $banco = $comCaixa();
    [$status, $lista] = pedirJson('est', 'emails', 'lista/' . $pasta, 'pagina=1', permissoes: array(13), banco: $banco, hardness: $ligado);
    $sql = $banco->ultima('LIMIT');
    exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Lido', 'Tarefa', 'De', 'Título', 'Cliente/Fornecedor', 'Data/Hora', 'Usuário'), $pasta . ', as colunas: ' . $status . ' ' . json_encode($lista));
    exigir(str_contains($sql, "T139_Pasta = 'E'") && str_contains($sql, 'T139_Flag_Excluir = 0') && str_contains($sql, "T139_Flag_Spam = '{$spam}'") && str_contains($sql, 'T139_C007_Id = 7'), $pasta . ' do usuario (grid.php:106-120 e 207-220): ' . $sql);
    exigir(array_column($lista['comandos'], 'nome') === $botoes, $pasta . ', os botoes: ' . json_encode($lista['comandos']));
    // A imagem não tem leitor IMAP: o botão diz, em vez de falhar no clique.
    exigir($lista['comandos'][0]['permitido'] === array('permitido' => false, 'motivo' => Recebimento::SEM_LEITOR), $pasta . ', sem leitor: ' . json_encode($lista['comandos'][0]));
    [$status] = pedirJson('est', 'emails', 'lista/' . $pasta, 'pagina=1', banco: $banco, hardness: $ligado);
    exigir($status === 403, $pasta . ' sem a 13: ' . $status);
}

// Buscar: a leitura do servidor é injetada. Só o que falta entra, e nada muda no servidor.
$mensagem = static fn (array $campos = array()): array => $campos + array('assunto' => 'Oi', 'de' => 'Ana <ana@acme.test>', 'para' => 'eu@fixar.com', 'data' => 'Wed, 30 Dec 2026 12:00:00 +0000',
    'html' => '<p>Oi</p>', 'texto' => 'Oi', 'anexos' => array(), 'message_id' => '<m@acme.test>', 'references' => '', 'in_reply_to' => '');
$servidor = new class () implements CaixaRemota {
    /** @var array<int, array<string, mixed>> */
    public array $mensagens = array();
    /** @var list<string> */
    public array $pedidos = array();
    public string $falha = '';

    public function recentes(int $quantas): array
    {
        $this->pedidos[] = 'recentes';
        if ($this->falha !== '') {
            throw new RuntimeException($this->falha);
        }
        return array_slice(array_reverse(array_keys($this->mensagens)), 0, $quantas);
    }

    public function mensagem(int $uid): ?array
    {
        $this->pedidos[] = 'mensagem ' . $uid;
        return $this->mensagens[$uid] ?? null;
    }

    public function anexo(int $uid, string $parte): ?string
    {
        $this->pedidos[] = 'anexo ' . $uid . ' ' . $parte;
        return $parte === '9' ? null : 'conteudo da parte ' . $parte;
    }
};
$contas = array();
Recebimento::$servidor = static function (array $conta) use ($servidor, &$contas): CaixaRemota {
    $contas[] = $conta;
    return $servidor;
};
$receber = static fn (string $nome, BancoFalso $banco, array $post = array(), array $hardness = array(), array $permissoes = array(13), string $dados = '', string $entregas = ''): array => pedirJson('est', 'emails', 'comando/' . $nome, post: $post + array('chave' => ''), envio: true, permissoes: $permissoes, banco: $banco, hardness: $hardness + $ligado, dados: $dados, entregas: $entregas);
$comTrava = static fn (): BancoFalso => $comCaixa()->quando('GET_LOCK', array(array('ok' => '1')));
$inseridos = static fn (BancoFalso $banco): array => array_values(array_filter($banco->passos, static fn (string $sql): bool => str_contains($sql, 'INSERT INTO T139')));

$servidor->mensagens = array(
    40 => $mensagem(),
    41 => $mensagem(array('assunto' => 'RE: Orçamento [174688] 😀', 'html' => '<p>Fechado 😀</p>', 'references' => "<a@x>\r\n<b@x>",
        'anexos' => array(array('parte' => '2', 'nome' => 'nota.XML'), array('parte' => '../3', 'nome' => 'x.pdf'), array('parte' => '3', 'nome' => "../../\u{0}peça.pdf")))),
    42 => $mensagem(array('assunto' => '', 'de' => 'golpe@lixo.test', 'html' => '', 'texto' => "Ganhe <b>já</b>\nclique")),
);
$banco = $comTrava()
    ->quando('SELECT T139_Uid', array(array('T139_Uid' => '40')))
    ->quando('FROM T003 WHERE T003_Id', array(array('cliente' => '55')));
[$status, $feito] = $receber('buscar', $banco);
exigir($status === 200 && $feito === array('ok' => true, 'chave' => '', 'mensagem' => 'Entraram 2 e-mails novos.'), 'buscar: ' . $status . ' ' . json_encode($feito));
exigir($servidor->pedidos === array('recentes', 'mensagem 42', 'mensagem 41'), 'a que ja esta gravada nao e lida de novo: ' . json_encode($servidor->pedidos));
exigir($contas[0]['usuario'] === 'eu@fixar.com' && $contas[0]['senha'] === 'x' && $contas[0]['servidor'] === 'imap.hostinger.com' && $contas[0]['porta'] === 993 && $contas[0]['pasta'] === 'INBOX', 'a caixa do usuario, no provedor do ambiente: ' . json_encode($contas));
[$golpe, $resposta] = $inseridos($banco);
exigir(str_contains($golpe, "'E', '42', '(sem assunto)', 'golpe@lixo.test'") && str_contains($golpe, "'S', '7')"), 'sem cliente nem lista de permitidos, vai para o spam: ' . $golpe);
exigir(str_contains($golpe, 'Ganhe &lt;b&gt;já&lt;/b&gt;<br>'), 'o texto simples entra escapado: ' . $golpe);
exigir(str_contains($resposta, "'41', 'RE: Orçamento [174688]") && str_contains($resposta, "'174688', NULL, '55'") && str_contains($resposta, "'N', '7')"), 'o orcamento do assunto traz o cliente e tira do spam: ' . $resposta);
exigir(!str_contains($resposta, '😀') && str_contains($resposta, 'Fechado &#128512;'), 'o que nao cabe no latin1 da T139: ' . $resposta);
exigir(preg_match("/a:\\d+:\\{.*\\}/s", stripslashes($resposta), $achado) === 1, 'a estrutura gravada: ' . $resposta);
$estrutura = unserialize($achado[0], array('allowed_classes' => false));
exigir($estrutura['partes'] === array('2', '3') && $estrutura['anexosManual'][0] === 'nota.XML' && $estrutura['threadHeaders'] === array('message_id' => '<m@acme.test>', 'references' => '<a@x> <b@x>', 'in_reply_to' => ''), 'anexos com parte valida e o fio: ' . json_encode($estrutura));
exigir(preg_match("/, 'S', 'N', '7'\\)$/", $resposta) === 1, 'marca o que tem XML: ' . $resposta);

// A lista de permitidos do Hardness (T258) tira do spam, pelo endereço ou pelo domínio (comunicacaoEmail.php:894-977).
$servidor->mensagens = array(43 => $mensagem());
$banco = $comTrava()->quando('FROM T258', array(array('T258_D024_Id' => '77')));
[, $feito] = $receber('buscar', $banco);
exigir($feito['mensagem'] === 'Entrou 1 e-mail novo.' && str_contains($inseridos($banco)[0], "NULL, NULL, '77'") && str_contains($banco->ultima('FROM T258'), "IN ('ana@acme.test', 'acme.test')"), 'permitido: ' . json_encode($banco->passos));
[, $feito] = $receber('buscar', $comTrava()->quando('SELECT T139_Uid', array(array('T139_Uid' => '43'))));
exigir($feito === array('ok' => true, 'chave' => '', 'mensagem' => 'Nenhum e-mail novo.'), 'nada novo: ' . json_encode($feito));

// Recusas da busca: nada entra.
$servidor->falha = 'Senha recusada.';
foreach (array(
    array($comTrava(), array(), Recebimento::FALHA . 'Senha recusada.'),
    array($comCaixa(), array(), Recebimento::EM_ANDAMENTO),
    array(new BancoFalso(), array(), Recebimento::SEM_CAIXA),
) as [$banco, $hardness, $motivo]) {
    [, $feito] = $receber('buscar', $banco, hardness: $hardness);
    exigir($feito === array('ok' => false, 'geral' => $motivo) && $inseridos($banco) === array(), 'recusa da busca: ' . json_encode($feito));
}
$servidor->falha = '';
$banco = $comTrava();
$banco->recusar = array('INSERT INTO T139');
[, $feito] = $receber('buscar', $banco);
exigir(($feito['ok'] ?? true) === false && ($feito['geral'] ?? '') !== '', 'a falha ao gravar aparece: ' . json_encode($feito));
foreach (array('buscar', 'apagarspam') as $nome) {
    $banco = $comTrava();
    [$status] = $receber($nome, $banco, array('chaves' => array('900')), array('C031' => array('recebimentoEmail' => 'N')));
    exigir($status === 404 && $banco->passos === array(), $nome . ' com o recebimento desligado: ' . $status);
    [$status] = $receber($nome, $banco, array('chaves' => array('900')), permissoes: array());
    exigir($status === 403 && $banco->passos === array(), $nome . ' sem a 13: ' . $status);
}

// Abrir a recebida sem corpo busca no servidor e grava; a consulta não busca.
$gravada = array('T139_Mensagem_Corpo' => '', 'T139_Estrutura' => '', 'T139_Titulo' => 'Oi') + $email;
$semCorpo = static function (array $linha, array $daCaixa) use ($comCaixa): BancoFalso {
    $banco = $comCaixa();
    return $banco->quando('T139_Uid > 0', array($daCaixa))->quando('T139_Mensagem_Corpo', static function () use ($banco, $linha): array {
        $gravou = str_contains(implode("\n", $banco->passos), 'SET T139_Mensagem_Corpo');
        return array(($gravou ? array('T139_Mensagem_Corpo' => '<p>Oi</p>') : array()) + $linha);
    });
};
$naCaixa = array('T139_Uid' => '43', 'T139_Titulo' => 'Oi', 'T139_Estrutura' => '');
$servidor->pedidos = array();
$banco = $semCorpo($gravada, $naCaixa);
[, $aberto] = $receber('abrir', $banco, array('chave' => '900'));
exigir(($aberto['email']['corpo'] ?? '') === '<p>Oi</p>' && $aberto['email']['aviso'] === '' && $servidor->pedidos === array('mensagem 43'), 'o corpo que faltava: ' . json_encode($aberto));
exigir(str_contains($banco->passos[0], "T139_Mensagem_Corpo = '<p>Oi</p>'") && str_contains($banco->passos[0], "T139_Id = '900' AND T139_C007_Id = '7'") && str_contains($banco->ultima('T139_Uid > 0'), "T139_C007_Id = '7'"), 'grava so na caixa do usuario: ' . json_encode($banco->passos));
$servidor->pedidos = array();
$banco = $semCorpo($gravada, $naCaixa);
pedirJson('est', 'emails', 'consulta/leitura', 'id=900', permissoes: array(13), banco: $banco, hardness: $ligado);
$receber('abrir', $semCorpo($gravada, $naCaixa), array('chave' => '900'), array('C031' => array('recebimentoEmail' => 'N')));
exigir($servidor->pedidos === array() && $banco->passos === array(), 'a consulta e o recebimento desligado nao vao ao servidor: ' . json_encode($servidor->pedidos));
// O número da mensagem recomeça quando a caixa muda de provedor: outro assunto é outra mensagem.
$banco = $semCorpo(array('T139_Titulo' => 'Proposta') + $gravada, array('T139_Titulo' => 'Proposta') + $naCaixa);
[, $aberto] = $receber('abrir', $banco, array('chave' => '900'));
exigir($aberto['ok'] === true && $aberto['email']['corpo'] === '' && str_contains($aberto['email']['aviso'], Recebimento::SUMIU) && !str_contains(implode($banco->passos), 'T139_Mensagem_Corpo'), 'nao grava o corpo de outra mensagem: ' . json_encode($aberto));

// O anexo que não está em disco vem do servidor, pela parte gravada ou pela posição na estrutura do Hardness
// (comunicacaoEmail.php:536); a enviada e a parte que não é da mensagem não vão ao servidor.
$pasta = sys_get_temp_dir() . '/fx-emails-' . bin2hex(random_bytes(6));
$doServidor = static fn (string $estrutura): BancoFalso => $semCorpo(array('T139_Mensagem_Corpo' => 'x', 'T139_Estrutura' => $estrutura) + $gravada, array('T139_Estrutura' => $estrutura) + $naCaixa);
$nossa = serialize(array('anexosManual' => array("../a\\b\u{1}.pdf", 'sumiu.pdf', 'torta.pdf'), 'partes' => array('2', '9', '1 BODY[]')));
foreach (array(array($nossa, '0', '..-a-b.pdf', '2'), array(serialize($mime), '2', 'peça.xml', '4')) as [$estrutura, $numero, $nome, $parte]) {
    [, $baixado] = $receber('anexo', $doServidor($estrutura), array('chave' => '900', 'anexo' => $numero), dados: $pasta, entregas: $pasta);
    exigir(($baixado['ok'] ?? false) === true && $baixado['arquivo']['nome'] === $nome, 'o anexo do servidor: ' . json_encode($baixado));
    exigir(Fx\Framework\Servico\Entrega::tirar($pasta, basename($baixado['arquivo']['rota']))['conteudo'] === 'conteudo da parte ' . $parte, 'a parte ' . $parte);
}
array_map('unlink', glob($pasta . '/*') ?: array());
rmdir($pasta);
$servidor->pedidos = array();
foreach (array(array($nossa, '2'), array($nossa, '7'), array($nossa, '../0'), array(serialize(array('anexosManual' => array('Cotacao.pdf'))), '0')) as [$estrutura, $numero]) {
    [, $recusado] = $receber('anexo', $doServidor($estrutura), array('chave' => '900', 'anexo' => $numero), dados: '/nao-existe');
    exigir(($recusado['ok'] ?? true) === false && !isset($recusado['arquivo']) && !str_contains(implode($servidor->pedidos), 'anexo'), 'anexo ' . $numero . ' nao vai ao servidor: ' . json_encode($recusado));
}
[, $recusado] = $receber('anexo', $doServidor($nossa), array('chave' => '900', 'anexo' => '1'), dados: '/nao-existe');
exigir($recusado['geral'] === Fx\Prog\Est\Emails\Leitura::SEM_ARQUIVO . ' ' . Recebimento::SUMIU, 'o anexo que sumiu: ' . json_encode($recusado));

// Apagar o spam marcado é de vez, com a agenda e a tarefa que só ele tinha (excluirSpamsMarcados, comunicacaoEmail.php:673-699).
$spam = static fn (): BancoFalso => (new BancoFalso())
    ->quando("T139_Flag_Spam = 'S'", array(array('T139_Id' => '900'), array('T139_Id' => '901')))
    ->quando('SELECT DISTINCT D085_T259_Id', array(array('D085_T259_Id' => '31')));
$banco = $spam();
[, $feito] = $receber('apagarspam', $banco, array('chaves' => array('900', '901'), 'aba' => 'spam'));
exigir($feito === array('ok' => true, 'chave' => ''), 'apagar o spam: ' . json_encode($feito));
exigir($banco->passos === array(
    "DELETE FROM D085 WHERE D085_T139_Id IN ('900', '901')",
    "DELETE FROM T259 WHERE T259_Id IN ('31') AND NOT EXISTS (SELECT 1 FROM D085 WHERE D085_T259_Id = T259_Id)",
    "DELETE FROM T139 WHERE T139_C007_Id = '7' AND T139_Pasta = 'E' AND T139_Flag_Spam = 'S' AND T139_Flag_Excluir = 0 AND T139_Id IN ('900', '901')",
    'COMMIT',
), 'o que apaga: ' . json_encode($banco->passos));
exigir(str_contains($banco->ultima("T139_Flag_Spam = 'S'"), "T139_C007_Id = '7'"), 'so o spam do usuario');
foreach (array(array('900', '901', '902'), array('-12'), array('900 OR 1=1'), array()) as $chaves) {
    foreach (array('spam', 'inexistente') as $aba) {
        $banco = $spam();
        [, $feito] = $receber('apagarspam', $banco, array('chaves' => $chaves, 'aba' => $aba));
        exigir(($feito['ok'] ?? true) === false && $banco->passos === array(), 'nao apaga ' . json_encode($chaves) . ': ' . json_encode($feito));
    }
}
$banco = $spam();
$banco->recusar = array('DELETE FROM T139');
[, $feito] = $receber('apagarspam', $banco, array('chaves' => array('900', '901')));
exigir($feito['ok'] === false && end($banco->passos) === 'ROLLBACK', 'a falha desfaz: ' . json_encode($banco->passos));
Recebimento::$servidor = null;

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
