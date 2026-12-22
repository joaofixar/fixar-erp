<?php

namespace Fx\Prog\Fis\Mdfeconfig;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Literal;
use Fx\Framework\Tela\Parte;

final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return self::lista($contexto, 'S');
    }

    /** Os veículos da empresa atual com o Ativo $ativo (cad064/grid.php:41-43; os Inativos com 'N'). */
    public static function lista(Contexto $contexto, string $ativo): Definicao
    {
        // Os CASE são os callbacks validaCampoTipoRodado, validaCampoCarroceria, validaCampoCategoria e validaCampoStatus.
        return Construtor::de('D170')
            ->juntar('LEFT JOIN D018 ON D018_Id = D170_D018_Id')
            ->juntar('LEFT JOIN D109 ON D109_Id = D170_D109_Id')
            ->onde('D170_Flag_Ativo = ' . Literal::texto($ativo) . ' AND D170_C004_Id = ' . Literal::texto((string) $contexto->empresa))
            ->ordenar('D170_Id')
            ->coluna('D170_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            ->coluna('D170_Identificacao_Veiculo', 'Identificação')
            ->coluna('D170_Placa', 'Placa')
            ->coluna('D170_Renavam', 'Renavam')
            ->coluna('D170_Tara', 'Tara')
            ->coluna('D170_Capacidade_Kg', 'Capacidade(Kg)')
            ->coluna('D170_Capacidade_M3', 'Capacidade(M³)')
            ->coluna("CASE D170_Flag_Rodado WHEN '01' THEN 'TRUCK' WHEN '02' THEN 'TOCO' WHEN '03' THEN 'CAVALO MECÂNICO' WHEN '04' THEN 'VAN' WHEN '05' THEN 'UTILITÁRIO' ELSE 'OUTROS' END AS fx_rodado", 'Tipo de rodado')
            ->coluna("CASE D170_Flag_Carroceria WHEN '00' THEN 'NÃO APLICÁVEL' WHEN '01' THEN 'ABERTA' WHEN '02' THEN 'FECHADA/BAÚ' WHEN '03' THEN 'GRANELEIRA' WHEN '04' THEN 'PORTA-CONTEINER' ELSE 'SIDER' END AS fx_carroceria", 'Carroceria')
            ->coluna('D018_UF', 'UF')
            ->coluna("CASE D170_Categoria WHEN '1' THEN 'REBOQUE' ELSE 'TRAÇÃO' END AS fx_categoria", 'Categoria')
            ->coluna('D109_Nome', 'Motorista')
            ->coluna("CASE D170_Flag_Ativo WHEN 'S' THEN 'ATIVO' ELSE 'INATIVO' END AS fx_status", 'Status')
            ->filtro('D170_Id', 'Id')
            ->filtro('D170_Identificacao_Veiculo', 'Identificação')
            ->filtro('D018_UF', 'UF')
            ->filtro('D170_Placa', 'Placa')
            ->filtro('D170_Renavam', 'Renavam')
            ->filtroEscolha('D170_Categoria', 'Categoria', Formulario::CATEGORIAS)
            ->filtroEscolha('D170_Flag_Rodado', 'Tipo de rodado', Formulario::RODADOS)
            ->filtroEscolha('D170_Flag_Carroceria', 'Carroceria', Formulario::CARROCERIAS)
            ->definicao();
    }
}
