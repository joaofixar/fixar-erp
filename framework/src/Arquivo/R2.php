<?php

namespace Fx\Framework\Arquivo;

use Closure;

/**
 * O bucket do ERP no Cloudflare R2 (ADR 0032), pela API S3 com assinatura v4 e sem SDK. O
 * arquivo fica privado: lê-se pelo endereço pré-assinado, que vence.
 *
 * O ambiente dá a conta, a chave de acesso, o segredo e o bucket nas FX_R2_*. FX_R2_PREFIXO,
 * opcional, separa os ambientes no mesmo bucket. Sem uma das obrigatórias, não há armazenador e
 * a tela trata como ambiente sem bucket.
 */
final class R2 implements Armazenador
{
    private const REGIAO = 'auto';
    private const ESPERA_CONEXAO = 5;
    private const ESPERA_TOTAL = 20;
    // O HEAD está no caminho da consulta sessao, de que o flutuante depende: sem resposta logo,
    // fica a inicial.
    private const ESPERA_DO_HEAD = 3;

    private readonly AssinaturaS3 $assinatura;
    private readonly string $host;
    /** @var Closure(string, string, array<string, string>, string): int o status HTTP; 0 sem resposta */
    private readonly Closure $transporte;

    private function __construct(
        string $conta,
        string $chave,
        string $segredo,
        private readonly string $bucket,
        private readonly string $prefixo,
        ?Closure $transporte,
    ) {
        $this->assinatura = new AssinaturaS3($chave, $segredo, self::REGIAO);
        $this->host = $conta . '.r2.cloudflarestorage.com';
        $this->transporte = $transporte ?? self::curl(...);
    }

    /**
     * @param array<string, string> $ambiente o getenv()
     * @param ?Closure $transporte o pedido HTTP (metodo, url, cabecalhos, corpo) => status; o padrão é o curl
     */
    public static function doAmbiente(array $ambiente, ?Closure $transporte = null): ?self
    {
        $conta = (string) ($ambiente['FX_R2_CONTA'] ?? '');
        $chave = (string) ($ambiente['FX_R2_CHAVE'] ?? '');
        $segredo = (string) ($ambiente['FX_R2_SEGREDO'] ?? '');
        $bucket = (string) ($ambiente['FX_R2_BUCKET'] ?? '');
        $prefixo = trim((string) ($ambiente['FX_R2_PREFIXO'] ?? ''), '/');
        if (preg_match('/^[A-Za-z0-9]+$/', $conta) !== 1 || $chave === '' || $segredo === ''
            || preg_match('/^[a-z0-9][a-z0-9-]{1,61}[a-z0-9]$/', $bucket) !== 1
            || ($prefixo !== '' && preg_match('#^[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*$#', $prefixo) !== 1)) {
            return null;
        }
        return new self($conta, $chave, $segredo, $bucket, $prefixo, $transporte);
    }

    public function guardar(string $chave, string $conteudo, string $tipo): bool
    {
        $status = $this->pedir('PUT', $chave, $conteudo, array('Content-Type' => $tipo));
        return $status >= 200 && $status < 300;
    }

    public function apagar(string $chave): bool
    {
        $status = $this->pedir('DELETE', $chave);
        return ($status >= 200 && $status < 300) || $status === 404;
    }

    public function existe(string $chave): bool
    {
        return $this->pedir('HEAD', $chave) === 200;
    }

    public function endereco(string $chave, int $segundos): string
    {
        return $this->assinatura->endereco($this->host, $this->caminho($chave), $segundos, time());
    }

    private function caminho(string $chave): string
    {
        return '/' . $this->bucket . '/' . ($this->prefixo === '' ? '' : $this->prefixo . '/') . ltrim($chave, '/');
    }

    /** @param array<string, string> $extras */
    private function pedir(string $metodo, string $chave, string $corpo = '', array $extras = array()): int
    {
        $caminho = $this->caminho($chave);
        $cabecalhos = $this->assinatura->cabecalhos($metodo, $this->host, $caminho, hash('sha256', $corpo), time(), $extras);
        $url = 'https://' . $this->host . AssinaturaS3::codificar($caminho);
        return ($this->transporte)($metodo, $url, $cabecalhos, $corpo);
    }

    /** @param array<string, string> $cabecalhos */
    private static function curl(string $metodo, string $url, array $cabecalhos, string $corpo): int
    {
        if (!function_exists('curl_init')) {
            return 0;
        }
        $linhas = array();
        foreach ($cabecalhos as $nome => $valor) {
            $linhas[] = $nome . ': ' . $valor;
        }
        $pedido = curl_init($url);
        if ($pedido === false) {
            return 0;
        }
        curl_setopt_array($pedido, array(
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_NOBODY => $metodo === 'HEAD',
            CURLOPT_HTTPHEADER => $linhas,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => $metodo === 'HEAD' ? self::ESPERA_DO_HEAD : self::ESPERA_CONEXAO,
            CURLOPT_TIMEOUT => $metodo === 'HEAD' ? self::ESPERA_DO_HEAD : self::ESPERA_TOTAL,
        ));
        if ($metodo === 'PUT') {
            curl_setopt($pedido, CURLOPT_POSTFIELDS, $corpo);
        }
        $resposta = curl_exec($pedido);
        return $resposta === false ? 0 : (int) curl_getinfo($pedido, CURLINFO_RESPONSE_CODE);
    }
}
