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
$sql = $banco->ultima('fx_supervisor');
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'Usuário', 'Nome completo', 'Tipo', 'Empresa - Perfil', 'Supervisor', 'Substituto', 'Alteração senha', 'Equipes', 'Último acesso'), 'as colunas do legado: ' . json_encode(array_column($lista['colunas'] ?? array(), 'rotulo')));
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
// Revisão de 16/12/2026: uma seção, nos assuntos da bancada; Compras só para o comprador.
exigir(array_column($ficha['secoes'] ?? array(), 'rotulo') === array('Usuário') && array_column($ficha['secoes'][0]['grupos'] ?? array(), 'rotulo') === array('Identificação', 'Restrições de acesso', 'Vendas', 'Compras', 'Caixa de e-mail'), 'os assuntos da ficha: ' . json_encode($ficha['secoes'] ?? null));
foreach (array('C007_Cpf', 'C007_Cnpj', 'C007_Endereco', 'C007_C007_Id', 'C007_Flag_Departamento', 'C007_IPV_1', 'C007_Cota_Vendas_Diaria', 'C007_Programacao_Vendas') as $saiu) {
    exigir(!in_array($saiu, $ids, true), $saiu . ' saiu da ficha');
}
exigir(($ficha['campos'][array_search('C007_Valor_Maximo_PO', $ids, true)]['quando'] ?? null) === array('campo' => 'C007_Flag_Vendedor', 'valores' => array('C')), 'os limites de compra só aparecem para o comprador');
exigir(!in_array('C007_Senha', $ids, true) && !str_contains($json, '$2y$') && !str_contains($json, 'U2VncmVkbzA=') && !str_contains($json, 'smtp-guardada'), 'sem senha de login, hash, histórico nem a senha do SMTP');
exigir((array_values(array_filter($ficha['campos'], static fn (array $c): bool => $c['id'] === 'C007_Email_SMTP_Senha'))[0]['segredo'] ?? false) === true, 'a senha do SMTP é segredo');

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
exigir(array_keys($r['erros'] ?? array()) === array('C007_Nome', 'C007_Primeiro_Nome'), 'nome e primeiro nome obrigatórios (configuracoes/C007.php): ' . json_encode($r));
$repetido = $usuario(banco: (new BancoFalso())->quando('C007_Login = ', array(array('usuario' => '12 - MARIA'))));
[, $r] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', post: $campos, envio: true, permissoes: array(84), banco: $repetido);
exigir(str_contains($r['erros']['C007_Login'] ?? '', '12 - MARIA'), 'recusa o login de outro ativo (form.php:267): ' . json_encode($r));
[, $r, $banco] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', post: $campos, envio: true, permissoes: array(84), banco: $usuario());
$update = array_values(array_filter($banco->passos, static fn (string $s): bool => str_starts_with($s, 'UPDATE C007 ')))[0] ?? '';
exigir(($r['ok'] ?? null) === true && str_contains($update, "C007_Primeiro_Nome = 'JOÃO'") && str_contains($update, "C007_Login = 'joao'"), 'grava o usuário: ' . $update . json_encode($r));
exigir(!str_contains($update, 'C007_Senha') && !str_contains($update, 'Injetada1'), 'a senha de login não se grava pela ficha, nem a do SMTP vazia: ' . $update);

// A mesma caixa de e-mail da janela do usuário, no provedor do ambiente (ADR 0070; sem variável, a Hostinger).
use Fx\Dominio\Usuario\CaixaDeEmail;

