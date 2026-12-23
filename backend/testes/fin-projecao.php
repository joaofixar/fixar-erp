<?php

// Projeção Orçamentária (fin/projecao, fin009 do legado, C029 150): a projeção por conta e mês
// (T018) contra o realizado, o valor e o grupo DRE editáveis, o Confirmado, o Recalcular
// (FIN009::FIN009RecalculaProjecao) e o Abrir conta, que leva à ficha do plano de contas.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Ir;

[$status] = pedirJson('fin', 'projecao', '', 'pagina=1', permissoes: array(35));
exigir($status === 403, 'sem a C029 150 nao le');

$banco = new BancoFalso();
[$status, $lista] = pedirJson('fin', 'projecao', '', 'pagina=1', permissoes: array(150), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, 'FROM T018') && str_contains($sql, 'D014_Id = T018_D014_Id') && str_contains($sql, "T018_C004_Id = '3'"), 'a projeção da empresa: ' . $sql);
exigir(array_column($lista['colunas'] ?? array(), 'rotulo') === array('Ano', 'Mês', 'Dia', 'DRE', 'Grupo', 'Conta', 'Tipo', 'Valor projetado', 'Confirmado', 'A receber', 'Recebido', 'A pagar', 'Pago', '(+)/(-)', 'Pagamento único', 'Saldo projetado'), 'as colunas do fin009GridProjecaoOrcamentaria: ' . json_encode(array_column($lista['colunas'] ?? array(), 'rotulo')));
exigir(array_column($lista['filtros'] ?? array(), 'rotulo') === array('Ano', 'Mês'), 'os filtros: ' . json_encode($lista['filtros'] ?? null));
$editaveis = array_keys(array_filter(array_column($lista['colunas'], 'editavel', 'id')));
$banco = (new BancoFalso())->quando('LIMIT', array(array('T018_Id' => '41', 'T018_Ano' => '2026', 'D014_Grupo_DRE' => '2', 'T018_Flag_Confirmado' => 'S')));
[, $comDre] = pedirJson('fin', 'projecao', '', 'pagina=1', permissoes: array(150), banco: $banco);
$posicao = array_search('D014_Grupo_DRE', array_column($comDre['colunas'], 'id'), true);
exigir(($comDre['linhas'][0]['celulas'][$posicao] ?? '') === '2-Despesas administrativas', 'a escolha mostra o rótulo: ' . json_encode($comDre['linhas'] ?? null));
exigir(count(array_intersect(array('T018_Valor', 'D014_Grupo_DRE', 'T018_Flag_Confirmado'), $editaveis)) === 3, 'valor, DRE e confirmado editáveis: ' . json_encode($lista['colunas']));
exigir(array_column($lista['comandos'] ?? array(), 'nome') === array('recalcularProjecao', 'abrirConta'), 'os comandos: ' . json_encode(array_column($lista['comandos'] ?? array(), 'nome')));

$linha = static fn (): BancoFalso => (new BancoFalso())
    ->quando("T018_Id = '41' AND T018_C004_Id", array(array('T018_Id' => '41', 'T018_D014_Id' => '12')))
    ->quando('T018_Id', array(array('T018_Id' => '41', 'T018_Valor' => '1500.00', 'D014_Grupo_DRE' => '2', 'T018_Flag_Confirmado' => 'S')));

// O valor projetado grava na T018 e marca o Confirmado, como o atualizaFlagConfirmado do legado.
$banco = $linha();
[, $r] = pedirJson('fin', 'projecao', 'celula', post: array('chave' => '41', 'campo' => 'T018_Valor', 'valor' => '1.500,00'), envio: true, permissoes: array(150), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($r['ok'] ?? null) === true && str_contains($passos, "UPDATE T018 SET T018_Valor = '1500.00'") && str_contains($passos, "T018_Flag_Confirmado = IF(T018_Valor = 0, 'N', 'S') WHERE T018_Id = '41'"), 'o valor grava e confirma: ' . json_encode($r) . $passos);

