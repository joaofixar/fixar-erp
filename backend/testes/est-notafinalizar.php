<?php

// Finalizar compras, estoque e financeiro, e cancelar, reverter e excluir (EST004.php:6961, 7703, 8113, 6195).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Est\Notasrecebidas\Finalizar;
use Fx\Prog\Est\Notasrecebidas\Nota;

/** @param array<string, array<int, array<string, mixed>>|Closure> $antes */
function bancoFin(array $antes = array()): BancoFalso
{
    $banco = new BancoFalso(array(array('T013_Id' => '900')));
    foreach ($antes as $trecho => $linhas) {
        $banco->quando($trecho, $linhas);
    }
    $banco->quando('fx_fin_cab', array(cabFin()));
    foreach (array(
        'fx_cmp_qtd', 'fx_cmp_d009', 'fx_cmp_oc', 'fx_cmp_div', 'fx_cmp_pre', 'fx_cmp_cfop', 'fx_cmp_sem_cadastro', 'fx_custo',
        'fx_conhecimento', 'fx_ver_cfop', 'fx_val_cega', 'fx_val_locacao', 'fx_val_oc', 'fx_frete_remocao', 'fx_frete_final',
        'fx_frete_fontes', 'fx_estoque_ja', 'fx_estoque_faltou', 'fx_sped', 'fx_fin_cfop', 'fx_cancelar_aberta',
        'fx_cancelar_cancelada', 'fx_cancelar_receber', 'fx_cancelar_pagar', 'fx_cancelar_reparcelado', 'fx_cancelar_oc',
        'fx_reverter_itens', 'fx_vinculo', 'fx_excluir_oc', 'fx_reprocessa', 'fx_fin_sem_contas',
        'fx_estoque_d083', 'fx_estoque_t241', 'fx_estoque_oc', 'FROM T001 LEFT JOIN T066',
    ) as $marca) {
        $banco->quando($marca, array());
    }
    return $banco
        ->quando('IFNULL(D009A_Id, 0) AS D009A_Id FROM D009', array(array('D009_Id' => '40', 'D009A_Id' => '0')))
        ->quando('fx_fin_d014', array(array('D014_D032_Id' => '8')))
        ->quando('fx_fin_parcelas', array(array(
            'T154_Numero_Parcela' => '1', 'T154_Valor_Parcela' => '100.00', 'T154_Data_Vencimento' => '2026-02-10', 'T154_D031_Id' => '3',
        )))
        ->quando('fx_estoque_itens', array(array(
            'T014_Id' => '81', 'T014_D009_Id' => '40', 'T014_Quantidade' => '2', 'T014_Valor_Custo_Unitario' => '10',
            'T014_Valor_Custo_Final_Unitario' => '10', 'T014_Codigo_Produto' => 'ABC', 'T014_C004_Id' => '3', 'T014_D006_Id' => '12',
            'T014_T066_Id' => '1', 'D006_Flag_Estoque' => 'C', 'D006_Flag_Atualiza_Custo' => 'N', 'D006_Flag_Devolucao' => 'N',
            'D001_Codigo_Produto' => 'ABC',
        )))
        ->quando('fx_reverter_total', array(array('T013_Valor_Total' => '100')))
        ->quando('D009_Data_Atualizacao_Preco_Tabela', array(array(
            'D009_Id' => '40', 'D009_Data_Atualizacao_Preco_Tabela' => '2025-06-01', 'D009_Valor_Preco_Tabela' => '0',
            'D009_Valor_Custo_Medio_Unitario' => '12', 'D009_Valor_Custo_Ultima_Compra' => '12', 'D009_Quantidade_Estoque' => '7',
            'D009_Quantidade_Estoque_Liquido' => '7', 'D009_Data_Ultima_Entrada' => '2026-01-12', 'D009_ICF_1' => '0',
            'D009_C004_Id' => '3', 'D009_D069_Id' => '9', 'D049_Flag_Tipo' => '', 'D049_Percentual_Acrescimo_Custo' => '0',
            'D049_Id' => '71', 'D001_Id' => '70', 'D001_Codigo_Produto' => 'ABC', 'D001_Descricao_Produto' => 'PARAFUSO',
            'D009A_Valor_Custo_Liquido_Ultima_Compra' => '11',
        )))
        ->quando('T001_Flag_Atualiza_Custo = \'S\' AND T001_Flag_Operacao NOT IN', array(array(
            'T001_Valor_Custo_Medio_Unitario' => '12', 'T001_Valor_Custo_Unitario' => '12', 'T001_Data_Lancamento' => '2026-01-12',
            'T001A_Valor_Custo_Unitario_Liquido' => '11',
        )))
        ->quando('D069_Valor_Custo_Unitario, D069_Data_Atualizacao_Custo FROM D069', array(array(
            'D069_Valor_Custo_Unitario' => '8.5', 'D069_Data_Atualizacao_Custo' => '2026-01-01',
        )));
}

