<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Literal;

/**
 * O que os comandos do C.R.M. compartilham: o texto que vai ao SQL e a resposta do contrato
 * de gravação (ok/chave, ou a recusa no campo ou no geral).
 */
final class Apoio
{
    public const FALHA = 'Não foi possível gravar na base local.';
    public const NAO_ACHADO = 'Não encontrado.';
    public const JA_GEROU = 'Este orçamento já gerou pedido.';
    public const ITEM_GEROU = 'Este item já gerou pedido.';
    public const PEDIDO_FECHADO = 'Este pedido já foi faturado ou está cancelado.';

    public static function ok(string $chave): array
    {
        return array('ok' => true, 'chave' => $chave);
    }

    public static function geral(string $mensagem): array
    {
        return array('ok' => false, 'geral' => $mensagem);
    }

    /** @param array<string, string> $erros */
    public static function erros(array $erros): array
    {
        return array('ok' => false, 'erros' => $erros);
    }

    public static function id(mixed $valor): string
    {
        return is_string($valor) && ctype_digit($valor) ? $valor : '';
    }

    /** Vazio vira 0.00. null = não é número. */
    public static function decimal(string $valor): ?string
    {
        $texto = trim($valor);
        if ($texto === '') {
            return '0.00';
        }
        if (str_contains($texto, ',')) {
            $texto = str_replace('.', '', $texto);
            $texto = str_replace(',', '.', $texto);
        }
        if (!is_numeric($texto)) {
            return null;
        }
        return number_format((float) $texto, 2, '.', '');
    }

    public static function texto(string $valor): string
    {
        return Literal::texto($valor);
    }

    /**
     * Roda os SQL numa transação. null = gravou. A string é a falha, já com o desfazer.
     *
     * @param list<string> $passos
     */
    public static function transacao(Conexao $banco, array $passos): ?string
    {
        $banco->iniciar();
        $gerado = '';
        foreach ($passos as $sql) {
            $resultado = $banco->executar($sql);
            if ($resultado === false) {
                $banco->desfazer();
                return self::FALHA;
            }
            if (str_starts_with($sql, 'INSERT') && $gerado === '') {
                $gerado = $resultado;
            }
        }
        $banco->confirmar();
        return null;
    }

    /** @return array{0: string, 1: list<array<string, mixed>>|null} a chave gerada no primeiro INSERT, ou a falha */
    public static function gravar(Conexao $banco, array $passos): array
    {
        $banco->iniciar();
        $gerado = '';
        foreach ($passos as $sql) {
            $resultado = $banco->executar($sql);
            if ($resultado === false) {
                $banco->desfazer();
                return array('', null);
            }
            if ($gerado === '' && str_starts_with($sql, 'INSERT')) {
                $gerado = $resultado;
            }
        }
        $banco->confirmar();
        return array($gerado, array());
    }
}
