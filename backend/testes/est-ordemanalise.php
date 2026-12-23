<?php

// Análise da OC, ticket 25: o analista aprova ou não libera as marcadas, com motivo. Só a C029 173.
// est016AprovarPedido (EST016.php:5211) e est016NaoLiberarPedido (5170). A alçada (Alcada.php,
// aplicarAlcadaOC em EST016.php:6011) decide se quem está na sessão aprova.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Acesso\Fonte;
use Fx\Framework\Seguranca\Acesso;

$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando("T224_Id = '500' AND T224_C004_Id = '3'", array(array('T224_Id' => '500')))
    ->quando("T224_Id = '7'", array())
    ->quando('fx_aprovar_oc', array(array('T224_Valor_Total' => '87', 'T224_Flag_Coleta' => 'N')))
    ->quando('fx_desconto_oc', array(array('Total_Pedido' => '100', 'Total_Tabela' => '80')))
    ->quando('fx_saldo_oc', array(array('T225_Id' => '81', 'D009_Quantidade_Estoque_Liquido' => '4.500')))
    ->quando('fx_prazo_oc', array(array('PrazoMedio' => '15')))
    ->quando('fx_valor_oc', array(array('T224_Valor_Total' => '87', 'T224_D024_Id' => '9')))
    ->quando('fx_limites_oc', array(array('C007_Id' => '7', 'C007_Primeiro_Nome' => 'EU', 'C007_Alcada_OC_Empresa_Grupo' => 'G', 'C007_Valor_Maximo_OC' => '1000',
        'C007_Valor_Maximo_OC_Mes' => '10000', 'C007_Valor_Maximo_OC_Fornecedor' => '10000', 'C007_Valor_Maximo_OC_Dia' => '10000')))
    ->quando('fx_totais_oc', array(array('mes' => '0', 'fornecedor' => '0', 'dia' => '0')))
    ->quando('fx_sem_limite_oc', array());
$comando = static fn (string $nome, array $post = array(), ?BancoFalso $b = null, array $permissoes = array(173), array $hardness = array()): array => pedirJson('est', 'ordemanalise', 'comando/' . $nome, post: $post + array('chaves' => array('500')), envio: true, permissoes: $permissoes, banco: $b ?? $banco(), hardness: $hardness);

[$status] = $comando('aprovar', array(), null, array());
exigir($status === 403, 'aprovar sem a C029: ' . $status);
[$status] = $comando('naoLiberar', array('motivo' => 'preco alto'), null, array());
exigir($status === 403, 'negar sem a C029: ' . $status);

[, $resposta] = $comando('aprovar', array('chaves' => array('7')));
exigir(($resposta['ok'] ?? true) === false, 'ordem de fora: ' . json_encode($resposta));

[, $resposta] = $comando('naoLiberar', array('motivo' => '  '));
exigir(($resposta['erros']['motivo'] ?? '') === 'Preencha o campo Motivo.', 'sem motivo: ' . json_encode($resposta));

[, $resposta, $b] = $comando('naoLiberar', array('motivo' => 'preco alto'));
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '2'") && str_contains($passos, "T224_Flag_Status_Liberacao = '3'") && str_contains($passos, 'preco alto') && str_contains($passos, 'T224_Liberou_Alcada_IPV = 0') && str_contains($passos, 'T224_Liberou_Alcada_Prazo_Medio = 0') && str_contains($passos, 'T224_Liberou_Alcada_Desconto = 0') && str_contains($passos, "T224_Flag_Visualizou_Liberacao = 'N'") && str_contains($passos, 'T224_Liberou_Alcada_C007_Id = 7'), 'nao libera: ' . $passos);

