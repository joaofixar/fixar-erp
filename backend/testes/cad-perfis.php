<?php

// A tela cad/perfis (Configuração > Usuários/Perfis, legado cad032GridPerfis e cad032FormCadastroPerfil):
// lista, ficha com o nome do perfil e a exclusão, que recusa o perfil em uso.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'perfis', permissoes: array());
exigir($status === 403, 'sem a C029 84 a tela recusa');
[$status] = pedirJson('cad', 'perfis', 'form', 'acaoId=5', permissoes: array(86));
exigir($status === 403, 'a C029 86 (Usuário) não abre os perfis');

[$status, $lista, $banco] = pedirJson('cad', 'perfis', '', 'C021_Nome_Perfil=gerente', permissoes: array(84), banco: (new BancoFalso())->quando('FROM C021', array(array('C021_Id' => '5', 'C021_Nome_Perfil' => 'GERENTE'))));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('C021_Id', 'C021_Nome_Perfil', 'fx_usuarios', 'fx_permissoes', 'fx_visibilidade') && array_column($lista['filtros'], 'id') === array('C021_Nome_Perfil'), 'a lista e o filtro do legado: ' . json_encode($lista['colunas']));
exigir(str_contains($banco->ultima('LIKE'), "LIKE '%gerente%'"), 'o filtro procura pelo nome: ' . $banco->ultima('LIKE'));

[$status, $ficha] = pedirJson('cad', 'perfis', 'form', permissoes: array(84));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('C021_Nome_Perfil'), 'a ficha leva o nome do perfil');

[, $gravou, $banco] = pedirJson('cad', 'perfis', 'form', post: array('C021_Nome_Perfil' => 'Caixa'), envio: true, permissoes: array(84));
exigir(($gravou['ok'] ?? null) === true && ($banco->passos[0] ?? '') === "INSERT INTO C021 (C021_Nome_Perfil) VALUES ('CAIXA')", 'inclui o perfil: ' . ($banco->passos[0] ?? ''));
$perfil = static fn (): BancoFalso => (new BancoFalso())->quando('FROM C021', array(array('C021_Id' => '5', 'C021_Nome_Perfil' => 'GERENTE')));
[, $gravou, $banco] = pedirJson('cad', 'perfis', 'form', 'acaoId=5', post: array('C021_Nome_Perfil' => 'Gerência'), envio: true, permissoes: array(84), banco: $perfil());
exigir(($gravou['ok'] ?? null) === true && ($banco->passos[0] ?? '') === "UPDATE C021 SET C021_Nome_Perfil = 'GERÊNCIA' WHERE C021_Id = '5'", 'renomeia o perfil: ' . ($banco->passos[0] ?? ''));
[, $recusa] = pedirJson('cad', 'perfis', 'form', 'acaoId=5', post: array('C021_Nome_Perfil' => ''), envio: true, permissoes: array(84), banco: $perfil());
exigir(array_keys($recusa['erros'] ?? array()) === array('C021_Nome_Perfil'), 'o nome é obrigatório (configuracoes/C021.php)');

