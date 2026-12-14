<?php

namespace Fx\Prog\Ven\Condicoes;

use Fx\Framework\Contexto;
use Fx\Prog\Ven\Crm\Apoio;
use Fx\Prog\Ven\Crm\Parcelas;

/**
 * A faixa na janela livre (docs/adr/0019): os dois valores e a lista de condições, uma por
 * linha, em vez do texto livre separado por " - ". A janela manda as condições nesse mesmo
 * texto, então fx_faixa_pagamento.parcelas e fx_condicao_pagamento seguem iguais aos da
 * gravação pelo formulário (docs/adr/0021).
 */
final class Faixa
{
    public const OBRIGATORIO = 'Informe o valor.';
    public const MAXIMO_ABAIXO = 'O valor máximo fica abaixo do mínimo.';
    public const CRUZA = 'Esta faixa cruza outra já cadastrada.';
    public const SEM_CONDICAO = 'Inclua ao menos uma condição.';
    public const CONDICAO_INVALIDA = 'Cada condição são prazos em dias, crescentes, separados por "/": 28 ou 28/35/42.';
    public const REPETIDA = 'Há condição repetida: ';
    public const TEXTO_LONGO = 'São condições demais para uma faixa (até 500 caracteres no texto).';
    public const SO_LEITURA = 'O vendedor consulta as faixas de pagamento, mas não altera.';

    /** O vendedor de fato (C007_Flag_Vendedor 'V') vê as faixas e não grava nem exclui. */
    public static function recusa(Contexto $contexto): ?string
    {
        return Parcelas::soValor($contexto) ? self::SO_LEITURA : null;
    }

    /** @return array{id: string, minimo: string, maximo: string, condicoes: list<string>, somenteLeitura: bool}|array{erro: string}|null */
    public static function ler(Contexto $contexto, array $dados): ?array
    {
        $faixa = self::lerFaixa($contexto, $dados);
        if (is_array($faixa) && !isset($faixa['erro'])) {
            $faixa['somenteLeitura'] = self::recusa($contexto) !== null;
        }
        return $faixa;
    }

