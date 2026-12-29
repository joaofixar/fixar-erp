<?php

// comex/09: os itens da D.I. por XML e por CSV e a associação com o produto (ImportarXML, importarCSV, associarProduto e
// associarItemXML de src/hardness3/bibliotecas/classes/IMP003.php). Os arquivos de exemplo são inventados.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Imp\Di\Regras;

$pasta = sys_get_temp_dir() . '/fx-di-teste-' . getmypid();
$dados = $pasta . '/dados';
$entregas = $pasta . '/entregas';
@mkdir($dados, 0777, true);
@mkdir($entregas, 0777, true);
register_shutdown_function(static function () use ($pasta): void {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($pasta, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($pasta);
});
$xml = (string) file_get_contents(__DIR__ . '/dados/di-exemplo.xml');
$csv = (string) file_get_contents(__DIR__ . '/dados/di-exemplo.csv');
$arquivo = static function (string $campo, string $conteudo, string $nome = '') use ($pasta): array {
    $nome = $nome ?: 'envio.' . $campo;
    file_put_contents($pasta . '/' . $nome, $conteudo);
    return array($campo => array('nome' => $nome, 'origem' => $pasta . '/' . $nome));
};

// A D.I. 90 e o item 81 são da empresa 3; a D.I. 91 é de outra.
$alvo = array('T075_Numero_DI' => '', 'T075_Modelo_Calculos' => '1', 'TemXml' => 0, 'Repetida' => null, 'C004_Cnpj' => '11.222.333/0001-81', 'Itens' => '0');
$item = array('T055_Id' => '81', 'T055_T075_Id' => '90', 'T055_D009_Id' => '0', 'DoXml' => 'S', 'ItemXml' => null, 'Livres' => '0');
$base = static function (array $antes = array()): BancoFalso {
    global $alvo, $item;
    $banco = new BancoFalso(array(array('existe' => '1')), '500');
    foreach ($antes as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco
        ->quando("SELECT T075_Id FROM T075 WHERE T075_Id = '91'", array())
        ->quando("'fx_di_estoque", array())->quando("'fx_di_nota_existente'", array())
        ->quando('AS fx_situacao', array(array('Nota' => null, 'Estoque' => null)))
        ->quando("'fx_di_xml_alvo'", array($alvo))
        ->quando("'fx_di_xml_arquivo'", array(array('T075_Numero_DI' => '', 'TemXml' => 0)))
        ->quando(static fn (string $sql): bool => str_contains($sql, "'fx_di_ncm'") && str_contains($sql, "'73181500'"), array(array('D005_Id' => '20')))
        ->quando("'fx_di_ncm'", array())
        ->quando("'fx_di_icms'", array(array('D053_Aliquota_ICMS_Importacao' => '19.5', 'D053_Aliquota_ICMS_Presumido_Importacao' => null, 'D053_Percentual_Reducao_ICMS_Importacao' => '0',
            'D053_Percentual_Reducao_ICMS_Presumido_Importacao' => null, 'D053_Aliquota_ICMS_PIS_COFINS_Importacao' => null, 'D053_Aliquota_ICMS_Credito_Presumido_Importacao' => null)))
        ->quando(static fn (string $sql): bool => str_contains($sql, "'fx_di_csv_produto'") && str_contains($sql, "'EXEMPLO1'"), array(array('D009_Id' => '900', 'D001_Codigo_Produto' => 'EXEMPLO1', 'D001_Descricao_Produto' => 'PARAFUSO')))
        ->quando(static fn (string $sql): bool => str_contains($sql, "'fx_di_csv_produto'") && str_contains($sql, "'EXEMPLO2'"), array(array('D009_Id' => '901', 'D001_Codigo_Produto' => 'EXEMPLO2', 'D001_Descricao_Produto' => 'PORCA')))
        ->quando("'fx_di_csv_produto'", array())
        ->quando("'fx_di_csv_unidade'", array(array('D037_Id' => '1')))
        ->quando("'fx_di_csv_local'", array(array('T066_Id' => '300')))
        ->quando("'fx_di_csv_li'", array(array('T270_Id' => '70')))
        ->quando("'fx_di_item'", array($item))
        ->quando("'fx_di_itens_do_xml'", array(array('T310_Id' => '7', 'T310_Valor_Adicao' => '001', 'T310_Adicao_Item' => '01', 'T310_Descricao_Produto' => 'PARAFUSO DO XML', 'T310_Classificacao_Fiscal' => '73181500', 'T310_Quantidade' => '10')))
        ->quando("'fx_di_produto'", array(array('D001_Codigo_Produto' => 'P10', 'D001_Descricao_Produto' => 'PARAFUSO', 'D001_Descricao_Ingles' => 'BOLT', 'D001_Peso_Unitario_Kg' => '0.01234', 'D001_D037_Id' => '1',
            'D005_Id' => '20', 'D149_Imposto_Importacao' => '16', 'D149_Importacao_IPI' => '6.5', 'D149_Importacao_PIS' => '2.1', 'D149_Importacao_COFINS' => '9.65', 'D001A_Largura' => '1.5', 'D001A_Altura' => null, 'D001A_Comprimento' => null)));
};
$pede = static fn (string $caminho, array $post = array(), ?BancoFalso $banco = null, array $arquivos = array(), array $c031 = array(), array $permissoes = array(49)): array
    => pedirJson('imp', 'di', $caminho, '', $post, true, $permissoes, $banco ?? $base(), array('C031' => $c031), arquivos: $arquivos, entregas: $entregas, dados: $dados);
$importa = static fn (?string $conteudo = null, array $antes = array(), array $post = array(), array $c031 = array()): array
    => $pede('comando/importarXml', $post + array('chave' => '90', 'itens' => 'S'), $base($antes), $arquivo('xml', $conteudo ?? $xml), $c031);
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);
$j = static fn (mixed $v): string => (string) json_encode($v, JSON_UNESCAPED_UNICODE);
$nadaGravado = static fn (BancoFalso $banco): bool => in_array($banco->passos, array(array(), array('ROLLBACK')), true);

// XML válido: cada mercadoria vira um item sem produto, com a descrição, a NCM e as alíquotas do XML e o ICMS do porto.
[$status, $r, $banco] = $importa();
$p = $passos($banco);
exigir($status === 200 && ($r['ok'] ?? false) === true && str_contains($r['mensagem'], '3 itens'), 'importa o XML: ' . $j($r));
exigir(substr_count($p, 'INSERT INTO T055 ') === 3 && substr_count($p, 'INSERT INTO T055A ') === 3 && !str_contains($p, 'INSERT INTO T310'), 'três itens: ' . $p);
$primeiro = array_values(array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'INSERT INTO T055 ')))[0];
foreach (array("'90'", "'20'", "'001'", "'01'", "'1000.50000'", "'0.1234567'", "'9.65'", "'14.40'", "'6.50'", "'2.10'", "'19.5'", 'NULL') as $valor) {
    exigir(str_contains($primeiro, $valor), 'o item leva ' . $valor . ': ' . $primeiro);
}
exigir(str_contains($primeiro, 'PARAFUSO DE EXEMPLO M8') && str_contains($primeiro, "VALUES ('90', '0', ''"), 'o item sem produto, com a descrição do XML: ' . $primeiro);
exigir(str_contains($p, "'S'") && str_contains($r['mensagem'], '3 sem produto') && str_contains($r['mensagem'], '99999999'), 'diz o que ficou pendente: ' . $j($r));
// O cabeçalho (IMP003.php:3047-3065): valores com as casas implícitas, cotação = reais / dólares.
foreach (array("T075_Numero_DI = '26/0001234-5'", "T075_CNPJ_Importador = '11.222.333/0001-81'", "T075_Valor_VMLE = '200.00'", "T075_Valor_VMLD = '300.00'", "T075_Cotacao_ME = '5.0000'", "T075_Valor_Frete = '100.00'",
    "T075_Peso_Bruto = '120.50000'", "T075_Data_Embarque = '2026-11-01'", "T075_Data_Emissao_DI = '2026-12-05'", "T075_Valor_Imposto_Importacao = '144.00'", "T075_Valor_SISCOMEX = '185.00'", "T075_Valor_IPI = '0.00'",
    "T075_Valor_ICMS = '123.45'", "T075_Valor_Seguro = '5.00'") as $trecho) {
    exigir(str_contains($p, $trecho), 'o cabeçalho leva ' . $trecho . ': ' . $p);
}
exigir(!str_contains($p, 'INSERT INTO T015') && !str_contains($p, 'UPDATE T168'), 'sem a C031 não gera título, e no modelo 1 não mexe nas despesas: ' . $p);
$guardado = $dados . '/di/xml/recebido/2600012345.xml';
exigir(is_file($guardado) && file_get_contents($guardado) === $xml, 'o arquivo fica guardado');

