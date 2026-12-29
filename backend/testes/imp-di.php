<?php

// comex/04: a D.I. (imp/di), lista, ficha e itens (imp/diprodutos), do imp003 do Hardness (src/hardness3/prog/imp/imp003).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Servico\Gravacao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Imp\Di\Regras;
use Fx\Prog\Imp\Diprodutos\Regras as DoItem;

// A D.I. 90 e o item 81 são da empresa 3; a D.I. 91 e o item 82, de outra.
$base = static function (array $antes = array()): BancoFalso {
    $banco = (new BancoFalso(array(array('existe' => '1'))))->quando("'fx_di_estoque", array())
        ->quando("'fx_di_nota_existente'", array());
    foreach ($antes as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco
        ->quando("SELECT T075_Id FROM T075 WHERE T075_Id = '91'", array())
        ->quando("WHERE T055_Id = '82' AND T075_C004_Id", array())
        ->quando('FROM C007', array(array('fx_valor' => '7', 'fx_texto' => 'ANA', 'C007_Id' => '7', 'C007_Primeiro_Nome' => 'ANA')))
        ->quando('AS fx_situacao', array(array('Nota' => null, 'Estoque' => null)))
        ->quando("'fx_di_cabecalho'", array(array('T075_Numero_DI' => '2600012345', 'T075_Modelo_Calculos' => '1', 'D024_Nome_Empresa' => 'ACME', 'Despachante' => 'DESP', 'Nota' => '777', 'Estoque' => '05/12/2026', 'Itens' => '2', 'Divergentes' => '1')))
        ->quando("'fx_di_produto'", array(array('D001_Codigo_Produto' => 'P10', 'D001_Descricao_Produto' => 'PARAFUSO', 'D001_Descricao_Ingles' => 'BOLT', 'D001_Peso_Unitario_Kg' => '0.01234', 'D001_D037_Id' => '1',
            'D005_Id' => '20', 'D149_Imposto_Importacao' => '16', 'D149_Importacao_IPI' => '6.5', 'D149_Importacao_PIS' => '2.1', 'D149_Importacao_COFINS' => '9.65', 'D001A_Largura' => '1.5', 'D001A_Altura' => null, 'D001A_Comprimento' => null)))
        ->quando("'fx_di_icms'", array(array('D053_Aliquota_ICMS_Importacao' => '19.5', 'D053_Aliquota_ICMS_Presumido_Importacao' => null, 'D053_Percentual_Reducao_ICMS_Importacao' => '0',
            'D053_Percentual_Reducao_ICMS_Presumido_Importacao' => null, 'D053_Aliquota_ICMS_PIS_COFINS_Importacao' => null, 'D053_Aliquota_ICMS_Credito_Presumido_Importacao' => null)));
};
$di = static fn (string $caminho = '', string $query = '', array $post = array(), bool $envio = false, ?BancoFalso $banco = null, array $permissoes = array(49), array $c031 = array()): array
    => pedirJson('imp', 'di', $caminho, $query, $post, $envio, $permissoes, $banco ?? $base(), array('C031' => $c031));
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);

// A lista: as D.I. da empresa da sessão, com o que o imp003GridDi mostra (grid.php:17-60).
[$status, $lista, $banco] = $di();
exigir($status === 200, 'a lista abre: ' . $status);
$rotulos = array_column($lista['colunas'], 'rotulo');
foreach (array('Número DI', 'Data DI', 'Purchase Order', 'Fornecedor', 'Despachante', 'Porto destino', 'Produtos R$', 'NF-e', 'Custo R$', 'Checklist', 'Divergência') as $rotulo) {
    exigir(in_array($rotulo, $rotulos, true), 'falta a coluna ' . $rotulo . ': ' . json_encode($rotulos));
}
exigir(str_contains($banco->ultima('LIMIT'), 'T075_C004_Id = 3'), 'só da empresa: ' . $banco->ultima('LIMIT'));
[$status] = $di(permissoes: array(1, 171));
exigir($status === 403, 'sem a C029 49 a lista não abre: ' . $status);

