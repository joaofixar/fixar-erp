<?php

// Receber nota de outra empresa (EST004.php:1826), o XML do e-mail (etc006 form_func-ajax.php:42) e baixar o XML.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Notasrecebidas\Importar;
use Fx\Prog\Est\Notasrecebidas\Nota;
use Fx\Prog\Est\Notasrecebidas\Recebimentos;

[$status] = pedirJson('est', 'notasrecebidas', 'lista/internos', 'pagina=1', permissoes: array());
exigir($status === 403, 'sem a C029 21: ' . $status);

[, $lista, $banco] = pedirJson('est', 'notasrecebidas', 'lista/internos', 'pagina=1', permissoes: array(21));
exigir(array_column($lista['colunas'] ?? array(), 'rotulo') === array('Emissão', 'Número', 'Origem', 'Destino', 'CFOP', 'Total'), 'as colunas internas: ' . json_encode($lista['colunas'] ?? null));
$sql = $banco->ultima('FROM T007');
exigir(str_contains($sql, 'INTERVAL -90 DAY') && str_contains($sql, 'T007_C004_Id != 3') && str_contains($sql, "D006_Flag_Entrada_Saida = 'S'") && str_contains($sql, 'NOT IN (SELECT T013_Numero_Nota_Fiscal'), 'o filtro do legado: ' . $sql);

[, $emails, $banco] = pedirJson('est', 'notasrecebidas', 'lista/emails', 'pagina=1', permissoes: array(21));
exigir(array_column($emails['colunas'] ?? array(), 'rotulo') === array('De', 'Título', 'Fornecedor', 'Data/Hora'), 'as colunas do e-mail: ' . json_encode($emails['colunas'] ?? null));
$sql = $banco->ultima('FROM T139');
exigir(str_contains($sql, "T139_Pasta = 'E'") && str_contains($sql, "T139_Flag_Tem_Xml = 'S'"), 'a pasta E: ' . $sql);

$mapa = array('C031' => array('faturamentoMultiEmpresaIdMatriz' => '1', 'faturamentoMultiEmpresaCFOP' => "array(array('destino' => '9', 'origem' => '3'), array('destino' => '12', 'origem' => '4'))"));
$itens = array(array(
    'T008_Quantidade' => '5', 'T008_Valor_Preco_Sem_Desconto_Unitario' => '20', 'T008_Valor_Total_Preco_Sem_Desconto' => '100', 'T008_Aliquota_ICMS' => '18',
    'T008_Aliquota_IPI' => '10', 'T008_Valor_ICMS' => '18', 'T008_Valor_IPI' => '10', 'D009_Id' => '77', 'D001_D037_Id' => '2', 'D001_Codigo_Produto' => 'ABC',
));
$origem = array('T007_Valor_Total' => '110', 'T007_Valor_Total_ICMS' => '18', 'T007_Id' => '8', 'T007_Flag_ACP' => '1', 'T007_D006_Id' => '4', 'T007_Numero_Nota_Fiscal' => '4521', 'T007_Data_Emissao' => '2026-11-03', 'T007_Numero_Protocolo_Nfe' => '135', 'T007_Valor_Total_Produtos' => '100');

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'comando/receber', post: array('aba' => 'internos', 'origem' => '8'), envio: true, permissoes: array(21), banco: (new BancoFalso())->quando("'fx_receber'", array($origem)));
exigir(($resposta['ok'] ?? true) === false && ($resposta['geral'] ?? '') === Recebimentos::SEM_MATRIZ && !str_contains(implode("\n", $banco->passos), 'INSERT INTO T013'), 'sem matriz nao grava: ' . json_encode($resposta));

[, $resposta] = pedirJson('est', 'notasrecebidas', 'comando/receber', post: array('aba' => 'internos', 'origem' => '8'), envio: true, permissoes: array(21), banco: (new BancoFalso())->quando("'fx_receber'", array($origem))->quando('fx_matriz', array(array('C004_D024_Id' => '0'))), hardness: array('C031' => array('faturamentoMultiEmpresaIdMatriz' => '1')));
exigir(($resposta['geral'] ?? '') === Recebimentos::MATRIZ_SEM_FORNECEDOR, 'matriz sem fornecedor: ' . json_encode($resposta));

[, $resposta] = pedirJson('est', 'notasrecebidas', 'comando/receber', post: array('aba' => 'internos', 'origem' => '8'), envio: true, permissoes: array(21), banco: (new BancoFalso())->quando("'fx_receber'", array($origem))->quando('fx_matriz', array(array('C004_D024_Id' => '55')))->quando('fx_nada', array()), hardness: array('C031' => array('faturamentoMultiEmpresaIdMatriz' => '1')));
exigir(($resposta['geral'] ?? '') === Recebimentos::SEM_CFOP, 'sem CFOP: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'comando/receber', post: array('aba' => 'internos', 'origem' => '8'), envio: true, permissoes: array(21), banco: (new BancoFalso())->quando("'fx_receber'", array($origem))->quando('fx_matriz', array(array('C004_D024_Id' => '55')))->quando('fx_receber_ja', array())->quando('fx_receber_cfop', array(array('D006_Flag_Somar_IPI_Base_ICMS' => 'S')))->quando('fx_receber_itens', $itens), hardness: $mapa);
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, 'INSERT INTO T013') && str_contains($passos, 'COMMIT') && str_contains($passos, 'INSERT INTO T162'), 'gera a T013: ' . $passos);

