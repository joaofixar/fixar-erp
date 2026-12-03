<?php

namespace Fx\Prog\Cad\Cad007;

use Fx\Framework\Contexto;
use Fx\Framework\Leitor\Programa;
use Fx\Framework\Tela\Base;

/**
 * Certificados (T140).
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        // Sem C029 própria para gravar: Regras::recusa decide pela 186/187 e pelo pré-cadastro.
        return null;
    }

    public function titulo(): string
    {
        return 'Certificados';
    }

    public function tamanho(): array
    {
        return array(520, 280);
    }

    public function tituloEditar(): string
    {
        return 'Editar Certificado';
    }

    public function tamanhoEditar(): array
    {
        return array(1200, 700);
    }

    /** O cad007tab02 do tab.php: com id entra a aba de produtos. */
    public function abas(?string $acaoId, Contexto $contexto): array
    {
        $GLOBALS['fx_tabs_list'] = array();
        Programa::capturar($contexto->raiz, 'prog/cad/cad007/tab.php', 'cad007tab02', $acaoId, $contexto->g());
        $lista = $GLOBALS['fx_tabs_list'];
        $filhas = array();
        foreach (is_array($lista) ? $lista : array() as $aba) {
            if (is_array($aba)) {
                $filhas[] = array('rota' => (string) ($aba[1] ?? ''), 'titulo' => (string) ($aba[2] ?? ''));
            }
        }
        return array(array('acao' => 'abas', 'filhas' => $filhas));
    }
}
