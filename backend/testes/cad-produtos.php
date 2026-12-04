<?php

// A tela cad/produtos, gerada por ferramentas/tela, responde em JSON. Acrescente as regras dela.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('cad', 'produtos', permissoes: array());
exigir($status === 403, 'sem a C029 5 a tela recusa');

[$status, $lista] = pedirJson('cad', 'produtos', permissoes: array(5));
exigir($status === 200 && array_column($lista['colunas'], 'id') === array('D001_Codigo_Produto', 'D001_Codigo_Barras', 'D001_Flag_Ativo', 'D001_Flag_Pre_Cadastro', 'D049_Flag_Curva_ABC', 'D049_Flag_Curva_ABC_Qtd', 'ifnull(D069_D070_Id,"_")', 'D001_Descricao_Produto', 'D049_D082_Id', 'D049_Origem_Mercadoria', 'D001_D005_Id', 'D001_D037_Id', 'D009_Quantidade_Estoque', 'Pedido', 'D009_Quantidade_Estoque_Loja', 'D009_Quantidade_Estoque_Fora', 'D009_Quantidade_Estoque_Similar', 'D009_Quantidade_OC', 'D009_Data_Ultima_Entrada', 'D009_Data_Ultima_Venda', 'D009_C007_Id_Comprador', 'D049_D024_Id', 'D001_Flag_Tipo_Item'), 'a lista leva as colunas');

[$status, $ficha] = pedirJson('cad', 'produtos', 'form', permissoes: array(5));
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D001_Codigo_Produto', 'D001_Flag_Pre_Cadastro', 'D001_Descricao_Produto', 'D001_Descricao_Ingles', 'D001_Codigo_Barras', 'D001_C008_Id', 'D009A_Flag_Pertence_Empresa', 'D001_D003_Id', 'D001_D060_Id', 'D001_D002_Id', 'D001_D037_Id', 'D001_D005_Id', 'D001_Flag_Tipo_Item', 'D001_Flag_Ativo', 'D001_Flag_Etiqueta_Pedido', 'D001_Peso_Unitario_Kg', 'D001_Peso_Unitario_Bruto', 'D001_Qte_Embalagem', 'D001_Cubagem_Unitaria', 'D001_Codigo_Barras_Tributavel', 'D001_Quantidade_Tributavel', 'D049_Id', 'D049_D082_Id', 'D049_Flag_Tipo', 'D049_Origem_Mercadoria', 'D049_Data_Cadastro', 'D049_Flag_Nao_Comprar', 'D049_Quantidade_Embalagem_Compra', 'D001_Especificacoes', 'D001_Observacao_Compra', 'D009_Data_Ultima_Entrada', 'D009_Data_Atualizacao_Custo_Fornecedor', 'D009_Valor_Custo_Unitario', 'D009_Valor_Custo_Medio_Unitario', 'D009_Valor_Custo_Ultima_Compra', 'D009_Valor_Custo_Tabela', 'D009_Valor_Custo_Importado', 'D009_Preco_Loja', 'D009_Preco_Loja_Real', 'D009_Preco_1', 'D009_Preco_2', 'D009_Preco_3', 'D009_Preco_4', 'D009A_Preco_5', 'D009_ICF_1', 'D009_IPV_1', 'D009_IPV_2', 'D009_IPV_3', 'D009_IPV_4', 'D009A_IPV_5', 'D009_IPT_1', 'D009_IPT_2', 'D009_IPT_3', 'D009_IPT_4', 'D009A_IPT_5', 'D009_Valor_Preco_Tabela', 'D009_Data_Atualizacao_Preco_Tabela', 'D009_Data_Ultima_Venda', 'D009_Quantidade_Estoque_Liquido', 'D009_Quantidade_Estoque_Loja', 'D009_Quantidade_Estoque_Fora', 'D009_Quantidade_Estoque_Similar', 'D009_Quantidade_Estoque', 'D009_Quantidade_OC', 'Pedido', 'T139_Id', 'C007_Id', 'file', 'divId'), 'a ficha leva os campos');

