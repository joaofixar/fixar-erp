<?php

namespace Fx\Framework\Html;

/**
 * Peças de formulário usadas no filtro da grade e na edição.
 */
final class Campo
{
    /** As classes que o reloadUI do legado põe em todo campo; o tema do shell estiliza por elas. */
    public const CLASSE = 'formInput ui-state-default ui-corner-all';

    public const BOTAO = 'ui-button ui-widget ui-state-default ui-corner-all ui-button-text-only';

    public static function e(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }

    public static function escolha(string $nome, string $valor, array $opcoes, string $atributos = '', string $classe = self::CLASSE): string
    {
        $html = '<select name="' . self::e($nome) . '" class="' . self::e($classe) . '"' . $atributos . '>';
        foreach ($opcoes as $opcao) {
            if (!is_array($opcao)) {
                continue;
            }
            $valorOpcao = (string) ($opcao['value'] ?? '');
            $tituloOpcao = (string) ($opcao['title'] ?? $valorOpcao);
            $escolhido = $valor === $valorOpcao ? ' selected' : '';
            $html .= '<option value="' . self::e($valorOpcao) . '"' . $escolhido . '>' . self::e($tituloOpcao) . '</option>';
        }
        return $html . '</select>';
    }

    public static function texto(string $nome, string $valor, string $atributos = '', string $classe = self::CLASSE): string
    {
        return '<input type="text" name="' . self::e($nome) . '" value="' . self::e($valor) . '" class="' . self::e($classe) . '"' . $atributos . '>';
    }
}
