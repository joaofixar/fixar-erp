<?php

namespace Fx\Framework\Rota;

/**
 * A defesa contra CSRF: um envio (POST) só vale se veio de uma página do próprio site. Sem isso, um
 * site qualquer aberto por quem está logado poderia gravar ou excluir em nome dele, porque o
 * navegador manda o cookie da sessão junto.
 *
 * O navegador diz de onde veio o pedido, e a página não consegue mentir nesses cabeçalhos:
 * - Sec-Fetch-Site, que os navegadores atuais mandam: só same-origin (ou none, digitado) passa;
 * - Origin, nos mais antigos: o host tem de ser o do pedido (ou o X-Forwarded-Host do proxy).
 * Sem nenhum dos dois não é navegador (curl, script), que não carrega a sessão de ninguém: passa.
 */
final class Origem
{
    public const RECUSA = 'Envio recusado: o pedido não veio de uma página do sistema.';

    /** null = pode seguir; texto = a recusa. $servidor é o $_SERVER. */
    public static function recusa(array $servidor): ?string
    {
        $metodo = strtoupper((string) ($servidor['REQUEST_METHOD'] ?? 'GET'));
        if (in_array($metodo, array('GET', 'HEAD', 'OPTIONS'), true)) {
            return null;
        }
        $site = strtolower(trim((string) ($servidor['HTTP_SEC_FETCH_SITE'] ?? '')));
        if ($site !== '') {
            return in_array($site, array('same-origin', 'none'), true) ? null : self::RECUSA;
        }
        $origem = trim((string) ($servidor['HTTP_ORIGIN'] ?? ''));
        if ($origem === '') {
            return null;
        }
        $deOnde = self::host($origem);
        $hosts = array_filter(array(
            strtolower((string) ($servidor['HTTP_HOST'] ?? '')),
            strtolower(trim(explode(',', (string) ($servidor['HTTP_X_FORWARDED_HOST'] ?? ''))[0])),
        ));
        return $deOnde !== '' && in_array($deOnde, $hosts, true) ? null : self::RECUSA;
    }

    /** host[:porta] de uma origem (https://erp.exemplo.com:8443); vazio se não é origem (o "null" de um sandbox). */
    private static function host(string $origem): string
    {
        $partes = parse_url($origem);
        if (!is_array($partes) || !isset($partes['host'])) {
            return '';
        }
        return strtolower($partes['host'] . (isset($partes['port']) ? ':' . $partes['port'] : ''));
    }
}
