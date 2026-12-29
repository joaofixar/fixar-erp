<?php

namespace Fx\Dominio\Estoque;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;

/**
 * O recálculo completo do produto (CAD002::D001_reprocessa_historico sem o modo venda, CAD002.php:1159): o saldo e o
 * custo do Historico e, depois deles, OC, OP, médio prazo, a locação e a reserva dos pedidos em aberto, os similares e
 * as estatísticas de compra. Compras de estoque chama na hora; a rotina agendada deve chamar este mesmo método.
 *
 * shortcut: o preço de loja, o preço dos orçamentos e pedidos em aberto (CAD002.php:1669 e 1760-1890) e os lotes de ST
 * da compra (T289 e T290) ficam para o processo automático, e por isso a marca D009A_Flag_Atualizar_Estoque segue em
 * 'S', como na nota recebida. Portar junto com a rotina agendada. A máscara de similares
 * (mascaraCodigoProdutoSimilares) está vazia na Fixar e fica de fora.
 *
 * Não abre transação: quem chama decide.
 */
final class Recalculo
{
    /** Quantas linhas do fim do histórico Compras de estoque relê (est009/grid_func-ajax.php:495). */
    public const LINHAS = 50;

    private const LEITURA = 'Não foi possível ler os dados do produto.';
    private const GRAVACAO = 'Não foi possível gravar o recálculo do produto.';

    /** @return string|null null quando gravou; a mensagem quando não */
    public static function produto(Conexao $banco, Contexto $contexto, string $produto): ?string
    {
        $fim = Historico::razao($banco, $produto, self::LINHAS);
        if (is_string($fim) && str_starts_with($fim, Historico::SALDO_DIVERGENTE)) {
            // A janela não fecha com as locações: relê o histórico inteiro, como a nota recebida.
            $fim = Historico::razao($banco, $produto, PHP_INT_MAX);
        }
        if (is_string($fim)) {
            return $fim;
        }
        return Historico::atualizarCusto($banco, $contexto, $produto)
            ?? self::cadastro($banco, $contexto, $produto, $fim)
            ?? self::pedidos($banco, $contexto, $produto)
            ?? self::estatisticas($banco, $contexto, $produto);
    }

    /**
     * Trava os pedidos em aberto e depois o produto, a ordem da geração da nota: quem fatura e quem recalcula esperam um
     * pelo outro. A lista dos pedidos se lê antes da transação, senão o recálculo leria o que havia antes da espera.
     *
     * @param list<string> $pedidos
     */
    public static function travar(Conexao $banco, string $produto, array $pedidos): bool
    {
        return ($pedidos === array() || $banco->consultar('SELECT T005_Id FROM T005 WHERE T005_Id IN (' . implode(', ', array_fill(0, count($pedidos), '?')) . ') ORDER BY T005_Id FOR UPDATE', $pedidos) !== false)
            && $banco->consultar('SELECT D009_Id FROM D009 WHERE D009_Id = ? FOR UPDATE', array($produto)) !== false;
    }

    /** @return list<string>|false */
    public static function pedidosEmAberto(Conexao $banco, string $produto): array|false
    {
        $linhas = $banco->consultar("SELECT DISTINCT 'fx_recalculo_pedidos' AS fx_origem, T005_Id FROM T006 JOIN T005 ON T005_Id = T006_T005_Id WHERE T006_D009_Id = ? AND " . self::emAberto(), array($produto));
        return $linhas === false ? false : array_map('strval', array_column($linhas, 'T005_Id'));
    }

    /** O item de pedido que ainda espera estoque (CAD002.php:5113-5123, 5231-5239). */
    private static function emAberto(string $mais = ''): string
    {
        return 'IFNULL(T006_T075_Id, 0) <= 0 AND (T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)'
            . " AND ((T006_Flag_Status != '3' AND T005_Flag_Status NOT IN ('4', '5', '7', '8', '11', '26')" . $mais . ") OR T005_Flag_Status = '')";
    }

