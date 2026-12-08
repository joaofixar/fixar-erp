<?php

// Toda coluna que a grade marca como editável (colunaEditar) é coluna simples e campo da ficha da
// tela: é de lá que vêm o tipo, as opções e as regras da célula (docs/adr/0025). Vale para a lista
// principal e para as abas de todas as telas do backend.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Contexto;
use Fx\Framework\Formulario\Busca;
use Fx\Framework\Servico\Edicao;

$contexto = new Contexto(empresa: 3, usuario: 7);
$marcadas = 0;
foreach (glob(dirname(__DIR__) . '/prog/*/*/Tela.php') ?: array() as $arquivo) {
    $rota = basename(dirname($arquivo, 2)) . '/' . basename(dirname($arquivo));
    $tela = Busca::tela($rota);
    if ($tela === null) {
        continue;
    }
    $grades = array('' => $tela->grade($contexto));
    // A aba de outra tela (array) tem a lista lá: o glob passa por ela.
    foreach (array_keys(array_filter($tela->abasDaLista(), 'is_string')) as $aba) {
        $grades[(string) $aba] = $tela->gradeDaAba((string) $aba, $contexto);
    }
    foreach ($grades as $aba => $grade) {
        $editaveis = $grade === null ? array() : Edicao::editaveis($tela, $contexto, $grade);
        foreach ($grade?->colunas ?? array() as $coluna) {
            if (!is_array($coluna) || empty($coluna['colunaEditar'])) {
                continue;
            }
            $marcadas++;
            $id = (string) ($coluna['colunaValor'] ?? '');
            exigir(isset($editaveis[$id]), "{$rota}" . ($aba === '' ? '' : " (aba {$aba})") . ": a coluna {$id} e colunaEditar, mas nao e coluna simples nem campo da ficha");
        }
    }
}

echo "ok ({$marcadas} colunas editaveis)\n";
