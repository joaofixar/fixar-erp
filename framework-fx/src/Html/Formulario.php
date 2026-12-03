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
        // O mesmo esqueleto do formEditor do legado (formFormulario, formEditor, buttonsBottom): o shell põe o
        // rodapé no fim da janela e o Cancelar ao lado do Gravar, que fica fora do form e envia por form=.
        $id = 'fx-form-' . bin2hex(random_bytes(6));
        $html = '<div class="content ui-widget">';
        $html .= '<form id="' . $id . '" class="fx-form formFormulario" method="post" enctype="multipart/form-data" action="' . Campo::e($acao) . '">';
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
        $html .= '<div class="formFormatoEditor">';
        foreach ($resposta->colunas as $campo) {
            if (is_array($campo)) {
                $html .= self::campo($campo, $pedido);
            }
        }
        $html .= '</div></form></div>';
        $html .= '<div class="buttonsBottom"><div class="buttonsMiddle"></div><div class="buttonsLeft"></div><div class="buttonsRight">'
            // O id termina em FormXBtn: é o que o shell.js (ENVIO_DO_FORMULARIO) reconhece como envio do formulário.
            . '<button type="submit" id="fxForm' . substr($id, 8) . 'Btn" form="' . $id . '" class="' . Campo::BOTAO . '"><span class="ui-button-text">Gravar</span></button>'
            . '</div></div>';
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
        if ($tipo === 'file') {
            $entrada = '<input type="file" name="' . Campo::e($id) . '" class="' . Campo::CLASSE . '"' . $bloqueio . '>';
        } elseif ($tipo === 'select' && is_array($campo['select'] ?? null)) {
            $entrada = Campo::escolha($id, $texto, $campo['select'], $bloqueio);
        } elseif ($tipo === 'textarea') {
            $entrada = '<textarea name="' . Campo::e($id) . '" class="' . Campo::CLASSE . '"' . $bloqueio . '>' . Campo::e($texto) . '</textarea>';
        } else {
            $entrada = Campo::texto($id, $texto, $bloqueio);
        }
        return '<div class="formEditor formEditor-' . Campo::e($id) . '" style="display: flex; padding: 3px 0;">'
            . '<div style="float: left; margin-top: 2px; white-space: nowrap; min-width: 120px; text-align: right;">'
            . '<span class="form-rotulo">' . Campo::e((string) ($campo['label'] ?? $id)) . '</span>:&nbsp;</div>'
            . '<div style="float: left;"><label>' . $entrada . '</label></div></div>';
    }
}
