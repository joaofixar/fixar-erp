<?php

// Nota sem pedido: itens, totais, parcelas e referência (ticket 02 de .scratch/incluir-nota):
// incluirProduto (VEN003.php:10437), atualizarAliquotasNF (12436), pagamento (VEN001.php:6054) e
// incluirNotaReferenciada (13169), pela rota JSON da ficha da nota.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

// A nota 900 da empresa 3, do cliente 55; os itens 81 e 82 são dela.
$banco = static function (array $nota = array(), array $cfop = array(), array $antes = array()): BancoFalso {
    $falso = new BancoFalso(array(array('existe' => '1')), '81');
    foreach ($antes as $trecho => $resposta) {
        $falso->quando($trecho, $resposta);
    }
    return $falso
        ->quando('AS Cartas', array(array('T007_Numero_Nota_Fiscal' => '', 'T007_Valor_Total' => '110', 'T007_Flag_ACP' => '6', 'T007_Numero_Protocolo_Nfe' => '',
            'D024_Nome_Empresa' => 'ACO FORTE', 'D024_Cnpj' => '11.222.333/0001-44', 'D024_Cpf' => '', 'Cartas' => '0')))
        ->quando('AS NoPortal', array($nota + array('T007_Flag_ACP' => '6', 'T007_Flag_Cancelada' => 'N', 'T007_Flag_Inutilizado' => 'N', 'T007_Numero_Protocolo_Nfe' => '',
            'T007_Numero_Recibo_Nfe' => '', 'T007_Chave_Acesso_Nfe' => '', 'T007_Flag_Travar_Nota' => 'N', 'T007_Flag_Analise_Credito' => '0', 'NoPortal' => '0')))
        ->quando('T007_T134_Id, T007A_Tipo', array($nota + array('T007_D024_Id' => '55', 'T007_Data_Emissao' => '2026-12-28', 'T007_Flag_Finalidade_NFe' => '1', 'T007_Flag_Entrada_Saida' => 'S',
            'T007_T134_Id' => '0', 'T007_Id' => '900', 'T007_C004_Id' => '3', 'D024_Codigo_Beneficio_Fiscal' => '', 'C004_Flag_Tipo_Preenchimento_Reforma_Tributaria' => '1',
            'T007A_Flag_Conversao_Unidade' => 'N', 'T007A_Tipo_NF_Credito' => '', 'T007A_Tipo_NF_Debito' => '')))
        ->quando('SELECT D006_Flag_Devolucao', array($cfop + array('D006_Flag_Devolucao' => 'N', 'D006_Percentual_Desconto_CFOP' => '0', 'D006_Codigo_CFOP' => '5.102',
            'D006_Codigo_Beneficio_Fiscal' => 'N', 'D006_Valor_Codigo_Beneficio_Fiscal' => 'SC123')))
        ->quando('SELECT T008_T007_Id', array(array('T008_T007_Id' => '900')))
        ->quando('SELECT T008_Id, T008_D009_Id, T008_D006_Id, T008_T007_Id', array(array('T008_Id' => '81', 'T008_D009_Id' => '900', 'T008_D006_Id' => '12', 'T008_T007_Id' => '900')))
        ->quando('SELECT T008_Id, T008_D009_Id', array(
            array('T008_Id' => '81', 'T008_D009_Id' => '900', 'T008_D006_Id' => '12', 'T008_Codigo_Produto' => 'P10', 'T008_Flag_Calculo_Manual' => 'N'),
            array('T008_Id' => '82', 'T008_D009_Id' => '901', 'T008_D006_Id' => '12', 'T008_Codigo_Produto' => 'P11', 'T008_Flag_Calculo_Manual' => 'N'),
            array('T008_Id' => '83', 'T008_D009_Id' => '902', 'T008_D006_Id' => '12', 'T008_Codigo_Produto' => 'P12', 'T008_Flag_Calculo_Manual' => 'S'),
        ))
        ->quando('SELECT D027_Id', array(array('D027_Id' => '4', 'D027_Portador' => 'BANCO')))
        ->quando('AS TotalComercial', array($nota + array('TotalComercial' => '110.00', 'NaPrimeira' => '10.00', 'T007_Data_Emissao' => '2026-12-28', 'T007_D027_Id' => '4', 'T007_Pgto_Parcelas' => '3',
            'T007_Pgto_Primeiro_Vcto_Tipo' => 'DIAS', 'T007_Pgto_Primeiro_Vcto_Valor' => '28', 'T007_Pgto_Dias_Vcto_Tipo' => 'INTERVALO', 'T007_Pgto_Dias_Vcto_Valor' => '7', 'D006_Flag_Gera_Contas' => 'R')))
        ->quando('SELECT T118_T007_Id', array(array('T118_T007_Id' => '900', 'T118_Numero_Parcela' => '1', 'T118_Valor_Parcela' => '50.00', 'T118_D027_Id' => '4')))
        ->quando('SELECT T118_Id, T118_Numero_Parcela', array(array('T118_Id' => '71', 'T118_Numero_Parcela' => '1', 'T118_Data_Vencimento' => '2027-01-25', 'T118_Valor_Parcela' => '43.34'),
            array('T118_Id' => '72', 'T118_Numero_Parcela' => '2', 'T118_Data_Vencimento' => '2027-02-01', 'T118_Valor_Parcela' => '33.33'),
            array('T118_Id' => '73', 'T118_Numero_Parcela' => '3', 'T118_Data_Vencimento' => '2027-02-08', 'T118_Valor_Parcela' => '33.33')))
        ->quando('SELECT C004_Tipo_Juros', array(array('C004_Tipo_Juros' => 'S', 'C004_Taxa_Juros' => '0', 'C004_Parcelas_Isentas_Juros' => '0')))
        ->quando('SELECT T132_T007_Id', array(array('T132_T007_Id' => '900')))
        ->quando('AS NosItens', array(array('Repetida' => '0', 'NosItens' => '0')))
        ->quando('AS D024_D018_Id', array(array('T007_D024_Id' => '55', 'T007_C007_Id_Vendedor_Interno' => '7', 'T007_Flag_Destino_Operacao' => '', 'D024_Flag_Pessoa_Fisica_Juridica' => 'J',
            'D024_Cnpj' => '11.222.333/0001-44', 'D024_Cpf' => '', 'D024_D018_Id' => '24', 'D024_D018_UF' => 'SC', 'C004_D018_Id' => '24')))
        ->quando('AS Gravado', array(array('Gravado' => '81', 'T008_D009_Id' => '900'), array('Gravado' => '82', 'T008_D009_Id' => '901')))
        ->quando('SELECT T132_Id', array())
        ->quando('AS faixaSimples', array(array('empresa' => '3', 'cliente' => '55', 'acp' => '6', 'D024_D018_Id' => '24', 'D018_UF' => 'SC', 'C004_D018_Id' => '24',
            'D024_Flag_Contribuinte' => '1', 'D024_Flag_Pessoa_Fisica_Juridica' => 'J', 'D053_Aliquota_ICMS_1' => '17', 'D053_Aliquota_ICMS_2' => '17',
            'C004_Percentual_PIS' => '1.65', 'C004_Percentual_COFINS' => '7.6')))
        ->quando('LEFT JOIN D088 AS D088_Com_Aliquota', array(array('D006_Id' => '12', 'D006_Codigo_CFOP' => '5.102', 'D059_Id' => '1', 'D006_D059_Id' => '1', 'D059_Codigo_ST' => '00',
            'D006_Flag_Venda_Compra_Outros' => 'V', 'D006_Situacao_Tributaria_PIS' => '01', 'D006_Situacao_Tributaria_COFINS' => '01', 'D006_Flag_Isento_ICMS' => 'N', 'D006_Modalidade_ICMS' => '3')))
        ->quando('D009_IPI_3', array(array('D009_Id' => '900', 'D005_Id' => '20', 'D005_Classificacao_Fiscal' => '73181500', 'Aliquota_IPI' => '5', 'Percentual_Reducao_IPI' => '0',
            'D001_D037_Id' => '1', 'D049_Origem_Mercadoria' => '0', 'D001_Peso_Unitario_Kg' => '0.5', 'D001_Peso_Unitario_Bruto' => '0.6', 'D149_Codigo_CEST' => '1000100')))
        ->quando('D009_Preco_1', array(array('D001_Descricao_Produto' => 'PARAFUSO', 'D001_D037_Id' => '1', 'D009_Preco_1' => '2.5')))
        ->quando('/* retornaCFOP */ ORDER BY', array(array('D006_Id' => '12', 'qtdeRegras' => '1')))
        ->quando('FROM D165', array());
};
$pedir = static fn (string $rota, array $campos, BancoFalso $falso, string $query = '', array $c031 = array(), array $permissoes = array(16)): array
    => pedirJson('ven', 'notas', $rota, $query, $campos, true, $permissoes, $falso, array('C031' => $c031));
