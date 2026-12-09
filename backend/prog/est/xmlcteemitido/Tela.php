<?php

namespace Fx\Prog\Est\Xmlcteemitido;

use Fx\Dominio\Fiscal\ExportacaoXml;
use Fx\Framework\Contexto;
use Fx\Prog\Est\Xmlcte\Tela as Recebidos;
use Fx\Prog\Fis\Xmlnfe\Exportacao;

/** Fiscal > Exportar XML CT-e (Emitido) (prog/est/est018, est018FormExportarXMLConhecimentosEmitidos). */
final class Tela extends Exportacao
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Fiscal > Exportar XML CT-e (Emitido) [297].
        return 297;
    }

    public function titulo(): string
    {
        return 'Exportar XML CT-e (Emitido)';
    }

    public function nome(): string
    {
        return 'Conhecimentos emitidos';
    }

    /** A Transportadora está comentada no formulário (prog/est/est018/form.php:180). */
    protected function campos(Contexto $contexto): array
    {
        return array(array('id' => 'data', 'rotulo' => 'Buscar pela data', 'tipo' => 'escolha', 'opcoes' => Recebidos::DATAS, 'valor' => '1'));
    }

    protected function exportar(ExportacaoXml $exportacao, array $dados): array
    {
        return $exportacao->cte($dados, true);
    }
}
