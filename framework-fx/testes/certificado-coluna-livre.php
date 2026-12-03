<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Grade\Celula;
use Fx\Prog\Cad\Cad007\Tela as Certificado;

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

$celulas = Celula::html((new Certificado())->grade(new \Fx\Framework\Contexto()), array('T140_Id' => '42'), 'div-grade');
exigir(strpos($celulas['campoExclusao'], "cad007CampoExclusao('42', 'div-grade')") !== false, 'a exclusao leva o id e o div');
exigir(strpos($celulas['abrirCertificado'], 'acaoId=42') !== false, 'abrir leva o id');
exigir(strpos($celulas['abrirCertificado'], '>Abrir</a>') !== false, 'abrir mostra o link');
