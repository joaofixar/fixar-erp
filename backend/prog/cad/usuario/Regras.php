<?php

namespace Fx\Prog\Cad\Usuario;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Regras as Base;

/**
 * A conta 63 é a especial e fica na porta do Hardness (ADR 0027): esta tela não a abre nem grava.
 * As regras da C007 que valem para os campos desta ficha (src/hardness3/configuracoes/C007.php:12-34:
 * nome obrigatório, CPF e CNPJ válidos quando preenchidos) estão no Formulario.
 */
final class Regras extends Base
{
    public function pertence(Contexto $contexto, string $id): bool
    {
        return $id !== '63';
    }
}
