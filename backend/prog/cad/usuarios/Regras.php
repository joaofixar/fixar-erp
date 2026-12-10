<?php

namespace Fx\Prog\Cad\Usuarios;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * O recorte dos ativos (C007_Ativo = S) e a regra do login; Usuariosinativos\Regras troca o
 * recorte. A conta 63 é a especial e fica na porta do Hardness (ADR 0027): não abre nem grava aqui.
 */
class Regras extends Base
{
    protected const ATIVO = 'S';

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($id === '63' || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco?->consultar('SELECT C007_Ativo FROM C007 WHERE C007_Id = ?', array($id));
        return is_array($linhas) && ($linhas[0]['C007_Ativo'] ?? null) === static::ATIVO;
    }

    /** form.php:266-283: o login não pode ser o de outro usuário ativo. */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $login = trim((string) ($pedido->campos['C007_Login'] ?? ''));
        if ($login === '') {
            return array();
        }
        $outros = $contexto->banco?->consultar(
            "SELECT CONCAT(C007_Id, ' - ', C007_Primeiro_Nome) AS usuario FROM C007 WHERE C007_Login = ? AND C007_Id <> ? AND C007_Ativo = 'S'",
            array($login, (string) ($pedido->acaoId ?? '')),
        );
        if (!is_array($outros) || $outros === array()) {
            return array();
        }
        return array('C007_Login' => 'Esse login já está sendo utilizado pelos usuários: ' . implode(', ', array_column($outros, 'usuario')) . '.');
    }
}
