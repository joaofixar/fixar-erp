<?php

// A tela fis/tiposproduto, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fis', 'tiposproduto', permissoes: array());
exigir($status === 403, 'sem a C029 254 a tela recusa');

[$status, $lista] = pedirJson('fis', 'tiposproduto', permissoes: array(254));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D187_Codigo', 'D187_Descricao', 'D187_Codigo_Plano_Conta_Contabil'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('fis', 'tiposproduto', 'form', permissoes: array(254));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D187_Codigo', 'D187_Descricao', 'D187_Codigo_Plano_Conta_Contabil'), 'a ficha leva os campos');

// A base responde a toda consulta com uma linha: o existe:<coluna> acha o id.
[$status, , $banco] = pedirJson('fis', 'tiposproduto', 'form', post: array('D187_Codigo' => '', 'D187_Descricao' => '', 'D187_Codigo_Plano_Conta_Contabil' => ''), envio: true, permissoes: array(254), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D187 '), 'a ficha grava na D187');

// tab.php: Fiscal > Outros abre nos tipos de produto, e as outras abas abrem as telas delas.
[, $lista] = pedirJson('fis', 'tiposproduto', permissoes: array(254));
exigir(array_column($lista['abas'], 'rotulo') === array('Tipo Produto', 'Observações Fiscais', 'Ajustes') && ($lista['abas'][2]['rota'] ?? '') === '/fx/fis/ajustesfiscais/', 'as abas da fis013: ' . json_encode($lista['abas'], JSON_UNESCAPED_UNICODE));