    /** @param array{st: float, stMedio: float, compra: string|null} $fim */
    private static function cadastro(Conexao $banco, Contexto $contexto, string $produto, array $fim): ?string
    {
        $prazo = date('Y-m-d', (int) strtotime('+' . (int) $contexto->configuracao('diasMedioPrazo') . ' day'));
        // CAD002.php:1678-1698: a OC de médio prazo menos o que os pedidos já tomaram dela.
        $medioPrazo = "(SELECT IFNULL(SUM(T055_Quantidade), 0) FROM T055 JOIN T075 ON T075_Id = T055_T075_Id WHERE T055_D009_Id = ?"
            . " AND IFNULL(T075_Data_Estoque, '0000-00-00') = '0000-00-00' AND T075_Data_Previsao <= ? AND T075_Data_Previsao > 0 AND T075_Flag_MP = 1)"
            . ' - (SELECT IFNULL(SUM(T006_Quantidade), 0) FROM T006 JOIN T005 ON T005_Id = T006_T005_Id WHERE T006_D009_Id = ?'
            . " AND T005_Flag_Status NOT IN ('5', '7', '8', '11') AND (T005_T005_Id_Agrupado <= 0 OR T005_T005_Id_Agrupado IS NULL)"
            . ' AND T006_T075_Id IN (SELECT T075_Id FROM T075 JOIN T055 ON T055_T075_Id = T075_Id WHERE T055_D009_Id = ? AND T075_Data_Previsao <= ? AND T075_Flag_MP = 1))';
        return self::gravar($banco, array(
            array('UPDATE D009 SET D009_T001_Id = IF(D009_Valor_Custo_Compra > 0, ' . ($fim['compra'] === null ? 'D009_T001_Id' : '?') . ', 0),'
                . ' D009_Valor_Custo_ST_Medio_Unitario = ?, D009_Valor_Custo_ST_Unitario = ?, D009_Quantidade_OC = D009_Quantidade_OC_3(D009_Id, 0),'
                . ' D009_Quantidade_OP = D009_Quantidade_OP(D009_Id), D009_Quantidade_OE = D009_Saldo_OE(D009_Id, 0),'
                . ' D009_Quantidade_Estoque_Tabela = D009_Quantidade_Estoque_Tabela(D009_Id), D009_Quantidade_Estoque_Medio_Prazo = ' . $medioPrazo . ','
                . ' D009_Data_Reprocessa_Historico = NOW() WHERE D009_Id = ?',
                array(...($fim['compra'] === null ? array() : array($fim['compra'])), self::n($fim['stMedio']), self::n($fim['st']),
                    $produto, $prazo, $produto, $produto, $prazo, $produto)),
            // CAD002.php:1731: qualquer UPDATE faz o gatilho refazer o estoque de todas as empresas do produto.
            array('UPDATE D009 JOIN D009 AS este ON este.D009_D049_Id = D009.D009_D049_Id SET D009.D009_Quantidade_Estoque_Fora = 0 WHERE este.D009_Id = ?', array($produto)),
        ));
    }

    /** A locação e a reserva de cada item em aberto, a fila da OC e da OP e o estoque dos similares. */
    private static function pedidos(Conexao $banco, Contexto $contexto, string $produto): ?string
    {
        $erro = self::locacoes($banco, $produto);
        if ($erro !== null) {
            return $erro;
        }
        // CAD002.php:1721.
        $d009 = $banco->consultar(
            "SELECT 'fx_recalculo_saldo' AS fx_origem, D009_Quantidade_Estoque - D009_Saldo_OE(D009_Id, 0) - D009_Quantidade_Estoque_Loja AS Saldo,"
            . ' D049_D001_Id, D009_Quantidade_OC_3(D009_Id, 0) AS OC, D009_Quantidade_OP(D009_Id) AS OP'
            . ' FROM D009 LEFT JOIN D049 ON D049_Id = D009_D049_Id WHERE D009_Id = ?',
            array($produto)
        );
        if ($d009 === false || !isset($d009[0])) {
            return self::LEITURA;
        }
        if (!Reserva::reprocessar($banco, $produto, (float) $d009[0]['Saldo'])) {
            return 'Não foi possível refazer a reserva dos pedidos do produto.';
        }
        return self::fila($banco, $produto, 'T006_Quantidade_OC', (float) $d009[0]['OC'])
            ?? self::fila($banco, $produto, 'T006_Quantidade_OP', (float) $d009[0]['OP'])
            ?? self::similares($banco, $contexto, (string) $d009[0]['D049_D001_Id']);
    }