/** @return array<string, string> */
function cabFin(array $sobre = array()): array
{
    return $sobre + array(
        'T013_Flag_Travar_Nota' => 'N', 'T013_Flag_Cancelada' => 'N', 'T013_Flag_Estoque_Finalizado' => 'N',
        'T013_Flag_Financeiro_Finalizado' => 'N', 'T013_Flag_Frete' => '0', 'T013_Tipo' => '1', 'T013_Flag_Finalidade_NFe' => '1',
        'T013_Flag_Obrigatorio_OC' => 'N', 'T013_D006_Id' => '12', 'D006_Id' => '12', 'D006_Flag_Venda_Compra_Outros' => 'C',
        'D006_Flag_Gera_Contas' => 'P', 'D006_D014_Id' => '4', 'D006_D073_Id' => '7', 'T013_D014_Id' => '4', 'T013_D024_Id' => '55',
        'D024_Flag_Pre_Cadastro' => 'N', 'D024_Nome_Empresa' => 'ACO', 'T013_C004_Id' => '3', 'C004_D024_Id' => '0',
        'C004_Ultimo_Numero_Controle' => '10', 'T013_Numero_Nota_Fiscal' => '4521', 'T013_Data_Emissao' => '2026-01-10',
        'T013_Data_Entrada' => '2026-01-12', 'T013_Valor_Total' => '100', 'T013_Valor_Total_Produtos' => '100', 'T013_Valor_Mao_Obra' => '0',
        'T013_Numero_Parcelas' => '1', 'T013_Valor_Entrada' => '0', 'T013_Numero_Conhecimento' => '',
    );
}

function comandoFin(string $nome, array $post = array(), ?BancoFalso $banco = null, array $permissoes = array(21, 189), array $hardness = array()): array
{
    return pedirJson('est', 'notasrecebidas', 'comando/' . $nome, post: array('chave' => '900') + $post, envio: true, permissoes: $permissoes, banco: $banco ?? bancoFin(), hardness: $hardness);
}

[, $resposta] = comandoFin('compras', banco: bancoFin(), permissoes: array(21));
exigir(($resposta['geral'] ?? '') === Nota::SEM_PERMISSAO, 'sem a 189: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_fin_cab' => array())));
exigir(($resposta['geral'] ?? '') === Nota::NAO_ENCONTRADA, 'nota de outra empresa: ' . json_encode($resposta));

[, $resposta, $banco] = comandoFin('compras', banco: bancoFin(array('fx_fin_cab' => array(cabFin(array('D024_Flag_Pre_Cadastro' => 'S'))))));
exigir(($resposta['geral'] ?? '') === Finalizar::PRE_CADASTRO && $banco->passos === array(), 'pre-cadastro: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_fin_cab' => array(cabFin(array('D006_Id' => '0'))))));
exigir(($resposta['geral'] ?? '') === Finalizar::SEM_NATUREZA, 'sem natureza: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_cmp_qtd' => array(array('T014_Id' => '1')))));
exigir(($resposta['geral'] ?? '') === Finalizar::SEM_QUANTIDADE, 'sem quantidade: ' . json_encode($resposta));

foreach (array('compras' => 'N', 'estoque' => 'S') as $comando => $travada) {
    [, $resposta, $banco] = comandoFin($comando, banco: bancoFin(array('fx_fin_cab' => array(cabFin(array('T013_Flag_Travar_Nota' => $travada))), 'fx_tem_itens' => array())));
    exigir(($resposta['geral'] ?? '') === Finalizar::SEM_ITENS && !str_contains(implode("\n", $banco->passos), 'UPDATE T013'), $comando . ' sem itens nao marca a nota: ' . json_encode($resposta));
}
[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_fin_cab' => array(cabFin(array('T013_Valor_Mao_Obra' => '50'))), 'fx_tem_itens' => array())));
exigir(($resposta['geral'] ?? '') !== Finalizar::SEM_ITENS, 'nota so de mao de obra nao precisa de item: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_cmp_d009' => array(array('T014_Id' => '1')))));
exigir(($resposta['geral'] ?? '') === Finalizar::D009, 'd009 de outra empresa: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array(
    'fx_fin_cab' => array(cabFin(array('T013_Flag_Obrigatorio_OC' => 'S'))),
    'fx_cmp_oc' => array(array('T014_Id' => '1')),
)));
exigir(($resposta['geral'] ?? '') === Finalizar::SEM_OC, 'sem OC: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_cmp_div' => array(array('T014_Id' => '1')))));
exigir(($resposta['geral'] ?? '') === Finalizar::DIVERGENCIA, 'divergencia: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_cmp_pre' => array(array('D001_Flag_Pre_Cadastro' => 'S')))));
exigir(($resposta['geral'] ?? '') === Finalizar::ITEM_PRE, 'item em pre-cadastro: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_cmp_cfop' => array(array('T014_D006_Id' => '0')))));
exigir(($resposta['geral'] ?? '') === Finalizar::SEM_CFOP_ITEM, 'item sem CFOP: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_cmp_sem_cadastro' => array(array('T014_Id' => '1')))));
exigir(($resposta['geral'] ?? '') === Finalizar::SEM_CADASTRO, 'item sem cadastro: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_fin_cab' => array(cabFin(array('T013_Flag_Travar_Nota' => 'S'))))));
exigir(($resposta['geral'] ?? '') === Finalizar::JA_COMPRAS, 'compras de novo: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_custo' => array(array(
    'D001_Codigo_Produto' => 'ABC', 'D006_Flag_Atualiza_Custo' => 'S', 'T014_Quantidade' => '2',
    'T014_Valor_Custo_Unitario' => '10', 'T014_Valor_Custo_Final_Unitario' => '12',
)))));
exigir(str_contains((string) ($resposta['geral'] ?? ''), 'está com o valor do custo errado') && str_contains((string) ($resposta['geral'] ?? ''), Finalizar::CUSTO_CALCULAR), 'custo: ' . json_encode($resposta));

[, $resposta] = comandoFin('compras', banco: bancoFin(array(
    'fx_fin_cab' => array(cabFin(array('T013_Flag_Frete' => '4'))),
    'fx_frete_final' => array(array('T013_Tipo' => '1', 'T013_Flag_Frete' => '4', 'T013_Valor_Total' => '100', 'T013A_T013_Id_Frete_NFS' => '0', 'T013A_JSON' => '')),
)));
exigir(($resposta['geral'] ?? '') === 'Selecione Frete NFS e clique em Ratear antes de finalizar a nota de serviço.', 'frete NFS: ' . json_encode($resposta));

