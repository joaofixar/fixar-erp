<?php

// comex/03: a Análise PO (imp/poanalise) e o status da PO por comando (imp/po): enviar, aprovar, negar, cancelar e a
// aprovada que muda de valor. No Hardness, IMP005.php:28 e 2360-2769.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Acesso\Fonte;
use Fx\Framework\Seguranca\Acesso;
use Fx\Prog\Imp\Po\Status;
use Fx\Prog\Imp\Poanalise\Analise;

$limites = static fn (string $po, string $mes = '100000'): array => array(array('C007_Id' => '7', 'C007_Primeiro_Nome' => 'EU', 'C007_Valor_Maximo_PO' => $po,
    'C007_Valor_Maximo_PO_Mes' => $mes, 'C007_Valor_Maximo_PO_Fornecedor' => '100000', 'C007_Valor_Maximo_PO_Dia' => '100000'));
$situacao = static fn (string $status, array $mais = array()): array => array($mais + array('T295_Flag_Status' => $status, 'T295_Valor_Total' => '87.00', 'T295_Liberou_Alcada_Valor_Total' => '0.00', 'DIs' => '0'));
// A PO 50 é da empresa 3 e está em análise; a 51 não está na fila de ninguém daqui.
$base = static function (array $antes = array()) use ($limites, $situacao): BancoFalso {
    $banco = new BancoFalso(array(array('existe' => '1')));
    foreach ($antes as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco
        ->quando("'fx_po_calculo", array())
        ->quando("T295_Id = '51'", array())
        ->quando("'fx_po_situacao'", $situacao('1'))
        ->quando("'fx_po_alcada'", array(array('T295_Valor_Total' => '87', 'T295_Liberou_Alcada_Valor_Total' => '0.00', 'T295_D024_Id' => '9', 'C007_Id' => '20', 'C007_Primeiro_Nome' => 'ANA', 'C007_C007_Id' => '30',
            'C007_Valor_Maximo_PO' => '0', 'C007_Valor_Maximo_PO_Mes' => '0', 'C007_Valor_Maximo_PO_Fornecedor' => '0', 'C007_Valor_Maximo_PO_Dia' => '0')))
        ->quando("FROM C007 WHERE C007_Id = '30'", array(array('C007_Id' => '30', 'C007_Primeiro_Nome' => 'BIA') + $limites('0')[0]))
        ->quando("'fx_po_limites'", $limites('1000'))
        ->quando("'fx_po_totais'", array(array('mes' => '0', 'fornecedor' => '0', 'dia' => '0')))
        ->quando("'fx_sem_limite'", array());
};
$analise = static fn (string $caminho = '', array $post = array(), ?BancoFalso $banco = null, array $permissoes = array(255)): array
    => pedirJson('imp', 'poanalise', $caminho, '', $post, $post !== array(), $permissoes, $banco ?? $base());
$marcada = array('chaves' => array('50'));
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);

// Sem a permissão da Análise PO (255), a fila, o quadro e os comandos são recusados: a 261 é da PO.
foreach (array(array(''), array('inspetor/50'), array('comando/aprovar', $marcada), array('comando/negar', $marcada + array('motivo' => 'CARO'))) as $pedido) {
    [$status, , $banco] = $analise($pedido[0], $pedido[1] ?? array(), null, array(49, 261));
    exigir($status === 403 && $banco->passos === array(), 'sem a C029 255 recusa ' . $pedido[0] . ': ' . $status);
}

// A fila: as POs em análise da empresa, as que a pessoa comprou e as dos compradores que supervisiona.
[$status, $fila, $banco] = $analise();
$sql = $banco->ultima('LIMIT');
exigir($status === 200 && str_contains($sql, 'T295_Flag_Status = 1') && str_contains($sql, 'T295_C004_Id = 3') && str_contains($sql, 'T295_C007_Id = 7 OR comprador.C007_C007_Id = 7'), 'a fila: ' . $status . $sql);
foreach (array('Emissão', 'Fornecedor', 'Purchase Order', 'Status', 'Total ME', 'Comprador', 'Supervisor', 'Alçada') as $rotulo) {
    exigir(in_array($rotulo, array_column($fila['colunas'], 'rotulo'), true), 'falta a coluna ' . $rotulo);
}

