<?php

namespace Fx\Prog\Ven\Crm;

use Fx\Framework\Contexto;

/**
 * As filas da análise comercial (alçadas): Análise de Orçamento (ven005, C029 18) e Análise de
 * Pedido (ven013, C029 99), nas telas ven/analiseorcamento e ven/analisepedido.
 *
 * Quem vê a fila: o usuário com C007_Flag_Vendedor 'D' vê todas as alçadas; os outros, só a
 * alçada igual à sua (ven005/grid.php:63 e ven013/grid.php:62). O orçamento está na fila com
 * T003_Flag_Status_Liberacao 1 e não perdido; o pedido, com T005_Flag_Status 13 (Analise Com.).
 *
 * Negar é nativo (VEN005::ven005NaoLiberarOrcamento e VEN013::ven013NaoLiberarPedido), com o
 * motivo obrigatório. Aprovar confere aqui e segue no navegador pela rota do legado
 * (continuar, docs/adr/0037): o desconto do orçamento passa pelo clube de benefícios
 * (VEN001::calculaPercentualDescontoOrcamento) e o pedido pode ser faturado na hora
 * (C031 FaturarPedidoAposAnalisePedido), regras que ainda não migraram (docs/adr/0038).
 */
final class Analise
{
    public const ORCAMENTO = 'orcamento';
    public const PEDIDO = 'pedido';

    public const APROVAR = 'aprovarMarcados';
    public const NEGAR = 'negarMarcados';
    /** Depois da ponte com o VEN005 (que não escreve na T178): a linha do histórico. */
    public const REGISTRAR = 'registrarAprovacao';
    public const APROVOU = 'Aprovou na análise comercial';
    public const CONTINUACAO = array(
        self::ORCAMENTO => 'aprovar-orcamento-legado',
        self::PEDIDO => 'aprovar-pedido-legado',
    );
    /** A C029 de cada fila no menu. */
    public const PERMISSAO = array(self::ORCAMENTO => 18, self::PEDIDO => 99);

    public const MOTIVO = 'Preencha o campo Motivo.';
    public const FORA_DA_FILA = 'saiu da análise ou é de outra alçada. Atualize a tela.';
    /** O motivo cabe no aviso do vendedor e no histórico; a coluna é text. */
    public const MOTIVO_MAXIMO = 500;

    /** A alçada de quem está na sessão (C007_Flag_Vendedor). null = não leu. 'D' = todas. */
    public static function alcada(Contexto $contexto): ?string
    {
        if ($contexto->banco === null || $contexto->usuario <= 0) {
            return null;
        }
        $linhas = $contexto->banco->consultar('SELECT C007_Flag_Vendedor FROM C007 WHERE C007_Id = ' . (int) $contexto->usuario);
        if (!is_array($linhas) || !isset($linhas[0])) {
            return null;
        }
        return (string) ($linhas[0]['C007_Flag_Vendedor'] ?? '');
    }

    /**
     * O pedaço do WHERE que põe o documento na fila desta sessão. Sem a alçada lida, nada entra.
     */
    public static function naFila(Contexto $contexto, string $tipo): string
    {
        $alcada = self::alcada($contexto);
        if ($alcada === null) {
            return '1 = 0';
        }
        $tabela = $tipo === self::PEDIDO ? 'T005' : 'T003';
        $partes = array($tabela . '_C004_Id = ' . (int) $contexto->empresa);
        if ($alcada !== 'D') {
            $partes[] = $tabela . '_Flag_Alcada = ' . Apoio::texto($alcada);
        }
        if ($tipo === self::PEDIDO) {
            $partes[] = "T005_Flag_Status = '13'";
        } else {
            $partes[] = "T003_Flag_Perdido != 'S'";
            $partes[] = "T003_Flag_Status_Liberacao = '1'";
        }
        return implode(' AND ', $partes);
    }

    /** O documento está na fila desta sessão. */
    public static function pertence(Contexto $contexto, string $tipo, string $id): bool
    {
        if (!ctype_digit($id) || $contexto->banco === null || $contexto->empresa <= 0) {
            return false;
        }
        $tabela = $tipo === self::PEDIDO ? 'T005' : 'T003';
        $linhas = $contexto->banco->consultar(
            'SELECT ' . $tabela . '_Id FROM ' . $tabela . ' WHERE ' . $tabela . '_Id = ' . $id . ' AND ' . self::naFila($contexto, $tipo)
        );
        return is_array($linhas) && isset($linhas[0]);
    }

