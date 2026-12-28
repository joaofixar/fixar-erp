<?php

namespace Fx\Prog\Est\Conferenciacega;

use Fx\Framework\Contexto;

/**
 * A conferência do menu Estoque (src/hardness3/prog/etc/etc016/ajax.php e
 * src/hardness3/bibliotecas/menu.php). Soma o que foi lido por código e, ao concluir, marca
 * conferido só o código cuja quantidade lida iguala a esperada. Sem item em aberto, devolve o
 * caminho do faturamento na Expedição nova.
 */
final class Conferencia
{
    public const SEM_PEDIDO = 'ID não encontrado no sistema.';
    public const SEM_CODIGO = 'Código de barras não encontrado no sistema!';

    public static function abrir(Contexto $contexto, string $pedido): array
    {
        if (self::itens($contexto, $pedido) === null) {
            return array('ok' => false, 'geral' => self::SEM_PEDIDO);
        }
        return array('ok' => true);
    }

    public static function ler(Contexto $contexto, string $pedido, string $codigo, string $lidas): array
    {
        $codigo = trim($codigo);
        if ($codigo === '') {
            return array('ok' => false, 'geral' => self::SEM_CODIGO);
        }
        $linhas = self::itens($contexto, $pedido);
        if ($linhas === null) {
            return array('ok' => false, 'geral' => self::SEM_PEDIDO);
        }
        $achou = self::linhaDoCodigo($linhas, $codigo);
        if ($achou === null) {
            return self::foraDoPedido($contexto, $codigo);
        }
        [$linha, $token] = $achou;
        $chave = self::normalizar($token);
        $novo = self::acrescimo($codigo, $linha);
        $total = self::lidas($lidas)[$chave] ?? 0.0;
        $limite = self::porCodigo($linhas)[$chave]['esperado'] ?? 0.0;
        if (($total + $novo) > $limite) {
            return array('ok' => false, 'geral' => 'Quantidade excedida para o item ' . $codigo);
        }
        return array(
            'ok' => true,
            'codigo' => $token,
            'descricao' => $token . ' - ' . (string) ($linha['T006_Descricao_Produto'] ?? ''),
            'quantidade' => self::numero($total + $novo),
        );
    }

    public static function concluir(Contexto $contexto, string $pedido, string $lidas): array
    {
        $linhas = self::itens($contexto, $pedido);
        if ($linhas === null || $contexto->banco === null) {
            return array('ok' => false, 'geral' => self::SEM_PEDIDO);
        }
        $lidasPorCodigo = self::lidas($lidas);
        $marcados = array();
        foreach (self::porCodigo($linhas) as $chave => $grupo) {
            $lido = $lidasPorCodigo[$chave] ?? 0.0;
            if ($lido <= 0 || abs($lido - $grupo['esperado']) >= 0.00001) {
                continue;
            }
            foreach ($grupo['ids'] as $id) {
                $marcados[$id] = true;
            }
        }
        foreach (array_keys($marcados) as $id) {
            $contexto->banco->executar(
                "UPDATE T006 LEFT JOIN T005 ON T005_Id = T006_T005_Id SET T006_Flag_Conf_Cega = 'S' WHERE T006_Id = ? AND T005_C004_Id = ?",
                array($id, (string) $contexto->empresa),
            );
        }
        $sobram = 0;
        foreach ($linhas as $linha) {
            $id = (string) ($linha['T006_Id'] ?? '');
            if ($id !== '' && !isset($marcados[$id]) && (string) ($linha['T006_Flag_Conf_Cega'] ?? '') !== 'S') {
                $sobram++;
            }
        }
        if ($sobram === 0) {
            $chave = self::pedido($pedido);
            // src/hardness3/prog/est/est002/grid_func-ajax.php:979-984: sem item em aberto, abre o
            // faturamento. No framework o pedido abre na ficha da Expedição nova (est/expedicao).
            return array(
                'ok' => true,
                'chave' => $chave,
                'geral' => 'Conferência concluída.',
                'abrir' => array(
                    'chave' => $chave,
                    'titulo' => 'Pedido ' . $chave,
                    'rota' => '/fx/est/expedicao/',
                ),
            );
        }
        $texto = $sobram === 1 ? 'Existe 1 item que não confere.' : 'Existem ' . $sobram . ' itens que não conferem.';
        return array('ok' => false, 'geral' => 'Não foi possível finalizar a Conferência. ' . $texto);
    }