[, $resposta, $b] = $comando('aprovar');
$passos = implode("\n", $b->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '3'") && str_contains($passos, "T224_Flag_Status_Liberacao = '2'") && str_contains($passos, "T224_Liberou_Alcada_Valor_Total = '87'") && str_contains($passos, "T224_Liberou_Alcada_Desconto = '20'") && str_contains($passos, "T224_Liberou_Alcada_Prazo_Medio = '15'") && str_contains($passos, 'T224_Liberou_Alcada_IPV = T224_IPV') && str_contains($passos, "T224_Liberou_Alcada_Observacao_Nao_Liberado = ''") && str_contains($passos, 'UPDATE T225 SET T225_Liberou_Alcada_Saldo_Futuro = CASE T225_Id WHEN 81 THEN 4.500 END - T225_Quantidade'), 'aprova: ' . $passos);

[, $resposta, $b] = $comando('aprovar', array(), $banco(array('fx_saldo_oc' => static fn (): bool => false)));
exigir(($resposta['ok'] ?? true) === false && !in_array('COMMIT', $b->passos, true), 'sem ler o saldo não aprova: ' . json_encode($resposta));

[, $resposta, $b] = $comando('aprovar', array(), $banco(array('fx_aprovar_oc' => array(array('T224_Valor_Total' => '87', 'T224_Flag_Coleta' => 'S')))));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), "T224_Flag_Status = '5'"), 'aprova com coleta: ' . json_encode($b->passos));

[, $resposta, $b] = $comando('aprovar', array(), null, array(173), array('C031' => array('precopadraoVendaProduto' => 'bruto')));
exigir(str_contains($b->ultima('fx_desconto_oc'), 'T225_Valor_Preco_Original_Bruto') && str_contains(implode("\n", $b->passos), "T224_Liberou_Alcada_Desconto = '20'"), 'desconto bruto: ' . $b->ultima('fx_desconto_oc'));

[, $resposta, $b] = $comando('aprovar', array(), $banco(array('fx_desconto_oc' => array(array('Total_Pedido' => '0', 'Total_Tabela' => '0')))));
exigir(str_contains(implode("\n", $b->passos), "T224_Liberou_Alcada_Desconto = '0'"), 'sem base de desconto: ' . json_encode($b->passos));

// A alçada é por pessoa: os limites de quem aprova contra a OC (mais o que ela já aprovou no mês e no dia).
$limites = static fn (string $oc, string $mes = '100000'): array => array(array('C007_Id' => '7', 'C007_Primeiro_Nome' => 'EU', 'C007_Alcada_OC_Empresa_Grupo' => 'E',
    'C007_Valor_Maximo_OC' => $oc, 'C007_Valor_Maximo_OC_Mes' => $mes, 'C007_Valor_Maximo_OC_Fornecedor' => '100000', 'C007_Valor_Maximo_OC_Dia' => '100000'));
$comprador = array(array('T224_Valor_Total' => '87', 'T224_D024_Id' => '9', 'C007_Id' => '20', 'C007_Primeiro_Nome' => 'ANA',
    'C007_C007_Id' => '30', 'C007_Alcada_OC_Empresa_Grupo' => 'G', 'C007_Valor_Maximo_OC' => '0', 'C007_Valor_Maximo_OC_Mes' => '0',
    'C007_Valor_Maximo_OC_Fornecedor' => '0', 'C007_Valor_Maximo_OC_Dia' => '0'));

// Dentro do limite aprova, e a alçada da OC fica gravada (o comprador sem limite: sobe).
[, $resposta, $b] = $comando('aprovar', array(), $banco(array('fx_limites_oc' => $limites('100'), 'fx_alcada_oc' => $comprador)));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $b->passos), 'T224_Flag_Alcada =') && str_contains($b->ultima('fx_totais_oc'), 'T224_Id != 500'), 'dentro do limite aprova: ' . json_encode($resposta));
// O limite conta só a empresa quando o usuário é 'E'.
exigir(str_contains($b->ultima('T224_Liberou_Alcada_C007_Id = 7'), 'T224_C004_Id = 3'), 'limite da empresa: ' . $b->ultima('T224_Liberou_Alcada_C007_Id = 7'));

