<?php

namespace Fx\Prog\Imp\Clientesdadi;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;
use Fx\Prog\Cad\Clientes\Grade;

/** A lupa de cliente do título a receber da D.I., com a permissão da Importação (o cadastro pede a dele). Não entra no menu. */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 49;
    }

    public function nome(): string
    {
        return 'Clientes';
    }

    public function titulo(): string
    {
        return 'Cliente';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return (new Grade())->definicao($contexto);
    }
}
