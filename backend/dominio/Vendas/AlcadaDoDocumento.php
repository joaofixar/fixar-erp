<?php

namespace Fx\Dominio\Vendas;

use Fx\Dominio\Acesso\Visibilidade;
use Fx\Framework\Banco\Conexao;

/**
 * A alçada de um orçamento (T003) ou pedido (T005) contra a base: lê o que pesa (total, parcelas,
 * prazo médio, portador, desconto, frete e o que foi aprovado), avalia pela Alcada e grava a
 * liberação (0 dentro, 4 fora), a alçada pedida e o motivo, como o VEN001::verificaAlcadaNovo.
 * Aprovar é o VEN005::ven005AprovarOrcamento e o VEN013::ven013AprovarPedido.
 */
final class AlcadaDoDocumento
{
    public const SEM_DOCUMENTO = 'O documento não foi encontrado.';
    public const FALHA = 'Não foi possível conferir a alçada.';
    public const FALHA_APROVAR = 'Não foi possível aprovar.';
    public const APROVOU = 'Aprovou na análise comercial';

    /** As chaves da C031 que a alçada lê. */
    public static function chavesDaConfiguracao(): array
    {
        $chaves = array('usarAlcada', 'obrigatorioGerarParcelaOrcamento', 'precopadraoVendaProduto');
        foreach (array('alcadaVenda_', 'alcadaVendaSupervisor_') as $prefixo) {
            for ($i = 1; $i <= 10; $i++) {
                $n = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                foreach (array('valorInicial', 'valorFinal', 'qtdeParcelas', 'prazoMedio', 'portador') as $campo) {
                    $chaves[] = $prefixo . $campo . $n;
                }
            }
        }
        foreach (array('Minimo', 'Maximo') as $limite) {
            $chaves[] = 'alcadaVendaSupervisor_desconto' . $limite . 'Supervisor';
            $chaves[] = 'alcadaVendaSupervisor_desconto' . $limite . 'SupervisorAVista';
        }
        return $chaves;
    }

    /**
     * Avalia sem gravar (a janela mostra se exige aprovação).
     *
     * @param array<string, string> $config
     * @return array{status: ?string, alcada: ?string, motivo: ?string, motivos: list<string>, fora: bool}|string
     */
    public static function avaliar(Conexao $banco, string $tipo, string $id, int $usuario, array $config): array|string
    {
        $dados = self::dados($banco, $tipo, $id, (string) ($config['precopadraoVendaProduto'] ?? ''));
        if (is_string($dados)) {
            return $dados;
        }
        if ($tipo === 'pedido' && !in_array(trim($dados['situacao']), array('', '0', '13', '14', '15'), true)) {
            // Pedido que já andou (VEN001.php:11618): a alçada não é mais conferida.
            return array('status' => null, 'alcada' => null, 'motivo' => null, 'motivos' => array(), 'fora' => false);
        }
        $perfil = $banco->consultar('SELECT C007_Flag_Vendedor FROM C007 WHERE C007_Id = ?', array($usuario));
        if ($perfil === false) {
            return self::FALHA;
        }
        // Quem aprova qualquer alçada (Acesso\Visibilidade::semLimite) entra como o diretor do legado.
        $letra = Visibilidade::semLimite($banco, $usuario) ? 'D' : (string) ($perfil[0]['C007_Flag_Vendedor'] ?? '');
        return Alcada::avaliar($config, $letra, $dados);
    }

    /**
     * Avalia e grava na base. Devolve o resultado (com fora = exige aprovação) ou a mensagem de erro.
     *
     * @param array<string, string> $config
     * @return array{status: ?string, alcada: ?string, motivo: ?string, motivos: list<string>, fora: bool}|string
     */
    public static function conferir(Conexao $banco, string $tipo, string $id, int $usuario, array $config): array|string
    {
        $resultado = self::avaliar($banco, $tipo, $id, $usuario, $config);
        if (is_string($resultado)) {
            return $resultado;
        }
        $p = $tipo === 'pedido' ? 'T005' : 'T003';
        $sets = array();
        $valores = array();
        foreach (array('status' => 'Flag_Status_Liberacao', 'alcada' => 'Flag_Alcada', 'motivo' => 'Motivo_Pedido_Liberacao') as $chave => $coluna) {
            if ($resultado[$chave] !== null) {
                $sets[] = $p . '_' . $coluna . ' = ?';
                $valores[] = $resultado[$chave];
            }
        }
        if ($sets === array()) {
            return $resultado;
        }
        $valores[] = $id;
        if ($banco->executar('UPDATE ' . $p . ' SET ' . implode(', ', $sets) . ' WHERE ' . $p . '_Id = ?', $valores) === false) {
            return self::FALHA;
        }
        return $resultado;
    }

