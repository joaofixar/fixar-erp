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
        if ($contexto->conexao instanceof \mysqli) {
            $consulta = $pedido->exportar ? $base : $sql;
            $resultado = $contexto->conexao->query($consulta);
            if ($resultado === false) {
                $erros['sql'] = $contexto->conexao->error;
            } else {
                $linhas = self::linhas($resultado);
                $resultado->free();
            }
            $contagemResultado = $contexto->conexao->query($contagem);
            if ($contagemResultado !== false) {
                $linha = $contagemResultado->fetch_row();
                $total = (int) ($linha[0] ?? 0);
                $contagemResultado->free();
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

    private static function linhas(\mysqli_result $resultado): array
    {
        if (method_exists($resultado, 'fetch_all')) {
            $linhas = $resultado->fetch_all(MYSQLI_ASSOC);
            return is_array($linhas) ? $linhas : array();
        }
        $linhas = array();
        while ($linha = $resultado->fetch_assoc()) {
            $linhas[] = $linha;
        }
        return $linhas;
    }
}
