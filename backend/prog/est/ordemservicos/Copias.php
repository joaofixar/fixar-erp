<?php

namespace Fx\Prog\Est\Ordemservicos;

use Fx\Framework\Contexto;
use Fx\Framework\Literal;

/**
 * A cópia do cadastro de serviço para a OC: D113 vira T148 e D114 vira T149
 * (EST016::insereServico, EST016.php:1086-1117, e o mesmo trecho depois do D135, 3037-3062).
 * O veículo (T231, 1119-1137) fica de fora: o formulário não tem T230_D116_Id, como na cotação.
 */
final class Copias
{
    /** Processos e materiais do D112 para o serviço $servico, que já existe. */
    public static function doCadastro(Contexto $contexto, string $servico, string $d112): array
    {
        if (!ctype_digit($servico) || !ctype_digit($d112)) {
            return array();
        }
        return array_merge(
            self::processos($contexto, Literal::texto($servico), $d112),
            self::materiais($contexto, Literal::texto($servico), $d112),
        );
    }

    /**
     * Serviços do produto (EST016.php:2970-3062). $item é o T225 recém-incluído. O id do T230 ainda
     * não existe quando este SQL é montado: os filhos usam @fx_t230, gravado logo depois do INSERT.
     *
     * @return list<string>
     */
    public static function doProduto(Contexto $contexto, string $ordem, string $item, string $produto): array
    {
        if (!ctype_digit($ordem) || !ctype_digit($item) || !ctype_digit($produto) || $contexto->banco === null) {
            return array();
        }
        // A marca fx_servico_produto isola esta consulta das outras que também leem D009.
        $linhas = $contexto->banco->consultar(
            "SELECT D001_Id, 'fx_servico_produto' AS fx_origem FROM D009"
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id WHERE D009_Id = ' . $produto
        );
        $d001 = (string) (is_array($linhas) ? ($linhas[0]['D001_Id'] ?? '') : '');
        if (!ctype_digit($d001)) {
            return array();
        }
        $servicos = $contexto->banco->consultar(
            'SELECT D135_D112_Id, D112_D110_Id, D112_Titulo, D112_Descricao, D112_Tempo_Estimado, D112_Valor_Unitario'
            . ' FROM D135 LEFT JOIN D112 ON D112_Id = D135_D112_Id WHERE D135_D001_Id = ' . $d001
        );
        if (!is_array($servicos)) {
            return array();
        }
        $sql = array();
        foreach ($servicos as $linha) {
            if (!is_array($linha) || !array_key_exists('D135_D112_Id', $linha)) {
                continue;
            }
            $d112 = (string) $linha['D135_D112_Id'];
            if (!ctype_digit($d112)) {
                continue;
            }
            $sql[] = 'INSERT INTO T230 (T230_T224_Id, T230_D112_Id, T230_D110_Id, T230_T225_Id, T230_Titulo, T230_Descricao,'
                . ' T230_Tempo_Estimado, T230_Quantidade, T230_Status, T230_Valor_Unitario, T230_Valor_Total) VALUES ('
                . Literal::texto($ordem) . ', ' . Literal::texto($d112) . ', ' . self::texto($linha['D112_D110_Id'] ?? '') . ', '
                . Literal::texto($item) . ', ' . self::texto($linha['D112_Titulo'] ?? '') . ', ' . self::texto($linha['D112_Descricao'] ?? '') . ', '
                . self::texto($linha['D112_Tempo_Estimado'] ?? '') . ", '1', 'P', "
                . self::texto($linha['D112_Valor_Unitario'] ?? '') . ', ' . self::texto($linha['D112_Valor_Unitario'] ?? '') . ')';
            $filhos = array_merge(self::processos($contexto, '@fx_t230', $d112), self::materiais($contexto, '@fx_t230', $d112));
            if ($filhos !== array()) {
                $sql[] = 'SET @fx_t230 = LAST_INSERT_ID()';
                array_push($sql, ...$filhos);
            }
        }
        return $sql;
    }

    /** @return list<string> */
    private static function processos(Contexto $contexto, string $servicoSql, string $d112): array
    {
        $linhas = $contexto->banco?->consultar('SELECT D113_Titulo, D113_Descricao FROM D113 WHERE D113_D112_Id = ' . $d112);
        if (!is_array($linhas)) {
            return array();
        }
        $sql = array();
        foreach ($linhas as $linha) {
            if (!is_array($linha) || !array_key_exists('D113_Titulo', $linha)) {
                continue;
            }
            $sql[] = 'INSERT INTO T148 (T148_T230_Id, T148_Titulo, T148_Descricao) VALUES ('
                . $servicoSql . ', ' . self::texto($linha['D113_Titulo'] ?? '') . ', ' . self::texto($linha['D113_Descricao'] ?? '') . ')';
        }
        return $sql;
    }

    /** @return list<string> */
    private static function materiais(Contexto $contexto, string $servicoSql, string $d112): array
    {
        $linhas = $contexto->banco?->consultar('SELECT D114_D037_Id, D114_D009_Id, D114_Quantidade FROM D114 WHERE D114_D112_Id = ' . $d112);
        if (!is_array($linhas)) {
            return array();
        }
        $sql = array();
        foreach ($linhas as $linha) {
            if (!is_array($linha) || !array_key_exists('D114_D009_Id', $linha)) {
                continue;
            }
            $sql[] = 'INSERT INTO T149 (T149_D037_Id, T149_D009_Id, T149_T230_Id, T149_Quantidade) VALUES ('
                . self::texto($linha['D114_D037_Id'] ?? '') . ', ' . self::texto($linha['D114_D009_Id'] ?? '') . ', '
                . $servicoSql . ', ' . self::texto($linha['D114_Quantidade'] ?? '') . ')';
        }
        return $sql;
    }

    private static function texto(mixed $valor): string
    {
        return Literal::texto((string) $valor);
    }
}
