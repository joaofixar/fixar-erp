<?php

namespace Fx\Prog\Imp\Poanalise;

use Fx\Dominio\Acesso\Catalogo;
use Fx\Framework\Contexto;
use Fx\Framework\Literal;
use Fx\Prog\Est\Ordemanalise\Alcada as DaOc;

/**
 * A alçada da PO. A conta é de aplicarAlcadaPO (IMP005.php:2360-2645), mas quem aprova é a pessoa, pelos quatro
 * limites de PO dela, como na ordem de compra (est/ordemanalise/Alcada.php), e não a letra do cargo. Acima deles, só
 * o administrador ou o perfil com comex.po.sem_limite. Limite vazio é zero. Os valores são em moeda estrangeira.
 *
 * T295_Flag_Alcada diz até onde a PO sobe: 'C' cabe no comprador, 'S' no supervisor dele, 'D' só em quem não tem limite.
 */
final class Alcada
{
    public const EXIGE_MAIOR = 'passa dos seus limites de aprovação (alçada: %s).';

    private const LIMITES = 'C007_Id, C007_Primeiro_Nome, C007_C007_Id, C007_Valor_Maximo_PO, C007_Valor_Maximo_PO_Mes, C007_Valor_Maximo_PO_Fornecedor, C007_Valor_Maximo_PO_Dia';

    public static function semLimite(Contexto $contexto): bool
    {
        return DaOc::semLimite($contexto, Catalogo::PO_SEM_LIMITE);
    }

    /** Quem não tem limite vê todas; os outros, as POs que compraram e as dos compradores que supervisionam. */
    public static function filtroDaFila(Contexto $contexto): string
    {
        $eu = $contexto->usuario;
        return self::semLimite($contexto) ? '1 = 1' : '(T295_C007_Id = ' . $eu . ' OR comprador.C007_C007_Id = ' . $eu . ')';
    }

    /** null quando a pessoa aprova a PO; senão, a mensagem. Grava a alçada; false se não gravou. */
    public static function recusa(Contexto $contexto, string $po): string|false|null
    {
        $calculo = self::calcular($contexto, $po);
        if ($calculo === null || !self::gravar($contexto, $po, $calculo)) {
            return false;
        }
        return self::semLimite($contexto) || DaOc::dentro($calculo['minha']) ? null : sprintf(self::EXIGE_MAIOR, DaOc::NOMES[$calculo['alcada']]);
    }

    /**
     * T295_Flag_Alcada e T295_Motivo_Pedido_Liberacao (IMP005.php:2638-2642); o motivo sai em texto, e não em tabela HTML.
     *
     * @param array{alcada: string, quadro: list<array<string, mixed>>} $calculo
     */
    public static function gravar(Contexto $contexto, string $po, array $calculo): bool
    {
        $motivo = array();
        foreach ($calculo['quadro'] as $linha) {
            $fora = array_keys(array_filter($linha['limites'], static fn (float $limite, string $item): bool => $linha['comprado'][$item] > $limite, ARRAY_FILTER_USE_BOTH));
            $motivo[] = $linha['papel'] . ' ' . $linha['nome'] . ($fora === array() ? ': dentro da alçada' : ': passa de ' . implode(', ', $fora));
        }
        return $contexto->banco?->executar('UPDATE T295 SET T295_Flag_Alcada = ' . Literal::texto($calculo['alcada'])
            . ', T295_Motivo_Pedido_Liberacao = ' . Literal::texto(implode('; ', $motivo)) . ' WHERE T295_Id = ' . (int) $po) !== false;
    }