// O grupo DRE é da conta (D014), como no legado: grava pela ligação, sem mexer no Confirmado.
$banco = $linha();
[, $r] = pedirJson('fin', 'projecao', 'celula', post: array('chave' => '41', 'campo' => 'D014_Grupo_DRE', 'valor' => '2'), envio: true, permissoes: array(150), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($r['ok'] ?? null) === true && str_contains($passos, 'INNER JOIN D014 ON D014_Id = T018_D014_Id') && str_contains($passos, "D014_Grupo_DRE = '2' WHERE T018_Id = '41'") && !str_contains($passos, 'T018_Flag_Confirmado'), 'o DRE grava na conta: ' . $passos);
exigir(($r['celula'] ?? '') === '2-Despesas administrativas' && str_contains($banco->ultima('SELECT D014_Grupo_DRE'), 'JOIN D014'), 'a célula do DRE relê pela ligação: ' . json_encode($r));

// O Confirmado é a marca da linha.
$banco = $linha();
[, $r] = pedirJson('fin', 'projecao', 'celula', post: array('chave' => '41', 'campo' => 'T018_Flag_Confirmado', 'valor' => 'N'), envio: true, permissoes: array(150), banco: $banco);
$passos = implode("\n", $banco->passos);
exigir(($r['ok'] ?? null) === true && str_contains($passos, "T018_Flag_Confirmado = 'N'") && !str_contains($passos, 'IF(T018_Valor = 0'), 'o confirmado grava como veio: ' . $passos);

// Linha de outra empresa não grava.
$banco = new BancoFalso();
[, $r] = pedirJson('fin', 'projecao', 'celula', post: array('chave' => '41', 'campo' => 'T018_Valor', 'valor' => '10'), envio: true, permissoes: array(150), banco: $banco);
exigir(($r['ok'] ?? null) !== true && $banco->passos === array(), 'a projeção de outra empresa não grava');

// Recalcular: ano anterior, atual e seguinte, mês a mês, uma transação por mês.
$banco = (new BancoFalso())->quando('AS Anterior', array(array('T018_Id' => '41', 'Anterior' => '900.00'), array('T018_Id' => '42', 'Anterior' => null)));
[, $r] = pedirJson('fin', 'projecao', 'comando/recalcularProjecao', post: array(), envio: true, permissoes: array(150), banco: $banco);
$passos = implode("\n", $banco->passos);
$ano = (int) date('Y');
exigir(($r['ok'] ?? null) === true, 'recalcula: ' . json_encode($r));
exigir(substr_count($passos, 'COMMIT') === 36, 'um mês por transação, 36 meses: ' . substr_count($passos, 'COMMIT'));
exigir(str_contains($passos, "UPDATE T018 SET T018_Valor = '900.00' WHERE T018_Id IN ('41')") && str_contains($passos, "UPDATE T018 SET T018_Valor = '0.00' WHERE T018_Id IN ('42')"), 'o não confirmado recebe o último confirmado: ' . $passos);
$anterior = $banco->ultima('AS Anterior');
exigir(str_contains($anterior, "T018_Flag_Confirmado = 'S'") && str_contains($anterior, "IFNULL(a.T018_Flag_Confirmado, '') <> 'S'") && str_contains($anterior, "a.T018_Ano = '" . ($ano + 1) . "' AND a.T018_Mes = '12'"), 'a leitura do confirmado anterior: ' . $anterior);
exigir(str_contains($passos, "WHERE NOT EXISTS (SELECT 1 FROM T018 WHERE T018_D014_Id = D014_Id AND T018_Ano") && !str_contains($passos, 'D014_D014_Id'), 'a conta sem linha no mês ganha uma: ' . $passos);
exigir(str_contains($passos, "UPDATE T018 SET T018_Valor_Receber") && !str_contains($passos, 'UPDATE T018 INNER JOIN'), 'o realizado em UPDATE de tabela única, para o saldo ler o recém-gravado');
foreach (array('INSERT INTO T018', 'UPDATE T015 INNER JOIN T018', 'UPDATE T002 INNER JOIN T018', 'UPDATE T019 INNER JOIN T018', "T018_lancado(T018_C004_Id, T018_D014_Id, T018_Mes, T018_Ano, 'E')", "T018_lancado_banco(T018_C004_Id, T018_D014_Id, T018_Mes, T018_Ano, 'S')", "WHERE T018_C004_Id = '3' AND T018_Ano = '" . ($ano - 1) . "' AND T018_Mes = '01'", "WHERE T018_C004_Id = '3' AND T018_Ano = '" . ($ano + 1) . "' AND T018_Mes = '12'", "IF((SELECT D014_Flag_Tipo FROM D014 WHERE D014_Id = T018_D014_Id) = 'PG'") as $trecho) {
    exigir(str_contains($passos, $trecho), 'o recálculo tem ' . $trecho . ': ' . substr($passos, 0, 3000));
}
$banco = new BancoFalso();
$banco->recusar = array('UPDATE T015');
[, $r] = pedirJson('fin', 'projecao', 'comando/recalcularProjecao', post: array(), envio: true, permissoes: array(150), banco: $banco);
exigir(($r['ok'] ?? null) !== true && str_contains((string) ($r['geral'] ?? ''), '01/' . ($ano - 1)) && in_array('ROLLBACK', $banco->passos, true), 'a falha desfaz o mês e diz qual: ' . json_encode($r));