    /**
     * A aprovação da análise comercial: grava o que foi aprovado (total, desconto, prazo médio,
     * parcelas e portador), a liberação 2 e a linha do histórico. O pedido vai a 14 (Aprovado).
     * Diferença de propósito: o saldo futuro do item do pedido usa T006_D009_Id (o legado usava
     * T004_D009_Id e o UPDATE falhava), e o faturamento automático depois da análise
     * (C031 FaturarPedidoAposAnalisePedido) não roda: o vendedor libera o pedido.
     *
     * @return string|null null quando gravou
     */
    public static function aprovar(Conexao $banco, string $tipo, string $id, int $usuario, string $precoPadrao): ?string
    {
        $dados = self::dados($banco, $tipo, $id, $precoPadrao);
        if (is_string($dados)) {
            return $dados;
        }
        $pedido = $tipo === 'pedido';
        $p = $pedido ? 'T005' : 'T003';
        // VEN005.php:94: o portador só é gravado com uma parcela.
        $portador = $dados['parcelas'] === 1 ? mb_substr($dados['portador'], 0, 60) : '';
        $comum = $p . '_Liberou_Alcada_C007_Id = ?, ' . $p . '_Liberou_Alcada_Data = NOW(), '
            . $p . '_Liberou_Alcada_IPV = ' . $p . '_IPV, '
            . $p . "_Flag_Status_Liberacao = '2', " . $p . "_Motivo_Pedido_Liberacao = '', "
            . $p . '_Liberou_Alcada_Valor_Total = ' . $p . '_Valor_Total, '
            . $p . '_Liberou_Alcada_Prazo_Medio = ?, ' . $p . '_Liberou_Alcada_Desconto = ?, '
            . $p . '_Liberou_Parcelas_Pagamento = ?, ' . $p . '_Liberou_Portador_Pagamento = ?, '
            . $p . "_Flag_Notificacao_Liberacao = 'S'";
        $valores = array($usuario, round($dados['prazoMedio'], 4), round($dados['desconto'], 2), $dados['parcelas'], $portador, $id);
        if ($pedido) {
            $passos = array(
                array('UPDATE T005 SET ' . $comum . ", T005_Flag_Status = '14', T005_Nome_Status = T005_Status_Pedido('14', 1) WHERE T005_Id = ?", $valores),
                array('UPDATE T005A INNER JOIN T005 ON T005_Id = T005A_T005_Id SET T005A_Liberou_Alcada_Frete = T005_Valor_Frete WHERE T005A_T005_Id = ?', array($id)),
                array('UPDATE T006 LEFT JOIN D009 ON D009_Id = T006_D009_Id SET T006_Liberou_Alcada_Saldo_Futuro = IFNULL(D009_Quantidade_Estoque_Liquido, 0) - T006_Quantidade WHERE T006_T005_Id = ?', array($id)),
                array('INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES (?, ?, CURRENT_TIMESTAMP(), ?, \'\')', array($id, $usuario, self::APROVOU)),
            );
        } else {
            $passos = array(
                array('UPDATE T003 SET ' . $comum . ", T003_Flag_PDF_Impresso = 'N', T003_Flag_Status_Orcamento = 'A',"
                    . " T003_Liberou_Alcada_Cortesia_Valor_Total = T003_Valor_Total, T003_Flag_Liberou_Alcada_Cortesia = 'S' WHERE T003_Id = ?", $valores),
                // O gatilho do legado (configuracoes/T003.php:138) leva o A com Perdido F para F.
                array("UPDATE T003 SET T003_Flag_Status_Orcamento = 'F' WHERE T003_Id = ? AND T003_Flag_Perdido = 'F'", array($id)),
                array('UPDATE T003A INNER JOIN T003 ON T003_Id = T003A_T003_Id SET T003A_Liberou_Alcada_Frete = T003_Valor_Frete WHERE T003A_T003_Id = ?', array($id)),
                array('UPDATE T004 LEFT JOIN D009 ON D009_Id = T004_D009_Id SET T004_Liberou_Alcada_Saldo_Futuro = IFNULL(D009_Quantidade_Estoque_Liquido, 0)'
                    . ' - IF(T004_Quantidade_Confirmada > 0, T004_Quantidade_Confirmada, T004_Quantidade) WHERE T004_T003_Id = ?', array($id)),
                // O orçamento não tem histórico próprio: a linha fica na T178 com T003:{id} (Historico).
                array('INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES (0, ?, CURRENT_TIMESTAMP(), ?, ?)', array($usuario, self::APROVOU, 'T003:' . $id)),
            );
        }
        $banco->iniciar();
        foreach ($passos as [$sql, $parametros]) {
            if ($banco->executar($sql, $parametros) === false) {
                $banco->desfazer();
                return self::FALHA_APROVAR;
            }
        }
        $banco->confirmar();
        return null;
    }

