<?php

// Conhecimentos (est/conhecimentos), só leitura: a lista do est005GridConhecimentos
// (src/hardness3/prog/est/est005/grid.php:15-183). Entra na faixa do S.R.M. e, na visão do
// fornecedor, a lista filha segue o srm001GridConhecimentosFornecedor (srm001/grid.php:805-900).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('est', 'conhecimentos', '', 'pagina=1', permissoes: array());
exigir($status === 403, 'sem a C029 22 nao le: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T084', array(array(
        'T084_Id' => '300', 'T084_Numero_Conhecimento' => '8812', 'T084_Tipo_Nota' => 'RECEBIDA', 'Tomadora' => 'SIM',
        'T084_Data_Emissao' => '2026-11-03', 'T084_Valor_Conhecimento' => '1234.5',
    )));
[$status, $lista] = pedirJson('est', 'conhecimentos', '', 'pagina=1', permissoes: array(22), banco: $banco);
exigir($status === 200, 'com a 22 le: ' . $status . ' ' . json_encode($lista));
exigir(array_column($lista['colunas'], 'rotulo') === array(
    'Id', 'Conhecimento', 'Tipo nota', 'Tomadora', 'Emissão', 'Lançamento', 'Financeiro', 'CFOP', 'Cód', 'Transportadora',
    'Fornecedor/Cliente', 'Valor', 'Base ICMS', 'Aliq. ICMS', 'Valor ICMS', 'Valor ST', 'Base PIS', 'Aliq. PIS', 'Valor PIS',
    'Base COFINS', 'Aliq. COFINS', 'Valor COFINS', 'Notas', 'Frete calculado', 'Usuário', 'Conhec. original', 'CT-e compl.',
    'Peso base cálculo', 'Peso cubado', 'Peso real',
), 'as colunas do est005GridConhecimentos, sem as de acao: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
$linha = $lista['linhas'][0];
exigir($linha['chave'] === '300' && $linha['celulas'][3] === 'SIM' && $linha['celulas'][4] === '03/11/2026' && $linha['celulas'][11] === '1.234,50', 'a linha vem pronta: ' . json_encode($linha));
exigir($lista['incluir']['permitido'] === false, 'incluir conhecimento ainda e no Hardness');
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, 'T084_C004_Id = 3') && str_contains($sql, "T084_Flag_Entrada_Saida = 'E'") && str_contains($sql, 'GROUP BY T084_Id'), 'da empresa, so entrada (grid.php:84-86): ' . $sql);
// ADR 0049: toda coluna de valor soma; as alíquotas não.
exigir(str_contains($banco->ultima('fx_totais'), 'T084_Valor_ICMS_ST AS') && !str_contains($banco->ultima('fx_totais'), 'T084_Aliquota_ICMS AS'), 'o rodape soma os valores, sem as aliquotas: ' . $banco->ultima('fx_totais'));
exigir(!isset($lista['pedeFiltro']), 'sem filtro obrigatorio');

// A faixa do S.R.M. ganha Conhecimentos com a 22.
[, $srm] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181, 21, 22), banco: new BancoFalso());
exigir(array_column($srm['abas'] ?? array(), 'rota', 'rotulo') === array('Notas Fiscais Recebidas' => '/fx/est/notasrecebidas/', 'Conhecimentos' => '/fx/est/conhecimentos/'), 'a faixa do S.R.M.: ' . json_encode($srm['abas'] ?? null));

// Na visão do fornecedor: a lista do srm001, sem o filtro de entrada/saída e com o fornecedor.
$banco = (new BancoFalso())
    ->quando('FROM D024 WHERE', array(array('1' => '1')))
    ->quando('FROM T084', array(array('T084_Id' => '300', 'Notas' => 'Sim')));
[$status, $doFornecedor] = pedirJson('est', 'srm', 'filha/conhecimentos/55', 'pagina=1', permissoes: array(181, 22), banco: $banco);
exigir($status === 200, 'os conhecimentos do fornecedor: ' . $status . ' ' . json_encode($doFornecedor));
exigir(array_column($doFornecedor['colunas'], 'rotulo') === array(
    'Id', 'Conhecimento', 'Emissão', 'Lançamento', 'Financeiro', 'CFOP', 'Cód', 'Transportadora', 'Valor', 'ICMS', 'Fornecedor', 'Notas', 'Usuário',
), 'as colunas do srm001GridConhecimentosFornecedor: ' . json_encode(array_column($doFornecedor['colunas'], 'rotulo')));
$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T084_D024_Id = '55'") && str_contains($sql, 'T084_C004_Id = 3') && !str_contains($sql, 'T084_Flag_Entrada_Saida'), 'do fornecedor e da empresa: ' . $sql);
[$status] = pedirJson('est', 'srm', 'filha/conhecimentos/55', 'pagina=1', permissoes: array(181), banco: $banco);
exigir($status === 403, 'sem a 22 nao le os conhecimentos do fornecedor: ' . $status);

$banco = (new BancoFalso())->quando('FROM D024', array(array('D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO')));
[, $fornecedor] = pedirJson('est', 'srm', 'consulta/fornecedor', 'id=55', permissoes: array(181, 22), banco: $banco);
exigir(array_column($fornecedor['listas'], 'rotulo') === array('Conhecimentos'), 'so as listas que a pessoa pode: ' . json_encode($fornecedor['listas']));

echo "ok\n";