// Sem os itens, só o cabeçalho. Com itens na D.I., os do XML esperam o vínculo (T310).
[, $r, $banco] = $importa(post: array('itens' => 'N'));
exigir(($r['ok'] ?? false) === true && !str_contains($passos($banco), 'INSERT INTO T055') && str_contains($passos($banco), 'UPDATE T075'), 'só o cabeçalho: ' . $j($r));
[, $r, $banco] = $importa(antes: array("'fx_di_xml_alvo'" => array(array('Itens' => '2') + $alvo)));
exigir(($r['ok'] ?? false) === true && substr_count($passos($banco), 'INSERT INTO T310 ') === 3 && !str_contains($passos($banco), 'INSERT INTO T055') && str_contains($passos($banco), "'73181500'"), 'com itens, vai para vincular: ' . $j($r) . $passos($banco));

// O modelo 2 confirma as despesas do XML por tipo: 3 seguro, 4 SISCOMEX, 6 frete (IMP003.php:3074-3121).
[, $r, $banco] = $importa(antes: array("'fx_di_xml_alvo'" => array(array('T075_Modelo_Calculos' => '2') + $alvo)));
foreach (array('3' => '25.00', '4' => '185.00', '6' => '500.00') as $tipo => $valor) {
    exigir(str_contains($passos($banco), "UPDATE T168 SET T168_Valor_Confirmado = '" . $valor . "' WHERE T168_T075_Id = '90' AND T168_Tipo_Despesa = '" . $tipo . "'"), 'a despesa ' . $tipo . ': ' . $passos($banco));
}

