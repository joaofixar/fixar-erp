<?php

namespace Fx\Prog\Imp\Gerardi;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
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
final class Gerar
{
    public const NENHUM = 'Marque ao menos um item.';
    public const FALHA = 'Não foi possível gerar a D.I.';
    public const SEM_FORNECEDOR = 'A Purchase Order está sem fornecedor.';
    public const FORNECEDORES = 'Os itens são de fornecedores diferentes. Gere uma D.I. para cada fornecedor.';
    public const MOEDAS = 'Os itens são de Purchase Orders em moedas diferentes. Gere uma D.I. para cada moeda.';

    /** De T295_ para T075_. */
    private const DO_CABECALHO = array('D018_Id', 'T054_Id', 'Numero_DI', 'Valor_Produtos', 'Valor_Frete', 'Valor_CIF', 'Valor_THC', 'Valor_SISCOMEX',
        'Valor_Imposto_Importacao', 'Valor_IPI', 'Valor_PIS', 'Valor_COFINS', 'Valor_DI', 'Local_Desembaraco', 'Data_Desembaraco', 'Codigo_Exportador',
        'D024_Id', 'D118_Id', 'D119_Id', 'Cotacao_ME', 'Valor_Frete_Incluso', 'Valor_ICMS', 'Valor_Seguro', 'Valor_Despesa', 'Observacao_DI', 'Observacao_NF',
        'C004_Id', 'Data_Embarque', 'ETA_Data', 'ETA_Hora', 'D044_Id', 'Aliquota_ICMS', 'Aliquota_ICMS_Presumido', 'Percentual_Reducao_ICMS',
        'Percentual_Reducao_ICMS_Presumido', 'Valor_VMLD', 'Aliquota_ICMS_PIS_COFINS', 'D006_Id', 'Aliquota_ICMS_Credito_Presumido', 'Peso_Liquido',
        'Peso_Bruto', 'C007_Id', 'Ordem_Compra', 'Data_Previsao', 'Valor_AFRMM', 'Flag_MP', 'Data_Licenca_Importacao', 'Calculo_THC', 'Somar_PIS_Custo',
        'Somar_COFINS_Custo', 'Somar_Seguro_Custo', 'Somar_AFRMM_Custo', 'Somar_ICMS_Pagar_Custo', 'Somar_IPI_Custo', 'UF_Desembaraco', 'Codigo_Fabricante',
        'Flag_Transporte_DI', 'Flag_Tipo_Intermedio_DI', 'CNPJ_Importador', 'UF_Importador', 'Numero_Drawback_Importacao', 'Cotacao_CC', 'Codigo_URF_Entrada',
        'Codigo_URF_Despacho', 'Codigo_Moeda', 'Codigo_Incoterms', 'Condicao_Mercadoria', 'Enquadramento_Material_Usado', 'Operacao_Enquadramento_Material_Usado',
        'Data_Inicio_Demurrage', 'Siscoserv_RAS', 'Siscoserv_RP', 'Orgao_Desembaraco');

    /** De T296_ para T055_. */
    private const DO_ITEM = array('T060_Id', 'T054_Id', 'D037_Id', 'D005_Id', 'D009_Id', 'T053_Id', 'C004_Id', 'T225_Id', 'T270_Id', 'T066_Id', 'D006_Id',
        'Codigo_Produto', 'Codigo_Produto_Fornecedor', 'Classificacao_Fiscal', 'Prazo_Entrega', 'Valor_Custo_Unitario_Anterior', 'Valor_Custo_Unitario',
        'Valor_Custo_Unitario_Original', 'Aliquota_IPI', 'Aliquota_Imposto_Importacao', 'Aliquota_COFINS', 'Aliquota_PIS', 'Aliquota_Extra', 'Aliquota_ICMS',
        'Aliquota_ICMS_Presumido', 'Percentual_Reducao_ICMS', 'Percentual_Reducao_ICMS_Presumido', 'Aliquota_ICMS_PIS_COFINS', 'Aliquota_ICMS_Credito_Presumido',
        'Percentual_Acrescimo_Impostos', 'Peso_Kg_Liquido_Unitario', 'Peso_Lb_Liquido_Unitario', 'Peso_Kg_Liquido_Unitario_Fatura', 'Valor_Adicao', 'Adicao_Item',
        'Flag_ME', 'Flag_Frete', 'Flag_Calculo_Manual', 'Cotacao_CC', 'Item_Ac_Drawback', 'Unidade_Medida');

