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
exigir(($lista['semIncluir'] ?? null) === true, 'o Incluir fica na tela antiga: ' . json_encode($lista['semIncluir'] ?? null));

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

$menu = require dirname(__DIR__) . '/menu/entradas.php';
$nova = array_values(array_filter($menu, static fn (array $e): bool => ($e['tela'] ?? '') === 'ven/notas'));
exigir(count($nova) === 1 && $nova[0]['c029'] === 16 && $nova[0]['grupo'] === 'Vendas', 'o menu tem a Notas Fiscais (nova): ' . json_encode($nova));
exigir((Ir::resolver($menu, 'NFS', static fn () => null)['dados']['acao'] ?? '') !== '', 'a NFS antiga continua no Hardness ate as acoes migrarem');

echo "ok\n";