// Os produtos de todas as D.I. (imp003GridProdutoDI, grid.php:272-345).
[$status, $lista, $banco] = $di('lista/produtos');
exigir($status === 200 && in_array('Custo unit R$', array_column($lista['colunas'], 'rotulo'), true), 'a aba Produtos: ' . $status);

// A ficha: os campos, os itens ao lado e o status no cabeçalho.
[$status, $ficha] = $di('form', 'acaoId=90');
exigir($status === 200 && ($ficha['filhas'][0]['rota'] ?? '') === '/fx/imp/di/filha/produtos/90/', 'a ficha leva os itens: ' . json_encode($ficha['filhas'] ?? $ficha));
exigir(($ficha['cabecalho']['selos'] ?? null) === array('NF-e 777', 'No estoque em 05/12/2026', 'Com divergência', 'Modelo 1'), 'o status da D.I.: ' . json_encode($ficha['cabecalho'] ?? null));
[$status] = $di('form', 'acaoId=90', permissoes: array());
exigir($status === 403, 'sem a C029 49 a ficha não abre: ' . $status);

// A D.I. nova sai com o modelo da C031 modeloCalculosDI (form.php:470) e os impostos no custo (configuracoes/T075.php:6-9).
$valor = static fn (array $ficha, string $id): string => (string) (array_column($ficha['campos'], 'valor', 'id')[$id] ?? '');
[, $ficha] = $di('form', c031: array('modeloCalculosDI' => '2'));
exigir($valor($ficha, 'T075_Modelo_Calculos') === '2' && $valor($ficha, 'T075_Somar_PIS_Custo') === 'S' && $valor($ficha, 'T075_Somar_IPI_Custo') === 'N' && $valor($ficha, 'T075_C007_Id') === '7', 'os padrões da D.I. nova: ' . json_encode(array_column($ficha['campos'], 'valor', 'id')));

// Incluir e alterar o cabeçalho, nos dois modelos. A empresa é a da sessão, nunca a do envio.
$cabecalho = array('T075_Numero_DI' => '26/0001234-5', 'T075_D024_Id' => '55', 'T075_C007_Id' => '7', 'T075_Data_Emissao_DI' => '01/12/2026', 'T075_Cotacao_ME' => '5,1234', 'T075_Codigo_URF_Entrada' => '0817800', 'T075_Modelo_Calculos' => '1', 'T075_C004_Id' => '9');
[, $resposta, $banco] = $di('form', post: $cabecalho, envio: true);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos($banco), 'INSERT INTO T075 '), 'inclui: ' . json_encode($resposta));
exigir(str_contains($passos($banco), "'5.1234'") && str_contains($passos($banco), "'2026-12-01'") && str_contains($passos($banco), 'UPDATE T075 SET T075_C004_Id = 3 WHERE T075_Id = 1'), 'a D.I. nova é da empresa da sessão: ' . $passos($banco));
exigir(!str_contains($passos($banco), "'9'"), 'a empresa do envio não vale: ' . $passos($banco));
foreach (array('1', '2') as $modelo) {
    [, $resposta, $banco] = $di('form', 'acaoId=90', array('T075_Modelo_Calculos' => $modelo) + $cabecalho, true);
    exigir(($resposta['ok'] ?? false) === true && str_contains($passos($banco), 'UPDATE T075 SET T075_Numero_DI'), 'altera no modelo ' . $modelo . ': ' . json_encode($resposta));
}
// A previsão de chegada decide se a D.I. conta como OC do produto (D009_Quantidade_OC_3.sql:45-47).
exigir(str_contains($passos($banco), 'SET D009_Quantidade_OC = D009_Quantidade_OC_3(D009_Id, 0) WHERE D009_Id IN (SELECT T055_D009_Id FROM T055 WHERE T055_T075_Id = 90)'), 'refaz a OC dos produtos: ' . $passos($banco));
// As colunas são inteiras: o texto viraria 0 sem aviso.
[, $resposta] = $di('form', 'acaoId=90', array('T075_Codigo_URF_Entrada' => 'SANTOS') + $cabecalho, true);
exigir(($resposta['erros']['T075_Codigo_URF_Entrada'] ?? '') === Regras::SO_NUMERO, 'URF só com número: ' . json_encode($resposta));
[$status] = $di('form', 'acaoId=90', $cabecalho, true, permissoes: array(171));
exigir($status === 403, 'sem a C029 49 não grava: ' . $status);

