<?php

// Nota sem pedido: finalizar (ticket 03 de .scratch/incluir-nota): finalizarNf (VEN003.php:6777),
// validarEstoqueNotaFiscal (7378) e continuarLiberacao (8359), pela rota JSON da ficha da nota.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

// A nota 900 da empresa 3: 10 do produto 900 a 2,50 mais 10,00 de IPI e frete = 35,00, numa parcela.
$banco = static function (array $nota = array(), array $cfop = array(), array $item = array(), array $antes = array()): BancoFalso {
    $falso = new BancoFalso(array(), '81');
    foreach ($antes as $trecho => $resposta) {
        $falso->quando($trecho, $resposta);
    }
    return $falso
        ->quando('SELECT T007_Id FROM T007 WHERE T007_Id', array(array('T007_Id' => '900')))
        ->quando('AS NoPortal', array($nota + array('T007_Flag_ACP' => '6', 'T007_Flag_Cancelada' => 'N', 'T007_Flag_Inutilizado' => 'N', 'T007_Numero_Protocolo_Nfe' => '',
            'T007_Numero_Recibo_Nfe' => '', 'T007_Chave_Acesso_Nfe' => '', 'T007_Flag_Travar_Nota' => 'N', 'T007_Flag_Analise_Credito' => '0', 'NoPortal' => '0', 'Devolvidos' => '0')))
        ->quando('AS PrimeiroItem', array($cfop + array('D006_Id' => '12', 'D006_Codigo_CFOP' => '5.102', 'D006_Flag_Gera_Contas' => 'R', 'D006_Flag_MMF' => 'S', 'D006_Flag_Inativo' => 'N',
            'D006_Flag_Estado' => 'D', 'D006_D059_Id' => '1', 'D006_D014_Id' => '7', 'D014_D032_Id' => '8', 'PrimeiroItem' => '81')))
        ->quando('AS NumeroGravado', array($nota + array('NumeroGravado' => '', 'T007_C004_Id' => '3', 'T007_D024_Id' => '55', 'T007_T005_Id' => '0', 'T007_T075_Id' => '0', 'T007_Flag_Finalidade_NFe' => '1',
            'T007_Flag_Entrada_Saida' => 'S', 'T007_Flag_Expedicao' => null, 'T007_Data_Emissao' => '2026-12-28', 'T007_Origem_Chave_Acesso' => '', 'T007_Observacao_Nota_Fiscal_1' => '',
            'T007_Valor_Mao_Obra' => '0', 'Referencias' => '0', 'ReferenciasDosItens' => '0', 'T007_D148_Id_Entrega' => '0', 'T007_D021_Id' => '0', 'D024_Nome_Empresa' => 'ACO FORTE', 'D024_D062_Id' => '2',
            'D024_Flag_Enviar_Banco_Protestar' => 'N', 'D024_Percentual_Desconto_Tabela' => '0', 'D030_Nome_Pais' => 'BRASIL', 'ufCliente' => 'SC', 'ufEmpresa' => 'SC',
            'C004_Cnpj' => '11.222.333/0001-44', 'C004_Banco_Dados' => 'fixar', 'C004_Observacao_Fiscal' => 'OBS DA EMPRESA', 'C004_Ultimo_Numero_Nota_Fiscal_Eletronica' => '41')))
        ->quando('AS ItemDaNota', array($item + array('ItemDaNota' => '81', 'T008_D009_Id' => '900', 'T008_T006_Id' => '0', 'T008_T008_Id' => '0', 'T008_T066_Id' => '66', 'T008_Codigo_Produto' => 'P10',
            'T008_Descricao_Produto' => 'PARAFUSO', 'T008_Quantidade' => '10', 'T008_Valor_Preco_Unitario' => '2.5', 'D009_C004_Id' => '3', 'D006_Codigo_CFOP' => '5.102', 'D006_Flag_Estoque' => 'D',
            'D006_Flag_Venda_Compra_Outros' => 'V', 'D006_Flag_Unidade_Tributavel' => 'N', 'D005_D037_Id_Tributavel' => '0', 'D001_Quantidade_Tributavel' => '0',
            'Fornecedor' => 'FORNECEDOR', 'D024_Data_Irregular' => '0000-00-00', 'StLancado' => '0')))
        ->quando('SELECT T008_Id, T008_D009_Id', array(array('T008_Id' => '81', 'T008_D009_Id' => '900', 'T008_D006_Id' => '12', 'T008_Codigo_Produto' => 'P10', 'T008_Flag_Calculo_Manual' => 'N')))
        ->quando('AS TotalComercial', array($nota + array('TotalComercial' => '35.00', 'T007_Valor_Total' => '35.00', 'T007_Valor_Desconto' => '0', 'T007_Valor_ICMS_Substituicao_Retencao' => '0', 'Base' => '25.00',
            'T007_Percentual_Comissao' => '0', 'T007_Percentual_Comissao_Representante' => '0', 'T007_Percentual_Comissao_Externo' => '0', 'T007_Percentual_Comissao_Usuario' => '0',
            'T007_Data_Emissao' => '2026-12-28', 'T007_D027_Id' => '4', 'T007_Pgto_Parcelas' => '1', 'T007_Pgto_Primeiro_Vcto_Tipo' => 'DIAS', 'T007_Pgto_Primeiro_Vcto_Valor' => '28', 'T007_Pgto_Dias_Vcto_Tipo' => 'INTERVALO', 'T007_Pgto_Dias_Vcto_Valor' => '28',
            'NaPrimeira' => '0', 'D006_Flag_Gera_Contas' => 'R')))
        ->quando('AS ParcelaDaNota', array(array('ParcelaDaNota' => '71', 'T118_Valor_Parcela' => '35.00', 'D027_Portador' => 'BANCO', 'D027_Tipo_Forma_Pagamento_NFCE' => '15',
            'D027_D007_Id' => '0', 'D007_Flag_Ativo' => null)))
        ->quando('FROM T118 LEFT JOIN D027', array(array('Id' => '71', 'Numero_Parcela' => '1', 'Data_Vencimento' => '2027-01-25', 'Prazos_Dias' => '28', 'Valor_Parcela' => '35.00', 'D027_Id' => '4',
            'D027_Flag_Baixa_Automatica' => 'N', 'D027_Flag_Boleto' => 'N', 'D027_D007_Id' => '0', 'Base' => '2026-12-28', 'Hoje' => '2026-12-28')))
        ->quando('AS Ultimo', array(array('Ultimo' => '41', 'C004_Ultimo_Numero_Serie_NFE' => '1', 'C004_Ultimo_Numero_Serie_NFCE' => '1')))
        ->quando("T007_Numero_Nota_Fiscal = '41'", array(array('T007_Id' => '899')))
        ->quando('ROUND(T007_Numero_Nota_Fiscal) DESC', array(array('T007_Numero_Nota_Fiscal' => '41', 'T007_Empresa_Usuaria_Cnpj' => '11222333000144')))
        ->quando('DATABASE()', array(array('Base' => 'fixar')))
        ->quando('D009_Data_Atualizacao_Preco_Tabela', array(array('D009_Id' => '900', 'D009_ICF_1' => '1', 'D009_C004_Id' => '3', 'D049_Id' => '1')))
        ->quando('SELECT D009_Id, IFNULL(D009A_Id', array(array('D009_Id' => '900', 'D009A_Id' => '1')))
        ->quando('AS total,', array(array('total' => '35', 'peso' => '0', 'cubagem' => '0')))
        ->quando('AS Desde', array(array('T001_D009_Id' => '900', 'Desde' => '2026-12-28', 'Entrada' => ($item['D006_Flag_Estoque'] ?? 'D') === 'C' ? '1' : '0')))
        ->quando('SELECT T007.*', array(array('T007_Observacao_Nota_Fiscal_1' => 'OBS DA EMPRESA ')))
        ->quando('SELECT DISTINCT D006_Observacao', array(array('D006_Observacao' => 'OBS DO CFOP')))
        ->quando('FROM T289', array(array('T289_Id' => '5', 'T289_Quantidade_Saldo' => '4', 'T289_Flag_Operacao' => 'E', 'T289_Valor_Base_ICMS_Substituicao_Unitario' => '1',
            'T289_Valor_ICMS_Substituicao_Unitario' => '0.5', 'T289_Base_ICMS_Substituto_Unitario' => '0', 'T289_Valor_ICMS_Substituto_Unitario' => '0')));
};
$finalizar = static fn (BancoFalso $falso, array $c031 = array(), array $dados = array('confirmado' => 'S')): array
    => pedirJson('ven', 'notas', 'comando/finalizar', '', array('chave' => '900') + $dados, true, array(16), $falso, array('C031' => $c031));
