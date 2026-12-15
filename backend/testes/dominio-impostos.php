<?php

// O cálculo de impostos do item (backend/dominio/Fiscal) em casos montados à mão a partir do
// retornaAliquotas e do retornaICMS do legado (VEN001.php:10380, CAD002.php:4039).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Fiscal\Aliquotas;
use Fx\Dominio\Fiscal\Frete;
use Fx\Dominio\Fiscal\Icms;
use Fx\Dominio\Fiscal\ImpostosDosItens;
use Fx\Dominio\Fiscal\RegrasDaNcm;

function perto(float $a, float $b): bool
{
    return abs($a - $b) < 0.0001;
}

// Regras da NCM por UF.
$regras = "MVA SP 40\nMVA XX 35,5\nICM RJ=20 ICMIE XX 4\nMVACRT1 SP 50\nIPI MG 0";
exigir(RegrasDaNcm::valor($regras, array('MVA', 'MVAA'), 'SP') === 40.0, 'MVA da UF do cliente');
exigir(RegrasDaNcm::valor($regras, array('MVA', 'MVAA'), 'PR') === 35.5, 'sem a UF, vale a XX, com vírgula decimal');
exigir(RegrasDaNcm::valor($regras, array('ICM', 'ICMS'), 'RJ') === 20.0, 'separador = entre UF e valor');
exigir(RegrasDaNcm::valor($regras, array('ICM', 'ICMS'), 'SP') === null, 'ICM não confunde com ICMIE');
exigir(RegrasDaNcm::valor($regras, array('ICMIE', 'ICMSIE'), 'SP') === 4.0, 'ICMIE XX');
exigir(RegrasDaNcm::valor($regras, array('MVACRT1', 'MVAA'), 'SP') === 50.0, 'MVA pelo regime tributário');
exigir(RegrasDaNcm::valor($regras, array('IPI'), 'MG') === null, 'valor zero não troca');
exigir(RegrasDaNcm::valor('mva sp 10', array('MVA'), 'SP') === 10.0, 'prefixo e UF sem diferença de caixa');
exigir(RegrasDaNcm::valor('', array('MVA'), 'SP') === null, 'sem regras');

// ICMS próprio.
$base = array(
    'C004_Flag_Isento_ICMS' => '0', 'C004_D018_Id' => '25', 'D024_D018_Id' => '25',
    'D024_Inscricao_Estadual' => '123', 'D024_Flag_Pessoa_Fisica_Juridica' => 'J',
    'D053_Aliquota_ICMS_1' => '18', 'D053_Aliquota_ICMS_2' => '12', 'D053_Percentual_Reducao_ICMS_1' => '10',
    'D053_Percentual_Reducao_ICMS_2' => '20', 'D053_Aliquota_ICMS_Importado' => '4', 'D053_Aliquota_ICMS_Importado_2' => '4.5',
    'D006_Flag_Venda_Compra_Outros' => 'V', 'D006_Flag_Isento_ICMS' => 'N', 'D006_D059_Id' => '1',
);
$r = Icms::calcular($base, '0', '1', false);
exigir(perto($r['aliquota'], 12) && perto($r['reducao'], 10), 'contribuinte: alíquota 2 com a redução 1 (cruzadas como no legado)');
$r = Icms::calcular(array('D024_Inscricao_Estadual' => 'ISENTO') + $base, '0', '1', false);
exigir(perto($r['aliquota'], 18) && perto($r['reducao'], 20), 'sem inscrição: alíquota 1 com a redução 2');
$r = Icms::calcular(array('D024_D018_Id' => '19') + $base, '1', '1', false);
exigir(perto($r['aliquota'], 4.5) && perto($r['reducao'], 0), 'importado para outra UF, contribuinte: importado 2');
$r = Icms::calcular(array('D024_D018_Id' => '19') + $base, '0', '1', false);
exigir(perto($r['aliquota'], 12), 'origem 0 do item não vira importado');
$r = Icms::calcular(array('D009_Aliquota_ICMS_Venda' => '7', 'D009_Percentual_Reducao_ICMS_Venda' => '5', 'D006_Percentual_Reducao_ICMS' => '30') + $base, '0', '1', false);
exigir(perto($r['aliquota'], 7) && perto($r['reducao'], 30), 'alíquota do produto; a redução da CFOP manda');
$r = Icms::calcular(array('D006_Flag_Isento_ICMS' => 'S') + $base, '0', '1', false);
$o = Icms::calcular(array('D006_Flag_Isento_ICMS' => 'S') + $base, '0', '1', true);
exigir($r['aliquota'] === 0.0 && perto($o['aliquota'], 12), 'CFOP isenta zera, o oculto mostra a alíquota');
$r = Icms::calcular(array('D006_Flag_Isento_ICMS' => 'D', 'D006_D059_Id' => '6') + $base, '0', '1', false);
exigir($r['aliquota'] === 0.0, 'isento D com CST 41 é isento');
$r = Icms::calcular(array('D024_Flag_Isento_ICMS_Venda' => 'S') + $base, '0', '1', false);
exigir($r['aliquota'] === 0.0, 'cliente isento na venda');
$r = Icms::calcular($base, '0', '3', false);
exigir($r['aliquota'] === 0.0 && $r['reducao'] === 0.0, 'ACP 3 zera');
$o = Icms::calcular(array('D006_D059_Id' => '8', 'D006_Percentual_Reducao_ICMS' => '30') + $base, '0', '1', true);
exigir(perto($o['reducao'], 0), 'CST 51 não reduz no oculto');

