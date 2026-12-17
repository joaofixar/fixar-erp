<?php

namespace Fx\Prog\Est\Correios;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;

/** est002/grid.php:4419-4470. O endereço junta rua, número, cidade e UF. */
final class Grade
{
    public static function definicao(Contexto $contexto): Definicao
    {
        $endereco = "CONCAT(IF(IFNULL(T268_D148_Id, 0) > 0, D148_Rua, D024_Endereco), ', ',"
            . " IF(IFNULL(T268_D148_Id, 0) > 0, D148_Numero, D024_Numero), ' ', D020_Nome_Cidade, '/', D018_UF)";
        $tamanho = "CONCAT(T268_Comprimento, ' x ', T268_Largura, ' x ', T268_Altura)";
        return Construtor::de('T268')
            ->coluna('T268_Flag_Postagem', 'Postagem', array('colunaEditar' => true, 'colunaEditarTodos' => true))
            ->coluna('D022_Nome_Empresa', 'Transportadora')
            ->coluna('D024_Nome_Empresa', 'Destinatário')
            ->coluna('T007_Numero_Nota_Fiscal', 'Nota fiscal')
            ->coluna($endereco, 'Endereço')
            ->coluna($tamanho, 'Tamanho')
            ->coluna('T268_Peso', 'Peso')
            ->coluna('T268_Valor_Declarado', 'Valor declarado')
            ->coluna('D036_Tipo_Transporte', 'Serviço')
            ->coluna('T268_Codigo_Rastreio', 'Cód. de rastreio')
            ->coluna('T268_Data_Hora_Postagem', 'Data postagem')
            ->coluna('T268_Detalhes_Postagem', 'Retorno postagem')
            ->coluna('T268_Id', 'Chave', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->juntar('LEFT JOIN D024 ON D024_Id = T268_D024_Id')
            ->juntar('LEFT JOIN D148 ON D148_Id = T268_D148_Id')
            ->juntar('LEFT JOIN D036 ON D036_Id = T268_D036_Id')
            ->juntar('LEFT JOIN D018 ON IF(IFNULL(T268_D148_Id, 0) > 0, D018_Id = D148_D018_Id, D018_Id = D024_D018_Id)')
            ->juntar('LEFT JOIN D020 ON IF(IFNULL(T268_D148_Id, 0) > 0, D020_Id = D148_D020_Id, D020_Id = D024_D020_Id)')
            ->juntar('LEFT JOIN T007 ON T007_Id = T268_T007_Id')
            ->juntar('LEFT JOIN D022 ON D022_Id = T007_D022_Id')
            ->onde('T268_C004_Id = ' . $contexto->empresa)
            ->ordenar('T268_Id')
            ->definicao();
    }
}