$caixa = static fn (BancoFalso $banco): string => implode("\n", array_filter($banco->passos, static fn (string $s): bool => str_starts_with($s, 'UPDATE C007 ') && str_contains($s, 'C007_Email')));
[, $ficha] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', permissoes: array(84), banco: $usuario(), hardness: array('C031' => array('recebimentoEmail' => 'S')));
$ids = array_values(array_filter(array_column($ficha['campos'] ?? array(), 'id'), static fn (string $id): bool => str_starts_with($id, 'C007_Email')));
exigir($ids === array('C007_Email', 'C007_Email_SMTP_Senha', 'C007_Email_Assinatura'), 'a caixa só pede endereço, senha e assinatura, mesmo com o recebimento ligado: ' . json_encode($ids));
[, $r, $banco] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', post: $campos + array('C007_Email' => 'Joao@Fixar.com.br'), envio: true, permissoes: array(84), banco: $usuario());
exigir(($r['erros'] ?? array()) === array('C007_Email_SMTP_Senha' => CaixaDeEmail::SENHA_OBRIGATORIA) && $caixa($banco) === '', 'endereço novo exige senha: ' . json_encode($r));
[, $r, $banco] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', post: array('C007_Email' => 'Joao@Fixar.com.br', 'C007_Email_SMTP_Senha' => 'Caixa123') + $campos, envio: true, permissoes: array(84), banco: $usuario());
$sql = $caixa($banco);
exigir(($r['ok'] ?? null) === true && str_contains($sql, "C007_Email_SMTP_Servidor = 'smtp.hostinger.com'") && str_contains($sql, "C007_Email = 'joao@fixar.com.br'") && str_contains($sql, "C007_Email_SMTP_Usuario = 'joao@fixar.com.br'") && str_contains($sql, "C007_Email_POP_Servidor = 'imap.hostinger.com'"), 'grava a Hostinger: ' . $sql . json_encode($r));
[, $r, $banco] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', post: array('C007_Email' => '') + $campos, envio: true, permissoes: array(84), banco: $usuario());
exigir(($r['ok'] ?? null) === true && str_contains($caixa($banco), 'C007_Email_SMTP_Servidor = NULL') && str_contains($caixa($banco), 'C007_Email_SMTP_Senha = NULL'), 'sem endereço, apaga a caixa: ' . $caixa($banco));
$novaCaixa = array('C007_Flag_Vendedor' => 'N', 'C007_Ativo' => 'S', 'C007_Login' => 'bia', 'C007_Primeiro_Nome' => 'Bia', 'C007_Nome' => 'Bia Lima', 'C007_Email' => 'bia@fixar.com.br', 'fx_senha_inicial' => 'Inicial12', 'fx_senha_confirmacao' => 'Inicial12');
[, $r] = pedirJson('cad', 'usuarios', 'form', post: $novaCaixa, envio: true, permissoes: array(84), banco: $usuario());
exigir(($r['erros'] ?? array()) === array('C007_Email_SMTP_Senha' => CaixaDeEmail::SENHA_OBRIGATORIA), 'a inclusão com endereço exige a senha da caixa: ' . json_encode($r));
[, $r, $banco] = pedirJson('cad', 'usuarios', 'form', post: $novaCaixa + array('C007_Email_SMTP_Senha' => 'Caixa123'), envio: true, permissoes: array(84), banco: $usuario());
exigir(($r['ok'] ?? null) === true && str_contains($caixa($banco), "C007_Email_SMTP_Usuario = 'bia@fixar.com.br'") && count(array_filter($banco->passos, static fn (string $s): bool => str_starts_with($s, 'UPDATE C007 SET C007_Senha'))) === 1, 'a inclusão grava a caixa e a senha inicial: ' . json_encode($banco->passos));

// Exclui como o gExcluirLinha do legado; a T162 não guarda a senha do SMTP, o hash nem o histórico.
[, $r, $banco] = pedirJson('cad', 'usuariosinativos', 'comando/excluir', post: array('chave' => '9', 'confirmado' => 'S'), envio: true, permissoes: array(84), banco: $usuario('N'));
$auditoria = implode('', array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'T162')));
exigir(($r['ok'] ?? null) === true && in_array('DELETE FROM C007 WHERE C007_Id = 9', $banco->passos, true), 'exclui o usuário inativo: ' . json_encode($banco->passos));
exigir($auditoria !== '' && !str_contains($auditoria, 'smtp-guardada') && !str_contains($auditoria, '$2y$') && !str_contains($auditoria, 'U2VncmVkbzA='), 'a exclusão audita sem segredo nem senha: ' . $auditoria);
[, $r, $banco] = pedirJson('cad', 'usuarios', 'comando/excluir', post: array('chave' => '63', 'confirmado' => 'S'), envio: true, permissoes: array(84), banco: $usuario('S', array('C007_Id' => '63')));
exigir(($r['ok'] ?? null) === false && $banco->passos === array(), 'a 63 não sai');

// Ticket 10: a aba Perfil, as empresas e o perfil em cada uma (C019, cad030FormPerfilUsuario).
use Fx\Prog\Cad\Usuarioempresas\Regras as Empresas;

