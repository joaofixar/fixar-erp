<?php

namespace Fx\Prog\Est\Notasrecebidas;

use Fx\Dominio\Estoque\Historico;
use Fx\Framework\Banco\Conexao;
use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Auditoria;
use Fx\Framework\Literal;

/**
 * Finalizar, reprocessar, cancelar, reverter e excluir a nota recebida (EST004.php).
 * Compras trava a nota; o estoque e o financeiro recusam sem essa trava.
 *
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
    /** Sem par no Hardness, que finaliza a nota vazia sem lançar nada. */
    public const SEM_ITENS = 'Esta nota não tem itens. Inclua os itens antes de finalizar.';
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
                    . ' LEFT JOIN T013 ON T013_Id = T014_T013_Id SET T014_D003_Id = D001_D003_Id, T014_Flag_Classificacao = 0 WHERE T014_T013_Id = ' . Literal::texto($nota),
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
            . ' T014_Percentual_Reducao_ICMS, T014_Valor_Base_ICMS, T014_Percentual_Reducao_IPI, T014_Valor_Base_IPI, T014_Flag_Origem_Produto, T014_Codigo_Barras,'
            . ' D006_Flag_Credita_IPI, D006_Flag_Venda_Compra_Outros, D049_Id, D049_Flag_Nacional_Importado, D049_Origem_Mercadoria, D049_Flag_ICF_Temporario,'
            . ' D001_Id, D001_Codigo_Barras, D001_Codigo_Barras_Tributavel, D009_Valor_Preco_Tabela, T066_D004_Id, T225_Id, T219_Id, T219_T006_Id, T006_T225_Id,'
            . ' T014A_Codigo_Barras_Tributavel, T014A_Ficha_Conteudo_Importacao,'
            . ' IF(IFNULL(T014_Id_Duplicado, 0) > 0 OR EXISTS(SELECT 1 FROM T014 D WHERE D.T014_Id_Duplicado = T014.T014_Id),'
            . ' (SELECT SUM(S.T014_Quantidade) FROM T014 S WHERE S.T014_T013_Id = T014.T014_T013_Id AND S.T014_D009_Id = T014.T014_D009_Id), T014_Quantidade) AS quantidade_rateio,'
            . ' D001_Codigo_Produto, T014A_Valor_Custo_Final_Liquido_Unitario, T014A_Valor_Acrescimo_Custo, T014A_Valor_Frete_NFS, T014A_Valor_CBS, T014A_Valor_IBS,'
            . ' T014A_Aliquota_CBS_Efetiva, T014A_Aliquota_IBS_UF_Efetiva, T014A_Aliquota_IBS_Municipal_Efetiva'
            . ' FROM T014 LEFT JOIN D006 ON D006_Id = T014_D006_Id LEFT JOIN D009 ON D009_Id = T014_D009_Id'
            . ' LEFT JOIN D049 ON D049_Id = D009_D049_Id LEFT JOIN D001 ON D001_Id = D049_D001_Id LEFT JOIN T001 ON T001_T014_Id = T014_Id'
            . ' LEFT JOIN T014A ON T014A_T014_Id = T014_Id LEFT JOIN T066 ON T066_Id = T014_T066_Id LEFT JOIN T225 ON T225_Id = T014_T225_Id'
            . ' LEFT JOIN T219 ON T219_Id = T225_T219_Id LEFT JOIN T006 ON T006_Id = T219_T006_Id WHERE T014_T013_Id = ' . $nota . ' AND T001_Id IS NULL';
        return self::transacao($contexto, static function (Conexao $banco) use ($contexto, $nota, $cab, $sql): array|string {
            if (Nota::linhas($banco, "SELECT 'fx_tem_itens' AS fx_origem, T014_Id FROM T014 WHERE T014_T013_Id = ? LIMIT 1", array($nota)) === array()) {
                return self::SEM_ITENS;
            }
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
        // form_func-ajax.php:381-480: todos os produtos da nota, as últimas 20 linhas de cada.
        return self::transacao($contexto, static function (Conexao $banco) use ($contexto, $nota): array|string {
            return self::reprocessarSaldo($banco, $contexto, self::produtos($banco, $nota), 20) ?? array();
        });
    }

    /** @return list<mixed> */
    private static function produtos(Conexao $banco, string $nota): array
    {
        return array_column(Nota::linhas($banco, "SELECT 'fx_reprocessa' AS fx_origem, T014_D009_Id FROM T014 WHERE T014_T013_Id = ? AND T014_D009_Id > 0", array($nota)), 'T014_D009_Id');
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
        return self::transacao($contexto, static function (Conexao $banco) use ($contexto, $nota, $motivoSql): array|string {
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
                // EST004.php:6341, só desta nota: o legado repassa todas as canceladas.
                "UPDATE T072 SET T072_Flag_Atualizado = 'S' WHERE T072_T013_Id = " . Literal::texto($nota),
            );
            foreach ($passos as $sql) {
                if ($banco->executar($sql) === false) {
                    return Nota::FALHA;
                }
            }
            $saldo = self::reprocessarSaldo($banco, $contexto, self::produtos($banco, $nota), 500);
            if ($saldo !== null) {
                return $saldo;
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
            // EST004.php:8234: o item dividido na entrada rateia o imposto pela quantidade total do produto na nota.
            $divisor = (float) ($item['quantidade_rateio'] ?? $quantidade);
            $divisor = $divisor > 0 ? $divisor : 1.0;
            $campos = self::historico($nota, $cab, $item, $flag, $quantidade, $divisor);
            $sql = 'INSERT INTO T001 (T001_Data_Lancamento, T001_' . implode(', T001_', array_keys($campos)) . ') VALUES (CURDATE(), ' . implode(', ', array_fill(0, count($campos), '?')) . ')';
            $gerado = Nota::semEstrito($banco, $sql, array_values($campos));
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
            $cadastro = self::atualizarCadastro($banco, $contexto, $cab, $item);
            if ($cadastro === null) {
                return Nota::FALHA;
            }
            array_push($auditorias, ...$cadastro);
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
        $ordens = self::statusDasOrdens($banco, $nota);
        if ($ordens === null) {
            return Nota::FALHA;
        }
        array_push($auditorias, ...$ordens);
        $saldo = self::reprocessarSaldo($banco, $contexto, array_column($itens, 'T014_D009_Id'), 20);
        if ($saldo !== null) {
            return $saldo;
        }
        $auditorias[] = array('U', 'T013', $nota, array('T013_Flag_Estoque_Finalizado' => array('N', 'S')));
        return $auditorias;
    }

    /**
     * As colunas do T001 da entrada, sem a data (EST004.php:8272-8418).
     * shortcut: nota importada sem T013_Valor_Dolar mantém o custo em reais, porque o legado dividiria por zero.
     *
     * @param array<string, mixed> $cab
     * @param array<string, mixed> $item
     * @return array<string, string>
     */
    private static function historico(string $nota, array $cab, array $item, string $flag, float $quantidade, float $divisor): array
    {
        $v = static fn (string $campo): float => (float) ($item[$campo] ?? 0);
        $u = static fn (string $campo): float => $v($campo) / $divisor;
        $r = static fn (float $valor, int $casas = 2): string => number_format($valor, $casas, ',', '.');
        $freteNfs = $quantidade > 0 ? $v('T014A_Valor_Frete_NFS') / $quantidade : 0.0;
        $custo = $v('T014_Valor_Custo_Unitario');
        $final = $v('T014_Valor_Custo_Final_Unitario');

        $demonstrativo = array(
            ' ,,Preço,,' . $r($custo),
            '-,,Desconto nos Itens,,' . $r($v('T014_Valor_Desconto_Unitario')),
            ' ,,Preço Liquido,,' . $r($custo - $v('T014_Valor_Desconto_Unitario')),
            '-,,' . ($item['T014_Aliquota_ICMS'] ?? '0') . '% ICMS,,' . $r($u('T014_Valor_ICMS')),
        );
        if (($item['D006_Flag_Credita_IPI'] ?? '') !== 'S') {
            $demonstrativo[] = '+,,' . ($item['T014_Aliquota_IPI'] ?? '0') . '% IPI,,' . $r($u('T014_Valor_IPI'));
        }
        // EST004.php:8291: na transferência com ST da empresa 2 o valor é só informativo, sem o sinal.
        $informativo = ($cab['D006_Flag_Substituicao_Tributaria'] ?? '') === 'S' && ($cab['D006_Flag_Venda_Compra_Outros'] ?? '') === 'T' && (string) ($cab['T013_C004_Id'] ?? '') === '2';
        $demonstrativo[] = ($informativo ? ' ' : '+') . ',,ICMS Substituição,,' . $r($v('T014_Valor_ICMS_Substituicao_Unitario'));
        $demonstrativo[] = '+,,Frete,,' . $r($u('T014_Valor_Frete'));
        if ($freteNfs > 0) {
            $demonstrativo[] = '+,,Frete NFS,,' . $r($freteNfs);
        }
        $demonstrativo[] = '+,,Seguro,,' . $r($u('T014_Valor_Seguro'));
        $demonstrativo[] = '+,,Despesas Acessórias,,' . $r($u('T014_Valor_Despesas_Acessorias'));
        if ($v('T014A_Valor_Acrescimo_Custo') > 0) {
            $demonstrativo[] = '+,,Acrescimo,,' . $r($v('T014A_Valor_Acrescimo_Custo'));
        }
        $demonstrativo[] = '=,,Custo Final,,' . $r($final);
        $dolar = (float) ($cab['T013_Valor_Dolar'] ?? 0);
        if (($item['D049_Flag_Nacional_Importado'] ?? '') === 'I' && $dolar > 0) {
            $final /= $dolar;
            $demonstrativo[] = '=,,Dólar,,' . $r($dolar, 4);
            $demonstrativo[] = '=,,Custo Final US,,' . $r($final);
        }
        array_push($demonstrativo, '', ',,% Redução ICMS,,' . $r($v('T014_Percentual_Reducao_ICMS')), ',,Base ICMS,,' . $r($u('T014_Valor_Base_ICMS')),
            '', ',,% Redução IPI,,' . $r($v('T014_Percentual_Reducao_IPI')), ',,Base IPI,,' . $r($u('T014_Valor_Base_IPI')));

        $st = $u('T014_Valor_ICMS_Substituicao');
        $baseSt = $custo + $u('T014_Valor_IPI');
        return array_map(static fn (mixed $valor): string => is_float($valor) ? number_format($valor, 6, '.', '') : (string) $valor, array(
            'D024_Id' => $cab['T013_D024_Id'] ?? '',
            'T014_Id' => $item['T014_Id'],
            'T013_Id' => $nota,
            'D009_Id' => $item['T014_D009_Id'] ?? '',
            'C004_Id' => $item['T014_C004_Id'] ?? $cab['T013_C004_Id'] ?? '',
            'D006_Id' => $item['T014_D006_Id'] ?? '',
            'T066_Id' => $item['T014_T066_Id'] ?? '',
            'D004_Id' => $item['T066_D004_Id'] ?? '',
            'Codigo_Produto' => $item['T014_Codigo_Produto'] ?? '',
            'Descricao_Operacao' => 'NF-' . ($cab['T013_Numero_Nota_Fiscal'] ?? ''),
            'Quantidade' => $quantidade,
            'Flag_Operacao' => $flag,
            'Valor_Preco_Unitario' => $custo,
            'Valor_Custo_Unitario' => $final,
            'Flag_Atualiza_Custo' => $item['D006_Flag_Atualiza_Custo'] ?? 'N',
            'Quantidade_Saldo' => '0',
            'Demonstrativo_Custo' => implode("\n", $demonstrativo),
            'Flag_Devolucao' => $item['D006_Flag_Devolucao'] ?? 'N',
            'Valor_ST_Unitario' => $v('T014_Valor_ICMS_Substituicao_Unitario'),
            'Valor_ICMS' => $u('T014_Valor_ICMS'),
            'Aliquota_ICMS' => $v('T014_Aliquota_ICMS'),
            'Valor_IPI' => $u('T014_Valor_IPI'),
            'Aliquota_IPI' => $v('T014_Aliquota_IPI'),
            'Valor_ST' => $st,
            'Percentual_ST' => $baseSt > 0 ? max(0.0, $st / $baseSt * 100) : 0.0,
            'Valor_Frete' => $u('T014_Valor_Frete') + $freteNfs,
            'Valor_Seguro' => $u('T014_Valor_Seguro'),
            'Valor_Despesas_Acessorias' => $u('T014_Valor_Despesas_Acessorias'),
            'Valor_Desconto_Unitario' => $v('T014_Valor_Desconto_Unitario'),
            'Valor_ICMS_Diferenca_Aliquotas' => $quantidade > 0 ? $v('T014_Valor_ICMS_Diferenca_Aliquotas') / $quantidade : 0.0,
            'Aliquota_ICMS_Diferenca_Aliquotas' => $v('T014_Aliquota_ICMS_Diferenca_Aliquotas'),
            'Aliquota_PIS' => $v('T014_Aliquota_PIS'),
            'Valor_PIS' => $u('T014_Valor_PIS'),
            'Aliquota_COFINS' => $v('T014_Aliquota_COFINS'),
            'Valor_COFINS' => $u('T014_Valor_COFINS'),
        ));
    }

    /**
     * O que a entrada muda no cadastro e no pedido (EST004.php:8445-8469 e 8555-8705), aqui na mesma transação.
     *
     * @param array<string, mixed> $cab
     * @param array<string, mixed> $item
     * @return list<array{0: string, 1: string, 2: string, 3: array<string, array{0: mixed, 1: mixed}>}>|null null quando a gravação falha
     */
    private static function atualizarCadastro(Conexao $banco, Contexto $contexto, array $cab, array $item): ?array
    {
        $i = static fn (string $campo): string => trim((string) ($item[$campo] ?? ''));
        $d009 = $i('T014_D009_Id');
        $d049 = $i('D049_Id');
        $d001 = $i('D001_Id');
        $fornecedor = (string) ($cab['T013_D024_Id'] ?? '');
        $compra = $i('D006_Flag_Venda_Compra_Outros') === 'C';
        $passos = array();
        if ((int) $i('T219_T006_Id') > 0) {
            $passos[] = array('UPDATE T006 SET T006_T219_Id = ?, T006_T225_Id = ? WHERE T006_Id = ? OR T006_T006_Id_Dividir = ?',
                array($i('T219_Id'), $i('T225_Id'), $i('T219_T006_Id'), $i('T219_T006_Id')), array('U', 'T006', $i('T219_T006_Id'), array('T006_T225_Id' => array($i('T006_T225_Id'), $i('T225_Id')))));
        }
        if ((int) $d001 > 0) {
            $origem = $i('T014_Flag_Origem_Produto');
            if ($compra && $contexto->configuracao('atualizarOrigemProdutoComNotaRecebida') === 'S' && preg_match('/^[0-8]$/', $origem) === 1 && $origem !== $i('D049_Origem_Mercadoria')) {
                $passos[] = array('UPDATE D049 SET D049_Origem_Mercadoria = ? WHERE D049_Id = ?', array($origem, $d049),
                    array('U', 'D049', $d049, array('D049_Origem_Mercadoria' => array($i('D049_Origem_Mercadoria'), $origem))));
            }
            if ($i('D049_Flag_ICF_Temporario') === 'S') {
                $passos[] = array("UPDATE D049 SET D049_ICF = 0, D049_Flag_ICF_Temporario = 'X' WHERE D049_Id = ?", array($d049),
                    array('U', 'D049', $d049, array('D049_Flag_ICF_Temporario' => array('S', 'X'))));
            }
            if ($contexto->configuracao('zeraCustoManualFinalizarEstoqueEntrada') === 'S' && $i('D006_Flag_Atualiza_Custo') === 'S' && (float) $i('D009_Valor_Preco_Tabela') > 0) {
                $passos[] = array('UPDATE D009 SET D009_Valor_Preco_Tabela = 0 WHERE D009_Id = ?', array($d009),
                    array('U', 'D009', $d009, array('D009_Valor_Preco_Tabela' => array($i('D009_Valor_Preco_Tabela'), '0'))));
            }
            if ($i('T014A_Ficha_Conteudo_Importacao') !== '') {
                $passos[] = array('UPDATE D009A SET D009A_Ficha_Conteudo_Importacao = ? WHERE D009A_D009_Id = ?', array($i('T014A_Ficha_Conteudo_Importacao'), $d009), null);
            }
            if ($contexto->configuracao('cadastrarGtinApartirDeNF') === 'S') {
                foreach (array('D001_Codigo_Barras' => 'T014_Codigo_Barras', 'D001_Codigo_Barras_Tributavel' => 'T014A_Codigo_Barras_Tributavel') as $destino => $campo) {
                    if ($i($campo) !== '' && $i($campo) !== $i($destino)) {
                        $passos[] = array('UPDATE D001 SET ' . $destino . ' = ? WHERE D001_Id = ?', array($i($campo), $d001), array('U', 'D001', $d001, array($destino => array($i($destino), $i($campo)))));
                    }
                }
            }
            $codigo = $i('T014_Codigo_Produto');
            if ($codigo !== '' && $codigo !== $i('D001_Codigo_Produto')) {
                // CAD002::definirCodigoFornecedor (CAD002.php:5288).
                $ja = Nota::linhas($banco, "SELECT 'fx_estoque_d083' AS fx_origem, D083_Id, D083_Codigo_Produto_Fornecedor FROM D083 WHERE D083_D001_Id = ? AND D083_D024_Id = ? LIMIT 1", array($d001, $fornecedor));
                $passos[] = $ja !== array()
                    ? array("UPDATE D083 SET D083_Codigo_Produto_Fornecedor = ?, D083_Flag_Fornecedor = 'S' WHERE D083_Id = ?", array($codigo, (string) $ja[0]['D083_Id']),
                        array('U', 'D083', (string) $ja[0]['D083_Id'], array('D083_Codigo_Produto_Fornecedor' => array($ja[0]['D083_Codigo_Produto_Fornecedor'] ?? null, $codigo))))
                    : array("INSERT INTO D083 (D083_D049_Id, D083_D001_Id, D083_D024_Id, D083_Data_Cadastro, D083_Flag_Cliente, D083_Flag_Fornecedor, D083_Codigo_Produto_Fornecedor, D083_Codigo_Barras)"
                        . " VALUES (?, ?, ?, CURDATE(), 'N', 'S', ?, '')", array($d049, $d001, $fornecedor, $codigo), array('I', 'D083', '', array('D083_Codigo_Produto_Fornecedor' => array(null, $codigo))));
            }
            if ($compra && (string) ($cab['T013_Flag_Finalidade_NFe'] ?? '') === '1'
                && Nota::linhas($banco, "SELECT 'fx_estoque_t241' AS fx_origem, T241_Id FROM T241 WHERE T241_D001_Id = ? AND T241_D024_Id = ? LIMIT 1", array($d001, $fornecedor)) === array()) {
                $passos[] = array('INSERT INTO T241 (T241_D001_Id, T241_D024_Id, T241_Data) VALUES (?, ?, CURDATE())', array($d001, $fornecedor),
                    array('I', 'T241', '', array('T241_D001_Id' => array(null, $d001))));
            }
        }
        $auditorias = array();
        foreach ($passos as [$sql, $valores, $auditoria]) {
            $gerado = $banco->executar($sql, $valores);
            if ($gerado === false) {
                return null;
            }
            if ($auditoria !== null) {
                $auditoria[2] = $auditoria[2] !== '' ? $auditoria[2] : (string) $gerado;
                $auditorias[] = $auditoria;
            }
        }
        return $auditorias;
    }

    /**
     * alterarStatusOCVinculada (EST004.php:9010): a OC toda recebida vai a 10; a parcial, a 9.
     *
     * @return list<array{0: string, 1: string, 2: string, 3: array<string, array{0: mixed, 1: mixed}>}>|null null quando a gravação falha
     */
    private static function statusDasOrdens(Conexao $banco, string $nota): ?array
    {
        $ordens = Nota::linhas($banco, "SELECT 'fx_estoque_oc' AS fx_origem, T224_Id, T224_Flag_Status,"
            . " (SELECT SUM(T225_Quantidade) FROM T225 WHERE T225_T224_Id = T224_Id AND T225_Flag_Cancelada != 'S') AS pedida,"
            . ' (SELECT SUM(R.T014_Quantidade) FROM T014 R JOIN T225 ON T225_Id = R.T014_T225_Id JOIN T013 ON T013_Id = R.T014_T013_Id'
            . " WHERE T225_T224_Id = T224_Id AND T225_Flag_Cancelada != 'S' AND R.T014_Flag_Cancelada != 'S' AND T013_Flag_Estoque_Finalizado = 'S') AS recebida"
            . ' FROM T224 WHERE T224_Id IN (SELECT T225_T224_Id FROM T225 JOIN T014 ON T014_T225_Id = T225_Id WHERE T014_T013_Id = ?)', array($nota));
        $auditorias = array();
        foreach ($ordens as $ordem) {
            $pedida = (float) ($ordem['pedida'] ?? 0);
            $status = $pedida > 0 && round((float) ($ordem['recebida'] ?? 0) / $pedida, 2) >= 1 ? '10' : '9';
            if ($banco->executar('UPDATE T224 SET T224_Flag_Status = ?, T224_Nome_Status = T224_Status_Pedido(?, T224_Id) WHERE T224_Id = ?', array($status, $status, (string) $ordem['T224_Id'])) === false) {
                return null;
            }
            $auditorias[] = array('U', 'T224', (string) $ordem['T224_Id'], array('T224_Flag_Status' => array($ordem['T224_Flag_Status'] ?? null, $status)));
        }
        return $auditorias;
    }

    /**
     * O saldo dos produtos depois da entrada ou do cancelamento: as últimas linhas e, se não fecharem, o histórico inteiro
     * (EST004.php:6328 e form_func-ajax.php:464).
     * O custo do cadastro entra aqui (CAD002.php:1637). shortcut: preço de loja, estatística de compra e T289
     * ficam para o processo automático (D009A_Flag_Atualizar_Estoque); e só a empresa da nota
     * (reprocessarHistoricoTodasEmpresas = 'N').
     *
     * @param array<int, mixed> $produtos
     */
    private static function reprocessarSaldo(Conexao $banco, Contexto $contexto, array $produtos, int $linhas): ?string
    {
        foreach (array_unique(array_map('strval', $produtos)) as $produto) {
            if ((int) $produto <= 0 || Historico::reprocessarEntrada($banco, $contexto, $produto, $linhas) === null) {
                continue;
            }
            $erro = Historico::reprocessarEntrada($banco, $contexto, $produto, PHP_INT_MAX);
            if ($erro !== null) {
                return $erro;
            }
        }
        return null;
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
            if (Nota::semEstrito($banco, $sql, array_values($campos)) === false) {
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
        // A nota só de mão-de-obra não tem itens (EST004.php:7338 compara com zero).
        if ((float) ($cab['T013_Valor_Mao_Obra'] ?? 0) <= 0 && !self::tem($contexto, "SELECT 'fx_tem_itens' AS fx_origem, T014_Id FROM T014 WHERE T014_T013_Id = " . $nota . ' LIMIT 1')) {
            return self::SEM_ITENS;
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
