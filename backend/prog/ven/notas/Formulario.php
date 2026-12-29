<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Dominio\Fiscal\GeracaoDaDevolucao;
use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cabeçalho da nota: se preenche na inclusão sem pedido e na nota aberta; na travada, é consulta. As abas
 * Cabeçalho, Mais e Adicionais do ven003FormPrincipal (ven003/form.php:92-260), os totais do
 * ven003FormTotais (form.php:582) e o técnico (form.php:679). O modelo, o número e a série são do servidor.
 */
final class Formulario implements Parte
{
    /** As opções do ven003FormPrincipal (form.php:220-311). */
    public const FINALIDADES = array('1' => 'Normal', '2' => 'Complementar', '3' => 'Ajuste', '4' => 'Devolução de mercadoria', '5' => 'Nota de crédito', '6' => 'Nota de débito');
    public const MODELOS = array('3' => 'ACP', '4' => 'Cupom Fiscal', '6' => 'NF-e', '8' => 'NFC-e');
    public const FRETES = array(
        '0' => '0 - Contratação por conta do Remetente', '1' => '1 - Contratação por conta do Destinatário', '2' => '2 - Contratação por conta de Terceiros',
        '3' => '3 - Próprio por conta do Remetente', '4' => '4 - Próprio por conta do Destinatário', '9' => '9 - Sem frete',
    );
    private const DESTINOS = array('' => 'Pela UF do cliente', '1' => '1 - Interna', '2' => '2 - Interestadual', '3' => '3 - Com exterior');
    private const INTERMEDIADORES = array('' => '...', '0' => '0 - Operação sem intermediador', '1' => '1 - Operação em site ou plataforma de terceiros');
    private const CREDITOS = array(
        '' => '...', '01' => '01 - Multa e juros', '02' => '02 - Crédito presumido ZFM', '03' => '03 - Retorno por recusa total/não localização',
        '04' => '04 - Redução de valores', '05' => '05 - Transferência de crédito na sucessão', '06' => '06 - Retorno por recusa parcial',
    );
    private const DEBITOS = array(
        '' => '...', '01' => '01 - Transferência de créditos p/ cooperativas', '02' => '02 - Anulação de crédito por saídas imunes/isentas',
        '03' => '03 - Débitos de NF não processadas na apuração', '04' => '04 - Multa e juros', '05' => '05 - Transferência de crédito de sucessão',
        '06' => '06 - Pagamento antecipado', '07' => '07 - Perda em estoque', '08' => '08 - Desenquadramento do Simples Nacional',
    );

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T007', 'T007_Id')
            ->secao('Nota')
            ->busca('T007_D024_Id', 'Cliente', 'cad/clientes', array('largura' => 8, 'calcula' => true))
            ->texto('T007_Numero_Nota_Fiscal', 'Número', array('largura' => 2))
            ->texto('T007_Serie', 'Série', array('largura' => 2))
            ->escolha('T007_Flag_ACP', 'Modelo', self::MODELOS, array('largura' => 3, 'value' => '6'))
            ->escolha('T007_Flag_Entrada_Saida', 'Operação', array('' => '...', 'E' => 'Entrada', 'S' => 'Saída'), array('largura' => 3))
            ->escolha('T007_Flag_Finalidade_NFe', 'Finalidade', self::FINALIDADES, array('largura' => 3, 'value' => '1'))
            ->escolha('T007_Flag_Destino_Operacao', 'Destino', self::DESTINOS, array('largura' => 3))
            ->escolha('T007A_Tipo_NF_Credito', 'Tipo crédito', self::CREDITOS, array('largura' => 6))
            ->escolha('T007A_Tipo_NF_Debito', 'Tipo débito', self::DEBITOS, array('largura' => 6))
            ->data('T007_Data_Emissao', 'Emissão', array('value' => date('d/m/Y')))
            ->tempo('T007_Hora_Emissao', 'Hora emissão', array('value' => date('H:i')))
            ->data('T007_Data_Saida', 'Saída', array('value' => date('d/m/Y')))
            ->tempo('T007_Hora_Saida', 'Hora saída', array('value' => date('H:i')))
            ->escolha('T007_Flag_Indicador_Presenca', 'Presença', array('' => '...') + GeracaoDaDevolucao::PRESENCAS, array('largura' => 6))
            ->escolha('T007_Flag_Intermediador_Transacao', 'Intermediador', self::INTERMEDIADORES, array('largura' => 6))
            ->texto('T007_T005_Id', 'Pedido', array('largura' => 3))
            ->escolhaDaBase('T007_D006_Id', 'CFOP', 'D006', 'D006_Id', "CONCAT(D006_Codigo_CFOP, ' - ', D006_Descricao)")
            ->escolhaDaBase('T007_C007_Id_Vendedor_Interno', 'Vendedor', 'C007', 'C007_Id', 'C007_Nome', 'ORDER BY C007_Nome', true, array('value' => (string) $contexto->usuario))
            ->somenteLeitura('T007_Numero_Nota_Fiscal', 'T007_Serie', 'T007_Flag_ACP', 'T007_T005_Id', 'T007_D006_Id')
            ->secao('Transporte')
            ->busca('T007_D022_Id', 'Transportadora', 'cad/transportadoras', array('largura' => 6))
            ->escolha('T007_Flag_Frete', 'Frete por conta', self::FRETES, array('largura' => 6, 'value' => '0'))
            ->escolhaDaBase('T007_D036_Id', 'Transporte', 'D036', 'D036_Id', 'D036_Tipo_Transporte', '', true)
            ->texto('T007_Transportadora_Placa_Veiculo', 'Placa', array('maximo' => 8, 'largura' => 2))
            ->escolhaDaBase('T007_Estado_Veiculo', 'UF placa', 'D018', 'D018_UF', 'D018_UF', '', true, array('largura' => 2))
            ->texto('T007_Quantidade_Volumes', 'Volumes', array('maximo' => 9, 'largura' => 2))
            ->texto('T007_Especie', 'Espécie', array('maximo' => 20, 'largura' => 2))
            ->texto('T007_Marca', 'Marca', array('maximo' => 20, 'largura' => 3))
            ->texto('T007_Numero_Caixas', 'Número caixas', array('maximo' => 20, 'largura' => 3))
            ->valor('T007_Peso_Liquido', 'Peso líquido', 3)
            ->valor('T007_Peso_Bruto', 'Peso bruto', 3)
            // Sim: o peso sai dos itens a cada totalização, por cima do digitado (T007_Gravar_Totalizacao_4).
            ->escolha('T007_Flag_Totalizar_Peso', 'Totalizar peso', array('N' => 'Não', 'S' => 'Sim'), array('largura' => 2, 'value' => $contexto->configuracao('totalizarPesoVenda') === 'S' ? 'S' : 'N'))
            ->valor('T007_Valor_Frete', 'Valor frete')
            ->valor('T007_Valor_Seguro', 'Seguro')
            ->valor('T007_Valor_Despesas_Acessorias', 'Desp. acessórias')
            ->secao('Totais', true)
            ->valor('T007_Valor_Total_Produtos', 'Produtos')
            ->valor('T007_Valor_Desconto', 'Desconto')
            ->valor('T007_Valor_Total_IPI', 'IPI')
            ->valor('T007_Valor_ICMS_Substituicao_Retencao', 'ICMS ST')
            ->valor('T007_Valor_Total_ICMS', 'ICMS')
            ->valor('T007_Valor_Total_PIS', 'PIS')
            ->valor('T007_Valor_Total_COFINS', 'COFINS')
            ->valor('T007_Valor_Total', 'Total')
            ->secao('Observações')
            ->areaDeTexto('T007_Observacao_Nota_Fiscal_2', 'Observação destinatário')
            ->areaDeTexto('T007_Observacao_Nota_Fiscal_1', 'Observação fiscal')
            ->secao('Sefaz', true)
            ->texto('T007_Chave_Acesso_Nfe', 'Chave de acesso', array('largura' => 8))
            ->texto('T007_Numero_Protocolo_Nfe', 'Protocolo', array('largura' => 4))
            ->texto('T007_Numero_Protocolo_Cancelamento_Nfe', 'Protocolo do cancelamento', array('largura' => 4))
            ->areaDeTexto('T007_Observacao_Cancelamento', 'Motivo do cancelamento')
            ->texto('T007_Protocolo_Inutilizacao', 'Protocolo da inutilização', array('largura' => 4))
            ->texto('T007_Justificativa_Inutilizacao', 'Justificativa da inutilização', array('largura' => 8))
            ->obrigatorio('T007_D024_Id', 'T007_Data_Emissao', 'T007_Flag_Finalidade_NFe', 'T007_Flag_Indicador_Presenca')
            ->definicao();
    }
}
