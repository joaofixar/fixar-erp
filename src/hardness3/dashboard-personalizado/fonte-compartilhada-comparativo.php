<?php
namespace hardness;

// Ampliação explícita da fonte por data. Cada consumidor continua recortado
// pelo seu próprio período; somente a leitura fiscal subjacente é reunida.
function dashboardFonteCompartilhadaComparativoPlanejar($indicador, $base, $sqlCard, $parametros, &$queries, &$componentes, &$erro)
{
    $config = $indicador['fonteCompartilhada'];
    if (empty($config['incluirComparativoMesAnterior'])
        || dashboardPersonalizadoSqlTexto($indicador['sqlBase'] ?? '') !== $base) return null;
    $campoData = dashboardIndicadorIdentificador($config['campoData'] ?? '', '');
    $campos = dashboardConsultasCompartilhadasCampos($base);
    if ($campoData === '' || $campos === null || !in_array($campoData, $campos, true)) {
        $erro = 'Informe o campo de data projetado pela fonte compartilhada.';
        return false;
    }
    $comparativo = dashboardIndicadorComparativoCartoesPlanejar($indicador, $base, $sqlCard, $parametros, $erro);
    if ($comparativo === null || $comparativo === false) return $comparativo;
    $consulta = $comparativo['reutilizacao'];
    if (substr_count($consulta['sql'], '(' . $base . ')') !== 1) return null;
    $filtros = $parametros;
    $inicio = 'fonteCompartilhadaInicio'; $fim = 'fonteCompartilhadaFim';
    foreach (array($inicio, $fim) as $nome) if (array_key_exists($nome, $filtros)) {
        $erro = 'Parâmetro reservado na fonte compartilhada: ' . $nome;
        return false;
    }
    $filtros[$inicio] = min($parametros['dataInicio'], $comparativo['parametros']['dataInicio']);
    $filtros[$fim] = max($parametros['dataFim'], $comparativo['parametros']['dataFim']);
    $renomeados = array();
    foreach ($comparativo['parametros'] as $nome => $valor) {
        $novo = 'fonteComparativo' . ucfirst($nome);
        if (array_key_exists($novo, $filtros) || in_array($novo, $renomeados, true)) {
            $erro = 'Parâmetro reservado na fonte compartilhada: ' . $novo;
            return false;
        }
        $renomeados[$nome] = $novo;
        $filtros[$novo] = $valor;
    }
    $recorte = function ($de, $ate) use ($campoData) {
        return '(SELECT * FROM dashboard_bi_fonte WHERE `' . $campoData . '` >= :' . $de
            . ' AND `' . $campoData . '` < DATE_ADD(:' . $ate . ', INTERVAL 1 DAY))';
    };
    // A fonte fiscal já está materializada. Cada consumidor lê seu recorte
    // diretamente, sem criar outra cópia temporária das mesmas notas.
    $prefixo = 'WITH dashboard_comparativo_fonte AS (SELECT origem.* FROM (' . $base . ') AS origem LIMIT 18446744073709551615) ';
    if (strpos($consulta['sql'], $prefixo) === 0) {
        $consulta['sql'] = preg_replace_callback('/\bFROM dashboard_comparativo_fonte\b(?:\s+AS\s+([a-zA-Z_][a-zA-Z0-9_]*))?/',
            function ($m) use ($recorte) {
                return 'FROM ' . $recorte('dataInicio', 'dataFim') . ' AS ' . ($m[1] ?? 'dashboard_comparativo_fonte');
            }, substr($consulta['sql'], strlen($prefixo)));
    } else {
        $consulta['sql'] = str_replace('(' . $base . ')', $recorte('dataInicio', 'dataFim'), $consulta['sql']);
    }
    $consulta['sql'] = preg_replace_callback('/:([a-z][a-zA-Z0-9_]*)/', function ($m) use ($renomeados) {
        return isset($renomeados[$m[1]]) ? ':' . $renomeados[$m[1]] : $m[0];
    }, $consulta['sql']);
    $consulta['cacheSql'] = $comparativo['sql'];
    $consulta['cacheParametros'] = $comparativo['parametros'];
    $consulta['fonteSubstituida'] = true;
    $queries['__comparativo_cartoes'] = $consulta;
    $componentes['__comparativo_cartoes'] = true;
    $fonte = preg_replace_callback('/:([a-z][a-zA-Z0-9_]*)/', function ($m) use ($inicio, $fim) {
        return ':' . ($m[1] === 'dataInicio' ? $inicio : ($m[1] === 'dataFim' ? $fim : $m[1]));
    }, $base);
    return array('base' => $fonte, 'parametros' => $filtros, 'recorteAtual' => $recorte('dataInicio', 'dataFim'));
}
