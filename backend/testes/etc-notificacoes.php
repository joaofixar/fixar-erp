<?php

// As notificações do framework (docs/adr/0060): as tabelas batem com infra/banco/notificacoes.sql,
// a vigia vira as marcas dos documentos em notificação (e apaga a marca junto), e a tela
// etc/notificacoes lê e marca só a caixa de quem está na sessão.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Notificacoes\Caixa;
use Fx\Dominio\Notificacoes\Estrutura;
use Fx\Dominio\Notificacoes\Filas;
use Fx\Dominio\Notificacoes\Tipos;
use Fx\Dominio\Notificacoes\Vigia;
use Fx\Framework\Contexto;

// --- Estrutura: o mesmo DDL no arquivo da subida do banco e no código.
$arquivo = (string) file_get_contents(dirname(__DIR__, 2) . '/infra/banco/notificacoes.sql');
$normal = static fn (string $sql): string => trim((string) preg_replace('/\s+/', ' ', $sql));
foreach (Estrutura::TABELAS as $ddl) {
    exigir(str_contains($normal($arquivo), $normal($ddl) . ';'), 'infra/banco/notificacoes.sql tem o mesmo DDL: ' . substr($ddl, 0, 60));
}
exigir(substr_count($arquivo, 'CREATE TABLE') === count(Estrutura::TABELAS), 'nenhuma tabela a mais no arquivo');
foreach (array('docker-compose.yml', 'infra/docker/db/Dockerfile', 'infra/docker/db/subir.sh', 'infra/banco/subir-com-rotinas.sh') as $subida) {
    exigir(str_contains((string) file_get_contents(dirname(__DIR__, 2) . '/' . $subida), 'notificacoes'), $subida . ' aplica as notificações');
}

// --- Tipos: cada um tem assunto conhecido e padrões de tela/windows.
foreach (Tipos::LISTA as $tipo => $dados) {
    exigir(isset(Tipos::ASSUNTOS[$dados['assunto']]), $tipo . ' tem assunto conhecido');
    exigir(is_bool($dados['tela']) && is_bool($dados['windows']), $tipo . ' tem padrões');
}
exigir(Tipos::LISTA[Tipos::ESTOQUE_PARCIAL]['tela'] === false, 'estoque parcial não aparece na tela por padrão');

// --- Vigia.
$pedido = static fn (array $extra): array => $extra + array(
    'id' => '595240', 'empresa' => '3', 'vendedor' => '236', 'total' => '3240.5', 'cliente' => 'ACME', 'agiu' => '0', 'quem' => 'BRUNO', 'motivo' => '',
);
$banco = (new BancoFalso())
    ->quando('GET_LOCK', array(array('ok' => '1')))
    ->quando('FROM fx_notificacao_vigia', array(array('recente' => '0')))
    ->quando('T003_Flag_Notificacao_Liberacao IN', array())
    ->quando('T005_Flag_Notificacao_Liberacao IN', array(
        $pedido(array('marca' => 'S')),
        $pedido(array('id' => '595241', 'marca' => 'N', 'motivo' => 'Desconto alto')),
        $pedido(array('id' => '595242', 'marca' => 'S', 'agiu' => '236')),
    ))
    ->quando('T005_Flag_Notificacao_Financeiro IN', array())
    ->quando("T005_Flag_Notificacao_Estoque = 'S'", array(
        $pedido(array('id' => '595250', 'marca' => 'S', 'itens' => '3', 'cobertos' => '3')),
        $pedido(array('id' => '595251', 'marca' => 'S', 'itens' => '4', 'cobertos' => '2')),
        $pedido(array('id' => '595252', 'marca' => 'S', 'itens' => '2', 'cobertos' => '0')),
    ));
