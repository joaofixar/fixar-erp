<?php

// A tela fis/cfop (prog/fis/fis001, ticket 43): a lista nas abas por tipo, a ficha nas seções do
// legado com os campos que dependem da CST, e as regras da D006.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('fis', 'cfop', permissoes: array());
exigir($status === 403, 'sem a C029 41 a tela recusa');

// A lista: o resumo, e as abas do tab.php:16-26 pelo tipo.
[$status, $lista, $banco] = pedirJson('fis', 'cfop', permissoes: array(41));
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'CFOP', 'Descrição', 'Descrição comercial', 'Estoque', 'MMF', 'Custo', 'Financeiro', 'ST', 'Conta', 'Centro custo'), 'a lista leva o resumo: ' . json_encode(array_column($lista['colunas'], 'rotulo'), JSON_UNESCAPED_UNICODE));
exigir(array_column($lista['abas'], 'rotulo') === array('Vendas', 'Compras', 'Transferências', 'Outras saídas', 'Outras entradas', 'Devolução compras', 'Devolução vendas', 'Geral', 'Inativas', 'Regras venda', 'Regras compra'), 'as abas por tipo e as das regras');
exigir(str_contains($banco->ultima('FROM D006'), "D006_Flag_Venda_Compra_Outros = 'V' AND IFNULL(D006_Flag_Inativo, 'N') != 'S'"), 'a principal são as vendas ativas');
[, , $banco] = pedirJson('fis', 'cfop', 'lista/devolucaovendas', permissoes: array(41));
exigir(str_contains($banco->ultima('FROM D006'), "D006_Flag_Venda_Compra_Outros = 'DV'"), 'a aba Devolução vendas filtra DV');
[, , $banco] = pedirJson('fis', 'cfop', 'lista/inativas', permissoes: array(41));
exigir(str_contains($banco->ultima('FROM D006'), "D006_Flag_Inativo = 'S'"), 'a aba Inativas só lê as inativas');

// grid_cfop.php:8: com a descrição padrão na C031, a descrição comercial sai da lista.
[, $lista] = pedirJson('fis', 'cfop', permissoes: array(41), hardness: array('C031' => array('descricaoCFOPExibida' => 'P')));
exigir(!in_array('Descrição comercial', array_column($lista['colunas'], 'rotulo'), true), 'sem a descrição comercial');

// A ficha: as seções do legado, sem a Reforma, e os campos que dependem da CST e do Gera contas.
[$status, $ficha] = pedirJson('fis', 'cfop', 'form', permissoes: array(41));
$campos = array_column($ficha['campos'], null, 'id');
exigir($status === 200 && array_column($ficha['secoes'], 'rotulo') === array('Geral', 'Estoque', 'Financeiro', 'Retorno', 'ICMS', 'IPI', 'PIS', 'Cofins', 'Outros', 'GNRE'), 'as seções: ' . json_encode(array_column($ficha['secoes'], 'rotulo'), JSON_UNESCAPED_UNICODE));
exigir(!isset($campos['D006_Situacao_Tributaria_CBS_IBS']) && !isset($campos['formId']), 'sem a Reforma e sem o formId');
exigir(($campos['D006_Aliquota_ICMS']['quando'] ?? null) === array('campo' => 'D006_D059_Id', 'valores' => array('1', '2', '12', '3', '8', '10', '11', '14', '24')), 'o % ICMS aparece nas CSTs do legado (form.php:1036)');
exigir(($campos['D006_D073_Id']['quando']['valores'] ?? null) === array('P') && ($campos['D006_D014_Id']['quando']['valores'] ?? null) === array('P', 'R'), 'conta e centro de custos pelo Gera contas');
exigir(!isset($campos['D006_D059_Id']['obrigatorio']), 'a CST não é obrigatória (D006.php:74 substitui a :71)');

