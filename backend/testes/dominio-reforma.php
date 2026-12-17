<?php

// O catálogo da Reforma (backend/dominio/Fiscal) contra as tabelas oficiais: pega o erro de uma
// atualização da publicação, que a tela da CFOP só veria em algum código.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Fiscal\ReformaTributaria;

$reforma = new ReformaTributaria('2026-06-01');
exigir(count($reforma->csts()) === 18 && ($reforma->csts()['000'] ?? '') === '000 - Tributação integral', 'as 18 CSTs da tabela, com código e descrição');

$total = 0;
foreach (array_keys($reforma->csts()) as $cst) {
    $total += count($reforma->classificacoes((string) $cst));
}
exigir($total === 164, 'as 164 classificações da publicação de 22/06/2026 têm CST: ' . $total);
exigir($reforma->classificacoes('') === array() && $reforma->classificacoes('999') === array(), 'sem CST, nenhuma classificação');

exigir($reforma->pertence('200001', '200') && !$reforma->pertence('200001', '000') && !$reforma->pertence('', ''), 'a classificação pertence só à CST dela');
exigir($reforma->aliquotas('200001') === array('aliquotaCbs' => 0.9, 'aliquotaIbsUf' => 0.1, 'aliquotaIbsMunicipal' => 0.0, 'percentualReducaoCbs' => 100.0, 'percentualReducaoIbsUf' => 100.0, 'percentualReducaoIbsMunicipal' => 100.0, 'percentualDiferimentoCbs' => 0.0, 'percentualDiferimentoIbsUf' => 0.0, 'percentualDiferimentoIbsMunicipal' => 0.0), 'as alíquotas da 200001');
$em2027 = (new ReformaTributaria('2027-01-15'))->aliquotas('000001');
exigir($em2027['aliquotaCbs'] === 10.4 && $em2027['aliquotaIbsUf'] === 0.05 && $em2027['aliquotaIbsMunicipal'] === 0.05, 'em 2027 vale CBS 10,4 e IBS 0,05 + 0,05');
exigir((new ReformaTributaria('2026-12-31'))->aliquotas('000001')['aliquotaCbs'] === 0.9, 'até 31/12/2026 segue a alíquota de teste');
exigir(array_sum($reforma->aliquotas('naoexiste')) === 0.0, 'classificação fora da tabela: tudo zero');
