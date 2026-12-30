<?php

namespace Fx\Prog\Est\Emails;

use Fx\Dominio\Email\Estrutura;
use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * Os e-mails da T139 nas grades do etc006 (src/hardness3/prog/etc/etc006/grid.php:34-55 e 106-206).
 * Ficam de fora: o ícone de anexo, a linha em negrito do não lido e o botão de associar.
 * Os enviados e a lixeira juntam os envios do framework (fx_email_envio, docs/adr/0062).
 */
final class Grade implements Parte
{
    /** A tarefa ligada ao e-mail (grid.php:131). */
    public const TAREFA_DO_EMAIL = 'LEFT JOIN D085 ON D085_T139_Id=T139_Id';

    /** O documento do e-mail pelo código de transação, como o envio do framework o grava. Pede a T007 da nota. */
    public const DOCUMENTO = "CASE WHEN T139_T003_Id > 0 THEN CONCAT('VEN ', T139_T003_Id) WHEN T139_T005_Id > 0 THEN CONCAT('PED ', T139_T005_Id)"
        . " WHEN T007_Numero_Nota_Fiscal > 0 THEN CONCAT('NFE ', T007_Numero_Nota_Fiscal) WHEN T139_T218_Id > 0 THEN CONCAT('COT ', T139_T218_Id)"
        . " WHEN T139_T224_Id > 0 THEN CONCAT('OC ', T139_T224_Id) WHEN T139_T075_Id > 0 THEN CONCAT('DI ', T139_T075_Id) ELSE '' END AS Documento";

    /** A cotação, a ordem e a D.I. gravam o mesmo envio (e) também na T139 (g), na mesma hora. */
    public const PAR_NA_T139 = "e.modelo IN ('cotacao', 'ordem', 'di') AND g.T139_C007_Id = e.usuario AND g.T139_Data_Hora BETWEEN e.criado_em AND e.criado_em + INTERVAL 10 SECOND"
        . " AND e.documento_id = CASE e.modelo WHEN 'cotacao' THEN g.T139_T218_Id WHEN 'ordem' THEN g.T139_T224_Id ELSE g.T139_T075_Id END";

    /** Os enviados do usuário (etc006GridSent, grid.php:123-136) e os envios dele pelo framework. */
    public function definicao(Contexto $contexto): Definicao
    {
        $grade = Construtor::de('(' . self::mensagens($contexto, "T139_Pasta = 'S' AND T139_Flag_Excluir = 0", 'e.lixeira = 0') . ') T139')
            ->coluna('Documento', 'Documento', array('estreita' => true));
        return self::colunas($grade, self::TAREFA_DO_EMAIL, comDe: false)
            ->ordenar('T139_Data_Hora DESC, T139_Id DESC')
            ->definicao();
    }

    /**
     * Os dois históricos com os nomes da T139. O id do envio do framework vai negativo, para não se
     * confundir com o da T139. O envio com par na T139 (PAR_NA_T139) aparece uma vez, pela linha dela. O documento sai do
     * código, e não do modelo: a resposta (modelo mensagem) guarda o documento da mensagem respondida.
     */
    private static function mensagens(Contexto $contexto, string $daT139, string $doFramework): string
    {
        $usuario = (int) $contexto->usuario;
        if ($contexto->banco !== null) {
            // A grade lê sem passar pela Estrutura: no deploy que troca só o web, isto completa a tabela antiga.
            Estrutura::consultar($contexto->banco, 'SELECT lido, lixeira FROM fx_email_envio LIMIT 0');
        }
        return 'SELECT T139_Id, T139_Flag_Lido, T139_D024_Id, T139_De, T139_Para, T139_Titulo, T139_Data_Hora, T139_C007_Id, T139_T003_Id, T139_T005_Id, ' . self::DOCUMENTO
            . ' FROM T139 LEFT JOIN T007 ON T007_Id = T139_T007_Id'
            . ' WHERE ' . $daT139 . ' AND T139_C007_Id = ' . $usuario
            . ' UNION ALL SELECT -CAST(e.id AS SIGNED), e.lido, COALESCE(T003_D024_Id, T005_D024_Id, T007_D024_Id, T218_D024_Id, T224_D024_Id, T075_D024_Id),'
            . " e.remetente, e.para, e.assunto, e.criado_em, e.usuario, IF(e.documento LIKE 'VEN %', e.documento_id, NULL), IF(e.documento LIKE 'PED %', e.documento_id, NULL), e.documento"
            . ' FROM fx_email_envio e'
            . " LEFT JOIN T003 ON e.documento LIKE 'VEN %' AND T003_Id = e.documento_id"
            . " LEFT JOIN T005 ON e.documento LIKE 'PED %' AND T005_Id = e.documento_id"
            . " LEFT JOIN T007 ON e.documento LIKE 'NFE %' AND T007_Id = e.documento_id"
            . " LEFT JOIN T218 ON e.documento LIKE 'COT %' AND T218_Id = e.documento_id"
            . " LEFT JOIN T224 ON e.documento LIKE 'OC %' AND T224_Id = e.documento_id"
            . " LEFT JOIN T075 ON e.documento LIKE 'DI %' AND T075_Id = e.documento_id"
            . ' WHERE e.enviado = 1 AND ' . $doFramework . ' AND e.usuario = ' . $usuario
            . ' AND NOT EXISTS (SELECT 1 FROM T139 g WHERE ' . self::PAR_NA_T139 . ')';
    }

