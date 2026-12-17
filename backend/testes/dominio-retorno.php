<?php

// Leitura dos retornos CNAB (backend/dominio/Financeiro/Cobranca/Retorno): arquivos montados campo
// a campo pelas posições dos manuais e conferidos também com as expressões do legado
// (layouts_remessa/{341,001}/retorno_*.php) onde o legado lê certo, e trechos de retornos reais
// dos três bancos (dados/retorno, nome do pagador trocado).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Financeiro\Cobranca\Retorno\ArquivoInvalido;
use Fx\Dominio\Financeiro\Cobranca\Retorno\ContaDoArquivo;
use Fx\Dominio\Financeiro\Cobranca\Retorno\Decisao;
use Fx\Dominio\Financeiro\Cobranca\Retorno\Leitor;
use Fx\Dominio\Financeiro\Cobranca\Retorno\Titulo;

/** Linha de $tam colunas com os campos nas posições (1 = primeira) dadas. @param array<int, string> $campos */
function linha(int $tam, array $campos, string $fundo = ' '): string
{
    $l = str_repeat($fundo, $tam);
    foreach ($campos as $de => $valor) {
        $l = substr_replace($l, $valor, $de - 1, strlen($valor));
    }
    return substr($l, 0, $tam);
}

function falha(string $conteudo): string
{
    try {
        Leitor::ler($conteudo);
        return '';
    } catch (ArquivoInvalido $e) {
        return $e->getMessage();
    }
}

// ---------- Itaú 400 ----------
$header = linha(400, array(1 => '02RETORNO01COBRANCA', 27 => '1234', 31 => '00', 33 => '56789', 38 => '3', 47 => 'FIXAR INDUSTRIAL', 77 => '341BANCO ITAU SA', 95 => '151226', 395 => '000001'));
$det = linha(400, array(
    1 => '102', 4 => '09597355000184', 18 => '1234', 24 => '56789', 29 => '3',
    38 => '0000000000000000000145001', 63 => '00012345', 83 => '109', 86 => '000123457', 108 => 'I',
    109 => '06', 111 => '141226', 117 => '0000123401', 147 => '101226', 153 => '0000000150000',
    166 => '341', 169 => '1234', 173 => '5', 174 => '01', 176 => '0000000000350', 215 => '0000000000000',
    228 => '0000000000000', 241 => '0000000000000', 254 => '0000000149900', 267 => '0000000000250',
    280 => '0000000000000', 296 => '151226', 378 => '        ', 395 => '000002',
));
$entrada = linha(400, array(1 => '1', 38 => '145002', 63 => '00012346', 109 => '02', 111 => '141226', 395 => '000003'));
$trailer = linha(400, array(1 => '9201341', 395 => '000004'));
$arquivo = Leitor::ler($header . "\r\n" . $det . "\r\n" . $entrada . "\r\n" . $trailer . "\r\n");
exigir($arquivo->banco === '341' && $arquivo->layout === '400', 'itaú: banco e layout');
exigir($arquivo->agencia === '1234' && $arquivo->conta === '56789' && $arquivo->contaDv === '3', 'itaú: conta do header');
exigir($arquivo->data === '2026-12-15', 'itaú: data do arquivo');
exigir(count($arquivo->titulos) === 2 && count($arquivo->liquidacoes()) === 1, 'itaú: 2 ocorrências, 1 liquidação');
$t = $arquivo->titulos[0];
exigir($t->nossoNumero === '00012345' && $t->nossoNumeroLimpo() === '12345', 'itaú: nosso número');
exigir($t->boleto() === '145001', 'itaú: id do boleto no uso da empresa');
exigir($t->ocorrencia === '06' && $t->liquidacao, 'itaú: 06 é liquidação');
exigir($t->dataOcorrencia === '2026-12-14' && $t->dataCredito === '2026-12-15' && $t->vencimento === '2026-12-10', 'itaú: datas');
exigir($t->valor === 1500.0 && $t->tarifa === 3.5 && $t->juros === 2.5, 'itaú: valor, tarifa, juros');
exigir($t->pago === 1502.5, 'itaú: pago = principal + tarifa (1499,00 + 3,50)');
exigir($t->carteira === '109' && $t->documento === '0000123401' && $t->linha === 2, 'itaú: carteira, documento, linha');
exigir($arquivo->titulos[1]->ocorrencia === '02' && !$arquivo->titulos[1]->liquidacao, 'itaú: 02 (entrada) não é liquidação');

