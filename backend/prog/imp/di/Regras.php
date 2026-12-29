<?php

namespace Fx\Prog\Imp\Di;

use Fx\Framework\Contexto;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * A D.I.: a gravação do imp003FormDi e do imp003FormDINovo (form.php:13 e 256) e a exclusão do excluirDI
 * (IMP003.php:3591-3703).
 *
 * Diferenças na exclusão: devolve o saldo à PO e refaz a OC dos produtos; título a pagar ou a receber (T015, T002)
 * e pedido ligado à D.I. travam em vez de sumir ou ficar soltos (Servico\Exclusao); os itens do XML (T310) saem junto.
 * O arquivo do XML em disco fica para o ticket 09.
 *
 * Gravar não recalcula impostos e custo (no Hardness, o updateAfter de configuracoes/T075.php): a ficha avisa que o
 * cálculo ficou velho e o Calcular refaz.
 */
final class Regras extends Base
{
    public const SO_NUMERO = 'Informe só números.';
    public const SEM_DI = 'D.I. não encontrada.';
    public const FALHA = 'Não foi possível ler a situação da D.I.';

    /** As notas da D.I. que valem, na consulta sobre a T075. */
    public const NOTA = "(SELECT GROUP_CONCAT(T007_Numero_Nota_Fiscal) FROM T007 WHERE T007_T075_Id = T075_Id AND IFNULL(T007_Flag_Cancelada, '') != 'S')";
    /** A entrada no estoque, que o Hardness guarda também como 0000-00-00. */
    public const ESTOQUE = "IF(T075_Data_Estoque > '0000-00-00', DATE_FORMAT(T075_Data_Estoque, '%d/%m/%Y'), NULL)";

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T075_Id FROM T075 WHERE T075_Id = ? AND T075_C004_Id = ?', array($id, $contexto->empresa));
        return is_array($linhas) && $linhas !== array();
    }

    /**
     * O item e a despesa são de uma D.I. da empresa. Pela rota própria deles, ela vem do navegador; na alteração pode
     * não vir, e vazia tiraria o registro da D.I.
     */
    public static function semDi(Contexto $contexto, Pedido $pedido, string $campo): ?string
    {
        $di = $pedido->campos[$campo] ?? null;
        if ($di === null && (string) $pedido->acaoId !== '') {
            return null;
        }
        return (new self())->pertence($contexto, (string) $di) ? null : self::SEM_DI;
    }

    /** As colunas são inteiras: o banco trocaria o texto por 0 sem avisar. */
    public function erros(Contexto $contexto, Pedido $pedido): array
    {
        $erros = array();
        foreach (array('T075_Codigo_URF_Entrada', 'T075_Codigo_URF_Despacho', 'T075_Codigo_Moeda') as $campo) {
            $valor = trim((string) ($pedido->campos[$campo] ?? ''));
            if ($valor !== '' && !ctype_digit($valor)) {
                $erros[$campo] = self::SO_NUMERO;
            }
        }
        return $erros;
    }

    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE T075 SET T075_C004_Id = ' . $contexto->empresa . ' WHERE T075_Id = ' . $id);
    }

    /** A previsão de chegada decide se a D.I. conta como OC do produto (D009_Quantidade_OC_3.sql:45-47). */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array(self::refazerOc('SELECT T055_D009_Id FROM T055 WHERE T055_T075_Id = ' . $id));
    }

    public function recusaExcluir(Contexto $contexto, string $id): ?string
    {
        return self::fechada($contexto, $id, 'D.I. não pode ser excluída');
    }

    public function antesDeExcluir(Contexto $contexto, string $id, array $registro): array
    {
        return array_merge(self::devolverAPo('T055_T075_Id', $id), array(
            'DELETE FROM T168 WHERE T168_T075_Id = ' . $id,
            'DELETE FROM T310 WHERE T310_T075_Id = ' . $id,
            'DELETE FROM T055A WHERE T055A_T055_Id IN (SELECT T055_Id FROM T055 WHERE T055_T075_Id = ' . $id . ')',
            'DELETE FROM T055 WHERE T055_T075_Id = ' . $id,
            'DELETE FROM T270 WHERE T270_T075_Id = ' . $id,
            'DELETE FROM T161 WHERE T161_T075_Id = ' . $id,
            'DELETE FROM T155 WHERE T155_T075_Id = ' . $id,
        ));
    }

    /** Os itens ainda estão lá quando o framework pergunta o que roda depois. */
    public function depoisDeExcluir(Contexto $contexto, string $id, array $registro): array|false
    {
        $linhas = $contexto->banco?->consultar('SELECT DISTINCT T055_D009_Id FROM T055 WHERE T055_T075_Id = ? AND T055_D009_Id > 0', array($id));
        if (!is_array($linhas)) {
            return false;
        }
        return $linhas === array() ? array() : array(self::refazerOc(implode(', ', array_map('intval', array_column($linhas, 'T055_D009_Id')))));
    }

    /** Por que a D.I. não se desfaz mais: a nota ou a entrada no estoque. */
    public static function fechada(Contexto $contexto, string $id, string $recusa): ?string
    {
        $linhas = $contexto->banco?->consultar('SELECT ' . self::NOTA . ' AS Nota, ' . self::ESTOQUE . ' AS Estoque, 1 AS fx_situacao FROM T075 WHERE T075_Id = ?', array($id));
        if (!is_array($linhas) || !isset($linhas[0])) {
            return self::FALHA;
        }
        if ((string) ($linhas[0]['Nota'] ?? '') !== '') {
            return $recusa . ', já possui nota fiscal número ' . $linhas[0]['Nota'] . '.';
        }
        return (string) ($linhas[0]['Estoque'] ?? '') !== '' ? $recusa . ', já deu entrada dos produtos no estoque em ' . $linhas[0]['Estoque'] . '.' : null;
    }

    /**
     * O que os itens tomaram volta ao saldo da PO, antes de apagá-los (T055_Gravar_Saldo_Disponivel.sql:12-17), e a PO
     * com saldo volta ao status 4 (alteraStatusPO, IMP005.php:3176-3208). A que voltou para análise continua nela.
     *
     * @return list<string>
     */
    public static function devolverAPo(string $coluna, string $id): array
    {
        $itens = $coluna . ' = ' . (int) $id;
        $daPo = ' WHERE T295_Id IN (SELECT T296_T295_Id FROM T296 JOIN T055 ON T055_T296_Id = T296_Id WHERE ' . $itens . ') AND T295_Flag_Status IN (3, 4, 5)';
        return array(
            'UPDATE T296 SET T296_Quantidade_Saldo = GREATEST(T296_Quantidade - (SELECT IFNULL(SUM(T055_Quantidade), 0) FROM T055 WHERE T055_T296_Id = T296_Id AND NOT (' . $itens . ')), 0)'
            . ' WHERE T296_Id IN (SELECT T055_T296_Id FROM T055 WHERE ' . $itens . ')',
            "UPDATE T295 SET T295_Flag_Status = IF((SELECT SUM(T296_Quantidade_Saldo) FROM T296 WHERE T296_T295_Id = T295_Id AND T296_Flag_Finalizar_Compra != 'S') > 0, '4', '5')" . $daPo,
            // Em outro UPDATE: no mesmo, o MariaDB calcula o nome com o status antigo.
            'UPDATE T295 SET T295_Nome_Status = T295_Status_Pedido(T295_Flag_Status, T295_Id)' . $daPo,
        );
    }

    /**
     * A quantidade em OC dos produtos (configuracoes/T055.php, deleteAfter). $produtos: ids ou um SELECT.
     *
     * shortcut: a OC de cada pedido em aberto (CAD002::reprocessaOCPedidos) fica para o recálculo do produto
     * (Fx\Dominio\Estoque\Recalculo), como na ordem de compra.
     */
    public static function refazerOc(string $produtos): string
    {
        return 'UPDATE D009 SET D009_Quantidade_OC = D009_Quantidade_OC_3(D009_Id, 0) WHERE D009_Id IN (' . $produtos . ')';
    }
}