// form.php:999-1027: o regime da empresa tira campos do ICMS.
$normal = (new BancoFalso())->quando('FROM C004', array(array('C004_Codigo_Regime_Tributario' => '3')));
[, $ficha] = pedirJson('fis', 'cfop', 'form', permissoes: array(41), banco: $normal);
$campos = array_column($ficha['campos'], null, 'id');
exigir(!isset($campos['D006_Flag_Isento_ICMS_Credito']) && isset($campos['D006_Motivo_Desoneracao_ICMS']), 'no regime normal sai o crédito do Simples');

// A gravação: os obrigatórios do legado, a conta e o centro de custos pelo Gera contas, e o tipo.
$envio = array(
    'D006_Codigo_CFOP' => '5102', 'D006_Descricao' => 'VENDA', 'D006_Flag_Entrada_Saida' => 'S', 'D006_Flag_Estado' => 'D',
    'D006_Flag_Devolucao' => 'N', 'D006_Flag_Venda_Compra_Outros' => 'V', 'D006_Flag_Departamento' => 'COMERCIAL',
    'D006_Flag_Inativo' => 'N', 'D006_Flag_Estoque' => 'D', 'D006_Flag_MMF' => 'S', 'D006_Flag_Atualiza_Custo' => 'N',
    'D006_Flag_Gera_Contas' => 'P', 'D006_Flag_Retorno' => 'N', 'D006_Flag_Isento_ICMS' => 'N', 'D006_Flag_Somar_IPI_Base_ICMS' => 'N',
    'D006_Flag_Deb_Crd_ICMS' => 'N', 'D006_Flag_Isento_IPI' => 'S', 'D006_Flag_Somar_Despesas_Base_IPI' => 'N', 'D006_Flag_Credita_IPI' => 'N',
    'D006_Flag_Isento_PIS' => 'N', 'D006_Flag_Forma_Calculo_PIS' => 'V', 'D006_Situacao_Tributaria_PIS' => '01',
    'D006_Flag_Isento_COFINS' => 'N', 'D006_Flag_Forma_Calculo_COFINS' => 'V', 'D006_Situacao_Tributaria_COFINS' => '01',
);
[, $resposta, $banco] = pedirJson('fis', 'cfop', 'form', post: $envio, envio: true, permissoes: array(41), banco: new BancoFalso(array(array('existe' => '1'))));
exigir(($resposta['erros']['D006_D014_Id'] ?? '') === 'Preencha o campo.' && ($resposta['erros']['D006_D073_Id'] ?? '') === 'Preencha o campo.' && $banco->passos === array(), 'a pagar pede conta e centro de custos (D006.php:109-120): ' . json_encode($resposta));
[$status, $resposta, $banco] = pedirJson('fis', 'cfop', 'form', post: array('D006_Flag_Gera_Contas' => 'N') + $envio, envio: true, permissoes: array(41), banco: new BancoFalso(array(array('existe' => '1'))));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D006 ') && str_contains($banco->passos[1] ?? '', "SET D006_Tipo_CFOP = CASE D006_Flag_Venda_Compra_Outros WHEN 'V' THEN 'VENDA'"), 'grava e acerta o tipo (D006.php:128): ' . json_encode(array($resposta, $banco->passos), JSON_UNESCAPED_UNICODE));

// A CFOP em uso não sai: a exclusão do framework confere as colunas _D006_Id.
$emUso = (new BancoFalso())
    ->quando('FROM D006 WHERE D006_Id', array(array('D006_Id' => '7', 'D006_Codigo_CFOP' => '5102')))
    ->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => 'D137', 'COLUMN_NAME' => 'D137_D006_Id', 'TABLE_COMMENT' => 'Regras CFOP venda')))
    ->quando('FROM D137 WHERE D137_D006_Id', array(array('1' => '1')));
[, $exclusao, $banco] = pedirJson('fis', 'cfop', 'comando/excluir', post: array('chave' => '7', 'confirmado' => 'S'), envio: true, permissoes: array(41), banco: $emUso);
exigir(($exclusao['ok'] ?? null) === false && str_contains((string) ($exclusao['geral'] ?? ''), 'D137') && $banco->passos === array(), 'a CFOP usada numa regra não é excluída: ' . json_encode($exclusao, JSON_UNESCAPED_UNICODE));
