<?php

namespace Fx\Dominio\Financeiro\Cobranca\Retorno;

/**
 * Diz se uma conta (linha da D007 com D062_Numero_Banco) é a do arquivo de retorno. Compara sem
 * zeros à esquerda, que o banco põe e o cadastro às vezes não:
 * - Itaú e BB 400: agência, conta e dígito (retorno_341.php / retorno_001.php);
 * - BB 240: agência, conta e convênio (retorno_001_CNAB240.php);
 * - Santander: código do beneficiário no convênio ou no código cedente (retorno_033.php).
 */
final class ContaDoArquivo
{
    /** @param array<string, mixed> $conta */
    public static function confere(Arquivo $arquivo, array $conta): bool
    {
        $z = static fn (mixed $v): string => ltrim(trim((string) $v), '0');
        if (str_pad(trim((string) ($conta['D062_Numero_Banco'] ?? '')), 3, '0', STR_PAD_LEFT) !== $arquivo->banco) {
            return false;
        }
        if ($arquivo->banco === '033') {
            return $arquivo->convenio !== ''
                && ($z($conta['D007_Numero_Convenio'] ?? '') === $arquivo->convenio || $z($conta['D007_Codigo_Cedente'] ?? '') === $arquivo->convenio);
        }
        if ($z($conta['D007_Numero_Agencia'] ?? '') !== $arquivo->agencia || $z($conta['D007_Numero_Conta'] ?? '') !== $arquivo->conta) {
            return false;
        }
        if ($arquivo->layout === '240') {
            return $z($conta['D007_Numero_Convenio'] ?? '') === $arquivo->convenio;
        }
        $dv = strtoupper(trim((string) ($conta['D007_Digito_Verificador_Conta'] ?? '')));
        return $dv === '' || $arquivo->contaDv === '' || $dv === strtoupper($arquivo->contaDv);
    }

    /** Como a conta do arquivo aparece numa mensagem. */
    public static function descricao(Arquivo $arquivo): string
    {
        if ($arquivo->banco === '033') {
            return 'código do beneficiário ' . $arquivo->convenio;
        }
        $texto = 'agência ' . $arquivo->agencia . ', conta ' . $arquivo->conta . ($arquivo->contaDv !== '' ? '-' . $arquivo->contaDv : '');
        return $arquivo->layout === '240' ? $texto . ' e convênio ' . $arquivo->convenio : $texto;
    }
}
