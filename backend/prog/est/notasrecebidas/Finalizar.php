<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Literal;

/**
 * Finalizar, reprocessar, cancelar, reverter e excluir a nota recebida (EST004.php).
 * Compras trava a nota; o estoque e o financeiro recusam sem essa trava.
 *
 * shortcut: o demonstrativo de custo e o recálculo unitário dos impostos (EST004.php:8258) copiam
 * os valores já gravados no item. Subir quando a finalização precisar montar o demonstrativo na hora.
 * shortcut: CAD002::D001_reprocessa_historico (CAD002.php:1159) não entra. O cancelamento marca o
 * histórico como cancelado e o reprocesso marca D009A para o processo automático.
 * shortcut: conferenciaMateriais (EST004.php:89) nesta base não recusa.
 */
final class Finalizar
{
    public const PRE_CADASTRO = 'Cliente está em Pré Cadastro, complete o cadastro e tente novamente';
    public const SEM_NATUREZA = 'Não foi selecionada a natureza da operação no cabeçalho da nota. Verifique!';
    public const SEM_QUANTIDADE = 'Existem ítens sem quantidade. Verfifique!';
    public const D009 = 'Existem itens com o D009 incorreto. Por favor, avise o suporte técnico';
    public const SEM_OC = 'Nota fiscal de compra e existem itens não vinculados a ordem de compra, verifique!';
    public const SEM_OC_TRANSFERENCIA = 'Nota de transferência entre empresas e existem itens não vinculados a ordem de compra, verifique!';
    public const DIVERGENCIA = 'Existem ítens com divergência e sem autorização. Verfifique!';
    public const ITEM_PRE = 'Existem itens em PRÉ-CADASTRO. Complete o cadastro e tente novamente.';
    public const SEM_CFOP_ITEM = 'Existe itens sem CFOP, verifique.';
    public const SEM_CADASTRO = 'Devido a natureza da operação estar definida para movimentar o estoque e existirem itens sem cadastro, <br />você não podera finalizar esta nota, cadastre os itens e tente novamente!';
    public const ITENS_SEM_CONTAS = 'A CFOP dos produtos abaixo está configurada para não gerar financeiro, por favor verifique:';
    public const NAO_CANCELADA = 'Esta nota não está cancelada.';
    public const JA_COMPRAS = 'Nota Fiscal já foi finalizada, não pode ser finalizada novamente!';
    public const ENERGIA = 'Os campos Classe de Consumo, Tipo de Ligação e Grupo de Tensão na aba Outros, devem ser preenchidos quando for uma Nota Fiscal/Conta de Energia Elétrica';
    public const ASSINANTE = 'O campo Tipo Assinante na aba Outros, deve ser preenchido quando for uma Nota Fiscal de Serviço de Comunicação ou Telecomunicação';
    public const CUSTO_CALCULAR = "Utilize o botão 'Calcular' para refazer o cálculo do custo.";
    public const ANTES_ESTOQUE = 'É necessário finalizar compras antes de finalizar o estoque';
    public const JA_ESTOQUE = 'Esta nota já foi finalizada no estoque. Não é possível executar novamente esse processo!';
    public const HISTORICO = 'Erro ao inserir histórico do produto. O produto %s já possui um registro no histórico para esta nota fiscal.';
    public const HISTORICO_FALHOU = 'Houve algum erro ao incluir o histórico dos produtos. Por favor, tente novamente. Se o problema persistir entre em contato com nosso suporte técnico';
    public const ANTES_FINANCEIRO = 'Antes de finalizar no financeiro é necessário finalizar compras.';
    public const JA_FINANCEIRO = 'Esta nota já foi finalizada no financeiro. Não é possível executar novamente esse processo!';
    public const SEM_CONTAS = 'A CFOP está definida para não gerar contas a pagar/receber';
    public const SEM_CENTRO = 'A CFOP gera contas a pagar e está sem um centro de custo definido! Verifique o cadastro da CFOP.';
    public const SEM_CONTA_PAGAR = 'A CFOP gera contas a pagar e está sem uma conta definida! Verifique o cadastro da CFOP.';
    public const SEM_CONTA_RECEBER = 'A CFOP gera contas a receber e está sem uma conta definida! Verifique o cadastro da CFOP.';
    public const ENTRADA = 'Valor da entrada é maior que o valor total da nota fiscal';
    public const PORTADOR = 'Selecione o portador referente ao valor de entrada';
    public const SEM_PARCELAS = 'Não foram gerados os pagamentos para esta nota';
    public const CONFERENCIA = 'Antes de finalizar a nota é necessário fazer a conferência cega.';
    public const LOCACAO = 'Existem locações não definidas ou em branco.';
    public const OC_COLETA = 'A OC %s está com o status %s. É necessário primeiro concluir a coleta da OC para depois finalizar o estoque da nota fiscal.';
    public const OC_FINALIZADA = 'OC já está finalizada, não é permitido finalizar novamente.';
    public const TRANSPORTADORA = 'VOCE DEVE SELECIONAR UMA TRANSPORTADORA';
    public const CONHECIMENTO = 'Esta nota fiscal não está lançada no conhecimento de transporte. Verifique se o conhecimento foi registrado e a nota lançada.';
    public const TRANSPORTADORA_DIFERENTE = 'A transportadora da nota fiscal deve ser a mesma do conhecimento de transporte';
    public const MOTIVO = 'Preencha o motivo de cancelamento!';
    public const ABERTA = '* Nota ainda não foi finalizada<br />';
    public const SEM_VALORES = 'Não foi informado o valor total dos produtos e/ou valor da mão-de-obra';
    public const SEM_MAO_OBRA = 'Não foi informado a descrição da mão-de-obra';
    public const FRETE_CONHECIMENTO = 'VALOR DO FRETE NÃO CONFERE COM O CONHECIMENTO, VERIFIQUE SE O VALOR DO FRETE NESTA NOTA CONFERE COM O VALOR DO RATEIO DE FRETE LANÇADO NO CONHECIMENTO PARA ESTA NOTA.';
    public const JA_CANCELADA = '* Essa nota fiscal ja foi cancelada<br />';
    public const RECEBER_BAIXADO = '* Existem titulos a receber baixados!<br />';
    public const PAGAR_BAIXADO = '* Existem titulos a pagar baixados!<br />';
    public const REPARCELADO = '* Existem titulos a pagar reparcelados, favor excluir o reparcelamento e tente novamente!<br />';
    public const VINCULO_ITEM = 'Nota não pode ser excluida<br>Existem itens vinculados a registros de outras tabelas (%s)';
    public const VINCULO = 'Nota não pode ser excluída<br>Existem registros em outras tabelas (%s)';

    /** @return array{ok: bool, geral?: string, confirmacao?: bool} */
    public static function verificar(Contexto $contexto, string $nota, string $confirmar = ''): array
    {
        $recusa = self::pode($contexto, $nota);
        if ($recusa !== null) {
            return self::erro($recusa);
        }
        $aviso = self::cfopSemEstoque($contexto, $nota);
        if ($aviso !== null && $confirmar !== 'S') {
            return array('ok' => false, 'geral' => $aviso, 'confirmacao' => true);
        }
        $validacao = self::validarEstoque($contexto, $nota);
        return $validacao === null ? array('ok' => true) : self::erro($validacao);
    }