// O item inteiro.
$cab = $base + array(
    'acp' => '1', 'D018_UF' => 'SP', 'D024_Flag_Contribuinte' => '1', 'D024_Codigo_Regime_Tributario' => '3',
    'D053_ST_ICMS_Inter_Estadual' => '12', 'D053_ST_ICMS_Interno' => '18', 'D053_Percentual_FCP' => '2', 'D053_Flag_Ajusta_MVA' => 'S',
    'C004_Percentual_PIS' => '1.65', 'C004_Percentual_COFINS' => '7.6', 'C004_Percentual_IRPJ' => '1.2', 'C004_Percentual_CSLL' => '1.08',
    'C004_IPV_Padrao_Sem_Lucro' => '1.5', 'T134_ICMS' => '4',
);
$cfop = array(
    'D006_Flag_Venda_Compra_Outros' => 'V', 'D006_Flag_Isento_ICMS' => 'N', 'D006_D059_Id' => '2', 'D059_Id' => '2', 'D059_Codigo_ST' => '10',
    'D006_Flag_Substituicao_Tributaria' => 'S', 'D006_Flag_Calcula_FCP' => 'N', 'D006_Flag_Isento_PIS' => 'N', 'D006_Situacao_Tributaria_PIS' => '01',
    'D006_Flag_Isento_COFINS' => 'N', 'D006_Situacao_Tributaria_COFINS' => '01', 'D088_Codigo_ST' => '50', 'D006_UF_ICMS_Substituicao_Devido' => 'VD',
    'D006_Modalidade_ICMS' => '3', 'D006_Modalidade_ICMS_Substituicao' => '4', 'D006_Percentual_Reducao_PIS' => '10',
);
$produto = array(
    'D005_Id' => '9', 'D005_Classificacao_Fiscal' => '84818099', 'D149_Flag_ST' => 'S', 'D149_Valor_VA' => '40', 'D149_Regras_MVA' => '',
    'Aliquota_IPI' => '5', 'Percentual_Reducao_IPI' => '0', 'D149_Aliquota_PIS' => '2.1', 'D088_Id' => '0',
);
$ibpt = array('D165_Percentual_Trib_Federal_Nacional' => '13.45', 'D165_Percentual_Trib_Federal_Importado' => '20', 'D165_Percentual_Trib_Estadual' => '18', 'D165_Percentual_Trib_Municipal' => '0');
$r = Aliquotas::calcular($cab, $cfop, $produto, '0', $ibpt);
exigir(perto((float) $r['Aliquota_ICMS'], 12) && $r['Flag_Situacao_Tributaria'] === '010', 'ICMS e CST com a origem');
// MVA ajustado: (1,40 × (1 − 0,12) / (1 − 0,18)) − 1 = 50,2439%.
exigir($r['Flag_ST'] === 'S' && perto(round((float) $r['ST_VA'], 4), 50.2439), 'ST com o MVA ajustado: ' . $r['ST_VA']);
exigir(perto((float) $r['Aliquota_PIS'], 2.1) && perto((float) $r['Aliquota_COFINS'], 7.6), 'PIS da NCM, COFINS da empresa');
exigir(perto((float) $r['Percentual_Reducao_PIS'], 10) && $r['UF_ICMS_Substituicao_Devido'] === 'SP', 'redução do PIS e UF devida VD = UF do cliente');
exigir(perto((float) $r['Percentual_FCP'], 0) && perto((float) $r['Aliquota_ICMS_Credito'], 4), 'FCP só com a CFOP que calcula; crédito da T134');
exigir(perto((float) $r['Percentual_Trib_Federal'], 13.45) && perto((float) $r['Percentual_Trib_Estadual'], 18), 'IBPT nacional');
exigir(perto((float) $r['Aliquota_IPI'], 5) && $r['Situacao_Tributaria_IPI'] === '50', 'IPI e CST do IPI');

