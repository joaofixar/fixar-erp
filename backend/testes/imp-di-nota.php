<?php

// comex/07: a nota de entrada da D.I. (imp/di, comando nota), do gerarNotaFiscal do Hardness (IMP003.php:159-1138).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Comex\CustoDaImportacao;
use Fx\Prog\Imp\Di\Nota;
use Fx\Prog\Imp\Di\Regras;

// A D.I. 90 da empresa 3, já calculada, com os itens da rotina do Hardness. A 91 é de outra empresa.
$caso = array_column(json_decode((string) file_get_contents(__DIR__ . '/dados/custo-da-importacao.json'), true), null, 'nome')['rateio base 1 por custo'];
$calculado = CustoDaImportacao::calcular($caso['di'], $caso['itens'], $caso['despesas']);
$porId = array_column($caso['itens'], null, 'T055_Id');
$itens = array();
foreach ($calculado['itens'] as $id => $colunas) {
    $itens[] = array_map(strval(...), $colunas) + array('T055_D009_Id' => '900', 'T055_Codigo_Produto' => 'P' . $id, 'T055_Descricao_Produto' => "PARAFUSO D'AGUA", 'T055_Valor_Adicao' => '2',
        'T055_D005_Id' => '20', 'T055_D037_Id' => '1', 'T055_T066_Id' => '44', 'D009_C004_Id' => '3', 'D037_Unidade' => 'PC', 'D005_Classificacao_Fiscal' => '7318.15.00', 'T066_D004_Id' => '12', 'T066_D009_Id' => '900',
        'T066_Quantidade_Estoque' => '0', 'D001A_Flag_Validade' => 'N', 'T055A_Data_Validade' => '0000-00-00', 'T066A_Data_Validade' => null, 'T055_Percentual_Reducao_ICMS' => '0.00')
        + array_map(strval(...), $porId[$id]);
}
$di = array('T075_Id' => '90', 'T075_Numero_DI' => '2600012345', 'T075_Data_Emissao_DI' => '2026-12-01', 'T075_D024_Id' => '55', 'T075_D006_Id' => '8', 'T075_D118_Id' => '6', 'T075_Flag_Transporte_DI' => '1',
    'T075_Flag_Tipo_Intermedio_DI' => '1', 'T075_UF_Importador' => 'SP', 'T075_CNPJ_Importador' => '', 'T075_Numero_Drawback_Importacao' => '', 'T075_Peso_Bruto' => '12.0000', 'T075_Peso_Liquido' => '10.0000', 'T075_Percentual_Reducao_ICMS' => '0.00', 'T075_Data_Estoque' => null) + $caso['di'];
$cadastros = array('D118_Nome' => 'SANTOS', 'D118_Flag_Tipo' => 'N', 'D018_UF' => 'SP', 'C004_Flag_Tipo_Preenchimento_Reforma_Tributaria' => '2', 'C004_Regime_Apuracao_IBS_CBS' => 'R',
    'D006_Codigo_CFOP' => '3.102', 'D006_D059_Id' => '1', 'D006_Flag_Estoque' => 'C', 'D006_Flag_Venda_Compra_Outros' => 'C', 'D006_Flag_Isento_ICMS' => 'N', 'D006_Flag_Isento_PIS' => 'N', 'D006_Flag_Isento_COFINS' => 'N',
    'D006_Situacao_Tributaria_PIS' => '50', 'D006_Situacao_Tributaria_COFINS' => '50', 'D006_Observacao' => 'DI [NUMERO_DI] PORTO [NOME] IPI [ALIQUOTA_IPI]', 'D006_Observacao_Produto' => '');

