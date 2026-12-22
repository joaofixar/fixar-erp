<?php

namespace Fx\Framework\Grade;

use DateTimeImmutable;
use Fx\Framework\Definicao;
use Fx\Framework\Formulario\Validacao;
use Fx\Framework\Literal;

/**
 * O WHERE do filtro da grade (ADR 0059). Cada caixa aceita fórmulas, as mesmas em toda tela e
 * quase as mesmas do Hardness (interfaceUsuario.php):
 *
 *   abc      texto contém (espaço vira %: "ch pb" acha "CH PB 1/2"); número igual; data o dia
 *   abc%     começa com · %abc termina com
 *   =abc     igual · "=" sozinho: vazio (ou zero, ou sem data)
 *   !abc     não contém / diferente · "!" sozinho: preenchido
 *   >0 >=10 <5 <=5    comparação (número e data)
 *   10..20   entre, com as pontas
 *   a;b      um ou outro; com "!" na frente, nenhum deles
 *   hoje ontem -7 +15 mês mês-1 ano    datas relativas (-7 = últimos 7 dias)
 *
 * O valor da pessoa nunca vira SQL: número só entra depois de lido como número, data como data,
 * texto escapado. A coluna (ou a expressão) vem da definição da tela, não do pedido.
 *
 * A busca rápida (`fx_busca`) procura cada palavra em qualquer das colunas dos filtros marcados
 * como rápidos (ou nos dois primeiros filtros de texto).
 */
final class Filtro
{
    public const BUSCA = 'fx_busca';

    /** O dia de hoje, para hoje/-7/mês; os testes fixam. */
    public static ?DateTimeImmutable $hoje = null;

    public static function where(Definicao $definicao, array $valores): string
    {
        $partes = array();
        foreach ($definicao->filtros as $campo => $filtro) {
            if (!is_array($filtro) || !array_key_exists($campo, $valores) || !empty($filtro['parametro'])) {
                continue;
            }
            $colunas = self::colunas((string) $campo);
            if ($colunas === array()) {
                continue;
            }
            $tipo = self::tipo($filtro);
            $clausulas = array();
            foreach ($colunas as $coluna) {
                $clausula = self::clausula($coluna, $tipo, $valores[$campo]);
                if ($clausula !== '') {
                    $clausulas[] = $clausula;
                }
            }
            if (count($clausulas) === 1) {
                $partes[] = $clausulas[0];
            } elseif ($clausulas !== array()) {
                // "D024_Nome_Empresa, D024_Nome_Fantasia": o valor pode estar em qualquer uma das colunas.
                $partes[] = '(' . implode(' OR ', $clausulas) . ')';
            }
        }
        if (isset($valores[self::BUSCA]) && is_string($valores[self::BUSCA])) {
            $busca = self::busca($definicao, $valores[self::BUSCA]);
            if ($busca !== '') {
                $partes[] = $busca;
            }
        }
        return implode(' AND ', $partes);
    }

    /**
     * Os filtros onde a busca rápida procura: os marcados com 'rapida', ou os dois primeiros de
     * texto.
     *
     * @return list<string>
     */
    public static function rapidos(Definicao $definicao): array
    {
        $marcados = array();
        $texto = array();
        foreach ($definicao->filtros as $campo => $filtro) {
            if (!is_array($filtro)) {
                continue;
            }
            if (!empty($filtro['rapida'])) {
                $marcados[] = (string) $campo;
            }
            if (self::tipo($filtro) === 'texto') {
                $texto[] = (string) $campo;
            }
        }
        return $marcados !== array() ? $marcados : array_slice($texto, 0, 2);
    }

    /** Cada palavra tem de estar em alguma das colunas rápidas. */
    private static function busca(Definicao $definicao, string $texto): string
    {
        $colunas = array();
        foreach (self::rapidos($definicao) as $campo) {
            foreach (self::colunas($campo) as $coluna) {
                $colunas[] = $coluna;
            }
        }
        $palavras = preg_split('/\s+/', trim($texto)) ?: array();
        $partes = array();
        foreach ($palavras as $palavra) {
            if ($palavra === '' || $colunas === array()) {
                continue;
            }
            $ou = array();
            foreach ($colunas as $coluna) {
                $ou[] = $coluna . ' LIKE ' . Literal::contem($palavra);
            }
            $partes[] = count($ou) === 1 ? $ou[0] : '(' . implode(' OR ', $ou) . ')';
        }
        return implode(' AND ', $partes);
    }

