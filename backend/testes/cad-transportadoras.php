<?php

// A tela cad/transportadoras, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'transportadoras', permissoes: array());
exigir($status === 403, 'sem a C029 2 a tela recusa');

[$status, $lista] = pedirJson('cad', 'transportadoras', permissoes: array(2));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D022_Id', 'D022_Nome_Empresa', 'D022_Bairro', 'D020_Nome_Cidade', 'D018_UF', 'D022_CNPJ', 'D022_Telefone_1', 'D022_Telefone_2', 'D022_Fax', 'D022_Complemento', 'D022_Taxa_Frete', 'D022A_Prioridade'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'transportadoras', 'form', permissoes: array(2));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D022_Flag_Pessoa_Fisica_Juridica', 'D022_Cnpj', 'D022_Cpf', 'D022_Nome_Empresa', 'D022_Inscricao_Estadual', 'D022_D036_Id', 'D022_Cep', 'D022_Endereco', 'D022_Bairro', 'D022_D018_Id', 'D022_D020_Id', 'D022_D030_Id', 'D022_Complemento', 'D022_Fax', 'D022_DDD_Telefone_1', 'D022_Telefone_1', 'D022_DDD_Telefone_2', 'D022_Telefone_2', 'D022_Flag_Tipo_Etiqueta_Transporte', 'D022_Url_Rastreio', 'D022_Descricao_Ecommerce', 'D022_Logo_Etiqueta', 'D022_Taxa_Frete', 'D022_Valor_Frete_Peso', 'D022_Valor_Frete_Cubagem', 'D022_Valor_Frete_Minimo', 'D022_Valor_Taxa_Pedagio', 'D022_Valor_Fracao_Pedagio', 'D022_Taxa_ICMS_Dentro_Estado', 'D022_Taxa_ICMS_Fora_Estado', 'D022_Taxa_GRIS'), 'a ficha leva os campos, na ordem das secoes');
exigir(array_column($ficha['secoes'], 'rotulo') === array('Cadastro', 'Etiqueta', 'Frete'), 'tres secoes: cadastro, etiqueta e frete');

[$status, , $banco] = pedirJson('cad', 'transportadoras', 'form', post: array('D022_Flag_Pessoa_Fisica_Juridica' => 'J', 'D022_D036_Id' => '', 'D022_Cnpj' => '11.222.333/0001-81', 'D022_Cpf' => '', 'D022_Inscricao_Estadual' => '', 'D022_Nome_Empresa' => 'TRANSPORTES TESTE', 'D022_Cep' => '', 'D022_Endereco' => '', 'D022_Complemento' => '', 'D022_Bairro' => '', 'D022_D018_Id' => '', 'D022_D020_Id' => '', 'D022_D030_Id' => '', 'D022_DDD_Telefone_1' => '', 'D022_Telefone_1' => '', 'D022_DDD_Telefone_2' => '', 'D022_Telefone_2' => '', 'D022_Fax' => '', 'D022_Flag_Tipo_Etiqueta_Transporte' => '', 'D022_Descricao_Ecommerce' => '', 'D022_Logo_Etiqueta' => '', 'D022_Url_Rastreio' => '', 'D022_Taxa_Frete' => '', 'D022_Valor_Frete_Peso' => '', 'D022_Valor_Frete_Cubagem' => '', 'D022_Valor_Frete_Minimo' => '', 'D022_Valor_Taxa_Pedagio' => '', 'D022_Valor_Fracao_Pedagio' => '', 'D022_Taxa_ICMS_Dentro_Estado' => '', 'D022_Taxa_ICMS_Fora_Estado' => '', 'D022_Taxa_GRIS' => ''), envio: true, permissoes: array(2));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D022 '), 'a ficha grava na D022');
exigir(count(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO D022A (D022A_D022_Id) VALUES ('))) === 1, 'a transportadora nasce com a linha da D022A (D022.php:81)');

[$status, $resposta] = pedirJson('cad', 'transportadoras', 'form', post: array('D022_Flag_Pessoa_Fisica_Juridica' => '', 'D022_Nome_Empresa' => ''), envio: true, permissoes: array(2));
exigir(isset($resposta['erros']['D022_Flag_Pessoa_Fisica_Juridica'], $resposta['erros']['D022_Nome_Empresa']), 'pessoa e nome sao obrigatorios (configuracoes/D022.php:7-12)');

// O documento da pessoa (configuracoes/D022.php:46-71).
$enviar = static function (array $campos, ?BancoFalso $banco = null, string $duplicidade = 'S'): array {
    [, $resposta] = pedirJson('cad', 'transportadoras', 'form', post: $campos + array('D022_Nome_Empresa' => 'TRANSPORTES TESTE', 'D022_Cnpj' => '', 'D022_Cpf' => ''), envio: true, permissoes: array(2), banco: $banco, hardness: array('C031' => array('validarCadastroClienteCnpjCpfDuplidade' => $duplicidade)));
    return $resposta['erros'] ?? array();
};
$erros = $enviar(array('D022_Flag_Pessoa_Fisica_Juridica' => 'J'));
exigir(isset($erros['D022_Cnpj']) && !isset($erros['D022_Cpf']), 'juridica exige o CNPJ, e so ele');
$erros = $enviar(array('D022_Flag_Pessoa_Fisica_Juridica' => 'F'));
exigir(isset($erros['D022_Cpf']) && !isset($erros['D022_Cnpj']), 'fisica exige o CPF, e so ele');
exigir(isset($enviar(array('D022_Flag_Pessoa_Fisica_Juridica' => 'J', 'D022_Cnpj' => '11.222.333/0001-80'))['D022_Cnpj']), 'CNPJ com digito errado nao grava');

$repetido = (new BancoFalso())->quando('REPLACE(REPLACE(REPLACE(D022_Cnpj', array(array('D022_Id' => '40', 'D022_Nome_Empresa' => 'JA TRANSPORTA')));
$erros = $enviar(array('D022_Flag_Pessoa_Fisica_Juridica' => 'J', 'D022_Cnpj' => '11.222.333/0001-81'), $repetido);
exigir(($erros['D022_Cnpj'] ?? '') === 'Já existe uma transportadora com este documento: JA TRANSPORTA (40).', 'CNPJ repetido nao grava');
exigir(str_contains($repetido->ultima('REPLACE(REPLACE(REPLACE(D022_Cnpj'), "= '11222333000181'"), 'a duplicidade compara sem a pontuacao');
$repetido = (new BancoFalso())->quando('REPLACE(REPLACE(REPLACE(D022_Cnpj', array(array('D022_Id' => '40', 'D022_Nome_Empresa' => 'JA TRANSPORTA')));
exigir($enviar(array('D022_Flag_Pessoa_Fisica_Juridica' => 'J', 'D022_Cnpj' => '11.222.333/0001-81'), $repetido, 'N') === array(), 'com a duplicidade desligada na C031, o repetido grava');
