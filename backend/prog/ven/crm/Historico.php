<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Dominio\Usuario\Avatar;
use Fx\Framework\Contexto;

/**
 * O histórico que a janela lista. O pedido usa a T178 (ven002/grid.php:1356). O orçamento
 * não tem tabela própria: a linha de aprovação fica na T178 com a observação T003:{id},
 * e a geração aparece pela T178 do pedido ligado.
 */
final class Historico
{
    /**
     * Mais recente primeiro (ORDER BY T178_Id DESC).
     *
     * @param list<string> $pedidos
     * @return list<array{quando: string, quem: string, texto: string, usuario: int}>|null
     */
    public static function orcamento($banco, string $id, array $pedidos): ?array
    {
        $filtros = array('T178_Observacao = ' . Apoio::texto('T003:' . $id));
        $ids = array_values(array_filter($pedidos, static fn (string $pedido): bool => ctype_digit($pedido)));
        if ($ids !== array()) {
            $filtros[] = 'T178_T005_Id IN (' . implode(', ', $ids) . ')';
        }
        return self::linhas($banco, implode(' OR ', $filtros));
    }

    /** @return list<array{quando: string, quem: string, texto: string, usuario: int}>|null */
    public static function pedido($banco, string $id): ?array
    {
        return self::linhas($banco, 'T178_T005_Id = ' . $id);
    }

    /**
     * Troca o id de quem fez pelo endereço do avatar (ADR 0032), um por pessoa: o ponto da linha
     * do tempo mostra a foto, ou a inicial do nome quando não há foto (ou armazenador).
     *
     * @param list<array{quando: string, quem: string, texto: string, usuario: int}> $eventos
     * @return list<array{quando: string, quem: string, texto: string, avatar: string}>
     */
    public static function comAvatares(Contexto $contexto, array $eventos): array
    {
        $enderecos = array();
        foreach ($eventos as $evento) {
            $usuario = $evento['usuario'];
            if ($usuario > 0 && !array_key_exists($usuario, $enderecos)) {
                $enderecos[$usuario] = Avatar::endereco($contexto, $usuario) ?? '';
            }
        }
        return array_map(static function (array $evento) use ($enderecos): array {
            $avatar = $enderecos[$evento['usuario']] ?? '';
            unset($evento['usuario']);
            $evento['avatar'] = $avatar;
            return $evento;
        }, $eventos);
    }

    /** @return list<array{quando: string, quem: string, texto: string, usuario: int}>|null */
    private static function linhas($banco, string $filtro): ?array
    {
        $linhas = $banco->consultar(
            'SELECT T178_Data AS quando, C007_Primeiro_Nome AS quem, T178_C007_Id AS usuario, T178_Descricao AS texto'
            . ' FROM T178'
            . ' LEFT JOIN C007 AS Quem ON Quem.C007_Id = T178_C007_Id'
            . ' WHERE ' . $filtro
            . ' ORDER BY T178_Id DESC'
        );
        if ($linhas === false) {
            return null;
        }
        return array_map(static fn (array $linha): array => array(
            'quando' => (string) ($linha['quando'] ?? ''),
            'quem' => (string) ($linha['quem'] ?? ''),
            'texto' => (string) ($linha['texto'] ?? ''),
            'usuario' => (int) ($linha['usuario'] ?? 0),
        ), $linhas);
    }
}
