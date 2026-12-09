<?php

// O motor: Fx\Framework\Rota\Tela fica em src/Rota/Tela.php.
// As telas são de quem usa o motor e entram pelo autoload do backend.
spl_autoload_register(static function (string $classe): void {
    $prefixo = 'Fx\\Framework\\';
    if (!str_starts_with($classe, $prefixo)) {
        return;
    }
    $relativo = substr($classe, strlen($prefixo));
    $caminho = __DIR__ . '/src/' . str_replace('\\', '/', $relativo) . '.php';
    if (is_file($caminho)) {
        require $caminho;
    }
});

// As bibliotecas do motor (composer.json: TCPDF). O vendor não entra no git: composer install.
if (is_file(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}
