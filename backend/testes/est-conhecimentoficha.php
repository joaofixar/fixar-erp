<?php

// Escrita do conhecimento (est005): ficha, XML, notas, pagar, cancelar e excluir.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Conhecimentos\Escrita;

[$status] = pedirJson('est', 'conhecimentos', 'form', permissoes: array());
exigir($status === 403, 'sem a C029 22: ' . $status);

[$status, $ficha] = pedirJson('est', 'conhecimentos', 'form', permissoes: array(22), banco: new BancoFalso());
exigir($status === 200 && in_array('T084_Numero_Conhecimento', array_column($ficha['campos'] ?? array(), 'id'), true), 'a ficha abre: ' . json_encode($ficha['campos'] ?? null));

$repetido = (new BancoFalso())->quando('fx_cte_repetido', array(array('T084_Id' => '9')));
[, $gravou] = pedirJson('est', 'conhecimentos', 'form', '', array(
    'T084_D022_Id' => '4', 'T084_Numero_Conhecimento' => '8812', 'T084_D024_Id' => '55', 'T084_D006_Id' => '8',
    'T084_Valor_Conhecimento' => '10,00', 'T084_Flag_Fechado' => 'N',
), true, array(22), $repetido);
exigir(($gravou['geral'] ?? '') === 'Este conhecimento já foi lançado! Favor verificar.', 'repetido nao grava: ' . json_encode($gravou));
foreach (array('form' => 'fx_cte_repetido', 'form/300' => 'fx_cte_abertas') as $caminho => $consulta) {
    [$rota, $registro] = explode('/', $caminho) + array(1 => '');
    $semLeitura = (new BancoFalso(array(array('T084_Id' => '300'))))->quando($consulta, static fn (): bool => false);
    [, $gravou, $banco] = pedirJson('est', 'conhecimentos', $rota, $registro === '' ? '' : 'acaoId=' . $registro, array(
        'T084_D022_Id' => '4', 'T084_Numero_Conhecimento' => '8812', 'T084_D024_Id' => '55', 'T084_D006_Id' => '8',
        'T084_Valor_Conhecimento' => '10,00', 'T084_Flag_Fechado' => 'S',
    ), true, array(22), $semLeitura);
    exigir(($gravou['geral'] ?? '') === Escrita::FALHA_LEITURA && $banco->passos === array(), $consulta . ' recusada nao grava: ' . json_encode($gravou));
}

$cab = static fn (array $sobre = array()): array => $sobre + array(
    'T084_Id' => '300', 'T084_Numero_Conhecimento' => '8812', 'T084_Valor_Conhecimento' => '100',
    'T084_D073_Id' => '2', 'D006_Flag_Gera_Contas' => 'P', 'D006_D014_Id' => '6', 'T084A_D014_Id' => '0',
    'D014_D032_Id' => '1', 'D022_Cnpj' => '11222333000181', 'T084_Data_Vencimento' => '2026-12-01',
    'T084_Flag_Cancelado' => 'N', 'T084_Flag_Fechado' => 'S',
);
$comando = static fn (string $nome, BancoFalso $banco, array $post = array()): array => pedirJson(
    'est', 'conhecimentos', 'comando/' . $nome, post: $post + array('chave' => '300'), envio: true, permissoes: array(22), banco: $banco
);