[, $resposta, $banco] = comandoFin('verificar', banco: bancoFin(array('fx_ver_cfop' => array(array('T014_Codigo_Produto' => 'ABC', 'T014_Descricao_Produto' => 'Parafuso')))));
exigir(($resposta['confirmacao'] ?? false) === true && str_contains((string) ($resposta['geral'] ?? ''), 'não movimentar estoque') && $banco->passos === array(), 'a CFOP pede confirmacao: ' . json_encode($resposta));

[, $resposta] = comandoFin('verificar', hardness: array('C031' => array('conferenciaCegaCompras' => 'S')), banco: bancoFin(array('fx_val_cega' => array(array('T014_Id' => '1')))));
exigir(($resposta['geral'] ?? '') === Finalizar::CONFERENCIA, 'conferencia cega: ' . json_encode($resposta));

[, $resposta] = comandoFin('verificar', banco: bancoFin(array('fx_val_locacao' => array(array('T014_Id' => '1')))));
exigir(($resposta['geral'] ?? '') === Finalizar::LOCACAO, 'locacao: ' . json_encode($resposta));

[, $resposta] = comandoFin('verificar', banco: bancoFin(array('fx_val_oc' => array(array('T224_Id' => '500', 'T224_Flag_Status' => '10', 'Status' => 'Finalizada')))));
exigir(($resposta['geral'] ?? '') === Finalizar::OC_FINALIZADA, 'OC finalizada: ' . json_encode($resposta));

[, $resposta] = comandoFin('verificar', banco: bancoFin(array('fx_fin_cab' => array(cabFin(array('T013_Numero_Conhecimento' => '55', 'T013_D022_Id' => ''))))));
exigir(($resposta['geral'] ?? '') === Finalizar::TRANSPORTADORA, 'conhecimento sem transportadora: ' . json_encode($resposta));

// Os totais do cabeçalho contra os itens (EST004.php:7218-7467).
$totais = static fn (array $cab, array $somas): BancoFalso => bancoFin(array(
    'fx_fin_cab' => array(cabFin($cab + array('T013_Flag_Validacoes' => 'S', 'T013_Valor_Total_ICMS' => '18.00', 'T013_Valor_Total_Base_ICMS' => '100.00'))),
    'fx_cmp_somas' => array($somas + array('base' => '100.00', 'icms' => '18.00', 'ipi' => '0', 'custo' => '100.00000', 'desconto' => '0', 'fcp' => '0')),
));
foreach (array(
    'total' => array(array('T013_Valor_Total' => '150'), array(), 'é diferente do somatório'),
    'frete do conhecimento' => array(array('T013_Valor_Total' => '110', 'T013_Valor_Frete' => '10'), array(), 'é diferente do somatório'),
    'sem valor' => array(array('T013_Valor_Total' => '0', 'T013_Valor_Total_Produtos' => '0'), array(), Finalizar::SEM_VALORES),
    'sem mao de obra' => array(array('T013_Valor_Total_Produtos' => '0', 'T013_Valor_Mao_Obra' => '100'), array(), Finalizar::SEM_MAO_OBRA),
    'desconto' => array(array(), array('desconto' => '5', 'custo' => '105'), 'VALOR DOS DESCONTOS'),
    'icms' => array(array(), array('icms' => '18.05'), 'VALOR DO ICMS'),
    'ipi' => array(array(), array('ipi' => '0.5'), 'Valor IPI do cabeçalho'),
    'produtos' => array(array(), array('custo' => '99.95'), 'VALOR DOS PRODUTOS'),
    'base' => array(array(), array('base' => '99.99'), 'VALOR BASE ICMS'),
    'fcp' => array(array(), array('fcp' => '1'), 'Valor do FCP ST'),
) as $caso => [$cab, $somas, $trecho]) {
    [, $resposta, $banco] = comandoFin('compras', banco: $totais($cab, $somas));
    exigir(str_contains((string) ($resposta['geral'] ?? ''), $trecho) && $banco->passos === array(), $caso . ' diverge: ' . json_encode($resposta));
}
[, $resposta] = comandoFin('compras', banco: $totais(array('T013_Numero_Conhecimento' => 'NAO TEM', 'T013_Valor_Frete' => '10', 'T013_Valor_Total' => '110',
    'T013_Valor_Total_Base_ICMS' => '120', 'T013_Valor_Total_Base_ICMS_Diferido' => '20'), array('icms' => '18.04', 'custo' => '100.04', 'ipi' => '0.49')));
exigir(($resposta['ok'] ?? false) === true, 'dentro da tolerancia finaliza: ' . json_encode($resposta));
[, $resposta] = comandoFin('compras', banco: bancoFin(array('fx_fin_cab' => array(cabFin(array('T013_Flag_Validacoes' => 'N', 'T013_Valor_Total' => '150'))))));
exigir(($resposta['ok'] ?? false) === true, 'sem validacoes nao confere: ' . json_encode($resposta));

