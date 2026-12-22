<?php

// O tempo limite dos relatórios (rel/Relatorio): o banco interrompe a consulta que passa dele. A lista
// volta vazia, com os filtros, para a pessoa mudar o período ali; o CSV e o PDF respondem o motivo. As outras telas seguem sem limite.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Banco\TempoEsgotado;
use Fx\Framework\Formulario\Busca;
use Fx\Framework\Rota\Tela as Rota;

const LIMITE = 'SET SESSION max_statement_time = 30';

foreach (array_keys(\Fx\Prog\Rel\Relatorios\Tela::CATALOGO) as $nome) {
    $banco = new BancoFalso();
    pedirJson('rel', $nome, '', 'pagina=1', permissoes: array(Busca::tela('rel/' . $nome)->permissao()), banco: $banco);
    exigir($banco->passos === array(LIMITE), "{$nome}: o limite vem antes da leitura, e nada mais se grava: " . json_encode($banco->passos));
}
$banco = new BancoFalso();
pedirJson('fis', 'cfop', '', 'pagina=1', permissoes: array(41), banco: $banco);
exigir($banco->passos === array(), 'as outras telas não têm limite: ' . json_encode($banco->passos));

// Onde quer que estoure (a lista, a contagem, o rodapé, os meses do analítico), a leitura para ali.
$lento = static fn (string $trecho): BancoFalso => (new BancoFalso())->quando($trecho, static fn () => throw new TempoEsgotado());
$filtro = http_build_query(array('T007_Data_Emissao' => '01/01/2020..31/12/2026'));
foreach (array('LIMIT 0, 20', 'fx_contagem', 'fx_total') as $trecho) {
    $banco = $lento($trecho);
    [$status, $r] = pedirJson('rel', 'faturamento', '', 'pagina=1&' . $filtro, permissoes: array(164), banco: $banco);
    exigir($status === 200 && ($r['tempoEsgotado'] ?? false) && $r['linhas'] === array() && $r['filtros'] !== array() && $r['colunas'] !== array(), "{$trecho}: " . json_encode($r, JSON_UNESCAPED_UNICODE));
}
[$status, $r] = pedirJson('rel', 'analiticovendas', '', 'pagina=1&' . http_build_query(array('Periodo' => '01/01/2026..31/12/2026')), permissoes: array(195), banco: $lento('SELECT DISTINCT'));
exigir($status === 200 && ($r['tempoEsgotado'] ?? false) && $r['filtros'] !== array(), 'os meses: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
foreach (array('csv', 'pdf') as $arquivo) {
    $r = Rota::atender(true, $lento('FROM T007'), $arquivo . '/', $filtro, permissoes: array(164), modulo: 'rel', tela: 'faturamento', usuario: 7, hardness: array('empresaAtual' => 3));
    exigir($r['status'] === 500 && str_contains($r['corpo'], 'período menor'), $arquivo . ': ' . $r['corpo']);
}

echo "ok\n";
