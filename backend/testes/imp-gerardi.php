<?php

// comex/06: gerar a D.I. da PO (imp/gerardi), pela rota JSON: a lista dos itens com saldo, a quantidade na célula, a
// geração e as recusas. No Hardness, IMP005.php:1952-2330.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Imp\Gerardi\Gerar;
use Fx\Prog\Imp\Gerardi\Incluir;
use Fx\Prog\Imp\Gerardi\Regras;

$item = static fn (array $mais = array()): array => $mais + array('T296_Id' => '61', 'T296_Codigo_Produto' => 'ABC', 'T296_Quantidade_Saldo' => '10.50000', 'T296_Quantidade_DI' => '4', 'Encerrado' => 'N',
    'T295_Id' => '50', 'T295_Ordem_Compra' => 'PO-1', 'T295_Flag_Status' => '3', 'T295_Valor_Total' => '87.00', 'T295_Liberou_Alcada_Valor_Total' => '87.00', 'T295_D024_Id' => '9', 'T295_D044_Id' => '2',
    'Fornecedor' => 'ACME', 'Descricao' => "CAIXA D'AGUA");
$outro = static fn (array $mais = array()): array => $item($mais + array('T296_Id' => '62', 'T296_Codigo_Produto' => 'XYZ', 'T295_Id' => '51', 'T295_Ordem_Compra' => 'PO-2'));
$base = static fn (?array $linhas = null, array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando("'fx_po_calculo", array())
    ->quando("'fx_gerar_di'", $linhas ?? array($item()))
    ->quando("'fx_saldo_do_item'", array(array('T296_Quantidade_Saldo' => '10.50000')))
    ->quando('INSERT INTO T075', array())
    ->quando("T296_Id = '99'", array());
$pede = static fn (string $caminho = '', array $post = array(), ?BancoFalso $banco = null, array $permissoes = array(49, 261), array $hardness = array()): array
    => pedirJson('imp', 'gerardi', $caminho, '', $post, $post !== array(), $permissoes, $banco ?? $base(), $hardness);
$gerar = static fn (?BancoFalso $banco = null, array $chaves = array('61'), array $permissoes = array(49, 261)): array
    => $pede('comando/gerar', array('chaves' => $chaves, 'confirmado' => 'S'), $banco, $permissoes);
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);

// Pede a permissão da PO (261).
foreach (array(array(''), array('comando/gerar', array('chaves' => array('61'))), array('celula', array('chave' => '61', 'campo' => 'T296_Quantidade_DI', 'valor' => '1'))) as $pedido) {
    [$status, , $banco] = $pede($pedido[0], $pedido[1] ?? array(), null, array(49));
    exigir($status === 403 && $banco->passos === array(), 'sem a C029 261 recusa ' . $pedido[0] . ': ' . $status);
}

// A lista: itens com saldo das POs aprovadas da empresa. É aba da lista de POs.
[$status, $lista, $banco] = $pede();
$sql = $banco->ultima('FROM T296');
exigir($status === 200 && str_contains($sql, 'T295_Flag_Status IN (3, 4)') && str_contains($sql, 'T296_Quantidade_Saldo > 0') && str_contains($sql, 'T295_C004_Id = 3'), 'a lista: ' . $status . $sql);
exigir(isset(array_column($lista['colunas'], null, 'id')['T296_Quantidade_DI']['editavel']), 'a quantidade se edita na lista');
[, $pos] = pedirJson('imp', 'po', '', '', array(), false, array(261), $base());
exigir(in_array('/fx/imp/gerardi/', array_column($pos['abas'] ?? array(), 'rota'), true), 'a aba na lista de POs: ' . json_encode($pos['abas'] ?? null));