// D.I. de outra empresa: não abre, não grava, não exclui, nem mostra ou recebe itens.
$de91 = static function (string $caminho, string $query = '', array $post = array(), bool $envio = false) use ($di): array {
    [$status, $resposta, $banco] = $di($caminho, $query, $post, $envio);
    return array($status !== 200 || ($resposta['ok'] ?? true) === false, $resposta, $banco);
};
$item = array('T055_D009_Id' => '900', 'T055_Descricao_Produto' => 'PARAFUSO', 'T055_Quantidade' => '10,000', 'T055_Valor_Custo_Unitario' => '2,5000000', 'T055_D037_Id' => '1', 'T055_D005_Id' => '20', 'T055_Aliquota_ICMS' => '19,50', 'T055_Flag_Frete' => 'S');
foreach (array(
    array('form', 'acaoId=91'), array('form', 'acaoId=91', $cabecalho, true), array('comando/excluir', '', array('chave' => '91', 'confirmado' => 'S'), true),
    array('filha/produtos/91'), array('filha/produtos/91/form', '', $item, true),
) as $pedido) {
    [$recusou, $resposta, $banco] = $de91(...$pedido);
    exigir($recusou && $banco->passos === array(), 'a D.I. de outra empresa é recusada em ' . $pedido[0] . ': ' . json_encode($resposta));
}
// Pela rota própria dos itens também não: nem o item de lá, nem um item novo ou levado para lá.
[, $resposta, $banco] = pedirJson('imp', 'diprodutos', 'form', 'acaoId=82', $item + array('T055_T075_Id' => '90'), true, array(49), $base());
exigir(($resposta['geral'] ?? '') === Gravacao::FORA_DA_TELA && $banco->passos === array(), 'o item de outra empresa: ' . json_encode($resposta));
foreach (array(array('', '91'), array('acaoId=81', '91'), array('acaoId=81', '')) as [$query, $para]) {
    [, $resposta, $banco] = pedirJson('imp', 'diprodutos', 'form', $query, $item + array('T055_T075_Id' => $para), true, array(49), $base());
    exigir(($resposta['geral'] ?? '') === Regras::SEM_DI && $banco->passos === array(), 'o item não vai para a D.I. de outra empresa: ' . json_encode($resposta));
}
[$status] = pedirJson('imp', 'diprodutos', '', permissoes: array(171), banco: $base());
exigir($status === 403, 'sem a C029 49 os itens não abrem: ' . $status);

// A lista dos itens da D.I.
[$status, $lista, $banco] = $di('filha/produtos/90');
$sql = $banco->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, "T055_T075_Id = '90'") && str_contains($sql, 'T075_C004_Id = 3'), 'os itens da D.I.: ' . $sql);

// Escolher o produto preenche o item: alíquotas da NCM e do estado do porto (retornaAliquotas, IMP003.php:2331-2411).
[, $calculo] = $di('filha/produtos/90/form/calcular', post: array('campo' => 'T055_D009_Id', 'T055_D009_Id' => '900', 'T055_T075_Id' => '90'), envio: true);
$v = $calculo['valores'] ?? array();
exigir(($v['T055_Descricao_Produto'] ?? '') === 'PARAFUSO' && ($v['T055_D005_Id'] ?? '') === '20' && ($v['T055_Peso_Kg_Liquido_Unitario'] ?? '') === '0,012340'
    && ($v['T055_Aliquota_Imposto_Importacao'] ?? '') === '16,00' && ($v['T055_Aliquota_ICMS'] ?? '') === '19,50' && ($v['T055_Aliquota_ICMS_Presumido'] ?? null) === '' && ($v['T055A_Largura'] ?? '') === '1.500000', 'o produto preenche: ' . json_encode($calculo));

