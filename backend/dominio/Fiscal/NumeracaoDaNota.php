<?php

namespace Fx\Dominio\Fiscal;

use Fx\Framework\Banco\Conexao;

/**
 * O número e a série da próxima nota (VEN012::retornaProximaNF, VEN012.php:24068) e as travas da
 * NF-e antes de gerar (VEN012.php:4155-4200): o CNPJ da última NF-e é o da empresa e a base aberta
 * é a da empresa (C004_Banco_Dados). Quem grava o último número na C004 é quem grava a nota, na mesma
 * transação (GeracaoDaNota, GeracaoDaDevolucao e CabecalhoDaNota).
 */
final class NumeracaoDaNota
{
    /** O tipo de documento por T005_Flag_ACP, como nas mensagens do legado. */
    public const TIPOS = array(1 => 'NF', 3 => 'ACP', 4 => 'CP', 6 => 'NFe', 8 => 'NFCe');

    /** A coluna do último número na C004 por T005_Flag_ACP. */
    public const COLUNAS = array(
        1 => 'C004_Ultimo_Numero_Nota_Fiscal',
        3 => 'C004_Ultimo_Numero_ACP',
        4 => 'C004_Ultimo_Numero_Cupom_Fiscal',
        6 => 'C004_Ultimo_Numero_Nota_Fiscal_Eletronica',
        8 => 'C004_Ultimo_Numero_NFCe',
    );

    public const FALHA = 'Não foi possível ler a numeração da nota.';

    /**
     * @return array{numero: string, serie: string}|string o número e a série, ou por que não
     */
    public static function proxima(Conexao $banco, int $empresa, int $acp, bool $scan): array|string
    {
        if (!isset(self::COLUNAS[$acp])) {
            return 'Este tipo de documento não é gerado pelo sistema novo.';
        }
        $linhas = $banco->consultar(
            'SELECT ' . self::COLUNAS[$acp] . ' AS Ultimo, C004_Ultimo_Numero_Serie_NFE, C004_Ultimo_Numero_Serie_NFCE FROM C004 WHERE C004_Id = ?',
            array((string) $empresa)
        );
        if ($linhas === false || !isset($linhas[0])) {
            return self::FALHA;
        }
        $c = $linhas[0];
        $ultimo = trim((string) ($c['Ultimo'] ?? ''));
        $serie = match ($acp) {
            6 => (string) ($c['C004_Ultimo_Numero_Serie_NFE'] ?? ''),
            8 => (string) ($c['C004_Ultimo_Numero_Serie_NFCE'] ?? ''),
            default => '',
        };
        if ($scan) {
            $serie = '900';
        }
        if ((int) $serie === 0) {
            $serie = '1';
        }
        $proximo = (string) ((int) str_replace('A', '', $ultimo) + 1);
        if ($acp === 3) {
            $proximo = 'A' . $proximo;
        }
        $tipo = self::TIPOS[$acp];
        $aviso = ' Verifique a última ' . $tipo . ' emitida se confere com o "Último Nº ' . $tipo . '" no cadastro da empresa.';
        $existe = static function (string $numero) use ($banco, $empresa, $acp, $serie): ?bool {
            $achou = $banco->consultar(
                'SELECT T007_Id FROM T007 WHERE T007_C004_Id = ? AND T007_Flag_ACP = ? AND T007_Serie = ? AND T007_Numero_Nota_Fiscal = ? LIMIT 1',
                array((string) $empresa, (string) $acp, $serie, $numero)
            );
            return $achou === false ? null : $achou !== array();
        };
        if ((float) str_replace('A', '', $ultimo) > 0) {
            $tem = $existe($ultimo);
            if ($tem === null) {
                return self::FALHA;
            }
            if (!$tem) {
                return 'Falta ' . $tipo . ' com Nº ' . $ultimo . '.' . $aviso;
            }
        }
        $tem = $existe($proximo);
        if ($tem === null) {
            return self::FALHA;
        }
        if ($tem) {
            return 'Já existe ' . $tipo . ' com Nº ' . $proximo . '.' . $aviso;
        }
        if ($proximo === '1' || $proximo === 'A1') {
            $maior = $banco->consultar(
                "SELECT T007_Numero_Nota_Fiscal FROM T007 WHERE T007_C004_Id = ? AND T007_Flag_ACP = ? AND T007_Serie = ?"
                . " AND (T007_Numero_Nota_Fiscal > 1 OR T007_Numero_Nota_Fiscal > 'A1') ORDER BY T007_Id DESC LIMIT 1",
                array((string) $empresa, (string) $acp, $serie)
            );
            if ($maior === false) {
                return self::FALHA;
            }
            if ($maior !== array()) {
                return 'Última ' . $tipo . ' emitida possui Nº ' . $maior[0]['T007_Numero_Nota_Fiscal'] . '.' . $aviso;
            }
        }
        return array('numero' => $proximo, 'serie' => $serie);
    }

    /**
     * As travas da NF-e (VP35 e VP36 do legado): a última NF-e dos últimos 15 dias (ou 30) tem o CNPJ
     * da empresa, e a base aberta é a configurada na empresa (sem o sufixo _novo).
     *
     * @return string|null null quando pode
     */
    public static function conferirEmpresa(Conexao $banco, int $empresa, string $serie, string $cnpj, string $baseDaEmpresa): ?string
    {
        $ultima = false;
        foreach (array(15, 30) as $dias) {
            $ultima = $banco->consultar(
                "SELECT T007_Numero_Nota_Fiscal, T007_Empresa_Usuaria_Cnpj FROM T007 WHERE T007_Data_Emissao >= CURDATE() - INTERVAL " . $dias . ' DAY'
                . " AND T007_Flag_ACP = '6' AND T007_C004_Id = ? AND T007_Serie = ?"
                . ($dias === 15 ? ' AND ROUND(T007_Numero_Nota_Fiscal) > 0' : '')
                . ' ORDER BY ROUND(T007_Numero_Nota_Fiscal) DESC LIMIT 1',
                array((string) $empresa, $serie)
            );
            if ($ultima === false) {
                return self::FALHA;
            }
            if ($ultima !== array()) {
                break;
            }
        }
        $limpo = static fn (string $texto): string => str_replace(array('.', '-', '/'), '', $texto);
        $daEmpresa = $limpo($cnpj);
        $daNota = $limpo((string) ($ultima[0]['T007_Empresa_Usuaria_Cnpj'] ?? ''));
        if ($ultima !== array() && trim((string) ($ultima[0]['T007_Numero_Nota_Fiscal'] ?? '')) !== '' && $daNota !== $daEmpresa) {
            return 'O CNPJ da última nota fiscal emitida (' . $daNota . ') está diferente do CNPJ (' . $daEmpresa . ') do cadastro da empresa. Verifique!';
        }
        $base = $banco->consultar('SELECT DATABASE() AS Base');
        if ($base === false) {
            return self::FALHA;
        }
        $aberta = str_replace('_novo', '', strtolower((string) ($base[0]['Base'] ?? '')));
        $configurada = str_replace('_novo', '', strtolower($baseDaEmpresa));
        if ($aberta !== $configurada) {
            return 'O banco de dados atual (' . $aberta . ') é diferente do banco de dados configurado nesta empresa (' . $configurada . '). Informar o suporte técnico.';
        }
        return null;
    }
}
