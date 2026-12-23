<?php

// Configuração > Comex (cad017TabConfiguracaoDI): Portos na lista própria; Despachantes, Checklist de
// processos, Pacotes de despesas (com os valores) e Despesas nas abas. Tudo pela C029 58.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

const COMEX = array(58);
$texto = static fn (mixed $r): string => (string) json_encode($r, JSON_UNESCAPED_UNICODE);

foreach (array('comexconfig', 'despachantes', 'checklistprocessos', 'pacotesdespesas', 'despesascomex', 'pacotevalores') as $tela) {
    [$status] = pedirJson('cad', $tela, permissoes: array());
    exigir($status === 403, "sem a C029 58 cad/{$tela} recusa");
}

[$status, $lista] = pedirJson('cad', 'comexconfig', permissoes: COMEX);
exigir($status === 200 && array_column($lista['abas'], 'rotulo') === array('Portos', 'Despachantes', 'Checklist de processos', 'Pacotes de despesas', 'Despesas'), 'as abas: ' . $texto(array_column($lista['abas'] ?? array(), 'rotulo')));
exigir(array_column($lista['abas'], 'rota') === array('/fx/cad/despachantes/', '/fx/cad/checklistprocessos/', '/fx/cad/pacotesdespesas/', '/fx/cad/despesascomex/'), 'cada aba abre a tela do cadastro');

// Porto e despachante ficam com a empresa atual (o campo oculto C004 do legado).
$pais = (new BancoFalso())->quando('FROM D030', array(array('D030_Id' => '27', 'existe' => '1', 'D030_Nome_Pais' => 'CHINA')));
[, $r, $banco] = pedirJson('cad', 'comexconfig', 'form', post: array('D118_Nome' => 'XANGAI', 'D118_Estado' => 'XANGAI', 'D118_Cidade' => 'XANGAI', 'D118_D030_Id' => '27', 'D118_Flag_Tipo' => 'N'), envio: true, permissoes: COMEX, banco: $pais);
exigir(($r['ok'] ?? null) === true && in_array("UPDATE D118 SET D118_C004_Id = '3' WHERE D118_Id = '1'", $banco->passos, true), 'o porto fica com a empresa atual: ' . $texto(array($r, $banco->passos)));

$cidade = static fn (): BancoFalso => (new BancoFalso())->quando('FROM D020', array(array('D020_Id' => '10', 'existe' => '1')))->quando('FROM D018', array(array('D018_Id' => '25', 'existe' => '1')));
$despachante = array('D119_Nome' => 'DESPACHA', 'D119_Telefone' => '1133334444', 'D119_Email' => 'contato@despacha.com.br', 'D119_Endereco' => 'RUA A', 'D119_D018_Id' => '25', 'D119_D020_Id' => '10');
[, $r, $banco] = pedirJson('cad', 'despachantes', 'form', post: $despachante, envio: true, permissoes: COMEX, banco: $cidade());
exigir(($r['ok'] ?? null) === true && in_array("UPDATE D119 SET D119_C004_Id = '3' WHERE D119_Id = '1'", $banco->passos, true), 'o despachante fica com a empresa atual: ' . $texto(array($r, $banco->passos)));
[, $r, $banco] = pedirJson('cad', 'despachantes', 'form', post: array('D119_Email' => 'sem arroba') + $despachante, envio: true, permissoes: COMEX, banco: $cidade());
exigir(str_contains($texto($r), 'e-mail válido') && $banco->passos === array(), 'o e-mail do despachante é conferido: ' . $texto($r));

// Despesas: o tipo sai pelo nome (tipoDespesaComex).
[, , $banco] = pedirJson('cad', 'despesascomex', permissoes: COMEX);
exigir(str_contains($banco->ultima('CASE D191_Tipo_Despesa'), "WHEN '6' THEN 'FRETE'"), 'o tipo da despesa pelo nome');

// O pacote leva os valores; o valor incluído vai para o fim do pacote.
$pacote = static fn (): BancoFalso => (new BancoFalso())
    ->quando('AS proxima', array(array('proxima' => '4')))
    ->quando('FROM D191', array(array('D191_Id' => '8', 'existe' => '1', 'D191_Descricao_Despesa' => 'FRETE')))
    ->quando('FROM D190', array(array('D190_Id' => '2', 'D190_Tipo_Despesa' => 'PADRÃO')));
[, $ficha] = pedirJson('cad', 'pacotesdespesas', 'form', 'acaoId=2', permissoes: COMEX, banco: $pacote());
exigir(($ficha['filhas'][0]['rota'] ?? '') === '/fx/cad/pacotesdespesas/filha/valores/2/', 'a ficha do pacote leva os valores: ' . $texto($ficha['filhas'] ?? null));
$valor = array('D192_D191_Id' => '8', 'D192_Flag_Tipo' => 'V', 'D192_Valor' => '150,00', 'D192_Flag_Tipo_Rateio' => 'C', 'D192_Flag_Base_Rateio' => '1');
[, $r, $banco] = pedirJson('cad', 'pacotesdespesas', 'filha/valores/2/form', post: $valor, envio: true, permissoes: COMEX, banco: $pacote());
exigir(($r['ok'] ?? null) === true && in_array("UPDATE D192 SET D192_Ordem = 4 WHERE D192_Id = '1'", $banco->passos, true), 'o valor vai para o fim do pacote: ' . $texto(array($r, $banco->passos)));
[, $r, $banco] = pedirJson('cad', 'pacotevalores', 'form', post: $valor, envio: true, permissoes: COMEX, banco: $pacote());
exigir($banco->passos === array() && str_contains($texto($r), 'ficha do pacote'), 'sem pacote o valor não grava: ' . $texto($r));

