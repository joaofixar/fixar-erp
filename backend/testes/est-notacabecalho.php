<?php

// A ficha da nota (cadastrarNota, EST004.php:2043; a trava da configuracoes/T013.php).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Notasrecebidas\Nota;

[$status] = pedirJson('est', 'notasrecebidas', 'form', permissoes: array());
exigir($status === 403, 'sem a C029 21 nao abre a ficha: ' . $status);

[$status, $ficha] = pedirJson('est', 'notasrecebidas', 'form', permissoes: array(21, 189), banco: new BancoFalso());
exigir($status === 200 && array_column($ficha['campos'], 'id') === array(
    'T013_D024_Id', 'T013_D006_Id', 'T013_Tipo', 'T013_Flag_Finalidade_NFe', 'T013_Numero_Nota_Fiscal', 'T013_Serie',
    'T013_Data_Emissao', 'T013_Data_Entrada', 'T013_Numero_Controle', 'T013_Chave_Acesso_Nfe', 'T013_D024_Id_Participante',
    'T013_Numero_Nota_Fiscal_Devolucao', 'T013_Numero_Ordem_Compra', 'T013_Observacao_1', 'T013_Aliquota_ICMS',
    'T013_Casas_Decimais_Valor_ICMS', 'T013_Flag_Calcular_ICMS_IPI', 'T013_Flag_Arredondar_Valor_IPI', 'T013_Numero_Conhecimento',
    'T013_Flag_Frete', 'T013_Flag_Rateio_Frete', 'T013_D022_Id', 'T013_Tipo_Transporte', 'T013_Valor_Frete',
    'T013_Flag_Calcular_ICMS_Frete', 'T013_Flag_Calcular_IPI_Frete', 'T013A_Flag_Destaca_Frete_SPED', 'T013_Mao_Obra_1',
    'T013_Mao_Obra_2', 'T013_Codigo_Servico', 'T013_Valor_Mao_Obra', 'T013_Aliquota_ISS', 'T013_Valor_ISS',
    'T013_Valor_Credito_IPTU', 'T013_D014_Id', 'T013_D031_Id', 'T013_T085_Id', 'T013_Numero_Parcelas', 'T013_Numero_Dias',
    'T013_Parcelas', 'T013_Valor_Juros', 'T013_Valor_Encargos', 'T013_Valor_Dolar', 'T013_Flag_Validacoes', 'T013_Flag_Calcular',
    'T013_Flag_Obrigatorio_OC', 'T013_Valor_Desconto', 'T013_Valor_Desconto_Produtos', 'T013_Valor_Despesas_Acessorias',
    'T013_Flag_Calcular_ICMS_Despesas_Acessorias', 'T013_Flag_Calcular_IPI_Despesas_Acessorias', 'T013_Valor_Seguro',
    'T013_Flag_Calcular_ICMS_Seguro', 'T013_Flag_Calcular_IPI_Seguro', 'T013_Codigo_CFOP',
    'T013_Classe_Consumo', 'T013_Tipo_Ligacao', 'T013_Grupo_Tensao', 'T013_Tipo_Assinante', 'T013_Valor_Total_Produtos',
    'T013_Valor_Total', 'T013_Valor_Total_Base_ICMS', 'T013_Valor_Total_Base_ICMS_Diferido', 'T013_Valor_Total_ICMS',
    'T013_Valor_Total_Base_ICMS_Substituicao', 'T013_Valor_ICMS_Substituicao', 'T013_Valor_ICMS_Diferenca_Aliquotas',
    'T013_Valor_Total_FCP_ST', 'T013_Valor_Total_IPI', 'T013_Valor_Total_Base_IPI',
), 'os campos do cadastrarNota: ' . json_encode(array_column($ficha['campos'] ?? array(), 'id')));
$totais = array_values(array_filter($ficha['campos'], static fn (array $campo): bool => ($campo['somenteLeitura'] ?? false) === true));
exigir(array_column($totais, 'id')[0] === 'T013_Valor_Total_Produtos', 'os totais calculados ficam so leitura: ' . json_encode(array_column($totais, 'id')));
exigir(array_column($ficha['filhas'], 'rotulo') === array('Produtos', 'Parcelas', 'Itens da OC', 'Itens da OS', 'Itens de outra nota', 'Carta de correção', 'Observações', 'Obrigações') && $ficha['filhas'][0]['edicao'] === 'aoLado', 'produtos ao lado, parcelas e as listas de origem: ' . json_encode($ficha['filhas']));