/** @param array{di?: array, cadastros?: array, itens?: list<array>, notas?: list<array>} $troca */
$base = static function (array $troca = array()) use ($caso, $di, $cadastros, $itens): BancoFalso {
    $da = ($troca['di'] ?? array()) + $di;
    $linhas = $troca['itens'] ?? $itens;
    return (new BancoFalso(array(array('existe' => '1')), '700'))
        ->quando("T075_Id = '91'", array())
        ->quando("'fx_di_nota_di'", array($da))
        ->quando("'fx_di_nota_cadastros'", array(($troca['cadastros'] ?? array()) + $cadastros))
        ->quando("'fx_di_estoque", array())
        ->quando("'fx_di_nota_existente'", $troca['notas'] ?? array())
        ->quando("'fx_di_nota_itens'", $linhas)
        ->quando('SELECT * FROM T075', array($da))
        ->quando('SELECT * FROM T055', $linhas)
        ->quando('SELECT * FROM T168', $caso['despesas'])
        ->quando('C020_NFe_SCAN_Ativado', array(array('C020_NFe_SCAN_Ativado' => 'N')))
        ->quando('AS Ultimo', array(array('Ultimo' => '1000', 'C004_Ultimo_Numero_Serie_NFE' => '1')))
        ->quando("T007_Numero_Nota_Fiscal = '1000'", array(array('T007_Id' => '5')))
        ->quando("T007_Numero_Nota_Fiscal = '1001'", $troca['repetido'] ?? array())
        ->quando('FROM T007 JOIN D024', array(array('T007_D024_Id' => '55', 'T007_C007_Id_Vendedor_Interno' => '0', 'T007_Flag_Destino_Operacao' => '3', 'D024_Flag_Pessoa_Fisica_Juridica' => 'I', 'D024_Cnpj' => '', 'D024_Cpf' => '')))
        ->quando('T008_Flag_Calculo_Manual FROM T008', array(array('T008_Id' => '801', 'T008_Flag_Calculo_Manual' => 'S'), array('T008_Id' => '802', 'T008_Flag_Calculo_Manual' => 'S')));
};
$gerar = static fn (?BancoFalso $banco = null, string $confirmado = 'S', string $chave = '90', array $permissoes = array(49, 16)): array
    => pedirJson('imp', 'di', 'comando/nota', '', array('chave' => $chave, 'confirmado' => $confirmado), true, $permissoes, $banco ?? $base());
$passos = static fn (BancoFalso $banco): string => implode("\n", $banco->passos);
/** O valor de cada coluna de um INSERT ... (colunas) VALUES (valores) já com os literais. */
$inseridos = static function (BancoFalso $banco, string $tabela): array {
    $linhas = array();
    foreach ($banco->passos as $sql) {
        if (preg_match('/INSERT INTO ' . $tabela . ' \(([^)]*)\) VALUES \((.*)\)$/s', $sql, $m) === 1) {
            preg_match_all("/'((?:[^'\\\\]|\\\\.|'')*)'|NULL/", $m[2], $valores);
            $linhas[] = array_combine(explode(', ', $m[1]), $valores[1]);
        }
    }
    return $linhas;
};

// O botão da ficha, e a pergunta antes de gravar.
[, $ficha] = pedirJson('imp', 'di', 'form', 'acaoId=90', permissoes: array(49), banco: $base());
exigir(in_array('nota', array_column($ficha['comandos'], 'nome'), true), 'a ficha tem Gerar NF-e: ' . json_encode($ficha['comandos'] ?? null));
[, $comNota] = pedirJson('imp', 'di', 'form', 'acaoId=90', permissoes: array(49), banco: $base(array('notas' => array(array('T007_Numero_Nota_Fiscal' => '999', 'T007_Data_Emissao' => '2026-12-10')))));
exigir(str_contains(json_encode($comNota['comandos'], JSON_UNESCAPED_UNICODE), 'já tem a nota 999'), 'com nota, o botão diz por que não: ' . json_encode($comNota['comandos']));
[, $resposta, $banco] = $gerar(confirmado: '');
exigir(str_contains($resposta['confirmar'] ?? '', count($itens) . ' itens') && $banco->passos === array(), 'pergunta antes: ' . json_encode($resposta));

