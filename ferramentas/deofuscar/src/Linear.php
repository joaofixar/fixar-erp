<?php

declare(strict_types=1);

namespace Fixar\Ferramentas\Deofuscar;

use PhpParser\Node;
use PhpParser\Node\Stmt;

/**
 * Forma reta: os blocos na ordem em que rodam, com goto só onde a ordem quebra.
 * Serve para a lista que o Estruturador não fechou. Continua sendo o mesmo fluxo.
 */
final class Linear
{
    private static int $contador = 0;

    /**
     * @param bool $embaralhar põe os blocos em ordem sorteada, como a ofuscação faz; só os testes usam
     */
    public function __construct(private readonly Grafo $g, private readonly bool $embaralhar = false)
    {
    }

    /**
     * @return Stmt[]
     */
    public function emitir(): array
    {
        $g = $this->g;
        $ordem = [];
        $posto = [];
        $pendentes = [$g->entrada];
        while ($pendentes) {
            $n = array_pop($pendentes);
            while ($n !== null && !isset($posto[$n]) && $n !== $g->saida) {
                $posto[$n] = true;
                $ordem[] = $n;
                $fim = $g->blocos[$n]->fim;
                $proximo = null;
                switch ($fim['tipo']) {
                    case 'salto':
                        $proximo = $fim['alvo'];
                        break;
                    case 'cond':
                        $pendentes[] = $fim['sim'];
                        $proximo = $fim['nao'];
                        break;
                    case 'escolha':
                        foreach (array_reverse($fim['casos']) as [, $alvo]) {
                            $pendentes[] = $alvo;
                        }
                        $proximo = $fim['depois'];
                        break;
                }
                foreach ($g->blocos[$n]->extras as $alvo) {
                    $pendentes[] = $alvo;
                }
                $n = $proximo;
            }
        }
        if ($this->embaralhar) {
            shuffle($ordem);
        }
        $ordem[] = $g->saida;

        $nomes = [];
        foreach ($g->blocos as $b) {
            foreach ($b->extras as $nome => $alvo) {
                $nomes[$alvo][] = $nome;
            }
        }
        $usados = [];
        $nome = function (int $id) use (&$nomes, &$usados): string {
            if (!isset($nomes[$id])) {
                $nomes[$id] = ['desvio_' . (++self::$contador)];
            }
            $usados[$id] = true;
            return $nomes[$id][0];
        };

        $corpos = [];
        foreach ($ordem as $i => $n) {
            $seguinte = $ordem[$i + 1] ?? null;
            $b = $g->blocos[$n];
            $out = [];
            foreach ($b->itens as $item) {
                $out[] = Estruturador::comando($item);
            }
            $fim = $b->fim;
            switch ($fim['tipo']) {
                case 'salto':
                    if ($fim['alvo'] !== $seguinte) {
                        $out[] = new Stmt\Goto_($nome($fim['alvo']));
                    }
                    break;
                case 'cond':
                    if ($fim['sim'] === $seguinte && $fim['nao'] !== $seguinte) {
                        $out[] = new Stmt\If_(Estruturador::negar($fim['expr']), ['stmts' => [new Stmt\Goto_($nome($fim['nao']))]]);
                    } else {
                        $out[] = new Stmt\If_($fim['expr'], ['stmts' => [new Stmt\Goto_($nome($fim['sim']))]]);
                        if ($fim['nao'] !== $seguinte) {
                            $out[] = new Stmt\Goto_($nome($fim['nao']));
                        }
                    }
                    break;
                case 'escolha':
                    $cases = [];
                    foreach ($fim['casos'] as [$valor, $alvo]) {
                        $cases[] = new Stmt\Case_($valor, [new Stmt\Goto_($nome($alvo))]);
                    }
                    $out[] = new Stmt\Switch_($fim['expr'], $cases);
                    if ($fim['depois'] !== null && $fim['depois'] !== $seguinte) {
                        $out[] = new Stmt\Goto_($nome($fim['depois']));
                    }
                    break;
                case 'retorno':
                case 'parada':
                case 'lanca':
                    $out[] = $fim['no'];
                    break;
                case 'folha':
                    $num = $fim['nivel'] > 1 ? new Node\Scalar\Int_($fim['nivel']) : null;
                    $out[] = $fim['qual'] === 'break' ? new Stmt\Break_($num) : new Stmt\Continue_($num);
                    break;
                case 'fora':
                    $out[] = new Stmt\Goto_($fim['nome']);
                    break;
            }
            $corpos[$n] = $out;
        }

        $stmts = [];
        if ($ordem[0] !== $g->entrada) {
            $stmts[] = new Stmt\Goto_($nome($g->entrada));
        }
        foreach ($ordem as $n) {
            if (isset($usados[$n]) || isset($nomes[$n])) {
                foreach ($nomes[$n] as $rotulo) {
                    $stmts[] = new Stmt\Label($rotulo);
                }
            }
            array_push($stmts, ...$corpos[$n]);
        }
        return $stmts;
    }

    /**
     * Quantos goto sobraram numa lista já emitida.
     *
     * @param Node[] $stmts
     */
    public static function contarGoto(array $stmts): int
    {
        $n = 0;
        foreach ($stmts as $s) {
            if ($s instanceof Stmt\Goto_) {
                $n++;
            }
            foreach (Abaixador::listasAbertas($s) as $sub) {
                $n += self::contarGoto($sub);
            }
        }
        return $n;
    }
}
