<?php

// A tela cad/financeiroconfig (Configuração > Financeiro, fin001TabConfiguracoesFinanceiro) responde
// em JSON: a lista própria é a dos Portadores a Receber (D027, legado cad022), com os rótulos dos
// callbacks, a ficha em três seções, a forma de pagamento obrigatória
// (src/hardness3/configuracoes/D027.php) e as abas de Portadores a Pagar e Banco.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'financeiroconfig', permissoes: array());
exigir($status === 403, 'sem a C029 62 a tela recusa');

[$status, $lista, $banco] = pedirJson('cad', 'financeiroconfig', permissoes: array(62));
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'Portador', 'Banco', 'Tipo', 'Emissão de boleto', 'PDV', 'Gaveta', 'Valor Mínimo Parcela', '% Acrescimo IPV', 'Observação', 'Forma Pagamento', 'Cnpj Insti. Pagamento', 'Cnpj Inter. Transacao'), 'a lista leva as colunas: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir(str_contains($banco->ultima('CASE D027_Flag_Tipo'), "WHEN '3' THEN 'PROMISSÓRIA'") && str_contains($banco->ultima('CASE D027_Tipo_Forma_Pagamento_NFCE'), "WHEN '17' THEN 'PIX'"), 'tipo e forma de pagamento saem pelo nome, como os callbacks do legado');
exigir(array_column($lista['filtros'] ?? array(), 'rotulo') === array('Portador', 'Observação', 'Banco'), 'os filtros do legado');
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Portadores a Receber'), 'sem as C029 60 e 168 as outras abas somem, como no tab.php: ' . json_encode($lista['abas'] ?? null));

[, $lista] = pedirJson('cad', 'financeiroconfig', permissoes: array(62, 60, 168));
exigir(array_column($lista['abas'] ?? array(), 'rotulo') === array('Portadores a Receber', 'Portadores a Pagar', 'Banco'), 'as abas da configuração: ' . json_encode($lista['abas'] ?? null));
exigir(array_column($lista['abas'], 'rota') === array('/fx/cad/portadorespagar/', '/fx/cad/instituicoes/'), 'cada aba leva a rota da sua tela');

[$status, $ficha] = pedirJson('cad', 'financeiroconfig', 'form', permissoes: array(62));
exigir($status === 200 && array_column($ficha['secoes'] ?? array(), 'rotulo') === array('Portador a Receber', 'PDV', 'Ecommerce'), 'a ficha tem as três abas do legado como seções: ' . json_encode(array_column($ficha['secoes'] ?? array(), 'rotulo')));
exigir(!in_array('formId', array_column($ficha['campos'], 'id'), true) && in_array('D027_Parcelas_Ecommerce', array_column($ficha['campos'], 'id'), true), 'a ficha leva os campos, sem o formId do legado');

[, $recusa, $banco] = pedirJson('cad', 'financeiroconfig', 'form', post: array('D027_Portador' => 'PIX', 'D027_Tipo_Forma_Pagamento_NFCE' => ''), envio: true, permissoes: array(62));
exigir(($recusa['ok'] ?? null) === false && array_key_exists('D027_Tipo_Forma_Pagamento_NFCE', $recusa['erros'] ?? array()) && $banco->passos === array(), 'sem forma de pagamento não grava: ' . json_encode($recusa));

[$status, , $banco] = pedirJson('cad', 'financeiroconfig', 'form', post: array('D027_Portador' => 'PIX', 'D027_Tipo_Forma_Pagamento_NFCE' => '17'), envio: true, permissoes: array(62));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D027 '), 'a ficha grava na D027: ' . json_encode($banco->passos));

[$status, $exclusao] = pedirJson('cad', 'financeiroconfig', 'comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: array(62));
exigir($status === 200 && ($exclusao['ok'] ?? null) === false, 'a tela exclui: ' . json_encode($exclusao));
