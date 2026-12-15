<?php

// As partes puras da NF-e do framework (ADR 0044): a conta segura do [FORMULA: ...], a troca de
// [CAMPO], a letra e o vencimento dos títulos, e a classificação da nota.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Financeiro\TitulosDaNota;
use Fx\Dominio\Fiscal\GeracaoDaNota;
use Fx\Dominio\Fiscal\ObservacaoDaNota;

exigir(ObservacaoDaNota::conta('2 + 3 * 4') === 14.0, 'precedência');
exigir(ObservacaoDaNota::conta('(2 + 3) * 4') === 20.0, 'parênteses');
exigir(ObservacaoDaNota::conta('10 / 4 - -1') === 3.5, 'divisão e sinal');
exigir(ObservacaoDaNota::conta('1 / 0') === null, 'divisão por zero não quebra');
exigir(ObservacaoDaNota::conta('system(1)') === null, 'só números e operadores');

$linha = array('T008_Valor_ICMS' => '12.5', 'T008_Valor_ICMS_ST' => '3', 'T008_Codigo_Produto' => 'X1');
exigir(ObservacaoDaNota::trocar('ICMS [VALOR_ICMS] ST [VALOR_ICMS_ST] de [CODIGO_PRODUTO]', $linha) === 'ICMS 12,50 ST 3 de X1', 'troca campos, chave longa primeiro: ' . ObservacaoDaNota::trocar('ICMS [VALOR_ICMS] ST [VALOR_ICMS_ST] de [CODIGO_PRODUTO]', $linha));
exigir(ObservacaoDaNota::trocar('Total [FORMULA: VALOR_ICMS * 2]', $linha) === 'Total 25,00', 'fórmula: ' . ObservacaoDaNota::trocar('Total [FORMULA: VALOR_ICMS * 2]', $linha));
exigir(ObservacaoDaNota::trocar('sem modelo', $linha) === 'sem modelo', 'texto sem colchete fica igual');

exigir(TitulosDaNota::letra(1) === 'A' && TitulosDaNota::letra(26) === 'Z' && TitulosDaNota::letra(27) === 'AA', 'letras das parcelas');
exigir(TitulosDaNota::vencimento('2026-12-15', 30, null, false) === array('data' => '2027-01-14', 'prazo' => 30), 'vencimento pelo prazo');
exigir(TitulosDaNota::vencimento('2026-12-15', 4, null, true) === array('data' => '2026-12-21', 'prazo' => 6), 'sábado pula para segunda');
exigir(TitulosDaNota::vencimento('2026-12-15', 4, null, false)['data'] === '2026-12-19', 'sem pular, fica no sábado');
exigir(TitulosDaNota::vencimento('2026-12-15', 30, '2027-02-01', true) === array('data' => '2027-02-01', 'prazo' => 30), 'vencimento por data fica');

$venda = array('D006_Flag_Entrada_Saida' => 'S', 'D006_Flag_Gera_Contas' => 'R', 'D006_Flag_Venda_Compra_Outros' => 'V', 'D024_Nome_Empresa' => 'ACME');
exigir(GeracaoDaNota::classificacao($venda) === 1, 'venda que gera contas a receber');
exigir(GeracaoDaNota::classificacao(array('D006_Flag_Devolucao' => 'S') + $venda) !== 1, 'devolução não é venda');

exigir(GeracaoDaNota::beneficioFiscal(array('D006_Codigo_Beneficio_Fiscal' => 'S', 'D024_Codigo_Beneficio_Fiscal' => 'PR830001', 'D006_Valor_Codigo_Beneficio_Fiscal' => 'PR810000')) === 'PR830001', 'cBenef do cliente quando a operação manda');
exigir(GeracaoDaNota::beneficioFiscal(array('D006_Codigo_Beneficio_Fiscal' => 'S', 'D024_Codigo_Beneficio_Fiscal' => '', 'D006_Valor_Codigo_Beneficio_Fiscal' => 'PR810000')) === 'PR810000', 'sem código no cliente vale o da operação');
exigir(GeracaoDaNota::beneficioFiscal(array('D006_Codigo_Beneficio_Fiscal' => '', 'D024_Codigo_Beneficio_Fiscal' => 'PR830001', 'D006_Valor_Codigo_Beneficio_Fiscal' => '')) === '', 'a flag não é o código');

echo "ok\n";
