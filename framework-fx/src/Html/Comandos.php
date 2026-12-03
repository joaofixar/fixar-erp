<?php

namespace Fx\Framework\Html;

use Fx\Framework\Pedido;

/**
 * Os comandos da Definicao (abrir, fechar, atualizar, abas) viram botão ou script.
 */
final class Comandos
{
    public static function html(array $comandos, Pedido $pedido): string
    {
        $html = '';
        foreach ($comandos as $comando) {
            if (!is_array($comando)) {
                continue;
            }
            $acao = (string) ($comando['acao'] ?? '');
            if ($acao === 'abrir') {
                $html .= self::abrir($comando);
            }
            if ($acao === 'fechar') {
                $html .= Script::FECHAR;
            }
            if ($acao === 'atualizar') {
                $html .= Script::atualizar($pedido->divId !== '' ? $pedido->divId : 'pai');
            }
            if ($acao === 'abas') {
                $html .= '<nav class="abas">';
                foreach ($comando['filhas'] ?? array() as $filha) {
                    if (is_array($filha)) {
                        $html .= '<a href="' . Campo::e((string) ($filha['rota'] ?? '')) . '">'
                            . Campo::e((string) ($filha['titulo'] ?? '')) . '</a>';
                    }
                }
                $html .= '</nav>';
            }
        }
        return $html;
    }

    /** 'incluir' vira botão; 'clique' liga a linha da grade à edição. */
    public static function abrir(array $comando): string
    {
        $quando = (string) ($comando['quando'] ?? '');
        $rota = (string) ($comando['rota'] ?? '');
        $titulo = Script::js((string) ($comando['titulo'] ?? ''));
        $tamanho = is_array($comando['tamanho'] ?? null) ? $comando['tamanho'] : array(0, 0);
        if ($quando === 'clique') {
            return Script::cliqueNaLinha(Script::abrirJanela(
                'data',
                "'" . $titulo . " - ID: ' + id",
                $rota,
                "'&acaoId=' + encodeURIComponent(id)",
                $tamanho,
            ));
        }
        if ($quando !== 'incluir') {
            return '';
        }
        $script = Script::abrirJanela('event', "'" . $titulo . "'", $rota, "''", $tamanho);
        // botaoid terminado em Incluir é o que o tema do shell pinta como botão principal, como no legado.
        return '<button type="button" class="' . Campo::BOTAO . '" botaoid="fxIncluir" data-quando="' . Campo::e($quando) . '" onclick="' . Campo::e($script) . '">'
            . '<span class="ui-button-text">Incluir</span></button>';
    }
}
