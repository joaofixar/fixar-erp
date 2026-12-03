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

$definicao = Definicao::formulario('T140', 'T140_Id', array(
    'T140_Tipo_Certificado' => array('type' => 'text', 'label' => 'Tipo', 'validacao' => 'naoVazio'),
    'T140_Data_Emissao' => array('type' => 'data', 'label' => 'Emissão', 'validacao' => 'data'),
    'T140_Nome_Arquivo' => array('type' => 'hidden', 'uppercase' => false),
));

$recusa = Tela::abrir(
    new Contexto(),
    $definicao,
    new Pedido('cad/cad007/form/cad007form01', array(), array(
        'T140_Tipo_Certificado' => '   ',
        'T140_Data_Emissao' => '32/01/2024',
    ))
);
exigir($recusa->sql === '', 'com erro nao ha insert nem update');
exigir($recusa->erros['T140_Tipo_Certificado'] === 'Preencha o campo.', 'vazio recusa o texto');
exigir($recusa->erros['T140_Data_Emissao'] === 'Informe uma data válida.', 'data impossivel recusa o campo');

$enviados = array(
    'T140_Tipo_Certificado' => "O'Hara",
    'T140_Data_Emissao' => '01/02/2024',
    'T140_Nome_Arquivo' => 'cert.pdf',
    'T140_Invasao' => 'fora',
);

$inclusao = Tela::abrir(
    new Contexto(),
    $definicao,
    new Pedido('cad/cad007/form/cad007form01', array(), $enviados)
);
$insert = <<<'SQL'
INSERT INTO T140 (T140_Tipo_Certificado, T140_Data_Emissao, T140_Nome_Arquivo) VALUES ('O\'HARA', '2024-02-01', 'cert.pdf')
SQL;
exigir($inclusao->erros === array(), 'formulario valido nao tem erro');
exigir($inclusao->sql === $insert, 'insert so com os campos da definicao: ' . $inclusao->sql);
exigir(strpos($inclusao->sql, 'T140_Invasao') === false, 'campo enviado fora da definicao nao grava');

$alteracao = Tela::abrir(
    new Contexto(),
    $definicao,
    new Pedido('cad/cad007/form/cad007form01', array(), $enviados, '9')
);
$update = <<<'SQL'
UPDATE T140 SET T140_Tipo_Certificado = 'O\'HARA', T140_Data_Emissao = '2024-02-01', T140_Nome_Arquivo = 'cert.pdf' WHERE T140_Id = '9'
SQL;
exigir($alteracao->sql === $update, 'update usa a chave do registro: ' . $alteracao->sql);