    /** Os comandos da lista: Aprovar e Negar nas linhas marcadas, como as colunas do legado. */
    public static function comandosDaLista(string $tipo): array
    {
        $documento = $tipo === self::PEDIDO ? 'pedido' : 'orçamento';
        return array(
            array(
                'nome' => self::APROVAR,
                'rotulo' => 'Aprovar',
                'onde' => 'selecao',
                'permissao' => self::PERMISSAO[$tipo],
            ),
            array(
                'nome' => self::NEGAR,
                'rotulo' => 'Negar',
                'onde' => 'selecao',
                'perigo' => true,
                'permissao' => self::PERMISSAO[$tipo],
                'descricao' => 'O vendedor vê o motivo no ' . $documento . '.',
                'campos' => array(
                    array('id' => 'motivo', 'rotulo' => 'Motivo', 'tipo' => 'area', 'valor' => '', 'obrigatorio' => true, 'maximo' => self::MOTIVO_MAXIMO),
                ),
            ),
        );
    }

    public static function executar(string $tipo, string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome === self::REGISTRAR && $tipo === self::ORCAMENTO) {
            return self::registrarAprovacao($contexto, $dados);
        }
        if ($nome !== self::APROVAR && $nome !== self::NEGAR) {
            return null;
        }
        if ($contexto->banco === null || $contexto->empresa <= 0 || $contexto->usuario <= 0) {
            return Apoio::geral(Apoio::FALHA);
        }
        $chaves = array();
        foreach (is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array() as $chave) {
            $chave = Apoio::id($chave);
            if ($chave === '') {
                return Apoio::geral(Apoio::NAO_ACHADO);
            }
            $chaves[] = $chave;
        }
        if ($chaves === array()) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        // O Servico\Json já conferiu pela Regras::pertence; aqui de novo, porque outro analista
        // pode ter decidido entre a lista e o clique.
        $rotulo = $tipo === self::PEDIDO ? 'Pedido ' : 'Orçamento ';
        foreach ($chaves as $chave) {
            if (!self::pertence($contexto, $tipo, $chave)) {
                return Apoio::geral($rotulo . $chave . ' ' . self::FORA_DA_FILA);
            }
        }
        if ($nome === self::APROVAR) {
            return array(
                'ok' => true,
                'chave' => $chaves[0],
                'continuar' => array('nome' => self::CONTINUACAO[$tipo], 'chaves' => $chaves),
            );
        }
        $motivo = trim((string) ($dados['motivo'] ?? ''));
        if ($motivo === '') {
            return Apoio::erros(array('motivo' => self::MOTIVO));
        }
        $passos = array();
        foreach ($chaves as $chave) {
            $passos = array_merge($passos, self::negacao($tipo, $contexto, $chave, $motivo));
        }
        $gravou = Apoio::gravar($contexto->banco, $passos);
        if ($gravou[1] === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok($chaves[0]);
    }

