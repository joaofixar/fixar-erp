<?php

namespace Fx\Dominio\Comex;

use Fx\Framework\Contexto;

/**
 * As duas etapas da compra internacional antes da D.I. A T293, a T294 e a T299 da Quotation têm as colunas da T295, da
 * T296 e da T300 da PO: as telas são escritas com os nomes da PO, e traduzir() os troca.
 */
enum Compra
{
    case Quotation;
    case Po;

    public const SEM_QUOTATION = 'Quotation não encontrada.';
    public const SEM_PO = 'Purchase Order não encontrada.';

    private const PARA_QUOTATION = array('T295' => 'T293', 'T296' => 'T294', 'T300' => 'T299', "'fx_po_" => "'fx_quotation_");

    /** As abas da Importação (imp003/tab.php:20-23). */
    public function permissao(): int
    {
        return $this === self::Po ? 261 : 260;
    }

    public function nome(): string
    {
        return $this === self::Po ? 'PO' : 'Quotation';
    }

    public function naoEncontrada(): string
    {
        return $this === self::Po ? self::SEM_PO : self::SEM_QUOTATION;
    }

    /** Troca os nomes das tabelas da PO, no SQL ou na coluna, pelos desta etapa. */
    public function traduzir(string $texto): string
    {
        return $this === self::Po ? $texto : strtr($texto, self::PARA_QUOTATION);
    }

    /** O documento é da empresa da sessão. */
    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar($this->traduzir('SELECT T295_Id FROM T295 WHERE T295_Id = ? AND T295_C004_Id = ?'), array($id, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }
}
