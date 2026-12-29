<?php

namespace Fx\Prog\Est\Ordemanalise;

use Fx\Framework\Contexto;
use Fx\Dominio\Acesso\Catalogo;
use Fx\Framework\Literal;
use Fx\Framework\Seguranca\Acesso;

/**
 * A alçada da ordem de compra. O cálculo vem de EST016::aplicarAlcadaOC (EST016.php:6011-6380), mas
 * quem aprova é por pessoa (escolha do Jhon, 17/12/2026), sem a letra C/S/D do legado: na produção os
 * compradores estão como Diretoria e sem limite, e a letra deixava qualquer um aprovar tudo.
 *
 * Cada pessoa tem quatro limites na C007: valor da OC, total aprovado no mês, no mês com o fornecedor
 * e no dia (os totais são das OCs que ela comprou ou aprovou, mais a OC em análise). Quem tem a C029
 * 173 aprova a OC que cabe nos seus limites. Acima, só quem não tem limite: o administrador ou o perfil
 * com a permissão compras.oc.sem_limite. Limite vazio é zero.
 *
 * A alçada gravada na OC (T224_Flag_Alcada) diz até onde ela sobe: 'C' cabe no comprador, 'S' no
 * supervisor dele (C007_C007_Id), 'D' só em quem não tem limite. C007_Alcada_OC_Empresa_Grupo 'E' conta
 * só a empresa da sessão. Com a C031 controleAlcadasOrdemCompra = 'N' qualquer analista aprova.
 */
final class Alcada
{
    public const NOMES = array('C' => 'Comprador', 'S' => 'Supervisor', 'D' => 'Sem limite');
    public const EXIGE_MAIOR = 'A OC passa dos seus limites de aprovação (alçada: %s).';

    /** O controle de alçadas da OC está ligado (padrão 'S', scripts/atualizacaoBase-globais-lista.php:32). */
    public static function controla(Contexto $contexto): bool
    {
        return $contexto->configuracao('controleAlcadasOrdemCompra') !== 'N';
    }

    /** Aprova qualquer valor: o administrador ou o perfil com a permissão (a da OC; a imp/poanalise manda a da PO). */
    public static function semLimite(Contexto $contexto, string $permissao = Catalogo::COMPRAS_SEM_LIMITE): bool
    {
        $banco = $contexto->banco;
        if ($banco === null || $contexto->usuario <= 0) {
            return false;
        }
        if (Acesso::fonte($banco) === null) {
            return false;
        }
        if (Acesso::administrador($banco, $contexto->usuario)) {
            return true;
        }
        $linhas = $banco->consultar(
            "SELECT 'fx_sem_limite' AS fx_origem, 1 FROM fx_usuario_empresa e JOIN fx_perfil_permissao p ON p.perfil = e.perfil AND p.permissao = ?"
            . ' WHERE e.usuario = ? LIMIT 1',
            array($permissao, $contexto->usuario)
        );
        return is_array($linhas) && $linhas !== array();
    }

    /**
     * A fila da análise: quem não tem limite vê todas; os outros, as OCs que compraram e as dos
     * compradores de quem são supervisores (o filtro vai junto do Grade.php, que junta Vendedor).
     */
    public static function filtroDaFila(Contexto $contexto): string
    {
        if (!self::controla($contexto) || self::semLimite($contexto)) {
            return '1 = 1';
        }
        $eu = (int) $contexto->usuario;
        return '(T224_C007_Id_Vendedor_Interno = ' . $eu . ' OR Vendedor.C007_C007_Id = ' . $eu . ')';
    }

    /** null quando a pessoa aprova a OC; senão a mensagem. Grava a alçada da OC (para a fila). */
    public static function recusa(Contexto $contexto, string $ordem): ?string
    {
        if (!self::controla($contexto)) {
            return null;
        }
        $alcada = self::aplicar($contexto, $ordem)['alcada'];
        if (self::semLimite($contexto) || self::dentro(self::minha($contexto, $ordem))) {
            return null;
        }
        return sprintf(self::EXIGE_MAIOR, self::NOMES[$alcada] ?? $alcada);
    }