$ligacao = static fn (array $outra = array()): BancoFalso => $usuario(banco: (new BancoFalso())
    ->quando('C019_Id <> ', $outra)
    ->quando('FROM C019', array(array('C019_Id' => '30', 'C019_C007_Id' => '9', 'C019_C004_Id' => '1', 'C019_C021_Id' => '57', 'C004_Nome_Abreviado' => 'MATRIZ', 'C021_Nome_Perfil' => 'LOCAL', 'C019_Ordem_Empresa' => '1')))
    ->quando('C007_Login = ', array())
    ->quando('existe', array(array('existe' => '1')))
    ->quando('FROM C004', array(array('1' => '1')))
    ->quando('FROM C021', array(array('1' => '1'))));

[, $ficha] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', permissoes: array(84), banco: $usuario());
exigir(array_column($ficha['filhas'] ?? array(), 'id') === array('empresas') && ($ficha['filhas'][0]['rota'] ?? '') === '/fx/cad/usuarios/filha/empresas/9/', 'a ficha do usuário tem a aba Perfil: ' . json_encode($ficha['filhas'] ?? null));
[$status, $lista, $banco] = pedirJson('cad', 'usuarios', 'filha/empresas/9', permissoes: array(84), banco: $ligacao());
exigir($status === 200 && array_column(array_filter($lista['colunas'], static fn (array $c): bool => true), 'rotulo') === array('Empresa', 'Perfil', 'Ordem Acesso') && str_contains($banco->ultima('FROM C019'), "C019_C007_Id = '9'"), 'a lista das empresas do usuário: ' . json_encode($lista['colunas'] ?? $lista) . $banco->ultima('FROM C019'));
exigir(isset($lista['colunas'][2]['editavel']), 'a ordem de acesso se edita na lista');

$enviar = static fn (array $post, BancoFalso $banco, string $query = ''): array => pedirJson('cad', 'usuarios', 'filha/empresas/9/form', $query, post: $post, envio: true, permissoes: array(84), banco: $banco);
[, $r, $banco] = $enviar(array('C019_C004_Id' => '2', 'C019_C021_Id' => '57', 'C019_C007_Id' => '99'), $ligacao());
exigir(($r['ok'] ?? null) === true && str_contains($banco->passos[0] ?? '', 'INSERT INTO C019') && str_contains($banco->passos[0], "'9'") && !str_contains($banco->passos[0], "'99'"), 'inclui a ligação com o usuário da ficha, não o do envio: ' . json_encode($banco->passos));
[, $r] = $enviar(array('C019_C004_Id' => '1', 'C019_C021_Id' => '57'), $ligacao(array(array('C019_C021_Id' => '57', 'C007_Primeiro_Nome' => 'JOAO', 'C004_Nome_Empresa' => 'MATRIZ LTDA'))));
exigir(($r['erros']['C019_C021_Id'] ?? '') === Empresas::REPETIDA, 'a mesma empresa e o mesmo perfil: registro já incluído: ' . json_encode($r));
[, $r] = $enviar(array('C019_C004_Id' => '1', 'C019_C021_Id' => '58'), $ligacao(array(array('C019_C021_Id' => '57', 'C007_Primeiro_Nome' => 'JOAO', 'C004_Nome_Empresa' => 'MATRIZ LTDA'))));
exigir(str_contains($r['erros']['C019_C004_Id'] ?? '', 'já possui um perfil cadastrado para a empresa "MATRIZ LTDA"'), 'um perfil só por empresa (CAD030::verificaDuplicidade): ' . json_encode($r));
[, $r] = $enviar(array('C019_C004_Id' => '', 'C019_C021_Id' => ''), $ligacao());
exigir(array_keys($r['erros'] ?? array()) === array('C019_C004_Id', 'C019_C021_Id'), 'empresa e perfil obrigatórios: ' . json_encode($r));
[, $r, $banco] = $enviar(array('C019_C004_Id' => '1', 'C019_C021_Id' => '58'), $ligacao(), 'acaoId=30');
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'UPDATE C019 SET') && str_contains($banco->passos[0], "C019_C021_Id = '58'"), 'troca o perfil na empresa: ' . json_encode($banco->passos));
[$status] = pedirJson('cad', 'usuarios', 'filha/empresas/63', permissoes: array(84), banco: $ligacao());
exigir($status === 404, 'a 63 não tem aba Perfil aqui');
// Aberta sozinha, a tela não grava ligação sem usuário, nem mexe nas da 63.
[, $r, $banco] = pedirJson('cad', 'usuarioempresas', 'form', post: array('C019_C004_Id' => '1', 'C019_C021_Id' => '57'), envio: true, permissoes: array(84), banco: $ligacao());
exigir(($r['ok'] ?? null) === false && $banco->passos === array(), 'sozinha, não inclui ligação sem usuário: ' . json_encode($r));
[, , $banco] = pedirJson('cad', 'usuarioempresas', permissoes: array(84), banco: $ligacao());
exigir(str_contains($banco->ultima('FROM C019'), 'C019_C007_Id <> 63'), 'a lista não mostra as ligações da 63');

