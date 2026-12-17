<?php

namespace Fx\Prog\Est\Cotacoes;

use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacaoprodutos\Itens;

/**
 * IPV e os três descontos da cotação, as janelas Aplicar IPV e Aplicar Desconto da ficha do legado
 * (est015/content.php:190-195; abas Percentual, Reais e Definir valor total em tab.php:199-211).
 * Cada um grava numa transação e totaliza os itens e a cotação.
 */
final class Precos
{
    public const SEM_IPV = 'Digite o IPV Mínimo';
    public const SEM_ITENS = 'Não existem itens para aplicar o IPV';
    public const NUMERO = 'Digite um número.';

    /**
     * EST015::aplicarIpvMinimo (EST015.php:2174-2228): preço = custo x IPV nos itens sem preço
     * especial e ainda sem OC (T225). O SQL dos dois descontos é o do legado, sem correção.
     */
    public static function ipv(Contexto $contexto, string $cotacao, string $valor): array
    {
        $ipv = self::numero($valor);
        if ($ipv === null || $ipv == 0) {
            return array('ok' => false, 'erros' => array('ipv' => self::SEM_IPV));
        }
        $itens = $contexto->banco?->consultar('SELECT T219_Id FROM T219 LEFT JOIN T225 ON T225_T219_Id = T219_Id WHERE T219_T218_Id = ' . $cotacao
            . " AND (T219_Flag_Preco_Especial IS NULL OR T219_Flag_Preco_Especial = '') AND T225_Id IS NULL");
        if (!is_array($itens) || $itens === array()) {
            return array('ok' => false, 'geral' => self::SEM_ITENS);
        }
        $passos = array();
        foreach (array_column($itens, 'T219_Id') as $id) {
            $passos[] = 'UPDATE T219 SET T219_Valor_Preco_Unitario = T219_Valor_Custo_Unitario * ' . $ipv . ','
                . ' T219_Percentual_Desconto = IF(T219_Valor_Preco_Original > 0, (1 - (T219_Valor_Preco_Unitario / T219_Valor_Preco_Original)) * 100, 0),'
                . ' T219_Valor_Desconto_Unitario = IF(T219_Valor_Preco_Original > 0, (T219_Valor_Preco_Original * (T219_Valor_Preco_Unitario / 100)), 0)'
                . ' WHERE T219_Id = ' . $id;
            $passos[] = "CALL T219_Gravar_Totalizacao('" . $id . "')";
        }
        return self::gravar($contexto, $cotacao, array($passos));
    }

    /** est015aplicarDesconto (EST015.php:4803-4932): $base 'tabela' (preço original) ou 'pedido' (preço atual). */
    public static function percentual(Contexto $contexto, string $cotacao, string $valor, string $base): array
    {
        $percentual = self::numero($valor);
        if ($percentual === null || !in_array($base, array('tabela', 'pedido'), true)) {
            return array('ok' => false, 'erros' => array('desconto' => self::NUMERO));
        }
        return self::gravar($contexto, $cotacao, array(self::desconto($contexto, $cotacao, $percentual, $base)));
    }

    /**
     * est015aplicarDescontoReais (EST015.php:4940-4949) e est015aplicarDescontoTotal (4957-4969): zera o
     * desconto de tabela, lê o total e aplica o percentual que dá o desconto em reais ou o total pedido.
     * Aqui a cotação se totaliza antes da leitura; o legado lê o T218_Valor_Total sem refazê-lo.
     */
    public static function emReais(Contexto $contexto, string $cotacao, string $valor, bool $total): array
    {
        $reais = self::numero($valor);
        if ($reais === null) {
            return array('ok' => false, 'erros' => array('valor' => self::NUMERO));
        }
        $zerar = self::desconto($contexto, $cotacao, 0.0, 'tabela');
        $zerar[] = "CALL T218_Gravar_Totalizacao_3('" . $cotacao . "')";
        $depois = static function () use ($contexto, $cotacao, $reais, $total): array {
            $linhas = $contexto->banco->consultar('SELECT T218_Valor_Total FROM T218 WHERE T218_Id = ' . $cotacao);
            $bruto = is_array($linhas) ? (float) ($linhas[0]['T218_Valor_Total'] ?? 0) : 0.0;
            if ($bruto == 0) {
                return array();
            }
            // Definir valor total com 0 deixa a cotação sem desconto (EST015.php:4964).
            $percentual = $total ? ($reais > 0 ? ($bruto - $reais) / $bruto * 100 : 0.0) : $reais / $bruto * 100;
            return self::desconto($contexto, $cotacao, round($percentual, 5), 'tabela');
        };
        return self::gravar($contexto, $cotacao, array($zerar, $depois));
    }

