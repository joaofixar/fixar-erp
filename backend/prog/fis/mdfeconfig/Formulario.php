<?php

namespace Fx\Prog\Fis\Mdfeconfig;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

final class Formulario implements Parte
{
    /** cad064/form.php. */
    public const RODADOS = array('01' => 'Truck', '02' => 'Toco', '03' => 'Cavalo Mecânico', '04' => 'Van', '05' => 'Utilitário', '06' => 'Outros');

    public const CARROCERIAS = array('00' => 'Não aplicável', '01' => 'Aberta', '02' => 'Fechada/Baú', '03' => 'Graneleira', '04' => 'Porta-conteiner', '05' => 'Sider');

    public const CATEGORIAS = array('1' => 'Reboque', '2' => 'Tração');

    public function definicao(Contexto $contexto): Definicao
    {
        // Fica de fora o botão Novo Motorista (btnIncluirMotorista): o motorista se cadastra em Funcionários.
        return Construtor::de('D170', 'D170_Id')
            ->texto('D170_Identificacao_Veiculo', 'Identificação')
            ->texto('D170_Placa', 'Placa')
            ->texto('D170_Renavam', 'Renavam')
            ->texto('D170_Tara', 'Tara(Kg)')
            ->texto('D170_Capacidade_Kg', 'Capacidade(Kg)')
            ->texto('D170_Capacidade_M3', 'Capacidade(m³)')
            ->escolha('D170_Flag_Rodado', 'Tipo rodado', array('' => '...') + self::RODADOS)
            ->escolha('D170_Flag_Carroceria', 'Tipo carroceria', array('' => '...') + self::CARROCERIAS)
            ->escolhaDaBase('D170_D018_Id', 'UF Licenciamento', 'D018', 'D018_Id', 'D018_UF', '', true)
            ->escolha('D170_Categoria', 'Categoria do Veículo', array('' => '...') + self::CATEGORIAS)
            // cad064/form.php:82: pesquisa na D109 com D109_Funcao = "MOTORISTA" (a função é conferida nas Regras).
            ->busca('D170_D109_Id', 'Motorista padrão', 'cad/funcionarios')
            ->escolha('D170_Flag_Ativo', 'Ativo', array('' => '...', 'S' => 'Sim', 'N' => 'Não'))
            // src/hardness3/configuracoes/D170.php:5-23: restricaoIncluirUpdate.
            ->obrigatorio('D170_Identificacao_Veiculo')
            ->obrigatorio('D170_Placa')
            ->obrigatorio('D170_Tara')
            ->validar('D170_D018_Id', 'naoSelecionado')
            ->obrigatorio('D170_Flag_Rodado')
            ->obrigatorio('D170_Flag_Carroceria')
            ->obrigatorio('D170_Flag_Ativo')
            ->definicao();
    }
}