    /** Sem valor padrão no banco; o Calcular as preenche. */
    public const ZERADAS = array('T055_Valor_Total_Siscomex', 'T055_Valor_Siscomex', 'T055_Valor_Total_THC', 'T055_Valor_THC', 'T055_Valor_Total_Nota_Fiscal');

    /**
     * @param list<string> $itens ids da T296
     * @return array{ok: bool, geral?: string, confirmar?: string, chave?: string, mensagem?: string, abrir?: array{chave: string, titulo: string, rota: string}}
     */
    public static function executar(Contexto $contexto, array $itens, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return self::recusa(self::FALHA);
        }
        if (!$confirmado) {
            $linhas = self::conferir($contexto, $itens);
            return is_string($linhas) ? self::recusa($linhas) : array('ok' => false, 'confirmar' => self::pergunta($linhas));
        }
        if (!$banco->iniciar()) {
            return self::recusa(self::FALHA);
        }
        $linhas = self::conferir($contexto, $itens, ' FOR UPDATE');
        $di = is_string($linhas) ? null : self::gravar($contexto, $linhas);
        if ($di === null || !$banco->confirmar()) {
            $banco->desfazer();
            return self::recusa(is_string($linhas) ? $linhas : self::FALHA);
        }
        $auditoria = Auditoria::sql('I', 'T075', $di, array(), 'gerar D.I. dos itens da PO ' . implode(', ', array_column($linhas, 'T296_Id')), $contexto->usuario, $contexto->ip);
        if ($auditoria !== '') {
            $banco->executar($auditoria);
        }
        return array('ok' => true, 'chave' => (string) $linhas[0]['T296_Id'], 'mensagem' => 'D.I. ' . $di . ' gerada com ' . self::contagem($linhas) . '. Falta calcular.')
            // A ficha da D.I. pede a permissão dela.
            + ($contexto->pode(49) ? array('abrir' => array('chave' => $di, 'titulo' => 'D.I.', 'rota' => '/fx/imp/di/')) : array());
    }

    /**
     * Os itens com a quantidade que vai, ou a recusa. O saldo é o da linha travada.
     *
     * @param list<string> $itens
     * @return non-empty-list<array<string, mixed>>|string
     */
    private static function conferir(Contexto $contexto, array $itens, string $trava = ''): array|string
    {
        if ($itens === array()) {
            return self::NENHUM;
        }
        // Os cadastros em subconsulta: num JOIN, o FOR UPDATE travaria também o produto e o fornecedor.
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_gerar_di' AS fx_origem, T296_Id, T296_Codigo_Produto, T296_Quantidade_Saldo, T296_Quantidade_DI, IFNULL(T296_Flag_Finalizar_Compra, 'N') AS Encerrado,"
            . ' T295_Id, T295_Ordem_Compra, T295_Flag_Status, T295_Valor_Total, T295_Liberou_Alcada_Valor_Total, IFNULL(T295_D024_Id, 0) AS T295_D024_Id, IFNULL(T295_D044_Id, 0) AS T295_D044_Id,'
            . ' (IFNULL(T295_Valor_Frete, 0) + IFNULL(T295_Valor_Seguro, 0) + IFNULL(T295_Valor_THC, 0) + IFNULL(T295_Valor_SISCOMEX, 0) + IFNULL(T295_Valor_Despesa, 0) + IFNULL(T295_Valor_AFRMM, 0)) AS Despesas,'
            . ' (SELECT D024_Nome_Empresa FROM D024 WHERE D024_Id = T295_D024_Id) AS Fornecedor,'
            . ' (SELECT D001_Descricao_Produto FROM D009 JOIN D049 ON D049_Id = D009_D049_Id JOIN D001 ON D001_Id = D049_D001_Id WHERE D009_Id = T296_D009_Id) AS Descricao'
            . ' FROM T296 JOIN T295 ON T295_Id = T296_T295_Id WHERE T296_Id IN (' . implode(', ', array_fill(0, count($itens), '?')) . ') AND T295_C004_Id = ? ORDER BY T295_Id, T296_Id' . $trava,
            array(...$itens, $contexto->empresa)
        );
        if (!is_array($linhas) || $linhas === array() || count($linhas) !== count($itens)) {
            return self::FALHA;
        }
        foreach ($linhas as $i => $linha) {
            $recusa = Status::recusaGerar($linha);
            if ($recusa !== null) {
                return self::po($linha) . ': ' . $recusa;
            }
            $saldo = (float) $linha['T296_Quantidade_Saldo'];
            $produto = self::po($linha) . ', item ' . $linha['T296_Codigo_Produto'] . ': ';
            if ($linha['Encerrado'] === 'S' || $saldo <= 0) {
                return $produto . 'não tem saldo para gerar a D.I.';
            }
            if ((float) $linha['T296_Quantidade_DI'] > $saldo) {
                return $produto . 'a quantidade passa do saldo (' . self::numero($saldo) . ').';
            }
            $linhas[$i]['Quantidade'] = (float) $linha['T296_Quantidade_DI'] > 0 ? $linha['T296_Quantidade_DI'] : $linha['T296_Quantidade_Saldo'];
        }
        if ((int) $linhas[0]['T295_D024_Id'] <= 0) {
            return self::SEM_FORNECEDOR;
        }
        return match (true) {
            count(array_unique(array_column($linhas, 'T295_D024_Id'))) > 1 => self::FORNECEDORES,
            count(array_unique(array_column($linhas, 'T295_D044_Id'))) > 1 => self::MOEDAS,
            default => $linhas,
        };
    }

    /** @param non-empty-list<array<string, mixed>> $linhas */
    private static function pergunta(array $linhas): string
    {
        $pos = array_values(array_unique(array_map(self::po(...), $linhas)));
        $inteiros = array_filter($linhas, static fn (array $l): bool => (float) $l['T296_Quantidade_DI'] <= 0);
        return 'Gerar a D.I. de ' . $linhas[0]['Fornecedor'] . ' com ' . self::contagem($linhas) . ' (' . implode(', ', $pos) . ')?'
            . ($inteiros === array() ? '' : ' Sem quantidade informada, vai o saldo inteiro de: ' . implode(', ', array_map(static fn (array $l): string => $l['T296_Codigo_Produto'] . ' (' . self::numero((float) $l['Quantidade']) . ')', $inteiros)) . '.')
            . (count($pos) > 1 ? ' O cabeçalho da D.I. vem da ' . $pos[0] . '.' : '')
            // Como no Hardness. Em duas parciais, a mesma despesa contaria duas vezes no custo.
            . ((float) ($linhas[0]['Despesas'] ?? 0) > 0 ? ' Frete, seguro, THC, SISCOMEX, AFRMM e despesas da ' . $pos[0] . ' vão inteiros: se a D.I. for parcial, acerte na ficha antes de calcular.' : '');
    }

    /**
     * @param non-empty-list<array<string, mixed>> $linhas
     * @return string|null o id da D.I., ou null se algum passo falhou
     */
    private static function gravar(Contexto $contexto, array $linhas): ?string
    {
        $banco = $contexto->banco;
        $colunas = static fn (string $tabela, array $nomes): string => $tabela . '_' . implode(', ' . $tabela . '_', $nomes);
        $di = $banco?->executar(
            'INSERT INTO T075 (T075_Data_Emissao_DI, T075_Modelo_Calculos, T075_D118_Id_Origem, ' . $colunas('T075', self::DO_CABECALHO) . ') SELECT CURDATE(), ?, 0, ' . $colunas('T295', self::DO_CABECALHO) . ' FROM T295 WHERE T295_Id = ?',
            array($contexto->configuracao('modeloCalculosDI') === '2' ? '2' : '1', $linhas[0]['T295_Id'])
        );
        if ($banco === null || !is_string($di) || (int) $di <= 0) {
            return null;
        }
        // Um a um, com a descrição já lida: o gatilho da T055 grava na D009, que o INSERT não pode estar lendo.
        foreach ($linhas as $linha) {
            $gravou = $banco->executar(
                'INSERT INTO T055 (T055_T075_Id, T055_T296_Id, T055_D024_Id, T055_Descricao_Produto, T055_Descricao_Produto_Ingles, T055_Quantidade, T055_Valor_Total_Custo, T055_Peso_Kg_Liquido_Total, T055_Peso_Lb_Liquido_Total, '
                . implode(', ', self::ZERADAS) . ', ' . $colunas('T055', self::DO_ITEM) . ') SELECT ?, T296_Id, ?, ?, T296_Descricao_Produto, ?, T296_Valor_Custo_Unitario * ?, T296_Peso_Kg_Liquido_Unitario * ?, T296_Peso_Lb_Liquido_Unitario * ?, '
                . implode(', ', array_fill(0, count(self::ZERADAS), '0')) . ', ' . $colunas('T296', self::DO_ITEM) . ' FROM T296 WHERE T296_Id = ?',
                array($di, $linha['T295_D024_Id'], (string) $linha['Descricao'], ...array_fill(0, 4, $linha['Quantidade']), ...array($linha['T296_Id']))
            );
            if ($gravou === false) {
                return null;
            }
        }
        $itens = implode(', ', array_map('intval', array_column($linhas, 'T296_Id')));
        $pos = implode(', ', array_unique(array_map('intval', array_column($linhas, 'T295_Id'))));
        $passos = array(
            'INSERT INTO T055A (T055A_T055_Id, T055A_Largura, T055A_Altura, T055A_Comprimento) SELECT T055_Id, IFNULL(MAX(D001A_Largura), 0), IFNULL(MAX(D001A_Altura), 0), IFNULL(MAX(D001A_Comprimento), 0)'
                . ' FROM T055 LEFT JOIN D009 ON D009_Id = T055_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001A ON D001A_D001_Id = D049_D001_Id WHERE T055_T075_Id = ' . (int) $di . ' GROUP BY T055_Id',
            'UPDATE T075 SET T075_Valor_VMLE = (SELECT SUM(T055_Valor_Total_Custo) FROM T055 WHERE T055_T075_Id = T075_Id) WHERE T075_Id = ' . (int) $di,
            // O T055_Gravar_Saldo_Disponivel.sql faz esta conta com a soma inteira, e arredondaria a quebrada.
            'UPDATE T296 SET T296_Quantidade_Saldo = GREATEST(T296_Quantidade - (SELECT IFNULL(SUM(T055_Quantidade), 0) FROM T055 WHERE T055_T296_Id = T296_Id), 0), T296_Quantidade_DI = 0 WHERE T296_Id IN (' . $itens . ')',
            Status::guardarAprovado($pos),
            ...Status::refazer($pos),
            Checklist::trazer($di),
        );
        foreach ($passos as $passo) {
            if ($banco->executar($passo) === false) {
                return null;
            }
        }
        return $di;
    }

    /** @param array<string, mixed> $linha */
    private static function po(array $linha): string
    {
        return 'PO ' . ((string) ($linha['T295_Ordem_Compra'] ?? '') ?: $linha['T295_Id']);
    }

    /** @param array<mixed> $linhas */
    private static function contagem(array $linhas): string
    {
        return count($linhas) . (count($linhas) === 1 ? ' item' : ' itens');
    }

    private static function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 3, ',', '.'), '0'), ',');
    }

    /** @return array{ok: false, geral: string} */
    private static function recusa(string $texto): array
    {
        return array('ok' => false, 'geral' => $texto);
    }
}
