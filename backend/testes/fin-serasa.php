<?php

// Serasa - Relato (fin/serasa, o fin001ContentSerasaRelato do legado, C029 178): a remessa normal
// (FIN001::serasaRelatoNormal) e a conciliação (FIN001::serasaRelatoConciliacao) saem do módulo
// Fx\Dominio\Financeiro\SerasaRelato, iguais às do Hardness.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Financeiro\SerasaRelato;
use Fx\Framework\Rota\Ir;

[$status] = pedirJson('fin', 'serasa', 'consulta/comandos', permissoes: array(35));
exigir($status === 403, 'sem a C029 178 não abre');

[$status, $tela] = pedirJson('fin', 'serasa', 'consulta/comandos', permissoes: array(178));
exigir($status === 200 && array_column($tela['comandos'] ?? array(), 'nome') === array('remessaNormal', 'conciliacao'), 'a tela oferece a remessa normal e a conciliação: ' . json_encode($tela));
$campos = $tela['comandos'][0]['campos'] ?? array();
exigir(array_column($campos, 'id') === array('periodo', 'dataInicio', 'dataFim') && array_column($campos[0]['opcoes'] ?? array(), 'valor') === array('D', 'S', 'M', 'Q'), 'periodicidade, início e fim: ' . json_encode($campos));

// Títulos fixos e o arquivo que o FIN001::serasaRelatoNormal monta para eles.
$banco = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM C004', array(array('C004_Cnpj' => '12.345.678/0001-90')))
    ->quando('FROM D024', array(
        array('D024_Cnpj' => '11.222.333/0001-44', 'D024_Data_Cadastro' => '2026-11-03'),
        array('D024_Cnpj' => '123.456.789-00', 'D024_Data_Cadastro' => '2026-11-04'),
    ))
    ->quando('FROM T002', array(
        // Em aberto.
        array('D024_Cnpj' => '11.222.333/0001-44', 'T002_Numero_Duplicata' => '1520-1', 'T002_Data_Emissao' => '2026-11-02', 'T002_Valor_Duplicata' => '1234.50', 'T002_Data_Vencimento' => '2026-12-02', 'T002_Data_Recebimento' => '0000-00-00', 'T002_Data_Exclusao' => '0000-00-00'),
        // Pago no período.
        array('D024_Cnpj' => '55.666.777/0001-88', 'T002_Numero_Duplicata' => '1,521-12345', 'T002_Data_Emissao' => '2026-10-01', 'T002_Valor_Duplicata' => '80.00', 'T002_Data_Vencimento' => '2026-11-01', 'T002_Data_Recebimento' => '2026-11-05', 'T002_Data_Exclusao' => '0000-00-00'),
        // Pago depois do fim da remessa: a data do pagamento vai em branco.
        array('D024_Cnpj' => '55.666.777/0001-88', 'T002_Numero_Duplicata' => '1522', 'T002_Data_Emissao' => '2026-10-01', 'T002_Valor_Duplicata' => '10.00', 'T002_Data_Vencimento' => '2026-11-10', 'T002_Data_Recebimento' => '2026-12-05', 'T002_Data_Exclusao' => null),
        // Excluído: valor 9999999999999.
        array('D024_Cnpj' => '55.666.777/0001-88', 'T002_Numero_Duplicata' => '1523', 'T002_Data_Emissao' => '2026-10-01', 'T002_Valor_Duplicata' => '5.00', 'T002_Data_Vencimento' => '2026-11-10', 'T002_Data_Recebimento' => null, 'T002_Data_Exclusao' => '2026-11-20'),
        // Fora: o mesmo número de novo, CPF, valor zero.
        array('D024_Cnpj' => '11.222.333/0001-44', 'T002_Numero_Duplicata' => '1520-1', 'T002_Data_Emissao' => '2026-11-02', 'T002_Valor_Duplicata' => '7.00', 'T002_Data_Vencimento' => '2026-12-09', 'T002_Data_Recebimento' => null, 'T002_Data_Exclusao' => null),
        array('D024_Cnpj' => '123.456.789-00', 'T002_Numero_Duplicata' => '1530', 'T002_Data_Emissao' => '2026-11-02', 'T002_Valor_Duplicata' => '7.00', 'T002_Data_Vencimento' => '2026-12-09', 'T002_Data_Recebimento' => null, 'T002_Data_Exclusao' => null),
        array('D024_Cnpj' => '55.666.777/0001-88', 'T002_Numero_Duplicata' => '1531', 'T002_Data_Emissao' => '2026-11-02', 'T002_Valor_Duplicata' => '0.00', 'T002_Data_Vencimento' => '2026-12-09', 'T002_Data_Recebimento' => null, 'T002_Data_Exclusao' => null),
        // Sem cliente (LEFT JOIN): fora.
        array('D024_Cnpj' => null, 'T002_Numero_Duplicata' => '1532', 'T002_Data_Emissao' => null, 'T002_Valor_Duplicata' => '3.00', 'T002_Data_Vencimento' => null, 'T002_Data_Recebimento' => null, 'T002_Data_Exclusao' => null),
    ));
