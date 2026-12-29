<?php

namespace Fx\Prog\Est\Pagar;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Ordens\Grade as Ordens;

/**
 * Os títulos a pagar da T015 (srm001GridContasPagar, src/hardness3/prog/srm/srm001/grid.php:2227-2411).
 * Ficam de fora: excluir, a linha cinza do título pago e os totais de vencido e a vencer do rodapé. O total
 * a pagar do legado é o saldo mais o projetado (grid.php:2362): aqui o projetado sai por consulta/projetado.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return self::titulos($contexto)->definicao();
    }

    /** A mesma lista na D.I. (imp/dipagar), que acrescenta o recorte dela. */
    public static function titulos(Contexto $contexto): Construtor
    {
        return Construtor::de('T015')
            ->juntar('left join D024 on D024_Id=T015_D024_Id')
            ->juntar('left join D073 on D073_Id=T015_D073_Id')
            ->juntar('left join D031 on D031_Id=T015_D031_Id')
            ->juntar('left join D014 on D014_Id=T015_D014_Id')
            ->juntar('left join D154 on D154_Id=D014_D154_Id')
            // grid.php:2274-2275.
            ->onde('T015_C004_Id = ' . $contexto->empresa)
            ->onde('(T015_T015_Id_Agrupado <= 0 OR T015_T015_Id_Agrupado IS NULL)')
            ->ordenar('T015_Id DESC')
            ->coluna('T015_Id', 'ID', array('chavePrimaria' => true, 'tipo' => 'numero', 'estreita' => true))
            ->coluna('concat(D024_Cnpj,D024_Cpf) as Documento', 'CNPJ/CPF', array('estreita' => true))
            ->coluna('D024_Id', 'Cód', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('D024_Nome_Empresa', 'Fornecedor', array('titulo' => true))
            ->coluna("IF(D154_Id>0,CONCAT(D154_Descricao,' - ',D014_SubConta),D014_SubConta) as Conta", 'Conta')
            ->coluna('T015_Numero_Duplicata', 'N. dupli.', array('estreita' => true))
            ->coluna("concat(T015_Numero_Parcela,'/',T015_Total_Parcelas) as Parcelas", 'Parc.', array('estreita' => true))
            ->coluna('T015_Data_Emissao', 'Emissão', array('estreita' => true))
            ->coluna('datediff(T015_Data_Vencimento,T015_Data_Emissao) as Prazo', 'Prazo', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T015_Data_Vencimento', 'Vencimento', array('estreita' => true))
            // Título em aberto tem pagamento 0000-00-00 (grid.php:2283).
            ->coluna("NULLIF(T015_Data_Pagamento,'0000-00-00') as Pagamento", 'Pagamento', array('estreita' => true))
            ->coluna('T015_Valor_Duplicata', 'Valor', Ordens::valor())
            ->coluna('T015_Valor_Juros', 'Juros', Ordens::valor())
            ->coluna('T015_Valor_Desconto', 'Desconto', Ordens::valor())
            // O legado soma embaixo o pago e o total a pagar, que é o saldo mais o projetado (grid.php:2359 e 2362).
            ->coluna('T015_Valor_Pago', 'Pago', Ordens::total())
            ->coluna('T015_Valor_Total', 'Total', Ordens::valor())
            ->coluna('T015_Valor_Saldo', 'Saldo', Ordens::total())
            ->coluna('D031_Portador', 'Portador')
            ->coluna('D073_Nome', 'Centro custo')
            ->coluna('T015_Observacao', 'Observação')
            ->coluna('T015_T013_Id', 'ID nota', array('tipo' => 'numero', 'estreita' => true))
            ->filtro('D024_Nome_Fantasia, D024_Nome_Empresa', 'Fornecedor')
            ->filtro('D014_SubConta', 'Conta')
            ->filtro('T015_Numero_Duplicata', 'Duplicata')
            ->filtro('T015_Data_Emissao', 'Emissão', 'data')
            ->filtro('T015_Data_Vencimento', 'Vencimento', 'data')
            ->filtro('T015_Data_Pagamento', 'Pagamento', 'data')
            ->filtro('T015_Valor_Duplicata, T015_Valor_Total', 'Valor', 'numero')
            ->filtro('T015_Valor_Pago', 'Pago', 'numero')
            ->filtro('T015_Valor_Total', 'Total', 'numero')
            ->filtro('D031_Portador', 'Portador')
            ->filtro('D073_Nome', 'Centro de custo');
    }
}