$gravado = static fn (BancoFalso $falso): string => in_array('COMMIT', $falso->passos, true) ? implode("\n", $falso->passos) : '';
$item = array('T008_D009_Id' => '900', 'T008_Descricao_Produto' => 'PARAFUSO', 'T008_D037_Id' => '1', 'T008_Quantidade' => '10,000', 'T008_Valor_Preco_Sem_Desconto_Unitario' => '2,5000', 'T008_D006_Id' => '12');
$itens = 'filha/produtos/900/form';

// Incluir grava o item na nota da rota, com o imposto da empresa, e refaz os totais.
[, $r, $falso] = $pedir($itens, $item, $banco());
$sql = $gravado($falso);
exigir(($r['ok'] ?? null) === true && str_starts_with($sql, 'INSERT INTO T008 '), 'inclui o item: ' . json_encode($r));
foreach (array("T008_Aliquota_ICMS = '17.00'", "T008_Aliquota_IPI = '5.00'", "T008_Aliquota_PIS = '1.65'", "T008_Aliquota_COFINS = '7.60'", "T008_D059_Id = '1'", "T008_Classificacao_Fiscal = '73181500'",
    "T008_Codigo_CEST = '1000100'", "T008_Codigo_Beneficio_Fiscal = 'SC123'", 'T008_Codigo_Produto = D001_Codigo_Produto', 'INSERT INTO T008A', 'T008A_Aliquota_CBS =',
    "CALL T008_Gravar_Totalizacao_4('81')", "CALL T008_Gravar_Totalizacao_4('82')", "CALL T007_Gravar_Totalizacao_4('900')") as $trecho) {
    exigir(str_contains($sql, $trecho), 'o item sem ' . $trecho . ': ' . $sql);
}
exigir(strrpos($sql, 'CALL T007_') > strrpos($sql, 'CALL T008_'), 'a nota se totaliza depois dos itens');
// Provado no MariaDB 11.8: sem isto o ICMS sai zero; com o seguro NULL, o frete sai da base.
exigir(substr_count($sql, 'table_elimination=off') === substr_count($sql, 'CALL T00') && str_contains($sql, 'T007_Valor_Seguro = IFNULL(T007_Valor_Seguro, 0)'), 'as rotinas calculam na ordem: ' . $sql);