[, $pagar] = $comando('pagar', (new BancoFalso(array(array('T084_Id' => '300'))))->quando('fx_cte_cab', array($cab(array('T084_Valor_Conhecimento' => '0'))))->quando('T084_C004_Id = 3', array(array('T084_Id' => '300'))));
exigir(($pagar['geral'] ?? '') === Escrita::SEM_VALOR, 'valor zerado: ' . json_encode($pagar));
[, $pagar, $banco] = $comando('pagar', (new BancoFalso(array(array('T084_Id' => '300'))))->quando('fx_cte_cab', array($cab()))->quando('fx_cte_titulo', array(array('T015_Id' => '1')))->quando('T084_C004_Id = 3', array(array('T084_Id' => '300'))));
exigir(str_contains((string) ($pagar['geral'] ?? ''), 'Já foi gerado o título a pagar') && !str_contains(implode("\n", $banco->passos), 'INSERT INTO T015'), 'titulo existente: ' . json_encode($pagar));
[, $pagar, $banco] = $comando('pagar', (new BancoFalso(array(array('T084_Id' => '300'))))->quando('fx_cte_cab', array($cab()))->quando('fx_cte_titulo', array())->quando('fx_cte_pessoa', array(array('D024_Id' => '55')))->quando('T084_C004_Id = 3', array(array('T084_Id' => '300'))));
$passos = implode("\n", $banco->passos);
exigir(($pagar['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T015') && str_contains($passos, 'INSERT INTO T162'), 'gera o pagar: ' . $passos);
$sql = $banco->ultima('fx_cte_cab');
exigir(str_contains($sql, 'JOIN D014 ON D014_Id = IF(T084A_D014_Id > 0, T084A_D014_Id, D006_D014_Id)'), 'o grupo segue a conta do conhecimento (EST005.php:144): ' . $sql);
// O título completo (EST005.php:163-205): emissão de hoje, valor e vencimento originais, sem pagamento.
$titulo = array_values(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T015')))[0] ?? '';
$colunas = static function (string $sql): array {
    preg_match('/\((.*?)\) VALUES \((.*)\)$/s', $sql, $partes);
    preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'|NULL/", $partes[2], $valores);
    return array_combine(explode(', ', $partes[1]), $valores[1]);
};
$gravado = $colunas($titulo);
$esperado = array(
    'T015_D024_Id' => '55', 'T015_Data_Emissao' => date('Y-m-d'), 'T015_Data_Vencimento' => '2026-12-01',
    'T015_Numero_Documento' => '8812', 'T015_Numero_Duplicata' => '8812', 'T015_Valor_Duplicata' => '100',
    'T015_Valor_Juros' => '0', 'T015_Valor_Desconto' => '0', 'T015_Valor_Pago' => '0', 'T015_Valor_Total' => '100',
    'T015_Observacao' => 'Conhecimento de Transporte 8812', 'T015_Valor_Original' => '100',
    'T015_Data_Vencimento_Original' => '2026-12-01', 'T015_C004_Id' => '3', 'T015_Data_Pagamento' => '0000-00-00', 'T015_Codigo_Barras' => '',
    'T015_T084_Id' => '300', 'T015_D014_Id' => '6', 'T015_D032_Id' => '1', 'T015_D073_Id' => '2',
);
exigir($gravado == $esperado, 'o título completo: ' . json_encode($gravado));

// A CFOP que gera contas sem conta recusa mesmo com conta no conhecimento (EST005.php:139).
$pertence = static fn (BancoFalso $banco): BancoFalso => $banco->quando('T084_C004_Id = 3', array(array('T084_Id' => '300')));
[, $pagar, $banco] = $comando('pagar', $pertence((new BancoFalso())->quando('fx_cte_cab', array($cab(array('D006_D014_Id' => '0', 'T084A_D014_Id' => '9'))))));
exigir(str_contains((string) ($pagar['geral'] ?? ''), 'A CFOP gera contas a pagar e está sem uma conta definida!') && !str_contains(implode("\n", $banco->passos), 'INSERT'), 'cfop sem conta: ' . json_encode($pagar));

// A consulta que falha não vira "sem linhas": nada é gravado.
foreach (array('pagar' => 'fx_cte_titulo', 'cancelar' => 'fx_cte_titulo', 'excluir' => 'fx_cte_banco') as $nome => $consulta) {
    [, $falhou, $banco] = $comando($nome, $pertence((new BancoFalso())->quando('fx_cte_cab', array($cab()))->quando($consulta, static fn (): bool => false)));
    exigir(($falhou['geral'] ?? '') === Escrita::FALHA_LEITURA && !preg_match('/INSERT|UPDATE|DELETE/', implode("\n", $banco->passos)), $nome . ' com a consulta recusada: ' . json_encode($falhou) . implode("\n", $banco->passos));
}
[, $falhou, $banco] = $comando('cancelar', $pertence((new BancoFalso())->quando('fx_cte_cab', array($cab()))->quando('fx_cte_notas', static fn (): bool => false)));
exigir(($falhou['geral'] ?? '') === Escrita::FALHA_LEITURA && $banco->passos === array(), 'cancelar sem ler as notas: ' . json_encode($falhou));
$recusa = $pertence((new BancoFalso())->quando('fx_cte_cab', array($cab()))->quando('fx_cte_titulo', array())->quando('fx_cte_pessoa', array(array('D024_Id' => '55'))));
$recusa->recusar = array('INSERT INTO T015');
[, $falhou, $banco] = $comando('pagar', $recusa);
exigir(($falhou['geral'] ?? '') === Escrita::FALHA_TITULO && $banco->passos === array('ROLLBACK'), 'o título recusado desfaz: ' . json_encode($banco->passos));

[, $cancelou] = $comando('cancelar', (new BancoFalso(array(array('T084_Id' => '300'))))->quando('fx_cte_cab', array($cab(array('T084_Flag_Cancelado' => 'S'))))->quando('T084_C004_Id = 3', array(array('T084_Id' => '300'))));
exigir(($cancelou['geral'] ?? '') === Escrita::JA_CANCELADO, 'ja cancelado: ' . json_encode($cancelou));
[, $cancelou, $banco] = $comando('cancelar', (new BancoFalso(array(array('T084_Id' => '300'))))->quando('fx_cte_cab', array($cab()))->quando('fx_cte_titulo', array())->quando('fx_cte_notas', array())->quando('T084_C004_Id = 3', array(array('T084_Id' => '300'))));
exigir(($cancelou['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "T084_Flag_Cancelado = 'S'"), 'cancela: ' . implode("\n", $banco->passos));

[, $excluiu] = $comando('excluir', (new BancoFalso(array(array('T084_Id' => '300'))))->quando('fx_cte_banco', array(array('T019_Id' => '4')))->quando('T084_C004_Id = 3', array(array('T084_Id' => '300'))));
exigir(($excluiu['geral'] ?? '') === Escrita::COM_BANCO, 'com lancamento bancario: ' . json_encode($excluiu));
[, $excluiu, $banco] = $comando('excluir', (new BancoFalso(array(array('T084_Id' => '300'))))->quando('fx_cte_banco', array())->quando('T084_C004_Id = 3', array(array('T084_Id' => '300'))));
$passos = implode("\n", $banco->passos);
exigir(($excluiu['ok'] ?? false) === true && str_contains($passos, 'DELETE FROM T085') && str_contains($passos, 'DELETE FROM T084'), 'exclui: ' . $passos);

// Importar o XML do CT-e (EST005.php:313) e abrir o arquivo (est005/grid_func-ajax.php:15).
$pasta = sys_get_temp_dir() . '/fx-cte-teste-' . getmypid();
$dados = $pasta . '/dados';
$entregas = $pasta . '/entregas';
@mkdir($dados, 0777, true);
@mkdir($entregas, 0777, true);
$chaveCte = '35261199888777000166570010000088121000088120';
$protocoloCte = '135260000000099';
$arquivo = static function (string $nome, string $conteudo) use ($pasta): array {
    file_put_contents($pasta . '/' . $nome, $conteudo);
    return array('xml' => array('nome' => $nome, 'origem' => $pasta . '/' . $nome));
};
$xml = static function (string $dest = '11222333000181', string $prot = '<protCTe><infProt><nProt>135260000000099</nProt><chCTe>35261199888777000166570010000088121000088120</chCTe></infProt></protCTe>'): string {
    return '<?xml version="1.0" encoding="UTF-8"?><cteProc><CTe><infCte><ide><nCT>8812</nCT><mod>57</mod><serie>1</serie>'
        . '<dhEmi>2026-11-03T10:00:00-03:00</dhEmi><tpCTe>0</tpCTe><CFOP>1353</CFOP><toma3><toma>3</toma></toma3></ide>'
        . '<emit><CNPJ>99888777000166</CNPJ><xNome>TRANS</xNome></emit><rem><CNPJ>55444333000122</CNPJ></rem>'
        . '<dest><CNPJ>' . $dest . '</CNPJ></dest><vPrest><vTPrest>100.00</vTPrest></vPrest>'
        . '<imp><ICMS><ICMS00><pICMS>12.00</pICMS><vICMS>12.00</vICMS><vBC>100.00</vBC></ICMS00></ICMS></imp>'
        . '</infCte></CTe>' . $prot . '</cteProc>';
};
$bancoCte = static function (array $antes = array()): BancoFalso {
    $banco = new BancoFalso();
    foreach ($antes as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco
        ->quando('fx_cte_empresa', array(array('C004_Id' => '3', 'C004_Cnpj' => '11.222.333/0001-81')))
        ->quando(static fn (string $sql): bool => str_contains($sql, 'fx_cte_cadastro') && str_contains($sql, "'55.444.333/0001-22'"), array(array('D024_Id' => '55')))
        ->quando('fx_cte_cfop', array(array('D006_Id' => '8', 'D006_D073_Id' => '2')))
        ->quando(static fn (string $sql): bool => str_contains($sql, "'fx_cte_transp'") && str_contains($sql, "'99.888.777/0001-66'"), array(array('D022_Id' => '4')))
        ->quando('fx_cte_ja', array())
        ->quando('fx_cte_transp_d024', array(array('D024_Id' => '61')))
        ->quando('fx_cte_cidades', array(array('empresa_D020' => '500', 'empresa_D018' => '25', 'pessoa_D020' => '900', 'pessoa_D018' => '41')));
};
$importar = static fn (array $arquivos, ?BancoFalso $banco = null, array $c031 = array()): array => pedirJson(
    'est', 'conhecimentos', 'comando/importarXml', post: array('aba' => ''), envio: true, permissoes: array(22),
    banco: $banco ?? $bancoCte(), arquivos: $arquivos, dados: $dados, hardness: array('C031' => $c031 + array('diasGerarDataVencimento' => '30'))
);

[$status] = pedirJson('est', 'conhecimentos', 'comando/importarXml', post: array('aba' => ''), envio: true, permissoes: array(), banco: new BancoFalso(), arquivos: $arquivo('cte.xml', $xml()));
exigir($status === 403, 'sem a C029 22 nao importa: ' . $status);
[, $lista] = pedirJson('est', 'conhecimentos', '', 'pagina=1', permissoes: array(22), banco: new BancoFalso());
$comandoLista = $lista['comandos'][0] ?? array();
exigir(($comandoLista['nome'] ?? '') === 'importarXml' && ($comandoLista['campos'][0]['extensoes'] ?? null) === array('xml'), 'a lista importa xml: ' . json_encode($comandoLista));

$incompleto = $bancoCte();
[, $resposta] = $importar($arquivo('ruim.xml', '<cteProc></cteProc>'), $incompleto);
exigir(($resposta['geral'] ?? '') === 'Este arquivo XML não está completo, favor verificar.' && $incompleto->passos === array(), 'sem protCTe: ' . json_encode($resposta));

$semProtocolo = $bancoCte();
[, $resposta] = $importar($arquivo('sem.xml', $xml(prot: '<protCTe><infProt></infProt></protCTe>')), $semProtocolo);
exigir(($resposta['geral'] ?? '') === 'Este arquivo XML não possui protocolo de autorização, favor verificar.' && $semProtocolo->passos === array(), 'sem protocolo: ' . json_encode($resposta));

$outro = $bancoCte(array('fx_cte_empresa' => array(array('C004_Id' => '3', 'C004_Cnpj' => '00.000.000/0001-91'))));
[, $resposta] = $importar($arquivo('cnpj.xml', $xml()), $outro);
exigir(($resposta['geral'] ?? '') === 'O CNPJ do remetente: 55.444.333/0001-22 e destinatário: 11.222.333/0001-81 não conferem com o da empresa: 00.000.000/0001-91' && $outro->passos === array(), 'cnpj: ' . json_encode($resposta));

$semRemetente = $bancoCte(array('fx_cte_cadastro' => array()));
[, $resposta] = $importar($arquivo('rem.xml', $xml()), $semRemetente);
exigir(($resposta['geral'] ?? '') === 'O remetente com CNPJ 55.444.333/0001-22 não está cadastrado ou está inativo. Favor Verificar.' && $semRemetente->passos === array(), 'remetente: ' . json_encode($resposta));

$semCfop = $bancoCte(array('fx_cte_cfop' => array()));
[, $resposta] = $importar($arquivo('cfop.xml', $xml()), $semCfop);
exigir(str_contains((string) ($resposta['geral'] ?? ''), 'A CFOP 1.353 não está cadastrada') && $semCfop->passos === array(), 'cfop: ' . json_encode($resposta));

$repetido = $bancoCte(array('fx_cte_ja' => array(array('T084_Id' => '9'))));
[, $resposta] = $importar($arquivo('rep.xml', $xml()), $repetido);
exigir(($resposta['geral'] ?? '') === 'O conhecimento 8812 já foi lançado para essa transportadora. Importação cancelada!' && !str_contains(implode("\n", $repetido->passos), 'INSERT INTO T084'), 'repetido: ' . json_encode($resposta));

$gravou = $bancoCte();
[, $resposta] = $importar($arquivo('ok.xml', $xml()), $gravou);
$passos = implode("\n", $gravou->passos);
exigir(($resposta['ok'] ?? false) === true, 'importa: ' . json_encode($resposta));
exigir(str_contains($passos, 'INSERT INTO T084') && str_contains($passos, "'8812'") && str_contains($passos, "'RECEBIDA'") && str_contains($passos, $chaveCte), 'grava o conhecimento: ' . $passos);
exigir(str_contains($passos, "T084_Flag_Entrada_Saida") && str_contains($passos, "'E'") && str_contains($passos, '2026-12-03') && str_contains($passos, 'INSERT INTO T084A'), 'entrada, vencimento e tomadora: ' . $passos);
$t162 = array_values(array_filter($gravou->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T162')));
exigir($t162 !== array() && array_search('COMMIT', $gravou->passos, true) < array_search($t162[0], $gravou->passos, true), 'a T162 vem depois do commit: ' . $passos);
exigir(is_file($dados . '/cte/xml/recebido/' . $chaveCte . '-' . $protocoloCte . '.xml'), 'o xml fica em cte/xml/recebido/{chave}-{protocolo}.xml');

// Papéis, cadastros e valores da importação (EST005.php:350-1295).
$insercao = static function (BancoFalso $banco, string $tabela) use ($colunas): array {
    $sql = array_values(array_filter($banco->passos, static fn (string $passo): bool => str_starts_with($passo, 'INSERT INTO ' . $tabela . ' (')));
    return $sql === array() ? array() : $colunas($sql[0]);
};
$parte = static fn (string $tag, string $documento, string $ender = '', string $extra = ''): string => '<' . $tag . '>' . $documento . '<IE>123</IE><xNome>NOME ' . $tag . '</xNome>'
    . $extra . ($ender === '' ? '' : '<' . $ender . '><xLgr>RUA</xLgr><nro>10</nro><xBairro>CENTRO</xBairro><cMun>3550308</cMun><xMun>SAO PAULO</xMun><CEP>01001000</CEP><UF>SP</UF><fone>1133334444</fone></' . $ender . '>') . '</' . $tag . '>';
$cnpj = static fn (string $numero): string => '<CNPJ>' . $numero . '</CNPJ>';
$cte = static fn (array $com = array()): string => '<?xml version="1.0" encoding="UTF-8"?><cteProc><CTe><infCte><ide><CFOP>5353</CFOP><mod>57</mod><serie>1</serie><nCT>8812</nCT>'
    . '<dhEmi>2026-11-03T10:00:00-03:00</dhEmi><tpCTe>0</tpCTe>' . ($com['toma'] ?? '<toma3><toma>3</toma></toma3>') . '</ide>'
    . $parte('emit', $cnpj('99888777000166'), 'enderEmit') . ($com['rem'] ?? $parte('rem', $cnpj('55444333000122'), 'enderReme'))
    . ($com['exped'] ?? '') . ($com['dest'] ?? $parte('dest', $cnpj('11222333000181'), 'enderDest'))
    . '<vPrest><vTPrest>100.00</vTPrest></vPrest><imp>' . ($com['icms'] ?? '<ICMS><ICMS00><vBC>100.00</vBC><pICMS>12.00</pICMS><vICMS>12.00</vICMS></ICMS00></ICMS>') . '</imp>'
    . ($com['resto'] ?? '') . '</infCte></CTe><protCTe><infProt><chCTe>35261199888777000166570010000088121000088120</chCTe><nProt>135260000000099</nProt></infProt></protCTe></cteProc>';
$empresas = static fn (string ...$cnpjs): array => array('fx_cte_empresa' => array_map(static fn (string $c): array => array('C004_Id' => '3', 'C004_Cnpj' => $c), $cnpjs));

$recebida = $bancoCte();
[, $resposta] = $importar($arquivo('recebida.xml', $cte(array('resto' => '<infCarga><infQ><tpMed>PESO REAL</tpMed><qCarga>12.5000</qCarga></infQ></infCarga>'))), $recebida);
$t084 = $insercao($recebida, 'T084');
exigir(($resposta['ok'] ?? false) === true && $t084['T084_Tipo_Nota'] === 'RECEBIDA' && $t084['T084_Cnpj_Transportadora'] === '99.888.777/0001-66', 'recebida: ' . json_encode(array($resposta, $t084)));
exigir(array($t084['T084_D020_Id_Origem'], $t084['T084_D018_Id_Origem'], $t084['T084_D020_Id_Destino'], $t084['T084_D018_Id_Destino']) === array('900', '41', '500', '25'), 'a recebida vem da cidade do fornecedor: ' . json_encode($t084));
exigir($t084['T084_Tomador_Nome'] === 'NOME dest' && $t084['T084_Remetente_CNPJ'] === '55444333000122' && $t084['T084_Emitente_Telefone'] === '1133334444' && $t084['T084_Destinatario_Cidade'] === 'SAO PAULO', 'participantes: ' . json_encode($t084));
exigir($insercao($recebida, 'T084A')['T084A_Peso_Real'] === '12.5000' && $insercao($recebida, 'T084A')['T084A_Flag_Empresa_Tomadora'] === 'S', 'peso e tomadora: ' . json_encode($insercao($recebida, 'T084A')));
$sql = $recebida->ultima('fx_cte_cfop');
exigir(str_contains($sql, "D006_Flag_Venda_Compra_Outros IN ('TR', 'C', 'DV', 'DC')") && !str_contains($sql, 'WHERE D006_C004_Id'), 'a cfop filtra o tipo e aceita a de outra empresa: ' . $sql);

$emitida = $bancoCte($empresas('55.444.333/0001-22') + array("D024_Cpf = '123.456.789-09'" => array(array('D024_Id' => '56'))));
[, $resposta] = $importar($arquivo('emitida.xml', $cte(array(
    'toma' => '<toma3><toma>0</toma></toma3>', 'dest' => $parte('dest', '<CPF>12345678909</CPF>', 'enderDest'),
    'icms' => '<ICMS><ICMSOutraUF><vBCOutraUF>90.00</vBCOutraUF><pICMSOutraUF>7.00</pICMSOutraUF><vICMSOutraUF>6.30</vICMSOutraUF></ICMSOutraUF></ICMS>',
))), $emitida);
$t084 = $insercao($emitida, 'T084');
exigir(($resposta['ok'] ?? false) === true && $t084['T084_Tipo_Nota'] === 'EMITIDA' && $t084['T084_D024_Id'] === '56' && $t084['T084_D020_Id_Origem'] === '500', 'emitida para CPF: ' . json_encode(array($resposta, $t084)));
exigir(array($t084['T084_Valor_Base_ICMS'], $t084['T084_Aliquota_ICMS'], $t084['T084_Valor_ICMS']) === array('90.00', '7.00', '6.30'), 'ICMSOutraUF: ' . json_encode($t084));

$fora = $parte('dest', $cnpj('77666555000144'), 'enderDest');
foreach (array(
    'toma4' => array('toma' => $parte('toma4', '<toma>4</toma>' . $cnpj('11222333000181'), 'enderToma'), 'dest' => $fora),
    'expedidor' => array('toma' => '<toma3><toma>1</toma></toma3>', 'dest' => $fora, 'exped' => $parte('exped', $cnpj('11222333000181'), 'enderExped')),
) as $nome => $com) {
    $tomador = $bancoCte();
    [, $resposta] = $importar($arquivo($nome . '.xml', $cte($com)), $tomador);
    exigir(($resposta['ok'] ?? false) === true && $insercao($tomador, 'T084')['T084_Tipo_Nota'] === 'TOMADOR' && $insercao($tomador, 'T084')['T084_D024_Id'] === '55'
        && $insercao($tomador, 'T084A')['T084A_Flag_Empresa_Tomadora'] === 'S', $nome . ': ' . json_encode($resposta) . implode("\n", $tomador->passos));
    $semCadastro = $bancoCte(array('fx_cte_cadastro' => array()));
    [, $resposta] = $importar($arquivo($nome . '2.xml', $cte($com)), $semCadastro);
    exigir(str_contains((string) ($resposta['geral'] ?? ''), 'TOMADOR DE SERVIÇO') && $semCadastro->passos === array(), $nome . ' sem cadastro: ' . json_encode($resposta));
}

// Entre duas empresas do grupo, quem paga decide (EST005.php:556-572); a outra não recebe lançamento desta sessão.
$grupo = array('fx_cte_empresa' => array(array('C004_Id' => '3', 'C004_Cnpj' => '11.222.333/0001-81'), array('C004_Id' => '4', 'C004_Cnpj' => '55.444.333/0001-22')));
$entre = $bancoCte($grupo);
[, $resposta] = $importar($arquivo('grupo.xml', $cte()), $entre);
exigir(($resposta['ok'] ?? false) === true && $insercao($entre, 'T084')['T084_Tipo_Nota'] === 'RECEBIDA', 'entre empresas, paga o destinatario: ' . json_encode($resposta));
$entre = $bancoCte($grupo);
[, $resposta] = $importar($arquivo('grupo2.xml', $cte(array('toma' => '<toma3><toma>0</toma></toma3>'))), $entre);
exigir(($resposta['geral'] ?? '') === 'Este CT-e é da empresa com CNPJ 55.444.333/0001-22. Entre nela para importar.' && $entre->passos === array(), 'de outra empresa: ' . json_encode($resposta));

$nova = $bancoCte(array('fx_cte_transp_d024' => array(), 'fx_cte_transp' => array(), 'fx_cte_cidade\'' => array(array('D020_Id' => '700', 'D020_D018_Id' => '25')), 'fx_cte_pais' => array(array('D030_Id' => '30'))));
$nova->id = '88';
[, $resposta] = $importar($arquivo('nova.xml', $cte()), $nova);
$d022 = $insercao($nova, 'D022');
$d024 = $insercao($nova, 'D024');
exigir(($resposta['ok'] ?? false) === true && $d022['D022_Cnpj'] === '99.888.777/0001-66' && $d022['D022_D020_Id'] === '700' && $d022['D022_DDD_Telefone_1'] === '11' && $d022['D022_Telefone_1'] === '33334444', 'cadastra a transportadora: ' . json_encode(array($resposta, $d022)));
exigir($d024['D024_Flag_Fornecedor'] === 'S' && $d024['D024_D030_Id'] === '30' && $insercao($nova, 'T084')['T084_D022_Id'] === '88', 'e o fornecedor dela: ' . json_encode($d024));

// As notas do CT-e pela chave da NF-e (EST005.php:1370-1476): emitida, depois recebida, sem achar recusa.
$chaveNfe = '35261155444333000122550010000045211000045210';
$comNota = array('resto' => '<infCTeNorm><infDoc><infNFe><chave>' . $chaveNfe . '</chave></infNFe></infDoc></infCTeNorm>');
$recebidaCom = $bancoCte(array('fx_cte_nfe_emitida' => array(), 'fx_cte_nfe_recebida' => array(array('T013_Id' => '71', 'T013_Numero_Nota_Fiscal' => '4521', 'T013_Valor_Total' => '900.00'))));
[, $resposta] = $importar($arquivo('nota.xml', $cte($comNota)), $recebidaCom);
$t085 = $insercao($recebidaCom, 'T085');
exigir(($resposta['ok'] ?? false) === true && $t085['T085_T013_Id'] === '71' && $t085['T085_Flag_Tipo_Nota'] === 'E' && $t085['T085_Flag_Fechado'] === ''
    && $t085['T085_Chave_Acesso_Nfe'] === $chaveNfe && $t085['T085_Valor_Total_Nota'] === '900.00', 'liga a nota recebida: ' . json_encode(array($resposta, $t085)));
$emitidaCom = $bancoCte(array('fx_cte_nfe_emitida' => array(array('T007_Id' => '72', 'T007_Numero_Nota_Fiscal' => '99', 'T007_Valor_Total' => '50.00'))));
[, $resposta] = $importar($arquivo('nota.xml', $cte($comNota)), $emitidaCom);
$t085 = $insercao($emitidaCom, 'T085');
exigir(($resposta['ok'] ?? false) === true && $t085['T085_T007_Id'] === '72' && $t085['T085_Flag_Tipo_Nota'] === 'S' && $t085['T085_Flag_Fechado'] === 'S', 'liga a nota emitida: ' . json_encode($t085));
$semNota = $bancoCte();
[, $resposta] = $importar($arquivo('nota.xml', $cte($comNota)), $semNota);
exigir(str_contains((string) ($resposta['geral'] ?? ''), 'Não foi encontrada NF-e recebida ou emitida com chave de acesso ' . $chaveNfe) && $semNota->passos === array(), 'sem a nota recusa: ' . json_encode($resposta));
$tomadora = $bancoCte();
[, $resposta] = $importar($arquivo('nota.xml', $cte($comNota + array('toma' => $parte('toma4', '<toma>4</toma>' . $cnpj('11222333000181'), 'enderToma'), 'dest' => $fora))), $tomadora);
exigir(($resposta['ok'] ?? false) === true && $insercao($tomadora, 'T085') === array(), 'a tomadora importa sem a nota: ' . json_encode($resposta));

// O complementar aponta o original e herda as notas dele (EST005.php:1262-1368).
$original = '35261199888777000166570010000077771000077770';
$complementar = array('resto' => '<infCteComp><chCTe>' . $original . '</chCTe></infCteComp>');
$herda = $bancoCte(array('fx_cte_original' => array(array('T084_Id' => '290'))));
$herda->id = '301';
[, $resposta] = $importar($arquivo('comp.xml', $cte($complementar)), $herda);
$t084a = $insercao($herda, 'T084A');
exigir(($resposta['ok'] ?? false) === true && $insercao($herda, 'T084')['T084_Chave_Acesso_Cte'] === $chaveCte && $t084a['T084A_Cte_Original_Id'] === '290' && $t084a['T084A_Chave_Acesso_Cte_Original'] === $original, 'aponta o original: ' . json_encode($t084a));
$copia = array_values(array_filter($herda->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T085')));
exigir(count($copia) === 1 && str_contains($copia[0], "SELECT '301', T085_T013_Id") && str_contains($copia[0], "WHERE T085_T084_Id = '290'"), 'herda as notas: ' . json_encode($copia));
$semOriginal = $bancoCte();
[, $resposta] = $importar($arquivo('comp.xml', $cte($complementar)), $semOriginal);
exigir(($resposta['ok'] ?? false) === true && !str_contains(implode("\n", $semOriginal->passos), 'INSERT INTO T085'), 'sem o original importa sem notas: ' . json_encode($resposta));
foreach (array('fx_cte_nfe_emitida' => $comNota, 'fx_cte_nfe_recebida' => $comNota, 'fx_cte_original' => $complementar) as $consulta => $com) {
    $semLeitura = $bancoCte(array($consulta => static fn (): bool => false));
    [, $resposta] = $importar($arquivo('falha.xml', $cte($com)), $semLeitura);
    exigir(($resposta['geral'] ?? '') === Escrita::FALHA_LEITURA && $semLeitura->passos === array(), $consulta . ' recusada: ' . json_encode($resposta));
}
foreach (array(array($comNota, 'fx_cte_nfe_recebida', array(array('T013_Id' => '71'))), array($complementar, 'fx_cte_original', array(array('T084_Id' => '290')))) as [$com, $consulta, $linhas]) {
    $semGravar = $bancoCte(array($consulta => $linhas));
    $semGravar->recusar = array('INSERT INTO T085');
    [, $resposta] = $importar($arquivo('falha.xml', $cte($com)), $semGravar);
    exigir(($resposta['ok'] ?? true) === false && end($semGravar->passos) === 'ROLLBACK', 'T085 recusada: ' . json_encode($resposta));
}

// O pagar automático (EST005.php:1480-1562): só com a C031 'S' e a CFOP que gera contas a pagar.
$comPagar = static fn (string $gera = 'P', array $sobre = array(), array $antes = array()): BancoFalso => $pertence($bancoCte($antes + array(
    'fx_cte_cfop' => array(array('D006_Id' => '8', 'D006_D073_Id' => '2', 'D006_Flag_Gera_Contas' => $gera)),
    'fx_cte_cab' => array($cab($sobre)), 'fx_cte_titulo' => array(), 'fx_cte_pessoa' => array(array('D024_Id' => '61')),
)));
$auto = array('gerarPagarAutoAoImportarCTe' => 'S');
$gerou = $comPagar();
[, $resposta] = $importar($arquivo('pagar.xml', $cte()), $gerou, $auto);
$t015 = $insercao($gerou, 'T015');
exigir(($resposta['ok'] ?? false) === true && $t015['T015_D024_Id'] === '61' && $t015['T015_Data_Emissao'] === '2026-11-03' && $t015['T015_Valor_Original'] === '100', 'gera o pagar com a emissao do CT-e: ' . json_encode(array($resposta, $t015)));
$passos = implode("\n", $gerou->passos);
exigir(substr_count($passos, 'COMMIT') === 1 && strpos($passos, 'INSERT INTO T015') < strpos($passos, 'COMMIT'), 'o titulo entra na mesma transacao: ' . $passos);
foreach (array(array('P', array('gerarPagarAutoAoImportarCTe' => 'N')), array('N', $auto)) as [$gera, $c031]) {
    $semPagar = $comPagar($gera);
    [, $resposta] = $importar($arquivo('pagar.xml', $cte()), $semPagar, $c031);
    exigir(($resposta['ok'] ?? false) === true && $insercao($semPagar, 'T015') === array(), 'nao gera o pagar: ' . $gera . json_encode($c031));
}
foreach (array(
    array(Escrita::SEM_CENTRO, $comPagar('P', array('T084_D073_Id' => '0'))),
    array(Escrita::SEM_PESSOA, $comPagar('P', array(), array('fx_cte_pessoa' => array()))),
    array(Escrita::FALHA_LEITURA, $comPagar('P', array(), array('fx_cte_titulo' => static fn (): bool => false))),
) as [$frase, $recusado]) {
    [, $resposta] = $importar($arquivo('pagar.xml', $cte()), $recusado, $auto);
    exigir(($resposta['geral'] ?? '') === $frase && end($recusado->passos) === 'ROLLBACK' && !in_array('COMMIT', $recusado->passos, true), 'o pagar recusado desfaz a importacao: ' . json_encode($resposta));
}

// O banco recusa: antes da transação nada roda; dentro dela, desfaz.
foreach (array('fx_cte_empresa', 'fx_cte_cadastro', 'fx_cte_cfop', 'fx_cte_transp', 'fx_cte_ja', 'fx_cte_transp_d024') as $consulta) {
    $semLeitura = $bancoCte(array("'" . $consulta . "'" => static fn (): bool => false));
    [, $resposta] = $importar($arquivo('falha.xml', $cte()), $semLeitura);
    exigir(($resposta['geral'] ?? '') === Escrita::FALHA_LEITURA && $semLeitura->passos === array(), $consulta . ' recusada: ' . json_encode($resposta));
}
$semCidades = $bancoCte(array('fx_cte_cidades' => static fn (): bool => false));
[, $resposta] = $importar($arquivo('falha.xml', $cte()), $semCidades);
exigir(($resposta['geral'] ?? '') === Escrita::FALHA_LEITURA && $semCidades->passos === array('ROLLBACK'), 'cidades recusadas: ' . json_encode($resposta));
foreach (array('T084 ', 'T084A ') as $tabela) {
    $semGravar = $bancoCte();
    $semGravar->recusar = array('INSERT INTO ' . $tabela);
    [, $resposta] = $importar($arquivo('falha.xml', $cte()), $semGravar);
    exigir(($resposta['ok'] ?? true) === false && end($semGravar->passos) === 'ROLLBACK', $tabela . 'recusada: ' . json_encode($semGravar->passos));
}
$desvio = $bancoCte();
[, $resposta] = $importar($arquivo('desvio.xml', str_replace('<nProt>135260000000099', '<nProt>../../135', $cte())), $desvio);
exigir(($resposta['geral'] ?? '') === 'Este arquivo XML não está completo, favor verificar.' && $desvio->passos === array(), 'o protocolo não escolhe a pasta: ' . json_encode($resposta));

[, $ausente] = pedirJson('est', 'conhecimentos', 'comando/abrir', post: array('chave' => '300'), envio: true, permissoes: array(22), banco: (new BancoFalso())->quando('fx_cte_xml', array(array('T084_Chave_Acesso_Cte' => 'sem-arquivo', 'T084_Numero_Protocolo_Cte' => '0')))->quando('T084_C004_Id = 3', array(array('T084_Id' => '300'))), dados: $dados);
exigir(($ausente['geral'] ?? '') === 'XML inexistente', 'sem o arquivo: ' . json_encode($ausente));
[, $abriu] = pedirJson('est', 'conhecimentos', 'comando/abrir', post: array('chave' => '300'), envio: true, permissoes: array(22), banco: (new BancoFalso())->quando('fx_cte_xml', array(array('T084_Chave_Acesso_Cte' => $chaveCte, 'T084_Numero_Protocolo_Cte' => $protocoloCte)))->quando('T084_C004_Id = 3', array(array('T084_Id' => '300'))), dados: $dados, entregas: $entregas);
exigir(($abriu['ok'] ?? false) === true && str_contains((string) ($abriu['arquivo']['rota'] ?? ''), 'arquivo/'), 'abre o xml: ' . json_encode($abriu));

// Notas relacionadas (est005FormCadastroNotasRelacionadas, form.php:695, e a grade em grid.php:332).
$bancoNota = static fn (array $antes = array()): BancoFalso => array_reduce(
    array_keys($antes),
    static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]),
    new BancoFalso(array(array('T084_Id' => '300'))),
);
[$status] = pedirJson('est', 'conhecimentos', 'filha/notas/300', 'pagina=1', permissoes: array(), banco: $bancoNota());
exigir($status === 403, 'sem a C029 22 nao le as notas: ' . $status);
[$status, $notas, $banco] = pedirJson('est', 'conhecimentos', 'filha/notas/300', 'pagina=1', permissoes: array(22), banco: $bancoNota());
exigir($status === 200, 'as notas abrem: ' . $status . ' ' . json_encode($notas));
$rotulos = array_column($notas['colunas'] ?? array(), 'rotulo');
foreach (array('Tipo', 'Nota Fiscal', 'Valor NF', 'Valor Rateio', 'Nota Lançada', 'Frete calculado') as $rotulo) {
    exigir(in_array($rotulo, $rotulos, true), 'coluna ' . $rotulo . ': ' . json_encode($rotulos));
}
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T085_T084_Id = '300'") && str_contains($sql, 'T084_C004_Id = 3'), 'da conhecimento e da empresa: ' . $sql);
[$status, $form] = pedirJson('est', 'conhecimentos', 'filha/notas/300/form', permissoes: array(22), banco: $bancoNota());
$ids = array_column($form['campos'] ?? array(), 'id');
exigir($status === 200 && in_array('T085_Numero_Nota_Fiscal', $ids, true) && in_array('T085_Flag_Tipo_Nota', $ids, true), 'a ficha da nota: ' . json_encode($ids));

$entrada = $bancoNota();
[, $gravou, $banco] = pedirJson('est', 'conhecimentos', 'filha/notas/300/form', post: array(
    'T085_Numero_Nota_Fiscal' => '4521', 'T085_Valor_Total_Nota' => '15,00', 'T085_Flag_Tipo_Nota' => 'E',
), envio: true, permissoes: array(22), banco: $entrada);
exigir(($gravou['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'INSERT INTO T085'), 'entrada grava: ' . json_encode($gravou) . implode("\n", $banco->passos));

$ausente = $bancoNota(array('fx_cte_saida' => array()));
[, $gravou, $banco] = pedirJson('est', 'conhecimentos', 'filha/notas/300/form', post: array(
    'T085_Numero_Nota_Fiscal' => '4521', 'T085_Valor_Total_Nota' => '15,00', 'T085_Flag_Tipo_Nota' => 'S',
), envio: true, permissoes: array(22), banco: $ausente);
exigir(($gravou['geral'] ?? '') === 'Nota não encontrada!' && !str_contains(implode("\n", $banco->passos), 'INSERT INTO T085'), 'saida sem nota: ' . json_encode($gravou));

$saida = $bancoNota(array(
    'fx_cte_saida' => array(array('T007_Id' => '77')),
));
[, $gravou, $banco] = pedirJson('est', 'conhecimentos', 'filha/notas/300/form', post: array(
    'T085_Numero_Nota_Fiscal' => '4521', 'T085_Valor_Total_Nota' => '15,00', 'T085_Flag_Tipo_Nota' => 'S',
), envio: true, permissoes: array(22), banco: $saida);
$passos = implode("\n", $banco->passos);
exigir(($gravou['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T085') && str_contains($passos, 'T085_T007_Id') && str_contains($passos, "T085_Flag_Fechado = 'S'"), 'saida liga a nota e fecha: ' . $passos);

echo "ok\n";
