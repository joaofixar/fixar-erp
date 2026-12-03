<?php

// Formas que a ofuscação do Hardness produz e que os embaralhados do teste não geram sozinhos:
// goto que sai de dentro de um foreach e switch só de desvios com o encontro como alvo de case.

function filtrar($linhas, $parametros)
{
    $out = [];
    foreach ($linhas as $linha) {
        foreach ($parametros as $campo => $valor) {
            if ($linha[$campo] != $valor) {
                goto proxima;
            }
        }
        if ($linha['tipo'] == 'fim') {
            goto acabou;
        }
        $out[] = $linha['nome'];
        proxima:
    }
    acabou:
    return implode(',', $out);
}

function primeiroPar($lista)
{
    $achado = null;
    foreach ($lista as $x) {
        if ($x % 2 == 0) {
            goto achou;
        }
    }
    goto fim;
    achou:
    $achado = $x;
    fim:
    return $achado;
}

function campos($itens)
{
    $out = [];
    foreach ($itens as $id => $item) {
        if (!($item['tipo'] != 'oculto')) {
            goto pula;
        }
        $valor = '';
        switch ($item['tipo']) {
            case 'radio':
                goto radio;
            case 'arquivo':
                goto arquivo;
            case 'botao':
                goto depois;
            case 'enviar':
                goto depois;
            default:
                goto padrao;
        }
        radio:
        if (!$item['marcado']) {
            goto depois;
        }
        $valor = 'marcado';
        depois:
        $out[] = "{$id}={$valor}";
        if ($valor === 'erro') {
            goto pula;
        }
        $out[] = 'ok';
        goto pula;
        arquivo:
        $valor = 'arq';
        switch ($item['erro']) {
            case 1:
                goto grande;
            case 2:
                goto grande;
            case 3:
                goto semErro;
            case 4:
                goto interno;
        }
        semErro:
        $valor .= '!';
        goto depois;
        grande:
        $valor = 'erro';
        goto semErro;
        interno:
        $valor = 'interno';
        goto semErro;
        padrao:
        $valor = $item['valor'];
        goto depois;
        pula:
    }
    return implode(' ', $out);
}

$linhas = [
    ['nome' => 'a', 'tipo' => 'x', 'cor' => 1],
    ['nome' => 'b', 'tipo' => 'x', 'cor' => 2],
    ['nome' => 'c', 'tipo' => 'y', 'cor' => 1],
    ['nome' => 'd', 'tipo' => 'fim', 'cor' => 1],
    ['nome' => 'e', 'tipo' => 'x', 'cor' => 1],
];
echo filtrar($linhas, ['cor' => 1]), ' / ', filtrar($linhas, ['cor' => 2, 'tipo' => 'x']), ' / ', filtrar($linhas, []), "\n";
echo var_export(primeiroPar([1, 3, 8, 5, 6]), true), ' ', var_export(primeiroPar([1, 3]), true), "\n";
echo campos([
    'a' => ['tipo' => 'radio', 'marcado' => true],
    'b' => ['tipo' => 'radio', 'marcado' => false],
    'c' => ['tipo' => 'oculto'],
    'd' => ['tipo' => 'arquivo', 'erro' => 0],
    'e' => ['tipo' => 'arquivo', 'erro' => 1],
    'f' => ['tipo' => 'arquivo', 'erro' => 3],
    'g' => ['tipo' => 'arquivo', 'erro' => 4],
    'h' => ['tipo' => 'botao'],
    'i' => ['tipo' => 'enviar'],
    'j' => ['tipo' => 'texto', 'valor' => 'livre'],
]), "\n";