// Abrir conta: a ficha do plano de contas que já existe.
$banco = (new BancoFalso())->quando('SELECT T018_D014_Id', array(array('T018_D014_Id' => '12')))->quando('SELECT T018_Id FROM T018', array(array('T018_Id' => '41')));
[, $r] = pedirJson('fin', 'projecao', 'comando/abrirConta', post: array('aba' => '', 'chaves' => array('41')), envio: true, permissoes: array(150), banco: $banco);
exigir(($r['abrir'] ?? null) === array('chave' => '12', 'titulo' => 'Plano de contas 12', 'rota' => '/fx/cad/plano/'), 'abre a conta no plano de contas: ' . json_encode($r));

// Ticket 08: as abas Por grupo e Por mês resumem a T018; Lançamentos é a tela fin/projecaolancamentos.
exigir((new Fx\Prog\Fin\Projecao\Tela())->abasDaLista() === array('grupo' => 'Por grupo', 'mes' => 'Por mês', 'lancamentos' => array('rotulo' => 'Lançamentos', 'tela' => 'fin/projecaolancamentos')), 'as abas da projeção');

$banco = new BancoFalso();
[$status, $grupo] = pedirJson('fin', 'projecao', 'lista/grupo', 'pagina=1', permissoes: array(150), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, "T018_C004_Id = '3'") && str_contains($sql, 'GROUP BY T018_Ano, T018_Mes, D032_Id'), 'por grupo, da empresa: ' . $sql);
exigir(array_column($grupo['colunas'], 'rotulo') === array('Ano', 'Mês', 'Grupo', 'Projeção entrada', 'A receber', 'Recebido', 'Saldo projeção entrada', 'Projeção saída', 'A pagar', 'Pago', 'Saldo projeção saída', 'Resultado projetado', 'Resultado realizado', 'Projeção despesas'), 'as colunas do fin009GridProjecaoOrcamentariaGrupo: ' . json_encode(array_column($grupo['colunas'], 'rotulo')));
exigir(str_contains($sql, "SUM(IF(D014_Flag_Tipo = 'PG' AND T018_Valor > 0, T018_Valor, 0))") && str_contains($sql, 'SUM(T018_Valor_Recebido) - SUM(T018_Valor_Pago)'), 'as somas do legado: ' . $sql);

$banco = new BancoFalso();
[$status, $mes] = pedirJson('fin', 'projecao', 'lista/mes', 'pagina=1', permissoes: array(150), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, "T018_C004_Id = '3'") && str_contains($sql, 'GROUP BY T018_Ano, T018_Mes'), 'por mês, da empresa: ' . $sql);
exigir(array_column($mes['colunas'], 'rotulo') === array('Ano', 'Mês', 'Projeção entrada', 'A receber', 'Recebido', 'Saldo projeção entrada', 'Projeção saída', 'A pagar', 'Pago', 'Saldo projeção saída', 'Lucro projetado', 'Lucro realizado', 'Valor projetado'), 'as colunas do fin009GridProjecaoOrcamentariaMes: ' . json_encode(array_column($mes['colunas'], 'rotulo')));
exigir(array_filter(array_column($grupo['colunas'] + $mes['colunas'], 'editavel')) === array(), 'os resumos não se editam');

