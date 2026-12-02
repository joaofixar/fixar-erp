<?php

namespace Fx\Framework\Formulario;

final class Validacao
{
    public static function erros(array $campos, array $enviados): array
    {
        $erros = array();
        foreach ($campos as $id => $campo) {
            if (!is_array($campo) || !isset($campo['validacao']) || !is_string($campo['validacao'])) {
                continue;
            }
            $valor = array_key_exists($id, $enviados) ? $enviados[$id] : null;
            $mensagem = self::regra($campo['validacao'], $valor);
            if ($mensagem !== null) {
                $erros[$id] = $mensagem;
            }
        }
        return $erros;
    }

    public static function dataIso(string $valor): ?string
    {
        $texto = trim($valor);
        if ($texto === '') {
            return null;
        }
        foreach (array('Y-m-d', 'd/m/Y') as $formato) {
            $dia = \DateTime::createFromFormat('!' . $formato, $texto);
            $falhas = \DateTime::getLastErrors();
            $limpo = $falhas === false || ($falhas['warning_count'] === 0 && $falhas['error_count'] === 0);
            if ($dia instanceof \DateTime && $limpo && $dia->format($formato) === $texto) {
                return $dia->format('Y-m-d');
            }
        }
        return null;
    }

    private static function regra(string $regra, mixed $valor): ?string
    {
        if ($regra === 'naoVazio') {
            if ($valor === null || is_array($valor) || trim((string) $valor) === '') {
                return 'Preencha o campo.';
            }
            return null;
        }
        if ($regra === 'data') {
            if ($valor === null || is_array($valor) || trim((string) $valor) === '') {
                return null;
            }
            return self::dataIso((string) $valor) === null ? 'Informe uma data válida.' : null;
        }
        return 'Validação desconhecida.';
    }
}
