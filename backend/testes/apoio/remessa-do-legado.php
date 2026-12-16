<?php

// Roda um layout de remessa do legado (bibliotecas/layouts_remessa/...) com um banco de mentira e
// imprime o arquivo que ele gravaria na T035. Uso: php remessa-do-legado.php layout.php dados.json
// O dados.json traz 'conta' (linha D007 + C004) e 'boletos' (linhas T002 + T117 + D024 + D020 + D018).
// Só para o teste dominio-remessa.php comparar com o porte, byte a byte.

namespace hardness;

if (PHP_SAPI !== 'cli' || $argc < 3) {
    exit(1);
}

$dados = json_decode((string) file_get_contents($argv[2]), true);
$GLOBALS['__fx'] = array('dados' => $dados, 'arquivo' => null, 'resultados' => array(), 'proximo' => 1);

function __fx_resultado(array $linhas)
{
    $id = $GLOBALS['__fx']['proximo']++;
    $GLOBALS['__fx']['resultados'][$id] = $linhas;
    return $id;
}

function mysql_query($sql, $x = null)
{
    $d = $GLOBALS['__fx']['dados'];
    $s = strtolower(preg_replace('/\s+/', ' ', (string) $sql));
    if (preg_match('/update t035 set t035_conteudo_arquivo=\'(.*)\', t035_total_remessa/s', (string) preg_replace('/\s+/', ' ', strtolower(substr((string) $sql, 0, 60))) . '', $m) || str_contains($s, 'update t035 set t035_conteudo_arquivo')) {
        if (preg_match("/T035_Conteudo_Arquivo='(.*)',\s*T035_Total_Remessa/s", (string) $sql, $m)) {
            $GLOBALS['__fx']['arquivo'] = stripcslashes($m[1]);
        }
        return true;
    }
    if (str_contains($s, 'insert into t035')) {
        $GLOBALS['g']['mysqlLastId'] = $d['remessa'];
        return true;
    }
    if (str_contains($s, 'having count(*) > 1')) {
        return __fx_resultado(array());
    }
    if (str_contains($s, 'from t035')) {
        return __fx_resultado(array());
    }
    if (preg_match('/from d007\b/', $s) && !str_contains($s, 'from t002')) {
        return __fx_resultado(array($d['conta']));
    }
    if (str_contains($s, 'from t002')) {
        return __fx_resultado($d['boletos']);
    }
    return true;
}

// A data e a hora da remessa vêm do teste, para o porte receber as mesmas.
function date($formato, $quando = null)
{
    return \date($formato, $quando ?? $GLOBALS['__fx']['dados']['agora']);
}

function mysqli_query($sql, $x = null)
{
    return mysql_query($sql);
}

function mysql_fetch_array($r)
{
    if (!is_int($r) || !isset($GLOBALS['__fx']['resultados'][$r])) {
        return false;
    }
    $linha = array_shift($GLOBALS['__fx']['resultados'][$r]);
    return $linha === null ? false : $linha;
}

function mysql_num_rows($r)
{
    return is_int($r) ? count($GLOBALS['__fx']['resultados'][$r] ?? array()) : 0;
}

function mysql_error()
{
    return '';
}

function mysql_real_escape_string($s)
{
    return addslashes((string) $s);
}

function log($m)
{
}

function msg_alerta($m)
{
    echo $m;
    exit(2);
}

// gLimpaAcentos e gLimpaTexto do legado (funcoesGerais.php, ofuscado): mesmo comportamento.
function gLimpaTexto($string)
{
    return preg_replace("/[^a-z0-9 ]/imsu", ' ', $string);
}

function gLimpaAcentos($x)
{
    $sem = iconv('UTF-8', 'ASCII//TRANSLIT', $x);
    $x = $sem ? $sem : $x;
    $permitidos = '&ABCDEFGHIJLKYMNOPQRSTUVXWZ 1234567890()[]{}.,+_-:/=%?;!@|$"';
    $r = '';
    for ($n = 0; $n < strlen($x); $n++) {
        $c = substr($x, $n, 1);
        if (strpos($permitidos, strtoupper($c)) !== false) {
            $r .= $c;
        }
    }
    return str_replace('&', '&amp;', $r);
}

$g = array('empresaAtual' => 1, 'usuarioAtual' => 1, 'C031' => array());
$where = '1=1';
$D007_Id = $dados['conta']['D007_Id'];

$retorno = (function () use (&$g, $where, $D007_Id, $argv) {
    global $g;
    return include $argv[1];
})();
if ($GLOBALS['__fx']['arquivo'] === null) {
    echo 'SEM ARQUIVO: ' . print_r($retorno, true);
    exit(3);
}
echo $GLOBALS['__fx']['arquivo'];
