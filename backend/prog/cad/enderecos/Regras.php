<?php

namespace Fx\Prog\Cad\Enderecos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/** As regras de src/hardness3/configuracoes/D148.php. */
final class Regras extends Base
{
    /** C029 233: "Desabilitar Incluir/Excluir/Alterar na aba Endereços" (restricaoTravar, D148.php:57-65). */
    public const TRAVA = 233;
    public const MENSAGEM = 'Você não tem permissão para Incluir/Excluir/Alterar endereços';
    public const PREENCHA = 'Preencha o campo.';

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return $contexto->pode(self::TRAVA) ? self::MENSAGEM : null;
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return $contexto->pode(self::TRAVA) ? self::MENSAGEM : null;
    }

    /** O CNPJ é obrigatório para a pessoa jurídica e o CPF para a física (D148.php:33-45). */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $valor = static function (string $campo) use ($pedido): string {
            $enviado = $pedido->campos[$campo] ?? '';
            return is_array($enviado) ? '' : trim((string) $enviado);
        };
        $exigido = array('J' => 'D148_Cnpj', 'F' => 'D148_Cpf')[$valor(Formulario::PESSOA)] ?? null;
        return $exigido !== null && $valor($exigido) === '' ? array($exigido => self::PREENCHA) : array();
    }
}
