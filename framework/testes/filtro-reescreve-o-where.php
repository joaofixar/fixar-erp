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
        array('colunaValor' => 'T140_Id', 'colunaTitulo' => 'Id', 'chavePrimaria' => true),
        array('colunaValor' => 'T140_Tipo_Certificado', 'colunaTitulo' => 'Tipo'),
        array('colunaValor' => 'T140_Data_Emissao', 'colunaTitulo' => 'Emissão'),
    ),
    'T140',
    'GROUP BY T140_Id',
    array(
        'T140_Tipo_Certificado' => array('titulo' => 'Tipo', 'tipo' => 'texto'),
        'T140_Id' => array('titulo' => 'Id', 'tipo' => 'numero'),
        'T140_Data_Emissao' => array('titulo' => 'Emissão', 'tipo' => 'data'),
        'T140_Certificadora' => array('titulo' => 'Certificadora', 'tipo' => 'texto'),
    )
);

$resposta = Tela::abrir(
    new Contexto(),
    $definicao,
    new Pedido('cad/cad007/grid/cad007grid01', array(
        'T140_Tipo_Certificado' => "O'Hara%",
        'T140_Id' => '15',
        'T140_Data_Emissao' => array('01/02/2024', '2024-12-31'),
        'T140_Certificadora' => '   ',
        'D024_Nome_Fantasia' => "invasao' OR 1=1",
    ))
);

$esperado = "SELECT T140_Id, T140_Tipo_Certificado, T140_Data_Emissao FROM T140\n"
    // "O'Hara%" começa com O'Hara (ADR 0059); o fim do intervalo vai até o fim do dia.
    . "WHERE T140_Tipo_Certificado LIKE 'O\\'Hara%' AND T140_Id = 15 AND T140_Data_Emissao >= '2024-02-01' AND T140_Data_Emissao < '2025-01-01'\n"
    . 'GROUP BY T140_Id';

exigir($resposta->sql === $esperado, 'where do filtro: ' . $resposta->sql);
exigir(strpos($resposta->sql, 'D024_Nome_Fantasia') === false, 'campo fora da definicao nao entra no where');
exigir(strpos($resposta->sql, 'invasao') === false, 'valor de campo rejeitado nao entra no where');

$injecao = Tela::abrir(
    new Contexto(),
    $definicao,
    new Pedido('cad/cad007/grid/cad007grid01', array(
        'T140_Id' => '1 OR 1=1',
        'T140_Tipo_Certificado' => '',
    ))
);
exigir(strpos($injecao->sql, 'OR') === false, 'numero que nao e numero nao vira clausula: ' . $injecao->sql);
exigir(strpos($injecao->sql, 'WHERE') === false, 'filtro vazio nao abre where');
