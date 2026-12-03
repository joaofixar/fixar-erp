<?php

namespace Fx\Framework;

final class Literal
{
    public static function texto(string $valor): string
    {
        return "'" . self::escapar($valor) . "'";
    }

    public static function contem(string $valor): string
    {
        $escapado = str_replace(array('%', '_'), array('\\%', '\\_'), self::escapar($valor));
        return "'%" . $escapado . "%'";
    }

    private static function escapar(string $valor): string
    {
        return str_replace(
            array("\\", "\0", "\n", "\r", "'", "\x1a"),
            array("\\\\", "\\0", "\\n", "\\r", "\\'", "\\Z"),
            $valor
        );
    }
}