// A nota gerada: cabeçalho de entrada ligado à D.I., com o próximo número, e um item por item da D.I.
[, $resposta, $banco] = $gerar();
$texto = $passos($banco);
exigir(($resposta['ok'] ?? false) === true && str_contains($resposta['mensagem'], '1001') && ($resposta['abrir']['rota'] ?? '') === '/fx/ven/notas/' && $resposta['abrir']['chave'] === '700', 'gera e abre a nota: ' . json_encode($resposta));
$nota = $inseridos($banco, 'T007')[0] ?? array();
foreach (array('T007_T075_Id' => '90', 'T007_D024_Id' => '55', 'T007_D006_Id' => '8', 'T007_Flag_Entrada_Saida' => 'E', 'T007_Flag_Finalidade_NFe' => '1', 'T007_Flag_Destino_Operacao' => '3',
    'T007_Peso_Bruto' => '12.0000', 'T007_Observacao_Nota_Fiscal_1' => 'DI 2600012345 PORTO SANTOS IPI 6,50') as $coluna => $valor) {
    exigir(($nota[$coluna] ?? null) === $valor, $coluna . ' da nota: ' . json_encode($nota));
}
exigir(str_contains($texto, "T007_Numero_Nota_Fiscal = '1001'") && str_contains($texto, "SET C004_Ultimo_Numero_Nota_Fiscal_Eletronica = '1001' WHERE C004_Id = 3"), 'numera na hora, como o Hardness: ' . $texto);
$gravados = $inseridos($banco, 'T008');
exigir(count($gravados) === count($itens), 'um item por item: ' . count($gravados));
foreach ($gravados as $i => $item) {
    $esperado = $caso['esperado'][$i] + $itens[$i];
    foreach (array('T008_T055_Id' => $itens[$i]['T055_Id'], 'T008_T007_Id' => '700', 'T008_D009_Id' => '900', 'T008_Codigo_CFOP' => '3.102', 'T008_Flag_Situacao_Tributaria' => '100', 'T008_Flag_Calculo_Manual' => 'S',
        'T008_Numero_Documento_Importacao' => '2600012345', 'T008_Data_Registro_Documento_Importacao' => '2026-12-01', 'T008_Local_Desembaraco' => 'SANTOS', 'T008_UF_Desembaraco' => 'SP',
        'T008_Numero_Adicao' => '2', 'T008_Numero_Sequencia_Adicao' => '1', 'T008_T066_Id' => '44', 'T008_D004_Id' => '12') as $coluna => $valor) {
        exigir(($item[$coluna] ?? null) === $valor, $coluna . ' do item: ' . json_encode($item));
    }
    foreach (array('T008_Valor_Preco_Sem_Desconto_Unitario' => 'T055_Valor_Preco_Unitario_Nota_Fiscal', 'T008_Valor_Total_Imposto_Importacao' => 'T055_Valor_Imposto_Importacao', 'T008_Valor_IPI' => 'T055_Valor_IPI',
        'T008_Valor_PIS' => 'T055_Valor_PIS', 'T008_Valor_COFINS' => 'T055_Valor_COFINS', 'T008_Valor_ICMS' => 'T055_Valor_ICMS', 'T008_Valor_Base_ICMS_Impresso' => 'T055_Valor_Base_ICMS_Sem_Reducao',
        'T008_Valor_Custo_Unitario' => 'T055_Valor_Custo_Final_Unitario') as $coluna => $origem) {
        exigir(isset($esperado[$origem]) && abs((float) $item[$coluna] - (float) $esperado[$origem]) < 0.0002, $coluna . ': ' . ($esperado[$origem] ?? '?') . ' no Hardness, ' . $item[$coluna] . ' aqui');
    }
}
exigir($gravados[0]['T008_Valor_Preco_Sem_Desconto_Unitario'] === '23.98408' && $gravados[0]['T008_Quantidade'] === '700.00000' && $gravados[0]['T008_Valor_ICMS'] === '3902.5944' && $gravados[0]['T008_Aliquota_ICMS'] === '18.00',
    'os números do primeiro item: ' . json_encode($gravados[0]));
exigir(str_contains($texto, "T008_Gravar_Totalizacao_4('802')") && str_contains($texto, "T007_Gravar_Totalizacao_4('700')"), 'os totais são das rotinas: ' . $texto);
exigir(str_contains($texto, 'INSERT INTO T118') && str_contains($texto, 'INSERT INTO T241') && !str_contains($texto, 'INSERT INTO T008A'), 'pagamento, fornecedor do produto e nada da reforma: ' . $texto);
exigir(array_search('COMMIT', $banco->passos, true) !== false && !in_array('ROLLBACK', $banco->passos, true) && str_contains((string) end($banco->passos), 'T162'), 'grava tudo junto e depois audita: ' . $texto);
exigir(str_contains($banco->ultima('SELECT T055_Id FROM T055'), 'FOR UPDATE'), 'os itens ficam travados');
exigir(str_contains($banco->ultima("'fx_di_nota_di'"), 'FOR UPDATE'), 'a D.I. fica travada: ' . $banco->ultima("'fx_di_nota_di'"));

