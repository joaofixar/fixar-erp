<?php

// Carta de correção, observações, obrigações, CIAP, locação e o WMS sem rede (EST004.php:9093 e 10629).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Contexto;
use Fx\Prog\Est\Notasrecebidas\Fiscal;

$pasta = sys_get_temp_dir() . '/fx-nfe-fiscal-' . getmypid();
$dados = $pasta . '/dados';
@mkdir($dados . '/entregas', 0777, true);
$bancoDaNota = static fn (): BancoFalso => new BancoFalso(array(array('T013_Id' => '900')));
$xmlCarta = '<?xml version="1.0"?><procEvento><chNFe>42261122233300018155001000004521123456789012</chNFe><xCorrecao>Descricao corrigida</xCorrecao><nProt>135</nProt></procEvento>';

[$status] = pedirJson('est', 'notasrecebidas', 'filha/cartas/900', permissoes: array(), banco: $bancoDaNota());
exigir($status === 403, 'sem a C029 21: ' . $status);

$origem = $pasta . '/carta.xml';
file_put_contents($origem, $xmlCarta);
[, $anexou, $banco] = pedirJson('est', 'notasrecebidas', 'filha/cartas/900/comando/anexar', post: array(), envio: true, permissoes: array(21), banco: $bancoDaNota(), arquivos: array('arquivo' => array('nome' => 'carta.xml', 'origem' => $origem)), dados: $dados);
$passos = implode("\n", $banco->passos);
exigir(($anexou['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T323') && str_contains($passos, 'INSERT INTO T162'), 'anexa a carta: ' . json_encode($anexou) . ' ' . $passos);

[$status, $recusa, $banco] = pedirJson('est', 'notasrecebidas', 'filha/cartas/901/comando/anexar', post: array(), envio: true, permissoes: array(21), banco: (new BancoFalso())->quando('T013_C004_Id = 3', array()), arquivos: array('arquivo' => array('nome' => 'carta.xml', 'origem' => $origem)), dados: $dados);
exigir($status === 404 && !str_contains(implode("\n", $banco->passos), 'INSERT INTO T323'), 'nota de outra empresa nao anexa: ' . $status . ' ' . json_encode($recusa));

$relativo = 'nfe/anexos/recebido/cce/T013_900/carta.xml';
@mkdir($dados . '/nfe/anexos/recebido/cce/T013_900', 0777, true);
file_put_contents($dados . '/' . $relativo, $xmlCarta);
$ctx = new Contexto(banco: (new BancoFalso(array(array('T013_Id' => '900'))))->quando('fx_carta', array(array(
    'T323_Id' => '4', 'T323_Tipo_Arquivo' => 'XML', 'T323_Nome_Original' => 'carta.xml', 'T323_Caminho_Arquivo' => $relativo,
    'T013_Numero_Nota_Fiscal' => '4521', 'T013_Chave_Acesso_Nfe' => '', 'D024_Nome_Empresa' => 'ACO', 'D024_Cnpj' => '11222333000181',
))), empresa: 3, usuario: 7, dados: $dados);
$pdf = Fiscal::abrir($ctx, '900', '4');
exigir(($pdf['ok'] ?? false) === true && str_starts_with((string) ($pdf['arquivo']['conteudo'] ?? ''), '%PDF') && str_contains((string) ($pdf['arquivo']['conteudo'] ?? ''), 'Descricao corrigida'), 'o XML vira PDF: ' . json_encode(array_diff_key($pdf, array('arquivo' => 1))));

[, $excluiu, $banco] = pedirJson('est', 'notasrecebidas', 'filha/cartas/900/comando/excluir', post: array('carta' => '4'), envio: true, permissoes: array(21), banco: $bancoDaNota()->quando('fx_carta', array(array(
    'T323_Id' => '4', 'T323_Tipo_Arquivo' => 'XML', 'T323_Nome_Original' => 'carta.xml', 'T323_Caminho_Arquivo' => $relativo,
))), dados: $dados);
exigir(($excluiu['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'DELETE FROM T323') && !is_file($dados . '/' . $relativo), 'exclui a carta e o arquivo: ' . json_encode($excluiu));

[, $obs, $banco] = pedirJson('est', 'notasrecebidas', 'filha/observacoes/900/comando/incluir', post: array('observacao' => '2', 'descricao' => 'Troca de CFOP'), envio: true, permissoes: array(21), banco: $bancoDaNota());
exigir(($obs['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'INSERT INTO T297'), 'inclui a observacao: ' . implode("\n", $banco->passos));
[, $apagou, $banco] = pedirJson('est', 'notasrecebidas', 'filha/observacoes/900/comando/excluir', post: array('item' => '6'), envio: true, permissoes: array(21), banco: $bancoDaNota()->quando('fx_obs', array(array('T297_Id' => '6'))));
exigir(($apagou['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'DELETE FROM T297'), 'exclui a observacao: ' . implode("\n", $banco->passos));

[, $obr, $banco] = pedirJson('est', 'notasrecebidas', 'filha/obrigacoes/900/comando/incluir', post: array('observacao' => '6', 'ajuste' => '1', 'item' => '70', 'icms' => '1.80'), envio: true, permissoes: array(21), banco: $bancoDaNota());
[, $recusou, $semVinculo] = pedirJson('est', 'notasrecebidas', 'filha/obrigacoes/900/comando/incluir', post: array('observacao' => '6', 'ajuste' => '1', 'item' => '71'), envio: true, permissoes: array(21), banco: $bancoDaNota()->quando('fx_obr_nota', array()));
exigir(($recusou['geral'] ?? '') === Fiscal::FORA_DA_NOTA && $semVinculo->passos === array(), 'item de outra nota nao entra na obrigacao: ' . json_encode($recusou));
exigir(($obr['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'INSERT INTO T298'), 'inclui a obrigacao: ' . implode("\n", $banco->passos));

[$status] = pedirJson('est', 'notasrecebidas', 'filha/ciap/900', permissoes: array(21), banco: $bancoDaNota());
exigir($status === 403, 'sem a C029 275 o CIAP nao abre: ' . $status);
[, $ficha] = pedirJson('est', 'notasrecebidas', 'form', permissoes: array(21, 189, 275), banco: new BancoFalso());
exigir(in_array('CIAP', array_column($ficha['filhas'] ?? array(), 'rotulo'), true), 'com a 275 a aba aparece: ' . json_encode($ficha['filhas'] ?? null));
[, $ciap, $banco] = pedirJson('est', 'notasrecebidas', 'filha/ciap/900/comando/incluir', post: array('item' => '70', 'codigo' => 'BEM', 'descricao' => 'Prensa', 'parcelas' => '48'), envio: true, permissoes: array(21, 275), banco: $bancoDaNota()->quando('fx_ciap_ativo', array()));
exigir(($ciap['geral'] ?? '') === Fiscal::SEM_ATIVO && !str_contains(implode("\n", $banco->passos), 'INSERT INTO T316'), 'sem ativo nao grava o CIAP: ' . json_encode($ciap));
[, $ciap, $banco] = pedirJson('est', 'notasrecebidas', 'filha/ciap/900/comando/incluir', post: array('item' => '70', 'codigo' => 'BEM', 'descricao' => 'Prensa', 'parcelas' => '48'), envio: true, permissoes: array(21, 275), banco: $bancoDaNota()->quando('fx_ciap_ativo', array(array('T014_Id' => '70'))));
exigir(($ciap['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), 'INSERT INTO T316'), 'grava o CIAP: ' . implode("\n", $banco->passos));
[, $ciap, $banco] = pedirJson('est', 'notasrecebidas', 'filha/ciap/900/comando/incluir', post: array('item' => '70', 'codigo' => '', 'descricao' => 'Prensa', 'parcelas' => '48'), envio: true, permissoes: array(21, 275), banco: $bancoDaNota()->quando('fx_ciap_ativo', array(array('T014_Id' => '70', 'D001_Codigo_Produto' => 'PR-1'))));
exigir(str_contains(implode("\n", $banco->passos), "'PR-1'"), 'sem codigo, vale o do produto (form.php:2067): ' . implode("\n", $banco->passos));
foreach (array(array('obrigacoes', 'fx_obr', 'T298', 'obrigacao'), array('ciap', 'fx_ciap', 'T316', 'ciap')) as [$aba, $marca, $tabela, $campo]) {
    foreach (array(true, false) as $daNota) {
        [, $apagou, $banco] = pedirJson('est', 'notasrecebidas', 'filha/' . $aba . '/900/comando/excluir', post: array($campo => '6'), envio: true, permissoes: array(21, 275), banco: $bancoDaNota()->quando($marca, $daNota ? array(array($tabela . '_Id' => '6')) : array()));
        exigir(($apagou['ok'] ?? null) === $daNota && str_contains(implode("\n", $banco->passos), 'DELETE FROM ' . $tabela) === $daNota, 'exclui ' . $tabela . ' so da propria nota: ' . json_encode($apagou));
    }
}

[, $locacao] = pedirJson('est', 'notasrecebidas', 'comando/locacao', post: array('chave' => '900'), envio: true, permissoes: array(21), banco: $bancoDaNota()->quando('fx_locacao', array()));
exigir(($locacao['geral'] ?? '') === Fiscal::LOCACAO_TODAS, 'sem item pendente: ' . json_encode($locacao));
[, $locacao, $banco] = pedirJson('est', 'notasrecebidas', 'comando/locacao', post: array('chave' => '900'), envio: true, permissoes: array(21), banco: $bancoDaNota()->quando('fx_locacao', array(array(
    'D004_Id' => '3', 'variasLocacoes' => '1', 'D001_Codigo_Produto' => 'ABC', 'T066_Id' => '9', 'T014_Id' => '70', 'D001_Id' => '4',
))));
exigir(($locacao['geral'] ?? '') === Fiscal::LOCACAO_OK && str_contains(implode("\n", $banco->passos), 'UPDATE T014 SET T014_T066_Id = 9'), 'preenche a locacao: ' . json_encode($locacao));

$recebido = null;
Fiscal::$envio = static function (array $pedido) use (&$recebido): string {
    $recebido = $pedido;
    return '';
};
[, $wms] = pedirJson('est', 'notasrecebidas', 'comando/wms', post: array('chave' => '900'), envio: true, permissoes: array(21), banco: $bancoDaNota()
    ->quando('fx_wms_nota', array(array('erpId' => '900', 'documento' => '4521', 'erpIdPessoa' => '55', 'empresa' => '3')))
    ->quando('fx_wms_itens', array(array('codigoReduzido' => 'ABC', 'quantidade' => '2', 'erpId' => '40'))));
exigir(($wms['geral'] ?? '') === Fiscal::WMS_OK && ($recebido['documento'] ?? '') === '4521' && ($recebido['itensRecebimento'][0]['codigoReduzido'] ?? '') === 'ABC', 'envia o recebimento sem rede: ' . json_encode($wms) . ' ' . json_encode($recebido));
[, $cancelou] = pedirJson('est', 'notasrecebidas', 'comando/cancelarWms', post: array('chave' => '900'), envio: true, permissoes: array(21), banco: $bancoDaNota()->quando('fx_wms_nota', array(array('erpId' => '900', 'empresa' => '3'))));
exigir(($cancelou['geral'] ?? '') === Fiscal::WMS_CANCELOU && ($recebido['tipo'] ?? '') === 'C', 'cancela no WMS: ' . json_encode($cancelou) . ' ' . json_encode($recebido));
Fiscal::$envio = null;

echo "ok\n";