[$status] = pedirJson('fin', 'projecaolancamentos', '', 'pagina=1', permissoes: array(35));
exigir($status === 403, 'os lançamentos pedem a C029 150');
$banco = new BancoFalso();
[$status, $lancamentos] = pedirJson('fin', 'projecaolancamentos', '', 'pagina=1', permissoes: array(150), banco: $banco);
$sql = $banco->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, 'FROM T019') && !str_contains($sql, "T019_C004_Id = '") && str_contains($sql, 'T216_T019_Id = T019_Id') && str_contains($sql, 'ORDER BY T019_Data_Lancamento DESC, T019_Id DESC'), 'os lançamentos do fin009GridLancamentos: ' . $sql);
exigir(array_column($lancamentos['colunas'], 'rotulo') === array('Empresa', 'Banco', 'Data', 'Conta', 'Descrição', 'Complemento', 'Valor', 'Portador', 'Cliente/Fornecedor', 'Observação', 'Extrato'), 'as colunas dos lançamentos: ' . json_encode(array_column($lancamentos['colunas'], 'rotulo')));
exigir(array_keys(array_filter(array_column($lancamentos['colunas'], 'editavel', 'id'))) === array('T019_D014_Id'), 'só a conta se edita: ' . json_encode($lancamentos['colunas']));

$banco = (new BancoFalso())
    ->quando('SELECT T019_Id FROM T019', array(array('T019_Id' => '77')))
    ->quando('FROM D014', array(array('D014_Id' => '12', 'D014_SubConta' => 'ALUGUEL')))
    ->quando('T019_Id', array(array('T019_Id' => '77', 'T019_D014_Id' => '12')));
[, $r] = pedirJson('fin', 'projecaolancamentos', 'celula', post: array('chave' => '77', 'campo' => 'T019_D014_Id', 'valor' => '12'), envio: true, permissoes: array(150), banco: $banco);
exigir(($r['ok'] ?? null) === true && str_contains(implode("\n", $banco->passos), "UPDATE T019 SET T019_D014_Id = '12' WHERE T019_Id = '77'"), 'a conta do lançamento grava: ' . json_encode($r) . implode("\n", $banco->passos));
$banco = new BancoFalso();
[, $r] = pedirJson('fin', 'projecaolancamentos', 'celula', post: array('chave' => '77', 'campo' => 'T019_D014_Id', 'valor' => '12'), envio: true, permissoes: array(150), banco: $banco);
exigir(($r['ok'] ?? null) !== true && $banco->passos === array(), 'o lançamento que não existe não grava');

// As travas da T019 (configuracoes/T019.php:22-28): conciliado e C029 271, na célula e no editar todos.
$comConciliado = static fn (array|false $trava): BancoFalso => (new BancoFalso())
    ->quando('SELECT T019_Conciliado', static fn (): array|false => $trava)
    ->quando('SELECT T019_Id FROM T019', array(array('T019_Id' => '77')))
    ->quando('FROM D014', array(array('D014_Id' => '12', 'D014_SubConta' => 'ALUGUEL')))
    ->quando('T019_Id', array(array('T019_Id' => '77', 'T019_D014_Id' => '12')));