// Acima do limite da OC, ou somando o mês, recusa; a letra Diretoria não libera mais nada.
[, $resposta, $b] = $comando('aprovar', array(), $banco(array('fx_limites_oc' => $limites('50'))));
exigir(($resposta['ok'] ?? true) === false && str_contains((string) ($resposta['geral'] ?? ''), 'limites') && !str_contains(implode("\n", $b->passos), "T224_Flag_Status_Liberacao = '2'"), 'acima do limite da OC: ' . json_encode($resposta));
[, $resposta] = $comando('aprovar', array(), $banco(array('fx_limites_oc' => $limites('100', '1000'), 'fx_totais_oc' => array(array('mes' => '950', 'fornecedor' => '0', 'dia' => '0')))));
exigir(($resposta['ok'] ?? true) === false, 'o mes passa do limite: ' . json_encode($resposta));

// Sem limite: o perfil com compras.oc.sem_limite (depois da virada) aprova qualquer valor.
// Fonte nova a cada banco: a Fonte guarda o estado por conexão (spl_object_hash se repete entre bancos soltos).
$virada = static function (array $mais = array()) use ($banco, $limites): BancoFalso {
    Acesso::registrar(new Fonte());
    return $banco($mais + array('fx_limites_oc' => $limites('0'), 'fx_acesso_estado' => array(array('valor' => 'fx')), 'SELECT administrador FROM fx_usuario' => array(array('administrador' => '0'))));
};
[, $resposta] = $comando('aprovar', array(), $virada());
exigir(($resposta['ok'] ?? true) === false, 'virada sem a permissao: ' . json_encode($resposta));
[, $resposta, $b] = $comando('aprovar', array(), $virada(array('fx_sem_limite_oc' => array(array('1' => '1')))));
exigir(($resposta['ok'] ?? false) === true && str_contains($b->ultima('fx_sem_limite_oc'), 'compras.oc.sem_limite'), 'sem limite aprova: ' . json_encode($resposta));

// Sem o controle (C031 controleAlcadasOrdemCompra = N), qualquer analista aprova.
[, $resposta] = $comando('aprovar', array(), $banco(array('fx_limites_oc' => $limites('0'))), array(173), array('C031' => array('controleAlcadasOrdemCompra' => 'N')));
exigir(($resposta['ok'] ?? false) === true, 'sem controle: ' . json_encode($resposta));

// A fila: só o status 1 da empresa; quem tem limite vê as que comprou e as dos compradores que supervisiona.
[$status, , $b] = pedirJson('est', 'ordemanalise', '', 'pagina=1', permissoes: array(173), banco: $banco());
$sql = $b->ultima('FROM T224');
exigir($status === 200 && str_contains($sql, "T224_Flag_Status = '1'") && str_contains($sql, 'T224_C007_Id_Vendedor_Interno = 7 OR Vendedor.C007_C007_Id = 7'), 'fila com limite: ' . $sql);
[, , $b] = pedirJson('est', 'ordemanalise', '', 'pagina=1', permissoes: array(173), banco: $virada(array('fx_sem_limite_oc' => array(array('1' => '1')))));
exigir(!str_contains($b->ultima('FROM T224'), 'Vendedor.C007_C007_Id = 7'), 'fila sem limite: ' . $b->ultima('FROM T224'));

// O inspetor mostra até onde a OC sobe e os seus limites.
[, $inspetor] = pedirJson('est', 'ordemanalise', 'inspetor/500', '', permissoes: array(173), banco: $banco(array('fx_alcada_oc' => $comprador, 'T224_Flag_Status = \'1\'' => array(array('T224_Id' => '500')))));
$titulos = array_column($inspetor['secoes'] ?? array(), 'titulo');
exigir(in_array('Alçada', $titulos, true) && in_array('Você EU', $titulos, true), 'inspetor: ' . json_encode($inspetor));

// Consulta que falha não aprova com total, prazo ou desconto zerado.
foreach (array('fx_aprovar_oc', 'fx_prazo_oc', 'fx_desconto_oc') as $trecho) {
    $b = (new BancoFalso())->quando($trecho, static fn (): bool => false);
    $resposta = Fx\Prog\Est\Ordemanalise\Analise::aprovar(new Fx\Framework\Contexto(banco: $b, empresa: 3, usuario: 7), '500');
    exigir(($resposta['ok'] ?? true) === false && $b->passos === array(), 'aprovar com falha em ' . $trecho . ': ' . json_encode($resposta));
}

echo "ok\n";
