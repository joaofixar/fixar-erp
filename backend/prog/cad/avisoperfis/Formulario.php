<?php

namespace Fx\Prog\Cad\Avisoperfis;

use Fx\Framework\Construtor\Formulario as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * cad031FormAvisosPerfil (form.php:1447-1560). Em branco vale para todos: o shell mostra o aviso a
 * quem bate com o que foi preenchido (publico/area.php:20-32). O aviso (C036_C032_Id) é o da ficha.
 */
final class Formulario implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('C036', 'C036_Id')
            ->escolhaDaBase('C036_C021_Id', 'Perfil', 'C021', 'C021_Id', 'C021_Nome_Perfil', 'ORDER BY C021_Nome_Perfil', true)
            ->escolhaDaBase('C036_C007_Id', 'Usuário', 'C007', 'C007_Id', 'C007_Nome', 'ORDER BY C007_Nome', true)
            ->escolhaDaBase('C036_C004_Id', 'Empresa', 'C004', 'C004_Id', 'C004_Nome_Abreviado', 'ORDER BY C004_Id', true)
            ->data('C036_Data_Inicial', 'Data inicial')
            ->data('C036_Data_Final', 'Data final')
            ->definicao();
    }
}