$s = static fn (int $n): string => str_repeat(' ', $n);
// As linhas de detalhe montadas campo a campo, como o legado.
$titulo = static fn (string $cnpj, string $numero, string $emissao, string $valor, string $vencimento, string $pagamento): string => '01' . $cnpj . '05' . str_pad($numero, 10) . str_pad($emissao, 8) . str_pad($valor, 13, '0', STR_PAD_LEFT) . str_pad($vencimento, 8) . str_pad($pagamento, 8) . $s(34) . $s(1) . $s(24) . $s(2) . $s(1) . $s(1) . $s(2);
$esperado = array(
    '00RELATO COMP NEGOCIOS' . '12345678000190' . '20261101' . '20261130' . 'M' . $s(15) . $s(3) . $s(29) . 'V.01' . $s(26),
    '01' . '11222333000144' . '01' . '20261103' . '2' . $s(38) . $s(34) . $s(1) . $s(30),
    $titulo('11222333000144', '1520-1', '20261102', '123450', '20261202', ''),
    // O legado corta em 10 antes de tirar a vírgula.
    $titulo('55666777000188', '1521-1234', '20261001', '8000', '20261101', '20261105'),
    $titulo('55666777000188', '1522', '20261001', '1000', '20261110', ''),
    $titulo('55666777000188', '1523', '20261001', '9999999999999', '20261110', ''),
    '99' . '00000000001' . $s(44) . '00000000004' . $s(11) . $s(11) . $s(10) . $s(30),
);
$arquivo = SerasaRelato::remessaNormal($banco(), '3', '2026-11-01', '2026-11-30', 'M');
exigir(is_string($arquivo), 'monta o arquivo: ' . json_encode($arquivo));
$linhas = explode("\r\n", (string) $arquivo);
foreach ($esperado as $i => $linha) {
    exigir(($linhas[$i] ?? null) === $linha, 'a linha ' . ($i + 1) . " é a do Hardness:\n[" . ($linhas[$i] ?? '') . "]\n[" . $linha . ']');
}
exigir(count($linhas) === count($esperado), 'só essas linhas: ' . count($linhas));

// O comando entrega o arquivo para baixar, com o nome do legado.
$entregas = sys_get_temp_dir() . '/fx-serasa-teste-' . getmypid();
@mkdir($entregas, 0777, true);
$falso = $banco();
[, $r] = pedirJson('fin', 'serasa', 'comando/remessaNormal', post: array('periodo' => 'M', 'dataInicio' => '01/11/2026', 'dataFim' => '30/11/2026'), envio: true, permissoes: array(178), banco: $falso, entregas: $entregas);
exigir(($r['ok'] ?? null) === true && ($r['arquivo']['nome'] ?? '') === '2026-11-01-2026-11-30-M.txt' && str_contains($r['arquivo']['rota'] ?? '', '/fx/fin/serasa/arquivo/'), 'entrega o arquivo: ' . json_encode($r));
$entregue = Fx\Framework\Servico\Entrega::tirar($entregas, basename(rtrim((string) ($r['arquivo']['rota'] ?? ''), '/')));
exigir(($entregue['conteudo'] ?? null) === $arquivo, 'o arquivo baixado é o montado: ' . json_encode(array_keys($entregue ?? array())));
exigir(str_contains($falso->ultima('FROM T002'), "T002_Data_Emissao >= '2026-11-01' AND T002_Data_Emissao <= '2026-11-30'") && str_contains($falso->ultima('FROM C004'), "C004_Id = '3'"), 'o período e a empresa da sessão');

