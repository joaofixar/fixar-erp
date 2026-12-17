<?php

namespace Fx\Prog\Est\Cotacaotrocas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A troca da cotação, legado est015FormTrocas (src/hardness3/prog/est/est015/form.php:1201-1363) e
 * EST015::incluirProdutoTroca (EST015.php:2687-2725). Fica de fora o pré-cadastro de produto.
 */
final class Formulario implements Parte
{
    /** form.php:1274-1275. */
    public const OPERACOES = array('P' => 'Parte Pagamento', 'T' => 'Troca');

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T222', 'T222_Id')
            ->busca('T222_D009_Id', 'Produto', 'est/produtosdacompra', array('calcula' => true, 'largura' => 8))
            ->campo('fx_Marca', 'text', 'Marca', array('readonly' => true, 'largura' => 4))
            ->valor('T222_Quantidade', 'Quantidade', 2, array('largura' => 3))
            ->valor('T222_Valor_Preco_Unitario', 'Valor', 2, array('largura' => 3))
            ->escolha('T222_Operacao', 'Operação', self::OPERACOES, array('largura' => 3, 'value' => 'P'))
            ->texto('T222_Observacao', 'Observação')
            // EST015.php:2698: "nenhum produto foi selecionado".
            ->obrigatorio('T222_D009_Id')
            ->existe('T222_D009_Id', 'D009_Id')
            ->definicao();
    }
}
