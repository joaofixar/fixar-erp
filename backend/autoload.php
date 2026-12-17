<?php

// O motor fica ao lado desta pasta: framework/ no repositório, /framework na base.
require_once dirname(__DIR__) . '/framework/autoload.php';

// Telas: Fx\Prog\Cad\Clientes\Tela fica em prog/cad/clientes/Tela.php (pastas em minúsculas, como no legado).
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

// Domínio (ADR 0021, ticket 34): Fx\Dominio\Fiscal\ReformaTributaria fica em dominio/Fiscal/ReformaTributaria.php.
spl_autoload_register(static function (string $classe): void {
    $prefixo = 'Fx\\Dominio\\';
    if (!str_starts_with($classe, $prefixo)) {
        return;
    }
    $partes = explode('\\', substr($classe, strlen($prefixo)));
    foreach ($partes as $parte) {
        if (preg_match('/^[A-Za-z][A-Za-z0-9]*$/', $parte) !== 1) {
            return;
        }
    }
    $caminho = __DIR__ . '/dominio/' . implode('/', $partes) . '.php';
    if (is_file($caminho)) {
        require $caminho;
    }
});

// O acesso próprio (docs/adr/0061): depois da virada, sessão e permissões leem as tabelas fx_.
\Fx\Framework\Seguranca\Acesso::registrar(new \Fx\Dominio\Acesso\Fonte());
