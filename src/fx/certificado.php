<?php

$autoload = array(
    '/framework-fx/autoload.php',
    dirname(__DIR__, 2) . '/framework-fx/autoload.php',
);
foreach ($autoload as $caminho) {
    if (is_file($caminho)) {
        require_once $caminho;
        break;
    }
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$temEmpresa = !empty($_SESSION['Empresa_Atual']);
// No contêiner o document root é src/, então o Hardness fica ao lado deste arquivo.
$resposta = Fx\Framework\Rota\Certificado::atender($temEmpresa, dirname(__DIR__) . '/hardness3');
http_response_code($resposta['status']);
if ($resposta['destino'] !== '') {
    header('Location: ' . $resposta['destino']);
}
echo $resposta['corpo'];
