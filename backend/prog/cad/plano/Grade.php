<?php

namespace Fx\Prog\Cad\Plano;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D014')
            ->juntar('LEFT JOIN D032 ON D032_Id=D014_D032_Id')
            ->juntar('LEFT JOIN D024 ON D024_Id=D014_D024_Id')
            ->juntar('LEFT JOIN D031 ON D031_Id=D014_D031_Id')
            ->juntar('LEFT JOIN D154 ON D154_Id=D014_D154_Id')
            ->onde('D014_Flag_Ativo=\'S\'')
            ->ordenar('D014_Grupo')
            // Fica de fora a coluna livre excluirLinha (gExcluirLinha).
            // D014_Id: o legado formatava com campoGrupoNegrito(); aqui vai o valor da coluna.
            ->coluna('D014_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            // D014_Flag_Ativo: o legado formatava com validacheckAtivo(); aqui vai o valor da coluna.
            ->coluna('D014_Flag_Ativo', 'Ativo', array('colunaAlinhar' => 'center'))
            // D014_Flag_Plano: o legado formatava com campoGrupoNegrito(); aqui vai o valor da coluna.
            ->coluna('D014_Flag_Plano', 'Tipo', array('colunaExibir' => false))
            ->coluna('D014_Grupo', 'Balancete', array('colunaExibir' => false))
            ->coluna('D014_Grupo_DRE', 'DRE', array('colunaAlinhar' => 'center'))
            ->coluna('D032_Descricao', 'Grupo')
            ->coluna('D032_Id', 'ID Grupo', array('colunaExibir' => false))
            ->coluna('concat(D032_Tipo(D032_Tipo)," - ",D032_Descricao) as Grupo', 'Tipo', array('colunaExibir' => false))
            // IF(D154_Id>0,CONCAT(D154_Descricao," - ",D014_SubConta),D014_SubConta): o legado formatava com campoGrupoNegrito(); aqui vai o valor da coluna.
            ->coluna('IF(D154_Id>0,CONCAT(D154_Descricao," - ",D014_SubConta),D014_SubConta)', 'Conta')
            // D014_Dia_Vencimento: o legado formatava com campoGrupoNegrito(); aqui vai o valor da coluna.
            ->coluna('D014_Dia_Vencimento', 'Dia vencimento', array('colunaAlinhar' => 'center'))
            // D014_Flag_Tipo: o legado formatava com campoDebitoCredito(); aqui vai o valor da coluna.
            ->coluna('D014_Flag_Tipo', 'Tipo')
            ->coluna('D014_Flag_Verificar_Saldo', 'Verif.saldo?', array('colunaAlinhar' => 'center'))
            ->coluna('D014_Flag_Registrar_Conta', 'Registrar conta?', array('colunaAlinhar' => 'center'))
            ->coluna('D014_Flag_Pagamento_Unico', 'Pag.único?', array('colunaAlinhar' => 'center'))
            ->coluna('D031_Portador', 'Portador')
            ->coluna('D024_Nome_Empresa', 'Empresa')
            ->coluna('D014_D032_Id', 'Grupo', array('colunaExibir' => false))
            // Filtro D014_Flag_Tipo do tipo select não traduzido.
            ->filtro('D014_SubConta', 'Conta')
            ->filtro('D154_Descricao', 'Sub-Conta')
            ->filtro('D032_Descricao', 'Grupo')
            ->filtro('D014_Dia_Vencimento', 'Dia Vencimento')
            // Filtro Agrupar do tipo agrupar não traduzido.
            ->definicao();
    }
}
