<?php

// SPED Contribuições (fis/spedcontribuicoes, o fis011FormSpedContribuicoes do legado, C029 160): o comando Gerar
// monta o arquivo com Fx\Dominio\Fiscal\SpedContribuicoes\Arquivo, com os registros do bibliotecas/SPED/EFD.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$opcoes = array('C031' => array('dataNFRecebidaSPED' => '1', 'dataNFRecebidaLancarSPED' => '3'));
$empresa = array(
    'C004_Id' => '3', 'C004_Nome_Empresa' => 'FIXAÇÃO INDUSTRIAL', 'C004_Cnpj' => '12.345.678/0001-90', 'C004_Numero_Suframa' => '0', 'D018_UF' => 'PR', 'D020_Codigo_IBGE' => '4106902',
    'C004_Flag_Natureza_Pessoa_Juridica' => '00', 'C004_Flag_Tipo_Atividade' => '2', 'C004_Flag_Incidencia_Tributaria' => '1', 'C004_Flag_Metodo_Apropriacao_Credito' => '1', 'C004_Flag_Tipo_Contribuicao' => '1', 'C004_Percentual_PIS' => '1.65', 'C004_Percentual_COFINS' => '7.60',
);
$contador = array(
    'C007_Nome' => 'JOSÉ', 'C007_Cpf' => '111.222.333-44', 'C007_Crc' => 'PR-012345/O', 'C007_Cnpj' => '', 'C007_Cep' => '80000-000', 'C007_Endereco' => 'RUA B', 'C007_Numero' => '9',
    'C007_Complemento' => '', 'C007_Bairro' => 'CENTRO', 'C007_DDD_Telefone' => '41', 'C007_Telefone' => '3000-0000', 'C007_Email' => 'contador@exemplo.com.br', 'D020_Codigo_IBGE' => '4106902',
);
$participante = array(
    'D024_Id' => '15', 'D024_Flag_Pessoa_Fisica_Juridica' => 'J', 'D024_Cnpj' => '11.222.333/0001-44', 'D024_Cpf' => '999', 'D024_Inscricao_Estadual' => 'ISENTO', 'D024_Nome_Empresa' => ' CLIENTE Nº 1 ',
    'D030_Codigo_Pais' => '1058', 'D020_Codigo_IBGE' => '3550308', 'D024_Endereco' => 'AV. | UM', 'D024_Numero' => '100', 'D024_Complemento' => 'SALA  É', 'D024_Bairro' => 'SÉ',
);
$fisica = array('D024_Id' => '16', 'D024_Flag_Pessoa_Fisica_Juridica' => 'F', 'D024_Cpf' => '555.666.777-88', 'D024_Inscricao_Estadual' => '12.3', 'D024_Nome_Empresa' => 'ANA') + $participante;
$produto = array('id' => '901', 'codigo' => 'SV-1', 'descricao' => 'USINAGEM É', 'unidade_id' => '4', 'unidade' => 'UN', 'tipo' => '09', 'ncm' => '84581199');
$conta = array('id' => '5', 'codigo' => '3.1.01', 'nome' => 'RECEITA', 'data' => '2020-01-02', 'natureza' => '04', 'indicador' => 'A', 'referencial' => '3.01', 'centro_id' => '2', 'centro' => 'FABRICA');
$recebida = array('id' => '70', 'numero' => '321', 'participante' => '15', 'emissao' => '2026-11-03 10:00:00', 'execucao' => '2026-11-05', 'total' => '1000', 'pis' => '16.5', 'cofins' => '76', 'desconto' => '0', 'base_pis' => '1000', 'base_cofins' => '1000', 'parcelas' => '2');
$emitida = array('id' => '80', 'numero' => '55', 'participante' => '16', 'execucao' => null, 'parcelas' => '1') + $recebida;
$item = array('nota' => '70', 'produto' => 'SV-1', 'descricao' => 'USINAGEM É', 'valor' => '1000', 'desconto' => '0', 'cst_pis' => '50', 'base_pis' => '1000', 'aliquota_pis' => '1.65', 'pis' => '16.5', 'cst_cofins' => '50', 'base_cofins' => '1000', 'aliquota_cofins' => '7.6', 'cofins' => '76', 'credito' => '03', 'conta_id' => '5', 'conta' => '3.1.01');
$banco = static fn (array $casos = array()): BancoFalso => (new BancoFalso())
    ->quando('AS movimento_m', $casos['movimento_m'] ?? array())
    ->quando('AS cst_da_entrada', static fn (string $sql): array => str_contains($sql, 'Base_PIS') ? $casos['entradas_pis'] ?? array() : $casos['entradas_cofins'] ?? array())
    ->quando('AS base_calculo', static fn (string $sql): array => str_contains($sql, 'Base_PIS') ? $casos['detalhes_pis'] ?? array() : $casos['detalhes_cofins'] ?? array())
    ->quando('AS base_do_51', static fn (string $sql): array => str_contains($sql, 'Base_PIS') ? $casos['cst_51'] ?? array() : array())
    ->quando('AS custo_final', static fn (string $sql): array => str_contains($sql, 'Base_PIS') ? $casos['saidas_pis'] ?? array() : $casos['saidas_cofins'] ?? array())
    ->quando('AS receitas', static fn (string $sql): array => str_contains($sql, 'T008_Situacao_Tributaria_PIS') ? $casos['isentas'] ?? array() : array())
    ->quando('FROM T084 LEFT JOIN D022', $casos['ctes'] ?? array())
    ->quando('AS base_sem_reducao', $casos['comunicacao'] ?? array())
    ->quando('AS movimento_c', $casos['movimento_c'] ?? array())
    ->quando('AS destaca_frete', $casos['mercadorias'] ?? array())
    ->quando('T008_Flag_Situacao_Tributaria AS cst_icms', $casos['itens_emitidos'] ?? array())
    ->quando('T014_Flag_Situacao_Tributaria AS cst_icms', $casos['itens_recebidos'] ?? array())
    ->quando('T075_Numero_DI', array(array('nota' => '92', 'di' => '26/123-4', 'pis' => '2.1', 'cofins' => '9.65')))
    ->quando('T013_Serie AS serie', $casos['energia'] ?? array())
    ->quando('AS credita_pis', $casos['itens_energia'] ?? array())
    ->quando('FIELD(D024_Id', array(array('D024_Id' => '30', 'D024_Nome_Empresa' => 'ISENTA') + $participante))
    ->quando('FIELD(D001_Id', array(array('id' => '950', 'codigo' => 'PF-1', 'unidade_id' => '6') + $produto))
    ->quando('FROM D037', static fn (string $sql): array => array_values(array_filter(array(array('id' => '7', 'unidade' => 'CX', 'descricao' => 'CAIXA'), array('id' => '4', 'unidade' => 'UN', 'descricao' => 'UNIDADE'), array('id' => '6', 'unidade' => 'PC', 'descricao' => 'PECA')), static fn (array $u): bool => str_contains($sql, "'" . $u['id'] . "'"))))
    ->quando('FROM D006 WHERE', array(array('id' => '61', 'cfop' => '5.102', 'descricao' => 'VENDA É'), array('id' => '62', 'cfop' => '5.102', 'descricao' => 'OUTRA VENDA'), array('id' => '63', 'cfop' => '1.102', 'descricao' => 'COMPRA')))
    ->quando('FROM D073 WHERE', array(array('id' => '8', 'centro' => 'VENDAS')))
    ->quando('AS movimento', $casos['movimento'] ?? array(array('movimento' => '1')))
    ->quando('FROM C004 LEFT', array(($casos['empresa'] ?? array()) + $empresa))
    ->quando('FROM C004', array(array('id' => '3', 'nome' => 'FIXAR')))
    ->quando('FROM C007 LEFT', array(($casos['contador'] ?? array()) + $contador))
    ->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ')))
    ->quando('AS citados', array($participante, $fisica))
    ->quando('AS produtos', array($produto, array('id' => '902', 'codigo' => 'SV-2', 'unidade_id' => '4') + $produto))
    ->quando('AS usadas', array($conta))
    ->quando('FROM D014', $casos['contas'] ?? array())
    ->quando('T154_T013_Id', $casos['recebidas'] ?? array())
    ->quando('T118_T007_Id', $casos['emitidas'] ?? array())
    ->quando('T014_T013_Id AS nota', array($item, array('conta_id' => '9', 'conta' => '4.1') + $item))
    ->quando('T008_T007_Id AS nota', array(array('nota' => '80', 'cst_pis' => '01', 'cst_cofins' => '01') + $item));
