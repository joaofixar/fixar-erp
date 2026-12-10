<?php

namespace Fx\Prog\Cad\Usuariosapi;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O acesso de um sistema à API (D178), legado cad030FormUsuariosApi (prog/cad/cad030/form.php:535-700).
 * O token é a senha do acesso (API002::autorizar o confere com a key): vai como segredo, não volta
 * na resposta nem na T162, e em branco na alteração mantém o gravado. A Regras o exige na inclusão.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D178', 'D178_Id')
            ->texto('D178_Key', 'Key', array('length' => array(60, 60)))
            ->segredo('D178_Token', 'Token', array('length' => array(60, 60)))
            ->areaDeTexto('D178_Descricao_Usuario', 'Descrição')
            ->texto('D178_Nome_Usuario', 'Nome', array('length' => array(60, 100)))
            ->escolha('D178_Flag_Ativo', 'Ativo', array('S' => 'SIM', 'N' => 'NÃO'), array('value' => 'S'))
            ->escolhaDaBase('D178_C004_Id', 'Empresa', 'C004', 'C004_Id', 'C004_Nome_Abreviado', "where C004_Flag_Ativo = 'S' order by C004_Nome_Abreviado", true)
            ->secao('Permissões')
            ->escolha('D178_Permissao_Produto', 'Produtos', array('N' => 'NÃO', 'S' => 'SIM'), array('value' => 'N'))
            ->escolha('D178_Permissao_Estoque_Disponibilidade', 'Estoque (disponibilidade)', array('N' => 'NÃO', 'S' => 'SIM'), array('value' => 'N'))
            ->escolha('D178_Permissao_Estoque_Quantidade', 'Estoque (quantidade)', array('N' => 'NÃO', 'S' => 'SIM'), array('value' => 'N'))
            // configuracoes/D178.php:5-13: key, token e nome não vazios (o token, na Regras).
            ->obrigatorio('D178_Key', 'D178_Nome_Usuario')
            ->existe('D178_C004_Id', 'C004_Id')
            ->definicao();
    }
}
