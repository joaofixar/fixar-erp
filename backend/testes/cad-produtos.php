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
exigir($status === 200 && array_column($ficha['campos'], 'id') === array('D001_Codigo_Produto', 'D001_Codigo_Barras', 'D001_Descricao_Produto', 'D001_Codigo_Barras_Tributavel', 'D001_Descricao_Ingles', 'D001_Flag_Pre_Cadastro', 'D049_Id', 'D049_D082_Id', 'D001_Flag_Ativo', 'D001_C008_Id', 'D049_Flag_Tipo', 'D001_D003_Id', 'D001_D037_Id', 'D001_D060_Id', 'D001_Flag_Tipo_Item', 'D001_D002_Id', 'D001_D005_Id', 'D049_Origem_Mercadoria', 'D009A_Flag_Pertence_Empresa', 'D009_Preco_1', 'D009_IPV_1', 'D009_ICF_1', 'D001_Peso_Unitario_Kg', 'D001_Qte_Embalagem', 'D001_Peso_Unitario_Bruto', 'D049_Quantidade_Embalagem_Compra', 'D001_Cubagem_Unitaria', 'D001_Quantidade_Tributavel', 'D049_Flag_Nao_Comprar', 'D001_Flag_Etiqueta_Pedido', 'D001A_Flag_Validade', 'D001A_Flag_Produto_Emite_Certificado', 'D001A_Codigo_IMPA', 'D001A_D187_Id', 'D049_Data_Cadastro', 'D001_Especificacoes', 'D001_Observacao_Compra'), 'a ficha leva os campos, só com o preço 1');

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

