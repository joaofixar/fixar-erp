<?php

// Créditos Troca (fin/creditostroca): o saldo de crédito troca por cliente, gerado e utilizado
// pelos títulos de portador de crédito antecipado (fin001GridCreditoTrocaCentral), a janela do
// cliente com os lançamentos e o Recalcular (CALL D024_Gravar_Totalizacao). C029 35.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Ir;

[$status] = pedirJson('fin', 'creditostroca', '', 'pagina=1', permissoes: array(39));
exigir($status === 403, 'sem a C029 35 nao le');

$banco = new BancoFalso();
[$status, $lista] = pedirJson('fin', 'creditostroca', '', 'pagina=1', permissoes: array(35), banco: $banco);
$sql = $banco->ultima('LIMIT');
foreach (array("D024_Flag_Ativo = 'S'", "D024_Flag_Cliente = 'S'", "D027_Flag_Credito_Antecipado IN ('2', '4')", "D031_Flag_Credito_Antecipado IN ('2', '4')", "T002_Flag_Cancelada", 'T015_T015_Id_Agrupado') as $trecho) {
    exigir($status === 200 && str_contains($sql, $trecho), 'a lista dos clientes com crédito troca (' . $trecho . '): ' . $sql);
}
exigir(array_column($lista['colunas'] ?? array(), 'rotulo') === array('Código', 'Razão social', 'Nome fantasia', 'CPF/CNPJ', 'Crédito gerado', 'Utilizado', 'Saldo em aberto'), 'as colunas: ' . json_encode(array_column($lista['colunas'] ?? array(), 'rotulo')));
exigir(array_column($lista['filtros'] ?? array(), 'rotulo') === array('Código', 'Razão social', 'Nome fantasia', 'CPF/CNPJ'), 'os filtros: ' . json_encode($lista['filtros'] ?? null));

$cliente = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM D024', array(array('D024_Id' => '8', 'D024_Nome_Empresa' => 'ACME LTDA', 'D024_Nome_Fantasia' => 'ACME', 'Documento' => '12345678000199', 'Credito_Gerado' => '300', 'Credito_Utilizado' => '120.5', 'D024_Valor_Credito_Troca' => '150')))
    ->quando('UNION ALL', array(
        array('Origem' => 'R', 'Id' => '41', 'Duplicata' => '1200A', 'Parcela' => '1/1', 'Emissao' => '2026-11-02', 'Vencimento' => '2026-11-30', 'Baixa' => '2026-11-30', 'Total' => '300', 'Saldo' => '0', 'Portador' => 'CRED TROCA', 'Flag_Credito' => '2', 'Observacao' => 'devolução'),
        array('Origem' => 'P', 'Id' => '9', 'Duplicata' => 'P9', 'Parcela' => '1/1', 'Emissao' => '2026-12-01', 'Vencimento' => '2026-12-01', 'Baixa' => '', 'Total' => '120.5', 'Saldo' => '120.5', 'Portador' => 'ABAT TROCA', 'Flag_Credito' => '4', 'Observacao' => ''),
    ));
$banco = $cliente();
[$status, $janela] = pedirJson('fin', 'creditostroca', 'consulta/cliente', 'id=8', permissoes: array(35), banco: $banco);
exigir($status === 200 && $janela['nome'] === 'ACME LTDA' && $janela['gerado'] === '300,00' && $janela['utilizado'] === '120,50' && $janela['saldo'] === '179,50', 'a janela do cliente: ' . json_encode($janela));
exigir(count($janela['lancamentos']) === 2 && $janela['lancamentos'][0]['movimento'] === 'Gerado' && $janela['lancamentos'][1]['movimento'] === 'Utilizado' && $janela['lancamentos'][1]['origem'] === 'Pagar', 'os lançamentos: ' . json_encode($janela['lancamentos']));
$lancamentos = $banco->ultima('UNION ALL');
exigir(str_contains($lancamentos, 'T002_D024_Id = 8') && str_contains($lancamentos, 'T015_D024_Id = 8') && str_contains($lancamentos, 'UNION ALL'), 'os lançamentos do cliente nas duas pontas: ' . $lancamentos);
exigir(array_column($janela['comandos'], 'nome') === array('recalcularCreditoTroca', 'abaterCreditoTroca'), 'os comandos: ' . json_encode($janela['comandos']));
$banco = $cliente();
[, $invalida] = pedirJson('fin', 'creditostroca', 'consulta/cliente', 'id=8%20or%201', permissoes: array(35), banco: $banco);
exigir(isset($invalida['erro']) && $banco->consultas === array(), 'a chave inválida não chega ao SQL');

