<?php

namespace Fx\Framework\Html;

/**
 * Peças de formulário usadas no filtro da grade e na edição.
 */
final class Campo
{
    public static function e(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }

    public static function escolha(string $nome, string $valor, array $opcoes, string $atributos = ''): string
    {
        $html = '<select name="' . self::e($nome) . '"' . $atributos . '>';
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

    public static function texto(string $nome, string $valor, string $atributos = ''): string
    {
        return '<input type="text" name="' . self::e($nome) . '" value="' . self::e($valor) . '"' . $atributos . '>';
    }
}
