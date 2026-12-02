<?php

namespace Fx\Framework\Html;

use Fx\Framework\Definicao;
use Fx\Framework\Pedido;
use Fx\Framework\Resposta;

final class Fragmento
{
    public static function grade(Definicao $definicao, Resposta $resposta, Pedido $pedido): string
    {
        $html = '<table class="grid"><thead><tr>';
        foreach ($resposta->colunas as $coluna) {
            $titulo = htmlspecialchars((string) ($coluna['colunaTitulo'] ?? ''), ENT_QUOTES, 'UTF-8');
            $html .= '<th>' . $titulo . '</th>';
        }
        $html .= '</tr></thead><tbody></tbody></table>';
        if ($resposta->total !== null) {
            $html .= '<span class="total">Registros: ' . $resposta->total . '</span>';
        }
        foreach ($definicao->filtros as $campo => $filtro) {
            $nome = htmlspecialchars((string) $campo, ENT_QUOTES, 'UTF-8');
            $html .= '<input name="' . $nome . '">';
        }
        $html .= self::comandos($resposta->comandos, $pedido);
        return $html;
    }

    public static function formulario(Resposta $resposta, Pedido $pedido): string
    {
        return self::comandos($resposta->comandos, $pedido);
    }

    public static function comandos(array $comandos, Pedido $pedido): string
    {
        $html = '';
        foreach ($comandos as $comando) {
            if (!is_array($comando)) {
                continue;
            }
            $acao = (string) ($comando['acao'] ?? '');
            if ($acao === 'abrir' && ($comando['quando'] ?? '') === 'incluir') {
                $html .= self::abrir($comando, false);
            }
            if ($acao === 'abrir' && ($comando['quando'] ?? '') === 'clique') {
                $html .= self::abrir($comando, true);
            }
            if ($acao === 'fechar') {
                $html .= '<script>dialog(\'close\');</script>';
            }
            if ($acao === 'atualizar') {
                $alvo = htmlspecialchars($pedido->divId !== '' ? $pedido->divId : 'pai', ENT_QUOTES, 'UTF-8');
                $html .= '<script>divRefresh(\'' . $alvo . '\', true);</script>';
            }
            if ($acao === 'abas') {
                $html .= '<nav class="abas">';
                foreach ($comando['filhas'] ?? array() as $filha) {
                    if (!is_array($filha)) {
                        continue;
                    }
                    $rota = htmlspecialchars((string) ($filha['rota'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $titulo = htmlspecialchars((string) ($filha['titulo'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $html .= '<a href="' . $rota . '">' . $titulo . '</a>';
                }
                $html .= '</nav>';
            }
        }
        return $html;
    }

    private static function abrir(array $comando, bool $comId): string
    {
        $rota = (string) ($comando['rota'] ?? '');
        $titulo = (string) ($comando['titulo'] ?? '');
        $tamanho = $comando['tamanho'] ?? array(0, 0);
        $medida = '[' . (int) ($tamanho[0] ?? 0) . ',' . (int) ($tamanho[1] ?? 0) . ']';
        $quando = htmlspecialchars((string) ($comando['quando'] ?? ''), ENT_QUOTES, 'UTF-8');
        if ($comId) {
            $script = "abrirJanela(data, '', '', unique(), '', '" . $titulo . " - ID: ' + id, '" . $rota . "', '&acaoId=' + encodeURIComponent(id), " . $medida . ');';
        } else {
            $script = "abrirJanela(data, '', '', unique(), '', '" . $titulo . "', '" . $rota . "', '', " . $medida . ');';
        }
        return '<button type="button" data-quando="' . $quando . '">' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</button>'
            . '<script>' . $script . '</script>';
    }
}