$r = Aliquotas::calcular(array('acp' => '2') + $cab, $cfop, $produto, '0', $ibpt);
exigir($r['Flag_ST'] === 'N' && perto((float) $r['ST_VA'], 0), 'ACP 2 não tem ST');
$r = Aliquotas::calcular($cab, array('D006_Flag_Ajustar_MVA' => 'N') + $cfop, $produto, '0', $ibpt);
exigir(perto((float) $r['ST_VA'], 40), 'sem ajuste de MVA');
$r = Aliquotas::calcular($cab, array('D006_Reducao_MVA' => '50', 'D006_Flag_Ajustar_MVA' => 'N') + $cfop, $produto, '0', $ibpt);
exigir(perto((float) $r['ST_VA'], 20), 'redução do MVA');
$r = Aliquotas::calcular($cab, array('D006_Flag_Calcula_FCP' => 'S', 'D006_Somar_FCP_ICMS_Interno' => 'S') + $cfop, $produto, '0', $ibpt);
exigir(perto((float) $r['Percentual_FCP'], 2) && perto((float) $r['ST_ICMS_Interno'], 20), 'FCP somado ao interno');
$r = Aliquotas::calcular($cab, $cfop, array('D149_Regras_MVA' => "MVA SP 30\nICM SP 7\nIPI XX 10") + $produto, '0', $ibpt);
exigir(perto((float) $r['Aliquota_ICMS'], 7) && perto((float) $r['Aliquota_IPI'], 10), 'regras da NCM trocam ICMS e IPI');
exigir(perto(round((float) $r['ST_VA'], 4), round((1.3 * 0.88 / 0.82 - 1) * 100, 4)), 'regra de MVA entra no ajuste');
$r = Aliquotas::calcular($cab, array('D006_Reducao_Aliquota_IPI' => '20') + $cfop, $produto, '0', $ibpt);
exigir(perto((float) $r['Aliquota_IPI'], 4), 'redução da alíquota do IPI pela CFOP');
$r = Aliquotas::calcular(array('acp' => '3') + $cab, $cfop, $produto, '1', $ibpt);
exigir(perto((float) $r['Aliquota_ICMS'], 0) && $r['Flag_Isento_PIS'] === 'S' && $r['Flag_Situacao_Tributaria'] === '110' && perto((float) $r['Aliquota_IPI'], 0), 'ACP 3 zera e mantém a origem na CST');
$r = Aliquotas::calcular($cab, $cfop, $produto, '1', $ibpt);
exigir(perto((float) $r['Percentual_Trib_Federal'], 20), 'IBPT importado');
$r = Aliquotas::calcular(array('D053_ST_ICMS_Inter_Estadual' => '0', 'D024_D018_Id' => '19') + $cab, $cfop, $produto, '1', $ibpt);
exigir(perto((float) $r['ICMS_Inter_Estadual'], 4.5), 'sem interestadual na tabela, a de importado');
$r = Aliquotas::calcular($cab, array('D006_Situacao_Tributaria_CBS_IBS' => '200', 'D006_Classificacao_Tributaria_CBS_IBS' => '200001') + $cfop, array('D005_Classificacao_Tributaria_CBS_IBS' => '000001') + $produto, '0', $ibpt);
exigir($r['Classificacao_Tributaria_CBS_IBS'] === '200001' && perto((float) $r['Percentual_Reducao_CBS'], 100), 'CBS/IBS: a CFOP manda sobre a NCM');
$r = Aliquotas::calcular(array('entrega_UF' => 'RJ', 'entrega_ICMS_Interno' => '20') + $cab, array('D006_Flag_Endereco_Aliquota_Icms_Interno_Difal' => 'E', 'D006_Percentual_Partilha_ICMS_Destino' => '100') + $cfop, $produto, '0', $ibpt);
exigir(perto((float) $r['ST_ICMS_Interno'], 20), 'DIFAL com o interno da UF de entrega');

// Origem do item.
exigir(ImpostosDosItens::origem(array('origemCotacao' => '2'), array('D009_Origem_Mercadoria' => '1')) === '2', 'origem da cotação primeiro');
exigir(ImpostosDosItens::origem(array(), array('D009_Origem_Mercadoria' => '', 'D049_Origem_Mercadoria' => '0')) === '0', 'D009 vazio cai na D049, zero vale');
exigir(ImpostosDosItens::origem(array('origemGravada' => '5'), array()) === '5', 'sem cadastro, a gravada');

// Frete.
$frete = Frete::calcular(array('total' => 1000, 'peso' => 10, 'cubagem' => 0.5, 'D022_Taxa_Frete' => 3, 'D022_Valor_Frete_Peso' => 2,
    'D022_Valor_Frete_Minimo' => 25, 'D022_Valor_Frete_Cubagem' => 300, 'D022_Valor_Fracao_Pedagio' => 100, 'D022_Valor_Taxa_Pedagio' => 5,
    'D022_Taxa_ICMS_Dentro_Estado' => 12, 'D022_Taxa_GRIS' => 0.1));
// max(30, 20, 0,5×2×300=300, 25) = 300; pedágio 0,5×300/100×5 = 7,5; ICMS 36; GRIS 1.
exigir(perto($frete, 344.5), 'frete pela tabela da transportadora: ' . $frete);
exigir(Frete::calcular(array('total' => 1000)) === 0.0, 'sem transportadora, zero');

echo "ok\n";
