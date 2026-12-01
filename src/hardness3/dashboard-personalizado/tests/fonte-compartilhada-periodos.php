<?php
// Regressão de consultas reutilizadas. Apenas mysqli simulado e dados fictícios.
namespace hardness;
if (PHP_SAPI !== 'cli') exit;
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/custom-indicator-engine.php';
if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC', 1);
class FontePeriodosStatement {
    public $sql, $values = array();
    function __construct($sql) { $this->sql = $sql; }
    function bind_param($types, &...$values) { $this->values = $values; return true; }
}
function mysqli_get_server_info($connection) { return $GLOBALS['fonteVersao'] ?? '8.0.42'; }
function mysqli_prepare($connection, $sql) { return new FontePeriodosStatement($sql); }
function mysqli_stmt_execute($stmt) { $GLOBALS['fonteConsultas'][] = $stmt; return empty($GLOBALS['fonteFalha']); }
function mysqli_stmt_get_result($stmt) { return $GLOBALS['fonteLinhas']; }
function mysqli_fetch_all($rows, $mode) { return $rows; }
function mysqli_stmt_errno($stmt) { return 0; }
function mysqli_stmt_error($stmt) { return 'falha fictícia'; }
function mysqli_stmt_close($stmt) {}
function checkFontePeriodo($ok, $message) { if (!$ok) throw new \RuntimeException($message); }
$base = 'SELECT n.id, n.data, n.valor, n.kg FROM (WITH R981 AS ('
    . 'SELECT T007_Id AS id, T007_Data_Emissao AS data, T007_Valor_Total_Nota AS valor, 10 AS kg FROM T007'
    . ' WHERE T007_C004_Id = :empresa AND T007_Data_Emissao >= :dataInicio AND T007_Data_Emissao < DATE_ADD(:dataFim, INTERVAL 1 DAY)'
    . ') SELECT id, data, valor, kg FROM R981) AS n';
$listSql = 'SELECT id AS clienteId, MAX(id) AS cliente, SUM(valor) AS valor, SUM(kg) AS pesoKg FROM (' . $base . ') AS notas GROUP BY id';
$card = 'SELECT COUNT(*) AS quantidade, COALESCE(SUM(`valor`), 0) AS valor, COALESCE(SUM(`kg`), 0) AS resumo0 FROM (' . $base . ') AS dashboard_base';
$i = array('id' => 'fonte_periodos_teste', 'titulo' => 'Fictício', 'sqlBase' => $base, 'consultasCompartilhadas' => true,
    'comparativoMesAnterior' => true, 'card' => array('campo' => 'valor', 'formato' => 'moeda'),
    'resumos' => array(array('campo' => 'kg', 'formato' => 'numero')),
    'grafico' => array('habilitado' => true, 'apresentacao' => 'padrao', 'comparativoMesAnterior' => true, 'campoData' => 'data', 'campoValor' => 'valor', 'campoQuantidade' => 'kg'),
    'calendarios' => array(array('id' => 'calendario', 'habilitado' => true, 'campoData' => 'data', 'campoValor' => 'valor', 'campoQuantidade' => 'kg')),
    'composicao' => array('habilitada' => false),
    'secoes' => array(array('id' => 'setor', 'sqlBase' => 'SELECT SUM(valor) AS valor FROM (' . $base . ') AS notas', 'colunas' => array(array('campo' => 'valor')))),
    'fonteCompartilhada' => array('habilitada' => true, 'sqlBase' => $base, 'secoes' => array('setor'), 'incluirSeries' => true, 'campoData' => 'data', 'incluirComparativoMesAnterior' => true),
    'filtros' => array(array('id' => 'dataInicio', 'tipo' => 'data'), array('id' => 'dataFim', 'tipo' => 'data')),
    'listagem' => array('habilitada' => true, 'reutilizarFonte' => true, 'sqlBase' => $listSql,
        'paginacao' => array('habilitada' => true, 'tamanhoPagina' => 25, 'campoChave' => 'clienteId'),
        'ordenacao' => array('campo' => 'valor'), 'rodapeTotais' => array('campos' => array('valor', 'pesoKg')),
        'colunas' => array(array('campo' => 'cliente'), array('campo' => 'valor'), array('campo' => 'pesoKg'))));
