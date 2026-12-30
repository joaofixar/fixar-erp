<?php

namespace Fx\Prog\Est\Comprasestoque;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/**
 * M2 (est009GridComprasEstoqueModelo2, src/hardness3/prog/est/est009/grid.php:3274-3814): o estoque com
 * as vendas dos três meses anteriores e do atual, a importação prevista e a compra projetada (T232) do mês
 * atual e dos três seguintes. O legado dá às duas últimas o mesmo título (o mês); aqui cada uma tem prefixo.
 */
final class Modelo2
{
    public static function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('D009')
            ->juntar('left join D049 on D049_Id=D009_D049_Id')
            ->juntar('left join D001 on D001_Id=D049_D001_Id')
            ->juntar('left join D082 on D082_Id=D049_D082_Id')
            // grid.php:3370-3375.
            ->onde('D009_C004_Id = ' . $contexto->empresa)
            ->onde("D001_Flag_Ativo = 'S'")
            ->agrupar('D009_Id')
            ->ordenar('D001_Codigo_Produto')
            ->coluna('D009_Id', 'Item', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D001_Codigo_Produto', 'Código', array('estreita' => true))
            ->coluna('D001_Descricao_Produto', 'Descrição', array('titulo' => true))
            ->coluna('D082_Marca', 'Marca', array('estreita' => true));
        $grade = Grade::estoques(Grade::separaPorEmpresa($grade, $contexto), 'D009_Quantidade_Estoque_Tabela(D009_Id) as Estoque_Tabela');
        $mes = new \DateTimeImmutable('first day of this month');
        // grid.php:3303-3310: a venda (CFOP de MMF) do mês, de três meses atrás até o atual.
        for ($i = -3; $i <= 0; $i++) {
            [$inicio, $fim, $titulo] = self::mes($mes, $i);
            $grade->coluna(
                "(select sum(T008_Quantidade) from T008 left join D009 as Item on Item.D009_Id=T008_D009_Id left join D049 as Variacao on Variacao.D049_Id=Item.D009_D049_Id"
                . " left join D006 as Cfop on Cfop.D006_Id=T008_D006_Id left join T007 as Nota on Nota.T007_Id=T008_T007_Id where Variacao.D049_D001_Id=D001_Id and Cfop.D006_Flag_MMF='S'"
                . " and Nota.T007_Flag_Cancelada!='S' and Nota.T007_Data_Emissao >= '" . $inicio . "' and Nota.T007_Data_Emissao <= '" . $fim . "') as Venda" . ($i + 3),
                'Venda ' . $titulo,
                Grade::numero(2)
            );
        }
        $grade->coluna('D009_Quantidade_Consumo', 'Vendido', Grade::numero(2));
        // grid.php:3315-3324: a importação ainda sem entrada no estoque com previsão no mês.
        for ($i = 0; $i < 4; $i++) {
            [$inicio, $fim, $titulo] = self::mes($mes, $i);
            $grade->coluna(
                "(select sum(T055_Quantidade) from T055 left join T075 on T075_Id=T055_T075_Id where T055_D009_Id=D009_Id"
                . " and ifnull(T075_Data_Estoque,'0000-00-00')='0000-00-00' and T075_Data_Previsao >= '" . $inicio . "' and T075_Data_Previsao <= '" . $fim . "'"
                . ' and T075_Flag_MP != 1) as Previsao' . $i,
                'Prev. ' . $titulo,
                Grade::numero(2)
            );
        }
        // grid.php:3327-3334: a compra projetada do mês (editável no legado).
        for ($i = 0; $i < 4; $i++) {
            [$inicio, , $titulo] = self::mes($mes, $i);
            $grade->coluna(
                "(SELECT IFNULL(T232_Quantidade,0) FROM T232 WHERE T232_D009_Id=D009_Id AND T232_MesAno = '" . $inicio . "') as Projecao" . $i,
                'Proj. ' . $titulo,
                Grade::numero(2)
            );
        }
        return $grade
            ->coluna('D009_Quantidade_Comprar_Calculada', 'Sugestão', Grade::numero(2))
            ->coluna('D049_Quantidade_Embalagem_Compra', 'Embalagem', Grade::numero(2))
            ->coluna('D049_Quantidade_Minima_Compra', 'Compra mínima', Grade::numero(2))
            ->coluna('D009_Quantidade_Comprar', 'Qtde comprar', array('colunaEditar' => true) + Grade::numero(2))
            ->coluna(Grade::COTAR, 'Cotar', array('estreita' => true))
            ->coluna('D009_Meses_MMF', 'Meses MMF', Grade::numero(2))
            // grid.php:3415-3426. O Código cliente filtra a D083, que o legado não junta: fica de fora.
            ->filtro('D001_Codigo_Produto', 'Código', 'numero', true)
            ->filtro('D001_Descricao_Produto', 'Descrição', 'texto', true)
            ->filtro('D082_Marca', 'Marca')
            ->filtro('D009_Quantidade_Estoque', 'Estoque', 'numero')
            ->filtro('D009_Quantidade_Comprar_Calculada', 'Qtd. comprar', 'numero')
            ->filtro('D009_Flag_Cotar', 'Cotar')
            ->filtro('D009_Flag_Comprar', 'Comprar')
            ->filtro('D009_Quantidade_Estoque_Tabela', 'Estq. tabela', 'numero')
            // grid.php:3275.
            ->filtroObrigatorio()
            ->definicao();
    }

    /** @return array{string, string, string} o primeiro e o último dia do mês e o título mm/aaaa */
    private static function mes(\DateTimeImmutable $atual, int $deslocamento): array
    {
        $mes = $atual->modify($deslocamento . ' month');
        return array($mes->format('Y-m-d'), $mes->format('Y-m-t'), $mes->format('m/Y'));
    }
}
