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
use Fx\Framework\Leitor\Programa;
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
exigir($contexto->g()['c029Ids'] === array(5 => true, 9 => true), 'o $g do legado leva as C029');
exigir($contexto->g()['C031'] === array('separar' => 'S') && $contexto->g()['empresaAtual'] === 3, 'o $g leva C031 e empresa');

// Tela descoberta pela pasta: Grade, Formulario e Regras vizinhas.
$tela = new Fx\Prog\Tst\Tst001\Tela();
exigir($tela->rota() === '/fx/tst/tst001/', 'a rota sai do namespace: ' . $tela->rota());
exigir($tela->tituloEditar() === 'Teste' && $tela->tamanhoEditar() === array(930, 583), 'editar herda titulo e tamanho');

$grade = $tela->grade($contexto);
exigir($grade instanceof Definicao && $grade->tipo === 'grade', 'a grade vem de Grade.php');
$sql = Sql::montar($grade, "X001_Tipo = 'A'");
exigir(
    $sql === "SELECT X001_Id, X001_Cor FROM X001\nleft join X002 on X002_Id=X001_X002_Id\nWHERE X001_Ativo='S' AND X001_Empresa = 3 AND X001_Tipo = 'A'\nGROUP BY X001_Id",
    'o construtor monta o extra que o Sql ja entende: ' . $sql
);
exigir(count(Sql::visiveis($grade->colunas)) === 1, 'a coluna oculta vai no select e nao aparece');
exigir($grade->filtros['X001_Tipo']['select'][0] === array('title' => 'TODOS', 'value' => ''), 'a escolha comeca em todos');
exigir($grade->classeLinha === array('X001_Cor' => array('V' => 'linhaVermelho')), 'a cor da linha vai na definicao');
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

// A ponte com o legado dá a mesma definição que o Leitor já capturava.
$legado = new Contexto();
$capturado = Programa::capturar(null, 'prog/cad/cad015/grid.php', 'cad015GridCentroDeCustos');
$ponte = ConstrutorGrade::doLegado('prog/cad/cad015/grid.php', 'cad015GridCentroDeCustos', $legado)->definicao();
exigir($ponte->colunas === $capturado['grid'] && $ponte->origem === 'D073', 'doLegado le as colunas do grid.php');
exigir($ponte->extra === Programa::texto($capturado['extra']), 'doLegado le o extra do grid.php');
$mantida = ConstrutorGrade::doLegado('prog/cad/cad015/grid.php', 'cad015GridCentroDeCustos', $legado)->manter(array('D073_Nome'))->definicao();
exigir(count(Sql::visiveis($mantida->colunas)) === 1, 'manter oculta as outras colunas');

$formLegado = ConstrutorFormulario::doLegado('prog/cad/cad015/form.php', 'cad015FormCentroDeCustos', $legado)->definicao();
exigir($formLegado->tabela === 'D073' && array_keys($formLegado->campos) === array('D073_Nome', 'D073_Flag_Ativo'), 'doLegado le o form.php');
$semAba = ConstrutorFormulario::doLegado('prog/cad/cad015/form.php', 'cad015FormCentroDeCustos', $legado, 'outra')->definicao();
exigir($semAba->campos === array(), 'a aba restringe os campos');

// O limite do texto é o menor entre o length do legado (80) e o que a coluna guarda.
$colunas = new class implements Fx\Framework\Banco\Conexao {
    public array $consultas = array();
    public function consultar(string $sql): array|false
    {
        $this->consultas[] = $sql;
        return str_contains($sql, 'information_schema') ? array(array('coluna' => 'd073_nome', 'tamanho' => '60')) : array();
    }
    public function executar(string $sql): string|false
    {
        return false;
    }
    public function erro(): string
    {
        return '';
    }
    public function iniciar(): bool
    {
        return true;
    }
    public function confirmar(): bool
    {
        return true;
    }
    public function desfazer(): bool
    {
        return true;
    }
};
$comBanco = new Contexto(banco: $colunas);
$limitado = ConstrutorFormulario::doLegado('prog/cad/cad015/form.php', 'cad015FormCentroDeCustos', $comBanco)->definicao();
exigir($limitado->campos['D073_Nome']['maximo'] === 60, 'o maximo e o da coluna quando ela guarda menos');
exigir(str_contains($colunas->consultas[0], "TABLE_NAME = 'D073'"), 'os tamanhos sao os da tabela do formulario');

// obrigatorio exige o campo, salvo o que o perfil nao edita (nao chega no envio).
$exigido = ConstrutorFormulario::doLegado('prog/cad/cad015/form.php', 'cad015FormCentroDeCustos', $legado)
    ->somenteLeitura('D073_Flag_Ativo')
    ->obrigatorio('D073_Nome', 'D073_Flag_Ativo', 'D073_Inexistente')
    ->definicao();
