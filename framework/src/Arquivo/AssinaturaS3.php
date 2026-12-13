<?php

namespace Fx\Framework\Arquivo;

/**
 * A assinatura S3 v4 (AWS4-HMAC-SHA256), que o R2 aceita: no cabeçalho, para gravar, apagar e
 * conferir, e no endereço pré-assinado, para ler por tempo limitado. Só o que o armazenador usa:
 * caminho sem query no pedido assinado no cabeçalho.
 */
final readonly class AssinaturaS3
{
    private const ALGORITMO = 'AWS4-HMAC-SHA256';
    private const SERVICO = 's3';

    public function __construct(
        private string $chave,
        private string $segredo,
        private string $regiao,
    ) {
    }

    /**
     * Os cabeçalhos do pedido assinado: os $extras, x-amz-date, x-amz-content-sha256 e o
     * Authorization. O host entra na assinatura; quem envia o põe pela URL.
     *
     * @param array<string, string> $extras
     * @return array<string, string>
     */
    public function cabecalhos(string $metodo, string $host, string $caminho, string $hashDoCorpo, int $agora, array $extras = array()): array
    {
        $cabecalhos = $extras + array('x-amz-date' => self::momento($agora), 'x-amz-content-sha256' => $hashDoCorpo);
        $assinados = array('host' => $host);
        foreach ($cabecalhos as $nome => $valor) {
            $assinados[strtolower($nome)] = trim($valor);
        }
        ksort($assinados, SORT_STRING);
        $nomes = implode(';', array_keys($assinados));
        $canonicos = '';
        foreach ($assinados as $nome => $valor) {
            $canonicos .= $nome . ':' . $valor . "\n";
        }
        $pedido = implode("\n", array($metodo, self::codificar($caminho), '', $canonicos, $nomes, $hashDoCorpo));
        $cabecalhos['Authorization'] = self::ALGORITMO . ' Credential=' . $this->chave . '/' . $this->escopo($agora)
            . ',SignedHeaders=' . $nomes . ',Signature=' . $this->assinar($pedido, $agora);
        return $cabecalhos;
    }

    /** O endereço https de GET pré-assinado, válido por $segundos a partir de $agora. */
    public function endereco(string $host, string $caminho, int $segundos, int $agora): string
    {
        $parametros = array(
            'X-Amz-Algorithm' => self::ALGORITMO,
            'X-Amz-Credential' => $this->chave . '/' . $this->escopo($agora),
            'X-Amz-Date' => self::momento($agora),
            'X-Amz-Expires' => (string) $segundos,
            'X-Amz-SignedHeaders' => 'host',
        );
        ksort($parametros, SORT_STRING);
        $consulta = http_build_query($parametros, '', '&', PHP_QUERY_RFC3986);
        $pedido = implode("\n", array('GET', self::codificar($caminho), $consulta, 'host:' . $host . "\n", 'host', 'UNSIGNED-PAYLOAD'));
        return 'https://' . $host . self::codificar($caminho) . '?' . $consulta . '&X-Amz-Signature=' . $this->assinar($pedido, $agora);
    }

    private function escopo(int $agora): string
    {
        return gmdate('Ymd', $agora) . '/' . $this->regiao . '/' . self::SERVICO . '/aws4_request';
    }

    private function assinar(string $pedido, int $agora): string
    {
        $texto = implode("\n", array(self::ALGORITMO, self::momento($agora), $this->escopo($agora), hash('sha256', $pedido)));
        $chave = hash_hmac('sha256', gmdate('Ymd', $agora), 'AWS4' . $this->segredo, true);
        foreach (array($this->regiao, self::SERVICO, 'aws4_request') as $parte) {
            $chave = hash_hmac('sha256', $parte, $chave, true);
        }
        return hash_hmac('sha256', $texto, $chave);
    }

    /** O instante no formato da assinatura: 20130524T000000Z. */
    private static function momento(int $agora): string
    {
        return gmdate('Ymd\THis\Z', $agora);
    }

    /** Cada pedaço do caminho codificado como o S3 pede; a barra fica. É o caminho da URL também. */
    public static function codificar(string $caminho): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $caminho)));
    }
}
