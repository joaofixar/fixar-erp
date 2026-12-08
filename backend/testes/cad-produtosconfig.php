<?php

// A tela cad/produtosconfig, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'produtosconfig', permissoes: array());
exigir($status === 403, 'sem a C029 63 a tela recusa');

[$status, $lista] = pedirJson('cad', 'produtosconfig', permissoes: array(63));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('C008_Id', 'C008_Tipo'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'produtosconfig', 'form', permissoes: array(63));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('C008_Tipo'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('cad', 'produtosconfig', 'form', post: array('C008_Tipo' => ''), envio: true, permissoes: array(63), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO C008 '), 'a ficha grava na C008');

// Ticket 41: Departamentos é a lista própria; as outras seis abas abrem a tela de cada cadastro.
[, $lista] = pedirJson('cad', 'produtosconfig', permissoes: array(63));
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Departamentos', 'Setores', 'Grupos', 'Sub-Grupos', 'Aplicações', 'Unidades', 'Marcas', 'Locações'), 'as abas da configuração: ' . json_encode($lista['abas'] ?? null));
exigir(array_column($lista['abas'], 'rota') === array('/fx/cad/setores/', '/fx/cad/gruposproduto/', '/fx/cad/subgrupos/', '/fx/cad/aplicacoes/', '/fx/cad/unidades/', '/fx/cad/marcas/', '/fx/cad/locacoes/'), 'cada aba leva a rota da sua tela');

// O departamento em uso não sai: a exclusão do framework confere as colunas _C008_Id.
$emUso = (new BancoFalso())
    ->quando('FROM C008 WHERE C008_Id', array(array('C008_Id' => '3', 'C008_Tipo' => 'PECAS')))
    ->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => 'D082', 'COLUMN_NAME' => 'D082_C008_Id', 'TABLE_COMMENT' => 'Marcas')))
    ->quando('FROM D082 WHERE D082_C008_Id', array(array('1' => '1')));
[$status, $exclusao, $banco] = pedirJson('cad', 'produtosconfig', 'comando/excluir', post: array('chave' => '3', 'confirmado' => 'S'), envio: true, permissoes: array(63), banco: $emUso);
exigir(($exclusao['ok'] ?? null) === false && str_contains((string) ($exclusao['geral'] ?? ''), 'D082') && $banco->passos === array(), 'o departamento usado numa marca não é excluído: ' . json_encode($exclusao));
