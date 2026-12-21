<?php

namespace Fx\Prog\Ven\Notas;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * A nota na ficha, só para consulta (ticket 07; a edição é a pergunta 7 da spec): as abas
 * Cabeçalho, Mais e Adicionais do ven003FormPrincipal (ven003/form.php:92-260), os totais do
 * ven003FormTotais (form.php:582) e o técnico (form.php:679). O cliente fica no cabeçalho da ficha.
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

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T007', 'T007_Id')
            ->secao('Nota', true)
            ->texto('T007_Numero_Nota_Fiscal', 'Número', array('largura' => 3))
            ->texto('T007_Serie', 'Série', array('largura' => 2))
            ->escolha('T007_Flag_ACP', 'Modelo', self::MODELOS, array('largura' => 3))
            ->escolha('T007_Flag_Finalidade_NFe', 'Finalidade', self::FINALIDADES, array('largura' => 4))
            ->data('T007_Data_Emissao', 'Emissão')
            ->texto('T007_Hora_Emissao', 'Hora', array('largura' => 2))
            ->data('T007_Data_Saida', 'Saída')
            ->texto('T007_T005_Id', 'Pedido', array('largura' => 3))
            ->escolhaDaBase('T007_D006_Id', 'CFOP', 'D006', 'D006_Id', "CONCAT(D006_Codigo_CFOP, ' - ', D006_Descricao)")
            ->escolhaDaBase('T007_C007_Id_Vendedor_Interno', 'Vendedor', 'C007', 'C007_Id', 'C007_Nome')
            ->secao('Transporte', true)
            ->escolhaDaBase('T007_D022_Id', 'Transportadora', 'D022', 'D022_Id', 'D022_Nome_Empresa')
            ->escolha('T007_Flag_Frete', 'Frete', self::FRETES, array('largura' => 6))
            ->texto('T007_Transportadora_Placa_Veiculo', 'Placa', array('largura' => 3))
            ->texto('T007_Quantidade_Volumes', 'Volumes', array('largura' => 2))
            ->texto('T007_Especie', 'Espécie', array('largura' => 3))
            ->valor('T007_Peso_Liquido', 'Peso líquido', 3)
            ->valor('T007_Peso_Bruto', 'Peso bruto', 3)
            ->secao('Totais', true)
            ->valor('T007_Valor_Total_Produtos_Sem_Desconto', 'Produtos')
            ->valor('T007_Valor_Desconto', 'Desconto')
            ->valor('T007_Valor_Frete', 'Frete')
            ->valor('T007_Valor_Seguro', 'Seguro')
            ->valor('T007_Valor_Despesas_Acessorias', 'Desp. acessórias')
            ->valor('T007_Valor_Total_IPI', 'IPI')
            ->valor('T007_Valor_ICMS_Substituicao_Retencao', 'ICMS ST')
            ->valor('T007_Valor_Total_ICMS', 'ICMS')
            ->valor('T007_Valor_Total_PIS', 'PIS')
            ->valor('T007_Valor_Total_COFINS', 'COFINS')
            ->valor('T007_Valor_Total', 'Total')
            ->secao('Observações', true)
            ->areaDeTexto('T007_Observacao_Nota_Fiscal_2', 'Observação destinatário')
            ->areaDeTexto('T007_Observacao_Nota_Fiscal_1', 'Observação fiscal')
            ->secao('Sefaz', true)
            ->texto('T007_Chave_Acesso_Nfe', 'Chave de acesso', array('largura' => 8))
            ->texto('T007_Numero_Protocolo_Nfe', 'Protocolo', array('largura' => 4))
            ->texto('T007_Numero_Protocolo_Cancelamento_Nfe', 'Protocolo do cancelamento', array('largura' => 4))
            ->areaDeTexto('T007_Observacao_Cancelamento', 'Motivo do cancelamento')
            ->texto('T007_Protocolo_Inutilizacao', 'Protocolo da inutilização', array('largura' => 4))
            ->texto('T007_Justificativa_Inutilizacao', 'Justificativa da inutilização', array('largura' => 8))
            ->definicao();
    }
}
