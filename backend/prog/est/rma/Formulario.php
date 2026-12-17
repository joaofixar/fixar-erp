<?php

namespace Fx\Prog\Est\Rma;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** est011FormIncluirProduto (src/hardness3/prog/est/est011/form.php:13-305). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T182', 'T182_Id')
            ->busca('T182_D024_Id_Cliente', 'Cliente', 'cad/clientes')
            ->texto('T182_D013_Id_Cliente', 'Contato')
            ->texto('T182_NF_Venda', 'NF Venda', array('length' => array(20, 30)))
            ->texto('T182_NF_Remessa_Cliente', 'NF Rem.Cli', array('length' => array(20, 30)))
            ->texto('T182_NF_Remessa_Fornecedor', 'NF Rem.Forn', array('length' => array(20, 30)))
            ->texto('T182_NF_Retorno_Fornecedor', 'NF Ret.Forn', array('length' => array(20, 30)))
            ->texto('T182_NF_Retorno_Cliente', 'NF Ret.Cli', array('length' => array(20, 30)))
            ->texto('T182_Pedido', 'Pedido', array('length' => array(20, 30)))
            ->texto('T182_D009_Id', 'Produto')
            ->valor('T182_Quantidade', 'Quantidade', 2)
            ->busca('T182_D024_Id_Fornecedor', 'Fornecedor', 'cad/fornecedores')
            ->texto('T182_D013_Id_Fornecedor', 'Contato fornecedor')
            ->valor('T182_Preco', 'Preço', 2)
            ->data('T182_Data', 'Data abertura')
            ->tempo('T182_Hora', 'Hora')
            ->data('T182_Data_Conclusao', 'Data conclusão')
            ->tempo('T182_Hora_Conclusao', 'Hora conclusão')
            ->areaDeTexto('T182_Observacao', 'Observação', array('length' => array(5, 60)))
            ->escolhaDaBase('T182_D162_Id', 'Status', 'D162', 'D162_Id', 'D162_Status', 'ORDER BY D162_Status', true)
            ->escolhaDaBase('T182_D164_Id', 'Tipo', 'D164', 'D164_Id', 'D164_Tipo', 'ORDER BY D164_Tipo', true)
            ->escolhaDaBase('T182_D018_Id', 'UF', 'D018', 'D018_Id', 'D018_UF', 'ORDER BY D018_Id', true)
            ->texto('T182_Lote_Fabricacao', 'Lote Fabricação', array('length' => array(50, 50)))
            ->areaDeTexto('T182_Acao', 'Ação', array('length' => array(5, 60)))
            ->campo('T182_T007_Id', 'hidden', 'Nota')
            ->campo('T182_C004_Id', 'hidden', 'Empresa', array('value' => (string) $contexto->empresa))
            // NOT NULL sem padrão (infra/banco/fotografia.sql, T182): o legado não mostra, a inclusão manda vazio.
            ->campo('T182_Tipo_Documento', 'hidden', 'Tipo documento', array('value' => ''))
            ->campo('T182_Numero_Documento', 'hidden', 'Número documento', array('value' => ''))
            ->campo('T182_Id_Produto', 'hidden', 'Produto legado', array('value' => '0'))
            ->campo('T182_D197_Id', 'hidden', 'D197', array('value' => '0'))
            ->obrigatorio('T182_D009_Id', 'T182_Quantidade')
            ->definicao();
    }
}
