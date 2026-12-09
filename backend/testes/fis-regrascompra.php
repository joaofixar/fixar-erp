<?php

// A tela fis/regrascompra (prog/fis/fis001, fis001GridRegrasCompras e fis001form02Compras; ticket 43):
// a lista com os rótulos do legado e a ficha da D145.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fis', 'regrascompra', permissoes: array());
exigir($status === 403, 'sem a C029 41 a tela recusa');

[$status, $lista, $banco] = pedirJson('fis', 'regrascompra', permissoes: array(41));
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'CFOP Id', 'CFOP', 'Descrição', 'Regras', 'Pessoa', 'Reg. Tributário', 'Tipo Contribuinte', 'Dentro/Fora Estado', 'Estados Específicos', 'Origem produto', 'UF tem ST?', 'NCM tem ST?', 'Tipo Produto', 'Inativar', 'Destino'), 'a lista: ' . json_encode(array_column($lista['colunas'], 'rotulo'), JSON_UNESCAPED_UNICODE));
exigir(str_contains($banco->ultima('AS fx_destino'), "WHEN '2' THEN '2 - REVENDA'"), 'o destino sai com o rótulo da ficha');
[, , $banco] = pedirJson('fis', 'regrascompra', query: 'D145_Pessoa_Fisica_Juridica=PF', permissoes: array(41));
exigir(str_contains($banco->ultima('FROM D145'), "'PF'"), 'o filtro de pessoa usa o valor que a ficha grava');

[$status, $ficha] = pedirJson('fis', 'regrascompra', 'form', permissoes: array(41));
$campos = array_column($ficha['campos'], null, 'id');
exigir($status === 200 && count($campos[ 'D145_Flag_Destino_Produto']['opcoes'] ?? array()) === 28, 'o destino leva as 27 opções e a vazia: ' . count($campos['D145_Flag_Destino_Produto']['opcoes'] ?? array()));

// O legado não confere as UFs na compra (a FIS001::verificaCampoEstados lê o campo da D137).
[$status, $resposta, $banco] = pedirJson('fis', 'regrascompra', 'form', post: array('D145_D006_Id' => '5', 'D145_Flag_Cabecalho_Item' => 'I', 'D145_Flag_Inativar' => 'N', 'D145_Flag_Preferencial_Sobre_D024_D006_Id' => 'N', 'D145_Estados_Especificos' => 'XX'), envio: true, permissoes: array(41), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D145 '), 'a ficha grava na D145: ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));