    /**
     * A locação de onde cada item em aberto vai sair (CAD002::processaEstoqueLiquidoPorLocacao, 4976): a de mais estoque
     * fora da LOJA, trocada pela que tem o líquido igual ao do item e pela escolhida no orçamento.
     */
    private static function locacoes(Conexao $banco, string $produto): ?string
    {
        $itens = $banco->consultar(
            "SELECT 'fx_recalculo_locacao' AS fx_origem, T006_Id, T006_Quantidade, T006_T066_Id, T004A_T066_Id FROM T006 LEFT JOIN T005 ON T005_Id = T006_T005_Id"
            . ' LEFT JOIN T004A ON T004A_T004_Id = T006_T004_Id LEFT JOIN T005A ON T005A_T005_Id = T005_Id'
            . ' WHERE T006_D009_Id = ? AND ' . self::emAberto() . ' AND IFNULL(T005A_Flag_Tipo, 1) != 3'
            . ' ORDER BY T006_Prioridade DESC, T006_Id',
            array($produto)
        );
        if ($itens === false) {
            return self::LEITURA;
        }
        foreach ($itens as $item) {
            // De novo a cada item: o líquido muda com a locação que o anterior ganhou.
            $locacoes = $banco->consultar(
                "SELECT T066_Id, IFNULL(D004_Local, '') AS D004_Local, T066_Quantidade_Estoque - D009_Quantidade_Pedido_Por_Locacao(T066_D009_Id, T066_Id) AS Liquido"
                . ' FROM T066 LEFT JOIN D004 ON D004_Id = T066_D004_Id WHERE T066_D009_Id = ? ORDER BY T066_Quantidade_Estoque DESC, T066_Id',
                array($produto)
            );
            if ($locacoes === false) {
                return self::LEITURA;
            }
            $escolhida = $loja = '0';
            foreach ($locacoes as $l) {
                if ($l['D004_Local'] === 'LOJA') {
                    $loja = (string) $l['T066_Id'];
                } elseif ($escolhida === '0' || (float) $l['Liquido'] === (float) $item['T006_Quantidade'] || (string) $l['T066_Id'] === (string) $item['T004A_T066_Id']) {
                    $escolhida = (string) $l['T066_Id'];
                }
            }
            $escolhida = $escolhida === '0' ? $loja : $escolhida;
            if ($escolhida !== (string) $item['T006_T066_Id']
                && $banco->executar('UPDATE T006 SET T006_T066_Id = ? WHERE T006_Id = ?', array($escolhida, (string) $item['T006_Id'])) === false) {
                return self::GRAVACAO;
            }
        }
        return self::gravar($banco, array(
            array('UPDATE T066 SET T066_Quantidade_Estoque_Liquido = (T066_Quantidade_Estoque - D009_Quantidade_Pedido_Por_Locacao(T066_D009_Id, T066_Id)) WHERE T066_D009_Id = ?',
                array($produto)),
        ));
    }

