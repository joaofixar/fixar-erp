<?php

namespace Fx\Dominio\Fiscal\Nfe;

use NFePHP\NFe\Tools;

/**
 * Os três pedidos à Sefaz que a autorização faz, atrás de uma porta para o teste trocar por uma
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
