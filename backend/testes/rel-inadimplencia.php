<?php

// Relatório Inadimplência (rel/inadimplencia; prog/rel/fin/grid.php:1306, C029 162): os títulos a
// receber da empresa por mês de emissão da nota, em valor e em percentual do vendido.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

[$status] = pedirJson('rel', 'inadimplencia', '', 'pagina=1', permissoes: array(227));
exigir($status === 403, 'sem a C029 162 nao le');

$banco = (new BancoFalso())
    ->quando('fx_totais', array(array('1000.00', '600.00', '400.00', '100.00')))
    ->quando('LIMIT', array(array('Chave' => '2026-11', 'Mes' => '11/2026', 'Vendido' => '1000.00', 'Recebido' => '600.00', 'P_Recebido' => '60.000000', 'Receber' => '400.00', 'P_Receber' => '40.000000', 'Atrasado' => '100.00', 'P_Atrasado' => '10.000000')));
[$status, $lista] = pedirJson('rel', 'inadimplencia', '', 'pagina=1', permissoes: array(162), banco: $banco);
$sql = $banco->ultima('LIMIT');
$colunas = $lista['colunas'] ?? array();
exigir($status === 200 && array_column($colunas, 'rotulo') === array('Mês', 'Vendido R$', 'Recebido R$', '% Recebido', 'Receber R$', '% Receber', 'Atrasado R$', '% Atrasado'), 'as colunas do legado: ' . json_encode($colunas));
exigir(($lista['linhas'][0]['celulas'] ?? null) === array('11/2026', '1.000,00', '600,00', '60,00', '400,00', '40,00', '100,00', '10,00'), 'o mês: ' . json_encode($lista['linhas'] ?? null));
exigir(str_contains($sql, "T002_C004_Id = 3") && str_contains($sql, "T002_Flag_Cancelada, 'N') <> 'S'") && str_contains($sql, 'T002_T002_Id_Agrupado <= 0'), 'da empresa, sem cancelado nem agrupado: ' . $sql);

// O total fica na mesma empresa das linhas; percentual não se soma.
exigir(array_column($colunas, 'total', 'rotulo') === array('Vendido R$' => '1.000,00', 'Recebido R$' => '600,00', 'Receber R$' => '400,00', 'Atrasado R$' => '100,00'), 'o rodapé soma só os valores: ' . json_encode($colunas));
exigir(str_contains($banco->ultima('fx_totais'), 'T002_C004_Id = 3'), 'o total é da empresa: ' . $banco->ultima('fx_totais'));

exigir(array_column($lista['filtros'] ?? array(), 'rotulo') === array('Emissão', 'Cliente', 'Vendedor', 'Estado', 'Cidade'), 'os filtros: ' . json_encode($lista['filtros'] ?? null));
exigir(($lista['inclui'] ?? false) === false, 'relatório não inclui');

// O vendedor de fato só vê os títulos dos clientes dele.
$banco = (new BancoFalso())->quando('SELECT C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V')));
pedirJson('rel', 'inadimplencia', '', 'pagina=1', permissoes: array(162), banco: $banco);
exigir(str_contains($banco->ultima('LIMIT'), 'D024_C007_Vendedor_Interno = 7') && str_contains($banco->ultima('fx_totais'), 'D024_C007_Vendedor_Interno = 7'), 'a carteira vale na lista e no total: ' . $banco->ultima('LIMIT'));

echo "ok\n";
