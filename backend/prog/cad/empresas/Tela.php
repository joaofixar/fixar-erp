<?php

namespace Fx\Prog\Cad\Empresas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Configuração > Empresas (C004), legado cad031 (prog/cad/cad031/tab.php:9, cad031TabEmpresas): a
 * lista das ativas, a aba Inativas e a ficha nas seções do cad031TabCadastroEmpresas (tab.php:32).
 * Ficam para os tickets seguintes: Avisos, Rodapé, Logo, LogoB2B e a seção MDF-e. O certificado
 * digital é comando da ficha (Certificado); a inclusão é só da conta 63 (Regras).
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

    public function abasDaLista(): array
    {
        return array(
            'inativas' => array('rotulo' => 'Inativas', 'tela' => 'cad/empresasinativas'),
        );
    }

    /** Enviar e baixar o certificado digital da empresa aberta (Certificado). */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return $acaoId === null || $acaoId === '' ? array() : Certificado::comandos((int) $this->permissao());
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array(Certificado::ENVIAR, Certificado::BAIXAR), true)) {
            return null;
        }
        $id = (string) ($dados['chave'] ?? '');
        $banco = $contexto->banco;
        if (!$contexto->pode((int) $this->permissao()) || $banco === null || !ctype_digit($id)) {
            return array('ok' => false, 'geral' => self::SEM_PERMISSAO);
        }
        return $nome === Certificado::ENVIAR ? Certificado::receber($contexto, $banco, $id, $dados) : Certificado::baixar($banco, $id);
    }
}
