<?php

// Importar o XML da NF-e (est004FormImportarXML e EST004::ImportarXML,
// src/hardness3/bibliotecas/classes/EST004.php:312 e 413). XML inválido e nota repetida
// não inserem; o válido grava cabeçalho, extensão, parcela e item numa transação, com T162.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Notasrecebidas\Importar;
use Fx\Prog\Est\Notasrecebidas\Nota;

$pasta = sys_get_temp_dir() . '/fx-nfe-teste-' . getmypid();
$dados = $pasta . '/dados';
@mkdir($pasta);
@mkdir($dados, 0777, true);
$arquivo = static function (string $nome, string $conteudo) use ($pasta): array {
    file_put_contents($pasta . '/' . $nome, $conteudo);
    return array('xml' => array('nome' => $nome, 'origem' => $pasta . '/' . $nome));
};
$xml = static function (string $extra = '', string $dest = '<dest><CNPJ>11222333000181</CNPJ></dest>', string $prot = '<protNFe><infProt><tpAmb>1</tpAmb><chNFe>42261122233300018155001000004521123456789012</chNFe><dhRecbto>2026-11-03T10:05:00-03:00</dhRecbto><nProt>135260000000001</nProt><cStat>100</cStat><xMotivo>Autorizado</xMotivo></infProt></protNFe>'): string {
    return '<?xml version="1.0" encoding="UTF-8"?><nfeProc><NFe><infNFe>'
        . '<ide><nNF>4521</nNF><serie>1</serie><dhEmi>2026-11-03T10:00:00-03:00</dhEmi><finNFe>1</finNFe><natOp>COMPRA</natOp></ide>'
        . '<emit><CNPJ>99888777000166</CNPJ><xNome>ACO FORTE</xNome><xFant>ACO</xFant></emit>'
        . $dest
        . '<det nItem="1"><prod><cProd>AF-1</cProd><xProd>PARAFUSO</xProd><NCM>73181500</NCM><CFOP>1102</CFOP><uCom>UN</uCom><qCom>10.0000</qCom><vUnCom>1.500000</vUnCom><vProd>15.00</vProd></prod>'
        . '<imposto><ICMS><ICMS00><orig>0</orig><CST>00</CST><pICMS>12.00</pICMS><vBC>15.00</vBC><vICMS>1.80</vICMS></ICMS00></ICMS></imposto></det>'
        . '<total><ICMSTot><vBC>15.00</vBC><vICMS>1.80</vICMS><vBCST>0</vBCST><vST>0</vST><vProd>15.00</vProd><vFrete>0</vFrete><vSeg>0</vSeg><vDesc>0</vDesc><vIPI>0</vIPI><vPIS>0</vPIS><vCOFINS>0</vCOFINS><vOutro>0</vOutro><vNF>15.00</vNF></ICMSTot></total>'
        . '<transp><modFrete>9</modFrete></transp><cobr><dup><nDup>001</nDup><dVenc>2026-12-03</dVenc><vDup>15.00</vDup></dup></cobr>'
        . $extra
        . '</infNFe></NFe>' . $prot . '</nfeProc>';
};
$bancoPronto = static fn (): BancoFalso => (new BancoFalso())
    ->quando('C004_Cnpj', array(array('C004_Cnpj' => '11.222.333/0001-81')))
    ->quando('D006_Flag_Entrada_Saida', array(array('D006_Id' => '8')))
    ->quando('D024_Cnpj', array(array('D024_Id' => '55', 'D024_Flag_Ativo' => 'S')));
$importar = static fn (array $arquivos, ?BancoFalso $banco = null, array $post = array()): array
    => pedirJson('est', 'notasrecebidas', 'comando/importarXml', post: $post + array('aba' => '', 'incluirItens' => 'S'), envio: true, permissoes: array(21), banco: $banco ?? $bancoPronto(), arquivos: $arquivos, dados: $dados);

[$status] = pedirJson('est', 'notasrecebidas', 'comando/importarXml', post: array('aba' => ''), envio: true, permissoes: array(), banco: new BancoFalso(), arquivos: $arquivo('n.xml', $xml()));
exigir($status === 403, 'sem a C029 21 nao importa: ' . $status);

