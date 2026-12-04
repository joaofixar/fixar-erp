<?php

namespace Fx\Framework\Formulario;

final class Validacao
{
    /** O que cada tipo com formato próprio diz quando o valor não cabe nele. */
    private const FORMATOS = array(
        'moeda' => 'Informe um número.',
        'dataHora' => 'Informe data e hora válidas.',
        'tempo' => 'Informe uma hora válida.',
    );

    public static function erros(array $campos, array $enviados): array
    {
        $erros = array();
        foreach ($campos as $id => $campo) {
            if (!is_array($campo)) {
                continue;
            }
            $valor = array_key_exists($id, $enviados) ? $enviados[$id] : null;
            $mensagem = isset($campo['validacao']) && is_string($campo['validacao']) ? self::regra($campo['validacao'], $valor) : null;
            // O valor que não cabe no tipo não vira SQL: a gravação converte só o que entende.
            $tipo = (string) ($campo['type'] ?? '');
            if ($mensagem === null && isset(self::FORMATOS[$tipo]) && is_string($valor) && trim($valor) !== ''
                && self::convertido($tipo, $valor, 2) === null) {
                $mensagem = self::FORMATOS[$tipo];
            }
            if ($mensagem !== null) {
                $erros[$id] = $mensagem;
            }
        }
        return $erros;
    }

    /**
     * O valor do tipo no formato da base, como o automacaoBanco.php do legado grava (1199-1219):
     * moeda "1.234,5" vira "1234.50" (nas $casas); dataHora "31/12/2026 08:30" vira
     * "2026-12-31 08:30:00"; tempo "08:30" vira "08:30:00". null = não cabe no tipo.
     */
    public static function convertido(string $tipo, string $valor, int $casas): ?string
    {
        $texto = trim($valor);
        if ($tipo === 'moeda') {
            $numero = str_replace(',', '.', str_replace('.', '', $texto));
            return is_numeric($numero) ? number_format((float) $numero, $casas, '.', '') : null;
        }
        if ($tipo === 'dataHora') {
            foreach (array('d/m/Y H:i', 'd/m/Y H:i:s', 'Y-m-d H:i:s') as $formato) {
                $momento = self::momento($formato, $texto);
                if ($momento !== null) {
                    return $momento->format('Y-m-d H:i:s');
                }
            }
            return null;
        }
        if ($tipo === 'tempo') {
            foreach (array('H:i', 'H:i:s') as $formato) {
                $momento = self::momento($formato, $texto);
                if ($momento !== null) {
                    return $momento->format('H:i:s');
                }
            }
            return null;
        }
        return null;
    }

    private static function momento(string $formato, string $texto): ?\DateTime
    {
        $momento = \DateTime::createFromFormat('!' . $formato, $texto);
        $falhas = \DateTime::getLastErrors();
        $limpo = $falhas === false || ($falhas['warning_count'] === 0 && $falhas['error_count'] === 0);
        return $momento instanceof \DateTime && $limpo && $momento->format($formato) === $texto ? $momento : null;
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
        // A conta dos dígitos; vazio passa, quem exige o campo é 'naoVazio' ou a regra da tela.
        if ($regra === 'cnpj' || $regra === 'cpf') {
            if ($valor === null || is_array($valor) || trim((string) $valor) === '') {
                return null;
            }
            return $regra === 'cnpj' ? Documento::cnpj((string) $valor) : Documento::cpf((string) $valor);
        }
        return 'Validação desconhecida.';
    }
}
