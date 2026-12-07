<?php

namespace Fx\Prog\Cad\Cad007;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * O cad007form01 (src/hardness3/prog/cad/cad007/form.php). As datas são data na
 * camposTipo da configuracoes/T140.php. O arquivo e o link não andam juntos (Regras::recusaArquivo).
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T140', 'T140_Id')
            ->busca('T140_D024_Id', 'Fornecedor', 'cad/fornecedores', array('largura' => 6))
            ->data('T140_Data_Emissao', 'Data de emissão', array('largura' => 3))
            ->data('T140_Data_Validade', 'Data de validade', array('largura' => 3))
            ->texto('T140_Tipo_Certificado', 'Tipo', array('largura' => 6, 'maximo' => 30))
            ->texto('T140_Certificadora', 'Certificadora', array('largura' => 6, 'maximo' => 30))
            ->arquivo(Regras::CAMPO_ARQUIVO, 'Arquivo do certificado', Regras::EXTENSOES, array('largura' => 6))
            ->texto('T140_Link', 'Link do certificado', array('largura' => 6, 'maximo' => 1000, 'uppercase' => false))
            ->definicao();
    }
}
