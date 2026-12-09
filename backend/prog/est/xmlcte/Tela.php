<?php

namespace Fx\Prog\Est\Xmlcte;

use Fx\Dominio\Fiscal\ExportacaoXml;
use Fx\Framework\Contexto;
use Fx\Prog\Fis\Xmlnfe\Exportacao;

/** Fiscal > Exportar XML CT-e (Recebido) (prog/est/est018, est018FormExportarXMLConhecimentos). */
final class Tela extends Exportacao
{
    /** prog/est/est018/form.php:58-62: Emissão, o padrão, ou Lançamento. */
    public const DATAS = array('1' => 'Emissão', '2' => 'Lançamento');

    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Fiscal > Exportar XML CT-e (Recebido) [48].
        return 48;
    }

    public function titulo(): string
    {
        return 'Exportar XML CT-e (Recebido)';
    }

    public function nome(): string
    {
        return 'Conhecimentos recebidos';
    }

    protected function campos(Contexto $contexto): array
    {
        return array(
            array('id' => 'data', 'rotulo' => 'Buscar pela data', 'tipo' => 'escolha', 'opcoes' => self::DATAS, 'valor' => '1'),
            array('id' => 'transportadora', 'rotulo' => 'Transportadora', 'tipo' => 'busca', 'busca' => 'cad/transportadoras'),
        );
    }

    protected function exportar(ExportacaoXml $exportacao, array $dados): array
    {
        return $exportacao->cte($dados, false);
    }
}
