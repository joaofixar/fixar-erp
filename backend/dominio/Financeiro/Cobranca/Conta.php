<?php

namespace Fx\Dominio\Financeiro\Cobranca;

/**
 * A conta de cobrança: a linha da D007 (com o número do banco da D062 e o CNPJ/nome da C004).
 * Só lê; quem grava o nosso número é a GeracaoDoBoleto.
 */
final class Conta
{
    public function __construct(
        public readonly int $id,
        public readonly string $banco,
        public readonly string $agencia,
        public readonly string $agenciaDv,
        public readonly string $conta,
        public readonly string $contaDv,
        public readonly string $convenio,
        public readonly string $carteira,
        public readonly string $variacao,
        public readonly string $codigoCedente,
        public readonly string $codigoCliente,
        public readonly string $nossoNumero,
        public readonly string $aceite,
        public readonly string $especie,
        public readonly string $especieDocumento,
        public readonly float $jurosDia,
        public readonly float $multa,
        public readonly string $tipoMulta,
        public readonly string $instrucoes,
        public readonly string $instrucaoProtesto1,
        public readonly string $instrucaoProtesto2,
        public readonly string $instrucaoCobranca1,
        public readonly string $instrucaoCobranca2,
        public readonly string $codigoBaixa,
        public readonly string $tipoRegistro,
        public readonly string $layout,
        public readonly int $sequencialRemessa,
        public readonly bool $multaNaRemessa,
        public readonly string $cnpjEmpresa,
        public readonly string $nomeEmpresa,
        public readonly int $empresa,
    ) {
    }

    /** Monta da linha de "SELECT * FROM D007 LEFT JOIN D062 ... LEFT JOIN C004". */
    public static function daLinha(array $l): self
    {
        $t = static fn (string $c): string => trim((string) ($l[$c] ?? ''));
        return new self(
            (int) ($l['D007_Id'] ?? 0),
            str_pad(preg_replace('/\D/', '', $t('D062_Numero_Banco')) ?? '', 3, '0', STR_PAD_LEFT),
            preg_replace('/\D/', '', $t('D007_Numero_Agencia')) ?? '',
            $t('D007_Digito_Verificador_Agencia'),
            preg_replace('/\D/', '', $t('D007_Numero_Conta')) ?? '',
            $t('D007_Digito_Verificador_Conta'),
            preg_replace('/\D/', '', $t('D007_Numero_Convenio')) ?? '',
            preg_replace('/\D/', '', $t('D007_Tipo_Carteira_Banco_Brasil')) ?? '',
            preg_replace('/\D/', '', $t('D007_Variacao_Carteira')) ?? '',
            preg_replace('/\D/', '', $t('D007_Codigo_Cedente')) ?? '',
            preg_replace('/\D/', '', $t('D007_Codigo_Cliente')) ?? '',
            preg_replace('/\D/', '', $t('D007_Nosso_Numero')) ?? '',
            $t('D007_Aceite') === 'S' ? 'S' : 'N',
            $t('D007_Especie'),
            $t('D007_Especie_Documento'),
            (float) ($l['D007_Percentual_Juros_Dia'] ?? 0),
            (float) ($l['D007_Percentual_Multa'] ?? 0),
            $t('D007_Flag_Tipo_Multa') === 'P' ? 'P' : 'V',
            $t('D007_Instrucoes_Boleto'),
            $t('D007_Instrucao_Protesto_1'),
            $t('D007_Instrucao_Protesto_2'),
            $t('D007_Instrucao_Cobranca_1'),
            $t('D007_Instrucao_Cobranca_2'),
            $t('D007_Codigo_Baixa'),
            $t('D007_Flag_Tipo_Registro'),
            $t('D007_Layout_Cobranca') === '2' ? '240' : '400',
            (int) ($l['D007_Numero_Sequencial_Remessa'] ?? 0),
            $t('D007_Flag_Enviar_Multa_Remessa') === 'S',
            preg_replace('/\D/', '', $t('C004_Cnpj')) ?? '',
            $t('C004_Nome_Empresa'),
            (int) ($l['D007_C004_Id'] ?? 0),
        );
    }

    /** O SELECT que daLinha espera, por id da conta. */
    public const SQL = 'SELECT D007.*, D062_Numero_Banco, D062_Nome_Banco, C004_Cnpj, C004_Nome_Empresa'
        . ' FROM D007 LEFT JOIN D062 ON D062_Id = D007_D062_Id LEFT JOIN C004 ON C004_Id = D007_C004_Id WHERE D007_Id = ?';
}