    /**
     * Quanto da OC (CAD002::reprocessaOCPedidos, 5087) ou da OP (reprocessaOPPedidos, 5204) chega a cada item sem
     * estoque, do mais prioritário para o menos; os divididos de um item vêm antes dele. Só a OC deixa de fora o
     * pedido do tipo 2 e totaliza de novo o pedido que mudou.
     */
    private static function fila(Conexao $banco, string $produto, string $coluna, float $total): ?string
    {
        $oc = $coluna === 'T006_Quantidade_OC';
        $ler = static fn (string $onde, string $valor): array|false => $banco->consultar(
            "SELECT 'fx_recalculo_fila' AS fx_origem, T006_Id, T006_T005_Id, T006_Quantidade, T006_Quantidade_Estoque, " . $coluna . ' AS Gravado'
            . ' FROM T006 LEFT JOIN T005 ON T005_Id = T006_T005_Id LEFT JOIN D006 ON D006_Id = T006_D006_Id LEFT JOIN T005A ON T005A_T005_Id = T005_Id'
            . ' WHERE ' . $onde . ' AND T006_Quantidade > T006_Quantidade_Estoque AND ' . self::emAberto(" AND D006_Flag_Estoque != 'N'")
            . ($oc ? " AND IFNULL(T005A_Flag_Tipo, 1) != '2'" : '') . ' ORDER BY T006_Prioridade DESC, T006_Id',
            array($valor)
        );
        $itens = $ler('T006_D009_Id = ? AND IFNULL(T006_T006_Id_Dividir, 0) <= 0' . ($oc ? " AND D006_Flag_Estoque = 'D'" : ''), $produto);
        if ($itens === false) {
            return self::LEITURA;
        }
        $pedidos = array();
        foreach ($itens as $item) {
            $divididos = $ler('T006_T006_Id_Dividir = ?', (string) $item['T006_Id']);
            if ($divididos === false) {
                return self::LEITURA;
            }
            foreach (array(...$divididos, $item) as $i) {
                if ($i['Gravado'] === null || abs((float) $i['Gravado'] - $total) >= 0.000005) {
                    if ($banco->executar('UPDATE T006 SET ' . $coluna . ' = ? WHERE T006_Id = ?', array(self::n($total), (string) $i['T006_Id'])) === false) {
                        return self::GRAVACAO;
                    }
                    $pedidos[(string) $item['T006_T005_Id']] = true;
                }
                $total = max(0.0, $total - ((float) $i['T006_Quantidade'] - max(0.0, (float) $i['T006_Quantidade_Estoque'])));
            }
        }
        foreach ($oc ? array_keys($pedidos) : array() as $pedido) {
            if ($banco->executar('CALL T005_Gravar_Totalizacao_4(?)', array((string) $pedido)) === false) {
                return self::GRAVACAO;
            }
        }
        return null;
    }

    /** O estoque dos outros: o mesmo código em outras marcas e os similares da D156 (CAD002::reprocessaEstoqueSimilares, 6455). */
    private static function similares(Conexao $banco, Contexto $contexto, string $codigo): ?string
    {
        $grupo = $banco->consultar(
            "SELECT 'fx_recalculo_similares' AS fx_origem, D009_Id, D009_Quantidade_Estoque FROM D009 JOIN D049 ON D049_Id = D009_D049_Id"
            . ' WHERE D009_C004_Id = ? AND (D049_D001_Id = ? OR D049_D001_Id IN (SELECT D156_D001_Id_2 FROM D156 WHERE D156_D001_Id_1 = ?)'
            . ' OR D049_D001_Id IN (SELECT D156_D001_Id_1 FROM D156 WHERE D156_D001_Id_2 = ?)) ORDER BY D009_Id',
            array((string) $contexto->empresa, $codigo, $codigo, $codigo)
        );
        if ($grupo === false) {
            return self::LEITURA;
        }
        $total = array_sum(array_map('floatval', array_column($grupo, 'D009_Quantidade_Estoque')));
        return self::gravar($banco, array_map(static function (array $d) use ($total): array {
            $outros = self::n($total - (float) $d['D009_Quantidade_Estoque']);
            return array('UPDATE D009 SET D009_Quantidade_Estoque_Similar = ? WHERE D009_Id = ? AND D009_Quantidade_Estoque_Similar != ?', array($outros, (string) $d['D009_Id'], $outros));
        }, $grupo));
    }

