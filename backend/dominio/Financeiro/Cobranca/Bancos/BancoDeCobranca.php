<?php

namespace Fx\Dominio\Financeiro\Cobranca\Bancos;

use Fx\Dominio\Financeiro\Cobranca\Conta;

/** O que muda de um banco para outro no boleto: o campo livre e como o nosso número aparece. */
interface BancoDeCobranca
{
    /** Código FEBRABAN do banco (001, 341, 033). */
    public function numero(): string;

    /** Nome curto para a tela e o PDF. */
    public function nome(): string;

    /** Confere a conta antes de gerar; devolve a mensagem do problema ou null. */
    public function problemaNaConta(Conta $conta): ?string;

    /** O campo livre (25 dígitos) do código de barras para o sequencial $sequencia. */
    public function campoLivre(Conta $conta, string $sequencia): string;

    /** O nosso número como fica gravado em T117_Nosso_Numero (e vai na remessa). */
    public function nossoNumero(Conta $conta, string $sequencia): string;

    /** O nosso número como sai impresso no boleto, a partir do gravado. */
    public function nossoNumeroImpresso(Conta $conta, string $gravado): string;

    /** Volta de T117_Nosso_Numero para o sequencial (para refazer barras ao trocar vencimento). */
    public function sequenciaDoNossoNumero(Conta $conta, string $gravado): string;

    /** "Agência/Código do beneficiário" do boleto. */
    public function agenciaCodigo(Conta $conta): string;

    /** O texto de "Local de pagamento". */
    public function localDePagamento(): string;
}
