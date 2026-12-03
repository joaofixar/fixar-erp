<?php

declare(strict_types=1);

namespace Fixar\Ferramentas\Deofuscar;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;

/**
 * Monta if, else, while, do, for e switch a partir do grafo de fluxo.
 *
 * O resultado é uma proposta. Quem chama abaixa a proposta de novo e compara
 * com o grafo de origem; se não for o mesmo fluxo, a proposta é descartada.
 */
final class Estruturador
{
    /** @var int[] ordem pós-inversa */
    private array $ordem = [];

    /** @var array<int,int> */
    private array $pos = [];

    /** @var array<int,int[]> */
    private array $preds = [];

    /** @var array<int,int> */
    private array $idom = [];

    /** @var array<int,int[]> */
    private array $filhosDom = [];

    /** @var array<int,array<int,true>> cabeçalho => blocos do laço */
    private array $lacos = [];

    /** @var array<int,int[]> cabeçalho => blocos que voltam para ele */
    private array $trincos = [];

    /** @var array<int,int> entradas que não são volta de laço */
    private array $entradas = [];

    /** @var array<int,true> */
    private array $emitido = [];

    /** @var array<int,array{break:?int,continue:?int}> */
    private array $pilha = [];

    public function __construct(private readonly Grafo $g, private readonly string $tipo)
    {
        foreach ($g->blocos as $b) {
            if ($b->extras) {
                throw new Falha('goto de dentro de foreach ou try para esta lista');
            }
        }
        $this->analisar();
    }

    /**
     * @return Stmt[]
     */
    public function emitir(): array
    {
        [$stmts] = $this->seq($this->g->entrada, $this->g->saida);
        return $stmts;
    }

    private function analisar(): void
    {
        $g = $this->g;
        $visto = [$g->entrada => true];
        $pilha = [[$g->entrada, 0]];
        $pos = [];
        while ($pilha) {
            $topo = count($pilha) - 1;
            [$n, $i] = $pilha[$topo];
            $suc = $g->sucessores($n);
            if ($i < count($suc)) {
                $pilha[$topo][1]++;
                $m = $suc[$i];
                if (!isset($visto[$m])) {
                    $visto[$m] = true;
                    $pilha[] = [$m, 0];
                }
            } else {
                array_pop($pilha);
                $pos[] = $n;
            }
        }
        $this->ordem = array_reverse($pos);
        $this->pos = array_flip($this->ordem);

        foreach ($this->ordem as $n) {
            foreach ($g->sucessores($n) as $s) {
                $this->preds[$s][] = $n;
            }
        }

        $entrada = $g->entrada;
        $this->idom = [$entrada => $entrada];
        $mudou = true;
        while ($mudou) {
            $mudou = false;
            foreach ($this->ordem as $n) {
                if ($n === $entrada) {
                    continue;
                }
                $novo = null;
                foreach ($this->preds[$n] ?? [] as $p) {
                    if (!isset($this->idom[$p])) {
                        continue;
                    }
                    $novo = $novo === null ? $p : $this->encontro($p, $novo);
                }
                if ($novo !== null && ($this->idom[$n] ?? null) !== $novo) {
                    $this->idom[$n] = $novo;
                    $mudou = true;
                }
            }
        }
        foreach ($this->idom as $n => $d) {
            if ($n !== $entrada) {
                $this->filhosDom[$d][] = $n;
            }
        }

        foreach ($this->ordem as $u) {
            foreach ($g->sucessores($u) as $v) {
                if ($this->domina($v, $u)) {
                    $this->trincos[$v][] = $u;
                } elseif ($this->pos[$v] <= $this->pos[$u]) {
                    throw new Falha('fluxo irredutível');
                } else {
                    $this->entradas[$v] = ($this->entradas[$v] ?? 0) + 1;
                }
            }
        }
        foreach ($this->trincos as $h => $us) {
            $this->trincos[$h] = array_values(array_unique($us));
            $conjunto = [$h => true];
            $fila = $this->trincos[$h];
            while ($fila) {
                $n = array_pop($fila);
                if (isset($conjunto[$n])) {
                    continue;
                }
                $conjunto[$n] = true;
                foreach ($this->preds[$n] ?? [] as $p) {
                    $fila[] = $p;
                }
            }
            $this->lacos[$h] = $conjunto;
        }
    }

