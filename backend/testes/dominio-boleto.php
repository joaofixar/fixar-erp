<?php

// Código de barras, linha digitável e nosso número do boleto (backend/dominio/Financeiro/Cobranca)
// contra as funções do legado (hardness/boleto/include/funcoes_001/033/341.php) e exemplos à mão.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$legado = dirname(__DIR__, 2) . '/src/hardness3/hardness/boleto/include/';
// Cada arquivo do legado declara as mesmas funções auxiliares (fbarcode...): carrega cada um no
// próprio namespace (hardness\b001, \b033, \b341).
foreach (array('001', '033', '341') as $numero) {
    $fonte = (string) file_get_contents($legado . 'funcoes_' . $numero . '.php');
    $fonte = preg_replace('/^<\?php\s*namespace hardness;/', 'namespace hardness\\b' . $numero . ';', $fonte, 1);
    $fonte = preg_replace('/\?>\s*$/', '', (string) $fonte);
    eval((string) $fonte);
}

use Fx\Dominio\Financeiro\Cobranca\Bancos;
use Fx\Dominio\Financeiro\Cobranca\CodigoDeBarras;
use Fx\Dominio\Financeiro\Cobranca\Conta;
use Fx\Dominio\Financeiro\Cobranca\Digitos;

// Fator de vencimento: base antiga, virada de 2025 e depois.
exigir(CodigoDeBarras::fator('2000-07-03') === '1000', 'fator 03/07/2000 = 1000');
exigir(CodigoDeBarras::fator('2025-02-21') === '9999', 'fator 21/02/2025 = 9999');
exigir(CodigoDeBarras::fator('2025-02-22') === '1000', 'fator 22/02/2025 = 1000 (virada)');
exigir(CodigoDeBarras::fator('2026-12-16') === '1662', 'fator 16/12/2026');
foreach (array('2024-05-10', '2025-02-22', '2026-01-31', '2027-03-15', '2030-12-31') as $data) {
    [$a, $m, $d] = explode('-', $data);
    exigir(CodigoDeBarras::fator($data) === str_pad((string) \hardness\b033\b033_fator_vencimento("$d/$m/$a"), 4, '0', STR_PAD_LEFT), "fator igual ao legado em $data");
    exigir(CodigoDeBarras::fator($data) === str_pad((string) \hardness\b001\b001_fator_vencimento("$d/$m/$a"), 4, '0', STR_PAD_LEFT), "fator igual ao b001 em $data");
}

// Módulos contra o legado.
foreach (array('0019373700000001000500940144816060680935031', '12345', '9876543210', '34191090080000000000000000000000000000000000', '000000000') as $n) {
    exigir(Digitos::modulo10($n) === (int) \hardness\b341\b341_modulo_10($n), "módulo 10 de $n");
    exigir(Digitos::resto11($n) === (int) \hardness\b033\b033_modulo_11($n, 9, 1), "resto 11 de $n");
}

// Exemplo conhecido de linha digitável (FEBRABAN): barras e linha do mesmo boleto.
$barras = '00193373700000001000500940144816060680935031';
exigir(CodigoDeBarras::linhaDigitavel($barras) === '00190.50095 40144.816069 06809.350314 3 37370000000100', 'linha digitável do exemplo');
exigir(CodigoDeBarras::linhaDigitavel($barras) === \hardness\b001\b001_monta_linha_digitavel($barras), 'linha igual ao legado');

$conta = static fn (array $l): Conta => Conta::daLinha($l + array(
    'D007_Id' => 1, 'D007_Numero_Agencia' => '1234', 'D007_Digito_Verificador_Agencia' => '5',
    'D007_Numero_Conta' => '12345', 'D007_Digito_Verificador_Conta' => '6', 'D007_Codigo_Cedente' => '1234567',
));

// Banco do Brasil, convênio de 7 (carteira 17): igual ao gerar_001.php.
$bb = Bancos::do('001');
$contaBb = $conta(array('D062_Numero_Banco' => '001', 'D007_Numero_Convenio' => '2345678', 'D007_Tipo_Carteira_Banco_Brasil' => '17'));
exigir($bb->problemaNaConta($contaBb) === null, 'conta BB válida');
$livre = $bb->campoLivre($contaBb, '42');
exigir($livre === '000000' . '2345678' . '0000000042' . '17', 'campo livre BB convênio 7');
exigir($bb->nossoNumero($contaBb, '42') === '23456780000000042', 'nosso número BB convênio 7 sem DV');
exigir($bb->sequenciaDoNossoNumero($contaBb, '23456780000000042') === '0000000042', 'volta do nosso número BB');
$fator = \hardness\b001\b001_fator_vencimento('10/01/2027');
$valor = \hardness\b001\b001_formata_numero('1234.56', 10, 0, 'valor');
$dvLegado = \hardness\b001\b001_modulo_11('0019' . $fator . $valor . $livre);
$barrasLegado = '0019' . $dvLegado . $fator . $valor . $livre;
$barras = CodigoDeBarras::barras('001', '2027-01-10', 1234.56, $livre);
exigir($barras === $barrasLegado, 'barras BB igual ao legado: ' . $barras . ' x ' . $barrasLegado);
exigir(CodigoDeBarras::linhaDigitavel($barras) === \hardness\b001\b001_monta_linha_digitavel($barrasLegado), 'linha BB igual ao legado');