$envio = array('dataInicial' => '01/11/2026', 'dataFinal' => '30/11/2026', 'tipoEscrituracao' => '0', 'numeroRecibo' => '', 'situacaoEspecial' => '', 'contador' => '443', 'matriz' => '3', 'confirmado' => 'S');
$entregas = sys_get_temp_dir() . '/fx-efd-teste-' . getmypid();
@mkdir($entregas, 0777, true);
$gerar = static fn (BancoFalso $b, array $post = array(), array $permissoes = array(160)): array => pedirJson('fis', 'spedcontribuicoes', 'comando/gerar', post: $post + $envio, envio: true, permissoes: $permissoes, banco: $b, hardness: $opcoes, entregas: $entregas);
$linhas = static function (array $r) use ($entregas): array {
    $entregue = Fx\Framework\Servico\Entrega::tirar($entregas, basename(rtrim((string) ($r['arquivo']['rota'] ?? ''), '/')));
    $texto = (string) ($entregue['conteudo'] ?? '');
    exigir(str_ends_with($texto, "|\r\n"), 'toda linha termina em CRLF: ' . json_encode($r));
    return explode("\r\n", substr($texto, 0, -2));
};

// A permissão e os campos.
[$status] = pedirJson('fis', 'spedcontribuicoes', 'consulta/comandos', permissoes: array(174));
exigir($status === 403, 'sem a C029 160 não abre');
[$status] = $gerar($banco(), array(), array(174));
exigir($status === 403, 'sem a C029 160 não gera');
[, $r] = pedirJson('fis', 'spedcontribuicoes', 'consulta/comandos', permissoes: array(160), banco: $banco(), hardness: $opcoes);
$campos = array_column($r['comandos'][0]['campos'] ?? array(), null, 'id');
exigir(array_keys($campos) === array('dataInicial', 'dataFinal', 'tipoEscrituracao', 'numeroRecibo', 'situacaoEspecial', 'contador', 'matriz'), 'os campos do Hardness: ' . json_encode($r));
exigir(($campos['matriz']['valor'] ?? null) === '3' && ($campos['dataFinal']['rotulo'] ?? null) === 'Data final', 'a matriz parte da empresa da sessão, e o rótulo da data final é o certo');