// A exclusão confere as colunas _C021_Id da base (C019 usuário × empresa, C030 opções...).
$referencias = static fn (BancoFalso $banco): BancoFalso => $banco->quando('INFORMATION_SCHEMA', array(
    array('TABLE_NAME' => 'C019', 'COLUMN_NAME' => 'C019_C021_Id', 'TABLE_COMMENT' => 'Usuários x Empresas'),
    array('TABLE_NAME' => 'C030', 'COLUMN_NAME' => 'C030_C021_Id', 'TABLE_COMMENT' => ''),
));
[, $ficha] = pedirJson('cad', 'perfis', 'form', 'acaoId=5', permissoes: array(84), banco: $perfil());
exigir(in_array('excluir', array_column($ficha['comandos'] ?? array(), 'nome'), true), 'a ficha tem Excluir');
[, $exclusao, $banco] = pedirJson('cad', 'perfis', 'comando/excluir', post: array('chave' => '5', 'confirmado' => 'S'), envio: true, permissoes: array(84), banco: $referencias($perfil())->quando('FROM C019 WHERE C019_C021_Id', array(array('1' => '1'))));
exigir(($exclusao['ok'] ?? null) === false && str_contains($exclusao['geral'] ?? '', 'C019 - Usuários x Empresas') && $banco->passos === array(), 'o perfil ligado a um usuário não sai: ' . json_encode($exclusao));
[, $exclusao, $banco] = pedirJson('cad', 'perfis', 'comando/excluir', post: array('chave' => '5', 'confirmado' => 'S'), envio: true, permissoes: array(84), banco: $referencias($perfil()));
exigir(($exclusao['ok'] ?? null) === true && in_array('DELETE FROM C021 WHERE C021_Id = 5', $banco->passos, true), 'o perfil sem uso sai: ' . json_encode($exclusao) . json_encode($banco->passos));

// Ticket 06: as abas Acessos (cad032GridAcessos) são filhas do perfil, com a caixa de marcação na C030.
use Fx\Framework\Servico\Marcacao;

$acessos = static fn (array $c030 = array(), int $naLista = 1): BancoFalso => $perfil()
    ->quando('COUNT(*)', array(array('COUNT(*)' => (string) $naLista)))
    ->quando('FROM C030 WHERE', $c030)
    ->quando('FROM C029', array(array('C030_Acesso_Liberado' => 'S', 'C029_Id' => '12', 'C029_Grupo' => 'CADASTRO', 'C029_Descricao_Acesso' => 'Clientes')));

[, $ficha] = pedirJson('cad', 'perfis', 'form', 'acaoId=5', permissoes: array(84), banco: $perfil());
exigir(array_column($ficha['filhas'] ?? array(), 'id') === array('menu', 'acoes', 'relatorios') && ($ficha['filhas'][0]['rota'] ?? '') === '/fx/cad/perfis/filha/menu/5/', 'a ficha do perfil tem as abas Acessos: ' . json_encode($ficha['filhas'] ?? null));

[$status, $lista, $banco] = pedirJson('cad', 'perfis', 'filha/menu/5', 'C029_Grupo=cad', permissoes: array(84), banco: $acessos());
$sql = $banco->ultima('FROM C029');
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('C030_Acesso_Liberado', 'C029_Id', 'C029_Grupo', 'C029_Descricao_Acesso'), 'a lista das opções: ' . json_encode($lista));
exigir(($lista['colunas'][0]['marcacao'] ?? false) === true && array_column($lista['filtros'], 'id') === array('C029_Id', 'C029_Grupo', 'C029_Descricao_Acesso'), 'a caixa e os filtros código, módulo e opção');
exigir(str_contains($sql, "LEFT JOIN C030 ON C030_C029_Id = C029_Id AND C030_C021_Id = '5'") && str_contains($sql, "C029_Flag_Tipo = 'M'") && !str_contains($sql, 'C029_Flag_Modulo') && str_contains($sql, "LIKE '%cad%'"), 'todas as opções do menu, com a linha do perfil quando existe: ' . $sql);
[, , $banco] = pedirJson('cad', 'perfis', 'filha/acoes/5', permissoes: array(84), banco: $acessos());
exigir(str_contains($banco->ultima('FROM C029'), "C029_Flag_Tipo = 'A'"), 'a aba Ações lista as ações');

$modulos = $acessos()->quando('FROM C004', array(array('C004_Modulos' => '1,3, 7;DROP')));
[, , $banco] = pedirJson('cad', 'perfis', 'filha/menu/5', permissoes: array(84), banco: $modulos, hardness: array('C031' => array('tipoSistema' => 'M')));
exigir(str_contains($banco->ultima('FROM C029'), 'C029_Flag_Modulo IN (1, 3)'), 'no sistema por módulos, só os contratados (e só números): ' . $banco->ultima('FROM C029'));