[, $lista] = pedirJson('est', 'notasrecebidas', '', 'pagina=1', permissoes: array(21), banco: new BancoFalso());
$comando = $lista['comandos'][0] ?? array();
exigir(($comando['nome'] ?? '') === 'importarXml' && ($comando['campos'][0]['extensoes'] ?? null) === array('xml', 'zip'), 'o comando da lista aceita xml e zip: ' . json_encode($comando));

$invalido = $bancoPronto();
[, $resposta] = $importar($arquivo('ruim.xml', '<nfeProc></nfeProc>'), $invalido);
exigir(($resposta['geral'] ?? '') === Importar::INCOMPLETO && $invalido->passos === array(), 'xml sem protocolo nao grava: ' . json_encode($resposta) . json_encode($invalido->passos));

$cpf = $bancoPronto();
[, $resposta] = $importar($arquivo('cpf.xml', $xml(dest: '<dest><CPF>12345678901</CPF></dest>')), $cpf);
exigir(str_contains((string) ($resposta['geral'] ?? ''), 'Pessoa Física') && $cpf->passos === array(), 'destinatario CPF: ' . json_encode($resposta));

$outro = (new BancoFalso())->quando('C004_Cnpj', array(array('C004_Cnpj' => '00.000.000/0001-91')));
[, $resposta] = $importar($arquivo('cnpj.xml', $xml()), $outro);
exigir(str_contains((string) ($resposta['geral'] ?? ''), 'não é o mesmo CNPJ') && $outro->passos === array(), 'cnpj da empresa: ' . json_encode($resposta));

$repetida = $bancoPronto()->quando('T013_Numero_Nota_Fiscal', array(array('T013_Id' => '900', 'T013_Chave_Acesso_Nfe' => 'JA-TEM')));
[, $resposta] = $importar($arquivo('rep.xml', $xml()), $repetida);
exigir(str_contains((string) ($resposta['geral'] ?? ''), 'Já existe uma Nota Fiscal lançada com o número 4521') && !str_contains(implode("\n", $repetida->passos), 'INSERT INTO T013 ('), 'nota repetida nao insere: ' . json_encode($resposta) . json_encode($repetida->passos));

$semChave = $bancoPronto()->quando('T013_Numero_Nota_Fiscal', array(array('T013_Id' => '900', 'T013_Chave_Acesso_Nfe' => '')));
[, $resposta] = $importar($arquivo('chave.xml', $xml()), $semChave);
exigir(str_contains((string) ($resposta['geral'] ?? ''), 'Importação cancelada') && str_contains(implode("\n", $semChave->passos), 'UPDATE T013 SET T013_Chave_Acesso_Nfe') && !str_contains(implode("\n", $semChave->passos), 'INSERT INTO T013 ('), 'sem chave, preenche e recusa: ' . json_encode($semChave->passos));

