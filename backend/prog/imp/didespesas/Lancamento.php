<?php

namespace Fx\Prog\Imp\Didespesas;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Prog\Imp\Di\Regras as DaDi;

/**
 * O que lança e confirma despesas em lote: o pacote (incluirPacoteDespesas, IMP003.php:3264-3352) e a confirmação dos
 * valores (imp003ConfirmaValoresDespesas, grid_func-ajax.php:172-194).
 */
final class Lancamento
{
    public const SEM_PACOTE = 'Escolha o pacote de despesas.';
    public const PACOTE_VAZIO = 'O pacote não tem despesas.';
    public const COM_DOCUMENTO = 'Há despesa com documento anexado. Exclua o documento antes de excluir as despesas.';
    public const SEM_DESPESAS = 'Não há despesa para confirmar.';
    public const SO_MODELO_2 = 'Pacote e confirmação só valem no modelo de cálculo 2. No modelo 1, lance cada despesa com o valor pago.';
    public const FALHA = 'Não foi possível gravar as despesas. Tente de novo.';

    /** As colunas que a despesa copia do valor do pacote, com o mesmo nome depois do prefixo. */
    public const DO_PACOTE = array('Aliquota', 'Flag_Tipo', 'Valor', 'Formula', 'Flag_Soma_Base_IPI', 'Flag_Soma_Base_ICMS', 'Flag_Soma_Base_PIS', 'Flag_Soma_Base_COFINS', 'Flag_Soma_Base_II',
        'Flag_Soma_Custo', 'Flag_Soma_Preco_NFe', 'Flag_Tipo_Rateio', 'Flag_Base_Rateio', 'Flag_ME');

    /** @return array<string, string> */
    public static function pacotes(Contexto $contexto): array
    {
        $linhas = $contexto->banco?->consultar('SELECT D190_Id, D190_Tipo_Despesa FROM D190 ORDER BY D190_Tipo_Despesa');
        return array('' => '') + array_column(is_array($linhas) ? $linhas : array(), 'D190_Tipo_Despesa', 'D190_Id');
    }

