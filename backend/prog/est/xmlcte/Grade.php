<?php

namespace Fx\Prog\Est\Xmlcte;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/** Os conhecimentos com protocolo da empresa (EST018.php:47-56); emitidos = T084_Flag_Entrada_Saida S. O legado não tinha lista. */
final class Grade implements Parte
{
    public function __construct(private bool $emitidos = false)
    {
    }

    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('T084')
            ->juntar('LEFT JOIN D022 ON D022_Id = T084_D022_Id')
            ->coluna('T084_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('T084_Numero_Conhecimento', 'Número', array('titulo' => true))
            ->coluna('T084_Data_Emissao', 'Emissão')
            ->coluna('T084_Data_Lancamento', 'Lançamento')
            ->coluna('T084_Codigo_CFOP', 'CFOP')
            ->coluna('D022_Nome_Empresa', 'Transportadora')
            ->coluna('T084_Numero_Protocolo_Cte', 'Protocolo')
            ->onde('T084_C004_Id = ' . $contexto->empresa
                . ($this->emitidos ? " AND T084_Flag_Entrada_Saida = 'S'" : " AND T084_Flag_Entrada_Saida != 'S'")
                . " AND IFNULL(T084_Numero_Protocolo_Cte, '') != ''")
            ->filtro('T084_Data_Emissao', 'Emissão', 'data')
            ->filtro('T084_Numero_Conhecimento', 'Número')
            ->filtro('D022_Nome_Empresa', 'Transportadora')
            ->ordenar('T084_Data_Emissao DESC, T084_Id DESC')
            ->definicao();
    }
}
