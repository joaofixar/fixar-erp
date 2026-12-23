<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Gravacao;
use Fx\Framework\Pedido;
use Fx\Framework\Tela\Regras as Base;

/**
 * A nota da empresa (C029 21 para abrir, C029 189 para gravar, configuracoes/T013.php:45-65).
 * Finalizada ou cancelada não grava. A alçada 4 ainda muda a data de entrada; a alçada 2 muda o
 * resto enquanto o estoque não finalizou.
 */
final class Regras extends Base
{
    private const DATAS = array('T013_Data_Entrada');

    public function pertence(Contexto $contexto, string $id): bool
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return false;
        }
        $linhas = $contexto->banco->consultar('SELECT T013_Id FROM T013 WHERE T013_Id = ' . $id . ' AND T013_C004_Id = ' . $contexto->empresa);
        return is_array($linhas) && $linhas !== array();
    }

    public function recusa(Contexto $contexto, Pedido $pedido): ?string
    {
        if (!$contexto->pode(189)) {
            return Nota::SEM_PERMISSAO;
        }
        $id = (string) $pedido->acaoId;
        if ($id === '' || !ctype_digit($id)) {
            return null;
        }
        $nota = Nota::daEmpresa($contexto, $id);
        if ($nota === null) {
            return Nota::NAO_ENCONTRADA;
        }
        if (($nota['T013_Flag_Cancelada'] ?? '') === 'S') {
            return Nota::CANCELADA;
        }
        if (($nota['T013_Flag_Travar_Nota'] ?? '') !== 'S') {
            return null;
        }
        if ($contexto->alcada >= 2 && ($nota['T013_Flag_Estoque_Finalizado'] ?? '') !== 'S') {
            return null;
        }
        if ($contexto->alcada >= 4 && self::soDatas($contexto, $pedido, $id)) {
            return null;
        }
        return Nota::FINALIZADA;
    }

    /** A empresa da sessão. O insertAfter da T013 não grava mais nada (T013.php:15-19). */
    public function depoisDeIncluir(Contexto $contexto, string $id): array
    {
        return array('UPDATE T013 SET T013_C004_Id = ' . $contexto->empresa . ' WHERE T013_Id = ' . $id);
    }

    /** O conhecimento (T013.php:21-30) e o nome da transportadora, que o cadastrarNota recebe pronto. */
    public function depoisDeAlterar(Contexto $contexto, string $id): array
    {
        return array(
            'UPDATE T013 LEFT JOIN T084 ON T084_Numero_Conhecimento = T013_Numero_Conhecimento AND T084_D022_Id = T013_D022_Id'
            . ' SET T013_T084_Id = IF(T084_Id IS NULL, 0, T084_Id) WHERE T013_Id = ' . $id,
            'UPDATE T013 LEFT JOIN D022 ON D022_Id = T013_D022_Id'
            . ' SET T013_Nome_Transportadora = COALESCE(D022_Nome_Empresa, T013_Nome_Transportadora) WHERE T013_Id = ' . $id,
        );
    }

    /** Verdadeiro quando o que mudou, fora as datas que a alçada 4 ainda edita, continua igual. */
    private static function soDatas(Contexto $contexto, Pedido $pedido, string $id): bool
    {
        $pares = array_diff_key(
            Gravacao::pares((new Formulario())->definicao($contexto), $pedido->campos, 'T013'),
            array_flip(self::DATAS)
        );
        if ($pares === array()) {
            return true;
        }
        $iguais = array();
        foreach ($pares as $coluna => $valor) {
            $iguais[] = 'COALESCE(' . $coluna . ", '') = COALESCE(" . $valor . ", '')";
        }
        $mudou = $contexto->banco?->consultar('SELECT T013_Id FROM T013 WHERE T013_Id = ' . $id . ' AND NOT (' . implode(' AND ', $iguais) . ')');
        return is_array($mudou) && $mudou === array();
    }
}
