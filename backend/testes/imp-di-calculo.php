<?php

// comex/05: as despesas (imp/didespesas), o pacote e o Calcular da D.I. (imp/di). O esperado do cálculo é o da rotina
// do Hardness, em dados/custo-da-importacao.json (dominio-custo-da-importacao.php).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Imp\Di\Calculo;
use Fx\Prog\Imp\Di\Regras as DaDi;
use Fx\Prog\Imp\Didespesas\Lancamento;
use Fx\Prog\Imp\Didespesas\Regras as DaDespesa;

// A D.I. 90 e a despesa 5 são da empresa 3; a D.I. 91 e a despesa 6, de outra.
$base = static function (array $antes = array()): BancoFalso {
    $banco = new BancoFalso(array(array('existe' => '1')));
    foreach ($antes as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    return $banco
        ->quando("'fx_di_estoque", array())
        ->quando("'fx_di_nota_existente'", array())
        ->quando("T075_Id = '91'", array())
        ->quando("WHERE T168_Id = '6' AND T075_C004_Id", array())
        ->quando('SELECT T075_Modelo_Calculos', array(array('T075_Modelo_Calculos' => '2')))
        ->quando('1 AS fx_situacao', array(array('Nota' => '', 'Estoque' => '')))
        ->quando('INFORMATION_SCHEMA', array())
        ->quando('SHOW COLUMNS', array())
        ->quando('SELECT T155_Id FROM T155', array())
        ->quando('FROM D190 ORDER', array(array('D190_Id' => '4', 'D190_Tipo_Despesa' => 'MARITIMO')))
        ->quando('FROM D192 LEFT JOIN D191', array(array('D191_Descricao_Despesa' => 'FRETE', 'D192_Flag_Tipo' => 'V'), array('D191_Descricao_Despesa' => 'SISCOMEX', 'D192_Flag_Tipo' => 'F')));
};
$di = static fn (string $caminho = '', string $query = '', array $post = array(), bool $envio = false, ?BancoFalso $banco = null, array $permissoes = array(49)): array
    => pedirJson('imp', 'di', $caminho, $query, $post, $envio, $permissoes, $banco ?? $base());
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);