    /** O pacote entra depois das despesas que ficam. O Hardness repetia a ordem. */
    public static function pacote(Contexto $contexto, string $di, string $pacote, bool $excluir, bool $confirmado): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !(new DaDi())->pertence($contexto, $di)) {
            return self::recusa(DaDi::SEM_DI);
        }
        if (Regras::modelo($contexto, 'T075_Id = ?', array($di)) !== '2') {
            return self::recusa(self::SO_MODELO_2);
        }
        if (!ctype_digit($pacote)) {
            return array('ok' => false, 'erros' => array('pacote' => self::SEM_PACOTE));
        }
        $valores = self::doPacote($banco, $pacote);
        if (!is_array($valores)) {
            return self::recusa(self::FALHA);
        }
        if ($valores === array()) {
            return array('ok' => false, 'erros' => array('pacote' => self::PACOTE_VAZIO));
        }
        $passos = $excluidas = array();
        if ($excluir) {
            $documentos = $banco->consultar('SELECT T155_Id FROM T155 JOIN T168 ON T168_Id = T155_T168_Id WHERE T168_T075_Id = ? LIMIT 1', array($di));
            if ($documentos !== array()) {
                return self::recusa(is_array($documentos) ? self::COM_DOCUMENTO : self::FALHA);
            }
            $excluidas = $banco->consultar('SELECT * FROM T168 WHERE T168_T075_Id = ?', array($di));
            if (!is_array($excluidas)) {
                return self::recusa(self::FALHA);
            }
            if ($excluidas !== array() && !$confirmado) {
                return array('ok' => false, 'confirmar' => 'Excluir as despesas já lançadas (' . count($excluidas) . ') e incluir o pacote? Não dá para desfazer.');
            }
            foreach ($excluidas as $despesa) {
                $passos[] = array('DELETE FROM T168 WHERE T168_Id = ?', array((string) $despesa['T168_Id']));
            }
        }
        $passos[] = array(
            'INSERT INTO T168 (T168_T075_Id, T168_D190_Id, T168_Descricao, T168_Tipo_Despesa, T168_Tipo, T168_Data, T168_Ordem, T168_' . implode(', T168_', self::DO_PACOTE) . ')'
            . " SELECT ?, D192_D190_Id, IFNULL(D191_Descricao_Despesa, ''), D191_Tipo_Despesa, D191_Tipo, CURDATE(),"
            . ' IFNULL((SELECT MAX(A.T168_Ordem) FROM T168 AS A WHERE A.T168_T075_Id = ?), 0) + ROW_NUMBER() OVER (ORDER BY D192_Ordem, D192_Id), D192_' . implode(', D192_', self::DO_PACOTE)
            . ' FROM D192 LEFT JOIN D191 ON D191_Id = D192_D191_Id WHERE D192_D190_Id = ?',
            array($di, $di, $pacote),
        );
        $resposta = self::gravar($contexto, $di, $passos, 'Despesas incluídas: ' . count($valores) . '.' . self::porFormula(self::formulas($valores)));
        if ($resposta['ok']) {
            self::auditarExclusao($contexto, 'T168', $excluidas);
        }
        return $resposta;
    }

    /** @return array<int, array<string, mixed>>|false */
    public static function doPacote(Conexao $banco, string $pacote): array|false
    {
        return $banco->consultar('SELECT D191_Descricao_Despesa, D192_Flag_Tipo FROM D192 LEFT JOIN D191 ON D191_Id = D192_D191_Id WHERE D192_D190_Id = ? ORDER BY D192_Ordem', array($pacote));
    }

    /**
     * @param array<int, array<string, mixed>> $valores os do pacote
     * @return list<string|null> os nomes das despesas por fórmula
     */
    public static function formulas(array $valores): array
    {
        return array_column(array_filter($valores, static fn (array $v): bool => ($v['D192_Flag_Tipo'] ?? '') === 'F'), 'D191_Descricao_Despesa');
    }

    /** @param array<int, array<string, mixed>> $despesas as linhas da $tabela que saíram */
    public static function auditarExclusao(Contexto $contexto, string $tabela, array $despesas): void
    {
        foreach ($despesas as $despesa) {
            $id = (string) $despesa[$tabela . '_Id'];
            $auditoria = Auditoria::sql('D', $tabela, $id, array_map(static fn ($valor): array => array($valor, null), $despesa), 'DELETE FROM ' . $tabela . ' WHERE ' . $tabela . '_Id = ' . $id, $contexto->usuario, $contexto->ip);
            if ($auditoria !== '') {
                $contexto->banco?->executar($auditoria);
            }
        }
    }

    /**
     * O valor lançado, em reais, vira o confirmado. Diferenças do Hardness: a já confirmada só muda se a pessoa pedir,
     * a em moeda estrangeira sem cotação é recusada (lá valia 1 por 1) e a de fórmula fica para confirmar à mão.
     */
    public static function confirmar(Contexto $contexto, string $di, bool $trocar): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !(new DaDi())->pertence($contexto, $di)) {
            return self::recusa(DaDi::SEM_DI);
        }
        if (Regras::modelo($contexto, 'T075_Id = ?', array($di)) !== '2') {
            return self::recusa(self::SO_MODELO_2);
        }
        $linhas = $banco->consultar('SELECT T168_Descricao, T168_Flag_Tipo, T168_Flag_ME, T168_Cotacao_ME, T168_Valor FROM T168 WHERE T168_T075_Id = ?'
            . ($trocar ? '' : ' AND IFNULL(T168_Valor_Confirmado, 0) = 0') . ' ORDER BY T168_Ordem', array($di));
        if (!is_array($linhas)) {
            return self::recusa(self::FALHA);
        }
        $formulas = array();
        $quantas = 0;
        foreach ($linhas as $l) {
            if (($l['T168_Flag_Tipo'] ?? '') === 'F') {
                $formulas[] = $l['T168_Descricao'];
                continue;
            }
            if (($l['T168_Flag_ME'] ?? '') === 'S' && (float) $l['T168_Valor'] != 0 && (float) $l['T168_Cotacao_ME'] <= 0) {
                return self::recusa('Informe a cotação da despesa ' . $l['T168_Descricao'] . '.');
            }
            $quantas++;
        }
        if ($quantas === 0) {
            return self::recusa(self::SEM_DESPESAS . self::porFormula($formulas));
        }
        return self::gravar($contexto, $di, array(array(
            "UPDATE T168 SET T168_Valor_Confirmado = ROUND(T168_Valor * IF(T168_Flag_ME = 'S', T168_Cotacao_ME, 1), 4) WHERE T168_T075_Id = ? AND IFNULL(T168_Flag_Tipo, '') != 'F'"
            . ($trocar ? '' : ' AND IFNULL(T168_Valor_Confirmado, 0) = 0'),
            array($di),
        )), 'Despesas confirmadas: ' . $quantas . '.' . self::porFormula($formulas));
    }

    /** @param list<string|null> $nomes */
    private static function porFormula(array $nomes): string
    {
        return $nomes === array() ? '' : ' Por fórmula, sem cálculo aqui: ' . implode(', ', $nomes) . '. Informe o valor confirmado delas ou troque por valor fixo.';
    }

    /**
     * Os passos numa transação só. Serve também às despesas da PO.
     *
     * @param list<array{0: string, 1: list<string|null>}> $passos
     */
    public static function gravar(Contexto $contexto, string $chave, array $passos, string $mensagem): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return self::recusa(self::FALHA);
        }
        foreach ($passos as [$sql, $valores]) {
            if ($banco->executar($sql, $valores) === false) {
                $banco->desfazer();
                return self::recusa(self::FALHA);
            }
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return self::recusa(self::FALHA);
        }
        return array('ok' => true, 'chave' => $chave, 'mensagem' => $mensagem);
    }

    private static function recusa(string $motivo): array
    {
        return array('ok' => false, 'geral' => $motivo);
    }
}