// Quem só tem a 49 abre as lupas de produto e de fornecedor (no Hardness elas não pedem outra permissão).
$campos = static fn (array $ficha): array => array_column($ficha['campos'], null, 'id');
[, $ficha] = $di('form');
exigir(str_contains(json_encode($campos($ficha)['T075_D024_Id'], JSON_UNESCAPED_SLASHES), '/fx/imp/fornecedoresdadi/'), 'a lupa do fornecedor: ' . json_encode($campos($ficha)['T075_D024_Id']));
[, $ficha] = $di('filha/produtos/90/form');
exigir(str_contains(json_encode($campos($ficha)['T055_D009_Id'], JSON_UNESCAPED_SLASHES), '/fx/imp/produtosdadi/'), 'a lupa do produto: ' . json_encode($campos($ficha)['T055_D009_Id']));
foreach (array('produtosdadi' => 'D001_Flag_Pre_Cadastro', 'fornecedoresdadi' => 'D024_Flag_Fornecedor') as $lupa => $trecho) {
    [$status, , $banco] = pedirJson('imp', $lupa, '', permissoes: array(49), banco: $base());
    exigir($status === 200 && str_contains($banco->ultima('LIMIT'), $trecho), 'a lupa ' . $lupa . ': ' . $status);
    [$status] = pedirJson('imp', $lupa, '', permissoes: array(1, 170), banco: $base());
    exigir($status === 403, 'a lupa ' . $lupa . ' pede a 49: ' . $status);
    [, $resposta, $banco] = pedirJson('imp', $lupa, 'form', '', array('D024_Nome_Empresa' => 'X'), true, array(49), $base());
    exigir(($resposta['ok'] ?? false) !== true && $banco->passos === array(), 'pela lupa ' . $lupa . ' não se cadastra: ' . json_encode($resposta));
}

// Incluir o item.
[, $resposta, $banco] = $di('filha/produtos/90/form', post: $item + array('T055A_Flag_Credita_Estoque' => 'S'), envio: true);
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, 'INSERT INTO T055 ') && str_contains($texto, "'90'") && str_contains($texto, "'P10'") && str_contains($texto, 'INSERT INTO T055A'), 'inclui o item na D.I. da rota, com o código do produto: ' . json_encode($resposta) . $texto);
exigir(str_contains($texto, 'T055_C004_Id = T075_C004_Id, T055_D024_Id = IFNULL(T075_D024_Id, 0), T055_Valor_Total_Custo = T055_Valor_Custo_Unitario * T055_Quantidade'), 'a empresa, o fornecedor e os totais do item: ' . $texto);
[, $resposta] = $di('filha/produtos/90/form', post: array('T055_Quantidade' => '0') + $item, envio: true);
exigir(isset($resposta['erros']['T055_Quantidade']), 'quantidade maior que zero: ' . json_encode($resposta));
[, $resposta] = $di('filha/produtos/90/form', post: array('T055_D009_Id' => '') + $item, envio: true);
exigir(isset($resposta['erros']['T055_D009_Id']), 'o produto é obrigatório (configuracoes/T055.php): ' . json_encode($resposta));
// C031 permitirProdutosDuplicadosImportacao = N (form.php:1011-1023).
[, $resposta, $banco] = $di('filha/produtos/90/form', post: $item, envio: true, c031: array('permitirProdutosDuplicadosImportacao' => 'N'));
exigir(($resposta['erros']['T055_D009_Id'] ?? '') === DoItem::REPETIDO && $banco->passos === array(), 'produto repetido: ' . json_encode($resposta));
exigir(str_contains($banco->ultima('LIMIT 1'), 'T055_Codigo_Produto = ('), 'repetido é pelo código, em qualquer marca');

// Alterar o item: o saldo da PO e, se o produto mudou, a OC do produto que saiu (o gatilho do banco só refaz a do novo).
[, $resposta, $banco] = $di('filha/produtos/90/form', 'acaoId=81', $item, true, $base(array("SELECT T055_D009_Id FROM T055 WHERE T055_Id = '81'" => array(array('T055_D009_Id' => '901')))));
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, "CALL T055_Gravar_Saldo_Disponivel('81', 'U')") && str_contains($texto, 'D009_Quantidade_OC_3(D009_Id, 0) WHERE D009_Id IN (901)'), 'altera o item: ' . json_encode($resposta) . $texto);

