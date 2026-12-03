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

// Telas: Fx\Prog\Cad\Cad001\Tela fica em prog/cad/cad001/Tela.php (pastas em minúsculas, como no legado).
spl_autoload_register(static function (string $classe): void {
    $prefixo = 'Fx\\Prog\\';
    if (!str_starts_with($classe, $prefixo)) {
        return;
    }
    $partes = explode('\\', substr($classe, strlen($prefixo)));
    $arquivo = array_pop($partes);
    foreach (array_merge($partes, array($arquivo)) as $parte) {
        if (preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $parte) !== 1) {
            return;
        }
    }
    $caminho = __DIR__ . '/prog/' . implode('/', array_map('strtolower', $partes)) . '/' . $arquivo . '.php';
    if (is_file($caminho)) {
        require $caminho;
    }
});