// O que falta no pedido é recusado no campo.
[, $r] = $gerar($banco(), array('dataInicial' => '', 'dataFinal' => '31/02/2026', 'contador' => '', 'matriz' => '99', 'tipoEscrituracao' => '1'));
exigir(($r['ok'] ?? null) === false && array_keys($r['erros'] ?? array()) === array('dataInicial', 'dataFinal', 'contador', 'matriz', 'numeroRecibo'), 'recusa no campo: ' . json_encode($r));

// O arquivo com serviço contratado e prestado.
$falso = $banco(array('recebidas' => array($recebida), 'emitidas' => array($emitida), 'contas' => array(array('id' => '9', 'codigo' => '4.1', 'nome' => 'SERVICOS') + $conta)));
[, $r] = $gerar($falso, array('tipoEscrituracao' => '1', 'numeroRecibo' => 'REC1'));
exigir(($r['ok'] ?? null) === true && ($r['arquivo']['nome'] ?? '') === 'EFDCONTRIBUICOES_12345678000190_2026-11-01_2026-11-30.txt', 'entrega com o nome de hoje: ' . json_encode($r));
$obtido = $linhas($r);
$esperado = array(
    '|0000|006|1||REC1|01112026|30112026|FIXAÇÃO INDUSTRIAL|12345678000190|PR|4106902||00|2|',
    '|0001|0|',
    '|0100|JOSÉ|11122233344|PR012345O||80000000|RUA B|9||CENTRO|4130000000||contador@exemplo.com.br|4106902|',
    '|0110|1|1|1||',
    '|0140|3|FIXAÇÃO INDUSTRIAL|12345678000190|PR||4106902|||',
    '|0150|15|CLIENTE Nº 1|1058|11222333000144|||3550308||AV.  UM|100|SALA E|SÉ|',
    '|0150|16|ANA|1058||55566677788|123|3550308||AV.  UM|100|SALA E|SÉ|',
    '|0190|UN|UNIDADE|',
    '|0200|SV-1|USINAGEM É|||UN|09|84581199||84|||',
    '|0200|SV-2|USINAGEM É|||UN|09|84581199||84|||',
    '|0500|02012020|04|A|1|3.1.01|RECEITA|3.01|12345678000190|',
    '|0500|02012020|04|A|1|4.1|SERVICOS|3.01|12345678000190|',
    '|0600|10102012|2|FABRICA|',
    '|0990|14|',
    '|A001|0|',
    '|A010|12345678000190|',
    '|A100|0|1|15|00|||321||03112026|05112026|1000,00|1|0,00|1000,00|16,50|1000,00|76,00|0|0|0|',
    '|A170|1|SV-1|USINAGEM É|1000,00|0,00|03|0|50|1000,00|1,65|16,50|50|1000,00|7,60|76,00|3.1.01||',
    '|A170|2|SV-1|USINAGEM É|1000,00|0,00|03|0|50|1000,00|1,65|16,50|50|1000,00|7,60|76,00|4.1||',
    '|A100|1|0|16|00|||55||03112026||1000,00|0|0,00|1000,00|16,50|1000,00|76,00|0|0|0|',
    '|A170|1|SV-1|USINAGEM É|1000,00|0,00|||01|1000,00|1,65|16,50|01|1000,00|7,60|76,00|3.1.01||',
    '|A990|8|',
    '|C001|1|', '|C990|2|', '|D001|1|', '|D990|2|', '|F001|1|', '|F990|2|', '|M001|1|', '|M990|2|', '|P001|1|', '|P990|2|', '|1001|1|', '|1990|2|', '|9001|0|',
);
exigir(array_slice($obtido, 0, count($esperado)) === $esperado, 'os blocos 0 e A: ' . json_encode(array_values(array_diff($obtido, $esperado)), JSON_UNESCAPED_UNICODE));
// O 9900 dos próprios 9900 conta só os registros anteriores, como no Hardness (contribuicoes.php:81).
exigir(array_slice($obtido, -5) === array('|9900|9990|1|', '|9900|9999|1|', '|9900|9900|29|', '|9990|35|', '|9999|69|') && count($obtido) === 69, 'o encerramento: ' . json_encode(array_slice($obtido, -6)) . count($obtido));
exigir(in_array('|9900|0150|2|', $obtido, true) && in_array('|9900|9001|1|', $obtido, true), 'conta cada registro');
exigir($falso->passos === array(), 'gerar não grava: ' . json_encode($falso->passos));
exigir(str_contains($falso->ultima('T154_T013_Id'), 'T013_Data_Entrada >= ') && str_contains($falso->ultima('T154_T013_Id'), 'DATE(T013_Data_Entrada_Estoque) AS execucao') && str_contains($falso->ultima('T154_T013_Id'), "'2026-11-30 23:59:59'"), 'as datas da nota recebida seguem a C031');

