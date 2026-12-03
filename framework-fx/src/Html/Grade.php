<?php

namespace Fx\Framework\Html;

use Fx\Framework\Definicao;
use Fx\Framework\Grade\Celula;
use Fx\Framework\Pedido;
use Fx\Framework\Resposta;

/**
 * A grade no formato do legado: gridFiltro, barra com incluir, divToScroll > table.grid e páginas.
 */
final class Grade
{
    public static function html(Definicao $definicao, Resposta $resposta, Pedido $pedido): string
    {
        $incluir = '';
        $clique = '';
        $resto = array();
        foreach ($resposta->comandos as $comando) {
            if (!is_array($comando)) {
                continue;
            }
            $quando = (string) ($comando['quando'] ?? '');
            if (($comando['acao'] ?? '') === 'abrir' && $quando === 'incluir') {
                $incluir .= Comandos::abrir($comando);
            } elseif (($comando['acao'] ?? '') === 'abrir' && $quando === 'clique') {
                $clique .= Comandos::abrir($comando);
            } else {
                $resto[] = $comando;
            }
        }
        $html = '';
        if (isset($resposta->erros['sql']) && $resposta->erros['sql'] !== '') {
            $html .= '<p class="erro">' . Campo::e((string) $resposta->erros['sql']) . '</p>';
        }
        // A ordem e as classes são as do interfaceUsuario.php: o tema do shell só estiliza essa estrutura.
        $html .= '<div class="buttonsBottomTop frameworkBotoes"><div class="buttonsLeft">' . $incluir
            . '</div><div class="buttonsRight"></div><div style="clear:both;"></div></div>';
        $html .= self::filtro($definicao, $pedido);
        if ($resposta->total !== null) {
            $html .= '<div class="buttonsBottomTop gridTotais"><div class="total total-padrao"><span class="titulo" style="text-align:right">Registros<br>'
                . '<label><input type="text" class="valor formInput ui-state-default ui-corner-all" value="' . $resposta->total . '" readonly></label>'
                . '</span></div></div>';
        }
        $html .= self::tabela($definicao, $resposta, $pedido);
        $html .= $clique;
        $html .= self::paginas($resposta, $pedido);
        return $html . Comandos::html($resto, $pedido);
    }

    /** Acima destes, o campo vazio fica atrás do "Mais filtros", como no legado com o shell. */
    private const FILTROS_A_MOSTRA = 6;

    private static function filtro(Definicao $definicao, Pedido $pedido): string
    {
        if ($definicao->filtros === array()) {
            return '';
        }
        $acao = $pedido->rota !== '' && str_starts_with($pedido->rota, '/') ? $pedido->rota : '/fx/cad/cad007/';
        $campos = '';
        $ocultos = 0;
        $posicao = 0;
        foreach ($definicao->filtros as $campo => $filtro) {
            if (!is_array($filtro)) {
                continue;
            }
            $nome = (string) $campo;
            $tipo = strtolower((string) ($filtro['tipo'] ?? 'texto'));
            $valor = $pedido->filtro[$nome] ?? ($tipo === 'data' ? array() : '');
            $preenchido = is_array($valor) ? implode('', array_map('strval', $valor)) !== '' : (string) $valor !== '';
            $classe = Campo::CLASSE . ($preenchido ? ' amarela' : '');
            if ($tipo === 'select' && is_array($filtro['select'] ?? null)) {
                $entrada = Campo::escolha($nome, is_array($valor) ? '' : (string) $valor, $filtro['select'], '', $classe);
            } elseif ($tipo === 'data') {
                $entrada = Campo::texto($nome . '[0]', is_array($valor) ? (string) ($valor[0] ?? '') : '', '', $classe)
                    . ' até '
                    . Campo::texto($nome . '[1]', is_array($valor) ? (string) ($valor[1] ?? '') : '', '', $classe);
            } else {
                $entrada = Campo::texto($nome, is_array($valor) ? '' : (string) $valor, '', $classe);
            }
            $oculto = ++$posicao > self::FILTROS_A_MOSTRA && !$preenchido;
            $ocultos += $oculto ? 1 : 0;
            $campos .= '<div class="campoFiltro' . ($oculto ? ' filtroOculto' : '') . '" style="min-width: 265px; float: left; text-align: right; height: 20px;'
                . ($oculto ? ' display: none;' : '') . '">'
                . '<div class="tituloFiltro" style="display: table-cell; padding: 4px 4px 4px 0; text-align: right; float: left;">'
                . Campo::e((string) ($filtro['titulo'] ?? $nome)) . '</div>'
                . '<div style="display: table-cell; width: 198px; float: left;"><label>' . $entrada . '</label></div></div>';
        }
        $botoes = '<button type="submit" class="ui-state-default ui-button ui-widget ui-corner-all ui-button-text-only" title="Filtrar">'
            . '<span class="ui-button-text"><span class="ui-icon ui-icon-search" title="Filtrar"></span></span></button>'
            . '<button type="button" class="ui-state-default limparFiltro ui-button ui-widget ui-corner-all ui-button-text-only" title="Limpar Filtro">'
            . '<span class="ui-button-text"><span class="ui-icon ui-icon-closethick" title="Limpar Filtro"></span></span></button>';
        if ($ocultos > 0) {
            $botoes .= '<button type="button" class="amarela-mais ui-icon ui-icon-plusthick ocultarExibirFiltros ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only" title="Exibir filtros" data-fx-ocultos="'
                . $ocultos . '"><span class="ui-button-text"> </span></button>';
        }
        return '<div class="gridFiltro ui-corner-all"><form method="get" action="' . Campo::e($acao) . '">'
            . '<div style="clear: both;"></div><div class="gridFiltroAvancado">' . $campos
            . '<div style="float: right; vertical-align: bottom;"><span class="gridFiltroBotoes gridFiltroBotoesAdv">' . $botoes . '</span></div>'
            . '</div><div style="clear: both;"></div></form></div>' . Script::FILTRO;
    }

