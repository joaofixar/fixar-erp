<?php

// Fiscal > NCM, aba Cadastro (fis003GridD005 e fis003FormNCM): a NCM (D005) de todas as empresas, com
// a reforma tributária. Tudo pela C029 42.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

const NCM = array(42);
const CST = 'D005_Situacao_Tributaria_CBS_IBS';
const CLASSE = 'D005_Classificacao_Tributaria_CBS_IBS';
$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);

// As duas abas, cada uma com a rota dela.
[, $lista] = pedirJson('fis', 'ncm', permissoes: NCM);
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Regras desta empresa', 'Cadastro (todas as empresas)')
    && in_array('/fx/fis/ncmcadastro/', array_column($lista['abas'], 'rota'), true), 'a aba do cadastro abre a rota dela: ' . $texto($lista['abas'] ?? null));

// Sem a permissão, nada abre nem grava.
$nova = array('D005_Classificacao_Fiscal' => '73181500', 'D005_Flag_Aplicacao' => '01', 'D005_D037_Id_Tributavel' => '', 'D005_Flag_Ativo' => 'S',
    'D005_Observacao' => 'Parafusos', 'D005_Flag_ST' => 'N', CST => '200', CLASSE => '200001', CST . '_Regular' => '', CLASSE . '_Regular' => '');
[$status] = pedirJson('fis', 'ncmcadastro', permissoes: array());
exigir($status === 403, 'sem a C029 42 a lista recusa');
$banco = new BancoFalso();
pedirJson('fis', 'ncmcadastro', 'form', post: $nova, envio: true, permissoes: array(), banco: $banco);
exigir($banco->passos === array(), 'sem a C029 42 a ficha não grava');

// A lista: todas as NCM, a inativa apagada.
[$status, $lista, $banco] = pedirJson('fis', 'ncmcadastro', permissoes: NCM);
$sql = $banco->ultima('ORDER BY D005_Classificacao_Fiscal');
exigir($status === 200 && str_contains($sql, 'ORDER BY D005_Classificacao_Fiscal') && !str_contains($sql, 'C004_Id'), 'o cadastro é de todas as empresas: ' . $sql);
exigir(array_column($lista['colunas'], 'id') === array('D005_Flag_Ativo', 'D005_Classificacao_Fiscal', 'D005_Flag_Aplicacao', CST, CLASSE, CST . '_Regular', CLASSE . '_Regular', 'D005_Observacao'), 'as colunas: ' . $texto(array_column($lista['colunas'], 'id')));
exigir(array_column($lista['filtros'], 'rotulo') === array('NCM', 'EX', 'Descrição', 'Ativo'), 'os filtros: ' . $texto(array_column($lista['filtros'], 'rotulo')));
$colunas = array_column($lista['colunas'], null, 'id');
exigir(($colunas['D005_Flag_Ativo']['tons'] ?? null) === array('n' => 'apagado'), 'a inativa aparece apagada');
exigir(array_keys(array_filter($colunas, static fn (array $c): bool => isset($c['editavel']))) === array(CST, CLASSE, CST . '_Regular', CLASSE . '_Regular'), 'só a reforma se edita na célula');
exigir(count($colunas[CLASSE]['editavel']['opcoes'] ?? array()) > 100, 'a célula oferece as classificações');

// Comparado com o Hardness na Base local: a ficha leva o nome da NCM, e a reforma vazia fica em branco.
[, $lista] = pedirJson('fis', 'ncmcadastro', permissoes: NCM, banco: (new BancoFalso())->quando('HAVING', array())->quando('FROM D005', array(array('D005_Id' => '7', 'D005_Flag_Ativo' => 'S', 'D005_Classificacao_Fiscal' => '73181500', CST => '', CLASSE => null))));
$linha = $lista['linhas'][0] ?? array();
exigir(($linha['titulo'] ?? '') === '73181500' && ($linha['celulas'][3] ?? null) === '' && ($linha['celulas'][4] ?? null) === '', 'a linha: ' . $texto($linha));

// A ficha nova: o padrão do Hardness, sem mostrar a ST.
[, $ficha] = pedirJson('fis', 'ncmcadastro', 'form', permissoes: NCM);
$campos = array_column($ficha['campos'], null, 'id');
exigir(array_column($ficha['secoes'], 'rotulo') === array('NCM', 'Reforma'), 'as seções: ' . $texto($ficha['secoes']));
exigir(($campos['D005_Flag_ST']['tipo'] ?? '') === 'oculto' && $campos['D005_Flag_ST']['valor'] === 'N' && $campos['D005_Flag_Ativo']['valor'] === 'S', 'a ST vai oculta com N, e a NCM nasce ativa: ' . $texto($campos));
exigir(array_column($campos[CLASSE]['opcoes'], 'valor') === array('') && ($campos[CLASSE]['dependeDe'] ?? '') === CST, 'sem CST não há classificação a escolher');
[, $opcoes] = pedirJson('fis', 'ncmcadastro', 'form/opcoes', query: 'campo=' . CLASSE . '&valor=200', permissoes: NCM);
$valores = array_filter(array_column($opcoes['opcoes'] ?? array(), 'valor'));
exigir($valores !== array() && array_filter($valores, static fn (string $v): bool => !str_starts_with($v, '200')) === array(), 'só as classificações da CST: ' . $texto($opcoes));

