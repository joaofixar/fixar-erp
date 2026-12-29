<?php

// comex/08: a entrada da D.I. no estoque e o custo (imp/di, comandos estoque e custo), do imp007Finalizar e do
// imp003AtualizarCusto do Hardness (IMP003.php:1145-1460).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Comex\CustoDaImportacao;
use Fx\Prog\Imp\Di\Regras;

// A D.I. 90 da empresa 3, já calculada, com os itens da rotina do Hardness. A 91 é de outra empresa.
$caso = array_column(json_decode((string) file_get_contents(__DIR__ . '/dados/custo-da-importacao.json'), true), null, 'nome')['rateio base 1 por custo'];
$calculado = CustoDaImportacao::calcular($caso['di'], $caso['itens'], $caso['despesas']);
$porId = array_column($caso['itens'], null, 'T055_Id');
$gravados = array();
foreach ($calculado['itens'] as $id => $colunas) {
    $gravados[] = $colunas + $porId[$id];
}
$ids = array_column($gravados, 'T055_Id');
$itens = array_map(static fn (array $i): array => array('T055_Id' => (string) $i['T055_Id'], 'T055_D009_Id' => '900', 'T055_Codigo_Produto' => 'P' . $i['T055_Id'], 'T055_Descricao_Produto' => 'PARAFUSO',
    'T055_Quantidade' => '3.00000', 'T055_T066_Id' => '44', 'T055A_Data_Validade' => '0000-00-00', 'D001A_Flag_Validade' => 'N', 'D001_Flag_Produto_Serie' => 'N', 'D009_C004_Id' => '3', 'D009_D049_Id' => '70',
    'T066_D004_Id' => '12', 'T066_D009_Id' => '900', 'T066_Quantidade_Estoque' => '0', 'T066A_Data_Validade' => null, 'D006_Codigo_CFOP' => '3.102',
    'D006_Flag_Atualiza_Custo' => 'S', 'Lancado' => '0'), $gravados);
$com = static fn (array $troca, int $qual = 0): array => array_replace($itens, array($qual => $troca + $itens[$qual]));

