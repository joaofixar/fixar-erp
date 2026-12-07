<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/telas-de-teste.php';

use Fx\Framework\Construtor\Formulario as ConstrutorFormulario;
use Fx\Framework\Construtor\Grade as ConstrutorGrade;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Sql;
use Fx\Framework\Tela\Regras;

function falhar($mensagem)
{
    fwrite(STDERR, "FALHOU: {$mensagem}\n");
    exit(1);
}

function exigir($ok, $mensagem)
{
    if (!$ok) {
        falhar($mensagem);
    }
}

$contexto = new Contexto(permissoes: array(5, 9), empresa: 3, usuario: 7, configuracoes: array('separar' => 'S'));
exigir($contexto->pode(5) && !$contexto->pode(6) && !$contexto->pode(0), 'pode olha a C029');
exigir($contexto->configuracao('separar') === 'S' && $contexto->configuracao('outra') === '', 'configuracao le a C031');

// Tela descoberta pela pasta: Grade, Formulario e Regras vizinhas.
$tela = new Fx\Prog\Tst\Tst001\Tela();
exigir($tela->rota() === '/fx/tst/tst001/', 'a rota sai do namespace: ' . $tela->rota());
exigir($tela->tituloEditar() === 'Teste' && $tela->tamanho() === array(930, 583), 'editar herda o titulo; o tamanho padrao');
exigir($tela->desenho() === 'react', 'a tela desenha em react por padrao');

$grade = $tela->grade($contexto);
exigir($grade instanceof Definicao && $grade->tipo === 'grade', 'a grade vem de Grade.php');
$sql = Sql::montar($grade, "X001_Tipo = 'A'");
exigir(
    $sql === "SELECT X001_Id, X001_Cor FROM X001\nleft join X002 on X002_Id=X001_X002_Id\nWHERE X001_Ativo='S' AND X001_Empresa = 3 AND X001_Tipo = 'A'\nGROUP BY X001_Id",
    'o construtor monta o extra que o Sql ja entende: ' . $sql
);
exigir(count(Sql::visiveis($grade->colunas)) === 1, 'a coluna oculta vai no select e nao aparece');
exigir($grade->filtros['X001_Tipo']['select'][0] === array('title' => 'TODOS', 'value' => ''), 'a escolha comeca em todos');
$semSeparar = $tela->grade(new Contexto(empresa: 3));
exigir(!str_contains($semSeparar->extra, 'X001_Empresa'), 'a regra da grade le a C031 do contexto');

$form = $tela->formulario($contexto);
exigir($form->tabela === 'X001' && $form->chave === 'X001_Id', 'o formulario vem de Formulario.php');
exigir($form->campos['X001_Nome'] === array('name' => 'X001_Nome', 'label' => 'Nome', 'type' => 'text', 'required' => true), 'campo de texto');
exigir($form->campos['X001_Tipo']['select'] === array(array('title' => 'Alfa', 'value' => 'A')), 'escolha fixa');
exigir($form->campos['X001_X002_Id']['select']['fxOpcoes']['tabela'] === 'X002', 'escolha da base vira fxOpcoes');
exigir($form->dependencias['X001_X002_Id'] === array('coluna' => 'X002_X003_Id', 'campo' => 'X001_X003_Id'), 'dependencia');
exigir(!empty($form->campos['X001_Data']['readonly']) && $form->campos['X001_Data']['validacao'] === 'data', 'data travada e validada');

exigir($tela->regras() instanceof Fx\Prog\Tst\Tst001\Regras, 'as regras vem de Regras.php');
exigir($tela->regras()->depoisDeAlterar($contexto, '15') === array('UPDATE X001 SET X001_Alterado = NOW() WHERE X001_Id = 15'), 'gancho da tela');

$vazia = new Fx\Prog\Tst\Tst002\Tela();
exigir($vazia->grade($contexto) === null && $vazia->formulario($contexto) === null, 'sem Grade.php nem Formulario.php nao ha definicao');
exigir(get_class($vazia->regras()) === Regras::class, 'sem Regras.php valem as regras padrao');
exigir($vazia->regras()->destinoArquivo('/d/', '42', 'a.PDF') === '/d' . DIRECTORY_SEPARATOR . '42.PDF', 'destino padrao do arquivo');