    private static function tabela(Definicao $definicao, Resposta $resposta, Pedido $pedido): string
    {
        $html = '<div class="divToScroll" style="width: 100%;"><table class="grid" cellspacing="1"><thead class="theadnormal"><tr>';
        foreach ($resposta->colunas as $coluna) {
            if (is_array($coluna)) {
                $html .= '<th class="ui-widget-header ui-corner-all grid-column-header">' . Campo::e((string) ($coluna['colunaTitulo'] ?? '')) . '</th>';
            }
        }
        $html .= '</tr></thead><tbody>';
        foreach ($resposta->linhas as $linha) {
            if (!is_array($linha)) {
                continue;
            }
            $id = self::idLinha($definicao, $linha);
            $attr = $id !== '' ? ' id="' . Campo::e($id) . '"' : '';
            foreach ($definicao->classeLinha as $coluna => $classes) {
                $classe = is_array($classes) ? ($classes[(string) ($linha[$coluna] ?? '')] ?? '') : '';
                if ($classe !== '') {
                    $attr .= ' class="' . Campo::e((string) $classe) . '"';
                    break;
                }
            }
            $html .= '<tr' . $attr . '>';
            $livres = Celula::html($definicao, $linha, $pedido->divId);
            foreach ($resposta->colunas as $coluna) {
                if (is_array($coluna)) {
                    $html .= '<td>' . self::celula($coluna, $linha, $livres) . '</td>';
                }
            }
            $html .= '</tr>';
        }
        return $html . '</tbody></table></div>';
    }

    private static function celula(array $coluna, array $linha, array $livres): string
    {
        $callback = (string) ($coluna['callback'] ?? '');
        if (($coluna['colunaTipo'] ?? '') === 'livre' && $callback !== '' && isset($livres[$callback])) {
            return (string) $livres[$callback];
        }
        return Campo::e(self::texto($coluna, $linha));
    }

    /** O valor da coluna na linha; "expr as Apelido" é lido pelo apelido. Data ISO vira dd/mm/aaaa. */
    private static function texto(array $coluna, array $linha): string
    {
        $valor = trim((string) ($coluna['colunaValor'] ?? ''));
        $chaves = $valor !== '' ? array($valor) : array();
        if (preg_match('/\bas\s+(`?)([A-Za-z_][A-Za-z0-9_]*)\1\s*$/i', $valor, $encaixe)) {
            $chaves[] = $encaixe[2];
        }
        foreach ($chaves as $chave) {
            if (array_key_exists($chave, $linha)) {
                $texto = (string) $linha[$chave];
                return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $texto, $data) ? $data[3] . '/' . $data[2] . '/' . $data[1] : $texto;
            }
        }
        return '';
    }

    private static function idLinha(Definicao $definicao, array $linha): string
    {
        foreach ($definicao->colunas as $coluna) {
            if (!is_array($coluna) || empty($coluna['chavePrimaria'])) {
                continue;
            }
            $chave = (string) ($coluna['colunaValor'] ?? '');
            if ($chave !== '' && isset($linha[$chave]) && (string) $linha[$chave] !== '') {
                return $chave . '-' . (string) $linha[$chave];
            }
        }
        return '';
    }

    private static function paginas(Resposta $resposta, Pedido $pedido): string
    {
        if ($pedido->tamanho < 1 || $resposta->total === null) {
            return '';
        }
        $pagina = max(1, $pedido->pagina);
        $ultima = max(1, (int) ceil($resposta->total / $pedido->tamanho));
        if ($ultima < 2) {
            return '';
        }
        $html = '<div class="buttonsBottomTop fx-pagina">';
        if ($pagina > 1) {
            $html .= '<button type="button" class="' . Campo::BOTAO . '" data-pagina="' . ($pagina - 1) . '"><span class="ui-button-text">Anterior</span></button>';
        }
        $html .= ' <span>Página ' . $pagina . ' de ' . $ultima . '</span> ';
        if ($pagina < $ultima) {
            $html .= '<button type="button" class="' . Campo::BOTAO . '" data-pagina="' . ($pagina + 1) . '"><span class="ui-button-text">Próxima</span></button>';
        }
        return $html . '</div>' . Script::PAGINA;
    }
}
