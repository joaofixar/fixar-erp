<?php

namespace Fx\Framework\Html;

use Fx\Framework\Pedido;
use Fx\Framework\Resposta;

/**
 * O formulário de edição: campos, erros e o envio por XMLHttpRequest.
 */
final class Formulario
{
    public static function html(Resposta $resposta, Pedido $pedido): string
    {
        $acao = $pedido->rota !== '' && str_starts_with($pedido->rota, '/') ? $pedido->rota : '/fx/cad/cad007/form/';
        $temId = $pedido->acaoId !== null && $pedido->acaoId !== '';
        if ($temId) {
            $acao .= (str_contains($acao, '?') ? '&' : '?') . 'acaoId=' . rawurlencode($pedido->acaoId);
        }
        $html = '<form class="fx-form" method="post" enctype="multipart/form-data" action="' . Campo::e($acao) . '">';
        $html .= '<input type="hidden" name="gravar" value="1">';
        // A gravação devolve o divIdParent para atualizar a grade que abriu a janela.
        if ($pedido->divId !== '') {
            $html .= '<input type="hidden" name="divIdParent" value="' . Campo::e($pedido->divId) . '">';
        }
        if ($temId) {
            $html .= '<input type="hidden" name="acaoId" value="' . Campo::e($pedido->acaoId) . '">';
        }
        foreach ($resposta->erros as $mensagem) {
            $html .= '<p class="erro">' . Campo::e((string) $mensagem) . '</p>';
        }
        foreach ($resposta->colunas as $campo) {
            if (is_array($campo)) {
                $html .= self::campo($campo, $pedido);
            }
        }
        $html .= '<div class="buttonsBottomTop"><button type="submit">Gravar</button></div></form>';
        return $html . Script::ENVIO;
    }

    private static function campo(array $campo, Pedido $pedido): string
    {
        $id = (string) ($campo['id'] ?? '');
        $tipo = (string) ($campo['type'] ?? 'text');
        if ($id === '' || $tipo === 'button' || $tipo === 'submit' || $tipo === 'titulo') {
            return '';
        }
        $bruto = $pedido->campos[$id] ?? '';
        $texto = is_array($bruto) ? '' : (string) $bruto;
        if ($tipo === 'hidden') {
            return '<input type="hidden" name="' . Campo::e($id) . '" value="' . Campo::e($texto) . '">';
        }
        // O servidor também não grava estes campos (Formulario\Gravacao::bloqueado).
        $bloqueio = !empty($campo['disabled']) ? ' disabled' : (!empty($campo['readonly']) ? ' readonly' : '');
        $html = '<label>' . Campo::e((string) ($campo['label'] ?? $id));
        if ($tipo === 'file') {
            $html .= ' <input type="file" name="' . Campo::e($id) . '"' . $bloqueio . '>';
        } elseif ($tipo === 'select' && is_array($campo['select'] ?? null)) {
            $html .= ' ' . Campo::escolha($id, $texto, $campo['select'], $bloqueio);
        } elseif ($tipo === 'textarea') {
            $html .= ' <textarea name="' . Campo::e($id) . '"' . $bloqueio . '>' . Campo::e($texto) . '</textarea>';
        } else {
            $html .= ' ' . Campo::texto($id, $texto, $bloqueio);
        }
        return $html . '</label>';
    }
}