    /** @return array{id: string, minimo: string, maximo: string, condicoes: list<string>}|array{erro: string}|null */
    private static function lerFaixa(Contexto $contexto, array $dados): ?array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return array('erro' => Apoio::FALHA);
        }
        $id = Apoio::id((string) ($dados['id'] ?? ''));
        if ($id === '') {
            return array('id' => '', 'minimo' => '', 'maximo' => '', 'condicoes' => array());
        }
        $faixas = $banco->consultar('SELECT id, valor_minimo, valor_maximo, parcelas FROM fx_faixa_pagamento WHERE id = ' . $id);
        if ($faixas === false) {
            return array('erro' => Apoio::FALHA);
        }
        if (!isset($faixas[0])) {
            return null;
        }
        $linhas = $banco->consultar('SELECT prazos FROM fx_condicao_pagamento WHERE faixa_id = ' . $id . ' ORDER BY ordem, id');
        if ($linhas === false) {
            return array('erro' => Apoio::FALHA);
        }
        $condicoes = array_map(static fn (array $linha): string => (string) ($linha['prazos'] ?? ''), $linhas);
        if ($condicoes === array()) {
            // Faixa que só tem o texto (gravada antes das condições): parte o texto.
            $condicoes = array_column(Texto::partir((string) ($faixas[0]['parcelas'] ?? '')) ?? array(), 'prazos');
        }
        return array(
            'id' => $id,
            'minimo' => self::moeda($faixas[0]['valor_minimo'] ?? ''),
            'maximo' => self::moeda($faixas[0]['valor_maximo'] ?? ''),
            'condicoes' => $condicoes,
        );
    }

    public static function gravar(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        if ($banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        $recusa = self::recusa($contexto);
        if ($recusa !== null) {
            return Apoio::geral($recusa);
        }
        $id = Apoio::id((string) ($dados['chave'] ?? ''));
        $erros = array();
        $minimo = self::valor((string) ($dados['minimo'] ?? ''));
        $maximo = self::valor((string) ($dados['maximo'] ?? ''));
        if ($minimo === null) {
            $erros['minimo'] = self::OBRIGATORIO;
        }
        if ($maximo === null) {
            $erros['maximo'] = self::OBRIGATORIO;
        } elseif ($minimo !== null && (float) $minimo > (float) $maximo) {
            $erros['maximo'] = self::MAXIMO_ABAIXO;
        }
        $condicoes = array_values(array_filter(
            array_map('trim', explode("\n", (string) ($dados['condicoes'] ?? ''))),
            static fn (string $condicao): bool => $condicao !== ''
        ));
        $erroDaLista = self::conferirCondicoes($condicoes);
        if ($erroDaLista !== null) {
            $erros['condicoes'] = $erroDaLista;
        }
        if ($minimo !== null && $maximo !== null && !isset($erros['maximo'])) {
            $exceto = $id !== '' ? ' AND id <> ' . $id : '';
            $cruza = $banco->consultar(
                'SELECT id FROM fx_faixa_pagamento WHERE valor_minimo <= ' . $maximo . ' AND valor_maximo >= ' . $minimo . $exceto . ' LIMIT 1'
            );
            if ($cruza === false) {
                return Apoio::geral(Apoio::FALHA);
            }
            if ($cruza !== array()) {
                $erros['minimo'] = self::CRUZA;
            }
        }
        if ($erros !== array()) {
            return Apoio::erros($erros);
        }
        $texto = implode(' - ', $condicoes);
        if (mb_strlen($texto) > 500) {
            return Apoio::erros(array('condicoes' => self::TEXTO_LONGO));
        }
        if ($id !== '') {
            $existe = $banco->consultar('SELECT id FROM fx_faixa_pagamento WHERE id = ' . $id);
            if ($existe === false) {
                return Apoio::geral(Apoio::FALHA);
            }
            if ($existe === array()) {
                return Apoio::geral(Apoio::NAO_ACHADO);
            }
            $passos = array(
                'UPDATE fx_faixa_pagamento SET valor_minimo = ' . $minimo . ', valor_maximo = ' . $maximo
                . ', parcelas = ' . Apoio::texto($texto) . ' WHERE id = ' . $id,
                'SET @faixa = ' . $id,
            );
        } else {
            $passos = array(
                'INSERT INTO fx_faixa_pagamento (valor_minimo, valor_maximo, parcelas) VALUES ('
                . $minimo . ', ' . $maximo . ', ' . Apoio::texto($texto) . ')',
                'SET @faixa = LAST_INSERT_ID()',
            );
        }
        $passos[] = 'DELETE FROM fx_condicao_pagamento WHERE faixa_id = @faixa';
        foreach ($condicoes as $indice => $prazos) {
            $passos[] = 'INSERT INTO fx_condicao_pagamento (faixa_id, ordem, prazos) VALUES (@faixa, '
                . ($indice + 1) . ', ' . Apoio::texto($prazos) . ')';
        }
        [$gerado, $gravou] = Apoio::gravar($banco, $passos);
        if ($gravou === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        return Apoio::ok($id !== '' ? $id : $gerado);
    }

    public static function excluir(Contexto $contexto, array $dados): array
    {
        $banco = $contexto->banco;
        $id = Apoio::id((string) ($dados['chave'] ?? ''));
        if ($banco === null) {
            return Apoio::geral(Apoio::FALHA);
        }
        $recusa = self::recusa($contexto);
        if ($recusa !== null) {
            return Apoio::geral($recusa);
        }
        if ($id === '') {
            return Apoio::geral(Apoio::NAO_ACHADO);
        }
        [, $gravou] = Apoio::gravar($banco, array(
            'DELETE FROM fx_condicao_pagamento WHERE faixa_id = ' . $id,
            'DELETE FROM fx_faixa_pagamento WHERE id = ' . $id,
        ));
        return $gravou === null ? Apoio::geral(Apoio::FALHA) : Apoio::ok('');
    }

    /** @param list<string> $condicoes */
    private static function conferirCondicoes(array $condicoes): ?string
    {
        if ($condicoes === array()) {
            return self::SEM_CONDICAO;
        }
        $vistas = array();
        foreach ($condicoes as $condicao) {
            if (preg_match('/^\d+(?:\/\d+)*$/', $condicao) !== 1) {
                return self::CONDICAO_INVALIDA;
            }
            $prazos = array_map('intval', explode('/', $condicao));
            for ($i = 1; $i < count($prazos); $i++) {
                if ($prazos[$i] <= $prazos[$i - 1]) {
                    return self::CONDICAO_INVALIDA;
                }
            }
            if (isset($vistas[$condicao])) {
                return self::REPETIDA . $condicao . '.';
            }
            $vistas[$condicao] = true;
        }
        return null;
    }

    /** "1.200,00" ou "1200.00" vira "1200.00"; vazio ou texto, null. */
    private static function valor(string $texto): ?string
    {
        if (trim($texto) === '') {
            return null;
        }
        $valor = Apoio::decimal($texto);
        return $valor !== null && (float) $valor >= 0 ? $valor : null;
    }

    private static function moeda(mixed $valor): string
    {
        return $valor === null || $valor === '' ? '' : number_format((float) $valor, 2, ',', '.');
    }
}
