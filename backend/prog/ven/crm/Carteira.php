<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Dominio\Acesso\Visibilidade;
use Fx\Framework\Contexto;

/**
 * A carteira: quem só vê parte dos clientes vê e mexe só neles (o vendedor principal,
 * D024_C007_Vendedor_Interno) e nos orçamentos, pedidos e títulos desses clientes. Decisão do Jhon
 * (14/12/2026) para o vendedor de fato (C007_Flag_Vendedor 'V'); depois da virada do acesso, o
 * perfil também pode recortar por equipe de vendas (Fx\Dominio\Acesso\Visibilidade, ADR 0061).
 * O legado filtra os documentos pelo vendedor do próprio documento e os clientes pelo
 * extraSqlPadraoVisualizacaoClientes (_GLOBAL.php:236); aqui vale o cliente, então o documento
 * acompanha o cliente quando a carteira muda. Quem não tem recorte vê tudo.
 */
final class Carteira
{
    public const FORA = 'Este cliente não está na sua carteira.';

    /** O C007_Id de quem está na sessão, se é vendedor de fato (o cliente que ele inclui fica dele); 0 para os demais. */
    public static function vendedor(Contexto $contexto): int
    {
        return Parcelas::soValor($contexto) ? (int) $contexto->usuario : 0;
    }

    /**
     * Os vendedores cujos clientes a sessão vê. null = todos.
     *
     * @return list<int>|null
     */
    public static function vendedores(Contexto $contexto): ?array
    {
        if ($contexto->banco === null) {
            return null;
        }
        return Visibilidade::vendedores($contexto->banco, (int) $contexto->usuario, (int) $contexto->perfil);
    }

    /** O trecho de WHERE que deixa só os clientes da carteira, pela coluna do cliente. null: sem filtro. */
    public static function filtro(Contexto $contexto, string $colunaDoCliente): ?string
    {
        $vendedores = self::vendedores($contexto);
        if ($vendedores === null) {
            return null;
        }
        $condicao = count($vendedores) === 1
            ? 'D024_C007_Vendedor_Interno = ' . (int) $vendedores[0]
            : 'D024_C007_Vendedor_Interno IN (' . ($vendedores === array() ? '0' : implode(', ', array_map('intval', $vendedores))) . ')';
        if ($colunaDoCliente === 'D024_Id') {
            return $condicao;
        }
        return $colunaDoCliente . ' IN (SELECT D024_Id FROM D024 WHERE ' . $condicao . ')';
    }

    /** O cliente está na carteira de quem está na sessão (sempre, para quem não tem recorte). */
    public static function cliente(Contexto $contexto, string $cliente): bool
    {
        $vendedores = self::vendedores($contexto);
        if ($vendedores === null) {
            return true;
        }
        $id = Apoio::id($cliente);
        if ($id === '' || $contexto->banco === null) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT D024_C007_Vendedor_Interno FROM D024 WHERE D024_Id = ' . $id);
        return is_array($linhas) && isset($linhas[0]) && in_array((int) ($linhas[0]['D024_C007_Vendedor_Interno'] ?? 0), $vendedores, true);
    }

    /** O orçamento ou o pedido é de um cliente da carteira. Documento novo (id vazio) passa. */
    public static function documento(Contexto $contexto, string $tipo, string $id): bool
    {
        $vendedores = self::vendedores($contexto);
        if ($vendedores === null) {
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
        return is_array($linhas) && isset($linhas[0]) && in_array((int) ($linhas[0]['D024_C007_Vendedor_Interno'] ?? 0), $vendedores, true);
    }
}
