<?php

namespace Fx\Prog\Est\Ordens;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * IPV e os três descontos da OC (EST016::est016aplicarIpvMinimo, est016aplicarDesconto,
 * est016aplicarDescontoReais e est016aplicarDescontoTotal). Cada um grava numa transação e
 * totaliza os itens e a OC. O legado do IPV e do desconto percentual não chama a totalização da OC;
 * aqui chama, para o cabeçalho refletir o preço novo.
 */
final class Precos
{
    public const SEM_IPV = 'Digite o IPV Mínimo';
    public const SEM_ITENS = 'Não existem itens para aplicar o IPV';
    public const DEVOLUCAO = 'ISTO É UMA DEVOLUÇÃO';
    public const TRAVADO = 'PEDIDO TRAVADO';
    public const NUMERO = 'Digite um número.';
    public const FALHA = 'Não foi possível gravar na base local.';

    /**
     * EST016.php:1148-1191: preço = custo x IPV, com 2 casas, em todos os itens. Recusa devolução
     * e pedido travado.
     */
    public static function ipv(Contexto $contexto, string $ordem, string $valor): array
    {
        $ipv = self::numero($valor);
        if ($ipv === null || $ipv == 0) {
            return array('ok' => false, 'erros' => array('ipv' => self::SEM_IPV));
        }
        $flags = $contexto->banco?->consultar('SELECT T224_Flag_Devolucao, T224_Flag_Travar_Pedido FROM T224 WHERE T224_Id = ?', array($ordem));
        $cabeca = is_array($flags) ? ($flags[0] ?? array()) : array();
        if (($cabeca['T224_Flag_Devolucao'] ?? '') === 'S') {
            return array('ok' => false, 'geral' => self::DEVOLUCAO);
        }
        if ((int) ($cabeca['T224_Flag_Travar_Pedido'] ?? 0) === 1) {
            return array('ok' => false, 'geral' => self::TRAVADO);
        }
        $itens = $contexto->banco?->consultar('SELECT T225_Id, T225_Valor_Custo_Unitario FROM T225 WHERE T225_T224_Id = ?', array($ordem));
        $passos = array();
        foreach (is_array($itens) ? $itens : array() as $item) {
            $id = (string) ($item['T225_Id'] ?? '');
            if (!ctype_digit($id)) {
                continue;
            }
            $preco = number_format(round((float) ($item['T225_Valor_Custo_Unitario'] ?? 0) * $ipv, 2), 2, '.', '');
            $passos[] = 'UPDATE T225 SET T225_Valor_Preco_Sem_Desconto_Unitario = ' . Literal::texto($preco) . ' WHERE T225_Id = ' . $id;
            $passos[] = "CALL T225_Gravar_Totalizacao('" . $id . "')";
        }
        if ($passos === array()) {
            return array('ok' => false, 'geral' => self::SEM_ITENS);
        }
        return self::gravar($contexto, $ordem, array($passos));
    }

    /** est016aplicarDesconto (EST016.php:3897-4028): $base 'tabela' ou 'pedido', com o ramo bruto da C031. */
    public static function percentual(Contexto $contexto, string $ordem, string $valor, string $base): array
    {
        $percentual = self::numero($valor);
        if ($percentual === null || !in_array($base, array('tabela', 'pedido'), true)) {
            return array('ok' => false, 'erros' => array('desconto' => self::NUMERO));
        }
        return self::gravar($contexto, $ordem, array(self::desconto($contexto, $ordem, $percentual, $base)));
    }

    /**
     * est016aplicarDescontoReais (EST016.php:4037-4045) e est016aplicarDescontoTotal (4054-4065): zera o
     * desconto de tabela, lê o total e aplica o percentual. A OC se totaliza antes da leitura; o legado lê
     * o T224_Valor_Total sem refazê-lo. Valor total 0 deixa a OC sem desconto.
     */
    public static function emReais(Contexto $contexto, string $ordem, string $valor, bool $total): array
    {
        $reais = self::numero($valor);
        if ($reais === null) {
            return array('ok' => false, 'erros' => array('valor' => self::NUMERO));
        }
        $zerar = self::desconto($contexto, $ordem, 0.0, 'tabela');
        $zerar[] = "CALL T224_Gravar_Totalizacao_3('" . $ordem . "')";
        $depois = static function () use ($contexto, $ordem, $reais, $total): array {
            $linhas = $contexto->banco->consultar('SELECT T224_Valor_Total FROM T224 WHERE T224_Id = ?', array($ordem));
            $bruto = is_array($linhas) ? (float) ($linhas[0]['T224_Valor_Total'] ?? 0) : 0.0;
            if ($bruto == 0) {
                return array();
            }
            $percentual = $total ? ($reais > 0 ? ($bruto - $reais) / $bruto * 100 : 0.0) : $reais / $bruto * 100;
            return self::desconto($contexto, $ordem, round($percentual, 5), 'tabela');
        };
        return self::gravar($contexto, $ordem, array($zerar, $depois));
    }