    private function encontro(int $a, int $b): int
    {
        while ($a !== $b) {
            while ($this->pos[$a] > $this->pos[$b]) {
                $a = $this->idom[$a];
            }
            while ($this->pos[$b] > $this->pos[$a]) {
                $b = $this->idom[$b];
            }
        }
        return $a;
    }

    private function domina(int $a, int $b): bool
    {
        while (true) {
            if ($a === $b) {
                return true;
            }
            if ($b === $this->g->entrada) {
                return false;
            }
            $b = $this->idom[$b];
        }
    }

    /**
     * Emite a partir de $n até cair em $pare.
     *
     * @return array{0:Stmt[],1:bool} comandos, e se a sequência cai em $pare
     */
    private function seq(int $n, int $pare, bool $comoCorpo = false): array
    {
        $out = [];
        while (true) {
            if (!$comoCorpo) {
                if ($n === $pare) {
                    return [$out, true];
                }
                $desvio = $this->desvioDeLaco($n);
                if ($desvio !== null) {
                    $out[] = $desvio;
                    return [$out, false];
                }
                if ($n === $this->g->saida) {
                    $out[] = $this->fimDaLista();
                    return [$out, false];
                }
                if (isset($this->emitido[$n])) {
                    throw new Falha("o bloco {$n} teria de aparecer duas vezes");
                }
                if (isset($this->lacos[$n])) {
                    [$stmts, $proximo] = $this->laco($n);
                    array_push($out, ...$stmts);
                    if ($proximo === null) {
                        return [$out, false];
                    }
                    $n = $proximo;
                    continue;
                }
            }
            $comoCorpo = false;
            $this->emitido[$n] = true;
            $b = $this->g->blocos[$n];
            $fim = $b->fim;
            $ultimo = count($b->itens) - 1;
            foreach ($b->itens as $k => $item) {
                if (!$item instanceof InicioForeach) {
                    $out[] = self::comando($item);
                    continue;
                }
                // foreach: a marca fecha o bloco e o bloco seguinte é o teste dela.
                $cab = $fim['tipo'] === 'salto' ? $this->g->blocos[$fim['alvo']] : null;
                if ($k !== $ultimo || $cab === null || $cab->itens || $cab->fim['tipo'] !== 'itera'
                    || $cab->fim['no'] !== $item->no || ($this->entradas[$cab->id] ?? 0) !== 1 || isset($this->emitido[$cab->id])) {
                    throw new Falha('foreach com entrada fora do começo');
                }
                $this->emitido[$cab->id] = true;
                $fora = $cab->fim['depois'];
                $this->pilha[] = ['break' => $fora, 'continue' => $cab->id];
                [$corpo] = $this->seq($cab->fim['corpo'], $cab->id);
                array_pop($this->pilha);
                $de = $item->no;
                $out[] = new Stmt\Foreach_($de->expr, $de->valueVar, ['keyVar' => $de->keyVar, 'byRef' => $de->byRef, 'stmts' => $corpo]);
                $n = $fora;
                continue 2;
            }
            switch ($fim['tipo']) {
                case 'salto':
                    $n = $fim['alvo'];
                    continue 2;

                case 'retorno':
                case 'parada':
                case 'lanca':
                    $out[] = $fim['no'];
                    return [$out, false];

                case 'folha':
                    $nivel = $fim['nivel'] + count($this->pilha);
                    $num = $nivel > 1 ? new Node\Scalar\Int_($nivel) : null;
                    $out[] = $fim['qual'] === 'break' ? new Stmt\Break_($num) : new Stmt\Continue_($num);
                    return [$out, false];

                case 'fora':
                    $out[] = new Stmt\Goto_($fim['nome']);
                    return [$out, false];

                case 'cond':
                    $siga = $this->seguimento($n, $pare);
                    $alvo = $siga ?? $pare;
                    [$sim, $simCai] = $this->seq($fim['sim'], $alvo);
                    if (!$simCai && $siga === null) {
                        // Saída antecipada: o resto segue no mesmo nível, sem else.
                        $out[] = self::se($fim['expr'], $sim, null);
                        $n = $fim['nao'];
                        continue 2;
                    }
                    [$nao, $naoCai] = $this->seq($fim['nao'], $alvo);
                    if (!$sim) {
                        $out[] = self::se(self::negar($fim['expr']), $nao, null);
                    } elseif (!$nao) {
                        $out[] = self::se($fim['expr'], $sim, null);
                    } elseif (!$simCai) {
                        $out[] = self::se($fim['expr'], $sim, null);
                        array_push($out, ...$nao);
                    } elseif (!$naoCai) {
                        $out[] = self::se(self::negar($fim['expr']), $nao, null);
                        array_push($out, ...$sim);
                    } else {
                        $out[] = self::se($fim['expr'], $sim, $nao);
                    }
                    if (!$simCai && !$naoCai) {
                        return [$out, false];
                    }
                    if ($siga === null) {
                        return [$out, true];
                    }
                    $n = $siga;
                    continue 2;

                case 'escolha':
                    $siga = $fim['depois'] ?? $this->seguimentoDeEscolha($n, $pare) ?? $pare;
                    $out[] = $this->escolha($fim, $siga);
                    $n = $siga;
                    continue 2;

                default:
                    throw new Falha("fim {$fim['tipo']} fora de lugar");
            }
        }
    }

