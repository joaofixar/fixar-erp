<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

use Fx\Framework\Contexto;

/**
 * A mensagem que não nasce de um documento: a nova e a resposta da caixa de e-mails (prog/est/emails). Fica fora de
 * Modelos::LISTA de propósito: a janela do documento abre por modelo e id. Na resposta, o id é o do documento da
 * mensagem respondida, e só serve aos filtros da caixa.
 */
final class Mensagem implements Modelo
{
    /**
     * @param list<string> $para
     * @param string $documento o código do documento da mensagem respondida, ou ''
     * @param array<string, string> $cabecalhos os do fio, na resposta
     */
    public function __construct(
        private readonly array $para,
        private readonly string $assunto,
        private readonly string $texto,
        private readonly string $documento = '',
        private readonly array $cabecalhos = array(),
    ) {
    }

    public function chave(): string
    {
        return 'mensagem';
    }

    public function permissoes(): array
    {
        return array(13);
    }

    public function rascunho(Contexto $contexto, int $id): array|string
    {
        $linhas = $contexto->banco?->consultar('SELECT C004_Nome_Abreviado, C004_Nome_Empresa FROM C004 WHERE C004_Id = ?', array($contexto->empresa));
        $empresa = is_array($linhas) ? ($linhas[0] ?? array()) : array();
        return array(
            'documento' => $this->documento,
            'titulo' => $this->assunto,
            'cliente' => '',
            'empresa' => trim((string) ($empresa['C004_Nome_Abreviado'] ?? '')) ?: trim((string) ($empresa['C004_Nome_Empresa'] ?? '')),
            'para' => $this->para,
            'cc' => array(),
            'assunto' => $this->assunto,
            'texto' => $this->texto,
            'resumo' => array(),
            'itens' => null,
            'anexos' => array(),
            'avisos' => array(),
            'cabecalhos' => $this->cabecalhos,
        );
    }

    public function remetente(Contexto $contexto): ?array
    {
        return $contexto->banco === null ? null : Caixa::doUsuario($contexto->banco, $contexto->usuario);
    }

    public function anexos(Contexto $contexto, int $id): array|string
    {
        return array();
    }

    public function enviado(Contexto $contexto, int $id): void
    {
        // Sem documento para marcar: o histórico (fx_email_envio) é a marca.
    }
}