// Quem chama a rotina da nota sem ItensDaNota::ROTINA grava ICMS zero (provado no PDV): nenhuma tela pode.
foreach (new RegexIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__))), '/(dominio|prog).*\.php$/') as $fonte) {
    exigir(preg_match('/[\'"]CALL T00[78]_Gravar_Totalizacao_4/i', (string) file_get_contents((string) $fonte)) !== 1 || str_contains((string) $fonte, 'testes'), 'a rotina sem ItensDaNota::ROTINA em ' . $fonte);
}

// A alíquota que vier no envio não entra: só a do cálculo.
[, $r, $falso] = $pedir($itens, $item + array('T008_Aliquota_ICMS' => '99,00'), $banco());
exigir(($r['ok'] ?? null) === true && !str_contains($gravado($falso), '99'), 'a aliquota digitada nao vale: ' . $gravado($falso));

// Escolher o produto traz descrição, unidade, preço e CFOP.
[, $r] = $pedir('filha/produtos/900/form/calcular', array('campo' => 'T008_D009_Id', 'T008_D009_Id' => '900'), $banco());
$texto = json_encode($r, JSON_UNESCAPED_UNICODE);
exigir(str_contains($texto, 'PARAFUSO') && str_contains($texto, '2,5000') && str_contains($texto, '"T008_D006_Id":"12"'), 'o produto preenche o item: ' . $texto);

