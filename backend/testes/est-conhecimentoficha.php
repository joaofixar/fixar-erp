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
$colunasT015 = static function (string $sql): array {
    preg_match('/\((.*?)\) VALUES \((.*)\)$/s', $sql, $partes);
    return array_combine(explode(', ', $partes[1]), str_getcsv($partes[2], ',', "'", ''));
};
$gravado = array_map('trim', $colunasT015(str_replace("', '", "','", $titulo)));
$esperado = array(
    'T015_D024_Id' => '55', 'T015_Data_Emissao' => date('Y-m-d'), 'T015_Data_Vencimento' => '2026-12-01',
    'T015_Numero_Documento' => '8812', 'T015_Numero_Duplicata' => '8812', 'T015_Valor_Duplicata' => '100',
    'T015_Valor_Juros' => '0', 'T015_Valor_Desconto' => '0', 'T015_Valor_Pago' => '0', 'T015_Valor_Total' => '100',
    'T015_Observacao' => 'Conhecimento de Transporte 8812', 'T015_Valor_Original' => '100',
    'T015_Data_Vencimento_Original' => '2026-12-01', 'T015_C004_Id' => '3', 'T015_Data_Pagamento' => '0000-00-00',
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
        ->quando('fx_cte_empresa', array(array('C004_Cnpj' => '11.222.333/0001-81')))
        ->quando(static fn (string $sql): bool => str_contains($sql, 'fx_cte_cadastro') && str_contains($sql, "'55.444.333/0001-22'"), array(array('D024_Id' => '55')))
        ->quando('fx_cte_cfop', array(array('D006_Id' => '8', 'D006_D073_Id' => '2')))
        ->quando(static fn (string $sql): bool => str_contains($sql, 'fx_cte_transp') && str_contains($sql, "'99.888.777/0001-66'"), array(array('D022_Id' => '4')))
        ->quando('fx_cte_ja', array());
};
$importar = static fn (array $arquivos, ?BancoFalso $banco = null): array => pedirJson(
    'est', 'conhecimentos', 'comando/importarXml', post: array('aba' => ''), envio: true, permissoes: array(22),
    banco: $banco ?? $bancoCte(), arquivos: $arquivos, dados: $dados, hardness: array('C031' => array('diasGerarDataVencimento' => '30'))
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

$outro = $bancoCte(array('fx_cte_empresa' => array(array('C004_Cnpj' => '00.000.000/0001-91'))));
[, $resposta] = $importar($arquivo('cnpj.xml', $xml()), $outro);
exigir(($resposta['geral'] ?? '') === 'O CNPJ do remetente: 55.444.333/0001-22 e destinatário: 11.222.333/0001-81 não conferem com o da empresa: 00.000.000/0001-91' && $outro->passos === array(), 'cnpj: ' . json_encode($resposta));

$semRemetente = $bancoCte(array('fx_cte_cadastro' => array()));
[, $resposta] = $importar($arquivo('rem.xml', $xml()), $semRemetente);
exigir(($resposta['geral'] ?? '') === 'O remetente com CNPJ 55.444.333/0001-22 não está cadastrado ou está inativo. Favor Verificar.' && $semRemetente->passos === array(), 'remetente: ' . json_encode($resposta));

$semCfop = $bancoCte(array('fx_cte_cfop' => array()));
[, $resposta] = $importar($arquivo('cfop.xml', $xml()), $semCfop);
exigir(str_contains((string) ($resposta['geral'] ?? ''), 'A CFOP 1.353 não está cadastrada') && $semCfop->passos === array(), 'cfop: ' . json_encode($resposta));

$semTransp = $bancoCte(array('fx_cte_transp' => array()));
[, $resposta] = $importar($arquivo('transp.xml', $xml()), $semTransp);
exigir(($resposta['geral'] ?? '') === 'A transportadora do CT-e não está cadastrada.' && $semTransp->passos === array(), 'transportadora: ' . json_encode($resposta));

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