$gravou = $bancoPronto();
[, $resposta] = $importar($arquivo('ok.xml', $xml()), $gravou);
$passos = implode("\n", $gravou->passos);
exigir(($resposta['ok'] ?? false) === true, 'importa: ' . json_encode($resposta));
exigir(str_contains($passos, 'INSERT INTO T013 ') && str_contains($passos, 'INSERT INTO T013A ') && str_contains($passos, 'INSERT INTO T154 ') && str_contains($passos, 'INSERT INTO T014 '), 'grava cabecalho, extensao, parcela e item: ' . $passos);
exigir(str_contains($passos, "'4521'") && str_contains($passos, "'AF-1'") && str_contains($passos, 'COMMIT'), 'numero, produto e transacao: ' . $passos);
$t162 = array_values(array_filter($gravou->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T162')));
exigir(count($t162) >= 4 && array_search('COMMIT', $gravou->passos, true) < array_search($t162[0], $gravou->passos, true), 'a T162 vem depois do commit: ' . $passos);
exigir(is_file($dados . '/nfe/xml/recebido/135260000000001.xml'), 'o xml fica em nfe/xml/recebido/{protocolo}.xml');

$semCfop = static fn (): BancoFalso => (new BancoFalso())
    ->quando('C004_Cnpj', array(array('C004_Cnpj' => '11.222.333/0001-81')))
    ->quando('D006_Flag_Entrada_Saida', array());
$desfeita = $semCfop()->quando('D024_Cnpj', array(array('D024_Id' => '55', 'D024_Flag_Ativo' => 'N')));
[, $resposta] = $importar($arquivo('cfop.xml', $xml()), $desfeita, array('cadastrarCfop' => 'S'));
exigir(($resposta['geral'] ?? '') === Importar::INATIVO && end($desfeita->passos) === 'ROLLBACK' && !in_array('COMMIT', $desfeita->passos, true)
    && !str_contains(implode("\n", $desfeita->passos), 'INSERT INTO T162'), 'a CFOP automatica se desfaz com a importacao: ' . json_encode($desfeita->passos));

// Leitura que falha não vira "CFOP não existe" nem "nota inédita": nada é gravado.
foreach (array('D006_Flag_Entrada_Saida', 'T013_Numero_Nota_Fiscal', 'D083_Codigo_Produto_Fornecedor') as $trecho) {
    $falhou = (new BancoFalso())->quando($trecho, static fn () => false)
        ->quando('C004_Cnpj', array(array('C004_Cnpj' => '11.222.333/0001-81')))
        ->quando('D006_Flag_Entrada_Saida', array(array('D006_Id' => '8')))
        ->quando('D024_Cnpj', array(array('D024_Id' => '55', 'D024_Flag_Ativo' => 'S')));
    [, $resposta] = $importar($arquivo('falha.xml', $xml()), $falhou, array('cadastrarCfop' => 'S'));
    exigir(($resposta['geral'] ?? '') === Nota::LEITURA && !in_array('COMMIT', $falhou->passos, true), 'leitura recusada em ' . $trecho . ': ' . json_encode($resposta) . json_encode($falhou->passos));
}

// Os campos fiscais que o legado grava do XML (EST004.php:559-610 e 1246-1376) e os fixos do cabeçalho.
$fiscal = str_replace(
    array('</ICMS00></ICMS>', '<vICMS>1.80</vICMS><vBCST>', '</total>'),
    array(
        '<vBCFCP>15.00</vBCFCP><pFCP>2.00</pFCP><vFCP>0.30</vFCP></ICMS00></ICMS><ICMSUFDest><vFCPUFDest>0.41</vFCPUFDest></ICMSUFDest>'
            . '<IBSCBS><CST>200</CST><cClassTrib>200034</cClassTrib><gIBSCBS><vBC>13.20</vBC>'
            . '<gIBSUF><pIBSUF>0.1000</pIBSUF><gDif><pDif>10.0000</pDif><vDif>0.02</vDif></gDif><gRed><pRedAliq>60.0000</pRedAliq><pAliqEfet>0.0400</pAliqEfet></gRed><vIBSUF>0.11</vIBSUF></gIBSUF>'
            . '<gIBSMun><pIBSMun>0.0500</pIBSMun><vIBSMun>0.07</vIBSMun></gIBSMun><vIBS>0.18</vIBS><gCBS><pCBS>0.9000</pCBS><vCBS>0.12</vCBS></gCBS></gIBSCBS></IBSCBS>',
        '<vICMS>1.80</vICMS><vFCPUFDest>0.41</vFCPUFDest><vFCP>0.30</vFCP><vBCST>',
        '<IBSCBSTot><vBCIBSCBS>13.20</vBCIBSCBS><gIBS><gIBSUF><vDif>0.02</vDif><vIBSUF>0.11</vIBSUF></gIBSUF><gIBSMun><vIBSMun>0.07</vIBSMun></gIBSMun><vIBS>0.18</vIBS></gIBS><gCBS><vCBS>0.12</vCBS></gCBS></IBSCBSTot><vNFTot>15.30</vNFTot></total>',
    ),
    $xml()
);
$comReforma = $bancoPronto();
[, $resposta] = $importar($arquivo('fiscal.xml', $fiscal), $comReforma);
exigir(($resposta['ok'] ?? false) === true, 'importa com a reforma: ' . json_encode($resposta));
$gravado = static function (string $tabela) use ($comReforma): array {
    $sql = (string) current(preg_grep('/^INSERT INTO ' . $tabela . ' \(/', $comReforma->passos) ?: array(''));
    preg_match('/\(([^)]*)\) VALUES \((.*)\)$/s', $sql, $partes);
    return array_combine(explode(', ', $partes[1]), str_getcsv($partes[2], ',', "'", ''));
};
$espera = array(
    'T013' => array('T013_Flag_Calcular' => 'N', 'T013_Flag_Validacoes' => 'S', 'T013_Numero_Dias' => '30', 'T013_Casas_Decimais_Valor_ICMS' => '5', 'T013_Valor_Total_FCP' => '0.30', 'T013_Valor_Total_FCP_Dest' => '0.41'),
    'T013A' => array('T013A_Valor_Total_Base_CBS_IBS' => '13.20', 'T013A_Valor_Total_IBS_UF' => '0.11', 'T013A_Valor_Total_IBS_Municipal' => '0.07', 'T013A_Valor_Total_IBS' => '0.18', 'T013A_Valor_Total_CBS' => '0.12', 'T013A_Valor_Total_Diferimento_IBS_UF' => '0.02', 'T013A_Valor_Total_Reforma' => '15.30'),
    'T014' => array('T014_Valor_Base_FCP' => '15.00', 'T014_Percentual_FCP' => '2.00', 'T014_Valor_FCP' => '0.30', 'T014_Valor_FCP_Dest' => '0.41', 'T014_Situacao_Tributaria_IPI' => ''),
    'T014A' => array(
        'T014A_Situacao_Tributaria_CBS_IBS' => '200', 'T014A_Classificacao_Tributaria_CBS_IBS' => '200034', 'T014A_Valor_Base_CBS_IBS' => '13.20', 'T014A_Valor_IBS' => '0.18',
        'T014A_Aliquota_IBS_UF' => '0.1000', 'T014A_Percentual_Reducao_IBS_UF' => '60.0000', 'T014A_Aliquota_IBS_UF_Efetiva' => '0.0400', 'T014A_Valor_IBS_UF' => '0.11', 'T014A_Valor_Diferimento_IBS_UF' => '0.02',
        'T014A_Aliquota_IBS_Municipal_Efetiva' => '0.0500', 'T014A_Aliquota_CBS_Efetiva' => '0.9000', 'T014A_Valor_CBS' => '0.12', 'T014A_Aliquota_ICMS' => '12.00',
    ),
);
foreach ($espera as $tabela => $campos) {
    // O valor vem com o espaço depois da vírgula do VALUES.
    $linha = array_map('trim', $gravado($tabela));
    foreach ($campos as $coluna => $valor) {
        exigir(trim((string) ($linha[$coluna] ?? 'AUSENTE'), "' ") === $valor, $coluna . ' do XML: ' . json_encode($linha[$coluna] ?? null));
    }
}

$inativo = (new BancoFalso())
    ->quando('C004_Cnpj', array(array('C004_Cnpj' => '11.222.333/0001-81')))
    ->quando('D006_Flag_Entrada_Saida', array(array('D006_Id' => '8')))
    ->quando('D024_Cnpj', array(array('D024_Id' => '55', 'D024_Flag_Ativo' => 'N')));
[, $resposta] = $importar($arquivo('inativo.xml', $xml()), $inativo);
exigir(($resposta['geral'] ?? '') === Importar::INATIVO && !str_contains(implode("\n", $inativo->passos), 'INSERT INTO T013 ('), 'fornecedor inativo: ' . json_encode($resposta));

foreach (glob($dados . '/nfe/xml/recebido/*') ?: array() as $item) {
    if (is_file($item)) {
        unlink($item);
    }
}
echo "ok\n";
