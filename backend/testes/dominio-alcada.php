<?php

// A alçada comercial (backend/dominio/Vendas/Alcada), com as faixas da C031 da Fixar, contra o
// VEN001::verificaAlcadaNovo (VEN001.php:11531).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Vendas\Alcada;

$config = array(
    'usarAlcada' => 'S',
    'obrigatorioGerarParcelaOrcamento' => 'S',
    'alcadaVenda_valorInicial01' => '0.01', 'alcadaVenda_valorFinal01' => '5000.00',
    'alcadaVenda_qtdeParcelas01' => '4', 'alcadaVenda_prazoMedio01' => '120',
    'alcadaVenda_valorInicial02' => '0.00', 'alcadaVenda_valorFinal02' => '0.00',
    'alcadaVendaSupervisor_valorInicial01' => '0.01', 'alcadaVendaSupervisor_valorFinal01' => '15000.00',
    'alcadaVendaSupervisor_qtdeParcelas01' => '4', 'alcadaVendaSupervisor_prazoMedio01' => '120',
    'alcadaVendaSupervisor_descontoMinimoSupervisor' => '34.00', 'alcadaVendaSupervisor_descontoMaximoSupervisor' => '38.50',
    'alcadaVendaSupervisor_descontoMinimoSupervisorAVista' => '34.00', 'alcadaVendaSupervisor_descontoMaximoSupervisorAVista' => '38.50',
);
$doc = static fn (array $mais = array()): array => $mais + array(
    'tipo' => 'orcamento', 'valorTotal' => 1000.0, 'parcelas' => 2, 'prazoMedio' => 45.0, 'portador' => 'BOLETO',
    'desconto' => 10.0, 'freteRequer' => false, 'rateiaFrete' => false, 'freteCalculado' => 0.0, 'freteDigitado' => 0.0,
    'liberacao' => '0', 'liberadoDesconto' => 0.0, 'liberadoPrazoMedio' => 0.0, 'liberadoFrete' => 0.0,
);

// Dentro da faixa do vendedor.
$r = Alcada::avaliar($config, 'V', $doc());
exigir($r['status'] === '0' && $r['alcada'] === 'V' && !$r['fora'], 'dentro: ' . json_encode($r));
exigir(str_contains((string) $r['motivo'], 'Perfil usuário: V - Alçada requerida: V') && str_contains((string) $r['motivo'], 'DE R$ 0,01 ATÉ 5.000,00 - ATÉ 120 DIA(S) - MÁXIMO 4 PARCELA(S)'), 'o motivo leva as regras: ' . $r['motivo']);

// Mais parcelas que a faixa do vendedor: o supervisor também barra (4): pede diretor.
$r = Alcada::avaliar($config, 'V', $doc(array('parcelas' => 5)));
exigir($r['fora'] && $r['status'] === '4' && $r['alcada'] === 'D' && $r['motivos'] === array('A forma de pagamento tem mais de 4 parcela(s).'), 'parcelas: ' . json_encode($r));

// Total acima da faixa do vendedor e dentro da do supervisor: a faixa do vendedor não pesa (como o legado).
$r = Alcada::avaliar($config, 'V', $doc(array('valorTotal' => 8000.0, 'parcelas' => 6)));
exigir(!$r['fora'] && $r['alcada'] === 'V', 'fora de todas as faixas do vendedor nao pesa: ' . json_encode($r));

// Desconto entre o mínimo e o máximo: supervisor. O vendedor fica fora; o supervisor, dentro.
$r = Alcada::avaliar($config, 'V', $doc(array('desconto' => 35.0)));
exigir($r['fora'] && $r['alcada'] === 'S' && $r['motivos'] === array('O desconto de 35,00% passa de 34,00% (até 38,50%).'), 'desconto do supervisor: ' . json_encode($r));
$r = Alcada::avaliar($config, 'S', $doc(array('desconto' => 35.0)));
exigir(!$r['fora'] && $r['status'] === '0' && $r['alcada'] === 'S', 'o supervisor aprova o proprio: ' . json_encode($r));
$r = Alcada::avaliar($config, 'S', $doc(array('desconto' => 40.0)));
exigir($r['fora'] && $r['alcada'] === 'D', 'acima do maximo, diretor: ' . json_encode($r));

// Diretor: sempre dentro, sem motivo novo.
$r = Alcada::avaliar($config, 'D', $doc(array('desconto' => 90.0)));
exigir($r['status'] === '0' && $r['alcada'] === '' && $r['motivo'] === null, 'diretor: ' . json_encode($r));

// Orçamento sem parcela obrigatória: só o desconto pesa. usarAlcada N: não confere.
$semParcela = array('obrigatorioGerarParcelaOrcamento' => 'N') + $config;
exigir(!Alcada::avaliar($semParcela, 'V', $doc(array('parcelas' => 9)))['fora'], 'sem parcela obrigatoria a forma nao pesa no orcamento');
exigir(Alcada::avaliar($semParcela, 'V', $doc(array('parcelas' => 9, 'tipo' => 'pedido')))['fora'], 'no pedido a forma pesa sempre');
$r = Alcada::avaliar(array('usarAlcada' => 'N') + $config, 'V', $doc(array('desconto' => 90.0)));
exigir($r['status'] === null && !$r['fora'], 'usarAlcada N: fica como esta');

// Valor zero: diretor.
$r = Alcada::avaliar($config, 'V', $doc(array('valorTotal' => 0.0)));
exigir($r['fora'] && $r['alcada'] === 'D', 'total zero: ' . json_encode($r));

// Portador fora da lista da faixa.
$r = Alcada::avaliar(array('alcadaVenda_portador01' => 'boleto,pix', 'alcadaVendaSupervisor_portador01' => 'BOLETO') + $config, 'V', $doc(array('portador' => 'CHEQUE')));
exigir($r['fora'] && $r['motivos'] === array('O portador "CHEQUE" deve constar em "BOLETO".'), 'portador: ' . json_encode($r));

// Frete que pede alçada sobe para o supervisor.
$r = Alcada::avaliar($config, 'V', $doc(array('freteRequer' => true, 'freteCalculado' => 50.0, 'freteDigitado' => 20.0)));
exigir($r['fora'] && $r['alcada'] === 'S' && str_contains($r['motivos'][0], 'Calculado: R$ 50,00 - Digitado: R$ 20,00 (não rateado no custo)'), 'frete: ' . json_encode($r));

// Já aprovado: continua enquanto desconto e prazo médio não passam do aprovado.
$aprovado = array('liberacao' => '2', 'desconto' => 35.0, 'liberadoDesconto' => 35.0, 'liberadoPrazoMedio' => 45.0);
$r = Alcada::avaliar($config, 'V', $doc($aprovado));
exigir($r['status'] === null && !$r['fora'] && $r['alcada'] === null, 'aprovado continua: ' . json_encode($r));
$r = Alcada::avaliar($config, 'V', $doc(array('desconto' => 36.0) + $aprovado));
exigir($r['fora'] && $r['motivos'] === array('O desconto passou do aprovado. Aprovado: 35,00%, agora: 36,00%.'), 'desconto acima do aprovado: ' . json_encode($r));
$r = Alcada::avaliar($config, 'V', $doc(array('prazoMedio' => 60.0, 'desconto' => 10.0) + $aprovado));
exigir(!$r['fora'] && $r['status'] === '0', 'mudou o prazo mas ficou dentro da alcada do vendedor: volta a 0: ' . json_encode($r));

echo "ok\n";
