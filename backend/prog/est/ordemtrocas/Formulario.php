<?php

namespace Fx\Prog\Est\Ordemtrocas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A troca da OC, legado est016formTrocas (src/hardness3/prog/est/est016/form.php:2792-2811) e
 * EST016::incluirProdutoTroca (EST016.php:2528-2565). A descrição e a marca não gravam. Fica de
 * fora o pré-cadastro de produto.
 */
final class Formulario implements Parte
{
    /** form.php:2800-2804. */
    public const OPERACOES = array('P' => 'Parte Pagamento', 'T' => 'Troca');

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T222', 'T222_Id')
            ->busca('T222_D009_Id', 'Produto', 'est/produtosdacompra', array('calcula' => true, 'largura' => 8))
            ->campo('fx_Descricao', 'text', 'Descrição', array('readonly' => true, 'largura' => 8))
            ->campo('fx_Marca', 'text', 'Marca', array('readonly' => true, 'largura' => 4))
            ->valor('T222_Quantidade', 'Quantidade', 3, array('largura' => 3))
            ->valor('T222_Valor_Preco_Unitario', 'Valor', 2, array('largura' => 3))
            ->escolha('T222_Operacao', 'Operação', self::OPERACOES, array('largura' => 3, 'value' => 'P'))
            ->texto('T222_Observacao', 'Observação')
            // EST016.php:2539: "nenhum produto foi selecionado".
            ->obrigatorio('T222_D009_Id')
            ->existe('T222_D009_Id', 'D009_Id')
            ->definicao();
    }
}