$banco = $cliente();
[, $recalculou] = pedirJson('fin', 'creditostroca', 'comando/recalcularCreditoTroca', post: array('chave' => '8'), envio: true, permissoes: array(35), banco: $banco);
exigir(($recalculou['ok'] ?? false) === true && in_array("CALL D024_Gravar_Totalizacao('8')", $banco->passos, true), 'recalcula o cliente: ' . json_encode($recalculou) . implode("\n", $banco->passos));
$banco = new BancoFalso();
[, $recusa] = pedirJson('fin', 'creditostroca', 'comando/recalcularCreditoTroca', post: array('chave' => '99'), envio: true, permissoes: array(35), banco: $banco);
exigir(($recusa['ok'] ?? null) !== true && $banco->passos === array(), 'cliente fora da lista não recalcula');

$banco = $cliente();
pedirJson('fin', 'creditostroca', 'consulta/cliente', 'id=8', permissoes: array(35), banco: $banco, hardness: array('C031' => array('separarClientePorEmpresa' => 'S')));
exigir(str_contains($banco->ultima('FROM D024'), "IFNULL(D024_C004_Id,0) = '3'"), 'cliente por empresa: ' . $banco->ultima('FROM D024'));

$menu = require dirname(__DIR__) . '/menu/entradas.php';
$ctr = array_values(array_filter($menu, static fn (array $e): bool => ($e['codigo'] ?? '') === 'CTR'));
exigir(count($ctr) === 1 && ($ctr[0]['tela'] ?? '') === 'fin/creditostroca' && !isset($ctr[0]['legado']) && $ctr[0]['c029'] === 35, 'o menu abre a tela nova');
foreach (array('CTR', 'fin001CreditoTroca') as $codigo) {
    $ir = Ir::resolver($menu, $codigo, static fn () => null);
    exigir(($ir['dados']['tela'] ?? '') === 'fin/creditostroca', 'Ir para ' . $codigo . ': ' . json_encode($ir));
}

// Abater (fin001 abaterSaldoCreditoTrocaEmTitulo): o saldo de crédito baixa um título a receber
// em aberto do cliente pela baixa nativa (Baixa::lancar), com um título auxiliar de portador 4.
$abater = static function (array $titulo = array(), float $credito = 150.0, array $portadores = array(array('D027_Id' => '30', 'D027_D007_Id' => '5')), array $cliente = array(array('D024_Id' => '8', 'D024_Nome_Empresa' => 'ACME LTDA'))): BancoFalso {
    $titulo += array('T002_Id' => '41', 'T002_D024_Id' => '8', 'T002_C004_Id' => '3', 'T002_Data_Recebimento' => '0000-00-00', 'T002_Flag_Cancelada' => 'N', 'T002_T002_Id_Agrupado' => '0', 'T002_Valor_Saldo' => '100', 'T002_T035_Id' => '0', 'Boleto' => '0', 'T002_Numero_Duplicata' => '1200A');
    $leituras = 0;
    $abatido = 0.0;
    $banco = new BancoFalso();
    return $banco
        ->quando('FROM D027', $portadores)
        ->quando('FOR UPDATE', static function (string $sql) use ($titulo, $cliente): array {
            if (str_contains($sql, 'FROM D024')) {
                return $cliente;
            }
            // A baixa nativa relê o título aberto; o auxiliar (id 1) nasce com o valor abatido.
            if (str_contains($sql, 'T002_T035_Id')) {
                return array($titulo);
            }
            $saldo = str_contains($sql, "T002_Id = '1'") ? '9999' : $titulo['T002_Valor_Saldo'];
            return array(array('T002_Id' => '1', 'T002_C004_Id' => '3', 'T002_D024_Id' => '8', 'T002_D014_Id' => '0', 'T002_D027_Id' => '30', 'T002_Nome_Cliente' => 'ACME', 'T002_Numero_Agencia' => '0', 'T002_Numero_Conta' => '', 'T002_Numero_Cheque' => '0', 'T002_Numero_Duplicata' => 'X', 'T002_Valor_Saldo' => $saldo));
        })
        ->quando('SELECT D024_Valor_Credito_Troca', static function () use (&$leituras, $credito, $banco, $titulo): array {
            $leituras++;
            $valor = min($credito, (float) $titulo['T002_Valor_Saldo']);
            $baixou = count(array_filter($banco->passos, static fn (string $p): bool => str_starts_with($p, 'CALL T002_Baixar_Titulo'))) > 0;
            return array(array('D024_Valor_Credito_Troca' => (string) ($baixou ? $credito - $valor : $credito)));
        })
        ->quando('AS Saldo_Final', static fn (): array => array(
            array('T002_Id' => '41', 'Saldo_Final' => (string) ((float) $titulo['T002_Valor_Saldo'] - min($credito, (float) $titulo['T002_Valor_Saldo']))),
            array('T002_Id' => '1', 'Saldo_Final' => '0'),
        ));
};
$pedir = static fn (BancoFalso $banco, array $post = array('confirmado' => 'S')): array => pedirJson('fin', 'creditostroca', 'comando/abaterCreditoTroca', post: $post + array('chave' => '8', 'titulo' => '41'), envio: true, permissoes: array(35), banco: $banco)[1];

