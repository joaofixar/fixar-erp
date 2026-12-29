<?php

namespace Fx\Prog\Imp\Quotation;

use Fx\Dominio\Comex\VinculoDaQuotation;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Imp\Gerardi\Gerar as DaDi;
use Fx\Prog\Imp\Quotationprodutos\Regras as DosItens;

/**
 * A cópia da Quotation no mesmo grupo (duplicar_imp004FormProdutoIncluir, IMP004.php:2617-2696): é assim que duas ficam
 * lado a lado. Como lá, não leva as despesas nem o pacote.
 *
 * Diferenças: já nasce com o fornecedor escolhido, sem o código dos produtos no fornecedor de antes; nasce pendente e
 * com o saldo inteiro (lá copiava o status e o saldo); não leva o vínculo com a OC, que é do item de origem; e leva a
 * forma de transporte.
 */
final class Duplicar
{
    public const SEM_FORNECEDOR = 'Escolha o fornecedor da cópia.';
    public const FALHA = 'Não foi possível duplicar a Quotation. Tente de novo.';

    /** O que a cópia e a PO levam além do que vai para a D.I. */
    public const TERMOS = array('Shipping_Term', 'Shipping_Condition', 'Payment_Term', 'Transfer_Fe');

    public static function executar(Contexto $contexto, string $id, string $fornecedor): array
    {
        $banco = $contexto->banco;
        if (!ctype_digit($fornecedor) || (int) $fornecedor === 0) {
            return array('ok' => false, 'erros' => array('fornecedor' => self::SEM_FORNECEDOR));
        }
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $nova = self::gravar($contexto, $id, $fornecedor);
        if ($nova === null || !$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $auditoria = Auditoria::sql('I', 'T293', $nova, array(), 'duplicar a Quotation ' . $id, $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => $id, 'mensagem' => 'Quotation ' . $nova . ' criada no mesmo grupo. Faltam as despesas e o cálculo.',
            'abrir' => array('chave' => $nova, 'titulo' => 'Quotation', 'rota' => '/fx/imp/quotation/'));
    }

    private static function gravar(Contexto $contexto, string $id, string $fornecedor): ?string
    {
        $banco = $contexto->banco;
        $atual = $banco?->consultar("SELECT 'fx_quotation_fornecedor' AS fx_origem, T293_D024_Id FROM T293 WHERE T293_Id = ? FOR UPDATE", array($id));
        if ($banco === null || !is_array($atual) || $atual === array()
            // A antiga sem grupo ganha um agora.
            || $banco->executar('UPDATE T293 SET T293_Grupo = T293_Id WHERE T293_Id = ? AND IFNULL(T293_Grupo, 0) = 0', array($id)) === false) {
            return null;
        }
        $cabecalho = 'T293_' . implode(', T293_', array_merge(array_diff(DaDi::DO_CABECALHO, array('D024_Id')), self::TERMOS, array('Important_Remark', 'Grupo')));
        $nova = $banco->executar('INSERT INTO T293 (T293_Data_Emissao, T293_D024_Id, ' . $cabecalho . ') SELECT CURDATE(), ?, ' . $cabecalho . ' FROM T293 WHERE T293_Id = ?', array($fornecedor, $id));
        if (!is_string($nova) || (int) $nova <= 0) {
            return null;
        }
        $ficam = (string) ($atual[0]['T293_D024_Id'] ?? '') === $fornecedor ? array('T225_Id') : array('T225_Id', 'Codigo_Produto_Fornecedor');
        $item = 'T294_' . implode(', T294_', array_merge(array_diff(DaDi::DO_ITEM, $ficam), array('Descricao_Produto', 'Quantidade', 'Quantidade_Container', 'Valor_Total_Custo', 'Peso_Kg_Liquido_Total', 'T004_Id', 'T006_Id')));
        $passos = array(
            'INSERT INTO T294 (T294_T293_Id, T294_Quantidade_Saldo, ' . $item . ') SELECT ' . (int) $nova . ', T294_Quantidade, ' . $item . ' FROM T294 WHERE T294_T293_Id = ' . (int) $id . ' ORDER BY T294_Id',
            VinculoDaQuotation::copiar($id, $nova),
            DosItens::total($nova),
        );
        foreach ($passos as $passo) {
            if ($banco->executar($passo) === false) {
                return null;
            }
        }
        return $nova;
    }
}
