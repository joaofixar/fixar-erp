<?php

// A tela cad/representantes, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'representantes', permissoes: array());
exigir($status === 403, 'sem a C029 3 a tela recusa');

[$status, $lista] = pedirJson('cad', 'representantes', permissoes: array(3));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D021_Id', 'D021_Nome_Empresa', 'D021_Bairro', 'D020_Nome_Cidade', 'D018_UF', 'D021_Cnpj', 'D021_CPF', 'C007_Primeiro_Nome'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'representantes', 'form', permissoes: array(3));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D021_Flag_Pessoa_Fisica_Juridica', 'D021_Cnpj', 'D021_Cpf', 'D021_Inscricao_Estadual', 'D021_Nome_Empresa', 'D021_Cep', 'D021_Endereco', 'D021_Complemento', 'D021_Bairro', 'D021_D018_Id', 'D021_D020_Id', 'D021_D030_Id', 'D021_E_Mail', 'D021_DDD_Telefone_1', 'D021_Telefone_1', 'D021_DDD_Fax', 'D021_Fax', 'D021_D062_Id', 'D021_Agencia', 'D021_Conta_Bancaria', 'D021_Nome_Conta', 'D021_Percentual_Comissao', 'D021_Ativo'), 'a ficha leva os campos');

[$status, , $banco] = pedirJson('cad', 'representantes', 'form', post: array('D021_Flag_Pessoa_Fisica_Juridica' => '', 'D021_Cnpj' => '', 'D021_Agencia' => '', 'D021_Cpf' => '', 'D021_Conta_Bancaria' => '', 'D021_Inscricao_Estadual' => '', 'D021_Nome_Conta' => '', 'D021_Nome_Empresa' => '', 'D021_D062_Id' => '', 'D021_Cep' => '', 'D021_Endereco' => '', 'D021_Complemento' => '', 'D021_Bairro' => '', 'D021_D018_Id' => '', 'D021_D020_Id' => '', 'D021_D030_Id' => '', 'D021_E_Mail' => 'vendas@exemplo.com', 'D021_DDD_Telefone_1' => '', 'D021_Telefone_1' => '', 'D021_DDD_Fax' => '', 'D021_Fax' => '', 'D021_Percentual_Comissao' => '', 'D021_Ativo' => ''), envio: true, permissoes: array(3));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D021 ') && str_contains($banco->passos[0], "'vendas@exemplo.com'"), 'a ficha grava na D021, com o e-mail em minusculas (uppercase false no cad003/form.php:90)');