foreach (array(array(array('periodo' => '', 'dataInicio' => '01/11/2026', 'dataFim' => '30/11/2026'), 'periodo'), array(array('periodo' => 'M', 'dataInicio' => '31/02/2026', 'dataFim' => '30/11/2026'), 'dataInicio'), array(array('periodo' => 'M', 'dataInicio' => '01/12/2026', 'dataFim' => '30/11/2026'), 'dataFim')) as [$post, $campo]) {
    [, $r] = pedirJson('fin', 'serasa', 'comando/remessaNormal', post: $post, envio: true, permissoes: array(178), banco: $banco());
    exigir(($r['ok'] ?? null) === false && isset($r['erros'][$campo]), 'recusa o campo ' . $campo . ': ' . json_encode($r));
}

// Período sem título: avisa, sem arquivo.
[, $r] = pedirJson('fin', 'serasa', 'comando/remessaNormal', post: array('periodo' => 'M', 'dataInicio' => '01/11/2026', 'dataFim' => '30/11/2026'), envio: true, permissoes: array(178), banco: (new BancoFalso())->quando('FROM C004', array(array('C004_Cnpj' => '12.345.678/0001-90'))));
exigir(($r['ok'] ?? null) === false && ($r['geral'] ?? '') === 'Sem lançamentos no período!' && !isset($r['arquivo']), 'sem título, avisa: ' . json_encode($r));

[, $r] = pedirJson('fin', 'serasa', 'comando/remessaNormal', post: array('periodo' => 'M', 'dataInicio' => '01/11/2026', 'dataFim' => '30/11/2026'), envio: true, permissoes: array(178), banco: (new BancoFalso())->quando('FROM T002', array(array('D024_Cnpj' => '11.222.333/0001-44'))));
exigir(($r['ok'] ?? null) === false && str_contains((string) ($r['geral'] ?? ''), 'CNPJ') && !isset($r['arquivo']), 'empresa sem CNPJ não gera arquivo: ' . json_encode($r));

$soFiltrados = (new BancoFalso())->quando('FROM C004', array(array('C004_Cnpj' => '12.345.678/0001-90')))->quando('FROM T002', array(array('D024_Cnpj' => '123.456.789-00', 'T002_Numero_Duplicata' => '1', 'T002_Valor_Duplicata' => '7.00')));
exigir(SerasaRelato::remessaNormal($soFiltrados, '3', '2026-11-01', '2026-11-30', 'M') === array('erro' => SerasaRelato::SEM_LANCAMENTOS), 'nada a informar também avisa');

// Conciliação: o arquivo que o Serasa devolve, com os títulos da remessa e uma data de pagamento qualquer.
$cabecalho = $esperado[0];
$trailler = $esperado[count($esperado) - 1];
$conciliacao = implode("\r\n", array(
    $cabecalho,
    $titulo('55666777000188', '1521-1234', '20261001', '8000', '20261101', '20991231'),
    $titulo('55666777000188', '1522', '20261001', '1000', '20261110', '20991231'),
    $titulo('11222333000144', '1520-1', '20261102', '123450', '20261202', '20991231'),
    $titulo('11222333000144', '9999', '20261102', '100', '20261202', '20991231'),
    $trailler,
)) . "\r\n";
// O recebimento de cada título na base: pago no período, pago depois do fim da remessa, em aberto; o 9999 não existe.
$recebimentos = array('1521-1234|55.666.777/0001-88' => '2026-11-05', '1522|55.666.777/0001-88' => '2026-12-05', '1520-1|11.222.333/0001-44' => '0000-00-00');
$conciliada = static fn (): BancoFalso => (new BancoFalso())->quando('FROM T002', static function (string $sql) use ($recebimentos): array {
    preg_match("/T002_Numero_Duplicata = '([^']*)' AND D024_Cnpj = '([^']*)'/", $sql, $m);
    $data = $recebimentos[($m[1] ?? '') . '|' . ($m[2] ?? '')] ?? null;
    return $data === null ? array() : array(array('T002_Data_Recebimento' => $data));
});
// A resposta do FIN001::serasaRelatoConciliacao: cabeçalho e trailler iguais, a data de pagamento da base e,
// pelo substr(…, 65, -1) do legado, o último caractere de cada título a menos.
$respondido = static fn (string $linha): string => substr($linha, 0, -1);
$respostaEsperada = $cabecalho . "\r\n"
    . $respondido($titulo('55666777000188', '1521-1234', '20261001', '8000', '20261101', '20261105')) . "\r\n"
    . $respondido($titulo('55666777000188', '1522', '20261001', '1000', '20261110', '')) . "\r\n"
    . $respondido($titulo('11222333000144', '1520-1', '20261102', '123450', '20261202', '')) . "\r\n"
    . $respondido($titulo('11222333000144', '9999', '20261102', '100', '20261202', '')) . "\r\n"
    . $trailler;