    private function fimDaLista(): Stmt
    {
        if ($this->tipo === 'funcao') {
            return new Stmt\Return_();
        }
        if ($this->tipo === 'laco') {
            $nivel = 1 + count($this->pilha);
            return new Stmt\Continue_($nivel > 1 ? new Node\Scalar\Int_($nivel) : null);
        }
        throw new Falha('fim da lista alcançado de dentro de um ramo');
    }

    private function desvioDeLaco(int $n): ?Stmt
    {
        $nivel = 0;
        for ($i = count($this->pilha) - 1; $i >= 0; $i--) {
            $nivel++;
            $num = $nivel > 1 ? new Node\Scalar\Int_($nivel) : null;
            if ($this->pilha[$i]['break'] === $n) {
                return new Stmt\Break_($num);
            }
            if ($this->pilha[$i]['continue'] === $n) {
                return new Stmt\Continue_($num);
            }
        }
        return null;
    }

    /**
     * Onde os dois ramos de uma condição voltam a se encontrar.
     */
    private function seguimento(int $n, int $pare): ?int
    {
        $alvosDeLaco = $this->alvosDeLaco();
        $melhor = null;
        foreach ($this->filhosDom[$n] ?? [] as $m) {
            if (($this->entradas[$m] ?? 0) < 2 || isset($this->emitido[$m])) {
                continue;
            }
            // $pare já é onde a sequência termina; o encontro que interessa vem antes dele.
            if ($m === $pare || isset($alvosDeLaco[$m]) || $m === $this->g->saida) {
                continue;
            }
            if ($melhor === null || $this->pos[$m] > $this->pos[$melhor]) {
                $melhor = $m;
            }
        }
        return $melhor;
    }

    /**
     * Para onde o break de um switch com default leva: o bloco em que mais
     * corpos de case terminam. O alvo de um case só conta se algum corpo chega
     * nele (`case X: break;`); o que só recebe a queda do case anterior perde
     * para o encontro de verdade.
     */
    private function seguimentoDeEscolha(int $n, int $pare): ?int
    {
        $alvosDeLaco = $this->alvosDeLaco();
        $melhor = null;
        $melhorPontos = 0;
        foreach ($this->filhosDom[$n] ?? [] as $m) {
            if (isset($this->emitido[$m]) || $m === $pare || isset($alvosDeLaco[$m]) || $m === $this->g->saida) {
                continue;
            }
            $pontos = 0;
            foreach ($this->preds[$m] ?? [] as $p) {
                if ($p !== $n && !$this->domina($m, $p)) {
                    $pontos++;
                }
            }
            if ($pontos === 0) {
                continue;
            }
            if ($melhor === null || $pontos > $melhorPontos || ($pontos === $melhorPontos && $this->pos[$m] > $this->pos[$melhor])) {
                $melhor = $m;
                $melhorPontos = $pontos;
            }
        }
        return $melhor;
    }

