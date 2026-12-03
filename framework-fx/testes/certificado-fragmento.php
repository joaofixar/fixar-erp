<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Contexto;
use Fx\Framework\Grade\Sql;
use Fx\Framework\Html\Fragmento;
use Fx\Prog\Cad\Cad007\Tela as Certificado;
use Fx\Framework\Pedido;
use Fx\Framework\Resposta;
use Fx\Framework\Rota\Tela as Rota;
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
$resposta = new Resposta(
    '',
    Sql::visiveis($definicao->colunas),
    array(),
    comandos: $definicao->comandos,
    linhas: array(array(
        'T140_Id' => '7',
        'T140_Tipo_Certificado' => 'ISO',
        'T140_Certificadora' => 'ACME',
        'T140_Data_Emissao' => '2024-02-01',
    )),
);
$html = Fragmento::grade($definicao, $resposta, new Pedido('/fx/cad/cad007/'));
exigir(strpos($html, 'class="divToScroll"') !== false, 'a grade fica em divToScroll');
exigir(strpos($html, 'class="gridFiltro') !== false, 'o filtro usa gridFiltro');
exigir(strpos($html, 'limparFiltro') !== false, 'o filtro tem limpar');
exigir(strpos($html, 'class="buttonsBottomTop frameworkBotoes"') !== false, 'incluir fica em buttonsBottomTop');
exigir(strpos($html, 'id="T140_Id-7"') !== false, 'a linha leva o id');
exigir(strpos($html, 'ACME') !== false, 'a linha ficticia aparece');
exigir(strpos($html, '01/02/2024') !== false, 'a data da linha aparece em dia/mes/ano');
exigir(strpos($html, 'cad007CampoExclusao(') !== false, 'a coluna livre usa o callback');
exigir(strpos($html, 'LIMIT') === false, 'o html da linha nao traz o sql');

$vazio = Fragmento::grade(
    $definicao,
    new Resposta('', Sql::visiveis($definicao->colunas), array(), comandos: $definicao->comandos),
    new Pedido('/fx/cad/cad007/')
);
exigir(strpos($vazio, '<tbody></tbody>') !== false, 'sem linha o corpo da tabela fica vazio');

$filtro = Rota::filtro(
    'T140_Certificadora=ACME&T140_Data_Emissao[0]=01/02/2024&T140_Data_Emissao[1]=31/12/2024&D0011.D001_Descricao_Produto=parafuso&caminho=',
    $definicao->filtros
);
$consulta = Tela::abrir(
    new Contexto(),
    $definicao,
    new Pedido('cad/cad007/grid/cad007grid01', $filtro, tamanho: 20)
);
exigir(strpos($consulta->sql, "T140_Certificadora LIKE ") !== false, 'o texto do filtro entra no where');
exigir(strpos($consulta->sql, "T140_Data_Emissao >= '2024-02-01'") !== false, 'a data inicial entra no where');
exigir(strpos($consulta->sql, "T140_Data_Emissao <= '2024-12-31'") !== false, 'a data final entra no where');
exigir(strpos($consulta->sql, "D0011.D001_Descricao_Produto LIKE ") !== false, 'o campo com ponto entra no where');
$posicaoWhere = strpos($consulta->sql, 'WHERE');
$posicaoGrupo = strpos($consulta->sql, 'GROUP BY');
exigir($posicaoWhere !== false && $posicaoGrupo !== false && $posicaoWhere < $posicaoGrupo, 'o filtro entra antes do agrupamento');