// O conhecimento (EST004.php:7474).
$conhecimento = static fn (array $linha): BancoFalso => bancoFin(array(
    'fx_fin_cab' => array(cabFin(array('T013_Numero_Conhecimento' => '55', 'T013_D022_Id' => '9', 'T013_Valor_Frete' => '30'))),
    'fx_conhecimento' => array($linha + array('T084_D022_Id' => '9', 'T084_C004_Id' => '3', 'T084_Flag_Cancelado' => 'N', 'T085_Valor_Total_Nota' => '100.00',
        'T085_Valor_Rateio' => '30.00', 'rateio' => '80.00', 'conhecimento' => '80.01')),
));
foreach (array(
    'A transportadora da nota' => array('T084_D022_Id' => '8'),
    'não confere com o valor dos rateios' => array('conhecimento' => '80.02'),
    'CONHECIMENTO NÃO ENCONTRADO' => array('T084_Flag_Cancelado' => 'S'),
    'VALOR TOTAL DA NOTA' => array('T085_Valor_Total_Nota' => '99.00'),
    'VALOR DO FRETE' => array('T085_Valor_Rateio' => '29.00'),
) as $trecho => $linha) {
    [, $resposta, $banco] = comandoFin('compras', banco: $conhecimento($linha));
    exigir(str_contains((string) ($resposta['geral'] ?? ''), $trecho) && $banco->passos === array(), 'conhecimento: ' . $trecho . json_encode($resposta));
}
[, $resposta, $banco] = comandoFin('compras', banco: $conhecimento(array()));
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T084_Flag_Fechado = 'S'") && str_contains($passos, 'SET T014_T066_Id = '), 'fecha o conhecimento e preenche a locacao unica: ' . json_encode($resposta) . $passos);

[, $resposta] = comandoFin('estoque');
exigir(($resposta['geral'] ?? '') === Finalizar::ANTES_ESTOQUE, 'estoque sem compras: ' . json_encode($resposta));

[, $resposta] = comandoFin('financeiro');
exigir(($resposta['geral'] ?? '') === Finalizar::ANTES_FINANCEIRO, 'financeiro sem compras: ' . json_encode($resposta));

[, $resposta] = comandoFin('financeiro', banco: bancoFin(array('fx_fin_cab' => array(cabFin(array('T013_Flag_Travar_Nota' => 'S', 'D006_Flag_Gera_Contas' => 'N'))))));
exigir(($resposta['geral'] ?? '') === Finalizar::SEM_CONTAS, 'CFOP sem contas: ' . json_encode($resposta));

[, $resposta] = comandoFin('financeiro', banco: bancoFin(array(
    'fx_fin_cab' => array(cabFin(array('T013_Flag_Travar_Nota' => 'S', 'D006_D073_Id' => '0'))),
    'fx_fin_parcelas' => array(),
)));
exigir(($resposta['geral'] ?? '') === Finalizar::SEM_CENTRO, 'sem centro de custo: ' . json_encode($resposta));

[, $resposta] = comandoFin('financeiro', banco: bancoFin(array(
    'fx_fin_cab' => array(cabFin(array('T013_Flag_Travar_Nota' => 'S'))),
    'fx_fin_parcelas' => array(),
)));
exigir(($resposta['geral'] ?? '') === Finalizar::SEM_PARCELAS, 'sem parcelas: ' . json_encode($resposta));

$estado = array('travar' => 'N');
$banco = bancoFin(array('fx_fin_cab' => static function () use (&$estado): array {
    return array(cabFin(array('T013_Flag_Travar_Nota' => $estado['travar'])));
}));
[, $compras, $banco] = comandoFin('compras', banco: $banco);
$estado['travar'] = 'S';
[, $estoque, $banco] = comandoFin('estoque', banco: $banco);
[, $financeiro, $banco] = comandoFin('financeiro', banco: $banco);
$passos = implode("\n", $banco->passos);
$trava = strpos($passos, "T013_Flag_Travar_Nota = 'S'");
$historico = strpos($passos, 'INSERT INTO T001 ');
$titulo = strpos($passos, 'INSERT INTO T015 ');
exigir(($compras['ok'] ?? false) === true && ($estoque['ok'] ?? false) === true && ($financeiro['ok'] ?? false) === true, 'caminho feliz: ' . json_encode(array($compras, $estoque, $financeiro)));
exigir($trava !== false && $historico !== false && $titulo !== false && $trava < $historico && $historico < $titulo, 'a ordem e trava, historico e titulo: ' . $passos);
$commit = array_search('COMMIT', $banco->passos, true);
$t162 = array_search(true, array_map(static fn (string $passo): bool => str_contains($passo, 'INSERT INTO T162'), $banco->passos), true);
exigir($commit !== false && $t162 !== false && $t162 > $commit, 'a T162 fica depois do COMMIT');


[, $resposta, $banco] = comandoFin('financeiro', banco: bancoFin(array(
    'fx_fin_cab' => array(cabFin(array('T013_Flag_Travar_Nota' => 'S'))),
    'fx_fin_sem_contas' => array(array('T014_Codigo_Produto' => 'ABC', 'T014_Descricao_Produto' => 'PARAFUSO', 'D006_Codigo_CFOP' => '1.949')),
)));
exigir(str_contains($resposta['geral'] ?? '', 'ABC - PARAFUSO - CFOP: 1.949') && $banco->passos === array(), 'item sem financeiro barra a nota (form_func-ajax.php:487): ' . json_encode($resposta));

[, $resposta, $banco] = comandoFin('financeiro', banco: bancoFin(array('fx_fin_cab' => array(cabFin(array(
    'T013_Flag_Travar_Nota' => 'S', 'D006_Flag_Gera_Contas' => 'R', 'D024_D062_Id' => '6', 'T013_D021_Id' => '21', 'T013_Percentual_Comissao_Representante' => '1.5',
))))));
$titulo = (string) current(preg_grep('/^INSERT INTO T002 /', $banco->passos) ?: array(''));
exigir(str_contains($titulo, 'T002_D062_Id') && str_contains($titulo, "'6'") && str_contains($titulo, "'21'") && str_contains($titulo, "'1.5'") && str_contains($titulo, 'T002_Hora_Lancamento'), 'o titulo leva cobranca, representante e comissao (EST004.php:7886): ' . json_encode($banco->passos));

