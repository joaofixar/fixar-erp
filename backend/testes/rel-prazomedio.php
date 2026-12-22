<?php

// Relatório Prazo médio (rel/prazomedio; prog/rel/ven/grid.php:696 e :865, C029 195): dias entre a
// emissão e o recebimento, ou o vencimento, por cliente e mês da nota, ponderados pelo valor do título.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);
$pedir = static function (string $aba, array $filtro, ?BancoFalso $banco = null): array {
    $banco ??= new BancoFalso();
    [$status, $lista] = pedirJson('rel', 'prazomedio', $aba === '' ? '' : 'lista/' . $aba, 'pagina=1&' . http_build_query($filtro), permissoes: array(195), banco: $banco);
    return array($banco->ultima('FROM D024'), $lista, $status, $banco);
};
$periodo = array('Periodo' => '15/10/2026..30/11/2026');

[$status] = pedirJson('rel', 'prazomedio', '', 'pagina=1', permissoes: array(164));
exigir($status === 403, 'sem a C029 195 nao le');

foreach (array('' => 'T002_Data_Recebimento', 'vencimento' => 'T002_Data_Vencimento') as $aba => $data) {
    [$sql, , , $banco] = $pedir($aba, array('D018_UF' => 'SP'));
    exigir(str_contains($sql, '1 = 0') && $banco->ultima('SELECT DISTINCT') === '', "{$aba}: só com a UF, vem vazio e não lê as notas: " . $sql);
    [$sql, $lista, $status, $banco] = $pedir($aba, array());
    exigir($status === 200 && ($lista['pedeFiltro'] ?? false) === true && $sql === '' && $banco->ultima('FROM T007') === '', "{$aba}: sem período não lê: " . $sql);
    exigir(array_column($lista['filtros'], 'rotulo') === array('Vendas', 'Vendedor', 'Supervisor', 'Supervisor 2', 'Cliente', 'Bairro', 'Cidade', 'UF'), "{$aba}: os filtros: " . $texto($lista['filtros']));

    $banco = (new BancoFalso())
        ->quando('SELECT DISTINCT', array(array('Mes' => '202610'), array('Mes' => '202611')))
        ->quando('FROM D024', array(array('D024_Id' => '9', 'D024_Nome_Empresa' => 'ACME', 'Prazo_202610' => '28.50', 'Prazo_202611' => null, 'Prazo_Total' => '28.50')));
    $filtro = array('Vendedor.C007_Primeiro_Nome' => 'ana', 'Supervisor.C007_Primeiro_Nome' => 'bia', 'Supervisor_2.C007_Primeiro_Nome' => 'caio', 'D024_Nome_Empresa,D024_Nome_Fantasia' => 'acme', 'D024_Bairro' => 'centro', 'D020_Nome_Cidade' => 'campinas', 'D018_UF' => 'SP');
    [$sql, $lista] = $pedir($aba, $periodo + $filtro, $banco);
    exigir(array_column($lista['colunas'], 'rotulo') === array('Código', 'Cliente', 'Cidade', 'UF', 'Vendedor', '10/2026', '11/2026', 'Prazo médio total'), "{$aba}: uma coluna por mês: " . $texto($lista['colunas']));
    $celulas = $lista['linhas'][0]['celulas'] ?? array();
    exigir($celulas[5] === '28,50' && $celulas[6] === '' && $celulas[7] === '28,50', "{$aba}: o mês sem título fica vazio: " . $texto($celulas));
    exigir(array_column($lista['colunas'], 'total') === array(), "{$aba}: média não se soma");
    foreach (array(
        "DATEDIFF({$data}, T002_Data_Emissao)", "{$data} <> '0000-00-00'", "D006_Flag_Gera_Contas = 'R'", "D006_Flag_Entrada_Saida = 'S'", "D006_Flag_Venda_Compra_Outros = 'V'", "D006_Flag_Devolucao <> 'S'",
        "T007_Flag_Cancelada <> 'S'", "T007_Data_Emissao >= '2026-10-15' AND T007_Data_Emissao < '2026-12-01'", "D024_Flag_Comercial = 'A'", "D024_Flag_Cliente = 'S'", "D024_Flag_Ativo = 'S'",
        "Vendedor.C007_Primeiro_Nome LIKE '%ana%'", "Supervisor.C007_Primeiro_Nome LIKE '%bia%'", "Supervisor_2.C007_Primeiro_Nome LIKE '%caio%'", "D024_Nome_Fantasia LIKE '%acme%'", "D024_Bairro LIKE '%centro%'", "D020_Nome_Cidade LIKE '%campinas%'",
    ) as $trecho) {
        exigir(str_contains($sql, $trecho), "{$aba}: tem {$trecho}: " . $sql);
    }

    // O vendedor de fato só vê a carteira dele.
    [$sql] = $pedir($aba, $periodo, (new BancoFalso())->quando('SELECT C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V'))));
    exigir(str_contains($sql, 'D024_C007_Vendedor_Interno = 7'), "{$aba}: a carteira: " . $sql);
}

echo "ok\n";