$gravado = static fn (BancoFalso $falso): string => in_array('COMMIT', $falso->passos, true) ? implode("\n", $falso->passos) : '';
$aceita = static function (string $caso, BancoFalso $falso, array $c031 = array()) use ($finalizar, $gravado): string {
    [, $r, $falso] = $finalizar($falso, $c031);
    exigir(($r['ok'] ?? null) === true && $gravado($falso) !== '', $caso . ': ' . json_encode($r, JSON_UNESCAPED_UNICODE));
    return $gravado($falso);
};
$recusa = static function (string $caso, BancoFalso $falso, string $motivo, array $c031 = array()) use ($finalizar, $gravado): void {
    [, $r, $falso] = $finalizar($falso, $c031);
    exigir(($r['ok'] ?? null) === false && str_contains((string) ($r['geral'] ?? ''), $motivo) && $gravado($falso) === '' && in_array('ROLLBACK', $falso->passos, true),
        $caso . ': ' . json_encode($r, JSON_UNESCAPED_UNICODE));
};

// Antes de gravar, pergunta.
[, $r, $falso] = $finalizar($banco(), dados: array());
exigir(($r['ok'] ?? null) === false && ($r['confirmar'] ?? '') !== '' && $falso->passos === array(), 'pergunta antes: ' . json_encode($r));