// Bloco C: as notas de mercadoria, com os itens e os cadastros que só elas citam.
$nota = array(
    'id' => '90', 'propria' => '1', 'saida' => 'S', 'modelo' => '55', 'cfop' => '5.102', 'participante' => '15', 'numero' => '900', 'chave' => 'CH90', 'emissao' => '2026-11-03 00:00:00', 'data' => '2026-11-04', 'total' => '110.55',
    'desconto' => '0.5', 'produtos' => '100', 'frete' => '1', 'valor_frete' => '5', 'destaca_frete' => 'S', 'despesas' => '2', 'base_icms' => '100', 'icms' => '19.5', 'base_st' => '0', 'st' => '0', 'ipi' => '3', 'pis' => '1.65', 'cofins' => '7.6',
);
$linha = array(
    'nota' => '90', 'produto_id' => '901', 'produto' => 'SV-1', 'descricao' => 'TORNO | É', 'unidade_id' => '7', 'unidade' => 'CX', 'quantidade' => '10.50000', 'valor' => '100', 'preco' => '99', 'desconto' => '0', 'origem' => '', 'cst_icms' => '1000',
    'natureza_id' => '61', 'cfop' => '5.102', 'base_icms' => '100', 'aliquota_icms' => '19.5', 'icms' => '19.5', 'base_st' => '0', 'aliquota_st' => '0', 'st' => '0', 'cst_ipi' => '1', 'base_ipi' => '100', 'aliquota_ipi' => '3', 'ipi' => '3',
    'cst_pis' => '01', 'base_pis' => '100', 'aliquota_pis' => '1.65', 'pis' => '1.65', 'cst_cofins' => '01', 'base_cofins' => '100', 'aliquota_cofins' => '0', 'cofins' => '7.6', 'conta_id' => '5', 'conta' => '3.1.01', 'centro_id' => '2',
);
$recebidaC = array('id' => '91', 'propria' => '0', 'saida' => 'E', 'cfop' => '1.102', 'participante' => '30', 'numero' => '901', 'chave' => 'CH91', 'desconto' => '0', 'destaca_frete' => 'N') + $nota;
$caso = array(
    'movimento_c' => array(array('movimento_c' => '1')),
    'mercadorias' => array(
        $nota, $recebidaC, array('id' => '92', 'saida' => 'E', 'cfop' => '3.102', 'numero' => '902', 'chave' => 'CH92') + $nota, array('id' => '93', 'modelo' => '65', 'numero' => '903', 'chave' => 'CH93') + $nota,
        array('id' => '94', 'cfop' => '3.102', 'modelo' => '01', 'numero' => '904', 'chave' => '') + $recebidaC,
    ),
    'itens_emitidos' => array(
        $linha, array('produto_id' => '950', 'produto' => 'PF-1', 'cst_pis' => '03', 'cst_cofins' => '03', 'desconto' => '0.4', 'conta_id' => '9', 'conta' => '4.1', 'centro_id' => '8') + $linha,
        array('nota' => '92', 'cfop' => '3.102', 'cst_pis' => '70', 'cst_cofins' => '70') + $linha,
        array('nota' => '93', 'cst_pis' => '06', 'cst_cofins' => '06') + $linha, array('nota' => '93', 'aliquota_cofins' => '7.6', 'natureza_id' => '62') + $linha, array('nota' => '93', 'aliquota_cofins' => '7.6', 'conta' => '4.1') + $linha,
    ),
    'itens_recebidos' => array(array('nota' => '91', 'natureza_id' => '63', 'cfop' => '1.102', 'origem' => '2', 'cst_icms' => '00', 'cst_pis' => '50', 'cst_cofins' => '50', 'aliquota_cofins' => '7.6', 'unidade_id' => '4', 'unidade' => 'UN') + $linha),
    'energia' => array(array('id' => '95', 'participante' => '15', 'modelo' => '66', 'serie' => '2', 'numero' => '77', 'emissao' => '2026-11-09 10:00:00', 'data' => '2026-11-10', 'total' => '500', 'icms' => '90', 'pis' => '8.25', 'cofins' => '38', 'chave' => 'CH95')),
    'itens_energia' => array(array('nota' => '95', 'credita_pis' => 'S', 'credita_cofins' => 'N', 'valor' => '500', 'credito' => '04', 'cst_pis' => '50', 'base_pis' => '500', 'aliquota_pis' => '1.65', 'pis' => '8.25', 'cst_cofins' => '50', 'base_cofins' => '500', 'aliquota_cofins' => '7.6', 'cofins' => '38', 'conta_id' => '5', 'conta' => '3.1.01')),
    'contas' => array(array('id' => '9', 'codigo' => '4.1', 'nome' => 'SERVICOS') + $conta),
);
$falso = $banco($caso);
[, $r] = $gerar($falso);
$obtido = $linhas($r);
$icms = '|100,00|19,50|19,50|0,00|0,00|0,00|0|01||100,00|3,00|3,00|';
$fim = '|100,00|19,50|0,00|0,00|3,00|1,65|7,60|||';
$c = array(
    '|C001|0|', '|C010|12345678000190|2|',
    '|C100|1|0|15|55|00||900|CH90|03112026|04112026|110,55|2|0,50||100,00|1|5,00||2,00' . $fim,
    '|C170|1|SV-1|TORNO  É|10,50|CX|100,00||1|000|5102|5102' . $icms . '01|100,00|1,65|||1,65|01|100,00|3,00|||7,60|3.1.01|',
    // O CST 03 leva a quantidade no lugar da alíquota, como no Hardness.
    '|C170|2|PF-1|TORNO  É|10,50|CX|100,00|0,40|1|000|5102|5102' . $icms . '03|||0,00|10.50000|1,65|03|||0,00|10.50000|7,60|4.1|',
    '|C100|0|1|30|55|00||901|CH91|03112026|04112026|110,55|2|||100,00|9|0,00||2,00' . $fim,
    // Toda entrada de CFOP 1 e 2 sai com o CST 99, mesmo com crédito (bloco_C.php:498).
    '|C170|1|SV-1|TORNO  É|10,50|UN|100,00||1|200|1102|1102' . $icms . '99|100,00|1,65|||1,65|99|100,00|7,60|||7,60|3.1.01|',
    '|C100|0|0|15|55|00||902|CH92|03112026|04112026|110,55|2|0,50||100,00|1|5,00||2,00' . $fim,
    '|C120|0|261234|2,10|9,65||',
    '|C170|1|SV-1|TORNO  É|10,50|CX|100,00||1|000|3102|3102' . $icms . '70|100,00|1,65|||1,65|70|100,00|0,00|||7,60|3.1.01|',
    '|C100|1|0|15|65|00||903|CH93|03112026|04112026|110,55|2|0,50||100,00|1|5,00||2,00' . $fim,
    '|C175|5102|198,00|0,00|01|200,00|1,65|||3,30|01|200,00|7,60|||15,20|3.1.01||',
    '|C175|5102|99,00|0,00|06|100,00|1,65|||1,65|06|100,00|0,00|||7,60|3.1.01||',
    '|C100|0|1|30|01|00||904||03112026|04112026|110,55|2|||100,00|9|0,00||2,00' . $fim,
    '|C120|0||0,00|0,00||',
    '|C500|15|66|00|2||77|09112026|10112026|500,00|90,00||8,25|38,00|CH95|',
    '|C501|50|500,00|04|500,00|1,65|8,25|3.1.01|',
    '|C990|18|',
);
exigir(array_values(preg_grep('/^\|C/', $obtido) ?: array()) === $c, 'o bloco C: ' . json_encode(array_values(array_diff(array_merge(preg_grep('/^\|C/', $obtido) ?: array(), $c), array_intersect($obtido, $c))), JSON_UNESCAPED_UNICODE));
$cadastros = array_values(preg_grep('/^\|(0150|0190|0200|0400|0500|0600)/', $obtido) ?: array());
exigir(array_map(static fn (string $l): string => implode('|', array_slice(explode('|', $l), 1, 2)), $cadastros) === array('0150|15', '0150|16', '0150|30', '0190|CX', '0190|UN', '0190|PC', '0200|SV-1', '0200|SV-2', '0200|PF-1', '0400|5102', '0400|1102', '0500|02012020', '0500|02012020', '0600|10102012', '0600|10102012')
    && in_array('|0400|5102|VENDA É|', $cadastros, true) && in_array('|0600|10102012|8|VENDAS|', $cadastros, true), 'os cadastros que o bloco C cita: ' . json_encode($cadastros, JSON_UNESCAPED_UNICODE));