    /**
     * O que pesa na alçada, lido da base.
     *
     * @return array<string, mixed>|string
     */
    public static function dados(Conexao $banco, string $tipo, string $id, string $precoPadrao): array|string
    {
        if (!ctype_digit($id)) {
            return self::SEM_DOCUMENTO;
        }
        $pedido = $tipo === 'pedido';
        $p = $pedido ? 'T005' : 'T003';
        $x = $p . 'A';
        $parcela = $pedido ? 'T090' : 'T089';
        $cabecalho = $banco->consultar(
            'SELECT ' . $p . '_Flag_Status_Liberacao AS liberacao, ' . $p . '_Valor_Total AS total,'
            . ' IFNULL(' . $p . '_Liberou_Alcada_Desconto, 0) AS liberadoDesconto, IFNULL(' . $p . '_Liberou_Alcada_Prazo_Medio, 0) AS liberadoPrazo,'
            . ' ' . $p . '_Valor_Frete_Calculado AS freteCalculado, ' . $p . '_Valor_Frete AS freteDigitado,'
            . ' ' . $x . '_Flag_Frete_Requer_Alcada AS freteRequer, ' . $x . '_Flag_Ratear_Frete_Custo AS rateia,'
            . ' IFNULL(' . $x . '_Liberou_Alcada_Frete, 0) AS liberadoFrete, IFNULL(' . $p . '_Valor_Desconto_Manual, 0) AS manual,'
            . ($pedido ? " T005_Flag_Status AS situacao, 0 AS produtos, 0 AS produtosConfirmado, 0 AS totalConfirmado"
                : " '' AS situacao, T003_Valor_Total_Produtos AS produtos, T003_Valor_Total_Produtos_Confirmado AS produtosConfirmado, T003_Valor_Total_Confirmado AS totalConfirmado")
            . ' FROM ' . $p . ' LEFT JOIN ' . $x . ' ON ' . $x . '_' . $p . '_Id = ' . $p . '_Id WHERE ' . $p . '_Id = ?',
            array($id)
        );
        if ($cabecalho === false) {
            return self::FALHA;
        }
        if (!isset($cabecalho[0])) {
            return self::SEM_DOCUMENTO;
        }
        $c = $cabecalho[0];
        $parcelas = $banco->consultar(
            'SELECT COUNT(*) AS n, AVG(' . $parcela . '_Prazos_Dias) AS prazo,'
            . ' (SELECT TRIM(D027_Portador) FROM ' . $parcela . ' AS Primeira LEFT JOIN D027 ON D027_Id = Primeira.' . $parcela . '_D027_Id'
            . ' WHERE Primeira.' . $parcela . '_' . $p . '_Id = ? ORDER BY Primeira.' . $parcela . '_Numero_Parcela LIMIT 1) AS portador'
            . ' FROM ' . $parcela . ' WHERE ' . $parcela . '_' . $p . '_Id = ?',
            array($id, $id)
        );
        if ($parcelas === false) {
            return self::FALHA;
        }
        $desconto = self::desconto($banco, $pedido, $id, $precoPadrao === 'bruto', $c);
        if ($desconto === null) {
            return self::FALHA;
        }
        return array(
            'tipo' => $pedido ? 'pedido' : 'orcamento',
            'situacao' => (string) ($c['situacao'] ?? ''),
            'valorTotal' => (float) ($c['total'] ?? 0),
            'parcelas' => (int) ($parcelas[0]['n'] ?? 0),
            'prazoMedio' => round((float) ($parcelas[0]['prazo'] ?? 0), 2),
            'portador' => (string) ($parcelas[0]['portador'] ?? ''),
            'desconto' => $desconto,
            'freteRequer' => (string) ($c['freteRequer'] ?? '') === 'S',
            'rateiaFrete' => (string) ($c['rateia'] ?? '') === 'S',
            'freteCalculado' => (float) ($c['freteCalculado'] ?? 0),
            'freteDigitado' => (float) ($c['freteDigitado'] ?? 0),
            'liberacao' => trim((string) ($c['liberacao'] ?? '')),
            'liberadoDesconto' => (float) ($c['liberadoDesconto'] ?? 0),
            'liberadoPrazoMedio' => (float) ($c['liberadoPrazo'] ?? 0),
            'liberadoFrete' => (float) ($c['liberadoFrete'] ?? 0),
        );
    }

