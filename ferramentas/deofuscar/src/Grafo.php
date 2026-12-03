<?php

declare(strict_types=1);

namespace Fixar\Ferramentas\Deofuscar;

/**
 * Grafo de fluxo de uma lista de comandos.
 */
final class Grafo
{
    /** @var array<int,Bloco> */
    public array $blocos = [];

    public int $entrada = 0;

    public int $saida = 0;

    private int $proximo = 0;

    public function novo(): Bloco
    {
        $b = new Bloco($this->proximo++);
        $this->blocos[$b->id] = $b;
        return $b;
    }

    /**
     * Sucessores pelo fim do bloco, com repetição.
     *
     * @return int[]
     */
    public function sucessores(int $id): array
    {
        $fim = $this->blocos[$id]->fim;
        switch ($fim['tipo']) {
            case 'salto':
                return [$fim['alvo']];
            case 'cond':
                return [$fim['sim'], $fim['nao']];
            case 'itera':
                return [$fim['corpo'], $fim['depois']];
            case 'escolha':
                $out = [];
                foreach ($fim['casos'] as [, $alvo]) {
                    $out[] = $alvo;
                }
                if ($fim['depois'] !== null) {
                    $out[] = $fim['depois'];
                }
                return $out;
        }
        return [];
    }

    /**
     * @return int[]
     */
    public function todosSucessores(int $id): array
    {
        return array_merge($this->sucessores($id), array_values($this->blocos[$id]->extras));
    }

    /**
     * Forma canônica: sem bloco vazio de passagem, sem código inalcançável
     * e com as sequências retas juntas num bloco só.
     */
    public function canonizar(): void
    {
        $resolver = function (int $id): int {
            $visto = [];
            while (true) {
                $b = $this->blocos[$id];
                if ($id === $this->saida || $b->itens || $b->extras || $b->fim['tipo'] !== 'salto' || isset($visto[$id])) {
                    return $id;
                }
                $visto[$id] = true;
                $id = $b->fim['alvo'];
            }
        };

        $this->entrada = $resolver($this->entrada);
        foreach ($this->blocos as $b) {
            foreach ($b->extras as $nome => $alvo) {
                $b->extras[$nome] = $resolver($alvo);
            }
            switch ($b->fim['tipo']) {
                case 'salto':
                    $b->fim['alvo'] = $resolver($b->fim['alvo']);
                    break;
                case 'cond':
                    $b->fim['sim'] = $resolver($b->fim['sim']);
                    $b->fim['nao'] = $resolver($b->fim['nao']);
                    break;
                case 'itera':
                    $b->fim['corpo'] = $resolver($b->fim['corpo']);
                    $b->fim['depois'] = $resolver($b->fim['depois']);
                    break;
                case 'escolha':
                    foreach ($b->fim['casos'] as $i => [, $alvo]) {
                        $b->fim['casos'][$i][1] = $resolver($alvo);
                    }
                    if ($b->fim['depois'] !== null) {
                        $b->fim['depois'] = $resolver($b->fim['depois']);
                    }
                    break;
            }
        }

        $this->podar();

        $entradas = [];
        foreach ($this->blocos as $b) {
            foreach ($this->todosSucessores($b->id) as $s) {
                $entradas[$s] = ($entradas[$s] ?? 0) + 1;
            }
        }
        foreach (array_keys($this->blocos) as $id) {
            if (!isset($this->blocos[$id])) {
                continue;
            }
            $a = $this->blocos[$id];
            while ($a->fim['tipo'] === 'salto') {
                $alvo = $a->fim['alvo'];
                if ($alvo === $id || $alvo === $this->saida || $alvo === $this->entrada || ($entradas[$alvo] ?? 0) !== 1) {
                    break;
                }
                $b = $this->blocos[$alvo];
                if ($b->fim['tipo'] === 'itera') {
                    // O teste do foreach fica num bloco só dele, mesmo quando o corpo nunca volta.
                    break;
                }
                array_push($a->itens, ...$b->itens);
                $a->extras += $b->extras;
                $a->fim = $b->fim;
                unset($this->blocos[$alvo]);
            }
        }
    }

    private function podar(): void
    {
        $vivo = [$this->entrada => true];
        $fila = [$this->entrada];
        while ($fila) {
            $n = array_pop($fila);
            foreach ($this->todosSucessores($n) as $s) {
                if (!isset($vivo[$s])) {
                    $vivo[$s] = true;
                    $fila[] = $s;
                }
            }
        }
        foreach (array_keys($this->blocos) as $id) {
            if (!isset($vivo[$id]) && $id !== $this->saida) {
                unset($this->blocos[$id]);
            }
        }
    }
}
