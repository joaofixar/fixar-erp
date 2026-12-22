<?php

namespace Fx\Prog\Rel\Relatorios;

use Fx\Framework\Construtor\Grade as Construtor;
use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Busca;
use Fx\Framework\Tela\Parte;

/** O catálogo: só os relatórios que a pessoa pode ver, como as abas. */
final class Grade implements Parte
{
    public function definicao(Contexto $contexto): Definicao
    {
        $linhas = array();
        foreach (Tela::CATALOGO as $tela => [$assunto, $nome, $criterio]) {
            $permissao = Busca::tela('rel/' . $tela)?->permissao();
            if ($permissao !== null && $contexto->pode($permissao)) {
                $linhas[] = 'SELECT ' . (count($linhas) + 1) . " AS Ordem, '{$assunto}' AS Assunto, '{$nome}' AS Nome, '{$criterio}' AS Criterio";
            }
        }
        $fixa = array('colunaOrdenar' => false);
        return Construtor::de('(' . ($linhas === array() ? "SELECT 0 AS Ordem, '' AS Assunto, '' AS Nome, '' AS Criterio" : implode(' UNION ALL ', $linhas)) . ') Relatorios')
            ->onde($linhas === array() ? '1 = 0' : '')
            ->ordenar('Ordem')
            ->coluna('Ordem', 'Id', array('chavePrimaria' => true, 'colunaExibir' => false))
            ->coluna('Assunto', 'Assunto', array('estreita' => true) + $fixa)
            ->coluna('Nome', 'Relatório', array('titulo' => true) + $fixa)
            ->coluna('Criterio', 'O que conta', $fixa)
            ->definicao();
    }
}