// Finalizar numera, totaliza, baixa o estoque, gera o título, refaz o histórico e trava a nota, numa transação só.
$falso = $banco();
$sql = $aceita('finaliza', $falso);
foreach (array("T007_Numero_Nota_Fiscal = '42', T007_Serie = '1'", "C004_Ultimo_Numero_Nota_Fiscal_Eletronica = '42'", "CALL T008_Gravar_Totalizacao_4('81')", "CALL T007_Gravar_Totalizacao_4('900')",
    'INSERT INTO T001', 'INSERT INTO T290', 'INSERT INTO T002', "'42A'", "'2027-01-25'", "'35.00'", 'UPDATE D009 SET D009_Quantidade_Estoque', "T007_Flag_Travar_Nota = 'S'", "T007_Flag_Almoxarifado = 'S'",
    'T007A_Flag_Escritura_Sped_Contribuicoes', 'OBS DO CFOP') as $trecho) {
    exigir(str_contains($sql, $trecho), 'a finalizacao sem ' . $trecho . ': ' . $sql);
}
$ordem = array_map(static fn (string $trecho): int => (int) strrpos($sql, $trecho), array('CALL T007_', 'INSERT INTO T001', 'UPDATE D009 SET D009_Quantidade_Estoque', 'INSERT INTO T002'));
$certa = $ordem;
sort($certa);
exigir($ordem === $certa, 'totaliza antes do histórico, e o histórico antes do saldo: ' . $sql);
$primeira = (int) array_key_first(array_filter($falso->consultas, static fn (string $c): bool => str_contains($c, 'FOR UPDATE')));
[$empresa, $daNota, $relida] = array_slice($falso->consultas, $primeira, 3);
exigir(str_contains($empresa, 'FROM C004') && str_contains($daNota, 'FROM T007') && str_contains($daNota, 'FOR UPDATE') && str_contains($relida, 'AS NoPortal'),
    'trava a empresa e a nota antes de ler: ' . json_encode(array($empresa, $daNota, $relida)));

// Já numerada, fica com o número; só sobe o último da empresa quando é maior.
$sql = $aceita('ja numerada', $banco(array('NumeroGravado' => '40', 'T007_Serie' => '1')));
exigir(!str_contains($sql, "T007_Numero_Nota_Fiscal = '42'") && !str_contains($sql, 'UPDATE C004') && str_contains($sql, "'40A'"), 'mantem o numero: ' . $sql);