    private static function tipo(array $filtro): string
    {
        $tipo = strtolower(isset($filtro['tipo']) ? (string) $filtro['tipo'] : 'texto');
        return match ($tipo) {
            'numero', 'moeda' => 'numero',
            'data', 'datahora' => 'data',
            'select', 'busca', 'escolha' => 'escolha',
            default => 'texto',
        };
    }

    /**
     * As colunas do campo, separadas pela vírgula de fora dos parênteses e das aspas; [[VIRGULA]] (do legado)
     * é vírgula dentro da expressão. O campo vem da definição da tela, nunca do pedido: a expressão
     * (subconsulta, função) entra, mas sem ; nem comentário.
     *
     * @return list<string> vazio se alguma coluna não for aceita
     */
    private static function colunas(string $campo): array
    {
        $campo = str_ireplace('[[VIRGULA]]', ',', $campo);
        if (preg_match('/;|--|\/\*|#/', $campo) === 1) {
            return array();
        }
        $colunas = array();
        $atual = '';
        $nivel = 0;
        $aspa = '';
        foreach (str_split($campo) as $letra) {
            if ($aspa !== '') {
                $aspa = $letra === $aspa ? '' : $aspa;
            } elseif ($letra === "'" || $letra === '"') {
                $aspa = $letra;
            } elseif ($letra === '(') {
                $nivel++;
            } elseif ($letra === ')') {
                $nivel--;
            } elseif ($letra === ',' && $nivel === 0) {
                $colunas[] = trim($atual);
                $atual = '';
                continue;
            }
            $atual .= $letra;
        }
        $colunas[] = trim($atual);
        foreach ($colunas as $coluna) {
            $simples = preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', $coluna) === 1;
            if (!$simples && ($nivel !== 0 || $aspa !== '' || !str_contains($coluna, '('))) {
                return array();
            }
        }
        return $colunas;
    }

    /** A cláusula de um valor (com as alternativas do ";") numa coluna. */
    public static function clausula(string $campo, string $tipo, mixed $valor): string
    {
        $tipo = self::tipo(array('tipo' => $tipo));
        if (is_array($valor)) {
            // O intervalo de/até do formulário de datas.
            return $tipo === 'data' ? self::intervalo($campo, $valor[0] ?? null, $valor[1] ?? null) : '';
        }
        $texto = trim((string) $valor);
        if ($texto === '') {
            return '';
        }
        if (strcasecmp($texto, '*vazio*') === 0) {
            $texto = '=';
        }
        // "!a;b": nenhum deles. "a;b": um ou outro.
        $negado = strlen($texto) > 1 && $texto[0] === '!' && str_contains($texto, ';');
        $partes = array();
        foreach (explode(';', $texto) as $pedaco) {
            $pedaco = trim($pedaco);
            if ($pedaco === '') {
                continue;
            }
            if ($negado && $pedaco[0] !== '!') {
                $pedaco = '!' . $pedaco;
            }
            $sql = self::termo($campo, $tipo, $pedaco);
            if ($sql === '') {
                // Uma alternativa que não fecha invalida a caixa: não filtra pela metade.
                return '';
            }
            $partes[] = $sql;
        }
        if (count($partes) === 1) {
            return $partes[0];
        }
        return $partes === array() ? '' : '(' . implode($negado ? ' AND ' : ' OR ', $partes) . ')';
    }

    /** A fórmula vale para o tipo? O desktop marca a caixa que não fecha. */
    public static function valida(string $tipo, string $valor): bool
    {
        return trim($valor) === '' || self::clausula('x', $tipo, $valor) !== '';
    }

