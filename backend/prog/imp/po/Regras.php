<?php

namespace Fx\Prog\Imp\Po;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Imp\Di\Regras as DaDi;

/** O cabeçalho da PO (imp005FormDi, form.php:13-283). A exclusão da lista do Hardness (grid.php:22) ficou de fora: a spec só pede cancelar. */
final class Regras extends Base
{
    public const SEM_PO = 'Purchase Order não encontrada.';

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T295_Id FROM T295 WHERE T295_Id = ? AND T295_C004_Id = ?', array($id, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }

    /** A coluna é inteira: o banco trocaria o texto por 0 sem avisar. */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $valor = trim((string) ($pedido->campos['T295_Codigo_Moeda'] ?? ''));
        return $valor === '' || ctype_digit($valor) ? array() : array('T295_Codigo_Moeda' => DaDi::SO_NUMERO);
    }

    /**
     * A empresa, o comprador e as observações padrão da empresa (form.php:233-235). Diferença: o Hardness troca pelo
     * padrão até o que a pessoa escreveu. O que soma no custo sai como na D.I. nova (configuracoes/T075.php:6-9): a ficha
     * ainda não tem esses campos, a coluna nasce em N e a D.I. gerada herdaria o custo menor.
     */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array(
            'UPDATE T295 SET T295_C004_Id = ' . $contexto->empresa . ', T295_C007_Id = IF(IFNULL(T295_C007_Id, 0) > 0, T295_C007_Id, ' . $contexto->usuario . '),'
            . " T295_Important_Remark = IF(IFNULL(T295_Important_Remark, '') != '', T295_Important_Remark, (SELECT C004_Observao_Purchase_Order FROM C004 WHERE C004_Id = " . $contexto->empresa . ')),'
            . " T295_Somar_PIS_Custo = 'S', T295_Somar_COFINS_Custo = 'S', T295_Somar_Seguro_Custo = 'S', T295_Somar_AFRMM_Custo = 'S'"
            . ' WHERE T295_Id = ' . $id,
        );
    }

    /** A previsão de chegada decide se a PO conta como OC do produto (D009_Quantidade_OC_3.sql:42-53). */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array(DaDi::refazerOc('SELECT T296_D009_Id FROM T296 WHERE T296_T295_Id = ' . $id));
    }
}