// Lançar, alterar e excluir a despesa pela ficha.
[$status, $ficha] = $di('form', 'acaoId=90');
exigir(in_array('/fx/imp/di/filha/despesas/90/', array_column($ficha['filhas'], 'rota'), true) && in_array('calcular', array_column($ficha['comandos'], 'nome'), true), 'a ficha tem Despesas e Calcular: ' . json_encode($ficha['comandos'] ?? null));
[$status, $lista, $banco] = $di('filha/despesas/90');
exigir($status === 200 && str_contains($banco->ultima('LIMIT'), 'T075_C004_Id = 3') && array_column($lista['comandos'], 'nome') === array('pacote', 'confirmar'), 'as despesas da D.I.: ' . json_encode($lista['comandos'] ?? $lista));
$despesa = array('T168_Descricao' => 'FRETE', 'T168_Data' => '28/12/2026', 'T168_Flag_ME' => 'S', 'T168_Cotacao_ME' => '5,1234', 'T168_Valor' => '1.250,5000', 'T168_Flag_Tipo' => 'V', 'T168_Flag_Base_Rateio' => '1', 'T168_Flag_Soma_Base_II' => 'S', 'T168_T075_Id' => '91');
[, $resposta, $banco] = $di('filha/despesas/90/form', '', $despesa, true, $base(array('AS proxima' => array(array('proxima' => '4')))));
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, "'1250.5000'") && str_contains($texto, "'90'") && !str_contains($texto, "'91'") && str_contains($texto, 'T168_Ordem = 4 WHERE'), 'lança na D.I. da rota, no fim: ' . json_encode($resposta) . $texto);
foreach (array('T168_Descricao', 'T168_Data', 'T168_Flag_ME') as $campo) {
    [, $resposta] = $di('filha/despesas/90/form', '', array($campo => '') + $despesa, true);
    exigir(isset($resposta['erros'][$campo]), $campo . ' é obrigatório (configuracoes/T168.php): ' . json_encode($resposta));
}
$ordem = array('AS di, T168_Ordem' => array(array('di' => '90', 'ordem' => '2')), 'ORDER BY T168_Ordem' => array(array('id' => '7'), array('id' => '8')));
[, $resposta, $banco] = $di('filha/despesas/90/form', 'acaoId=5', $despesa, true, $base($ordem));
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, "T168_Ordem = 1 WHERE T168_Id = '7'") && str_contains($texto, "T168_Ordem = 3 WHERE T168_Id = '8'"), 'as outras se arrumam em volta: ' . json_encode($resposta) . $texto);
$formula = array('T168_Flag_Tipo' => 'F') + $despesa;
[, $resposta] = $di('filha/despesas/90/form', '', $formula, true);
exigir(($resposta['erros']['T168_Flag_Tipo'] ?? '') === DaDespesa::FORMULA, 'fórmula não se lança: ' . json_encode($resposta));
[, $resposta] = $di('filha/despesas/90/form', '', array('T168_Valor_Confirmado' => '10,0000') + $formula, true);
exigir(($resposta['ok'] ?? false) === true, 'fórmula com o valor confirmado vale (ADR 0073): ' . json_encode($resposta));
[, $resposta, $banco] = $di('filha/despesas/90/comando/excluir', '', array('chave' => '5', 'confirmado' => 'S'), true, $base(array('SELECT * FROM T168' => array(array('T168_Id' => '5', 'T168_T075_Id' => '90'))) + $ordem));
exigir(($resposta['ok'] ?? false) === true && str_contains($passos($banco), 'DELETE FROM T168 ') && str_contains($passos($banco), "T168_Ordem = 2 WHERE T168_Id = '8'"), 'exclui e fecha a ordem: ' . json_encode($resposta) . $passos($banco));

// Ordem apagada ou além do fim: a despesa vira a última, sem buraco.
foreach (array(null, '99') as $lugar) {
    [, , $banco] = $di('filha/despesas/90/form', 'acaoId=5', $despesa, true, $base(array('AS di, T168_Ordem' => array(array('di' => '90', 'ordem' => $lugar))) + $ordem));
    exigir(str_contains($passos($banco), "T168_Ordem = 3 WHERE T168_Id = '5'") && str_contains($passos($banco), "T168_Ordem = 2 WHERE T168_Id = '8'"), 'ordem ' . json_encode($lugar) . ': ' . $passos($banco));
}
// Na célula só vem o campo: apagar o confirmado da despesa por fórmula é recusado; mudar a ordem dela, não.
$gravada = static fn (): BancoFalso => $base(array('T168_Flag_Tipo AS tipo' => array(array('tipo' => 'F'))) + $ordem);
$celula = static fn (string $campo, string $valor, BancoFalso $banco): array => $di('filha/despesas/90/celula', '', array('chave' => '5', 'campo' => $campo, 'valor' => $valor), true, $banco);
[, $resposta, $banco] = $celula('T168_Valor_Confirmado', '', $gravada());
exigir(($resposta['erro'] ?? '') === DaDespesa::FORMULA && $banco->passos === array(), 'apagar o confirmado da fórmula: ' . json_encode($resposta));
[, $resposta] = $celula('T168_Ordem', '2', $gravada());
exigir(($resposta['ok'] ?? false) === true, 'a ordem da fórmula muda: ' . json_encode($resposta));

