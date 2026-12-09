<?php

namespace Fx\Prog\Fis\Regrasvenda;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;

/**
 * As regras de CFOP de venda (prog/fis/fis001/grid.php: fis001GridRegras). Os rótulos vêm dos callbacks
 * do grid_func-callback.php:98-420. Não veio a cor da linha (gridLinha): a CFOP inativa já se lê na descrição.
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D137')
            ->juntar('left join D006 on D006_Id=D137_D006_Id')
            ->coluna('D137_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D006_Codigo_CFOP', 'CFOP')
            ->coluna("IF(D006_Flag_Inativo='S' AND D137_Flag_Inativar='N',CONCAT(D006_Descricao,' *** CFOP está inativa.'),D006_Descricao)", 'Descrição')
            ->coluna('D137_Quantidade_Regras(D137_Id)', 'Prioridade', array('colunaAlinhar' => 'center'))
            ->coluna("CASE D137_Pessoa_Fisica_Juridica WHEN 'PF' THEN 'Física' WHEN 'PJ' THEN 'Jurídica' WHEN 'PI' THEN 'Internacional' ELSE '' END", 'Pessoa')
            ->coluna("CASE D137_C004_Codigo_Regime_Tributario WHEN 1 THEN 'Simples Nacional' WHEN 2 THEN 'Simples Nacional é excesso de sublimite de receita bruta' WHEN 3 THEN 'Regime Normal' ELSE '' END", 'Reg. Tributário')
            ->coluna("CASE D137_D024_Flag_Contribuinte WHEN 9 THEN 'Não contribuinte' WHEN 1 THEN 'Consumidor Final' WHEN 2 THEN 'Revenda' WHEN 3 THEN 'Produtor rural' WHEN 4 THEN 'Simples' WHEN 5 THEN 'Industria' WHEN 8 THEN 'Industria Triangular' ELSE '' END", 'Tipo Contribuinte')
            ->coluna("CASE D137_Dentro_Fora_Estado WHEN 'D' THEN 'Dentro' WHEN 'F' THEN 'Fora' ELSE '' END", 'Dentro/Fora Estado')
            ->coluna('D137_Estados_Especificos', 'Estados Específicos')
            ->coluna("CASE D137_UF_Tem_ST WHEN 'S' THEN 'Sim' WHEN 'N' THEN 'Não' ELSE '' END", 'UF tem ST?')
            ->coluna("IF(D137_NCM_Tem_ST = 'S', 'Sim', 'Não')", 'NCM tem ST?')
            // O callback campoTipo lê P/A, mas a ficha grava PD/CP/MT/MD: aqui vão os rótulos da ficha.
            ->coluna("CASE D137_Produzido_Adquirido WHEN 'PD' THEN 'PRODUZIDO' WHEN 'CP' THEN 'COMPRADO' WHEN 'MT' THEN 'MONTADO' WHEN 'MD' THEN 'MODIFICADO' ELSE '' END", 'Tipo Produto')
            ->coluna(self::destino(), 'Destino')
            ->coluna("CASE D137_Flag_Inativar WHEN 'S' THEN 'Sim' WHEN 'N' THEN 'Não' ELSE '' END", 'Inativar')
            ->filtro('D006_Codigo_CFOP', 'CFOP', 'numero')
            ->filtro('D006_Descricao', 'Descrição')
            // Os filtros do legado comparavam com F/J e P/A, que a ficha não grava; aqui vão os valores da ficha.
            ->filtroEscolha('D137_Pessoa_Fisica_Juridica', 'Pessoa', array('PF' => 'Física', 'PJ' => 'Jurídica', 'PI' => 'Internacional'), 'Todos')
            ->filtroEscolha('D137_Flag_Cabecalho_Item', 'Tipo', array('C' => 'Cabeçalho', 'I' => 'Item'), 'Todos')
            ->filtroEscolha('D137_Produzido_Adquirido', 'Produto', array('PD' => 'Produzido', 'CP' => 'Comprado', 'MT' => 'Montado', 'MD' => 'Modificado'), 'Todos')
            ->filtroEscolha('D137_C004_Codigo_Regime_Tributario', 'Regime', array('1' => 'Simples', '3' => 'Normal'), 'Todos')
            ->filtro('D137_Flag_Inativar', 'Inativo?(S/N)')
            ->definicao();
    }

    private static function destino(): string
    {
        $casos = '';
        foreach (array_filter(Formulario::DESTINOS) as $valor => $rotulo) {
            $casos .= " WHEN '" . $valor . "' THEN '" . $rotulo . "'";
        }
        // O CASE passa dos 256 caracteres do nome de coluna do MariaDB: vai com apelido.
        return 'CASE D137_Flag_Destino_Produto' . $casos . " ELSE '' END AS fx_destino";
    }
}
