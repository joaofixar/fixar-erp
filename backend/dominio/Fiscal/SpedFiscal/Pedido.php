<?php

namespace Fx\Dominio\Fiscal\SpedFiscal;

use Fx\Framework\Formulario\Validacao;

/** Os campos que a pessoa manda para gerar um SPED, conferidos contra os do comando. */
final class Pedido
{
    /** @return array{0: array<string, string>, 1: array<string, string>} o pedido, com as datas em aaaa-mm-dd, e o erro de cada campo */
    public static function ler(array $campos, array $dados): array
    {
        $pedido = $erros = array();
        foreach ($campos as $campo) {
            $id = $campo['id'];
            $valor = trim((string) ($dados[$id] ?? $campo['valor'] ?? ''));
            if ($campo['tipo'] === 'data' && $valor !== '') {
                $valor = Validacao::dataIso($valor);
                if ($valor === null) {
                    $erros[$id] = 'A data não existe.';
                }
            } elseif ($campo['tipo'] === 'escolha' && !isset($campo['opcoes'][$valor])) {
                $erros[$id] = 'Escolha uma das opções.';
            }
            $pedido[$id] = (string) $valor;
            if ($pedido[$id] === '' && ($campo['obrigatorio'] ?? false)) {
                $erros[$id] ??= 'Preencha ' . $campo['rotulo'] . '.';
            }
        }
        if (!isset($erros['dataInicial']) && !isset($erros['dataFinal']) && $pedido['dataFinal'] < $pedido['dataInicial']) {
            $erros['dataFinal'] = 'A data final é antes da inicial.';
        }
        if ($pedido['tipoEscrituracao'] === '1' && $pedido['numeroRecibo'] === '') {
            $erros['numeroRecibo'] = 'Para uma retificação, informe o número do recibo.';
        }
        return array($pedido, $erros);
    }
}
