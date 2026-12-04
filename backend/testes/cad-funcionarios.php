<?php

// A tela cad/funcionarios, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'funcionarios', permissoes: array());
exigir($status === 403, 'sem a C029 10 a tela recusa');

[$status, $lista] = pedirJson('cad', 'funcionarios', permissoes: array(10));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D109_Id', 'D109_Nome', 'D109_Funcao', 'D109_Cpf', 'D109_Data_Admissao', 'D109_Data_Demissao', 'D020_Nome_Cidade', 'D018_UF', 'D109_Flag_Ativo'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'funcionarios', 'form', permissoes: array(10));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D109_Nome', 'D109_Funcao', 'D109_Rg', 'D109_Cpf', 'D109_Nascimento', 'D109_Cep', 'D109_Endereco', 'D109_Numero', 'D109_D018_Id', 'D109_D020_Id', 'D109_D030_Id', 'D109_Bairro', 'D109_DDD_Telefone', 'D109_Telefone', 'D109_Email', 'D109_Data_Admissao', 'D109_Data_Demissao', 'D109_Data_Cadastro', 'D109_Senha', 'D109_Inicio_Ausencia', 'D109_Fim_Ausencia', 'D109_Carga_Horaria', 'D109_Flag_Ativo', 'D109_Codigo_Barras'), 'a ficha leva os campos');

[$status, , $banco] = pedirJson('cad', 'funcionarios', 'form', post: array('D109_Nome' => 'Ana', 'D109_Rg' => '', 'D109_Cpf' => '', 'D109_Nascimento' => '', 'D109_Cep' => '', 'D109_Endereco' => '', 'D109_Numero' => '', 'D109_D018_Id' => '', 'D109_D020_Id' => '', 'D109_D030_Id' => '', 'D109_Bairro' => '', 'D109_DDD_Telefone' => '', 'D109_Telefone' => '', 'D109_Email' => '', 'D109_Data_Admissao' => '', 'D109_Data_Demissao' => '', 'D109_Data_Cadastro' => '', 'D109_Senha' => '', 'D109_Inicio_Ausencia' => '', 'D109_Fim_Ausencia' => '', 'D109_Carga_Horaria' => '', 'D109_Flag_Ativo' => '', 'D109_Codigo_Barras' => '', 'D109_Funcao' => 'Caixa'), envio: true, permissoes: array(10));
exigir($status === 200 && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D109 '), 'a ficha grava na D109');

[, $recusa, $banco] = pedirJson('cad', 'funcionarios', 'form', post: array('D109_Nome' => '', 'D109_Funcao' => 'Caixa'), envio: true, permissoes: array(10));
exigir(($recusa['erros']['D109_Nome'] ?? '') === 'Preencha o campo.' && ($banco->passos[0] ?? '') === '', 'nome vazio nao grava');