$params = array('empresa' => 5, 'dataInicio' => '2025-12-01', 'dataFim' => '2026-11-19');
$snapshot = serialize(array($i, $params));
$plan = dashboardFonteCompartilhadaPlanejar($i, $card, $params, $error);
checkFontePeriodo($plan !== false && $plan !== null, $error);
checkFontePeriodo(count($plan['consultas']) === 7 && count($plan['componentes']) === 3, 'Inclui comparação, contagem e primeira página na fonte.');
checkFontePeriodo(substr_count($plan['sql'], 'FROM T007') === 1, 'Somente uma leitura da fonte fiscal.');
checkFontePeriodo(substr_count($plan['sql'], 'MAX(id) AS cliente') === 1 && strpos($plan['sql'], 'dashboard_bi_lista AS') !== false, 'Lista é agrupada uma única vez para total e página.');
checkFontePeriodo(strpos($plan['sql'], 'WITH dashboard_comparativo_fonte AS') === false, 'Comparativo não materializa outra cópia das notas.');
checkFontePeriodo(!preg_match('/AS dashboard_comparativo_fonte\s+AS/', $plan['sql']), 'Subconsulta de comparação conserva um único alias.');
checkFontePeriodo($plan['parametros']['fonteCompartilhadaInicio'] === '2025-11-01' && $plan['parametros']['fonteCompartilhadaFim'] === '2026-11-19', 'Amplia somente a janela necessária.');
checkFontePeriodo(strpos($plan['sql'], 'WHERE `data` >= (SELECT `dataInicio`') !== false, 'Consumidores atuais continuam recortados pelo filtro aplicado.');
checkFontePeriodo(substr_count($plan['sql'], ':empresa') === 1 && substr_count($plan['sql'], ':dataInicio') === 1, 'MySQL recebe cada parâmetro apenas uma vez em CTEs aninhadas.');
dashboardIndicadorPrepararSql($plan['sql'], $plan['parametros'], $values, $types, $error);
checkFontePeriodo($error === '' && in_array(5, $values, true) && in_array('2025-11-01', $values, true), 'Empresa e períodos são vinculados.');
checkFontePeriodo(serialize(array($i, $params)) === $snapshot, 'Não modifica definição nem filtros do chamador.');
foreach (array(array('2026-11-01', '2026-11-19', '2026-10-01'), array('2026-08-15', '2026-11-19', '2026-07-15'), array('2024-03-31', '2024-03-31', '2024-02-29')) as $dates) {
    $p = array_merge($params, array('dataInicio' => $dates[0], 'dataFim' => $dates[1]));
    $bounded = dashboardFonteCompartilhadaPlanejar($i, $card, $p, $error);
    checkFontePeriodo($bounded !== false && $bounded['parametros']['fonteCompartilhadaInicio'] === $dates[2], 'Meses parciais e limites de fevereiro.');
}
// Executa o fluxo completo: as chamadas posteriores encontram as chaves
// originais da comparação e da lista, sem outra ida ao banco.
$GLOBALS['fonteLinhas'] = array();
foreach ($plan['consultas'] as $id => $query) {
    $GLOBALS['fonteLinhas'][] = array('parte' => $id, 'marcador' => '0', 'dados' => null);
    $row = array_fill_keys($query['campos'], '10');
    if ($id === 'card') $row = array('quantidade' => '2', 'valor' => '100', 'resumo0' => '10');
    elseif ($id === '_grafico') $row = array('periodo' => '2026-11', 'rotulo' => '11/2026', 'valor' => '100', 'quantidade' => '10');
    elseif ($id === '_calendario0') $row = array('data' => '2026-11-19', 'valor' => '100', 'quantidade' => '10');
    elseif ($id === '__componente_0') $row = array('totalLinhas' => '2', 'total0' => '100', 'total1' => '10');
    elseif ($id === '__componente_1') $row = array('clienteId' => '1', 'cliente' => 'Cliente fictício', 'valor' => '60', 'pesoKg' => '6');
    elseif ($id === '__comparativo_cartoes') {
        $row = array('atual_valor' => '80', 'atual_resumo0' => '8', 'anterior_valor' => '50', 'anterior_resumo0' => '5', 'graficoAnterior' => '[]');
    }
    $GLOBALS['fonteLinhas'][] = array('parte' => $id, 'marcador' => '1', 'dados' => json_encode($row));
}
$GLOBALS['fonteConsultas'] = array();
$input = array('f_dataInicio' => $params['dataInicio'], 'f_dataFim' => $params['dataFim']);
$result = dashboardIndicadorExecutar(null, $i, 5, $input, $error);
checkFontePeriodo($result !== false, $error);
checkFontePeriodo(count($GLOBALS['fonteConsultas']) === 1, 'Abertura completa executa uma consulta em vez de quatro.');
checkFontePeriodo($result['listagemPaginacao']['total'] === 2 && $result['listagemPaginacao']['totais']['valor'] === 100.0, 'Rodapé abrange todos os clientes, não apenas os da página.');
checkFontePeriodo(!isset($GLOBALS['dashboardConsultasCompartilhadas']), 'Resultados são descartados no fim da requisição.');
dashboardIndicadorExecutar(null, $i, 7, array_merge($input, array('f_dataInicio' => '2026-02-01')), $error);
checkFontePeriodo(count($GLOBALS['fonteConsultas']) === 2 && in_array(7, $GLOBALS['fonteConsultas'][1]->values, true), 'Outro período/empresa executa nova leitura.');
$legacy = $i; unset($legacy['fonteCompartilhada']['incluirComparativoMesAnterior'], $legacy['listagem']['reutilizarFonte']);
$legacyPlan = dashboardFonteCompartilhadaPlanejar($legacy, $card, $params, $error);
checkFontePeriodo(!$legacyPlan['componentes'] && $legacyPlan['parametros'] === $params, 'Sem adesão mantém consultas e parâmetros antigos.');
foreach (array('SELECT 1 AS id', $listSql . ' UNION ALL ' . $listSql) as $otherSql) {
    $other = $i; $other['listagem']['sqlBase'] = $otherSql;
    $otherPlan = dashboardFonteCompartilhadaPlanejar($other, $card, $params, $error);
    checkFontePeriodo(count($otherPlan['componentes']) === 1, 'Fonte diferente ou repetida não participa da reutilização da lista.');
}
$ufPlan = dashboardFonteCompartilhadaPlanejar($i, $card, $params + array('ufMapa' => 'SP'), $error);
checkFontePeriodo(count($ufPlan['componentes']) === 1, 'Lista com filtro geográfico próprio permanece independente.');
$bad = $i; $bad['fonteCompartilhada']['campoData'] = 'data DESC';
checkFontePeriodo(dashboardFonteCompartilhadaPlanejar($bad, $card, $params, $error) === false, 'Campo de data inválido é rejeitado.');
checkFontePeriodo(dashboardFonteCompartilhadaPlanejar($i, $card, $params + array('fonteCompartilhadaInicio' => 'x'), $error) === false, 'Parâmetro reservado não pode sobrescrever um filtro.');
$bad = $i; $bad['listagem']['sqlBase'] .= ' HAVING SUM(valor) > :ausente';
checkFontePeriodo(dashboardFonteCompartilhadaPlanejar($bad, $card, $params, $error) === false, 'Filtro ausente é detectado antes da leitura.');
$GLOBALS['fonteVersao'] = '5.7.44';
$before = count($GLOBALS['fonteConsultas']);
checkFontePeriodo(dashboardFonteCompartilhadaConsultar(null, $i, $card, $params, $error) === null && count($GLOBALS['fonteConsultas']) === $before, 'MySQL legado segue sem essa otimização.');
unset($GLOBALS['fonteVersao']);
$rows = $GLOBALS['fonteLinhas'];
$longo = $i; $longo['calendarios'][0]['agruparMesesPorDiaSemana'] = true;
$planoLongo = dashboardFonteCompartilhadaPlanejar($longo, $card, array_merge($params, array('dataInicio' => '2024-01-01')), $error);
checkFontePeriodo($planoLongo['consultas']['_calendario0']['limite'] > 730, 'Calendário mensal comporta períodos de mais de um ano.');
$linhasLongas = array_values(array_filter($rows, function ($row) { return $row['parte'] !== '_calendario0'; }));
$linhasLongas[] = array('parte' => '_calendario0', 'marcador' => '0', 'dados' => null);
$data = new \DateTimeImmutable('2024-01-01');
for ($d = 0; $d < 731; $d++, $data = $data->modify('+1 day')) {
    $linhasLongas[] = array('parte' => '_calendario0', 'marcador' => '1', 'dados' => json_encode(array('data' => $data->format('Y-m-d'), 'valor' => '1', 'quantidade' => '2')));
}
$separado = dashboardFonteCompartilhadaSeparar($linhasLongas, $planoLongo, $error);
checkFontePeriodo($separado !== false && count($separado['calendarios'][0]) === 731, 'Não trunca valores e pesos do calendário após 500 dias.');
checkFontePeriodo(dashboardFonteCompartilhadaSeparar($linhasLongas, $plan, $error) === false, 'Calendário comum conserva seu limite anterior.');
$GLOBALS['fonteLinhas'] = array_values(array_filter($rows, function ($row) { return $row['parte'] !== '__comparativo_cartoes'; }));
checkFontePeriodo(dashboardIndicadorExecutar(null, $i, 5, $input, $error) === false && !isset($GLOBALS['dashboardConsultasCompartilhadas']), 'Comparativo ausente não vira zero nem deixa cache parcial.');
$GLOBALS['fonteLinhas'] = $rows;
$GLOBALS['fonteFalha'] = true;
checkFontePeriodo(dashboardIndicadorExecutar(null, $i, 5, $input, $error) === false, 'Falha de banco não exibe resultado parcial.');
define('HARDNESS_DASHBOARD_EXPORTAR_LISTAGEM_COMPLETA', true);
$exportPlan = dashboardFonteCompartilhadaPlanejar($i, $card, $params, $error);
checkFontePeriodo(count($exportPlan['componentes']) === 2 && strpos($exportPlan['sql'], 'OFFSET 0') === false, 'Exportação completa reutiliza o total e não substitui a lista integral pela primeira página.');
echo "OK: fonte única para abertura, comparação e clientes; filtros recortados, períodos parciais, CTEs vinculadas, adesão explícita, escopo por requisição e falhas sem zeros falsos.\n";
