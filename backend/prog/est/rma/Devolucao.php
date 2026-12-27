<?php

namespace Fx\Prog\Est\Rma;

use Fx\Dominio\Fiscal\GeracaoDaDevolucao;
use Fx\Framework\Contexto;

/**
 * O botão Gerar nota de devolução das duas origens, no RMA e na Nota de Devolução de Vendas: confere
 * (ven003/grid_func-ajax.php:507-604) e gera (GeracaoDaDevolucao, ADR 0071).
 * ValidarRNC do Hardness devolve sempre verdadeiro (VEN003.php:209-211).
 */
final class Devolucao
{
    public const SEM_QUANTIDADE = 'Preencha a quantidade dos produtos que serão devolvidos.';

    public const CLIENTES = 'Notas fiscais com clientes diferentes! As notas devem ser do mesmo cliente.';

    /** O comando da lista, com os campos da janela do Hardness (ven003/form.php:4215-4276 e 4700-4730). */
    public static function comando(Contexto $contexto, bool $recebida): array
    {
        $cfops = array('' => 'A vinculada à CFOP de cada item');
        $linhas = $contexto->banco?->consultar("SELECT D006_Id, D006_Codigo_CFOP, D006_Descricao FROM D006 WHERE D006_Flag_Venda_Compra_Outros IN ('DV', 'DC')"
            . " AND IFNULL(D006_Flag_Inativo, 'N') != 'S'" . ($recebida ? " AND D006_Flag_Entrada_Saida = 'S'" : '') . ' ORDER BY D006_Codigo_CFOP, D006_Descricao /* fx_devolucao_cfop */');
        foreach (is_array($linhas) ? $linhas : array() as $linha) {
            $cfops[(string) ($linha['D006_Id'] ?? '')] = ($linha['D006_Codigo_CFOP'] ?? '') . ' - ' . ($linha['D006_Descricao'] ?? '');
        }
        $campos = array(
            array('id' => 'nota', 'rotulo' => 'Nota fiscal', 'tipo' => 'texto', 'obrigatorio' => true),
            array('id' => 'cliente', 'rotulo' => 'Destinatário (vazio: o da nota)', 'tipo' => 'busca', 'busca' => 'cad/clientes'),
            array('id' => 'cfop', 'rotulo' => 'CFOP', 'tipo' => 'escolha', 'opcoes' => $cfops),
            array('id' => 'presenca', 'rotulo' => 'Indicador de presença', 'tipo' => 'escolha', 'opcoes' => GeracaoDaDevolucao::PRESENCAS, 'obrigatorio' => true),
        );
        if ($recebida) {
            $campos[1]['busca'] = 'cad/fornecedores';
            $campos[] = array('id' => 'ipi', 'rotulo' => 'IPI como IPI devolvido', 'tipo' => 'escolha', 'opcoes' => array('N' => 'Não', 'S' => 'Sim'), 'valor' => 'N');
            $campos[] = array('id' => 'locacao', 'rotulo' => 'Locação de saída', 'tipo' => 'texto');
        }
        return array('nome' => 'gerar', 'rotulo' => 'Gerar nota de devolução', 'onde' => 'lista', 'campos' => $campos);
    }

    /** @return array{ok: bool, geral?: string, chave?: string, mensagem?: string} */
    public static function gerar(Contexto $contexto, array $dados, bool $recebida): array
    {
        $conferida = self::conferir($contexto, (string) ($dados['nota'] ?? ''), $recebida);
        if (!$conferida['ok']) {
            return $conferida;
        }
        $c031 = array();
        foreach (GeracaoDaDevolucao::CONFIGURACAO as $chave) {
            $c031[$chave] = (string) $contexto->configuracao($chave);
        }
        $gerou = GeracaoDaDevolucao::gerar($contexto->banco, $recebida, $conferida['notas'], $contexto->empresa, array(
            'cliente' => trim((string) ($dados['cliente'] ?? '')), 'cfop' => trim((string) ($dados['cfop'] ?? '')), 'presenca' => (string) ($dados['presenca'] ?? ''),
            'ipiDevolucao' => ($dados['ipi'] ?? '') === 'S', 'locacao' => (string) ($dados['locacao'] ?? ''),
        ), $c031);
        if (!$gerou['ok']) {
            return array('ok' => false, 'geral' => $gerou['motivo']);
        }
        return array('ok' => true, 'chave' => $gerou['nota'], 'mensagem' => $gerou['numero'] === ''
            ? 'Nota de devolução gerada. O número sai ao finalizar, em Notas Fiscais.'
            : 'Nota Fiscal ' . $gerou['numero'] . ' gerada com sucesso! Finalize em Notas Fiscais.');
    }

