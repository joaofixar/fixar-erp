<?php

namespace Fx\Dominio\Fiscal\Nfe;

use NFePHP\Common\Certificate;
use NFePHP\NFe\Tools;

/**
 * A conversa com a Sefaz pela sped-nfe: a configuração da empresa, o certificado A1 e a assinatura
 * (que também valida o XML contra o esquema oficial). O legado usava o nfe4 próprio
 * (src/hardness3/hardness/class/nfe4*.php); a biblioteca acompanha as notas técnicas.
 */
final class Sefaz
{
    /**
     * O esquema com o grupo da Reforma (IBS/CBS) e o anterior. PL_010i (07/12/2026) traz a NT 2026.005
     * (Simples: tpRegimeIBSCBS, cAtivSN, gTribSN); o PL_010_V1.30 recusava esses grupos.
     */
    public const ESQUEMA_REFORMA = 'PL_010i';
    public const ESQUEMA = 'PL_009_V4';

    /**
     * @param array{razao: string, uf: string, cnpj: string, ambiente: int, reforma: bool} $empresa
     * @param string $pfx o conteúdo do certificado A1
     */
    public static function ferramentas(array $empresa, string $pfx, string $senha): Tools
    {
        $config = array(
            'atualizacao' => date('Y-m-d H:i:s'),
            'tpAmb' => $empresa['ambiente'] === 1 ? 1 : 2,
            'razaosocial' => $empresa['razao'],
            'siglaUF' => $empresa['uf'],
            'cnpj' => preg_replace('/\D/', '', $empresa['cnpj']),
            'schemes' => $empresa['reforma'] ? self::ESQUEMA_REFORMA : self::ESQUEMA,
            'versao' => '4.00',
        );
        $ferramentas = new Tools((string) json_encode($config), Certificate::readPfx($pfx, $senha));
        $ferramentas->model('55');
        return $ferramentas;
    }

    /**
     * O texto livre do pedido (motivo, justificativa) numa linha e sem acento, como o gLimpaAcentos do
     * legado. Tira os sinais que o iconv do Windows deixa (ã vira ~a); no Linux ele já devolve a letra.
     */
    public static function semAcento(string $texto): string
    {
        $linha = trim(str_replace(array("\r", "\n"), array('', ' '), $texto));
        $ascii = $linha === '' ? '' : (string) @iconv('UTF-8', 'ASCII//TRANSLIT', $linha);
        return trim(str_replace(array('~', '^', '`', '\'', '"'), '', $ascii));
    }

    /** Assina e valida contra o esquema. @return string o XML assinado, ou lança com o motivo. */
    public static function assinar(Tools $ferramentas, string $xml): string
    {
        return $ferramentas->signNFe($xml);
    }

    /** O retorno de um evento (retEnvEvento). @return array{cStat: string, xMotivo: string, nProt: string, dhRegEvento: string} do infEvento, ou do lote */
    public static function lerEvento(string $xml): array
    {
        $dom = new \DOMDocument();
        @$dom->loadXML($xml);
        $evento = $dom->getElementsByTagName('infEvento')->item(0);
        $raiz = $evento ?? $dom->documentElement;
        $valor = static function (string $tag) use ($raiz): string {
            $no = $raiz?->getElementsByTagName($tag)->item(0);
            return $no === null ? '' : trim($no->textContent);
        };
        return array('cStat' => $valor('cStat'), 'xMotivo' => $valor('xMotivo'), 'nProt' => $valor('nProt'), 'dhRegEvento' => $valor('dhRegEvento'));
    }
}
