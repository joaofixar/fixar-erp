<?php

// As telas cad/usuarios e cad/usuariosinativos (legado cad030GridUsuarios, cad030GridUsuariosInativos,
// cad030FormCadastroUsuario e cad030FormParametrosUsuario): o recorte de ativos e inativos, a ficha
// sem a senha de login, a 63 de fora e as regras da C007.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$usuario = static fn (string $ativo = 'S', array $mais = array(), ?BancoFalso $banco = null): BancoFalso => ($banco ?? (new BancoFalso())->quando('C007_Login = ', array()))->quando('FROM C007', array($mais + array(
    'C007_Id' => '9', 'C007_Ativo' => $ativo, 'C007_Login' => 'joao', 'C007_Primeiro_Nome' => 'JOAO', 'C007_Nome' => 'JOAO SILVA', 'C007_Flag_Vendedor' => 'V',
    'C007_Senha' => password_hash('Segredo1', PASSWORD_BCRYPT), 'C007_Senha_Anterior_1' => 'U2VncmVkbzA=', 'C007_Email_SMTP_Senha' => 'smtp-guardada',
)));

[$status] = pedirJson('cad', 'usuarios', permissoes: array(86));
exigir($status === 403, 'sem a C029 84 a tela recusa');

[$status, $lista, $banco] = pedirJson('cad', 'usuarios', '', 'C007_Primeiro_Nome=jo&fx_supervisor=ana&C007_Flag_Vendedor=V', permissoes: array(84), banco: $usuario());
$sql = $banco->ultima('FROM C007');
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'Usuário', 'Nome completo', 'Tipo', 'Empresa - Perfil', 'Supervisor', 'Substituto', 'Alteração senha'), 'as colunas do legado: ' . json_encode(array_column($lista['colunas'] ?? array(), 'rotulo')));
exigir(array_column($lista['filtros'], 'id') === array('C007_Primeiro_Nome', 'fx_supervisor', 'C007_Flag_Vendedor'), 'os filtros: usuário, supervisor e tipo');
exigir(str_contains($sql, "C007.C007_Ativo = 'S'") && str_contains($sql, 'C007.C007_Id <> 63') && str_contains($sql, "LIKE '%jo%'") && str_contains($sql, "LIKE '%ana%'") && str_contains($sql, "C007_Flag_Vendedor = 'V'"), 'só os ativos, sem a 63, com os filtros: ' . $sql);
exigir(!str_contains($sql, 'C007_Senha'), 'a lista não lê a senha');
[, $lista, $banco] = pedirJson('cad', 'usuariosinativos', permissoes: array(84), banco: $usuario('N'));
exigir(str_contains($banco->ultima('FROM C007'), "C007.C007_Ativo = 'N'") && array_column($lista['filtros'], 'id') === array('C007_Primeiro_Nome') && !in_array('Substituto', array_column($lista['colunas'], 'rotulo'), true), 'os inativos, com o filtro do legado: ' . $banco->ultima('FROM C007'));

// A ficha: sem a senha de login, com a do SMTP como segredo.
[$status, $ficha] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', permissoes: array(84), banco: $usuario());
$ids = array_column($ficha['campos'] ?? array(), 'id');
$json = (string) json_encode($ficha);
exigir($status === 200 && in_array('C007_Login', $ids, true) && in_array('C007_Valor_Maximo_PO', $ids, true) && in_array('C007A_Ramal', $ids, true), 'a ficha leva Usuário e Parâmetros: ' . json_encode($ids));
exigir(array_column($ficha['secoes'] ?? array(), 'rotulo') === array('Usuário', 'Parâmetros'), 'nas seções Usuário e Parâmetros: ' . json_encode($ficha['secoes'] ?? null));
exigir(!in_array('C007_Senha', $ids, true) && !str_contains($json, '$2y$') && !str_contains($json, 'U2VncmVkbzA=') && !str_contains($json, 'smtp-guardada'), 'sem senha de login, hash, histórico nem a senha do SMTP');
exigir((array_values(array_filter($ficha['campos'], static fn (array $c): bool => $c['id'] === 'C007_Email_SMTP_Senha'))[0]['segredo'] ?? false) === true, 'a senha do SMTP é segredo');
exigir(($ficha['campos'][array_search('C007_D020_Id', $ids, true)]['dependeDe'] ?? '') === 'C007_D018_Id', 'a cidade depende da UF');

