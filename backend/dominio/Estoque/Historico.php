<?php

namespace Fx\Dominio\Estoque;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;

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
 * A nota recebida chama o mesmo método sem venda (EST004.php:4383 e form_func-ajax.php:464): depois
 * do saldo, atualizarCustoProduto (CAD002.php:1637 e 7207) grava o custo do cadastro.
 *
 * O Recalculo (Compras de estoque) usa o mesmo razão e o mesmo custo e refaz o resto do cadastro.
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
        $fim = self::razao($banco, $produto, $rapido);
        return is_string($fim) ? $fim : null;
    }

    /**
     * Refaz e grava o razão. Devolve o ST da última compra, o médio e o histórico dela ('compra': null quando a compra
     * é anterior às linhas relidas), que só o Recalculo grava no cadastro.
     *
     * @return array{st: float, stMedio: float, compra: string|null}|string a mensagem quando não gravou
     */
    public static function razao(Conexao $banco, string $produto, int $rapido): array|string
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
        $custoSt = 0.0;
        $compra = '0';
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
            $custoStMedio = $custoSt = (float) $base['T001_Valor_ST_Unitario'];
            $compra = null;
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
                    $custoSt = $st;
                    $compra = (string) $t['T001_Id'];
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
        return array('st' => $custoSt, 'stMedio' => $custoStMedio, 'compra' => $compra);
    }

    /**
     * O reprocesso da entrada: o saldo do modo venda e, em seguida, o custo do cadastro
     * (CAD002.php:1591-1638). Preço de loja, estatística de compra e pedidos continuam no
     * processo automático (D009A_Flag_Atualizar_Estoque).
     *
     * @return string|null null quando gravou; a mensagem quando não
     */
    public static function reprocessarEntrada(Conexao $banco, Contexto $contexto, string $produto, int $rapido = self::RAPIDO): ?string
    {
        $erro = self::reprocessarVenda($banco, $produto, $rapido);
        return $erro ?? self::atualizarCusto($banco, $contexto, $produto);
    }

    /**
     * CAD002::atualizarCustoProduto (CAD002.php:7207-7554), com o custo médio e o da última compra
     * lidos da última linha do razão que atualiza custo.
     *
     * @return string|null
     */
    public static function atualizarCusto(Conexao $banco, Contexto $contexto, string $produto): ?string
    {
        $d009 = $banco->consultar(
            'SELECT D009_Id, D009_Data_Atualizacao_Preco_Tabela, D009_Valor_Preco_Tabela, D009_Valor_Custo_Medio_Unitario,'
            . ' D009_Valor_Custo_Ultima_Compra, D009_Quantidade_Estoque, D009_Quantidade_Estoque_Liquido, D009_Data_Ultima_Entrada,'
            . ' D009_ICF_1, D009_C004_Id, D009_D069_Id, D049_Flag_Tipo, D049_Percentual_Acrescimo_Custo, D049_Id, D001_Id,'
            . ' D001_Codigo_Produto, D001_Descricao_Produto, D009A_Valor_Custo_Liquido_Ultima_Compra'
            . ' FROM D009 LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN D009A ON D009A_D009_Id = D009_Id WHERE D009_Id = ?',
            array($produto)
        );
        if ($d009 === false || !isset($d009[0])) {
            return 'O produto não foi encontrado: D009_Id: ' . $produto;
        }
        $cadastro = $d009[0];
        $ultima = $banco->consultar(
            'SELECT T001_Valor_Custo_Medio_Unitario, T001_Valor_Custo_Unitario, T001_Data_Lancamento, T001A_Valor_Custo_Unitario_Liquido'
            . ' FROM T001 LEFT JOIN T001A ON T001A_T001_Id = T001_Id WHERE T001_D009_Id = ?'
            . " AND T001_Flag_Atualiza_Custo = 'S' AND T001_Flag_Operacao NOT IN ('S', 'C')"
            . ' ORDER BY T001_Data_Lancamento DESC, T001_Id DESC LIMIT 1',
            array($produto)
        );
        if ($ultima === false) {
            return 'Não foi possível ler o custo do histórico do produto.';
        }
        $custoMedio = (float) ($ultima[0]['T001_Valor_Custo_Medio_Unitario'] ?? $cadastro['D009_Valor_Custo_Medio_Unitario'] ?? 0);
        $custoCompra = (float) ($ultima[0]['T001_Valor_Custo_Unitario'] ?? $cadastro['D009_Valor_Custo_Ultima_Compra'] ?? 0);
        $dataEntrada = (string) ($ultima[0]['T001_Data_Lancamento'] ?? $cadastro['D009_Data_Ultima_Entrada'] ?? '');
        $custoLiquido = (float) ($ultima[0]['T001A_Valor_Custo_Unitario_Liquido'] ?? $cadastro['D009A_Valor_Custo_Liquido_Ultima_Compra'] ?? 0);
        $saldo = (float) ($cadastro['D009_Quantidade_Estoque'] ?? 0);
        if (self::c031($contexto, 'estoqueUtilizadoFormarCusto', 'F') === 'L') {
            $saldo = (float) ($cadastro['D009_Quantidade_Estoque_Liquido'] ?? 0);
        }
        $tabelaFornecedor = self::c031($contexto, 'inserirTabelaFornecedorPadrao', '');
        if ($tabelaFornecedor !== '' && ctype_digit($tabelaFornecedor)) {
            $falha = self::tabelaFornecedorPadrao($banco, $cadastro, $tabelaFornecedor);
            if ($falha !== null) {
                return $falha;
            }
        }
        $d069 = $banco->consultar(
            'SELECT D069_Valor_Custo_Unitario, D069_Data_Atualizacao_Custo FROM D069 JOIN D070 ON D070_Id = D069_D070_Id WHERE D069_Id = ?',
            array((string) ($cadastro['D009_D069_Id'] ?? '0'))
        );
        if ($d069 === false) {
            return 'Não foi possível ler o custo de tabela do produto.';
        }
        $custoTabela = (float) ($d069[0]['D069_Valor_Custo_Unitario'] ?? 0);
        // CAD002.php:7534 grava o custo da D069 lida, mesmo quando o montado ou o produzido troca $custoTabela.
        $melhorCusto = $custoTabela;
        $dataTabela = (string) ($d069[0]['D069_Data_Atualizacao_Custo'] ?? '');
        $custoManual = (float) ($cadastro['D009_Valor_Preco_Tabela'] ?? 0);
        $dataManual = (string) ($cadastro['D009_Data_Atualizacao_Preco_Tabela'] ?? '');
        $tipo = (string) ($cadastro['D049_Flag_Tipo'] ?? '');
        $custo = 0.0;
        $utilizado = '';
        $dataCusto = '';
        if ($tipo === 'MT' || $tipo === 'MD') {
            $montado = $banco->consultar(
                'SELECT SUM(D009_Valor_Custo_Compra * D042_Quantidade) AS Custo, SUM(D009_Valor_Custo_Ultima_Compra * D042_Quantidade) AS Custo_Compra,'
                . ' SUM(D009_Valor_Custo_Medio_Unitario * D042_Quantidade) AS Custo_Medio, SUM(D009_Valor_Custo_Tabela * D042_Quantidade) AS Custo_Tabela,'
                . ' MIN(D009_Data_Ultima_Entrada) AS Data_Compra, MIN(D009_Data_Atualizacao_Custo_Fornecedor) AS Data_Fornecedor,'
                . ' MIN(FLOOR(D009_Quantidade_Estoque_Real / D042_Quantidade)) AS Disponivel'
                . ' FROM D042 LEFT JOIN D009 ON D009_D049_Id = D042_D049_Id_Itens AND D009_C004_Id = ? WHERE D042_D049_Id = ?',
                array((string) $contexto->empresa, (string) ($cadastro['D049_Id'] ?? ''))
            );
            if ($montado === false) {
                return 'Não foi possível ler o custo do produto montado.';
            }
            $acrescimo = (float) ($cadastro['D049_Percentual_Acrescimo_Custo'] ?? 0);
            $fator = $acrescimo > 0 ? 1 + $acrescimo / 100 : 1;
            $custoCompra = (float) ($montado[0]['Custo_Compra'] ?? 0) * $fator;
            $custoMedio = (float) ($montado[0]['Custo_Medio'] ?? 0) * $fator;
            $custoTabela = (float) ($montado[0]['Custo_Tabela'] ?? 0) * $fator;
            $custo = (float) ($montado[0]['Custo'] ?? 0) * $fator;
            $dataEntrada = (string) ($montado[0]['Data_Compra'] ?? '');
            $dataTabela = (string) ($montado[0]['Data_Fornecedor'] ?? '');
            $saldo = (float) ($montado[0]['Disponivel'] ?? 0);
            $utilizado = $saldo > 0 ? 'U' : 'T';
            $dataCusto = $saldo > 0 ? $dataEntrada : $dataTabela;
            if ($custoManual > 0) {
                $custo = $custoManual;
                $dataCusto = $dataManual;
                $utilizado = 'MA';
            }
        } elseif ($tipo === 'PD' || $tipo === 'IN') {
            if ($custoManual > 0) {
                $custo = $custoManual;
                $dataCusto = $dataManual;
                $utilizado = 'MA';
            } else {
                $composicao = $banco->consultar(
                    'SELECT SUM(D009_Valor_Custo_Unitario * D074_Quantidade) AS Custo, SUBSTRING(MIN(D009_Data_Alteracao_Custo), 1, 10) AS Data_Custo'
                    . ' FROM D074 LEFT JOIN D001 ON D001_Id = D074_D001_Id_Composicao LEFT JOIN D049 ON D049_D001_Id = D001_Id'
                    . ' LEFT JOIN D009 ON D009_D049_Id = D049_Id WHERE D074_D001_Id = ? AND D009_C004_Id = ?',
                    array((string) ($cadastro['D001_Id'] ?? ''), (string) $contexto->empresa)
                );
                $processo = $banco->consultar(
                    'SELECT SUM(D075_Lead_Time * (D079_Custo_Minuto + D078_Custo_Minuto)) AS Custo FROM D075'
                    . ' LEFT JOIN D078 ON D078_Id = D075_D078_Id LEFT JOIN D079 ON D079_Id = D075_D079_Id WHERE D075_D001_Id = ?',
                    array((string) ($cadastro['D001_Id'] ?? ''))
                );
                $consumo = $banco->consultar(
                    'SELECT SUM(D076_Quantidade * D009_Valor_Custo_Unitario) AS Custo FROM D076'
                    . ' LEFT JOIN D009 ON D009_Id = D076_D009_Id LEFT JOIN D075 ON D075_Id = D076_D075_Id WHERE D075_D001_Id = ?',
                    array((string) ($cadastro['D001_Id'] ?? ''))
                );
                if ($composicao === false || $processo === false || $consumo === false) {
                    return 'Não foi possível ler o custo do produto produzido.';
                }
                $custo = $custoTabela = (float) ($composicao[0]['Custo'] ?? 0) + (float) ($processo[0]['Custo'] ?? 0) + (float) ($consumo[0]['Custo'] ?? 0);
                $dataTabela = $dataCusto = (string) ($composicao[0]['Data_Custo'] ?? '');
                $utilizado = 'T';
            }
        } else {
            $diasCompra = self::dias($dataEntrada);
            $diasTabela = self::dias($dataTabela);
            // CAD002.php:7392: só 'E' usa a regra do estoque; vazio cai no custo mais recente.
            if ($contexto->configuracao('tipoCusto') === 'E') {
                if ($saldo > 0) {
                    [$custo, $utilizado, $dataCusto] = self::regraDeCusto(
                        $contexto, 'custoPrincipal', 'prazoCustoPrincipal', $diasCompra, $diasTabela,
                        $custoMedio, $custoCompra, $custoTabela, $dataEntrada, $dataTabela
                    );
                }
                if ($saldo <= 0 || $utilizado === '' || $custo <= 0) {
                    [$custo, $utilizado, $dataCusto] = self::regraDeCusto(
                        $contexto, 'custoSecundario', 'prazoCustoSecundario', $diasCompra, $diasTabela,
                        $custoMedio, $custoCompra, $custoTabela, $dataEntrada, $dataTabela
                    );
                }
                if ($utilizado === '' || $custo <= 0) {
                    $zerado = self::c031($contexto, 'custoZerado', '');
                    if ($zerado === 'M') {
                        $custo = $custoMedio;
                        $dataCusto = $dataEntrada;
                    } elseif ($zerado === 'U') {
                        $custo = $custoCompra;
                        $dataCusto = $dataEntrada;
                    } elseif ($zerado === 'T') {
                        $custo = $custoTabela;
                        $dataCusto = $dataTabela;
                    }
                    $utilizado = $zerado;
                }
                if ($custoManual > 0) {
                    $custo = $custoManual;
                    $dataCusto = $dataManual;
                    $utilizado = 'MA';
                }
            } else {
                // CAD002.php:7508: só 'M' usa o médio; qualquer outro valor usa a última compra.
                $qualRecente = $contexto->configuracao('custoMaisRecenteUtilizado');
                $recente = $qualRecente === 'M' ? $custoMedio : $custoCompra;
                if (strtotime($dataEntrada) > strtotime($dataTabela) && strtotime($dataEntrada) > strtotime($dataManual) && $recente > 0) {
                    $custo = $recente;
                    $dataCusto = $dataEntrada;
                    $utilizado = $qualRecente;
                } elseif (strtotime($dataManual) > strtotime($dataTabela) && strtotime($dataManual) > strtotime($dataEntrada) && $custoManual > 0) {
                    $custo = $custoManual;
                    $dataCusto = $dataManual;
                    $utilizado = 'MA';
                } else {
                    $custo = $custoTabela;
                    $dataCusto = $dataTabela;
                    $utilizado = 'T';
                }
            }
        }
        $icf = (float) ($cadastro['D009_ICF_1'] ?? 0);
        // Sem data, o Hardness manda '' e o banco guarda isto; o modo estrito recusaria o ''.
        $data = static fn (string $d): string => $d === '' ? '0000-00-00' : $d;
        if ($banco->executar(
            'UPDATE D009 SET D009_Valor_Custo_Medio_Unitario = ?, D009_Valor_Custo_Compra = ?, D009_Valor_Custo_Ultima_Compra = ?,'
            . ' D009_Valor_Custo_Tabela = ?, D009_Valor_Melhor_Custo = ?, D009_Data_Atualizacao_Custo_Fornecedor = ?,'
            . ' D009_Valor_Custo_Unitario = D009_Valor_Custo_Compra * IF(? > 0, ?, 1), D009_Data_Ultima_Entrada = ?,'
            . ' D009_Data_Alteracao_Custo = ?, D009_Flag_Custo_Utilizado = ? WHERE D009_Id = ?',
            array(self::n($custoMedio), self::n($custo), self::n($custoCompra), self::n($custoTabela), self::n($melhorCusto),
                $data($dataTabela), self::n($icf), self::n($icf), $data($dataEntrada), $data($dataCusto), $utilizado, $produto)
        ) === false) {
            return 'Não foi possível gravar o custo do produto.';
        }
        if ($banco->executar(
            'UPDATE D009A SET D009A_Valor_Custo_Liquido_Ultima_Compra = ?, D009A_Valor_Custo_Unitario_Liquido = D009A_Valor_Custo_Liquido_Ultima_Compra * IF(? > 0, ?, 1)'
            . ' WHERE D009A_D009_Id = ?',
            array(self::n($custoLiquido), self::n($icf), self::n($icf), $produto)
        ) === false) {
            return 'Não foi possível gravar o custo líquido do produto.';
        }
        return null;
    }

    /**
     * @return array{0: float, 1: string, 2: string}
     */
    private static function regraDeCusto(
        Contexto $contexto,
        string $campo,
        string $prazo,
        int $diasCompra,
        int $diasTabela,
        float $medio,
        float $compra,
        float $tabela,
        string $dataEntrada,
        string $dataTabela,
    ): array {
        $qual = self::c031($contexto, $campo, '');
        $limite = (int) self::c031($contexto, $prazo, '0');
        $noPrazo = $limite <= 0;
        if ($qual === 'M' && ($noPrazo || $diasCompra <= $limite)) {
            return array($medio, 'M', $dataEntrada);
        }
        if ($qual === 'U' && ($noPrazo || $diasCompra <= $limite)) {
            return array($compra, 'U', $dataEntrada);
        }
        if ($qual === 'T' && ($noPrazo || $diasTabela <= $limite)) {
            return array($tabela, 'T', $dataTabela);
        }
        return array(0.0, '', '');
    }

    /** @param array<string, mixed> $cadastro */
    private static function tabelaFornecedorPadrao(Conexao $banco, array $cadastro, string $tabela): ?string
    {
        $produto = (string) ($cadastro['D009_Id'] ?? '');
        $ja = $banco->consultar(
            'SELECT D069_Id FROM D069 WHERE D069_D009_Id = ? AND D069_D070_Id = ?',
            array($produto, $tabela)
        );
        if ($ja === false) {
            return 'Não foi possível ler a tabela do fornecedor.';
        }
        if ($ja !== array()) {
            return null;
        }
        $d070 = $banco->consultar('SELECT D070_Id, D070_D024_Id FROM D070 WHERE D070_Id = ?', array($tabela));
        if ($d070 === false || !isset($d070[0])) {
            return null;
        }
        if ($banco->executar(
            'INSERT INTO D069 (D069_D024_Id, D069_D070_Id, D069_Codigo_Produto, D069_Descricao_Produto, D069_D009_Id) VALUES (?, ?, ?, ?, ?)',
            array((string) $d070[0]['D070_D024_Id'], $tabela, (string) ($cadastro['D001_Codigo_Produto'] ?? ''), (string) ($cadastro['D001_Descricao_Produto'] ?? ''), $produto)
        ) === false) {
            return 'Não foi possível gravar a tabela do fornecedor.';
        }
        return null;
    }

    private static function c031(Contexto $contexto, string $campo, string $padrao): string
    {
        $valor = $contexto->configuracao($campo);
        return $valor !== '' ? $valor : $padrao;
    }

    private static function dias(string $data): int
    {
        $quando = strtotime($data);
        return $quando === false ? 0 : (int) round(abs(time() - $quando) / 86400);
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
