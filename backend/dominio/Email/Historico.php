<?php

declare(strict_types=1);

namespace Fx\Dominio\Email;

use Fx\Framework\Banco\Conexao;

/**
 * Os envios de cada documento, aceitos ou recusados (fx_email_envio). No Hardness a T139 guardava
 * o envio com uma coluna por tipo de documento; aqui o documento é modelo + id.
 */
final class Historico
{
    /**
     * @param array{empresa: int, usuario: int, modelo: string, documentoId: int, documento: string, remetente: string,
     *     para: list<string>, cc: list<string>, cco: list<string>, assunto: string, texto: string, anexos: list<string>,
     *     erro: ?string} $envio
     */
    public static function registrar(Conexao $banco, array $envio): bool
    {
        $feito = Estrutura::executar(
            $banco,
            'INSERT INTO fx_email_envio (empresa, usuario, modelo, documento_id, documento, remetente, para, cc, cco, assunto, texto, anexos, enviado, erro)'
            . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            array(
                (string) $envio['empresa'],
                (string) $envio['usuario'],
                $envio['modelo'],
                (string) $envio['documentoId'],
                self::cabido($envio['documento'], 20),
                self::cabido($envio['remetente'], 120),
                self::cabido(implode(', ', $envio['para']), 1000),
                self::cabido(implode(', ', $envio['cc']), 1000),
                self::cabido(implode(', ', $envio['cco']), 1000),
                self::cabido($envio['assunto'], 255),
                self::cabido($envio['texto'], 60000),
                self::cabido(implode(', ', $envio['anexos']), 1000),
                $envio['erro'] === null ? '1' : '0',
                self::cabido((string) $envio['erro'], 500),
            )
        );
        if ($feito === false) {
            error_log('[fx email] não registrou o envio: ' . $banco->erro());
        }
        return $feito !== false;
    }

    /**
     * Os envios de um documento, mais recente primeiro, com o nome de quem enviou.
     *
     * @return list<array{quando: string, quem: string, usuario: int, para: string, cc: string, assunto: string,
     *     anexos: string, enviado: bool, erro: string}>|false
     */
    public static function doDocumento(Conexao $banco, int $empresa, string $modelo, int $id): array|false
    {
        $linhas = Estrutura::consultar(
            $banco,
            'SELECT criado_em, usuario, C007_Primeiro_Nome, para, cc, assunto, anexos, enviado, erro FROM fx_email_envio'
            . ' LEFT JOIN C007 ON C007_Id = usuario'
            . ' WHERE empresa = ? AND modelo = ? AND documento_id = ? ORDER BY id DESC LIMIT 50',
            array((string) $empresa, $modelo, (string) $id)
        );
        if ($linhas === false) {
            return false;
        }
        return array_map(static fn (array $l): array => array(
            'quando' => (string) ($l['criado_em'] ?? ''),
            'quem' => trim((string) ($l['C007_Primeiro_Nome'] ?? '')),
            'usuario' => (int) ($l['usuario'] ?? 0),
            'para' => (string) ($l['para'] ?? ''),
            'cc' => (string) ($l['cc'] ?? ''),
            'assunto' => (string) ($l['assunto'] ?? ''),
            'anexos' => (string) ($l['anexos'] ?? ''),
            'enviado' => (string) ($l['enviado'] ?? '0') === '1',
            'erro' => (string) ($l['erro'] ?? ''),
        ), $linhas);
    }

    /**
     * A linha do histórico do documento (a linha do tempo da janela do C.R.M.).
     *
     * @param array{para: string, enviado: bool, erro: string} $envio
     */
    public static function frase(array $envio): string
    {
        return $envio['enviado']
            ? 'Enviou por e-mail para ' . $envio['para']
            : 'E-mail para ' . $envio['para'] . ' não saiu: ' . $envio['erro'];
    }

    private static function cabido(string $texto, int $tamanho): string
    {
        return mb_strlen($texto, 'UTF-8') > $tamanho ? mb_substr($texto, 0, $tamanho - 1, 'UTF-8') . '…' : $texto;
    }
}
