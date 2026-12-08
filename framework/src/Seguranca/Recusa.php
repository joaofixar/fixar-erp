<?php

namespace Fx\Framework\Seguranca;

/** A entrada que não abriu sessão. O chamador lê a mensagem. */
final readonly class Recusa
{
    public function __construct(public string $mensagem)
    {
    }
}