$gerou = Vigia::rodar($banco);
exigir($gerou === 4, 'aprovado, negado, estoque cheio e parcial (a auto-aprovação e o sem saldo não avisam): ' . $gerou);
$insercoes = array_values(array_filter($banco->passos, static fn (string $sql): bool => str_contains($sql, 'INSERT INTO fx_notificacao (')));
exigir(count($insercoes) === 4, 'quatro notificações gravadas');
exigir(str_contains($insercoes[0], "'pedido_aprovado'") && str_contains($insercoes[0], "'236'") && str_contains($insercoes[0], 'PED 595240'), 'pedido aprovado vai ao vendedor e abre o pedido: ' . $insercoes[0]);
exigir(str_contains($insercoes[1], "'pedido_negado'") && str_contains($insercoes[1], 'Desconto alto'), 'negado leva o motivo');
exigir(str_contains($insercoes[2], "'estoque_chegou'") && str_contains($insercoes[2], 'já pode liberar'), 'estoque cheio diz que já pode liberar');
foreach ($insercoes as $insercao) {
    exigir(!str_contains($insercao, '"comando"'), 'a notificação só abre o documento, sem ação de comando: ' . $insercao);
}
exigir(str_contains($insercoes[3], "'estoque_parcial'") && str_contains($insercoes[3], '2 de 4'), 'estoque parcial diz quantos');
$marcas = implode("\n", $banco->passos);
foreach (array('595240', '595241', '595242') as $id) {
    exigir(str_contains($marcas, "T005_Flag_Notificacao_Liberacao = '' WHERE T005_Id = '" . $id . "'"), 'a marca do ' . $id . ' sai');
}
foreach (array('595250', '595251', '595252') as $id) {
    exigir(str_contains($marcas, "T005_Flag_Notificacao_Estoque = 'N' WHERE T005_Id = '" . $id . "'"), 'a marca de estoque do ' . $id . ' sai');
}
exigir(substr_count($marcas, 'COMMIT') === 5, 'cada aviso entra junto com a marca apagada (5 transações)');
exigir(str_contains($banco->ultima("T005_Flag_Notificacao_Estoque = 'S'"), 'IN (' . Vigia::LIBERAVEIS . ')'), 'estoque só para pedido que ainda pode ser liberado');

// A primeira passada (sem relógio) grava como lidas: o histórico não vira enxurrada de avisos.
$primeira = (new BancoFalso())
    ->quando('GET_LOCK', array(array('ok' => '1')))
    ->quando('FROM fx_notificacao_vigia', array())
    ->quando('T005_Flag_Notificacao_Liberacao IN', array($pedido(array('marca' => 'S'))))
    ->quando('Flag_Notificacao', array());
Vigia::rodar($primeira);
$insercao = implode("\n", array_filter($primeira->passos, static fn (string $sql): bool => str_contains($sql, 'INSERT INTO fx_notificacao (')));
exigir(str_contains($insercao, 'NOW()') || preg_match("/'\d{4}-\d\d-\d\d \d\d:\d\d:\d\d'/", $insercao) === 1, 'na primeira passada a notificação nasce lida: ' . $insercao);

// Passada recente ou outro processo com a trava: não faz nada.
$recente = (new BancoFalso())->quando('GET_LOCK', array(array('ok' => '1')))->quando('FROM fx_notificacao_vigia', array(array('recente' => '1')));
exigir(Vigia::rodar($recente) === 0 && $recente->ultima('T005') === '', 'passada recente não lê os documentos');
$travada = (new BancoFalso())->quando('GET_LOCK', array(array('ok' => '0')));
exigir(Vigia::rodar($travada) === 0 && $travada->ultima('FROM fx_notificacao_vigia') === '', 'sem a trava não roda');

// --- Tela etc/notificacoes: só a caixa de quem está na sessão.
$linha = array(
    'id' => '9', 'tipo' => 'pedido_aprovado', 'titulo' => 'Pedido 595240 aprovado', 'detalhe' => 'ACME', 'documento' => 'pedido', 'numero' => '595240',
    'acoes' => '[{"rotulo":"Abrir","tipo":"abrir","ir":"PED 595240"}]', 'criada_em' => '2026-12-16 10:00:00', 'lida_em' => null,
);
$tela = (new BancoFalso())
    ->quando('GET_LOCK', array(array('ok' => '0')))
    ->quando('MAX(id)', array(array('nao_lidas' => '2', 'ultima' => '9')))
    ->quando('FROM fx_notificacao', array($linha));
[$status, $resumo] = pedirJson('etc', 'notificacoes', 'consulta/resumo', 'desde=5', banco: $tela, usuario: 236);
exigir($status === 200 && $resumo['naoLidas'] === 2 && $resumo['ultima'] === 9 && $resumo['empresa'] === 3, 'resumo com não lidas, última e empresa: ' . json_encode($resumo));
exigir(count($resumo['novas']) === 1 && $resumo['novas'][0]['acoes'][0]['ir'] === 'PED 595240' && $resumo['novas'][0]['assunto'] === Tipos::APROVACOES, 'as novas vêm prontas para o aviso');
$sql = $tela->ultima('id > ');
exigir(str_contains($sql, 'usuario = 236') || str_contains($sql, "usuario = '236'"), 'só a caixa do usuário da sessão: ' . $sql);
exigir(str_contains($sql, 'empresa = 3') || str_contains($sql, "empresa = '3'"), 'e da empresa atual');