// As mesmas posições pela expressão do legado (retorno_341.php).
preg_match('/(.{1})(.{2})(.{14})(.{4})(.{2})(.{5})(.{1})(.{8})(.{25})(.{8})(.{12})(.{3})(.{8})(.{1})(.{13})(.{1})(.{2})(.{6})(.{10})(.{8})(.{12})(.{6})(.{13})(.{3})(.{4})(.{1})(.{2})(.{13})(.{26})(.{13})(.{13})(.{13})(.{13})(.{13})(.{13})(.{1})(.{2})(.{6})(.{4})(.{6})(.{13})(.{30})(.{23})(.{8})(.{7})(.{2})(.{6})/', $det, $g);
exigir($g[10] === $t->nossoNumero && trim($g[9]) === $t->usoEmpresa && $g[17] === $t->ocorrencia, 'itaú: igual ao legado (nosso número, uso, ocorrência)');
exigir(((int) $g[33] + (int) $g[28]) / 100.0 === $t->pago && (int) $g[34] / 100.0 === $t->juros && (int) $g[23] / 100.0 === $t->valor, 'itaú: valores iguais ao legado');

// ---------- Santander 400 ----------
$header = linha(400, array(1 => '02RETORNO01COBRANCA', 27 => '3456', 31 => '13000123', 39 => '13000123', 77 => '033SANTANDER', 95 => '151226', 101 => '0000000000', 111 => '1234567', 395 => '000001'));
$det = linha(400, array(
    1 => '102', 4 => '09597355000184', 18 => '3456', 22 => '13000123', 38 => '145010', 63 => '00001236',
    108 => '5', 109 => '17', 111 => '141226', 117 => '0000555', 147 => '101226', 153 => '0000000020000',
    166 => '033', 169 => '03456', 174 => '01', 176 => '0000000000200', 254 => '0000000020150', 267 => '0000000000150',
    296 => '151226', 395 => '000002',
));
$semCredito = linha(400, array(1 => '1', 63 => '00001244', 109 => '17', 111 => '141226', 395 => '000003'));
$arquivo = Leitor::ler(implode("\n", array($header, $det, $semCredito, linha(400, array(1 => '9201033')))));
exigir($arquivo->banco === '033' && $arquivo->convenio === '1234567' && $arquivo->agencia === '3456' && $arquivo->conta === '13000123', 'santander: conta pelo código do beneficiário');
$t = $arquivo->titulos[0];
exigir($t->nossoNumeroLimpo() === '1236' && $t->boleto() === '145010', 'santander: nosso número e uso');
exigir($t->liquidacao && !$arquivo->titulos[1]->liquidacao, 'santander: 17 só liquida com data de crédito');
exigir($t->pago === 201.5 && $t->juros === 1.5 && $t->tarifa === 2.0 && $t->valor === 200.0, 'santander: valores');
exigir($t->carteira === '5' && $t->agenciaRecebedora === '03456', 'santander: carteira e agência recebedora');

// ---------- Banco do Brasil 400 (convênio 7, detalhe tipo 7) ----------
$header = linha(400, array(1 => '02RETORNO01COBRANCA', 27 => '1234', 31 => '5', 32 => '00045678', 40 => '9', 41 => '000000', 77 => '001BANCODOBRASIL', 95 => '151226', 150 => '2345678', 395 => '000001'));
$det = linha(400, array(
    1 => '702', 4 => '09597355000184', 18 => '1234', 22 => '5', 23 => '00045678', 31 => '9', 32 => '2345678',
    39 => '145020', 64 => '23456780000000042', 107 => '17', 109 => '06', 111 => '141226', 117 => '0000000042',
    147 => '101226', 153 => '0000000010000', 166 => '001', 169 => '1234', 173 => '5', 174 => '01', 176 => '151226',
    182 => '0000180', 215 => '0000000000012', 254 => '0000000010012', 267 => '0000000000000', 395 => '000002',
));
$arquivo = Leitor::ler(implode("\n", array($header, $det, linha(400, array(1 => '9201001')))));
$t = $arquivo->titulos[0];
exigir($arquivo->agencia === '1234' && $arquivo->conta === '45678' && $arquivo->contaDv === '9' && $arquivo->convenio === '2345678', 'bb400: conta e convênio');
exigir($t->nossoNumero === '23456780000000042' && $t->boleto() === '145020', 'bb400: nosso número de 17 e uso');
exigir($t->dataCredito === '2026-12-15' && $t->tarifa === 1.8 && $t->iof === 0.12 && $t->pago === 100.12, 'bb400: crédito, tarifa, IOF (215-227) e pago');
exigir($t->carteira === '17' && $t->liquidacao, 'bb400: carteira e liquidação');
$convenio6 = implode("\n", array($header, linha(400, array(1 => '102')), linha(400, array(1 => '9'))));
exigir(str_contains(falha($convenio6), '6 dígitos'), 'bb400: convênio de 6 recusado com aviso');

