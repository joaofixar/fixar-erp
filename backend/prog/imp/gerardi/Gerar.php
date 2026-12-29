<?php

namespace Fx\Prog\Imp\Gerardi;

use Fx\Dominio\Comex\Geracao;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Prog\Imp\Dichecklist\Regras as Checklist;
use Fx\Prog\Imp\Po\Status;

/**
 * A D.I. nova com os itens marcados (IMP005::gerarDI, IMP005.php:1952-2330). O cabeçalho é o da PO mais antiga.
 *
 * Diferenças: confere o status e o valor aprovado da PO (lá, só a tela filtrava); recusa moedas diferentes, que a D.I.
 * não guarda por item; não copia a data de estoque nem a do custo da PO, que são da D.I.; o VMLE é o dos itens que
 * foram. Dos itens vêm as entradas do cálculo, sem os impostos e o custo da PO: são da quantidade inteira dela, e o
 * Calcular da D.I. os faz.
 */
class Gerar extends Geracao
{
    public const FALHA = 'Não foi possível gerar a D.I.';
    public const SEM_FORNECEDOR = 'A Purchase Order está sem fornecedor.';
    public const FORNECEDORES = 'Os itens são de fornecedores diferentes. Gere uma D.I. para cada fornecedor.';
    public const MOEDAS = 'Os itens são de Purchase Orders em moedas diferentes. Gere uma D.I. para cada moeda.';

    protected const COLUNAS = ', T295_Flag_Status, T295_Valor_Total, T295_Liberou_Alcada_Valor_Total,'
        . ' (IFNULL(T295_Valor_Frete, 0) + IFNULL(T295_Valor_Seguro, 0) + IFNULL(T295_Valor_THC, 0) + IFNULL(T295_Valor_SISCOMEX, 0) + IFNULL(T295_Valor_Despesa, 0) + IFNULL(T295_Valor_AFRMM, 0)) AS Despesas,'
        . ' (SELECT D001_Descricao_Produto FROM D009 JOIN D049 ON D049_Id = D009_D049_Id JOIN D001 ON D001_Id = D049_D001_Id WHERE D009_Id = T296_D009_Id) AS Descricao';

    /** De T295_ para T075_. A PO copia da Quotation as mesmas. */
    public const DO_CABECALHO = array('D018_Id', 'T054_Id', 'Numero_DI', 'Valor_Produtos', 'Valor_Frete', 'Valor_CIF', 'Valor_THC', 'Valor_SISCOMEX',
        'Valor_Imposto_Importacao', 'Valor_IPI', 'Valor_PIS', 'Valor_COFINS', 'Valor_DI', 'Local_Desembaraco', 'Data_Desembaraco', 'Codigo_Exportador',
        'D024_Id', 'D118_Id', 'D119_Id', 'Cotacao_ME', 'Valor_Frete_Incluso', 'Valor_ICMS', 'Valor_Seguro', 'Valor_Despesa', 'Observacao_DI', 'Observacao_NF',
        'C004_Id', 'Data_Embarque', 'ETA_Data', 'ETA_Hora', 'D044_Id', 'Aliquota_ICMS', 'Aliquota_ICMS_Presumido', 'Percentual_Reducao_ICMS',
        'Percentual_Reducao_ICMS_Presumido', 'Valor_VMLD', 'Aliquota_ICMS_PIS_COFINS', 'D006_Id', 'Aliquota_ICMS_Credito_Presumido', 'Peso_Liquido',
        'Peso_Bruto', 'C007_Id', 'Ordem_Compra', 'Data_Previsao', 'Valor_AFRMM', 'Flag_MP', 'Data_Licenca_Importacao', 'Calculo_THC', 'Somar_PIS_Custo',
        'Somar_COFINS_Custo', 'Somar_Seguro_Custo', 'Somar_AFRMM_Custo', 'Somar_ICMS_Pagar_Custo', 'Somar_IPI_Custo', 'UF_Desembaraco', 'Codigo_Fabricante',
        'Flag_Transporte_DI', 'Flag_Tipo_Intermedio_DI', 'CNPJ_Importador', 'UF_Importador', 'Numero_Drawback_Importacao', 'Cotacao_CC', 'Codigo_URF_Entrada',
        'Codigo_URF_Despacho', 'Codigo_Moeda', 'Codigo_Incoterms', 'Condicao_Mercadoria', 'Enquadramento_Material_Usado', 'Operacao_Enquadramento_Material_Usado',
        'Data_Inicio_Demurrage', 'Siscoserv_RAS', 'Siscoserv_RP', 'Orgao_Desembaraco');

    /** De T296_ para T055_. A PO copia da Quotation as mesmas. */
    public const DO_ITEM = array('T060_Id', 'T054_Id', 'D037_Id', 'D005_Id', 'D009_Id', 'T053_Id', 'C004_Id', 'T225_Id', 'T270_Id', 'T066_Id', 'D006_Id',
        'Codigo_Produto', 'Codigo_Produto_Fornecedor', 'Classificacao_Fiscal', 'Prazo_Entrega', 'Valor_Custo_Unitario_Anterior', 'Valor_Custo_Unitario',
        'Valor_Custo_Unitario_Original', 'Aliquota_IPI', 'Aliquota_Imposto_Importacao', 'Aliquota_COFINS', 'Aliquota_PIS', 'Aliquota_Extra', 'Aliquota_ICMS',
        'Aliquota_ICMS_Presumido', 'Percentual_Reducao_ICMS', 'Percentual_Reducao_ICMS_Presumido', 'Aliquota_ICMS_PIS_COFINS', 'Aliquota_ICMS_Credito_Presumido',
        'Percentual_Acrescimo_Impostos', 'Peso_Kg_Liquido_Unitario', 'Peso_Lb_Liquido_Unitario', 'Peso_Kg_Liquido_Unitario_Fatura', 'Valor_Adicao', 'Adicao_Item',
        'Flag_ME', 'Flag_Frete', 'Flag_Calculo_Manual', 'Cotacao_CC', 'Item_Ac_Drawback', 'Unidade_Medida');