$falso = $conciliada();
$resposta = SerasaRelato::conciliacao($falso, $conciliacao);
exigir($resposta === $respostaEsperada, "a resposta é a do Hardness:\n" . json_encode($resposta) . "\n" . json_encode($respostaEsperada));
exigir(str_contains($falso->ultima('FROM T002'), "T002_Numero_Duplicata = '9999' AND D024_Cnpj = '11.222.333/0001-44'"), 'procura o título pelo número e pelo CNPJ formatado');
// Sem a quebra de linha no fim, a última linha (o trailler) também vai sem CRLF.
exigir(SerasaRelato::conciliacao($conciliada(), substr($conciliacao, 0, -2)) === $respostaEsperada, 'sem quebra no fim, a mesma resposta');

$enviado = static function (string $conteudo) use ($entregas): array {
    file_put_contents($entregas . '/relato.txt', $conteudo);
    return array('arquivo' => array('nome' => 'relato.txt', 'origem' => $entregas . '/relato.txt'));
};
[, $r] = pedirJson('fin', 'serasa', 'comando/conciliacao', envio: true, permissoes: array(178), banco: $conciliada(), arquivos: $enviado($conciliacao), entregas: $entregas);
exigir(($r['ok'] ?? null) === true && ($r['arquivo']['nome'] ?? '') === 'CONCILIADO-relato.txt', 'entrega a resposta: ' . json_encode($r));
$entregue = Fx\Framework\Servico\Entrega::tirar($entregas, basename(rtrim((string) ($r['arquivo']['rota'] ?? ''), '/')));
exigir(($entregue['conteudo'] ?? null) === $respostaEsperada, 'o arquivo baixado é a resposta');

[, $r] = pedirJson('fin', 'serasa', 'comando/conciliacao', envio: true, permissoes: array(178), banco: $conciliada());
exigir(($r['ok'] ?? null) === false && isset($r['erros']['arquivo']) && !isset($r['arquivo']), 'sem arquivo, pede o arquivo: ' . json_encode($r));
[, $r] = pedirJson('fin', 'serasa', 'comando/conciliacao', envio: true, permissoes: array(178), banco: $conciliada(), arquivos: $enviado("\r\n"));
exigir(($r['ok'] ?? null) === false && isset($r['erros']['arquivo']) && !isset($r['arquivo']), 'arquivo vazio, avisa: ' . json_encode($r));
$semData = $conciliada();
[, $r] = pedirJson('fin', 'serasa', 'comando/conciliacao', envio: true, permissoes: array(178), banco: $semData, arquivos: $enviado("qualquer coisa\r\n" . $trailler . "\r\n"), entregas: $entregas);
exigir(($r['ok'] ?? null) === false && str_contains((string) ($r['geral'] ?? ''), 'cabeçalho') && !isset($r['arquivo']) && $semData->consultas === array(), 'arquivo que não é do Relato, avisa sem ler a base: ' . json_encode($r));
[$status] = pedirJson('fin', 'serasa', 'comando/conciliacao', envio: true, permissoes: array(35), banco: $conciliada(), arquivos: $enviado($conciliacao));
exigir($status === 403, 'sem a C029 178 não concilia');

$menu = require dirname(__DIR__) . '/menu/entradas.php';
$ser = array_values(array_filter($menu, static fn (array $e): bool => ($e['codigo'] ?? '') === 'SER'));
exigir(count($ser) === 1 && ($ser[0]['tela'] ?? '') === 'fin/serasa' && !isset($ser[0]['legado']) && $ser[0]['c029'] === 178, 'o menu abre a tela nova');
foreach (array('SER', 'fin001Serasa') as $codigo) {
    exigir((Ir::resolver($menu, $codigo, static fn () => null)['dados']['tela'] ?? '') === 'fin/serasa', 'Ir para ' . $codigo);
}

echo "ok\n";