/** @param array{di?: array, itens?: list<array>, notas?: list<array>, velho?: bool, lancados?: string} $troca */
$base = static function (array $troca = array()) use ($caso, $gravados, $itens): BancoFalso {
    $di = ($troca['di'] ?? array()) + array('T075_Id' => '90', 'T075_Numero_DI' => '2600012345', 'Estoque' => null, 'D006_Codigo_CFOP' => '3.102', 'D006_Flag_Estoque' => 'N');
    return (new BancoFalso(array(array('existe' => '1')), '700'))
        ->quando("T075_Id = '91'", array())
        ->quando("'fx_di_estoque_di'", array($di))
        ->quando("'fx_di_estoque_itens'", $troca['itens'] ?? $itens)
        ->quando("'fx_di_estoque_travas'", array_map(static fn (array $i): array => array('T055_Id' => $i['T055_Id'], 'T055_D009_Id' => $i['T055_D009_Id']), $troca['itens'] ?? $itens))
        ->quando("'fx_di_estoque_historico'", array(array('Linhas' => $troca['lancados'] ?? '2', 'Atualizam' => $troca['atualizam'] ?? '2')))
        ->quando("'fx_di_estoque_produtos'", array(array('T055_D009_Id' => '900')))
        ->quando("'fx_di_estoque_pedidos'", array(array('T005_Id' => '610')))
        ->quando("'fx_di_nota_existente'", $troca['notas'] ?? array())
        ->quando('SELECT * FROM T075', array($caso['di']))
        ->quando('SELECT * FROM T055', ($troca['velho'] ?? false) ? $caso['itens'] : $gravados)
        ->quando('SELECT * FROM T168', $caso['despesas'])
        // O histórico do produto 900: a entrada que acabou de entrar.
        ->quando('SELECT D009_Id, IFNULL(D009A_Id, 0)', array(array('D009_Id' => '900', 'D009A_Id' => '5')))
        ->quando('T001_Quantidado_Saldo_Locacao, T001_Estoque_Locacao, D004_Flag', array(array('T001_Id' => '700', 'T001_Quantidade' => '3', 'T001_Flag_Operacao' => 'E', 'T001_Flag_Atualiza_Custo' => 'S', 'T001_Quantidade_Saldo' => '0',
            'T001_Valor_Custo_Unitario' => '12.5', 'T001_Valor_Custo_Medio_Unitario' => '0', 'T001_T066_Id' => '44', 'T001_Flag_MMF' => 'N', 'T001_Data_Lancamento' => date('Y-m-d'), 'Preco' => '12.5', 'T001_Valor_ST_Unitario' => '0',
            'Mes' => date('Yn'), 'T001_Valor_Custo_Mes_Anterior' => '0', 'T001_Valor_Custo_Medio_Mes_Anterior' => '0', 'T001_Quantidade_Saldo_Mes_Anterior' => '0', 'T001_Quantidado_Saldo_Locacao' => '0', 'T001_Estoque_Locacao' => '',
            'D004_Flag_Somar_Estoque_Fisico' => 'S')))
        ->quando("'fx_recalculo_saldo'", array(array('Saldo' => '3', 'D049_D001_Id' => '80', 'OC' => '0', 'OP' => '0')))
        ->quando("'fx_recalculo", array())
        ->quando('D009_Data_Atualizacao_Preco_Tabela', array(array('D009_Id' => '900', 'D009_Quantidade_Estoque' => '3', 'D049_Flag_Tipo' => 'RV')))
        ->quando("AND T001_Flag_Atualiza_Custo = 'S'", array(array('T001_Valor_Custo_Medio_Unitario' => '12.5', 'T001_Valor_Custo_Unitario' => '12.5', 'T001_Data_Lancamento' => date('Y-m-d'))))
        ->quando('T005_Flag_Notificacao_Estoque', array())
        ->quando('SELECT T006_T005_Id FROM T006', array())
        ->quando("'fx_estatistica_produto'", array(array('D009_Quantidade_Estoque' => '3', 'D009_Quantidade_Estoque_Liquido' => '3', 'D009_Meses_MMF' => '6', 'D009_Meses_Compra' => '3',
            'D009_Meses_Reposicao' => '1', 'D049_Quantidade_Minima_Compra' => '0', 'D009_Quantidade_OC' => '0', 'D049_Quantidade_Embalagem_Compra' => '1', 'D009_Quantidade_Minima_Estoque' => '0')))
        ->quando("'fx_estatistica_consumo'", array(array('Frequencia' => '0', 'Consumo' => '0', 'Clientes' => '0', 'Meses' => '0')))
        ->quando("'fx_estatistica_orcado'", array(array('Quantidade' => '0')))
        ->quando("'fx_estatistica", array());
};
$recusando = static function (string $trecho, array $troca = array()) use ($base): BancoFalso {
    $banco = $base($troca);
    $banco->recusar = array($trecho);
    return $banco;
};
$pede = static fn (string $comando, ?BancoFalso $banco = null, string $confirmado = 'S', string $chave = '90', array $c031 = array(), array $permissoes = array(49)): array
    => pedirJson('imp', 'di', 'comando/' . $comando, '', array('chave' => $chave, 'confirmado' => $confirmado), true, $permissoes, $banco ?? $base(), array('C031' => $c031 + array('DIUsarBotaoEntradaEstoque' => 'S')));
$ficha = static fn (BancoFalso $banco, array $c031 = array('DIUsarBotaoEntradaEstoque' => 'S')): array
    => array_column(pedirJson('imp', 'di', 'form', 'acaoId=90', permissoes: array(49), banco: $banco, hardness: array('C031' => $c031))[1]['comandos'] ?? array(), null, 'nome');
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);
$gravou = static fn (BancoFalso $banco, string $trecho): string => implode("\n", preg_grep('/' . preg_quote($trecho, '/') . '/', $banco->passos) ?: array());

// O botão segue a opção "Habilitar botão entrada estoque" (content.php:84), e com a entrada feita diz por que não.
exigir(array_key_exists('estoque', $ficha($base())) && !isset($ficha($base())['estoque']['permitido']['motivo']), 'a ficha tem Entrada no estoque');
exigir(str_contains($ficha($base(), array())['estoque']['permitido']['motivo'] ?? '', 'desligada'), 'sem a opção, o botão diz por que não');
$jaEntrou = $base(array('di' => array('Estoque' => '05/12/2026')));
exigir(str_contains($ficha($jaEntrou)['estoque']['permitido']['motivo'] ?? '', '05/12/2026'), 'com a entrada feita, o botão diz quando');
exigir(!isset($ficha($jaEntrou)['custo']['permitido']['motivo']) && isset($ficha($base(array('lancados' => '0')))['custo']['permitido']['motivo']), 'Atualizar custo só com a D.I. no histórico');

