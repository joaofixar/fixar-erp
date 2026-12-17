<?php

namespace Fx\Prog\Est\Coletas;

use Fx\Framework\Contexto;
use Fx\Framework\Definicao;
use Fx\Framework\Tela\Base;

/** Coleta da ordem de compra (est003TabColetas, src/hardness3/prog/est/est003/tab.php:214-222). */
final class Tela extends Base
{
    public function permissao(): ?int
    {
        return 110;
    }

    public function nome(): string
    {
        return 'Coletar';
    }

    public function titulo(): string
    {
        return 'Coletas';
    }

    public function inclui(): bool
    {
        return false;
    }

    public function abasDaLista(): array
    {
        return array(
            'emcoleta' => 'Em Coleta',
            'coletado' => 'Coletado',
        );
    }

    public function grade(Contexto $contexto): ?Definicao
    {
        return Grade::lista($contexto, '5');
    }

    public function gradeDaAba(string $nome, Contexto $contexto): ?Definicao
    {
        return match ($nome) {
            'emcoleta' => Grade::lista($contexto, '6'),
            'coletado' => Grade::lista($contexto, 'coletado'),
            default => null,
        };
    }

    public function comandosDaLista(Contexto $contexto, string $aba): array
    {
        if ($aba === 'coletado') {
            return array();
        }
        return array(
            array('nome' => 'avancar', 'rotulo' => 'Avançar', 'onde' => 'selecao'),
        );
    }

    public function comando(string $nome, Contexto $contexto, array $dados): ?array
    {
        if ($nome !== 'avancar') {
            return null;
        }
        $chaves = is_array($dados['chaves'] ?? null) ? $dados['chaves'] : array();
        return Avanco::executar($contexto, $chaves);
    }
}
