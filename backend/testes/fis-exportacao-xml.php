<?php

// As exportações de XML (prog/fis/fis007 e prog/est/est018, lote 6): Fiscal\ExportacaoXml monta o
// zip a partir da pasta de dados do legado, e as quatro telas pedem o período e entregam o arquivo.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Fiscal\ExportacaoXml;

$raiz = sys_get_temp_dir() . '/fx-xml-' . bin2hex(random_bytes(4));
$dados = $raiz . '/hardness3/dados_usuarios/base';
$legado = $raiz . '/hardness/dados_usuarios/base';
exigir(ExportacaoXml::pastaDoLegado($dados) === $legado, 'a pasta do legado troca hardness3 por hardness');

$gravar = static function (string $caminho, string $conteudo) use ($legado): void {
    @mkdir(dirname($legado . '/' . $caminho), 0777, true);
    file_put_contents($legado . '/' . $caminho, $conteudo);
};
$gravar('nfe/xml/autorizado/2026-03/111.xml', '<nfe>10</nfe>');
$gravar('nfe/xml/cancelado/ID110111CHAVE1201.xml', '<cancelamento/>');
$gravar('nfe/xml/autorizado/2026-03/333.xml', '<nfce>30</nfce>');
$gravar('nfe/xml/recebido/444.xml', '<entrada/>');
$gravar('cte/xml/recebido/CHAVE5-555.xml', '<cte>recebido</cte>');
$gravar('cte/xml/autorizado/2026-03/666.xml', '<cte>emitido</cte>');

$zip = static function (array $resposta): array {
    $arquivo = tempnam(sys_get_temp_dir(), 'fxt');
    file_put_contents($arquivo, $resposta['arquivo']['conteudo'] ?? '');
    $lido = new ZipArchive();
    $conteudo = array();
    if ($lido->open($arquivo) === true) {
        for ($i = 0; $i < $lido->numFiles; $i++) {
            $conteudo[$lido->getNameIndex($i)] = $lido->getFromIndex($i);
        }
        $lido->close();
    }
    unlink($arquivo);
    ksort($conteudo);
    return $conteudo;
};
$periodo = array('inicio' => '2026-03-01', 'fim' => '2026-03-31', 'empresa' => '1');

// O período e a empresa são conferidos antes de consultar.
$banco = new BancoFalso();
$recusa = (new ExportacaoXml($banco, $legado))->nfe(array('inicio' => '2026-02-30', 'fim' => '01/03/2026', 'empresa' => 'x'));
exigir(($recusa['erros'] ?? array()) === array('inicio' => 'Informe a data inicial.', 'fim' => 'Informe a data final.', 'empresa' => 'Selecione a empresa.') && $banco->consultas === array(), 'recusa data e empresa ruins: ' . json_encode($recusa));
$recusa = (new ExportacaoXml($banco, $legado))->nfe(array('inicio' => '2026-03-31', 'fim' => '2026-03-01', 'empresa' => '1'));
exigir(($recusa['erros']['fim'] ?? '') === 'A data final é menor que a inicial.', 'recusa o fim antes do começo');

// NF-e: a nota 10 cancelada leva o evento de cancelamento; a NFC-e 30 vai com o próprio prefixo; a 20 não tem XML.
$notas = array(
    array('cfop' => '5.102', 'acp' => '6', 'emissao' => '2026-03-02', 'protocolo' => '111', 'scan' => 'N', 'numero' => '10', 'cancelamento' => '999', 'chave' => 'CHAVE12'),
    array('cfop' => '5.102', 'acp' => '6', 'emissao' => '2026-03-03', 'protocolo' => '222', 'scan' => 'N', 'numero' => '20', 'cancelamento' => '', 'chave' => ''),
    array('cfop' => '5.405', 'acp' => '8', 'emissao' => '2026-03-04', 'protocolo' => '333', 'scan' => 'S', 'numero' => '30', 'cancelamento' => '', 'chave' => ''),
);
$banco = (new BancoFalso())->quando('FROM T007', $notas)->quando('FROM D018', array(array('uf' => 'SP')));
$resposta = (new ExportacaoXml($banco, $legado))->nfe($periodo + array('canceladas' => 'S', 'separar' => 'S', 'cliente' => '7', 'uf' => '25'));
$sql = $banco->ultima('FROM T007');
exigir(str_contains($sql, "T007_C004_Id = 1 AND T007_Data_Emissao >= '2026-03-01' AND T007_Data_Emissao <= '2026-03-31'") && str_contains($sql, "T007_Flag_ACP IN ('6', '8')")
    && str_contains($sql, 'T007_D024_Id = 7') && str_contains($sql, 'D024_D018_Id = 25') && !str_contains($sql, 'T007_Flag_Cancelada'), 'a consulta das notas: ' . $sql);
