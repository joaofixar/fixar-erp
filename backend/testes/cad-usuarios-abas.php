<?php

// As abas simples da janela Usuários/Perfis: IP Acesso, Perfil Email e Feriados com as datas
// (legado cad030GridUsuariosFaixaAcessoIP, cad030PerfilEmail, cad030Feriados e cad030DataFeriados).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Cad\Feriadodatas\Regras as Datas;
use Fx\Prog\Cad\Ipacesso\Regras as Ip;
use Fx\Prog\Cad\Perfilemail\Regras as PerfilEmail;

foreach (array('ipacesso', 'perfilemail', 'feriados', 'feriadodatas') as $tela) {
    [$status] = pedirJson('cad', $tela, permissoes: array(86));
    exigir($status === 403, $tela . ': sem a C029 84 a tela recusa');
}

// IP Acesso: os ativos sem a 63, com o IP editável em todos.
[$status, $lista, $banco] = pedirJson('cad', 'ipacesso', '', 'C007_Primeiro_Nome=jo', permissoes: array(84));
$ip = array_column($lista['colunas'] ?? array(), null, 'id')['C007_IP_Acesso'] ?? array();
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'Usuário', 'Nome completo', 'IP Acesso') && ($ip['editavel']['todos'] ?? false) === true, 'as colunas, com o IP editável em todos: ' . json_encode($lista['colunas'] ?? $lista));
exigir(str_contains($banco->ultima('FROM C007'), "C007_Ativo = 'S'") && str_contains($banco->ultima('FROM C007'), 'C007_Id <> 63'), 'só os ativos, sem a 63: ' . $banco->ultima('FROM C007'));
$ativo = static fn (string $id = '9'): BancoFalso => (new BancoFalso())->quando('C007_Login = ', array())->quando('FROM C007', array(array('C007_Id' => $id, 'C007_Ativo' => 'S', 'C007_IP_Acesso' => '10.0.0.1', 'C007_Primeiro_Nome' => 'JOAO', 'C007_Nome' => 'JOAO SILVA', 'C007_Flag_Vendedor' => 'N')));
[, $r, $banco] = pedirJson('cad', 'ipacesso', 'celula', post: array('chave' => '9', 'campo' => 'C007_IP_Acesso', 'valor' => '192.168.0.%'), envio: true, permissoes: array(84), banco: $ativo());
exigir(($r['ok'] ?? null) === true && str_contains(implode(' ', $banco->passos), "C007_IP_Acesso = '192.168.0.%'"), 'grava o IP pela célula: ' . json_encode($r) . json_encode($banco->passos));
[, $r, $banco] = pedirJson('cad', 'ipacesso', 'celula', post: array('chave' => '63', 'campo' => 'C007_IP_Acesso', 'valor' => '1.1.1.1'), envio: true, permissoes: array(84), banco: $ativo('63'));
exigir(($r['ok'] ?? null) === false && $banco->passos === array(), 'a 63 não se edita: ' . json_encode($r));
[, $r, $banco] = pedirJson('cad', 'ipacesso', 'form', post: array('C007_Primeiro_Nome' => 'X', 'C007_Nome' => 'X', 'C007_Flag_Vendedor' => 'N'), envio: true, permissoes: array(84), banco: $ativo());
exigir(($r['ok'] ?? null) === false && ($r['geral'] ?? '') === Ip::SEM_INCLUSAO && $banco->passos === array(), 'a aba do IP não inclui usuário: ' . json_encode($r));
[, $ficha] = pedirJson('cad', 'ipacesso', 'form', 'acaoId=9', permissoes: array(84), banco: $ativo());
exigir(in_array('C007_Login', array_column($ficha['campos'] ?? array(), 'id'), true) && array_column($ficha['comandos'] ?? array(), 'nome') === array('senha', 'acessos'), 'o clique abre a ficha do usuário, sem excluir: ' . json_encode($ficha['comandos'] ?? null));

// Perfil Email: o e-mail, e um perfil ou um usuário, nunca os dois.
[$status, $lista, $banco] = pedirJson('cad', 'perfilemail', '', 'C007_Nome=ana', permissoes: array(84));
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'Descrição', 'Observação', 'Perfil Usuário', 'Usuário') && array_column($lista['filtros'], 'id') === array('C044_Descricao', 'C021_Nome_Perfil', 'C007_Nome'), 'as colunas e os filtros do legado');
exigir(str_contains($banco->ultima('FROM D202'), 'LEFT JOIN C044') && str_contains($banco->ultima('FROM D202'), "LIKE '%ana%'"), 'a lista: ' . $banco->ultima('FROM D202'));
$email = static fn (array $post): array => pedirJson('cad', 'perfilemail', 'form', post: $post, envio: true, permissoes: array(84), banco: new BancoFalso(array(array('existe' => '1'))));
[, $r] = $email(array('D202_C044_Id' => '', 'D202_C021_Id' => '', 'D202_C007_Id' => ''));
exigir(($r['erros'] ?? null) === array('D202_C044_Id' => PerfilEmail::SEM_EMAIL, 'D202_C021_Id' => PerfilEmail::SEM_DESTINO), 'sem e-mail e sem destino: ' . json_encode($r));
[, $r] = $email(array('D202_C044_Id' => '1', 'D202_C021_Id' => '57', 'D202_C007_Id' => '9'));
exigir(($r['erros'] ?? null) === array('D202_C007_Id' => PerfilEmail::OS_DOIS), 'perfil e usuário ao mesmo tempo: ' . json_encode($r));
[, $r, $banco] = $email(array('D202_C044_Id' => '1', 'D202_C021_Id' => '57', 'D202_C007_Id' => ''));
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D202 '), 'grava o perfil de e-mail: ' . json_encode($r) . json_encode($banco->passos));

