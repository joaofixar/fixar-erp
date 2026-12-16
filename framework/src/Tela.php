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
        // Como o legado (interfaceUsuario.php:920): sem filtro não se consulta; o CSV não pede filtro.
        // A lista filha já vem recortada pelo pai: o filtro não é obrigatório nela.
        if ($definicao->filtroObrigatorio && $definicao->vinculo === '' && trim($where) === '' && !$pedido->exportar) {
            return new Resposta(
                sql: '',
                colunas: Sql::visiveis($definicao->colunas),
                erros: array(),
                total: 0,
                pedeFiltro: true,
            );
        }
        $where = implode(' AND ', array_filter(array($definicao->vinculo, trim($where)), static fn (string $parte): bool => $parte !== ''));
        $base = Sql::montar($definicao, $where, Sql::ordem($definicao, $pedido->ordem));
        $contagem = Sql::contagem($definicao, $where);
        $paginar = $pedido->tamanho > 0 && !$pedido->exportar;
        $sql = $paginar ? Sql::limite($base, $pedido->pagina, $pedido->tamanho) : $base;
        $linhas = array();
        $total = null;
        $totais = array();
        $porValor = array();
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
            if (!$pedido->exportar) {
                $totais = self::totais($contexto, $definicao, $where);
                $porValor = self::porValor($contexto, $definicao, $pedido);
            }
        }
        $csv = $pedido->exportar
            ? Csv::montar($pedido->colunasExportar !== array() ? $pedido->colunasExportar : Sql::visiveis($definicao->colunas), $linhas)
            : '';
        return new Resposta(
            sql: $pedido->exportar ? $base : $sql,
            colunas: Sql::visiveis($definicao->colunas),
            erros: $erros,
            sqlContagem: $contagem,
            linhas: $linhas,
            csv: $csv,
            total: $total,
            totais: $totais,
            contagem: $porValor,
        );
    }

    /**
     * Definicao::contar: quantas linhas em cada valor do filtro, com o resto do filtro aplicado
     * (o próprio fica de fora, senão só o escolhido teria linhas). Falhar não derruba a lista.
     *
     * @return array<string, int>
     */
    private static function porValor(Contexto $contexto, Definicao $definicao, Pedido $pedido): array
    {
        $campo = (string) ($definicao->contar['filtro'] ?? '');
        if ($campo === '' || !isset($definicao->filtros[$campo]) || $contexto->banco === null) {
            return array();
        }
        $outros = $pedido->filtro;
        unset($outros[$campo]);
        $where = implode(' AND ', array_filter(array($definicao->vinculo, trim(Filtro::where($definicao, $outros))), static fn (string $parte): bool => $parte !== ''));
        $sql = Sql::contagemPor($definicao, $where, $campo);
        $linhas = $sql === '' ? false : $contexto->banco->consultar($sql);
        if (!is_array($linhas)) {
            return array();
        }
        $contagem = array();
        foreach ($linhas as $linha) {
            if (is_array($linha) && isset($linha['fx_valor']) && trim((string) $linha['fx_valor']) !== '') {
                $contagem[trim((string) $linha['fx_valor'])] = (int) ($linha['fx_quantos'] ?? 0);
            }
        }
        return $contagem;
    }

    /**
     * id da coluna => soma, com as casas da coluna (colunaCasasDecimais, 2 se não disser). A soma
     * que falha não derruba a lista: o rodapé só fica sem ela.
     *
     * @return array<string, string>
     */
    private static function totais(Contexto $contexto, Definicao $definicao, string $where): array
    {
        $sql = Sql::totais($definicao, $where);
        if ($sql === '' || $contexto->banco === null) {
            return array();
        }
        $lidas = $contexto->banco->consultar($sql);
        if (!is_array($lidas) || !isset($lidas[0]) || !is_array($lidas[0])) {
            return array();
        }
        $somas = array_values($lidas[0]);
        $saida = array();
        foreach ($definicao->colunas as $coluna) {
            if (!is_array($coluna) || !Sql::totaliza($coluna)) {
                continue;
            }
            $soma = array_shift($somas);
            $casas = isset($coluna['colunaCasasDecimais']) ? max(0, (int) $coluna['colunaCasasDecimais']) : 2;
            // Como a célula (Grade\Celula): 1.234,56.
            $saida[Sql::id($coluna)] = number_format((float) $soma, $casas, ',', '.');
        }
        return $saida;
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
        return new Resposta($sql, $colunas, array());
    }
}