    private static function termo(string $campo, string $tipo, string $termo): string
    {
        if ($termo === '=') {
            return match ($tipo) {
                'numero' => "({$campo} IS NULL OR {$campo} = 0)",
                'data' => "({$campo} IS NULL OR {$campo} < '0001-01-01')",
                default => "({$campo} IS NULL OR {$campo} = '')",
            };
        }
        if ($termo === '!') {
            return match ($tipo) {
                'numero' => "({$campo} IS NOT NULL AND {$campo} <> 0)",
                'data' => "({$campo} IS NOT NULL AND {$campo} >= '0001-01-01')",
                default => "({$campo} IS NOT NULL AND {$campo} <> '')",
            };
        }
        return match ($tipo) {
            'numero' => self::numero($campo, $termo),
            'data' => self::data($campo, $termo),
            'escolha' => self::escolha($campo, $termo),
            default => self::texto($campo, $termo),
        };
    }

    private static function texto(string $campo, string $termo): string
    {
        if (str_starts_with($termo, '!=')) {
            $resto = substr($termo, 2);
            return $resto === '' ? '' : "({$campo} IS NULL OR {$campo} <> " . Literal::texto($resto) . ')';
        }
        if ($termo[0] === '!') {
            $resto = substr($termo, 1);
            return "({$campo} IS NULL OR {$campo} NOT LIKE " . self::padrao($resto) . ')';
        }
        if ($termo[0] === '=') {
            return $campo . ' = ' . Literal::texto(substr($termo, 1));
        }
        return $campo . ' LIKE ' . self::padrao($termo);
    }

    /**
     * O LIKE do texto: sem % digitado, contém, com o espaço valendo qualquer coisa ("ch pb" acha
     * "CH PB 1/2"); com %, a pessoa diz onde (abc% começa, %abc termina). O _ é literal.
     */
    private static function padrao(string $termo): string
    {
        $escapado = substr(Literal::texto($termo), 1, -1);
        $escapado = str_replace('_', '\\_', $escapado);
        if (!str_contains($termo, '%')) {
            $escapado = '%' . (preg_replace('/\s+/', '%', $escapado) ?? $escapado) . '%';
        }
        return "'" . $escapado . "'";
    }

    private static function escolha(string $campo, string $termo): string
    {
        if (str_starts_with($termo, '!=')) {
            $termo = '!' . substr($termo, 2);
        }
        if ($termo[0] === '!') {
            $resto = substr($termo, 1);
            return $resto === '' ? '' : "({$campo} IS NULL OR {$campo} <> " . Literal::texto($resto) . ')';
        }
        return $campo . ' = ' . Literal::texto(ltrim($termo, '='));
    }

    private static function numero(string $campo, string $termo): string
    {
        if (preg_match('/^(.+?)\.\.(.+)$/', $termo, $m) === 1) {
            $de = self::lerNumero($m[1]);
            $ate = self::lerNumero($m[2]);
            return $de === null || $ate === null ? '' : "{$campo} BETWEEN {$de} AND {$ate}";
        }
        if (preg_match('/^(>=|<=|!=|<>|>|<|=|!)?\s*(.+)$/', $termo, $m) !== 1) {
            return '';
        }
        $numero = self::lerNumero($m[2]);
        if ($numero === null) {
            return '';
        }
        return match ($m[1]) {
            '>', '>=', '<', '<=' => "{$campo} {$m[1]} {$numero}",
            '!', '!=', '<>' => "({$campo} IS NULL OR {$campo} <> {$numero})",
            default => "{$campo} = {$numero}",
        };
    }

    /** "1.234,5", "1234.5", "-3": o número que entra no SQL, ou null. */
    private static function lerNumero(string $texto): ?string
    {
        $texto = trim($texto);
        if (str_contains($texto, ',')) {
            $texto = str_replace(array('.', ','), array('', '.'), $texto);
        }
        return preg_match('/^-?\d+(\.\d+)?$/', $texto) === 1 ? $texto : null;
    }