// O estoque: sem pedido recusa, salvo a opção da empresa; com pedido não confere.
$falta = array('AS Solicitado' => array(array('T008_Codigo_Produto' => 'P10', 'T008_Descricao_Produto' => 'PARAFUSO', 'D004_Local' => 'A1', 'Disponivel' => '4', 'Solicitado' => '10')));
$recusa('sem estoque', $banco(antes: $falta), 'P10 - PARAFUSO');
$aceita('sem estoque com a opcao', $banco(antes: $falta), array('permitirFinalizarNotaSemEstoque' => 'S'));
$aceita('sem estoque com pedido', $banco(array('T007_T005_Id' => '500'), item: array('T008_T006_Id' => '600', 'T008_T066_Id' => '0'), antes: $falta));
$recusa('separacao diferente da nota', $banco(array('T007_T005_Id' => '500'), item: array('T008_T006_Id' => '600'), antes: array('AS Baixado' => array(array('T008_Codigo_Produto' => 'P10', 'T008_Quantidade' => '10', 'Baixado' => '4')))), 'P10');

// O CFOP incoerente com a operação, e os CFOPs que não combinam entre si.
$recusa('CFOP de entrada em nota de saida', $banco(item: array('D006_Codigo_CFOP' => '1.102')), '1.102');
$recusa('CFOP de fora com cliente do estado', $banco(cfop: array('D006_Flag_Estado' => 'F')), 'fora do Estado');
$recusa('cliente de fora do pais', $banco(array('D030_Nome_Pais' => 'CHILE')), 'internacional');
$cfops = static fn (array $outro): array => array('AS PrimeiroItem' => array_map(static fn (array $c): array => $c + array('D006_Id' => '12', 'D006_Codigo_CFOP' => '5.102', 'D006_Flag_Gera_Contas' => 'R',
    'D006_Flag_MMF' => 'S', 'D006_Flag_Inativo' => 'N', 'D006_Flag_Estado' => 'D', 'D006_D059_Id' => '1', 'D006_D014_Id' => '7', 'D014_D032_Id' => '8', 'PrimeiroItem' => '81'), array(array(), $outro)));
$recusa('gera contas diferente', $banco(antes: $cfops(array('D006_Flag_Gera_Contas' => 'N'))), 'gerar contas');
$recusa('dentro e fora do estado', $banco(antes: $cfops(array('D006_Flag_Estado' => 'F'))), 'dentro e fora do estado');
$recusa('CFOP inativo', $banco(cfop: array('D006_Flag_Inativo' => 'S')), 'desativad');
$recusa('CFOP sem conta', $banco(cfop: array('D006_D014_Id' => '0')), 'conta definida');
$aPagar = array('D006_Flag_Gera_Contas' => 'P', 'D006_D073_Id' => '9');
$recusa('CFOP a pagar sem conta', $banco(cfop: array('D006_D014_Id' => '0') + $aPagar), 'conta definida');
$recusa('CFOP a pagar sem centro de custo', $banco(cfop: array('D006_D073_Id' => null) + $aPagar), 'centro de custo');

// O que o item e a nota precisam ter.
$recusa('sem itens', $banco(antes: array('AS PrimeiroItem' => array())), 'não possui itens');
$recusa('sem locacao', $banco(item: array('T008_T066_Id' => '0')), 'locação');
$recusa('sem quantidade', $banco(item: array('T008_Quantidade' => '0')), 'quantidade');
$recusa('sem preco', $banco(item: array('T008_Valor_Preco_Unitario' => '0')), 'preço');
$recusa('de outra empresa', $banco(item: array('D009_C004_Id' => '4')), 'outra empresa');
$recusa('fornecedor irregular', $banco(item: array('D024_Data_Irregular' => '2026-01-01')), 'FORNECEDOR');
$recusa('sem unidade tributavel', $banco(item: array('D006_Flag_Unidade_Tributavel' => 'S')), 'tributável');
$recusa('complementar sem referencia', $banco(array('T007_Flag_Finalidade_NFe' => '2')), 'referenciada');
$aceita('complementar com referencia', $banco(array('T007_Flag_Finalidade_NFe' => '2', 'Referencias' => '1')));
$recusa('devolucao sem referencia', $banco(array('T007_Flag_Finalidade_NFe' => '4')), 'referenciada');
$recusa('total zero', $banco(array('T007_Valor_Total' => '0', 'TotalComercial' => '0')), 'maior que zero');

// As parcelas fecham com o total gravado; sem contas a receber, não há título.
$parcela = static fn (array $muda): array => array('AS ParcelaDaNota' => $muda === array() ? array() : array($muda + array('ParcelaDaNota' => '71', 'T118_Valor_Parcela' => '35.00',
    'D027_Portador' => 'BANCO', 'D027_Tipo_Forma_Pagamento_NFCE' => '15', 'D027_D007_Id' => '0', 'D007_Flag_Ativo' => null)));
