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
        $html .= self::filtro($definicao, $pedido);
        $html .= '<div class="buttonsBottomTop">' . $incluir . '</div>';
        $html .= self::tabela($definicao, $resposta, $pedido);
        $html .= $clique;
        if ($resposta->total !== null) {
            $html .= '<span class="total">Registros: ' . $resposta->total . '</span>';
        }
        $html .= self::paginas($resposta, $pedido);
        return $html . Comandos::html($resto, $pedido);
    }

    private static function filtro(Definicao $definicao, Pedido $pedido): string
    {
        if ($definicao->filtros === array()) {
            return '';
        }
        $acao = $pedido->rota !== '' && str_starts_with($pedido->rota, '/') ? $pedido->rota : '/fx/cad/cad007/';
        $html = '<form class="gridFiltro ui-corner-all" method="get" action="' . Campo::e($acao) . '">';
        foreach ($definicao->filtros as $campo => $filtro) {
            if (!is_array($filtro)) {
                continue;
            }
            $nome = (string) $campo;
            $tipo = strtolower((string) ($filtro['tipo'] ?? 'texto'));
            $valor = $pedido->filtro[$nome] ?? ($tipo === 'data' ? array() : '');
            $html .= '<label>' . Campo::e((string) ($filtro['titulo'] ?? $nome)) . ' ';
            if ($tipo === 'select' && is_array($filtro['select'] ?? null)) {
                $html .= Campo::escolha($nome, is_array($valor) ? '' : (string) $valor, $filtro['select']);
            } elseif ($tipo === 'data') {
                $html .= Campo::texto($nome . '[0]', is_array($valor) ? (string) ($valor[0] ?? '') : '');
                $html .= ' até ';
                $html .= Campo::texto($nome . '[1]', is_array($valor) ? (string) ($valor[1] ?? '') : '');
            } else {
                $html .= Campo::texto($nome, is_array($valor) ? '' : (string) $valor);
            }
            $html .= '</label>';
        }
        $html .= '<button type="submit">Filtrar</button>';
        $html .= '<button type="button" class="limparFiltro">Limpar</button>';
        return $html . '</form>' . Script::FILTRO;
    }

    private static function tabela(Definicao $definicao, Resposta $resposta, Pedido $pedido): string
    {
        $html = '<div class="divToScroll"><table class="grid"><thead><tr>';
        foreach ($resposta->colunas as $coluna) {
            if (is_array($coluna)) {
                $html .= '<th class="ui-widget-header ui-corner-all">' . Campo::e((string) ($coluna['colunaTitulo'] ?? '')) . '</th>';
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
        $html = '<nav class="fx-pagina">';
        if ($pagina > 1) {
            $html .= '<button type="button" data-pagina="' . ($pagina - 1) . '">Anterior</button>';
        }
        $html .= '<span>Página ' . $pagina . '</span>';
        if ($pagina < $ultima) {
            $html .= '<button type="button" data-pagina="' . ($pagina + 1) . '">Próxima</button>';
        }
        return $html . '</nav>' . Script::PAGINA;
    }
}