    /** @return array{ok: bool, geral?: string} */
    public static function compras(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        $recusa = self::recusaCompras($contexto, $nota, $cab);
        if ($recusa !== null) {
            return self::erro($recusa);
        }
        $controle = (int) ($cab['C004_Ultimo_Numero_Controle'] ?? 0) + 1;
        return self::transacao($contexto, static function (Conexao $banco) use ($contexto, $nota, $cab, $controle): array|string {
            $passos = array(
                "UPDATE T013 SET T013_Flag_Classificacao = '', T013_Flag_Travar_Nota = 'S', T013_Numero_Controle = '" . $controle . "' WHERE T013_Id = " . Literal::texto($nota),
                "UPDATE C004 SET C004_Ultimo_Numero_Controle = '" . $controle . "' WHERE C004_Id = " . $contexto->empresa,
                'UPDATE T014 LEFT JOIN D009 ON D009_Id = T014_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id'
                    . ' LEFT JOIN T013 ON T013_Id = T014_T013_Id SET T014_D003_Id = D001_D003_Id, T014_Flag_Classificacao = T013_Flag_Classificacao WHERE T014_T013_Id = ' . Literal::texto($nota),
                "UPDATE T224 LEFT JOIN T225 ON T225_T224_Id = T224_Id AND T225_Flag_Cancelada != 'S' LEFT JOIN T014 ON T014_T225_Id = T225_Id"
                    . " LEFT JOIN T013 ON T014_T013_Id = T013_Id SET T224_Flag_Status = '8', T224_Nome_Status = T224_Status_Pedido(T224_Flag_Status, T224_Id)"
                    . " WHERE T013_Id = " . Literal::texto($nota) . " AND T224_Flag_Status = '3'",
                // EST004.php:7681: o produto com uma locação só recebe essa locação.
                'UPDATE T014 SET T014_T066_Id = (SELECT MAX(T066_Id) FROM T066 WHERE T066_D009_Id = T014_D009_Id)'
                    . ' WHERE T014_T013_Id = ' . Literal::texto($nota) . ' AND (SELECT COUNT(*) FROM T066 WHERE T066_D009_Id = T014_D009_Id) = 1',
            );
            if (self::temConhecimento($cab)) {
                // EST004.php:7511-7525. O "falta outra nota" do legado compara o fornecedor do próprio conhecimento e nunca ocorre.
                $passos[] = "UPDATE T085 JOIN T084 ON T084_Id = T085_T084_Id SET T085_Flag_Fechado = 'S', T084_Flag_Fechado = 'S' WHERE " . self::filtroConhecimento($cab);
            }
            foreach ($passos as $sql) {
                if ($banco->executar($sql) === false) {
                    return Nota::FALHA;
                }
            }
            return array(array('U', 'T013', $nota, array('T013_Flag_Travar_Nota' => array('N', 'S'))));
        });
    }

