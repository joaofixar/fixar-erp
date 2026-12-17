<?php

namespace Fx\Dominio\Financeiro\Cobranca\Remessa;

/**
 * Um layout de remessa: recebe a conta (linha D007 + C004), os boletos (T002 + T117 + D024 + D020 +
 * D018, um por boleto) e o número da remessa (T035_Id), e devolve o arquivo.
 */
interface LayoutDeRemessa
{
    /** Se o layout usa e avança o D007_Numero_Sequencial_Remessa (quem gera grava o novo número). */
    public function avancaSequencialDaConta(): bool;

    /** Confere a conta antes de gerar; devolve a mensagem ou null. */
    public function problemaNaConta(array $conta): ?string;

    /**
     * @param array<string, mixed> $conta
     * @param list<array<string, mixed>> $boletos
     */
    public function gerar(array $conta, array $boletos, int $remessa, \DateTimeImmutable $hoje): string;
}
