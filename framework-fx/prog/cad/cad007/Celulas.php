<?php

namespace Fx\Prog\Cad\Cad007;

/**
 * Colunas livres da grade: excluir e abrir o arquivo do certificado.
 */
final class Celulas
{
    public static function exclusao(array $linha, string $divId): string
    {
        $id = htmlspecialchars((string) ($linha['T140_Id'] ?? ''), ENT_QUOTES, 'UTF-8');
        $div = htmlspecialchars($divId, ENT_QUOTES, 'UTF-8');
        return '<a href="#" onclick="cad007CampoExclusao(\'' . $id . '\', \'' . $div . '\')">'
            . '<span class="ui-icon ui-icon-circle-close" title="Excluir"></span></a>';
    }

    public static function abrir(array $linha, string $divId): string
    {
        $id = rawurlencode((string) ($linha['T140_Id'] ?? ''));
        return '<a href="/cad/cad007/grid_func-ajax/abreCertificado/?ajax=true&acaoId=' . $id . '">Abrir</a>';
    }
}
