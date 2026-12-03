<?php

declare(strict_types=1);

namespace Fixar\Ferramentas\Deofuscar;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;

/**
 * Diz se duas listas de comandos têm o mesmo fluxo: os mesmos comandos, nas
 * mesmas condições, na mesma ordem de execução. A comparação é pelo grafo,
 * então goto de um lado e if/while do outro não fazem diferença.
 */
final class Comparador
{
    public static string $motivo = '';

    /** Como as listas de dentro são abaixadas: com o foreach aberto (padrão) ou como item. */
    public static bool $aberto = true;

    /**
     * @param Node[] $a
     * @param Node[] $b
     */
    public static function listas(array $a, array $b, string $tipo): bool
    {
        if ($a === $b) {
            return true;
        }
        return self::grafos(Abaixador::abaixar($a, $tipo, self::$aberto), Abaixador::abaixar($b, $tipo, self::$aberto));
    }

    public static function grafos(Grafo $x, Grafo $y): bool
    {
        $mapa = [$x->entrada => $y->entrada];
        $inverso = [$y->entrada => $x->entrada];
        $fila = [[$x->entrada, $y->entrada]];
        $par = static function (int $p, int $q) use (&$mapa, &$inverso, &$fila): bool {
            if (isset($mapa[$p])) {
                return $mapa[$p] === $q;
            }
            if (isset($inverso[$q])) {
                return false;
            }
            $mapa[$p] = $q;
            $inverso[$q] = $p;
            $fila[] = [$p, $q];
            return true;
        };

        for ($i = 0; $i < count($fila); $i++) {
            [$p, $q] = $fila[$i];
            $a = $x->blocos[$p];
            $b = $y->blocos[$q];
            if (count($a->itens) !== count($b->itens)) {
                return self::nao("bloco {$p}/{$q}: " . count($a->itens) . ' itens contra ' . count($b->itens));
            }
            foreach ($a->itens as $k => $item) {
                if (!self::igual(self::item($item), self::item($b->itens[$k]))) {
                    return self::nao("bloco {$p}/{$q}: item {$k} difere (linha " . $item->getStartLine() . ')');
                }
            }
            $ea = $a->extras;
            $eb = $b->extras;
            ksort($ea);
            ksort($eb);
            if (array_keys($ea) !== array_keys($eb)) {
                return self::nao("bloco {$p}/{$q}: goto de dentro de item difere");
            }
            foreach ($ea as $nome => $alvo) {
                if (!$par($alvo, $eb[$nome])) {
                    return self::nao("bloco {$p}/{$q}: rótulo {$nome} cai em lugar diferente");
                }
            }
            $fa = $a->fim;
            $fb = $b->fim;
            if ($fa['tipo'] !== $fb['tipo']) {
                return self::nao("bloco {$p}/{$q}: fim {$fa['tipo']} contra {$fb['tipo']}");
            }
            switch ($fa['tipo']) {
                case 'salto':
                    if (!$par($fa['alvo'], $fb['alvo'])) {
                        return self::nao("bloco {$p}/{$q}: salto para lugar diferente");
                    }
                    break;
                case 'cond':
                    [$xa, $va] = self::condicao($fa['expr']);
                    [$xb, $vb] = self::condicao($fb['expr']);
                    if (!self::igual($xa, $xb)) {
                        return self::nao("bloco {$p}/{$q}: condição difere (linha " . $fa['expr']->getStartLine() . ')');
                    }
                    $sa = $va ? [$fa['nao'], $fa['sim']] : [$fa['sim'], $fa['nao']];
                    $sb = $vb ? [$fb['nao'], $fb['sim']] : [$fb['sim'], $fb['nao']];
                    if (!$par($sa[0], $sb[0]) || !$par($sa[1], $sb[1])) {
                        return self::nao("bloco {$p}/{$q}: ramos da condição diferem (linha " . $fa['expr']->getStartLine() . ')');
                    }
                    break;
                case 'itera':
                    $na = $fa['no'];
                    $nb = $fb['no'];
                    if ($na->byRef !== $nb->byRef || !self::igual($na->keyVar, $nb->keyVar) || !self::igual($na->valueVar, $nb->valueVar)) {
                        return self::nao("bloco {$p}/{$q}: foreach difere (linha " . $na->getStartLine() . ')');
                    }
                    if (!$par($fa['corpo'], $fb['corpo']) || !$par($fa['depois'], $fb['depois'])) {
                        return self::nao("bloco {$p}/{$q}: corpo ou saída do foreach difere (linha " . $na->getStartLine() . ')');
                    }
                    break;
                case 'escolha':
                    if (!self::igual($fa['expr'], $fb['expr']) || count($fa['casos']) !== count($fb['casos'])) {
                        return self::nao("bloco {$p}/{$q}: switch difere");
                    }
                    foreach ($fa['casos'] as $k => [$valor, $alvo]) {
                        if (!self::igual($valor, $fb['casos'][$k][0]) || !$par($alvo, $fb['casos'][$k][1])) {
                            return self::nao("bloco {$p}/{$q}: case {$k} difere");
                        }
                    }
                    if (($fa['depois'] === null) !== ($fb['depois'] === null)) {
                        return self::nao("bloco {$p}/{$q}: default difere");
                    }
                    if ($fa['depois'] !== null && !$par($fa['depois'], $fb['depois'])) {
                        return self::nao("bloco {$p}/{$q}: saída do switch difere");
                    }
                    break;
                case 'retorno':
                    if (!self::igual($fa['no']->expr, $fb['no']->expr)) {
                        return self::nao("bloco {$p}/{$q}: return difere");
                    }
                    break;
                case 'parada':
                case 'lanca':
                    if (!self::igual($fa['no'], $fb['no'])) {
                        return self::nao("bloco {$p}/{$q}: exit ou throw difere");
                    }
                    break;
                case 'folha':
                    if ($fa['qual'] !== $fb['qual'] || $fa['nivel'] !== $fb['nivel']) {
                        return self::nao("bloco {$p}/{$q}: break ou continue de fora difere");
                    }
                    break;
                case 'fora':
                    if ($fa['nome'] !== $fb['nome']) {
                        return self::nao("bloco {$p}/{$q}: goto para fora difere");
                    }
                    break;
            }
        }
        return true;
    }

