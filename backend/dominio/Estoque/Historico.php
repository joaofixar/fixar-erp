<?php

namespace Fx\Dominio\Estoque;

use Fx\Framework\Banco\Conexao;

/**
 * O saldo do produto depois de uma saída: o CAD002::D001_reprocessa_historico no modo venda
 * (CAD002.php:1159, chamado com rapido = 5 e venda = true pelo gerarNFTotalizar do ven012).
 *
 * Refaz o razão do histórico (T001) a partir das últimas linhas: saldo corrido, saldo por locação
 * (T066), custo médio e os valores do mês anterior, e grava só a linha que mudou. No fim grava o
 * saldo de cada locação, o estoque líquido da locação (menos os pedidos), o estoque e as datas do
 * produto (D009) e marca o produto para o processo automático do legado refazer o custo
 * (D009A_Flag_Atualizar_Estoque = 'S'), como o legado no modo venda.
 *
 * Diferenças de propósito: a data da última venda e da última saída não é apagada quando as linhas
 * relidas não têm venda (o legado gravava vazio, que vira 0000-00-00); a correção de locação de outra
 * empresa (T066 de outro D009) fica de fora, porque a Fixar tem uma empresa só.
 */
final class Historico
{
    /** Quantas linhas do fim o legado relê no modo rápido da venda (rapido = 5, mais as 10 de folga). */
    public const RAPIDO = 5;

    public const SALDO_DIVERGENTE = 'O histórico do produto tem saldo diferente da soma das locações. Avise o suporte.';

