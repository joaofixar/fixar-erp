<?php

declare(strict_types=1);

namespace Fixar\Ferramentas\Deofuscar;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;

/**
 * Leva uma lista de comandos (com goto ou já estruturada) ao grafo de fluxo.
 *
 * if, while, do, for e switch são abertos no grafo. try, função e classe
 * ficam como item: o corpo deles é outra lista, com o seu próprio grafo.
 *
 * O foreach é aberto por padrão, porque a ofuscação troca o break e o
 * continue de dentro dele por goto para um rótulo de fora. Com $aberto falso
 * ele fica como item, que é o que a forma reta precisa.
 *
 * Tipo da lista:
 *  - funcao: corpo de função, método ou closure; `return;` é o fim da lista
 *  - laco:   corpo de foreach; `continue;` é o fim da lista
 *  - outro:  nenhuma das duas equivalências
 */
final class Abaixador
{
    private Grafo $g;

    /** @var array<string,Bloco> */
    private array $rotulos = [];

    /** @var array<int,array{break:int,continue:int}> */
    private array $pilha = [];

    private Bloco $atual;

    private function __construct(private readonly string $tipo, private readonly bool $aberto)
    {
    }

    /**
     * @param Node[] $stmts
     */
    public static function abaixar(array $stmts, string $tipo, bool $aberto = true): Grafo
    {
        $a = new self($tipo, $aberto);
        $a->g = new Grafo();
        foreach (self::rotulosDe($stmts, $aberto) as $nome) {
            $b = $a->g->novo();
            $b->rotulo = $nome;
            $a->rotulos[$nome] = $b;
        }
        $saida = $a->g->novo();
        $saida->fim = ['tipo' => 'fim'];
        $a->g->saida = $saida->id;
        $a->atual = $a->g->novo();
        $a->g->entrada = $a->atual->id;
        $a->lista($stmts);
        $a->saltar($saida->id);
        $a->g->canonizar();
        return $a->g;
    }