// O recorte (pertence): o ativo não abre nos inativos e vice-versa; a 63 em nenhuma.
[$status] = pedirJson('cad', 'usuariosinativos', 'form', 'acaoId=9', permissoes: array(84), banco: $usuario('S'));
exigir($status === 404, 'o ativo não abre na lista de inativos');
[$status] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', permissoes: array(84), banco: $usuario('N'));
exigir($status === 404, 'o inativo não abre na lista de ativos');
[$status] = pedirJson('cad', 'usuarios', 'form', 'acaoId=63', permissoes: array(84), banco: $usuario('S', array('C007_Id' => '63')));
exigir($status === 404, 'a 63 não abre');
[, $r, $banco] = pedirJson('cad', 'usuarios', 'form', 'acaoId=63', post: array('C007_Primeiro_Nome' => 'X', 'C007_Nome' => 'X', 'C007_Flag_Vendedor' => 'N'), envio: true, permissoes: array(84), banco: $usuario('S', array('C007_Id' => '63')));
exigir(($r['ok'] ?? null) === false && $banco->passos === array(), 'a 63 não grava');

// A gravação: as regras da C007 e o login de outro ativo.
$campos = array('C007_Flag_Vendedor' => 'V', 'C007_Ativo' => 'S', 'C007_Login' => 'joao', 'C007_Primeiro_Nome' => 'João', 'C007_Nome' => 'João Silva', 'C007_Cpf' => '', 'C007_Cnpj' => '', 'C007_Email_SMTP_Senha' => '', 'C007_Senha' => 'Injetada1');
[, $r] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', post: array('C007_Primeiro_Nome' => '', 'C007_Nome' => '', 'C007_Cpf' => '111') + $campos, envio: true, permissoes: array(84), banco: $usuario());
exigir(array_keys($r['erros'] ?? array()) === array('C007_Primeiro_Nome', 'C007_Nome', 'C007_Cpf'), 'primeiro nome e nome obrigatórios, CPF válido (configuracoes/C007.php): ' . json_encode($r));
$repetido = $usuario(banco: (new BancoFalso())->quando('C007_Login = ', array(array('usuario' => '12 - MARIA'))));
[, $r] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', post: $campos, envio: true, permissoes: array(84), banco: $repetido);
exigir(str_contains($r['erros']['C007_Login'] ?? '', '12 - MARIA'), 'recusa o login de outro ativo (form.php:267): ' . json_encode($r));
[, $r, $banco] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', post: $campos, envio: true, permissoes: array(84), banco: $usuario());
$update = array_values(array_filter($banco->passos, static fn (string $s): bool => str_starts_with($s, 'UPDATE C007 ')))[0] ?? '';
exigir(($r['ok'] ?? null) === true && str_contains($update, "C007_Primeiro_Nome = 'JOÃO'") && str_contains($update, "C007_Login = 'joao'"), 'grava o usuário: ' . $update . json_encode($r));
exigir(!str_contains($update, 'C007_Senha') && !str_contains($update, 'Injetada1'), 'a senha de login não se grava pela ficha, nem a do SMTP vazia: ' . $update);

// Exclui como o gExcluirLinha do legado; a T162 não guarda a senha do SMTP, o hash nem o histórico.
[, $r, $banco] = pedirJson('cad', 'usuariosinativos', 'comando/excluir', post: array('chave' => '9', 'confirmado' => 'S'), envio: true, permissoes: array(84), banco: $usuario('N'));
$auditoria = implode('', array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'T162')));
exigir(($r['ok'] ?? null) === true && in_array('DELETE FROM C007 WHERE C007_Id = 9', $banco->passos, true), 'exclui o usuário inativo: ' . json_encode($banco->passos));
exigir($auditoria !== '' && !str_contains($auditoria, 'smtp-guardada') && !str_contains($auditoria, '$2y$') && !str_contains($auditoria, 'U2VncmVkbzA='), 'a exclusão audita sem segredo nem senha: ' . $auditoria);
[, $r, $banco] = pedirJson('cad', 'usuarios', 'comando/excluir', post: array('chave' => '63', 'confirmado' => 'S'), envio: true, permissoes: array(84), banco: $usuario('S', array('C007_Id' => '63')));
exigir(($r['ok'] ?? null) === false && $banco->passos === array(), 'a 63 não sai');
