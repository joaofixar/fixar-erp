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

    public function __construct(
        private string $chave,
        private string $segredo,
        private string $regiao,
        private string $servico = 's3',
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
        $data = gmdate('Ymd\THis\Z', $agora);
        $cabecalhos = $extras + array('x-amz-date' => $data, 'x-amz-content-sha256' => $hashDoCorpo);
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
        $pedido = implode("\n", array($metodo, self::caminho($caminho), '', $canonicos, $nomes, $hashDoCorpo));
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
            'X-Amz-Date' => gmdate('Ymd\THis\Z', $agora),
            'X-Amz-Expires' => (string) $segundos,
            'X-Amz-SignedHeaders' => 'host',
        );
        ksort($parametros, SORT_STRING);
        $consulta = http_build_query($parametros, '', '&', PHP_QUERY_RFC3986);
        $pedido = implode("\n", array('GET', self::caminho($caminho), $consulta, 'host:' . $host . "\n", 'host', 'UNSIGNED-PAYLOAD'));
        return 'https://' . $host . self::caminho($caminho) . '?' . $consulta . '&X-Amz-Signature=' . $this->assinar($pedido, $agora);
    }

    private function escopo(int $agora): string
    {
        return gmdate('Ymd', $agora) . '/' . $this->regiao . '/' . $this->servico . '/aws4_request';
    }

    private function assinar(string $pedido, int $agora): string
    {
        $texto = implode("\n", array(self::ALGORITMO, gmdate('Ymd\THis\Z', $agora), $this->escopo($agora), hash('sha256', $pedido)));
        $chave = hash_hmac('sha256', gmdate('Ymd', $agora), 'AWS4' . $this->segredo, true);
        foreach (array($this->regiao, $this->servico, 'aws4_request') as $parte) {
            $chave = hash_hmac('sha256', $parte, $chave, true);
        }
        return hash_hmac('sha256', $texto, $chave);
    }

    /** Cada pedaço do caminho codificado como o S3 pede; a barra fica. */
    private static function caminho(string $caminho): string
    {
        return implode('/', array_map('rawurlencode', explode('/', $caminho)));
    }
}
