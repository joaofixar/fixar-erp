<?php

// A captura do legado que o gerador usa (ferramentas/legado): lê o grid.php e o form.php uma vez.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$raiz = dirname(__DIR__, 2);
require_once $raiz . '/backend/autoload.php';
require_once $raiz . '/ferramentas/legado/Captura.php';

use Fx\Ferramentas\Legado\Captura;
use Fx\Ferramentas\Legado\Programa;

function exigir($ok, $mensagem)
{
    if (!$ok) {
        fwrite(STDERR, "FALHOU: {$mensagem}\n");
        exit(1);
    }
}

$capturado = Programa::capturar(null, 'prog/cad/cad015/grid.php', 'cad015GridCentroDeCustos');
$grade = Captura::grade('prog/cad/cad015/grid.php', 'cad015GridCentroDeCustos');
exigir($grade->colunas === $capturado['grid'] && $grade->origem === 'D073', 'a grade le as colunas do grid.php');
exigir($grade->extra === Programa::texto($capturado['extra']), 'a grade le o extra do grid.php');

$form = Captura::formulario('prog/cad/cad015/form.php', 'cad015FormCentroDeCustos');
exigir($form->tabela === 'D073' && array_keys($form->campos) === array('D073_Nome', 'D073_Flag_Ativo'), 'o formulario le o form.php');
exigir(Captura::formulario('prog/cad/cad015/form.php', 'cad015FormCentroDeCustos', aba: 'outra')->campos === array(), 'a aba restringe os campos');

// O select do legado: "..." vira a opção vazia sem texto, valor repetido some, e o campo nasce na
// opção marcada. O form.php da cad001 avisa sem o $r_formId da tela.
$nivel = error_reporting(E_ALL & ~E_WARNING & ~E_DEPRECATED);
$cad001 = Captura::formulario('prog/cad/cad001/form.php', 'cad001FormCadastro', aba: 'cadastro')->campos;
error_reporting($nivel);
$preCadastro = $cad001['D024_Flag_Pre_Cadastro'];
exigir($preCadastro['select'] === array(array('title' => 'Sim', 'value' => 'S'), array('title' => 'Não', 'value' => 'N')), 'uma opcao por valor, sem o "..."');
exigir($preCadastro['value'] === 'S', 'o campo nasce na opcao marcada');
exigir($cad001['D024_Flag_Pessoa_Fisica_Juridica']['select'][0] === array('title' => '', 'value' => ''), 'a opcao vazia fica sem texto');
exigir(!isset($cad001['D024_Flag_Pessoa_Fisica_Juridica']['value']), 'com a vazia marcada, o campo nasce vazio');

// Texto solto com eval no programa não roda.
$pasta = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-legado-' . getmypid();
@mkdir($pasta);
$GLOBALS['fx_eval_rodou'] = false;
file_put_contents($pasta . DIRECTORY_SEPARATOR . 'solto.php', <<<'PHP'
<?php
namespace hardness;
$GLOBALS['fx_eval_rodou'] = false;
$solto = 'eval(\'$GLOBALS["fx_eval_rodou"] = true;\')';
PHP);
Programa::capturar($pasta, 'solto.php', 'nenhum');
exigir($GLOBALS['fx_eval_rodou'] === false, 'texto solto com eval nao roda');
@unlink($pasta . DIRECTORY_SEPARATOR . 'solto.php');
@rmdir($pasta);

echo "ok\n";
