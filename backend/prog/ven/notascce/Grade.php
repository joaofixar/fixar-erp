<?php

namespace Fx\Prog\Ven\Notascce;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** A lista da aba, com as colunas do Hardness que a ficha de consulta usa. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T199')
            ->juntar('left join C007 on C007_Id=T199_C007_Id')
            ->juntar('left join T200 on T200_Id = (SELECT MAX(T200_Id) FROM T200 WHERE T200_T199_Id = T199_Id)')
            ->onde('EXISTS (SELECT 1 FROM T007 WHERE T007_Id = T199_T007_Id AND T007_C004_Id = ' . (int) $contexto->empresa . ')')
            ->ordenar('T199_Sequencial_Evento')
            ->coluna('T199_Id', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('T199_Sequencial_Evento', 'Evento', array('tipo' => 'numero', 'estreita' => true))
            ->coluna('T199_Data_Hora_Inclusao', 'Emissão', array('estreita' => true))
            ->coluna('C007_Primeiro_Nome', 'Usuário', array('estreita' => true))
            ->coluna('T199_Correcao', 'Correção', array('titulo' => true))
            ->coluna("IF(T199_Flag_Enviado = 'S', 'Aceita', 'Não enviada') as Situacao", 'Situação', array('estreita' => true))
            ->coluna("CONCAT(T200_Status, ' - ', T200_Motivo) as RetornoSefaz", 'Resposta da Sefaz')
            ->definicao();
    }
}