    private static function data(string $campo, string $termo): string
    {
        $hoje = self::$hoje ?? new DateTimeImmutable('today');
        $relativa = self::relativa(mb_strtolower($termo), $hoje);
        if ($relativa !== null) {
            return self::entreDias($campo, $relativa[0], $relativa[1]);
        }
        if (preg_match('/^(.+?)\.\.(.+)$/', $termo, $m) === 1) {
            $de = self::lerDia($m[1], $hoje);
            $ate = self::lerDia($m[2], $hoje);
            return $de === null || $ate === null ? '' : self::entreDias($campo, $de, $ate);
        }
        if (preg_match('/^(>=|<=|!=|<>|>|<|=|!)?\s*(.+)$/', $termo, $m) !== 1) {
            return '';
        }
        $dia = self::lerDia($m[2], $hoje);
        if ($dia === null) {
            return '';
        }
        $seguinte = $dia->modify('+1 day');
        return match ($m[1]) {
            '>' => "{$campo} >= " . self::iso($seguinte),
            '>=' => "{$campo} >= " . self::iso($dia),
            '<' => "{$campo} < " . self::iso($dia),
            '<=' => "{$campo} < " . self::iso($seguinte),
            '!', '!=', '<>' => "({$campo} IS NULL OR {$campo} < " . self::iso($dia) . " OR {$campo} >= " . self::iso($seguinte) . ')',
            default => self::entreDias($campo, $dia, $dia),
        };
    }

    /** @return array{0: DateTimeImmutable, 1: DateTimeImmutable}|null */
    private static function relativa(string $termo, DateTimeImmutable $hoje): ?array
    {
        if ($termo === 'hoje') {
            return array($hoje, $hoje);
        }
        if ($termo === 'ontem') {
            $ontem = $hoje->modify('-1 day');
            return array($ontem, $ontem);
        }
        if (preg_match('/^([+-])(\d{1,4})$/', $termo, $m) === 1) {
            $outro = $hoje->modify($m[1] . $m[2] . ' days');
            return $m[1] === '-' ? array($outro, $hoje) : array($hoje, $outro);
        }
        if (preg_match('/^m[eê]s(-(\d{1,2}))?$/u', $termo, $m) === 1) {
            $inicio = $hoje->modify('first day of this month')->modify('-' . (int) ($m[2] ?? 0) . ' months');
            return array($inicio, $inicio->modify('last day of this month'));
        }
        if ($termo === 'ano') {
            return array($hoje->modify('first day of january this year'), $hoje->modify('last day of december this year'));
        }
        return null;
    }

    /** "15/12/2026", "15/12" (ano corrente), "2026-12-15". */
    private static function lerDia(string $texto, DateTimeImmutable $hoje): ?DateTimeImmutable
    {
        $texto = trim($texto);
        // "1/12", "01/12/26", "1/12/2026": dia e mês com dois dígitos, ano com quatro.
        if (preg_match('#^(\d{1,2})/(\d{1,2})(?:/(\d{2}|\d{4}))?$#', $texto, $m) === 1) {
            $ano = ($m[3] ?? '') === '' ? (int) $hoje->format('Y') : (strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3]);
            $texto = sprintf('%02d/%02d/%04d', (int) $m[1], (int) $m[2], $ano);
        }
        $iso = Validacao::dataIso($texto);
        if ($iso === null) {
            return null;
        }
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $iso);
        return $dia === false ? null : $dia;
    }

    private static function entreDias(string $campo, DateTimeImmutable $de, DateTimeImmutable $ate): string
    {
        if ($ate < $de) {
            [$de, $ate] = array($ate, $de);
        }
        // Até o fim do último dia: vale para DATE e para DATETIME.
        return "{$campo} >= " . self::iso($de) . " AND {$campo} < " . self::iso($ate->modify('+1 day'));
    }

    private static function intervalo(string $campo, mixed $inicio, mixed $fim): string
    {
        $lados = array();
        $de = self::dia($inicio);
        $ate = self::dia($fim);
        if ($de !== null) {
            $lados[] = $campo . ' >= ' . Literal::texto($de);
        }
        if ($ate !== null) {
            $seguinte = DateTimeImmutable::createFromFormat('!Y-m-d', $ate);
            $lados[] = $seguinte === false ? $campo . ' <= ' . Literal::texto($ate) : $campo . ' < ' . self::iso($seguinte->modify('+1 day'));
        }
        return implode(' AND ', $lados);
    }

    private static function iso(DateTimeImmutable $dia): string
    {
        return Literal::texto($dia->format('Y-m-d'));
    }

    private static function dia(mixed $valor): ?string
    {
        if ($valor === null || is_array($valor)) {
            return null;
        }
        return Validacao::dataIso((string) $valor);
    }
}
