<?php

namespace Fx\Prog\Est\Ordemanalise;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * A alçada da ordem de compra (EST016::aplicarAlcadaOC, EST016.php:6011-6380). Com a C031
 * controleAlcadasOrdemCompra = 'N' não há controle: qualquer analista aprova.
 *
 * O comprador da OC (T224_C007_Id_Vendedor_Interno) tem quatro limites na C007: valor da OC, total
 * aprovado no mês, no mês com o fornecedor e no dia. Dentro de todos, a alçada é dele ('C'). Fora, vale
 * a do supervisor (C007_C007_Id), com os totais dele (as OCs que comprou ou aprovou): dentro, 'S'.
 * Senão, ou se o comprador é diretor, 'D'. Os totais somam a própria OC. C007_Alcada_OC_Empresa_Grupo
 * 'E' conta só a empresa da sessão; 'G' conta o grupo.
 *
 * Quem aprova (outro.php:1482-1495): o diretor ('D') qualquer uma; o supervisor ('S') a de alçada S ou
 * C; o comprador ('C' ou 'V') só a de alçada C. A fila da análise mostra só o que a pessoa aprova
 * (grid.php:2697).
 */
final class Alcada
{
    public const NOMES = array('C' => 'Comprador', 'S' => 'Supervisor', 'D' => 'Diretoria');
    public const EXIGE_MAIOR = 'A aprovação desta OC exige maior alçada (%s).';

    /** O controle de alçadas da OC está ligado (padrão 'S', scripts/atualizacaoBase-globais-lista.php:32). */
    public static function controla(Contexto $contexto): bool
    {
        return $contexto->configuracao('controleAlcadasOrdemCompra') !== 'N';
    }

    /** A letra da pessoa na C007 (C007_Flag_Vendedor): C, V, S ou D. */
    public static function letra(Contexto $contexto): string
    {
        $linhas = $contexto->banco?->consultar("SELECT 'fx_letra_oc' AS fx_origem, C007_Flag_Vendedor FROM C007 WHERE C007_Id = ?", array($contexto->usuario));
        return is_array($linhas) ? strtoupper(trim((string) ($linhas[0]['C007_Flag_Vendedor'] ?? ''))) : '';
    }

    /** A pessoa com a $letra aprova a OC de alçada $alcada (outro.php:1482-1495). */
    public static function cobre(string $letra, string $alcada): bool
    {
        return match ($letra) {
            'D' => true,
            'S' => in_array($alcada, array('S', 'C'), true),
            'C', 'V' => $alcada === 'C',
            default => false,
        };
    }

    /** O filtro da fila da análise (grid.php:2697): o comprador vê a alçada C, o supervisor C e S. */
    public static function filtroDaFila(Contexto $contexto): string
    {
        if (!self::controla($contexto)) {
            return '1 = 1';
        }
        return match (self::letra($contexto)) {
            'C' => "T224_Flag_Alcada = 'C'",
            'S' => "T224_Flag_Alcada IN ('C', 'S')",
            default => '1 = 1',
        };
    }

    /** null quando a pessoa aprova a OC; senão a mensagem. Sem controle, todos aprovam. */
    public static function recusa(Contexto $contexto, string $ordem): ?string
    {
        if (!self::controla($contexto)) {
            return null;
        }
        $alcada = self::aplicar($contexto, $ordem)['alcada'];
        return self::cobre(self::letra($contexto), $alcada) ? null : sprintf(self::EXIGE_MAIOR, self::NOMES[$alcada] ?? $alcada);
    }

    /**
     * Calcula a alçada e grava T224_Flag_Alcada e T224_Motivo_Pedido_Liberacao (EST016.php:6374), como o
     * legado faz ao abrir a análise de OC ainda não aprovada.
     *
     * @return array{alcada: string, quadro: list<array{papel: string, nome: string, limites: array<string, float>, comprado: array<string, float>}>}
     */
    public static function aplicar(Contexto $contexto, string $ordem): array
    {
        $calculo = self::calcular($contexto, $ordem);
        $motivo = array();
        foreach ($calculo['quadro'] as $linha) {
            $fora = array();
            foreach ($linha['limites'] as $chave => $limite) {
                if ($linha['comprado'][$chave] > $limite) {
                    $fora[] = $chave;
                }
            }
            $motivo[] = $linha['papel'] . ' ' . $linha['nome'] . ($fora === array() ? ': dentro da alçada' : ': passa de ' . implode(', ', $fora));
        }
        $contexto->banco?->executar('UPDATE T224 SET T224_Flag_Alcada = ' . Literal::texto($calculo['alcada'])
            . ', T224_Motivo_Pedido_Liberacao = ' . Literal::texto(implode('; ', $motivo)) . ' WHERE T224_Id = ' . (int) $ordem);
        return $calculo;
    }