$banco = $abater();
$r = $pedir($banco, array());
exigir(str_contains((string) ($r['confirmar'] ?? ''), '100,00') && !in_array('COMMIT', $banco->passos, true) && !str_contains(implode("\n", $banco->passos), 'INSERT'), 'pergunta antes, com o valor, sem gravar: ' . json_encode($r) . implode("\n", $banco->passos));

$banco = $abater();
$r = $pedir($banco);
$passos = implode("\n", $banco->passos);
exigir(($r['ok'] ?? false) === true && str_contains($r['mensagem'] ?? '', '100,00') && str_contains($r['mensagem'] ?? '', '50,00'), 'abate o saldo do título inteiro e diz o crédito que resta: ' . json_encode($r));
exigir(str_contains($passos, 'INSERT INTO T002') && str_contains($passos, "'100.00'") && str_contains($passos, 'ABCT-'), 'o título auxiliar de portador 4 no valor abatido: ' . $passos);
exigir(str_contains($passos, "'ABATIMENTO DE CRÉDITO TROCA NO TÍTULO 41')"), 'a observação 2 do auxiliar cabe nos 40 da coluna: ' . $passos);
exigir(substr_count($passos, 'CALL T002_Baixar_Titulo') === 2 && substr_count($passos, 'INSERT INTO T019') === 2 && str_contains($passos, "T002_D007_Id = '5'"), 'a baixa nativa no título e no auxiliar, na conta do portador: ' . $passos);
exigir(str_contains($passos, "T019_Flag_Deb_Crd) VALUES ('41', '5', '30'") && !str_contains($passos, 'UPDATE T002 SET T002_D027_Id'), 'o crédito no portador de abatimento, sem trocar o portador do título: ' . $passos);
exigir(substr_count($passos, "CALL D024_Gravar_Totalizacao('8')") >= 2 && end($banco->passos) === 'COMMIT', 'totaliza o cliente e confirma: ' . $passos);

