<?php

namespace Fx\Prog\Est\Coletados;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/**
 * Coletados da expedição (est002GridColetados, src/hardness3/prog/est/est002/grid.php:4174).
 * A permissão é a da expedição: a aba mora dentro dela.
 */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 20;
    }

    public function nome(): string
    {
        return 'Coletados';
    }

    public function titulo(): string
    {
        return 'Nota coletada';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function edicao(): string
    {
        return 'ficha';
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::definicao($contexto);
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        return array(
            array('nome' => 'minuta', 'rotulo' => 'Imprimir minuta', 'onde' => 'selecao', 'permissao' => 20, 'arquivo' => true),
            array('nome' => 'devolver', 'rotulo' => 'Devolver à expedição', 'onde' => 'selecao', 'permissao' => 20),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        $chaves = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array();
        return match ($nome) {
            'minuta' => Acoes::minuta($contexto, $chaves),
            'devolver' => Acoes::devolver($contexto, $chaves),
            default => null,
        };
    }
}