    /**
     * Os limites de quem está na sessão contra a OC.
     *
     * @return array{papel: string, nome: string, limites: array<string, float>, comprado: array<string, float>}
     */
    public static function minha(Contexto $contexto, string $ordem): array
    {
        $oc = self::uma($contexto, "SELECT 'fx_valor_oc' AS fx_origem, T224_Valor_Total, T224_D024_Id FROM T224 WHERE T224_Id = ?", array($ordem));
        $eu = self::uma($contexto, "SELECT 'fx_limites_oc' AS fx_origem, C007_Id, C007_Primeiro_Nome, C007_Alcada_OC_Empresa_Grupo,"
            . ' C007_Valor_Maximo_OC, C007_Valor_Maximo_OC_Mes, C007_Valor_Maximo_OC_Fornecedor, C007_Valor_Maximo_OC_Dia'
            . ' FROM C007 WHERE C007_Id = ?', array($contexto->usuario));
        $id = (int) $contexto->usuario;
        return self::linha($contexto, 'Você', $eu, (float) ($oc['T224_Valor_Total'] ?? 0), (int) ($oc['T224_D024_Id'] ?? 0),
            '(T224_C007_Id_Vendedor_Interno = ' . $id . ' OR T224_Liberou_Alcada_C007_Id = ' . $id . ') AND T224_Id != ' . (int) $ordem);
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
            . ' C007_Id, C007_Primeiro_Nome, C007_C007_Id, C007_Alcada_OC_Empresa_Grupo,'
            . ' C007_Valor_Maximo_OC, C007_Valor_Maximo_OC_Mes, C007_Valor_Maximo_OC_Fornecedor, C007_Valor_Maximo_OC_Dia'
            . ' FROM T224 LEFT JOIN C007 ON C007_Id = T224_C007_Id_Vendedor_Interno WHERE T224_Id = ?', array($ordem));
        $valor = (float) ($oc['T224_Valor_Total'] ?? 0);
        $fornecedor = (int) ($oc['T224_D024_Id'] ?? 0);
        $quadro = array();
        $comprador = (int) ($oc['C007_Id'] ?? 0);
        $pessoa = array();
        if ($comprador > 0) {
            $linha = self::linha($contexto, 'Comprador', $oc, $valor, $fornecedor,
                '(T224_C007_Id_Vendedor_Interno = ' . $comprador . ' OR T224_Liberou_Alcada_C007_Id = ' . $comprador . ') AND T224_Id != ' . (int) $ordem);
            $quadro[] = $linha;
            if (self::dentro($linha)) {
                return array('alcada' => 'C', 'quadro' => $quadro);
            }
            $pessoa = self::uma($contexto, "SELECT 'fx_supervisor_oc' AS fx_origem, C007_Id, C007_Primeiro_Nome, C007_Alcada_OC_Empresa_Grupo,"
                . ' C007_Valor_Maximo_OC, C007_Valor_Maximo_OC_Mes, C007_Valor_Maximo_OC_Fornecedor, C007_Valor_Maximo_OC_Dia'
                . ' FROM C007 WHERE C007_Id = ?', array((int) ($oc['C007_C007_Id'] ?? 0)));
        }
        $supervisor = (int) ($pessoa['C007_Id'] ?? 0);
        if ($supervisor > 0 && $supervisor !== $comprador) {
            $linha = self::linha($contexto, 'Supervisor', $pessoa, $valor, $fornecedor,
                '(T224_C007_Id_Vendedor_Interno = ' . $supervisor . ' OR T224_Liberou_Alcada_C007_Id = ' . $supervisor . ') AND T224_Id != ' . (int) $ordem);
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
    public static function dentro(array $linha): bool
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
