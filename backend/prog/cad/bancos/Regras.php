<?php

namespace Fx\Prog\Cad\Bancos;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Documento;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * A regra da D007 que o legado guarda em src/hardness3/configuracoes/D007.php:3-8. O CNPJ vazio
 * também cai na validação do dígito, como o rValidarCnpj que o legado chama nos dois ramos.
 * O formato de quem preencheu é a validação do campo.
 */
final class Regras extends Base
{
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        if (!array_key_exists('D007_CNPJ', $pedido->campos)) {
            return array();
        }
        $valor = $pedido->campos['D007_CNPJ'];
        $cnpj = is_array($valor) ? '' : trim((string) $valor);
        if ($cnpj !== '') {
            return array();
        }
        return array('D007_CNPJ' => Documento::cnpj($cnpj) ?? 'Preencha o campo.');
    }
}