// Feriados, com as datas como lista filha.
[$status, $lista] = pedirJson('cad', 'feriados', permissoes: array(84));
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'Ativo', 'Descrição'), 'a lista dos feriados');
[, $r, $banco] = pedirJson('cad', 'feriados', 'form', post: array('D206_Descricao' => 'nacionais', 'D206_Flag_Ativo' => 'S'), envio: true, permissoes: array(84));
exigir(($r['ok'] ?? null) === true && str_contains($banco->passos[0] ?? '', "'NACIONAIS'"), 'grava a tabela de feriado: ' . json_encode($banco->passos));
$feriado = static fn (): BancoFalso => (new BancoFalso())->quando('FROM D207', array(array('D207_Id' => '5', 'D207_D206_Id' => '3', 'D207_Data' => '2026-12-25', 'D207_Descricao_Feriado' => 'NATAL')))->quando('FROM D206', array(array('D206_Id' => '3', 'D206_Descricao' => 'NACIONAIS', 'D206_Flag_Ativo' => 'S')));
[, $ficha] = pedirJson('cad', 'feriados', 'form', 'acaoId=3', permissoes: array(84), banco: $feriado());
exigir(($ficha['filhas'][0]['rota'] ?? '') === '/fx/cad/feriados/filha/datas/3/', 'a ficha do feriado leva as datas: ' . json_encode($ficha['filhas'] ?? null));
[$status, $lista, $banco] = pedirJson('cad', 'feriados', 'filha/datas/3', permissoes: array(84), banco: $feriado());
exigir($status === 200 && str_contains($banco->ultima('FROM D207'), "D207_D206_Id = '3'") && ($lista['linhas'][0]['titulo'] ?? '') === 'NATAL', 'as datas da tabela: ' . json_encode($lista['linhas'] ?? $lista));
[, $r, $banco] = pedirJson('cad', 'feriados', 'filha/datas/3/form', post: array('D207_Descricao_Feriado' => 'ano novo', 'D207_Data' => '2027-01-01', 'D207_D206_Id' => '99'), envio: true, permissoes: array(84), banco: $feriado());
exigir(($r['ok'] ?? null) === true && str_contains($banco->passos[0] ?? '', 'INSERT INTO D207') && str_contains($banco->passos[0], "'3'") && !str_contains($banco->passos[0], "'99'"), 'inclui a data na tabela da ficha: ' . json_encode($banco->passos));
[, $r, $banco] = pedirJson('cad', 'feriadodatas', 'form', post: array('D207_Descricao_Feriado' => 'solta', 'D207_Data' => '2027-01-01'), envio: true, permissoes: array(84));
exigir(($r['geral'] ?? '') === Datas::SEM_FERIADO && $banco->passos === array(), 'sozinha, a data não grava sem tabela: ' . json_encode($r));
[, $r, $banco] = pedirJson('cad', 'feriados', 'filha/datas/3/comando/excluir', post: array('chave' => '5', 'confirmado' => 'S'), envio: true, permissoes: array(84), banco: $feriado());
exigir(($r['ok'] ?? null) === true && in_array('DELETE FROM D207 WHERE D207_Id = 5', $banco->passos, true), 'exclui a data: ' . json_encode($r) . json_encode($banco->passos));

// Ticket 14: o contêiner Usuários/Perfis, com as abas na ordem do legado (cad030TabPrincipal).
[$status, $lista] = pedirJson('cad', 'usuarios', permissoes: array(84));
exigir($status === 200 && array_column($lista['abas'] ?? array(), 'rotulo') === array('Usuários', 'Perfis', 'Equipes de vendas', 'Usuários Inativos', 'IP Acesso', 'Perfil Email', 'Feriados'), 'as abas, sem a API sem a 248: ' . json_encode($lista['abas'] ?? null));
exigir(array_column($lista['abas'], 'rota') === array('/fx/cad/perfis/', '/fx/cad/equipes/', '/fx/cad/usuariosinativos/', '/fx/cad/ipacesso/', '/fx/cad/perfilemail/', '/fx/cad/feriados/'), 'cada aba abre a rota da sua tela: ' . json_encode($lista['abas']));
[, $lista] = pedirJson('cad', 'usuarios', permissoes: array(84, 248));
exigir((end($lista['abas'])['rota'] ?? '') === '/fx/cad/usuariosapi/' && count($lista['abas']) === 8, 'com a 248, a aba Usuários API: ' . json_encode($lista['abas'] ?? null));
foreach (array('usuariosinativos', 'ipacesso') as $tela) {
    [, $lista] = pedirJson('cad', $tela, permissoes: array(84));
    exigir(!isset($lista['abas']), $tela . ' é aba, não outro contêiner: ' . json_encode($lista['abas'] ?? null));
}