// O título a pagar do imposto, só do que a C031 manda (IMP003.php:2935-3021).
$contas = array('geraContaPagarIIAoImportarXml' => 'S', 'contaXmlContasPagarII' => '40', 'fornecedorXmlContasPagar' => '55', 'portardorXmlContasPagar' => '6', 'centroCustosXmlContasPagar' => '2');
$fornecedor = array("'fx_di_xml_fornecedor'" => array(array('D024_Nome_Empresa' => 'RECEITA')));
[, $r, $banco] = $importa(antes: $fornecedor, c031: $contas);
$titulos = array_values(array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'INSERT INTO T015')));
exigir(($r['ok'] ?? false) === true && count($titulos) === 1 && str_contains($titulos[0], "'144.00'") && str_contains($titulos[0], "'2026-12-05'") && str_contains($titulos[0], "'DI 2600012345'") && str_contains($titulos[0], "'RECEITA'")
    && str_contains($passos($banco), 'T015_Gravar_Totalizacao') && str_contains($passos($banco), "'T015', 0, 500"), 'o título do II: ' . $j($r) . $passos($banco));
[, $r, $banco] = $importa(antes: $fornecedor, c031: array('contaXmlContasPagarII' => '') + $contas);
exigir(($r['ok'] ?? true) === false && str_contains($r['geral'], 'conta do II') && $nadaGravado($banco), 'sem a conta configurada não importa: ' . $j($r));