[$status, $lista] = pedirJson('etc', 'notificacoes', 'consulta/lista', 'aba=todas&assunto=estoque%27', banco: $tela, usuario: 236);
exigir($status === 200 && $lista['mais'] === false && isset($lista['assuntos'][Tipos::ESTOQUE]), 'a lista abre');
exigir(!str_contains(implode("\n", $tela->consultas), "estoque'"), 'assunto inválido não chega ao SQL');

$marcar = (new BancoFalso())->quando('MAX(id)', array(array('nao_lidas' => '0', 'ultima' => '9')));
[$status, $resposta] = pedirJson('etc', 'notificacoes', 'comando/lidas', post: array('chaves' => array('9', '10 OR 1')), envio: true, banco: $marcar, usuario: 236);
$update = implode("\n", array_filter($marcar->passos, static fn (string $s): bool => str_contains($s, 'UPDATE fx_notificacao')));
exigir($status === 200 && ($resposta['ok'] ?? false) === true && $resposta['naoLidas'] === 0, 'marcar lida devolve o resumo: ' . json_encode($resposta));
exigir(str_contains($update, '9') && !str_contains($update, 'OR 1'), 'só chaves numéricas: ' . $update);
exigir(str_contains($update, '236'), 'marca só na caixa de quem pediu');

[$status, $prefs] = pedirJson('etc', 'notificacoes', 'consulta/preferencias', banco: new BancoFalso(), usuario: 236);
$filas = array_filter(Tipos::LISTA, static fn (array $dados): bool => isset($dados['permissao']));
exigir($status === 200 && count($prefs['tipos']) === count(Tipos::LISTA) - count($filas), 'sem permissão, as preferências não mostram as filas: ' . count($prefs['tipos']));
[, $prefs] = pedirJson('etc', 'notificacoes', 'consulta/preferencias', permissoes: array(17, 18, 20, 39, 99), banco: new BancoFalso(), usuario: 236);
exigir(count($prefs['tipos']) === count(Tipos::LISTA), 'com as permissões, todos os tipos: ' . count($prefs['tipos']));
$grava = (new BancoFalso())->quando('MAX(id)', array(array('nao_lidas' => '0', 'ultima' => '0')));
pedirJson('etc', 'notificacoes', 'comando/preferencias', post: array('preferencias' => array('estoque_parcial' => array('tela' => '1', 'windows' => '0'), 'inventado' => array('tela' => '1'))), envio: true, banco: $grava, usuario: 236);
$gravou = implode("\n", $grava->passos);
exigir(str_contains($gravou, 'estoque_parcial') && !str_contains($gravou, 'inventado'), 'grava só tipos conhecidos: ' . $gravou);

[, $semSessao] = pedirJson('etc', 'notificacoes', 'consulta/resumo', banco: new BancoFalso(), usuario: 0);
exigir(isset($semSessao['erro']) && !isset($semSessao['naoLidas']), 'sem usuário na sessão não lê caixa nenhuma: ' . json_encode($semSessao));

exigir(Caixa::POR_PAGINA === 30, 'página de 30');


// --- Devolução: o pedido que voltou ao vendedor avisa e marca a devolução como lida.
$devolvido = (new BancoFalso())
    ->quando('GET_LOCK', array(array('ok' => '1')))
    ->quando('FROM fx_notificacao_vigia', array(array('recente' => '0')))
    ->quando("T005_Flag_Reenviado_Almoxarifado = 'S'", array($pedido(array('id' => '595260', 'marca' => 'N'))))
    ->quando('Flag_Notificacao', array());
exigir(Vigia::rodar($devolvido) === 1, 'o pedido devolvido avisa o vendedor');
$passos = implode("\n", $devolvido->passos);
exigir(str_contains($passos, "'pedido_devolvido'") && str_contains($passos, 'voltou para você') && str_contains($passos, 'PED 595260'), 'aviso de devolução abre o pedido: ' . $passos);
exigir(str_contains($passos, "T005_Flag_Reenviado_Almoxarifado_Lido = 'S' WHERE T005_Id = '595260'"), 'a devolução fica lida');
exigir(str_contains($devolvido->ultima("T005_Flag_Reenviado_Almoxarifado = 'S'"), "IN ('', '0', '14', '15')"), 'só o pedido que segue com o vendedor (pendente, aprovado, negado)');

