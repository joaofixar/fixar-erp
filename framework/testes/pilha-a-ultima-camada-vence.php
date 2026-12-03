<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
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

$grade = Definicao::grade(
    array(
        array('colunaValor' => 'T140_Tipo_Certificado', 'colunaTitulo' => 'Tipo'),
        array('colunaValor' => 'T140_Certificadora', 'colunaTitulo' => 'Certificadora'),
    ),
    'T140'
);

$contexto = new Contexto(array(
    'perfil' => array(
        'rotulos' => array('T140_Tipo_Certificado' => 'Tipo antigo'),
    ),
    'usuario' => array(
        'rotulos' => array('T140_Tipo_Certificado' => 'Tipo do certificado'),
        'ocultar' => array('T140_Certificadora'),
        'acrescentar' => array(
            array('colunaValor' => 'T140_Observacao', 'colunaTitulo' => 'Obs'),
        ),
    ),
));

$resposta = Tela::abrir($contexto, $grade, new Pedido('cad/cad007/grid/cad007grid01'));

$titulos = array();
foreach ($resposta->colunas as $coluna) {
    $titulos[$coluna['colunaValor']] = $coluna['colunaTitulo'];
}
exigir($titulos === array(
    'T140_Tipo_Certificado' => 'Tipo do certificado',
    'T140_Observacao' => 'Obs',
), 'a ultima camada renomeia, oculta e acrescenta');
exigir(
    $resposta->sql === 'SELECT T140_Tipo_Certificado, T140_Observacao FROM T140',
    'o select segue a grade depois da pilha: ' . $resposta->sql
);

$formulario = Definicao::formulario('T140', 'T140_Id', array(
    'T140_Tipo_Certificado' => array('type' => 'text', 'label' => 'Tipo', 'validacao' => 'naoVazio'),
    'T140_Link' => array('type' => 'text', 'label' => 'Link'),
    'T140_Certificadora' => array('type' => 'text', 'label' => 'Certificadora'),
));

$camadas = new Contexto(array(
    'app' => array(
        'ocultar' => array('T140_Link'),
    ),
    'global' => array(
        'ocultar' => array('T140_Tipo_Certificado'),
    ),
    'usuario' => array(
        'acrescentar' => array(
            'T140_Tipo_Certificado' => array('type' => 'text', 'label' => 'Voltou', 'validacao' => 'naoVazio'),
        ),
    ),
));

$gravado = Tela::abrir(
    $camadas,
    $formulario,
    new Pedido('cad/cad007/form/cad007form01', array(), array(
        'T140_Certificadora' => 'INMETRO',
        'T140_Tipo_Certificado' => 'ISO',
        'T140_Link' => 'nao-grava',
    ))
);

$ids = array();
$rotulos = array();
foreach ($gravado->colunas as $campo) {
    $ids[] = $campo['id'];
    $rotulos[$campo['id']] = $campo['label'];
}
exigir($ids === array('T140_Certificadora', 'T140_Tipo_Certificado'), 'ocultar sai e a camada seguinte pode devolver o campo');
exigir($rotulos['T140_Tipo_Certificado'] === 'Voltou', 'o campo devolvido fica com o rotulo da ultima camada');
exigir(strpos($gravado->sql, 'T140_Link') === false, 'campo oculto nao entra no insert');
exigir(strpos($gravado->sql, 'nao-grava') === false, 'valor de campo oculto nao entra no insert');
