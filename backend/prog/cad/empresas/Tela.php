<?php

namespace Fx\Prog\Cad\Empresas;

use Fx\Framework\Tela\Base;

/**
 * Configuração > Empresas (C004), legado cad031 (prog/cad/cad031/tab.php:9, cad031TabEmpresas): a
 * lista das ativas, a aba Inativas e a ficha nas seções do cad031TabCadastroEmpresas (tab.php:32).
 * Ficam para os tickets seguintes: Avisos, Rodapé, Logo, LogoB2B, a seção MDF-e, o certificado
 * digital e a inclusão (só a conta 63 inclui, e o CAD031::inserirAposC004 semeia a empresa nova).
 */
class Tela extends Base
{
    public function permissao(): ?int
    {
        // backend/menu/entradas.php: Empresas [57].
        return 57;
    }

    public function titulo(): string
    {
        return 'Empresas';
    }

    public function tituloEditar(): string
    {
        return 'Empresa';
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array(
            'inativas' => array('rotulo' => 'Inativas', 'tela' => 'cad/empresasinativas'),
        );
    }
}