// Pergunta antes, sem gravar.
[, $resposta, $banco] = $pede('estoque', confirmado: '');
exigir(str_contains($resposta['confirmar'] ?? '', 'só acontece uma vez') && $banco->passos === array(), 'pergunta antes: ' . json_encode($resposta));
exigir(!str_contains($resposta['confirmar'], 'outra vez') && !str_contains($resposta['confirmar'], 'não atualiza custo'), 'sem aviso à toa: ' . $resposta['confirmar']);
[, $resposta] = $pede('estoque', $base(array('di' => array('D006_Flag_Estoque' => 'C'), 'itens' => $com(array('D006_Codigo_CFOP' => '3.949', 'D006_Flag_Atualiza_Custo' => 'N')))), '');
exigir(str_contains($resposta['confirmar'], 'entra outra vez') && str_contains($resposta['confirmar'], 'O custo de 1 item não vai') && str_contains($resposta['confirmar'], '3.949'), 'avisa a CFOP que credita e a que não atualiza custo: ' . $resposta['confirmar']);

// A entrada: histórico, custo, saldo, a data e quem deu, numa transação.
[$status, $resposta, $banco] = $pede('estoque');
$sql = $passos($banco);
exigir($status === 200 && ($resposta['ok'] ?? false) === true && $resposta['chave'] === '90', 'a entrada grava: ' . json_encode($resposta));
$historico = $gravou($banco, 'INSERT INTO T001 ');
exigir(str_contains($historico, "CONCAT('IMP-', T055_T075_Id)") && str_contains($historico, 'T055_Valor_Custo_Final_Unitario') && str_contains($historico, "T055_T075_Id = '90'"), 'o histórico leva o custo: ' . $historico);
exigir(preg_match("/UPDATE T066 SET T066_Quantidade_Estoque = '3\.0+' WHERE T066_Id = '44'/", $sql) === 1, 'o saldo da locação: ' . $sql);
exigir(preg_match("/UPDATE D009 SET D009_Valor_Custo_Medio_Unitario = '12\.50+'/", $sql) === 1, 'o custo do cadastro: ' . $sql);
exigir(str_contains($sql, "T075_Data_Estoque = CURDATE(), T075_C007_Id_Finalizou_Estoque = '7'"), 'a data e quem deu a entrada: ' . $sql);
exigir(str_contains($sql, 'UPDATE T006 SET T006_T075_Id = 0'), 'o pedido que esperava a D.I. passa a disputar o estoque: ' . $sql);
exigir(strpos($sql, 'T075_Data_Estoque = CURDATE()') < strpos($sql, 'D009_Quantidade_OC_3'), 'a OC se refaz com a D.I. já no estoque');
exigir(substr_count($sql, 'COMMIT') === 1 && !str_contains($sql, 'ROLLBACK') && strpos($sql, 'COMMIT') > strpos($sql, 'D009_Data_Reprocessa_Historico'), 'uma transação só');
exigir(substr_count($sql, 'D009_Data_Reprocessa_Historico') === 1, 'o produto de dois itens se recalcula uma vez');
exigir(!str_contains($sql, 'INSERT INTO D144') && !str_contains($sql, 'INSERT INTO T066 '), 'sem série nem locação nova à toa');
exigir(str_contains($sql, "D009_Data_Atualizacao_Custo_Fornecedor = '0000-00-00'"), 'sem tabela do fornecedor, a data vazia não derruba a entrada no modo estrito: ' . $sql);
exigir(str_contains($sql, 'INSERT INTO T162'), 'a entrada fica na auditoria');
$lidas = implode("\n", $banco->consultas);
exigir(str_contains($lidas, "FROM T075 WHERE T075_Id = '90' FOR UPDATE"), 'dois cliques fazem fila na D.I.: ' . substr($lidas, 0, 900));

// O produto com número de série ganha um registro por peça (IMP003.php:1319).
[, , $banco] = $pede('estoque', $base(array('itens' => $com(array('D001_Flag_Produto_Serie' => 'S')))));
exigir(substr_count($gravou($banco, 'INSERT INTO D144'), "('70', '" . $ids[0] . "')") === 3, 'uma série por peça: ' . $gravou($banco, 'INSERT INTO D144'));

