<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Csv;
use Fx\Prog\Cad\Cad007\Tela as Certificado;
use Fx\Framework\Pedido;
use Fx\Framework\Pilha;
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

$vazio = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-pilha-vazia-' . uniqid();
mkdir($vazio);
$base = (new Certificado())->grade(new \Fx\Framework\Contexto());
$semCamada = Tela::abrir(new Contexto(), $base, new Pedido('cad/cad007/grid/cad007grid01'));
$comDiretorioVazio = Tela::abrir(new Contexto(Pilha::doDiretorio($vazio)), $base, new Pedido('cad/cad007/grid/cad007grid01'));
exigir($semCamada->sql === $comDiretorioVazio->sql, 'o certificado sem camada permanece a base');
rmdir($vazio);

$diretorio = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-pilha-' . uniqid();
mkdir($diretorio);
file_put_contents($diretorio . '/app.php', <<<'PHP'
<?php
return array('ocultar' => array('T140_Tipo_Certificado'));
PHP);
mkdir($diretorio . '/usuario');
file_put_contents($diretorio . '/usuario/7.php', <<<'PHP'
<?php
return array(
    'rotulos' => array('T140_Certificadora' => 'Quem certificou'),
    'acrescentar' => array(
        array('colunaValor' => 'T140_Tipo_Certificado', 'colunaTitulo' => 'Tipo final'),
    ),
);
PHP);

$camadas = Pilha::doDiretorio($diretorio, 0, 7);
exigir(!isset(Pilha::doDiretorio($diretorio, 0, 8)['usuario']), 'a camada do usuario 7 nao vale para o 8');
exigir(!isset(Pilha::doDiretorio($diretorio)['usuario']), 'sem usuario nao ha camada de usuario');
$definicao = Definicao::grade(
    array(
        array('colunaValor' => 'T140_Tipo_Certificado', 'colunaTitulo' => 'Tipo'),
        array('colunaValor' => 'T140_Certificadora', 'colunaTitulo' => 'Certificadora'),
    ),
    'T140'
);
$resposta = Tela::abrir(new Contexto($camadas), $definicao, new Pedido('cad/cad007/grid/cad007grid01'));
$titulos = array();
foreach ($resposta->colunas as $coluna) {
    $titulos[$coluna['colunaValor']] = $coluna['colunaTitulo'];
}
exigir($titulos['T140_Tipo_Certificado'] === 'Tipo final', 'a ultima camada devolve a coluna');
exigir($titulos['T140_Certificadora'] === 'Quem certificou', 'o rotulo do usuario vence');
exigir(!isset($camadas['global']) && !isset($camadas['perfil']), 'camada ausente nao entra');

unlink($diretorio . '/app.php');
unlink($diretorio . '/usuario/7.php');
rmdir($diretorio . '/usuario');
rmdir($diretorio);

$colunas = array(
    array('colunaValor' => 'T140_Tipo_Certificado', 'colunaTitulo' => 'Tipo'),
);
$csv = Csv::montar($colunas, array(array('T140_Tipo_Certificado' => 'dizer "ok"')));
exigir($csv === "Tipo\n\"dizer \"\"ok\"\"\"", 'csv escapa aspas: ' . $csv);

$exportado = Tela::abrir(
    new Contexto(),
    (new Certificado())->grade(new \Fx\Framework\Contexto()),
    new Pedido('cad/cad007/grid/cad007grid01', tamanho: 20, exportar: true)
);
exigir(strpos($exportado->sql, 'LIMIT') === false, 'csv usa o sql sem limite');
exigir(strpos($exportado->csv, 'Tipo') === 0 || strpos($exportado->csv, 'Tipo') !== false, 'o cabecalho traz o titulo visivel');
