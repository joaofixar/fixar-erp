<?php

// Totalizar (form_func-ajax.php:159), ratear o frete da NFS (EST004FreteNFS.php:136) e gerar parcelas
// (pagamentoNota, EST004.php:232). Os números são de uma nota de exemplo: total 100,00, IPI 10,00.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Notaparcelas\Regras;
use Fx\Prog\Est\Notasrecebidas\Frete;
use Fx\Prog\Est\Notasrecebidas\Nota;

$nota = static fn (array $campos): BancoFalso => (new BancoFalso())
    ->quando('fx_nota', array(array_merge(array(
        'T013_Id' => '900', 'T013_Valor_Total' => '100.00', 'T013_Valor_Total_IPI' => '10', 'T013_Data_Emissao' => '2026-01-10',
        'T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Cancelada' => 'N', 'T013_Flag_Estoque_Finalizado' => 'N', 'T013_Flag_Financeiro_Finalizado' => 'N',
    ), $campos)))
    ->quando('T014_T225_Id', array(array('T014_Id' => '81', 'T014_T225_Id' => '0'), array('T014_Id' => '82', 'T014_T225_Id' => '70')));

$comando = static fn (string $nome, array $post, ?BancoFalso $banco = null, array $permissoes = array(21, 189)): array
    => pedirJson('est', 'notasrecebidas', 'comando/' . $nome, post: $post + array('chave' => '900'), envio: true, permissoes: $permissoes, banco: $banco ?? $nota(array()));

[$status] = $comando('totalizar', array(), permissoes: array());
exigir($status === 403, 'sem a C029 21: ' . $status);

