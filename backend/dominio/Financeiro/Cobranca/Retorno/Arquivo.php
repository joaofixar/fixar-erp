<?php

namespace Fx\Dominio\Financeiro\Cobranca\Retorno;

/**
 * O arquivo de retorno lido: de que banco e conta ele é, a data de geração e os títulos.
 * A conta vem como o banco escreve (agência, conta e dígito sem zeros à esquerda, convênio ou
 * código do beneficiário), para achar a D007.
 */
final class Arquivo
{
    /** @param list<Titulo> $titulos */
    public function __construct(
        public readonly string $banco,
        public readonly string $layout,
        public readonly string $data,
        public readonly string $agencia,
        public readonly string $conta,
        public readonly string $contaDv,
        public readonly string $convenio,
        public readonly string $header,
        public readonly string $trailer,
        public readonly array $titulos,
    ) {
    }

    /** As liquidações do arquivo. @return list<Titulo> */
    public function liquidacoes(): array
    {
        return array_values(array_filter($this->titulos, static fn (Titulo $t): bool => $t->liquidacao));
    }
}
