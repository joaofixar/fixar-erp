<?php

// Tira cenários de ouro dos XMLs de NF-e autorizadas (nfeProc): cada item vira uma entrada
// (emitente, destinatário, cProd, data, valor) e o que a nota disse de cada imposto. Para não
// conferir milhares de itens iguais, fica um item por situação: CFOP, UF, indicador de IE,
// origem nacional/importada, grupo do ICMS, redução e NCM (o mais recente de cada).
//
//   php backend/ferramentas/cenarios-do-xml.php <pasta com os XMLs> <saida.json>
//
// Só notas de saída normais (tpNF 1, finNFe 1) e autorizadas (cStat 100/150). A saída vai para
// ferramentas/cenarios-fiscais.php. Lembrete: o XML diz o que o sistema calculou na época, não
// necessariamente o certo; diferença é ponto para conferir, não erro certo do cálculo novo.

if (PHP_SAPI !== 'cli' || !isset($argv[2])) {
    fwrite(STDERR, "uso: php cenarios-do-xml.php <pasta> <saida.json>\n");
    exit(1);
}

$iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($argv[1], FilesystemIterator::SKIP_DOTS));
$situacoes = array();
$lidos = 0;
foreach ($iterador as $arquivo) {
    if (strtolower($arquivo->getExtension()) !== 'xml') {
        continue;
    }
    $xml = @simplexml_load_file($arquivo->getPathname());
    if ($xml === false) {
        continue;
    }
    $xml->registerXPathNamespace('n', 'http://www.portalfiscal.inf.br/nfe');
    $inf = $xml->xpath('//n:infNFe')[0] ?? null;
    $prot = (string) ($xml->xpath('//n:protNFe/n:infProt/n:cStat')[0] ?? '');
    if ($inf === null || (string) $inf->ide->tpNF !== '1' || (string) $inf->ide->finNFe !== '1' || !in_array($prot, array('100', '150'), true)) {
        continue;
    }
    $lidos++;
    $data = substr((string) $inf->ide->dhEmi, 0, 10);
    $dest = $inf->dest;
    foreach ($inf->det as $det) {
        $p = $det->prod;
        $im = $det->imposto;
        $icms = null;
        foreach ($im->ICMS->children() as $grupo) {
            $icms = $grupo;
        }
        if ($icms === null) {
            continue;
        }
        $grupoIcms = $icms->getName();
        $orig = (string) $icms->orig;
        $chave = implode('|', array((string) $p->CFOP, (string) $dest->enderDest->UF, (string) $dest->indIEDest,
            in_array($orig, array('1', '2', '3', '8'), true) ? 'imp' : 'nac', $grupoIcms, (string) $icms->pRedBC, (string) $p->NCM));
        if (isset($situacoes[$chave]) && $situacoes[$chave]['data'] >= $data) {
            continue;
        }
        $limpo = (string) $p->vFrete === '' && (string) $p->vDesc === '' && (string) $p->vOutro === '' && (string) $p->vSeg === '';
        $cfop = (string) $p->CFOP;
        $esperado = array('CFOP' => array('cst' => substr($cfop, 0, 1) . '.' . substr($cfop, 1)));
        $cst = (string) ($icms->CST ?? '') !== '' ? $orig . (string) $icms->CST : (string) $icms->CSOSN;
        $esperado['ICMS'] = array('cst' => $cst, 'aliquota' => (string) $icms->pICMS === '' ? '0' : (string) $icms->pICMS);
        // Valor do ICMS só onde a conta é direta: sem diferimento e sem frete/desconto no item.
        if ($limpo && in_array($grupoIcms, array('ICMS00', 'ICMS20', 'ICMS10', 'ICMS70'), true)) {
            $esperado['ICMS']['valor'] = (string) $icms->vICMS;
        }
        $esperado['ST'] = array('cst' => in_array($grupoIcms, array('ICMS10', 'ICMS70', 'ICMS30'), true) ? 'sim' : 'não');
        if ((string) $icms->pMVAST !== '') {
            $esperado['ST']['aliquota'] = (string) $icms->pMVAST;
        }
        if (isset($im->ICMSUFDest)) {
            $esperado['DIFAL'] = array('aliquota' => (string) $im->ICMSUFDest->pICMSUFDest);
        }
        foreach (isset($im->IPI) ? $im->IPI->children() : array() as $ipi) {
            if ($ipi->getName() === 'IPITrib') {
                $esperado['IPI'] = array('cst' => (string) $ipi->CST, 'aliquota' => (string) $ipi->pIPI);
            } elseif ($ipi->getName() === 'IPINT') {
                $esperado['IPI'] = array('cst' => (string) $ipi->CST);
            }
        }
        foreach (array('PIS' => 'pPIS', 'COFINS' => 'pCOFINS') as $imposto => $campo) {
            foreach ($im->{$imposto}->children() as $g) {
                $esperado[$imposto] = array('cst' => (string) $g->CST) + ((string) $g->{$campo} !== '' ? array('aliquota' => (string) $g->{$campo}) : array());
            }
        }
        if (isset($im->IBSCBS)) {
            $g = $im->IBSCBS->gIBSCBS;
            $esperado['CBS'] = array('cst' => (string) $im->IBSCBS->CST, 'aliquota' => (string) ($g->gCBS->pCBS ?? '0'));
            $esperado['IBS'] = array('cst' => (string) $im->IBSCBS->cClassTrib,
                'aliquota' => number_format((float) ($g->gIBSUF->pIBSUF ?? 0) + (float) ($g->gIBSMun->pIBSMun ?? 0), 4, ',', ''));
        }
        $situacoes[$chave] = array(
            'nome' => str_replace('|', ' ', $chave),
            'nota' => (string) $inf->ide->nNF . ' item ' . $det['nItem'],
            'data' => $data,
            'entrada' => array(
                'emitente' => (string) $inf->emit->CNPJ,
                // CPF é dado pessoal: vai só o hash, que o Simulacao::resolver compara com SHA2 na base.
                'documento_cliente' => (string) ($dest->CNPJ ?? '') !== '' ? (string) $dest->CNPJ : 'sha256:' . hash('sha256', (string) $dest->CPF),
                'codigo_produto' => (string) $p->cProd,
                'chave' => substr((string) $inf['Id'], 3),
                'documento' => '6',
                'data' => $data,
                'valor' => (string) $p->vProd,
                'origem' => $orig,
            ),
            'esperado' => $esperado,
        );
    }
}
ksort($situacoes);
$cenarios = array_values(array_map(static function (array $s): array {
    unset($s['data']);
    return $s;
}, $situacoes));
file_put_contents($argv[2], json_encode(array('origem' => 'XMLs de NF-e autorizadas', 'notas' => $lidos, 'cenarios' => $cenarios), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
echo $lidos . ' nota(s) lida(s), ' . count($cenarios) . " situação(ões) em {$argv[2]}\n";