    public static function igual(mixed $a, mixed $b): bool
    {
        if ($a === $b) {
            return true;
        }
        if ($a instanceof Node && $b instanceof Node) {
            if ($a::class !== $b::class) {
                return false;
            }
            foreach ($a->getSubNodeNames() as $k) {
                $va = $a->$k;
                $vb = $b->$k;
                if ($k === 'stmts' && is_array($va) && is_array($vb)) {
                    if (!self::listas($va, $vb, self::tipoDe($a))) {
                        return false;
                    }
                    continue;
                }
                if (!self::igual($va, $vb)) {
                    return false;
                }
            }
            return true;
        }
        if (is_array($a) && is_array($b)) {
            if (count($a) !== count($b)) {
                return false;
            }
            foreach ($a as $k => $v) {
                if (!array_key_exists($k, $b) || !self::igual($v, $b[$k])) {
                    return false;
                }
            }
            return true;
        }
        return false;
    }

    public static function tipoDe(Node $pai): string
    {
        if ($pai instanceof Node\FunctionLike) {
            return 'funcao';
        }
        if ($pai instanceof Stmt\Foreach_) {
            return 'laco';
        }
        return 'outro';
    }

    /**
     * Tira a negação de fora da condição. Devolve a condição e se inverteu.
     *
     * @return array{0:Expr,1:bool}
     */
    public static function condicao(Expr $e): array
    {
        $inverteu = false;
        while (true) {
            if ($e instanceof Expr\BooleanNot) {
                $e = $e->expr;
            } elseif ($e instanceof Expr\BinaryOp\NotEqual) {
                $e = new Expr\BinaryOp\Equal($e->left, $e->right);
            } elseif ($e instanceof Expr\BinaryOp\NotIdentical) {
                $e = new Expr\BinaryOp\Identical($e->left, $e->right);
            } else {
                return [$e, $inverteu];
            }
            $inverteu = !$inverteu;
        }
    }

    private static function item(Node $n): Node
    {
        return $n instanceof Stmt\Expression ? $n->expr : $n;
    }

    private static function nao(string $motivo): bool
    {
        self::$motivo = $motivo;
        return false;
    }
}