// O quadro: o valor da PO ao lado dos quatro limites.
[$status, $quadro] = $analise('inspetor/50', array(), $base(array('T295_Flag_Status = 1' => array(array('T295_Id' => '50')))));
$secoes = array_column($quadro['secoes'] ?? array(), null, 'titulo');
exigir($status === 200 && isset($secoes['Alçada'], $secoes['Comprador ANA'], $secoes['Você EU'])
    && array_column($secoes['Você EU']['linhas'], 'rotulo') === array('PO', 'Mês', 'Fornecedor no mês', 'Dia')
    && $secoes['Você EU']['linhas'][0]['valor'] === '87,00 de 1.000,00', 'o quadro: ' . json_encode($quadro, JSON_UNESCAPED_UNICODE));

// Aprovar guarda quem, quando e o valor, e a PO passa a contar como OC.
[, $resposta, $banco] = $analise('comando/aprovar', $marcada);
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, "T295_Flag_Status = 3") && str_contains($texto, "T295_Flag_Status_Liberacao = '2'") && str_contains($texto, 'T295_Liberou_Alcada_C007_Id = 7')
    && str_contains($texto, 'T295_Liberou_Alcada_Data = NOW()') && str_contains($texto, 'T295_Liberou_Alcada_Valor_Total = T295_Valor_Total') && str_contains($texto, "T295_Liberou_Alcada_Observacao_Nao_Liberado = ''"), 'aprova: ' . json_encode($resposta) . $texto);
exigir(strpos($texto, 'T295_Flag_Status = 3') < strpos($texto, 'D009_Quantidade_OC_3') && strpos($texto, 'D009_Quantidade_OC_3') < strpos($texto, 'COMMIT') && str_contains($texto, "T295_Flag_Alcada = 'D'"), 'a alçada gravada e a OC no fim: ' . $texto);
exigir(str_contains(substr($texto, (int) strpos($texto, 'COMMIT')), 'INSERT INTO T162'), 'a aprovação fica na auditoria: ' . $texto);
exigir(str_contains($banco->ultima("'fx_po_situacao'"), 'FOR UPDATE'), 'a PO fica travada enquanto se confere o limite');

// Acima do limite, por PO ou somando o mês, o servidor recusa; sem limite preenchido também.
foreach (array('por PO' => array("'fx_po_limites'" => $limites('50')), 'no mês' => array("'fx_po_limites'" => $limites('100', '1000'), "'fx_po_totais'" => array(array('mes' => '950', 'fornecedor' => '0', 'dia' => '0'))), 'vazio' => array("'fx_po_limites'" => $limites('0'))) as $caso => $antes) {
    [, $resposta, $banco] = $analise('comando/aprovar', $marcada, $base($antes));
    exigir(($resposta['ok'] ?? true) === false && str_contains((string) ($resposta['geral'] ?? ''), 'passa dos seus limites') && !str_contains($passos($banco), 'T295_Flag_Status = 3') && str_contains($passos($banco), "T295_Flag_Alcada = 'D'") && end($banco->passos) === 'COMMIT', 'acima do limite ' . $caso . ': ' . json_encode($resposta));
}
// Quem tem a permissão da PO sem limite aprova; a da ordem de compra não serve.
$virada = static function (array $mais = array()) use ($base, $limites): BancoFalso {
    Acesso::registrar(new Fonte());
    return $base($mais + array("'fx_po_limites'" => $limites('0'), 'fx_acesso_estado' => array(array('valor' => 'fx')), 'SELECT administrador FROM fx_usuario' => array(array('administrador' => '0'))));
};
[, $resposta] = $analise('comando/aprovar', $marcada, $virada(array("p.permissao = 'compras.oc.sem_limite'" => array(array('1' => '1')))));
exigir(($resposta['ok'] ?? true) === false, 'a permissão da OC não aprova PO: ' . json_encode($resposta));
[, $resposta] = $analise('comando/aprovar', $marcada, $virada(array("p.permissao = 'comex.po.sem_limite'" => array(array('1' => '1')))));
exigir(($resposta['ok'] ?? false) === true, 'sem limite aprova: ' . json_encode($resposta));

