<?php

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '0');

// As contas do fornecedor (root, hard_*) não entram por nenhuma porta (docs/adr/0075). A regra fica
// aqui, e não em cada porta, porque a próxima publicação do fornecedor desfaria a correção. A porta
// nova recebe o login em JSON e tem a recusa dela.
(static function (): void {
    $recusar = static function (string $login): never {
        $ip = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
        // Em JSON a quebra de linha sai escapada: o pedido não forja outra linha do log.
        error_log('fx acesso: conta do fornecedor recusada ' . json_encode(
            array('login' => substr($login, 0, 60), 'ip' => substr($ip, 0, 200)),
            JSON_INVALID_UTF8_SUBSTITUTE
        ));
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Acesso negado.';
        exit;
    };

    // Cada porta tem o seu nome de campo, e os diálogos do Hardness mandam form[campo]. O cookie
    // entra porque o $_REQUEST, de onde o Hardness lê, também o recebe.
    $campos = array('login', 'Login', 'l', 'C035_Login', 'balanco_qr_login', 'tablet_separacao_qr_login');
    $pedido = array($_GET, $_POST, $_COOKIE);
    array_walk_recursive($pedido, static function ($valor, $campo) use ($campos, $recusar): void {
        if (!in_array($campo, $campos, true)) {
            return;
        }
        $login = strtolower(trim((string) $valor));
        if ($login === 'root' || strncmp($login, 'hard_', 5) === 0) {
            $recusar($login);
        }
    });

    // Esta porta não tem a trava da conta 63 que as outras têm, e só depois de ela rodar se sabe de quem é
    // o login: a página fica retida, e a sessão da 63 é desfeita antes de o PHP gravá-la.
    if (isset($_REQUEST['login']) && str_ends_with($_SERVER['SCRIPT_FILENAME'] ?? '', '/mobile/tablet_nao_usar/login.php')) {
        ob_start();
        register_shutdown_function(static function () use ($recusar): void {
            if ((int) ($_SESSION['Usuario_Atual'] ?? 0) !== 63) {
                return;
            }
            $_SESSION = array();
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            $recusar(is_string($_REQUEST['login']) ? $_REQUEST['login'] : '');
        });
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
