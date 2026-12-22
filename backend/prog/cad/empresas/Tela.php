<?php

namespace Fx\Prog\Cad\Empresas;

use Fx\Framework\Contexto;
use Fx\Framework\Tela\Base;

/**
 * Configuração > Empresas (C004), legado cad031 (prog/cad/cad031/tab.php:9, cad031TabEmpresas): a
 * lista das ativas, a aba Inativas e a ficha nas seções do cad031TabCadastroEmpresas (tab.php:32).
 * Os avisos são abas da lista (cad/avisos e cad/avisosinativos). O certificado digital (Certificado), a
 * logomarca e as imagens do B2B (Logo) são comandos da ficha; a inclusão é só da conta 63 (Regras).
 */
class Tela extends Base
{
    public const NAO_ACHADA = 'Empresa não encontrada.';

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
            'avisos' => array('rotulo' => 'Avisos', 'tela' => 'cad/avisos'),
            'avisosinativos' => array('rotulo' => 'Avisos inativos', 'tela' => 'cad/avisosinativos'),
        );
    }

    /** Enviar e baixar o certificado digital da empresa aberta (Certificado). */
    public function comandos(Contexto $contexto, ?string $acaoId): array
    {
        return $acaoId === null || $acaoId === '' ? array() : array_merge(Certificado::comandos((int) $this->permissao()), Logo::comandos((int) $this->permissao()));
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if (!in_array($nome, array(Certificado::ENVIAR, Certificado::BAIXAR, Logo::LOGO, Logo::B2B, Logo::CELULAR), true)) {
            return null;
        }
        $id = (string) ($dados['chave'] ?? '');
        $banco = $contexto->banco;
        if (!$contexto->pode((int) $this->permissao()) || $banco === null || !ctype_digit($id)) {
            return array('ok' => false, 'geral' => self::SEM_PERMISSAO);
        }
        // Sem isso o UPDATE não pega linha nenhuma, a resposta sai ok e os arquivos ficam na pasta.
        $existe = $banco->consultar('SELECT C004_Id AS id FROM C004 WHERE C004_Id = ?', array($id));
        if (!is_array($existe) || $existe === array()) {
            return array('ok' => false, 'geral' => self::NAO_ACHADA);
        }
        return match ($nome) {
            Certificado::ENVIAR => Certificado::receber($contexto, $banco, $id, $dados),
            Certificado::BAIXAR => Certificado::baixar($banco, $id),
            default => Logo::receber($nome, $contexto, $banco, $id, $dados),
        };
    }
}
