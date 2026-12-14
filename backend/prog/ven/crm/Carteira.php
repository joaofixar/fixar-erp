<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;

/**
 * A carteira do vendedor de fato (C007_Flag_Vendedor 'V'): ele só vê e só mexe nos clientes de
 * que é o vendedor principal (D024_C007_Vendedor_Interno) e nos orçamentos e pedidos desses
 * clientes. Decisão do Jhon (14/12/2026). O legado filtra os documentos pelo vendedor do próprio
 * documento e os clientes pelo extraSqlPadraoVisualizacaoClientes (_GLOBAL.php:236); aqui vale o
 * cliente, então o documento acompanha o cliente quando a carteira muda. Os demais usuários veem
 * tudo, como antes.
 */
final class Carteira
{
    public const FORA = 'Este cliente não está na sua carteira.';

    /** O C007_Id de quem está na sessão, se é vendedor de fato; 0 para os demais. */
    public static function vendedor(Contexto $contexto): int
    {
        return Parcelas::soValor($contexto) ? (int) $contexto->usuario : 0;
    }

    /** O trecho de WHERE que deixa só os clientes da carteira, pela coluna do cliente. null: sem filtro. */
    public static function filtro(Contexto $contexto, string $colunaDoCliente): ?string
    {
        $vendedor = self::vendedor($contexto);
        if ($vendedor <= 0) {
            return null;
        }
        if ($colunaDoCliente === 'D024_Id') {
            return 'D024_C007_Vendedor_Interno = ' . $vendedor;
        }
        return $colunaDoCliente . ' IN (SELECT D024_Id FROM D024 WHERE D024_C007_Vendedor_Interno = ' . $vendedor . ')';
    }

    /** O cliente está na carteira de quem está na sessão (sempre, para quem não é vendedor de fato). */
    public static function cliente(Contexto $contexto, string $cliente): bool
    {
        $vendedor = self::vendedor($contexto);
        if ($vendedor <= 0) {
            return true;
        }
        $id = Apoio::id($cliente);
        if ($id === '' || $contexto->banco === null) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT D024_C007_Vendedor_Interno FROM D024 WHERE D024_Id = ' . $id);
        return is_array($linhas) && isset($linhas[0]) && (int) ($linhas[0]['D024_C007_Vendedor_Interno'] ?? 0) === $vendedor;
    }

    /** O orçamento ou o pedido é de um cliente da carteira. Documento novo (id vazio) passa. */
    public static function documento(Contexto $contexto, string $tipo, string $id): bool
    {
        $vendedor = self::vendedor($contexto);
        if ($vendedor <= 0) {
            return true;
        }
        $id = Apoio::id($id);
        if ($id === '') {
            return true;
        }
        if ($contexto->banco === null) {
            return false;
        }
        $pai = $tipo === 'pedido' ? 'T005' : 'T003';
        $linhas = $contexto->banco->consultar(
            'SELECT D024_C007_Vendedor_Interno FROM ' . $pai . ' INNER JOIN D024 ON D024_Id = ' . $pai . '_D024_Id'
            . ' WHERE ' . $pai . '_Id = ' . $id
        );
        return is_array($linhas) && isset($linhas[0]) && (int) ($linhas[0]['D024_C007_Vendedor_Interno'] ?? 0) === $vendedor;
    }
}
