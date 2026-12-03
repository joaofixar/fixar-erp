<?php

declare(strict_types=1);

namespace Fixar\Ferramentas\Deofuscar;

use PhpParser\Node;
use PhpParser\Node\Stmt;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;

/**
 * Reescreve um arquivo ofuscado com goto em PHP legível, lista por lista.
 *
 * Cada lista só troca de forma quando o grafo da forma nova é o mesmo da
 * forma de origem. A que não fecha fica na forma reta; a que nem assim fecha
 * fica como veio.
 */
final class Deofuscador
{
    /** @var array{estruturadas:int,retas:int,intactas:int,gotos:int,avisos:string[]} */
    public array $relatorio = ['estruturadas' => 0, 'retas' => 0, 'intactas' => 0, 'gotos' => 0, 'avisos' => []];

    /**
     * @param bool $embaralhar faz o caminho contrário: leva cada lista à forma reta em ordem
     *                         sorteada. Só os testes usam, para ter entrada ofuscada de código conhecido.
     */
    public function __construct(private readonly bool $embaralhar = false)
    {
    }

    public function arquivo(string $codigo): string
    {
        $stmts = self::ler($codigo);
        $stmts = $this->topo($stmts);
        return (new Standard())->prettyPrintFile($stmts) . "\n";
    }

    /**
     * @return Stmt[]
     */
    public static function ler(string $codigo): array
    {
        return (new ParserFactory())->createForHostVersion()->parse($codigo) ?? [];
    }

    /**
     * Confere um arquivo legível contra o de origem, sem depender de como foi gerado.
     */
    public static function conferir(string $origem, string $legivel, ?string &$motivo = null): bool
    {
        $a = self::separar(self::ler($origem));
        $b = self::separar(self::ler($legivel));
        if (array_keys($a) !== array_keys($b)) {
            $motivo = 'namespaces diferentes';
            return false;
        }
        foreach ($a as $ns => $partes) {
            foreach (['fixos', 'declaracoes'] as $qual) {
                if (count($partes[$qual]) !== count($b[$ns][$qual])) {
                    $motivo = "{$qual}: quantidade diferente";
                    return false;
                }
                foreach ($partes[$qual] as $i => $no) {
                    if (!Comparador::igual($no, $b[$ns][$qual][$i])) {
                        $motivo = "{$qual}: " . self::nomeDe($no) . ' difere. ' . Comparador::$motivo;
                        return false;
                    }
                }
            }
            if (!Comparador::listas($partes['fluxo'], $b[$ns]['fluxo'], 'outro')) {
                $motivo = 'código de topo difere. ' . Comparador::$motivo;
                return false;
            }
        }
        return true;
    }

    /**
     * @param Stmt[] $stmts
     * @return Stmt[]
     */
    private function topo(array $stmts): array
    {
        $temNamespace = false;
        foreach ($stmts as $s) {
            if ($s instanceof Stmt\Namespace_) {
                $temNamespace = true;
                $s->stmts = $this->listaDeTopo($s->stmts);
            }
        }
        return $temNamespace ? $stmts : $this->listaDeTopo($stmts);
    }

    /**
     * No topo do arquivo, função e classe simples valem desde a compilação,
     * estejam onde estiverem. Saem do fluxo antes de ele ser reconstruído.
     *
     * @param Stmt[] $stmts
     * @return Stmt[]
     */
    private function listaDeTopo(array $stmts): array
    {
        foreach ($stmts as $s) {
            $this->visitar($s);
        }
        if ($this->embaralhar) {
            $fixos = array_values(array_filter($stmts, self::fixo(...)));
            $resto = array_values(array_filter($stmts, static fn (Node $s) => !self::fixo($s)));
            return array_merge($fixos, $this->lista($resto, 'outro', 'topo'));
        }
        if (!Abaixador::temDesvio($stmts)) {
            return $stmts;
        }
        $fixos = [];
        $declaracoes = [];
        $fluxo = [];
        foreach ($stmts as $s) {
            if (self::fixo($s)) {
                $fixos[] = $s;
            } elseif (self::declaracao($s)) {
                $declaracoes[] = $s;
            } else {
                if ($s instanceof Stmt\ClassLike) {
                    $this->relatorio['avisos'][] = 'classe ' . self::nomeDe($s) . ' com herança, interface ou trait fica no fluxo';
                }
                $fluxo[] = $s;
            }
        }
        return array_merge($fixos, $this->lista($fluxo, 'outro', 'topo'), $declaracoes);
    }

    /**
     * @param Stmt[] $stmts
     * @return array<string,array{fixos:Stmt[],declaracoes:Stmt[],fluxo:Stmt[]}>
     */
    private static function separar(array $stmts): array
    {
        $grupos = [];
        $solto = [];
        foreach ($stmts as $s) {
            if ($s instanceof Stmt\Namespace_) {
                $grupos[(string) $s->name] = $s->stmts;
            } else {
                $solto[] = $s;
            }
        }
        if ($solto || !$grupos) {
            $grupos[''] = $solto;
        }
        $out = [];
        foreach ($grupos as $ns => $lista) {
            $partes = ['fixos' => [], 'declaracoes' => [], 'fluxo' => []];
            foreach ($lista as $s) {
                if ($s instanceof Stmt\Nop) {
                    continue;
                }
                if (self::fixo($s)) {
                    $partes['fixos'][] = $s;
                } elseif (self::declaracao($s)) {
                    $partes['declaracoes'][] = $s;
                } else {
                    $partes['fluxo'][] = $s;
                }
            }
            $out[$ns] = $partes;
        }
        return $out;
    }