$falha = bancoFin(array('fx_fin_cab' => array(cabFin(array('T013_Flag_Travar_Nota' => 'S')))));
$falha->recusar = array('INSERT INTO T001 ');
[, $resposta, $banco] = comandoFin('estoque', banco: $falha);
exigir(($resposta['ok'] ?? true) === false && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true), 'o erro do historico desfaz: ' . json_encode($banco->passos));

[, $resposta] = comandoFin('cancelar', array('motivo' => ''));
exigir(($resposta['geral'] ?? '') === Finalizar::MOTIVO, 'motivo obrigatorio: ' . json_encode($resposta));

[, $resposta] = comandoFin('cancelar', array('motivo' => 'errei'), bancoFin(array('fx_cancelar_aberta' => array(array('T013_Id' => '900')))));
exigir(($resposta['geral'] ?? '') === Finalizar::ABERTA, 'aberta nao cancela: ' . json_encode($resposta));

[, $resposta] = comandoFin('cancelar', array('motivo' => 'errei'), bancoFin(array('fx_cancelar_cancelada' => array(array('T013_Id' => '900')))));
exigir(($resposta['geral'] ?? '') === Finalizar::JA_CANCELADA, 'ja cancelada: ' . json_encode($resposta));

[, $resposta] = comandoFin('cancelar', array('motivo' => 'errei'), bancoFin(array('fx_frete_remocao' => array(array('T013A_Id' => '1')))));
exigir(($resposta['geral'] ?? '') === 'Nota com frete NFS rateado não pode ser excluída ou cancelada.', 'frete NFS trava o cancelamento: ' . json_encode($resposta));

[, $resposta, $banco] = comandoFin('cancelar', array('motivo' => 'errei'), bancoFin(array('fx_cancelar_oc' => array(array('T224_Id' => '500')))));
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '3'") && str_contains($passos, "T013_Flag_Cancelada = 'S'") && str_contains($passos, "T001_Flag_Operacao = 'C'") && str_contains($passos, "T015_Flag_Cancelada = 'S'"), 'cancela e devolve a OC: ' . $passos);

$cancelada = array('fx_fin_cab' => array(cabFin(array('T013_Flag_Cancelada' => 'S'))), 'fx_reverter_itens' => array(array('T014_Id' => '81')));
[, $resposta, $banco] = comandoFin('reverter', banco: bancoFin($cancelada));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "T013_Flag_Cancelada = 'N'") && str_contains(implode("\n", $banco->passos), "T013_Flag_Travar_Nota = 'N'"), 'reverte: ' . implode("\n", $banco->passos));
$sqls = array('UPDATE T013 SET', "UPDATE T014 SET T014_Flag_Cancelada = 'N'", 'DELETE FROM T001 WHERE T001_T014_Id = 81', 'DELETE FROM T289 WHERE T289_T014_Id = 81',
    'CALL T013_Gravar_Totalizacao(', 'DELETE FROM T015 WHERE T015_T013_Id = ', 'DELETE FROM T002 WHERE T002_T013_Id = ', 'COMMIT');
$anterior = -1;
foreach ($sqls as $trecho) {
    $posicao = strpos(implode("\n", $banco->passos), $trecho);
    exigir($posicao !== false && $posicao > $anterior, 'a nota revertida volta sem historico nem titulo (EST004.php:6467): ' . $trecho . "\n" . implode("\n", $banco->passos));
    $anterior = (int) $posicao;
}

[, $resposta, $banco] = comandoFin('reverter');
exigir(($resposta['geral'] ?? '') === Finalizar::NAO_CANCELADA && $banco->passos === array(), 'nota aberta nao reverte: ' . json_encode($resposta) . json_encode($banco->passos));

[, $resposta, $banco] = comandoFin('reverter', banco: bancoFin(array('fx_reverter_itens' => static fn () => false) + $cancelada));
exigir(($resposta['ok'] ?? true) === false && !in_array('COMMIT', $banco->passos, true) && !str_contains(implode("\n", $banco->passos), 'DELETE'), 'itens ilegiveis desfazem a reversao: ' . json_encode($banco->passos));

[, $resposta] = comandoFin('excluir', banco: bancoFin(array('fx_fin_cab' => array(cabFin(array('T013_Flag_Travar_Nota' => 'S'))))));
exigir(($resposta['geral'] ?? '') === Finalizar::JA_COMPRAS, 'finalizada nao exclui: ' . json_encode($resposta));

[, $resposta, $banco] = comandoFin('excluir', banco: bancoFin(array('fx_excluir_oc' => array(array('T224_Id' => '500')))));
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "T224_Flag_Status = '3'") && str_contains($passos, 'DELETE FROM T013 '), 'exclui a aberta e devolve a OC: ' . $passos);