    /** @return list<string> */
    private static function desconto(Contexto $contexto, string $ordem, float $percentual, string $base): array
    {
        $bruto = $contexto->configuracao('precopadraoVendaProduto') === 'bruto';
        $texto = self::decimal($percentual);
        $itens = $contexto->banco?->consultar('SELECT T225_Id, T225_Percentual_Desconto, T225_Percentual_Desconto_Bruto FROM T225 WHERE T225_T224_Id = ?', array($ordem));
        $passos = array();
        foreach (is_array($itens) ? $itens : array() as $item) {
            $id = (string) ($item['T225_Id'] ?? '');
            if (!ctype_digit($id)) {
                continue;
            }
            $sql = match (true) {
                // EST016.php:3929: no bruto, o desconto de tabela só grava se mudou.
                $bruto && $base === 'tabela' => number_format($percentual, 2) === number_format((float) ($item['T225_Percentual_Desconto_Bruto'] ?? 0), 2) ? '' : 'UPDATE T225 SET T225_Percentual_Desconto_Bruto = ' . $texto . ','
                    . ' T225_Valor_Preco_Bruto = T225_Valor_Preco_Original_Bruto - (T225_Valor_Preco_Original_Bruto * (' . $texto . ' / 100)),'
                    . ' T225_Valor_Desconto_Unitario_Bruto = (T225_Valor_Preco_Original_Bruto * (' . $texto . ' / 100))',
                $bruto => 'UPDATE T225 SET T225_Valor_Preco_Bruto = T225_Valor_Preco_Bruto - (T225_Valor_Preco_Bruto * (' . $texto . ' / 100)),'
                    . ' T225_Percentual_Desconto_Bruto = IF(T225_Valor_Preco_Original_Bruto > 0, (1 - (T225_Valor_Preco_Bruto / T225_Valor_Preco_Original_Bruto)) * 100, 0),'
                    . ' T225_Valor_Desconto_Unitario_Bruto = IF(T225_Valor_Preco_Original_Bruto > 0, (T225_Valor_Preco_Original_Bruto - T225_Valor_Preco_Bruto), 0)',
                $base === 'tabela' => 'UPDATE T225 SET T225_Percentual_Desconto = ' . $texto . ','
                    . ' T225_Valor_Preco_Sem_Desconto_Unitario = T225_Valor_Preco_Original - (T225_Valor_Preco_Original * (' . $texto . ' / 100)),'
                    . ' T225_Valor_Preco_Unitario = T225_Valor_Preco_Sem_Desconto_Unitario,'
                    . ' T225_Valor_Desconto_Unitario = (T225_Valor_Preco_Original * (' . $texto . ' / 100))',
                default => 'UPDATE T225 SET T225_Valor_Preco_Sem_Desconto_Unitario = T225_Valor_Preco_Sem_Desconto_Unitario - (T225_Valor_Preco_Sem_Desconto_Unitario * (' . $texto . ' / 100)),'
                    . ' T225_Valor_Preco_Unitario = T225_Valor_Preco_Sem_Desconto_Unitario,'
                    . ' T225_Percentual_Desconto = IF(T225_Valor_Preco_Original > 0, (1 - (T225_Valor_Preco_Sem_Desconto_Unitario / T225_Valor_Preco_Original)) * 100, 0),'
                    . ' T225_Valor_Desconto_Unitario = IF(T225_Valor_Preco_Original > 0, (T225_Valor_Preco_Original - T225_Valor_Preco_Sem_Desconto_Unitario), 0)',
            };
            if ($sql !== '') {
                $passos[] = $sql . ' WHERE T225_Id = ' . $id;
            }
            $passos[] = "CALL T225_Gravar_Totalizacao('" . $id . "')";
        }
        return $passos;
    }

    /**
     * @param list<list<string>|\Closure(): list<string>> $lotes
     */
    private static function gravar(Contexto $contexto, string $ordem, array $lotes): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $lotes[] = array("CALL T224_Gravar_Totalizacao_3('" . $ordem . "')");
        foreach ($lotes as $lote) {
            foreach ($lote instanceof \Closure ? $lote() : $lote as $sql) {
                if ($banco->executar($sql) === false) {
                    $banco->desfazer();
                    return array('ok' => false, 'geral' => self::FALHA);
                }
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        return array('ok' => true, 'chave' => $ordem);
    }

    /** Literal numérico, com aspas, para entrar no SQL montado. */
    private static function decimal(float $valor): string
    {
        $texto = rtrim(rtrim(number_format($valor, 5, '.', ''), '0'), '.');
        return Literal::texto($texto === '' || $texto === '-' ? '0' : $texto);
    }

    /** "1.234,56789" ou "1234.5"; vazio é 0. null = não é número. */
    public static function numero(string $valor): ?float
    {
        $texto = trim($valor);
        if (str_contains($texto, ',')) {
            $texto = str_replace(array('.', ','), array('', '.'), $texto);
        }
        return $texto === '' ? 0.0 : (is_numeric($texto) ? (float) $texto : null);
    }
}