    public static function cancelar(string $pedido): array
    {
        return array('ok' => true, 'chave' => self::pedido($pedido));
    }

    /** @return list<array<string, mixed>>|null */
    private static function itens(Contexto $contexto, string $pedido): ?array
    {
        $pedido = self::pedido($pedido);
        if ($contexto->banco === null || !ctype_digit($pedido) || (int) $pedido <= 0) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T006_Id, D001_Codigo_Barras, T006_Quantidade, T006_Descricao_Produto, D001_Codigo_Produto, T006_Flag_Conf_Cega,'
            . ' GROUP_CONCAT(DISTINCT D083_Codigo_Barras SEPARATOR \'|\') AS D083_Codigo_Barras,'
            . ' GROUP_CONCAT(DISTINCT CONCAT(D083_Codigo_Barras, \'X\', D083A_Multiplicador) SEPARATOR \'|\') AS D083A_Multiplicador'
            . ' FROM T006'
            . ' LEFT JOIN D009 ON D009_Id = T006_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN T005 ON T005_Id = T006_T005_Id'
            . ' LEFT JOIN D083 ON D083_D001_Id = D001_Id'
            . ' LEFT JOIN D083A ON D083A_D083_Id = D083_Id'
            . ' WHERE T006_T005_Id = ?'
            . ' AND (T006_T006_Id IS NULL OR T006_T006_Id <= 0)'
            . ' AND T006_Quantidade > 0'
            . ' AND IF(IFNULL(T006_C004_Id_Estoque, 0) > 0, T006_C004_Id_Estoque, T005_C004_Id) = T005_C004_Id'
            . ' AND T005_C004_Id = ?'
            . ' GROUP BY T006_Id, D001_Codigo_Barras, T006_Quantidade, T006_Descricao_Produto, D001_Codigo_Produto, T006_Flag_Conf_Cega'
            . ' /* fx_conferencia_itens */',
            array($pedido, (string) $contexto->empresa),
        );
        if (!is_array($linhas) || $linhas === array()) {
            return null;
        }
        return $linhas;
    }

    /**
     * O código lido e o gravado no item. Numérico, o zero à esquerda não separa
     * (etc016ProdutoNovo compara com ==, ajax.php:77).
     *
     * @param list<array<string, mixed>> $linhas
     * @return array{0: array<string, mixed>, 1: string}|null
     */
    private static function linhaDoCodigo(array $linhas, string $codigo): ?array
    {
        foreach ($linhas as $linha) {
            foreach (self::codigos($linha) as $token) {
                if (self::mesmo($token, $codigo)) {
                    return array($linha, $token);
                }
            }
        }
        return null;
    }

    private static function mesmo(string $gravado, string $lido): bool
    {
        if ($gravado === $lido) {
            return true;
        }
        return is_numeric($gravado) && is_numeric($lido) && self::normalizar($gravado) === self::normalizar($lido);
    }

    /**
     * A quantidade esperada e os T006 de cada código, somados uma vez por código na linha
     * (etc016ProdutoNovo, ajax.php:32).
     *
     * @param list<array<string, mixed>> $linhas
     * @return array<string, array{esperado: float, ids: list<string>}>
     */
    private static function porCodigo(array $linhas): array
    {
        $grupos = array();
        foreach ($linhas as $linha) {
            $id = (string) ($linha['T006_Id'] ?? '');
            $quantidade = (float) str_replace(',', '.', (string) ($linha['T006_Quantidade'] ?? '0'));
            $vistos = array();
            foreach (self::codigos($linha) as $token) {
                $chave = self::normalizar($token);
                if (isset($vistos[$chave])) {
                    continue;
                }
                $vistos[$chave] = true;
                if (!isset($grupos[$chave])) {
                    $grupos[$chave] = array('esperado' => 0.0, 'ids' => array());
                }
                $grupos[$chave]['esperado'] += $quantidade;
                if ($id !== '') {
                    $grupos[$chave]['ids'][] = $id;
                }
            }
        }
        return $grupos;
    }

    /** @param array<string, mixed> $linha @return list<string> */
    private static function codigos(array $linha): array
    {
        $codigos = array();
        foreach (array((string) ($linha['D001_Codigo_Barras'] ?? ''), (string) ($linha['D083_Codigo_Barras'] ?? '')) as $campo) {
            foreach (explode('|', $campo) as $token) {
                $token = trim($token);
                if ($token !== '') {
                    $codigos[] = $token;
                }
            }
        }
        return $codigos;
    }

    /** A caixa (D083A) soma o multiplicador; o código avulso soma 1 (ajax.php:87). */
    private static function acrescimo(string $codigo, array $linha): float
    {
        foreach (explode('|', (string) ($linha['D083A_Multiplicador'] ?? '')) as $multiplicador) {
            $partes = explode('X', $multiplicador);
            if (count($partes) === 2 && $partes[0] === $codigo) {
                $quantidade = (float) str_replace(',', '.', $partes[1]);
                if ($quantidade > 0) {
                    return $quantidade;
                }
            }
        }
        return 1.0;
    }

    /** @return array<string, float> */
    private static function lidas(string $json): array
    {
        $mapa = json_decode($json, true);
        $somas = array();
        if (!is_array($mapa)) {
            return $somas;
        }
        foreach ($mapa as $codigo => $quantidade) {
            if (is_array($quantidade)) {
                continue;
            }
            $chave = self::normalizar((string) $codigo);
            $somas[$chave] = ($somas[$chave] ?? 0.0) + (float) str_replace(',', '.', (string) $quantidade);
        }
        return $somas;
    }

    private static function foraDoPedido(Contexto $contexto, string $codigo): array
    {
        $linhas = $contexto->banco?->consultar(
            'SELECT D001_Codigo_Produto, D001_Descricao_Produto FROM D001'
            . ' LEFT JOIN D083 ON D083_D001_Id = D001_Id'
            . ' WHERE D001_Codigo_Barras = ? OR D083_Codigo_Barras = ? LIMIT 1'
            . ' /* fx_conferencia_produto */',
            array($codigo, $codigo),
        );
        $produto = is_array($linhas) ? ($linhas[0] ?? null) : null;
        if (!is_array($produto) || !isset($produto['D001_Codigo_Produto'])) {
            return array('ok' => false, 'geral' => self::SEM_CODIGO);
        }
        $descricao = substr((string) ($produto['D001_Descricao_Produto'] ?? ''), 0, 40);
        return array('ok' => false, 'geral' => 'Produto não encontrado no pedido: ' . $produto['D001_Codigo_Produto'] . ' - ' . $descricao . ' ...');
    }

    private static function pedido(string $pedido): string
    {
        $pedido = trim($pedido);
        if (is_numeric($pedido)) {
            $pedido = ltrim($pedido, '0');
            return $pedido === '' ? '0' : $pedido;
        }
        return $pedido;
    }

    private static function normalizar(string $codigo): string
    {
        $codigo = trim($codigo);
        if ($codigo !== '' && is_numeric($codigo)) {
            $codigo = ltrim($codigo, '0');
            return $codigo === '' ? '0' : $codigo;
        }
        return $codigo;
    }

    private static function numero(float $valor): int|float
    {
        $inteiro = (int) round($valor);
        return abs($valor - $inteiro) < 0.00001 ? $inteiro : $valor;
    }
}