exigir(($resposta['arquivo']['nome'] ?? '') === '01_03_2026_a_31_03_2026_Empresa_1_UF_SP.zip' && $resposta['arquivo']['tipo'] === 'application/zip', 'o nome do zip: ' . json_encode($resposta['arquivo']['nome'] ?? $resposta));
exigir($zip($resposta) === array(
    'XML/5102/NFe_10.xml' => '<nfe>10</nfe>',
    'XML/5102/NFe_10_Cancelada.xml' => '<cancelamento/>',
    'XML/5405/NFCe_SCAN_30.xml' => '<nfce>30</nfce>',
    'erros.txt' => 'XML não existe: NF 20, protocolo 222.',
), 'o zip das NF-e: ' . json_encode($zip($resposta)));
(new ExportacaoXml($banco, $legado))->nfe($periodo);
exigir(str_contains($banco->ultima('FROM T007'), "T007_Flag_Cancelada != 'S'"), 'sem pedir, as canceladas ficam fora');

$vazio = (new ExportacaoXml(new BancoFalso(), $legado))->nfe($periodo);
exigir(($vazio['geral'] ?? '') === 'Não há notas no período.', 'sem notas no período');
$semXml = (new ExportacaoXml((new BancoFalso())->quando('FROM T007', array($notas[1])), $legado))->nfe($periodo);
exigir(($semXml['ok'] ?? true) === false && str_contains($semXml['geral'] ?? '', 'NF 20'), 'nenhum XML achado é erro: ' . json_encode($semXml));

// NF-e de entrada.
$banco = (new BancoFalso())->quando('FROM T013', array(array('cfop' => '1.102', 'numero' => '40', 'protocolo' => '444')));
$resposta = (new ExportacaoXml($banco, $legado))->nfeEntrada($periodo);
exigir($zip($resposta) === array('XML/NFe_40.xml' => '<entrada/>') && $resposta['arquivo']['nome'] === '01_03_2026_a_31_03_2026_Empresa_1.zip', 'o zip das entradas: ' . json_encode($resposta['arquivo']['nome'] ?? $resposta));

// CT-e: recebido pela chave e protocolo, emitido pelo mês; um XML que falta recusa o pacote.
$banco = (new BancoFalso())->quando('FROM T084', array(array('protocolo' => '555', 'chave' => 'CHAVE5', 'numero' => '50', 'emissao' => '2026-03-05')));
$resposta = (new ExportacaoXml($banco, $legado))->cte($periodo + array('data' => '2', 'transportadora' => '3'), false);
$sql = $banco->ultima('FROM T084');
exigir($zip($resposta) === array('50.xml' => '<cte>recebido</cte>') && $resposta['arquivo']['nome'] === '01_03_2026_a_31_03_2026_Conhecimentos_Empresa_1.zip', 'o zip dos CT-e recebidos');
exigir(str_contains($sql, "T084_Flag_Entrada_Saida != 'S'") && str_contains($sql, "T084_Data_Lancamento >= '2026-03-01'") && str_contains($sql, 'T084_D022_Id = 3'), 'a consulta dos recebidos: ' . $sql);
$banco = (new BancoFalso())->quando('FROM T084', array(
    array('protocolo' => '666', 'chave' => '', 'numero' => '60', 'emissao' => '2026-03-06'),
    array('protocolo' => '777', 'chave' => '', 'numero' => '70', 'emissao' => '2026-03-07'),
));
$recusa = (new ExportacaoXml($banco, $legado))->cte($periodo + array('transportadora' => '3'), true);
$sql = $banco->ultima('FROM T084');
exigir(($recusa['ok'] ?? true) === false && str_contains($recusa['geral'] ?? '', 'conhecimento 70'), 'falta um XML de CT-e, não sai o zip: ' . json_encode($recusa));
exigir(str_contains($sql, "T084_Flag_Entrada_Saida = 'S'") && str_contains($sql, "T084_Data_Emissao >= '2026-03-01'") && !str_contains($sql, 'T084_D022_Id'), 'a consulta dos emitidos: ' . $sql);
$banco = (new BancoFalso())->quando('FROM T084', array(array('protocolo' => '666', 'chave' => '', 'numero' => '60', 'emissao' => '2026-03-06')));
exigir($zip((new ExportacaoXml($banco, $legado))->cte($periodo, true)) === array('60.xml' => '<cte>emitido</cte>'), 'o zip dos CT-e emitidos');

