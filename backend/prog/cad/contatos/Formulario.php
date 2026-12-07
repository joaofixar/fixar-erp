<?php

namespace Fx\Prog\Cad\Contatos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cad001FormContatos (src/hardness3/prog/cad/cad001/form.php:926-1113). O limite do texto é o
 * menor entre o length do legado e a coluna da D013. O cliente vem da ficha (Tela\Filha).
 *
 * Ficam de fora o Envio Certificado, da tabela auxiliar D013A (o fx ainda não grava nela), e o
 * D013_C007_Id_Cliente, que o legado não punha no layout.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D013', 'D013_Id')
            ->texto('D013_Nome_Contato', 'Nome', array('length' => array(50, 40)))
            ->texto('D013_E_Mail', 'E-Mail', array('length' => array(50, 60), 'uppercase' => false))
            ->texto('D013_Tipo_Contato', 'Tipo', array('length' => array(50, 30)))
            ->data('D013_Data_Nascimento', 'Nascimento')
            ->texto('D013_DDD_Telefone_1', 'Telefone', array('length' => array(2, 2)))
            ->texto('D013_Telefone_1', '', array('length' => array(20, 30)))
            ->texto('D013_DDD_Telefone_2', 'Telefone 2', array('length' => array(2, 2)))
            ->texto('D013_Telefone_2', '', array('length' => array(20, 30)))
            ->texto('D013_DDD_Celular', 'Celular', array('length' => array(2, 2)))
            ->texto('D013_Celular', '', array('length' => array(20, 30)))
            ->escolha('D013_Flag_Ativo', 'Ativo', array('S' => 'SIM', 'N' => 'NÃO'), array('value' => 'S'))
            ->escolha('D013_Flag_Ecommerce', 'Acessa e-commerce?', array('S' => 'SIM', 'N' => 'NÃO'), array('value' => 'N'))
            // src/hardness3/configuracoes/D013.php:14.
            ->obrigatorio('D013_Nome_Contato')
            ->definicao();
    }
}
