<?php

// O S.R.M. (est/srm): a lista de fornecedores com notas recebidas, a do srm001GridFornecedores
// (src/hardness3/prog/srm/srm001/grid.php:2036-2226), pela C029 181.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Tela as Rota;

[$status] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array());
exigir($status === 403, 'sem a C029 181 nao le: ' . $status);

$banco = (new BancoFalso())
    ->quando('fx_contagem', array(array('COUNT(*)' => '1')))
    ->quando('FROM T013', array(array(
        'D024_Id' => '55', 'D024_Nome_Empresa' => 'ACO FORTE LTDA', 'Cidade' => 'JOINVILLE/SC',
        'D024_Cnpj' => '12345678000199', 'Total' => '10.500,00',
    )));
$query = 'pagina=1&' . rawurlencode('D024_Nome_Empresa, D024_Nome_Fantasia') . '=aco'
    . '&T013_Data_Emissao[0]=01/11/2026&T013_Data_Emissao[1]=30/11/2026';
[$status, $lista] = pedirJson('est', 'srm', '', $query, permissoes: array(181), banco: $banco);
exigir($status === 200, 'com a 181 le: ' . $status . ' ' . json_encode($lista));
exigir(array_column($lista['colunas'], 'rotulo') === array('Código', 'Razão social', 'Cidade/UF', 'CNPJ', 'Total R$'), 'as colunas do srm001GridFornecedores: ' . json_encode(array_column($lista['colunas'], 'rotulo')));
exigir($lista['linhas'][0]['chave'] === '55' && $lista['linhas'][0]['celulas'][4] === '10.500,00', 'a linha vem pronta: ' . json_encode($lista['linhas'][0]));

$sql = $banco->ultima('LIMIT');
exigir(str_contains($sql, "T013_Numero_Nota_Fiscal != ''") && str_contains($sql, "T013_Flag_Cancelada != 'S'"), 'so notas numeradas e nao canceladas (grid.php:2073-2074): ' . $sql);
exigir(str_contains($sql, 'GROUP BY D024_Id') && str_contains($sql, 'ORDER BY D024_Nome_Empresa'), 'um fornecedor por linha, pela razao social');
exigir(str_contains($sql, "(D024_Nome_Empresa LIKE '%aco%' OR D024_Nome_Fantasia LIKE '%aco%')"), 'o filtro fornecedor cobre razao e fantasia');
exigir(str_contains($sql, "T013_Data_Emissao >= '2026-11-01'") && str_contains($sql, "T013_Data_Emissao <= '2026-11-30"), 'o periodo filtra a emissao da nota');
exigir(str_contains($sql, 'T013_C004_Id = 3'), 'so as notas da empresa da sessao: ' . $sql);
exigir(!str_contains($sql, 'C007_Id ='),'fora do perfil 26 ve todos os fornecedores');

// Perfil 26 (vendedor) vê só os fornecedores dele (grid.php:2061-2072).
$banco = new BancoFalso();
// O pedirJson não passa o perfil: a rota direto.
Rota::atender(true, $banco, '', 'pagina=1&' . rawurlencode('D024_Nome_Empresa, D024_Nome_Fantasia') . '=aco', permissoes: array(181), modulo: 'est', tela: 'srm', perfil: 26, usuario: 7, hardness: array('empresaAtual' => 3), formato: 'json');
exigir(str_contains($banco->ultima('LIMIT'), 'C007_Id = 7'), 'o perfil 26 ve so os fornecedores do proprio vendedor: ' . $banco->ultima('LIMIT'));

// Filtro obrigatório (grid.php:2039): sem filtro, a lista não consulta a T013.
$banco = new BancoFalso();
[$status, $lista] = pedirJson('est', 'srm', '', 'pagina=1', permissoes: array(181), banco: $banco);
exigir($status === 200 && $banco->ultima('FROM T013') === '', 'sem filtro nao le a base: ' . json_encode($lista));

echo "ok\n";