exigir(str_contains($falso->ultima('AS destaca_frete'), "T013_Tipo = '5'") && $falso->passos === array(), 'lê a nota modelo 1 e não grava');

// No regime cumulativo a entrada não sai; a conta de energia sai, como no Hardness.
[, $r] = $gerar($banco(array('empresa' => array('C004_Flag_Incidencia_Tributaria' => '2')) + $caso));
$obtido = $linhas($r);
exigir(count(preg_grep('/^\|C100\|0\|/', $obtido) ?: array()) === 0 && count(preg_grep('/^\|C100\|1\|/', $obtido) ?: array()) === 2 && count(preg_grep('/^\|C500/', $obtido) ?: array()) === 1, 'cumulativo sem entradas');
[, $r] = $gerar($banco(array('itens_emitidos' => array(array('produto_id' => null, 'produto' => null, 'natureza_id' => null, 'cfop' => null) + $linha)) + $caso), array('confirmado' => ''));
exigir(str_contains((string) ($r['confirmar'] ?? ''), 'A nota 900 tem item sem produto') && str_contains((string) $r['confirmar'], 'A nota 900 tem item sem CFOP'), 'avisa do item incompleto: ' . json_encode($r, JSON_UNESCAPED_UNICODE));

// Bloco D: o CT-e de entrada e a conta de comunicação, com o crédito.
$cte = array(
    'numero' => '456', 'operacao' => 'E', 'participante' => '30', 'modelo' => '57', 'situacao' => '00', 'serie' => '1', 'subserie' => '9', 'chave' => 'CTE1', 'emissao' => '2026-11-06', 'lancamento' => '2026-11-08', 'tipo_cte' => '0', 'original' => '',
    'valor' => '300.555', 'tipo_frete' => '1', 'base_icms' => '300', 'icms' => '36', 'natureza_frete' => '2', 'credito' => '07', 'cst_pis' => '50', 'base_pis' => '300', 'aliquota_pis' => '1.65', 'pis' => '4.95',
    'cst_cofins' => '50', 'base_cofins' => '300', 'aliquota_cofins' => '7.6', 'cofins' => '22.8', 'conta_id' => '9', 'conta' => '4.1',
);
$comunicacao = array(
    'id' => '95', 'participante' => '15', 'modelo' => '22', 'serie' => 'U1', 'numero' => '78', 'emissao' => '2026-11-09 10:00:00', 'entrada' => '2026-11-10', 'total' => '500', 'desconto' => '2', 'produtos' => '502', 'base_sem_reducao' => '400.5',
    'despesas' => '0', 'base_icms' => '300', 'icms' => '58.5', 'pis' => '8.25', 'cofins' => '38', 'chave' => '', 'itens' => '1',
);
$casoD = array('ctes' => array($cte, array('numero' => '457', 'operacao' => 'S') + $cte), 'comunicacao' => array($comunicacao, array('id' => '96', 'itens' => '0') + $comunicacao), 'itens_energia' => $caso['itens_energia'], 'contas' => $caso['contas']);
$falso = $banco($casoD);
[, $r] = $gerar($falso);
$obtido = $linhas($r);
$d = array(
    '|D001|0|', '|D010|12345678000190|',
    // O desconto é zero: o Hardness escreve aqui o do último item do bloco C.
    '|D100|0|1|30|57|00|1|9|456|CTE1|06112026|08112026|0||300,56|0,00|1|300,56|300,00|36,00|||4.1|',
    '|D101|2|300,56|50|07|300,00|1,65|4,95|4.1|',
    '|D105|2|300,56|50|07|300,00|7,60|22,80|4.1|',
    // A série é a da conta: o Hardness repete aqui a do último CT-e.
    '|D500|0|1|15|22|00|U1||78|09112026|10112026|500,00|2,00|502,00|100,50|0,00|0,00|300,00|58,50||8,25|38,00||',
    '|D501|50|500,00|04|500,00|1,65|8,25|3.1.01|',
    '|D990|8|', '|F001|1|', '|F990|2|',
);
exigir(array_values(preg_grep('/^\\|[DF]/', $obtido) ?: array()) === $d, 'o bloco D: ' . json_encode(array_values(preg_grep('/^\\|[DF]/', $obtido) ?: array()), JSON_UNESCAPED_UNICODE));
exigir(count(preg_grep('/^\\|0150\\|30\\|/', $obtido) ?: array()) === 1 && count(preg_grep('/^\\|0500\\|.*\\|4\\.1\\|/', $obtido) ?: array()) === 1 && $falso->passos === array(), 'cita a transportadora e a conta, e não grava');

