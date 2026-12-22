<?php

namespace Fx\Prog\Cad\Avisos;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** cad031FormAvisosIndex (form.php:1154-1332) e a imagem de fundo do cad031FormAvisosImagem (form.php:1333-1446). */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C032', 'C032_Id')
            ->escolha('C032_Flag_Ativo', 'Aviso está ativo?', array('S' => 'Sim', 'N' => 'Não'), array('value' => 'S'))
            ->areaDeTexto('C032_Descricao', 'Descrição')
            ->html('C032_Aviso', 'Aviso')
            ->arquivo(Regras::CAMPO_ARQUIVO, 'Imagem de fundo', Regras::EXTENSOES, array('descricao' => 'Largura: 630px - Altura: 140px'))
            ->definicao();
    }
}
