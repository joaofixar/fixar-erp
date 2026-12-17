<?php

namespace Fx\Prog\Est\Defeitos;

use Fx\Framework\Contexto;

/**
 * Gera o pedido das linhas marcadas (EST003::gerarPedidoProdutosDefeitos,
 * src/hardness3/bibliotecas/classes/EST003.php:315-391) e abre o pedido da linha
 * (est003/grid.php:916, a janela dos pedidos do defeito).
 */
final class Pedido
{
    public const SEM_MARCA = 'Marque um produto com defeito.';

    public const SEM_CLIENTE = 'Informe o cliente.';

    public const SEM_PEDIDO = 'Não há pedido para esta linha.';

    /** @return array{ok: bool, geral?: string, chave?: string, abrir?: array{chave: string, titulo: string, rota: string}} */
    public static function gerar(Contexto $contexto, string $cliente): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !ctype_digit($cliente) || (int) $cliente <= 0) {
            return array('ok' => false, 'geral' => self::SEM_CLIENTE);
        }
        $linhas = $banco->consultar(
            'SELECT T206_Id, T206_D009_Id, D001_Codigo_Produto, D001_Descricao_Produto, D082_Marca,'
            . ' D009_Quantidade_OE(T206_D009_Id, T206_Id, 0, T206_D169_Id) AS saldo, D001_D037_Id'
            . ' FROM T206'
            . ' LEFT JOIN D009 ON D009_Id = T206_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D082 ON D082_Id = D049_D082_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . " WHERE T206_Flag_Marcado = 'S' AND D009_C004_Id = ?"
            . " AND (T206_Flag_Finalizado IS NULL OR T206_Flag_Finalizado <> 'F')"
            . ' GROUP BY T206_Id /* fx_estoque_marcados */',
            array($contexto->empresa),
        );
        if (!is_array($linhas) || $linhas === array()) {
            return array('ok' => false, 'geral' => self::SEM_MARCA);
        }
        if (!$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::SEM_MARCA);
        }
        // T005_C007_Id_Embalagem é NOT NULL e não tem padrão (fotografia.sql).
        $pedido = $banco->executar(
            'INSERT INTO T005 (T005_C004_Id, T005_D024_Id, T005_C007_Id_Vendedor_Interno, T005_C007_Id_Embalagem, T005_Data_Emissao, T005_Flag_Status, T005_Nome_Status)'
            . " VALUES (?, ?, ?, 0, CURDATE(), 0, 'Pendente')",
            array($contexto->empresa, $cliente, (string) $contexto->usuario),
        );
        if ($pedido === false || !ctype_digit($pedido)) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::SEM_MARCA);
        }
        $capa = $banco->executar(
            "INSERT INTO T005A (T005A_T005_Id, T005A_Flag_Ratear_Frete_Custo) VALUES (?, 'N')",
            array($pedido),
        );
        if ($capa === false) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::SEM_MARCA);
        }
        foreach ($linhas as $linha) {
            if (!is_array($linha) || !ctype_digit((string) ($linha['T206_Id'] ?? ''))) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::SEM_MARCA);
            }
            $item = $banco->executar(
                'INSERT INTO T006 (T006_T005_Id, T006_T206_Id, T006_D009_Id, T006_Codigo_Produto, T006_Marca, T006_Descricao_Produto,'
                . ' T006_Quantidade, T006_Valor_Preco_Sem_Desconto_Unitario, T006_Valor_Preco_Original, T006_Valor_Preco_Original_Bruto,'
                . " T006_Valor_Preco_Bruto, T006_D037_Id, T006_C004_Id) VALUES (?, ?, ?, ?, ?, ?, ?, '0.01', '0.01', '0.01', '0.01', ?, ?)",
                array(
                    $pedido, (string) $linha['T206_Id'], (string) ($linha['T206_D009_Id'] ?? ''),
                    (string) ($linha['D001_Codigo_Produto'] ?? ''), (string) ($linha['D082_Marca'] ?? ''),
                    (string) ($linha['D001_Descricao_Produto'] ?? ''), (string) ($linha['saldo'] ?? '0'),
                    (string) ($linha['D001_D037_Id'] ?? ''), $contexto->empresa,
                ),
            );
            if ($item === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::SEM_MARCA);
            }
            // A marca sai junto: a mesma linha não entra noutro pedido.
            $baixou = $banco->executar(
                "UPDATE T206 SET T206_Flag_Finalizado = 'F', T206_Flag_Marcado = 'N' WHERE T206_Id = ?",
                array((string) $linha['T206_Id']),
            );
            if ($baixou === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::SEM_MARCA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::SEM_MARCA);
        }
        return array(
            'ok' => true,
            'chave' => $pedido,
            'abrir' => array('chave' => $pedido, 'titulo' => 'Pedido', 'rota' => '/fx/ven/pedidos/'),
        );
    }

    /** @return array{ok: bool, geral?: string, chave?: string, abrir?: array{chave: string, titulo: string, rota: string}} */
    public static function ver(Contexto $contexto, string $defeito): array
    {
        if ($contexto->banco === null || !ctype_digit($defeito)) {
            return array('ok' => false, 'geral' => self::SEM_PEDIDO);
        }
        $linhas = $contexto->banco->consultar(
            'SELECT T005_Id FROM T006'
            . ' LEFT JOIN T005 ON T005_Id = T006_T005_Id'
            . ' LEFT JOIN T206 ON T206_Id = T006_T206_Id'
            . ' LEFT JOIN D009 ON D009_Id = T206_D009_Id'
            . ' WHERE T006_T206_Id = ? AND D009_C004_Id = ? /* fx_estoque_pedidos */ LIMIT 1',
            array($defeito, $contexto->empresa),
        );
        $pedido = is_array($linhas) && isset($linhas[0]) ? (string) ($linhas[0]['T005_Id'] ?? '') : '';
        if (!ctype_digit($pedido) || (int) $pedido <= 0) {
            return array('ok' => false, 'geral' => self::SEM_PEDIDO);
        }
        return array(
            'ok' => true,
            'chave' => $defeito,
            'abrir' => array('chave' => $pedido, 'titulo' => 'Pedido', 'rota' => '/fx/ven/pedidos/'),
        );
    }
}