// Só o CT-e de saída abre o bloco sem documento; no cumulativo ele não abre.
[, $r] = $gerar($banco(array('ctes' => array(array('operacao' => 'S') + $cte))));
exigir(array_values(preg_grep('/^\\|D/', $linhas($r)) ?: array()) === array('|D001|0|', '|D010|12345678000190|', '|D990|3|'), 'só CT-e de saída');
[, $r] = $gerar($banco(array('empresa' => array('C004_Flag_Incidencia_Tributaria' => '2')) + $casoD));
exigir(array_values(preg_grep('/^\\|D/', $linhas($r)) ?: array()) === array('|D001|1|', '|D990|2|'), 'cumulativo sem o bloco D');
[, $r] = $gerar($banco(array('ctes' => array(array('participante' => null) + $cte))), array('confirmado' => ''));
exigir(str_contains((string) ($r['confirmar'] ?? ''), 'O CT-e 456 está sem a transportadora'), 'avisa da transportadora: ' . json_encode($r, JSON_UNESCAPED_UNICODE));

// Bloco M: crédito, contribuição, código de receita e receita isenta, do PIS e depois da COFINS.
$saida = array('cst' => '01', 'aliquota' => '1.65', 'bruto' => '1000', 'base' => '900', 'valor' => '14.84', 'quantidade' => '10', 'custo_final' => '0');
$casoM = array(
    'movimento_m' => array(array('movimento_m' => '1')),
    'entradas_pis' => array(array('estado' => 'I', 'cst_da_entrada' => '01', 'aliquota' => '1.65', 'quantidade' => '4', 'base' => '200', 'bruto' => '210')),
    'entradas_cofins' => array(array('estado' => 'I', 'cst_da_entrada' => '01', 'aliquota' => '7.60', 'quantidade' => '4', 'base' => '300', 'bruto' => '210')),
    'detalhes_pis' => array(array('estado' => 'I', 'base_calculo' => '02', 'cst' => '01', 'base' => '200')),
    'detalhes_cofins' => array(array('estado' => 'I', 'base_calculo' => '02', 'cst' => '01', 'base' => '300')),
    'cst_51' => array(array('natureza' => '03', 'base_do_51' => '100'), array('natureza' => '13', 'base_do_51' => '50.5')),
    'saidas_pis' => array($saida, array('cst' => '05', 'base' => '100', 'bruto' => '100') + $saida),
    'saidas_cofins' => array(array('aliquota' => '7.60') + $saida),
    'isentas' => array(array('cst' => '04', 'total' => '30', 'conta_id' => '9', 'conta' => '4.1'), array('cst' => '08', 'total' => '40', 'conta_id' => null, 'conta' => null)),
    'contas' => $caso['contas'],
);
$falso = $banco($casoM);
[, $r] = $gerar($falso);
$blocoM = static fn (array $linhas): array => array_values(preg_grep('/^\\|M/', $linhas) ?: array());
$obtido = $linhas($r);
$m = array(
    '|M001|0|',
    '|M100|301|0|200,00|1,65|0,00|0,00|3,30|0|0|0|3,30|0|3,30|0|',
    '|M105|02||200,00||200,00|200,00||||',
    // O CST 51 sai à parte, com o saldo todo por usar.
    '|M100|201|0|150,50|1,65|||2,48|0|0|0|2,48|1|0,00|2,48|',
    '|M105|03|51|100,00||100,00|100,00||||', '|M105|13|51|50,50||50,50|50,50||||',
    '|M200|16,50|0,00|0,00|16,50|0,00|0,00|16,50|0,00|0,00|0,00|0,00|16,50|',
    '|M205|08|691201|16,50|',
    '|M210|01|1000,00|900,00|0,00|0,00|900,00|1,65|||14,85|0,00|0,00|0,00|0,00|14,85|',
    '|M210|32|100,00|100,00|0,00|0,00|100,00|1,65|10,00||1,65|0,00|0,00|0,00|0,00|1,65|',
    '|M400|04|30,00|4.1||', '|M410||30,00|4.1||', '|M400|08|40,00|||', '|M410|999|40,00|||',
    '|M500|301|0|300,00|7,60|0,00|0,00|22,80|0,00|0,00|0,00|22,80|0|22,80|0,00|',
    // A base é a da COFINS: o Hardness repete aqui a do último M105 (bloco_M.php:588).
    '|M505|02|01|300,00||300,00|300,00||||',
    '|M600|68,40|0,00|0,00|68,40|0,00|0,00|68,40|0,00|0,00|0,00|0,00|68,40|',
    '|M605|08|585601|68,40|',
    '|M610|01|1000,00|900,00|0,00|0,00|900,00|7,60|||68,40|0,00|0,00|0,00|0,00|68,40|',
    '|M990|20|',
);
exigir($blocoM($obtido) === $m, 'o bloco M: ' . json_encode(array_values(array_diff($blocoM($obtido), $m)), JSON_UNESCAPED_UNICODE));
exigir(count(preg_grep('/^\\|0500\\|.*\\|4\\.1\\|/', $obtido) ?: array()) === 1 && $falso->passos === array(), 'cita a conta da receita isenta, e não grava');

