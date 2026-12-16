<?php

declare(strict_types=1);

namespace Fx\Dominio\Vendas;

/**
 * O link público do PDF do orçamento ou do pedido, que o vendedor manda pelo WhatsApp (ADR 0063).
 * Vale 30 dias e não abre sessão: o que dá acesso é a assinatura HMAC do tipo, do número e do prazo.
 * O PDF é gerado na hora, com os dados de quando o cliente abre.
 *
 * O segredo vem de FX_LINK_SEGREDO; sem ela, deriva da senha do banco (FX_DB_SENHA), que só o servidor
 * conhece. Trocar o segredo invalida os links já enviados.
 */
final class LinkDoPdf
{
    public const DIAS = 30;
    public const CAMINHO = '/fx/pdf/';

    /** @param array<string, string|false> $ambiente getenv() */
    public static function segredo(array $ambiente): string
    {
        $proprio = trim((string) ($ambiente['FX_LINK_SEGREDO'] ?? ''));
        if ($proprio !== '') {
            return $proprio;
        }
        $banco = (string) ($ambiente['FX_DB_SENHA'] ?? '');
        return $banco === '' ? '' : hash('sha256', 'fx-link-do-pdf|' . $banco);
    }

    /** O caminho assinado (sem o domínio): /fx/pdf/?d=o174692-1799999999-assinatura. */
    public static function caminho(string $segredo, string $tipo, int $id, int $agora): string
    {
        $letra = $tipo === 'pedido' ? 'p' : 'o';
        $vence = $agora + self::DIAS * 86400;
        $corpo = $letra . $id . '-' . $vence;
        return self::CAMINHO . '?d=' . $corpo . '-' . self::assinatura($segredo, $corpo);
    }

    /**
     * O documento do link, ou null se a assinatura não confere ou o prazo passou.
     *
     * @return array{tipo: string, id: int}|null
     */
    public static function ler(string $segredo, string $d, int $agora): ?array
    {
        if ($segredo === '' || preg_match('/^([op])(\d{1,10})-(\d{10})-([A-Za-z0-9_-]{22,64})$/', $d, $m) !== 1) {
            return null;
        }
        $corpo = $m[1] . $m[2] . '-' . $m[3];
        if (!hash_equals(self::assinatura($segredo, $corpo), $m[4]) || (int) $m[3] < $agora) {
            return null;
        }
        return array('tipo' => $m[1] === 'p' ? 'pedido' : 'orcamento', 'id' => (int) $m[2]);
    }

    private static function assinatura(string $segredo, string $corpo): string
    {
        return rtrim(strtr(base64_encode(substr(hash_hmac('sha256', $corpo, $segredo, true), 0, 18)), '+/', '-_'), '=');
    }
}
