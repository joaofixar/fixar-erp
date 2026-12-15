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

echo "ok\n";
