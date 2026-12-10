<?php

// A tela cad/usuario (Configuração > Usuário, legado cad030FormCadastroUsuarioSimples) abre direto
// no cadastro de quem está na sessão (Tela\Base::registro): sem lista, sem incluir, sem abrir nem
// gravar outro usuário, e nunca a conta 63 (ADR 0027).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$ana = static fn (): BancoFalso => (new BancoFalso())->quando('FROM C007', array(array(
    'C007_Id' => '7', 'C007_Login' => 'ana', 'C007_Nome' => 'ANA SILVA', 'C007_Email' => 'ana@fixar.com.br',
    'C007_Senha' => password_hash('Segredo1', PASSWORD_BCRYPT), 'C007_Senha_Anterior_1' => 'velha',
    'C007_Email_SMTP_Senha' => 'smtp-guardada',
)));
$campos = array('C007_Login' => 'outro', 'C007_Nome' => 'Ana Souza', 'C007_Cpf' => '', 'C007_Cnpj' => '', 'C007_Email' => 'Ana@Fixar.com.br');

[$status] = pedirJson('cad', 'usuario', permissoes: array());
exigir($status === 403, 'sem a C029 86 a tela recusa');

[$status, $lista] = pedirJson('cad', 'usuario', permissoes: array(86));
exigir($status === 200 && $lista === array('titulo' => 'Usuário', 'edicao' => 'ficha', 'registro' => '7'), 'sem lista: a rota diz o registro da sessão: ' . json_encode($lista));

[$status, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', permissoes: array(86), banco: $ana());
$ids = array_column($ficha['campos'] ?? array(), 'id');
exigir($status === 200 && in_array('C007_Nome', $ids, true) && !in_array('C007_Email_POP_Servidor', $ids, true), 'abre a ficha do próprio usuário: ' . json_encode($ids));
exigir(!str_contains(json_encode($ficha), 'C007_Senha"') && !str_contains(json_encode($ficha), '$2y$'), 'a ficha não leva a senha nem o hash');
exigir(!array_filter($ficha['comandos'] ?? array(), static fn (array $c): bool => ($c['nome'] ?? '') === 'excluir'), 'a ficha não exclui');

[, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', permissoes: array(86), banco: $ana(), hardness: array('C031' => array('recebimentoEmail' => 'S')));
exigir(in_array('C007_Email_POP_Servidor', array_column($ficha['campos'] ?? array(), 'id'), true), 'com o recebimento de e-mail ligado, o IMAP aparece (form.php:1096)');

[$status] = pedirJson('cad', 'usuario', 'form', 'acaoId=8', permissoes: array(86), banco: $ana());
exigir($status === 404, 'não abre o cadastro de outro usuário');
[$status] = pedirJson('cad', 'usuario', 'form', permissoes: array(86), banco: $ana());
exigir($status === 404, 'não abre a ficha de inclusão');

[, $recusa, $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=8', post: $campos, envio: true, permissoes: array(86), banco: $ana());
exigir(($recusa['ok'] ?? null) === false && $banco->passos === array(), 'não grava outro usuário: ' . json_encode($recusa));
[, $recusa, $banco] = pedirJson('cad', 'usuario', 'form', post: $campos, envio: true, permissoes: array(86), banco: $ana());
exigir(($recusa['ok'] ?? null) === false && $banco->passos === array(), 'não inclui: ' . json_encode($recusa));

[$status] = pedirJson('cad', 'usuario', 'form', 'acaoId=63', permissoes: array(86), banco: $ana(), usuario: 63);
exigir($status === 404, 'a conta 63 não abre (ADR 0027)');

[$status, $gravou, $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: $campos, envio: true, permissoes: array(86), banco: $ana());
$update = (string) ($banco->passos[0] ?? '');
exigir(($gravou['ok'] ?? null) === true && str_contains($update, "C007_Nome = 'ANA SOUZA'") && str_contains($update, "'Ana@Fixar.com.br'"), 'grava o próprio cadastro, com o e-mail como veio: ' . $update . json_encode($gravou));
exigir(!str_contains($update, 'C007_Login') && !str_contains($update, 'C007_Senha'), 'o login e a senha não se gravam por aqui: ' . $update);

[, $recusa] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array('C007_Nome' => '', 'C007_Cpf' => '123') + $campos, envio: true, permissoes: array(86), banco: $ana());
exigir(array_keys($recusa['erros'] ?? array()) === array('C007_Nome', 'C007_Cpf'), 'nome obrigatório e CPF válido (configuracoes/C007.php): ' . json_encode($recusa));

// Ticket 03: a senha do SMTP é campo segredo. Grava o que vier, mas não volta ao navegador.
[, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', permissoes: array(86), banco: $ana());
$smtp = array_values(array_filter($ficha['campos'], static fn (array $c): bool => $c['id'] === 'C007_Email_SMTP_Senha'))[0] ?? array();
exigir(($smtp['valor'] ?? null) === '' && ($smtp['segredo'] ?? false) === true && !str_contains(json_encode($ficha), 'smtp-guardada'), 'a ficha não traz a senha do SMTP: ' . json_encode($smtp));

[, , $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array('C007_Email_SMTP_Senha' => '') + $campos, envio: true, permissoes: array(86), banco: $ana());
exigir(!str_contains($banco->passos[0] ?? '', 'C007_Email_SMTP_Senha'), 'vazia, a senha do SMTP fica como está: ' . ($banco->passos[0] ?? ''));

[, , $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array('C007_Email_SMTP_Senha' => 'NovaSmtp9') + $campos, envio: true, permissoes: array(86), banco: $ana());
exigir(str_contains($banco->passos[0] ?? '', "C007_Email_SMTP_Senha = 'NovaSmtp9'"), 'preenchida, grava como veio, sem maiúsculas: ' . ($banco->passos[0] ?? ''));
$auditoria = implode("\n", array_filter($banco->passos, static fn (string $sql): bool => str_contains($sql, 'T162')));
exigir($auditoria !== '' && !str_contains($auditoria, 'NovaSmtp9') && !str_contains($auditoria, 'smtp-guardada') && str_contains($auditoria, "C007_Email_SMTP_Senha = \'***\'"), 'a T162 não guarda a senha do SMTP: ' . $auditoria);