    /** A lixeira do usuário (etc006GridDump, grid.php:138-153) e os envios do framework que ele excluiu. */
    public static function lixeira(Contexto $contexto): Definicao
    {
        return self::colunas(Construtor::de('(' . self::mensagens($contexto, 'T139_Flag_Excluir = 1', 'e.lixeira = 1') . ') T139'), self::TAREFA_DO_EMAIL, comDe: true)
            ->ordenar('T139_Data_Hora DESC, T139_Id DESC')
            ->definicao();
    }

    /** Os recebidos (etc006GridInbox) ou o spam (etc006GridSpam) do usuário (grid.php:106-120 e 207-220). */
    public static function recebidos(Contexto $contexto, bool $spam): Definicao
    {
        return self::colunas(Construtor::de('T139'), self::TAREFA_DO_EMAIL, comDe: true, comPara: false)
            ->onde("T139_Pasta = 'E'")
            ->onde('T139_Flag_Excluir = 0')
            ->onde("T139_Flag_Spam = '" . ($spam ? 'S' : 'N') . "'")
            ->onde('T139_C007_Id = ' . (int) $contexto->usuario)
            ->ordenar('T139_Data_Hora DESC, T139_Id DESC')
            ->definicao();
    }

    /**
     * As colunas e os filtros que as grades têm em comum (grid.php:34-55 e 337-356). Nos enviados não há
     * a coluna nem o filtro De, e nos recebidos não há os de Para (grid.php:58-63 e 358-361). $tarefa é o JOIN da D085, que muda na visão do
     * fornecedor.
     */
    public static function colunas(Construtor $grade, string $tarefa, bool $comDe, bool $comPara = true): Construtor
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
        if ($comPara) {
            $grade->coluna('T139_Para', 'Para');
        }
        $grade
            ->coluna('T139_Titulo', 'Título', array('titulo' => true))
            ->coluna('D024_Nome_Fantasia', 'Cliente/Fornecedor')
            ->coluna('T139_Data_Hora', 'Data/Hora', array('estreita' => true))
            // retornaUsuario (etc006/grid_func-callback.php:138-143).
            ->coluna('UPPER(C007_Primeiro_Nome) as Usuario', 'Usuário', array('estreita' => true))
            ->filtro('D024_Nome_Fantasia', 'Cliente');
        if ($comDe) {
            $grade->filtro('T139_De', 'De');
        }
        if ($comPara) {
            $grade->filtro('T139_Para', 'Para');
        }
        return $grade
            ->filtro('T139_Titulo', 'Título')
            ->filtro('T139_Data_Hora', 'Data', 'data')
            ->filtro('T139_T003_Id', 'Orçamento', 'numero')
            ->filtro('T139_T005_Id', 'Pedido', 'numero')
            ->filtroEscolha('T139_Flag_Lido', 'Status', array('1' => 'Lido', '0' => 'Não lido'), 'Todos')
            ->filtro('D085_T259_Id', 'Tarefa', 'numero');
    }
}
