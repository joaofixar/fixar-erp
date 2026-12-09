<?php

namespace Fx\Prog\Fis\Xmlnfe;

use Fx\Dominio\Fiscal\ExportacaoXml;
use Fx\Framework\Contexto;

/** Fiscal > Exportar XML NF-e (prog/fis/fis007, fis007FormExportarXMLNFe). */
final class Tela extends Exportacao
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Fiscal > Exportar XML NF-e [47].
        return 47;
    }

    public function titulo(): string
    {
        return 'Exportar XML NF-e';
    }

    public function nome(): string
    {
        return 'Notas emitidas';
    }

    /** prog/fis/fis007/form.php:55-65. */
    protected function campos(Contexto $contexto): array
    {
        $ufs = array('' => '');
        foreach ($contexto->banco?->consultar('SELECT D018_Id AS id, D018_UF AS uf FROM D018 ORDER BY D018_UF') ?: array() as $linha) {
            $ufs[(string) $linha['id']] = (string) $linha['uf'];
        }
        return array(
            self::simNao('canceladas', 'Incluir as canceladas'),
            self::simNao('separar', 'Separar por CFOP'),
            array('id' => 'cliente', 'rotulo' => 'Cliente', 'tipo' => 'busca', 'busca' => 'cad/clientes'),
            array('id' => 'uf', 'rotulo' => 'UF', 'tipo' => 'escolha', 'opcoes' => $ufs),
        );
    }

    protected function exportar(ExportacaoXml $exportacao, array $dados): array
    {
        return $exportacao->nfe($dados);
    }
}