// Gravar: a NCM e a regra que faltar em cada empresa, antes do commit.
$gravar = static fn (array $post, string $query = '', ?BancoFalso $banco = null): array => pedirJson('fis', 'ncmcadastro', 'form', $query, $post, true, NCM, $banco);
[, $r, $banco] = $gravar($nova);
$regra = $banco->passos[1] ?? '';
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0], 'INSERT INTO D005 ') && str_contains($banco->passos[0], "'73181500'"), 'inclui a NCM: ' . $texto(array($r, $banco->passos)));
exigir(str_starts_with($regra, 'INSERT INTO D149 (D149_D005_Id, D149_C004_Id) SELECT ') && str_contains($regra, 'FROM C004') && str_contains($regra, 'NOT EXISTS'), 'com a regra em cada empresa: ' . $regra);
exigir(($banco->passos[2] ?? '') === 'COMMIT' && str_contains($banco->passos[3] ?? '', 'T162'), 'na mesma transação, e depois a auditoria: ' . $texto($banco->passos));

$gravada = static fn (array $linha = array()): BancoFalso => (new BancoFalso())->quando('AS repetida', array())->quando('FROM D005', array($linha + array('D005_Id' => '7', 'D005_Flag_ST' => 'S', CST => '200', CLASSE => '200001')));
[, $r, $banco] = $gravar(array('D005_Flag_ST' => 'S') + $nova, 'acaoId=7', $gravada());
exigir(($r['ok'] ?? null) === true && str_contains($banco->passos[0], "D005_Flag_ST = 'S'") && str_contains($banco->passos[1], 'NOT EXISTS'), 'alterar mantém a ST e cria a regra que faltar: ' . $texto($banco->passos));
[, $r, $banco] = $gravar(array('D005_Flag_ST' => '') + $nova, 'acaoId=7', $gravada());
exigir(($r['ok'] ?? null) === true && str_contains($banco->passos[0], "D005_Flag_ST = 'N'"), 'a NCM antiga sem ST grava com o padrão: ' . $texto($r));

foreach (array('D005_Classificacao_Fiscal', 'D005_Flag_Aplicacao') as $campo) {
    [, $r, $banco] = $gravar(array($campo => ' ') + $nova);
    exigir(isset($r['erros'][$campo]) && $banco->passos === array(), "{$campo} é obrigatório: " . $texto($r));
}
[, $r, $banco] = $gravar(array_diff_key($nova, array('D005_Flag_ST' => '')));
exigir(isset($r['erros']['D005_Flag_ST']) && $banco->passos === array(), 'sem a ST não inclui: ' . $texto($r));

// O par da reforma.
foreach (array('', '_Regular') as $sufixo) {
    [, $r, $banco] = $gravar(array(CST . $sufixo => '000', CLASSE . $sufixo => '200001') + $nova);
    exigir(isset($r['erros'][CLASSE . $sufixo]) && $banco->passos === array(), 'classificação de outra CST não grava: ' . $texto($r));
}
[, $r, $banco] = $gravar(array(CST => '999', CLASSE => '') + $nova);
exigir(isset($r['erros'][CST]) && $banco->passos === array(), 'CST fora do catálogo não grava: ' . $texto($r));

// Na célula vem um campo só: o outro do par é o gravado.
$celula = static fn (string $campo, string $valor, array $linha = array()): array => pedirJson('fis', 'ncmcadastro', 'celula', post: array('chave' => '7', 'campo' => $campo, 'valor' => $valor), envio: true, permissoes: NCM, banco: $gravada($linha));
[, $r, $banco] = $celula(CLASSE, '200002');
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'UPDATE D005 SET ' . CLASSE . " = '200002'"), 'a célula grava a classificação da CST: ' . $texto($r));
[, $r, $banco] = $celula(CLASSE, '000001');
exigir(($r['ok'] ?? null) === false && $banco->passos === array(), 'a célula recusa a classificação de outra CST: ' . $texto($r));
[, $r, $banco] = $celula(CST, '000');
exigir(($r['ok'] ?? null) === false && $banco->passos === array(), 'trocar a CST deixando a classificação da antiga é recusado: ' . $texto($r));
[, $r] = $celula(CST, '000', array(CLASSE => ''));
exigir(($r['ok'] ?? null) === true, 'sem classificação, a CST troca: ' . $texto($r));
[, , $banco] = $celula('D005_Observacao', 'X');
exigir($banco->passos === array(), 'a descrição só se altera na ficha');