// O pacote copia os valores e avisa das despesas por fórmula.
[, $resposta, $banco] = $di('filha/despesas/90/comando/pacote', '', array('pacote' => '4', 'anteriores' => 'manter'), true);
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($resposta['mensagem'], 'incluídas: 2') && str_contains($resposta['mensagem'], 'SISCOMEX') && !str_contains($resposta['mensagem'], 'FRETE'), 'o pacote entra: ' . json_encode($resposta));
exigir(str_contains($texto, 'INSERT INTO T168 ') && !str_contains($texto, 'DELETE'), 'e as anteriores ficam: ' . $texto);
exigir(preg_match('/INSERT INTO T168 \((.*?)\) SELECT (.*) FROM D192 LEFT JOIN/', $texto, $sql) === 1, 'as colunas do pacote: ' . $texto);
foreach (array('T168_Valor' => 'D192_Valor', 'T168_Flag_ME' => 'D192_Flag_ME', 'T168_Flag_Soma_Custo' => 'D192_Flag_Soma_Custo', 'T168_Flag_Base_Rateio' => 'D192_Flag_Base_Rateio') as $para => $de) {
    exigir(array_search($para, array_reverse(explode(', ', $sql[1])), true) === array_search($de, array_reverse(explode(', ', $sql[2])), true), $de . ' vai para ' . $para);
}
$lancada = array('SELECT * FROM T168' => array(array('T168_Id' => '5', 'T168_T075_Id' => '90', 'T168_Descricao' => 'VELHA')));
$excluir = array('pacote' => '4', 'anteriores' => 'excluir');
[, $resposta, $banco] = $di('filha/despesas/90/comando/pacote', '', $excluir, true, $base($lancada));
exigir(str_contains($resposta['confirmar'] ?? '', '(1)') && $banco->passos === array(), 'pergunta antes de excluir as anteriores: ' . json_encode($resposta));
[, $resposta, $banco] = $di('filha/despesas/90/comando/pacote', '', $excluir + array('confirmado' => 'S'), true, $base($lancada));
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($texto, "DELETE FROM T168 WHERE T168_Id = '5'") && strpos($texto, 'DELETE FROM T168') < strpos($texto, 'INSERT INTO T168 ') && str_contains($texto, 'INSERT INTO T162'), 'exclui as anteriores, com a T162: ' . $texto);
foreach (array(
    array(array('SELECT T155_Id FROM T155' => array(array('T155_Id' => '1'))), '4', 'geral', Lancamento::COM_DOCUMENTO),
    array(array('FROM D192 LEFT JOIN D191' => array()), '4', 'pacote', Lancamento::PACOTE_VAZIO),
    array(array(), '', 'pacote', Lancamento::SEM_PACOTE),
) as [$antes, $pacote, $onde, $motivo]) {
    [, $resposta, $banco] = $di('filha/despesas/90/comando/pacote', '', array('pacote' => $pacote, 'anteriores' => 'excluir'), true, $base($antes));
    exigir(($resposta['geral'] ?? $resposta['erros'][$onde] ?? '') === $motivo && $banco->passos === array(), $motivo . ' ' . json_encode($resposta));
}

// Confirmar: o já confirmado fica, a não ser que se peça a troca.
$lancadas = static fn (array $despesa): array => array('SELECT T168_Descricao, T168_Flag_Tipo' => array($despesa + array('T168_Descricao' => 'FRETE', 'T168_Flag_Tipo' => 'V', 'T168_Flag_ME' => 'S', 'T168_Cotacao_ME' => '5.0000', 'T168_Valor' => '10.0000')));
foreach (array('manter' => true, 'trocar' => false) as $confirmadas => $guarda) {
    [, $resposta, $banco] = $di('filha/despesas/90/comando/confirmar', '', array('confirmadas' => $confirmadas), true, $base($lancadas(array())));
    exigir(($resposta['ok'] ?? false) === true && str_contains($passos($banco), 'UPDATE T168 SET T168_Valor_Confirmado') && str_contains($passos($banco), 'IFNULL(T168_Valor_Confirmado, 0) = 0') === $guarda, $confirmadas . ': ' . $passos($banco));
}
[, $resposta, $banco] = $di('filha/despesas/90/comando/confirmar', '', array(), true, $base($lancadas(array('T168_Cotacao_ME' => '0.0000'))));
exigir(str_contains($resposta['geral'] ?? '', 'cotação da despesa FRETE') && $banco->passos === array(), 'em ME sem cotação não confirma: ' . json_encode($resposta));