$recusa('parcelas nao fecham', $banco(antes: $parcela(array('T118_Valor_Parcela' => '34.99'))), '34,99');
$recusa('sem parcela', $banco(antes: $parcela(array())), 'parcela');
$recusa('portador sem forma de pagamento', $banco(antes: $parcela(array('D027_Tipo_Forma_Pagamento_NFCE' => ''))), 'BANCO');
$recusa('portador de conta inativa', $banco(antes: $parcela(array('D027_D007_Id' => '3', 'D007_Flag_Ativo' => 'N'))), 'inativa');
$sql = $aceita('sem contas', $banco(cfop: array('D006_Flag_Gera_Contas' => 'N'), antes: $parcela(array())));
exigir(!str_contains($sql, 'INSERT INTO T002'), 'sem contas nao gera titulo: ' . $sql);

// O CFOP a pagar gera a T015 no lugar da T002, e a soma das parcelas também fecha. O SQL roda no dominio-nota-pagar-banco.php.
$daT015 = array('AS NumeroAPagar' => array(array('NumeroAPagar' => '1', 'T118_Data_Vencimento' => '2027-01-25', 'T118_Valor_Parcela' => '35.00')));
$sql = $aceita('CFOP a pagar', $banco(cfop: $aPagar, antes: $daT015));
exigir(substr_count($sql, 'INSERT INTO T015') === 1 && str_contains($sql, "'42A'") && str_contains($sql, "'2027-01-25'") && !str_contains($sql, 'INSERT INTO T002'), 'o titulo a pagar: ' . $sql);
$recusa('a pagar com parcelas que nao fecham', $banco(array('T007_Flag_Finalidade_NFe' => '2', 'Referencias' => '1'), $aPagar, antes: $parcela(array('T118_Valor_Parcela' => '34.99'))), '34,99');
$recusa('a pagar sem parcela', $banco(cfop: $aPagar, antes: $parcela(array())), 'contas a pagar e está sem parcela');
$sql = $aceita('complementar a pagar sem parcela', $banco(array('T007_Flag_Finalidade_NFe' => '2', 'Referencias' => '1'), $aPagar, antes: $parcela(array()) + array('AS NumeroAPagar' => array())));
exigir(!str_contains($sql, 'INSERT INTO T015'), 'a complementar sem parcela nao gera titulo: ' . $sql);

// O ST a pagar sai com qualquer CFOP, se a empresa o quer; sem conta ou centro de custo nas opções, recusa.
$comSt = array('T007_Valor_ICMS_Substituicao_Retencao' => '3');
$opcoes = array('gerarStContasPagar' => 'S', 'contaSTContasPagar' => '21', 'grupoSTContasPagar' => '22', 'portadorSTContasPagar' => '', 'centroCustoSTContasPagar' => '23', 'prazoDiasVencimentoGnreST' => '');
$sql = $aceita('ST a pagar', $banco($comSt), $opcoes);
exigir(substr_count($sql, 'INSERT INTO T015') === 1 && str_contains($sql, "'3.00'") && str_contains($sql, 'INSERT INTO T002'), 'o ST soma ao titulo a receber: ' . $sql);
exigir(!str_contains($aceita('ST com a opcao desligada', $banco($comSt), array('gerarStContasPagar' => 'N') + $opcoes), 'INSERT INTO T015'), 'desligada nao gera');
exigir(!str_contains($aceita('sem ST', $banco(), $opcoes), 'INSERT INTO T015'), 'sem ST nao gera');
$recusa('ST sem a conta', $banco($comSt), 'GNRE-ST', array('contaSTContasPagar' => '') + $opcoes);
$recusa('ST sem o centro de custo', $banco($comSt), 'GNRE-ST', array('centroCustoSTContasPagar' => '0') + $opcoes);
foreach (array('CFOP' => array($banco(cfop: $aPagar, antes: $daT015), array()), 'ST' => array($banco($comSt), $opcoes)) as $caso => [$quebra, $c031]) {
    $quebra->recusar = array('INSERT INTO T015');
    $recusa('a falha no titulo a pagar do ' . $caso, $quebra, 'Não foi possível', $c031);
}

