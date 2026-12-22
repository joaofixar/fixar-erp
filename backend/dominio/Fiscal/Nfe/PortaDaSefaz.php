<?php

namespace Fx\Dominio\Fiscal\Nfe;

use NFePHP\NFe\Tools;

/**
 * Os pedidos à Sefaz que a autorização e o cancelamento fazem, atrás de uma porta para o teste trocar por uma
 * Sefaz de mentira. A de verdade é a sped-nfe (Tools).
 */
class PortaDaSefaz
{
    public function __construct(private ?Tools $ferramentas = null)
    {
    }

    /** O lote com uma nota, síncrono (indSinc 1): a resposta já traz o protocolo quando a UF atende. */
    public function enviar(string $xmlAssinado, string $lote): string
    {
        return $this->ferramentas()->sefazEnviaLote(array($xmlAssinado), $lote, 1);
    }

    public function consultarRecibo(string $recibo): string
    {
        return $this->ferramentas()->sefazConsultaRecibo($recibo);
    }

    public function consultarChave(string $chave): string
    {
        return $this->ferramentas()->sefazConsultaChave($chave);
    }

    /**
     * O evento de cancelamento (110111).
     *
     * @return array{pedido: string, resposta: string} o evento assinado e o retEnvEvento
     */
    public function cancelar(string $chave, string $protocolo, string $motivo): array
    {
        $ferramentas = $this->ferramentas();
        $resposta = $ferramentas->sefazCancela($chave, $motivo, $protocolo);
        return array('pedido' => (string) $ferramentas->lastRequest, 'resposta' => $resposta);
    }

    /**
     * A carta de correção (110110).
     *
     * @return array{pedido: string, resposta: string} o evento assinado e o retEnvEvento
     */
    public function corrigir(string $chave, string $correcao, int $sequencial): array
    {
        $ferramentas = $this->ferramentas();
        $resposta = $ferramentas->sefazCCe($chave, $correcao, $sequencial);
        return array('pedido' => (string) $ferramentas->lastRequest, 'resposta' => $resposta);
    }

    /** A inutilização da faixa, no ano corrente (retInutNFe). */
    public function inutilizar(int $serie, int $inicial, int $final, string $justificativa): string
    {
        return $this->ferramentas()->sefazInutiliza($serie, $inicial, $final, $justificativa);
    }

    public function assinar(string $xml): string
    {
        return Sefaz::assinar($this->ferramentas(), $xml);
    }

    private function ferramentas(): Tools
    {
        if ($this->ferramentas === null) {
            throw new \LogicException('Porta da Sefaz sem certificado.');
        }
        return $this->ferramentas;
    }
}
