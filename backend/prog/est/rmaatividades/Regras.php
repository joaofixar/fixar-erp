<?php

namespace Fx\Prog\Est\Rmaatividades;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D085_Id FROM D085 LEFT JOIN T182 ON T182_Id = D085_T182_Id LEFT JOIN D009 ON D009_Id = T182_D009_Id'
            . ' WHERE D085_Id = ? AND D009_C004_Id = ? LIMIT 1',
            array($id, (string) $contexto->empresa),
        );
        return is_array($linhas) && isset($linhas[0]);
    }

    /** Quem lançou e quando são da sessão (etc017/form.php:577-580). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        $usuario = Literal::texto((string) $contexto->usuario);
        return array(
            'UPDATE D085 SET D085_C007_Id = ' . $usuario . ', D085_C007_Id_Inclusao = ' . $usuario
            . ", D085_Data = CURDATE(), D085_Hora = CURTIME(), D085_Flag_Manual = 'S' WHERE D085_Id = " . $id,
        );
    }
}