// Editar refaz o imposto e os totais; trocar o produto recusa.
[, $r, $falso] = $pedir($itens, array('T008_Quantidade' => '20,000') + $item, $banco(), 'acaoId=81');
$sql = $gravado($falso);
exigir(($r['ok'] ?? null) === true && str_starts_with($sql, 'UPDATE T008 ') && str_contains($sql, "T008_Aliquota_ICMS = '17.00'") && str_contains($sql, "CALL T007_Gravar_Totalizacao_4('900')"), 'edita o item: ' . json_encode($r) . $sql);
[, $r, $falso] = $pedir($itens, array('T008_D009_Id' => '905') + $item, $banco(), 'acaoId=81');
exigir(($r['erros']['T008_D009_Id'] ?? '') === Fx\Prog\Ven\Notasitens\Regras::TROCA && $falso->passos === array(), 'nao troca o produto: ' . json_encode($r));

// Excluir apaga o item e refaz os totais sem ele.
$excluir = array('chave' => '81', 'confirmado' => 'S');
$semUso = array('INFORMATION_SCHEMA' => array(), 'SELECT * FROM T008' => array(array('T008_Id' => '81', 'T008_T007_Id' => '900')));
[, $r, $falso] = $pedir('filha/produtos/900/comando/excluir', $excluir, $banco(antes: $semUso));
$sql = $gravado($falso);
exigir(($r['ok'] ?? null) === true && str_contains($sql, 'DELETE FROM T008 WHERE T008_Id = 81') && !str_contains($sql, "Totalizacao_4('81')") && str_contains($sql, "Totalizacao_4('82')")
    && str_contains($sql, "CALL T007_Gravar_Totalizacao_4('900')"), 'exclui o item: ' . json_encode($r) . $sql);

// O que o item não aceita.
$chave = '42261211222333000144550010000045211000045211';
$recusas = array(
    'quantidade zero' => array(array(), array(), array('T008_Quantidade' => '0,000'), 'T008_Quantidade'),
    'preco negativo na complementar' => array(array('T007_Flag_Finalidade_NFe' => '2'), array(), array('T008_Valor_Preco_Sem_Desconto_Unitario' => '-1,0000'), 'T008_Valor_Preco_Sem_Desconto_Unitario'),
    'CFOP de entrada em nota de saida' => array(array(), array('D006_Codigo_CFOP' => '1.102'), array(), 'T008_D006_Id'),
    'CFOP de devolucao' => array(array(), array('D006_Flag_Devolucao' => 'S'), array(), 'T008_D006_Id'),
    'CFOP que nao diz se devolve' => array(array(), array('D006_Flag_Devolucao' => null), array(), 'T008_D006_Id'),
    'CFOP com desconto' => array(array(), array('D006_Percentual_Desconto_CFOP' => '5'), array(), 'T008_D006_Id'),
    'referencia por item na nota normal' => array(array(), array(), array('T008A_Chave_Acesso_DFe_Referenciado' => $chave), 'T008A_Chave_Acesso_DFe_Referenciado'),
    'debito 04 sem o documento' => array(array('T007_Flag_Finalidade_NFe' => '6', 'T007A_Tipo_NF_Debito' => '04'), array(), array(), 'T008A_Chave_Acesso_DFe_Referenciado'),
    'debito 03 com o numero do item' => array(array('T007_Flag_Finalidade_NFe' => '6', 'T007A_Tipo_NF_Debito' => '03'), array(),
        array('T008A_Chave_Acesso_DFe_Referenciado' => $chave, 'T008A_Item_DFe_Referenciado' => '1'), 'T008A_Item_DFe_Referenciado'),
);
foreach ($recusas as $caso => [$nota, $cfop, $muda, $campo]) {
    [, $r, $falso] = $pedir($itens, $muda + $item, $banco($nota, $cfop));
    exigir(($r['ok'] ?? null) === false && isset($r['erros'][$campo]) && $falso->passos === array(), $caso . ': ' . json_encode($r));
}
[, $r, $falso] = $pedir($itens, $item, $banco(), c031: array('permitirProdutosDuplicadosVenda' => 'N'));
exigir(isset($r['erros']['T008_D009_Id']) && $falso->passos === array(), 'a empresa que nao repete produto: ' . json_encode($r));
[, $r, $falso] = $pedir($itens, array('T008A_Chave_Acesso_DFe_Referenciado' => $chave, 'T008A_Item_DFe_Referenciado' => '2') + $item,
    $banco(array('T007_Flag_Finalidade_NFe' => '6', 'T007A_Tipo_NF_Debito' => '04')));