$linhaCusto = static fn (string $id, string $operacao, string $quantidade): array => array('T001_Id' => $id, 'T001_Quantidade' => $quantidade, 'T001_Flag_Operacao' => $operacao, 'T001_Flag_Atualiza_Custo' => 'S',
    'T001_Quantidade_Saldo' => '0', 'T001_Valor_Custo_Unitario' => '12', 'T001_Valor_Custo_Medio_Unitario' => '0', 'T001_T066_Id' => '1', 'T001_Flag_MMF' => '', 'T001_Data_Lancamento' => '2026-01-12',
    'Preco' => '12', 'T001_Valor_ST_Unitario' => '0', 'Mes' => '20261', 'T001_Valor_Custo_Mes_Anterior' => '0', 'T001_Valor_Custo_Medio_Mes_Anterior' => '0', 'T001_Quantidade_Saldo_Mes_Anterior' => '0',
    'T001_Quantidado_Saldo_Locacao' => '0', 'T001_Estoque_Locacao' => '', 'D004_Flag_Somar_Estoque_Fisico' => 'S');
$custoEstoque = array('C031' => array(
    'tipoCusto' => 'E', 'custoPrincipal' => 'M', 'custoSecundario' => 'U', 'custoZerado' => 'T',
    'custoMaisRecenteUtilizado' => 'M', 'estoqueUtilizadoFormarCusto' => 'F',
));
$historicoCusto = array(
    'fx_reprocessa' => array(array('T014_D009_Id' => '40')),
    'FROM T001 LEFT JOIN T066' => array($linhaCusto('1', 'B', '5'), $linhaCusto('2', 'E', '2')),
);
[, $resposta, $banco] = comandoFin('reprocessar', banco: bancoFin($historicoCusto), hardness: $custoEstoque);
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true, 'reprocessar: ' . json_encode($resposta));
foreach (array(
    "D009_Valor_Custo_Medio_Unitario = '12.000000'", "D009_Valor_Custo_Compra = '12.000000'", "D009_Valor_Custo_Ultima_Compra = '12.000000'",
    "D009_Valor_Custo_Tabela = '8.500000'", "D009_Valor_Melhor_Custo = '8.500000'", "D009_Data_Ultima_Entrada = '2026-01-12'",
    "D009_Flag_Custo_Utilizado = 'M'",
) as $trecho) {
    exigir(str_contains($passos, $trecho), 'reprocessar grava o custo do cadastro (form_func-ajax.php:464, CAD002.php:1637, 7392, 7534): ' . $trecho . "\n" . $passos);
}

// CAD002.php:7392: tipoCusto vazio usa o custo mais recente, não a regra do estoque.
[, $resposta, $banco] = comandoFin('reprocessar', banco: bancoFin($historicoCusto + array(
    'T001_Flag_Atualiza_Custo = \'S\' AND T001_Flag_Operacao NOT IN' => array(array(
        'T001_Valor_Custo_Medio_Unitario' => '10', 'T001_Valor_Custo_Unitario' => '14', 'T001_Data_Lancamento' => '2026-01-12',
        'T001A_Valor_Custo_Unitario_Liquido' => '11',
    )),
)), hardness: array('C031' => array('tipoCusto' => '', 'custoMaisRecenteUtilizado' => 'M')));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "D009_Valor_Custo_Compra = '10.000000'"), 'tipoCusto vazio usa o médio mais recente (CAD002.php:7508): ' . implode("\n", $banco->passos));

// CAD002.php:7508: custoMaisRecenteUtilizado diferente de M usa a última compra.
[, $resposta, $banco] = comandoFin('reprocessar', banco: bancoFin($historicoCusto + array(
    'T001_Flag_Atualiza_Custo = \'S\' AND T001_Flag_Operacao NOT IN' => array(array(
        'T001_Valor_Custo_Medio_Unitario' => '10', 'T001_Valor_Custo_Unitario' => '14', 'T001_Data_Lancamento' => '2026-01-12',
        'T001A_Valor_Custo_Unitario_Liquido' => '11',
    )),
)), hardness: array('C031' => array('tipoCusto' => 'R', 'custoMaisRecenteUtilizado' => '')));
exigir(($resposta['ok'] ?? false) === true && str_contains(implode("\n", $banco->passos), "D009_Valor_Custo_Compra = '14.000000'"), 'sem M, o mais recente é a última compra (CAD002.php:7508): ' . implode("\n", $banco->passos));

// CAD002.php:7534: o melhor custo é o da D069, mesmo quando o produzido troca o custo de tabela.
[, $resposta, $banco] = comandoFin('reprocessar', banco: bancoFin($historicoCusto + array(
    'D009_Data_Atualizacao_Preco_Tabela' => array(array(
        'D009_Id' => '40', 'D009_Data_Atualizacao_Preco_Tabela' => '2025-06-01', 'D009_Valor_Preco_Tabela' => '0',
        'D009_Valor_Custo_Medio_Unitario' => '12', 'D009_Valor_Custo_Ultima_Compra' => '12', 'D009_Quantidade_Estoque' => '7',
        'D009_Quantidade_Estoque_Liquido' => '7', 'D009_Data_Ultima_Entrada' => '2026-01-12', 'D009_ICF_1' => '0',
        'D009_C004_Id' => '3', 'D009_D069_Id' => '9', 'D049_Flag_Tipo' => 'PD', 'D049_Percentual_Acrescimo_Custo' => '0',
        'D049_Id' => '71', 'D001_Id' => '70', 'D001_Codigo_Produto' => 'ABC', 'D001_Descricao_Produto' => 'PARAFUSO',
        'D009A_Valor_Custo_Liquido_Ultima_Compra' => '11',
    )),
    'FROM D074 LEFT JOIN D001' => array(array('Custo' => '10', 'Data_Custo' => '2026-01-05')),
    'FROM D075' => array(array('Custo' => '3')),
    'FROM D076' => array(array('Custo' => '2')),
)), hardness: $custoEstoque);
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "D009_Valor_Custo_Tabela = '15.000000'") && str_contains($passos, "D009_Valor_Melhor_Custo = '8.500000'"), 'o produzido grava o melhor custo da D069 (CAD002.php:7377, 7534): ' . $passos);