// Inativar com produto vinculado (form.php:136-141): recusa com a quantidade.
$comProduto = static fn (int $total): BancoFalso => (new BancoFalso())->quando('AS repetida', array())->quando('FROM D001', array(array('total' => (string) $total)))->quando('FROM D005', array(array('D005_Id' => '7', 'D005_Flag_Ativo' => 'S')));
foreach (array(1 => 'existe 1 produto vinculado', 12 => 'existem 12 produtos vinculados') as $total => $frase) {
    [, $r, $banco] = $gravar(array('D005_Flag_Ativo' => 'N') + $nova, 'acaoId=7', $comProduto($total));
    exigir(str_contains($r['erros']['D005_Flag_Ativo'] ?? '', $frase) && $banco->passos === array(), 'inativar com produto é recusado: ' . $texto($r));
}
exigir(str_contains($banco->ultima('FROM D001'), "D005_Flag_Ativo != 'N'"), 'a NCM que já está inativa continua podendo ser alterada: ' . $banco->ultima('FROM D001'));
[, $r, $banco] = $gravar(array('D005_Flag_Ativo' => 'N') + $nova, 'acaoId=7', $comProduto(0));
exigir(($r['ok'] ?? null) === true, 'sem produto, inativa: ' . $texto($r));

// A mesma NCM com a mesma EX (a chave I_UNIQUE_D005): recusa clara, na inclusão e na alteração.
foreach (array('', 'acaoId=7') as $query) {
    $repetida = (new BancoFalso())->quando('AS repetida', array(array('repetida' => '8')))->quando('FROM D005', array(array('D005_Id' => '7')));
    [, $r, $banco] = $gravar($nova, $query, $repetida);
    exigir(str_contains($r['erros']['D005_Classificacao_Fiscal'] ?? '', '73181500 com EX 01 já') && $banco->passos === array(), 'NCM repetida é recusada: ' . $texto($r));
}
$sql = $banco->ultima('AS repetida');
exigir(str_contains($sql, "'73181500'") && str_contains($sql, "'01'") && str_contains($sql, "D005_Id != '7'"), 'a própria NCM não conta como repetida: ' . $sql);

// O aviso das que já estão repetidas (FIS003::verificarNCMDuplicadas), sem mexer no esquema.
[, $lista] = pedirJson('fis', 'ncmcadastro', permissoes: NCM);
exigir(!isset($lista['indicadores']), 'sem repetida, sem aviso');
[, $lista, $banco] = pedirJson('fis', 'ncmcadastro', permissoes: NCM, banco: (new BancoFalso())->quando('HAVING COUNT(*) > 1', array(array('ncm' => '73181500', 'ex' => '01'), array('ncm' => '84821010', 'ex' => '0'))));
$aviso = $lista['indicadores'][0] ?? array();
exigir(($aviso['quantidade'] ?? 0) === 2 && ($aviso['tom'] ?? '') === 'perigo' && str_contains($texto($aviso), '73181500 EX 01'), 'a lista avisa quais se repetem: ' . $texto($aviso));
exigir($banco->passos === array(), 'o aviso não altera o banco');

// Excluir: em uso é recusado; as regras das empresas não contam como uso e saem junto.
$ligadas = array(array('TABLE_NAME' => 'D001', 'COLUMN_NAME' => 'D001_D005_Id', 'TABLE_COMMENT' => 'Produtos'), array('TABLE_NAME' => 'D149', 'COLUMN_NAME' => 'D149_D005_Id', 'TABLE_COMMENT' => ''));
$excluir = static fn (array $produtos, array $permissoes = NCM): array => pedirJson('fis', 'ncmcadastro', 'comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: $permissoes, banco: (new BancoFalso())
    ->quando('INFORMATION_SCHEMA', $ligadas)->quando('FROM D001', $produtos)->quando('FROM D149', array(array('1' => '1')))->quando('FROM D005', array(array('D005_Id' => '7'))));
[, $r, $banco] = $excluir(array(array('1' => '1')));
exigir(str_contains($r['geral'] ?? '', 'D001 - Produtos') && !str_contains($r['geral'], 'D149') && $banco->passos === array(), 'NCM em uso não se exclui: ' . $texto($r));
[, $r, $banco] = $excluir(array());
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0], 'DELETE FROM D149A ') && $banco->passos[1] === 'DELETE FROM D149 WHERE D149_D005_Id = 7'
    && $banco->passos[2] === 'DELETE FROM D005 WHERE D005_Id = 7' && $banco->passos[3] === 'COMMIT', 'exclui com as regras, na mesma transação: ' . $texto($banco->passos));
[, , $banco] = $excluir(array(), array());
exigir($banco->passos === array(), 'sem a C029 42 não exclui');

echo "ok\n";