// Ticket 11: a senha inicial na inclusão e a troca pelo administrador.
use Fx\Framework\Seguranca\Senha;
use Fx\Prog\Cad\Usuarios\Regras as Usuarios;

[, $inclusao] = pedirJson('cad', 'usuarios', 'form', permissoes: array(84), banco: $usuario());
exigir((array_column($inclusao['campos'] ?? array(), 'valor', 'id')['C007_Flag_Ausente'] ?? null) === 'N', 'quem é incluído não nasce ausente: a porta o recusaria');
$novo = array('C007_Flag_Vendedor' => 'N', 'C007_Ativo' => 'S', 'C007_Login' => 'maria', 'C007_Primeiro_Nome' => 'Maria', 'C007_Nome' => 'Maria Souza');
$incluir = static fn (array $senha): array => pedirJson('cad', 'usuarios', 'form', post: $novo + $senha, envio: true, permissoes: array(84), banco: $usuario());
[, $r, $banco] = $incluir(array());
exigir(str_contains($r['erros'][Usuarios::SENHA] ?? '', 'entre 8 e 20') && $banco->passos === array(), 'a inclusão exige a senha inicial: ' . json_encode($r));
[, $r] = $incluir(array(Usuarios::SENHA => 'semnumero', Usuarios::CONFIRMACAO => 'outra'));
exigir(($r['erros'][Usuarios::CONFIRMACAO] ?? '') === Senha::CONFIRMACAO && str_contains($r['erros'][Usuarios::SENHA] ?? '', 'maiúscula'), 'a senha inicial passa pela política e pela confirmação: ' . json_encode($r));
[, $r, $banco] = $incluir(array(Usuarios::SENHA => 'Inicial12', Usuarios::CONFIRMACAO => 'Inicial12'));
$senhas = array_values(array_filter($banco->passos, static fn (string $s): bool => str_starts_with($s, 'UPDATE C007 SET C007_Senha')));
$auditoria = implode('', array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'T162')));
exigir(($r['ok'] ?? null) === true && count($senhas) === 1 && preg_match("/C007_Senha = '(\\$2y\\$[^']+)'/", $senhas[0], $hash) === 1 && password_verify('Inicial12', $hash[1]), 'grava o hash da senha inicial: ' . json_encode($banco->passos));
exigir(str_contains($senhas[0], 'C007_Data_Alteracao_Senha') && !str_contains(json_encode($banco->passos), 'Inicial12') && !str_contains($auditoria, '$2y$'), 'com a data, sem a senha em texto nem o hash na T162: ' . $auditoria);
[, $r] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', post: $campos + array(Usuarios::SENHA => 'Outra1234', Usuarios::CONFIRMACAO => 'Outra1234'), envio: true, permissoes: array(84), banco: $usuario());
exigir(($r['erros'][Usuarios::SENHA] ?? '') === Usuarios::SENHA_NA_ALTERACAO, 'na alteração a senha não vai pela ficha: ' . json_encode($r));

