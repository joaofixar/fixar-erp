<?php

namespace Fx\Prog\Imp\Dichecklist;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;
use Fx\Prog\Imp\Di\Regras as DaDi;

final class Regras extends Base
{
    public const SO_DO_CADASTRO = 'Os itens vêm do cadastro do checklist. Use Trazer itens.';

    /** O item passou a feito nesta gravação, sem data nova: vale a de hoje. */
    private bool $marcou = false;

    public function pertence(Contexto $contexto, string $id): bool
    {
        $linhas = ctype_digit($id) ? $contexto->banco?->consultar('SELECT T161_Id FROM T161 JOIN T075 ON T075_Id = T161_T075_Id WHERE T161_Id = ? AND T075_C004_Id = ?', array($id, $contexto->empresa)) : null;
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        return (string) $pedido->acaoId === '' ? self::SO_DO_CADASTRO : DaDi::semDi($contexto, $pedido, 'T161_T075_Id');
    }

    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        if (($pedido->campos['T161_Flag_Ok'] ?? '') !== 'S') {
            return array();
        }
        $linhas = $contexto->banco?->consultar("SELECT 'fx_di_item_do_checklist' AS fx_origem, T161_Flag_Ok, T161_Data FROM T161 WHERE T161_Id = ?", array((string) $pedido->acaoId));
        if (!is_array($linhas) || !isset($linhas[0])) {
            return array('T161_Flag_Ok' => DaDi::FALHA);
        }
        $data = trim((string) ($pedido->campos['T161_Data'] ?? ''));
        $this->marcou = $linhas[0]['T161_Flag_Ok'] !== 'S' && ($data === '' || Validacao::dataIso($data) === (string) $linhas[0]['T161_Data']);
        return array();
    }

    /**
     * Marcar grava a data de hoje, também ao marcar de novo (updateT161_Flag_Ok, IMP003.php:30-46). A data que a pessoa
     * informou fica. Diferença: desmarcar não muda a data; no Hardness vira a de hoje.
     */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return $this->marcou ? array('UPDATE T161 SET T161_Data = CURDATE() WHERE T161_Id = ' . $id) : array();
    }

    /** insereRegistrosT161 (IMP003.php:54-77). */
    public static function trazer(string $di): string
    {
        return "INSERT INTO T161 (T161_D122_Id, T161_T075_Id, T161_Flag_Ok) SELECT D122_Id, T075_Id, 'N' FROM D122 JOIN T075 ON T075_Id = " . (int) $di
            . ' WHERE NOT EXISTS (SELECT 1 FROM T161 AS A WHERE A.T161_D122_Id = D122_Id AND A.T161_T075_Id = T075_Id)';
    }
}
