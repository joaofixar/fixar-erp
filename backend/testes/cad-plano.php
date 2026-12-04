<?php

// A tela cad/plano, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'plano', permissoes: array());
exigir($status === 403, 'sem a C029 12 a tela recusa');

[$status, $lista] = pedirJson('cad', 'plano', permissoes: array(12));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D014_Id', 'D014_Flag_Ativo', 'D014_Grupo_DRE', 'D032_Descricao', 'IF(D154_Id>0,CONCAT(D154_Descricao," - ",D014_SubConta),D014_SubConta)', 'D014_Dia_Vencimento', 'D014_Flag_Tipo', 'D014_Flag_Verificar_Saldo', 'D014_Flag_Registrar_Conta', 'D014_Flag_Pagamento_Unico', 'D031_Portador', 'D024_Nome_Empresa'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'plano', 'form', permissoes: array(12));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D014_D032_Id', 'D014_D154_Id', 'D014_SubConta', 'D014_Flag_Tipo', 'D014_Grupo_DRE', 'D014_Dia_Vencimento', 'D014_Dia_Semana_Vencimento', 'D014_Flag_Ativo', 'D014_Flag_Verificar_Saldo', 'D014_Flag_Registrar_Conta', 'D014_D031_Id', 'D014_D073_Id', 'D014_Flag_Pagamento_Unico', 'D014_Codigo_Natureza_Conta_Corrente', 'D014_Codigo_Indicador_Conta_Corrente', 'D014_Observacao', 'D014_Codigo_Plano_Conta_Fiscal', 'D014_Mascara_Plano_Conta_Fiscal'), 'a ficha leva os campos');

[$status, , $banco] = pedirJson('cad', 'plano', 'form', post: array('D014_D032_Id' => '', 'D014_D154_Id' => '', 'D014_SubConta' => '', 'D014_Flag_Tipo' => '', 'D014_Grupo_DRE' => '', 'D014_Dia_Vencimento' => '', 'D014_Dia_Semana_Vencimento' => '', 'D014_Flag_Ativo' => '', 'D014_Flag_Verificar_Saldo' => '', 'D014_Flag_Registrar_Conta' => '', 'D014_D031_Id' => '', 'D014_D073_Id' => '', 'D014_Flag_Pagamento_Unico' => '', 'D014_Codigo_Natureza_Conta_Corrente' => '', 'D014_Codigo_Indicador_Conta_Corrente' => '', 'D014_Observacao' => '', 'D014_Codigo_Plano_Conta_Fiscal' => '', 'D014_Mascara_Plano_Conta_Fiscal' => ''), envio: true, permissoes: array(12));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D014 '), 'a ficha grava na D014');
