<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Arquivo;
use Fx\Prog\Cad\Cad007\Tela as Certificado;
use Fx\Framework\Pedido;
use Fx\Prog\Cad\Cad007\Regras as Regra;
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

$definicao = (new Certificado())->formulario(new \Fx\Framework\Contexto());
exigir($definicao->campos['T140_Data_Emissao']['validacao'] === 'data', 'a data de emissao vem de camposTipo');
exigir($definicao->campos['T140_Data_Validade']['validacao'] === 'data', 'a data de validade vem de camposTipo');

$campos = array(
    'T140_D024_Id' => '15',
    'T140_Tipo_Certificado' => 'ISO',
    'T140_Data_Emissao' => '32/01/2024',
    'uploadArquivo' => 'cert.pdf',
);
$recusaData = Tela::abrir(
    new Contexto(permissoes: array(186, 187)),
    $definicao,
    new Pedido('cad/cad007/form/cad007form01', array(), $campos)
);
exigir($recusaData->sql === '', 'data invalida nao grava');
exigir($recusaData->erros['T140_Data_Emissao'] === 'Informe uma data válida.', 'a data impossivel e recusada');

$campos['T140_Data_Emissao'] = '01/02/2024';
$semPermissao = Tela::abrir(
    new Contexto(),
    $definicao,
    new Pedido('cad/cad007/form/cad007form01', array(), $campos)
);
exigir($semPermissao->sql === '', 'sem permissao nao grava');
exigir($semPermissao->erros['_permissao'] === Regra::MENSAGEM, 'a trava explica a recusa');

$grava = Tela::abrir(
    new Contexto(permissoes: array(186)),
    $definicao,
    new Pedido('cad/cad007/form/cad007form01', array(), $campos)
);
exigir(strpos($grava->sql, 'T140_D024_Id') !== false, 'pesquisa grava o id: ' . $grava->sql);
exigir(strpos($grava->sql, '15') !== false, 'o id da pesquisa entra no insert');
exigir(strpos($grava->sql, 'uploadArquivo') === false, 'arquivo fica fora do insert');
exigir(strpos($grava->sql, 'cert.pdf') === false, 'o nome do arquivo rejeitado nao entra no insert');

$select = Definicao::formulario('T140', 'T140_Id', array(
    'T140_Flag' => array('type' => 'select', 'label' => 'Flag'),
));
$escolha = Tela::abrir(
    new Contexto(),
    $select,
    new Pedido('cad/cad007/form/cad007form01', array(), array('T140_Flag' => 'S'))
);
exigir($escolha->sql === "INSERT INTO T140 (T140_Flag) VALUES ('S')", 'select grava o valor: ' . $escolha->sql);

$origem = tempnam(sys_get_temp_dir(), 'fxc');
$destino = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-certificado-' . uniqid() . '.bin';
file_put_contents($origem, 'pdf');
exigir(Arquivo::guardar($origem, $destino), 'o arquivo temporario e copiado');
exigir(file_get_contents($destino) === 'pdf', 'a copia conserva o conteudo');
unlink($origem);
unlink($destino);