// O item que já está no histórico não repete série, validade nem locação.
[, $resposta, $banco] = $pede('estoque', $base(array('itens' => $com(array('Lancado' => '1', 'D001_Flag_Produto_Serie' => 'S', 'T055A_Data_Validade' => '2027-05-01', 'T066_Quantidade_Estoque' => '3')))), c031: array('incluirLocacaoAutomaticaItemDiComValidade' => 'S'));
exigir(($resposta['ok'] ?? false) === true && preg_grep('/INSERT INTO (D144|T066A?) /', $banco->passos) === array(), 'o item já lançado fica como está: ' . $passos($banco));

// Falha em qualquer ponto desfaz tudo.
foreach (array('INSERT INTO T001 ', 'UPDATE T066A', 'UPDATE T006', 'T075_Data_Estoque = CURDATE()', 'UPDATE D009 SET D009_Valor_Custo_Medio_Unitario', 'D009_Data_Reprocessa_Historico') as $falha) {
    [, $resposta, $banco] = $pede('estoque', $recusando($falha, array('itens' => $com(array('T055A_Data_Validade' => '2027-05-01')))));
    exigir(($resposta['ok'] ?? null) === false && end($banco->passos) === 'ROLLBACK' && !str_contains($passos($banco), 'INSERT INTO T162'), 'desfaz quando falha ' . $falha . ': ' . json_encode($resposta) . ' ' . json_encode(array_slice($banco->passos, -2)));
}

// As recusas não gravam nada.
$validade = array('T055A_Data_Validade' => '2027-05-01');
$outra = array('T066_Quantidade_Estoque' => '3', 'T066A_Data_Validade' => '2026-05-01');
foreach (array(
    'já no estoque' => array(array('di' => array('Estoque' => '05/12/2026')), 'já deu entrada no estoque em 05/12/2026'),
    'sem itens' => array(array('itens' => array()), 'não tem itens'),
    'sem locação' => array(array('itens' => $com(array('T055_T066_Id' => null))), 'sem locação'),
    'locação sem local' => array(array('itens' => $com(array('T066_D004_Id' => null))), 'sem locação'),
    'locação de outro' => array(array('itens' => $com(array('T066_D009_Id' => '901'))), 'locação é de outro produto'),
    'sem validade' => array(array('itens' => $com(array('D001A_Flag_Validade' => 'S'))), 'sem a data de validade'),
    'validade diferente' => array(array('itens' => $com($validade + $outra)), 'outra validade'),
    'duas validades' => array(array('itens' => array(0 => $validade + $itens[0], 1 => array('T055A_Data_Validade' => '2027-06-01') + $itens[1])), 'a mesma locação com validades diferentes'),
    'sem produto' => array(array('itens' => $com(array('T055_D009_Id' => null, 'D009_C004_Id' => null))), 'sem produto associado'),
    'de outra empresa' => array(array('itens' => $com(array('D009_C004_Id' => '4'))), 'de outra empresa'),
    'cálculo velho' => array(array('velho' => true), 'use Calcular'),
) as $qual => [$troca, $diz]) {
    foreach (array('', 'S') as $confirmado) {
        [, $resposta, $banco] = $pede('estoque', $base($troca), $confirmado);
        exigir(($resposta['ok'] ?? null) === false && str_contains($resposta['geral'] ?? '', $diz) && preg_grep('/INSERT|UPDATE|COMMIT/', $banco->passos) === array(), 'recusa ' . $qual . ': ' . json_encode($resposta, JSON_UNESCAPED_UNICODE));
    }
}
[, $resposta] = $pede('estoque', $base(array('itens' => array(0 => array('T055_T066_Id' => null) + $itens[0], 1 => array('D001A_Flag_Validade' => 'S') + $itens[1]))));
exigir(str_contains($resposta['geral'], 'sem locação') && str_contains($resposta['geral'], 'sem a data de validade'), 'a lista inteira do que falta: ' . $resposta['geral']);
[, $resposta] = $pede('estoque', chave: '91');
exigir($resposta['geral'] === Regras::SEM_DI, 'a D.I. de outra empresa não entra');
[, $resposta, $banco] = $pede('estoque', c031: array('DIUsarBotaoEntradaEstoque' => 'N'));
exigir(($resposta['ok'] ?? null) === false && $banco->passos === array(), 'sem a opção, a rota também recusa');
// Com nota, os valores são os dela (ADR 0073).
[, $resposta] = $pede('estoque', $base(array('velho' => true, 'notas' => array(array('T007_Numero_Nota_Fiscal' => '999', 'T007_Data_Emissao' => '2026-12-10')))));
exigir(($resposta['ok'] ?? false) === true, 'a D.I. com nota entra com o custo dela: ' . json_encode($resposta));