// A troca administrativa: nova e confirmação, sem a antiga.
$comandos = array_column($ficha['comandos'] ?? array(), null, 'nome');
exigir(array_column($comandos['senha']['campos'] ?? array(), 'id') === array('nova', 'confirmacao'), 'o Alterar senha pede só a nova e a confirmação: ' . json_encode($ficha['comandos'] ?? null));
$trocar = static fn (array $post, array $permissoes = array(84), string $tela = 'usuarios', string $ativo = 'S', string $chave = '9'): array => pedirJson('cad', $tela, 'comando/senha', post: $post + array('chave' => $chave), envio: true, permissoes: $permissoes, banco: $usuario($ativo, array('C007_Id' => $chave)));
[$status, $r, $banco] = $trocar(array('nova' => 'Trocada12', 'confirmacao' => 'Trocada12'), array(86));
exigir(($r['ok'] ?? null) !== true && $banco->passos === array(), 'sem a C029 84 a troca é recusada: ' . $status . json_encode($r));
[, $r] = $trocar(array('nova' => 'Trocada12', 'confirmacao' => 'Trocada13'));
exigir(($r['erros']['confirmacao'] ?? '') === Senha::CONFIRMACAO, 'recusa a confirmação diferente: ' . json_encode($r));
[, $r] = $trocar(array('nova' => 'curta', 'confirmacao' => 'curta'));
exigir(str_contains($r['erros']['nova'] ?? '', 'entre 8 e 20'), 'recusa fora da política: ' . json_encode($r));
[, $r] = $trocar(array('nova' => 'Segredo1', 'confirmacao' => 'Segredo1'));
exigir(($r['erros']['nova'] ?? '') === Senha::REPETIDA, 'recusa a senha atual ou anterior: ' . json_encode($r));
[, $r, $banco] = $trocar(array('nova' => 'Trocada12', 'confirmacao' => 'Trocada12', 'atual' => 'ignorada'));
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'UPDATE C007 SET C007_Senha') && !str_contains(json_encode($r), '$2y$'), 'troca sem a antiga, e a resposta sem hash: ' . json_encode($r) . json_encode($banco->passos));
[, $r] = $trocar(array('nova' => 'Trocada12', 'confirmacao' => 'Trocada12'), tela: 'usuariosinativos', ativo: 'N');
exigir(($r['ok'] ?? null) === true, 'troca a do inativo também: ' . json_encode($r));
[, $r, $banco] = $trocar(array('nova' => 'Trocada12', 'confirmacao' => 'Trocada12'), chave: '63');
exigir(($r['ok'] ?? null) === false && $banco->passos === array(), 'a 63 não se troca aqui');

// ADR 0032: o avatar é só de quem está na própria janela (cad/usuario). Mesmo com o bucket no
// ambiente, a lista não mostra a imagem e a ficha de Usuários/Perfis não a troca nem a apaga.
$armazem = new ArmazenadorFalso();
$armazem->objetos = array('usuarios/9/avatar.webp' => array('conteudo' => 'webp', 'tipo' => 'image/webp'));
[, $lista] = pedirJson('cad', 'usuarios', permissoes: array(84), banco: $usuario(), armazenador: $armazem);
exigir(!str_contains((string) json_encode($lista), 'avatar') && !str_contains((string) json_encode($lista), 'armazem.falso'), 'a lista não mostra o avatar: ' . json_encode($lista['colunas'] ?? null));
[, $ficha] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', permissoes: array(84), banco: $usuario(), armazenador: $armazem);
exigir(!array_intersect(array_column($ficha['comandos'] ?? array(), 'nome'), array('avatar', 'semAvatar')) && !str_contains((string) json_encode($ficha), 'armazem.falso'), 'a ficha não oferece o avatar: ' . json_encode(array_column($ficha['comandos'] ?? array(), 'nome')));
[, $r] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', post: $campos, envio: true, permissoes: array(84), banco: $usuario(), armazenador: $armazem);
exigir(($r['ok'] ?? null) === true && array_keys($armazem->objetos) === array('usuarios/9/avatar.webp') && $armazem->removidos === array(), 'gravar a ficha não mexe no avatar: ' . json_encode($r));
foreach (array('avatar', 'semAvatar') as $nome) {
    [$status] = pedirJson('cad', 'usuarios', 'comando/' . $nome, post: array('chave' => '9'), envio: true, permissoes: array(84), banco: $usuario(), armazenador: $armazem);
    exigir($status === 404 && array_keys($armazem->objetos) === array('usuarios/9/avatar.webp'), 'a ficha de Usuários/Perfis não tem o comando ' . $nome);
}

