<?php

// O acesso próprio (docs/adr/0061) contra um MariaDB de verdade: a importação deixa as tabelas fx_
// iguais ao legado, a conferência acha o que diverge, e o espelho grava de volta em C007, C019,
// C021 e C030 de um jeito que o legado lê o mesmo acesso. Só roda com FX_BANCO_TESTE apontando
// para o socket de uma base de teste (descartável: a importação reescreve as tabelas fx_ de acesso).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$socket = (string) getenv('FX_BANCO_TESTE');
if ($socket === '') {
    echo "pulado (sem FX_BANCO_TESTE)\n";
    exit(0);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Acesso\Conferencia;
use Fx\Dominio\Acesso\Equipes;
use Fx\Dominio\Acesso\Espelho;
use Fx\Dominio\Acesso\Estrutura;
use Fx\Dominio\Acesso\Fonte;
use Fx\Dominio\Acesso\Historico;
use Fx\Dominio\Acesso\Importacao;
use Fx\Dominio\Acesso\Leitura;
use Fx\Dominio\Acesso\Virada;
use Fx\Dominio\Acesso\Visibilidade;
use Fx\Framework\Banco\Mysqli;
use Fx\Framework\Seguranca\Acesso;
use Fx\Framework\Seguranca\Permissoes;
use Fx\Framework\Seguranca\Recusa;
use Fx\Framework\Seguranca\Sessao;

$cru = new \mysqli('localhost', (string) (getenv('FX_BANCO_USUARIO') ?: 'root'), (string) getenv('FX_BANCO_SENHA'), (string) (getenv('FX_BANCO_NOME') ?: 'fixar'), 0, $socket);
$cru->set_charset('latin1');
$cru->query("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'");
$banco = new Mysqli($cru);

$usuarios = '990301, 990302, 990303, 990304, 63';
$perfis = '990201, 990202';
$limpar = static function () use ($cru, $usuarios, $perfis): void {
    foreach (array(
        'C019 WHERE C019_C007_Id IN (' . $usuarios . ')', 'C030 WHERE C030_C021_Id IN (' . $perfis . ')', 'C021 WHERE C021_Id IN (' . $perfis . ')',
        'C007 WHERE C007_Id IN (' . $usuarios . ')', 'C029 WHERE C029_Id IN (53, 54, 84, 990101, 990102, 990103, 990104, 990105)', 'C004 WHERE C004_Id IN (990001, 990002)',
    ) as $alvo) {
        $cru->query('DELETE FROM ' . $alvo);
    }
    foreach (array('fx_usuario', 'fx_usuario_empresa', 'fx_perfil', 'fx_perfil_permissao', 'fx_usuario_comercial', 'fx_acesso_estado', 'fx_equipe', 'fx_equipe_membro', 'fx_acesso_historico') as $tabela) {
        $cru->query('DROP TABLE IF EXISTS ' . $tabela);
    }
    Estrutura::esquecer();
};
$limpar();

$sql = array(
    "INSERT INTO C004 (C004_Id, C004_Nome_Empresa, C004_Flag_Ativo) VALUES (990001, 'MATRIZ', 'S'), (990002, 'FILIAL', 'S')",
    "INSERT INTO C029 (C029_Id, C029_Descricao_Acesso, C029_Grupo, C029_Flag_Tipo) VALUES (53, 'Root 1', 'Config', 'M'), (54, 'Root 2', 'Config', 'M'), (84, 'Usuários/Perfis', 'Config', 'M'),"
        . " (990101, 'Clientes', 'Cadastros', 'M'), (990102, 'Orçamentos', 'Vendas', 'M'), (990103, 'Estoque', 'Estoque', 'M'), (990104, 'Liberar', 'Vendas', 'A'), (990105, 'Financeiro', 'Financeiro', 'M')",
    "INSERT INTO C021 (C021_Id, C021_Nome_Perfil) VALUES (990201, 'COMPLETO'), (990202, 'TELEVENDAS')",
    "INSERT INTO C030 (C030_C021_Id, c030_C029_Id, C030_Id_Perfil, C030_Acesso_Liberado) VALUES"
        . " (990201, 990101, 990201, 'S'), (990201, 990102, 990201, 'S'), (990201, 990103, 990201, 'S'), (990201, 990104, 990201, 'S'), (990201, 990105, 990201, 'N'),"
        . " (990202, 990101, 990202, 'S'), (990202, 990102, 990202, 'S'), (990202, 990103, 990202, 'N'), (990202, 990102, 990202, 'S')",
    "INSERT INTO C007 (C007_Id, C007_Login, C007_Nome, C007_Primeiro_Nome, C007_Senha, C007_Ativo, C007_Flag_Vendedor, C007_C007_Id, C007_Acesso_Hora_Inicio, C007_Acesso_Hora_Fim, C007_Tema_Layout) VALUES"
        . " (990301, 'maria', 'MARIA SOUZA', 'Maria', '" . base64_encode('segredo1') . "', 'S', 'V', 990302, '08:00:00', '18:00:00', ''),"
        . " (990302, 'joao', 'JOÃO LIMA', 'João', '" . password_hash('segredo2', PASSWORD_BCRYPT) . "', 'S', 'S', NULL, '00:00:00', '00:00:00', ''),"
        . " (990303, 'portal', 'CLIENTE', 'Cliente', '', 'S', 'N', NULL, NULL, NULL, ''),"
        . " (63, 'root', 'ROOT', 'Root', '', 'S', 'D', NULL, NULL, NULL, '')",
    'UPDATE C007 SET C007_D024_Id = 55 WHERE C007_Id = 990303',
    'INSERT INTO C019 (C019_C021_Id, C019_C004_Id, C019_C007_Id, C019_Ordem_Empresa) VALUES'
        . ' (990202, 990001, 990301, 1), (990201, 990001, 990302, 1), (990202, 990002, 990302, 2), (990201, 990001, 63, 0)',
);
foreach ($sql as $comando) {
    exigir($cru->query($comando) === true, 'semente: ' . $cru->error . ' | ' . substr($comando, 0, 80));
}

$nossas = static function (array $diferencas): array {
    return array_values(array_filter($diferencas, static fn (string $l): bool => preg_match('/^#(99030\d|63) /', $l) === 1));
};

// --- Importação.
$resultado = Importacao::rodar($banco);
exigir(is_array($resultado), 'importa: ' . (is_string($resultado) ? $resultado : ''));
$diferencas = Conferencia::rodar($banco);
exigir(is_array($diferencas) && $nossas($diferencas) === array(), 'depois de importar, nenhuma diferença: ' . implode(' / ', is_array($diferencas) ? $nossas($diferencas) : array($diferencas)));
exigir(Leitura::c029($banco, 990301, 990001) === array(990101, 990102), 'vendedor: o perfil TELEVENDAS (a C029 repetida conta uma vez)');
exigir(Leitura::c029($banco, 63, 990001) === array(53, 54, 84, 990101, 990102, 990103, 990104), 'root ganha as do perfil e as do root');
exigir(Leitura::perfil($banco, 990302, 990002) === 990202, 'o perfil é por empresa');
$maria = $banco->consultar('SELECT u.*, c.tipo, c.supervisor FROM fx_usuario u JOIN fx_usuario_comercial c ON c.usuario = u.id WHERE u.id = 990301')[0] ?? array();
exigir(($maria['tipo'] ?? '') === 'vendedor' && (int) ($maria['supervisor'] ?? 0) === 990302 && ($maria['hora_inicio'] ?? '') === '08:00:00', 'comercial e horário importados');
exigir(($maria['senha'] ?? '') === base64_encode('segredo1'), 'a senha vem como está (base64 ainda confere no login)');
$contas = $banco->consultar('SELECT id, conta, administrador FROM fx_usuario WHERE id IN (63, 990303) ORDER BY id') ?: array();
exigir(($contas[0]['conta'] ?? '') === 'sistema' && (int) ($contas[0]['administrador'] ?? 0) === 1 && ($contas[1]['conta'] ?? '') === 'portal', 'root é administrador e do sistema; portal marcado');

// Rodar de novo não muda nada (idempotente).
exigir(is_array(Importacao::rodar($banco)), 'importa de novo');
exigir($nossas((array) Conferencia::rodar($banco)) === array(), 'de novo, nenhuma diferença');

// --- Conferência: uma mudança só no legado aparece.
$cru->query("UPDATE C030 SET C030_Acesso_Liberado = 'S' WHERE C030_C021_Id = 990202 AND C030_C029_Id = 990103");
$cru->query("UPDATE C007 SET C007_Flag_Vendedor = 'D' WHERE C007_Id = 990301");
$diferencas = $nossas((array) Conferencia::rodar($banco));
exigir(in_array('#990301 maria na empresa 990001: o novo não dá 990103', $diferencas, true), 'acha a permissão a menos: ' . implode(' / ', $diferencas));
exigir(in_array('#990301 maria: tipo comercial difere (legado "diretor", novo "vendedor")', $diferencas, true), 'acha o tipo diferente');
exigir(is_array(Importacao::rodar($banco)) && $nossas((array) Conferencia::rodar($banco)) === array(), 'importar de novo acerta');

// --- Espelho: mudar o novo e gravar de volta deixa o legado lendo o mesmo.
$cru->query("DELETE FROM fx_perfil_permissao WHERE perfil = 990202 AND permissao = 'legado.990102'");
$cru->query("INSERT INTO fx_perfil_permissao (perfil, permissao) VALUES (990202, 'legado.990105'), (990202, 'legado.990104')");
$cru->query("UPDATE fx_perfil SET nome = 'TELEVENDAS NOVO' WHERE id = 990202");
$cru->query("UPDATE fx_usuario_comercial SET tipo = 'supervisor', supervisor = NULL WHERE usuario = 990301");
$cru->query("UPDATE fx_usuario SET nome = 'MARIA SOUZA E SILVA DOS SANTOS PEREIRA', ativo = 0 WHERE id = 990301");
$cru->query('UPDATE fx_usuario_empresa SET perfil = 990201 WHERE usuario = 990301');
$cru->query('INSERT INTO fx_usuario_empresa (usuario, empresa, perfil, ordem) VALUES (990301, 990002, 990202, 2)');
// Um usuário criado só no novo.
$cru->query("INSERT INTO fx_usuario (id, login, nome, primeiro_nome, senha) VALUES (990304, 'ana', 'ANA', 'Ana', '" . password_hash('segredo3', PASSWORD_BCRYPT) . "')");
$cru->query("INSERT INTO fx_usuario_comercial (usuario, tipo) VALUES (990304, 'vendedor')");
$cru->query('INSERT INTO fx_usuario_empresa (usuario, empresa, perfil, ordem) VALUES (990304, 990001, 990202, 1)');
exigir($banco->iniciar(), 'abre a transação');
exigir(Espelho::perfil($banco, 990202), 'espelha o perfil');
exigir(Espelho::usuario($banco, 990301) && Espelho::usuario($banco, 990304), 'espelha os usuários');
exigir($banco->confirmar(), 'confirma');
exigir($nossas((array) Conferencia::rodar($banco)) === array(), 'depois do espelho, nenhuma diferença: ' . implode(' / ', $nossas((array) Conferencia::rodar($banco))));
// O legado lê do jeito dele (Permissoes::doPerfil = reprocessarEmpresaAtual).
$lido = Permissoes::doPerfil($banco, 990202, 990304);
sort($lido);
exigir($lido === array(990101, 990103, 990104, 990105), 'o legado lê o perfil novo: ' . json_encode($lido));
$c030 = $cru->query("SELECT C030_C029_Id, GROUP_CONCAT(C030_Acesso_Liberado) AS l FROM C030 WHERE C030_C021_Id = 990202 GROUP BY C030_C029_Id ORDER BY C030_C029_Id")->fetch_all(MYSQLI_ASSOC);
$mapa = array_column($c030, 'l', 'C030_C029_Id');
exigir($mapa === array('990101' => 'S', '990102' => 'N,N', '990103' => 'S', '990104' => 'S', '990105' => 'S'), 'C030: S nas chaves do perfil, N nas outras, linha nova só para a S: ' . json_encode($mapa));
$c007 = $cru->query('SELECT C007_Flag_Vendedor, C007_C007_Id, C007_Ativo, C007_Nome, C007_Id_Perfil FROM C007 WHERE C007_Id = 990301')->fetch_assoc();
exigir($c007['C007_Flag_Vendedor'] === 'S' && $c007['C007_C007_Id'] === null && $c007['C007_Ativo'] === 'N', 'C007: tipo, supervisor e ativo espelhados');
exigir($c007['C007_Nome'] === 'MARIA SOUZA E SILVA DOS SANTOS' && (int) $c007['C007_Id_Perfil'] === 990201, 'C007: nome cortado na coluna do legado e perfil da primeira empresa');
$ana = $cru->query('SELECT C007_Login, C007_Flag_Vendedor FROM C007 WHERE C007_Id = 990304')->fetch_assoc();
exigir(($ana['C007_Login'] ?? '') === 'ana' && $ana['C007_Flag_Vendedor'] === 'V', 'usuário novo ganha linha na C007');
$nome = $cru->query('SELECT C021_Nome_Perfil FROM C021 WHERE C021_Id = 990202')->fetch_assoc();
exigir(($nome['C021_Nome_Perfil'] ?? '') === 'TELEVENDAS NOVO', 'C021: nome espelhado');

// --- Virada: importa, confere e só vira sem diferença.
$fonte = new Fonte();
Acesso::registrar($fonte);
exigir(Acesso::fonte($banco) === null, 'antes da virada a fonte não manda');
exigir(Virada::administrador($banco, 'joao', true) === Virada::ANTES_DA_VIRADA, 'administrador só depois da virada');
$cru->query("UPDATE C007 SET C007_Ativo = 'S', C007_Senha = '" . base64_encode('segredo1') . "' WHERE C007_Id = 990301");
$virou = Virada::virar($banco);
exigir($virou === true, 'vira sem diferença: ' . json_encode($virou));
$fonte->esquecer();
exigir(Acesso::fonte($banco) === $fonte, 'depois da virada a fonte manda');
exigir(Virada::virar($banco) === Virada::JA_VIROU, 'virar de novo avisa');
exigir(Importacao::rodar($banco) === Importacao::DEPOIS_DA_VIRADA, 'depois da virada a importação recusa');

// Login pela fonte própria: confere a senha antiga (base64) e já regrava em bcrypt, nos dois lados.
$quarta = (new DateTimeImmutable('2026-12-16 10:00:00', new DateTimeZone('America/Fortaleza')))->getTimestamp();
$cru->query("UPDATE fx_usuario SET login = 'maria.nova' WHERE id = 990301");
$sessao = Sessao::entrar($banco, 'maria.nova', 'segredo1', $quarta, '10.0.0.1');
exigir($sessao instanceof Sessao && $sessao->usuario === 990301 && $sessao->perfil === 990201, 'entra pelo login do novo, com o perfil do novo');
$senhas = $cru->query('SELECT u.senha, C007_Senha, u.ultimo_acesso FROM fx_usuario u JOIN C007 ON C007_Id = u.id WHERE u.id = 990301')->fetch_assoc();
exigir(password_verify('segredo1', (string) $senhas['senha']) && $senhas['senha'] === $senhas['C007_Senha'], 'senha base64 virou bcrypt no novo e no legado');
exigir($senhas['ultimo_acesso'] !== null, 'último acesso no novo');
exigir(Sessao::entrar($banco, 'root', '', $quarta, '10.0.0.1') instanceof Recusa, 'conta do sistema não entra');
$cru->query('UPDATE fx_usuario SET ativo = 0 WHERE id = 990302');
exigir(Sessao::entrar($banco, 'joao', 'segredo2', $quarta, '10.0.0.1') instanceof Recusa, 'inativo no novo não entra (mesmo ativo no legado)');
$cru->query('UPDATE fx_usuario SET ativo = 1 WHERE id = 990302');

// Permissões pela fonte: o perfil do novo; o administrador ganha todas.
$lido = Permissoes::doPerfil($banco, 990201, 990302);
sort($lido);
exigir($lido === array(990101, 990102, 990103, 990104), 'permissões do perfil pelo novo: ' . json_encode($lido));
exigir(Virada::administrador($banco, 'joao', true) === true, 'liga o administrador');
exigir(Acesso::administrador($banco, 990302) && Acesso::administrador($banco, 63), 'administrador pela chave (o 63 veio administrador da importação)');
$todas = (int) $cru->query('SELECT COUNT(*) AS n FROM C029')->fetch_assoc()['n'];
exigir(count(Permissoes::doPerfil($banco, 990201, 990302)) === $todas, 'administrador tem todas as C029');
exigir(is_string(Virada::administrador($banco, 'ninguem', true)), 'login que não existe');

// Reflexo: uma tela que grava no legado traz a mudança, sem perder o administrador.
$cru->query("UPDATE C007 SET C007_Nome = 'JOAO LIMA FILHO', C007_Flag_Vendedor = 'V' WHERE C007_Id = 990302");
Acesso::refletir($banco, 'C007', array('C007_Id' => 990302));
$joao = $cru->query('SELECT u.nome, u.administrador, c.tipo FROM fx_usuario u JOIN fx_usuario_comercial c ON c.usuario = u.id WHERE u.id = 990302')->fetch_assoc();
exigir($joao['nome'] === 'JOAO LIMA FILHO' && $joao['tipo'] === 'vendedor' && (int) $joao['administrador'] === 1, 'reflexo do usuário: ' . json_encode($joao));
$cru->query('DELETE FROM C019 WHERE C019_C007_Id = 990302 AND C019_C004_Id = 990002');
Acesso::refletir($banco, 'C019', array('C019_C007_Id' => 990302));
exigir(Leitura::perfil($banco, 990302, 990002) === 0, 'reflexo da empresa tirada');
$cru->query("UPDATE C030 SET C030_Acesso_Liberado = 'N' WHERE C030_C021_Id = 990201 AND C030_C029_Id = 990104");
Acesso::refletir($banco, 'c030', array('C030_C021_Id' => 990201, 'C030_C029_Id' => 990104));
exigir(!in_array('legado.990104', Leitura::chaves($banco, 990201), true), 'reflexo da marcação do perfil');
$cru->query('DELETE FROM C019 WHERE C019_C007_Id = 990304');
$cru->query('DELETE FROM C007 WHERE C007_Id = 990304');
Acesso::refletir($banco, 'C007', array('C007_Id' => 990304));
exigir((int) $cru->query('SELECT COUNT(*) AS n FROM fx_usuario WHERE id = 990304')->fetch_assoc()['n'] === 0, 'reflexo do usuário excluído');
Acesso::refletir($banco, 'T005', array('T005_Id' => 1));

// --- Equipes de vendas e visibilidade.
$cru->query("UPDATE C007 SET C007_Flag_Vendedor = 'N' WHERE C007_Id = 990302");
exigir(Visibilidade::vendedores($banco, 990302, 990201) === null, 'perfil "todos" (o padrão da importação) vê tudo');
$cru->query("UPDATE fx_perfil SET visibilidade = 'equipe' WHERE id = 990201");
exigir(Equipes::gravar($banco, 0, 'Televendas', true, array(990301 => Equipes::VENDEDOR), 990302) === Equipes::SEM_RESPONSAVEL, 'equipe sem responsável');
$equipe = Equipes::gravar($banco, 0, ' Televendas ', true, array(990302 => Equipes::RESPONSAVEL, 990301 => Equipes::VENDEDOR), 990302);
exigir(is_int($equipe), 'grava a equipe: ' . json_encode($equipe));
exigir(Visibilidade::vendedores($banco, 990302, 990201) === array(990302, 990301), 'o responsável vê a equipe');
exigir(Visibilidade::vendedores($banco, 990301, 990201) === array(990301), 'o membro vendedor vê só os dele');
$legado = $cru->query('SELECT C007_Id, C007_Flag_Vendedor, C007_C007_Id FROM C007 WHERE C007_Id IN (990301, 990302) ORDER BY C007_Id')->fetch_all(MYSQLI_ASSOC);
exigir((int) $legado[0]['C007_C007_Id'] === 990302 && $legado[1]['C007_Flag_Vendedor'] === 'S', 'legado: supervisor do vendedor e responsável como S: ' . json_encode($legado));
$cru->query("UPDATE C007 SET C007_Flag_Vendedor = 'V' WHERE C007_Id = 990301");
exigir(Visibilidade::vendedores($banco, 990301, 990201) === array(990301) && Visibilidade::vendedorDeFato($banco, 990301), 'vendedor de fato fica em "meus"');
$lista = Equipes::listar($banco);
exigir(count($lista) === 1 && $lista[0]['nome'] === 'Televendas' && count($lista[0]['membros']) === 2 && $lista[0]['membros'][0]['papel'] === 'responsavel', 'lista as equipes');
exigir(count(Historico::de($banco, Historico::EQUIPE, $equipe)) === 1, 'histórico da equipe');
exigir(Equipes::gravar($banco, $equipe, 'Televendas', false, array(990302 => Equipes::RESPONSAVEL, 990301 => Equipes::VENDEDOR), 990302) === $equipe, 'desativa');
exigir(Visibilidade::vendedores($banco, 990302, 990201) === array(990302), 'equipe inativa não conta');
exigir(Equipes::excluir($banco, $equipe, 990302) === true && Equipes::listar($banco) === array(), 'exclui a equipe');
// Alçada sem limite: administrador, a permissão própria, ou o D importado.
exigir(Visibilidade::semLimite($banco, 990302), 'administrador aprova qualquer alçada');
exigir(!Visibilidade::semLimite($banco, 990301), 'vendedor não');
$c030 = (int) $cru->query('SELECT COUNT(*) AS n FROM C030 WHERE C030_C021_Id = 990201')->fetch_assoc()['n'];
$cru->query("INSERT INTO fx_perfil_permissao (perfil, permissao) VALUES (990201, '" . Visibilidade::SEM_LIMITE . "')");
exigir(Visibilidade::semLimite($banco, 990301), 'a permissão vendas.alcada.sem_limite no perfil');
exigir(Espelho::perfil($banco, 990201) && (int) $cru->query('SELECT COUNT(*) AS n FROM C030 WHERE C030_C021_Id = 990201')->fetch_assoc()['n'] === $c030, 'a permissão própria não vai para a C030');
[, $r] = pedirJson('cad', 'perfis', 'comando/compras', post: array('chave' => '990202', 'semLimite' => 'S'), envio: true, permissoes: array(84), banco: $banco, usuario: 990302);
exigir(($r['ok'] ?? null) === true && in_array(\Fx\Dominio\Acesso\Catalogo::COMPRAS_SEM_LIMITE, Leitura::chaves($banco, 990202), true), 'grava as compras do perfil: ' . json_encode($r));
$cru->query("DELETE FROM fx_perfil_permissao WHERE permissao = '" . \Fx\Dominio\Acesso\Catalogo::COMPRAS_SEM_LIMITE . "'");
$cru->query("DELETE FROM fx_perfil_permissao WHERE permissao = '" . Visibilidade::SEM_LIMITE . "'");
$cru->query("UPDATE fx_perfil SET visibilidade = 'todos' WHERE id = 990201");

// --- As telas (cad/usuarios e cad/equipes) contra o banco de verdade, depois da virada.
[$status, $lista] = pedirJson('cad', 'usuarios', '', 'C007_Primeiro_Nome=jo', permissoes: array(84), banco: $banco, usuario: 990302);
exigir($status === 200 && in_array('Equipes', array_column($lista['colunas'] ?? array(), 'rotulo'), true) && count($lista['indicadores'] ?? array()) >= 4, 'a lista de usuários roda no MariaDB: ' . json_encode($lista['erro'] ?? $lista['indicadores'] ?? null));
exigir(in_array('equipe', array_column($lista['comandos'] ?? array(), 'nome'), true), 'depois da virada a lista tem Equipe de vendas');
[$status, $r] = pedirJson('cad', 'equipes', 'form', post: array('nome' => 'Televendas', 'ativo' => '1'), envio: true, permissoes: array(84), banco: $banco, usuario: 990302);
exigir($status === 200 && ($r['ok'] ?? null) === true, 'cria a equipe pela ficha: ' . json_encode($r));
$televendas = (string) ($r['chave'] ?? '');
[, $r] = pedirJson('cad', 'usuarios', 'comando/equipe', post: array('chaves' => array('990301'), 'equipe' => $televendas, 'papel' => 'vendedor'), envio: true, permissoes: array(84), banco: $banco, usuario: 990302);
exigir(($r['geral'] ?? '') === Equipes::SEM_RESPONSAVEL, 'primeiro o responsável: ' . json_encode($r));
[, $r] = pedirJson('cad', 'usuarios', 'comando/equipe', post: array('chaves' => array('990302'), 'equipe' => $televendas, 'papel' => 'responsavel'), envio: true, permissoes: array(84), banco: $banco, usuario: 990302);
[, $r2] = pedirJson('cad', 'usuarios', 'comando/equipe', post: array('chaves' => array('990301'), 'equipe' => $televendas, 'papel' => 'vendedor'), envio: true, permissoes: array(84), banco: $banco, usuario: 990302);
exigir(($r['ok'] ?? null) === true && ($r2['ok'] ?? null) === true, 'põe responsável e vendedor: ' . json_encode(array($r, $r2)));
[$status, $equipes] = pedirJson('cad', 'equipes', '', '', permissoes: array(84), banco: $banco, usuario: 990302);
exigir($status === 200 && count($equipes['linhas'] ?? array()) === 1, 'a lista de equipes roda: ' . json_encode($equipes['erro'] ?? $equipes['linhas'] ?? null));
[$status, $inspetor] = pedirJson('cad', 'equipes', 'inspetor/' . $televendas, permissoes: array(84), banco: $banco, usuario: 990302);
exigir($status === 200 && count($inspetor['tabelas'][0]['linhas'] ?? array()) === 2, 'o inspetor da equipe mostra os membros: ' . json_encode($inspetor));
// A ficha da equipe (revisão de 16/12): lê os membros com clientes e orçamentos, e grava a grade inteira.
[$status, $ficha] = pedirJson('cad', 'equipes', 'consulta/equipe', 'id=' . $televendas, permissoes: array(84), banco: $banco, usuario: 990302);
exigir($status === 200 && ($ficha['virada'] ?? null) === true && array_column($ficha['membros'] ?? array(), 'papel') === array('responsavel', 'vendedor') && count($ficha['usuarios'] ?? array()) >= 2, 'a ficha da equipe no MariaDB: ' . json_encode($ficha));
[, $r] = pedirJson('cad', 'equipes', 'comando/gravarEquipe', post: array('chave' => '', 'nome' => 'Balcão', 'ativo' => '1', 'membros' => '990302:responsavel,990301:vendedor'), envio: true, permissoes: array(84), banco: $banco, usuario: 990302);
exigir(($r['geral'] ?? '') === sprintf(Equipes::OUTRA_EQUIPE, 'JOAO', 'TELEVENDAS') || str_contains((string) ($r['geral'] ?? ''), 'já é vendedor da equipe'), 'o vendedor fica numa equipe só: ' . json_encode($r));
[, $r] = pedirJson('cad', 'equipes', 'comando/gravarEquipe', post: array('chave' => '', 'nome' => 'Balcão', 'ativo' => '1', 'membros' => '990302:responsavel'), envio: true, permissoes: array(84), banco: $banco, usuario: 990302);
exigir(($r['ok'] ?? null) === true, 'o responsável pode estar em várias: ' . json_encode($r));
$cru->query('DELETE FROM fx_equipe_membro WHERE equipe = ' . (int) ($r['chave'] ?? 0));
$cru->query('DELETE FROM fx_equipe WHERE id = ' . (int) ($r['chave'] ?? 0));
[, $r] = pedirJson('cad', 'equipes', 'comando/excluir', post: array('chave' => $televendas, 'confirmado' => 'S'), envio: true, permissoes: array(84), banco: $banco, usuario: 990302);
exigir(($r['ok'] ?? null) === false && str_contains((string) json_encode($r), 'membros'), 'equipe com membros não se exclui: ' . json_encode($r));
[$status, $inspetor] = pedirJson('cad', 'usuarios', 'inspetor/990301', permissoes: array(84), banco: $banco, usuario: 990302);
$comercial = array_column(array_column($inspetor['secoes'] ?? array(), 'linhas', 'titulo')['Comercial'] ?? array(), 'valor', 'rotulo');
exigir($status === 200 && str_contains((string) ($comercial['Equipes'] ?? ''), 'TELEVENDAS'), 'o inspetor do usuário mostra a equipe: ' . json_encode($inspetor));
exigir(count($inspetor['tabelas'][1]['linhas'] ?? array()) >= 1, 'e o histórico: ' . json_encode($inspetor['tabelas'][1] ?? null));
[, $r] = pedirJson('cad', 'usuarios', 'comando/administrador', post: array('chave' => '990302', 'administrador' => 'N'), envio: true, permissoes: array(84), banco: $banco, usuario: 990302);
exigir(($r['geral'] ?? '') === \Fx\Prog\Cad\Usuarios\Tela::O_PROPRIO, 'não tira o próprio administrador');
[, $r] = pedirJson('cad', 'usuarios', 'comando/administrador', post: array('chave' => '990301', 'administrador' => 'S'), envio: true, permissoes: array(84), banco: $banco, usuario: 990301);
exigir(($r['geral'] ?? '') === \Fx\Prog\Cad\Usuarios\Tela::SO_ADMINISTRADOR, 'só administrador dá administrador');
[, $r] = pedirJson('cad', 'usuarios', 'comando/administrador', post: array('chave' => '990301', 'administrador' => 'S'), envio: true, permissoes: array(84), banco: $banco, usuario: 990302);
exigir(($r['ok'] ?? null) === true && Acesso::administrador($banco, 990301), 'dá o administrador');
[$status, $lista] = pedirJson('cad', 'perfis', '', 'C021_Nome_Perfil=televendas', permissoes: array(84), banco: $banco, usuario: 990302);
exigir($status === 200 && count($lista['linhas'] ?? array()) >= 1 && count($lista['indicadores'] ?? array()) === 2, 'a lista de perfis roda no MariaDB: ' . json_encode($lista['erro'] ?? $lista['linhas'] ?? null));
[, $r] = pedirJson('cad', 'perfis', 'comando/vendas', post: array('chave' => '990202', 'visibilidade' => 'meus', 'semLimite' => 'S'), envio: true, permissoes: array(84), banco: $banco, usuario: 990302);
exigir(($r['ok'] ?? null) === true && Visibilidade::doPerfil($banco, 990202) === 'meus' && in_array(Visibilidade::SEM_LIMITE, Leitura::chaves($banco, 990202), true), 'grava as vendas do perfil: ' . json_encode($r));
[$status, $inspetor] = pedirJson('cad', 'perfis', 'inspetor/990202', permissoes: array(84), banco: $banco, usuario: 990302);
$perfil = array_column($inspetor['secoes'][0]['linhas'] ?? array(), 'valor', 'rotulo');
exigir($status === 200 && ($perfil['Clientes que vê'] ?? '') === 'Só os meus' && ($perfil['Aprova qualquer alçada'] ?? '') === 'Sim' && count($inspetor['tabelas'][2]['linhas'] ?? array()) === 1, 'o inspetor do perfil: ' . json_encode($inspetor));
$cru->query("DELETE FROM fx_perfil_permissao WHERE permissao = '" . Visibilidade::SEM_LIMITE . "'");
$cru->query("UPDATE fx_perfil SET visibilidade = 'todos'");
$cru->query('UPDATE fx_usuario SET administrador = 0 WHERE id = 990301');
$cru->query('DELETE FROM fx_equipe_membro');
$cru->query('DELETE FROM fx_equipe');

// Voltar: o legado manda de novo.
exigir(Virada::voltar($banco), 'volta');
$fonte->esquecer();
exigir(Acesso::fonte($banco) === null && !Acesso::administrador($banco, 990302) && Acesso::administrador($banco, 63), 'de volta ao legado: root é o 63');
$cru->query("UPDATE C007 SET C007_Flag_Vendedor = 'V' WHERE C007_Id = 990301");
exigir(Visibilidade::vendedores($banco, 990301, 990201) === array(990301) && Visibilidade::vendedores($banco, 990302, 990201) === null, 'no legado, só o V tem recorte');
exigir(Equipes::gravar($banco, 0, 'X', true, array(990302 => Equipes::RESPONSAVEL), 990302) === Equipes::ANTES_DA_VIRADA, 'equipe só depois da virada');
Acesso::registrar(null);

$limpar();
echo "ok\n";