// As quatro telas: a permissão de cada entrada do menu, a lista e o comando.
$empresas = (new BancoFalso())->quando('FROM C004', array(array('id' => '1', 'nome' => 'MATRIZ')))->quando('FROM D018', array(array('id' => '25', 'uf' => 'SP')));
$telas = array(
    array('fis', 'xmlnfe', 47, array('inicio', 'fim', 'empresa', 'canceladas', 'separar', 'cliente', 'uf'), 'FROM T007'),
    array('fis', 'xmlnfeentrada', 167, array('inicio', 'fim', 'empresa', 'separar'), 'FROM T013'),
    array('est', 'xmlcte', 48, array('inicio', 'fim', 'empresa', 'data', 'transportadora'), 'FROM T084'),
    array('est', 'xmlcteemitido', 297, array('inicio', 'fim', 'empresa', 'data'), 'FROM T084'),
);
$fonte = require dirname(__DIR__) . '/menu/entradas.php';
$doMenu = array();
foreach ($fonte as $entrada) {
    $doMenu[$entrada['tela'] ?? ''] = $entrada;
}
foreach ($telas as [$modulo, $tela, $c029, $campos, $origem]) {
    $entrada = $doMenu["$modulo/$tela"] ?? array();
    exigir(($entrada['c029'] ?? null) === $c029 && !isset($entrada['legado']), "o menu abre $modulo/$tela: " . json_encode($entrada));
    [$status] = pedirJson($modulo, $tela, permissoes: array());
    exigir($status === 403, "$tela recusa sem a C029 $c029");
    [$status, $lista, $banco] = pedirJson($modulo, $tela, permissoes: array($c029), banco: $empresas);
    exigir($status === 200 && $banco->ultima($origem) !== '', "$tela lista os documentos: " . json_encode($lista));
    $comando = $lista['comandos'][0] ?? array();
    exigir(($comando['nome'] ?? '') === 'exportar' && ($comando['onde'] ?? '') === 'lista' && ($comando['arquivo'] ?? false) === true && array_column($comando['campos'] ?? array(), 'id') === $campos, "$tela leva o comando: " . json_encode($comando));
    $empresa = $comando['campos'][2];
    exigir($empresa['opcoes'] === array(array('valor' => '', 'rotulo' => ''), array('valor' => '1', 'rotulo' => 'MATRIZ')) && ($empresa['obrigatorio'] ?? false) === true, "$tela oferece as empresas: " . json_encode($empresa));
    [, $recusa] = pedirJson($modulo, $tela, 'comando/exportar', post: array('inicio' => ''), envio: true, permissoes: array($c029), banco: $empresas, dados: $dados);
    exigir(($recusa['ok'] ?? true) === false && isset($recusa['erros']['inicio']), "$tela confere o período: " . json_encode($recusa));
}
$cliente = pedirJson('fis', 'xmlnfe', permissoes: array(47, 1), banco: $empresas)[1]['comandos'][0]['campos'][5] ?? array();
exigir(($cliente['busca']['rota'] ?? '') === '/fx/cad/clientes/', 'o cliente é a busca da tela de clientes: ' . json_encode($cliente));

$banco = (new BancoFalso())->quando('FROM T084', array(array('protocolo' => '666', 'chave' => '', 'numero' => '60', 'emissao' => '2026-03-06')));
[, $resposta] = pedirJson('est', 'xmlcteemitido', 'comando/exportar', post: $periodo, envio: true, permissoes: array(297), banco: $banco, entregas: $raiz . '/entregas', dados: $dados);
exigir(($resposta['ok'] ?? false) === true && ($resposta['arquivo']['nome'] ?? '') === '01_03_2026_a_31_03_2026_Conhecimentos_Empresa_1.zip'
    && preg_match('#^/fx/est/xmlcteemitido/arquivo/[a-f0-9]{32}/$#', $resposta['arquivo']['rota'] ?? '') === 1, 'a tela entrega o zip: ' . json_encode($resposta));

echo "ok\n";