[$status] = pedirJson('cad', 'perfilacessos', permissoes: array(84), banco: $acessos());
exigir($status === 404, 'fora da ficha do perfil a lista não abre');

$marcar = static fn (array $post, BancoFalso $banco, array $permissoes = array(84)): array => pedirJson('cad', 'perfis', 'filha/menu/5/marcar', post: $post, envio: true, permissoes: $permissoes, banco: $banco);
[$status, $r, $banco] = $marcar(array('chave' => '12', 'valor' => 'S'), $acessos());
$passos = $banco->passos;
exigir(($r['ok'] ?? null) === true && ($passos[0] ?? '') === "INSERT INTO C030 (C030_C029_Id, C030_C021_Id, C030_Id_Perfil, C030_Acesso_Liberado) VALUES ('12', '5', '5', 'S')", 'sem linha, inclui a ligação com C030_Id_Perfil: ' . json_encode($passos));
exigir(($passos[1] ?? '') === 'COMMIT' && str_contains($passos[2] ?? '', 'INSERT INTO T162') && str_contains($passos[2], "'C030'"), 'numa transação, e audita: ' . json_encode($passos));
[, $r, $banco] = $marcar(array('chave' => '12', 'valor' => 'N'), $acessos(array(array('C030_Id' => '40', 'C030_Acesso_Liberado' => 'S'))));
exigir(($r['ok'] ?? null) === true && ($banco->passos[0] ?? '') === "UPDATE C030 SET C030_Acesso_Liberado = 'N' WHERE C030_Id = '40'" && ($r['celula'] ?? '') === 'N', 'com linha, altera para N: ' . json_encode($banco->passos));
[, $r, $banco] = $marcar(array('chave' => '12', 'valor' => 'X'), $acessos());
exigir(($r['erro'] ?? '') === Marcacao::VALOR && $banco->passos === array(), 'só S ou N');
[, $r, $banco] = $marcar(array('chave' => '999', 'valor' => 'S'), $acessos(naLista: 0));
exigir(($r['erro'] ?? '') === Marcacao::NAO_ACHADO && $banco->passos === array(), 'não marca a opção que a lista não mostra (outro tipo ou módulo)');
[$status, , $banco] = $marcar(array('chave' => '12', 'valor' => 'S'), $acessos(), array(86));
exigir($status === 403 && $banco->passos === array(), 'sem a C029 84 não grava');
[$status, , $banco] = pedirJson('cad', 'perfis', 'filha/menu/6/marcar', post: array('chave' => '12', 'valor' => 'S'), envio: true, permissoes: array(84), banco: (new BancoFalso()));
exigir($status === 404 && $banco->passos === array(), 'o perfil tem de existir');

// Ticket 07: Resumos/Relatórios (cad032GridResumosRelatorios), a mesma marcação na C028 × C027.
$relatorios = static fn (array $c028 = array()): BancoFalso => $perfil()
    ->quando('COUNT(*)', array(array('COUNT(*)' => '1')))
    ->quando('FROM C028 WHERE', $c028)
    ->quando('FROM C027', array(array('C028_Acesso_Liberado' => null, 'C027_Id' => '3', 'C027_Descricao_Acesso' => 'Resumo de vendas')));