    /** CAD002::atualizarEstatisticasCompra (CAD002.php:7564). */
    private static function estatisticas(Conexao $banco, Contexto $contexto, string $produto): ?string
    {
        $d009 = $banco->consultar(
            "SELECT 'fx_estatistica_produto' AS fx_origem, D009_Quantidade_Estoque, D009_Quantidade_Estoque_Liquido, D009_Meses_MMF, D009_Meses_Compra,"
            . ' D009_Meses_Reposicao, D009_Quantidade_OC, D009_Quantidade_Minima_Estoque, D049_Quantidade_Minima_Compra, D049_Quantidade_Embalagem_Compra'
            . ' FROM D009 LEFT JOIN D049 ON D049_Id = D009_D049_Id WHERE D009_Id = ?',
            array($produto)
        );
        if ($d009 === false || !isset($d009[0])) {
            return self::LEITURA;
        }
        $d = array_map('floatval', $d009[0]);
        $meses = (int) $d['D009_Meses_MMF'];
        // Sem meses de MMF o legado usa uma data que nenhum lançamento alcança.
        $desde = $meses > 0 ? date('Y-m-d', (int) strtotime('-' . $meses . ' months')) : '9999-12-31';
        $consumo = $banco->consultar(
            "SELECT 'fx_estatistica_consumo' AS fx_origem, IFNULL(SUM(T001_Data_Lancamento > ?), 0) AS Frequencia, IFNULL(SUM(T001_Quantidade), 0) AS Consumo,"
            . ' COUNT(DISTINCT T001_D024_Id_Cliente) AS Clientes, COUNT(DISTINCT MONTH(T001_Data_Lancamento)) AS Meses FROM T001'
            . " WHERE T001_D009_Id = ? AND T001_Data_Lancamento >= ? AND T001_Flag_MMF = 'S' AND T001_Flag_Operacao != 'C'",
            array($desde, $produto, $desde)
        );
        $orcado = $banco->consultar(
            "SELECT 'fx_estatistica_orcado' AS fx_origem, IFNULL(SUM(T004_Quantidade), 0) AS Quantidade FROM T004 JOIN T003 ON T003_Id = T004_T003_Id JOIN D006 ON D006_Id = T004_D006_Id"
            . " WHERE T004_D009_Id = ? AND T003_Data_Emissao >= ? AND T003_Flag_Status_Orcamento != 'C' AND D006_Flag_MMF = 'S'",
            array($produto, $desde)
        );
        $compra = $banco->consultar(
            "SELECT 'fx_estatistica_compra' AS fx_origem, MAX(T001_Data_Lancamento) AS Data FROM T001 WHERE T001_D009_Id = ? AND T001_Flag_Operacao = 'E'",
            array($produto)
        );
        if ($consumo === false || $orcado === false || $compra === false) {
            return self::LEITURA;
        }
        $vendido = (float) ($consumo[0]['Consumo'] ?? 0);
        $media = $meses > 0 ? $vendido / $meses : 0.0;

        // CAD002.php:7654-7663 e 7833.
        $minimo = $contexto->configuracao('calculaEstoqueMinimoMaximoProduto') === 'N' ? $d['D009_Quantidade_Minima_Estoque']
            : $media * ($d['D009_Meses_Compra'] + max(0.0, $d['D009_Meses_Reposicao']));
        $minimo = max($minimo, $d['D049_Quantidade_Minima_Compra']);
        // CAD002.php:7850: o que falta para o mínimo, em embalagens fechadas.
        $comprar = $minimo - $d['D009_Quantidade_Estoque_Liquido'] - $d['D009_Quantidade_OC'];
        $embalagem = $d['D049_Quantidade_Embalagem_Compra'];
        if ($embalagem > 0 && $comprar > 0) {
            $comprar = $embalagem * ceil(round($comprar / $embalagem, 8));
        }
        $estoque = $contexto->configuracao('estoqueSugestaoCompra') === 'L' ? $d['D009_Quantidade_Estoque_Liquido'] : $d['D009_Quantidade_Estoque'];

        $antes = $depois = 0.0;
        $ultima = (string) ($compra[0]['Data'] ?? '');
        if ($meses > 0 && (int) strtotime($ultima) > 0) {
            $passou = (new \DateTime($ultima))->diff(new \DateTime('today'));
            $mesesDepois = min($meses, $passou->y * 12 + $passou->m);
            $periodo = static fn (string $de, string $ate): array|false => $banco->consultar(
                "SELECT 'fx_estatistica_periodo' AS fx_origem, IFNULL(SUM(T001_Quantidade), 0) AS Quantidade FROM T001 WHERE T001_D009_Id = ? AND T001_Flag_MMF = 'S'"
                . " AND T001_Data_Lancamento >= ? AND T001_Data_Lancamento <= ? AND T001_Flag_Operacao != 'C'",
                array($produto, $de, $ate)
            );
            $vendidoAntes = $periodo(date('Y-m-d', (int) strtotime('-' . $meses . ' month', (int) strtotime($ultima))), $ultima);
            $vendidoDepois = $periodo($ultima, date('Y-m-d', (int) strtotime('+' . $mesesDepois . ' month', (int) strtotime($ultima))));
            if ($vendidoAntes === false || $vendidoDepois === false) {
                return self::LEITURA;
            }
            $antes = (float) ($vendidoAntes[0]['Quantidade'] ?? 0) / $meses;
            $depois = $mesesDepois > 0 ? (float) ($vendidoDepois[0]['Quantidade'] ?? 0) / $mesesDepois : 0.0;
        }

        // O máximo sai sempre zero, como no Hardness: ele calcula o dobro do mínimo e não usa (CAD002.php:7597, 7669 e 7768).
        $calcula = $contexto->configuracao('calculaEstoqueMinimoMaximoProduto') === 'S';
        return self::gravar($banco, array(
            array('UPDATE D009 SET ' . ($calcula ? 'D009_Quantidade_Minima_Estoque = ?, D009_Quantidade_Maxima_Estoque = 0, ' : '')
                . 'D009_Frequencia_Venda = ?, D009_Quantidade_Comprar_Calculada = ?, D009_Quantidade_Consumo = ?, D009_Clientes_Consumo = ?, D009_Frequencia_Venda_Meses = ? WHERE D009_Id = ?',
                array(...($calcula ? array(self::n($minimo)) : array()), (string) (int) ($consumo[0]['Frequencia'] ?? 0), self::n($comprar), self::n($vendido),
                    (string) (int) ($consumo[0]['Clientes'] ?? 0), (string) (int) ($consumo[0]['Meses'] ?? 0), $produto)),
            array('UPDATE D009A SET D009A_Quantidade_Orcada = ?, D009A_Quantidade_Meses_Estoque = ?, D009A_Media_Venda_Antes_Ultima_Compra = ?,'
                . ' D009A_Media_Venda_Apos_Ultima_Compra = ? WHERE D009A_D009_Id = ?',
                array(self::n((float) ($orcado[0]['Quantidade'] ?? 0)), self::n($media > 0 ? $estoque / $media : 0.0), self::n($antes), self::n($depois), $produto)),
        ));
    }

    /** @param list<array{0: string, 1: list<string>}> $passos */
    private static function gravar(Conexao $banco, array $passos): ?string
    {
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                return self::GRAVACAO;
            }
        }
        return null;
    }

    private static function n(float $valor): string
    {
        return number_format($valor, 6, '.', '');
    }
}