// O que a D.I. tem nulo fica com o padrão da coluna, que na nota pode ser obrigatória.
[, , $banco] = $gerar($base(array('di' => array('T075_Percentual_Reducao_ICMS' => null), 'itens' => array(array('T055_Percentual_Reducao_ICMS' => null) + $itens[0]) + $itens)));
exigir(!array_key_exists('T008_Percentual_Reducao_ICMS', $inseridos($banco, 'T008')[0]) && !str_contains($passos($banco), 'NULL,'), 'o nulo fica fora: ' . $passos($banco));

// D.I. simplificada: a base e o ICMS presumido (retornaICMS, IMP003.php:2223).
[, , $banco] = $gerar($base(array('cadastros' => array('D118_Flag_Tipo' => 'S'))));
$item = $inseridos($banco, 'T008')[0];
exigir(abs((float) $item['T008_Valor_Base_ICMS_Impresso'] - (float) $itens[0]['T055_Valor_Base_ICMS_Normal']) < 0.0002 && abs((float) $item['T008_Valor_ICMS'] - (float) $itens[0]['T055_Valor_ICMS_Presumido']) < 0.0002, 'simplificada: ' . json_encode($item));

// Reforma automática: a classificação da CFOP vai ao item.
[, , $banco] = $gerar($base(array('cadastros' => array('C004_Flag_Tipo_Preenchimento_Reforma_Tributaria' => '1', 'D006_Situacao_Tributaria_CBS_IBS' => '000', 'D006_Classificacao_Tributaria_CBS_IBS' => '000001'))));
$extra = $inseridos($banco, 'T008A');
exigir(count($extra) === count($itens) && $extra[0]['T008A_Classificacao_Tributaria_CBS_IBS'] === '000001' && (float) $extra[0]['T008A_Aliquota_CBS'] > 0, 'a reforma do item: ' . json_encode($extra));

// A validade do item vai à locação quando a CFOP credita o estoque.
$comValidade = array_replace($itens, array(0 => array('D001A_Flag_Validade' => 'S', 'T055A_Data_Validade' => '2027-05-01') + $itens[0]));
[, $resposta, $banco] = $gerar($base(array('itens' => $comValidade)));
exigir(($resposta['ok'] ?? false) === true && substr_count($passos($banco), "T066A_Data_Validade = '2027-05-01'") === 1, 'a validade na locação: ' . $passos($banco));