[$status, $lista, $banco] = pedirJson('cad', 'perfis', 'filha/relatorios/5', permissoes: array(84), banco: $relatorios());
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('C028_Acesso_Liberado', 'C027_Id', 'C027_Descricao_Acesso') && ($lista['colunas'][0]['marcacao'] ?? false) === true, 'a lista dos resumos e relatórios, com a caixa: ' . json_encode($lista['colunas'] ?? $lista));
exigir(str_contains($banco->ultima('FROM C027'), "LEFT JOIN C028 ON C028_C027_Id = C027_Id AND C028_C021_Id = '5'") && ($lista['linhas'][0]['titulo'] ?? '') === 'Resumo de vendas', 'todos os relatórios, com a linha do perfil quando existe: ' . $banco->ultima('FROM C027'));
[, $r, $banco] = pedirJson('cad', 'perfis', 'filha/relatorios/5/marcar', post: array('chave' => '3', 'valor' => 'S'), envio: true, permissoes: array(84), banco: $relatorios());
exigir(($r['ok'] ?? null) === true && ($banco->passos[0] ?? '') === "INSERT INTO C028 (C028_C027_Id, C028_C021_Id, C028_Id_Perfil, C028_Acesso_Liberado) VALUES ('3', '5', '5', 'S')" && str_contains($banco->passos[2] ?? '', "'C028'"), 'sem linha, inclui na C028 e audita: ' . json_encode($banco->passos));
[, $r, $banco] = pedirJson('cad', 'perfis', 'filha/relatorios/5/marcar', post: array('chave' => '3', 'valor' => 'N'), envio: true, permissoes: array(84), banco: $relatorios(array(array('C028_Id' => '9'))));
exigir(($r['ok'] ?? null) === true && ($banco->passos[0] ?? '') === "UPDATE C028 SET C028_Acesso_Liberado = 'N' WHERE C028_Id = '9'", 'com linha, altera: ' . json_encode($banco->passos));

// Ticket 08: o comando Copiar da lista (cad032OutroCopiaPerfil, outro.php:141-161).
use Fx\Prog\Cad\Perfis\Tela as Perfis;

[, $lista] = pedirJson('cad', 'perfis', permissoes: array(84), banco: $perfil());
$copiar = array_values(array_filter($lista['comandos'] ?? array(), static fn (array $c): bool => $c['nome'] === 'copiar'))[0] ?? array();
exigir(($copiar['onde'] ?? '') === 'lista' && array_column($copiar['campos'] ?? array(), 'id') === array('origem', 'nome') && ($copiar['campos'][0]['busca']['rota'] ?? '') === '/fx/cad/perfis/', 'a lista tem Copiar, com a origem (lupa de perfis) e o nome: ' . json_encode($copiar));

$copia = static fn (array $post, ?BancoFalso $banco = null): array => pedirJson('cad', 'perfis', 'comando/copiar', post: $post + array('aba' => ''), envio: true, permissoes: array(84), banco: $banco ?? $perfil());
[, $r, $banco] = $copia(array('origem' => '5', 'nome' => 'Caixa Loja 2'));
$passos = $banco->passos;
exigir(($r['ok'] ?? null) === true && ($passos[0] ?? '') === "INSERT INTO C021 (C021_Nome_Perfil) VALUES ('CAIXA LOJA 2')", 'inclui o perfil novo, com o nome em maiúsculas: ' . json_encode($passos));
$id = $r['chave'] ?? '';
exigir(($passos[1] ?? '') === "INSERT INTO C030 (C030_C021_Id, C030_C029_Id, C030_Id_Perfil, C030_C007_Id, C030_Acesso_Liberado) SELECT '$id', C030_C029_Id, '$id', C030_C007_Id, C030_Acesso_Liberado FROM C030 WHERE C030_C021_Id = '5' ORDER BY C030_Id", 'repete os acessos da origem, com C030_Id_Perfil do perfil novo: ' . ($passos[1] ?? ''));
exigir(($passos[2] ?? '') === 'COMMIT' && str_contains($passos[3] ?? '', 'INSERT INTO T162') && !array_filter($passos, static fn (string $s): bool => str_contains($s, 'C028')), 'numa transação, auditado, e sem a C028 (como no legado)');

