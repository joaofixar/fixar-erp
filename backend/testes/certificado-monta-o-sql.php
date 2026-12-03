<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Contexto;
use Fx\Prog\Cad\Cad007\Tela as Certificado;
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

$definicao = (new Certificado())->grade(new \Fx\Framework\Contexto());
$resposta = Tela::abrir(
    new Contexto(),
    $definicao,
    new Pedido('cad/cad007/grid/cad007grid01', array(
        'T140_Tipo_Certificado' => 'ISO',
        'T140_Data_Emissao' => array('01/02/2024', '2024-12-31'),
    ))
);

$select = 'SELECT T140_Id, T140_D024_Id, T140_D001_Id, T140_Tipo_Certificado, T140_Certificadora, T140_Data_Emissao, T140_Data_Validade, ifnull(group_concat(concat(D0011.D001_Codigo_Produto,\' - \',D0011.D001_Descricao_Produto) SEPARATOR \'<br>\'),concat(D0012.D001_Codigo_Produto,\' - \',D0012.D001_Descricao_Produto)) as produto, D024_Nome_Fantasia, IF(T140_Link != "", T140_Link, T140_Nome_Arquivo) FROM T140';
$where = "WHERE T140_Tipo_Certificado LIKE '%ISO%' AND T140_Data_Emissao >= '2024-02-01' AND T140_Data_Emissao <= '2024-12-31'";
$joins = "left join D024 ON D024_Id=T140_D024_Id\n"
    . "\t\t\t\tleft join T303 ON T140_Id=T303_T140_Id\n"
    . "\t\t\t\tleft join D001 AS D0011 ON D0011.D001_Id=T303_D001_Id\n"
    . "\t\t\t\tleft join D001 AS D0012 ON D0012.D001_Id=T140_D001_Id";
$esperado = $select . "\n" . $joins . "\n" . $where . "\nGROUP BY T140_Id";

exigir($resposta->sql === $esperado, 'sql do certificado: ' . $resposta->sql);
exigir(strpos($resposta->sql, 'campoExclusao') === false, 'coluna livre fica fora do select');
exigir(strpos($resposta->sql, 'visualizarArquivo') === false, 'visualizar fica fora do select');
exigir($resposta->erros === array(), 'a grade nao devolve erro');