// Cumulativo: sem crédito nem isenta, e o total vem do valor das notas. Misto a 0,65%: a contribuição fica fora do total, e a tela avisa.
$cumulativo = array('empresa' => array('C004_Flag_Incidencia_Tributaria' => '2', 'C004_Percentual_PIS' => '0.65'), 'saidas_pis' => array(array('aliquota' => '0.65', 'valor' => '5.84') + $saida)) + $casoM;
[, $r] = $gerar($banco($cumulativo));
$obtido = $blocoM($linhas($r));
exigir(array_slice($obtido, 0, 4) === array('|M001|0|', '|M200|0,00|0,00|0,00|0,00|0,00|0,00|0,00|5,84|0,00|0,00|5,84|5,84|', '|M205|12|691201|5,84|', '|M210|51|1000,00|900,00|0,00|0,00|900,00|0,65|||5,85|0,00|0,00|0,00|0,00|5,85|'), 'cumulativo: ' . json_encode($obtido));
[, $r] = $gerar($banco(array('empresa' => array('C004_Flag_Incidencia_Tributaria' => '3', 'C004_Percentual_PIS' => '0.65')) + $cumulativo), array('confirmado' => ''));
exigir(str_contains((string) ($r['confirmar'] ?? ''), 'A contribuição de PIS apurada (5,85) não entrou toda no total a recolher (0,00).'), 'avisa do misto: ' . json_encode($r, JSON_UNESCAPED_UNICODE));