    /** @return list<string> */
    private static function desconto(Contexto $contexto, string $cotacao, float $p, string $base): array
    {
        $bruto = $contexto->configuracao('precopadraoVendaProduto') === 'bruto';
        $itens = $contexto->banco?->consultar('SELECT T219_Id, T219_Percentual_Desconto_Bruto FROM T219 WHERE T219_T218_Id = ' . $cotacao);
        $passos = array();
        foreach (is_array($itens) ? $itens : array() as $item) {
            $id = (string) $item['T219_Id'];
            $sql = match (true) {
                // EST015.php:4835: no bruto, o desconto de tabela só grava se mudou.
                $bruto && $base === 'tabela' => number_format($p, 2) === number_format((float) $item['T219_Percentual_Desconto_Bruto'], 2) ? '' : 'UPDATE T219 SET T219_Percentual_Desconto_Bruto = ' . $p . ','
                    . ' T219_Valor_Preco_Bruto = T219_Valor_Preco_Original_Bruto - (T219_Valor_Preco_Original_Bruto * (' . $p . ' / 100)),'
                    . ' T219_Valor_Desconto_Unitario_Bruto = (T219_Valor_Preco_Original_Bruto * (' . $p . ' / 100))',
                $bruto => 'UPDATE T219 SET T219_Valor_Preco_Bruto = T219_Valor_Preco_Bruto - (T219_Valor_Preco_Bruto * (' . $p . ' / 100)),'
                    . ' T219_Percentual_Desconto_Bruto = IF(T219_Valor_Preco_Original_Bruto > 0, (1 - (T219_Valor_Preco_Bruto / T219_Valor_Preco_Original_Bruto)) * 100, 0),'
                    . ' T219_Valor_Desconto_Unitario_Bruto = IF(T219_Valor_Preco_Original_Bruto > 0, (T219_Valor_Preco_Original_Bruto - T219_Valor_Preco_Bruto), 0)',
                $base === 'tabela' => 'UPDATE T219 SET T219_Percentual_Desconto = ' . $p . ','
                    . ' T219_Valor_Preco_Unitario = T219_Valor_Preco_Original - (T219_Valor_Preco_Original * (' . $p . ' / 100)),'
                    . ' T219_Valor_Desconto_Unitario = (T219_Valor_Preco_Original * (' . $p . ' / 100))',
                default => 'UPDATE T219 SET T219_Percentual_Desconto = ' . $p . ','
                    . ' T219_Valor_Preco_Unitario = T219_Valor_Preco_Unitario - (T219_Valor_Preco_Unitario * (' . $p . ' / 100)),'
                    . ' T219_Valor_Desconto_Unitario = (T219_Valor_Preco_Unitario * (' . $p . ' / 100))',
            };
            if ($sql !== '') {
                $passos[] = $sql . ' WHERE T219_Id = ' . $id;
            }
            $passos[] = "CALL T219_Gravar_Totalizacao('" . $id . "')";
        }
        return $passos;
    }

    /**
     * Grava os lotes em ordem numa transação; um lote pode ser uma função que monta os passos depois
     * dos anteriores (o total já com o desconto zerado). Fecha com a totalização da cotação.
     *
     * @param list<list<string>|\Closure(): list<string>> $lotes
     */
    private static function gravar(Contexto $contexto, string $cotacao, array $lotes): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        $lotes[] = Itens::refazerCotacao($cotacao);
        foreach ($lotes as $lote) {
            foreach ($lote instanceof \Closure ? $lote() : $lote as $sql) {
                if ($banco->executar($sql) === false) {
                    $banco->desfazer();
                    return array('ok' => false, 'geral' => Itens::FALHA);
                }
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => Itens::FALHA);
        }
        return array('ok' => true, 'chave' => $cotacao);
    }

    /** "1.234,56789" ou "1234.5"; vazio é 0 (gCorrigeNumeroInverte). null = não é número. */
    public static function numero(string $valor): ?float
    {
        $texto = trim($valor);
        if (str_contains($texto, ',')) {
            $texto = str_replace(array('.', ','), array('', '.'), $texto);
        }
        return $texto === '' ? 0.0 : (is_numeric($texto) ? (float) $texto : null);
    }
}