// No modelo 1 a conta usa o valor lançado: pacote e confirmação são recusados, em vez de gravar o que ela ignora.
$modelo1 = array('SELECT T075_Modelo_Calculos' => array(array('T075_Modelo_Calculos' => '1')));
foreach (array('pacote', 'confirmar') as $comando) {
    [, $resposta, $banco] = $di('filha/despesas/90/comando/' . $comando, '', array('pacote' => '4'), true, $base($modelo1));
    exigir(($resposta['geral'] ?? '') === Lancamento::SO_MODELO_2 && $banco->passos === array(), $comando . ' no modelo 1: ' . json_encode($resposta));
}
[, $resposta] = $di('filha/despesas/90/form', '', array('T168_Valor_Confirmado' => '10,0000') + $despesa, true, $base($modelo1));
exigir(($resposta['erros']['T168_Valor_Confirmado'] ?? '') === DaDespesa::MODELO_1, 'valor confirmado no modelo 1: ' . json_encode($resposta));

// Calcular grava, item a item, o que a rotina do Hardness gravaria. Nos dois modelos.
$casos = array_column(json_decode((string) file_get_contents(__DIR__ . '/dados/custo-da-importacao.json'), true), null, 'nome');
$daDi = static fn (array $caso): array => array('SELECT * FROM T075' => array($caso['di']), 'SELECT * FROM T055' => $caso['itens'], 'SELECT * FROM T168' => $caso['despesas']);
$modelos = array();
foreach ($casos as $nome => $caso) {
    [, $resposta, $banco] = $di('comando/calcular', '', array('chave' => '90'), true, $base($daDi($caso)));
    exigir(($resposta['ok'] ?? false) === true, $nome . ': ' . json_encode($resposta));
    $gravados = array_values(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'UPDATE T055 ')));
    exigir(count($gravados) === count($caso['itens']), $nome . ': um UPDATE por item');
    foreach ($caso['esperado'] as $i => $esperado) {
        exigir(str_ends_with($gravados[$i], "WHERE T055_Id = '" . $caso['itens'][$i]['T055_Id'] . "' AND T055_T075_Id = '90'"), 'o item da D.I.: ' . $gravados[$i]);
        foreach ($esperado as $coluna => $valor) {
            exigir(preg_match('/\b' . $coluna . " = '([^']*)'/", $gravados[$i], $achado) === 1 && abs((float) $achado[1] - $valor) < 0.0002, $nome . ', ' . $coluna . ': ' . $valor . ' no Hardness, ' . ($achado[1] ?? 'nada') . ' aqui');
        }
    }
    $modelos[$caso['di']['T075_Modelo_Calculos']] = true;
}
exigir(count($modelos) === 2, 'os dois modelos');
$caso = $casos['rateio base 1 por custo'];

// O que não dá para calcular é recusado sem gravar; falha no meio desfaz e religa os gatilhos.
[, $resposta, $banco] = $di('comando/calcular', '', array('chave' => '90'), true, $base(array('SELECT * FROM T168' => array(array('T168_Flag_Tipo' => 'F', 'T168_Descricao' => 'SISCOMEX', 'T168_Flag_Base_Rateio' => '1') + $caso['despesas'][0])) + $daDi($caso)));
exigir(str_contains($resposta['geral'] ?? '', 'SISCOMEX usa fórmula') && !str_contains($passos($banco), 'UPDATE'), 'a fórmula é nomeada: ' . json_encode($resposta));
$falha = $base($daDi($caso));
$falha->recusar = array('UPDATE T055');
[, $resposta, $banco] = $di('comando/calcular', '', array('chave' => '90'), true, $falha);
exigir(($resposta['geral'] ?? '') === Calculo::FALHA && str_contains($passos($banco), '@disable_trigger = NULL') && !in_array('COMMIT', $banco->passos, true), 'a falha não grava nada: ' . $passos($banco));

