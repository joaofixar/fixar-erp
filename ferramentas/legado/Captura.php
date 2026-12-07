<?php

namespace Fx\Ferramentas\Legado;

use Fx\Framework\Definicao;

require_once __DIR__ . '/Programa.php';

/**
 * O que um case do grid.php ou do form.php declara, como Definicao, para o gerador escrever a tela
 * nativa. Lê uma vez, na geração; a tela gerada não depende do legado.
 */
final class Captura
{
    /** $hardness: o $g que o programa lê (C031, empresaAtual, usuarioAtual, c029Ids). */
    public static function grade(string $arquivo, string $case, ?string $raiz = null, array $hardness = array()): Definicao
    {
        $capturado = Programa::capturar($raiz, $arquivo, $case, null, $hardness);
        $definicao = Definicao::grade(
            is_array($capturado['grid'] ?? null) ? array_values($capturado['grid']) : array(),
            (string) ($capturado['from'] ?? ''),
            Programa::texto((string) ($capturado['extra'] ?? '')),
            is_array($capturado['gridFiltro'] ?? null) ? $capturado['gridFiltro'] : array(),
        );
        // O legado aceita true (texto padrão) ou o próprio texto, com mais de 2 letras (interfaceUsuario.php:940).
        $obrigatorio = $capturado['filtroObrigatorio'] ?? null;
        if (is_string($obrigatorio) && strlen($obrigatorio) > 2) {
            $definicao->filtroObrigatorio = $obrigatorio;
        } elseif ($obrigatorio === true) {
            $definicao->filtroObrigatorio = \Fx\Framework\Construtor\Grade::USE_O_FILTRO;
        }
        return $definicao;
    }

    /**
     * $aba restringe a uma aba; campo oculto no editor do layout fica de fora (gerarSQLInsert).
     *
     * shortcut: só o $form_editor do programa; o arquivo de editor por base não é lido.
     */
    public static function formulario(string $arquivo, string $case, ?string $raiz = null, ?string $aba = null, array $hardness = array()): Definicao
    {
        $capturado = Programa::capturar($raiz, $arquivo, $case, null, $hardness);
        $form = $capturado['form'] ?? null;
        $abas = (is_object($form) && isset($form->formArray['campos']) && is_array($form->formArray['campos']))
            ? $form->formArray['campos']
            : array();
        if ($aba !== null) {
            $abas = array($aba => $abas[$aba] ?? array());
        }
        $editor = is_array($capturado['form_editor'] ?? null) ? $capturado['form_editor'] : array();
        $campos = array();
        foreach ($abas as $nomeAba => $lista) {
            if (!is_array($lista)) {
                continue;
            }
            $layout = json_decode((string) ($editor[$nomeAba] ?? ''), true);
            foreach ($lista as $id => $campo) {
                if (is_array($campo) && empty($layout[$id]['hidden'])) {
                    $campos[(string) $id] = self::escolha($campo);
                }
            }
        }
        return Definicao::formulario((string) ($capturado['form_tabela'] ?? ''), (string) ($capturado['form_campo_pk'] ?? ''), $campos);
    }

    /**
     * O select do legado usa "..." como texto da opção vazia, e às vezes repete o valor da primeira
     * opção com esse texto (pré-cadastro: S "...", S "Sim", N "Não"). Fica uma opção por valor, e a
     * vazia sem texto. O campo nasce na opção que o legado marca com 'selected' ou, sem opção
     * vazia, na primeira, como o select do navegador.
     */
    private static function escolha(array $campo): array
    {
        if (!is_array($campo['select'] ?? null) || isset($campo['select']['fxOpcoes'])) {
            return $campo;
        }
        $porValor = array();
        $marcada = null;
        foreach ($campo['select'] as $opcao) {
            if (!is_array($opcao) || !array_key_exists('value', $opcao)) {
                continue;
            }
            $valor = (string) $opcao['value'];
            if (!empty($opcao['selected']) && $marcada === null) {
                $marcada = $valor;
            }
            $texto = trim((string) ($opcao['title'] ?? ''));
            $texto = $texto === '...' ? '' : $texto;
            if (!isset($porValor[$valor]) || $porValor[$valor]['title'] === '') {
                $porValor[$valor] = array('title' => $texto, 'value' => $valor);
            }
        }
        $campo['select'] = array_values($porValor);
        $valores = array_column($campo['select'], 'value');
        if (!isset($campo['value'])) {
            $inicial = $marcada ?? (in_array('', $valores, true) ? '' : (string) ($valores[0] ?? ''));
            if ($inicial !== '') {
                $campo['value'] = $inicial;
            }
        }
        return $campo;
    }
}
