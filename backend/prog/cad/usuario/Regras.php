<?php

namespace Fx\Prog\Cad\Usuario;

use Fx\Dominio\Usuario\CaixaDeEmail;
use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * A conta 63 é a especial e fica na porta do Hardness (ADR 0027): esta tela não a abre nem grava.
 * As regras da C007 que valem para os campos desta ficha (src/hardness3/configuracoes/C007.php:12-34:
 * nome obrigatório, CPF e CNPJ válidos quando preenchidos) estão no Formulario. A caixa de e-mail é
 * a da Hostinger (ADR 0031, CaixaDeEmail).
 */
final class Regras extends Base
{
    /** O envio da gravação, para o depoisDeAlterar escrever a caixa: a Regras é uma só por pedido. */
    private array $campos = array();

    public function pertence(Contexto $contexto, string $id): bool
    {
        return $id !== '63';
    }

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