    /**
     * A aprovação do orçamento no histórico (T178 com a observação T003:{id}, como o Pedir
     * aprovação). O VEN005 grava a decisão só na T003, e a liberação muda depois (a alçada é
     * conferida de novo no Gerar Pedido): a linha guarda quem e quando para sempre. Só grava o
     * que a base confirma (liberação 2 por quem está na sessão) e uma vez por aprovação.
     */
    private static function registrarAprovacao(Contexto $contexto, array $dados): array
    {
        if ($contexto->banco === null || $contexto->empresa <= 0 || $contexto->usuario <= 0) {
            return Apoio::geral(Apoio::FALHA);
        }
        if (!$contexto->pode(self::PERMISSAO[self::ORCAMENTO])) {
            return Apoio::geral(Apoio::FALHA);
        }
        $passos = array();
        foreach (explode(',', (string) ($dados['chave'] ?? '')) as $chave) {
            $id = Apoio::id(trim($chave));
            if ($id === '') {
                continue;
            }
            $observacao = Apoio::texto('T003:' . $id);
            $passos[] = 'INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao)'
                . ' SELECT 0, T003_Liberou_Alcada_C007_Id, T003_Liberou_Alcada_Data, ' . Apoio::texto(self::APROVOU) . ', ' . $observacao
                . ' FROM T003 WHERE T003_Id = ' . $id . ' AND T003_C004_Id = ' . (int) $contexto->empresa
                . " AND T003_Flag_Status_Liberacao = '2' AND T003_Liberou_Alcada_C007_Id = " . (int) $contexto->usuario
                . ' AND NOT EXISTS (SELECT 1 FROM T178 WHERE T178_Observacao = ' . $observacao
                . ' AND T178_Data = T003_Liberou_Alcada_Data AND T178_Descricao = ' . Apoio::texto(self::APROVOU) . ')';
        }
        if ($passos === array()) {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        $gravou = Apoio::gravar($contexto->banco, $passos);
        if ($gravou[1] === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok('');
    }

    /** @return list<string> */
    private static function negacao(string $tipo, Contexto $contexto, string $id, string $motivo): array
    {
        $usuario = (int) $contexto->usuario;
        $texto = Apoio::textoCabido($motivo, self::MOTIVO_MAXIMO);
        if ($tipo === self::PEDIDO) {
            // VEN013::ven013NaoLiberarPedido: status 15 (Negado), liberação 3 e a linha da T178.
            $historico = Apoio::textoCabido('Pedido <b>NEGADO</b> na análise comercial. <b>Motivo:</b> ' . $motivo, 1000);
            return array(
                'UPDATE T005 SET T005_Liberou_Alcada_C007_Id = ' . $usuario . ', T005_Liberou_Alcada_Data = NOW(),'
                    . " T005_Flag_Status = '15', T005_Nome_Status = T005_Status_Pedido('15', 1),"
                    . ' T005_Liberou_Alcada_IPV = 0, T005_Liberou_Alcada_Prazo_Medio = 0, T005_Liberou_Alcada_Desconto = 0,'
                    . " T005_Flag_Status_Liberacao = '3', T005_Liberou_Alcada_Observacao_Nao_Liberado = " . $texto . ','
                    . " T005_Flag_Notificacao_Liberacao = 'N'"
                    . ' WHERE T005_Id = ' . $id . ' AND T005_C004_Id = ' . (int) $contexto->empresa,
                'UPDATE T005A SET T005A_Liberou_Alcada_Frete = 0 WHERE T005A_T005_Id = ' . $id,
                'INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES ('
                    . $id . ', ' . $usuario . ', CURRENT_TIMESTAMP(), ' . $historico . ", '')",
            );
        }
        // VEN005::ven005NaoLiberarOrcamento: situação N (Negado), liberação 3, PDF a imprimir de novo.
        return array(
            'UPDATE T003 SET T003_Liberou_Alcada_C007_Id = ' . $usuario . ', T003_Liberou_Alcada_Data = NOW(),'
                . " T003_Flag_PDF_Impresso = 'N', T003_Flag_Status_Orcamento = 'N',"
                . ' T003_Liberou_Alcada_IPV = 0, T003_Liberou_Alcada_Prazo_Medio = 0, T003_Liberou_Alcada_Desconto = 0,'
                . ' T003_Liberou_Alcada_Observacao_Nao_Liberado = ' . $texto . ','
                . " T003_Flag_Status_Liberacao = '3', T003_Flag_Notificacao_Liberacao = 'N'"
                . ' WHERE T003_Id = ' . $id . ' AND T003_C004_Id = ' . (int) $contexto->empresa,
            'UPDATE T003A SET T003A_Liberou_Alcada_Frete = 0 WHERE T003A_T003_Id = ' . $id,
            // O orçamento não tem histórico próprio: a linha fica na T178 com T003:{id} (Historico).
            'INSERT INTO T178 (T178_T005_Id, T178_C007_Id, T178_Data, T178_Descricao, T178_Observacao) VALUES (0, '
                . $usuario . ', CURRENT_TIMESTAMP(), '
                . Apoio::textoCabido('Negou na análise comercial. Motivo: ' . $motivo, 1000) . ', '
                . Apoio::texto('T003:' . $id) . ')',
        );
    }

    /** O tipo de documento pelo Flag_ACP, como a coluna Doc do ven005 e do ven013. */
    public static function doc(string $tabela): string
    {
        $c = $tabela . '_Flag_ACP';
        return "CASE $c WHEN '1' THEN 'NF' WHEN '2' THEN 'Romaneio' WHEN '3' THEN 'ACP' WHEN '5' THEN 'D1' WHEN '6' THEN 'NFe' ELSE 'CF' END";
    }

    /**
     * O que a janela do C.R.M. pergunta na análise: o documento, só para leitura, e o anexo. O
     * vínculo do orçamento abre o pedido, e o do pedido, o orçamento; os dois servem às duas filas.
     */
    public static function consulta(string $nome, Contexto $contexto, array $dados): ?array
    {
        return match ($nome) {
            'documento' => self::documento($contexto, (string) ($dados['tipo'] ?? ''), (string) ($dados['id'] ?? '')),
            'arquivo' => Anexos::abrir($contexto, $dados),
            default => null,
        };
    }

    /**
     * O documento na janela do C.R.M., só para ler: a análise decide pela lista, e quem analisa
     * pode não ter a permissão de Orçamentos (14) para gravar.
     */
    public static function documento(Contexto $contexto, string $tipo, string $id): ?array
    {
        $documento = Documentos::documento($contexto, $tipo, $id);
        if (!is_array($documento) || isset($documento['erro'])) {
            return $documento;
        }
        $motivo = 'Na análise o documento é só para leitura. Aprove ou negue pela lista.';
        foreach (array('gravar', 'editarItens', 'gerar', 'aprovar', 'liberar', 'separar') as $acao) {
            unset($documento[$acao]);
        }
        $documento['gravar'] = array('permitido' => false, 'motivo' => $motivo);
        $documento['editarItens'] = array('permitido' => false, 'motivo' => $motivo);
        $documento['gerar'] = array('permitido' => false, 'motivo' => $motivo);
        // A janela tira o que edita (crm.tsx, somenteLeitura).
        $documento['somenteLeitura'] = true;
        return $documento;
    }
}
