<?php

// A tela cad/bancos, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'bancos', permissoes: array());
exigir($status === 403, 'sem a C029 8 a tela recusa');

[$status, $lista] = pedirJson('cad', 'bancos', permissoes: array(8));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D007_Id', 'D007_Nome_Banco', 'C004_Nome_Abreviado', 'D007_CNPJ', 'D007_Nome_Contato', 'D007_Observacao', 'D007_Valor_Maximo_Boleto_Sem_Registro'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'bancos', 'form', permissoes: array(8));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D007_Nome_Banco', 'D007_Numero_Agencia', 'D007_Digito_Verificador_Agencia', 'D007_Numero_Conta', 'D007_Digito_Verificador_Conta', 'D007_CNPJ', 'D007_Nome_Contato', 'D007_DDD_Telefone', 'D007_Telefone', 'D007_Flag_Ativo', 'D007_Flag_Fluxo_Caixa', 'D007_Observacao', 'D007_Flag_Emite_Cupom', 'D007_Posto_Cooperativa', 'D007_Nome_Conta', 'D007_Codigo_Cedente', 'D007_Numero_Range', 'D007_Flag_Layout', 'D007_Flag_Tipo_Registro', 'D007_Numero_Convenio', 'D007_Tipo_Carteira_Banco_Brasil', 'D007_Numero_Contrato', 'D007_Codigo_Baixa', 'D007_Nosso_Numero', 'D007_Aceite', 'D007_Especie', 'D007_Especie_Documento', 'D007_Uso_Banco', 'D007_Percentual_Juros_Dia', 'D007_Percentual_Multa', 'D007_Instrucoes_Boleto', 'D007_C004_Id', 'D007_Instrucao_Protesto_1', 'D007_Instrucao_Protesto_2', 'D007_Instrucao_Cobranca_2', 'D007_Instrucoes_Protesto', 'D007_Flag_Tipo_Multa', 'D007_Variacao_Carteira', 'D007_Tipo_Cobranca', 'D007_Numero_Sequencial_Remessa', 'D007_Codigo_Cooperativa', 'D007_Digito_Verificador_Cooperativa', 'D007_Codigo_Cliente', 'D007_Digito_Verificador_Cliente', 'D007_Baixar_Automatico_Valor_Excedido_Retorno', 'D007_Valor_Maximo_Boleto_Sem_Registro', 'D007_Modelo_Layout_Boleto', 'D007_Layout_Cobranca', 'D007_Nome_Cooperativa'), 'a ficha leva os campos');

[$status, , $banco] = pedirJson('cad', 'bancos', 'form', post: array('D007_Nome_Banco' => '', 'D007_Numero_Agencia' => '', 'D007_Digito_Verificador_Agencia' => '', 'D007_Numero_Conta' => '', 'D007_Digito_Verificador_Conta' => '', 'D007_CNPJ' => '11.222.333/0001-81', 'D007_Nome_Contato' => '', 'D007_DDD_Telefone' => '', 'D007_Telefone' => '', 'D007_Flag_Ativo' => '', 'D007_Flag_Fluxo_Caixa' => '', 'D007_Observacao' => '', 'D007_Flag_Emite_Cupom' => '', 'D007_Posto_Cooperativa' => '', 'D007_Nome_Conta' => '', 'D007_Codigo_Cedente' => '', 'D007_Numero_Range' => '', 'D007_Flag_Layout' => '', 'D007_Flag_Tipo_Registro' => '', 'D007_Numero_Convenio' => '', 'D007_Tipo_Carteira_Banco_Brasil' => '', 'D007_Numero_Contrato' => '', 'D007_Codigo_Baixa' => '', 'D007_Nosso_Numero' => '', 'D007_Aceite' => '', 'D007_Especie' => '', 'D007_Especie_Documento' => '', 'D007_Uso_Banco' => '', 'D007_Percentual_Juros_Dia' => '', 'D007_Percentual_Multa' => '', 'D007_Instrucoes_Boleto' => '', 'D007_C004_Id' => '', 'D007_Instrucao_Protesto_1' => '', 'D007_Instrucao_Protesto_2' => '', 'D007_Instrucao_Cobranca_2' => '', 'D007_Instrucoes_Protesto' => '', 'D007_Flag_Tipo_Multa' => '', 'D007_Variacao_Carteira' => '', 'D007_Tipo_Cobranca' => '', 'D007_Numero_Sequencial_Remessa' => '', 'D007_Codigo_Cooperativa' => '', 'D007_Digito_Verificador_Cooperativa' => '', 'D007_Codigo_Cliente' => '', 'D007_Digito_Verificador_Cliente' => '', 'D007_Baixar_Automatico_Valor_Excedido_Retorno' => '', 'D007_Valor_Maximo_Boleto_Sem_Registro' => '', 'D007_Modelo_Layout_Boleto' => '', 'D007_Layout_Cobranca' => '', 'D007_Nome_Cooperativa' => ''), envio: true, permissoes: array(8));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D007 '), 'a ficha grava na D007');

[, $recusa, $banco] = pedirJson('cad', 'bancos', 'form', post: array('D007_CNPJ' => ''), envio: true, permissoes: array(8));
exigir(($recusa['ok'] ?? null) === false && str_contains($recusa['erros']['D007_CNPJ'] ?? '', 'CNPJ') && ($banco->passos[0] ?? '') === '', 'cnpj vazio nao grava');