// Negar pede o motivo.
[, $resposta, $banco] = $analise('comando/negar', $marcada + array('motivo' => '  '));
exigir(($resposta['erros']['motivo'] ?? '') === Analise::SEM_MOTIVO && $banco->passos === array(), 'sem motivo: ' . json_encode($resposta));
[, $resposta, $banco] = $analise('comando/negar', $marcada + array('motivo' => "CARO D'AGUA"));
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, 'T295_Flag_Status = 2') && str_contains($texto, "T295_Flag_Status_Liberacao = '3'") && str_contains($texto, "CARO D\\'AGUA") && str_contains($texto, 'T295_Liberou_Alcada_C007_Id = 7'), 'nega: ' . $texto);

// A PO fora da fila, e a que saiu da análise enquanto a tela estava aberta.
foreach (array('aprovar', 'negar') as $comando) {
    [, $resposta, $banco] = $analise('comando/' . $comando, array('chaves' => array('51'), 'motivo' => 'X'));
    exigir(($resposta['ok'] ?? true) === false && $banco->passos === array(), $comando . ' fora da fila: ' . json_encode($resposta));
    [, $resposta, $banco] = $analise('comando/' . $comando, $marcada + array('motivo' => 'X'), $base(array("'fx_po_situacao'" => $situacao('3'))));
    exigir(($resposta['geral'] ?? '') === 'PO 50: ' . Analise::FORA_DA_ANALISE && !str_contains($passos($banco), 'UPDATE'), $comando . ' fora da análise: ' . json_encode($resposta));
}
$banco = $base();
$banco->recusar = array('T295_Flag_Status = 3');
[, $resposta] = $analise('comando/aprovar', $marcada, $banco);
exigir(($resposta['ok'] ?? true) === false && end($banco->passos) === 'ROLLBACK', 'a falha desfaz tudo: ' . json_encode($banco->passos));

// Na ficha da PO: enviar para análise e cancelar, conforme o status.
$po = static fn (string $caminho, string $query = '', array $post = array(), ?BancoFalso $banco = null, array $permissoes = array(261)): array
    => pedirJson('imp', 'po', $caminho, $query, $post, $post !== array(), $permissoes, $banco ?? $base());