exigir(str_contains($passos, 'T013_Valor_Total,') && str_contains($passos, "'110'") && str_contains($passos, "'12'"), 'os totais e a CFOP do mapa (EST004.php:1909): ' . $passos);
exigir(preg_match('/INSERT INTO T014 .*\'77\', \'12\'.*\'5\', \'20\', \'100\', \'18\', \'10\'/', $passos) === 1, 'o item com o produto desta empresa (EST004.php:1986): ' . $passos);

$receberCom = static fn (string $marca, array|Closure $linhas, array $config): array => pedirJson('est', 'notasrecebidas', 'comando/receber', post: array('aba' => 'internos', 'origem' => '8'), envio: true, permissoes: array(21), banco: (new BancoFalso())
    ->quando($marca, $linhas)->quando("'fx_receber'", array($origem))->quando('fx_matriz', array(array('C004_D024_Id' => '55')))->quando('fx_receber_ja', array())
    ->quando('fx_receber_cfop', array(array('D006_Flag_Somar_IPI_Base_ICMS' => 'S')))->quando('fx_receber_itens', $itens), hardness: $config);
foreach (array(
    array('fx_receber_itens', static fn () => false, Nota::LEITURA),
    array('fx_receber_itens', array(array('D009_Id' => null)), Recebimentos::PRODUTO_AUSENTE),
    array('fx_receber_ja', array(array('T013_Id' => '1')), Recebimentos::JA_RECEBIDA),
) as [$marca, $linhas, $frase]) {
    [, $resposta, $banco] = $receberCom($marca, $linhas, $mapa);
    exigir(($resposta['geral'] ?? '') === $frase && $banco->passos === array(), $marca . ' recusa sem gravar: ' . json_encode($resposta) . json_encode($banco->passos));
}
foreach (array("array('12', '4')" => true, "array('4', '12')" => false, 'phpinfo()' => false, '' => false) as $texto => $casa) {
    [, $resposta] = $receberCom('fx_nada', array(), array('C031' => array('faturamentoMultiEmpresaCFOP' => $texto) + $mapa['C031']));
    exigir(($resposta['ok'] ?? null) === $casa && ($casa || $resposta['geral'] === Recebimentos::SEM_CFOP), 'mapa ' . $texto . ': ' . json_encode($resposta));
}

$acp = $origem;
$acp['T007_Flag_ACP'] = '6';
[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'comando/receber', post: array('aba' => 'internos', 'origem' => '8'), envio: true, permissoes: array(21), banco: (new BancoFalso())->quando("'fx_receber'", array($acp)), dados: sys_get_temp_dir());
exigir(($resposta['geral'] ?? '') === Importar::SEM_ARQUIVO && !str_contains(implode("\n", $banco->passos), 'INSERT INTO T013'), 'ACP 6 sem o XML nao grava: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'comando/importarEmail', post: array('aba' => 'emails', 'email' => '3', 'indice' => '0'), envio: true, permissoes: array(21), banco: new BancoFalso());
exigir(($resposta['geral'] ?? '') === Recebimentos::SEM_EMAIL && !str_contains(implode("\n", $banco->passos), 'INSERT INTO T013'), 'e-mail sem XML nao grava: ' . json_encode($resposta));

[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'comando/importarEmail', post: array('aba' => 'emails', 'email' => '3', 'indice' => '0'), envio: true, permissoes: array(21), banco: (new BancoFalso())->quando('fx_email', array(array('T139_Id' => '3'))), dados: sys_get_temp_dir());
exigir(($resposta['geral'] ?? '') === Importar::SEM_ARQUIVO && !str_contains(implode("\n", $banco->passos), 'INSERT INTO T013'), 'anexo ausente nao grava: ' . json_encode($resposta));

$pasta = sys_get_temp_dir() . '/fx-nfe-baixar-' . getmypid();
@mkdir($pasta . '/nfe/xml/recebido', 0777, true);
@mkdir($pasta . '/entregas', 0777, true);
file_put_contents($pasta . '/nfe/xml/recebido/135260000000001.xml', '<nfe>ok</nfe>');
[, $resposta] = pedirJson('est', 'notasrecebidas', 'comando/baixar', post: array('chave' => '900'), envio: true, permissoes: array(21), banco: (new BancoFalso())->quando('fx_baixar', array(array('T013_Numero_Protocolo_Nfe' => '135260000000001')))->quando('T013_C004_Id = 3', array(array('T013_Id' => '900'))), dados: $pasta, entregas: $pasta . '/entregas');
exigir(($resposta['ok'] ?? false) === true && isset($resposta['arquivo']['rota']), 'baixa o XML: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'notasrecebidas', 'comando/baixar', post: array('chave' => '901'), envio: true, permissoes: array(21), banco: (new BancoFalso())->quando('T013_C004_Id = 3', array()), dados: $pasta, entregas: $pasta . '/entregas');
exigir(($resposta['ok'] ?? true) === false && !isset($resposta['arquivo']), 'nota de outra empresa nao entrega o arquivo: ' . json_encode($resposta));
@unlink($pasta . '/nfe/xml/recebido/135260000000001.xml');

[, $xml, $banco] = pedirJson('est', 'srm', 'filha/xml/55', 'pagina=1', permissoes: array(181, 21), banco: (new BancoFalso())->quando('FROM D024 WHERE', array(array('1' => '1'))));
exigir(str_contains($banco->ultima('FROM T139'), "T139_D024_Id = '55'") && str_contains($banco->ultima('FROM T139'), "T139_Pasta = 'E'"), 'no fornecedor filtra o D024: ' . $banco->ultima('FROM T139'));

echo "ok\n";
