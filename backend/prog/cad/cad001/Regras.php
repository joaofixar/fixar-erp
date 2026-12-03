<?php

namespace Fx\Prog\Cad\Cad001;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

final class Regras extends Base
{
    /** cad001FormCadastro: com separarClientePorEmpresa, o cliente nasce na empresa atual. */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id) || $contexto->configuracao('separarClientePorEmpresa') !== 'S') {
            return array();
        }
        return array('UPDATE D024 SET D024_C004_Id = ' . $contexto->empresa . ' WHERE D024_Id = ' . $id);
    }

    /**
     * Gatilho updateAfter da D024 (configuracoes/D024.php). O vendedor e o WMS ficam fora:
     * o vendedor está na aba comercial e a Base local não fala com o mundo.
     */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        if (!ctype_digit($id)) {
            return array();
        }
        return array('UPDATE D024 SET D024_Data_Atualizacao = NOW() WHERE D024_Id = ' . $id);
    }
}
