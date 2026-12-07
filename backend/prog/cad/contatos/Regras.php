<?php

namespace Fx\Prog\Cad\Contatos;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** As regras de src/hardness3/configuracoes/D013.php. */
final class Regras extends Base
{
    /** C029 232: "Desabilitar Incluir/Excluir/Alterar na aba Contatos" (restricaoTravar, D013.php:47-55). */
    public const TRAVA = 232;
    public const MENSAGEM = 'Você não tem permissão para incluir, alterar ou excluir contatos.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return $contexto->pode(self::TRAVA) ? self::MENSAGEM : null;
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return $contexto->pode(self::TRAVA) ? self::MENSAGEM : null;
    }

    /** insertAfter (D013.php:25-34): marca a inclusão na D013A. */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array(self::marcar($id, 'D013A_Data_Inclusao'));
    }

    /** updateAfter (D013.php:36-45): marca a alteração na D013A. */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array(self::marcar($id, 'D013A_Data_Ultima_Alteracao'));
    }

    /** deleteBefore (D013.php:20-23): a D013A vai junto. */
    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return array('DELETE FROM D013A WHERE D013A_D013_Id = ' . Literal::texto($id));
    }

    /** D013A_D013_Id é UNIQUE: inclui a linha ou atualiza a data. */
    private static function marcar(string $id, string $coluna): string
    {
        return 'INSERT INTO D013A (D013A_D013_Id, ' . $coluna . ') VALUES (' . Literal::texto($id) . ', NOW())'
            . ' ON DUPLICATE KEY UPDATE ' . $coluna . ' = NOW()';
    }
}