    /**
     * @return array{alcada: string, quadro: list<array{papel: string, nome: string, limites: array<string, float>, comprado: array<string, float>}>}
     */
    public static function calcular(Contexto $contexto, string $ordem): array
    {
        $oc = self::uma($contexto, "SELECT 'fx_alcada_oc' AS fx_origem, T224_Valor_Total, T224_D024_Id, T224_C007_Id_Vendedor_Interno,"
            . ' C007_Id, C007_Primeiro_Nome, C007_Flag_Vendedor, C007_C007_Id, C007_Alcada_OC_Empresa_Grupo,'
            . ' C007_Valor_Maximo_OC, C007_Valor_Maximo_OC_Mes, C007_Valor_Maximo_OC_Fornecedor, C007_Valor_Maximo_OC_Dia'
            . ' FROM T224 LEFT JOIN C007 ON C007_Id = T224_C007_Id_Vendedor_Interno WHERE T224_Id = ?', array($ordem));
        $valor = (float) ($oc['T224_Valor_Total'] ?? 0);
        $fornecedor = (int) ($oc['T224_D024_Id'] ?? 0);
        $quadro = array();
        if (strtoupper((string) ($oc['C007_Flag_Vendedor'] ?? '')) === 'D') {
            return array('alcada' => 'D', 'quadro' => $quadro);
        }
        $pessoa = $oc;
        $letraDoComprador = strtoupper((string) ($oc['C007_Flag_Vendedor'] ?? ''));
        if (in_array($letraDoComprador, array('C', 'V'), true)) {
            $linha = self::linha($contexto, 'Comprador', $oc, $valor, $fornecedor, 'T224_C007_Id_Vendedor_Interno = ' . (int) ($oc['C007_Id'] ?? 0));
            $quadro[] = $linha;
            if (self::dentro($linha)) {
                return array('alcada' => 'C', 'quadro' => $quadro);
            }
            $pessoa = self::uma($contexto, "SELECT 'fx_supervisor_oc' AS fx_origem, C007_Id, C007_Primeiro_Nome, C007_Alcada_OC_Empresa_Grupo,"
                . ' C007_Valor_Maximo_OC, C007_Valor_Maximo_OC_Mes, C007_Valor_Maximo_OC_Fornecedor, C007_Valor_Maximo_OC_Dia'
                . ' FROM C007 WHERE C007_Id = ?', array((int) ($oc['C007_C007_Id'] ?? 0)));
        }
        $supervisor = (int) ($pessoa['C007_Id'] ?? 0);
        if ($supervisor > 0) {
            $linha = self::linha($contexto, 'Supervisor', $pessoa, $valor, $fornecedor,
                '(T224_C007_Id_Vendedor_Interno = ' . $supervisor . ' OR T224_Liberou_Alcada_C007_Id = ' . $supervisor . ')');
            $quadro[] = $linha;
            if (self::dentro($linha)) {
                return array('alcada' => 'S', 'quadro' => $quadro);
            }
        }
        return array('alcada' => 'D', 'quadro' => $quadro);
    }

    /**
     * Os limites da pessoa e o que já foi aprovado (Flag_Status_Liberacao 2) no mês, no mês com o
     * fornecedor e no dia, mais a OC em análise.
     *
     * @param array<string, mixed> $pessoa
     * @return array{papel: string, nome: string, limites: array<string, float>, comprado: array<string, float>}
     */
    private static function linha(Contexto $contexto, string $papel, array $pessoa, float $valor, int $fornecedor, string $de): array
    {
        $empresa = (string) ($pessoa['C007_Alcada_OC_Empresa_Grupo'] ?? '') === 'E' ? ' AND T224_C004_Id = ' . $contexto->empresa : '';
        $base = "FROM T224 WHERE T224_Flag_Status_Liberacao = '2' AND " . $de . $empresa;
        $mes = " AND T224_Liberou_Alcada_Data >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND T224_Liberou_Alcada_Data < DATE_FORMAT(CURDATE(), '%Y-%m-01') + INTERVAL 1 MONTH";
        $totais = self::uma($contexto, "SELECT 'fx_totais_oc' AS fx_origem,"
            . ' IFNULL(SUM(IF(1 = 1' . $mes . ', T224_Valor_Total, 0)), 0) AS mes,'
            . ' IFNULL(SUM(IF(T224_D024_Id = ' . $fornecedor . $mes . ', T224_Valor_Total, 0)), 0) AS fornecedor,'
            . ' IFNULL(SUM(IF(DATE(T224_Liberou_Alcada_Data) = CURDATE(), T224_Valor_Total, 0)), 0) AS dia '
            . $base, array());
        return array(
            'papel' => $papel,
            'nome' => (string) ($pessoa['C007_Primeiro_Nome'] ?? ''),
            'limites' => array(
                'OC' => (float) ($pessoa['C007_Valor_Maximo_OC'] ?? 0),
                'Mês' => (float) ($pessoa['C007_Valor_Maximo_OC_Mes'] ?? 0),
                'Fornecedor no mês' => (float) ($pessoa['C007_Valor_Maximo_OC_Fornecedor'] ?? 0),
                'Dia' => (float) ($pessoa['C007_Valor_Maximo_OC_Dia'] ?? 0),
            ),
            'comprado' => array(
                'OC' => $valor,
                'Mês' => (float) ($totais['mes'] ?? 0) + $valor,
                'Fornecedor no mês' => (float) ($totais['fornecedor'] ?? 0) + $valor,
                'Dia' => (float) ($totais['dia'] ?? 0) + $valor,
            ),
        );
    }

    /** @param array{limites: array<string, float>, comprado: array<string, float>} $linha */
    private static function dentro(array $linha): bool
    {
        foreach ($linha['limites'] as $chave => $limite) {
            if ($linha['comprado'][$chave] > $limite) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param list<int|string> $parametros
     * @return array<string, mixed>
     */
    private static function uma(Contexto $contexto, string $sql, array $parametros): array
    {
        $linhas = $contexto->banco?->consultar($sql, $parametros);
        return is_array($linhas) ? ($linhas[0] ?? array()) : array();
    }
}
