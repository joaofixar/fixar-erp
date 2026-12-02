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

$definicao = Definicao::grade(
    array(
        array('colunaValor' => 'campoExclusao', 'colunaTipo' => 'livre', 'callback' => 'campoExclusao'),
        array('colunaValor' => 'T140_Id', 'colunaTitulo' => 'Id', 'chavePrimaria' => true, 'colunaExibir' => false),
        array('colunaValor' => 'T140_Tipo_Certificado', 'colunaTitulo' => 'Tipo'),
    ),
    'T140',
    "left join D024 ON D024_Id=T140_D024_Id\nGROUP BY T140_Id"
);

$resposta = Tela::abrir(new Contexto(), $definicao, new Pedido('cad/cad007/grid/cad007grid01'));

$esperado = "SELECT T140_Id, T140_Tipo_Certificado FROM T140\n"
    . "left join D024 ON D024_Id=T140_D024_Id\n"
    . 'GROUP BY T140_Id';

exigir($resposta->sql === $esperado, 'sql da grade: ' . $resposta->sql);
exigir($resposta->erros === array(), 'a grade nao devolve erro');
exigir(strpos($resposta->sql, 'campoExclusao') === false, 'coluna livre fica fora do select');

$visiveis = array();
foreach ($resposta->colunas as $coluna) {
    $visiveis[] = $coluna['colunaValor'];
}
exigir(
    $visiveis === array('campoExclusao', 'T140_Tipo_Certificado'),
    'a chave oculta sai da lista e a coluna livre permanece'
);