    /**
     * Até onde a PO sobe, o quadro de quem a comprou e do supervisor, e a linha de quem está na sessão. null se a leitura falha.
     *
     * @return array{alcada: string, valor: float, aprovado: float, quadro: list<array<string, mixed>>, minha: array<string, mixed>}|null
     */
    public static function calcular(Contexto $contexto, string $id): ?array
    {
        $po = self::uma($contexto, "SELECT 'fx_po_alcada' AS fx_origem, T295_Valor_Total, T295_Liberou_Alcada_Valor_Total, T295_D024_Id, " . self::LIMITES
            . ' FROM T295 LEFT JOIN C007 ON C007_Id = T295_C007_Id WHERE T295_Id = ?', $id);
        $eu = self::pessoa($contexto, $contexto->usuario);
        $supervisor = (int) ($po['C007_C007_Id'] ?? 0) > 0 ? self::pessoa($contexto, (int) $po['C007_C007_Id']) : array();
        if ($po === null || $eu === null || $supervisor === null) {
            return null;
        }
        $minha = self::linha($contexto, 'Você', $eu, $po, $id);
        $quadro = array();
        $alcada = 'D';
        foreach (array('C' => array('Comprador', $po), 'S' => array('Supervisor', $supervisor)) as $letra => [$papel, $pessoa]) {
            if ((int) ($pessoa['C007_Id'] ?? 0) <= 0) {
                continue;
            }
            $linha = self::linha($contexto, $papel, $pessoa, $po, $id);
            if ($linha === null) {
                return null;
            }
            $quadro[] = $linha;
            if (DaOc::dentro($linha)) {
                $alcada = $letra;
                break;
            }
        }
        return $minha === null ? null : array('alcada' => $alcada, 'valor' => (float) $po['T295_Valor_Total'], 'aprovado' => (float) $po['T295_Liberou_Alcada_Valor_Total'], 'quadro' => $quadro, 'minha' => $minha);
    }

    /** @return array<string, mixed>|null */
    private static function pessoa(Contexto $contexto, int $id): ?array
    {
        return self::uma($contexto, "SELECT 'fx_po_limites' AS fx_origem, " . self::LIMITES . ' FROM C007 WHERE C007_Id = ?', (string) $id);
    }

    /**
     * Os limites da pessoa e o que ela já comprou ou aprovou (T295_Flag_Status_Liberacao 2) no mês, no mês com o
     * fornecedor e no dia, mais esta PO (IMP005.php:2405-2445 e 2517-2555). Como na OC, o que o comprador aprovou também
     * conta para ele; no Hardness, só para o supervisor.
     *
     * @param array<string, mixed> $pessoa
     * @param array<string, mixed> $po
     * @return array{papel: string, nome: string, limites: array<string, float>, comprado: array<string, float>}|null
     */
    private static function linha(Contexto $contexto, string $papel, array $pessoa, array $po, string $id): ?array
    {
        $quem = (int) ($pessoa['C007_Id'] ?? 0);
        $mes = "T295_Liberou_Alcada_Data >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND T295_Liberou_Alcada_Data < DATE_FORMAT(CURDATE(), '%Y-%m-01') + INTERVAL 1 MONTH";
        $totais = self::uma($contexto, "SELECT 'fx_po_totais' AS fx_origem, SUM(T295_Valor_Total) AS mes,"
            . ' SUM(IF(T295_D024_Id = ' . (int) ($po['T295_D024_Id'] ?? 0) . ', T295_Valor_Total, 0)) AS fornecedor,'
            . ' SUM(IF(DATE(T295_Liberou_Alcada_Data) = CURDATE(), T295_Valor_Total, 0)) AS dia'
            . " FROM T295 WHERE T295_Flag_Status_Liberacao = '2' AND " . $mes . ' AND (T295_C007_Id = ' . $quem . ' OR T295_Liberou_Alcada_C007_Id = ' . $quem . ') AND T295_Id != ?', $id);
        if ($totais === null) {
            return null;
        }
        $valor = (float) ($po['T295_Valor_Total'] ?? 0);
        return array(
            'papel' => $papel,
            'nome' => (string) ($pessoa['C007_Primeiro_Nome'] ?? ''),
            'limites' => array(
                'PO' => (float) ($pessoa['C007_Valor_Maximo_PO'] ?? 0),
                'Mês' => (float) ($pessoa['C007_Valor_Maximo_PO_Mes'] ?? 0),
                'Fornecedor no mês' => (float) ($pessoa['C007_Valor_Maximo_PO_Fornecedor'] ?? 0),
                'Dia' => (float) ($pessoa['C007_Valor_Maximo_PO_Dia'] ?? 0),
            ),
            'comprado' => array(
                'PO' => $valor,
                'Mês' => (float) ($totais['mes'] ?? 0) + $valor,
                'Fornecedor no mês' => (float) ($totais['fornecedor'] ?? 0) + $valor,
                'Dia' => (float) ($totais['dia'] ?? 0) + $valor,
            ),
        );
    }

    /** @return array<string, mixed>|null null quando a leitura falha */
    private static function uma(Contexto $contexto, string $sql, string $id): ?array
    {
        $linhas = $contexto->banco?->consultar($sql, array($id));
        return is_array($linhas) ? ($linhas[0] ?? array()) : null;
    }
}