$banco = $abater(array(), 30.0);
$r = $pedir($banco);
exigir(($r['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "'30.00'") && str_contains($r['mensagem'] ?? '', '0,00'), 'abate parcial: não passa do saldo de crédito: ' . json_encode($r));

$banco = $abater(array('T002_Valor_Saldo' => '20'));
$r = $pedir($banco);
exigir(($r['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "'20.00'") && str_contains($r['mensagem'] ?? '', '130,00'), 'não passa do saldo do título: ' . json_encode($r));

$recusas = array(
    'cliente inativo ou de outra empresa' => array($abater(array(), 150.0, array(array('D027_Id' => '30', 'D027_D007_Id' => '5')), array()), 'cliente'),
    'título de outro cliente' => array($abater(array('T002_D024_Id' => '9')), 'outro cliente'),
    'título de outra empresa' => array($abater(array('T002_C004_Id' => '4')), 'outra empresa'),
    'título agrupado' => array($abater(array('T002_T002_Id_Agrupado' => '77')), 'agrupado'),
    'título cancelado' => array($abater(array('T002_Flag_Cancelada' => 'S')), 'cancelado'),
    'título recebido' => array($abater(array('T002_Data_Recebimento' => '2026-12-01')), 'recebido'),
    'título com remessa' => array($abater(array('T002_T035_Id' => '12')), 'remessa'),
    'título com boleto' => array($abater(array('Boleto' => '88')), 'boleto'),
    'título sem saldo' => array($abater(array('T002_Valor_Saldo' => '0')), 'saldo'),
    'crédito sem saldo' => array($abater(array(), 0.0), 'crédito'),
    'nenhum portador de abatimento' => array($abater(array(), 150.0, array()), 'portador'),
    'dois portadores de abatimento' => array($abater(array(), 150.0, array(array('D027_Id' => '30', 'D027_D007_Id' => '5'), array('D027_Id' => '31', 'D027_D007_Id' => '6'))), 'portador'),
);
foreach ($recusas as $caso => [$banco, $motivo]) {
    $r = $pedir($banco);
    $gravou = array_filter($banco->passos, static fn (string $p): bool => str_starts_with($p, 'INSERT') || str_starts_with($p, 'UPDATE') || $p === 'COMMIT');
    exigir(($r['ok'] ?? null) !== true && str_contains(mb_strtolower((string) ($r['geral'] ?? '')), $motivo) && $gravou === array(), 'recusa ' . $caso . ': ' . json_encode($r) . ' ' . implode("\n", $banco->passos));
}
$banco = $abater();
$r = pedirJson('fin', 'creditostroca', 'comando/abaterCreditoTroca', post: array('chave' => '8', 'titulo' => '41', 'confirmado' => 'S'), envio: true, permissoes: array(35), banco: $banco, hardness: array('C031' => array('baixaTitulos' => 'S')))[1];
exigir(($r['ok'] ?? null) !== true && $banco->passos === array(), 'com a baixa personalizada não abate (ADR 0039)');
$r = pedirJson('fin', 'creditostroca', 'comando/abaterCreditoTroca', post: array('chave' => '8', 'titulo' => '41', 'confirmado' => 'S'), envio: true, permissoes: array(39), banco: $abater())[1];
exigir(($r['ok'] ?? null) !== true, 'sem a C029 35 não abate');

// A janela traz os títulos em aberto do cliente para escolher.
$banco = $cliente()->quando('T002_T035_Id', array(array('T002_Id' => '41', 'T002_Numero_Duplicata' => '1200A', 'T002_Numero_Documento' => '1200', 'T002_Data_Emissao' => '2026-11-02', 'T002_Data_Vencimento' => '2027-01-10', 'D027_Portador' => 'CARTEIRA', 'Tipo' => 'Título', 'T002_Valor_Total' => '100', 'T002_Valor_Recebido' => '0', 'T002_Valor_Saldo' => '100'), array('T002_Id' => '42', 'T002_Numero_Duplicata' => '1300A', 'T002_Data_Vencimento' => '2027-02-10', 'Tipo' => 'Boleto', 'T002_Valor_Saldo' => '50')));
[, $janela] = pedirJson('fin', 'creditostroca', 'consulta/cliente', 'id=8', permissoes: array(35), banco: $banco);
$sql = $banco->ultima('T002_T035_Id');
exigir(count($janela['titulos'] ?? array()) === 2 && $janela['titulos'][0]['saldo'] === '100,00' && $janela['titulos'][0]['tipo'] === 'Título', 'os títulos em aberto: ' . json_encode($janela['titulos'] ?? null));
exigir(str_contains($sql, 'T117_T002_Id') && str_contains($sql, "T002_D024_Id = '8'") && str_contains($sql, "T002_C004_Id = '3'") && str_contains($sql, 'IFNULL(T002_T035_Id, 0) <= 0'), 'os títulos do cliente na empresa, sem remessa: ' . $sql);
$abaterNaJanela = array_values(array_filter($janela['comandos'], static fn (array $c): bool => $c['nome'] === 'abaterCreditoTroca'));
exigir(count($abaterNaJanela) === 1 && array_column($abaterNaJanela[0]['campos'][0]['opcoes'] ?? array(), 'valor') === array('41'), 'o Abater escolhe o título, menos o de boleto: ' . json_encode($abaterNaJanela));

echo "ok\n";