foreach (array(
    'conciliado' => array(array(array('T019_Conciliado' => '1')), array(150), 'Lançamento já conciliado.'),
    'C029 271' => array(array(array('T019_Conciliado' => '0')), array(150, 271), 'A ação 271 está marcada no seu perfil: não permitir alterar lançamentos.'),
    'leitura que falha' => array(false, array(150), 'Não foi possível conferir se o lançamento está conciliado.'),
) as $caso => [$trava, $permissoes, $motivo]) {
    $banco = $comConciliado($trava);
    [, $r] = pedirJson('fin', 'projecaolancamentos', 'celula', post: array('chave' => '77', 'campo' => 'T019_D014_Id', 'valor' => '12'), envio: true, permissoes: $permissoes, banco: $banco);
    exigir(($r['ok'] ?? null) === false && ($r['erro'] ?? '') === $motivo && $banco->passos === array(), "$caso não troca a conta: " . json_encode($r));
    $banco = $comConciliado($trava);
    [, $r] = pedirJson('fin', 'projecaolancamentos', 'coluna', post: array('campo' => 'T019_D014_Id', 'valor' => '12'), envio: true, permissoes: $permissoes, banco: $banco);
    exigir(($r['recusadas'][0]['erro'] ?? '') === $motivo && $banco->passos === array('ROLLBACK'), "$caso não troca a conta no editar todos: " . json_encode($r) . json_encode($banco->passos));
}

// Trocar a conta refaz o realizado da conta nova no mês (configuracoes/T019.php:71-84, FIN009CalculaProjecao), sem tocar no valor projetado.
$banco = $comConciliado(array(array('T019_Conciliado' => '0')));
[, $r] = pedirJson('fin', 'projecaolancamentos', 'celula', post: array('chave' => '77', 'campo' => 'T019_D014_Id', 'valor' => '12'), envio: true, permissoes: array(150), banco: $banco);
$passos = $banco->passos;
exigir(($r['ok'] ?? null) === true && str_starts_with($passos[0], "UPDATE T019 SET T019_D014_Id = '12'") && ($passos[4] ?? '') === 'COMMIT', 'a projeção se refaz na transação da troca: ' . json_encode($passos));
exigir(str_starts_with($passos[1], 'INSERT INTO T018') && str_contains($passos[1], "T019_D014_Id, 0, '3' FROM T019") && str_contains($passos[1], 'NOT EXISTS'), 'a conta sem linha no mês ganha uma, com zero: ' . $passos[1]);
exigir(str_starts_with($passos[2], 'UPDATE T019 INNER JOIN T018') && str_contains($passos[2], 'IFNULL(T019_T018_Id, 0) <= 0') && str_contains($passos[2], "T019_C004_Id = '3'"), 'o lançamento sem projeção aponta para ela: ' . $passos[2]);
exigir(str_starts_with($passos[3], 'UPDATE T018 SET T018_Valor_Receber') && str_contains($passos[3], "WHERE T018_C004_Id = '3' AND (T018_D014_Id, T018_Ano, T018_Mes) = (SELECT") && !str_contains($passos[3], 'SET T018_Valor ='), 'o realizado da conta e do mês: ' . $passos[3]);
foreach (array(1, 2, 3) as $i) {
    exigir(str_contains($passos[$i], "T019_Id = '77' AND IFNULL(T019_T002_Id, 0) <= 0"), 'o lançamento de título a receber não refaz a projeção: ' . $passos[$i]);
}
$banco = $comConciliado(array(array('T019_Conciliado' => '0')));
$banco->recusar = array('UPDATE T018');
[, $r] = pedirJson('fin', 'projecaolancamentos', 'celula', post: array('chave' => '77', 'campo' => 'T019_D014_Id', 'valor' => '12'), envio: true, permissoes: array(150), banco: $banco);
exigir(($r['ok'] ?? null) === false && end($banco->passos) === 'ROLLBACK' && !in_array('COMMIT', $banco->passos, true), 'a projeção que falha desfaz a troca: ' . json_encode($r) . json_encode($banco->passos));

$menu = require dirname(__DIR__) . '/menu/entradas.php';
$prj = array_values(array_filter($menu, static fn (array $e): bool => ($e['codigo'] ?? '') === 'PRJ'));
exigir(count($prj) === 1 && ($prj[0]['tela'] ?? '') === 'fin/projecao' && !isset($prj[0]['legado']) && $prj[0]['c029'] === 150, 'o menu abre a tela nova');
foreach (array('PRJ', 'fin009') as $codigo) {
    exigir((Ir::resolver($menu, $codigo, static fn () => null)['dados']['tela'] ?? '') === 'fin/projecao', 'Ir para ' . $codigo);
}

echo "ok\n";
