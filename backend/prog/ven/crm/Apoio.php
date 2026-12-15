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
    public const PEDIDO_FECHADO = 'Este pedido já foi liberado para a expedição ou está cancelado.';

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
                self::registrarFalha($banco, $sql);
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
                self::registrarFalha($banco, $sql);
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

    /**
     * A recusa do banco vai para o log do PHP (o log do contêiner no Coolify), com o começo do
     * SQL: a janela mostra só FALHA, e sem isto não há como saber qual coluna recusou.
     */
    public static function registrarFalha(Conexao $banco, string $sql): void
    {
        error_log('[fx crm] o banco recusou: ' . $banco->erro() . ' | ' . mb_substr(preg_replace('/\s+/', ' ', $sql) ?? $sql, 0, 400));
    }

    /**
     * O texto que cabe na coluna: as tabelas do Hardness são latin1 e o banco roda em modo
     * estrito, então texto maior que a coluna, ou caractere fora do latin1 (reticências, aspas
     * curvas, emoji), faz o UPDATE inteiro falhar. Corta na largura e troca o que não cabe.
     */
    public static function textoCabido(string $valor, int $largura): string
    {
        return self::texto(self::cabido($valor, $largura));
    }

    /** O texto que cabe na coluna latin1, sem aspas: para os comandos com parâmetro (?). */
    public static function cabido(string $valor, int $largura): string
    {
        $latin1 = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $valor);
        $limpo = $latin1 === false ? $valor : (string) iconv('ISO-8859-1', 'UTF-8', $latin1);
        return mb_substr(trim($limpo), 0, $largura);
    }
}