// obrigatorio exige o campo, salvo o que o perfil nao edita (nao chega no envio).
$centro = static fn (): ConstrutorFormulario => ConstrutorFormulario::de('D073', 'D073_Id')
    ->texto('D073_Nome', 'Nome')
    ->escolha('D073_Flag_Ativo', 'Ativo', array('S' => 'Sim', 'N' => 'Não'));
$exigido = $centro()
    ->somenteLeitura('D073_Flag_Ativo')
    ->obrigatorio('D073_Nome', 'D073_Flag_Ativo', 'D073_Inexistente')
    ->definicao();
exigir(($exigido->campos['D073_Nome']['validacao'] ?? '') === array('naoVazio'), 'obrigatorio marca naoVazio');
exigir(!isset($exigido->campos['D073_Flag_Ativo']['validacao']), 'campo somente leitura nao e exigido');

// O campo declarado entra na seção aberta.
$declarado = ConstrutorFormulario::de('D073', 'D073_Id')->secao('Cadastro')->grupo('Nome')->texto('D073_Nome', 'Nome')->definicao();
exigir(
    $declarado->campos['D073_Nome']['secao'] === 'Cadastro' && $declarado->campos['D073_Nome']['grupo'] === 'Nome' && $declarado->campos['D073_Nome']['largura'] === 4,
    'o campo declarado entra na secao aberta'
);

$travada = ConstrutorFormulario::de('D073', 'D073_Id')
    ->secao('Cadastro', true)
    ->texto('D073_Nome', 'Nome')
    ->escolha('D073_Flag_Ativo', 'Ativo', array('S' => 'Sim'), array('readonly' => false))
    ->obrigatorio('D073_Nome')
    ->secao('Outra')
    ->texto('D073_Obs', 'Obs')
    ->definicao()
    ->campos;
exigir(!empty($travada['D073_Nome']['readonly']) && !isset($travada['D073_Nome']['validacao']), 'a secao somente leitura trava o campo e nao o exige');
exigir($travada['D073_Flag_Ativo']['readonly'] === false, 'o campo sai da trava declarando readonly false');
exigir(!isset($travada['D073_Obs']['readonly']) && $travada['D073_Obs']['secao'] === 'Outra' && $travada['D073_Obs']['grupo'] === '', 'a secao seguinte nao herda a trava nem o grupo');

$mantida = ConstrutorGrade::de('D073')->coluna('D073_Id', 'Id')->coluna('D073_Nome', 'Nome')->manter(array('D073_Nome'))->definicao();
exigir(count(Sql::visiveis($mantida->colunas)) === 1 && count($mantida->colunas) === 2, 'manter oculta as outras colunas, que seguem no select');

$comArquivo = ConstrutorFormulario::de('T140', 'T140_Id')->arquivo('T140_Nome_Arquivo', 'Arquivo', array('pdf'))->definicao()->campos['T140_Nome_Arquivo'];
exigir($comArquivo['type'] === 'arquivo' && $comArquivo['extensoes'] === array('pdf') && $comArquivo['uppercase'] === false, 'arquivo guarda o nome sem maiusculas');

// A rota acha a tela pela pasta; nome fora do padrão nem chega ao autoload.
use Fx\Framework\Rota\Tela as Rota;

// A tela de verdade, em backend/prog, é provada em backend/testes.
exigir(Rota::classe('tst', 'tst001') === 'Fx\Prog\Tst\Tst001\Tela', 'a rota acha a tela pelo namespace');
exigir(Rota::classe('cad', 'cad999') === null, 'tela sem pasta nao existe');
foreach (array('../cad', 'Cad', 'cad/x', '', '1cad') as $ruim) {
    exigir(Rota::classe($ruim, 'cad001') === null && Rota::classe('cad', $ruim) === null, "nome recusado: {$ruim}");
}
exigir(Rota::atender(true, tela: 'cad999')['status'] === 404, 'tela inexistente responde 404');
exigir(Rota::atender(true, modulo: 'tst', tela: 'tst002', formato: 'json')['status'] === 404, 'tela sem grade responde 404');