    /** @return array{ok: bool, geral?: string, notas?: list<string>} */
    private static function conferir(Contexto $contexto, string $nota, bool $recebida): array
    {
        $banco = $contexto->banco;
        $nota = trim($nota);
        if ($banco === null || $nota === '') {
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        $linhas = $banco->consultar(self::itens($recebida), array($nota, (string) $contexto->empresa));
        if (!is_array($linhas) || $linhas === array()) {
            return array('ok' => false, 'geral' => self::SEM_QUANTIDADE);
        }
        $cliente = null;
        foreach ($linhas as $linha) {
            if (!is_array($linha)) {
                continue;
            }
            $deste = (string) ($linha['D024_Id'] ?? '');
            if ($cliente === null) {
                $cliente = $deste;
            } elseif ($cliente !== $deste) {
                return array('ok' => false, 'geral' => self::CLIENTES);
            }
            $item = (string) ($linha[$recebida ? 'T014_Id' : 'T008_Id'] ?? '');
            $saldo = $banco->consultar(self::jaGerada($recebida), array($item));
            $ja = is_array($saldo) && isset($saldo[0]) ? ($saldo[0]['quantidadeJaGerada'] ?? null) : null;
            if ($ja === null || $ja === '') {
                continue;
            }
            $origem = (float) ($linha[$recebida ? 'T014_Quantidade' : 'T008_Quantidade'] ?? 0);
            $devolvendo = (float) ($linha[$recebida ? 'T014_Quantidade_Devolucao' : 'T008_Quantidade_Devolucao'] ?? 0);
            if ($origem - (float) $ja - $devolvendo < 0) {
                $codigo = (string) ($linha['D001_Codigo_Produto'] ?? '');
                $notas = (string) (is_array($saldo[0] ?? null) ? ($saldo[0]['notas'] ?? '') : '');
                return array('ok' => false, 'geral' => "A quantidade total do código {$codigo} ultrapassou a quantidade da nota de origem Já geradas as notas {$notas} com quantidade total de {$ja}.");
            }
        }
        return array('ok' => true, 'notas' => array_values(array_unique(array_map(static fn (array $l): string => (string) ($l['Nota'] ?? ''), $linhas))));
    }

    private static function itens(bool $recebida): string
    {
        if ($recebida) {
            return 'SELECT T014_Id, T013_Id AS Nota, T014_Quantidade, T014_Quantidade_Devolucao, T013_D024_Id AS D024_Id, D001_Codigo_Produto'
                . ' FROM T014'
                . ' LEFT JOIN D009 ON D009_Id = T014_D009_Id'
                . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
                . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
                . ' LEFT JOIN T013 ON T013_Id = T014_T013_Id'
                . " WHERE T013_Numero_Nota_Fiscal = ? AND T013_C004_Id = ? AND T013_Flag_Cancelada != 'S'"
                . ' AND T014_Quantidade_Devolucao > 0';
        }
        return 'SELECT T008_Id, T007_Id AS Nota, T008_Quantidade, T008_Quantidade_Devolucao, T007_D024_Id AS D024_Id, D001_Codigo_Produto'
            . ' FROM T008'
            . ' LEFT JOIN D009 ON D009_Id = T008_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id'
            . ' LEFT JOIN T007 ON T007_Id = T008_T007_Id'
            . " WHERE T007_Numero_Nota_Fiscal = ? AND T007_C004_Id = ? AND T007_Flag_Cancelada != 'S'"
            . ' AND T008_Quantidade_Devolucao > 0';
    }

    private static function jaGerada(bool $recebida): string
    {
        $ligacao = $recebida ? 'T008_T014_Id = ?' : 'T008_T008_Id = ?';
        $extra = $recebida ? " AND T007_Flag_Inutilizado != 'S'" : '';
        return 'SELECT SUM(T008_Quantidade) AS quantidadeJaGerada, GROUP_CONCAT(T007_Numero_Nota_Fiscal SEPARATOR \', \') AS notas'
            . ' FROM T008 LEFT JOIN T007 ON T007_Id = T008_T007_Id'
            . " WHERE {$ligacao} AND T007_Flag_Cancelada != 'S'{$extra} /* fx_devolucao_saldo */";
    }
}
