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
            $mensagem = null;
            foreach (self::regras($campo) as $regra) {
                $mensagem = self::regra($regra, $valor);
                if ($mensagem !== null) {
                    break;
                }
            }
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

    /**
     * As regras do campo: 'validacao' é uma regra ou a lista delas, conferidas na ordem (a
     * obrigatória vem antes da do formato).
     *
     * @return list<string>
     */
    public static function regras(array $campo): array
    {
        $validacao = $campo['validacao'] ?? array();
        return array_values(array_filter(is_array($validacao) ? $validacao : array($validacao), 'is_string'));
    }

    /** A coluna do "existe:D009_Id" do campo, que Servico\Gravacao confere na base; null se não há. */
    public static function existe(array $campo): ?string
    {
        foreach (self::regras($campo) as $regra) {
            if (str_starts_with($regra, 'existe:') && preg_match('/^[A-Za-z][A-Za-z0-9]*_[A-Za-z0-9_]+$/', substr($regra, 7)) === 1) {
                return substr($regra, 7);
            }
        }
        return null;
    }

    private static function regra(string $regra, mixed $valor): ?string
    {
        // Precisa da base: quem confere é Servico\Gravacao.
        if (str_starts_with($regra, 'existe:')) {
            return null;
        }
        // Como o rRegx('naoSelecionado') do legado (bibliotecas/restricoes.php:5): o 0 é "nenhum".
        if ($regra === 'naoSelecionado') {
            return is_array($valor) || preg_match('/^[^0]([0-9]+)?$/', trim((string) $valor)) !== 1 ? 'Selecione um valor.' : null;
        }
        // Como o rNumeroMaiorQueZero do legado (bibliotecas/restricoes.php:49): vazio também recusa.
        if ($regra === 'maiorQueZero') {
            $numero = is_array($valor) ? '' : str_replace(array('.', ','), array('', '.'), trim((string) $valor));
            return is_numeric($numero) && (float) $numero > 0 ? null : 'Tem que ser um número maior que zero.';
        }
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
