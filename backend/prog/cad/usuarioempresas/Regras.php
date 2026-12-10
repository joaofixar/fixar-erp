<?php

namespace Fx\Prog\Cad\Usuarioempresas;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * CAD030::verificaDuplicidade (bibliotecas/classes/CAD030.php): o usuário tem um perfil só em cada
 * empresa. O legado confere só na inclusão; aqui a alteração também, sem contar a própria linha.
 * O legado não impede o usuário de ficar sem empresa, e esta tela também não.
 */
final class Regras extends Base
{
    public const REPETIDA = 'Registro já incluído.';
    public const SEM_USUARIO = 'A empresa e o perfil se gravam na ficha do usuário.';

    /**
     * Aberta sozinha (sem a rota do pai), a tela gravaria a C019 sem usuário; a 63 fica fora
     * (ADR 0027), como nas listas de usuários.
     */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        $usuario = (string) ($pedido->campos['C019_C007_Id'] ?? '');
        return $usuario === '' || $usuario === '63' ? self::SEM_USUARIO : null;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = $contexto->banco?->consultar('SELECT C019_C007_Id FROM C019 WHERE C019_Id = ?', array($id));
        return is_array($linhas) && $linhas !== array() && (string) ($linhas[0]['C019_C007_Id'] ?? '63') !== '63';
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $usuario = (string) ($pedido->campos['C019_C007_Id'] ?? '');
        $empresa = (string) ($pedido->campos['C019_C004_Id'] ?? '');
        if ($usuario === '' || $empresa === '') {
            return array();
        }
        $linhas = $contexto->banco?->consultar(
            'SELECT C019_C021_Id, C007_Primeiro_Nome, C004_Nome_Empresa FROM C019'
            . ' LEFT JOIN C007 ON C007_Id = C019_C007_Id LEFT JOIN C004 ON C004_Id = C019_C004_Id'
            . ' WHERE C019_C007_Id = ? AND C019_C004_Id = ? AND C019_Id <> ? LIMIT 1',
            array($usuario, $empresa, (string) ($pedido->acaoId ?? '')),
        );
        if (!is_array($linhas) || $linhas === array()) {
            return array();
        }
        $linha = $linhas[0];
        if ((string) ($linha['C019_C021_Id'] ?? '') === (string) ($pedido->campos['C019_C021_Id'] ?? '')) {
            return array('C019_C021_Id' => self::REPETIDA);
        }
        return array('C019_C004_Id' => 'O usuário "' . ($linha['C007_Primeiro_Nome'] ?? '') . '" já possui um perfil cadastrado para a empresa "' . ($linha['C004_Nome_Empresa'] ?? '') . '".');
    }
}