    /**
     * @param int $rapido quantas linhas do fim reler (o cancelamento da nota usa 20, VEN003.php:17378)
     * @return string|null null quando gravou; a mensagem quando não
     */
    public static function reprocessarVenda(Conexao $banco, string $produto, int $rapido = self::RAPIDO): ?string
    {
        $d009 = $banco->consultar(
            'SELECT D009_Id, IFNULL(D009A_Id, 0) AS D009A_Id FROM D009 LEFT JOIN D009A ON D009A_D009_Id = D009_Id WHERE D009_Id = ?',
            array($produto)
        );
        if ($d009 === false || !isset($d009[0])) {
            return 'O produto não foi encontrado: D009_Id: ' . $produto;
        }
        $linhas = $banco->consultar(
            'SELECT T001_Id, T001_Quantidade, T001_Flag_Operacao, T001_Flag_Atualiza_Custo, T001_Quantidade_Saldo, T001_Valor_Custo_Unitario,'
            . ' T001_Valor_Custo_Medio_Unitario, T001_T066_Id, T001_Flag_MMF, T001_Data_Lancamento,'
            . ' IF(T001_Valor_Custo_Unitario > 0, T001_Valor_Custo_Unitario, T001_Valor_Preco_Unitario) AS Preco,'
            . ' T001_Valor_ST_Unitario, CONCAT(YEAR(T001_Data_Lancamento), MONTH(T001_Data_Lancamento)) AS Mes,'
            . ' T001_Valor_Custo_Mes_Anterior, T001_Valor_Custo_Medio_Mes_Anterior, T001_Quantidade_Saldo_Mes_Anterior,'
            . ' T001_Quantidado_Saldo_Locacao, T001_Estoque_Locacao, D004_Flag_Somar_Estoque_Fisico'
            . ' FROM T001 LEFT JOIN T066 ON T066_Id = T001_T066_Id LEFT JOIN D004 ON D004_Id = T066_D004_Id'
            . ' WHERE T001_D009_Id = ? ORDER BY T001_Data_Lancamento, T001_Id',
            array($produto)
        );
        if ($linhas === false) {
            return 'Não foi possível ler o histórico do produto.';
        }

        $saldo = 0.0;
        $custoMedio = 0.0;
        $custoStMedio = 0.0;
        $custoCompra = 0.0;
        $custoReais = 0.0;
        $mes = '0';
        $custoMesAnterior = 0.0;
        $custoMedioMesAnterior = 0.0;
        $saldoMesAnterior = 0.0;
        $soma = array();
        $naoSoma = array();
        $ultimaVenda = '';
        $ultimaSaida = '';
        $ultimoMovimento = '';
        $inicio = 0;

        $pulo = count($linhas) - ($rapido + 10);
        if ($pulo > 0) {
            // O legado posiciona na linha pulo + 10 e parte dos valores gravados nela.
            $base = $linhas[$pulo + 10];
            $inicio = $pulo + 11;
            $saldo = (float) $base['T001_Quantidade_Saldo'];
            $custoCompra = (float) $base['T001_Valor_Custo_Unitario'];
            $custoMedio = (float) $base['T001_Valor_Custo_Medio_Unitario'];
            $custoStMedio = (float) $base['T001_Valor_ST_Unitario'];
            $mes = (string) $base['Mes'];
            $custoMesAnterior = (float) $base['T001_Valor_Custo_Mes_Anterior'];
            $custoMedioMesAnterior = (float) $base['T001_Valor_Custo_Medio_Mes_Anterior'];
            $saldoMesAnterior = (float) $base['T001_Quantidade_Saldo_Mes_Anterior'];
            if ((string) $base['T001_Flag_MMF'] === 'S') {
                $ultimaVenda = (string) $base['T001_Data_Lancamento'];
            }
            if ((string) $base['T001_Flag_Operacao'] === 'S') {
                $ultimaSaida = (string) $base['T001_Data_Lancamento'];
            }
            $ultimoMovimento = (string) $base['T001_Data_Lancamento'];
            [$soma, $naoSoma] = self::locacoes((string) $base['T001_Estoque_Locacao']);
            if (number_format($saldo, 4) !== number_format(array_sum($soma), 4)) {
                return self::SALDO_DIVERGENTE . ' (histórico ' . $base['T001_Id'] . ')';
            }
        }

        for ($i = $inicio, $total = count($linhas); $i < $total; $i++) {
            $t = $linhas[$i];
            if ((string) $t['Mes'] !== $mes) {
                $mes = (string) $t['Mes'];
                $custoMesAnterior = $custoReais;
                $custoMedioMesAnterior = $custoMedio;
                $saldoMesAnterior = $saldo;
            }
            $ultimoMovimento = (string) $t['T001_Data_Lancamento'];
            $locacao = (string) ($t['T001_T066_Id'] ?? '');
            $somaFisico = in_array((string) ($t['D004_Flag_Somar_Estoque_Fisico'] ?? ''), array('S', ''), true);
            if ($locacao !== '' && $locacao !== '0') {
                if ($somaFisico) {
                    $soma[(int) $locacao] ??= 0;
                } else {
                    $naoSoma[(int) $locacao] ??= 0;
                }
            }
            $operacao = (string) $t['T001_Flag_Operacao'];
            $quantidade = (float) $t['T001_Quantidade'];
            if ($operacao !== 'C') {
                if ((string) $t['T001_Flag_Atualiza_Custo'] === 'S' && $operacao !== 'S') {
                    $preco = (float) $t['Preco'];
                    $custoMedio = ($saldo + $quantidade > 0 && $saldo > 0 && $custoMedio > 0 && $operacao !== 'B')
                        ? (($saldo * $custoMedio) + ($preco * $quantidade)) / ($saldo + $quantidade)
                        : $preco;
                    $st = (float) $t['T001_Valor_ST_Unitario'];
                    $custoStMedio = ($saldo + $quantidade > 0 && $saldo > 0 && $custoStMedio > 0 && $operacao !== 'B')
                        ? (($saldo * $custoStMedio) + ($st * $quantidade)) / ($saldo + $quantidade)
                        : $st;
                    $custoCompra = (float) $t['T001_Valor_Custo_Unitario'];
                }
                if ($locacao !== '' && $locacao !== '0') {
                    $chave = (int) $locacao;
                    $atual = (float) ($somaFisico ? $soma[$chave] : $naoSoma[$chave]);
                    $novo = match ($operacao) {
                        'S' => $atual - $quantidade,
                        'E' => $atual + $quantidade,
                        'B' => $quantidade,
                        default => $atual,
                    };
                    if ($somaFisico) {
                        $soma[$chave] = $novo;
                    } else {
                        $naoSoma[$chave] = $novo;
                    }
                }
                if ($operacao === 'S') {
                    if ((string) $t['T001_Flag_MMF'] === 'S') {
                        $ultimaVenda = (string) $t['T001_Data_Lancamento'];
                    }
                    $ultimaSaida = (string) $t['T001_Data_Lancamento'];
                }
                $saldo = (float) array_sum($soma);
            }
            $saldoLocacao = 0.0;
            if ($locacao !== '' && $locacao !== '0') {
                $saldoLocacao = (float) ($somaFisico ? $soma[(int) $locacao] : $naoSoma[(int) $locacao]);
            }
            $estoqueLocacao = serialize($soma) . '|' . serialize($naoSoma);
            $custoReais = $custoCompra;
            $f = static fn (mixed $v): string => number_format((float) $v, 2);
            $mudou = $f($saldo) !== $f($t['T001_Quantidade_Saldo'])
                || $f($saldoLocacao) !== $f($t['T001_Quantidado_Saldo_Locacao'])
                || $f($custoMedio) !== $f($t['T001_Valor_Custo_Medio_Unitario'])
                || $f($t['T001_Valor_Custo_Unitario']) !== $f($custoReais)
                || ((float) $t['T001_Valor_Custo_Unitario'] <= 0 && $custoReais > 0)
                || $f($saldoMesAnterior) !== $f($t['T001_Quantidade_Saldo_Mes_Anterior'])
                || $f($custoMesAnterior) !== $f($t['T001_Valor_Custo_Mes_Anterior'])
                || $f($custoMedioMesAnterior) !== $f($t['T001_Valor_Custo_Medio_Mes_Anterior'])
                || $estoqueLocacao !== (string) $t['T001_Estoque_Locacao'];
            if ($mudou) {
                $ok = $banco->executar(
                    'UPDATE T001 LEFT JOIN D006 ON D006_Id = T001_D006_Id SET T001_Quantidade_Saldo = ?, T001_Quantidado_Saldo_Locacao = ?,'
                    . " T001_Valor_Custo_Unitario = IF(IFNULL(D006_Flag_Venda_Compra_Outros, '') != 'C', ?, T001_Valor_Custo_Unitario),"
                    . ' T001_Valor_Custo_Medio_Unitario = ?, T001_Valor_Custo_Mes_Anterior = ?, T001_Valor_Custo_Medio_Mes_Anterior = ?,'
                    . ' T001_Quantidade_Saldo_Mes_Anterior = ?, T001_Estoque_Locacao = ? WHERE T001_Id = ?',
                    array(self::n($saldo), self::n($saldoLocacao), self::n($custoReais), self::n($custoMedio), self::n($custoMesAnterior),
                        self::n($custoMedioMesAnterior), self::n($saldoMesAnterior), $estoqueLocacao, (string) $t['T001_Id'])
                );
                if ($ok === false) {
                    return 'Não foi possível gravar o histórico do produto.';
                }
            }
        }

        // Como o legado: primeiro as que somam no físico, depois as que não somam.
        foreach (array($soma, $naoSoma) as $grupo) {
            foreach ($grupo as $locacao => $quantidade) {
                if ($banco->executar('UPDATE T066 SET T066_Quantidade_Estoque = ? WHERE T066_Id = ? AND T066_D009_Id = ?',
                    array(self::n((float) $quantidade), (string) $locacao, $produto)) === false) {
                    return 'Não foi possível gravar o estoque da locação.';
                }
            }
        }
        $passos = array(
            array('UPDATE T066 SET T066_Quantidade_Estoque_Liquido = (T066_Quantidade_Estoque - D009_Quantidade_Pedido_Por_Locacao(T066_D009_Id, T066_Id))'
                . ' WHERE T066_D009_Id = ?', array($produto)),
            array("UPDATE D009 SET D009_Quantidade_Estoque = ?, D009_Data_Ultima_Venda = IFNULL(NULLIF(?, ''), D009_Data_Ultima_Venda),"
                . " D009_Data_Ultima_Saida = IFNULL(NULLIF(?, ''), D009_Data_Ultima_Saida),"
                . " D009_Data_Ultimo_Movimento = IFNULL(NULLIF(?, ''), D009_Data_Ultimo_Movimento) WHERE D009_Id = ?",
                array(self::n($saldo), $ultimaVenda, $ultimaSaida, $ultimoMovimento, $produto)),
            (int) $d009[0]['D009A_Id'] > 0
                ? array("UPDATE D009A SET D009A_Flag_Atualizar_Estoque = 'S' WHERE D009A_D009_Id = ?", array($produto))
                : array("INSERT INTO D009A (D009A_D009_Id, D009A_Flag_Atualizar_Estoque) VALUES (?, 'S')", array($produto)),
        );
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                return 'Não foi possível gravar o estoque do produto.';
            }
        }
        return null;
    }

    /**
     * O T001_Estoque_Locacao: dois arrays PHP serializados (locações que somam no físico | que não somam).
     *
     * @return array{0: array<int, float>, 1: array<int, float>}
     */
    private static function locacoes(string $gravado): array
    {
        $partes = explode('|', $gravado, 2);
        $ler = static function (string $parte): array {
            $valor = @unserialize($parte, array('allowed_classes' => false));
            return is_array($valor) ? $valor : array();
        };
        return array($ler($partes[0]), $ler($partes[1] ?? ''));
    }

    private static function n(float $valor): string
    {
        return number_format($valor, 6, '.', '');
    }
}