// As tabelas ligadas (ADR 0026, ticket 40). Na inclusão, as Regras criam a marca, a D041 e uma D009
// com D009A por empresa (CAD002::incluirMarca); depois a ficha grava a marca e o preço da empresa atual.
[, $gravou, $banco] = pedirJson('cad', 'produtos', 'form', post: array('D049_D082_Id' => '4', 'D009_Preco_1' => '86,40', 'D009_ICF_1' => '', 'D001A_Codigo_IMPA' => 'imp1') + $valido, envio: true, permissoes: array(5), banco: $comChaves());
$passos = array_values(array_filter($banco->passos, static fn (string $passo): bool => !str_starts_with($passo, 'INSERT INTO T162')));
exigir(($gravou['ok'] ?? null) === true && str_starts_with($passos[1], "INSERT INTO D001A (D001A_D001_Id, D001A_Codigo_IMPA) VALUES ('1', 'IMP1')"), 'a D001A grava logo depois da D001: ' . implode("
", $passos));
exigir(str_contains($passos[4], 'FROM D049 CROSS JOIN C004') && str_contains($passos[4], 'C004_ICF_Padrao') && str_starts_with($passos[5], 'INSERT INTO D009A'), 'as Regras criam uma D009 por empresa com o padrao: ' . implode("
", $passos));
exigir(in_array("UPDATE D001 INNER JOIN D049 ON D049_D001_Id = D001_Id SET D049_D082_Id = '4' WHERE D001_Id = '1'", $passos, true), 'a marca grava depois de criada: ' . implode("
", $passos));
exigir(in_array("UPDATE D001 INNER JOIN D049 ON D049_D001_Id = D001_Id INNER JOIN D009 ON D009_D049_Id = D049_Id AND D009_C004_Id = '3' SET D009_Preco_1 = '86.4000' WHERE D001_Id = '1'", $passos, true), 'o preco grava na D009 da empresa atual, sem apagar o ICF padrao: ' . implode("
", $passos));

// A ficha do produto existente abre: as ligadas entram por LEFT JOIN, e o que não é coluna fica fora.
$aberto = (new BancoFalso())->quando('FROM D001 LEFT JOIN', array(array('D001_Codigo_Produto' => 'NPT02', 'D049_D082_Id' => '4', 'D009_Preco_1' => '86.400000')));
[$status, $ficha, $banco] = pedirJson('cad', 'produtos', 'form', query: 'acaoId=1', permissoes: array(5), banco: $aberto);
$sql = $banco->ultima('FROM D001 LEFT JOIN');
exigir($status === 200 && str_contains($sql, "LEFT JOIN D001A ON D001A_D001_Id = D001_Id LEFT JOIN D049 ON D049_D001_Id = D001_Id LEFT JOIN D009 ON D009_D049_Id = D049_Id AND D009_C004_Id = '3' LEFT JOIN D009A ON D009A_D009_Id = D009_Id") && !preg_match('/(Pedido|T139_Id|C007_Id|divId)/', $sql), 'a ficha le as tabelas ligadas: ' . $sql);
exigir(array_column($ficha['campos'], 'valor', 'id')['D009_Preco_1'] === '86,4000', 'o preco vem da D009');

// Custo e estoque não gravam pela ficha; o preço, sim.
[, , $banco] = pedirJson('cad', 'produtos', 'form', query: 'acaoId=1', post: array('D009_Quantidade_Estoque' => '999', 'D009_Valor_Custo_Medio_Unitario' => '1,00', 'D009_Preco_1' => '5,00', 'D009_Preco_2' => '7,00') + $valido, envio: true, permissoes: array(5, 187), banco: $comChaves()->quando('D001_Flag_Pre_Cadastro', array(array('D001_Flag_Pre_Cadastro' => 'S'))));
$tudo = implode("
", $banco->passos);
exigir(str_contains($tudo, "SET D009_Preco_1 = '5.0000'") && !str_contains($tudo, 'D009_Preco_2 =') && !str_contains($tudo, 'D009_Quantidade_Estoque =') && !str_contains($tudo, 'D009_Valor_Custo_Medio_Unitario ='), 'so o preco 1 grava na D009 (os outros sairam da ficha): ' . $tudo);

$repetido = (new BancoFalso())->quando("D001_Codigo_Produto = 'ABC'", array(array('D001_Codigo_Produto' => 'ABC')));
[, $recusa] = pedirJson('cad', 'produtos', 'form', post: $valido, envio: true, permissoes: array(5), banco: $repetido);
exigir(str_contains($recusa['erros']['D001_Codigo_Produto'] ?? '', 'já existe no campo'), 'codigo repetido nao grava');

[, $recusa] = pedirJson('cad', 'produtos', 'form', post: array('D001_Codigo_Barras' => '12345678901234', 'D001_D005_Id' => '5', 'D001_Flag_Pre_Cadastro' => 'N') + $valido, envio: true, permissoes: array(5), banco: $comChaves());
exigir(($recusa['erros']['D001_Codigo_Barras'] ?? '') === 'Deve ser composto por até 13 números.', 'ean longo nao grava fora do pre-cadastro');

[, $recusa] = pedirJson('cad', 'produtos', 'form', post: array('D001_D003_Id' => '') + $valido, envio: true, permissoes: array(5), banco: $comChaves(), hardness: array('C031' => array('obrigatorioGrupoPreCadastroProduto' => 'S')));
exigir(($recusa['erros']['D001_D003_Id'] ?? '') === 'Não pode ser vazio.', 'a linha e obrigatoria quando a C031 pede');

[, $recusa] = pedirJson('cad', 'produtos', 'form', 'acaoId=9', post: $valido, envio: true, permissoes: array(5), banco: (new BancoFalso())->quando('D001_Flag_Pre_Cadastro', array(array('D001_Flag_Pre_Cadastro' => 'N'))));
exigir(($recusa['geral'] ?? '') === 'Você não possui permissão para incluir/alterar/excluir produtos', 'alterar produto fora do pre-cadastro exige a 186');

// Modelo F (ADR 0057): o inspetor do produto traz os quadros do cadastro do legado (ESTOQUE,
// CUSTOS, PREÇO), as fotos e, no painel, o histórico de movimentações, pedidos, orçamentos e OC.
$produto = array('D001_Id' => '1', 'D001_Codigo_Produto' => 'I90', 'D001_Descricao_Produto' => 'CH PB 1/2X4 ZB', 'D001_Flag_Ativo' => 'S', 'D082_Marca' => 'FIXAR', 'D009_Id' => '77',
    'D009_Preco_1' => '1.86', 'D009_Valor_Custo_Unitario' => '1.2079', 'D009_Quantidade_Estoque' => '13000', 'D009_Quantidade_Estoque_Liquido' => '11750', 'D009_Quantidade_OC' => '172000');
$banco = (new BancoFalso())
    ->quando('D009_Quantidade_Separado_3', array(array('pedido' => '1250', 'separado' => '0')))
    ->quando('FROM T172', array())
    ->quando('FROM T144', array(array('T144_Url' => 'https://cdn.exemplo/i90.jpg', 'T144_Descricao' => 'I90'), array('T144_Url' => 'javascript:alert(1)', 'T144_Descricao' => '')))
    ->quando('FROM T001', array(array('T001_Data_Lancamento' => '2026-12-15', 'T001_Flag_Operacao' => 'S', 'T001_Quantidade' => '250', 'T001_Quantidade_Saldo' => '13000', 'nome' => 'ACME')))
    ->quando('FROM T006', array())->quando('FROM T004', array())->quando('FROM T225', array())
    ->quando('LIMIT 1', array($produto))
    ->quando('FROM D001', array($produto));
[$status, $inspetor, $banco] = pedirJson('cad', 'produtos', 'inspetor/1', permissoes: array(5), banco: $banco);
$secoes = array_column($inspetor['secoes'] ?? array(), 'linhas', 'titulo');
$estoque = array_column($secoes['Estoque'] ?? array(), 'valor', 'rotulo');
exigir($status === 200 && array_keys($secoes) === array('Estoque', 'Custos', 'Preço', 'Produto'), 'o inspetor do produto tem os quadros do legado: ' . json_encode($inspetor));
exigir(($estoque['Pedidos'] ?? '') === '1.250,00' && ($estoque['Livre'] ?? '') === '11.750,00' && ($estoque['Em compra (OC)'] ?? '') === '172.000,00', 'o estoque traz pedidos (D009_Quantidade_Pedido), livre e OC: ' . json_encode($estoque));
exigir(($inspetor['cabecalho']['titulo'] ?? '') === 'I90 · CH PB 1/2X4 ZB', 'o titulo e codigo e descricao');
exigir(($inspetor['imagens'] ?? null) === array(array('url' => 'https://cdn.exemplo/i90.jpg', 'titulo' => 'I90')), 'sem foto na T172, os links http da T144; o resto fica de fora: ' . json_encode($inspetor['imagens'] ?? null));
exigir(array_column($inspetor['tabelas'] ?? array(), 'id') === array('movimentacoes', 'pedidos', 'orcamentos', 'oc'), 'o painel traz movimentacoes, pedidos, orcamentos e OC');
$movimento = $inspetor['tabelas'][0]['linhas'][0] ?? array();
exigir(($movimento[0] ?? '') === '15/12/2026' && ($movimento[5] ?? '') === 'S' && ($movimento[6] ?? '') === '-250,00' && ($inspetor['tabelas'][0]['tons']['valores']['S'] ?? '') === 'perigo', 'a saida vem negativa e pinta de vermelho: ' . json_encode($movimento));
exigir(str_contains($banco->ultima('FROM T001'), 'WHERE T001_D009_Id = 77 ORDER BY T001_Data_Lancamento DESC'), 'o historico e o da D009 da empresa');
