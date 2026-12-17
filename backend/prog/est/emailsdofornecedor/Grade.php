<?php

namespace Fx\Prog\Est\Emailsdofornecedor;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Est\Emails\Grade as Emails;

/**
 * Os enviados ao fornecedor (etc006GridSentCliente, src/hardness3/prog/etc/etc006/grid.php:173-188), sem o
 * recorte do usuário. O fornecedor entra pela lista filha (T139_D024_Id). A lixeira do fornecedor
 * (etc006GridDumpCliente) fica de fora.
 */
final class Grade implements Parte
{
    /** A tarefa do e-mail, do orçamento ou do pedido ligado a ele (grid.php:181). */
    private const TAREFA = "LEFT JOIN D085 ON D085_T139_Id=T139_Id OR IF(IFNULL(T139_T003_Id,0)>0 OR IFNULL(T139_T005_Id,0)>0, D085_T003_Id=T139_T003_Id OR D085_T005_Id=T139_T005_Id,'')";

    public function definicao(Contexto $contexto): Definicao
    {
        return Emails::colunas(Construtor::de('T139'), self::TAREFA, comDe: false)
            // grid.php:182-183.
            ->onde("T139_Pasta = 'S'")
            ->onde('T139_Flag_Excluir = 0')
            ->definicao();
    }
}
