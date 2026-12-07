<?php

namespace Fx\Prog\Cad\Contatos;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cad001GridContatos (src/hardness3/prog/cad/cad001/grid.php:969-1062). Fica de fora a coluna
 * do e-mail e senha do e-commerce (campoeMailSenhaCliente).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D013')
            ->juntar('left join D013A on D013.D013_Id = D013A.D013A_D013_Id')
            ->coluna('D013_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('D013_Nome_Contato', 'Nome')
            ->coluna('D013_E_Mail', 'Email')
            ->coluna("concat(D013_DDD_Telefone_1,'-',D013_Telefone_1) as D013_Telefone_1", 'Telefone')
            ->coluna("concat(D013_DDD_Telefone_2,'-',D013_Telefone_2) as D013_Telefone_2", 'Telefone 2')
            ->coluna("concat(D013_DDD_Celular,'-',D013_Celular) as D013_Celular", 'Celular')
            ->coluna('D013_Data_Nascimento', 'Nascimento', array('tipo' => 'data'))
            ->coluna('D013_Tipo_Contato', 'Tipo')
            ->coluna("IF(D013_Flag_Ativo = 'S', 'SIM', 'NÃO')", 'Ativo')
            ->coluna("IF(D013A_Flag_Envio_Certificado = 'S', 'SIM', 'NÃO')", 'Env. Cert')
            ->definicao();
    }
}
