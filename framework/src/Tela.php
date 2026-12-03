<?php

namespace Fx\Framework;

use Fx\Framework\Formulario\Gravacao;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Grade\Csv;
use Fx\Framework\Grade\Filtro;
use Fx\Framework\Grade\Sql;

final class Tela
{
    public static function abrir(Contexto $contexto, Definicao $definicao, Pedido $pedido): Resposta
    {
        $definicao = Pilha::aplicar($definicao, $contexto->camadas);
        if ($definicao->tipo === 'formulario') {
            return self::formulario($contexto, $definicao, $pedido);
        }
        return self::grade($contexto, $definicao, $pedido);
    }

    private static function grade(Contexto $contexto, Definicao $definicao, Pedido $pedido): Resposta
    {
        $where = Filtro::where($definicao, $pedido->filtro);
        $base = Sql::montar($definicao, $where);
        $contagem = Sql::contagem($definicao, $where);
        $paginar = $pedido->tamanho > 0 && !$pedido->exportar;
        $sql = $paginar ? Sql::limite($base, $pedido->pagina, $pedido->tamanho) : $base;
        $linhas = array();
        $total = null;
        $erros = array();
        if ($contexto->banco !== null) {
            $consulta = $pedido->exportar ? $base : $sql;
            $lidas = $contexto->banco->consultar($consulta);
            if ($lidas === false) {
                $erros['sql'] = $contexto->banco->erro();
            } else {
                $linhas = $lidas;
            }
            $contadas = $contexto->banco->consultar($contagem);
            if (is_array($contadas) && isset($contadas[0]) && is_array($contadas[0])) {
                $total = (int) reset($contadas[0]);
            }
        }
        $csv = $pedido->exportar ? Csv::montar(Sql::visiveis($definicao->colunas), $linhas) : '';
        return new Resposta(
            sql: $pedido->exportar ? $base : $sql,
            colunas: Sql::visiveis($definicao->colunas),
            erros: $erros,
            sqlContagem: $contagem,
            comandos: $definicao->comandos,
            linhas: $linhas,
            csv: $csv,
            total: $total,
        );
    }

    private static function formulario(Contexto $contexto, Definicao $definicao, Pedido $pedido): Resposta
    {
        $colunas = array();
        foreach ($definicao->campos as $id => $campo) {
            if (!is_array($campo)) {
                continue;
            }
            $campo['id'] = (string) $id;
            $colunas[] = $campo;
        }
        $travar = $definicao->travar;
        if (is_callable($travar)) {
            $recusa = $travar($contexto, $pedido);
            if (is_string($recusa) && $recusa !== '') {
                return new Resposta('', $colunas, array('_permissao' => $recusa));
            }
        }
        $erros = Validacao::erros($definicao->campos, $pedido->campos);
        if ($erros !== array()) {
            return new Resposta('', $colunas, $erros);
        }
        $sql = Gravacao::sql($definicao, $pedido->campos, $pedido->acaoId);
        if ($sql === '') {
            return new Resposta('', $colunas, array('_formulario' => 'Nenhum campo para gravar.'));
        }
        return new Resposta($sql, $colunas, array(), comandos: $definicao->comandos);
    }
}