    /** @return array{ok: bool, geral?: string, confirmacao?: bool} */
    public static function estoque(Contexto $contexto, string $nota, string $confirmar = ''): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        if (($cab['T013_Flag_Travar_Nota'] ?? '') !== 'S') {
            return self::erro(self::ANTES_ESTOQUE);
        }
        if (($cab['T013_Flag_Estoque_Finalizado'] ?? '') === 'S') {
            return self::erro(self::JA_ESTOQUE);
        }
        $aviso = self::cfopSemEstoque($contexto, $nota);
        if ($aviso !== null && $confirmar !== 'S') {
            return array('ok' => false, 'geral' => $aviso, 'confirmacao' => true);
        }
        $validacao = self::validarEstoque($contexto, $nota);
        if ($validacao !== null) {
            return self::erro($validacao);
        }
        $sql = "SELECT 'fx_estoque_itens' AS fx_origem, T014_Id, T014_D009_Id, T014_Quantidade, T014_Valor_Custo_Unitario,"
            . ' T014_Valor_Custo_Final_Unitario, T014_Codigo_Produto, T014_C004_Id, T014_D006_Id, T014_T066_Id, T014_Valor_Desconto_Unitario,'
            . ' T014_Aliquota_ICMS, T014_Valor_ICMS, T014_Aliquota_IPI, T014_Valor_IPI, T014_Valor_ICMS_Substituicao, T014_Valor_ICMS_Substituicao_Unitario,'
            . ' T014_Valor_Frete, T014_Valor_Seguro, T014_Valor_Despesas_Acessorias, T014_Valor_PIS, T014_Valor_COFINS, T014_Aliquota_PIS, T014_Aliquota_COFINS,'
            . ' T014_Valor_ICMS_Diferenca_Aliquotas, T014_Aliquota_ICMS_Diferenca_Aliquotas, D006_Flag_Estoque, D006_Flag_Atualiza_Custo, D006_Flag_Devolucao,'
            . ' D001_Codigo_Produto, T014A_Valor_Custo_Final_Liquido_Unitario, T014A_Valor_Acrescimo_Custo, T014A_Valor_Frete_NFS, T014A_Valor_CBS, T014A_Valor_IBS,'
            . ' T014A_Aliquota_CBS_Efetiva, T014A_Aliquota_IBS_UF_Efetiva, T014A_Aliquota_IBS_Municipal_Efetiva'
            . ' FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id LEFT JOIN D009 ON D009_Id = T014_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN T001 ON T001_T014_Id = T014_Id'
            . ' LEFT JOIN T014A ON T014A_T014_Id = T014_Id WHERE T014_T013_Id = ' . $nota . ' AND T001_Id IS NULL';
        return self::transacao($contexto, static function (Conexao $banco) use ($contexto, $nota, $cab, $sql): array|string {
            return self::lancarEstoque($banco, $contexto, $nota, $cab, Nota::linhas($banco, $sql));
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function financeiro(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        if (($cab['T013_Flag_Travar_Nota'] ?? '') !== 'S') {
            return self::erro(self::ANTES_FINANCEIRO);
        }
        if (($cab['T013_Flag_Financeiro_Finalizado'] ?? '') === 'S') {
            return self::erro(self::JA_FINANCEIRO);
        }
        // form_func-ajax.php:487: um item sem financeiro barra a nota, mesmo com outros que geram.
        $semContas = '';
        foreach (Nota::linhas($contexto->banco, "SELECT 'fx_fin_sem_contas' AS fx_origem, T014_Codigo_Produto, T014_Descricao_Produto, D006_Codigo_CFOP"
            . " FROM T014 JOIN D006 ON D006_Id = T014_D006_Id WHERE T014_T013_Id = ? AND D006_Flag_Gera_Contas = 'N'", array((int) $nota)) as $item) {
            $semContas .= "\n" . $item['T014_Codigo_Produto'] . ' - ' . $item['T014_Descricao_Produto'] . ' - CFOP: ' . $item['D006_Codigo_CFOP'];
        }
        if ($semContas !== '') {
            return self::erro(self::ITENS_SEM_CONTAS . $semContas);
        }
        $contas = self::contas($contexto, $nota, $cab);
        if (is_string($contas)) {
            return self::erro($contas);
        }
        $parcelas = self::linhas($contexto, "SELECT 'fx_fin_parcelas' AS fx_origem, T154_Numero_Parcela, T154_Valor_Parcela, T154_Data_Vencimento, T154_D031_Id"
            . ' FROM T154 WHERE T154_T013_Id = ' . $nota);
        if ($parcelas === array() && $contexto->configuracao('faturamentoMultiEmpresa') !== 'S') {
            return self::erro(self::SEM_PARCELAS);
        }
        return self::transacao($contexto, static function (Conexao $banco) use ($contexto, $nota, $cab, $contas, $parcelas): array|string {
            return self::lancarTitulos($banco, $contexto, $nota, $cab, $contas, $parcelas);
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function reprocessar(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        $itens = self::linhas($contexto, "SELECT 'fx_reprocessa' AS fx_origem, T014_D009_Id, D009_Data_Reprocessa_Historico, T001_Data_Hora_Insercao,"
            . ' T001_Quantidade_Saldo, IFNULL(D009A_Id,0) AS D009A_Id FROM T014 LEFT JOIN T001 ON T014_Id = T001_T014_Id'
            . ' LEFT JOIN D009 ON D009_Id = T014_D009_Id LEFT JOIN D009A ON D009_Id = D009A_D009_Id LEFT JOIN D006 ON D006_Id = T014_D006_Id'
            . " WHERE T014_T013_Id = " . $nota . " AND D006_Flag_Estoque = 'C'");
        return self::transacao($contexto, static function (Conexao $banco) use ($itens): array|string {
            foreach ($itens as $item) {
                $produto = (string) ($item['T014_D009_Id'] ?? '');
                if (!ctype_digit($produto)) {
                    continue;
                }
                if ((string) ($item['D009_Data_Reprocessa_Historico'] ?? '') >= (string) ($item['T001_Data_Hora_Insercao'] ?? '') && (float) ($item['T001_Quantidade_Saldo'] ?? 0) > 0) {
                    continue;
                }
                $extensao = (string) ($item['D009A_Id'] ?? '0');
                $sql = (int) $extensao > 0
                    ? "UPDATE D009A SET D009A_Flag_Atualizar_Estoque = 'S' WHERE D009A_Id = " . Literal::texto($extensao)
                    : "INSERT INTO D009A (D009A_D009_Id, D009A_Flag_Atualizar_Estoque) VALUES (" . Literal::texto($produto) . ", 'S')";
                if ($banco->executar($sql) === false) {
                    return Nota::FALHA;
                }
            }
            return array();
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function cancelar(Contexto $contexto, string $nota, string $motivo): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        $frete = Frete::validarRemocao($contexto, $nota);
        if ($frete !== true) {
            return self::erro($frete);
        }
        if (trim($motivo) === '') {
            return self::erro(self::MOTIVO);
        }
        $mensagem = '';
        if (self::linhas($contexto, "SELECT 'fx_cancelar_aberta' AS fx_origem, T013_Id FROM T013 WHERE T013_Id = " . $nota . " AND T013_Flag_Travar_Nota = 'N'") !== array()) {
            $mensagem .= self::ABERTA;
        }
        if (self::linhas($contexto, "SELECT 'fx_cancelar_cancelada' AS fx_origem, T013_Id FROM T013 WHERE T013_Id = " . $nota . " AND T013_Flag_Cancelada = 'S'") !== array()) {
            $mensagem .= self::JA_CANCELADA;
        }
        if (self::linhas($contexto, "SELECT 'fx_cancelar_receber' AS fx_origem, T002_Id FROM T002 WHERE T002_T013_Id = " . $nota . " AND T002_Data_Recebimento != '0000-00-00'") !== array()) {
            $mensagem .= self::RECEBER_BAIXADO;
        }
        if (self::linhas($contexto, "SELECT 'fx_cancelar_pagar' AS fx_origem, T015_Id FROM T015 WHERE T015_T013_Id = " . $nota . " AND T015_Data_Pagamento != '0000-00-00' AND T015_Flag_Cancelada != 'S'") !== array()) {
            $mensagem .= self::PAGAR_BAIXADO;
        }
        if (self::linhas($contexto, "SELECT 'fx_cancelar_reparcelado' AS fx_origem, T015_Id FROM T015 WHERE T015_T013_Id = " . $nota . " AND T015_T015_Id_Agrupado > 0 AND T015_Flag_Cancelada != 'N'") !== array()) {
            $mensagem .= self::REPARCELADO;
        }
        if ($mensagem !== '') {
            return self::erro($mensagem);
        }
        $motivoSql = Literal::texto($motivo);
        return self::transacao($contexto, static function (Conexao $banco) use ($nota, $motivoSql): array|string {
            $ordens = $banco->consultar("SELECT 'fx_cancelar_oc' AS fx_origem, T225_T224_Id AS T224_Id FROM T014 LEFT JOIN T225 ON T225_Id = T014_T225_Id WHERE T014_T013_Id = " . $nota . ' GROUP BY T225_T224_Id');
            if (!is_array($ordens)) {
                return Nota::FALHA;
            }
            foreach ($ordens as $ordem) {
                $id = (string) ($ordem['T224_Id'] ?? '');
                if (!ctype_digit($id)) {
                    continue;
                }
                if ($banco->executar("UPDATE T224 SET T224_Flag_Status = '3', T224_Nome_Status = T224_Status_Pedido(3, T224_Id) WHERE T224_Id = " . Literal::texto($id)) === false) {
                    return Nota::FALHA;
                }
            }
            $passos = array(
                "UPDATE T013 SET T013_Flag_Cancelada = 'S', T013_Flag_Classificacao = 0, T013_Observacao_Cancelamento = " . $motivoSql . ', T013_Valor_Total = 0 WHERE T013_Id = ' . Literal::texto($nota),
                "UPDATE T014 SET T014_Flag_Classificacao = 0, T014_Flag_Cancelada = 'S', T014_T008_Id = 0, T014_T225_Id = 0 WHERE T014_T013_Id = " . Literal::texto($nota),
                "UPDATE T002 SET T002_Flag_Cancelada = 'S', T002_Data_Recebimento = CURRENT_DATE(), T002_Valor_Duplicata = 0, T002_Valor_Total = 0 WHERE T002_T013_Id = " . Literal::texto($nota),
                "UPDATE T015 SET T015_Flag_Cancelada = 'S', T015_Data_Pagamento = CURRENT_DATE(), T015_Valor_Duplicata = 0, T015_Valor_Total = 0 WHERE T015_T013_Id = " . Literal::texto($nota),
                "UPDATE T001 SET T001_Flag_Operacao = 'C', T001_Valor_Custo_Medio_Unitario = 0 WHERE T001_T013_Id = " . Literal::texto($nota),
            );
            foreach ($passos as $sql) {
                if ($banco->executar($sql) === false) {
                    return Nota::FALHA;
                }
            }
            return array(array('U', 'T013', $nota, array('T013_Flag_Cancelada' => array('N', 'S'))));
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function reverter(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        // O Hardness só oferece o comando na linha cancelada (est004/grid_func-callback.php:50): numa nota aberta ele apagaria títulos pagos.
        if (($cab['T013_Flag_Cancelada'] ?? '') !== 'S') {
            return self::erro(self::NAO_CANCELADA);
        }
        $frete = Frete::validarRemocao($contexto, $nota);
        if ($frete !== true) {
            return self::erro($frete);
        }
        $totais = self::linhas($contexto, "SELECT 'fx_reverter_total' AS fx_origem, SUM(T013_Valor_Total_Produtos + T013_Valor_Frete + T013_Valor_Seguro"
            . ' + T013_Valor_Despesas_Acessorias + T013_Valor_Total_IPI + T013_Valor_Mao_Obra + T013_Valor_ICMS_Substituicao) AS T013_Valor_Total'
            . ' FROM T013 WHERE T013_Id = ' . $nota);
        $total = (string) ($totais[0]['T013_Valor_Total'] ?? '0');
        return self::transacao($contexto, static function (Conexao $banco) use ($nota, $total): array|string {
            $sql = "UPDATE T013 SET T013_Valor_Total = " . Literal::texto($total) . ", T013_Flag_Cancelada = 'N', T013_Flag_Classificacao = '',"
                . " T013_Observacao_Cancelamento = '', T013_Flag_Travar_Nota = 'N', T013_Flag_Estoque_Finalizado = 'N', T013_Data_Entrada_Estoque = '0000-00-00',"
                . " T013_Flag_Financeiro_Finalizado = 'N', T013_Data_Financeiro = '0000-00-00' WHERE T013_Id = " . Literal::texto($nota);
            if ($banco->executar($sql) === false) {
                return Nota::FALHA;
            }
            $itens = $banco->consultar("SELECT 'fx_reverter_itens' AS fx_origem, T014_Id FROM T014 WHERE T014_T013_Id = " . $nota);
            if (!is_array($itens)) {
                return Nota::FALHA;
            }
            foreach ($itens as $item) {
                $id = (string) ($item['T014_Id'] ?? '');
                if (!ctype_digit($id)) {
                    continue;
                }
                foreach (array(
                    "UPDATE T014 SET T014_Flag_Cancelada = 'N' WHERE T014_Id = " . $id,
                    'CALL T014_Gravar_Totalizacao(' . $id . ')',
                    'CALL T014_Gravar_Totalizacao_Custo(' . $id . ')',
                    'DELETE FROM T001 WHERE T001_T014_Id = ' . $id,
                    'DELETE FROM T289 WHERE T289_T014_Id = ' . $id,
                ) as $sql) {
                    if ($banco->executar($sql) === false) {
                        return Nota::FALHA;
                    }
                }
            }
            // EST004.php:6467-6483: sem apagar o histórico e os títulos, a nota reaberta não finaliza de novo.
            foreach (array(
                'CALL T013_Gravar_Totalizacao(' . $nota . ')',
                'DELETE FROM T015 WHERE T015_T013_Id = ' . $nota,
                'DELETE FROM T002 WHERE T002_T013_Id = ' . $nota,
            ) as $sql) {
                if ($banco->executar($sql) === false) {
                    return Nota::FALHA;
                }
            }
            return array(array('U', 'T013', $nota, array('T013_Flag_Cancelada' => array('S', 'N'))));
        });
    }

    /** @return array{ok: bool, geral?: string} */
    public static function excluir(Contexto $contexto, string $nota): array
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return self::erro($cab);
        }
        if (($cab['T013_Flag_Travar_Nota'] ?? '') === 'S') {
            return self::erro(self::JA_COMPRAS);
        }
        $frete = Frete::validarRemocao($contexto, $nota);
        if ($frete !== true) {
            return self::erro($frete);
        }
        return self::transacao($contexto, static function (Conexao $banco) use ($nota): array|string {
            $ordens = $banco->consultar("SELECT 'fx_excluir_oc' AS fx_origem, T225_T224_Id AS T224_Id FROM T014 LEFT JOIN T225 ON T225_Id = T014_T225_Id WHERE T014_T013_Id = " . $nota . ' GROUP BY T225_T224_Id');
            if (!is_array($ordens)) {
                return Nota::FALHA;
            }
            foreach ($ordens as $ordem) {
                $id = (string) ($ordem['T224_Id'] ?? '');
                if (ctype_digit($id) && $banco->executar("UPDATE T224 SET T224_Flag_Status = '3', T224_Nome_Status = T224_Status_Pedido(3, T224_Id) WHERE T224_Id = " . Literal::texto($id)) === false) {
                    return Nota::FALHA;
                }
            }
            $usada = self::vinculo($banco, 'T014', '(SELECT T014_Id FROM T014 WHERE T014_T013_Id = ' . $nota . ')', array('T001', 'T014A', 'T014'));
            if ($usada !== '') {
                return sprintf(self::VINCULO_ITEM, $usada);
            }
            foreach (array(
                'DELETE T001 FROM T001 JOIN T014 ON T014_Id = T001_T014_Id WHERE T014_T013_Id = ' . $nota,
                'DELETE T014A FROM T014A JOIN T014 ON T014_Id = T014A_T014_Id WHERE T014_T013_Id = ' . $nota,
                'DELETE FROM T014 WHERE T014_T013_Id = ' . $nota,
            ) as $sql) {
                if ($banco->executar($sql) === false) {
                    return Nota::FALHA;
                }
            }
            $usada = self::vinculo($banco, 'T013', '(' . $nota . ')', array('T015', 'T085', 'T086', 'T154', 'T013A'));
            if ($usada !== '') {
                return sprintf(self::VINCULO, $usada);
            }
            foreach (array('T086', 'T154', 'T085', 'T015', 'T013A', 'T013') as $tabela) {
                $coluna = $tabela === 'T013' ? 'T013_Id' : $tabela . '_T013_Id';
                if ($banco->executar('DELETE FROM ' . $tabela . ' WHERE ' . $coluna . ' = ' . Literal::texto($nota)) === false) {
                    return Nota::FALHA;
                }
            }
            return array(array('D', 'T013', $nota, array('T013_Id' => array($nota, null))));
        });
    }

    /**
     * gPegaRelacionamento (EST004.php:4671 e 4700): a primeira tabela, fora as isentas, com uma coluna
     * {X}_{tabela}_Id que aponta para o registro. As colunas saem do banco, como em Servico\Exclusao.
     *
     * @param list<string> $isentas
     */
    private static function vinculo(Conexao $banco, string $tabela, string $ids, array $isentas): string
    {
        $colunas = Nota::linhas($banco, "SELECT 'fx_vinculo' AS fx_origem, C.TABLE_NAME, C.COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS C"
            . ' INNER JOIN INFORMATION_SCHEMA.TABLES T ON T.TABLE_SCHEMA = C.TABLE_SCHEMA AND T.TABLE_NAME = C.TABLE_NAME'
            . " AND T.TABLE_TYPE = 'BASE TABLE' WHERE C.TABLE_SCHEMA = DATABASE() AND C.COLUMN_NAME LIKE ? ORDER BY C.TABLE_NAME", array('%' . $tabela . '_Id'));
        foreach ($colunas as $coluna) {
            $nome = (string) ($coluna['TABLE_NAME'] ?? '');
            $campo = (string) ($coluna['COLUMN_NAME'] ?? '');
            if (in_array(strtoupper($nome), $isentas, true) || preg_match('/^\w+$/', $nome) !== 1 || preg_match('/^[^_\W]+_' . $tabela . '_Id$/i', $campo) !== 1) {
                continue;
            }
            if (Nota::linhas($banco, 'SELECT 1 FROM `' . $nome . '` WHERE ' . $campo . ' IN ' . $ids . ' LIMIT 1') !== array()) {
                return strtoupper($nome);
            }
        }
        return '';
    }

    /**
     * @param array<string, mixed> $cab
     * @param list<array<string, mixed>> $itens
     * @return list<array{0: string, 1: string, 2: string, 3: array<string, array{0: mixed, 1: mixed}>}>|string
     */
    private static function lancarEstoque(Conexao $banco, Contexto $contexto, string $nota, array $cab, array $itens): array|string
    {
        $auditorias = array();
        foreach ($itens as $item) {
            $id = (string) ($item['T014_Id'] ?? '');
            $produto = (string) ($item['T014_D009_Id'] ?? '');
            if (!ctype_digit($id)) {
                continue;
            }
            $ja = Nota::linhas($banco, "SELECT 'fx_estoque_ja' AS fx_origem, T001_Id FROM T001 WHERE T001_D009_Id = " . (int) $produto . ' AND T001_T014_Id = ' . $id . " AND T001_Flag_Operacao != 'C'");
            if ($ja !== array()) {
                return sprintf(self::HISTORICO, (string) ($item['D001_Codigo_Produto'] ?? ''));
            }
            $flag = match ((string) ($item['D006_Flag_Estoque'] ?? '')) {
                'D' => 'S',
                'C' => 'E',
                default => 'N',
            };
            $quantidade = (float) ($item['T014_Quantidade'] ?? 0);
            $divisor = $quantidade > 0 ? $quantidade : 1;
            $sql = 'INSERT INTO T001 (T001_D024_Id, T001_T014_Id, T001_T013_Id, T001_D009_Id, T001_C004_Id, T001_D006_Id, T001_T066_Id,'
                . ' T001_Codigo_Produto, T001_Data_Lancamento, T001_Descricao_Operacao, T001_Quantidade, T001_Flag_Operacao, T001_Valor_Preco_Unitario,'
                . ' T001_Valor_Custo_Unitario, T001_Flag_Atualiza_Custo, T001_Quantidade_Saldo, T001_Flag_Devolucao) VALUES ('
                . Literal::texto((string) ($cab['T013_D024_Id'] ?? '')) . ', ' . Literal::texto($id) . ', ' . Literal::texto($nota) . ', '
                . Literal::texto($produto) . ', ' . Literal::texto((string) ($item['T014_C004_Id'] ?? $contexto->empresa)) . ', '
                . Literal::texto((string) ($item['T014_D006_Id'] ?? '')) . ', ' . Literal::texto((string) ($item['T014_T066_Id'] ?? '')) . ', '
                . Literal::texto((string) ($item['T014_Codigo_Produto'] ?? '')) . ', CURDATE(), ' . Literal::texto('NF-' . (string) ($cab['T013_Numero_Nota_Fiscal'] ?? '')) . ', '
                . Literal::texto((string) $quantidade) . ', ' . Literal::texto($flag) . ', ' . Literal::texto((string) ($item['T014_Valor_Custo_Unitario'] ?? '0')) . ', '
                . Literal::texto((string) ($item['T014_Valor_Custo_Final_Unitario'] ?? '0')) . ', ' . Literal::texto((string) ($item['D006_Flag_Atualiza_Custo'] ?? 'N'))
                . ", '0', " . Literal::texto((string) ($item['D006_Flag_Devolucao'] ?? 'N')) . ')';
            $gerado = $banco->executar($sql);
            if ($gerado === false || $gerado === '') {
                return Nota::FALHA;
            }
            $extensao = 'INSERT INTO T001A (T001A_T001_Id, T001A_Valor_Custo_Unitario_Liquido, T001A_Valor_Acrescimo_Custo, T001A_Valor_CBS, T001A_Valor_IBS,'
                . ' T001A_Aliquota_CBS_Efetiva, T001A_Aliquota_IBS_UF_Efetiva, T001A_Aliquota_IBS_Municipal_Efetiva) VALUES ('
                . Literal::texto((string) $gerado) . ', ' . Literal::texto((string) ($item['T014A_Valor_Custo_Final_Liquido_Unitario'] ?? '0')) . ', '
                . Literal::texto((string) ($item['T014A_Valor_Acrescimo_Custo'] ?? '0')) . ', '
                . Literal::texto((string) (((float) ($item['T014A_Valor_CBS'] ?? 0)) / $divisor)) . ', '
                . Literal::texto((string) (((float) ($item['T014A_Valor_IBS'] ?? 0)) / $divisor)) . ', '
                . Literal::texto((string) ($item['T014A_Aliquota_CBS_Efetiva'] ?? '0')) . ', '
                . Literal::texto((string) ($item['T014A_Aliquota_IBS_UF_Efetiva'] ?? '0')) . ', '
                . Literal::texto((string) ($item['T014A_Aliquota_IBS_Municipal_Efetiva'] ?? '0')) . ')';
            if ($banco->executar($extensao) === false) {
                return Nota::FALHA;
            }
            $auditorias[] = array('I', 'T001', (string) $gerado, array('T001_T014_Id' => array(null, $id)));
        }
        $sped = Nota::linhas($banco, "SELECT 'fx_sped' AS fx_origem, T014_Id FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id"
            . " WHERE T014_T013_Id = " . $nota . " AND D006_Flag_Escritura_Sped_Contribuicoes = 'S' LIMIT 1");
        $marca = $sped !== array() ? 'S' : 'N';
        if ($banco->executar("UPDATE T013A SET T013A_Flag_Escritura_Sped_Contribuicoes = '" . $marca . "' WHERE T013A_T013_Id = " . Literal::texto($nota)) === false) {
            return Nota::FALHA;
        }
        if ($banco->executar("UPDATE T013 SET T013_Flag_Estoque_Finalizado = 'S', T013_Data_Entrada_Estoque = NOW() WHERE T013_Id = " . Literal::texto($nota)) === false) {
            return Nota::FALHA;
        }
        $faltou = Nota::linhas($banco, "SELECT 'fx_estoque_faltou' AS fx_origem, T014_Id FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id"
            . ' LEFT JOIN T001 ON T001_T014_Id = T014_Id WHERE T014_T013_Id = ' . $nota . " AND D006_Flag_Estoque != 'N' AND (T001_Id IS NULL OR T001_Id = '')");
        if ($faltou !== array()) {
            return self::HISTORICO_FALHOU;
        }
        $auditorias[] = array('U', 'T013', $nota, array('T013_Flag_Estoque_Finalizado' => array('N', 'S')));
        return $auditorias;
    }

    /**
     * @param array<string, mixed> $cab
     * @param array{gera: string, conta: string, centro: string, grupo: string} $contas
     * @param list<array<string, mixed>> $parcelas
     * @return list<array{0: string, 1: string, 2: string, 3: array<string, array{0: mixed, 1: mixed}>}>|string
     */
    private static function lancarTitulos(Conexao $banco, Contexto $contexto, string $nota, array $cab, array $contas, array $parcelas): array|string
    {
        $total = count($parcelas);
        // EST004.php:7851: a base da comissão se divide pelas parcelas do cabeçalho.
        $divisor = (int) ($cab['T013_Numero_Parcelas'] ?? 0) > 0 ? (int) $cab['T013_Numero_Parcelas'] : max(1, $total);
        $base = ((float) ($cab['T013_Valor_Total_Produtos'] ?? 0) + (float) ($cab['T013_Valor_Mao_Obra'] ?? 0)) / $divisor;
        $tabela = $contas['gera'] === 'R' ? 'T002' : 'T015';
        $i = 0;
        foreach ($parcelas as $parcela) {
            $i++;
            $numero = (int) ($parcela['T154_Numero_Parcela'] ?? $i);
            $valor = (string) ($parcela['T154_Valor_Parcela'] ?? '0');
            $documento = (string) ($cab['T013_Numero_Nota_Fiscal'] ?? '');
            // EST004.php:7886 (T002) e 7976 (T015).
            $campos = array(
                'D024_Id' => (string) ($cab['T013_D024_Id'] ?? ''),
                'T013_Id' => $nota,
                'C004_Id' => (string) $contexto->empresa,
                'D021_Id' => (string) ($cab['T013_D021_Id'] ?? '0'),
                'D014_Id' => $contas['conta'],
                'D032_Id' => $contas['grupo'],
                'Nome_Cliente' => $tabela === 'T002' ? '' : (string) ($cab['D024_Nome_Empresa'] ?? ''),
                'Numero_Duplicata' => $documento . self::letra($numero),
                'Numero_Documento' => $documento,
                'Data_Emissao' => (string) ($cab['T013_Data_Emissao'] ?? ''),
                'Data_Vencimento' => (string) ($parcela['T154_Data_Vencimento'] ?? ''),
                'Data_Recebimento' => '0000-00-00',
                'Valor_Duplicata' => $valor,
                'Valor_Juros' => '0',
                'Valor_Desconto' => '0',
                'Valor_Total' => $valor,
                'Valor_Base_Comissao' => (string) $base,
                'Percentual_Comissao' => (string) ($cab['T013_Percentual_Comissao_Representante'] ?? '0'),
                'Data_Lancamento' => $tabela === 'T002' ? date('Y-m-d') : (string) ($cab['T013_Data_Entrada'] ?? ''),
                'Hora_Lancamento' => date('H:i:s'),
                'Numero_Parcela' => (string) $numero,
                'Total_Parcelas' => (string) $total,
            );
            if ($tabela === 'T002') {
                $campos['D062_Id'] = (string) ($cab['D024_D062_Id'] ?? '0');
            } else {
                $campos['Data_Pagamento'] = $campos['Data_Recebimento'];
                unset($campos['Data_Recebimento']);
                $campos['D031_Id'] = (string) ($parcela['T154_D031_Id'] ?? '');
                $campos['D073_Id'] = $contas['centro'];
            }
            $sql = 'INSERT INTO ' . $tabela . ' (' . $tabela . '_' . implode(', ' . $tabela . '_', array_keys($campos)) . ') VALUES (' . implode(', ', array_fill(0, count($campos), '?')) . ')';
            if ($banco->executar($sql, array_values($campos)) === false) {
                return $tabela === 'T002' ? 'falha na geração de contas a receber' : 'falha na geração de contas a pagar';
            }
        }
        if ($banco->executar("UPDATE T013 SET T013_Flag_Financeiro_Finalizado = 'S', T013_Data_Financeiro = NOW() WHERE T013_Id = " . Literal::texto($nota)) === false) {
            return Nota::FALHA;
        }
        return array(array('U', 'T013', $nota, array('T013_Flag_Financeiro_Finalizado' => array('N', 'S'))));
    }

    /** @param array<string, mixed> $cab */
    private static function recusaCompras(Contexto $contexto, string $nota, array $cab): ?string
    {
        if (($cab['D024_Flag_Pre_Cadastro'] ?? '') === 'S') {
            return self::PRE_CADASTRO;
        }
        if ((int) ($cab['D006_Id'] ?? 0) <= 0) {
            return self::SEM_NATUREZA;
        }
        if ((string) ($cab['T013_Flag_Frete'] ?? '') === '4') {
            $frete = Frete::validarFinalizacao($contexto, $nota);
            if ($frete !== true) {
                return $frete;
            }
        }
        $finalidade = (string) ($cab['T013_Flag_Finalidade_NFe'] ?? '');
        $compra = in_array($finalidade, array('1', '4'), true);
        if ($compra && self::tem($contexto, "SELECT 'fx_cmp_qtd' AS fx_origem, T014_Id FROM T014 WHERE T014_T013_Id = " . $nota . " AND T014_Quantidade = 0 AND T014_Valor_Custo_Unitario > 0 AND T014_Classificacao_Fiscal != '00000000'")) {
            return self::SEM_QUANTIDADE;
        }
        if (self::tem($contexto, "SELECT 'fx_cmp_d009' AS fx_origem, T014_Id FROM T014 LEFT JOIN D009 ON D009_Id = T014_D009_Id WHERE T014_T013_Id = " . $nota . ' AND D009_C004_Id != ' . $contexto->empresa)) {
            return self::D009;
        }
        $natureza = (string) ($cab['D006_Flag_Venda_Compra_Outros'] ?? '');
        if ($compra && ($cab['T013_Flag_Obrigatorio_OC'] ?? '') === 'S' && in_array($natureza, array('C', 'T'), true)
            && self::tem($contexto, "SELECT 'fx_cmp_oc' AS fx_origem, T014_Id FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id WHERE T014_T013_Id = " . $nota
                . " AND IFNULL(T014_T225_Id,0) <= 0 AND T014_Valor_Custo_Unitario > 0 AND T014_Classificacao_Fiscal != '00000000' AND D006_Flag_Venda_Compra_Outros IN ('C','T')")) {
            if ($natureza === 'C') {
                return self::SEM_OC;
            }
            if ((int) ($cab['C004_D024_Id'] ?? 0) > 0) {
                return self::SEM_OC_TRANSFERENCIA;
            }
        }
        if (self::tem($contexto, "SELECT 'fx_cmp_div' AS fx_origem, T014_Id FROM T014 LEFT JOIN T225 ON T225_Id = T014_T225_Id LEFT JOIN D006 ON D006_Id = T014_D006_Id"
            . " WHERE T014_T013_Id = " . $nota . " AND D006_Flag_Venda_Compra_Outros = 'C' AND T014_Flag_Divergencia = 'S' AND T225_Flag_Autorizado != 'S'")) {
            return self::DIVERGENCIA;
        }
        if (self::tem($contexto, "SELECT 'fx_cmp_pre' AS fx_origem, D001_Flag_Pre_Cadastro FROM T014 LEFT JOIN D009 ON D009_Id = T014_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id"
            . " LEFT JOIN D001 ON D001_Id = D049_D001_Id WHERE T014_T013_Id = " . $nota . " AND D001_Flag_Pre_Cadastro = 'S'")) {
            return self::ITEM_PRE;
        }
        if ((string) ($cab['T013_C004_Id'] ?? '') !== (string) $contexto->empresa) {
            return 'A Empresa que esta selecionada não é a mesma da nota fiscal. <br />Selecione a empresa correta: ' . (string) ($cab['T013_C004_Id'] ?? '');
        }
        if (self::tem($contexto, "SELECT 'fx_cmp_cfop' AS fx_origem, T014_D006_Id FROM T014 WHERE T014_T013_Id = " . $nota . ' AND IFNULL(T014_D006_Id,0) <= 0')) {
            return self::SEM_CFOP_ITEM;
        }
        if (self::tem($contexto, "SELECT 'fx_cmp_sem_cadastro' AS fx_origem, T014_Id FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id WHERE T014_T013_Id = " . $nota
            . " AND T014_C004_Id = " . $contexto->empresa . " AND T014_D009_Id = 0 AND T014_Quantidade > 0 AND D006_Flag_Estoque != 'N'")) {
            return self::SEM_CADASTRO;
        }
        if (($cab['T013_Flag_Travar_Nota'] ?? '') === 'S') {
            return self::JA_COMPRAS;
        }
        $tipo = (string) ($cab['T013_Tipo'] ?? '');
        if (in_array($tipo, array('6', '11'), true) && ((string) ($cab['T013_Classe_Consumo'] ?? '') === '' || (string) ($cab['T013_Tipo_Ligacao'] ?? '') === '' || (string) ($cab['T013_Grupo_Tensao'] ?? '') === '')) {
            return self::ENERGIA;
        }
        if (in_array($tipo, array('7', '8'), true) && (string) ($cab['T013_Tipo_Assinante'] ?? '') === '') {
            return self::ASSINANTE;
        }
        $totais = ($cab['T013_Flag_Validacoes'] ?? '') === 'S' ? self::totais($contexto, $nota, $cab) : null;
        if ($totais !== null) {
            return $totais;
        }
        $conhecimento = self::conhecimento($contexto, $cab);
        if ($conhecimento !== null) {
            return $conhecimento;
        }
        return self::custo($contexto, $nota);
    }

    /**
     * Os totais do cabeçalho contra a soma dos itens (EST004.php:7218-7467). Só com T013_Flag_Validacoes = 'S'.
     *
     * @param array<string, mixed> $cab
     */
    private static function totais(Contexto $contexto, string $nota, array $cab): ?string
    {
        $c = static fn (string $campo): float => (float) ($cab['T013_' . $campo] ?? 0);
        $r = static fn (float $valor): string => number_format($valor, 2, ',', '.');
        $frete = ($cab['T013_Numero_Conhecimento'] ?? '') === 'NAO TEM' ? $c('Valor_Frete') : 0.0;
        $geral = $c('Valor_Total_Produtos') + $frete + $c('Valor_Seguro') + $c('Valor_Total_IPI') + $c('Valor_Mao_Obra') + $c('Valor_Despesas_Acessorias')
            + $c('Valor_ICMS_Substituicao') - $c('Valor_Desconto') + $c('Valor_Total_FCP_ST');
        if (number_format($c('Valor_Total'), 0) !== number_format($geral, 0)) {
            return 'Verifique as divergencias!<br />O Valor Total Nota fiscal ' . $r($c('Valor_Total')) . ' é diferente do somatório dos valores:'
                . '<br />Valor Produtos ' . $r($c('Valor_Total_Produtos')) . '<br />Valor Frete +' . $r($frete) . '<br />Valor Seguro +' . $r($c('Valor_Seguro'))
                . '<br />Valor IPI +' . $r($c('Valor_Total_IPI')) . '<br />Valor Mão de Obra +' . $r($c('Valor_Mao_Obra'))
                . '<br />Valor Despesas +' . $r($c('Valor_Despesas_Acessorias')) . '<br />Valor ICMS ST +' . $r($c('Valor_ICMS_Substituicao'))
                . '<br />Valor FCP ST +' . $r($c('Valor_Total_FCP_ST')) . '<br />Valor Desconto -' . $r($c('Valor_Desconto')) . '<br />Valor Calculado =' . $r($geral);
        }
        if ($c('Valor_Total_Produtos') == 0 && $c('Valor_Mao_Obra') == 0) {
            return self::SEM_VALORES;
        }
        if ($c('Valor_Total_Produtos') == 0 && $c('Valor_Mao_Obra') > 0 && trim((string) ($cab['T013_Mao_Obra_1'] ?? '')) === '') {
            return self::SEM_MAO_OBRA;
        }
        $soma = Nota::linhas($contexto->banco, "SELECT 'fx_cmp_somas' AS fx_origem, SUM(T014_Valor_Base_ICMS) AS base, ROUND(SUM(T014_Valor_ICMS), 2) AS icms,"
            . ' SUM(T014_Valor_IPI) AS ipi, SUM(T014_Valor_Total_Custo) AS custo, SUM(T014_Valor_Total_Desconto) AS desconto, SUM(T014_Valor_FCP_ST) AS fcp'
            . ' FROM T014 WHERE T014_T013_Id = ? AND T014_Quantidade > 0', array($nota))[0] ?? array();
        $s = static fn (string $campo): float => round((float) ($soma[$campo] ?? 0), 2);
        $fora = static fn (float $digitado, float $apurado, float $limite): bool => round(abs($digitado - $apurado), 2) >= $limite;
        $mensagem = '';
        $desconto = round($c('Valor_Desconto_Produtos') + $c('Valor_Desconto'), 2);
        if ($fora($desconto, $s('desconto'), 0.01)) {
            $mensagem .= 'VALOR DOS DESCONTOS<br />Valor Digitado: ' . $r($desconto) . '<br />Valor Apurado: ' . $r($s('desconto')) . '<br />';
        }
        if ($fora($c('Valor_Total_ICMS'), $s('icms'), 0.05)) {
            return 'VALOR DO ICMS<br />Valor Digitado: ' . $r($c('Valor_Total_ICMS')) . '<br />Valor Apurado: ' . $r($s('icms'))
                . '<br />SUGESTÃO: Ajuste as casas decimais do valor do ICMS para corrigir.';
        }
        if ($fora($c('Valor_Total_IPI'), $s('ipi'), 0.5)) {
            return 'Valor IPI do cabeçalho da NFe não confere com a soma dos produtos da NFe (IPI Cabeçalho: ' . $r($c('Valor_Total_IPI')) . ' IPI Produtos: ' . $r($s('ipi')) . ')';
        }
        $produtos = $c('Valor_Total_Produtos') > 0 ? $c('Valor_Total_Produtos') - $desconto : 0.0;
        $apurado = round((float) ($soma['custo'] ?? 0) - (float) ($soma['desconto'] ?? 0), 2);
        if ($fora($produtos, $apurado, 0.05)) {
            $mensagem .= 'VALOR DOS PRODUTOS<br />Valor Digitado: ' . $r($produtos) . '<br />Valor Apurado: ' . $r($apurado);
        }
        if ($mensagem !== '') {
            return 'Foram encontradas divergencias:<br />' . $mensagem;
        }
        $base = $c('Valor_Total_Base_ICMS') - max(0.0, $c('Valor_Total_Base_ICMS_Diferido'));
        if ($fora($base, $s('base'), 0.01)) {
            return 'VALOR BASE ICMS<br />Valor Digitado: ' . $r($base) . '<br />Valor Apurado: ' . $r($s('base'));
        }
        if ($fora($c('Valor_Total_FCP_ST'), $s('fcp'), 0.01)) {
            return 'Valor do FCP ST no cabeçalho não confere com a soma dos produtos na nota, por favor verificar<br />Valor cabeçalho: '
                . $r($c('Valor_Total_FCP_ST')) . '<br />Valor apurado: ' . $r($s('fcp'));
        }
        return null;
    }

    /** @param array<string, mixed> $cab */
    private static function temConhecimento(array $cab): bool
    {
        return (int) trim((string) ($cab['T013_Numero_Conhecimento'] ?? '')) > 0;
    }

    /** @param array<string, mixed> $cab */
    private static function filtroConhecimento(array $cab): string
    {
        return 'T084_Numero_Conhecimento = ' . Literal::texto(trim((string) ($cab['T013_Numero_Conhecimento'] ?? ''))) . ' AND T084_D024_Id = ' . (int) ($cab['T013_D024_Id'] ?? 0)
            . ' AND T085_Numero_Nota_Fiscal = ' . Literal::texto((string) ($cab['T013_Numero_Nota_Fiscal'] ?? ''));
    }

    /**
     * EST004.php:7474-7639. Vários números separados por vírgula nunca passam no legado, que procura antes o texto inteiro.
     * No estoque o legado exige o rateio exato (EST004.php:8868); aqui vale o centavo de tolerância das compras nos dois.
     *
     * @param array<string, mixed> $cab
     */
    private static function conhecimento(Contexto $contexto, array $cab): ?string
    {
        if (!self::temConhecimento($cab)) {
            return null;
        }
        if ((string) ($cab['T013_D022_Id'] ?? '') === '') {
            return self::TRANSPORTADORA;
        }
        $linhas = self::linhas($contexto, "SELECT 'fx_conhecimento' AS fx_origem, T084_D022_Id, T084_C004_Id, T084_Flag_Cancelado, T085_T084_Id, T085_Valor_Total_Nota, T085_Valor_Rateio,"
            . ' (SELECT SUM(R.T085_Valor_Rateio) FROM T085 R WHERE R.T085_T084_Id = T084_Id) AS rateio, T084_Valor_Conhecimento + IFNULL(T084_Valor_ICMS_ST, 0) AS conhecimento'
            . ' FROM T085 LEFT JOIN T084 ON T084_Id = T085_T084_Id WHERE ' . self::filtroConhecimento($cab));
        if ($linhas === array()) {
            return self::CONHECIMENTO;
        }
        $numero = trim((string) $cab['T013_Numero_Conhecimento']);
        $valido = null;
        foreach ($linhas as $linha) {
            if ((string) ($linha['T084_D022_Id'] ?? '') !== (string) $cab['T013_D022_Id']) {
                return self::TRANSPORTADORA_DIFERENTE;
            }
            if (round(abs((float) ($linha['rateio'] ?? 0) - (float) ($linha['conhecimento'] ?? 0)), 2) > 0.01) {
                return 'O valor total do conhecimento não confere com o valor dos rateios, soma rateio R$ ' . $linha['rateio'] . ', valor conhecimento R$ ' . $linha['conhecimento'] . '.';
            }
            if (($linha['T084_Flag_Cancelado'] ?? '') !== 'S' && (string) ($linha['T084_C004_Id'] ?? '') === (string) ($cab['T013_C004_Id'] ?? '')) {
                $valido ??= $linha;
            }
        }
        if ($valido === null) {
            return 'CONHECIMENTO NÃO ENCONTRADO!<br />Verifique se existe o conhecimento: ' . $numero . '<br />na tela de Conhecimentos.';
        }
        if (round((float) $valido['T085_Valor_Total_Nota'], 2) !== round((float) ($cab['T013_Valor_Total'] ?? 0), 2)) {
            return 'VALOR TOTAL DA NOTA NAO CONFERE COM OS LANCAMENTOS DO CONHECIMENTO ' . $numero;
        }
        return round((float) $valido['T085_Valor_Rateio'], 2) === round((float) ($cab['T013_Valor_Frete'] ?? 0), 2) ? null : self::FRETE_CONHECIMENTO;
    }

    private static function custo(Contexto $contexto, string $nota): ?string
    {
        $mensagem = '';
        foreach (self::linhas($contexto, "SELECT 'fx_custo' AS fx_origem, D001_Codigo_Produto, D006_Flag_Atualiza_Custo, D006_Flag_Substituicao_Tributaria,"
            . ' D006_Flag_Credita_IPI, D006_Flag_Deb_Crd_ICMS, D006_Flag_Somar_DIFAL_Custo, T014_Quantidade, T014_Valor_Custo_Unitario,'
            . ' T014_Valor_Custo_Final_Unitario, T014_Valor_ICMS_Substituicao, T014_Valor_Frete, T014_Valor_IPI, T014_Valor_Seguro,'
            . ' T014_Valor_Despesas_Acessorias, T014_Valor_Total_Desconto, T014_Valor_ICMS, T014_ICMS_Inter_Estadual, T014_Aliquota_ICMS,'
            . ' T014_Aliquota_ICMS_Interno, T014_Percentual_Reducao_ICMS, T014_Valor_Base_ICMS, T014A_Valor_Acrescimo_Custo, T014A_Valor_Frete_NFS'
            . ' FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id LEFT JOIN D009 ON D009_Id = T014_D009_Id LEFT JOIN D049 ON D049_Id = D009_D049_Id'
            . ' LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN T014A ON T014A_T014_Id = T014_Id WHERE T014_T013_Id = ' . $nota) as $item) {
            if (($item['D006_Flag_Atualiza_Custo'] ?? '') !== 'S') {
                continue;
            }
            $quantidade = (float) ($item['T014_Quantidade'] ?? 0);
            if ($quantidade <= 0) {
                continue;
            }
            $st = ($item['D006_Flag_Substituicao_Tributaria'] ?? '') === 'S' ? (float) ($item['T014_Valor_ICMS_Substituicao'] ?? 0) : 0.0;
            $ipi = ($item['D006_Flag_Credita_IPI'] ?? '') === 'N' ? (float) ($item['T014_Valor_IPI'] ?? 0) : 0.0;
            $icms = ($item['D006_Flag_Deb_Crd_ICMS'] ?? '') === 'S' ? (float) ($item['T014_Valor_ICMS'] ?? 0) : 0.0;
            $difal = 0.0;
            if (($item['D006_Flag_Somar_DIFAL_Custo'] ?? '') === 'S') {
                $aliquota = round(((float) $item['T014_Aliquota_ICMS_Interno'] - ((float) $item['T014_Aliquota_ICMS_Interno'] * (float) $item['T014_Percentual_Reducao_ICMS'] / 100)) - (float) $item['T014_Aliquota_ICMS'], 2);
                $difal = $aliquota > 0 ? round(($aliquota / 100) * (float) $item['T014_Valor_Base_ICMS'], 5) : 0.0;
            }
            $acrescimo = (float) ($item['T014A_Valor_Acrescimo_Custo'] ?? 0);
            $frete = $quantidade > 0 ? (float) ($item['T014A_Valor_Frete_NFS'] ?? 0) / $quantidade : 0.0;
            $calculado = round((((($quantidade * (float) $item['T014_Valor_Custo_Unitario']) + $st + (float) ($item['T014_Valor_Frete'] ?? 0) + $ipi
                + (float) ($item['T014_Valor_Seguro'] ?? 0) + (float) ($item['T014_Valor_Despesas_Acessorias'] ?? 0) + $difal - $icms) - (float) ($item['T014_Valor_Total_Desconto'] ?? 0)) / $quantidade) + $acrescimo + $frete, 6);
            $apurado = number_format((float) $item['T014_Valor_Custo_Final_Unitario'], 2, '.', '');
            $esperado = number_format($calculado, 2, '.', '');
            if (abs((float) $apurado - (float) $esperado) > 0.001) {
                $mensagem .= 'O produto código ' . (string) ($item['D001_Codigo_Produto'] ?? '') . ' está com o valor do custo errado. Valor calculado: ' . $esperado . ' Valor apurado: ' . $apurado . '<br />';
            }
        }
        return $mensagem === '' ? null : $mensagem . self::CUSTO_CALCULAR;
    }

    private static function validarEstoque(Contexto $contexto, string $nota): ?string
    {
        $cab = self::cabecalho($contexto, $nota);
        if (is_string($cab)) {
            return $cab;
        }
        $finalidade = (string) ($cab['T013_Flag_Finalidade_NFe'] ?? '');
        $normal = in_array($finalidade, array('1', '4'), true);
        if ($normal && $contexto->configuracao('conferenciaCegaCompras') === 'S'
            && self::tem($contexto, "SELECT 'fx_val_cega' AS fx_origem, T014_Id FROM T014 WHERE T014_T013_Id = " . $nota . " AND T014_Flag_Conferencia_Cega != 'S' AND T014_Valor_Custo_Unitario > 0 AND T014_Classificacao_Fiscal != '00000000'")) {
            return self::CONFERENCIA;
        }
        if ($normal && self::tem($contexto, "SELECT 'fx_val_locacao' AS fx_origem, T014_Id FROM T014 LEFT JOIN T066 ON T066_Id = T014_T066_Id LEFT JOIN D006 ON D006_Id = T014_D006_Id"
            . " WHERE T014_T013_Id = " . $nota . " AND IFNULL(T066_D004_Id,0) <= 0 AND T014_Valor_Custo_Unitario > 0 AND T014_Classificacao_Fiscal != '00000000' AND D006_Flag_Estoque != 'N'")) {
            return self::LOCACAO;
        }
        foreach (self::linhas($contexto, "SELECT 'fx_val_oc' AS fx_origem, T224_Id, T224_Flag_Status, T224_Status_Pedido(T224_Flag_Status, T224_Id) AS Status"
            . ' FROM T014 JOIN T225 ON T225_Id = T014_T225_Id JOIN T224 ON T224_Id = T225_T224_Id WHERE T014_T013_Id = ' . $nota) as $ordem) {
            $status = (string) ($ordem['T224_Flag_Status'] ?? '');
            if ($status === '5' || $status === '6') {
                return sprintf(self::OC_COLETA, (string) ($ordem['T224_Id'] ?? ''), (string) ($ordem['Status'] ?? ''));
            }
            if ($status === '10') {
                return self::OC_FINALIZADA;
            }
        }
        return self::conhecimento($contexto, $cab);
    }

    private static function cfopSemEstoque(Contexto $contexto, string $nota): ?string
    {
        $itens = self::linhas($contexto, "SELECT 'fx_ver_cfop' AS fx_origem, T014_Codigo_Produto, T014_Descricao_Produto FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id"
            . " WHERE T014_T013_Id = " . $nota . " AND D006_Flag_Estoque = 'N'");
        if ($itens === array()) {
            return null;
        }
        $aviso = 'A CFOP dos produtos abaixo está configurada para não movimentar estoque: <br>';
        foreach ($itens as $item) {
            $aviso .= (string) ($item['T014_Codigo_Produto'] ?? '') . ' - ' . (string) ($item['T014_Descricao_Produto'] ?? '') . '<br>';
        }
        return $aviso . '<br>Deseja finalizar estoque?';
    }

    /**
     * @param array<string, mixed> $cab
     * @return array{gera: string, conta: string, centro: string, grupo: string}|string
     */
    private static function contas(Contexto $contexto, string $nota, array $cab): array|string
    {
        $gera = (string) ($cab['D006_Flag_Gera_Contas'] ?? '');
        $conta = (string) ($cab['D006_D014_Id'] ?? '');
        $centro = (string) ($cab['D006_D073_Id'] ?? '');
        $itens = self::linhas($contexto, "SELECT 'fx_fin_cfop' AS fx_origem, D006_Flag_Gera_Contas, D006_D014_Id, D006_D073_Id FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id"
            . " WHERE T014_T013_Id = " . $nota . " AND D006_Flag_Gera_Contas != 'N'");
        if ($itens !== array()) {
            $gera = (string) ($itens[0]['D006_Flag_Gera_Contas'] ?? $gera);
            $conta = (string) ($itens[0]['D006_D014_Id'] ?? $conta);
            $centro = (string) ($itens[0]['D006_D073_Id'] ?? $centro);
        }
        if ($gera === 'N') {
            return self::SEM_CONTAS;
        }
        if ($gera === 'P' && (int) $centro <= 0) {
            return self::SEM_CENTRO;
        }
        if (($gera === 'P' || $gera === 'R') && (int) ($cab['T013_D014_Id'] ?? 0) <= 0 && (int) $conta <= 0) {
            return $gera === 'P' ? self::SEM_CONTA_PAGAR : self::SEM_CONTA_RECEBER;
        }
        if ((int) ($cab['T013_D014_Id'] ?? 0) > 0) {
            $conta = (string) $cab['T013_D014_Id'];
        }
        if ((float) ($cab['T013_Valor_Entrada'] ?? 0) > (float) ($cab['T013_Valor_Total'] ?? 0)) {
            return self::ENTRADA;
        }
        if ($gera === 'P' && (float) ($cab['T013_Valor_Entrada'] ?? 0) > 0 && (string) ($cab['T013_D031_Id_Entrada'] ?? '') === '') {
            return self::PORTADOR;
        }
        $grupo = self::linhas($contexto, "SELECT 'fx_fin_d014' AS fx_origem, D014_D032_Id FROM D014 WHERE D014_Id = " . (int) $conta);
        return array('gera' => $gera, 'conta' => $conta, 'centro' => $centro, 'grupo' => (string) ($grupo[0]['D014_D032_Id'] ?? ''));
    }

    /** @return array<string, mixed>|string */
    private static function cabecalho(Contexto $contexto, string $nota): array|string
    {
        $recusa = self::pode($contexto, $nota);
        if ($recusa !== null) {
            return $recusa;
        }
        $linhas = self::linhas($contexto, "SELECT 'fx_fin_cab' AS fx_origem, T013_Flag_Travar_Nota, T013_Flag_Cancelada, T013_Flag_Estoque_Finalizado,"
            . ' T013_Flag_Financeiro_Finalizado, T013_Flag_Frete, T013_Tipo, T013_Flag_Finalidade_NFe, T013_Flag_Obrigatorio_OC, T013_D006_Id, D006_Id,'
            . ' D006_Flag_Venda_Compra_Outros, D006_Flag_Gera_Contas, D006_D014_Id, D006_D073_Id, T013_D014_Id, T013_D024_Id, T013_D022_Id,'
            . ' D024_Flag_Pre_Cadastro, D024_Nome_Empresa, D024_D062_Id, T013_D021_Id, T013_Percentual_Comissao_Representante, T013_C004_Id, C004_D024_Id, C004_Ultimo_Numero_Controle, T013_Numero_Nota_Fiscal,'
            . ' T013_Data_Emissao, T013_Data_Entrada, T013_Valor_Total, T013_Valor_Total_Produtos, T013_Valor_Mao_Obra, T013_Numero_Parcelas,'
            . ' T013_Valor_Entrada, T013_D031_Id_Entrada, T013_Numero_Conhecimento, T013_Classe_Consumo, T013_Tipo_Ligacao, T013_Grupo_Tensao, T013_Tipo_Assinante,'
            . ' T013_Flag_Validacoes, T013_Valor_Frete, T013_Valor_Seguro, T013_Valor_Total_IPI, T013_Valor_Despesas_Acessorias, T013_Valor_ICMS_Substituicao,'
            . ' T013_Valor_Desconto, T013_Valor_Desconto_Produtos, T013_Valor_Total_FCP_ST, T013_Valor_Total_ICMS, T013_Valor_Total_Base_ICMS,'
            . ' T013_Valor_Total_Base_ICMS_Diferido, T013_Mao_Obra_1, T013_Valor_Dolar, D006_Flag_Substituicao_Tributaria'
            . ' FROM T013 LEFT JOIN D006 ON D006_Id = T013_D006_Id LEFT JOIN D024 ON D024_Id = T013_D024_Id LEFT JOIN C004 ON C004_Id = T013_C004_Id'
            . ' WHERE T013_Id = ' . $nota . ' AND T013_C004_Id = ' . $contexto->empresa);
        return $linhas[0] ?? Nota::NAO_ENCONTRADA;
    }

    private static function pode(Contexto $contexto, string $nota): ?string
    {
        if (!$contexto->pode(189)) {
            return Nota::SEM_PERMISSAO;
        }
        if ($contexto->banco === null || !ctype_digit($nota)) {
            return Nota::NAO_ENCONTRADA;
        }
        return null;
    }

    /** @return list<array<string, mixed>> */
    private static function linhas(Contexto $contexto, string $sql): array
    {
        return Nota::linhas($contexto->banco, $sql);
    }

    private static function tem(Contexto $contexto, string $sql): bool
    {
        return self::linhas($contexto, $sql) !== array();
    }

    private static function letra(int $numero): string
    {
        $letras = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        if ($numero >= 1 && $numero <= 26) {
            return $letras[$numero - 1];
        }
        if ($numero > 26 && $numero <= 52) {
            return 'A' . $letras[$numero - 27];
        }
        return '';
    }

    /**
     * @param callable(Conexao): (list<array{0: string, 1: string, 2: string, 3: array<string, array{0: mixed, 1: mixed}>}>|string) $passos
     * @return array{ok: bool, geral?: string}
     */
    private static function transacao(Contexto $contexto, callable $passos): array
    {
        $banco = $contexto->banco;
        if ($banco === null || !$banco->iniciar()) {
            return self::erro(Nota::FALHA);
        }
        try {
            $auditorias = $passos($banco);
        } catch (\RuntimeException) {
            $auditorias = Nota::LEITURA;
        }
        if (is_string($auditorias)) {
            $banco->desfazer();
            return self::erro($auditorias);
        }
        if (!$banco->confirmar()) {
            $banco->desfazer();
            return self::erro(Nota::FALHA);
        }
        foreach ($auditorias as [$acao, $tabela, $id, $alterados]) {
            $registro = Auditoria::sql($acao, $tabela, $id, $alterados, $acao . ' ' . $tabela, $contexto->usuario, $contexto->ip);
            if ($registro !== '') {
                $banco->executar($registro);
            }
        }
        return array('ok' => true);
    }

    /** @return array{ok: false, geral: string} */
    private static function erro(string $mensagem): array
    {
        return array('ok' => false, 'geral' => $mensagem);
    }
}