    /** Sem valor padrão no banco; o Calcular as preenche. */
    public const ZERADAS = array('T055_Valor_Total_Siscomex', 'T055_Valor_Siscomex', 'T055_Valor_Total_THC', 'T055_Valor_THC', 'T055_Valor_Total_Nota_Fiscal');

    /** @param array<string, mixed> $linha */
    protected static function recusaDaOrigem(array $linha): ?string
    {
        return Status::recusaGerar($linha);
    }

    protected static function aviso(array $linhas, array $origens): string
    {
        return (count($origens) > 1 ? ' O cabeçalho da D.I. vem da ' . $origens[0] . '.' : '')
            // Como no Hardness. Em duas parciais, a mesma despesa contaria duas vezes no custo.
            . ((float) ($linhas[0]['Despesas'] ?? 0) > 0 ? ' Frete, seguro, THC, SISCOMEX, AFRMM e despesas da ' . $origens[0] . ' vão inteiros: se a D.I. for parcial, acerte na ficha antes de calcular.' : '');
    }

    protected static function gravar(Contexto $contexto, array $linhas): ?string
    {
        $banco = $contexto->banco;
        $di = $banco?->executar(
            'INSERT INTO T075 (T075_Data_Emissao_DI, T075_Modelo_Calculos, T075_D118_Id_Origem, ' . self::colunas('T075', self::DO_CABECALHO) . ') SELECT CURDATE(), ?, 0, ' . self::colunas('T295', self::DO_CABECALHO) . ' FROM T295 WHERE T295_Id = ?',
            array($contexto->configuracao('modeloCalculosDI') === '2' ? '2' : '1', $linhas[0]['T295_Id'])
        );
        if ($banco === null || !is_string($di) || (int) $di <= 0) {
            return null;
        }
        $passos = array(
            'UPDATE T075 SET T075_Valor_VMLE = (SELECT SUM(T055_Valor_Total_Custo) FROM T055 WHERE T055_T075_Id = T075_Id) WHERE T075_Id = ' . (int) $di,
            Checklist::trazer($di),
        );
        if (!self::itens($banco, $di, $linhas)) {
            return null;
        }
        foreach ($passos as $passo) {
            if ($banco->executar($passo) === false) {
                return null;
            }
        }
        return $di;
    }

    /**
     * Os itens da PO na D.I., com o saldo e o status da PO refeitos.
     *
     * @param non-empty-list<array<string, mixed>> $linhas
     */
    protected static function itens(Conexao $banco, string $di, array $linhas): bool
    {
        // Um a um, com a descrição já lida: o gatilho da T055 grava na D009, que o INSERT não pode estar lendo.
        foreach ($linhas as $linha) {
            $gravou = $banco->executar(
                'INSERT INTO T055 (T055_T075_Id, T055_T296_Id, T055_D024_Id, T055_Descricao_Produto, T055_Descricao_Produto_Ingles, T055_Quantidade, T055_Valor_Total_Custo, T055_Peso_Kg_Liquido_Total, T055_Peso_Lb_Liquido_Total, '
                . implode(', ', self::ZERADAS) . ', ' . self::colunas('T055', self::DO_ITEM) . ') SELECT ?, T296_Id, ?, ?, T296_Descricao_Produto, ?, T296_Valor_Custo_Unitario * ?, T296_Peso_Kg_Liquido_Unitario * ?, T296_Peso_Lb_Liquido_Unitario * ?, '
                . implode(', ', array_fill(0, count(self::ZERADAS), '0')) . ', ' . self::colunas('T296', self::DO_ITEM) . ' FROM T296 WHERE T296_Id = ?',
                array($di, $linha['T295_D024_Id'], (string) $linha['Descricao'], ...array_fill(0, 4, $linha['Quantidade']), ...array($linha['T296_Id']))
            );
            if ($gravou === false) {
                return false;
            }
        }
        $itens = implode(', ', array_map('intval', array_column($linhas, 'T296_Id')));
        $pos = implode(', ', array_unique(array_map('intval', array_column($linhas, 'T295_Id'))));
        $passos = array(
            'INSERT INTO T055A (T055A_T055_Id, T055A_Largura, T055A_Altura, T055A_Comprimento) SELECT T055_Id, IFNULL(MAX(D001A_Largura), 0), IFNULL(MAX(D001A_Altura), 0), IFNULL(MAX(D001A_Comprimento), 0)'
                . ' FROM T055 LEFT JOIN D009 ON D009_Id = T055_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001A ON D001A_D001_Id = D049_D001_Id WHERE T055_T075_Id = ' . (int) $di
                . ' AND NOT EXISTS (SELECT 1 FROM T055A AS JaTem WHERE JaTem.T055A_T055_Id = T055_Id) GROUP BY T055_Id',
            // O T055_Gravar_Saldo_Disponivel.sql faz esta conta com a soma inteira, e arredondaria a quebrada.
            'UPDATE T296 SET T296_Quantidade_Saldo = GREATEST(T296_Quantidade - (SELECT IFNULL(SUM(T055_Quantidade), 0) FROM T055 WHERE T055_T296_Id = T296_Id), 0), T296_Quantidade_DI = 0 WHERE T296_Id IN (' . $itens . ')',
            Status::guardarAprovado($pos),
            ...Status::refazer($pos),
        );
        foreach ($passos as $passo) {
            if ($banco->executar($passo) === false) {
                return false;
            }
        }
        return true;
    }
}