[, $resposta, $banco] = $comando('totalizar', array());
exigir(($resposta['ok'] ?? false) === true, 'totaliza: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
foreach (array("CALL T013_Gravar_Totalizacao('900')", "CALL T014_Gravar_Totalizacao('81')", "CALL T014_Gravar_Totalizacao_Custo('82')", "CALL T225_Gravar_Totalizacao('70')", 'COMMIT') as $trecho) {
    exigir(str_contains($passos, $trecho), 'sem ' . $trecho . ': ' . $passos);
}
exigir(!str_contains($passos, 'apc_'), 'sem o lote em cache: ' . $passos);

[, $resposta, $banco] = $comando('totalizar', array(), $nota(array('T013_Flag_Travar_Nota' => 'S')));
exigir(($resposta['geral'] ?? '') === Nota::FINALIZADA && $banco->passos === array(), 'finalizada nao totaliza: ' . json_encode($resposta));

[, $resposta, $banco] = $comando('totalizar', array(), (new BancoFalso())->quando('SELECT T014_Id', static fn (): bool => false)->quando('fx_nota', array(array('T013_Id' => '900', 'T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Cancelada' => 'N')))->quando('T013', array(array('T013_Id' => '900'))));
exigir(($resposta['geral'] ?? '') === Nota::LEITURA && $banco->passos === array(), 'itens ilegiveis nao totalizam so o cabecalho: ' . json_encode($resposta));

$rateio = Frete::distribuir(array(
    array('T014_Id' => '1', 'T014_Quantidade' => '1', 'T014_Valor_Custo_Unitario' => '10'),
    array('T014_Id' => '2', 'T014_Quantidade' => '1', 'T014_Valor_Custo_Unitario' => '30'),
), 1000, '1');
exigir($rateio === array(1 => 250, 2 => 750), 'preco 10 e 30 de 10,00: ' . json_encode($rateio));
$sobra = Frete::distribuir(array(
    array('T014_Id' => '1', 'T014_Quantidade' => '1', 'T014_Valor_Custo_Unitario' => '1'),
    array('T014_Id' => '2', 'T014_Quantidade' => '1', 'T014_Valor_Custo_Unitario' => '2'),
), 100, '1');
exigir($sobra === array(1 => 33, 2 => 67), 'o centavo vai para a maior fracao: ' . json_encode($sobra));

$notas = array(
    array('T013_Id' => '10', 'T013_Tipo' => '10', 'T013_Numero_Nota_Fiscal' => '100', 'T013_Valor_Total' => '10.00', 'T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Financeiro_Finalizado' => 'N', 'T013_Flag_Estoque_Finalizado' => 'N', 'T013_Flag_Cancelada' => 'N'),
    array('T013_Id' => '20', 'T013_Tipo' => '1', 'T013_Numero_Nota_Fiscal' => '200', 'T013_Valor_Total' => '40.00', 'T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Financeiro_Finalizado' => 'N', 'T013_Flag_Estoque_Finalizado' => 'N', 'T013_Flag_Cancelada' => 'N'),
);
$itens = array(
    array('T014_Id' => '1', 'T014_T013_Id' => '20', 'T014_Quantidade' => '1', 'T014_Valor_Custo_Unitario' => '10'),
    array('T014_Id' => '2', 'T014_T013_Id' => '20', 'T014_Quantidade' => '1', 'T014_Valor_Custo_Unitario' => '30'),
);
$frete = (new BancoFalso())
    ->quando('fx_frete_notas', $notas)
    ->quando('T014_Valor_Custo_Unitario', $itens);
[, $resposta] = $comando('ratear', array('chave' => '10', 'destino' => '20', 'forma' => '1', 'valor' => '10,00'), $frete, array(21));
exigir(($resposta['geral'] ?? '') === Frete::SEM_PERMISSAO, 'sem a 189: ' . json_encode($resposta));
[, $resposta, $banco] = $comando('ratear', array('chave' => '10', 'destino' => '20', 'forma' => '1', 'valor' => '10,00'), $frete);
exigir(($resposta['ok'] ?? false) === true && ($resposta['numeroNota'] ?? '') === '200', 'rateia: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, "'2.50'") && str_contains($passos, "'7.50'") && str_contains($passos, 'T013_Flag_Frete') && str_contains($passos, 'COMMIT'), 'grava o frete dos itens: ' . $passos);
$t162 = array_values(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T162')));
exigir($t162 !== array() && array_search('COMMIT', $banco->passos, true) < array_search($t162[0], $banco->passos, true), 'a T162 vem depois do commit');

[, $resposta, $banco] = $comando('parcelas', array('numero' => '2', 'intervalo' => '30', 'portador' => '4'));
exigir(($resposta['ok'] ?? false) === true, 'parcelas: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, 'DELETE FROM T154') && str_contains($passos, "'55.00'") && str_contains($passos, "'45.00'"), 'IPI na primeira: ' . $passos);
exigir(str_contains($passos, "DATE_ADD('2026-01-10', INTERVAL 30 DAY)") && str_contains($passos, 'INTERVAL 60 DAY'), 'vencimento pelo intervalo: ' . $passos);
$t162 = array_values(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'INSERT INTO T162')));
exigir($t162 !== array() && array_search('COMMIT', $banco->passos, true) < array_search($t162[0], $banco->passos, true), 'a T162 da T154 vem depois do commit');
exigir(count($t162) === 2 && !str_contains(implode('', $t162), "'T154', '900'") && str_contains($t162[0], "'T154', 0, 1, "), 'uma T162 por parcela, com o id dela: ' . json_encode($t162));

$semIpi = $nota(array('T013_Valor_Total_IPI' => '0'));
[, $resposta, $banco] = $comando('parcelas', array('numero' => '3', 'intervalo' => '30', 'portador' => '4'), $semIpi);
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, "'33.34'") && substr_count($passos, "'33.33'") === 2, 'sobra de centavos na primeira: ' . $passos);

$parcela = (new BancoFalso(array(array('T154_Id' => '5', 'T154_T013_Id' => '900'))))
    ->quando('T013_C004_Id = 3', array(array('T154_Id' => '5')))
    ->quando('AS posteriores', array(array('T154_Numero_Parcela' => '1', 'T013_Valor_Total' => '100', 'anteriores' => '0', 'posteriores' => '1')))
    ->quando('fx_nota', array(array('T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Cancelada' => 'N')));
[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'filha/parcelas/900/form', 'acaoId=5', array('T154_Prazos_Dias' => '15'), true, array(21, 189), $parcela);
exigir(($resposta['ok'] ?? false) === true, 'edita o prazo: ' . json_encode($resposta));
exigir(str_contains(implode("\n", $banco->passos), 'DATE_ADD(T013_Data_Emissao, INTERVAL T154_Prazos_Dias DAY)'), 'o vencimento segue o prazo: ' . implode("\n", $banco->passos));
[, $resposta] = pedirJson('est', 'notasrecebidas', 'filha/parcelas/900/form', 'acaoId=5', array('T154_Valor_Parcela' => '150,00'), true, array(21, 189), $parcela);
exigir(str_contains($resposta['erros']['T154_Valor_Parcela'] ?? '', 'parcelas negativas'), 'valor que estoura: ' . json_encode($resposta));

echo "ok\n";