// incluirLocacaoAutomaticaItemDiComValidade = S: a validade diferente ganha locação nova no mesmo local.
$automatica = array('incluirLocacaoAutomaticaItemDiComValidade' => 'S');
[, $resposta, $banco] = $pede('estoque', $base(array('itens' => $com($validade + $outra))), c031: $automatica);
$sql = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && substr_count($sql, 'INSERT INTO T066 ') === 1 && str_contains($sql, "VALUES ('900', '12')") && str_contains($sql, "UPDATE T055 SET T055_T066_Id = '700' WHERE T055_Id = '" . $ids[0] . "'"), 'a locação nova: ' . $sql);
exigir(strpos($sql, 'T055_T066_Id = \'700\'') < strpos($sql, 'INSERT INTO T001 '), 'o histórico já sai na locação nova');
[, , $banco] = $pede('estoque', $base(array('itens' => array(0 => $validade + $itens[0], 1 => array('T055A_Data_Validade' => '2027-06-01') + $itens[1]))), c031: $automatica);
exigir(substr_count($passos($banco), 'INSERT INTO T066 ') === 1, 'duas validades na mesma locação vazia: a primeira fica, a segunda ganha outra');
[, , $banco] = $pede('estoque', $base(array('itens' => array(0 => $validade + $outra + $itens[0], 1 => $validade + $outra + $itens[1]))), c031: $automatica);
exigir(substr_count($passos($banco), 'INSERT INTO T066 ') === 1, 'dois itens com a mesma validade dividem a locação nova');
[, $resposta] = $pede('estoque', $base(array('itens' => $com(array('D001A_Flag_Validade' => 'S')))), c031: $automatica);
exigir(str_contains($resposta['geral'] ?? '', 'sem a data de validade'), 'a opção não dispensa a data (IMP003.php:1188): ' . json_encode($resposta));

// Atualizar custo: a D.I. recalculada depois da entrada leva o custo novo ao histórico e ao cadastro.
[, $resposta, $banco] = $pede('custo', confirmado: '');
exigir(str_contains($resposta['confirmar'] ?? '', 'custo') && $banco->passos === array(), 'pergunta antes do custo: ' . json_encode($resposta));
[, $resposta, $banco] = $pede('custo', $jaEntrou);
$sql = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($sql, 'SET T001_Valor_Custo_Unitario = T055_Valor_Custo_Final_Unitario') && str_contains($sql, 'T075_Data_Atualizacao_Custo = NOW()')
    && str_contains($sql, 'UPDATE D009 SET D009_Valor_Custo_Medio_Unitario') && substr_count($sql, 'COMMIT') === 1, 'atualiza o custo: ' . json_encode($resposta) . $sql);
exigir(!str_contains($sql, 'INSERT INTO T001 ') && !str_contains($sql, 'T075_Data_Estoque'), 'o custo não dá outra entrada');
foreach (array('sem linha de custo' => array(array('atualizam' => '0'), 'não atualiza custo'), 'fora do histórico' => array(array('lancados' => '0'), 'histórico'), 'cálculo velho' => array(array('velho' => true), 'use Calcular')) as $qual => [$troca, $diz]) {
    [, $resposta, $banco] = $pede('custo', $base($troca));
    exigir(str_contains($resposta['geral'] ?? '', $diz) && preg_grep('/UPDATE|COMMIT/', $banco->passos) === array(), 'custo recusa ' . $qual . ': ' . json_encode($resposta));
}
[, $resposta, $banco] = $pede('custo', $recusando('T075_Data_Atualizacao_Custo'));
exigir(($resposta['ok'] ?? null) === false && end($banco->passos) === 'ROLLBACK', 'o custo desfaz quando falha');

echo "imp-di-estoque: ok\n";