// Com nota, o Calcular pergunta antes.
$comNota = array('1 AS fx_situacao' => array(array('Nota' => '123', 'Estoque' => ''))) + $daDi($caso);
[, $resposta, $banco] = $di('comando/calcular', '', array('chave' => '90'), true, $base($comNota));
exigir(str_contains($resposta['confirmar'] ?? '', '123') && $banco->passos === array(), 'com nota pergunta: ' . json_encode($resposta));
[, $resposta] = $di('comando/calcular', '', array('chave' => '90', 'confirmado' => 'S'), true, $base($comNota));
exigir(($resposta['ok'] ?? false) === true, 'e confirmado calcula: ' . json_encode($resposta));

// A ficha avisa quando o gravado não é mais o resultado da conta.
$selos = static function (array $itens) use ($di, $base, $daDi, $caso): array {
    $cabecalho = array('T075_Numero_DI' => '1', 'T075_Modelo_Calculos' => '2', 'Nota' => null, 'Estoque' => null, 'Itens' => '2', 'Divergentes' => '0', 'TotalNota' => '1', 'TotalCusto' => '1');
    [, $ficha] = $di('form', 'acaoId=90', banco: $base(array("'fx_di_cabecalho'" => array($cabecalho)) + $daDi(array('itens' => $itens) + $caso)));
    return $ficha['cabecalho']['selos'];
};
$calculado = Fx\Dominio\Comex\CustoDaImportacao::calcular($caso['di'], $caso['itens'], $caso['despesas']);
$itens = array();
foreach ($calculado['itens'] as $id => $colunas) {
    $itens[] = array_column($caso['itens'], null, 'T055_Id')[$id] + $colunas;
}
exigir(!in_array('Cálculo pendente', $selos($itens), true), 'em dia: ' . json_encode($selos($itens)));
$itens[0]['T055_Aliquota_ICMS'] = '7.00';
exigir(in_array('Cálculo pendente', $selos($itens), true), 'a alíquota mudou depois do cálculo: ' . json_encode($selos($itens)));

// Outra empresa e sem permissão: nada abre nem grava, pela ficha ou pela rota própria das despesas.
$envio = array('chave' => '91', 'pai' => '91', 'pacote' => '4', 'confirmado' => 'S', 'T168_T075_Id' => '91') + $despesa;
foreach (array(array('di', 'comando/calcular', ''), array('di', 'filha/despesas/91/comando/pacote', ''), array('di', 'filha/despesas/90/comando/pacote', ''), array('di', 'filha/despesas/91/form', ''),
    array('didespesas', 'comando/pacote', ''), array('didespesas', 'comando/confirmar', ''), array('didespesas', 'form', ''), array('didespesas', 'form', 'acaoId=6')) as [$tela, $caminho, $query]) {
    [$status, $resposta, $banco] = pedirJson('imp', $tela, $caminho, $query, $envio, true, array(49), $base());
    exigir(($status !== 200 || ($resposta['ok'] ?? true) === false) && $banco->passos === array(), 'de outra empresa, ' . $tela . '/' . $caminho . ': ' . json_encode($resposta));
    [$status, , $banco] = pedirJson('imp', $tela, str_replace('91', '90', $caminho), $query, $envio, true, array(171), $base());
    exigir($status === 403 && $banco->passos === array(), 'sem a C029 49, ' . $tela . '/' . $caminho . ': ' . $status);
}
// A despesa daqui não muda de D.I. pelo envio.
[, , $banco] = pedirJson('imp', 'didespesas', 'form', 'acaoId=5', $envio, true, array(49), $base($ordem));
exigir(str_contains($passos($banco), 'UPDATE T168 SET') && !str_contains($passos($banco), "'91'"), 'a despesa fica na D.I. dela: ' . $passos($banco));
[, $resposta] = $di('comando/calcular', '', array('chave' => '91'), true);
exigir(($resposta['geral'] ?? '') === DaDi::SEM_DI, 'a D.I. de outra empresa não calcula: ' . json_encode($resposta));

echo "ok\n";
