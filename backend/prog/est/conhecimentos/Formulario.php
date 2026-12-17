<?php

namespace Fx\Prog\Est\Conhecimentos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** O cadastro do conhecimento (est005FormCadastroConhecimento, form.php:381). */
final class Formulario implements Parte
{
    private const SIM = array('S' => 'Sim', 'N' => 'Não');

    private const SITUACAO = array(
        '00' => 'Documento regular', '01' => 'Escrituração extemporânea de documento regular',
        '02' => 'Documento cancelado', '03' => 'Escrituração extemporânea de documento cancelado',
        '04' => 'NF-e, NFC-e ou CT-e denegado', '05' => 'NF-e, NFC-e ou CT-e - Numeração inutilizada',
        '06' => 'Documento Fiscal Complementar', '07' => 'Escrituração extemporânea de documento complementar',
        '08' => 'Documento Fiscal emitido com base em Regime Especial ou Norma Específica',
    );

    private const FRETE = array(
        '' => '...', '0' => 'Por conta do emitente', '1' => 'Por conta do destinatário/remetente',
        '2' => 'Por conta de terceiros', '9' => 'Sem cobrança de frete',
    );

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T084', 'T084_Id')
            ->busca('T084_D022_Id', 'Transportadora', 'cad/transportadoras', array('largura' => 6))
            ->busca('T084_D024_Id', 'Fornecedor/Cliente', 'cad/fornecedores', array('largura' => 6))
            ->texto('T084_Numero_Conhecimento', 'Número', array('maximo' => 20, 'largura' => 3))
            ->data('T084_Data_Lancamento', 'Lançamento', array('largura' => 3))
            ->data('T084_Data_Emissao', 'Emissão', array('largura' => 3))
            ->data('T084_Data_Vencimento', 'Vencimento', array('largura' => 3))
            ->valor('T084_Valor_Conhecimento', 'Valor', 2, array('largura' => 3))
            ->valor('T084_Valor_Base_ICMS', 'Base ICMS', 2, array('largura' => 3))
            ->valor('T084_Aliquota_ICMS', 'Alíquota ICMS', 2, array('largura' => 3))
            ->valor('T084_Valor_ICMS', 'Valor ICMS', 2, array('largura' => 3))
            ->valor('T084_Valor_ICMS_ST', 'Valor ICMS ST', 2, array('largura' => 3))
            ->escolhaDaBase('T084_D006_Id', 'CFOP', 'D006', 'D006_Id', 'D006_Codigo_CFOP', "WHERE IFNULL(D006_Flag_Inativo, 'N') != 'S' ORDER BY D006_Codigo_CFOP", true, array('largura' => 4))
            ->escolhaDaBase('T084_D073_Id', 'Centro de custo', 'D073', 'D073_Id', 'D073_Nome', 'ORDER BY D073_Nome', true, array('largura' => 4))
            ->escolha('T084_Flag_Fechado', 'Finalizado', self::SIM, array('value' => 'N', 'largura' => 3))
            ->valor('T084_Valor_Base_PIS', 'Base PIS', 2, array('largura' => 3))
            ->valor('T084_Valor_Base_COFINS', 'Base COFINS', 2, array('largura' => 3))
            ->valor('T084_Aliquota_PIS', 'Alíquota PIS', 2, array('largura' => 3))
            ->valor('T084_Aliquota_COFINS', 'Alíquota COFINS', 2, array('largura' => 3))
            ->valor('T084_Valor_PIS', 'Valor PIS', 2, array('largura' => 3))
            ->valor('T084_Valor_COFINS', 'Valor COFINS', 2, array('largura' => 3))
            ->escolha('T084_Situacao', 'Situação', self::SITUACAO, array('value' => '00', 'largura' => 4))
            ->escolha('T084_Indicador_Tipo_Frete', 'Frete por conta', self::FRETE, array('largura' => 4))
            ->definicao();
    }
}
