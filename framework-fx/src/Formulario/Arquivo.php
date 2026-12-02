<?php

namespace Fx\Framework\Formulario;

final class Arquivo
{
    public static function guardar(string $origem, string $destino): bool
    {
        if (!is_file($origem)) {
            return false;
        }
        $diretorio = dirname($destino);
        if (!is_dir($diretorio) && !mkdir($diretorio, 0777, true) && !is_dir($diretorio)) {
            return false;
        }
        return copy($origem, $destino);
    }
}
