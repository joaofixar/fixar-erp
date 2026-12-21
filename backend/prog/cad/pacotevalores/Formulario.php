<?php

namespace Fx\Prog\Cad\Pacotevalores;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    /** cad017/form.php:532-561. */
    public const RATEIOS = array('C' => 'Custo', 'P' => 'Peso');

    public const TIPOS = array('V' => 'Valor fixo', 'F' => 'Fórmula');

    private const SIM_NAO = array('S' => 'Sim', 'N' => 'Não');

    private const NAO = array('value' => 'N');
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D192', 'D192_Id')
            // O pacote (D192_D190_Id) vem da lista filha. A ordem não está na ficha do legado: entra porque
            // a célula Ordem (colunaEditar) precisa do campo; na inclusão, as Regras põem o valor no fim.
            ->valor('D192_Ordem', 'Ordem', 0)
            ->escolhaDaBase('D192_D191_Id', 'Descrição', 'D191', 'D191_Id', 'D191_Descricao_Despesa', 'ORDER BY D191_Descricao_Despesa', false)
            ->valor('D192_Aliquota', 'Alíquota', 2, array('length' => array(20, 10)))
            ->escolha('D192_Flag_Soma_Base_IPI', 'Somar na base IPI', self::SIM_NAO, self::NAO)
            ->escolha('D192_Flag_Soma_Base_ICMS', 'Somar na base ICMS', self::SIM_NAO, self::NAO)
            ->escolha('D192_Flag_ME', 'Valor em ME', self::SIM_NAO, self::NAO)
            ->escolha('D192_Flag_Soma_Base_PIS', 'Somar na base PIS', self::SIM_NAO, self::NAO)
            ->escolha('D192_Flag_Soma_Base_COFINS', 'Somar na base COFINS', self::SIM_NAO, self::NAO)
            ->escolha('D192_Flag_Soma_Base_II', 'Somar na base II', self::SIM_NAO, self::NAO)
            ->escolha('D192_Flag_Soma_Custo', 'Somar no custo', self::SIM_NAO, self::NAO)
            ->escolha('D192_Flag_Soma_Preco_NFe', 'Somar no preço NFe', self::SIM_NAO, self::NAO)
            ->escolha('D192_Flag_Tipo_Rateio', 'Rateio', self::RATEIOS, array('value' => 'C'))
            ->escolha('D192_Flag_Base_Rateio', 'Base rateio', array('0' => '...', '1' => 'Total DI', '2' => 'Total Adição', '3' => 'Peso Adição'), array('value' => '0'))
            ->escolha('D192_Flag_Tipo', 'Tipo', array('0' => '...') + self::TIPOS, array('value' => '0'))
            ->valor('D192_Valor', 'Valor', 2, array('length' => array(20, 10)))
            ->areaDeTexto('D192_Formula', 'Fórmula', array('uppercase' => false))
            ->definicao();
    }
}
