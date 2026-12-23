<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As listas do C.R.M.: os orçamentos da T003 (ven001/grid.php, ven001GridPrincipalOrcamentos)
 * e, na aba ao lado, os pedidos da T005 (ven002/grid.php, ven002grid01). O clique na linha
 * abre a janela livre do documento (frontend/src/desktop/livres/ven/crm.tsx).
 */
final class Grade implements Parte
{
    /** A etiqueta do status na lista: o que pede ação em amarelo, o que deu certo em verde. */
    public const TONS_DO_ORCAMENTO = array(
        'Pendente' => 'info',
        'Análise' => 'atencao',
        'Aprovado' => 'sucesso',
        'Finalizado' => 'neutro',
        'Negado' => 'perigo',
        'Vencido' => 'atencao',
        'Cancelado' => 'apagado',
    );

    /** T005_Status_Pedido: andamento em azul, parado esperando alguém em amarelo, fim em verde. */
    public const TONS_DO_PEDIDO = array(
        'Pendente' => 'info',
        'Imprimir' => 'info',
        'Separando' => 'info',
        'Conferindo' => 'info',
        'Etiquetas' => 'info',
        'Romaneio' => 'info',
        'Emitir NF' => 'info',
        'Emitir CF' => 'info',
        'Financeiro' => 'atencao',
        'Analise Com.' => 'atencao',
        'Aguardando Liberacao' => 'atencao',
        'Aguard.coleta' => 'atencao',
        'Aguard.Entrega' => 'atencao',
        'Aguardando Peças' => 'atencao',
        'Aguard. Retorno Material' => 'atencao',
        'Entrega Parcial' => 'atencao',
        'Venda Futura' => 'neutro',
        'Aprovado' => 'sucesso',
        'Coletado' => 'sucesso',
        'Pago' => 'sucesso',
        'Negado' => 'perigo',
        'Nao Liberado' => 'perigo',
        'Vencido' => 'atencao',
        'NF CANCELADA' => 'perigo',
        'Cancelado' => 'apagado',
    );

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T003')
            ->juntar('left join D024 on D024_Id=T003_D024_Id')
            ->juntar('left join D006 on D006_Id=T003_D006_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T003_C007_Id_Vendedor_Interno')
            // O supervisor é o C007 do vendedor (ven001/grid.php:77). O motivo do perdido
            // substitui a coluna Pedidos (grid_func-callback.php validaCampoPedido, linha 90).
            ->juntar('left join C007 as Supervisor on Supervisor.C007_Id=Vendedor.C007_C007_Id')
            ->juntar('left join D047 on D047_Id=T003_D047_Id')
            ->juntar('left join T003A on T003A_T003_Id=T003_Id')
            // ven001/grid.php: a grade é da empresa da tela (T003_C004_Id).
            ->onde('T003_C004_Id = ' . $contexto->empresa)
            // O vendedor de fato vê só os clientes da carteira (Carteira.php).
            ->onde(Carteira::filtro($contexto, 'T003_D024_Id') ?? '')
            // A grade do legado não fixa a ordem (ven001/grid.php:67-82). O número maior vem primeiro.
            ->ordenar('T003_Id DESC')
            ->coluna('T003_Id', 'Orçamento', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T003_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('D024_Nome_Fantasia', 'Nome fantasia', array('titulo' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('estreita' => true))
            // O colunaCasasDecimais do legado: duas casas, no formato 1.234,56.
            ->coluna("T003_Valor_Total as Total", 'Valor total', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            // Total RT é a coluna da reforma que a grade mostra; o detalhe (CBS, IBS) fica no nível 4
            // (ven001/grid.php:38-46). Não há C031 que a esconda.
            ->coluna("T003A_Valor_Total_Reforma as TotalRT", 'Total RT', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            ->coluna(self::statusDoOrcamento(), 'Status', array('estreita' => true, 'tons' => self::TONS_DO_ORCAMENTO))
            // O número de cada pedido abre o pedido na janela, sem trocar de aba.
            ->coluna(self::pedidosDoOrcamento(), 'Pedidos', array('abreAba' => 'pedidos'))
            ->coluna(self::notasDoOrcamento(), 'NF', array('estreita' => true))
            ->coluna(self::contatoDoOrcamento(), 'Contato')
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Vendedor')
            ->coluna('Supervisor.C007_Primeiro_Nome as Supervisor', 'Supervisor')
            ->filtro('T003_Id', 'Orçamento', 'numero', rapida: true)
            ->filtro('T003_D024_Id', 'Cliente', 'numero')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente', rapida: true, coluna: 'D024_Nome_Fantasia')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtroEscolha('T003_Flag_Status_Orcamento', 'Status', Documentos::STATUS_ORCAMENTO, 'Todos', 'Status')
            ->filtro('T003_Data_Emissao', 'Emissão', 'data')
            // "12 em Análise" acima da lista; o clique filtra pelo status.
            ->contarPor('T003_Flag_Status_Orcamento', self::TONS_DO_ORCAMENTO)
            ->definicao();
    }

    /** A aba Pedidos: a lista da T005, sem os agrupados (ven002/grid.php:136). */
    public static function pedidos(Contexto $contexto): Definicao
    {
        return Construtor::de('T005')
            ->juntar('left join D024 on D024_Id=T005_D024_Id')
            ->juntar('left join C007 as Vendedor on Vendedor.C007_Id=T005_C007_Id_Vendedor_Interno')
            ->onde('T005_C004_Id = ' . $contexto->empresa)
            ->onde(Carteira::filtro($contexto, 'T005_D024_Id') ?? '')
            // ven002/grid.php:136: o pedido agrupado em outro fica de fora da grade.
            ->onde('(T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)')
            ->ordenar('T005_Id DESC')
            ->coluna('T005_Id', 'Pedido', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('T005_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('D024_Nome_Fantasia', 'Nome fantasia', array('titulo' => true))
            ->coluna("T005_Valor_Total as Total", 'Valor total', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            // Total RT e Estoque saem na grade (ven002/grid.php:90 e 99). Não há C031 que os esconda.
            // O supervisor do pedido está na grade com colunaExibir N (ven002/grid.php:109) e fica de fora.
            // Subconsulta, não JOIN: base sem a UNIQUE de T005A_T005_Id repetia o pedido na lista.
            ->coluna("(SELECT T005A_Valor_Total_Reforma FROM T005A WHERE T005A_T005_Id = T005_Id ORDER BY T005A_Id LIMIT 1) as TotalRT", 'Total RT', array('tipo' => 'numero', 'colunaCasasDecimais' => 2, 'estreita' => true))
            ->coluna(self::estoqueDoPedido(), 'Estoque', array('estreita' => true))
            ->coluna(self::notasDoPedido(), 'NF', array('estreita' => true))
            // ven002/grid.php: o status do pedido é o nome gravado na própria T005.
            ->coluna('T005_Nome_Status', 'Status', array('estreita' => true, 'tons' => self::TONS_DO_PEDIDO))
            ->coluna('Vendedor.C007_Primeiro_Nome as Vendedor', 'Vendedor')
            ->filtro('T005_Id', 'Pedido', 'numero', rapida: true)
            ->filtro('T005_D024_Id', 'Cliente', 'numero')
            ->filtro('D024_Nome_Empresa, D024_Nome_Fantasia', 'Cliente', rapida: true, coluna: 'D024_Nome_Fantasia')
            ->filtro('Vendedor.C007_Primeiro_Nome', 'Vendedor')
            ->filtro('T005_Nome_Status', 'Status')
            ->filtro('T005_Data_Emissao', 'Emissão', 'data')
            ->contarPor('T005_Nome_Status', self::TONS_DO_PEDIDO)
            ->definicao();
    }

    /**
     * O campoStatus do legado (ven001/grid_func-callback.php:49-72) em SQL: o rótulo do flag e,
     * no Negado, a observação da alçada ao lado.
     */
    private static function statusDoOrcamento(): string
    {
        $vazio = self::latino('');
        $caso = 'CASE T003_Flag_Status_Orcamento';
        foreach (Documentos::STATUS_ORCAMENTO as $flag => $rotulo) {
            $valor = $flag === 'N'
                ? 'CONCAT(' . self::latino($rotulo) . ', IF(TRIM(IFNULL(T003_Liberou_Alcada_Observacao_Nao_Liberado, ' . $vazio . ')) = ' . $vazio . ', ' . $vazio . ','
                    . ' CONCAT(' . self::latino(' - ') . ', TRIM(T003_Liberou_Alcada_Observacao_Nao_Liberado))))'
                : self::latino($rotulo);
            $caso .= ' WHEN ' . self::latino($flag) . ' THEN ' . $valor;
        }
        return $caso . ' ELSE ' . $vazio . ' END as Status';
    }

    /**
     * A coluna Pedidos (ven001/grid.php:50). Perdido troca a lista pelo motivo (validaCampoPedido,
     * grid_func-callback.php:90-98). A lista fica numa subconsulta para a grade não agrupar.
     */
    private static function pedidosDoOrcamento(): string
    {
        $vazio = self::latino('');
        $traco = self::latino(' - ');
        $lista = '(SELECT GROUP_CONCAT(DISTINCT CONCAT(CONVERT(T005_Id USING latin1), ' . $traco
            . ', IFNULL(T005_Status_Pedido(T005_Flag_Status, 1), ' . $vazio . '), ' . $traco
            . ', CONVERT(T005_Valor_Total USING latin1)) SEPARATOR ' . "', '" . ')'
            . ' FROM T005 WHERE T005_T003_Id = T003_Id AND T005_Flag_Status != ' . self::latino('8') . ')';
        $perdido = 'CONCAT(IFNULL(D047_Descricao_Motivo, ' . $vazio . '), ' . $traco . ', IFNULL(T003_Observacao_Orcamento_Perdido, ' . $vazio . '))';
        return 'IF(T003_Flag_Perdido = ' . self::latino('S') . ", {$perdido}, IFNULL({$lista}, {$vazio})) as Pedidos";
    }

    /** Os números da nota, como o callback mostra (validaCampoNFOrcamentos.php:12), sem o link da DANFE. */
    private static function notasDoOrcamento(): string
    {
        $nao = self::latino('S');
        return '(SELECT GROUP_CONCAT(DISTINCT T007_Numero_Nota_Fiscal SEPARATOR ' . "', '" . ') FROM T005'
            . ' INNER JOIN T007 ON T007_T005_Id = T005_Id AND T007_Flag_Cancelada != ' . $nao . ' AND T007_Flag_Inutilizado != ' . $nao
            . ' WHERE T005_T003_Id = T003_Id AND T005_Flag_Status != ' . self::latino('8') . ') as NF';
    }

    /** Nome e telefone de um contato do cliente (ven001/grid.php:52). Um só, o de menor id. */
    private static function contatoDoOrcamento(): string
    {
        return '(SELECT CONCAT_WS(' . self::latino(' ') . ', D013_Nome_Contato, D013_Telefone_1) FROM D013'
            . ' WHERE D013_D024_Id = T003_D024_Id ORDER BY D013_Id LIMIT 1) as Contato';
    }

    /** MP quando o item aponta compra (T006_T075_Id), senão PE (ven002/grid.php:99). */
    private static function estoqueDoPedido(): string
    {
        return '(SELECT GROUP_CONCAT(DISTINCT IF(T006_T075_Id > 0, ' . self::latino('MP') . ', ' . self::latino('PE') . '))'
            . ' FROM T006 WHERE T006_T005_Id = T005_Id) as Estoque';
    }

    /** O número da nota, ou Finalizar quando veio vazio (ven002/grid.php:107 e 127). */
    private static function notasDoPedido(): string
    {
        $vazio = self::latino('');
        $nao = self::latino('S');
        return '(SELECT GROUP_CONCAT(DISTINCT IF(T007_Numero_Nota_Fiscal = ' . $vazio . ', ' . self::latino('Finalizar') . ', T007_Numero_Nota_Fiscal) SEPARATOR ' . "', '" . ')'
            . ' FROM T007 WHERE T007_T005_Id = T005_Id AND IFNULL(T007_Flag_Finalidade_NFe, ' . self::latino('1') . ') = ' . self::latino('1')
            . ' AND T007_Flag_Cancelada != ' . $nao . ' AND T007_Flag_Inutilizado != ' . $nao
            . ' AND IFNULL(T007_Protocolo_Inutilizacao, ' . $vazio . ') = ' . $vazio . ') as NF';
    }

    /**
     * Texto na colação das tabelas do Hardness. A conexão fala utf8mb4; um IF entre coluna
     * latin1 e literal utf8mb4 o MariaDB recusa.
     */
    private static function latino(string $valor): string
    {
        return "CONVERT('" . str_replace("'", "''", $valor) . "' USING latin1)";
    }
}