[, $r, $banco] = $copia(array('origem' => '6', 'nome' => ''), new BancoFalso());
exigir(($r['erros'] ?? null) === array('origem' => Perfis::ORIGEM, 'nome' => Perfis::NOME) && $banco->passos === array(), 'pede a origem que existe e o nome: ' . json_encode($r));
[$status, , $banco] = pedirJson('cad', 'perfis', 'comando/copiar', post: array('origem' => '5', 'nome' => 'X', 'aba' => ''), envio: true, permissoes: array(86), banco: $perfil());
exigir($status === 403 && $banco->passos === array(), 'sem a C029 84 não copia');

// Modelo F (ADR 0061): indicadores, inspetor e o comando Vendas (só depois da virada).
$banco = (new BancoFalso())->quando('AS perfis', array(array('perfis' => '12', 'vazios' => '3')))->quando('FROM C021', array(array('C021_Id' => '5', 'C021_Nome_Perfil' => 'GERENTE')));
[, $lista] = pedirJson('cad', 'perfis', '', '', permissoes: array(84), banco: $banco);
exigir(array_column($lista['indicadores'] ?? array(), 'quantidade') === array(12, 3) && ($lista['indicadores'][1]['tom'] ?? '') === 'atencao', 'indicadores dos perfis: ' . json_encode($lista['indicadores'] ?? null));
$banco = (new BancoFalso())
    ->quando('FROM C021 WHERE C021_Id', array(array('C021_Id' => '5', 'C021_Nome_Perfil' => 'GERENTE')))
    ->quando('FROM C019 JOIN C007', array(array('C007_Id' => '9', 'C007_Primeiro_Nome' => 'JOAO', 'C007_Nome' => 'JOAO SILVA', 'C007_Ativo' => 'S', 'C007_Flag_Vendedor' => 'V', 'empresa' => 'MATRIZ')))
    ->quando('FROM C029 WHERE', array(array('C029_Id' => '14', 'grupo' => 'Vendas', 'descricao' => 'Orçamentos', 'C029_Flag_Tipo' => 'M'), array('C029_Id' => '17', 'grupo' => 'Vendas', 'descricao' => 'Liberar', 'C029_Flag_Tipo' => 'A')));
[$status, $inspetor] = pedirJson('cad', 'perfis', 'inspetor/5', permissoes: array(84), banco: $banco);
$linhas = array_column($inspetor['secoes'][0]['linhas'] ?? array(), 'valor', 'rotulo');
exigir($status === 200 && $linhas === array('Usuários ativos' => '1', 'Menus' => '1', 'Ações' => '1'), 'o inspetor do perfil antes da virada: ' . json_encode($inspetor));
exigir(array_column($inspetor['tabelas'] ?? array(), 'id') === array('usuarios', 'permissoes', 'historico') && ($inspetor['tabelas'][0]['linhas'][0][4] ?? '') === 'Vendedor', 'quem usa, permissões e histórico');
[, $ficha] = pedirJson('cad', 'perfis', 'form', 'acaoId=5', permissoes: array(84), banco: (new BancoFalso())->quando('FROM C021', array(array('C021_Id' => '5', 'C021_Nome_Perfil' => 'GERENTE'))));
exigir(!in_array('vendas', array_column($ficha['comandos'] ?? array(), 'nome'), true), 'sem o comando Vendas antes da virada');
[, $r] = pedirJson('cad', 'perfis', 'comando/vendas', post: array('chave' => '5', 'visibilidade' => 'equipe', 'semLimite' => 'S'), envio: true, permissoes: array(84), banco: (new BancoFalso())->quando('FROM C021', array(array('C021_Id' => '5', 'C021_Nome_Perfil' => 'GERENTE'))));
exigir(($r['geral'] ?? '') === Perfis::ANTES_DA_VIRADA, 'Vendas recusa antes da virada: ' . json_encode($r));

