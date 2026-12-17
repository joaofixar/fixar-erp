<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As notas recebidas da T013 (est004GridNotasFiscaisRecebidas, src/hardness3/prog/est/est004/grid.php:21-324)
 * e os produtos delas da T014 (est004GridNotasFiscaisRecebidasProdutos, grid.php:1473-1710).
 *
 * Ficam de fora, até a edição migrar: as colunas de ação (Estoque, Cancelar, DANFE, XML), a edição
 * na célula (Entrada, Cód. situação, Destaca frete, e Qte, Preço e Aliq. IPI nos produtos) e a cor
 * da linha (cancelada, finalizada).
 */
final class Grade implements Parte
{
    /** validaCampoTipo (est004/grid_func-callback.php:390-415); vazio ou fora da lista é NF-e. */
    private const TIPOS = array(
        '2' => 'ACP', '3' => 'NF Consumidor', '4' => 'Cupom Fiscal', '5' => 'NF', '6' => 'NF/Conta de Energia Elétrica',
        '7' => 'NFS de Comunicação', '8' => 'NFS de Telecomunicação', '9' => 'Outros', '10' => 'NFS', '11' => 'NF3e', '12' => 'NFCom',
    );

    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('T013')
            ->juntar('left join D024 on D024_Id=T013_D024_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->juntar('left join D006 on D006_Id=T013_D006_Id')
            ->juntar('left join C007 as Comprador on Comprador.C007_Id=T013_C007_Id_Vendedor_Retorno')
            ->juntar('left join C007 as Supervisor on Supervisor.C007_Id=Comprador.C007_C007_Id')
            ->juntar('left join T013A on T013_Id = T013A_T013_Id')
            // grid.php:107-108: a empresa da sessão; o vendedor (V) vê as notas dele, o supervisor (S)
            // as dele e da equipe, os outros todas; nota sem comprador aparece para todos.
            ->onde('T013_C004_Id = ' . $contexto->empresa)
            ->onde(self::doComprador($contexto))
            ->agrupar('T013_Id')
            // A grade do legado não fixa a ordem. A nota mais nova primeiro.
            ->ordenar('T013_Id DESC')
            ->coluna('T013_Id', 'Id', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T013_Flag_Estoque_Finalizado', 'Recebido', array('estreita' => true))
            ->coluna('T013_Numero_Controle', 'Contr', array('estreita' => true))
            ->coluna('T013_Numero_Nota_Fiscal', 'N.F.', array('estreita' => true))
            ->coluna('(SELECT GROUP_CONCAT(DISTINCT T225_T224_Id) FROM T014 LEFT JOIN T225 ON T225_Id = T014_T225_Id WHERE T014_T013_Id = T013_Id) as OC', 'OC', array('estreita' => true))
            ->coluna('group_concat(distinct Comprador.C007_Primeiro_Nome) as Comprador', 'Comprador')
            ->coluna('T013_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T013_Data_Entrada', 'Entrada', array('estreita' => true))
            ->coluna('T013_Data_Entrada_Estoque', 'Estoque', array('estreita' => true))
            ->coluna('T013_Data_Financeiro', 'Financeiro', array('estreita' => true))
            ->coluna('D024_Id', 'Código', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor', array('titulo' => true))
            ->coluna('D018_UF', 'UF', array('estreita' => true))
            ->coluna(self::tipo($contexto), 'Tipo')
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna('T013_Valor_Total', 'Total', self::total())
            ->coluna('T013_Valor_Total_Produtos', 'Produtos', self::total())
            ->coluna('T013_Valor_ICMS_Substituicao', 'ICMS ST', self::total())
            ->coluna('T013_Valor_Frete', 'Frete', self::total())
            ->coluna('T013_Valor_Total_IPI', 'IPI', self::total())
            ->coluna('T013_Valor_Total_ICMS', 'ICMS', self::total())
            ->coluna('T013_Chave_Acesso_Nfe', 'Chave acesso')
            ->coluna('T013_Numero_Protocolo_Nfe', 'Protocolo NF-e')
            ->coluna('T013_Retorno_Nfe', 'Retorno SEFAZ')
            // T013_Flag_Financeiro_Finalizado está com colunaExibir '' (grid.php:52): oculta no legado.
            ->coluna('T013A_Flag_Destaca_Frete_SPED', 'Destaca frete no SPED', array('estreita' => true))
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia, D024_Id', 'Fornecedor')
            // A visão do fornecedor no S.R.M. (srm001GridNotasRecebidasFornecedor: D024_Id = fornecedor).
            ->filtro('T013_D024_Id', 'Código do fornecedor', 'numero')
            ->filtro('T013_Numero_Nota_Fiscal', 'N.F.')
            ->filtro('T013_Data_Emissao', 'Emissão', 'data')
            ->filtro('Comprador.C007_Primeiro_Nome', 'Comprador')
            ->filtro('T013_Numero_Controle', 'Controle')
            ->filtro('T013_Data_Entrada', 'Entrada', 'data')
            ->filtro('T013_Data_Entrada_Estoque', 'Estoque', 'data')
            ->filtro('T013_Data_Financeiro', 'Financeiro', 'data')
            ->filtroEscolha('T013_Flag_Cancelada', 'NF cancelada', array('S' => 'Sim', 'N' => 'Não'), 'Todas')
            ->filtro('D018_UF', 'UF')
            ->filtro('T013_Numero_Protocolo_Nfe', 'Protocolo NF-e')
            ->filtro('T013_Chave_Acesso_Nfe', 'Chave NF-e')
            ->filtro('T013_Valor_ICMS_Substituicao', 'ICMS ST', 'numero')
            ->filtro('T013_Valor_Frete', 'Frete', 'numero')
            ->filtro('T013_Valor_Total_IPI', 'IPI', 'numero')
            ->filtro('T013_Valor_Total_ICMS', 'ICMS', 'numero')
            ->filtro('D006_Codigo_CFOP, D006_Descricao', 'CFOP')
            ->filtroEscolha('T013_Tipo', 'Tipo', array('1' => 'NF-e') + self::TIPOS, 'Todas');
        // grid.php:22: o filtro só é obrigatório com a C031 obrigatorioFiltroTelaTransicao.
        if ($contexto->configuracao('obrigatorioFiltroTelaTransicao') === 'S') {
            $grade->filtroObrigatorio();
        }
        return $grade->definicao();
    }

    /** A aba Produtos: os itens das notas da empresa, com filtro obrigatório (grid.php:1474). */
    public static function produtos(Contexto $contexto): Definicao
    {
        return Construtor::de('T014')
            ->juntar('left join T013 on T013_Id=T014_T013_Id')
            ->juntar('left join D024 on D024_Id=T013_D024_Id')
            ->juntar('left join D018 on D018_Id=D024_D018_Id')
            ->juntar('left join D009 on D009_Id=T014_D009_Id')
            ->juntar('left join D049 on D049_Id=D009_D049_Id')
            ->juntar('left join D001 on D001_Id=D049_D001_Id')
            ->juntar('left join D037 on D037_Id=D001_D037_Id')
            ->juntar('left join D082 on D082_Id=D049_D082_Id')
            ->juntar('left join D006 on D006_Id=T014_D006_Id')
            ->juntar('left join T225 on T225_Id=T014_T225_Id')
            ->juntar('left join T224 on T224_Id=T225_T224_Id')
            // grid.php:1534-1540. O filtro do comprador do legado está no ON do JOIN do supervisor e
            // não corta linha nenhuma; fica de fora, com os JOINs que só ele usava (T012, T001).
            ->onde('T013_C004_Id = ' . $contexto->empresa)
            ->ordenar('T014_Id')
            ->coluna('T014_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T013_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('T013_Numero_Nota_Fiscal', 'NF', array('estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor')
            ->coluna('T014_Codigo_Produto', 'Cód forn', array('estreita' => true))
            ->coluna('D001_Codigo_Produto', 'Nosso cód', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('T014_Descricao_Produto', 'Descrição fornecedor')
            ->coluna('D082_Marca', 'Marca')
            ->coluna('D037_Unidade', 'UN', array('estreita' => true))
            ->coluna('T014_Classificacao_Fiscal', 'NCM', array('estreita' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            ->coluna('T014_Quantidade', 'Qte', self::total(3))
            ->coluna('T014_Valor_Custo_Unitario', 'Preço', self::valor(6))
            ->coluna('T014_Valor_Total_Custo', 'Total', self::total())
            // O legado troca os títulos destas duas: o desconto sai como "ICMS ST" e o ST como
            // "Total IPI" (grid.php:1495-1496). Aqui cada uma com o nome da coluna.
            ->coluna('T014_Valor_Total_Desconto', 'Desconto', self::valor())
            ->coluna('T014_Valor_ICMS_Substituicao', 'ICMS ST', self::total())
            ->coluna('T014_Valor_Frete', 'Frete', self::total())
            ->coluna('T014_Valor_IPI', 'IPI', self::total())
            ->coluna('T014_Valor_ICMS', 'ICMS', self::total())
            ->coluna('T014_Aliquota_ICMS', 'Aliq. ICMS', self::valor())
            ->coluna('T014_Percentual_Reducao_ICMS', 'Red. ICMS', self::valor())
            ->coluna('T014_Aliquota_IPI', 'Aliq. IPI', self::valor())
            ->coluna('T224_Id', 'OC', array('tipo' => 'numero', 'estreita' => true))
            ->filtro('T013_D024_Id', 'Código do fornecedor', 'numero')
            ->filtro('T013_Numero_Controle', 'Controle')
            ->filtro('T013_Numero_Nota_Fiscal', 'N.F.')
            ->filtro('T013_Data_Emissao', 'Emissão', 'data')
            ->filtro('T013_Data_Entrada', 'Entrada', 'data')
            ->filtro('D024_Nome_Empresa', 'Fornecedor')
            ->filtro('D018_UF', 'UF')
            ->filtro('T014_Codigo_Produto, D001_Codigo_Produto', 'Código produto')
            ->filtro('T014_Descricao_Produto, D001_Descricao_Produto', 'Descrição produto')
            ->filtro('D082_Marca', 'Marca')
            ->filtroEscolha('T013_Flag_Cancelada', 'NF cancelada', array('S' => 'Sim', 'N' => 'Não'), 'Todas')
            ->filtro('T014_Valor_ICMS_Substituicao', 'ICMS ST', 'numero')
            ->filtro('T014_Valor_Frete', 'Frete', 'numero')
            ->filtro('T014_Valor_IPI', 'IPI', 'numero')
            ->filtro('T014_Valor_ICMS', 'ICMS', 'numero')
            ->filtro('T014_Aliquota_ICMS', 'Aliq. ICMS', 'numero')
            ->filtro('D006_Codigo_CFOP, D006_Descricao', 'CFOP')
            ->filtroObrigatorio()
            ->definicao();
    }

    /**
     * O IF do C007_Flag_Vendedor de quem está na sessão (grid.php:108): o vendedor (V) vê as notas
     * dele, o supervisor (S) as dele e da equipe, os outros todas; nota sem comprador, todos veem.
     */
    private static function doComprador(Contexto $contexto): string
    {
        $usuario = (int) $contexto->usuario;
        $linhas = $contexto->banco?->consultar('SELECT C007_Flag_Vendedor FROM C007 WHERE C007_Id = ?', array($usuario));
        $tipo = is_array($linhas) ? (string) ($linhas[0]['C007_Flag_Vendedor'] ?? '') : '';
        $semComprador = 'Comprador.C007_Id IS NULL OR Comprador.C007_Id = 0';
        return match ($tipo) {
            'V' => '(Comprador.C007_Id = ' . $usuario . ' OR ' . $semComprador . ')',
            'S' => '(Supervisor.C007_Id = ' . $usuario . ' OR Comprador.C007_Id = ' . $usuario . ' OR ' . $semComprador . ')',
            default => '1 = 1',
        };
    }

    private static function tipo(Contexto $contexto): string
    {
        $casos = '';
        foreach (self::TIPOS as $codigo => $rotulo) {
            $casos .= " WHEN '" . $codigo . "' THEN '" . $rotulo . "'";
        }
        // A CC-e lançada aparece ao lado do tipo (grid_func-callback.php:410-413). A T323 nasce no
        // atualizacaoBase.php do Hardness, que a imagem do banco da produção não roda: sem ela, só o tipo.
        $cce = self::temCce($contexto) ? " IF(EXISTS(SELECT 1 FROM T323 WHERE T323_T013_Id = T013_Id), ' CC-e', '')" : " ''";
        return 'CONCAT(CASE T013_Tipo' . $casos . " ELSE 'NF-e' END," . $cce . ') as Tipo';
    }

    private static function temCce(Contexto $contexto): bool
    {
        $linhas = $contexto->banco?->consultar("SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'T323'");
        return is_array($linhas) && $linhas !== array();
    }

    private static function valor(int $casas = 2): array
    {
        return array('tipo' => 'numero', 'estreita' => true, 'colunaCasasDecimais' => (string) $casas);
    }

    /** A coluna que o rodapé soma (os $totais do legado, grid.php:220-229 e 1660-1668). */
    private static function total(int $casas = 2): array
    {
        return self::valor($casas) + array('colunaTotal' => true);
    }
}