// A leitura recusada pelo banco não vira "sem itens" (EST004.php:8113): nada é marcado como finalizado.
foreach (array('fx_estoque_itens', 'fx_estoque_ja', 'fx_sped', 'fx_estoque_faltou', 'fx_estoque_oc') as $marca) {
    [, $resposta, $banco] = comandoFin('estoque', banco: bancoFin(array('fx_fin_cab' => array(cabFin(array('T013_Flag_Travar_Nota' => 'S'))), $marca => static fn (): bool => false)));
    exigir(($resposta['geral'] ?? '') === Nota::LEITURA && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true), $marca . ' recusada desfaz: ' . json_encode(array($resposta, $banco->passos)));
}
[, $resposta, $banco] = comandoFin('compras', banco: bancoFin(array('fx_cmp_qtd' => static fn (): bool => false)));
exigir(($resposta['geral'] ?? '') === Nota::LEITURA && $banco->passos === array(), 'conferencia recusada nao trava a nota: ' . json_encode($resposta));

// gPegaRelacionamento (EST004.php:4671 e 4700).
$vinculo = static fn (string $tabela, string $coluna, array $isentas): BancoFalso => bancoFin(array(
    'fx_vinculo' => static fn (string $sql): array => str_contains($sql, $coluna === 'T014' ? '%T014_Id' : '%T013_Id')
        ? array(array('TABLE_NAME' => $isentas[0], 'COLUMN_NAME' => $isentas[0] . '_' . $coluna . '_Id'), array('TABLE_NAME' => $tabela, 'COLUMN_NAME' => $tabela . '_' . $coluna . '_Id')) : array(),
    'FROM `' . $tabela . '`' => array(array('1' => '1')),
));
[, $resposta, $banco] = comandoFin('excluir', banco: $vinculo('T316', 'T014', array('T001')));
exigir(($resposta['geral'] ?? '') === sprintf(Finalizar::VINCULO_ITEM, 'T316') && in_array('ROLLBACK', $banco->passos, true) && !str_contains(implode("\n", $banco->passos), 'DELETE FROM'), 'item usado em outra tabela: ' . json_encode($resposta));
exigir(!str_contains(implode("\n", $banco->consultas), 'FROM `T001`'), 'a T001 nao trava');
[, $resposta, $banco] = comandoFin('excluir', banco: $vinculo('T297', 'T013', array('T154')));
exigir(($resposta['geral'] ?? '') === sprintf(Finalizar::VINCULO, 'T297') && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true), 'nota usada em outra tabela desfaz: ' . json_encode($resposta));

// A T001 completa e o que a entrada muda no cadastro, na OC e no saldo (EST004.php:8226-8733).
$entrada = array('fx_fin_cab' => array(cabFin(array('T013_Flag_Travar_Nota' => 'S', 'T013_Valor_Dolar' => '5'))));
$item = static fn (array $sobre = array()): array => array('fx_estoque_itens' => array($sobre + array(
    'T014_Id' => '81', 'T014_D009_Id' => '40', 'T014_Quantidade' => '2', 'quantidade_rateio' => '4', 'T014_Valor_Custo_Unitario' => '10', 'T014_Valor_Custo_Final_Unitario' => '12',
    'T014_Codigo_Produto' => 'FORN-1', 'T014_C004_Id' => '3', 'T014_D006_Id' => '12', 'T014_T066_Id' => '1', 'T066_D004_Id' => '77', 'T014_Valor_ICMS' => '8', 'T014_Aliquota_ICMS' => '18',
    'T014_Valor_IPI' => '4', 'T014_Valor_ICMS_Substituicao' => '22', 'T014_Valor_Frete' => '6', 'T014A_Valor_Frete_NFS' => '1', 'T014_Valor_ICMS_Diferenca_Aliquotas' => '3',
    'D006_Flag_Estoque' => 'C', 'D006_Flag_Venda_Compra_Outros' => 'C', 'D006_Flag_Atualiza_Custo' => 'S', 'D001_Id' => '70', 'D049_Id' => '71', 'D001_Codigo_Produto' => 'ABC',
    'D049_Origem_Mercadoria' => '0', 'T014_Flag_Origem_Produto' => '1', 'D049_Flag_ICF_Temporario' => 'S', 'D009_Valor_Preco_Tabela' => '9', 'T014_Codigo_Barras' => '789',
    'T014A_Codigo_Barras_Tributavel' => '790', 'T014A_Ficha_Conteudo_Importacao' => 'FCI-1', 'T225_Id' => '6', 'T219_Id' => '7', 'T219_T006_Id' => '8',
)));
$liga = array('C031' => array('atualizarOrigemProdutoComNotaRecebida' => 'S', 'zeraCustoManualFinalizarEstoqueEntrada' => 'S', 'cadastrarGtinApartirDeNF' => 'S'));
$linha = static fn (string $id, string $operacao, string $quantidade): array => array('T001_Id' => $id, 'T001_Quantidade' => $quantidade, 'T001_Flag_Operacao' => $operacao, 'T001_Flag_Atualiza_Custo' => 'S',
    'T001_Quantidade_Saldo' => '0', 'T001_Valor_Custo_Unitario' => '12', 'T001_Valor_Custo_Medio_Unitario' => '0', 'T001_T066_Id' => '1', 'T001_Flag_MMF' => '', 'T001_Data_Lancamento' => '2026-01-12',
    'Preco' => '12', 'T001_Valor_ST_Unitario' => '0', 'Mes' => '20261', 'T001_Valor_Custo_Mes_Anterior' => '0', 'T001_Valor_Custo_Medio_Mes_Anterior' => '0', 'T001_Quantidade_Saldo_Mes_Anterior' => '0',
    'T001_Quantidado_Saldo_Locacao' => '0', 'T001_Estoque_Locacao' => '', 'D004_Flag_Somar_Estoque_Fisico' => 'S');
