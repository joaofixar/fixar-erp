<?php

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '0');

// As contas do fornecedor (root, hard_*) não entram por nenhuma porta (.scratch/porta-e-acesso,
// etapa 1). O login antigo do Hardness deixa um hard_* com qualquer senha entrar como o usuário 63
// quando o domínio configurado não é o do fornecedor, e o nosso não é. Recusamos aqui, antes de
// qualquer código, porque o arquivo é carregado em todo pedido e a correção porta a porta voltaria
// na próxima publicação do fornecedor. A porta nova (/fx/entrar.php) já recusa e manda o login em
// JSON, então o login não chega por $_POST nem $_GET e ela não passa por esta regra.
(static function (): void {
    // 'login': a maioria das portas; 'Login': o diálogo de dentro do Hardness; 'l': o login antigo
    // (sai na etapa 3). Não lemos $_COOKIE para um cookie de mesmo nome não recusar outra tela.
    foreach (array('login', 'Login', 'l') as $campo) {
        $bruto = $_POST[$campo] ?? $_GET[$campo] ?? null;
        if (!is_string($bruto)) {
            continue;
        }
        $valor = strtolower(trim($bruto));
        if ($valor === 'root' || strncmp($valor, 'hard_', 5) === 0) {
            error_log(sprintf(
                'fx acesso: conta do fornecedor recusada login=%s ip=%s',
                $valor,
                (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '')
            ));
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Acesso negado.';
            exit;
        }
    }
})();

// No PHP 8.1 o mysqli passou a lançar exceção. O legado trata o false da consulta.
if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

if (!function_exists('each')) {
    function each(&$array)
    {
        if (!is_array($array)) {
            return false;
        }
        $chave = key($array);
        if ($chave === null) {
            return false;
        }
        $valor = current($array);
        next($array);

        return array(
            1 => $valor,
            'value' => $valor,
            0 => $chave,
            'key' => $chave,
        );
    }
}

// O Hardness chama apc_*. Com APCu a ponte grava; sem a extensão o pedido segue, sem cache.
if (!function_exists('apc_fetch')) {
    if (function_exists('apcu_fetch')) {
        function apc_fetch($chave, &$sucesso = null)
        {
            return apcu_fetch($chave, $sucesso);
        }

        function apc_store($chave, $valor = null, $ttl = 0)
        {
            return apcu_store($chave, $valor, $ttl);
        }

        function apc_add($chave, $valor = null, $ttl = 0)
        {
            return apcu_add($chave, $valor, $ttl);
        }

        function apc_delete($chave)
        {
            return apcu_delete($chave);
        }

        function apc_inc($chave, $passo = 1, &$sucesso = null)
        {
            return apcu_inc($chave, $passo, $sucesso);
        }
    } else {
        function apc_fetch($chave, &$sucesso = null)
        {
            $sucesso = false;
            return false;
        }

        function apc_store($chave, $valor = null, $ttl = 0)
        {
            return true;
        }

        function apc_add($chave, $valor = null, $ttl = 0)
        {
            return true;
        }

        function apc_delete($chave)
        {
            return true;
        }

        function apc_inc($chave, $passo = 1, &$sucesso = null)
        {
            $sucesso = true;
            return $passo;
        }
    }
}

if (!function_exists('get_magic_quotes_gpc')) {
    function get_magic_quotes_gpc()
    {
        return false;
    }
}

if (!function_exists('get_magic_quotes_runtime')) {
    function get_magic_quotes_runtime()
    {
        return false;
    }
}

// A base local não abre conexão com a receita, com banco, com e-mail
// nem com o fornecedor do sistema. O registro fica em /tmp/fixar-saidas.log.
function fixar_registrar_saida($destino)
{
    $linha = str_replace(array("\r", "\n"), ' ', (string) $destino);
    @file_put_contents('/tmp/fixar-saidas.log', $linha . "\n", FILE_APPEND);
}

function fixar_fsockopen_recusado($host, $porta = 0, &$errno = null, &$errstr = null, $tempo = 0)
{
    fixar_registrar_saida($host);
    $errno = 0;
    $errstr = 'A base local não abre conexão.';
    return false;
}

class FixarSemSaida
{
    public function stream_open($caminho, $modo, $opcoes, &$aberto)
    {
        fixar_registrar_saida($caminho);
        return false;
    }

    public function stream_stat()
    {
        return false;
    }

    public function url_stat($caminho, $flags)
    {
        fixar_registrar_saida($caminho);
        return false;
    }
}

foreach (array('http', 'https', 'ftp') as $esquema) {
    if (in_array($esquema, stream_get_wrappers(), true)) {
        stream_wrapper_unregister($esquema);
    }
    stream_wrapper_register($esquema, 'FixarSemSaida');
}
