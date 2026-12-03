<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Contexto;
use Fx\Framework\Html\Fragmento;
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

$grade = (new Certificado())->grade(new \Fx\Framework\Contexto());
$resposta = Tela::abrir(new Contexto(), $grade, new Pedido('cad/cad007/grid/cad007grid01', divId: 'div-grade'));
$html = Fragmento::grade($grade, $resposta, new Pedido('cad/cad007/grid/cad007grid01', divId: 'div-grade'));
exigir(strpos($html, '/fx/cad/cad007/form/') !== false, 'o clique abre a edicao');
exigir(strpos($html, '&acaoId=') !== false, 'a edicao leva o id');
exigir(strpos($html, '[1200,700]') !== false, 'a edicao abre em 1200 por 700');
exigir(strpos($html, 'buttonsBottomTop') !== false, 'incluir fica na barra');
exigir(strpos($html, '[520,280]') !== false, 'incluir abre em 520 por 280');
exigir(strpos($html, 'abrirJanela(') !== false, 'o fragmento emite abrirJanela');
exigir(strpos($html, "data('janelaIdRoot') || divIdRootAberto()") !== false, 'a janela filha herda a raiz: sem ela o close do sistema.js deixa o veu no pai');

$formulario = (new Certificado())->formulario(new \Fx\Framework\Contexto());
$pedidoForm = new Pedido('cad/cad007/form/cad007form01', array(), array(
    'T140_Tipo_Certificado' => 'ISO',
    'T140_Data_Emissao' => '01/02/2024',
), divId: 'div-pai');
$gravado = Tela::abrir(
    new Contexto(permissoes: array(186, 187)),
    $formulario,
    $pedidoForm
);
$fecho = Fragmento::formulario($gravado, $pedidoForm);
exigir(strpos($fecho, "dialog('close')") !== false, 'gravar fecha a janela');
exigir(strpos($fecho, "divRefresh('div-pai', true)") !== false, 'gravar atualiza o pai');

$comId = (new Certificado())->abas('9', new \Fx\Framework\Contexto());
$semId = (new Certificado())->abas(null, new \Fx\Framework\Contexto());
$abas = Fragmento::comandos($comId, new Pedido(''));
exigir(strpos($abas, '/cad/cad007/content/cad007ContentProdutos/') !== false, 'com id a aba de produtos entra');
exigir(strpos($abas, '/cad/cad007/form/cad007form01/') !== false, 'a aba do cadastro entra');
exigir(count($semId[0]['filhas']) === 1, 'sem id so a aba do cadastro');