// A célula: grava a inteira até o saldo.
$celula = static fn (string $valor, string $chave = '61'): array => $pede('celula', array('chave' => $chave, 'campo' => 'T296_Quantidade_DI', 'valor' => $valor));
[, $resposta, $banco] = $celula('10');
exigir(($resposta['ok'] ?? false) === true && str_contains($passos($banco), 'T296_Quantidade_DI'), 'grava a quantidade: ' . json_encode($resposta) . $passos($banco));
foreach (array('11' => Regras::ACIMA, '4,5' => Regras::INTEIRA, '-1' => Regras::INTEIRA) as $valor => $recusa) {
    [, $resposta, $banco] = $celula((string) $valor);
    exigir(($resposta['ok'] ?? true) === false && $resposta['erro'] === $recusa && !str_contains($passos($banco), 'UPDATE T296'), 'recusa ' . $valor . ': ' . json_encode($resposta));
}
[, $resposta, $banco] = $celula('1', '99');
exigir(($resposta['ok'] ?? true) === false && !str_contains($passos($banco), 'UPDATE T296'), 'o item de outra empresa não se edita');

// Pergunta antes: sem quantidade, vai o saldo inteiro, também o quebrado.
[, $resposta, $banco] = $pede('comando/gerar', array('chaves' => array('61', '62')), $base(array($item(), $outro(array('T296_Quantidade_DI' => '0')))));
exigir($resposta['confirmar'] === 'Gerar a D.I. de ACME com 2 itens (PO PO-1, PO PO-2)? Sem quantidade informada, vai o saldo inteiro de: XYZ (10,5). O cabeçalho da D.I. vem da PO PO-1.' && $banco->passos === array(), 'a pergunta: ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));

[, $resposta] = $pede('comando/gerar', array('chaves' => array('61')), $base(array($item(array('Despesas' => '900')))));
exigir(str_contains($resposta['confirmar'] ?? '', 'da PO PO-1 vão inteiros'), 'avisa do frete da PO: ' . json_encode($resposta));

// Gera: a D.I., os itens com a quantidade pedida, o saldo, o status da PO e a OC, numa transação.
[, $resposta, $banco] = $gerar($base(array($item(), $outro(array('T296_Quantidade_DI' => '0')))), array('61', '62'));
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && $resposta['abrir']['rota'] === '/fx/imp/di/' && str_contains($banco->ultima("'fx_gerar_di'"), 'FOR UPDATE'), 'gera: ' . json_encode($resposta) . $texto);
exigir(substr_count($texto, 'INSERT INTO T075 ') === 1 && substr_count($texto, 'INSERT INTO T055 ') === 2, 'uma D.I. com dois itens: ' . $texto);
exigir(preg_match("/INSERT INTO T055 .*T296_Descricao_Produto, '4', T296_Valor_Custo_Unitario \* '4'.*WHERE T296_Id = '61'/", $texto) === 1
    && preg_match("/INSERT INTO T055 .*T296_Descricao_Produto, '10.50000', .*WHERE T296_Id = '62'/", $texto) === 1, 'as quantidades: ' . $texto);
exigir(!str_contains($texto, 'T295_Data_Estoque') && !str_contains($texto, 'T296_Valor_Total_ICMS'), 'não leva o estoque nem o imposto da PO');
$ordem = array('INSERT INTO T055 ', 'INSERT INTO T055A ', 'UPDATE T296 SET T296_Quantidade_Saldo = ', 'UPDATE T295 SET T295_Liberou_Alcada_Valor_Total = ', 'UPDATE T295 SET T295_Flag_Status = ', 'SET D009_Quantidade_OC = ', 'COMMIT', 'INSERT INTO T162');
$onde = array_map(static fn (string $trecho): int|false => strpos($texto, $trecho), $ordem);
$emOrdem = $onde;
sort($emOrdem);
exigir(!in_array(false, $onde, true) && $onde === $emOrdem && str_contains($texto, 'T296_Quantidade_DI = 0 WHERE T296_Id IN (61, 62)'), 'a ordem dos passos: ' . json_encode($onde) . $texto);