[$status, $recusa, $banco] = pedirJson('cad', 'produtos', 'form', post: array('D001_Codigo_Produto' => '', 'D001_Flag_Pre_Cadastro' => '', 'D001_Descricao_Produto' => '', 'D001_Descricao_Ingles' => '', 'D001_Codigo_Barras' => '', 'D001_C008_Id' => '', 'D009A_Flag_Pertence_Empresa' => '', 'D001_D003_Id' => '', 'D001_D060_Id' => '', 'D001_D002_Id' => '', 'D001_Peso_Unitario_Kg' => '', 'D001_Peso_Unitario_Bruto' => '', 'D001_Qte_Embalagem' => '', 'D001_Cubagem_Unitaria' => '', 'D001_D037_Id' => '', 'D001_D005_Id' => '', 'D001_Especificacoes' => '', 'D001_Flag_Ativo' => '', 'D049_Id' => '', 'D049_D082_Id' => '', 'D049_Flag_Tipo' => '', 'D001_Flag_Tipo_Item' => '', 'D049_Data_Cadastro' => '', 'D009_Data_Ultima_Entrada' => '', 'D009_Data_Atualizacao_Custo_Fornecedor' => '', 'D009_Valor_Custo_Unitario' => '', 'D009_Valor_Custo_Medio_Unitario' => '', 'D009_Valor_Custo_Ultima_Compra' => '', 'D009_Valor_Custo_Tabela' => '', 'D009_Valor_Custo_Importado' => '', 'D009_Preco_Loja' => '', 'D009_Preco_Loja_Real' => '', 'D009_Preco_1' => '', 'D009_Preco_2' => '', 'D009_Preco_3' => '', 'D009_Preco_4' => '', 'D009A_Preco_5' => '', 'D009_ICF_1' => '', 'D009_IPV_1' => '', 'D009_IPV_2' => '', 'D009_IPV_3' => '', 'D009_IPV_4' => '', 'D009A_IPV_5' => '', 'D009_IPT_1' => '', 'D009_IPT_2' => '', 'D009_IPT_3' => '', 'D009_IPT_4' => '', 'D009A_IPT_5' => '', 'D009_Data_Ultima_Venda' => '', 'D009_Valor_Preco_Tabela' => '', 'D009_Data_Atualizacao_Preco_Tabela' => '', 'D009_Quantidade_Estoque_Liquido' => '', 'D009_Quantidade_Estoque_Loja' => '', 'D009_Quantidade_Estoque_Fora' => '', 'D009_Quantidade_Estoque_Similar' => '', 'D009_Quantidade_Estoque' => '', 'D009_Quantidade_OC' => '', 'Pedido' => '', 'D049_Origem_Mercadoria' => '', 'T139_Id' => '', 'C007_Id' => '', 'file' => '', 'divId' => '', 'D001_Flag_Etiqueta_Pedido' => '', 'D049_Quantidade_Embalagem_Compra' => '', 'D001_Codigo_Barras_Tributavel' => '', 'D001_Quantidade_Tributavel' => '', 'D049_Flag_Nao_Comprar' => '', 'D001_Observacao_Compra' => ''), envio: true, permissoes: array(5));
exigir($status === 200 && ($recusa['ok'] ?? null) === false && ($recusa['erros']['D001_Codigo_Produto'] ?? '') === 'Preencha o campo.' && ($banco->passos[0] ?? '') === '', 'codigo vazio nao grava');

$valido = array(
    'D001_Codigo_Produto' => 'ABC',
    'D001_Descricao_Produto' => 'Parafuso',
    'D001_C008_Id' => '1',
    'D001_D037_Id' => '2',
    'D001_Flag_Tipo_Item' => '00',
    'D001_Flag_Ativo' => 'S',
    'D001_Flag_Pre_Cadastro' => 'S',
);
$comChaves = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM C008', array(array('C008_Id' => '1')))
    ->quando('FROM D037', array(array('D037_Id' => '2')))
    ->quando('FROM D005', array(array('D005_Id' => '5')))
    ->quando('FROM D003', array(array('D003_Id' => '3')));
[$status, $gravou, $banco] = pedirJson('cad', 'produtos', 'form', post: $valido, envio: true, permissoes: array(5), banco: $comChaves());
exigir($status === 200 && ($gravou['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D001 '), 'a ficha grava na D001');

$repetido = (new BancoFalso())->quando("D001_Codigo_Produto = 'ABC'", array(array('D001_Codigo_Produto' => 'ABC')));
[, $recusa] = pedirJson('cad', 'produtos', 'form', post: $valido, envio: true, permissoes: array(5), banco: $repetido);
exigir(str_contains($recusa['erros']['D001_Codigo_Produto'] ?? '', 'já existe no campo'), 'codigo repetido nao grava');

[, $recusa] = pedirJson('cad', 'produtos', 'form', post: array('D001_Codigo_Barras' => '12345678901234', 'D001_D005_Id' => '5', 'D001_Flag_Pre_Cadastro' => 'N') + $valido, envio: true, permissoes: array(5), banco: $comChaves());
exigir(($recusa['erros']['D001_Codigo_Barras'] ?? '') === 'Deve ser composto por até 13 números.', 'ean longo nao grava fora do pre-cadastro');

[, $recusa] = pedirJson('cad', 'produtos', 'form', post: array('D001_D003_Id' => '') + $valido, envio: true, permissoes: array(5), banco: $comChaves(), hardness: array('C031' => array('obrigatorioGrupoPreCadastroProduto' => 'S')));
exigir(($recusa['erros']['D001_D003_Id'] ?? '') === 'Não pode ser vazio.', 'a linha e obrigatoria quando a C031 pede');

[, $recusa] = pedirJson('cad', 'produtos', 'form', 'acaoId=9', post: $valido, envio: true, permissoes: array(5), banco: (new BancoFalso())->quando('D001_Flag_Pre_Cadastro', array(array('D001_Flag_Pre_Cadastro' => 'N'))));
exigir(($recusa['geral'] ?? '') === 'Você não possui permissão para incluir/alterar/excluir produtos', 'alterar produto fora do pre-cadastro exige a 186');