// --- Filas: cada documento na fila vira notificação para quem pode; o que saiu da fila some.
$naFila = static fn (string $id): array => array('id' => $id, 'total' => '1500', 'cliente' => 'ACME', 'vendedor' => 'ANA');
$banco = (new BancoFalso())
    ->quando('FROM fx_notificacao_vigia', array(array('recente' => '0')))
    ->quando('SELECT id, tipo, numero FROM fx_notificacao', array(
        array('id' => '50', 'tipo' => 'fila_credito', 'numero' => '595270'),
        array('id' => '51', 'tipo' => 'fila_credito', 'numero' => '595271'),
        array('id' => '52', 'tipo' => 'fila_emitir', 'numero' => '595280'),
    ))
    ->quando("T005_Flag_Status = '6'", array($naFila('595270'), $naFila('595272')));
$contexto = new Contexto(banco: $banco, empresa: 3, usuario: 40, permissoes: array(39));
$entraram = Filas::sincronizar($contexto);
$passos = implode("\n", $banco->passos);
exigir($entraram === 1, 'entra só o que chegou à fila: ' . $entraram);
exigir(str_contains($passos, "'fila_credito'") && str_contains($passos, 'Pedido 595272 entrou na análise de crédito') && str_contains($passos, 'ACR 595272'), 'aviso da fila abre o pedido na análise: ' . $passos);
exigir(str_contains($passos, 'R$ 1.500,00') && str_contains($passos, 'vendedor ANA'), 'detalhe com cliente, valor e vendedor');
exigir(str_contains($passos, 'DELETE FROM fx_notificacao WHERE usuario = 40 AND id IN (51)') && str_contains($passos, 'DELETE FROM fx_notificacao WHERE usuario = 40 AND id IN (52)'), 'sai o que alguém tratou (51) e a fila sem permissão (52): ' . $passos);
$sqlCredito = $banco->ultima("T005_Flag_Status = '6'");
exigir(str_contains($sqlCredito, 'T005_C004_Id = 3') && str_contains($sqlCredito, 'T005_Flag_Aguardar_Liberacao'), 'crédito da empresa, sem os pedidos em Aguardar: ' . $sqlCredito);
exigir($banco->ultima("T005_Flag_Status = '3'") === '' && $banco->ultima("T003_Flag_Status_Liberacao") === '', 'sem permissão, a fila nem é lida');

// Primeira sincronização da pessoa: entra como lida.
$primeira = (new BancoFalso())
    ->quando('FROM fx_notificacao_vigia', array())
    ->quando('SELECT id, tipo, numero FROM fx_notificacao', array())
    ->quando("T005_Flag_Status = '3'", array($naFila('595290')));
Filas::sincronizar(new Contexto(banco: $primeira, empresa: 3, usuario: 40, permissoes: array(17)));
$insercao = implode("\n", array_filter($primeira->passos, static fn (string $sql): bool => str_contains($sql, 'INSERT INTO fx_notificacao (')));
exigir(str_contains($insercao, 'EMI 595290') && str_contains($insercao, 'NOW()'), 'a fila que já existia entra lida: ' . $insercao);

// A análise segue a alçada de quem vê; a sincronização respeita o intervalo.
$alcada = (new BancoFalso())
    ->quando('FROM fx_notificacao_vigia', array(array('recente' => '0')))
    ->quando('C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'S')))
    ->quando('SELECT id, tipo, numero FROM fx_notificacao', array());
$consultas = Filas::consultas(new Contexto(banco: $alcada, empresa: 3, usuario: 40, permissoes: array(18, 99)));
exigir(str_contains((string) $consultas[Tipos::FILA_ORCAMENTO], "T003_Flag_Alcada = 'S'") && str_contains((string) $consultas[Tipos::FILA_PEDIDO], "T005_Flag_Status = '13'"), 'orçamento e pedido na alçada da pessoa');
exigir($consultas[Tipos::FILA_CREDITO] === null && $consultas[Tipos::FILA_COLETA] === null, 'sem 39 e 20, sem crédito nem coleta');
$recente = (new BancoFalso())->quando('FROM fx_notificacao_vigia', array(array('recente' => '1')));
exigir(Filas::sincronizar(new Contexto(banco: $recente, empresa: 3, usuario: 40, permissoes: array(39))) === 0 && $recente->ultima('T005') === '', 'sincronização recente não lê as filas');
