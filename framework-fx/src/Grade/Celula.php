<?php

namespace Fx\Framework\Grade;

use Fx\Framework\Definicao;

final class Celula
{
    public static function html(Definicao $definicao, array $linha, string $divId): array
    {
        $saida = array();
        foreach ($definicao->colunas as $coluna) {
            if (!is_array($coluna)) {
                continue;
            }
            $nome = isset($coluna['callback']) ? (string) $coluna['callback'] : '';
            if ($nome === '' || !isset($definicao->callbacks[$nome]) || !is_callable($definicao->callbacks[$nome])) {
                continue;
            }
            $saida[$nome] = (string) $definicao->callbacks[$nome]($linha, $divId);
        }
        return $saida;
    }
}
