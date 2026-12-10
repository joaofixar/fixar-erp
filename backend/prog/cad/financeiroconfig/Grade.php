<?php

namespace Fx\Prog\Cad\Financeiroconfig;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        // Os rótulos vêm dos callbacks do legado (prog/cad/cad022/grid_func-callback.php). O apelido é
        // obrigatório: sem ele o MySQL corta em 256 caracteres o nome da expressão longa e a célula sai vazia.
        return Construtor::de('D027')
            ->juntar('LEFT JOIN D007 ON D007_Id=D027_D007_Id')
            ->coluna('D027_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D027_Portador', 'Portador')
            ->coluna('D007_Nome_Banco', 'Banco')
            // campoTipo (grid_func-callback.php:3-24).
            ->coluna("CASE D027_Flag_Tipo WHEN '1' THEN 'BOLETO' WHEN '2' THEN 'CHEQUE' WHEN '3' THEN 'PROMISSÓRIA' WHEN '4' THEN 'E-COMMERCE' WHEN '5' THEN 'OUTROS' ELSE '' END AS fx_tipo", 'Tipo')
            // campoBoleto e campoCupom (grid_func-callback.php:36-50).
            ->coluna("CASE D027_Flag_Boleto WHEN 'S' THEN 'Sim' WHEN 'N' THEN 'Não' ELSE '' END AS fx_boleto", 'Emissão de boleto')
            ->coluna("CASE D027_Flag_Cupom WHEN 'S' THEN 'Sim' WHEN 'N' THEN 'Não' ELSE '' END AS fx_pdv", 'PDV')
            ->coluna("IF(D027_Flag_Cupom_Gaveta = 'S', 'Sim', 'Não') AS fx_gaveta", 'Gaveta')
            ->coluna('D027_Valor_Minimo_Parcela', 'Valor Mínimo Parcela', array('colunaCasasDecimais' => '2'))
            ->coluna('D027_Acrescimo_IPV', '% Acrescimo IPV', array('colunaCasasDecimais' => '2'))
            ->coluna('D027_Observacao', 'Observação')
            // campoFormaPagamento (grid_func-callback.php:69-126).
            ->coluna("CASE D027_Tipo_Forma_Pagamento_NFCE WHEN '01' THEN 'DINHEIRO' WHEN '02' THEN 'CHEQUE' WHEN '03' THEN 'CARTÃO DE CRÉDITO' WHEN '04' THEN 'CARTÃO DE DÉBITO' WHEN '05' THEN 'CRÉDITO LOJA' WHEN '10' THEN 'VALE ALIMENTAÇÃO' WHEN '11' THEN 'VALE REFEIÇÃO' WHEN '12' THEN 'VALE PRESENTE' WHEN '13' THEN 'VALE COMBUSTÍVEL' WHEN '14' THEN 'DUPLICATA MERCANTIL' WHEN '15' THEN 'BOLETO BANCÁRIO' WHEN '16' THEN 'DEPÓSITO BANCÁRIO' WHEN '17' THEN 'PIX' WHEN '18' THEN 'TRANSFERÊNCIA BANCÁRIA, CARTEIRA DIGITAL' WHEN '19' THEN 'PROGRAMA DE FIDELIDADE, CASHBACK, CRÉDITO VIRTUAL' WHEN '90' THEN 'SEM PAGAMENTO' WHEN '99' THEN 'OUTROS' ELSE '' END AS fx_forma", 'Forma Pagamento')
            ->coluna('D027_Cnpj_Instituicao_Pagamento', 'Cnpj Insti. Pagamento')
            ->coluna('D027_Cnpj_Intermediador_Transacao', 'Cnpj Inter. Transacao')
            ->filtro('D027_Portador', 'Portador')
            ->filtro('D027_Observacao', 'Observação')
            ->filtro('D007_Nome_Banco', 'Banco')
            ->definicao();
    }
}
