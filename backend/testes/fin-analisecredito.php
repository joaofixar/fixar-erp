<?php

// A análise de crédito no desktop novo (fin/analisecredito, o fin007 do Hardness): a fila dos
// pedidos em Financeiro (6), sem Incluir, e Liberar, Não liberar, Devolver e Aguardar nativos.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

// Permissão: a C029 39 do fin007.
[$status] = pedirJson('fin', 'analisecredito', '', 'pagina=1', permissoes: array(35));
exigir($status === 403, 'sem a C029 39 nao le a analise de credito');

// A fila: status 6 da empresa, sem Incluir, com os comandos nas linhas marcadas.
$banco = new BancoFalso();
[$status, $lista] = pedirJson('fin', 'analisecredito', '', 'pagina=1', permissoes: array(39), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir($status === 200, 'a lista responde: ' . $status . ' ' . json_encode($lista));
exigir(str_contains($sql, "T005_Flag_Status = '6'") && str_contains($sql, 'T005_C004_Id = 3'), 'a fila do credito: ' . $sql);
exigir(str_contains($sql, 'T002_Data_Vencimento < CURDATE()') && str_contains($sql, 'FROM T005 AS Outro') && str_contains($sql, 'as Saldo'), 'vencido, outros pedidos e saldo do limite: ' . $sql);
exigir(($lista['incluir']['permitido'] ?? true) === false && ($lista['semIncluir'] ?? false) === true, 'a analise e uma fila: sem Incluir');
exigir(($lista['edicao'] ?? '') === 'livre', 'a linha abre a janela do crm');
exigir(array_column($lista['comandos'], 'nome') === array('liberarMarcados', 'naoLiberarMarcados', 'devolverMarcados', 'aguardarMarcados'), 'os comandos do fin007: ' . json_encode(array_column($lista['comandos'], 'nome')));
exigir(($lista['comandos'][1]['campos'][0]['obrigatorio'] ?? false) === true, 'nao liberar pede o motivo');

$naFila = static function (string $primeira = '0', string $preCadastro = 'N'): BancoFalso {
    return (new BancoFalso())
        ->quando('SELECT T005_Id FROM T005', array(array('T005_Id' => '9')))
        ->quando('SELECT T005_Id, T005_Flag_Primeira_Liberacao_Credito', array(array(
            'T005_Id' => '9', 'T005_Flag_Primeira_Liberacao_Credito' => $primeira, 'D024_Flag_Pre_Cadastro' => $preCadastro,
            'T005_D024_Id' => '56162', 'T005_Valor_Total_Produtos' => '595.00', 'T005_Flag_Separacao' => 'S',
            'T005_D027_Id' => '4', 'T005_Valor_Desconto_Manual' => null,
        )))
        ->quando('AS Total_Pedido', array(array('Total_Pedido' => '700.00', 'Total_Tabela' => '595.00', 'Prazo_Medio' => '28.0000')))
        ->quando('SELECT T006_Id FROM T006', array());
};

// Primeira liberação: volta a Pendente, grava o que o Faturar compara depois e o histórico.
$banco = $naFila();
[, $liberou] = pedirJson('fin', 'analisecredito', 'comando/liberarMarcados', post: array('chaves' => array('9')), envio: true, permissoes: array(39), banco: $banco, usuario: 7);
$sql = implode("\n", $banco->passos);
exigir(($liberou['ok'] ?? false) === true, 'liberar anda: ' . json_encode($liberou));
exigir(str_contains($sql, "T005_Flag_Status = '0'") && str_contains($sql, "T005_Flag_Primeira_Liberacao_Credito = '2'") && str_contains($sql, 'T005_Liberacao_Credito_Id = 7'), 'a primeira liberacao volta a pendente: ' . $sql);
exigir(str_contains($sql, 'T005_Liberou_Credito_Valor_Total = 595.00') && str_contains($sql, 'T005_Liberou_Credito_Desconto = 15.00') && str_contains($sql, 'T005_Liberou_Credito_Prazo_Medio = 28.0000'), 'valor, desconto e prazo liberados: ' . $sql);
exigir(str_contains($sql, 'T005_Liberou_D024_Id = 56162') && str_contains($sql, 'T005A_Liberou_Credito_Portador = 4') && str_contains($sql, "T005_Flag_Status = '6'"), 'cliente e portador liberados, so se ainda na fila: ' . $sql);
exigir(str_contains($sql, "'Liberou crédito. Falta o vendedor liberar para expedição'") && end($banco->passos) === 'COMMIT', 'o historico da liberacao: ' . $sql);

// Da segunda em diante: vai ao statusInicialPedido (1) e daí à Separação.
$banco = $naFila('1');
[, $liberou] = pedirJson('fin', 'analisecredito', 'comando/liberarMarcados', post: array('chaves' => array('9')), envio: true, permissoes: array(39), banco: $banco, hardness: array('C031' => array('statusInicialPedido' => '1')));
$sql = implode("\n", $banco->passos);
exigir(($liberou['ok'] ?? false) === true && str_contains($sql, "T005_Flag_Status = '1'") && str_contains($sql, 'Enviado para separação'), 'a reanalise segue para a expedicao: ' . $sql);
exigir(str_contains(implode("\n", $banco->consultas), 'SELECT T005_Id, T005_Flag_Status, T005_Nome_Status FROM T005'), 'e passa pela separacao');

// Cliente em pré-cadastro não libera.
$banco = $naFila('0', 'S');
[, $recusa] = pedirJson('fin', 'analisecredito', 'comando/liberarMarcados', post: array('chaves' => array('9')), envio: true, permissoes: array(39), banco: $banco);
exigir(($recusa['ok'] ?? true) === false && str_contains($recusa['geral'] ?? '', 'pré-cadastro') && $banco->passos === array(), 'pre-cadastro nao libera: ' . json_encode($recusa));

// Não liberar: sem motivo não grava; com motivo, status 9 sem '' em coluna numérica.
$banco = $naFila();
[, $recusa] = pedirJson('fin', 'analisecredito', 'comando/naoLiberarMarcados', post: array('chaves' => array('9'), 'motivo' => ' '), envio: true, permissoes: array(39), banco: $banco);
exigir(($recusa['ok'] ?? true) === false && $banco->passos === array(), 'sem motivo nao grava');
$banco = $naFila();
[, $negou] = pedirJson('fin', 'analisecredito', 'comando/naoLiberarMarcados', post: array('chaves' => array('9'), 'motivo' => 'Limite estourado'), envio: true, permissoes: array(39), banco: $banco);
$sql = implode("\n", $banco->passos);
exigir(($negou['ok'] ?? false) === true && str_contains($sql, "T005_Flag_Status = '9'") && str_contains($sql, "T005_Flag_Primeira_Liberacao_Credito = '1'"), 'nao liberar: status 9: ' . $sql);
exigir(str_contains($sql, 'T005_Flag_Aguardar_Liberacao = 0') && str_contains($sql, 'T005_Liberou_Credito_Desconto = NULL') && !str_contains($sql, "= ''"), 'sem vazio em coluna numerica: ' . $sql);
exigir(str_contains($sql, 'Crédito não liberado na primeira análise. Motivo: Limite estourado'), 'o motivo vai para o historico: ' . $sql);

// Devolver ao vendedor e Aguardar.
$banco = $naFila();
pedirJson('fin', 'analisecredito', 'comando/devolverMarcados', post: array('chaves' => array('9')), envio: true, permissoes: array(39), banco: $banco);
$sql = implode("\n", $banco->passos);
exigir(str_contains($sql, "T005_Flag_Status = '0'") && str_contains($sql, "T005_Flag_Reenviado_Almoxarifado = 'S'") && str_contains($sql, 'Devolveu ao vendedor'), 'devolver: ' . $sql);
$banco = $naFila();
pedirJson('fin', 'analisecredito', 'comando/aguardarMarcados', post: array('chaves' => array('9')), envio: true, permissoes: array(39), banco: $banco);
exigir(str_contains(implode("\n", $banco->passos), 'T005_Flag_Aguardar_Liberacao = IF(T005_Flag_Aguardar_Liberacao = 1, 2, 1)'), 'aguardar alterna');

// Fora da fila: não grava.
$banco = new BancoFalso();
[, $fora] = pedirJson('fin', 'analisecredito', 'comando/liberarMarcados', post: array('chaves' => array('9')), envio: true, permissoes: array(39), banco: $banco);
exigir(($fora['ok'] ?? true) === false && $banco->passos === array(), 'fora da fila nao libera');

// Aba Notas (fin007grid03, a Análise de Crédito (Nota) do legado): as notas da empresa retidas
// para análise (T007_Flag_Analise_Credito 1), com a situação do cliente.
[$status] = pedirJson('fin', 'analisecredito', 'lista/notas', 'pagina=1', permissoes: array(35));
exigir($status === 403, 'sem a C029 39 nao le a aba notas');
exigir((new Fx\Prog\Fin\Analisecredito\Tela())->abasDaLista() === array('notas' => 'Notas'), 'a aba notas ao lado da fila');
$banco = (new BancoFalso())->quando('LIMIT', array(array('T007_Id' => '70', 'D024_Id' => '56162', 'T007_Numero_Nota_Fiscal' => '1234')));
[$status, $notas] = pedirJson('fin', 'analisecredito', 'lista/notas', 'pagina=1', permissoes: array(39), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir($status === 200, 'a aba notas responde: ' . $status . ' ' . json_encode($notas));
exigir(str_contains($sql, 'T007_C004_Id = 3') && str_contains($sql, "T007_Flag_Analise_Credito = '1'"), 'as notas da empresa em analise: ' . $sql);
exigir(str_contains($sql, 'T002_D024_Id = T007_D024_Id') && str_contains($sql, 'FROM T118'), 'vencido e a vencer do cliente da nota, forma de pagamento da nota: ' . $sql);
exigir(array_column($notas['colunas'], 'rotulo') === array('NF', 'Emissão', 'Razão social', 'ABC', 'Classe', 'Valor da nota', 'Vencido', 'A vencer', 'Limite', 'Forma de pagamento', 'Observação financeira', 'Vendedor'), 'as colunas do fin007grid03: ' . json_encode(array_column($notas['colunas'], 'rotulo')));
exigir(array_column($notas['filtros'], 'rotulo') === array('NF', 'Emissão', 'Razão social', 'Nome fantasia', 'Curva ABC', 'Valor da nota', 'Limite', 'Vendedor'), 'os filtros do fin007grid03: ' . json_encode(array_column($notas['filtros'], 'rotulo')));
exigir(($notas['linhas'][0]['chave'] ?? '') === '70' && ($notas['linhas'][0]['abre'] ?? '') === '56162', 'a linha e a nota e abre o cliente: ' . json_encode($notas['linhas'][0] ?? null));
exigir(array_column($notas['comandos'], 'nome') === array('liberarNotas', 'naoLiberarNotas'), 'os comandos da aba notas: ' . json_encode(array_column($notas['comandos'], 'nome')));

// Liberar e Não liberar: pedem confirmação, como o dialogConfirm do legado, e gravam 2 ou 3 (grid_func-ajax.php:88-104).
$emAnalise = static fn (): BancoFalso => (new BancoFalso())->quando('SELECT T007_Id FROM T007', array(array('T007_Id' => '70')));
$banco = $emAnalise();
[, $pergunta] = pedirJson('fin', 'analisecredito', 'comando/liberarNotas', post: array('chaves' => array('70'), 'aba' => 'notas'), envio: true, permissoes: array(39), banco: $banco);
exigir(($pergunta['confirmar'] ?? '') !== '' && $banco->passos === array(), 'liberar pergunta antes: ' . json_encode($pergunta));
foreach (array('liberarNotas' => '2', 'naoLiberarNotas' => '3') as $comando => $marca) {
    $banco = $emAnalise();
    [, $foi] = pedirJson('fin', 'analisecredito', 'comando/' . $comando, post: array('chaves' => array('70'), 'aba' => 'notas', 'confirmado' => 'S'), envio: true, permissoes: array(39), banco: $banco);
    $passos = implode("\n", $banco->passos);
    exigir(($foi['ok'] ?? false) === true && str_contains($passos, "UPDATE T007 SET T007_Flag_Analise_Credito = " . $marca . " WHERE T007_Id = 70 AND T007_Flag_Analise_Credito = '1'"), $comando . ' grava ' . $marca . ': ' . json_encode($foi) . ' ' . $passos);
}
$banco = new BancoFalso();
[, $fora] = pedirJson('fin', 'analisecredito', 'comando/liberarNotas', post: array('chaves' => array('70'), 'aba' => 'notas', 'confirmado' => 'S'), envio: true, permissoes: array(39), banco: $banco);
exigir(($fora['ok'] ?? true) === false && $banco->passos === array(), 'nota fora da analise nao libera: ' . json_encode($fora));
$banco = $emAnalise();
[, $semPermissao] = pedirJson('fin', 'analisecredito', 'comando/liberarNotas', post: array('chaves' => array('70'), 'aba' => 'notas', 'confirmado' => 'S'), envio: true, permissoes: array(35), banco: $banco);
exigir(($semPermissao['ok'] ?? null) !== true && $banco->passos === array(), 'sem a 39 nao libera nota');

// O clique na nota abre o cliente na janela do limite (o extrato do fin/limites), sem editar a nota.
$banco = (new BancoFalso())->quando('FROM D024', array(array('D024_Id' => '56162', 'D024_Nome_Empresa' => 'ACME LTDA', 'D024_Valor_Limite' => '1000', 'Aberto' => '300', 'Vencido' => '0')));
[$status, $cliente] = pedirJson('fin', 'analisecredito', 'consulta/cliente', 'id=56162', permissoes: array(39), banco: $banco);
exigir($status === 200 && ($cliente['nome'] ?? '') === 'ACME LTDA' && ($cliente['saldo'] ?? '') !== '', 'a janela do cliente: ' . json_encode($cliente));

// O menu: a Análise de Crédito (Nota) do Hardness sai; ACN e fin007Nota abrem a aba notas.
$fonte = require dirname(__DIR__) . '/menu/entradas.php';
foreach ($fonte as $entrada) {
    exigir(!str_contains((string) ($entrada['legado'] ?? ''), "menuId('fin007Nota')") && ($entrada['codigo'] ?? '') !== 'ACN', 'a analise de credito da nota saiu do menu');
}
foreach (array('ACN', 'FIN007NOTA', 'fin007Nota') as $codigo) {
    $foi = \Fx\Framework\Rota\Ir::resolver($fonte, $codigo, static fn (): ?string => null);
    exigir(($foi['dados']['tela'] ?? '') === 'fin/analisecredito' && ($foi['dados']['aba'] ?? '') === 'notas', "o Ir para $codigo abre a aba notas: " . json_encode($foi['dados'] ?? null));
}

echo "ok\n";