// ---------- Banco do Brasil 240 ----------
$header = linha(240, array(1 => '00100000', 18 => '2', 19 => '09597355000184', 33 => '002345678', 42 => '0014', 46 => '17', 53 => '01234', 58 => '5', 59 => '000000045678', 71 => '9', 73 => 'FIXAR INDUSTRIAL', 103 => 'BANCO DO BRASIL', 143 => '2', 144 => '15122026', 152 => '101500'));
$lote = linha(240, array(1 => '00100011T01', 192 => '15122026'));
$segT = linha(240, array(
    1 => '00100013', 9 => '00001', 14 => 'T', 16 => '06', 18 => '01234', 23 => '5', 24 => '000000045678', 36 => '9',
    38 => '23456780000000043   ', 58 => '7', 59 => '000000043      ', 74 => '10122026', 82 => '000000000025000',
    97 => '001', 100 => '01234', 105 => '5', 106 => '145030', 199 => '000000000000250', 214 => '0000000000',
));
$segU = linha(240, array(
    1 => '00100013', 9 => '00002', 14 => 'U', 16 => '06', 18 => '000000000000300', 33 => '000000000000000',
    48 => '000000000000000', 63 => '000000000000000', 78 => '000000000025300', 93 => '000000000025050',
    123 => '000000000000000', 138 => '14122026', 146 => '15122026',
));
$tLote = linha(240, array(1 => '00100015', 18 => '000004'));
$tArq = linha(240, array(1 => '00199999', 18 => '000001', 24 => '000006'));
$arquivo = Leitor::ler(implode("\r\n", array($header, $lote, $segT, $segU, $tLote, $tArq)));
exigir($arquivo->layout === '240' && $arquivo->agencia === '1234' && $arquivo->conta === '45678' && $arquivo->convenio === '2345678', 'bb240: conta e convênio');
exigir($arquivo->data === '2026-12-15', 'bb240: data do arquivo');
$t = $arquivo->titulos[0];
exigir(count($arquivo->titulos) === 1 && $t->nossoNumero === '23456780000000043' && $t->boleto() === '145030', 'bb240: T+U viram um título');
exigir($t->pago === 253.0 && $t->juros === 3.0 && $t->tarifa === 2.5 && $t->valor === 250.0, 'bb240: valores');
exigir($t->dataOcorrencia === '2026-12-14' && $t->dataCredito === '2026-12-15' && $t->vencimento === '2026-12-10', 'bb240: datas');
preg_match('/(.{3})(.{4})(.{1})(.{5})(.{1})(.{1})(.{2})(.{15})(.{15})(.{15})(.{15})(.{15})(.{15})(.{15})(.{15})(.{8})(.{8})(.{4})(.{8})(.{15})(.{30})(.{3})(.{20})(.{7})/', $segU, $u);
preg_match('/(.{3})(.{4})(.{1})(.{5})(.{1})(.{1})(.{2})(.{5})(.{1})(.{12})(.{1})(.{1})(.{20})(.{1})(.{15})(.{8})(.{15})(.{3})(.{5})(.{1})(.{25})(.{2})(.{1})(.{15})(.{40})(.{10})(.{15})(.{10})(.{17})/', $segT, $tt);
exigir(trim($tt[13]) === $t->nossoNumero && trim($tt[21]) === $t->usoEmpresa && (int) $tt[27] / 100.0 === $t->tarifa, 'bb240: segmento T igual ao legado');
// O legado lê o líquido (93-107) e desconta a tarifa no cálculo; o pago (78-92) é líquido + tarifa.
exigir((int) $u[13] / 100.0 + $t->tarifa === $t->pago && (int) $u[8] / 100.0 === $t->juros, 'bb240: segmento U coerente com o legado');


// ---------- Conta do arquivo ----------

