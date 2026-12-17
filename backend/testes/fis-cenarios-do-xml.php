<?php

// Cenários de ouro tirados dos XMLs (backend/ferramentas/cenarios-do-xml.php): um item por
// situação, com o que a nota disse de cada imposto, no formato do cenarios-fiscais.php.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$pasta = sys_get_temp_dir() . '/fx-xml-' . getmypid();
@mkdir($pasta . '/5101', 0777, true);
$nota = static fn (string $numero, string $data, string $grupo): string => '<?xml version="1.0" encoding="UTF-8"?>'
    . '<nfeProc xmlns="http://www.portalfiscal.inf.br/nfe"><NFe><infNFe Id="NFe1"><ide><nNF>' . $numero . '</nNF><dhEmi>' . $data . 'T10:00:00-03:00</dhEmi>'
    . '<tpNF>1</tpNF><finNFe>1</finNFe></ide><emit><CNPJ>99000111000191</CNPJ><CRT>3</CRT></emit>'
    . '<dest><CNPJ>99000222000172</CNPJ><enderDest><UF>PR</UF></enderDest><indIEDest>1</indIEDest></dest>'
    . '<det nItem="1"><prod><cProd>ZZ1</cProd><NCM>73181900</NCM><CFOP>5101</CFOP><vProd>649.00</vProd></prod><imposto>'
    . $grupo
    . '<IPI><cEnq>999</cEnq><IPITrib><CST>50</CST><pIPI>6.50</pIPI></IPITrib></IPI>'
    . '<PIS><PISAliq><CST>01</CST><pPIS>0.65</pPIS></PISAliq></PIS><COFINS><COFINSAliq><CST>01</CST><pCOFINS>3.00</pCOFINS></COFINSAliq></COFINS>'
    . '<IBSCBS><CST>000</CST><cClassTrib>000001</cClassTrib><gIBSCBS><gIBSUF><pIBSUF>0.1000</pIBSUF></gIBSUF><gIBSMun><pIBSMun>0.0000</pIBSMun></gIBSMun><gCBS><pCBS>0.9000</pCBS></gCBS></gIBSCBS></IBSCBS>'
    . '</imposto></det></infNFe></NFe><protNFe><infProt><cStat>100</cStat></infProt></protNFe></nfeProc>';
$diferido = '<ICMS><ICMS51><orig>1</orig><CST>51</CST><pRedBC>38.46</pRedBC><pICMS>19.50</pICMS><pDif>38.46</pDif></ICMS51></ICMS>';
$cheio = '<ICMS><ICMS00><orig>0</orig><CST>00</CST><vBC>649.00</vBC><pICMS>19.50</pICMS><vICMS>126.56</vICMS></ICMS00></ICMS>';
file_put_contents($pasta . '/5101/a.xml', $nota('100', '2026-10-01', $diferido));
file_put_contents($pasta . '/5101/b.xml', $nota('200', '2026-11-01', $diferido));
file_put_contents($pasta . '/5101/c.xml', $nota('300', '2026-11-02', $cheio));
file_put_contents($pasta . '/5101/d.xml', str_replace('<cStat>100</cStat>', '<cStat>301</cStat>', $nota('400', '2026-12-01', $cheio)));

$saida = $pasta . '/cenarios.json';
exec(PHP_BINARY . ' ' . escapeshellarg(dirname(__DIR__) . '/ferramentas/cenarios-do-xml.php') . ' ' . escapeshellarg($pasta) . ' ' . escapeshellarg($saida), $linhas, $codigo);
$json = json_decode((string) @file_get_contents($saida), true);
array_map('unlink', array_merge(glob($pasta . '/5101/*') ?: array(), array($saida)));
@rmdir($pasta . '/5101');
@rmdir($pasta);

exigir($codigo === 0 && ($json['notas'] ?? 0) === 3, 'lê só as autorizadas: ' . implode(' ', $linhas));
$cenarios = array_column($json['cenarios'], null, 'nome');
exigir(count($cenarios) === 2, 'uma por situação: ' . json_encode(array_keys($cenarios)));
$dif = $cenarios['5101 PR 1 imp ICMS51 38.46 73181900'] ?? array();
exigir(($dif['nota'] ?? '') === '200 item 1', 'fica a mais recente da situação: ' . json_encode($dif));
exigir($dif['entrada']['documento_cliente'] === '99000222000172' && $dif['entrada']['codigo_produto'] === 'ZZ1' && $dif['entrada']['valor'] === '649.00', 'entrada pelo documento: ' . json_encode($dif['entrada']));
exigir($dif['esperado']['ICMS'] === array('cst' => '151', 'aliquota' => '19.50') && $dif['esperado']['CFOP']['cst'] === '5.101', 'diferido sem valor: ' . json_encode($dif['esperado']));
$cheio = $cenarios['5101 PR 1 nac ICMS00  73181900'] ?? array();
exigir(($cheio['esperado']['ICMS']['valor'] ?? '') === '126.56' && $cheio['esperado']['IBS']['aliquota'] === '0,1000', 'cheio com valor: ' . json_encode($cheio['esperado'] ?? null));
echo "ok\n";