$nota = array(
    'T013_D024_Id' => '55', 'T013_Tipo' => '1', 'T013_Numero_Nota_Fiscal' => '4521',
    'T013_Data_Emissao' => '10/01/2026', 'T013_Data_Entrada' => '12/01/2026', 'T013_Observacao_1' => 'chegou',
);
$banco = new BancoFalso(array(array('T013_Id' => '900', 'D024_Nome_Empresa' => 'ACO FORTE')));
[$status, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'form', post: $nota, envio: true, permissoes: array(21, 189), banco: $banco);
exigir($status === 200 && ($resposta['ok'] ?? false) === true, 'inclui: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, 'INSERT INTO T013 ') && str_contains($passos, "'4521'") && str_contains($passos, 'T013_C004_Id = 3'), 'grava a nota da empresa: ' . $passos);

[, $resposta] = pedirJson('est', 'notasrecebidas', 'form', post: $nota, envio: true, permissoes: array(21), banco: new BancoFalso(array(array('T013_Id' => '900'))));
exigir(($resposta['geral'] ?? '') === Nota::SEM_PERMISSAO, 'sem a 189 nao grava: ' . json_encode($resposta));

$aberta = static fn (array $flags): BancoFalso => (new BancoFalso(array(array('T013_Id' => '900', 'D024_Nome_Empresa' => 'ACO FORTE'))))
    ->quando('fx_nota', array(array('T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Cancelada' => 'N', 'T013_Flag_Estoque_Finalizado' => 'N') + $flags))
    ->quando('T013_C004_Id = 3', array(array('T013_Id' => '900')));
[$status, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'form', 'acaoId=900', $nota, true, array(21, 189), $aberta(array()));
exigir($status === 200 && ($resposta['ok'] ?? false) === true, 'altera: ' . json_encode($resposta));
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, 'T013_T084_Id = IF(T084_Id IS NULL, 0, T084_Id)') && str_contains($passos, 'T013_Nome_Transportadora'), 'conhecimento e transportadora: ' . $passos);

[, $ficha] = pedirJson('est', 'notasrecebidas', 'form', 'acaoId=900', permissoes: array(21, 189), banco: $aberta(array()));
exigir(array_column($ficha['comandos'] ?? array(), 'nome') === array('verificar', 'compras', 'estoque', 'financeiro', 'reprocessar', 'cancelar', 'reverter', 'excluir', 'totalizar', 'ratear', 'baixar', 'locacao', 'wms', 'cancelarWms', 'parcelas', 'srm'), 'os comandos da ficha: ' . json_encode($ficha['comandos'] ?? null));

$travada = (new BancoFalso(array(array('T013_Id' => '900'))))
    ->quando('fx_nota', array(array('T013_Flag_Travar_Nota' => 'S', 'T013_Flag_Cancelada' => 'N', 'T013_Flag_Estoque_Finalizado' => 'S')))
    ->quando('T013_C004_Id = 3', array(array('T013_Id' => '900')));
[, $resposta, $banco] = pedirJson('est', 'notasrecebidas', 'form', 'acaoId=900', $nota, true, array(21, 189), $travada);
exigir(($resposta['geral'] ?? '') === Nota::FINALIZADA && $banco->passos === array(), 'finalizada nao grava: ' . json_encode($resposta));

$data = (new BancoFalso(array(array('T013_Id' => '900', 'D024_Nome_Empresa' => 'ACO FORTE'))))
    ->quando('fx_nota', array(array('T013_Flag_Travar_Nota' => 'S', 'T013_Flag_Cancelada' => 'N', 'T013_Flag_Estoque_Finalizado' => 'S')))
    ->quando('AND NOT (', array())
    ->quando('T013_C004_Id = 3', array(array('T013_Id' => '900')));
[, $resposta] = pedirJson('est', 'notasrecebidas', 'form', 'acaoId=900', array('T013_Data_Entrada' => '15/01/2026') + $nota, true, array(21, 189), $data, array('nivelAlcada' => 4));
exigir(($resposta['ok'] ?? false) === true, 'a alcada 4 muda a entrada: ' . json_encode($resposta));

$cancelada = (new BancoFalso(array(array('T013_Id' => '900'))))
    ->quando('fx_nota', array(array('T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Cancelada' => 'S', 'T013_Flag_Estoque_Finalizado' => 'N')))
    ->quando('T013_C004_Id = 3', array(array('T013_Id' => '900')));
[, $resposta] = pedirJson('est', 'notasrecebidas', 'form', 'acaoId=900', $nota, true, array(21, 189), $cancelada);
exigir(($resposta['geral'] ?? '') === Nota::CANCELADA, 'cancelada nao grava: ' . json_encode($resposta));

[$status] = pedirJson('est', 'notasrecebidas', 'form', 'acaoId=900', permissoes: array(21, 189), banco: (new BancoFalso())->quando('T013_C004_Id = 3', array()));
exigir($status === 404, 'nota de outra empresa nao abre: ' . $status);

echo "ok\n";
