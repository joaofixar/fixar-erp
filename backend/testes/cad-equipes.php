<?php

// A ficha da equipe de vendas na bancada (revisão de 16/12/2026): consulta equipe e gravarEquipe.
// Contra o banco de verdade, depois da virada: dominio-acesso-banco.php.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Acesso\Equipes;
use Fx\Prog\Cad\Equipes\Ficha;

[, $lista] = pedirJson('cad', 'equipes', permissoes: array(84), banco: new BancoFalso());
exigir(($lista['edicao'] ?? '') === 'livre', 'a equipe abre na janela livre');

$antes = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM fx_equipe WHERE id', array(array('id' => '3', 'nome' => 'Televendas', 'ativo' => '1')))
    ->quando('FROM fx_equipe_membro m JOIN C007', array(
        array('usuario' => '9', 'papel' => 'responsavel', 'nome' => 'ANA', 'login' => 'ana', 'C007_Ativo' => 'S', 'clientes' => '0', 'orcamentos' => '0'),
        array('usuario' => '10', 'papel' => 'vendedor', 'nome' => 'JOAO', 'login' => 'joao', 'C007_Ativo' => 'S', 'clientes' => '40', 'orcamentos' => '7'),
    ))
    ->quando('FROM C007', array(array('C007_Id' => '9', 'nome' => 'ANA', 'login' => 'ana')));
[$status, $ficha] = pedirJson('cad', 'equipes', 'consulta/equipe', 'id=3', permissoes: array(84), banco: $antes());
exigir($status === 200 && ($ficha['aviso'] ?? '') === Equipes::ANTES_DA_VIRADA && ($ficha['membros'][1]['clientes'] ?? null) === 40, 'a ficha lê os membros e avisa antes da virada: ' . json_encode($ficha));
exigir(($ficha['usuarios'] ?? null) === array(array('valor' => '9', 'rotulo' => 'ANA · ana')), 'os usuários ativos para incluir');
$secao = array_column($ficha['secoes'][0]['linhas'] ?? array(), 'valor', 'rotulo');
exigir(($secao['Clientes'] ?? '') === '40' && ($secao['Orçamentos no mês'] ?? '') === '7', 'o inspetor soma clientes e orçamentos');
[, $ficha] = pedirJson('cad', 'equipes', 'consulta/equipe', 'id=8', permissoes: array(84), banco: new BancoFalso());
exigir(($ficha['erro'] ?? '') === Ficha::NAO_ACHADA, 'equipe que não existe');

[, $r, $banco] = pedirJson('cad', 'equipes', 'comando/gravarEquipe', post: array('chave' => '3', 'nome' => 'Televendas', 'ativo' => '1', 'membros' => '9:responsavel'), envio: true, permissoes: array(84), banco: $antes());
exigir(($r['geral'] ?? '') === Equipes::ANTES_DA_VIRADA && $banco->passos === array(), 'antes da virada não grava: ' . json_encode($r));

$depois = static fn (): BancoFalso => $antes()->quando('fx_acesso_estado', array(array('valor' => 'fx')));
[, $r, $banco] = pedirJson('cad', 'equipes', 'comando/gravarEquipe', post: array('chave' => '3', 'nome' => ' ', 'membros' => '9:responsavel'), envio: true, permissoes: array(84), banco: $depois());
exigir(($r['erros'] ?? null) === array('nome' => Equipes::SEM_NOME) && $banco->passos === array(), 'o nome é obrigatório');
[, $r] = pedirJson('cad', 'equipes', 'comando/gravarEquipe', post: array('chave' => '3', 'nome' => 'Televendas', 'membros' => '10:vendedor'), envio: true, permissoes: array(84), banco: $depois());
exigir(($r['geral'] ?? '') === Equipes::SEM_RESPONSAVEL, 'precisa de responsável');
[, $r] = pedirJson('cad', 'equipes', 'comando/gravarEquipe', post: array('chave' => '3', 'nome' => 'Televendas', 'membros' => '9:responsavel,10:vendedor'), envio: true, permissoes: array(84), banco: $depois()->quando("m.papel = 'vendedor' AND m.equipe <>", array(array('usuario' => '10', 'equipe' => 'Balcão', 'nome' => 'João'))));
exigir(($r['geral'] ?? '') === sprintf(Equipes::OUTRA_EQUIPE, 'João', 'Balcão'), 'o vendedor fica numa equipe só: ' . json_encode($r));
[, $r, $banco] = pedirJson('cad', 'equipes', 'comando/gravarEquipe', post: array('chave' => '3', 'nome' => 'Televendas', 'ativo' => '0', 'membros' => '9:responsavel,10:vendedor,x:vendedor'), envio: true, permissoes: array(84), banco: $depois());
// O espelho no legado (Espelho::usuario) precisa do banco de verdade: aqui só a gravação da grade.
exigir(in_array("UPDATE fx_equipe SET nome = 'Televendas', ativo = '0' WHERE id = '3'", $banco->passos, true) && in_array("INSERT INTO fx_equipe_membro (equipe, usuario, papel) VALUES ('3', '10', 'vendedor')", $banco->passos, true) && !str_contains(implode(' ', $banco->passos), "'x'"), 'grava a equipe inteira: ' . json_encode($banco->passos));
[$status, , $banco] = pedirJson('cad', 'equipes', 'comando/gravarEquipe', post: array('chave' => '3', 'nome' => 'X', 'membros' => '9:responsavel'), envio: true, permissoes: array(86), banco: $depois());
exigir($status === 403 && $banco->passos === array(), 'sem a C029 84 não grava');
