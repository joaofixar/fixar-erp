<?php

namespace Fx\Prog\Fis\Regrascompra;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Parte;
use Fx\Prog\Fis\Regrasvenda\Formulario as VendaFormulario;

/**
 * As regras de CFOP de compra (prog/fis/fis001/grid.php: fis001GridRegrasCompras). Os rótulos vêm dos
 * callbacks *Compras do grid_func-callback.php:247-335. Não veio a cor da linha (gridLinha).
 */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        return Construtor::de('D145')
            ->juntar('left join D006 on D006_Id=D145_D006_Id')
            ->coluna('D145_Id', 'Id', array('chavePrimaria' => true))
            ->coluna('D006_Id', 'CFOP Id')
            ->coluna('D006_Codigo_CFOP', 'CFOP')
            ->coluna("IF(D006_Flag_Inativo='S' AND D145_Flag_Inativar='N',CONCAT(D006_Descricao,' *** CFOP está inativa.'),D006_Descricao)", 'Descrição')
            ->coluna('D145_Quantidade_Regras(D145_Id)', 'Regras', array('colunaAlinhar' => 'center'))
            ->coluna("CASE D145_Pessoa_Fisica_Juridica WHEN 'PF' THEN 'Física' WHEN 'PJ' THEN 'Jurídica' WHEN 'PI' THEN 'Internacional' ELSE '' END", 'Pessoa')
            ->coluna("CASE D145_C004_Codigo_Regime_Tributario WHEN 1 THEN 'Simples Nacional' WHEN 2 THEN 'Simples Nacional é excesso de sublimite de receita bruta' WHEN 3 THEN 'Regime Normal' ELSE '' END", 'Reg. Tributário')
            ->coluna("CASE D145_D024_Flag_Contribuinte WHEN 9 THEN 'Não contribuinte' WHEN 1 THEN 'Consumidor Final' WHEN 2 THEN 'Revenda' WHEN 3 THEN 'Produtor rural' WHEN 4 THEN 'Simples' WHEN 5 THEN 'Industria' WHEN 8 THEN 'Industria Triangular' ELSE '' END AS fx_contribuinte", 'Tipo Contribuinte')
            ->coluna("CASE D145_Dentro_Fora_Estado WHEN 'D' THEN 'Dentro' WHEN 'F' THEN 'Fora' ELSE '' END", 'Dentro/Fora Estado')
            ->coluna('D145_Estados_Especificos', 'Estados Específicos')
            ->coluna('D145_Origem_Mercadoria', 'Origem produto')
            ->coluna("CASE D145_UF_Tem_ST WHEN 'S' THEN 'Sim' WHEN 'N' THEN 'Não' ELSE '' END", 'UF tem ST?')
            ->coluna("CASE D145_NCM_Tem_ST WHEN 'S' THEN 'Sim' WHEN 'N' THEN 'Não' ELSE '' END", 'NCM tem ST?')
            ->coluna("CASE D145_Produzido_Adquirido WHEN 'P' THEN 'Produzido/Importado' WHEN 'A' THEN 'Aquisição Nacional' ELSE '' END", 'Tipo Produto')
            ->coluna("CASE D145_Flag_Inativar WHEN 'S' THEN 'Sim' WHEN 'N' THEN 'Não' ELSE '' END", 'Inativar')
            ->coluna(self::destino(), 'Destino')
            ->filtro('D006_Codigo_CFOP', 'Código CFOP', 'numero')
            ->filtro('D006_Descricao', 'Descrição CFOP')
            // O legado comparava a pessoa com F/J, que a ficha não grava; aqui vão os valores da ficha.
            ->filtroEscolha('D145_Pessoa_Fisica_Juridica', 'Pessoa', array('PF' => 'Física', 'PJ' => 'Jurídica', 'PI' => 'Internacional'), 'Todos')
            ->filtroEscolha('D145_Flag_Cabecalho_Item', 'Tipo Regra', array('C' => 'Cabeçalho', 'I' => 'Item'), 'Todos')
            ->filtroEscolha('D145_Produzido_Adquirido', 'Tipo Produto', array('P' => 'Produzido', 'A' => 'Adquirido'), 'Todos')
            ->filtroEscolha('D145_C004_Codigo_Regime_Tributario', 'Regime Tributário', array('1' => 'Simples', '3' => 'Normal'), 'Todos')
            ->filtro('D145_Flag_Inativar', 'Inativo?(S/N)')
            ->definicao();
    }

    private static function destino(): string
    {
        $casos = '';
        foreach (array_filter(VendaFormulario::DESTINOS) as $valor => $rotulo) {
            $casos .= " WHEN '" . $valor . "' THEN '" . $rotulo . "'";
        }
        // O CASE passa dos 256 caracteres do nome de coluna do MariaDB: vai com apelido.
        return 'CASE D145_Flag_Destino_Produto' . $casos . " ELSE '' END AS fx_destino";
    }
}