// BB convênio 8 e 6 (DV com X).
$contaBb8 = $conta(array('D062_Numero_Banco' => '001', 'D007_Numero_Convenio' => '12345678', 'D007_Tipo_Carteira_Banco_Brasil' => '18'));
exigir($bb->nossoNumero($contaBb8, '7') === '12345678000000007-' . \hardness\b001\b001_modulo_11('12345678000000007'), 'NN BB convênio 8 com DV do legado');
$contaBb6 = $conta(array('D062_Numero_Banco' => '001', 'D007_Numero_Convenio' => '123456', 'D007_Tipo_Carteira_Banco_Brasil' => '18'));
exigir($bb->campoLivre($contaBb6, '99') === '12345600099' . '1234' . '00012345' . '18', 'campo livre BB convênio 6');
exigir($bb->nossoNumero($contaBb6, '99') === '12345600099-' . \hardness\b001\b001_modulo_11('12345600099'), 'NN BB convênio 6');
foreach (array('0001', '1234', '00012345', '99999999', '12345678000000007') as $n) {
    exigir(\Fx\Dominio\Financeiro\Cobranca\Bancos\BancoDoBrasil::dv($n) === (string) \hardness\b001\b001_modulo_11($n), "DV BB de $n");
}

// Santander: igual ao gerar_033.php.
$san = Bancos::do('033');
$contaSan = $conta(array('D062_Numero_Banco' => '033', 'D007_Tipo_Carteira_Banco_Brasil' => '101'));
exigir($san->problemaNaConta($contaSan) === null, 'conta Santander válida');
foreach (array('1', '123', '1234567', '0000042', '7654321') as $seq) {
    $nn7 = str_pad(ltrim($seq, '0'), 7, '0', STR_PAD_LEFT);
    exigir($san->nossoNumero($contaSan, $seq) === '00000' . $nn7 . \hardness\b033\b033_digitoVerificador_nossonumero($nn7), "NN Santander $seq");
}
$livre = $san->campoLivre($contaSan, '123');
$nnLeg = '00000' . '0000123' . \hardness\b033\b033_digitoVerificador_nossonumero('0000123');
exigir($livre === '9' . '1234567' . $nnLeg . '0' . '101', 'campo livre Santander');
$barraLeg = '0339' . \hardness\b033\b033_fator_vencimento('10/01/2027') . \hardness\b033\b033_formata_numero('1234,56', 10, 0, 'valor') . $livre;
$barraLeg = substr($barraLeg, 0, 4) . \hardness\b033\b033_digitoVerificador_barra($barraLeg) . substr($barraLeg, 4);
exigir(CodigoDeBarras::barras('033', '2027-01-10', 1234.56, $livre) === $barraLeg, 'barras Santander igual ao legado');
exigir($san->sequenciaDoNossoNumero($contaSan, $nnLeg) === '0000123', 'volta do NN Santander');

// Itaú: carteira 109, contra o cálculo do gerar_341.php.
$itau = Bancos::do('341');
$contaItau = $conta(array('D062_Numero_Banco' => '341', 'D007_Tipo_Carteira_Banco_Brasil' => '109', 'D007_Numero_Agencia' => '0057', 'D007_Numero_Conta' => '12345'));
exigir($itau->problemaNaConta($contaItau) === null, 'conta Itaú válida');
$nn = '12345678';
$livreLeg = '109' . $nn . \hardness\b341\b341_modulo_10('0057' . '12345' . '109' . $nn) . '0057' . '12345' . \hardness\b341\b341_modulo_10('0057' . '12345') . '000';
exigir($itau->campoLivre($contaItau, $nn) === $livreLeg, 'campo livre Itaú');
exigir($itau->nossoNumero($contaItau, '345') === '00000345', 'NN Itaú gravado com 8 dígitos');
exigir($itau->nossoNumeroImpresso($contaItau, $nn) === '109/12345678-' . \hardness\b341\b341_modulo_10('0057' . '12345' . '109' . $nn), 'NN Itaú impresso');
exigir($itau->sequenciaDoNossoNumero($contaItau, '109/12345678-3') === '12345678', 'volta do NN Itaú');
$barras = CodigoDeBarras::barras('341', '2027-01-10', 50.0, $livreLeg);
$semDv = '3419' . \hardness\b341\b341_fator_vencimento('10/01/2027') . '0000005000' . $livreLeg;
exigir($barras === substr($semDv, 0, 4) . \hardness\b341\b341_digitoVerificador_barra($semDv) . substr($semDv, 4), 'barras Itaú igual ao legado');

// Conta sem dado obrigatório.
exigir($bb->problemaNaConta($conta(array('D062_Numero_Banco' => '001', 'D007_Numero_Convenio' => '123', 'D007_Tipo_Carteira_Banco_Brasil' => '17'))) !== null, 'convênio BB curto recusado');
exigir(Bancos::do('237') === null, 'Bradesco fora');

echo "ok\n";
