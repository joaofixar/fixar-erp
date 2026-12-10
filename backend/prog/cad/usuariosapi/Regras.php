<?php

namespace Fx\Prog\Cad\Usuariosapi;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * configuracoes/D178.php:8-10: o token não vazio. Como é segredo, só se exige na inclusão: em
 * branco na alteração, fica o gravado. A key e o token juntos são únicos (I_UNIQUE_D178).
 */
final class Regras extends Base
{
    public const SEM_TOKEN = 'Preencha o token.';
    public const REPETIDO = 'Já existe um usuário da API com essa key e esse token.';

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $token = trim((string) ($pedido->campos['D178_Token'] ?? ''));
        $incluindo = $pedido->acaoId === null || $pedido->acaoId === '';
        if ($token === '') {
            return $incluindo ? array('D178_Token' => self::SEM_TOKEN) : array();
        }
        $outros = $contexto->banco?->consultar(
            'SELECT D178_Id FROM D178 WHERE D178_Key = ? AND D178_Token = ? AND D178_Id <> ? LIMIT 1',
            array(mb_strtoupper(trim((string) ($pedido->campos['D178_Key'] ?? ''))), $token, (string) ($pedido->acaoId ?? '')),
        );
        return is_array($outros) && $outros !== array() ? array('D178_Token' => self::REPETIDO) : array();
    }
}