    /**
     * @return array<int,true>
     */
    private function alvosDeLaco(): array
    {
        $out = [];
        foreach ($this->pilha as $p) {
            if ($p['break'] !== null) {
                $out[$p['break']] = true;
            }
            if ($p['continue'] !== null) {
                $out[$p['continue']] = true;
            }
        }
        return $out;
    }

    /**
     * @return array{0:Stmt[],1:?int} o laço e o bloco que vem depois dele
     */
    private function laco(int $h): array
    {
        $dentro = $this->lacos[$h];
        $b = $this->g->blocos[$h];
        $fim = $b->fim;
        if ($fim['tipo'] === 'itera') {
            throw new Falha('teste de foreach alcançado sem passar pelo começo dele');
        }
        $trinco = count($this->trincos[$h]) === 1 ? $this->trincos[$h][0] : null;

        // while (cond) { ... } e for (; cond; passo) { ... }
        if (!$b->itens && $fim['tipo'] === 'cond' && (isset($dentro[$fim['sim']]) xor isset($dentro[$fim['nao']]))) {
            $simDentro = isset($dentro[$fim['sim']]);
            $corpoIni = $simDentro ? $fim['sim'] : $fim['nao'];
            $fora = $simDentro ? $fim['nao'] : $fim['sim'];
            $cond = $simDentro ? $fim['expr'] : self::negar($fim['expr']);
            $this->emitido[$h] = true;

            $passo = $trinco !== null && $trinco !== $h && $trinco !== $corpoIni ? $this->g->blocos[$trinco] : null;
            if ($passo !== null && $passo->fim['tipo'] === 'salto' && $passo->itens
                && ($this->entradas[$trinco] ?? 0) >= 2 && !isset($this->lacos[$trinco]) && self::soExpressoes($passo->itens)) {
                $this->emitido[$trinco] = true;
                $this->pilha[] = ['break' => $fora, 'continue' => $trinco];
                [$corpo] = $this->seq($corpoIni, $trinco);
                array_pop($this->pilha);
                $loop = array_map(static fn (Node $i) => $i instanceof Stmt\Expression ? $i->expr : $i, $passo->itens);
                return [[new Stmt\For_(['cond' => [$cond], 'loop' => $loop, 'stmts' => $corpo])], $fora];
            }

            $this->pilha[] = ['break' => $fora, 'continue' => $h];
            [$corpo] = $this->seq($corpoIni, $h);
            array_pop($this->pilha);
            return [[new Stmt\While_($cond, $corpo)], $fora];
        }

        // do { ... } while (cond)
        if ($trinco !== null) {
            $t = $this->g->blocos[$trinco];
            $tf = $t->fim;
            if ($tf['tipo'] === 'cond' && (($tf['sim'] === $h) xor ($tf['nao'] === $h))) {
                $fora = $tf['sim'] === $h ? $tf['nao'] : $tf['sim'];
                if (!isset($dentro[$fora])) {
                    $cond = $tf['sim'] === $h ? $tf['expr'] : self::negar($tf['expr']);
                    if ($trinco === $h) {
                        $this->emitido[$h] = true;
                        $corpo = array_map(self::comando(...), $b->itens);
                        return [[new Stmt\Do_($cond, $corpo)], $fora];
                    }
                    if (!isset($this->lacos[$trinco])) {
                        $this->emitido[$trinco] = true;
                        $this->pilha[] = ['break' => $fora, 'continue' => $t->itens ? null : $trinco];
                        [$corpo] = $this->seq($h, $trinco, true);
                        array_pop($this->pilha);
                        foreach ($t->itens as $item) {
                            $corpo[] = self::comando($item);
                        }
                        return [[new Stmt\Do_($cond, $corpo)], $fora];
                    }
                }
            }
        }

        // while (true) { ... break ... }
        $jaAlvo = [];
        foreach ($this->pilha as $p) {
            if ($p['break'] !== null) {
                $jaAlvo[$p['break']] = true;
            }
            if ($p['continue'] !== null) {
                $jaAlvo[$p['continue']] = true;
            }
        }
        $saidas = [];
        foreach (array_keys($dentro) as $n) {
            foreach ($this->g->sucessores($n) as $s) {
                if (!isset($dentro[$s]) && !isset($jaAlvo[$s])) {
                    $saidas[$s] = ($saidas[$s] ?? 0) + 1;
                }
            }
        }
        $fora = null;
        foreach ($saidas as $s => $vezes) {
            if ($fora === null || $vezes > $saidas[$fora] || ($vezes === $saidas[$fora] && $this->pos[$s] < $this->pos[$fora])) {
                $fora = $s;
            }
        }
        $this->pilha[] = ['break' => $fora, 'continue' => $h];
        [$corpo] = $this->seq($h, $h, true);
        array_pop($this->pilha);
        return [[new Stmt\While_(new Expr\ConstFetch(new Node\Name('true')), $corpo)], $fora];
    }