$em = static fn (string $status, array $mais = array()): BancoFalso => $base(array("'fx_po_situacao'" => $situacao($status, $mais)));
$casos = array('0' => array('enviar', 'cancelar'), '1' => array(), '2' => array('enviar', 'cancelar'), '3' => array(), '4' => array(), '5' => array(), '6' => array());
foreach ($casos as $status => $aceitos) {
    $aprovada = array('T295_Liberou_Alcada_Valor_Total' => '87.00');
    [, $ficha] = $po('form', 'acaoId=50', array(), $em((string) $status, $aprovada));
    $permitidos = array_filter(array_column($ficha['comandos'] ?? array(), 'permitido', 'nome'), static fn (mixed $p): bool => ($p['permitido'] ?? false) === true);
    exigir(array_values(array_intersect(array_keys($permitidos), array('enviar', 'cancelar'))) === $aceitos, 'os comandos do status ' . $status . ': ' . json_encode($ficha['comandos'] ?? null));
    foreach (array('enviar' => Status::FORA_DO_ENVIO, 'cancelar' => Status::FORA_DO_CANCELAMENTO) as $comando => $recusa) {
        [, $resposta, $banco] = $po('comando/' . $comando, '', array('chave' => '50'), $em((string) $status, $aprovada));
        $aceita = in_array($comando, $aceitos, true);
        exigir(($resposta['ok'] ?? null) === $aceita && ($aceita || (($resposta['geral'] ?? '') === $recusa && !str_contains($passos($banco), 'UPDATE'))), $comando . ' no status ' . $status . ': ' . json_encode($resposta));
    }
}
[, , $banco] = $po('comando/enviar', '', array('chave' => '50'), $em('0'));
$texto = $passos($banco);
exigir(str_contains($texto, "T295_Flag_Status_Liberacao = '1'") && str_contains($texto, 'T295_Flag_Status = 1') && str_contains($texto, "T295_Flag_Alcada = 'D'") && str_contains($texto, 'Comprador ANA: passa de PO, Mês, Fornecedor no mês, Dia'), 'enviar grava a alçada: ' . $texto);
[, , $banco] = $po('comando/cancelar', '', array('chave' => '50'), $em('2'));
exigir(str_contains($passos($banco), "T295_Flag_Cancelado = 'S'") && str_contains($passos($banco), 'T295_Flag_Status = 6'), 'cancela: ' . $passos($banco));
// A negada que já teve D.I. é compra em andamento.
[, $resposta] = $po('comando/cancelar', '', array('chave' => '50'), $em('2', array('DIs' => '1')));
exigir(($resposta['geral'] ?? '') === Status::COM_DI, 'com D.I. não cancela: ' . json_encode($resposta));
// A aprovada que o Hardness deixou com outro valor também se envia.
[, $resposta] = $po('comando/enviar', '', array('chave' => '50'), $em('3', array('T295_Liberou_Alcada_Valor_Total' => '80.00')));
exigir(($resposta['ok'] ?? false) === true, 'a aprovada com outro valor se envia: ' . json_encode($resposta));
foreach (array('enviar', 'cancelar') as $comando) {
    [, $resposta, $banco] = $po('comando/' . $comando, '', array('chave' => '51'), $base(array("T295_Id = '51'" => array())));
    exigir(($resposta['ok'] ?? true) === false && $banco->passos === array(), $comando . ' de outra empresa: ' . json_encode($resposta));
    [$status] = $po('comando/' . $comando, '', array('chave' => '50'), null, array(255));
    exigir($status === 403, $comando . ' sem a C029 261: ' . $status);
}

// Mudar o item muda o total: a aprovada volta para análise, sai das aprovadas e deixa de contar como OC.
$volta = implode("\n", Status::refazer('50'));
exigir(str_contains($volta, 'IF(NOT (T295_Valor_Total <=> T295_Liberou_Alcada_Valor_Total), 1,') && str_contains($volta, "T295_Flag_Status_Liberacao = '1'")
    && strrpos($volta, 'T295_Flag_Status = ') < strpos($volta, 'D009_Quantidade_OC_3'), 'a aprovada que muda de valor: ' . $volta);
// Excluir a D.I. devolve o saldo, mas não aprova a PO que está em análise.
$devolve = implode("\n", Fx\Prog\Imp\Di\Regras::devolverAPo('T055_T075_Id', '5'));
exigir(str_contains($devolve, 'IF(NOT (T295_Valor_Total <=> T295_Liberou_Alcada_Valor_Total), 1,') && str_contains($devolve, 'AND T295_Flag_Status IN (3, 4, 5)'), 'a D.I. excluída só mexe na PO aprovada, e com o valor aprovado: ' . $devolve);

// O menu e o Ir para: APO e o antigo identificador.
$menu = array_column(require dirname(__DIR__) . '/menu/entradas.php', null, 'codigo');
exigir(($menu['APO']['tela'] ?? '') === 'imp/poanalise' && $menu['APO']['c029'] === 255 && $menu['APO']['sinonimos'] === array('IMP003_') && !isset($menu['APO']['legado']), 'o menu Análise PO: ' . json_encode($menu['APO']));
exigir(isset($menu['IMP']['legado']), 'a Importação continua no Hardness');

echo "ok\n";
