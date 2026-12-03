<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Banco\Mysqli as BancoMysqli;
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

$host = getenv('FX_DB_HOST') ?: '127.0.0.1';
if (!class_exists('mysqli')) {
    falhar('a extensao mysqli nao esta carregada neste PHP');
}
$mysqli = @new mysqli($host, 'fixar', 'fixar', 'fixar', 3306);
if ($mysqli->connect_errno) {
    falhar('MariaDB local indisponivel: ' . $mysqli->connect_error);
}

$definicao = (new Certificado())->grade(new \Fx\Framework\Contexto());
$pedido = new Pedido('cad/cad007/grid/cad007grid01', tamanho: 20, pagina: 1);
$mysqli->begin_transaction();
try {
    $resposta = Tela::abrir(new Contexto(banco: new BancoMysqli($mysqli)), $definicao, $pedido);
} finally {
    $mysqli->rollback();
    $mysqli->close();
}

exigir($resposta->erros === array(), 'o select foi recusado: ' . ($resposta->erros['sql'] ?? ''));
exigir(is_array($resposta->linhas), 'a leitura devolve linhas');
exigir(strpos($resposta->sql, 'LIMIT 0, 20') !== false, 'a pagina entra no limite: ' . $resposta->sql);
exigir(strpos($resposta->sqlContagem, 'SELECT COUNT(*) FROM (SELECT 1 FROM ') === 0, 'a contagem nao repete as colunas');
exigir(strpos($resposta->sqlContagem, 'GROUP BY T140_Id') !== false, 'a contagem conserva o agrupamento');
exigir($resposta->total !== null && $resposta->total >= 0, 'o total e um numero');