// O modelo de cálculo da D.I. nova é o da empresa.
foreach (array('2' => "'2'", '' => "'1'") as $modelo => $esperado) {
    [, , $banco] = $pede('comando/gerar', array('chaves' => array('61'), 'confirmado' => 'S'), null, array(49, 261), array('C031' => array('modeloCalculosDI' => (string) $modelo)));
    exigir(str_contains($passos($banco), 'SELECT CURDATE(), ' . $esperado . ', 0, T295_'), 'o modelo ' . $modelo . ': ' . $passos($banco));
}

// Sem a permissão da D.I. (49), gera e não abre a ficha.
[, $resposta] = $gerar(null, array('61'), array(261));
exigir(($resposta['ok'] ?? false) === true && !isset($resposta['abrir']), 'sem a 49 não abre: ' . json_encode($resposta));

// As recusas, com a PO já travada: nada é gravado.
$recusas = array(
    'pendente' => array(array($item(array('T295_Flag_Status' => '0'))), 'não está aprovada'),
    'em análise' => array(array($item(array('T295_Flag_Status' => '1'))), 'não está aprovada'),
    'cancelada' => array(array($item(array('T295_Flag_Status' => '6'))), 'não está aprovada'),
    'finalizada' => array(array($item(array('T295_Flag_Status' => '5'))), 'está finalizada'),
    'valor mudou' => array(array($item(array('T295_Valor_Total' => '88.00'))), 'mudou de valor'),
    'acima do saldo' => array(array($item(array('T296_Quantidade_DI' => '11'))), 'passa do saldo (10,5)'),
    'sem saldo' => array(array($item(array('T296_Quantidade_Saldo' => '0', 'T296_Quantidade_DI' => '0'))), 'não tem saldo'),
    'encerrado' => array(array($item(array('Encerrado' => 'S'))), 'não tem saldo'),
    'sem fornecedor' => array(array($item(array('T295_D024_Id' => '0'))), Gerar::SEM_FORNECEDOR),
    'dois fornecedores' => array(array($item(), $outro(array('T295_D024_Id' => '8'))), Gerar::FORNECEDORES),
    'duas moedas' => array(array($item(), $outro(array('T295_D044_Id' => '3'))), Gerar::MOEDAS),
    'item sumiu' => array(array(), Gerar::FALHA),
);
foreach ($recusas as $caso => [$linhas, $recusa]) {
    [, $resposta, $banco] = $gerar($base($linhas), $linhas === array() ? array('61') : array_column($linhas, 'T296_Id'));
    exigir(($resposta['ok'] ?? true) === false && str_contains($resposta['geral'] ?? '', $recusa) && !str_contains($passos($banco), 'INSERT') && !str_contains($passos($banco), 'COMMIT'), 'recusa ' . $caso . ': ' . json_encode($resposta));
}
[, $resposta] = $gerar($base(array($item(array('T295_Liberou_Alcada_Valor_Total' => null)))));
exigir(($resposta['ok'] ?? false) === true, 'a aprovada antiga, sem o valor guardado, gera: ' . json_encode($resposta));

// O passo que falha desfaz tudo.
foreach (array('INSERT INTO T055 ', 'INSERT INTO T055A ', 'UPDATE T296 SET T296_Quantidade_Saldo') as $trecho) {
    $banco = $base();
    $banco->recusar = array($trecho);
    [, $resposta] = $gerar($banco);
    exigir(($resposta['geral'] ?? '') === Gerar::FALHA && str_contains($passos($banco), 'ROLLBACK') && !str_contains($passos($banco), 'COMMIT'), 'falha em ' . $trecho . ': ' . json_encode($resposta));
}

// Incluir numa D.I. aberta (adicionarProdutosDI, IMP005.php:3211): os itens entram nela, sem mexer no cabeçalho.
$aberta = static fn (array $mais = array()): array => array("'fx_di_aberta'" => array($mais + array('T075_Id' => '90', 'T075_Numero_DI' => '26/123', 'Fornecedor' => '9', 'Moeda' => '2')), 'AS fx_situacao' => array(array('Nota' => null, 'Estoque' => null)));
$incluir = static fn (?array $linhas = null, array $antes = array(), array $mais = array('confirmado' => 'S'), string $di = '90', array $hardness = array(), array $permissoes = array(49, 261)): array
    => $pede('comando/incluir', array('chaves' => array_column($linhas ?? array($item()), 'T296_Id'), 'di' => $di) + $mais, $base($linhas, $antes + $aberta()), $permissoes, $hardness);