    /**
     * A lista tem rótulo ou goto no próprio grafo (sem contar try e função)?
     *
     * @param Node[] $stmts
     */
    public static function temDesvio(array $stmts, bool $aberto = true): bool
    {
        foreach ($stmts as $s) {
            if ($s instanceof Stmt\Label || $s instanceof Stmt\Goto_) {
                return true;
            }
            foreach (self::listasAbertas($s, $aberto) as $sub) {
                if (self::temDesvio($sub, $aberto)) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Os foreach que pertencem ao grafo da lista, sem entrar no corpo deles.
     *
     * @param Node[] $stmts
     * @return Stmt\Foreach_[]
     */
    public static function foreachsDe(array $stmts): array
    {
        $out = [];
        foreach ($stmts as $s) {
            if ($s instanceof Stmt\Foreach_) {
                $out[] = $s;
                continue;
            }
            foreach (self::listasAbertas($s, false) as $sub) {
                array_push($out, ...self::foreachsDe($sub));
            }
        }
        return $out;
    }

    /**
     * Listas que pertencem ao mesmo grafo do comando.
     *
     * @return array<int,Node[]>
     */
    public static function listasAbertas(Node $s, bool $aberto = true): array
    {
        if ($s instanceof Stmt\Foreach_) {
            return $aberto ? [$s->stmts] : [];
        }
        if ($s instanceof Stmt\If_) {
            $out = [$s->stmts];
            foreach ($s->elseifs as $e) {
                $out[] = $e->stmts;
            }
            if ($s->else !== null) {
                $out[] = $s->else->stmts;
            }
            return $out;
        }
        if ($s instanceof Stmt\While_ || $s instanceof Stmt\Do_ || $s instanceof Stmt\For_ || $s instanceof Stmt\Block) {
            return [$s->stmts];
        }
        if ($s instanceof Stmt\Switch_) {
            $out = [];
            foreach ($s->cases as $c) {
                $out[] = $c->stmts;
            }
            return $out;
        }
        return [];
    }

    /**
     * @param Node[] $stmts
     * @return string[]
     */
    private static function rotulosDe(array $stmts, bool $aberto): array
    {
        $out = [];
        foreach ($stmts as $s) {
            if ($s instanceof Stmt\Label) {
                $out[] = $s->name->toString();
                continue;
            }
            foreach (self::listasAbertas($s, $aberto) as $sub) {
                array_push($out, ...self::rotulosDe($sub, $aberto));
            }
        }
        return $out;
    }

    /**
     * Nomes de goto dentro de um item, sem entrar em função, closure ou classe.
     *
     * @return string[]
     */
    private static function gotosDe(mixed $no): array
    {
        if (is_array($no)) {
            $out = [];
            foreach ($no as $x) {
                array_push($out, ...self::gotosDe($x));
            }
            return $out;
        }
        if (!$no instanceof Node) {
            return [];
        }
        if ($no instanceof Stmt\Goto_) {
            return [$no->name->toString()];
        }
        if ($no instanceof Node\FunctionLike || $no instanceof Stmt\ClassLike) {
            return [];
        }
        $out = [];
        foreach ($no->getSubNodeNames() as $k) {
            array_push($out, ...self::gotosDe($no->$k));
        }
        return $out;
    }

    private function fechar(array $fim): void
    {
        if ($this->atual->fim['tipo'] === 'aberto') {
            $this->atual->fim = $fim;
        }
    }

    private function saltar(int $alvo): void
    {
        $this->fechar(['tipo' => 'salto', 'alvo' => $alvo]);
    }

    private static function sempre(?Expr $e): bool
    {
        return $e instanceof Expr\ConstFetch && strtolower($e->name->toString()) === 'true';
    }

    /**
     * @param Node[] $stmts
     */
    private function lista(array $stmts): void
    {
        foreach ($stmts as $s) {
            $this->comando($s);
        }
    }

    private function comando(Node $s): void
    {
        if ($s instanceof Stmt\Nop) {
            return;
        }
        if ($s instanceof Stmt\Block) {
            $this->lista($s->stmts);
            return;
        }
        if ($s instanceof Stmt\Label) {
            $b = $this->rotulos[$s->name->toString()];
            $this->saltar($b->id);
            $this->atual = $b;
            return;
        }
        if ($s instanceof Stmt\Goto_) {
            $nome = $s->name->toString();
            if (isset($this->rotulos[$nome])) {
                $this->saltar($this->rotulos[$nome]->id);
            } else {
                $this->fechar(['tipo' => 'fora', 'nome' => $nome]);
            }
            $this->atual = $this->g->novo();
            return;
        }
        if ($s instanceof Stmt\If_) {
            $depois = $this->g->novo();
            $ramos = [[$s->cond, $s->stmts]];
            foreach ($s->elseifs as $e) {
                $ramos[] = [$e->cond, $e->stmts];
            }
            foreach ($ramos as [$cond, $corpo]) {
                $sim = $this->g->novo();
                $nao = $this->g->novo();
                $this->fechar(['tipo' => 'cond', 'expr' => $cond, 'sim' => $sim->id, 'nao' => $nao->id]);
                $this->atual = $sim;
                $this->lista($corpo);
                $this->saltar($depois->id);
                $this->atual = $nao;
            }
            if ($s->else !== null) {
                $this->lista($s->else->stmts);
            }
            $this->saltar($depois->id);
            $this->atual = $depois;
            return;
        }
        if ($s instanceof Stmt\While_) {
            $cab = $this->g->novo();
            $corpo = $this->g->novo();
            $depois = $this->g->novo();
            $this->saltar($cab->id);
            $this->atual = $cab;
            if (self::sempre($s->cond)) {
                $this->saltar($corpo->id);
            } else {
                $this->fechar(['tipo' => 'cond', 'expr' => $s->cond, 'sim' => $corpo->id, 'nao' => $depois->id]);
            }
            $this->pilha[] = ['break' => $depois->id, 'continue' => $cab->id];
            $this->atual = $corpo;
            $this->lista($s->stmts);
            $this->saltar($cab->id);
            array_pop($this->pilha);
            $this->atual = $depois;
            return;
        }
        if ($s instanceof Stmt\Do_) {
            $corpo = $this->g->novo();
            $teste = $this->g->novo();
            $depois = $this->g->novo();
            $this->saltar($corpo->id);
            $this->pilha[] = ['break' => $depois->id, 'continue' => $teste->id];
            $this->atual = $corpo;
            $this->lista($s->stmts);
            $this->saltar($teste->id);
            array_pop($this->pilha);
            $this->atual = $teste;
            if (self::sempre($s->cond)) {
                $this->saltar($corpo->id);
            } else {
                $this->fechar(['tipo' => 'cond', 'expr' => $s->cond, 'sim' => $corpo->id, 'nao' => $depois->id]);
            }
            $this->atual = $depois;
            return;
        }
        if ($s instanceof Stmt\For_) {
            foreach ($s->init as $e) {
                $this->atual->itens[] = $e;
            }
            $cab = $this->g->novo();
            $corpo = $this->g->novo();
            $passo = $this->g->novo();
            $depois = $this->g->novo();
            $this->saltar($cab->id);
            $this->atual = $cab;
            $conds = $s->cond;
            $ultima = array_pop($conds);
            foreach ($conds as $e) {
                $this->atual->itens[] = $e;
            }
            if ($ultima === null || self::sempre($ultima)) {
                $this->saltar($corpo->id);
            } else {
                $this->fechar(['tipo' => 'cond', 'expr' => $ultima, 'sim' => $corpo->id, 'nao' => $depois->id]);
            }
            $this->pilha[] = ['break' => $depois->id, 'continue' => $passo->id];
            $this->atual = $corpo;
            $this->lista($s->stmts);
            $this->saltar($passo->id);
            array_pop($this->pilha);
            $this->atual = $passo;
            foreach ($s->loop as $e) {
                $this->atual->itens[] = $e;
            }
            $this->saltar($cab->id);
            $this->atual = $depois;
            return;
        }
        if ($s instanceof Stmt\Foreach_ && $this->aberto) {
            $cab = $this->g->novo();
            $corpo = $this->g->novo();
            $depois = $this->g->novo();
            $this->atual->itens[] = new InicioForeach($s);
            $this->saltar($cab->id);
            $cab->fim = ['tipo' => 'itera', 'no' => $s, 'corpo' => $corpo->id, 'depois' => $depois->id];
            $this->pilha[] = ['break' => $depois->id, 'continue' => $cab->id];
            $this->atual = $corpo;
            $this->lista($s->stmts);
            $this->saltar($cab->id);
            array_pop($this->pilha);
            $this->atual = $depois;
            return;
        }
        if ($s instanceof Stmt\Switch_) {
            $depois = $this->g->novo();
            $casos = [];
            $corpos = [];
            $temPadrao = false;
            foreach ($s->cases as $c) {
                $b = $this->g->novo();
                $corpos[] = $b;
                $casos[] = [$c->cond, $b->id];
                if ($c->cond === null) {
                    $temPadrao = true;
                }
            }
            $this->fechar([
                'tipo' => 'escolha',
                'expr' => $s->cond,
                'casos' => $casos,
                'depois' => $temPadrao ? null : $depois->id,
            ]);
            // No switch, continue vale o mesmo que break.
            $this->pilha[] = ['break' => $depois->id, 'continue' => $depois->id];
            foreach ($s->cases as $i => $c) {
                $this->saltar($corpos[$i]->id);
                $this->atual = $corpos[$i];
                $this->lista($c->stmts);
            }
            $this->saltar($depois->id);
            array_pop($this->pilha);
            $this->atual = $depois;
            return;
        }
        if ($s instanceof Stmt\Break_ || $s instanceof Stmt\Continue_) {
            $qual = $s instanceof Stmt\Break_ ? 'break' : 'continue';
            $n = $s->num instanceof Node\Scalar\Int_ ? max(1, $s->num->value) : 1;
            $fundo = count($this->pilha);
            if ($n <= $fundo) {
                $this->saltar($this->pilha[$fundo - $n][$qual]);
            } elseif ($this->tipo === 'laco' && $qual === 'continue' && $n - $fundo === 1) {
                $this->saltar($this->g->saida);
            } else {
                $this->fechar(['tipo' => 'folha', 'qual' => $qual, 'nivel' => $n - $fundo]);
            }
            $this->atual = $this->g->novo();
            return;
        }
        if ($s instanceof Stmt\Return_) {
            if ($s->expr === null && $this->tipo === 'funcao') {
                $this->saltar($this->g->saida);
            } else {
                $this->fechar(['tipo' => 'retorno', 'no' => $s]);
            }
            $this->atual = $this->g->novo();
            return;
        }
        if ($s instanceof Stmt\Expression && $s->expr instanceof Expr\Exit_) {
            $this->fechar(['tipo' => 'parada', 'no' => $s]);
            $this->atual = $this->g->novo();
            return;
        }
        if ($s instanceof Stmt\Expression && $s->expr instanceof Expr\Throw_) {
            $this->fechar(['tipo' => 'lanca', 'no' => $s]);
            $this->atual = $this->g->novo();
            return;
        }

        $this->atual->itens[] = $s;
        if ($s instanceof Stmt\Foreach_ || $s instanceof Stmt\TryCatch) {
            foreach (self::gotosDe($s) as $nome) {
                if (isset($this->rotulos[$nome])) {
                    $this->atual->extras[$nome] = $this->rotulos[$nome]->id;
                }
            }
        }
    }
}