exigir(($exigido->campos['D073_Nome']['validacao'] ?? '') === array('naoVazio'), 'obrigatorio marca naoVazio');
exigir(!isset($exigido->campos['D073_Flag_Ativo']['validacao']), 'campo somente leitura nao e exigido');

// usar põe o campo na seção e no grupo atuais; recortar deixa só os usados, na ordem de uso.
$arrumado = ConstrutorFormulario::doLegado('prog/cad/cad015/form.php', 'cad015FormCentroDeCustos', $legado)
    ->secao('Cadastro')->grupo('Situação')
    ->usar('D073_Flag_Ativo', 3, 'Ativo?', array('obrigatorio' => true, 'confere' => 'x'))
    ->usar('D073_Inexistente', 2, 'Nada')
    ->secao('Outra')
    ->usar('D073_Nome', 9, 'Nome do centro')
    ->recortar()
    ->definicao()
    ->campos;
exigir(array_keys($arrumado) === array('D073_Flag_Ativo', 'D073_Nome'), 'recortar segue a ordem de uso e ignora o que o legado nao tem');
$ativo = $arrumado['D073_Flag_Ativo'];
exigir(
    $ativo['label'] === 'Ativo?' && $ativo['largura'] === 3 && $ativo['secao'] === 'Cadastro' && $ativo['grupo'] === 'Situação',
    'usar leva rotulo, largura, secao e grupo'
);
exigir($ativo['confere'] === 'x' && $ativo['validacao'] === array('naoVazio') && !isset($ativo['obrigatorio']), 'usar leva as opcoes e o obrigatorio');
exigir($arrumado['D073_Nome']['secao'] === 'Outra' && $arrumado['D073_Nome']['grupo'] === '', 'secao nova comeca sem grupo');
$semSecao = ConstrutorFormulario::doLegado('prog/cad/cad015/form.php', 'cad015FormCentroDeCustos', $legado)
    ->usar('D073_Nome', 12, 'Nome')->remover('D073_Nome')->recortar()->definicao();
exigir($semSecao->campos === array(), 'o usado e removido fica fora do recorte');
exigir(!isset(ConstrutorFormulario::doLegado('prog/cad/cad015/form.php', 'cad015FormCentroDeCustos', $legado)
    ->usar('D073_Nome', 12, 'Nome')->definicao()->campos['D073_Nome']['secao']), 'sem secao, o campo nao ganha secao');
$declarado = ConstrutorFormulario::de('D073', 'D073_Id')->secao('Cadastro')->grupo('Nome')->texto('D073_Nome', 'Nome')->definicao();
exigir(
    $declarado->campos['D073_Nome']['secao'] === 'Cadastro' && $declarado->campos['D073_Nome']['grupo'] === 'Nome' && $declarado->campos['D073_Nome']['largura'] === 4,
    'o campo declarado entra na secao aberta'
);

// O select do legado: "..." vira a opção vazia sem texto, valor repetido some, e o campo nasce na
// opção marcada. O form.php da cad001 avisa sem o $r_formId da tela.
$nivel = error_reporting(E_ALL & ~E_WARNING);
$cad001 = ConstrutorFormulario::doLegado('prog/cad/cad001/form.php', 'cad001FormCadastro', $legado, 'cadastro')->definicao()->campos;
error_reporting($nivel);
$preCadastro = $cad001['D024_Flag_Pre_Cadastro'];
exigir($preCadastro['select'] === array(array('title' => 'Sim', 'value' => 'S'), array('title' => 'Não', 'value' => 'N')), 'uma opcao por valor, sem o "..."');
exigir($preCadastro['value'] === 'S', 'o campo nasce na opcao marcada');
exigir($cad001['D024_Flag_Pessoa_Fisica_Juridica']['select'][0] === array('title' => '', 'value' => ''), 'a opcao vazia fica sem texto');
exigir(!isset($cad001['D024_Flag_Pessoa_Fisica_Juridica']['value']), 'com a vazia marcada, o campo nasce vazio');

// A rota acha a tela pela pasta; nome fora do padrão nem chega ao autoload.
use Fx\Framework\Rota\Tela as Rota;

// A tela de verdade, em backend/prog, é provada em backend/testes.
exigir(Rota::classe('tst', 'tst001') === 'Fx\Prog\Tst\Tst001\Tela', 'a rota acha a tela pelo namespace');
exigir(Rota::classe('cad', 'cad999') === null, 'tela sem pasta nao existe');
foreach (array('../cad', 'Cad', 'cad/x', '', '1cad') as $ruim) {
    exigir(Rota::classe($ruim, 'cad001') === null && Rota::classe('cad', $ruim) === null, "nome recusado: {$ruim}");
}
exigir(Rota::atender(true, tela: 'cad999')['status'] === 404, 'tela inexistente responde 404');
exigir(Rota::atender(true, modulo: 'tst', tela: 'tst002')['status'] === 404, 'tela sem grade responde 404');