// O restricaoTravar da D192, ao alterar e pelo tipo gravado: fórmula sem valor; valor fixo sem fórmula nem alíquota.
$gravado = static fn (string $tipo): BancoFalso => $pacote()->quando('D192_Flag_Tipo AS tipo', array(array('tipo' => $tipo)))->quando('AS pacote', array(array('pacote' => '2', 'ordem' => '1')))->quando('AS id FROM D192', array())->quando('FROM D192', array(array('D192_Id' => '10', 'D192_D190_Id' => '2', 'D192_Flag_Tipo' => $tipo)));
[, $r] = pedirJson('cad', 'pacotesdespesas', 'filha/valores/2/form', 'acaoId=10', post: array('D192_Flag_Tipo' => 'F', 'D192_Formula' => '{FOB} * 0.01') + $valor, envio: true, permissoes: COMEX, banco: $gravado('F'));
exigir(str_contains($texto($r), 'tipo fórmula'), 'fórmula não leva valor: ' . $texto($r));
[, $r] = pedirJson('cad', 'pacotesdespesas', 'filha/valores/2/form', 'acaoId=10', post: array('D192_Aliquota' => '2,00') + $valor, envio: true, permissoes: COMEX, banco: $gravado('V'));
exigir(str_contains($texto($r), 'valor fixo'), 'valor fixo não leva alíquota: ' . $texto($r));
[, $r] = pedirJson('cad', 'pacotesdespesas', 'filha/valores/2/form', post: array('D192_Aliquota' => '2,00') + $valor, envio: true, permissoes: COMEX, banco: $pacote());
exigir(($r['ok'] ?? null) === true, 'na inclusão, como no legado, não há trava: ' . $texto($r));
[, $r, $banco] = pedirJson('cad', 'pacotevalores', 'celula', post: array('chave' => '10', 'campo' => 'D192_Valor', 'valor' => '200,00'), envio: true, permissoes: COMEX, banco: $gravado('V'));
exigir(($r['ok'] ?? null) === true, 'a célula altera sem mandar o pacote: ' . $texto(array($r, $banco->passos)));

// Mudada a ordem de um, os outros se renumeram em volta; excluído um, os outros ficam em sequência.
$ordem = static fn (): BancoFalso => (new BancoFalso())
    ->quando('D192_D190_Id AS pacote', array(array('pacote' => '2', 'ordem' => '2')))
    ->quando('SELECT D192_Id AS id FROM D192', array(array('id' => '11'), array('id' => '12'), array('id' => '13')))
    ->quando('FROM D191', array(array('D191_Id' => '8', 'existe' => '1')))
    ->quando('FROM D192', array(array('D192_Id' => '10', 'D192_D190_Id' => '2', 'D192_Ordem' => '2', 'D192_Flag_Tipo' => 'V')))
    ->quando('FROM D190', array(array('D190_Id' => '2')));
[, $r, $banco] = pedirJson('cad', 'pacotesdespesas', 'filha/valores/2/form', 'acaoId=10', post: array('D192_Ordem' => '2') + $valor, envio: true, permissoes: COMEX, banco: $ordem());
$renumera = array("UPDATE D192 SET D192_Ordem = 1 WHERE D192_Id = '11'", "UPDATE D192 SET D192_Ordem = 3 WHERE D192_Id = '12'", "UPDATE D192 SET D192_Ordem = 4 WHERE D192_Id = '13'");
exigir(($r['ok'] ?? null) === true && array_values(array_intersect($banco->passos, $renumera)) === $renumera, 'os outros se renumeram em volta do 2: ' . $texto(array($r, $banco->passos)));
[, $r, $banco] = pedirJson('cad', 'pacotesdespesas', 'filha/valores/2/comando/excluir', post: array('chave' => '10', 'confirmado' => 'S'), envio: true, permissoes: COMEX, banco: $ordem());
$sequencia = array("UPDATE D192 SET D192_Ordem = 1 WHERE D192_Id = '11'", "UPDATE D192 SET D192_Ordem = 2 WHERE D192_Id = '12'", "UPDATE D192 SET D192_Ordem = 3 WHERE D192_Id = '13'");
exigir(($r['ok'] ?? null) === true && array_values(array_intersect($banco->passos, $sequencia)) === $sequencia, 'excluído um, os outros em sequência: ' . $texto(array($r, $banco->passos)));

// Registro em uso não se exclui (Servico\Exclusao), em cada cadastro. O vínculo é o que a base tem: o legado
// procura as colunas {X}_{tabela}_Id de todas as tabelas (gPegaRelacionamento2, referencia/sistema/confSistema.php:284).
$vinculos = array('comexconfig' => array('D118', 'T075'), 'despachantes' => array('D119', 'T075'), 'checklistprocessos' => array('D122', 'T161'),
    'pacotesdespesas' => array('D190', 'T168'), 'despesascomex' => array('D191', 'D192'));
foreach ($vinculos as $tela => [$tabela, $usa]) {
    $emUso = (new BancoFalso())
        ->quando('INFORMATION_SCHEMA', array(array('TABLE_NAME' => $usa, 'COLUMN_NAME' => "{$usa}_{$tabela}_Id", 'TABLE_COMMENT' => '')))
        ->quando('SELECT * FROM ', array(array('existe' => '1')))
        ->quando('SELECT 1 FROM ', array(array('1' => '1')));
    [, $r, $banco] = pedirJson('cad', $tela, 'comando/excluir', post: array('chave' => '2', 'confirmado' => 'S'), envio: true, permissoes: COMEX, banco: $emUso);
    exigir(str_contains($texto($r), 'usado em ' . $usa) && !in_array("DELETE FROM {$tabela} WHERE {$tabela}_Id = 2", $banco->passos, true), "cad/{$tela} em uso não se exclui: " . $texto($r));
}

echo "ok\n";