// Modelo F (ADR 0061): indicadores, inspetor e os comandos do acesso. Antes da virada (o banco
// falso não tem fx_acesso_estado) não há Administrador nem Equipe de vendas.
$banco = $usuario(banco: (new BancoFalso())->quando('AS ativos', array(array('ativos' => '40', 'vendedores' => '25', 'diretoria' => '6', 'parados' => '3', 'antigas' => '0')))->quando('C007_Login = ', array()));
[, $lista] = pedirJson('cad', 'usuarios', '', '', permissoes: array(84), banco: $banco);
$indicadores = $lista['indicadores'] ?? array();
exigir(array_column($indicadores, 'rotulo') === array('Ativos', 'Vendedores', 'Diretoria (importado)', 'Sem acesso há 30 dias', 'Senha antiga') && ($indicadores[2]['tom'] ?? '') === 'atencao' && !isset($indicadores[4]['tom']), 'indicadores dos usuários: ' . json_encode($indicadores));
exigir(!in_array('equipe', array_column($lista['comandos'] ?? array(), 'nome'), true), 'sem Equipe de vendas antes da virada');
[, $lista] = pedirJson('cad', 'usuariosinativos', '', '', permissoes: array(84), banco: $usuario('N'));
exigir(($lista['indicadores'] ?? array()) === array(), 'os inativos não têm indicadores');
$banco = $usuario('S', array('C007_Ultimo_Acesso' => '2026-12-15 09:30:00', 'supervisor' => 'ANA', 'C007_Acesso_Hora_Inicio' => '08:00:00', 'C007_Acesso_Hora_Fim' => '18:00:00'), (new BancoFalso())
    ->quando('FROM C019 LEFT JOIN C004', array(array('empresa' => 'MATRIZ', 'perfil' => 'TELEVENDAS')))->quando('C007_Login = ', array()));
[$status, $inspetor] = pedirJson('cad', 'usuarios', 'inspetor/9', permissoes: array(84), banco: $banco);
$secoes = array_column($inspetor['secoes'] ?? array(), 'linhas', 'titulo');
$valor = static fn (string $secao, string $rotulo): string => (string) (array_column($secoes[$secao] ?? array(), 'valor', 'rotulo')[$rotulo] ?? '');
exigir($status === 200 && array_keys($secoes) === array('Acesso', 'Comercial', 'Empresas'), 'o inspetor do usuário: ' . json_encode($inspetor));
exigir($valor('Acesso', 'Último acesso') === '15/12/2026 09:30' && $valor('Acesso', 'Senha') === 'Protegida' && $valor('Acesso', 'Horário') === '08:00 às 18:00', 'acesso no inspetor: ' . json_encode($secoes['Acesso'] ?? null));
exigir($valor('Comercial', 'Tipo') === 'Vendedor' && $valor('Comercial', 'Supervisor') === 'ANA' && $valor('Comercial', 'Clientes que vê') === 'Só os dele' && $valor('Empresas', 'MATRIZ') === 'TELEVENDAS', 'comercial e empresas: ' . json_encode($secoes));
exigir(array_column($inspetor['tabelas'] ?? array(), 'id') === array('permissoes', 'historico') && !str_contains((string) json_encode($inspetor), '$2y$'), 'painel com permissões e histórico, sem a senha');
[, $ficha] = pedirJson('cad', 'usuarios', 'form', 'acaoId=9', permissoes: array(84), banco: $usuario());
exigir(array_column($ficha['comandos'] ?? array(), 'nome') === array('senha', 'acessos', 'excluir'), 'antes da virada: Alterar senha, Copiar acessos e Excluir: ' . json_encode(array_column($ficha['comandos'] ?? array(), 'nome')));
[, $r] = pedirJson('cad', 'usuarios', 'comando/administrador', post: array('chave' => '9', 'administrador' => 'S'), envio: true, permissoes: array(84), banco: $usuario());
exigir(($r['geral'] ?? '') === \Fx\Prog\Cad\Usuarios\Tela::ANTES_DA_VIRADA, 'administrador só depois da virada: ' . json_encode($r));
[, $r, $banco] = pedirJson('cad', 'usuarios', 'comando/acessos', post: array('chave' => '9', 'origem' => '12'), envio: true, permissoes: array(84), banco: $usuario());
$passos = implode('; ', $banco->passos);
exigir(($r['ok'] ?? null) === true && str_contains($passos, "DELETE FROM C019 WHERE C019_C007_Id = '9'") && str_contains($passos, "FROM C019 WHERE C019_C007_Id = '12'"), 'copia as empresas e os perfis: ' . $passos . json_encode($r));
[, $r] = pedirJson('cad', 'usuarios', 'comando/acessos', post: array('chave' => '9', 'origem' => '9'), envio: true, permissoes: array(84), banco: $usuario());
exigir(isset($r['erros']['origem']), 'não copia de si mesmo');

echo "ok\n";
