<?php

namespace Fx\Prog\Cad\Produtos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D001')
            ->juntar('left join D003 on D003_Id=D001_D003_Id')
            ->juntar('left join D049 on D049_D001_Id=D001_Id')
            ->juntar('left join D009 on D009_D049_Id=D049_Id')
            ->juntar('left join C008 on D001_C008_Id=C008_Id')
            ->juntar('left join D082 on D049_D082_Id=D082_Id')
            ->juntar('left join D024 on D049_D024_Id=D024_Id')
            ->juntar('left join D060 on D001_D060_Id=D060_Id')
            ->juntar('left join D002 on D001_D002_Id=D002_Id')
            ->juntar('left join D015 on D001_D015_Id=D015_Id')
            ->juntar('left join D037 on D001_D037_Id=D037_Id')
            ->juntar('left join D005 on D001_D005_Id=D005_Id')
            ->juntar('left join D072 on D072_D001_Id=D001_Id')
            ->juntar('left join C004 on C004_Id=D001_C004_Id')
            ->juntar('left join C007 on C007_Id=D009_C007_Id_Comprador')
            ->juntar("left join D149 on D149_D005_Id=D005_Id and D149_C004_Id='" . $contexto->empresa . "'")
            ->juntar('left join D069 on D069_D009_Id=D009_Id and D069_Flag_Tabela_Principal=\'S\'')
            ->juntar('left join D070 on D070_Id=D069_D070_Id')
            ->juntar('left join D001A on D001A_D001_Id=D001_Id')
            ->juntar('left join D009A on D009A_D009_Id=D009_Id')
            ->onde("(D009_C004_Id='" . $contexto->empresa . "' or D009_Id is null) AND (D001_Flag_Ativo != 'N' or D001_Flag_Ativo is null) AND NOT EXISTS ( SELECT 1 FROM D009A D009A_Visibilidade WHERE D009A_Visibilidade.D009A_D009_Id=D009_Id AND D009A_Visibilidade.D009A_Flag_Pertence_Empresa='N' )")
            ->agrupar('D009_Id')
            // Fica de fora a coluna livre Excluir (gExcluirLinha).
            // Fica de fora a coluna livre impressaoEtiqueta (abrirNotificacao).
            ->coluna('D001_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center', 'colunaExibir' => false))
            ->coluna('D009_Id', 'Id', array('colunaAlinhar' => 'center', 'colunaExibir' => false))
            ->coluna('D049_Id', 'D049 Id', array('colunaExibir' => false))
            ->coluna('D024_Id', 'ID', array('colunaExibir' => false))
            // Fica de fora a coluna livre foto (mostrarImagemProdutoPequena).
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('D001_Codigo_Barras', 'EAN')
            ->coluna('D001_Flag_Ativo', 'Ativo', array('colunaAlinhar' => 'center'))
            ->coluna('D001_Flag_Pre_Cadastro', 'Pré', array('colunaAlinhar' => 'center'))
            // D049_Flag_Curva_ABC: o legado formatava com abrirNotificacao(); aqui vai o valor da coluna.
            ->coluna('D049_Flag_Curva_ABC', 'ABC(V)', array('colunaAlinhar' => 'center'))
            // D049_Flag_Curva_ABC_Qtd: o legado formatava com abrirNotificacao(); aqui vai o valor da coluna.
            ->coluna('D049_Flag_Curva_ABC_Qtd', 'ABC(Q)', array('colunaAlinhar' => 'center'))
            ->coluna('D001_Codigo_Barra1', 'EAN Fab', array('colunaExibir' => false))
            ->coluna('D049_Modelo', 'Modelo', array('colunaExibir' => false))
            ->coluna('D001_Aplicacao', 'Referência', array('colunaExibir' => false))
            // ifnull(D069_D070_Id,"_"): o legado formatava com abrirJanela(); aqui vai o valor da coluna.
            ->coluna('ifnull(D069_D070_Id,"_")', 'Tab', array('colunaAlinhar' => 'center'))
            ->coluna('D001_Descricao_Produto', 'Descrição')
            ->coluna('(select group_concat(concat(DATE_FORMAT(T066A_Data_Validade,"%d/%m/%Y"),\' - \',D004_Local) SEPARATOR \'<br>\') from D004 left join T066 on T066_D004_Id=D004_Id left join T066A on T066_Id = T066A_T066_Id where T066_D009_Id=D009_Id and T066_Quantidade_Estoque > 0 AND T066A_Data_Validade > "0000-00-00") as validades', 'Validade', array('colunaExibir' => false))
            ->coluna('D049_Codigo_Produto', 'Descrição inglês', array('colunaExibir' => false))
            ->coluna('C008_Tipo', 'Depto', array('colunaAlinhar' => 'left', 'colunaExibir' => false))
            ->coluna('D060_Descricao_Grupo', 'Setor', array('colunaAlinhar' => 'left', 'colunaExibir' => false))
            ->coluna('D003_Nome_Linha', 'Grupo', array('colunaAlinhar' => 'left', 'colunaExibir' => false))
            ->coluna('D002_Descricao_Produto', 'Sub-Grupo', array('colunaAlinhar' => 'left', 'colunaExibir' => false))
            // D049_D082_Id: o legado formatava com campoMostraValor(); aqui vai o valor da coluna.
            ->coluna('D049_D082_Id', 'Marca')
            ->coluna('substr(D082_Marca,1,15) as D082_Marca', 'Marca', array('colunaExibir' => false))
            ->coluna('D049_Origem_Mercadoria', 'Origem', array('colunaAlinhar' => 'center'))
            ->coluna('concat(D005_Classificacao_Fiscal,\'-\',D005_Flag_Aplicacao) as NCM', 'NCM', array('colunaExibir' => false))
            // D001_D005_Id: o legado formatava com campoMostraValor(); aqui vai o valor da coluna.
            ->coluna('D001_D005_Id', 'NCM')
            ->coluna('D037_Unidade', 'Un', array('colunaExibir' => false))
            // D001_D037_Id: o legado formatava com campoMostraValor(); aqui vai o valor da coluna.
            ->coluna('D001_D037_Id', 'Un', array('colunaAlinhar' => 'center'))
            // D009_Quantidade_Estoque: o legado formatava com estoqueCorD009_Quantidade_Estoque(); aqui vai o valor da coluna.
            ->coluna('D009_Quantidade_Estoque', 'Físico', array('colunaAlinhar' => 'right'))
            // D009_Quantidade_Estoque_Liquido as Pedido: o legado formatava com qtePedidos(); aqui vai o valor da coluna.
            ->coluna('D009_Quantidade_Estoque_Liquido as Pedido', 'Líquido', array('colunaAlinhar' => 'right'))
            ->coluna('D009_Quantidade_Estoque_Loja', 'Loja', array('colunaAlinhar' => 'right'))
            // D009_Quantidade_Estoque_Fora: o legado formatava com estoqueFora(); aqui vai o valor da coluna.
            ->coluna('D009_Quantidade_Estoque_Fora', 'Fora', array('colunaAlinhar' => 'right'))
            // D009_Quantidade_Estoque_Similar: o legado formatava com abrirJanela(); aqui vai o valor da coluna.
            ->coluna('D009_Quantidade_Estoque_Similar', 'Similar', array('colunaAlinhar' => 'right'))
            // D009_Quantidade_OC: o legado formatava com abrirJanela(); aqui vai o valor da coluna.
            ->coluna('D009_Quantidade_OC', 'OC', array('colunaAlinhar' => 'right'))
            // D009_Quantidade_OP: o legado formatava com abrirJanela(); aqui vai o valor da coluna.
            ->coluna('D009_Quantidade_OP', 'OP', array('colunaAlinhar' => 'right', 'colunaExibir' => false))
            // Fica de fora a coluna livre infoCustoVendaProduto (infoCustoVendaProduto).
            ->coluna('D009_Valor_Custo_Unitario', 'Custo', array('colunaAlinhar' => 'right', 'colunaExibir' => false))
            // D009_Data_Ultima_Entrada: o legado formatava com gCorrigeData(); aqui vai o valor da coluna.
            ->coluna('D009_Data_Ultima_Entrada', 'Ult.Entrada', array('colunaAlinhar' => 'center'))
            // D009_Data_Ultima_Venda: o legado formatava com gCorrigeData(); aqui vai o valor da coluna.
            ->coluna('D009_Data_Ultima_Venda', 'Ult.Saída', array('colunaAlinhar' => 'center'))
            ->coluna('if(D149_Flag_ST=\'S\',\'ST\',\'\') as ST', 'ST', array('colunaAlinhar' => 'center', 'colunaExibir' => false))
            ->coluna('D049_Flag_Tipo', 'TP', array('colunaAlinhar' => 'center', 'colunaExibir' => false))
            ->coluna('(select group_concat(D004_Local SEPARATOR \', \') from D004 left join T066 on T066_D004_Id=D004_Id where T066_D009_Id=D009_Id) as D004_Local', 'Local', array('colunaExibir' => false))
            ->coluna('D024_Nome_Empresa', 'Último Fornecedor', array('colunaExibir' => false))
            ->coluna('C004_Nome_Empresa', 'Empresa', array('colunaExibir' => false))
            ->coluna('D001_Flag_Tipo', 'Tipo', array('colunaExibir' => false))
            ->coluna('D009_IPV_1', 'IPV', array('colunaAlinhar' => 'right', 'colunaExibir' => false))
            ->coluna('D009_Preco_1', 'Preço', array('colunaAlinhar' => 'right', 'colunaExibir' => false))
            ->coluna('C007_Primeiro_Nome', 'Comprador', array('colunaExibir' => false))
            // D009_C007_Id_Comprador: o legado formatava com campoMostraValor(); aqui vai o valor da coluna.
            ->coluna('D009_C007_Id_Comprador', 'Comprador')
            ->coluna('D009_Id', 'D009 Id', array('chavePrimaria' => false, 'colunaExibir' => false))
            ->coluna('D009_Data_Alteracao_Custo', 'D009 Id', array('chavePrimaria' => false, 'colunaExibir' => false))
            ->coluna('D009_Flag_Custo_Utilizado', 'D009 Id', array('chavePrimaria' => false, 'colunaExibir' => false))
            // D001_C008_Id: o legado formatava com campoMostraDepartamento(); aqui vai o valor da coluna.
            ->coluna('D001_C008_Id', 'Depto', array('colunaExibir' => false))
            // D001_D060_Id: o legado formatava com campoMostraSetor(); aqui vai o valor da coluna.
            ->coluna('D001_D060_Id', 'Setor', array('colunaExibir' => false))
            // D001_D003_Id: o legado formatava com campoMostraGrupo(); aqui vai o valor da coluna.
            ->coluna('D001_D003_Id', 'Grupo', array('colunaExibir' => false))
            // D001_D002_Id: o legado formatava com campoMostraSubGrupo(); aqui vai o valor da coluna.
            ->coluna('D001_D002_Id', 'Sub-Grupo', array('colunaExibir' => false))
            // D049_D024_Id: o legado formatava com campoMostraValor(); aqui vai o valor da coluna.
            ->coluna('D049_D024_Id', 'Fornecedor')
            // D001_C004_Id: o legado formatava com campoMostraValor(); aqui vai o valor da coluna.
            ->coluna('D001_C004_Id', 'Empresa', array('colunaExibir' => false))
            ->coluna('D009_Origem_Mercadoria', 'Origem', array('colunaAlinhar' => 'center', 'colunaExibir' => false))
            // D001_Flag_Ecommerce: o legado formatava com gCheckbox(); aqui vai o valor da coluna.
            ->coluna('D001_Flag_Ecommerce', 'E-co', array('colunaAlinhar' => 'center', 'colunaExibir' => false))
            // D001_Flag_Etiqueta_Pedido: o legado formatava com gCheckbox(); aqui vai o valor da coluna.
            ->coluna('D001_Flag_Etiqueta_Pedido', 'Etq.Pedido', array('colunaAlinhar' => 'center', 'colunaExibir' => false))
            ->coluna('D001_Qte_Embalagem', 'Qtde Embalagem', array('colunaAlinhar' => 'right', 'colunaExibir' => false))
            ->coluna('D049_Flag_Nao_Comprar', 'Comprar?', array('colunaExibir' => false, 'colunaAlinhar' => 'center'))
            ->coluna('D001_Flag_Tipo_Item', 'Categoria', array('colunaAlinhar' => 'center'))
            ->coluna('D009A_Id', 'D009A_Id', array('colunaExibir' => false))
            ->coluna('D009A_Ficha_Conteudo_Importacao', 'Número FCI', array('colunaExibir' => false, 'colunaAlinhar' => 'left'))
            ->coluna('D001A_Id', 'D001A_Id', array('colunaExibir' => false))
            ->coluna('D001A_Quantidade_Estoque_Tray', 'Estoque Tray', array('colunaExibir' => false, 'colunaAlinhar' => 'right'))
            ->filtro('D001_Codigo_Produto', 'Código', rapida: true)
            ->filtro('D001_Descricao_Produto', 'Descrição', rapida: true)
            ->filtro('ifnull((select group_concat(distinct D083_Codigo_Produto_Fornecedor separator \' \') from D083 where D083_D001_Id=D001_Id)[[VIRGULA]]\'\')', 'Referência')
            ->filtro('concat(ifnull(D001_Codigo_Barras[[VIRGULA]]\'\')[[VIRGULA]]\' \'[[VIRGULA]]ifnull(D001_Codigo_Barra1[[VIRGULA]]\'\')[[VIRGULA]]\' \'[[VIRGULA]]ifnull((select group_concat(distinct D083_Codigo_Barras separator \' \') from D083 where D083_D001_Id=D001_Id)[[VIRGULA]]\'\'))', 'Cód. Barras')
            ->filtro('D082_Marca', 'Marca')
            ->filtro('C008_Tipo,C008_Id', 'Depto')
            ->filtro('D060_Descricao_Grupo,D060_Id', 'Setor')
            ->filtro('D003_Id,D003_Nome_Linha', 'Grupo')
            ->filtro('D002_Id,D002_Descricao_Produto', 'Sub-grupo')
            ->filtro('ifnull((select group_concat(distinct D004_Local separator \' \') from D004 left join T066 on T066_D004_Id=D004_Id where T066_D009_Id=D009_Id)[[VIRGULA]]\'\')', 'Locação')
            ->filtro('D009_Quantidade_Estoque', 'Estq.físico', 'numero')
            ->filtro('D009_Quantidade_Estoque_Liquido', 'Estq.líquido', 'numero')
            ->filtro('D009_Quantidade_Estoque_Loja', 'Estq.loja', 'numero')
            ->filtro('D009_Quantidade_OC', 'Qtde.OC', 'numero')
            ->filtro('D009_Quantidade_Estoque_Fora', 'Estq.Fora', 'numero')
            ->filtro('D009_Data_Ultima_Entrada', 'Ult.Compra', 'data')
            ->filtro('D009_Data_Alteracao_Custo', 'Alt.Custo', 'data')
            ->filtro('D009_Data_Ultima_Venda', 'Ult.Venda', 'data')
            ->filtro('D037_Unidade', 'Unidade')
            ->filtro('D005_Classificacao_Fiscal', 'NCM')
            ->filtro('C007_Primeiro_Nome', 'Comprador')
            ->filtro('D069_D070_Id', 'Tabela Fornecedor')
            ->filtro('D049_Modelo', 'Modelo')
            ->filtro('D049_Origem_Mercadoria', 'Origem')
            ->filtro('D049_Flag_Curva_ABC', 'Curva ABC')
            ->filtroEscolha('D001_Flag_Pre_Cadastro', 'Pré-cadastro', array('S' => 'Sim', 'N' => 'Não'))
            ->filtro('D009_Valor_Custo_Unitario', 'Custo R$', 'numero')
            ->filtro('D049_Flag_Tipo', 'Tipo')
            ->filtroEscolha('D049_Flag_Nao_Comprar', 'Comprar', array('N' => 'Sim', 'S' => 'Não'))
            ->filtro('D070_Data_Vencimento', 'Validade Tabela', 'data')
            ->filtro('D049_Data_Cadastro', 'Cadastro', 'data')
            ->filtro('D001_Flag_Tipo_Item', 'Categoria')
            ->filtro('D009A_Ficha_Conteudo_Importacao', 'Número FCI')
            ->definicao();
    }
}
