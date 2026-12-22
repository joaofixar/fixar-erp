<?php

namespace Fx\Prog\Fis\Ncmcadastro;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Fiscal > NCM, aba Cadastro (D005, fis003GridD005 e fis003FormNCM): a NCM de todas as empresas. A
 * regra de cada empresa (D149) está em fis/ncm.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: NCM [42].
        return 42;
    }

    public function titulo(): string
    {
        return 'Cadastro NCM (todas as empresas)';
    }

    public function nome(): string
    {
        return 'Cadastro (todas as empresas)';
    }

    /** A classificação depende da CST: só a ficha desenha isso. */
    public function edicao(): string
    {
        return 'ficha';
    }

    /** O legado apaga pela grade (excluirLinha). */
    public function exclui(): bool
    {
        return true;
    }

    /** FIS003::verificarNCMDuplicadas: só avisa. O legado também criava a chave única; aqui o esquema não muda. */
    public function indicadores(Contexto $contexto, string $aba): array
    {
        $repetidas = $contexto->banco?->consultar(
            "SELECT D005_Classificacao_Fiscal AS ncm, D005_Flag_Aplicacao AS ex FROM D005 WHERE D005_Flag_Ativo = 'S'"
            . ' GROUP BY D005_Classificacao_Fiscal, D005_Flag_Aplicacao HAVING COUNT(*) > 1 LIMIT 20'
        );
        if (!is_array($repetidas) || $repetidas === array()) {
            return array();
        }
        $nomes = array_map(static fn (array $l): string => $l['ncm'] . ' EX ' . $l['ex'], $repetidas);
        return array(array('rotulo' => 'NCM ativa repetida', 'quantidade' => count($repetidas), 'soma' => implode(', ', $nomes), 'tom' => 'perigo'));
    }
}