$bb240 = $arquivo;
$conta = array('D062_Numero_Banco' => '1', 'D007_Numero_Agencia' => '1234', 'D007_Numero_Conta' => '0045678', 'D007_Digito_Verificador_Conta' => '9', 'D007_Numero_Convenio' => '2345678', 'D007_Codigo_Cedente' => '');
exigir(ContaDoArquivo::confere($bb240, $conta), 'conta: bb240 confere sem zeros e com o convênio');
exigir(!ContaDoArquivo::confere($bb240, array('D007_Numero_Convenio' => '999') + $conta), 'conta: bb240 com outro convênio não confere');
exigir(!ContaDoArquivo::confere($bb240, array('D062_Numero_Banco' => '341') + $conta), 'conta: outro banco não confere');
$santander = Leitor::ler(implode("\n", array(linha(400, array(1 => '02RETORNO01COBRANCA', 77 => '033', 111 => '0034567')), linha(400, array(1 => '9')))));
exigir(ContaDoArquivo::confere($santander, array('D062_Numero_Banco' => '033', 'D007_Numero_Convenio' => '', 'D007_Codigo_Cedente' => '34567')), 'conta: santander pelo código cedente');
exigir(!ContaDoArquivo::confere($santander, array('D062_Numero_Banco' => '033', 'D007_Numero_Convenio' => '', 'D007_Codigo_Cedente' => '')), 'conta: santander sem código não confere');
exigir(ContaDoArquivo::descricao($bb240) === 'agência 1234, conta 45678-9 e convênio 2345678', 'conta: descrição');

// ---------- Decisão ----------
function ocorrencia(string $codigo, bool $liquida, float $pago, float $juros = 0, float $desconto = 0, float $iof = 0, float $outros = 0): Titulo
{
    return new Titulo(1, '', $codigo, $liquida, '1', '', '', '', '2026-12-14', '2026-12-15', '2026-12-10', 100.0, $pago, 1.0, $juros, $desconto, 0.0, $iof, $outros);
}
$aberto = array('saldo' => 100.0, 'aberto' => true);
exigir(Decisao::para(ocorrencia('02', false, 0), $aberto, false)['acao'] === Decisao::IGNORAR, 'decisão: entrada é ignorada');
exigir(Decisao::para(ocorrencia('06', true, 100), null, false)['situacao'] === 'Título não encontrado', 'decisão: sem título fica pendente');
exigir(Decisao::para(ocorrencia('06', true, 100), array('saldo' => 0.0, 'aberto' => false), false)['acao'] === Decisao::PENDENTE, 'decisão: título baixado fica pendente');
$d = Decisao::para(ocorrencia('06', true, 100), $aberto, false);
exigir($d['acao'] === Decisao::BAIXAR && $d['juros'] === 0.0, 'decisão: pago = saldo baixa');
$d = Decisao::para(ocorrencia('06', true, 103.35, 3.0, 0, 0.1, 0.25), $aberto, false);
exigir($d['acao'] === Decisao::BAIXAR && $d['juros'] === 3.35, 'decisão: juros + IOF + outros explicam a diferença');
$d = Decisao::para(ocorrencia('06', true, 95, 0, 5), $aberto, false);
exigir($d['acao'] === Decisao::BAIXAR && $d['desconto'] === 5.0 && $d['juros'] === 0.0, 'decisão: desconto do banco');
exigir(Decisao::para(ocorrencia('06', true, 104), $aberto, false)['situacao'] === 'Pago a maior', 'decisão: excedente sem a conta mandar fica pendente');
$d = Decisao::para(ocorrencia('06', true, 104), $aberto, true);
exigir($d['acao'] === Decisao::BAIXAR && $d['juros'] === 4.0, 'decisão: excedente vira juros com D007 = S');
exigir(Decisao::para(ocorrencia('06', true, 60), $aberto, true)['situacao'] === 'Pago a menor', 'decisão: pago a menor fica pendente');
exigir(Decisao::para(ocorrencia('06', true, 0), $aberto, true)['acao'] === Decisao::PENDENTE, 'decisão: liquidação sem valor fica pendente');

// ---------- Arquivos reais (trechos de 15/12/2026, nome do pagador trocado) ----------
$real = static fn (string $nome) => Leitor::ler((string) file_get_contents(__DIR__ . '/dados/retorno/' . $nome));
$aberto = static fn (float $saldo): array => array('saldo' => $saldo, 'aberto' => true);