// O XML recusado não grava nada, nem o arquivo.
unlink($guardado);
foreach (array(
    'não é XML' => array('isto não é xml', array(), 'não é um XML'),
    'outro XML' => array('<nfeProc><a/></nfeProc>', array(), 'não é o de uma D.I.'),
    'cortado' => array(substr($xml, 0, 2500), array(), 'não é um XML'),
    'falta adição' => array(str_replace('<totalAdicoes>002', '<totalAdicoes>003', $xml), array(), 'adições'),
    'sem adição' => array(preg_replace(array('#<adicao>.*</adicao>#s', '#<totalAdicoes>.*</totalAdicoes>#'), '', $xml), array(), 'não traz itens'),
    'adição vazia' => array(preg_replace('#<mercadoria>.*?</mercadoria>#s', '', $xml), array(), 'adição 001'),
    'sem número' => array(str_replace('2600012345', '', $xml), array(), 'número da D.I.'),
    'valor torto' => array(str_replace('00000000000001234567', '12,34', $xml), array(), 'valorUnitario'),
    'sem quantidade' => array(str_replace('00000100050000', '00000000000000', $xml), array(), 'quantidade'),
    'duas D.I.' => array(str_replace('</ListaDeclaracoes>', '<declaracaoImportacao/></ListaDeclaracoes>', $xml), array(), 'mais de uma D.I.'),
    'outra empresa' => array(str_replace('11222333000181', '99888777000166', $xml), array(), '99.888.777/0001-66'),
    'outro número' => array($xml, array("'fx_di_xml_alvo'" => array(array('T075_Numero_DI' => '26/9999999-9') + $alvo)), '26/9999999-9'),
    'já importado' => array($xml, array("'fx_di_xml_alvo'" => array(array('TemXml' => 1) + $alvo)), 'já foi importado'),
    'em outra D.I.' => array($xml, array("'fx_di_xml_alvo'" => array(array('Repetida' => '95') + $alvo)), 'D.I. 95'),
    'com nota' => array($xml, array('AS fx_situacao' => array(array('Nota' => '777', 'Estoque' => null))), '777'),
    'no estoque' => array($xml, array('AS fx_situacao' => array(array('Nota' => null, 'Estoque' => '05/12/2026'))), '05/12/2026'),
) as $caso => [$conteudo, $antes, $motivo]) {
    [, $r, $banco] = $importa($conteudo, $antes);
    exigir(($r['ok'] ?? true) === false && str_contains($r['geral'] ?? '', $motivo) && $nadaGravado($banco) && !is_file($guardado), 'XML ' . $caso . ': ' . $j($r) . $passos($banco));
}
// A D.I. de outra empresa, sem permissão, outra extensão e o banco que recusa no meio.
[, $r, $banco] = $importa(post: array('chave' => '91'));
exigir(($r['geral'] ?? '') === Regras::SEM_DI && $nadaGravado($banco), 'a D.I. de outra empresa: ' . $j($r));
[$status] = $pede('comando/importarXml', array('chave' => '90'), arquivos: $arquivo('xml', $xml), permissoes: array(1));
exigir($status === 403, 'sem a C029 49: ' . $status);
[, $r, $banco] = $pede('comando/importarXml', array('chave' => '90'), arquivos: $arquivo('xml', $xml, 'envio.zip'));
exigir(isset($r['erros']['xml']) && $nadaGravado($banco), 'só .xml: ' . $j($r));
$recusa = $base();
$recusa->recusar = array('UPDATE T075');
[, $r] = $pede('comando/importarXml', array('chave' => '90', 'itens' => 'S'), $recusa, $arquivo('xml', $xml));
exigir(($r['ok'] ?? true) === false && end($recusa->passos) === 'ROLLBACK' && !is_file($guardado), 'o banco recusou: desfaz tudo: ' . $j($r));

// Baixar o XML guardado (grid_func-ajax.php:137-157). Sem ele, o botão diz por quê.
$importa();
[, $r] = $pede('comando/baixarXml', array('chave' => '90'), $base(array("'fx_di_xml_arquivo'" => array(array('T075_Numero_DI' => '26/0001234-5', 'TemXml' => 1)))));
exigir(($r['ok'] ?? false) === true && ($r['arquivo']['nome'] ?? '') === '2600012345.xml', 'baixa o XML: ' . $j($r));
[, $r] = $pede('comando/baixarXml', array('chave' => '90'));
exigir(($r['ok'] ?? true) === false, 'sem XML: ' . $j($r));
$daFicha = static fn (string $caminho, string $query, BancoFalso $banco): array => array_column(pedirJson('imp', 'di', $caminho, $query, permissoes: array(49), banco: $banco)[1]['comandos'] ?? array(), null, 'nome');
$c = $daFicha('form', 'acaoId=90', $base());
exigir(($c['importarXml']['permitido']['permitido'] ?? null) === true && ($c['importarXml']['campos'][0]['extensoes'] ?? null) === array('xml') && ($c['baixarXml']['permitido']['permitido'] ?? null) === false, 'os botões da ficha: ' . $j($c));
$c = $daFicha('form', 'acaoId=90', $base(array("'fx_di_xml_arquivo'" => array(array('T075_Numero_DI' => '26/0001234-5', 'TemXml' => 1)))));
exigir(str_contains($c['importarXml']['permitido']['motivo'] ?? '', 'já foi importado') && $c['baixarXml']['permitido']['permitido'] === true, 'com XML: ' . $j($c));

