<?php

namespace Fx\Prog\Cad\Usuario;

use Fx\Dominio\Usuario\CaixaDeEmail;
use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * A conta 63 entra pela porta nova (ADR 0036) e abre o próprio cadastro como as outras.
 * As regras da C007 que valem para os campos desta ficha (src/hardness3/configuracoes/C007.php:12-34:
 * nome obrigatório, CPF válido quando preenchido) estão no Formulario. A caixa de e-mail é
 * a do provedor do ambiente (ADR 0070, CaixaDeEmail).
 */
final class Regras extends Base
{
    /** O envio da gravação, para o depoisDeAlterar escrever a caixa: a Regras é uma só por pedido. */
    private array $campos = array();

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $this->campos = $pedido->campos;
        return CaixaDeEmail::erros(CaixaDeEmail::gravada($contexto, (string) $pedido->acaoId), $pedido->campos);
    }

    public function calcular(Contexto $contexto, array $valores, string $campo): array
    {
        return CaixaDeEmail::calculo($valores, $campo);
    }

    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return CaixaDeEmail::gravacao($id, $this->campos);
    }
}
