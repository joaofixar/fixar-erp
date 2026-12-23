<?php

namespace Fx\Prog\Fin\Projecaolancamentos;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Fin\Projecao\Projecao;

/** O lançamento nasce no caixa; aqui só se troca a conta, de qualquer empresa, como no legado. */
final class Regras extends Base
{
    /** C029 271: marcada, a pessoa NÃO altera lançamento. */
    private const NAO_ALTERAR = 271;

    /** O restricaoTravar do alterar (configuracoes/T019.php:22-28), que o legado confere na célula (prog/sistema/funcoes/editarCampo.php:88). */
    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        if (($pedido->acaoId ?? '') === '') {
            return 'O lançamento nasce no caixa; aqui só se troca a conta.';
        }
        $linhas = $contexto->banco?->consultar('SELECT T019_Conciliado FROM T019 WHERE T019_Id = ?', array($pedido->acaoId));
        if (!is_array($linhas)) {
            return 'Não foi possível conferir se o lançamento está conciliado.';
        }
        if ((string) ($linhas[0]['T019_Conciliado'] ?? '') === '1') {
            return 'Lançamento já conciliado.';
        }
        return $contexto->pode(self::NAO_ALTERAR) ? 'A ação 271 está marcada no seu perfil: não permitir alterar lançamentos.' : null;
    }

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T019_Id FROM T019 WHERE T019_Id = ?', array($id)) : null;
        return is_array($linhas) && $linhas !== array();
    }

    /** O updateAfter da T019: a célula do legado grava pelo mysql_query, que o dispara (bibliotecas/funcoesGerais.php:296,307). */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return Projecao::doLancamento((string) $contexto->empresa, $id);
    }
}