// CSV válido: 22 colunas na ordem do Hardness (IMP003.php:1905), número com vírgula ou com ponto.
$doCsv = static fn (string $conteudo, array $antes = array(), string $di = '90'): array => $pede('filha/produtos/' . $di . '/comando/importarCsv', array('aba' => ''), $base($antes), $arquivo('csv', $conteudo));
foreach (array('UTF-8' => $csv, 'com BOM' => "\xEF\xBB\xBF" . str_replace("\n", "\r\n", $csv)) as $como => $conteudo) {
    [, $r, $banco] = $doCsv($conteudo);
    $itens = array_values(array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'INSERT INTO T055 ')));
    exigir(($r['ok'] ?? false) === true && count($itens) === 2 && str_contains($r['mensagem'], '2 itens') && ($r['atualizarPai'] ?? false) === true, 'importa o CSV ' . $como . ': ' . $j($r));
    foreach (array("'900'", "'EXEMPLO1'", "'PARAFUSO'", "'1000.5'", "'0.1234567'", "'S'", "'0.012'", "'14.4'", "'001'", "'300'", "'AC-1'", "'70'", "'19.5'", 'NULL') as $valor) {
        exigir(str_contains($itens[0], $valor), 'o CSV leva ' . $valor . ': ' . $itens[0]);
    }
    exigir(str_contains($itens[1], "'N'") && str_contains($itens[1], "'0.5'"), 'ME 2 é não: ' . $itens[1]);
}
// Inválido: todos os erros de uma vez, por linha, sem gravar.
$linha = static fn (string $l): string => strtok($csv, "\n") . "\n" . $l . "\n";
foreach (array(
    'título trocado' => array(str_replace('NCM;', 'NBM;', $csv), 1, 'NBM'),
    'coluna a menos' => array($linha('EXEMPLO1;1'), 2, 'coluna'),
    'sem produto' => array($linha(';1' . str_repeat(';', 20)), 2, 'produto'),
    'produto que não existe' => array($linha('NAOTEM;1' . str_repeat(';', 20)), 2, 'NAOTEM'),
    'sem quantidade' => array($linha('EXEMPLO1;' . str_repeat(';', 20)), 2, 'QUANTIDADE'),
    'quantidade com letra' => array($linha('EXEMPLO1;1x' . str_repeat(';', 20)), 2, 'QUANTIDADE'),
    'milhar ou decimal' => array($linha('EXEMPLO1;1.000' . str_repeat(';', 20)), 2, 'milhar'),
    'ncm' => array($linha('EXEMPLO1;1;;11112222' . str_repeat(';', 18)), 2, '11112222'),
    'me' => array($linha('EXEMPLO1;1;;;1;3' . str_repeat(';', 16)), 2, 'ME'),
    'alíquota' => array($linha('EXEMPLO1;1;;;1;1;1;1000' . str_repeat(';', 14)), 2, 'II'),
) as $caso => [$conteudo, $numero, $motivo]) {
    [, $r, $banco] = $doCsv($conteudo);
    exigir(($r['ok'] ?? true) === false && ($r['linhas'][0]['linha'] ?? 0) === $numero && str_contains($r['linhas'][0]['mensagem'], $motivo) && $nadaGravado($banco), 'CSV ' . $caso . ': ' . $j($r) . $passos($banco));
}
foreach (array("'fx_di_csv_unidade'" => 'PECA', "'fx_di_csv_local'" => 'A1', "'fx_di_csv_li'" => '26/0000001-1') as $consulta => $motivo) {
    [, $r, $banco] = $doCsv($csv, array($consulta => array()));
    exigir(($r['ok'] ?? true) === false && str_contains($r['linhas'][0]['mensagem'] ?? '', $motivo) && $nadaGravado($banco), 'CSV sem ' . $motivo . ' no cadastro: ' . $j($r));
}
[, $r] = $doCsv($linha('NAOTEM;0' . str_repeat(';', 20)) . 'EXEMPLO1;x' . str_repeat(';', 20));
exigir(count($r['linhas'] ?? array()) === 3, 'os erros vêm todos: ' . $j($r));
[, $r, $banco] = $doCsv($csv, array('AS fx_situacao' => array(array('Nota' => '777', 'Estoque' => null))));
exigir(($r['ok'] ?? true) === false && str_contains($r['geral'], '777') && $nadaGravado($banco), 'CSV com nota: ' . $j($r));
[$status, , $banco] = $doCsv($csv, di: '91');
exigir($status === 404 && $nadaGravado($banco), 'CSV na D.I. de outra empresa: ' . $status);

