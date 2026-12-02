<?php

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