exigir(($r['ok'] ?? null) === true && str_contains($gravado($falso), $chave), 'a referencia por item grava no debito 04: ' . json_encode($r));

// A nota que não está aberta não muda: nem cabeçalho, nem item, nem parcela, nem referência.
$travas = array(array('T007_Numero_Protocolo_Nfe' => '1422'), array('T007_Numero_Recibo_Nfe' => '42'), array('T007_Chave_Acesso_Nfe' => $chave), array('T007_Flag_Travar_Nota' => 'S'),
    array('T007_Flag_Cancelada' => 'S'), array('T007_Flag_Inutilizado' => 'S'), array('NoPortal' => '1'), array('T007_Flag_Analise_Credito' => '1'), array('T007_Flag_ACP' => '8'), array('Devolvidos' => '1'));
foreach ($travas as $trava) {
    foreach (array(array($itens, $item, ''), array($itens, $item, 'acaoId=81'), array('filha/produtos/900/comando/excluir', $excluir, ''), array('comando/aliquotas', array('chave' => '900'), ''),
        array('comando/parcelas', array('chave' => '900', 'condicao' => '28'), ''), array('filha/parcelas/900/form', array('T118_Data_Vencimento' => '25/01/2027', 'T118_Valor_Parcela' => '50,00'), 'acaoId=71'),
        array('filha/referencias/900/form', array('T132_Chave_Acesso' => $chave), ''), array('form', array('T007_D024_Id' => '55'), 'acaoId=900')) as [$rota, $campos, $query]) {
        [, $r, $falso] = $pedir($rota, $campos, $banco($trava, antes: $semUso), $query);
        exigir(($r['ok'] ?? null) !== true && $falso->passos === array(), json_encode($trava) . ' em ' . $rota . ': ' . json_encode($r));
    }
}

// A falha no meio desfaz o item.
$quebra = $banco();
$quebra->recusar = array('CALL T007_Gravar_Totalizacao_4');
[, $r, $falso] = $pedir($itens, $item, $quebra);
exigir(($r['ok'] ?? null) !== true && $gravado($falso) === '' && in_array('ROLLBACK', $falso->passos, true), 'a falha desfaz: ' . json_encode($r));

// Editar o cabeçalho refaz as cópias e os totais, sem numerar de novo nem mexer no pagamento.
$cabecalho = array('T007_D024_Id' => '55', 'T007_Data_Emissao' => '28/12/2026', 'T007_Flag_Finalidade_NFe' => '1', 'T007_Flag_Entrada_Saida' => 'S', 'T007_Flag_Indicador_Presenca' => '1',
    'T007_Quantidade_Volumes' => '3', 'T007_Peso_Bruto' => '12,500', 'T007_Valor_Frete' => '30,00');
[, $r, $falso] = $pedir('form', $cabecalho, $banco(), 'acaoId=900', array('inserirNumeroNFeIncluir' => 'S'));
$sql = $gravado($falso);
exigir(($r['ok'] ?? null) === true, 'edita o cabecalho: ' . json_encode($r));
foreach (array('T007_Valor_Frete', 'T007_Peso_Bruto', 'T007_Cliente_Razao = D024_Nome_Empresa', "T007_Cliente_CNPJ_CPF = '11.222.333/0001-44'", "T007_Flag_Destino_Operacao = '1'", "CALL T008_Gravar_Totalizacao_4('82')", "CALL T007_Gravar_Totalizacao_4('900')") as $trecho) {
    exigir(str_contains($sql, $trecho), 'o cabecalho sem ' . $trecho . ': ' . $sql);
}
foreach (array('T007_Numero_Nota_Fiscal =', 'INSERT INTO D085', 'T007_Pgto_', 'UPDATE C004') as $trecho) {
    exigir(!str_contains($sql, $trecho), 'a edicao nao devia ter ' . $trecho . ': ' . $sql);
}

