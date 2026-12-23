<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;

/** A nota da empresa da sessão e a gravação que deixa a T162 para depois do COMMIT. */
final class Nota
{
    /** configuracoes/T013.php:46. */
    public const SEM_PERMISSAO = 'Não possui permissão.';

    /** configuracoes/T013.php:60. */
    public const FINALIZADA = 'Esta nota já foi finalizada';

    /** EST004CancelarNotaEntrada (EST004.php:6222). */
    public const CANCELADA = 'Essa nota fiscal ja foi cancelada';

    public const NAO_ENCONTRADA = 'Nota não encontrada na empresa atual.';
    public const FALHA = 'Não foi possível gravar na base local.';
    public const LEITURA = 'Não foi possível ler a base local. Nada foi gravado.';

    /** @return array<string, mixed>|null */
    public static function daEmpresa(Contexto $contexto, string $id): ?array
    {
        if ($contexto->banco === null || !ctype_digit($id)) {
            return null;
        }
        $linhas = $contexto->banco->consultar(
            "SELECT 'fx_nota' AS fx_origem, T013_Id, T013_Tipo, T013_Numero_Nota_Fiscal, T013_Data_Emissao,"
            . ' T013_Valor_Total, T013_Valor_Total_IPI, T013_Flag_Travar_Nota, T013_Flag_Cancelada,'
            . ' T013_Flag_Estoque_Finalizado, T013_Flag_Financeiro_Finalizado'
            . ' FROM T013 WHERE T013_Id = ' . $id . ' AND T013_C004_Id = ' . $contexto->empresa
        );
        return is_array($linhas) && isset($linhas[0]) ? $linhas[0] : null;
    }

    /**
     * A leitura de que uma gravação depende. A consulta recusada não é "sem linhas": lança, e
     * protegido() devolve a recusa.
     *
     * @return list<array<string, mixed>>
     */
    public static function linhas(?Conexao $banco, string $sql, array $valores = array()): array
    {
        $linhas = $banco?->consultar($sql, $valores);
        if (!is_array($linhas)) {
            throw new \RuntimeException(self::LEITURA);
        }
        return $linhas;
    }

    /** @param array<string, string> $campos */
    public static function inserir(Conexao $banco, string $tabela, array $campos): string|false
    {
        return self::semEstrito(
            $banco,
            'INSERT INTO ' . $tabela . ' (' . implode(', ', array_keys($campos)) . ') VALUES (' . implode(', ', array_fill(0, count($campos), '?')) . ')',
            array_values($campos)
        );
    }

    /**
     * A inclusão em NO_ENGINE_SUBSTITUTION, como o Hardness (ADR 0044): a T001, a T013, a T014, a T015 e a D024 têm
     * coluna obrigatória sem padrão, e o vazio num número (o ICMS do item isento) vira 0.
     *
     * @param list<string> $valores
     */
    public static function semEstrito(Conexao $banco, string $sql, array $valores): string|false
    {
        $modo = $banco->consultar('SELECT @@SESSION.sql_mode AS Modo');
        if ($modo === false || $banco->executar("SET SESSION sql_mode = 'NO_ENGINE_SUBSTITUTION'") === false) {
            return false;
        }
        $id = $banco->executar($sql, $valores);
        return $banco->executar('SET SESSION sql_mode = ?', array((string) ($modo[0]['Modo'] ?? ''))) === false ? false : $id;
    }

    /**
     * @param callable(): (array<string, mixed>|null) $comando
     * @return array<string, mixed>|null
     */
    public static function protegido(callable $comando): ?array
    {
        try {
            return $comando();
        } catch (\RuntimeException) {
            return array('ok' => false, 'geral' => self::LEITURA);
        }
    }

    /** Travada ou cancelada. A alçada que ainda edita fica na Regras (T013.php:54-60). */
    public static function travada(array $nota): ?string
    {
        if (($nota['T013_Flag_Cancelada'] ?? '') === 'S') {
            return self::CANCELADA;
        }
        return ($nota['T013_Flag_Travar_Nota'] ?? '') === 'S' ? self::FINALIZADA : null;
    }

    /**
     * @param list<string> $sql
     * @param list<array{0: string, 1: string, 2: string|int, 3: array<string, array{0: mixed, 1: mixed}>}> $auditorias o id inteiro é o índice em $sql do INSERT que o gerou
     * @return array{ok: bool, geral?: string}
     */
    public static function gravar(Contexto $contexto, array $sql, array $auditorias = array()): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return array('ok' => false, 'geral' => self::FALHA);
        }
        $ids = array();
        foreach ($sql as $passo) {
            $ids[] = $gravado = $banco->executar($passo);
            if ($gravado === false) {
                $banco->desfazer();
                return array('ok' => false, 'geral' => self::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return array('ok' => false, 'geral' => self::FALHA);
        }
        foreach ($auditorias as [$acao, $tabela, $id, $alterados]) {
            $registro = Auditoria::sql($acao, $tabela, is_int($id) ? (string) $ids[$id] : $id, $alterados, implode('; ', $sql), $contexto->usuario, $contexto->ip);
            if ($registro !== '') {
                $banco->executar($registro);
            }
        }
        return array('ok' => true);
    }
}