[, $resposta, $banco] = $incluir(mais: array('x' => ''));
exigir(($resposta['confirmar'] ?? '') === 'Incluir 1 item (PO PO-1) na D.I. 26/123? Frete e despesas da PO não vão junto.' && $banco->passos === array(), 'pergunta antes: ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));
[, $resposta, $banco] = $incluir(array($item(), $outro()));
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && ($resposta['abrir'] ?? null) === array('chave' => '90', 'titulo' => 'D.I.', 'rota' => '/fx/imp/di/') && substr_count($texto, 'INSERT INTO T055 ') === 2 && !str_contains($texto, 'INSERT INTO T075') && !str_contains($texto, 'T161'), 'inclui na D.I.: ' . json_encode($resposta) . $texto);
exigir(preg_match("/INSERT INTO T055 .*SELECT '90', T296_Id/", $texto) === 1 && str_contains($texto, 'NOT EXISTS (SELECT 1 FROM T055A') && str_contains($texto, 'T296_Quantidade_DI = 0') && str_contains($texto, 'UPDATE T295 SET T295_Flag_Status = ') && str_contains($banco->ultima("'fx_di_aberta'"), 'FOR UPDATE'), 'o item, o saldo e o status da PO: ' . $texto);
exigir(strpos($texto, 'COMMIT') < strpos($texto, 'INSERT INTO T162') && str_contains($texto, 'incluir na D.I. 90'), 'audita: ' . $texto);
foreach (array(
    'sem D.I.' => array(array("'fx_di_aberta'" => array()), array(), '90', Incluir::SEM_DI),
    'D.I. em branco' => array(array(), array(), '', Incluir::SEM_DI),
    'com nota' => array(array('AS fx_situacao' => array(array('Nota' => '777', 'Estoque' => null))), array(), '90', 'já possui nota fiscal número 777'),
    'no estoque' => array(array('AS fx_situacao' => array(array('Nota' => null, 'Estoque' => '01/12/2026'))), array(), '90', 'já deu entrada'),
    'outra moeda' => array($aberta(array('Moeda' => '3')), array(), '90', Incluir::OUTRA_MOEDA),
    'outro fornecedor, desligado' => array($aberta(array('Fornecedor' => '8')), array('C031' => array('incluirItensPOnaDIFornecedorDiferente' => 'N')), '90', Incluir::OUTRO_FORNECEDOR),
) as $caso => [$antes, $hardness, $di, $recusa]) {
    [, $resposta, $banco] = $incluir(null, $antes, di: $di, hardness: $hardness);
    exigir(($resposta['ok'] ?? true) === false && str_contains($resposta['geral'] ?? $resposta['erros']['di'] ?? '', $recusa) && !str_contains($passos($banco), 'INSERT') && !str_contains($passos($banco), 'COMMIT'), 'recusa ' . $caso . ': ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));
}
[, $resposta] = $incluir(null, $aberta(array('Fornecedor' => '8')));
exigir(($resposta['ok'] ?? false) === true, 'outro fornecedor passa, salvo a C031 em N: ' . json_encode($resposta));
[, $resposta, $banco] = $incluir(array($item(array('T295_Flag_Status' => '0'))));
exigir(str_contains($resposta['geral'] ?? '', 'não está aprovada') && !str_contains($passos($banco), 'INSERT'), 'a PO tem as mesmas travas da geração: ' . json_encode($resposta));
[, $resposta, $banco] = $incluir(permissoes: array(261));
exigir(($resposta['ok'] ?? true) === false && $banco->passos === array(), 'pede a permissão da D.I.: ' . json_encode($resposta));

echo "ok\n";