// A nota refeita apaga o que a finalização anterior gravou; título em remessa segura a nota.
$sql = $aceita('refeita', $banco(antes: array('AS Desde' => array(array('T001_D009_Id' => '901', 'Desde' => '2026-12-01', 'Entrada' => '0')), 'SELECT D009_Id, IFNULL(D009A_Id' => array(array('D009_Id' => '901', 'D009A_Id' => '1')))));
exigir(str_contains($sql, "DELETE FROM T001 WHERE T001_T007_Id = '900'") && str_contains($sql, "DELETE FROM T002 WHERE T002_T007_Id = '900'") && str_contains($sql, "WHERE D009_Id = '901'"), 'refaz do zero: ' . $sql);
$recusa('titulo a pagar ja pago', $banco(antes: array('T015_Valor_Pago > 0' => array(array('T015_Id' => '1')))), 'já pago');
$recusa('titulo em remessa', $banco(antes: array('T002_T035_Id > 0' => array(array('T002_Id' => '1')))), 'remessa');

// A entrada soma no estoque e atualiza o custo do cadastro.
$falso = $banco(array('T007_Flag_Entrada_Saida' => 'E'), array('D006_Codigo_CFOP' => '1.949', 'D006_Flag_Gera_Contas' => 'N'), array('D006_Codigo_CFOP' => '1.949', 'D006_Flag_Estoque' => 'C', 'D006_Flag_Venda_Compra_Outros' => 'O'));
$sql = $aceita('entrada', $falso);
exigir($falso->ultima('D009_Data_Atualizacao_Preco_Tabela') !== '' && !str_contains($sql, 'INSERT INTO T290'), 'a entrada refaz o custo: ' . $sql);

// A nota da D.I.: a parcela "sem pagamento" vale zero, e a D.I. fica com a data de estoque depois do histórico. O SQL roda no dominio-nota-di-banco.php.
$daDi = array('T007_T075_Id' => '9', 'T007_Flag_Entrada_Saida' => 'E', 'Devolvidos' => '1');
$importa = array('D006_Codigo_CFOP' => '3.102', 'D006_Flag_Gera_Contas' => 'N', 'D006_Flag_Estado' => 'I');
$doItemDaDi = array('D006_Codigo_CFOP' => '3.102', 'D006_Flag_Estoque' => 'C', 'D006_Flag_Venda_Compra_Outros' => 'C');
$semPagamento = $parcela(array('T118_Valor_Parcela' => '0', 'D027_Portador' => 'SEM PAGAMENTO', 'D027_Tipo_Forma_Pagamento_NFCE' => '90'));
$sql = $aceita('nota da D.I.', $banco($daDi, $importa, $doItemDaDi, $semPagamento));
exigir(strpos($sql, 'SET T075_Data_Estoque = CURDATE()') > strpos($sql, 'INSERT INTO T001'), 'a data vem depois do historico: ' . $sql);
$recusa('a parcela zero so vale na D.I.', $banco(array('T007_T075_Id' => '0') + $daDi, $importa, $doItemDaDi, $semPagamento), 'difere do total');
$recusa('a D.I. que gera contas confere a soma', $banco($daDi, array('D006_Flag_Gera_Contas' => 'R') + $importa, $doItemDaDi, $semPagamento), 'difere do total');
$quebra = $banco($daDi, $importa, $doItemDaDi, $semPagamento);
$quebra->recusar = array('SET T075_Data_Estoque = CURDATE()');
$recusa('a falha na data da D.I.', $quebra, 'Não foi possível');

// A devolução gerada finaliza, devolve o ST ao lote da compra e não passa da quantidade da origem.
$devolucao = array('Devolvidos' => '1', 'ReferenciasDosItens' => '1', 'T007_Flag_Finalidade_NFe' => '4', 'T007_Flag_Entrada_Saida' => 'E');
$doItem = array('T008_T008_Id' => '70', 'D006_Codigo_CFOP' => '1.202', 'D006_Flag_Estoque' => 'C', 'D006_Flag_Venda_Compra_Outros' => 'DV');
$sql = $aceita('devolucao', $banco($devolucao, array('D006_Codigo_CFOP' => '1.202', 'D006_Flag_Gera_Contas' => 'N'), $doItem,
    array('T290_Quantidade FROM T290' => array(array('T290_Id' => '31', 'T290_T289_Id' => '5', 'T290_Quantidade' => '6'), array('T290_Id' => '32', 'T290_T289_Id' => '6', 'T290_Quantidade' => '6')))));
