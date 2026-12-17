<?php

namespace Fx\Framework\Formulario;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Grade\Celula;
use Fx\Framework\Grade\Sql;
use Fx\Framework\Literal;
use Fx\Framework\Rota\Tela as Rota;
use Fx\Framework\Tela\Base;

/**
 * O campo de busca (a lupa): guarda o id de um registro de outra tela do framework e mostra o
 * título dele. A tela de destino é a grade de busca: a coluna chavePrimaria é o id, a coluna
 * 'titulo' é o texto, e o extra dela diz quais registros valem (ex.: só os clientes da D024).
 */
final class Busca
{
    public const NAO_ACHADO = 'Registro não encontrado.';

    /** "cad/clientes" ou "/fx/cad/clientes/" => a tela, se for do framework. */
    public static function tela(string $rota): ?Base
    {
        $partes = explode('/', trim(preg_replace('#^/?fx/#', '', trim($rota)) ?? '', '/'));
        if (count($partes) !== 2) {
            return null;
        }
        $classe = Rota::classe($partes[0], $partes[1]);
        return $classe === null ? null : new $classe();
    }

    /**
     * A rota de destino como o desktop a chama (/fx/{modulo}/{tela}/). Vazia se a tela não existe.
     * Com o contexto de quem pede, vazia também quando essa pessoa não pode abrir a tela: a mesma
     * regra da faixa, que omite o destino. Sem contexto, só diz se a tela existe.
     */
    public static function rota(string $rota, ?Contexto $contexto = null): string
    {
        $tela = self::tela($rota);
        if ($tela === null) {
            return '';
        }
        $permissao = $tela->permissao();
        if ($contexto !== null && (($permissao !== null && !$contexto->pode($permissao)) || !$tela->ligada($contexto))) {
            return '';
        }
        return $tela->rota();
    }

    /**
     * O título do registro $id na tela de destino; null se a tela não existe, não tem chave ou
     * título, ou o registro não está entre os dela. A permissão da tela de destino não é pedida:
     * mostrar o nome do que já está gravado não abre a lista.
     */
    public static function texto(Contexto $contexto, string $rota, string $id): ?string
    {
        $id = trim($id);
        $tela = self::tela($rota);
        if ($id === '' || $tela === null || $contexto->banco === null) {
            return null;
        }
        $grade = $tela->grade($contexto);
        $chave = $grade === null ? null : self::coluna($grade, 'chavePrimaria');
        $titulo = $grade === null ? null : self::colunaDoTexto($grade);
        if ($grade === null || $chave === null || $titulo === null) {
            return null;
        }
        // O filtro obrigatório e a ordem da lista não valem aqui: é um registro só, pela chave.
        $sql = Sql::limite(Sql::montar($grade, Sql::expressao($chave) . ' = ' . Literal::texto($id)), 1, 1);
        $linhas = $contexto->banco->consultar($sql);
        if (!is_array($linhas) || !isset($linhas[0]) || !is_array($linhas[0])) {
            return null;
        }
        return Celula::texto($titulo, $linhas[0]);
    }

    private static function coluna(Definicao $grade, string $marca): ?array
    {
        foreach ($grade->colunas as $coluna) {
            if (is_array($coluna) && !empty($coluna[$marca]) && Sql::doSelect($coluna)) {
                return $coluna;
            }
        }
        return null;
    }

    /** A coluna que dá o nome do registro: a 'titulo'; sem ela, a primeira que aparece e não é a chave. */
    public static function colunaDoTexto(Definicao $grade): ?array
    {
        $titulo = self::coluna($grade, 'titulo');
        if ($titulo !== null) {
            return $titulo;
        }
        foreach (Sql::visiveis($grade->colunas) as $coluna) {
            if (empty($coluna['chavePrimaria']) && Sql::doSelect($coluna)) {
                return $coluna;
            }
        }
        return null;
    }
}
