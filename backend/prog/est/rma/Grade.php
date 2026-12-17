<?php

namespace Fx\Prog\Est\Rma;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** est011GridPrincipalProdutos (src/hardness3/prog/est/est011/grid.php:18-131). */
final class Grade
{
    /** N cinza, P azul (grid.php:78-86, gridLinha). R é Em Remessa (grid_func-callback.php, retornaStatus). */
    private const SITUACAO = "CASE T182_Status WHEN 'N' THEN 'Concluído' WHEN 'P' THEN 'Pendente' WHEN 'R' THEN 'Em remessa' ELSE T182_Status END";

    public static function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T182')
            ->coluna('T182_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T182_Data', 'Data Abertura', array('tipo' => 'data'))
            ->coluna('T182_Data_Conclusao', 'Data Conclusão', array('tipo' => 'data'))
            ->coluna('Cli.D024_Nome_Empresa', 'Cliente')
            ->coluna('contatoCli.D013_Nome_Contato', 'Contato')
            ->coluna('D001_Codigo_Produto', 'Código')
            ->coluna('D001_Descricao_Produto', 'Descrição')
            ->coluna('T182_Quantidade', 'Qte')
            ->coluna('D164_Tipo', 'Tipo')
            ->coluna('Forn.D024_Nome_Empresa', 'Fornecedor')
            ->coluna('contatoForn.D013_Nome_Contato', 'Contato fornecedor')
            ->coluna('T182_Preco', 'Preço un', array('tipo' => 'moeda'))
            ->coluna('T182_Preco*T182_Quantidade', 'Preço total', array('tipo' => 'moeda'))
            ->coluna('C007_Login', 'Usuário')
            ->coluna('T182_Hora', 'Hora')
            ->coluna('T182_Observacao', 'Observação')
            ->coluna('T182_NF_Venda', 'NF Venda')
            ->coluna('T182_NF_Remessa_Cliente', 'NF Rem.Cli')
            ->coluna('T182_NF_Remessa_Fornecedor', 'NF Rem.Forn')
            ->coluna('T182_NF_Retorno_Fornecedor', 'NF Ret.Forn')
            ->coluna('T182_NF_Retorno_Cliente', 'NF Ret.Cli')
            ->coluna('D162_Status', 'Status')
            ->coluna('D018_Uf', 'UF')
            ->coluna('T007_T005_Id', 'Pedido NF')
            ->coluna('T182_Pedido', 'Pedido')
            ->coluna('TransCli.D022_Nome_Empresa', 'Transportadora venda')
            ->coluna(self::SITUACAO . ' as Situacao', 'Situação', array('estreita' => true, 'tons' => array(
                'Concluído' => 'apagado',
                'Pendente' => 'andamento',
                'Em remessa' => 'info',
            )))
            ->filtro('D001_Codigo_Produto', 'Código')
            ->filtro('D001_Descricao_Produto', 'Descrição')
            ->filtro('Cli.D024_Nome_Empresa, Cli.D024_Nome_Fantasia', 'Cliente')
            ->filtro('Forn.D024_Nome_Empresa', 'Fornecedor')
            ->filtro('C007_Login', 'Usuário')
            ->filtro('D162_Status', 'Status')
            ->filtro('D164_Tipo', 'Tipo')
            ->filtro('T182_Data', 'Data Abertura', 'data')
            ->filtro('T182_Data_Conclusao', 'Data Conclusão', 'data')
            ->filtro('T182_Lote_Fabricacao', 'Lote Fabricação')
            ->filtro('T182_Acao', 'Ação')
            ->filtro('D018_Uf', 'UF')
            ->filtro('T182_NF_Venda', 'NF Venda')
            ->filtro('TransCli.D022_Nome_Empresa', 'Transp.Venda')
            ->juntar('LEFT JOIN D009 ON D009_Id = T182_D009_Id')
            ->juntar('LEFT JOIN D049 ON D049_Id = D009_D049_Id')
            ->juntar('LEFT JOIN D001 ON D001_Id = D049_D001_Id')
            ->juntar('LEFT JOIN C007 ON C007_Id = T182_C007_Id')
            ->juntar('LEFT JOIN D162 ON D162_Id = T182_D162_Id')
            ->juntar('LEFT JOIN D164 ON D164_Id = T182_D164_Id')
            ->juntar('LEFT JOIN D018 ON D018_Id = T182_D018_Id')
            ->juntar('LEFT JOIN T007 ON T007_Id = T182_T007_Id')
            ->juntar('LEFT JOIN D022 AS TransCli ON TransCli.D022_Id = T007_D022_Id')
            ->juntar('LEFT JOIN D024 AS Cli ON Cli.D024_Id = T182_D024_Id_Cliente')
            ->juntar('LEFT JOIN D024 AS Forn ON Forn.D024_Id = T182_D024_Id_Fornecedor')
            ->juntar('LEFT JOIN D013 AS contatoCli ON contatoCli.D013_Id = T182_D013_Id_Cliente')
            ->juntar('LEFT JOIN D013 AS contatoForn ON contatoForn.D013_Id = T182_D013_Id_Fornecedor')
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->ordenar('T182_Id DESC')
            ->definicao();
    }
}
