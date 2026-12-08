<?php

namespace Fx\Prog\Cad\Participantes;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Regras as Base;

/**
 * O participante é da empresa atual. As regras de CPF e CNPJ (configuracoes/C043.php:6-17) estão no
 * formulário, que confere os dígitos só do campo preenchido.
 */
final class Regras extends Base
{
    /** A lista só mostra a empresa atual (grid.php:36): o registro de outra não abre, não grava nem exclui. */
    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar('SELECT C043_C004_Id AS empresa FROM C043 WHERE C043_Id = ' . Literal::texto($id) . ' LIMIT 1');
        return is_array($linhas) && (string) ($linhas[0]['empresa'] ?? '') === (string) $contexto->empresa;
    }

    /** O participante incluído fica com a empresa atual (prog/cad/cad068/form.php:98). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE C043 SET C043_C004_Id = ' . Literal::texto((string) $contexto->empresa) . ' WHERE C043_Id = ' . Literal::texto($id));
    }
}