$s = $real('santander-400.txt');
exigir($s->banco === '033' && $s->agencia === '2190' && $s->convenio === '628057' && count($s->titulos) === 7 && count($s->liquidacoes()) === 5, 'real santander: cabeçalho e contagem');
[$exato, $juros, $semTarifa, $abatido, $liquidaAbatido, $entrada, $outraCarteira] = $s->titulos;
exigir($exato->nossoNumeroLimpo() === '56740' && $exato->pago === 3602.02 && $exato->tarifa === 0.44, 'real santander: liquidação exata');
exigir(Decisao::para($exato, $aberto(3602.02), false)['situacao'] === 'Baixado', 'real santander: baixa exata');
$d = Decisao::para($juros, $aberto(1462.79), false);
exigir($d['acao'] === Decisao::BAIXAR && abs($d['juros'] - 30.38) < 0.001, 'real santander: juros do banco');
exigir($semTarifa->tarifa === 0.0 && $semTarifa->pago === 827.11, 'real santander: liquidação sem tarifa');
exigir(!$abatido->liquidacao && $abatido->ocorrencia === '12', 'real santander: abatimento concedido não baixa');
$d = Decisao::para($liquidaAbatido, $aberto(975.73), false);
exigir($d['acao'] === Decisao::BAIXAR && abs($d['desconto'] - 268.36) < 0.001, 'real santander: liquidação com abatimento');
exigir(Decisao::para($liquidaAbatido, $aberto(707.37), false)['situacao'] === 'Baixado', 'real santander: abatimento já lançado no título');
exigir(!$entrada->liquidacao && $entrada->pago === 0.0, 'real santander: ocorrência 05 sem pagamento');
exigir($outraCarteira->liquidacao && $outraCarteira->nossoNumeroLimpo() === '63703', 'real santander: outra carteira da mesma conta');
exigir(ContaDoArquivo::confere($s, array('D062_Numero_Banco' => '33', 'D007_Codigo_Cedente' => '0628057')), 'real santander: conta pelo código do beneficiário');

$i = $real('itau-400.txt');
exigir($i->banco === '341' && $i->agencia === '7473' && $i->conta === '71142' && $i->contaDv === '7' && count($i->liquidacoes()) === 2, 'real itaú: cabeçalho');
[$exato, $juros, $tarifa] = $i->titulos;
exigir($exato->boleto() === '142568' && $exato->nossoNumeroLimpo() === '20727' && $exato->pago === 2091.17 && $exato->tarifa === 1.5, 'real itaú: liquidação exata pelo id do boleto');
$d = Decisao::para($juros, $aberto(1620.57), false);
exigir($d['acao'] === Decisao::BAIXAR && abs($d['juros'] - 0.90) < 0.001, 'real itaú: juros');
exigir(Decisao::para($tarifa, $aberto(1880.90), false)['acao'] === Decisao::IGNORAR, 'real itaú: ocorrência 29 (tarifa) não baixa');
exigir(ContaDoArquivo::confere($i, array('D062_Numero_Banco' => '341', 'D007_Numero_Agencia' => '7473', 'D007_Numero_Conta' => '71142', 'D007_Digito_Verificador_Conta' => '7')), 'real itaú: conta');

$b = $real('bb-400.txt');
exigir($b->banco === '001' && $b->agencia === '4500' && $b->conta === '23677' && $b->convenio === '3486926' && count($b->titulos) === 1, 'real bb: cabeçalho');
$t = $b->titulos[0];
exigir($t->nossoNumeroLimpo() === '34869260000035939' && $t->pago === 2782.65 && $t->tarifa === 1.64 && $t->documento === '97503B', 'real bb: liquidação');
exigir(Decisao::para($t, $aberto(2782.65), false)['situacao'] === 'Baixado', 'real bb: baixa exata');

// ---------- Recusas ----------
exigir(falha('') !== '', 'vazio recusado');
exigir(str_contains(falha(linha(400, array(1 => '01REMESSA'))) . falha(implode("\n", array(linha(400, array(1 => '01REMESSA01')), linha(400, array(1 => '9'))))), 'não é um retorno'), 'remessa 400 recusada');
exigir(str_contains(falha(implode("\n", array(linha(400, array(1 => '02RETORNO01', 77 => '237')), linha(400, array(1 => '9'))))), 'banco 237'), 'banco sem leitor recusado com o número');
exigir(str_contains(falha(implode("\n", array(linha(240, array(1 => '00100000', 143 => '1')), linha(240, array(1 => '00199999'))))), 'remessa'), 'remessa 240 recusada');

echo "ok\n";
