<?php

namespace Fx\Prog\Cad\Instituicoes;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * src/hardness3/configuracoes/D062.php:5-10: o número do banco não se repete (rDuplicidade,
 * bibliotecas/restricoes.php:74-94), fora o próprio registro na alteração.
 */
final class Regras extends Base
{
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $numero = trim((string) ($pedido->campos['D062_Numero_Banco'] ?? ''));
        if ($numero === '' || $contexto->banco === null) {
            return array();
        }
        $linhas = $contexto->banco->consultar(
            'SELECT D062_Id FROM D062 WHERE D062_Numero_Banco = ? AND D062_Id <> ?',
            array($numero, (string) ($pedido->acaoId ?? '')),
        );
        if ($linhas === false) {
            return array('D062_Numero_Banco' => 'Não foi possível conferir se o número já existe.');
        }
        if ($linhas === array()) {
            return array();
        }
        return array('D062_Numero_Banco' => "O número {$numero} já está cadastrado em outro banco.");
    }
}