// Excluir o item devolve o saldo à PO, a volta ao status 4 e refaz a OC do produto.
$doItem = array('SELECT * FROM T055 WHERE' => array(array('T055_Id' => '81', 'T055_T075_Id' => '90', 'T055_D009_Id' => '900')), 'INFORMATION_SCHEMA' => array());
$excluirItem = static fn (array $antes = array()): array => $di('filha/produtos/90/comando/excluir', post: array('chave' => '81', 'confirmado' => 'S'), envio: true, banco: $base($antes + $doItem));
[, $resposta, $banco] = $excluirItem();
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, 'UPDATE T296 SET T296_Quantidade_Saldo = ') && str_contains($texto, 'NOT (T055_Id = 81)') && strpos($texto, 'UPDATE T295 SET T295_Flag_Status = ') < strpos($texto, 'UPDATE T295 SET T295_Nome_Status = ')
    && strpos($texto, 'UPDATE T296') < strpos($texto, 'DELETE FROM T055 ') && str_contains($texto, 'WHERE D009_Id IN (900)'), 'exclui o item: ' . json_encode($resposta) . $texto);
[, $resposta, $banco] = $excluirItem(array('AS fx_situacao' => array(array('Nota' => null, 'Estoque' => '05/12/2026'))));
exigir(str_contains($resposta['geral'] ?? '', 'já deu entrada dos produtos no estoque em 05/12/2026') && $banco->passos === array(), 'com estoque o item fica: ' . json_encode($resposta));

// Excluir a D.I. (excluirDI, IMP003.php:3591-3703): com nota ou estoque, não.
$daDi = array('SELECT * FROM T075 WHERE' => array(array('T075_Id' => '90')), 'INFORMATION_SCHEMA' => array(), 'SELECT DISTINCT T055_D009_Id' => array(array('T055_D009_Id' => '900'), array('T055_D009_Id' => '901')));
$excluir = static fn (array $antes = array()): array => $di('comando/excluir', post: array('chave' => '90', 'confirmado' => 'S'), envio: true, banco: $base($antes + $daDi));
[, $resposta, $banco] = $excluir(array('AS fx_situacao' => array(array('Nota' => '777', 'Estoque' => null))));
exigir(($resposta['geral'] ?? '') === 'D.I. não pode ser excluída, já possui nota fiscal número 777.' && $banco->passos === array(), 'com nota: ' . json_encode($resposta));
[, $resposta, $banco] = $excluir(array('AS fx_situacao' => static fn (): bool => false));
exigir(($resposta['ok'] ?? true) === false && $banco->passos === array(), 'sem conseguir ler a situação, não exclui: ' . json_encode($resposta));
[, $resposta, $banco] = $excluir();
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, 'NOT (T055_T075_Id = 90)') && str_contains($texto, 'WHERE D009_Id IN (900, 901)'), 'devolve à PO e refaz a OC: ' . json_encode($resposta) . $texto);
foreach (array('T168', 'T310', 'T055A', 'T055', 'T270', 'T161', 'T155', 'T075') as $tabela) {
    exigir(str_contains($texto, 'DELETE FROM ' . $tabela . ' '), 'apaga ' . $tabela . ': ' . $texto);
}
// Diferença do Hardness: título da D.I. não some junto, trava a exclusão.
[, $resposta, $banco] = $excluir(array('INFORMATION_SCHEMA' => array(array('TABLE_NAME' => 'T015', 'COLUMN_NAME' => 'T015_T075_Id', 'TABLE_COMMENT' => 'Contas a pagar'))));
exigir(str_contains($resposta['geral'] ?? '', 'T015 - Contas a pagar') && $banco->passos === array(), 'com conta a pagar não exclui: ' . json_encode($resposta));

// O menu Importação continua no Hardness até o ticket 13.
$menu = array_values(array_filter(require dirname(__DIR__) . '/menu/entradas.php', static fn (array $e): bool => ($e['codigo'] ?? '') === 'IMP'));
exigir(isset($menu[0]['legado']) && !isset($menu[0]['tela']), 'o menu continua no Hardness');

echo "ok\n";
