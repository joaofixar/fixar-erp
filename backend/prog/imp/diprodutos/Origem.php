<?php

namespace Fx\Prog\Imp\Diprodutos;

use Fx\Dominio\Comex\Compra;
use Fx\Framework\Contexto;

/** Do item da D.I. à PO e à Quotation de onde ele veio (T055_T296_Id e T296_T294_Id). */
final class Origem
{
    private const NOMES = array('abrirPo' => 'PO', 'abrirQuotation' => 'Quotation');

    /** @return list<array<string, mixed>> */
    public static function comandos(Contexto $contexto, string $item): array
    {
        $origem = self::ler($contexto, $item);
        $comandos = array();
        foreach (self::NOMES as $comando => $nome) {
            $motivo = self::motivo($contexto, $origem, $nome);
            $comandos[] = array('nome' => $comando, 'rotulo' => 'Abrir a ' . $nome) + ($motivo === null ? array() : array('motivo' => $motivo));
        }
        return $comandos;
    }

    /** @return array<string, mixed> */
    public static function abrir(string $comando, Contexto $contexto, string $item): array
    {
        $nome = self::NOMES[$comando];
        $origem = self::ler($contexto, $item);
        $motivo = self::motivo($contexto, $origem, $nome);
        return $motivo !== null ? array('ok' => false, 'geral' => $motivo)
            : array('ok' => true, 'chave' => $item, 'abrir' => array('chave' => (string) $origem[$nome], 'titulo' => $nome, 'rota' => '/fx/imp/' . strtolower($nome) . '/'));
    }

    /** @param array<string, mixed> $origem */
    private static function motivo(Contexto $contexto, array $origem, string $nome): ?string
    {
        return match (true) {
            (int) ($origem[$nome] ?? 0) <= 0 => 'O item não veio de uma ' . $nome . '.',
            !$contexto->pode(($nome === 'PO' ? Compra::Po : Compra::Quotation)->permissao()) => 'Você não tem acesso à ' . $nome . '.',
            default => null,
        };
    }

    /** @return array<string, mixed> */
    private static function ler(Contexto $contexto, string $item): array
    {
        $linhas = $contexto->banco?->consultar(
            "SELECT 'fx_origem_do_item' AS fx_origem, T296_T295_Id AS PO, T294_T293_Id AS Quotation FROM T055 JOIN T075 ON T075_Id = T055_T075_Id"
            . ' LEFT JOIN T296 ON T296_Id = T055_T296_Id LEFT JOIN T294 ON T294_Id = T296_T294_Id WHERE T055_Id = ? AND T075_C004_Id = ?',
            array($item, $contexto->empresa)
        );
        return is_array($linhas) ? ($linhas[0] ?? array()) : array();
    }
}