[, $resposta, $banco] = comandoFin('estoque', hardness: $liga, banco: bancoFin($entrada + $item() + array(
    'fx_estoque_oc' => array(
        array('T224_Id' => '500', 'T224_Flag_Status' => '8', 'pedida' => '10', 'recebida' => '10'),
        array('T224_Id' => '501', 'T224_Flag_Status' => '8', 'pedida' => '10', 'recebida' => '4'),
    ),
    'FROM T001 LEFT JOIN T066' => array($linha('1', 'B', '5'), $linha('2', 'E', '2')),
)));
$passos = implode("\n", $banco->passos);
$t001 = (string) current(preg_grep('/^INSERT INTO T001 /', $banco->passos) ?: array(''));
preg_match('/\((.+?)\) VALUES \((.+)\)$/s', $t001, $partes);
$t001 = array_combine(explode(', ', $partes[1] ?? ''), str_getcsv($partes[2] ?? '', ',', "'", ''));
$t001 = array_map(static fn (?string $v): string => trim((string) $v, " '"), $t001);
exigir(($resposta['ok'] ?? false) === true, 'estoque completo: ' . json_encode($resposta));
foreach (array('T001_D004_Id' => '77', 'T001_Quantidade' => '2.000000', 'T001_Valor_ICMS' => '2.000000', 'T001_Valor_IPI' => '1.000000', 'T001_Valor_ST' => '5.500000',
    'T001_Percentual_ST' => '50.000000', 'T001_Valor_Frete' => '2.000000', 'T001_Valor_ICMS_Diferenca_Aliquotas' => '1.500000', 'T001_Valor_Custo_Unitario' => '12.000000') as $coluna => $valor) {
    exigir(($t001[$coluna] ?? '') === $valor, 'T001 ' . $coluna . ': ' . json_encode($t001));
}
exigir(str_contains($passos, '-,,18% ICMS,,2,00') && str_contains($passos, '=,,Custo Final,,12,00'), 'demonstrativo: ' . $passos);
foreach (array("D049_Origem_Mercadoria = '1'", "D049_Flag_ICF_Temporario = 'X'", 'D009_Valor_Preco_Tabela = 0', "D009A_Ficha_Conteudo_Importacao = 'FCI-1'", "D001_Codigo_Barras = '789'",
    "D001_Codigo_Barras_Tributavel = '790'", 'INSERT INTO D083 ', 'INSERT INTO T241 ', "T006_T225_Id = '6'", "T224_Flag_Status = '10'", "T224_Flag_Status = '9'", "D009_Quantidade_Estoque = '7.000000'",
    'D009_Valor_Custo_Medio_Unitario', 'D009_Valor_Custo_Ultima_Compra', 'D009_Data_Ultima_Entrada') as $trecho) {
    exigir(str_contains($passos, $trecho) && strpos($passos, $trecho) < strpos($passos, 'COMMIT'), 'a entrada grava ' . $trecho . "\n" . $passos);
}

[, , $banco] = comandoFin('estoque', banco: bancoFin($entrada + $item(array('D049_Flag_Nacional_Importado' => 'I', 'T014_Codigo_Produto' => 'ABC')) + array('fx_estoque_t241' => array(array('T241_Id' => '1')))));
$passos = implode("\n", $banco->passos);
exigir(str_contains($passos, '=,,Custo Final US,,2,40'), 'o importado grava o custo em dolar: ' . $passos);
foreach (array('D049_Origem_Mercadoria', 'D009_Valor_Preco_Tabela', 'D001_Codigo_Barras', 'INSERT INTO D083', 'INSERT INTO T241') as $trecho) {
    exigir(!str_contains($passos, $trecho), 'sem a configuracao, ou ja cadastrado, nao grava ' . $trecho . "\n" . $passos);
}

$falha = bancoFin($entrada);
$falha->recusar = array('UPDATE D009 SET');
[, $resposta, $banco] = comandoFin('estoque', banco: $falha);
exigir(($resposta['ok'] ?? true) === false && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true), 'sem o saldo a entrada desfaz: ' . json_encode($resposta));

// O cancelamento devolve o saldo (EST004.php:6328): a entrada cancelada sai da conta.
[, $resposta, $banco] = comandoFin('cancelar', array('motivo' => 'errei'), bancoFin(array(
    'fx_reprocessa' => array(array('T014_D009_Id' => '40')),
    'FROM T001 LEFT JOIN T066' => array($linha('1', 'B', '5'), $linha('2', 'C', '2')),
)));
$passos = implode("\n", $banco->passos);
exigir(($resposta['ok'] ?? false) === true && str_contains($passos, "D009_Quantidade_Estoque = '5.000000'") && str_contains($passos, 'UPDATE T072 SET'), 'o cancelamento refaz o saldo: ' . $passos);
[, $resposta, $banco] = comandoFin('cancelar', array('motivo' => 'errei'), bancoFin(array('fx_reprocessa' => static fn (): bool => false)));
exigir(($resposta['geral'] ?? '') === Nota::LEITURA && in_array('ROLLBACK', $banco->passos, true) && !in_array('COMMIT', $banco->passos, true), 'produtos ilegiveis desfazem o cancelamento: ' . json_encode($resposta));

echo "ok\n";