// A pendência aparece na lista dos itens e no cabeçalho.
[, $lista] = pedirJson('imp', 'di', 'filha/produtos/90', permissoes: array(49), banco: $base());
exigir(in_array('importarCsv', array_column($lista['comandos'], 'nome'), true) && in_array('Produto', array_column($lista['colunas'], 'rotulo'), true) && in_array('XML', array_column($lista['colunas'], 'rotulo'), true), 'a lista mostra o pendente: ' . $j(array_column($lista['colunas'], 'rotulo')));
[, $ficha] = pedirJson('imp', 'di', 'form', 'acaoId=90', permissoes: array(49), banco: $base(array("'fx_di_cabecalho'" => array(array('Itens' => '3', 'SemProduto' => '2', 'Nota' => '777')))));
exigir(in_array('2 sem produto', $ficha['cabecalho']['selos'], true), 'o selo: ' . $j($ficha['cabecalho']));

// Associar (associarProduto, IMP003.php:3189-3259): o produto dá código, descrição, unidade, peso e medidas; a NCM e as alíquotas do XML ficam.
$noItem = static fn (string $nome, array $troca = array(), array $post = array(), array $antes = array()): array
    => $pede('filha/produtos/90/comando/' . $nome, $post + array('chave' => '81'), $base($antes + array("'fx_di_item'" => array($troca + $item))));
[, $r, $banco] = $noItem('associar', post: array('produto' => '900'));
$p = $passos($banco);
exigir(($r['ok'] ?? false) === true && str_contains($p, "T055_D009_Id = '900'") && str_contains($p, "'P10'") && str_contains($p, "'0.01234'") && str_contains($p, 'T055A_Largura') && str_contains($p, "'1.5'") && !str_contains($p, 'Aliquota') && !str_contains($p, 'T055_D005_Id'), 'associa: ' . $j($r) . $p);
[, $r, $banco] = $noItem('associar', post: array('produto' => '900'), antes: array("'fx_di_produto'" => array()));
exigir(isset($r['erros']['produto']) && $nadaGravado($banco), 'o produto que não existe na empresa: ' . $j($r));
[, $r, $banco] = $noItem('associar', array('T055_D009_Id' => '5'), array('produto' => '900'));
exigir(($r['ok'] ?? false) === true && str_contains($p = $passos($banco), 'D009_Quantidade_OC') && str_contains($p, "'5'"), 'o item do XML troca de produto e refaz a OC do antigo: ' . $j($r) . $passos($banco));
[, $r, $banco] = $noItem('associar', array('T055_D009_Id' => '5', 'DoXml' => 'N'), array('produto' => '900'));
exigir(($r['ok'] ?? true) === false && $nadaGravado($banco), 'o item que não veio do XML troca na ficha: ' . $j($r));

// Desassociar (grid_func-ajax.php:236-259): volta à descrição do XML.
[, $r, $banco] = $noItem('desassociar', array('T055_D009_Id' => '5'));
exigir(($r['ok'] ?? false) === true && str_contains($passos($banco), 'T055_D009_Id = 0') && str_contains($passos($banco), 'T055A_Descricao_Produto_Fornecedor'), 'desassocia: ' . $j($r) . $passos($banco));
foreach (array(array(), array('T055_D009_Id' => '5', 'DoXml' => 'N')) as $troca) {
    [, $r, $banco] = $noItem('desassociar', $troca);
    exigir(($r['ok'] ?? true) === false && $nadaGravado($banco), 'só o do XML com produto: ' . $j($r));
}

