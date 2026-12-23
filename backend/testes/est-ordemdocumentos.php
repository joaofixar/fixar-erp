<?php

// Ticket 27: documentos da OC (T227), PDF, e-mail, WhatsApp, divergências e produtos com defeito.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Ordemdocumentos\Regras;
use Fx\Prog\Est\Ordemdocumentos\Tela;
use Fx\Prog\Est\Ordens\Envio;

$banco = static fn (string $novo = '0', array $antes = array()): BancoFalso => array_reduce(
    array_keys($antes),
    static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]),
    new BancoFalso(array(array('existe' => '1')), $novo),
)
    ->quando('SELECT T224_Id FROM T224 WHERE T224_Id = 500 AND T224_C004_Id = 3', array(array('T224_Id' => '500')))
    ->quando('FROM T227 JOIN T224 ON T224_Id = T227_T224_Id WHERE T227_Id = 40 AND T224_C004_Id = 3', array(array('1' => '1')))
    ->quando('FROM T227 JOIN T224 ON T224_Id = T227_T224_Id WHERE T227_Id', array())
    ->quando('SELECT T227_Nome_Arquivo FROM T227', array(array('T227_Nome_Arquivo' => 'proposta.pdf')))
    ->quando('FROM T227 WHERE T227_Id', array(array('T227_Id' => '40', 'T227_T224_Id' => '500', 'T227_Nome_Arquivo' => 'proposta.pdf')));
$dados = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-ordemdocumentos-' . getmypid();
$origem = tempnam(sys_get_temp_dir(), 'fxd');
file_put_contents($origem, '%PDF proposta');
$entregas = $dados . '/entregas';

[$status] = pedirJson('est', 'ordens', 'filha/documentos/500', permissoes: array(), banco: $banco());
exigir($status === 403, 'sem a C029 171: ' . $status);

[$status, $ficha] = pedirJson('est', 'ordens', 'form', 'acaoId=500', permissoes: array(171), banco: $banco());
exigir($status === 200 && in_array('documentos', array_column($ficha['filhas'] ?? array(), 'id'), true), 'a filha documentos: ' . json_encode(array_column($ficha['filhas'] ?? array(), 'id')));
[$status, $lista, $b] = pedirJson('est', 'ordens', 'filha/documentos/500', permissoes: array(171), banco: $banco());
$sql = $b->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, "T227_T224_Id = '500'") && str_contains($sql, 'T224_C004_Id = 3'), 'a lista: ' . $status . ' ' . $sql);
exigir(array_column($lista['colunas'], 'rotulo') === array('Id', 'Arquivo', 'Descrição', 'Data Upload', 'Usuário'), 'as colunas (grid.php:1225-1230): ' . json_encode(array_column($lista['colunas'], 'rotulo')));

[$status, $form] = pedirJson('est', 'ordens', 'filha/documentos/500/form', permissoes: array(171), banco: $banco());
exigir($status === 200 && ($form['campos'][0]['tipo'] ?? '') === 'arquivo', 'o campo arquivo');
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/documentos/500/form', post: array('T227_Descricao' => 'PROPOSTA'), envio: true, permissoes: array(171), banco: $banco('40'), dados: $dados);
exigir($b->passos === array() && ($resposta['erros'][Regras::CAMPO_ARQUIVO] ?? '') === Regras::SEM_ARQUIVO, 'sem arquivo nao inclui: ' . json_encode($resposta));
$arquivo = array(Regras::CAMPO_ARQUIVO => array('nome' => 'proposta.pdf', 'origem' => $origem));
[, $resposta, $b] = pedirJson('est', 'ordens', 'filha/documentos/500/form', post: array('T227_Descricao' => 'PROPOSTA'), envio: true, permissoes: array(171), banco: $banco('40'), arquivos: $arquivo, dados: $dados, usuario: 7);
exigir(($resposta['ok'] ?? false) === true && str_contains($b->passos[0] ?? '', "'proposta.pdf'") && str_contains($b->passos[0], "'500'"), 'inclui com o nome e a ordem: ' . json_encode($b->passos));
exigir(in_array('UPDATE T227 SET T227_C007_Id = 7, T227_Data_Hora_Upload = NOW() WHERE T227_Id = 40', $b->passos, true), 'quem enviou e quando: ' . json_encode($b->passos));
exigir(file_get_contents($dados . '/ordemCompra/40.pdf') === '%PDF proposta', 'o arquivo fica em ordemCompra');

[, $aberto] = pedirJson('est', 'ordens', 'filha/documentos/500/comando/' . Tela::ABRIR, post: array('chave' => '40'), envio: true, permissoes: array(171), banco: $banco(), entregas: $entregas, dados: $dados);
exigir(($aberto['ok'] ?? false) === true && isset($aberto['arquivo']['rota']), 'abrir entrega o documento: ' . json_encode($aberto));
[, $semArquivo] = pedirJson('est', 'ordens', 'filha/documentos/500/comando/' . Tela::ABRIR, post: array('chave' => '40'), envio: true, permissoes: array(171), banco: $banco(), dados: $dados . '/outra');
exigir(($semArquivo['geral'] ?? '') === Tela::SEM_ARQUIVO, 'sem o arquivo abrir avisa: ' . json_encode($semArquivo));

