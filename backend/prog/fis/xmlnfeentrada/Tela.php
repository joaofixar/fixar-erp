<?php

namespace Fx\Prog\Fis\Xmlnfeentrada;

use Fx\Dominio\Fiscal\ExportacaoXml;
use Fx\Framework\Contexto;
use Fx\Prog\Fis\Xmlnfe\Exportacao;

/** Fiscal > Exportar XML NF-e (Entrada) (prog/fis/fis007, fis007FormExportarXMLNFeEntrada). */
final class Tela extends Exportacao
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Fiscal > Exportar XML NF-e (Entrada) [167].
        return 167;
    }

    public function titulo(): string
    {
        return 'Exportar XML NF-e (Entrada)';
    }

    public function nome(): string
    {
        return 'Notas recebidas';
    }

    /** prog/fis/fis007/form.php:182. */
    protected function campos(Contexto $contexto): array
    {
        return array(self::simNao('separar', 'Separar por CFOP'));
    }

    protected function exportar(ExportacaoXml $exportacao, array $dados): array
    {
        return $exportacao->nfeEntrada($dados);
    }
}