// Vincular com o item do XML (associarItemXML, IMP003.php:3471-3518): copia a adição e as alíquotas.
[, $r, $banco] = $noItem('vincularXml', array('Livres' => '1'), array('itemXml' => '7'));
exigir(($r['ok'] ?? false) === true && str_contains($p = $passos($banco), 'T055_Aliquota_Imposto_Importacao = T310_Aliquota_Imposto_Importacao') && str_contains($p, 'T055_Valor_Adicao = T310_Valor_Adicao') && str_contains($p, "T310_T055_Id = '81'"), 'vincula: ' . $j($r) . $passos($banco));
[, $r, $banco] = $noItem('vincularXml', array('Livres' => '1'), array('itemXml' => '8'));
exigir(isset($r['erros']['itemXml']) && $nadaGravado($banco), 'o item do XML de outra D.I. ou já vinculado: ' . $j($r));
[, $r, $banco] = $noItem('vincularXml', array('ItemXml' => '7', 'Livres' => '1'), array('itemXml' => '7'));
exigir(($r['ok'] ?? true) === false && $nadaGravado($banco), 'já vinculado: ' . $j($r));
[, $r, $banco] = $noItem('desvincularXml', array('ItemXml' => '7'));
exigir(($r['ok'] ?? false) === true && str_contains($passos($banco), 'T310_T055_Id = NULL'), 'desvincula: ' . $j($r) . $passos($banco));

// Com nota ou no estoque, nada disso; o item de outra D.I. também não.
foreach (array('associar' => array('produto' => '900'), 'desassociar' => array(), 'vincularXml' => array('itemXml' => '7'), 'desvincularXml' => array()) as $nome => $post) {
    $pronto = match ($nome) { 'associar' => array(), 'desassociar' => array('T055_D009_Id' => '5'), 'vincularXml' => array('Livres' => '1'), default => array('ItemXml' => '7') };
    [, $r, $banco] = $noItem($nome, $pronto, $post, array('AS fx_situacao' => array(array('Nota' => '777', 'Estoque' => null))));
    exigir(($r['ok'] ?? true) === false && str_contains($r['geral'], '777') && $nadaGravado($banco), $nome . ' com nota: ' . $j($r));
    [, $r, $banco] = $noItem($nome, array('T055_T075_Id' => '95') + $pronto, $post);
    exigir(($r['ok'] ?? true) === false && $nadaGravado($banco), $nome . ' no item de outra D.I.: ' . $j($r));
}
// Na ficha do item, o que não cabe fica visível, com o motivo.
$c = $daFicha('filha/produtos/90/form', 'acaoId=81', $base());
exigir($c['associar']['permitido']['permitido'] === true && str_contains($c['associar']['campos'][0]['busca']['rota'], '/fx/imp/produtosdoxml/')
    && $c['desassociar']['permitido']['permitido'] === false && $c['vincularXml']['permitido']['permitido'] === false && $c['desvincularXml']['permitido']['permitido'] === false, 'os botões do item: ' . $j($c));
$c = $daFicha('filha/produtos/90/form', 'acaoId=81', $base(array('AS fx_situacao' => array(array('Nota' => '777', 'Estoque' => null)))));
exigir(str_contains($c['associar']['permitido']['motivo'] ?? '', '777'), 'com nota, o botão diz por quê: ' . $j($c['associar']));
$c = $daFicha('filha/produtos/90/form', 'acaoId=81', $base(array("'fx_di_item'" => array(array('Livres' => '1') + $item))));
exigir(str_contains($c['vincularXml']['campos'][0]['opcoes'][1]['rotulo'] ?? '', 'PARAFUSO DO XML'), 'os itens do XML para vincular: ' . $j($c['vincularXml']));

// A lupa da associação traz também o pré-cadastro (form.php:2928-2939 não o exclui); a do item digitado, não.
[$status, , $banco] = pedirJson('imp', 'produtosdoxml', permissoes: array(49), banco: $base());
exigir($status === 200 && !str_contains($banco->ultima('LIMIT'), "D001_Flag_Pre_Cadastro, '') != 'S'"), 'a lupa: ' . $status);
[$status] = pedirJson('imp', 'produtosdoxml', permissoes: array(1), banco: $base());
exigir($status === 403, 'a lupa pede a 49: ' . $status);

echo "ok\n";