// Atualizar alíquotas refaz o imposto dos itens, menos o de cálculo manual, e os totais.
[, $r, $falso] = $pedir('comando/aliquotas', array('chave' => '900'), $banco());
$sql = $gravado($falso);
exigir(($r['ok'] ?? null) === true && substr_count($sql, "T008_Aliquota_ICMS = '17.00'") === 2 && !str_contains($sql, "WHERE T008_Id = '83'") && str_contains($sql, "CALL T008_Gravar_Totalizacao_4('83')")
    && !str_contains($sql, 'T008_Valor_Preco_Original'), 'atualiza as aliquotas: ' . json_encode($r) . $sql);
[, $r, $falso] = $pedir('comando/aliquotas', array('chave' => '900'), $banco(array('T007_Flag_Entrada_Saida' => 'E')));
exigir(str_contains((string) ($r['geral'] ?? ''), 'Item P10') && $falso->passos === array(), 'o item que nao cabe no cabecalho diz qual e: ' . json_encode($r));

// Gerar parcelas: a condição sugerida, o frete inteiro na primeira, o portador e a soma igual ao total.
[, $r] = pedirJson('ven', 'notas', 'form', 'acaoId=900', permissoes: array(16), banco: $banco());
exigir(array_column($r['comandos'] ?? array(), 'nome') === array('aliquotas', 'parcelas', 'finalizar', 'transmitir', 'previsualizar', 'habilitar', 'excluir') && str_contains(json_encode($r['comandos'], JSON_UNESCAPED_SLASHES), '28/35/42'), 'os comandos da nota aberta: ' . json_encode($r['comandos'] ?? null));
$gerar = static fn (array $campos, array $nota = array()): array => $pedir('comando/parcelas', array('chave' => '900') + $campos, $banco($nota), c031: array('dataPrimeiroVencimentoPadrao' => 'E'));
[, $r, $falso] = $gerar(array('condicao' => '28/35/42', 'portador' => '4'));
$sql = $gravado($falso);
exigir(($r['ok'] ?? null) === true && substr_count($sql, 'INSERT INTO T118') === 3 && str_contains($sql, "'2027-01-25', 33.34)") && str_contains($sql, "'2027-02-08', 33.33)")
    && str_contains($sql, 'T118_Valor_Parcela = 43.34') && str_contains($sql, "T007_Pgto_Parcelas = 3, T007_D027_Id = '4'"), 'gera as parcelas: ' . json_encode($r) . $sql);
[, $r, $falso] = $gerar(array('condicao' => 'a combinar'));
exigir(($r['ok'] ?? null) === true && !str_contains($gravado($falso), 'INSERT') && str_contains($gravado($falso), 'DELETE FROM T118'), 'a combinar apaga: ' . json_encode($r));
foreach (array(array(array('condicao' => '42/28'), array()), array(array('condicao' => 'trinta'), array()), array(array('condicao' => '28', 'portador' => '9'), array()),
    array(array('condicao' => '28'), array('D006_Flag_Gera_Contas' => 'N')), array(array('condicao' => '28'), array('TotalComercial' => '0', 'NaPrimeira' => '0'))) as [$campos, $nota]) {
    [, $r, $falso] = $gerar($campos, $nota);
    exigir(($r['ok'] ?? null) === false && (($r['geral'] ?? '') !== '' || isset($r['erros'][isset($campos['portador']) ? 'portador' : 'condicao'])) && $falso->passos === array(), 'parcela recusada ' . json_encode($campos) . ': ' . json_encode($r));
}

// Editar a parcela reparte o resto nas seguintes: 110 - 50 = 60, 30 em cada.
$parcela = array('T118_Data_Vencimento' => '25/01/2027', 'T118_Valor_Parcela' => '50,00', 'T118_D027_Id' => '4');
[, $r, $falso] = $pedir('filha/parcelas/900/form', $parcela, $banco(), 'acaoId=71', array('dataPrimeiroVencimentoPadrao' => 'E'));
$sql = $gravado($falso);
exigir(($r['ok'] ?? null) === true && str_contains($sql, "T118_Valor_Parcela = 30.00 WHERE T118_Id = '72'") && str_contains($sql, "T118_Valor_Parcela = 30.00 WHERE T118_Id = '73'"), 'edita a parcela: ' . json_encode($r) . $sql);
foreach (array('T118_Valor_Parcela' => '110,00', 'T118_Data_Vencimento' => '05/02/2027') as $campo => $valor) {
    [, $r, $falso] = $pedir('filha/parcelas/900/form', array($campo => $valor) + $parcela, $banco(), 'acaoId=71');
    exigir(isset($r['erros'][$campo]) && $falso->passos === array(), 'a parcela recusa ' . $campo . ': ' . json_encode($r));
}