    /**
     * O percentual de desconto do documento: 1 − (preço praticado ÷ preço original), menos o
     * desconto manual do cabeçalho. VEN001::calculaPercentualDescontoOrcamento (VEN001.php:7211)
     * e VEN002::calculaPercentualDescontoPedido (VEN002.php:4569). O clube de benefícios do
     * legado sempre devolve zero. Sem preço original, zero (o legado parava no PHP 8).
     */
    private static function desconto(Conexao $banco, bool $pedido, string $id, bool $bruto, array $c): ?float
    {
        if ($pedido) {
            $original = $bruto ? 'T006_Valor_Preco_Original_Bruto' : 'T006_Valor_Preco_Original';
            $praticado = $bruto ? 'T006_Valor_Preco_Bruto' : 'T006_Valor_Preco_Sem_Desconto_Unitario';
            $quantidade = 'T006_Quantidade';
            $item = 'T006';
        } else {
            $confirmado = (float) ($bruto ? ($c['totalConfirmado'] ?? 0) : ($c['produtosConfirmado'] ?? 0)) > 0;
            if (!$confirmado && (float) ($bruto ? ($c['total'] ?? 0) : ($c['produtos'] ?? 0)) <= 0) {
                return 0.0;
            }
            $original = $bruto ? 'T004_Valor_Preco_Original_Bruto' : 'T004_Valor_Preco_Original';
            $praticado = $bruto ? 'T004_Valor_Preco_Bruto' : 'T004_Valor_Preco_Unitario';
            $quantidade = $confirmado ? 'T004_Quantidade_Confirmada' : 'T004_Quantidade';
            $item = 'T004';
        }
        $doc = $pedido ? 'T005' : 'T003';
        $linhas = $banco->consultar(
            'SELECT SUM(' . $original . ' * ' . $quantidade . ') AS original, SUM(' . $praticado . ' * ' . $quantidade . ') AS praticado'
            . ' FROM ' . $item . ' WHERE ' . $item . '_' . $doc . '_Id = ?',
            array($id)
        );
        if ($linhas === false) {
            return null;
        }
        $original = (float) ($linhas[0]['original'] ?? 0);
        if ($original <= 0) {
            return 0.0;
        }
        $praticado = (float) ($linhas[0]['praticado'] ?? 0) - (float) ($c['manual'] ?? 0);
        return round((1 - $praticado / $original) * 100, 2);
    }
}
