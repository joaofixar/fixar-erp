<?php

namespace Fx\Prog\Fis\Cfop;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As listas da CFOP (prog/fis/fis001/grid_cfop.php): a mesma consulta, filtrada pelo tipo em cada aba
 * (grid_cfop.php:162-286). Só o resumo (decisão do lote 5): as ~90 colunas de imposto ficam na ficha,
 * e nenhuma é editável na lista.
 */
final class Grade implements Parte
{
    /** As abas pelo D006_Flag_Venda_Compra_Outros, na ordem do tab.php:16-26. A principal é Vendas. */
    public const TIPOS = array(
        'compras' => array('Compras', 'C'),
        'transferencias' => array('Transferências', 'T'),
        'outrassaidas' => array('Outras saídas', 'OS'),
        'outrasentradas' => array('Outras entradas', 'OE'),
        'devolucaocompras' => array('Devolução compras', 'DC'),
        'devolucaovendas' => array('Devolução vendas', 'DV'),
    );

    public function definicao(Contexto $contexto): Definicao
    {
        return self::lista($contexto, "D006_Flag_Venda_Compra_Outros = 'V' AND IFNULL(D006_Flag_Inativo, 'N') != 'S'");
    }

    /** A aba $nome; null = não é aba desta tela. */
    public static function aba(string $nome, Contexto $contexto): ?Definicao
    {
        if (isset(self::TIPOS[$nome])) {
            return self::lista($contexto, "D006_Flag_Venda_Compra_Outros = '" . self::TIPOS[$nome][1] . "' AND IFNULL(D006_Flag_Inativo, 'N') != 'S'");
        }
        return match ($nome) {
            'geral' => self::lista($contexto, "IFNULL(D006_Flag_Inativo, 'N') != 'S'"),
            'inativas' => self::lista($contexto, "D006_Flag_Inativo = 'S'"),
            default => null,
        };
    }

    private static function lista(Contexto $contexto, string $condicao): Definicao
    {
        $grade = Construtor::de('D006')
            ->juntar('left join D014 on D014_Id=D006_D014_Id LEFT JOIN D154 ON D154_Id=D014_D154_Id left join D073 on D073_Id=D006_D073_Id')
            ->onde($condicao)
            ->coluna('D006_Id', 'Id', array('chavePrimaria' => true, 'colunaAlinhar' => 'center'))
            ->coluna('D006_Codigo_CFOP', 'CFOP', array('colunaAlinhar' => 'center'))
            ->coluna('D006_Descricao', 'Descrição');
        // grid_cfop.php:8: a descrição comercial some quando a C031 diz que a exibida é a padrão.
        if (($contexto->configuracoes['descricaoCFOPExibida'] ?? '') !== 'P') {
            $grade->coluna('D006_Descricao_Comercial', 'Descrição comercial');
        }
        // Os rótulos dos callbacks do legado (grid_func-callback.php:5-56).
        return $grade
            ->coluna("CASE D006_Flag_Estoque WHEN 'D' THEN 'Debita' WHEN 'C' THEN 'Credita' WHEN 'N' THEN 'Não Altera' ELSE '' END", 'Estoque', array('colunaAlinhar' => 'center'))
            ->coluna("IF(D006_Flag_MMF = 'S', 'SIM', '-')", 'MMF', array('colunaAlinhar' => 'center'))
            ->coluna("IF(D006_Flag_Atualiza_Custo = 'S', 'SIM', '-')", 'Custo', array('colunaAlinhar' => 'center'))
            ->coluna("CASE D006_Flag_Gera_Contas WHEN 'R' THEN 'Receber' WHEN 'P' THEN 'Pagar' WHEN 'N' THEN 'Não Gera' ELSE '' END", 'Financeiro', array('colunaAlinhar' => 'center'))
            ->coluna("IF(D006_Flag_Substituicao_Tributaria = 'S', 'SIM', '-')", 'ST', array('colunaAlinhar' => 'center'))
            ->coluna('IF(D154_Id>0,CONCAT(D154_Descricao," - ",D014_SubConta),D014_SubConta)', 'Conta')
            ->coluna('D073_Nome', 'Centro custo')
            ->filtro('D006_Codigo_CFOP', 'Código CFOP', 'numero')
            ->filtro('D006_Descricao', 'Descrição CFOP')
            ->filtro('D006_Id', 'Id', 'numero')
            ->definicao();
    }
}