$envio = static fn (array $antes = array()): BancoFalso => $banco('1', $antes + array(
    'fx_oc_itens' => array(array(
        'T225_Codigo_Produto' => 'AF-1', 'T225_Descricao_Produto' => 'PARAFUSO', 'T225_Quantidade' => '2',
        'T225_Valor_Preco_Sem_Desconto_Unitario' => '10.5', 'T225_Valor_Preco_Bruto' => '12',
    )),
    'fx_oc_fone' => array(array('D013_DDD_Celular' => '11', 'D013_Celular' => '99999-8888', 'D024_Celular' => '')),
    "SELECT C007_Nome FROM C007 WHERE C007_Id = '7'" => array(array('C007_Nome' => 'Marina')),
));
[, $semCelular] = pedirJson('est', 'ordens', 'comando/whatsapp', post: array('chave' => '500'), envio: true, permissoes: array(171), banco: $banco());
exigir(($semCelular['geral'] ?? '') === Envio::SEM_CELULAR, 'sem celular: ' . json_encode($semCelular));
[, $whats, $b] = pedirJson('est', 'ordens', 'comando/whatsapp', post: array('chave' => '500'), envio: true, permissoes: array(171), banco: $envio());
$passos = implode("\n", $b->passos);
exigir(($whats['ok'] ?? false) === true && str_contains((string) ($whats['arquivo']['rota'] ?? ''), 'https://api.whatsapp.com/send?phone='), 'whatsapp abre o endereco: ' . json_encode($whats));
exigir(str_contains($passos, 'INSERT INTO T139') && str_contains($passos, 'T139_T224_Id') && str_contains($passos, 'Whatsapp: +5511999998888'), 'grava o whatsapp na T139: ' . $passos);
exigir(str_contains($passos, "'Marina', 'Whatsapp: "), 'o De é quem envia: ' . $passos);

[, $email, $b] = pedirJson('est', 'ordens', 'comando/email', post: array('chave' => '500', 'para' => 'compras@fornecedor.test'), envio: true, permissoes: array(171), banco: $envio());
exigir(($email['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'compras@fornecedor.test') && str_contains(implode("\n", $b->passos), 'T139_T224_Id'), 'o e-mail fica na T139: ' . json_encode($b->passos));

[, $pdf] = pedirJson('est', 'ordens', 'comando/pdf', post: array('chave' => '500'), envio: true, permissoes: array(171), banco: $envio(), entregas: $entregas);
$guardado = '';
foreach (glob($entregas . '/*') ?: array() as $item) {
    $conteudo = is_file($item) ? (string) file_get_contents($item) : '';
    if (str_contains($conteudo, 'Ordem compra N. 500')) {
        $guardado = $conteudo;
    }
}
exigir(($pdf['ok'] ?? false) === true && str_contains($guardado, 'Ordem compra N. 500') && str_contains($guardado, 'AF-1'), 'o pdf leva a ordem e o item: ' . json_encode($pdf) . $guardado);

[, $divergencias, $b] = pedirJson('est', 'ordens', 'lista/divergencias', 'pagina=1', permissoes: array(171), banco: new BancoFalso());
$rotulos = array_column($divergencias['colunas'] ?? array(), 'rotulo');
foreach (array('OC', 'Código', 'Descrição', 'Qte OC', 'Qte NF', 'Divergência') as $rotulo) {
    exigir(in_array($rotulo, $rotulos, true), 'divergencia ' . $rotulo . ': ' . json_encode($rotulos));
}
exigir(str_contains($b->ultima('LIMIT'), "T014_Flag_Divergencia = 'S'") && str_contains($b->ultima('LIMIT'), 'T224_C004_Id = 3'), 'so divergencia da empresa: ' . $b->ultima('LIMIT'));
exigir(str_contains($b->ultima('LIMIT'), 'as CFOP_OC') && str_contains($b->ultima('LIMIT'), 'as CFOP_NF'), 'os dois CFOP com nome próprio, senão o total da grade falha: ' . $b->ultima('LIMIT'));

[, $defeitos, $b] = pedirJson('est', 'ordens', 'lista/defeitos', 'pagina=1', permissoes: array(171), banco: new BancoFalso());
$rotulos = array_column($defeitos['colunas'] ?? array(), 'rotulo');
foreach (array('Pedido', 'Data', 'Cliente', 'Quantidade') as $rotulo) {
    exigir(in_array($rotulo, $rotulos, true), 'defeito ' . $rotulo . ': ' . json_encode($rotulos));
}
exigir(str_contains($b->ultima('LIMIT'), 'T225_T206_Id > 0') && str_contains($b->ultima('LIMIT'), 'T224_C004_Id = 3'), 'itens com defeito da empresa: ' . $b->ultima('LIMIT'));

echo "ok\n";
