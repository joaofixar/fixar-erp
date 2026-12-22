<?php

namespace Fx\Prog\Cad\Avisos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** cad031GridAvisosIndex (grid.php:248-356); as inativas, cad031GridAvisosIndexInativos (grid.php:466). */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return self::base('S')->definicao();
    }

    public static function base(string $ativo): Construtor
    {
        return Construtor::de('C032')
            ->coluna('C032_Id', 'Id', array('chavePrimaria' => true))
            // A Descrição se edita na linha (_colunaEditarRestricoes.php:211); a prévia e os perfis ficam na ficha.
            ->coluna('C032_Descricao', 'Descrição', array('titulo' => true, 'colunaEditar' => true))
            ->onde("C032_Flag_Ativo = '" . ($ativo === 'N' ? 'N' : 'S') . "'")
            ->filtro('C032_Descricao', 'Descrição');
    }
}