exigir(str_contains($sql, "T289_Quantidade_Saldo = T289_Quantidade_Saldo + '6.000000' WHERE T289_Id = '5'") && str_contains($sql, "T289_Quantidade_Saldo + '4.000000' WHERE T289_Id = '6'"), 'devolve o ST por lote: ' . $sql);
$recusa('devolucao de outra empresa', $banco($devolucao, antes: array('AS NoPortal' => array())), 'não encontrada');
$recusa('devolve demais', $banco($devolucao, array('D006_Flag_Gera_Contas' => 'N'), $doItem, array('AS Excedido' => array(array('T008_Codigo_Produto' => 'P10', 'Excedido' => '2')))), 'P10');

// A nota travada não finaliza de novo, e a falha em qualquer ponto desfaz número, estoque e títulos.
$recusa('ja finalizada', $banco(array('T007_Flag_Travar_Nota' => 'S')), 'já foi finalizada');
$recusa('autorizada', $banco(array('T007_Numero_Protocolo_Nfe' => '1422')), 'protocolo');
foreach (array('UPDATE T007 SET T007_Numero_Nota_Fiscal', 'CALL T007_Gravar_Totalizacao_4', 'INSERT INTO T001', 'INSERT INTO T290', 'UPDATE D009 SET', 'INSERT INTO T002', "T007_Flag_Almoxarifado = 'S'") as $trecho) {
    $quebra = $banco();
    $quebra->recusar = array($trecho);
    $recusa('a falha em ' . $trecho, $quebra, 'Não foi possível');
}

// Gravar na nota confere de novo, já dentro da transação, se ela não foi finalizada no meio.
foreach (array(array('notasitens', 'T008'), array('notasreferencias', 'T132')) as [$tela, $tabela]) {
    $quebra = $banco(antes: array('SELECT ' . $tabela . '_T007_Id' => array(array($tabela . '_T007_Id' => '900')), 'SELECT * FROM ' . $tabela => array(array($tabela . '_Id' => '81', $tabela . '_T007_Id' => '900'))));
    $quebra->recusar = array('SIGNAL SQLSTATE');
    [, $r, $quebra] = pedirJson('ven', $tela, 'excluir', '', array('chave' => '81', 'confirmado' => 'S'), true, array(16), $quebra);
    exigir(($r['ok'] ?? null) !== true && $gravado($quebra) === '', $tela . ' numa nota finalizada no meio: ' . json_encode($r));
}

// A locação do item: a que tem o produto; na nota travada ou de item do pedido, não muda.
$locar = static fn (BancoFalso $falso): array => pedirJson('ven', 'notasitens', 'comando/locacao', '', array('chaves' => array('81'), 'locacao' => 'A1'), true, array(16), $falso);
$doProduto = array('SELECT T008_T007_Id' => array(array('T008_T007_Id' => '900')), 'AS Locacoes' => array(array('T008_Id' => '81', 'T008_Codigo_Produto' => 'P10', 'T008_T007_Id' => '900', 'T008_T006_Id' => '0', 'Locacoes' => '1', 'Escolhida' => '66')));
[, $r, $falso] = $locar($banco(antes: $doProduto));
exigir(($r['ok'] ?? null) === true && str_contains($gravado($falso), "T008_T066_Id = '66'"), 'escolhe a locacao: ' . json_encode($r) . $gravado($falso));
[, $r, $falso] = $locar($banco(array('Devolvidos' => '1'), antes: $doProduto));
exigir(($r['ok'] ?? null) === true, 'a devolucao escolhe a locacao: ' . json_encode($r));
foreach (array(array(array(), array('Locacoes' => '0')), array(array(), array('T008_T006_Id' => '600')), array(array('T007_Flag_Travar_Nota' => 'S'), array())) as [$nota, $muda]) {
    [, $r, $falso] = $locar($banco($nota, antes: array('AS Locacoes' => array($muda + $doProduto['AS Locacoes'][0])) + $doProduto));
    exigir(($r['ok'] ?? null) === false && $falso->passos === array(), 'locacao recusada: ' . json_encode($r));
}

echo "ok\n";
