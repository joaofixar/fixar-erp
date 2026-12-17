<?php

namespace Fx\Prog\Est\Emails;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Os e-mails da T139 nas grades do etc006 (src/hardness3/prog/etc/etc006/grid.php:34-55 e 106-206).
 * Ficam de fora: marcar, o ícone de anexo, a linha em negrito do não lido e os botões de enviar,
 * associar, excluir e marcar como lido.
 */
final class Grade implements Parte
{
    /** A tarefa ligada ao e-mail (grid.php:131). */
    public const TAREFA_DO_EMAIL = 'LEFT JOIN D085 ON D085_T139_Id=T139_Id';

    /** Os enviados do usuário (etc006GridSent, grid.php:123-136). */
    public function definicao(Contexto $contexto): Definicao
    {
        return self::colunas(Construtor::de('T139'), self::TAREFA_DO_EMAIL, comDe: false)
            ->onde("T139_Pasta = 'S'")
            ->onde('T139_Flag_Excluir = 0')
            ->onde('T139_C007_Id = ' . (int) $contexto->usuario)
            ->definicao();
    }

    /** A lixeira do usuário (etc006GridDump, grid.php:138-153). */
    public static function lixeira(Contexto $contexto): Definicao
    {
        return self::colunas(Construtor::de('T139'), self::TAREFA_DO_EMAIL, comDe: true)
            ->onde('T139_Flag_Excluir = 1')
            ->onde('T139_C007_Id = ' . (int) $contexto->usuario)
            ->definicao();
    }

    /**
     * As colunas e os filtros que as grades têm em comum (grid.php:34-55 e 337-356). Nos enviados não há
     * a coluna nem o filtro De (grid.php:61-63 e 360-361). $tarefa é o JOIN da D085, que muda na visão do
     * fornecedor.
     */
    public static function colunas(Construtor $grade, string $tarefa, bool $comDe): Construtor
    {
        $grade
            ->juntar('LEFT JOIN D024 ON D024_Id=T139_D024_Id')
            ->juntar($tarefa)
            ->juntar('LEFT JOIN C007 ON C007_Id=T139_C007_Id')
            ->agrupar('T139_Id')
            ->ordenar('T139_Id DESC')
            ->coluna('T139_Id', 'ID', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna("IF(T139_Flag_Lido = 1, 'Sim', '') as Lido", 'Lido', array('estreita' => true))
            ->coluna('D085_T259_Id', 'Tarefa', array('tipo' => 'numero', 'estreita' => true));
        if ($comDe) {
            $grade->coluna('T139_De', 'De');
        }
        $grade
            ->coluna('T139_Para', 'Para')
            ->coluna('T139_Titulo', 'Título', array('titulo' => true))
            ->coluna('D024_Nome_Fantasia', 'Cliente/Fornecedor')
            ->coluna('T139_Data_Hora', 'Data/Hora', array('estreita' => true))
            // retornaUsuario (etc006/grid_func-callback.php:138-143).
            ->coluna('UPPER(C007_Primeiro_Nome) as Usuario', 'Usuário', array('estreita' => true))
            ->filtro('D024_Nome_Fantasia', 'Cliente');
        if ($comDe) {
            $grade->filtro('T139_De', 'De');
        }
        return $grade
            ->filtro('T139_Para', 'Para')
            ->filtro('T139_Titulo', 'Título')
            ->filtro('T139_Data_Hora', 'Data', 'data')
            ->filtro('T139_T003_Id', 'Orçamento', 'numero')
            ->filtro('T139_T005_Id', 'Pedido', 'numero')
            ->filtroEscolha('T139_Flag_Lido', 'Status', array('1' => 'Lido', '0' => 'Não lido'), 'Todos')
            ->filtro('D085_T259_Id', 'Tarefa', 'numero');
    }
}