// O que impede, sem gravar nada. A lista vem inteira.
$com = static fn (array $troca): array => array_replace($itens, array(0 => $troca + $itens[0]));
foreach (array(
    'item sem produto' => array(array('itens' => $com(array('T055_D009_Id' => null))), 'sem produto associado'),
    'segunda geração' => array(array('notas' => array(array('T007_Id' => '5', 'T007_Numero_Nota_Fiscal' => '999', 'T007_Data_Emissao' => '2026-12-10'))), 'já tem a nota 999 de 10/12/2026'),
    'cálculo velho' => array(array('itens' => $com(array('T055_Valor_IPI' => '999'))), 'cálculo está pendente'),
    'sem número' => array(array('di' => array('T075_Numero_DI' => '')), 'número da D.I.'),
    'sem emissão' => array(array('di' => array('T075_Data_Emissao_DI' => '0000-00-00')), 'data de emissão'),
    'sem transporte' => array(array('di' => array('T075_Flag_Transporte_DI' => '')), 'forma de transporte'),
    'sem forma' => array(array('di' => array('T075_Flag_Tipo_Intermedio_DI' => null)), 'forma de importação'),
    'sem UF' => array(array('di' => array('T075_UF_Importador' => '')), 'UF do importador'),
    'sem fornecedor' => array(array('di' => array('T075_D024_Id' => '0')), 'fornecedor'),
    'sem porto' => array(array('di' => array('T075_D118_Id' => null)), 'porto de destino'),
    'porto sem tipo' => array(array('cadastros' => array('D118_Flag_Tipo' => null)), 'tipo de D.I. do porto'),
    'sem CFOP' => array(array('di' => array('T075_D006_Id' => null)), 'CFOP'),
    'CFOP de saída' => array(array('cadastros' => array('D006_Codigo_CFOP' => '7.102')), 'não é de entrada'),
    'sem locação' => array(array('itens' => $com(array('T055_T066_Id' => null))), 'sem locação'),
    'sem validade' => array(array('itens' => $com(array('D001A_Flag_Validade' => 'S'))), 'sem a data de validade'),
    'sem NCM' => array(array('itens' => $com(array('T055_D005_Id' => null))), 'sem NCM'),
    'sem unidade' => array(array('itens' => $com(array('T055_D037_Id' => '0'))), 'sem unidade'),
    'duas validades' => array(array('itens' => array_replace($itens, array(0 => array('T055A_Data_Validade' => '2027-05-01') + $itens[0], 1 => array('T055A_Data_Validade' => '2027-06-01') + $itens[1]))), 'a mesma locação com validades diferentes'),
    'validade diferente' => array(array('itens' => $com(array('T055A_Data_Validade' => '2027-05-01', 'T066_Quantidade_Estoque' => '3', 'T066A_Data_Validade' => '2026-05-01'))), 'outra validade'),
    'número repetido' => array(array('repetido' => array(array('T007_Id' => '6'))), 'Já existe NFe com Nº 1001'),
) as $nome => [$troca, $motivo]) {
    [, $resposta, $banco] = $gerar($base($troca));
    exigir(($resposta['ok'] ?? true) === false && str_contains($resposta['geral'] ?? '', $motivo) && $banco->passos === array('ROLLBACK'), $nome . ': ' . json_encode($resposta, JSON_UNESCAPED_UNICODE) . $passos($banco));
}
[, $resposta] = $gerar($base(array('di' => array('T075_UF_Importador' => '', 'T075_Flag_Transporte_DI' => ''), 'itens' => $com(array('T055_D009_Id' => null, 'T055_T066_Id' => null)))));
exigir(str_contains($resposta['geral'], 'sem locação') && str_contains($resposta['geral'], 'UF do importador') && str_contains($resposta['geral'], 'forma de transporte') && str_contains($resposta['geral'], 'sem produto associado'), 'a lista inteira: ' . json_encode($resposta));
// Sem crédito no estoque, a locação não faz falta.
[, $resposta] = $gerar($base(array('cadastros' => array('D006_Flag_Estoque' => 'N'), 'itens' => $com(array('T055_T066_Id' => null)))));
exigir(($resposta['ok'] ?? false) === true, 'CFOP que não credita: ' . json_encode($resposta));

// Falha no meio desfaz tudo.
foreach (array('INSERT INTO T008 ', 'INSERT INTO T118', 'T007_Gravar_Totalizacao_4', 'UPDATE C004') as $trecho) {
    $falha = $base();
    $falha->recusar = array($trecho);
    [, $resposta, $banco] = $gerar($falha);
    exigir(($resposta['geral'] ?? '') === Nota::FALHA && end($banco->passos) === 'ROLLBACK' && !in_array('COMMIT', $banco->passos, true), $trecho . ': ' . json_encode($resposta));
}

// De outra empresa, sem a 49, e sem a permissão da nota (gera, mas não abre).
[, $resposta, $banco] = $gerar(chave: '91');
exigir(($resposta['geral'] ?? '') === Regras::SEM_DI && $banco->passos === array(), 'de outra empresa: ' . json_encode($resposta));
[$status, , $banco] = $gerar(permissoes: array(16));
exigir($status === 403 && $banco->passos === array(), 'sem a C029 49: ' . $status);
[, $resposta] = $gerar(permissoes: array(49));
exigir(($resposta['ok'] ?? false) === true && !isset($resposta['abrir']), 'sem a C029 16 não abre a nota: ' . json_encode($resposta));

echo "ok\n";
