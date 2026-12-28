<?php

// Notas Fiscais (ven/notas), só a lista: o ven003GridPrincipal (src/hardness3/prog/ven/ven003/grid.php:17-470).
// Ticket 01 de .scratch/vendas-notas: colunas de leitura, filtros, totais, empresa da sessão e menu.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Ir;

[$status] = pedirJson('ven', 'notas', '', 'pagina=1', permissoes: array(17));
exigir($status === 403, 'sem a C029 16 nao le: ' . $status);

$linha = array(
    'T007_Id' => '5120', 'fx_numero' => '0004521', 'fx_tipo' => 'NF-e CC-e', 'T007_Serie' => '1', 'T007_Data_Emissao' => '2026-12-03',
    'T005_Id' => '17400', 'T007_D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO FORTE LTDA', 'D024_Nome_Fantasia' => 'ACO FORTE',
    'D024_Cnpj' => '11.222.333/0001-44', 'D024_Cpf' => '', 'Contato' => 'MARIA 47-3333', 'fx_uf' => 'SC', 'fx_uf_entrega' => 'SC',
    'D006_Codigo_CFOP' => '5102', 'T007_Valor_Total_Produtos' => '1400', 'T007_Valor_Total' => '1500.5', 'fx_prazo' => '30/60',
    'T007_Data_Envio_XML' => '2026-12-03', 'fx_vendedor' => 'CARLA', 'T007_Percentual_Comissao' => '3', 'T007_Valor_Total_Comissao' => '42',
    'D021_Nome_Empresa' => '', 'T007_Percentual_Comissao_Representante' => '0', 'T007_Valor_Comissao_Representante' => '0',
    'D022_Nome_Empresa' => 'RODOVIA', 'T007_Numero_Protocolo_Nfe' => '1426', 'T007_Numero_Protocolo_Cancelamento_Nfe' => '',
    'T007_Chave_Acesso_Nfe' => '4226', 'fx_uf_faturamento' => 'SC', 'T007_Cliente_Endereco' => 'RUA A', 'T007_Cliente_Endereco_Numero' => '10',
    'T007_Cliente_Bairro' => 'CENTRO', 'T007_Cliente_CEP' => '89000-000', 'T007A_Valor_Total_Reforma' => '0',
);
$banco = static fn (): BancoFalso => (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T007', array($linha));

$comum = array(
    'Id', 'NF-e', 'Tipo', 'Série', 'Emissão', 'Pedido', 'Código', 'Razão Social', 'Nome Fantasia', 'CNPJ', 'CPF', 'Contato', 'UF', 'UF Entrega',
    'CFOP', 'Produtos', 'Total',
);
$depois = array('Mail', 'Vendedor', '%Comissão', 'Comissão', 'Representante', '%Comissão Rep.', 'Comissão Rep. R$', 'Transportadora');
$fim = array('Protocolo NFe', 'Prot. Cancel', 'Chave Acesso', 'UF Faturamento', 'Rua', 'Número', 'Bairro', 'CEP', 'Total RT');

$falso = $banco();
[$status, $lista] = pedirJson('ven', 'notas', '', 'pagina=1', permissoes: array(16), banco: $falso);
exigir($status === 200, 'com a 16 le: ' . $status . ' ' . json_encode($lista));
exigir(array_column($lista['colunas'], 'rotulo') === array_merge($comum, $depois, $fim), 'as colunas de leitura do ven003GridPrincipal: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir($lista['linhas'][0]['chave'] === '5120' && $lista['linhas'][0]['celulas'][1] === '0004521' && $lista['linhas'][0]['celulas'][4] === '03/12/2026' && $lista['linhas'][0]['celulas'][16] === '1.500,50', 'a linha vem pronta: ' . json_encode($lista['linhas'][0]));

$sql = $falso->ultima('LIMIT');
exigir(str_contains($sql, 'T007_C004_Id = 3'), 'so a empresa da sessao (grid.php:177): ' . $sql);
exigir(str_contains($sql, 'ORDER BY T007_Id DESC'), 'a mais nova primeiro');
exigir(str_contains($sql, "WHEN '6' THEN 'NF-e'") && str_contains($sql, 'FROM T199 WHERE T199_T007_Id = T007_Id'), 'o tipo do validaTipo, com a CC-e');
exigir(!str_contains($sql, 'T007_Prazos') && !str_contains($sql, 'T007_Valor_Total_ICMS'), 'sem a alcada 4, sem prazo nem impostos');
exigir(str_contains($falso->ultima('fx_totais'), 'SUM('), 'o rodape soma os valores: ' . $falso->ultima('fx_totais'));

$filtros = array_column($lista['filtros'] ?? array(), 'rotulo');
foreach (array('Cliente', 'Número', 'Emissão', 'CFOP', 'Origem', 'Cancelada', 'Tipo', 'CFOP Tipo', 'OC. Cliente', 'Transportadora') as $filtro) {
    exigir(in_array($filtro, $filtros, true), 'o filtro ' . $filtro . ' do legado: ' . json_encode($filtros));
}

// Alçada 4: prazo, impostos e o detalhe da reforma (colunaExibirNivel 4).
[, $lista] = pedirJson('ven', 'notas', '', 'pagina=1', permissoes: array(16), banco: $banco(), hardness: array('nivelAlcada' => 4));
$rotulos = array_column($lista['colunas'] ?? array(), 'rotulo');
foreach (array('Prazo', 'ICM', 'ST', 'IPI', 'PIS', 'COFINS', 'PIS Ret.', 'COFINS Ret.', 'CBS', 'IBS', 'Base CBS/IBS') as $coluna) {
    exigir(in_array($coluna, $rotulos, true), 'com a alcada 4, a coluna ' . $coluna . ': ' . json_encode($rotulos));
}

// Ticket 03: DANFE, XML e e-mail das notas marcadas.
exigir(array_column(array_filter($lista['comandos'] ?? array(), static fn (array $c): bool => ($c['onde'] ?? '') === 'selecao'), 'nome') === array('danfe', 'xml', 'email', 'cancelar', 'cce'), 'as acoes das marcadas: ' . json_encode($lista['comandos'] ?? null));

$proc = '<nfeProc versao="4.00"><NFe/><protNFe/></nfeProc>';
// As notas da empresa (Regras::pertence) e a leitura de cada uma: 1 autorizada com o XML na T007, 2 sem autorização.
$notas = static fn (): BancoFalso => (new BancoFalso())
    ->quando('SELECT T007_Id FROM T007 WHERE', static fn (string $sql): array => str_contains($sql, "T007_C004_Id = '3'") && preg_match("/T007_Id = '(1|2)'/", $sql) ? array(array('T007_Id' => '1')) : array())
    ->quando('T007_Arquivo_XML FROM T007 WHERE', static fn (string $sql): array => str_contains($sql, "T007_Id = '1'")
        ? array(array('T007_Id' => '1', 'T007_Numero_Nota_Fiscal' => '4521', 'T007_Chave_Acesso_Nfe' => '42261211222333000144550010000045211000045210', 'T007_Numero_Protocolo_Nfe' => '142260000000001', 'T007_Data_Emissao' => '2026-12-03', 'T007_Arquivo_XML' => $proc))
        : array(array('T007_Id' => '2', 'T007_Numero_Nota_Fiscal' => '4522', 'T007_Chave_Acesso_Nfe' => '', 'T007_Numero_Protocolo_Nfe' => '', 'T007_Data_Emissao' => '2026-12-03', 'T007_Arquivo_XML' => '')))
    ->quando('FROM T007 LEFT JOIN D024', array(array('T007_Id' => '2', 'T007_C004_Id' => '3', 'T007_D024_Id' => '55', 'T007_Numero_Protocolo_Nfe' => '')));
$entregas = sys_get_temp_dir() . '/fx-ven-notas-' . getmypid();
@mkdir($entregas, 0777, true);

[, $r] = pedirJson('ven', 'notas', 'comando/xml', post: array('chaves' => array('1', '2'), 'aba' => ''), envio: true, permissoes: array(16), banco: $notas(), entregas: $entregas);
exigir(($r['ok'] ?? null) === true && ($r['arquivo']['nome'] ?? '') === 'xml_nfe.zip', 'o zip do XML: ' . json_encode($r));
$entregue = Fx\Framework\Servico\Entrega::tirar($entregas, basename(rtrim((string) ($r['arquivo']['rota'] ?? ''), '/')));
$zip = tempnam(sys_get_temp_dir(), 'fx');
file_put_contents($zip, (string) ($entregue['conteudo'] ?? ''));
$aberto = new ZipArchive();
exigir($aberto->open($zip) === true, 'o zip abre');
exigir($aberto->getFromName('NFe42261211222333000144550010000045211000045210-procNFe.xml') === $proc, 'o nfeProc da autorizada');
exigir(str_contains((string) $aberto->getFromName('erros.txt'), 'Nota 4522: sem XML autorizado.'), 'a sem autorizacao vai no erros.txt');
$aberto->close();
unlink($zip);

[, $r] = pedirJson('ven', 'notas', 'comando/xml', post: array('chaves' => array('2'), 'aba' => ''), envio: true, permissoes: array(16), banco: $notas());
exigir(($r['ok'] ?? null) === false && str_contains((string) ($r['geral'] ?? ''), 'Nenhuma das notas marcadas') && !isset($r['arquivo']), 'sem XML nenhum, avisa: ' . json_encode($r));

[, $r] = pedirJson('ven', 'notas', 'comando/danfe', post: array('chaves' => array('2'), 'aba' => ''), envio: true, permissoes: array(16), banco: $notas());
exigir(($r['ok'] ?? null) === false && str_contains((string) ($r['geral'] ?? ''), 'Nota 2:') && !isset($r['arquivo']), 'DANFE de nota sem autorizacao, avisa: ' . json_encode($r));

[, $r] = pedirJson('ven', 'notas', 'comando/email', post: array('chaves' => array('2'), 'aba' => ''), envio: true, permissoes: array(16), banco: $notas());
exigir(($r['ok'] ?? null) === false && str_contains((string) ($r['geral'] ?? ''), 'Nota 2: ' . Fx\Dominio\Fiscal\Nfe\EmailDaNota::SEM_AUTORIZACAO), 'e-mail de nota sem autorizacao, avisa: ' . json_encode($r));

[, $r] = pedirJson('ven', 'notas', 'comando/xml', post: array('chaves' => array('9'), 'aba' => ''), envio: true, permissoes: array(16), banco: $notas());
exigir(($r['ok'] ?? null) !== true && !isset($r['arquivo']), 'nota de outra empresa nao sai: ' . json_encode($r));
[$status] = pedirJson('ven', 'notas', 'comando/xml', post: array('chaves' => array('1'), 'aba' => ''), envio: true, permissoes: array(17), banco: $notas());
exigir($status === 403, 'sem a C029 16, recusa: ' . $status);

// Ticket 04: o Cancelar pede a C029 169 e uma nota só; as recusas vêm do Cancelamento.
[, $r] = pedirJson('ven', 'notas', 'comando/cancelar', post: array('chaves' => array('1'), 'aba' => '', 'motivo' => 'Pedido digitado em duplicidade'), envio: true, permissoes: array(16), banco: $notas());
exigir(($r['ok'] ?? null) !== true && str_contains(json_encode($r, JSON_UNESCAPED_UNICODE), Fx\Framework\Json\Desenho::SEM_PERMISSAO_DO_COMANDO), 'sem a C029 169, recusa o cancelar: ' . json_encode($r));
[, $r] = pedirJson('ven', 'notas', 'comando/cancelar', post: array('chaves' => array('1', '2'), 'aba' => '', 'motivo' => 'Pedido digitado em duplicidade'), envio: true, permissoes: array(16, 169), banco: $notas());
exigir(($r['ok'] ?? null) === false && ($r['geral'] ?? '') === Fx\Prog\Ven\Notas\Acoes::UMA_NOTA, 'uma nota so: ' . json_encode($r));
$cancelada = $notas()->quando('FROM T007 LEFT JOIN C004', array(array('T007_Id' => '1', 'T007_Flag_Cancelada' => 'S', 'T007_Flag_ACP' => '6')));
[, $r] = pedirJson('ven', 'notas', 'comando/cancelar', post: array('chaves' => array('1'), 'aba' => '', 'motivo' => 'Pedido digitado em duplicidade'), envio: true, permissoes: array(16, 169), banco: $cancelada);
exigir(($r['ok'] ?? null) === false && ($r['geral'] ?? '') === Fx\Dominio\Fiscal\Nfe\Cancelamento::JA_CANCELADA, 'ja cancelada: ' . json_encode($r));

// Ticket 05: o Inutilizar fica na lista, com a faixa; a recusa vem da Inutilizacao, antes da Sefaz.
exigir(in_array('inutilizar', array_column(array_filter($lista['comandos'] ?? array(), static fn (array $c): bool => ($c['onde'] ?? '') === 'lista'), 'nome'), true), 'o inutilizar na lista');
[, $r] = pedirJson('ven', 'notas', 'comando/inutilizar', post: array('aba' => '', 'serie' => '1', 'inicial' => '9', 'final' => '5', 'justificativa' => 'Numeracao pulada por falha'), envio: true, permissoes: array(16), banco: $notas());
exigir(($r['ok'] ?? null) === false && ($r['geral'] ?? '') === Fx\Dominio\Fiscal\Nfe\Inutilizacao::FAIXA, 'faixa invertida: ' . json_encode($r));

// Ticket 06: a CC-e é de uma nota só; a recusa vem da CartaDeCorrecao, antes da Sefaz.
[, $r] = pedirJson('ven', 'notas', 'comando/cce', post: array('chaves' => array('1', '2'), 'aba' => '', 'correcao' => 'Corrige o endereco de entrega'), envio: true, permissoes: array(16), banco: $notas());
exigir(($r['geral'] ?? '') === Fx\Prog\Ven\Notas\Acoes::UMA_NOTA, 'cce de uma nota so: ' . json_encode($r));
[, $r] = pedirJson('ven', 'notas', 'comando/cce', post: array('chaves' => array('1'), 'aba' => '', 'correcao' => 'Corrige o endereco de entrega'), envio: true, permissoes: array(16), banco: $cancelada);
exigir(($r['geral'] ?? '') === Fx\Dominio\Fiscal\Nfe\CartaDeCorrecao::CANCELADA, 'cce de nota cancelada: ' . json_encode($r));

// Ticket 07: a ficha só de leitura, com o cabeçalho e as listas presas à nota.
$ficha = (new BancoFalso())
    ->quando('AS NoPortal', array(array('T007_Flag_ACP' => '6', 'T007_Flag_Cancelada' => 'N', 'T007_Flag_Inutilizado' => 'N', 'T007_Numero_Protocolo_Nfe' => '142260000000001',
        'T007_Numero_Recibo_Nfe' => '', 'T007_Chave_Acesso_Nfe' => '', 'T007_Flag_Travar_Nota' => 'S', 'T007_Flag_Analise_Credito' => '0', 'NoPortal' => '0')))
    ->quando('SELECT T007_Id FROM T007 WHERE', array(array('T007_Id' => '1')))
    ->quando('AS Cartas', array(array('T007_Numero_Nota_Fiscal' => '4521', 'T007_Valor_Total' => '1500', 'T007_Flag_Cancelada' => 'N', 'T007_Flag_Inutilizado' => 'N',
        'T007_Numero_Protocolo_Nfe' => '142260000000001', 'T007_Flag_ACP' => '6', 'D024_Nome_Empresa' => 'ACME LTDA', 'D024_Cnpj' => '11.222.333/0001-44', 'D024_Cpf' => '', 'Cartas' => '1')))
    ->quando('FROM T007', array(array('T007_Id' => '1', 'T007_Numero_Nota_Fiscal' => '4521', 'T007_Flag_ACP' => '6', 'T007_Valor_Total' => '1500')));
[$status, $r] = pedirJson('ven', 'notas', 'form', 'acaoId=1', permissoes: array(16), banco: $ficha);
exigir($status === 200 && ($r['gravar']['permitido'] ?? true) === false, 'a ficha nao grava: ' . $status . ' ' . json_encode($r['gravar'] ?? null));
exigir(($r['cabecalho']['titulo'] ?? '') === 'Nota 4521 · ACME LTDA' && ($r['cabecalho']['selos'] ?? null) === array('Autorizada', 'CC-e'), 'o cabecalho: ' . json_encode($r['cabecalho'] ?? null));
exigir(str_contains(json_encode($r['cabecalho']['resumo'] ?? null, JSON_UNESCAPED_UNICODE), '1.500,00'), 'o total no cabecalho');
exigir(array_column($r['filhas'] ?? array(), 'id') === array('produtos', 'parcelas', 'referencias', 'receber', 'cce'), 'as listas da ficha: ' . json_encode($r['filhas'] ?? null));
foreach (array('produtos' => array('FROM T008', 'T008_T007_Id'), 'parcelas' => array('FROM T118', 'T118_T007_Id'), 'referencias' => array('FROM T132', 'T132_T007_Id'), 'receber' => array('FROM T002', 'T002_T007_Id'), 'cce' => array('FROM T199', 'T199_T007_Id')) as $filha => [$tabela, $coluna]) {
    [$status, , $b] = pedirJson('ven', 'notas', 'filha/' . $filha . '/1', permissoes: array(16), banco: $ficha);
    exigir($status === 200 && str_contains($b->ultima($tabela), $coluna), 'a lista ' . $filha . ' recorta pela nota: ' . $status . ' ' . $b->ultima($tabela));
}
[$status] = pedirJson('ven', 'notas', 'filha/produtos/1', permissoes: array(17), banco: $ficha);
exigir($status === 403, 'sem a C029 16, a lista da ficha recusa: ' . $status);

$menu = require dirname(__DIR__) . '/menu/entradas.php';
$nova = array_values(array_filter($menu, static fn (array $e): bool => ($e['tela'] ?? '') === 'ven/notas'));
exigir(count($nova) === 1 && $nova[0]['c029'] === 16 && $nova[0]['grupo'] === 'Vendas', 'o menu tem a Notas Fiscais (nova): ' . json_encode($nova));
exigir((Ir::resolver($menu, 'NFS', static fn () => null)['dados']['acao'] ?? '') !== '', 'a NFS antiga continua no Hardness ate as acoes migrarem');

echo "ok\n";