// Compras: OC e PO de qualquer valor são permissões separadas; a que não veio no envio fica como está.
$compras = static function (array $envio): BancoFalso {
    Fx\Framework\Seguranca\Acesso::registrar(new Fx\Dominio\Acesso\Fonte());
    [, $r, $banco] = pedirJson('cad', 'perfis', 'comando/compras', post: array('chave' => '5') + $envio, envio: true, permissoes: array(84), banco: (new BancoFalso())
        ->quando('fx_acesso_estado', array(array('valor' => 'fx')))->quando('SELECT id FROM fx_perfil WHERE id', array(array('id' => '5')))->quando('SELECT administrador FROM fx_usuario', array(array('administrador' => '1'))));
    exigir(($r['ok'] ?? false) === true, 'Compras do perfil: ' . json_encode($r));
    return $banco;
};
$texto = implode("\n", $compras(array('semLimitePo' => 'S'))->passos);
exigir(str_contains($texto, "INSERT IGNORE INTO fx_perfil_permissao (perfil, permissao) VALUES ('5', 'comex.po.sem_limite')") && !str_contains($texto, 'compras.oc.sem_limite'), 'só a da PO: ' . $texto);
exigir(!str_contains(implode("\n", $compras(array('semLimite' => 'N'))->passos), 'comex.po.sem_limite'), 'quem só manda a da OC não mexe na da PO');

// Revisão de 16/12/2026: a ficha do perfil na bancada (consulta perfil + gravarPerfil, livres/cad/perfil.tsx).
use Fx\Prog\Cad\Perfis\Ficha;

[, $lista] = pedirJson('cad', 'perfis', permissoes: array(84), banco: $perfil());
exigir(($lista['edicao'] ?? '') === 'livre', 'o perfil abre na janela livre: ' . json_encode($lista['edicao'] ?? null));
$fichaDoPerfil = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM C021 WHERE C021_Id <>', array(array('C021_Id' => '7', 'C021_Nome_Perfil' => 'CAIXA')))
    ->quando('FROM C021 WHERE C021_Id', array(array('C021_Id' => '5', 'C021_Nome_Perfil' => 'GERENTE')))
    ->quando('AS liberada', array(
        array('C029_Id' => '14', 'grupo' => 'Vendas', 'descricao' => 'Orçamentos', 'C029_Flag_Tipo' => 'M', 'liberada' => '1'),
        array('C029_Id' => '17', 'grupo' => 'Vendas', 'descricao' => 'Gerar NF-e', 'C029_Flag_Tipo' => 'A', 'liberada' => '0'),
        array('C029_Id' => '35', 'grupo' => 'Financeiro', 'descricao' => 'Contas a receber', 'C029_Flag_Tipo' => 'M', 'liberada' => '0'),
    ));
[$status, $lido] = pedirJson('cad', 'perfis', 'consulta/perfil', 'id=5', permissoes: array(84), banco: $fichaDoPerfil());
exigir($status === 200 && ($lido['nome'] ?? '') === 'GERENTE' && ($lido['virada'] ?? null) === false && ($lido['aviso'] ?? '') === Ficha::ANTES_DA_VIRADA, 'a ficha lê o perfil e avisa antes da virada: ' . json_encode($lido));
exigir(array_column($lido['modulos'] ?? array(), 'nome') === array('Vendas', 'Financeiro') && ($lido['modulos'][0]['permissoes'][0] ?? null) === array('id' => '14', 'rotulo' => 'Orçamentos', 'tipo' => 'Menu', 'liberada' => true) && ($lido['modulos'][0]['permissoes'][1]['tipo'] ?? '') === 'Ação', 'as permissões por módulo, com a marca: ' . json_encode($lido['modulos'] ?? null));
exigir(($lido['perfis'] ?? null) === array(array('valor' => '7', 'rotulo' => 'CAIXA')) && !in_array('permissoes', array_column($lido['tabelas'] ?? array(), 'id'), true), 'os outros perfis para copiar; o painel sem a tabela de permissões');
[, $lido] = pedirJson('cad', 'perfis', 'consulta/perfil', 'id=99', permissoes: array(84), banco: new BancoFalso());
exigir(($lido['erro'] ?? '') === Ficha::NAO_ACHADO, 'perfil que não existe');