    private function escolha(array $fim, int $siga): Stmt
    {
        $grupos = [];
        foreach ($fim['casos'] as [$valor, $alvo]) {
            $ultimo = count($grupos) - 1;
            if ($ultimo >= 0 && $grupos[$ultimo]['alvo'] === $alvo) {
                $grupos[$ultimo]['valores'][] = $valor;
            } else {
                $grupos[] = ['alvo' => $alvo, 'valores' => [$valor]];
            }
        }
        $this->pilha[] = ['break' => $siga, 'continue' => null];
        $cases = [];
        foreach ($grupos as $i => $grupo) {
            $alvo = $grupo['alvo'];
            $proximo = $grupos[$i + 1]['alvo'] ?? $siga;
            $ultimoGrupo = $i === count($grupos) - 1;
            if ($alvo === $siga) {
                if ($ultimoGrupo && count($grupo['valores']) === 1 && $grupo['valores'][0] === null) {
                    continue;
                }
                $corpo = [new Stmt\Break_()];
            } else {
                [$corpo, $cai] = $this->seq($alvo, $proximo);
                if ($cai && $proximo === $siga) {
                    $corpo[] = new Stmt\Break_();
                }
            }
            $valores = $grupo['valores'];
            $final = array_pop($valores);
            foreach ($valores as $valor) {
                $cases[] = new Stmt\Case_($valor, []);
            }
            $cases[] = new Stmt\Case_($final, $corpo);
        }
        array_pop($this->pilha);
        return new Stmt\Switch_($fim['expr'], $cases);
    }

    /**
     * @param Stmt[] $sim
     * @param Stmt[]|null $nao
     */
    private static function se(Expr $cond, array $sim, ?array $nao): Stmt\If_
    {
        if ($nao !== null && count($nao) === 1 && $nao[0] instanceof Stmt\If_) {
            $outro = $nao[0];
            $elseifs = array_merge([new Stmt\ElseIf_($outro->cond, $outro->stmts)], $outro->elseifs);
            return new Stmt\If_($cond, ['stmts' => $sim, 'elseifs' => $elseifs, 'else' => $outro->else]);
        }
        return new Stmt\If_($cond, ['stmts' => $sim, 'else' => $nao === null ? null : new Stmt\Else_($nao)]);
    }

    public static function negar(Expr $e): Expr
    {
        if ($e instanceof Expr\BooleanNot) {
            return $e->expr;
        }
        if ($e instanceof Expr\BinaryOp\NotEqual) {
            return new Expr\BinaryOp\Equal($e->left, $e->right);
        }
        if ($e instanceof Expr\BinaryOp\NotIdentical) {
            return new Expr\BinaryOp\Identical($e->left, $e->right);
        }
        if ($e instanceof Expr\BinaryOp\Equal) {
            return new Expr\BinaryOp\NotEqual($e->left, $e->right);
        }
        if ($e instanceof Expr\BinaryOp\Identical) {
            return new Expr\BinaryOp\NotIdentical($e->left, $e->right);
        }
        return new Expr\BooleanNot($e);
    }

    public static function comando(Node $item): Stmt
    {
        if ($item instanceof InicioForeach) {
            throw new Falha('começo de foreach fora de lugar');
        }
        return $item instanceof Expr ? new Stmt\Expression($item) : $item;
    }

    /**
     * @param Node[] $itens
     */
    private static function soExpressoes(array $itens): bool
    {
        foreach ($itens as $i) {
            if (!$i instanceof Stmt\Expression && !$i instanceof Expr) {
                return false;
            }
        }
        return true;
    }
}