// Só o vencimento muda: 43,34 + 33,33 + 33,33 já fecha, as outras ficam como estão.
[, $r, $falso] = $pedir('filha/parcelas/900/form', array('T118_Data_Vencimento' => '26/01/2027') + $parcela, $banco(antes: array('SELECT T118_T007_Id' =>
    array(array('T118_T007_Id' => '900', 'T118_Numero_Parcela' => '1', 'T118_Valor_Parcela' => '43.34', 'T118_D027_Id' => '4')))), 'acaoId=71', array('dataPrimeiroVencimentoPadrao' => 'E'));
exigir(($r['ok'] ?? null) === true && !str_contains($gravado($falso), "WHERE T118_Id = '72'"), 'o vencimento nao mexe nas outras: ' . json_encode($r) . $gravado($falso));

// Referenciar outra nota pela chave.
[, $r, $falso] = $pedir('filha/referencias/900/form', array('T132_Chave_Acesso' => $chave), $banco());
$sql = $gravado($falso);
exigir(($r['ok'] ?? null) === true && str_contains($sql, 'INSERT INTO T132') && str_contains($sql, $chave) && str_contains($sql, "T132_Tipo = 'NFe'"), 'referencia a nota: ' . json_encode($r) . $sql);
[, $r, $falso] = $pedir('filha/referencias/900/form', array('T132_Chave_Acesso' => substr($chave, 0, 43) . '9'), $banco());
exigir(isset($r['erros']['T132_Chave_Acesso']) && $falso->passos === array(), 'a chave com digito errado: ' . json_encode($r));
foreach (array('Repetida', 'NosItens') as $motivo) {
    [, $r, $falso] = $pedir('filha/referencias/900/form', array('T132_Chave_Acesso' => $chave), $banco(antes: array('AS NosItens' => array(array($motivo => '1') + array('Repetida' => '0', 'NosItens' => '0')))));
    exigir(isset($r['erros']['T132_Chave_Acesso']) && $falso->passos === array(), 'referencia ' . $motivo . ': ' . json_encode($r));
}

// Pela rota direta da aba, o registro não muda de nota, e a lista só traz as notas da empresa.
foreach (array('notasitens' => array('T008', $item, '81'), 'notasparcelas' => array('T118', $parcela, '71'), 'notasreferencias' => array('T132', array('T132_Chave_Acesso' => $chave), '91')) as $tela => [$tabela, $campos, $id]) {
    [, $r, $falso] = pedirJson('ven', $tela, 'form', 'acaoId=' . $id, array($tabela . '_T007_Id' => '999') + $campos, true, array(16), $banco());
    exigir(($r['ok'] ?? null) !== true && $falso->passos === array(), $tela . ' muda de nota: ' . json_encode($r));
    [, , $falso] = pedirJson('ven', $tela, '', 'pagina=1', permissoes: array(16), banco: $banco());
    exigir(str_contains(json_encode($falso->consultas), 'T007_C004_Id = '), $tela . ' lista outra empresa');
}
[, $r] = pedirJson('ven', 'notas', 'form', 'acaoId=900', permissoes: array(16), banco: $banco(array('T007_Flag_Travar_Nota' => 'S')));
exigir(array_slice(array_column(array_column($r['comandos'] ?? array(), 'permitido'), 'permitido'), 0, 3) === array(false, false, false), 'travada, o comando fica visivel e desabilitado: ' . json_encode($r['comandos'] ?? null));

// Sem a permissão das notas, nada; nota de outra empresa não abre.
[$status] = $pedir($itens, $item, $banco(), permissoes: array(17));
exigir($status === 403, 'sem a permissao 16: ' . $status);
[$status, , $falso] = $pedir($itens, $item, $banco(antes: array('SELECT T007_Id FROM T007 WHERE' => array())));
exigir($status === 404 && $falso->passos === array(), 'a nota de outra empresa: ' . $status);
[$status] = pedirJson('ven', 'produtosdavenda', '', 'pagina=1', permissoes: array(16), banco: new BancoFalso());
exigir($status === 200, 'a lupa de produto abre com a permissao das notas: ' . $status);

echo "ok\n";