// Os avisos pela soma dos documentos: o crédito que não chega à apuração, e a venda que não está nos documentos.
// O CT-e de CFOP com CST 01 é entrada: não conta como venda.
[, $r] = $gerar($banco(array('ctes' => array($cte, array('numero' => '458', 'cst_pis' => '01') + $cte)) + $casoD + $casoM), array('confirmado' => ''));
exigir(str_contains((string) ($r['confirmar'] ?? ''), 'Os documentos trazem crédito de PIS de 13,20; a apuração leva 5,78 e não o desconta da contribuição.')
    && str_contains((string) $r['confirmar'], 'A base de PIS da apuração (1000,00) não é a dos documentos (0,00)'), 'avisa da diferença: ' . json_encode($r, JSON_UNESCAPED_UNICODE));

// O regime muda a abertura, e dezembro pede o 0120.
$comeca = static fn (array $l, string $r): array => array_values(preg_grep('/^\|' . $r . '\|/', $l) ?: array());
[, $r] = $gerar($banco(array('empresa' => array('C004_Flag_Metodo_Apropriacao_Credito' => '2'))));
$obtido = $linhas($r);
exigir($comeca($obtido, '0110') === array('|0110|1|2|1||') && $comeca($obtido, '0111') === array('|0111|0000|0000|0000|0000|0000|') && $comeca($obtido, '0120') === array(), 'rateio proporcional pede o 0111');
exigir($comeca($obtido, 'A...') === array('|A001|1|', '|A990|2|'), 'sem serviço, o bloco A sai sem movimento');
[, $r] = $gerar($banco(array('empresa' => array('C004_Flag_Incidencia_Tributaria' => '2', 'C004_Flag_Metodo_Apropriacao_Credito' => '0', 'C004_Numero_Suframa' => '123456789'))), array('dataInicial' => '01/12/2026', 'dataFinal' => '31/12/2026'));
$obtido = $linhas($r);
exigir($comeca($obtido, '0110') === array('|0110|2||1|9|') && $comeca($obtido, '0120') === array('|0120|||') && str_contains($obtido[0], '|4106902|123456789|00|2|'), 'o regime cumulativo, o 0120 e a Suframa');

// Sem movimento, só a abertura.
[, $r] = $gerar($banco(array('movimento' => array())));
exigir(array_slice($linhas($r), 1, 4) === array('|0001|1|', '|0990|3|', '|A001|1|', '|A990|2|'), 'sem movimento');

// As pendências voltam como pergunta.
[, $r] = $gerar($banco(array('contador' => array('C007_Cpf' => '', 'C007_Crc' => null), 'recebidas' => array($recebida))), array('confirmado' => ''));
$pergunta = (string) ($r['confirmar'] ?? '');
exigir(($r['ok'] ?? null) === false && !str_contains($pergunta, 'ainda não gera') && str_contains($pergunta, 'Falta CPF do contador') && str_contains($pergunta, 'Falta CRC do contador') && str_contains($pergunta, 'A conta 4.1 está inativa'), 'pergunta antes de entregar: ' . $pergunta);
[, $r] = $gerar($banco(array('movimento' => array(), 'recebidas' => array(array('id' => '70') + $recebida))), array('confirmado' => ''));
exigir(str_contains((string) ($r['confirmar'] ?? ''), 'nenhuma que abra o bloco 0'), 'serviço sem abertura de bloco 0: ' . json_encode($r));

// Uma leitura que falha não vira arquivo incompleto.
[, $r] = $gerar((new BancoFalso())->quando('AS movimento', static fn (): mixed => false)->quando('FROM C004 LEFT', array($empresa))->quando('FROM C004', array(array('id' => '3', 'nome' => 'FIXAR')))->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ'))));
exigir(($r['ok'] ?? null) === false && isset($r['geral']) && !isset($r['arquivo']), 'leitura que falha: ' . json_encode($r));

array_map('unlink', glob($entregas . '/*') ?: array());
@rmdir($entregas);
echo "ok\n";