$gravacao = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM C021 WHERE C021_Id', array(array('C021_Id' => '5', 'C021_Nome_Perfil' => 'GERENTE')))
    ->quando('SELECT C029_Id FROM C029', array(array('C029_Id' => '12'), array('C029_Id' => '14'), array('C029_Id' => '17')))
    ->quando('FROM C030 WHERE', static fn (string $sql): array => str_contains($sql, "c030_C029_Id = '12'") ? array(array('C030_Id' => '40')) : array());
$gravar = static fn (array $post, ?BancoFalso $banco = null, array $permissoes = array(84)): array => pedirJson('cad', 'perfis', 'comando/gravarPerfil', post: $post, envio: true, permissoes: $permissoes, banco: $banco ?? $gravacao());
[, $r, $banco] = $gravar(array('chave' => '5', 'nome' => 'Gerência', 'liberar' => '12,14,999', 'bloquear' => '17,14', 'visibilidade' => 'meus', 'semLimite' => 'S'));
$passos = $banco->passos;
exigir(($r['ok'] ?? null) === true && ($passos[0] ?? '') === "UPDATE C021 SET C021_Nome_Perfil = 'GERÊNCIA' WHERE C021_Id = '5'", 'grava o nome em maiúsculas: ' . json_encode($passos));
exigir(in_array("UPDATE C030 SET C030_Acesso_Liberado = 'S' WHERE C030_C021_Id = '5' AND c030_C029_Id = '12'", $passos, true), 'com linha, altera a C030: ' . json_encode($passos));
exigir(in_array("INSERT INTO C030 (C030_C021_Id, c030_C029_Id, C030_Id_Perfil, C030_Acesso_Liberado) VALUES ('5', '14', '5', 'S')", $passos, true), 'sem linha, inclui com C030_Id_Perfil');
exigir(!array_filter($passos, static fn (string $s): bool => str_contains($s, "'999'") || str_contains($s, "'17'")), 'ignora a C029 que não existe e não inclui linha só para bloquear');
exigir(!array_filter($passos, static fn (string $s): bool => str_contains($s, 'fx_perfil SET')), 'antes da virada, Clientes que vê não grava');
exigir(in_array('COMMIT', $passos, true) && (bool) array_filter($passos, static fn (string $s): bool => str_contains($s, 'INSERT INTO T162') && str_contains($s, "'C021'")), 'numa transação, com a troca do nome auditada');
[, $r, $banco] = $gravar(array('chave' => '5', 'nome' => ' '));
exigir(($r['erros'] ?? null) === array('nome' => Ficha::SEM_NOME) && $banco->passos === array(), 'o nome é obrigatório');
[, $r, $banco] = $gravar(array('chave' => '', 'nome' => 'Expedição', 'liberar' => '12'), (new BancoFalso(id: '21'))->quando('SELECT C029_Id FROM C029', array(array('C029_Id' => '12'))));
exigir(($r['ok'] ?? null) === true && ($r['chave'] ?? '') === '21' && ($banco->passos[0] ?? '') === "INSERT INTO C021 (C021_Nome_Perfil) VALUES ('EXPEDIÇÃO')" && in_array("INSERT INTO C030 (C030_C021_Id, c030_C029_Id, C030_Id_Perfil, C030_Acesso_Liberado) VALUES ('21', '12', '21', 'S')", $banco->passos, true), 'cria o perfil com as permissões: ' . json_encode($banco->passos));
[$status, , $banco] = $gravar(array('chave' => '5', 'nome' => 'X'), null, array(86));
exigir($status === 403 && $banco->passos === array(), 'sem a C029 84 não grava');