    private static function fixo(Node $s): bool
    {
        return $s instanceof Stmt\Use_ || $s instanceof Stmt\GroupUse || $s instanceof Stmt\Declare_;
    }

    private static function declaracao(Node $s): bool
    {
        if ($s instanceof Stmt\Function_ || $s instanceof Stmt\Interface_ || $s instanceof Stmt\Trait_) {
            return true;
        }
        if ($s instanceof Stmt\Class_) {
            if ($s->extends !== null || $s->implements) {
                return false;
            }
            foreach ($s->stmts as $m) {
                if ($m instanceof Stmt\TraitUse) {
                    return false;
                }
            }
            return true;
        }
        return false;
    }

    private static function nomeDe(Node $no): string
    {
        return property_exists($no, 'name') && $no->name !== null ? (string) $no->name : $no->getType();
    }

    /**
     * Desce pela árvore e reconstrói, de dentro para fora, toda lista que é
     * um grafo à parte: corpo de função, método, closure, try, catch e finally.
     * O corpo do foreach entra no grafo da lista que o contém.
     */
    private function visitar(mixed $no, string $onde = ''): void
    {
        if (is_array($no)) {
            foreach ($no as $x) {
                $this->visitar($x, $onde);
            }
            return;
        }
        if (!$no instanceof Node) {
            return;
        }
        if ($no instanceof Stmt\Function_ || $no instanceof Stmt\ClassMethod) {
            $onde = ($onde !== '' ? $onde . '::' : '') . $no->name;
        } elseif ($no instanceof Stmt\ClassLike && $no->name !== null) {
            $onde = (string) $no->name;
        }
        foreach ($no->getSubNodeNames() as $k) {
            $this->visitar($no->$k, $onde);
        }
        $propria = $no instanceof Node\FunctionLike
            || $no instanceof Stmt\TryCatch
            || $no instanceof Stmt\Catch_
            || $no instanceof Stmt\Finally_;
        if ($propria && property_exists($no, 'stmts') && is_array($no->stmts)) {
            $no->stmts = $this->lista($no->stmts, Comparador::tipoDe($no), $onde !== '' ? $onde : 'topo');
        }
    }

    /**
     * @param Stmt[] $stmts
     * @return Stmt[]
     */
    private function lista(array $stmts, string $tipo, string $onde): array
    {
        if ($this->embaralhar) {
            foreach (Abaixador::foreachsDe($stmts) as $f) {
                $f->stmts = $this->lista($f->stmts, 'laco', $onde);
            }
            return (new Linear(Abaixador::abaixar($stmts, $tipo, false), true))->emitir();
        }
        if (!Abaixador::temDesvio($stmts)) {
            return $stmts;
        }

        // Primeiro com o foreach aberto: o goto que sai dele volta a ser break ou continue.
        $porque = $this->tentar($stmts, $tipo, true, $proposta);
        if ($porque === null) {
            $this->relatorio['estruturadas']++;
            return $proposta;
        }

        // Não fechou. Cada foreach vira uma lista à parte e esta tenta de novo sem eles.
        foreach (Abaixador::foreachsDe($stmts) as $f) {
            $f->stmts = $this->lista($f->stmts, 'laco', $onde);
        }
        if (!Abaixador::temDesvio($stmts, false)) {
            return $stmts;
        }
        $aberto = Comparador::$aberto;
        Comparador::$aberto = false;
        try {
            if ($this->tentar($stmts, $tipo, false, $proposta) === null) {
                $this->relatorio['estruturadas']++;
                return $proposta;
            }
            $origem = Abaixador::abaixar($stmts, $tipo, false);
            $reta = (new Linear($origem))->emitir();
            if (Comparador::grafos($origem, Abaixador::abaixar($reta, $tipo, false))) {
                $this->relatorio['retas']++;
                $this->relatorio['gotos'] += Linear::contarGoto($reta);
                $this->relatorio['avisos'][] = "{$onde}: ficou na forma reta ({$porque})";
                return $reta;
            }
            $this->relatorio['intactas']++;
            $this->relatorio['gotos'] += Linear::contarGoto($stmts);
            $this->relatorio['avisos'][] = "{$onde}: ficou como veio ({$porque}; forma reta: " . Comparador::$motivo . ')';
            return $stmts;
        } finally {
            Comparador::$aberto = $aberto;
        }
    }

    /**
     * Estrutura a lista e só aceita se o grafo da proposta for o da origem.
     *
     * @param Stmt[] $stmts
     * @param Stmt[]|null $proposta
     * @return string|null o motivo da recusa, ou null se a proposta vale
     */
    private function tentar(array $stmts, string $tipo, bool $aberto, ?array &$proposta): ?string
    {
        $origem = Abaixador::abaixar($stmts, $tipo, $aberto);
        try {
            $proposta = (new Estruturador($origem, $tipo))->emitir();
        } catch (Falha $f) {
            return $f->getMessage();
        }
        if (Comparador::grafos($origem, Abaixador::abaixar($proposta, $tipo, $aberto))) {
            return null;
        }
        return 'proposta com outro fluxo: ' . Comparador::$motivo;
    }
}
