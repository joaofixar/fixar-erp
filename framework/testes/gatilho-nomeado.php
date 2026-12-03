<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Leitor\Programa;
use Fx\Framework\Pedido;
use Fx\Framework\Tela;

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

$definicao = Definicao::formulario('D073', 'D073_Id', array(
    'D073_Nome' => array('name' => 'D073_Nome', 'label' => 'Nome', 'type' => 'text'),
));
$definicao->travar = static function (): string {
    return 'recusado pelo gatilho';
};
$resposta = Tela::abrir(
    new Contexto(),
    $definicao,
    new Pedido('/fx/cad/cad015/form/', array(), array('D073_Nome' => 'Alpha')),
);
exigir(($resposta->erros['_permissao'] ?? '') === 'recusado pelo gatilho', 'o gatilho nomeado recusa');
exigir($resposta->sql === '', 'a recusa nao gera sql');

$raiz = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-gatilho-' . getmypid();
if (!is_dir($raiz)) {
    mkdir($raiz);
}
$GLOBALS['fx_eval_rodou'] = false;
file_put_contents($raiz . DIRECTORY_SEPARATOR . 'solto.php', <<<'PHP'
<?php
namespace hardness;
$GLOBALS['fx_eval_rodou'] = false;
$solto = 'eval(\'$GLOBALS["fx_eval_rodou"] = true;\')';
PHP);
Programa::capturar($raiz, 'solto.php', 'nenhum');
exigir($GLOBALS['fx_eval_rodou'] === false, 'texto solto com eval nao roda');
@unlink($raiz . DIRECTORY_SEPARATOR . 'solto.php');
@rmdir($raiz);
