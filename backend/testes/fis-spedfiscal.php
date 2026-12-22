<?php

// SPED Fiscal (fis/spedfiscal, o fis011ContentSpedFiscal do legado, C029 174): o comando Gerar monta o
// arquivo com Fx\Dominio\Fiscal\SpedFiscal\Arquivo, com os mesmos registros do bibliotecas/SPED/Fiscal.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$opcoes = array('C031' => array('CodigoLayoutSPED' => '013', 'PerfilSPEDFiscal' => 'A', 'CasasDecimaisSPED' => '2', 'dataNFRecebidaSPED' => '1', 'dataNFRecebidaLancarSPED' => '3', 'SeparaProdutoPorEmpresa' => 'N'));
$empresa = array(
    'C004_Numero_Suframa' => '0', 'C004_Flag_Tipo_Atividade' => '0', 'C004_Nome_Empresa' => 'FIXAÇÃO  INDUSTRIAL', 'C004_Cnpj' => '12.345.678/0001-90', 'D018_UF' => 'PR',
    'C004_Inscricao_Estadual' => '101.111-11', 'D020_Codigo_IBGE' => '4106902', 'C004_Inscricao_Municipal' => '', 'C004_Telefone' => '3333-4444', 'C004_Fax' => null,
    'C004_Nome_Abreviado' => 'FIXAR', 'C004_Cep' => '81350-070', 'C004_Logradouro' => 'RUA SÃO JOÃO', 'C004_Numero' => '75', 'C004_Complemento' => null, 'C004_Bairro' => 'CIC',
    'C004_DDD_Fax' => null, 'C004_E_Mail' => 'fiscal@exemplo.com.br', 'C004_DDD_Telefone' => '41', 'C004_Classificacao_Contribuinte' => '00',
);
$contador = array(
    'C007_Nome' => 'JOSÉ', 'C007_Cpf' => '111.222.333-44', 'C007_Crc' => 'PR-012345/O', 'C007_Cnpj' => '', 'C007_Cep' => '80000-000', 'C007_Endereco' => 'RUA B', 'C007_Numero' => '9',
    'C007_Complemento' => '', 'C007_Bairro' => 'CENTRO', 'C007_DDD_Telefone' => '41', 'C007_Telefone' => '3000-0000', 'C007_Email' => 'contador@exemplo.com.br', 'D020_Codigo_IBGE' => '4106902',
);
$participante = array(
    'D024_Id' => '15', 'D024_Flag_Pessoa_Fisica_Juridica' => 'J', 'D024_Cnpj' => '11.222.333/0001-44', 'D024_Cpf' => '999', 'D024_Inscricao_Estadual' => 'ISENTO', 'D024_Nome_Empresa' => 'CLIENTE Nº 1',
    'D030_Codigo_Pais' => '1058', 'D020_Codigo_IBGE' => '3550308', 'D024_Endereco' => 'AV. | UM', 'D024_Numero' => '100', 'D024_Complemento' => '', 'D024_Bairro' => 'SÉ',
);
$fisica = array('D024_Id' => '16', 'D024_Flag_Pessoa_Fisica_Juridica' => 'F', 'D024_Cpf' => '555.666.777-88', 'D024_Inscricao_Estadual' => '', 'D024_Nome_Empresa' => 'ANA') + $participante;
$banco = static fn (array $contador, array $participantes, array $pagamentos = array()): BancoFalso => (new BancoFalso())
    ->quando('AS intermediador', $pagamentos)
    ->quando('FROM C004', array($empresa))
    ->quando('FROM C007 LEFT', array($contador))
    ->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ')))
    ->quando('AS citados', $participantes);
$envio = array('dataInicial' => '01/11/2026', 'dataFinal' => '30/11/2026', 'tipoEscrituracao' => '0', 'numeroRecibo' => '', 'situacaoEspecial' => '', 'contador' => '443', 'gerarK200' => 'S', 'gerarBlocoH' => 'N', 'gerarBlocoG' => 'N', 'gerarBlocoEDetalhado' => 'N', 'tipoCusto' => '1');
$entregas = sys_get_temp_dir() . '/fx-sped-teste-' . getmypid();
@mkdir($entregas, 0777, true);
$gerar = static fn (BancoFalso $b, array $post, array $permissoes = array(174), ?array $h = null): array => pedirJson('fis', 'spedfiscal', 'comando/gerar', post: $post, envio: true, permissoes: $permissoes, banco: $b, hardness: $h ?? $opcoes, entregas: $entregas);
$linhas = static function (array $r) use ($entregas): array {
    $entregue = Fx\Framework\Servico\Entrega::tirar($entregas, basename(rtrim((string) ($r['arquivo']['rota'] ?? ''), '/')));
    $texto = (string) ($entregue['conteudo'] ?? '');
    exigir(str_ends_with($texto, "|\r\n"), 'toda linha termina em CRLF: ' . json_encode($r));
    return explode("\r\n", substr($texto, 0, -2));
};

// A permissão e os campos.
[$status] = pedirJson('fis', 'spedfiscal', 'consulta/comandos', permissoes: array(160));
exigir($status === 403, 'sem a C029 174 não abre');
[$status] = $gerar($banco($contador, array()), $envio, array(160));
exigir($status === 403, 'sem a C029 174 não gera');
[$status, $tela] = pedirJson('fis', 'spedfiscal', 'consulta/comandos', permissoes: array(174), banco: $banco($contador, array()), hardness: $opcoes);
$campos = array_column($tela['comandos'][0]['campos'] ?? array(), null, 'id');
exigir($status === 200 && !isset($campos['apenasProdutoEmpresa']) && array_column($campos['contador']['opcoes'] ?? array(), 'valor') === array('', '443'), 'oferece os contadores: ' . json_encode($tela));
exigir(($campos['gerarK200']['valor'] ?? null) === 'S' && ($campos['gerarBlocoG']['valor'] ?? null) === 'N' && ($campos['gerarBlocoH']['valor'] ?? null) === 'N', 'os valores de partida do Hardness');
[, $tela] = pedirJson('fis', 'spedfiscal', 'consulta/comandos', permissoes: array(174), banco: $banco($contador, array()), hardness: array('C031' => array('SeparaProdutoPorEmpresa' => 'S') + $opcoes['C031']));
exigir(in_array('apenasProdutoEmpresa', array_column($tela['comandos'][0]['campos'] ?? array(), 'id'), true), 'pergunta dos produtos da empresa só quando ela separa');

foreach (array(array('dataInicial', ''), array('dataFinal', '31/11/2026'), array('dataFinal', '31/10/2026'), array('contador', ''), array('dataInventario', '99/99/2026'), array('tipoEscrituracao', '7'), array('tipoCusto', '9')) as [$campo, $valor]) {
    [, $r] = $gerar($banco($contador, array()), array($campo => $valor) + $envio);
    exigir(($r['ok'] ?? null) === false && isset($r['erros'][$campo]), 'recusa o campo ' . $campo . ': ' . json_encode($r));
}
[, $r] = $gerar($banco($contador, array()), array('tipoEscrituracao' => '1') + $envio);
exigir(isset($r['erros']['numeroRecibo']), 'a retificadora exige o recibo: ' . json_encode($r));
[, $r] = $gerar($banco($contador, array()), array('contador' => '999') + $envio);
exigir(isset($r['erros']['contador']), 'contador que não existe é recusado: ' . json_encode($r));

// As pendências vêm antes do arquivo.
[, $r] = $gerar($banco(array('C007_Cpf' => '', 'C007_Email' => null) + $contador, array(array('D024_Numero' => '12345678901') + $participante)), $envio);
$pergunta = (string) ($r['confirmar'] ?? '');
exigir(($r['ok'] ?? null) === false && !isset($r['arquivo']) && str_contains($pergunta, 'CPF do contador') && str_contains($pergunta, 'E-mail do contador') && !str_contains($pergunta, 'CRC') && str_contains($pergunta, '15 - CLIENTE'), 'lista as pendências: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
exigir(!str_contains($pergunta, 'ainda não gera'), 'todos os blocos saem: ' . $pergunta);

// O arquivo.
$falso = $banco($contador, array($participante, $fisica), array(array('instituicao' => '21', 'intermediador' => '22', 'total' => '1234.5')));
[, $r] = $gerar($falso, array('confirmado' => 'S') + $envio);
exigir(($r['ok'] ?? null) === true && ($r['arquivo']['nome'] ?? '') === 'FISCAL_12345678000190_2026-11-01_2026-11-30.txt', 'entrega com o nome de hoje: ' . json_encode($r));
$esperado = array(
    '|0000|013|0|01112026|30112026|FIXACAO INDUSTRIAL|12345678000190||PR|10111111|4106902|||A|0|',
    '|0001|0|',
    '|0002|00|',
    '|0005|FIXAR|81350070|RUA SAO JOAO|75||CIC|4133334444||fiscal@exemplo.com.br|',
    '|0100|JOSE|11122233344|PR012345O||80000000|RUA B|9||CENTRO|4130000000||contador@exemplo.com.br|4106902|',
    // O º vira A, como no Hardness; a barra vertical sai, porque separa os campos.
    '|0150|15|CLIENTE NA 1|1058|11222333000144|||3550308||AV.  UM|100||SE|',
    '|0150|16|ANA|1058||55566677788||3550308||AV.  UM|100||SE|',
    '|0990|8|',
    '|B001|1|', '|B990|2|',
    '|C001|1|', '|C990|2|', '|D001|1|', '|D990|2|', '|E001|0|', '|E100|01112026|30112026|',
    // O vencimento sai no primeiro dia do período: o Hardness usa a data como formato do date().
    '|E110|0,00|0,00|0,00|0,00|0,00|0,00|0,00|0,00|0,00|0,00|0,00|0,00|0,00|0,00|', '|E116|000|0,00|01112026|100099|||||112026|', '|E500|0|01112026|30112026|', '|E520|0|0,00|0,00|0|0|0,00|0,00|', '|E990|7|', '|G001|1|', '|G990|2|', '|H001|1|', '|H990|2|', '|K001|0|', '|K010|0|', '|K100|01112026|30112026|', '|K990|4|',
    '|1001|0|',
    '|1010|N|N|N|N|N|N|S|N|N|N|N|N|N|',
    '|1601|21|22|1234,50|0,00|0,00|',
    '|1990|4|',
    '|9001|0|',
    '|9900|0000|1|', '|9900|0001|1|', '|9900|0002|1|', '|9900|0005|1|', '|9900|0100|1|', '|9900|0150|2|', '|9900|0990|1|',
    '|9900|B001|1|', '|9900|B990|1|', '|9900|C001|1|', '|9900|C990|1|', '|9900|D001|1|', '|9900|D990|1|', '|9900|E001|1|', '|9900|E100|1|', '|9900|E110|1|', '|9900|E116|1|', '|9900|E500|1|', '|9900|E520|1|', '|9900|E990|1|',
    '|9900|G001|1|', '|9900|G990|1|', '|9900|H001|1|', '|9900|H990|1|', '|9900|K001|1|', '|9900|K010|1|', '|9900|K100|1|', '|9900|K990|1|',
    '|9900|1001|1|', '|9900|1010|1|', '|9900|1601|1|', '|9900|1990|1|',
    '|9900|9001|1|', '|9900|9990|1|', '|9900|9999|1|', '|9900|9900|36|',
    '|9990|39|',
    '|9999|72|',
);
$obtido = $linhas($r);
foreach ($esperado as $i => $linha) {
    exigir(($obtido[$i] ?? null) === $linha, 'a linha ' . ($i + 1) . ":\n[" . ($obtido[$i] ?? '') . "]\n[" . $linha . ']');
}
exigir(count($obtido) === count($esperado), 'só essas linhas: ' . count($obtido));
exigir($falso->passos === array(), 'gerar não grava nada: ' . json_encode($falso->passos));
$consulta = $falso->ultima('JOIN D024');
exigir(str_contains($consulta, "T013_Data_Entrada >= '2026-11-01 00:00:00'") && str_contains($consulta, "T013_Data_Entrada <= '2026-11-30 23:59:59'") && str_contains($consulta, "T007_C004_Id = '3'"), 'o período e a empresa: ' . $consulta);

// As opções: a data da nota recebida, a atividade e a retificadora. Sem venda por cartão, sem 1601.
$outros = (new BancoFalso())->quando('AS intermediador', array())->quando('FROM C004', array(array('C004_Flag_Tipo_Atividade' => '1', 'C004_Numero_Suframa' => '123456789') + $empresa))->quando('FROM C007 LEFT', array($contador))->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ')));
[, $r] = $gerar($outros, array('confirmado' => 'S', 'tipoEscrituracao' => '1', 'numeroRecibo' => 'ABC') + $envio, array(174), array('C031' => array('dataNFRecebidaSPED' => '3') + $opcoes['C031']));
$obtido = $linhas($r);
exigir($obtido[0] === '|0000|013|1|01112026|30112026|FIXACAO INDUSTRIAL|12345678000190||PR|10111111|4106902||123456789|A|1|' && $obtido[2] === '|0005|FIXAR|81350070|RUA SAO JOAO|75||CIC|4133334444||fiscal@exemplo.com.br|', 'retificadora de quem não é indústria: ' . json_encode(array_slice($obtido, 0, 3)));
exigir(in_array('|1010|N|N|N|N|N|N|N|N|N|N|N|N|N|', $obtido, true) && preg_grep('/^\|1601/', $obtido) === array(), 'sem venda por cartão');
exigir(str_contains($outros->ultima('JOIN D024'), "T013_Data_Entrada_Estoque >= '2026-11-01 00:00:00'"), 'a nota recebida entra pela data de Opções');

// Bloco C. As notas do período, na ordem da emissão.
$nota = array(
    'recebida' => '0', 'id' => '0', 'participante' => '15', 'cfop' => '5.102', 'operacao' => 'S', 'modelo' => '55', 'serie' => '1', 'numero' => '10', 'chave' => 'CH10', 'emissao' => '2026-11-03 00:00:00', 'saida' => '2026-11-04',
    'total' => '110', 'desconto' => '0', 'produtos' => '100', 'tipo_frete' => '0', 'frete' => '5', 'destaca_frete' => 'S', 'despesas' => '0', 'base_icms' => '100', 'icms' => '19.5', 'base_st' => '0', 'st' => '0', 'ipi' => '5', 'ipi_devolucao' => '0',
    'pis' => '1.65', 'cofins' => '7.6', 'finalidade' => '1', 'cancelada' => 'N', 'fcp_partilha' => '0', 'icms_partilha' => '0', 'situacao' => '',
);
$notas = array(
    // Recebida de terceiros, com frete que não se destaca.
    array('recebida' => '1', 'id' => '70', 'cfop' => '2.102', 'operacao' => 'E', 'numero' => '900', 'chave' => 'CH900', 'emissao' => '2026-11-01 10:00:00', 'saida' => '2026-11-02', 'destaca_frete' => 'N') + $nota,
    // Venda a consumidor de outro estado, com partilha.
    array('id' => '80', 'fcp_partilha' => '2', 'icms_partilha' => '7.5') + $nota,
    array('id' => '81', 'numero' => '11', 'chave' => 'CH11', 'cancelada' => 'S') + $nota,
    array('id' => '82', 'numero' => '12', 'chave' => 'CH12', 'modelo' => '65') + $nota,
    // Devolução de compra: cita a nota do fornecedor.
    array('id' => '83', 'numero' => '13', 'chave' => 'CH13', 'finalidade' => '4', 'cfop' => '5.202') + $nota,
);
$item = array(
    'nota' => '70', 'produto' => '5', 'codigo' => 'PF-1', 'descricao' => 'PARAFUSO 90°', 'unidade_id' => '2', 'unidade' => 'PC', 'quantidade' => '10.00000', 'custo' => '60', 'desconto' => '1', 'cst' => '00', 'origem' => '1', 'cfop' => '2.102',
    'base_icms' => '60', 'aliquota_icms' => '12.00', 'icms' => '7.2', 'reducao' => '0', 'base_st' => '0', 'st' => '0', 'cst_ipi' => '50', 'base_ipi' => '60', 'aliquota_ipi' => '5', 'ipi' => '3', 'ipi_devolucao' => '0',
    'cst_pis' => '50', 'base_pis' => '60', 'aliquota_pis' => '1.65', 'pis' => '0.99', 'cst_cofins' => '50', 'base_cofins' => '60', 'aliquota_cofins' => '7.6', 'cofins' => '4.56',
    'operacao' => '63', 'credita_icms' => 'S', 'credita_ipi' => 'S', 'credita_pis' => 'S', 'credita_cofins' => 'S',
);
$recebidos = array(
    $item,
    array('produto' => '6', 'codigo' => 'PF-2', 'custo' => '40', 'desconto' => '0', 'operacao' => '42') + $item,
    // Sem crédito, e com PIS e COFINS por quantidade: a falta de crédito vence.
    array('produto' => '5', 'cfop' => '2.556', 'cst' => '102', 'cst_ipi' => '3', 'desconto' => '0', 'operacao' => '20', 'cst_pis' => '03', 'cst_cofins' => '03', 'credita_icms' => 'N', 'credita_ipi' => 'N', 'credita_pis' => 'N', 'credita_cofins' => 'N') + $item,
);
$emitidos = array(
    array('nota' => '80', 'cst' => '000', 'cfop' => '6.108', 'origem' => '', 'reducao' => '-3') + $item,
    array('nota' => '82', 'cst' => '000', 'cfop' => '5.102', 'origem' => '') + $item,
    // A CFOP da devolução não debita: o Hardness zera, porque a operação passa a ser a da nota citada (C113).
    array('nota' => '83', 'cst' => '000', 'cfop' => '5.202', 'origem' => '', 'ipi_devolucao' => '1', 'credita_icms' => 'N', 'credita_ipi' => 'N') + $item,
    array('nota' => '80', 'cst' => '000', 'cfop' => '6.108', 'origem' => '', 'credita_icms' => 'N') + $item,
);
$energia = array(
    'id' => '90', 'tipo' => '11', 'participante' => '16', 'numero' => '55', 'serie' => '1', 'chave' => 'CH55', 'finalidade' => '1', 'emissao' => '2026-11-20 00:00:00', 'entrada' => '2026-11-21', 'desconto' => '1', 'produtos' => '200', 'despesas' => '3', 'mao_de_obra' => '10',
    'base_icms' => '200', 'icms' => '36', 'base_st' => '0', 'st' => '0', 'pis' => '3', 'cofins' => '14', 'conta' => '3.1', 'credita_icms' => 'S', 'credita_pis' => 'N', 'credita_cofins' => 'N', 'ligacao' => '3', 'tensao' => '11', 'classe' => '02', 'situacao' => null,
);
$comNotas = static fn (): BancoFalso => (new BancoFalso())
    ->quando('AS tem_movimento', array(array('tem_movimento' => '1')))
    ->quando('AS contabil', array())
    ->quando('AS retencao', array())
    ->quando('AS notas', $notas)
    ->quando('AS citadas', array(array('nota' => '83', 'operacao' => 'E', 'recebida' => '1', 'participante' => '15', 'modelo' => '55', 'serie' => '2', 'numero' => '900', 'emissao' => '2026-10-05 08:00:00', 'chave' => 'CH900')))
    ->quando('AS classe', array($energia))
    ->quando('AS base_sem_reducao', array(array('nota' => '90', 'cst' => '000', 'cfop' => '1.252', 'aliquota' => '18', 'operacao' => '203', 'base_icms' => '180', 'icms' => '36', 'base_st' => '0', 'st' => '0', 'base_sem_reducao' => '200')))
    ->quando('FROM T014', $recebidos)
    ->quando('FROM T008', $emitidos)
    ->quando('FROM T297', static fn (string $sql): array => str_contains($sql, 'T297_T013_Id IN')
        ? array(array('id' => '1', 'nota' => '70', 'codigo' => '01', 'descricao' => 'Ajuste  de ICMS', 'complemento' => ' texto  livre '), array('id' => '2', 'nota' => '90', 'codigo' => '02', 'descricao' => 'Energia', 'complemento' => ''))
        : array())
    ->quando('FROM T298', array(
        array('observacao' => '1', 'codigo' => 'PR020007', 'complemento' => 'apuração', 'produto' => 'PF-1', 'base' => '1', 'aliquota' => '1', 'icms' => '1', 'outros' => '1'),
        array('observacao' => '1', 'codigo' => 'PR10000001', 'complemento' => 'do  documento', 'produto' => 'PF-1', 'base' => '60', 'aliquota' => '12', 'icms' => '7.2', 'outros' => '0'),
    ))
    ->quando('FROM D001', array(array('id' => '5', 'codigo' => 'PF-1 ', 'descricao' => 'PARAFUSO 90°', 'barras' => '7891234567895', 'unidade_id' => '2', 'unidade' => 'PC', 'tipo' => '00', 'ncm' => '73181500', 'icms' => '19.5', 'cest' => '10.015.00')))
    ->quando('FROM D037', array(array('id' => '2', 'unidade' => 'PC', 'descricao' => 'PEÇA')))
    ->quando('FROM D141', array(array('ecf' => '1')))
    ->quando('FROM C004', array($empresa))
    ->quando('FROM C007 LEFT', array($contador))
    ->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ')));
[, $r] = $gerar($comNotas(), $envio);
$pergunta = (string) ($r['confirmar'] ?? '');
exigir(str_contains($pergunta, 'PF-2') && !str_contains($pergunta, 'PF-1') && str_contains($pergunta, 'ECF'), 'produto sem cadastro completo e ECF são pendências: ' . $pergunta);
$falso = $comNotas();
[, $r] = $gerar($falso, array('confirmado' => 'S') + $envio);
$obtido = $linhas($r);
$esperado = array(
    '|C001|0|',
    '|C100|0|1|15|55|00|1|900|CH900|01112026|02112026|110,00|2|0,00||100,00|9|0,00||0,00|100,00|19,50|0,00|0,00|5,00|1,65|7,60|||',
    '|C170|1|PF-1|PARAFUSO 90A|10,00|PC|60,00|1,00|0|100|2102||60,00|12,00|7,20|0,00|0,00|0,00|0|00||60,00|5,00|3,00|50|60,00|1,65|||0,99|50|60,00|7,60|||4,56|||',
    '|C170|2|PF-2|PARAFUSO 90A|10,00|PC|40,00||0|100|2102||60,00|12,00|7,20|0,00|0,00|0,00|0|00||60,00|5,00|3,00|50|60,00|1,65|||0,99|50|60,00|7,60|||4,56|||',
    '|C170|3|PF-1|PARAFUSO 90A|10,00|PC|60,00||0|102|2556||0,00|0,00|0,00|0,00|0,00|0,00|0|3||0,00|0,00|0,00|03|0,00|0,00|0|10.00000|0,00|03|0,00|0,00|0|10.00000|0,00|||',
    '|C190|100|2102|12,00|104,00|120,00|14,40|0,00|0,00|0,00|6,00||',
    '|C190|102|2556|0,00|20,00|0,00|0,00|0,00|0,00|0,00|0,00||',
    '|C195|01|texto livre|',
    '|C197|PR10000001|do documento|PF-1|60,00|12,00|7,20|0,00|',
    '|C100|1|0|15|55|00|1|10|CH10|03112026|04112026|110,00|2|0,00||100,00|0|5,00||0,00|100,00|19,50|0,00|0,00|5,00|1,65|7,60|||',
    '|C101|2,00|7,50|0,00|',
    '|C190|000|6108|12,00|124,00|120,00|14,40|0,00|0,00|0,00|6,00||',
    '|C100|1|0||55|02|1|11|CH11|||||||||||||||||||||',
    '|C100|1|0||65|00|1|12|CH12|03112026|04112026|110,00|2|0,00||100,00|0|5,00||0,00|100,00|19,50||||||||',
    '|C190|000|5102|12,00|62,00|60,00|7,20|0,00|0,00|0,00|3,00||',
    '|C100|1|0|15|55|00|1|13|CH13|03112026|04112026|110,00|2|0,00||100,00|0|5,00||0,00|100,00|19,50|0,00|0,00|5,00|1,65|7,60|||',
    '|C110|1.1||',
    '|C113|0|1|15|55|2||900|05102026|CH900|',
    '|C190|000|5202|0,00|62,00|0,00|0,00|0,00|0,00|0,00|0,00||',
    '|C500|0|1|16|66|00|1||02|55|20112026|21112026|212,00|1,00|200,00|10,00|0,00|3,00|200,00|36,00|0,00|0,00||0,00|0,00|3|11|CH55|1||||3.1||||||0,00|0,00|',
    '|C590|000|1252|18,00|203,00|180,00|36,00|0,00|0,00|20,00|02|',
    '|C990|22|',
);
$blocoC = array_values(preg_grep('/^\|C/', $obtido) ?: array());
foreach ($esperado as $i => $linha) {
    exigir(($blocoC[$i] ?? null) === $linha, 'bloco C, linha ' . ($i + 1) . ":\n[" . ($blocoC[$i] ?? '') . "]\n[" . $linha . ']');
}
exigir(count($blocoC) === count($esperado), 'só essas linhas no bloco C: ' . count($blocoC));
$cadastros = array_values(preg_grep('/^\|0(190|200|450|460|990)/', $obtido) ?: array());
exigir($cadastros === array(
    '|0190|PC|PECA|',
    '|0200|PF-1|PARAFUSO 90A|7891234567895||PC|00|73181500||73||19,50|1001500|',
    '|0450|1.1|Documento(s) referenciado(s):|',
    '|0460|01|Ajuste de ICMS|',
    '|0460|02|Energia|',
    '|0990|11|',
), 'os cadastros citados, uma vez cada: ' . json_encode($cadastros, JSON_UNESCAPED_UNICODE));
exigir(str_contains($falso->ultima('AS notas'), "T013_Data_Entrada >= '2026-11-01 00:00:00'") && str_contains($falso->ultima('AS notas'), 'DATE(T013_Data_Entrada_Estoque)'), 'a data que escolhe e a data lançada são opções distintas: ' . $falso->ultima('AS notas'));
exigir($falso->passos === array(), 'gerar com notas não grava nada');

// Bloco D. Os conhecimentos de transporte e as contas de comunicação.
$cte = array(
    'transportadora' => '40', 'cnpj' => '11.111.111/0001-11', 'cnpj_empresa' => '12.345.678/0001-90', 'modelo' => '57', 'situacao' => '', 'serie' => '1', 'subserie' => '', 'tipo_cte' => '0', 'tipo_frete' => '1', 'numero' => '500', 'chave' => 'CT500', 'original' => null,
    'emissao' => '2026-11-05', 'lancamento' => '2026-11-06', 'valor' => '150.00', 'base_icms' => '150.00', 'aliquota' => '12.00', 'icms' => '18.00', 'conta' => '', 'conta_cfop' => '3.1', 'tipo_nota' => 'RECEBIDA', 'cfop' => '2.353', 'cst' => '00', 'credita_icms' => 'S',
    'cidade_origem' => '3550308', 'cidade_destino' => '3304557', 'cidade_parceiro' => '3550308', 'cidade_empresa' => '4106902', 'tomador' => null, 'remetente' => null, 'destinatario' => null, 'cnpj_emitente' => null, 'cnpj_tomador' => null,
);
$conta = array(
    'id' => '91', 'tipo' => '7', 'participante' => '30', 'serie' => '5', 'numero' => '77', 'chave' => '', 'finalidade' => '1', 'emissao' => '2026-11-20 00:00:00', 'entrada' => '2026-11-21', 'total' => '110', 'desconto' => '1', 'produtos' => '100', 'despesas' => '2',
    'base_icms' => '80', 'icms' => '14.4', 'pis' => '1', 'cofins' => '4.6', 'conta' => '3.2', 'assinante' => '1', 'cidade' => '3550308', 'credita_icms' => 'S', 'credita_pis' => 'N', 'credita_cofins' => 'S',
);
$nfcom = array('id' => '92', 'tipo' => '12', 'numero' => '78', 'chave' => 'CH92', 'finalidade' => '3') + $conta;
$total = array('nota' => '91', 'cst' => '020', 'cfop' => '1.303', 'aliquota' => '18', 'operacao' => '103', 'operacao_liquida' => '101', 'base_icms' => '80', 'icms' => '14.4', 'base_st' => '0', 'st' => '0', 'base_sem_reducao' => '100');
$ctes = array(
    $cte,
    // Sem crédito, com a conta do próprio conhecimento, no lugar da conta da CFOP.
    array('situacao' => '08', 'subserie' => 'A', 'numero' => '501', 'chave' => 'CT501', 'original' => 'CTORIG', 'conta' => '4.2', 'tipo_nota' => 'EMITIDA', 'credita_icms' => 'N') + $cte,
    // Emitido pela empresa: o participante é o tomador, e o imposto sai mesmo sem crédito.
    array('cnpj' => '12345678000190', 'subserie' => 'B', 'numero' => '502', 'chave' => 'CT502', 'tomador' => '15', 'remetente' => '15', 'destinatario' => '16', 'credita_icms' => 'N') + $cte,
);
$comFretes = static fn (array $ctes, array $contas, array $energia = array()): BancoFalso => (new BancoFalso())
    ->quando('AS tem_movimento', array(array('tem_movimento' => '1')))
    ->quando('AS contabil', array())
    ->quando('AS retencao', array())
    ->quando('AS notas', array($notas[4]))
    ->quando('AS citadas', array(array('nota' => '83', 'operacao' => 'E', 'recebida' => '1', 'participante' => '15', 'modelo' => '55', 'serie' => '2', 'numero' => '900', 'emissao' => '2026-10-05 08:00:00', 'chave' => 'CH900')))
    ->quando('AS classe', $energia)
    ->quando('AS tipo_cte', $ctes)
    ->quando('AS assinante', $contas)
    ->quando('AS base_sem_reducao', array($total, array('nota' => '92', 'cst' => '000') + $total))
    ->quando('FROM T297', static fn (string $sql): array => str_contains($sql, 'T297_T013_Id IN') ? array(array('id' => '3', 'nota' => '91', 'codigo' => '03', 'descricao' => 'Telefonia', 'complemento' => '')) : array())
    ->quando('FROM C004', array($empresa))
    ->quando('FROM C007 LEFT', array($contador))
    ->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ')));
$blocoD = static function (BancoFalso $banco) use ($gerar, $envio, $linhas): array {
    [, $r] = $gerar($banco, array('confirmado' => 'S') + $envio);
    return array_values(preg_grep('/^\|(D|0460)/', $linhas($r)) ?: array());
};
$esperado = array(
    '|0460|03|Telefonia|',
    '|D001|0|',
    // O 1.1 é do C110 da nota de devolução: o Hardness não limpa a variável.
    '|D100|0|1|40|57|00|1||500|CT500|05112026|06112026|0||150,00||1|150,00|150,00|18,00||1.1|3.1|3550308|4106902|',
    '|D190|000|2353|12,00|150,00|150,00|18,00|0||',
    '|D100|0|1|40|57|08|1|A|501|CT501|05112026|06112026|0|CTORIG|150,00||1|150,00|0,00|0,00||1.1|4.2|4106902|3550308|',
    '|D190|000|2353|0,00|150,00|0,00|0,00|0||',
    '|D100|1|0|15|57|00|1|B|502|CT502|05112026|06112026|0||150,00||1|150,00|150,00|18,00||1.1|3.1|3550308|3304557|',
    '|D190|000|2353|12,00|150,00|150,00|18,00|0||',
    '|D500|0|1|30|21|00||B|77|20112026|21112026|110,00|1,00|100,00|20,00|0,00|2,00|80,00|14,40||0,00|4,60|3.2|1|',
    '|D590|020|1.303|18,00|101,00|80,00|14,40|0,00|0,00|20,00|03|',
    '|D700|0|1|30|62|00|5|78|20112026|21112026|110,00|1,00|100,00|20,00|0,00|2,00|80,00|14,40||0,00|4,60|CH92|4|0|||||||3550308||',
    '|D730|000|1.303|18,00|101,00|80,00|14,40|0,00||',
    '|D990|12|',
);
$obtido = $blocoD($comFretes($ctes, array($conta, $nfcom)));
foreach ($esperado as $i => $linha) {
    exigir(($obtido[$i] ?? null) === $linha, 'bloco D, linha ' . ($i + 1) . ":\n[" . ($obtido[$i] ?? '') . "]\n[" . $linha . ']');
}
exigir(count($obtido) === count($esperado), 'só essas linhas no bloco D: ' . count($obtido));
$obtido = $blocoD($comFretes(array($cte), array(), array($energia)));
exigir(str_contains($obtido[1] ?? '', '|18,00|||3.1|'), 'a conta de energia (C500) limpa o 1.1 do C110: ' . json_encode($obtido));
exigir($blocoD($comFretes(array(), array($nfcom))) === array('|D001|1|', '|D990|2|'), 'só com NFCom o bloco sai sem movimento, como no Hardness');

// Bloco E. A apuração, com os ajustes detalhados.
$ajuste = array(
    'codigo' => 'PR000001', 'descricao' => 'Débito  do ajuste', 'complemento' => '', 'valor' => '10', 'uf' => 'PR', 'participante' => '15', 'modelo' => '55', 'serie' => '1', 'numero' => '10', 'emissao' => '2026-11-03 00:00:00', 'chave' => 'CH10', 'produto' => '5', 'codigo_produto' => 'PF-1',
);
$apuracao = static fn (string $debito = '1000'): BancoFalso => (new BancoFalso())
    ->quando('AS debitos_icms', array(array('debitos_icms' => $debito)))
    ->quando('AS creditos_icms', array(array('creditos_icms' => '300')))
    ->quando('AS codigo_produto', array(
        array('codigo' => 'PR040002', 'complemento' => 'dedução', 'valor' => '5') + $ajuste,
        $ajuste,
        array('codigo' => 'PR10000001') + $ajuste,
        array('codigo' => 'PR000001', 'valor' => '0') + $ajuste,
        array('codigo' => 'PR100003', 'valor' => '7') + $ajuste,
        array('codigo' => 'PR100003', 'valor' => '9', 'uf' => 'EX') + $ajuste,
        array('codigo' => 'PR220004', 'valor' => '3') + $ajuste,
        array('codigo' => 'PR350005', 'valor' => '4') + $ajuste,
    ))
    ->quando('AS retencao', array(array('uf' => 'PR', 'estado' => '21', 'retencao' => '100', 'devolucao' => '20')))
    ->quando('AS entrada_st', array(array('uf' => 'PR', 'entrada_st' => '10')))
    ->quando('AS obrigacao', array(array('uf' => 'PR', 'no_estado' => 'D', 'obrigacao' => '100'), array('uf' => 'PR', 'no_estado' => 'F', 'obrigacao' => '25')))
    ->quando('AS icms_destino', array(array('uf' => 'PR', 'icms_destino' => '50', 'fcp_destino' => '8', 'icms_devolvido' => '60', 'fcp_devolvido' => '1')))
    ->quando('AS contabil', array(array('cfop' => '5102', 'cst' => '50', 'contabil' => '200', 'base' => '200', 'ipi' => '10')))
    ->quando('AS debitos_ipi', array(array('debitos_ipi' => '10')))
    ->quando('AS creditos_ipi', array(array('creditos_ipi' => '4')))
    ->quando('AS ie_st', array(array('id' => '21', 'uf' => 'PR', 'ie_st' => '999.111-0')))
    ->quando('AS citados', array())
    ->quando('FROM D024', array($participante))
    ->quando('FROM D001', array(array('id' => '5', 'codigo' => 'PF-1', 'descricao' => 'PARAFUSO', 'barras' => '', 'unidade_id' => '2', 'unidade' => 'PC', 'tipo' => '00', 'ncm' => '73181500', 'icms' => '19.5', 'cest' => '')))
    ->quando('FROM D037', array(array('id' => '2', 'unidade' => 'PC', 'descricao' => 'PEÇA')))
    ->quando('FROM C004', array($empresa))
    ->quando('FROM C007 LEFT', array($contador))
    ->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ')));
[, $r] = $gerar($apuracao(), array('gerarBlocoEDetalhado' => 'S', 'confirmado' => 'S') + $envio);
$obtido = array_values(preg_grep('/^\|(E|0015|0150|0200)/', $linhas($r)) ?: array());
$filho = '|15|55|1||10|03112026|PF-1|';
$esperado = array(
    '|0015|PR|9991110|',
    '|0150|15|CLIENTE NA 1|',
    '|0200|PF-1|',
    '|E001|0|',
    '|E100|01112026|30112026|',
    '|E110|1000,00|0,00|10,00|0,00|300,00|0,00|0,00|0,00|0,00|710,00|5,00|705,00|0,00|0,00|',
    '|E111|PR000001|Débito do ajuste|10,00|',
    '|E113' . $filho . '10,00|CH10|',
    '|E111|PR040002|dedução|5,00|',
    '|E113' . $filho . '5,00|CH10|',
    '|E116|000|705,00|01112026|100099|||||112026|',
    '|E200|PR|01112026|30112026|',
    '|E210|1|0,00|20,00|0,00|10,00|0,00|100,00|7,00|0,00|77,00|0,00|77,00|0,00|0,00|',
    '|E220|PR100003|Débito do ajuste|7,00|',
    '|E240' . $filho . '7,00|CH10|',
    '|E250|002|70,00|01112026|100099|||||112026|',
    '|E250|999|0,00|01112026|100099|||||112026|',
    '|E300|PR|01112026|30112026|',
    '|E310|1|0,00|50,00|0,00|60,00|3,00|0,00|0,00|0,00|13,00|0,00|0,00|8,00|0,00|1,00|0,00|7,00|0,00|7,00|0,00|4,00|',
    '|E311|PR220004|Débito do ajuste|3,00|',
    '|E313|15|55|1||10|CH10|03112026|PF-1|3,00|',
    '|E311|PR350005|Débito do ajuste|4,00|',
    '|E313|15|55|1||10|CH10|03112026|PF-1|4,00|',
    '|E316|000|11,00|01112026|100099|||||112026|',
    '|E500|0|01112026|30112026|',
    '|E510|5102|50|200,00|200,00|10,00|',
    '|E520|0|10,00|4,00|0|0|0,00|6,00|',
    '|E990|25|',
);
foreach ($esperado as $i => $linha) {
    // Dos cadastros importa só que foram citados.
    exigir(str_starts_with($obtido[$i] ?? '', $linha) && ($i < 3 || $obtido[$i] === $linha), 'bloco E, linha ' . ($i + 1) . ":\n[" . ($obtido[$i] ?? '') . "]\n[" . $linha . ']');
}
exigir(count($obtido) === count($esperado), 'só essas linhas no bloco E: ' . count($obtido));
[, $r] = $gerar($apuracao('100'), array('confirmado' => 'S') + $envio, h: array('C031' => array('CodigoReceitaSPED' => ' 1015 ') + $opcoes['C031']));
$obtido = array_values(preg_grep('/^\|(E11|0150)/', $linhas($r)) ?: array());
exigir($obtido === array('|E110|100,00|0,00|0,00|0,00|300,00|0,00|0,00|0,00|0,00|0,00|0,00|0,00|200,00|0,00|', '|E116|000|0,00|01112026|1015|||||112026|'), 'sem detalhar não há ajuste; o crédito maior passa adiante; a receita vem de Opções: ' . json_encode($obtido));
// A apuração que não fecha com os documentos vira pendência: aqui não há documento nenhum.
[, $r] = $gerar($apuracao(), $envio);
$pergunta = (string) ($r['confirmar'] ?? '');
exigir(str_contains($pergunta, 'O débito de ICMS da apuração (1000,00) difere da soma dos documentos (0,00)') && str_contains($pergunta, 'O crédito de IPI da apuração (4,00)'), 'avisa a apuração que não fecha: ' . $pergunta);
[, $r] = $gerar($apuracao('0'), $envio);
exigir(!str_contains((string) ($r['confirmar'] ?? ''), 'O débito de ICMS'), 'o total que fecha não vira pendência');

// Blocos H e K: o estoque próprio e o de terceiros, na data de cada bloco.
$proprio = array('produto' => '901', 'codigo' => ' PF-1 ', 'unidade' => 'PC', 'conta' => '1.1.04', 'preco' => '3', 'custo' => '1.23456', 'saldo_proprio' => '10.500');
$terceiro = array('produto' => '902', 'codigo' => 'PF-2', 'unidade' => 'CX', 'conta' => null, 'custo' => '2.00000', 'indicador' => '2', 'participante' => '16', 'saldo_terceiros' => '4.250');
$estoque = static fn (array $terceiros): BancoFalso => (new BancoFalso())->quando('AS saldo_proprio', array($proprio, array('codigo' => 'PF-3', 'produto' => '903', 'saldo_proprio' => '1.000', 'custo' => '0.00500') + $proprio))->quando('AS saldo_terceiros', $terceiros)
    ->quando('AS intermediador', array())->quando('FROM C004', array($empresa))->quando('FROM C007 LEFT', array($contador))->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ')))
    ->quando('AS citados', array($participante))->quando('FROM D024', array($fisica));
$pedido = array('gerarBlocoH' => 'S', 'dataInventario' => '28/11/2026', 'confirmado' => 'S') + $envio;
$decimais = array('C031' => array('CasasDecimaisBlocoK' => '2', 'SeparaProdutoPorEmpresa' => 'S') + $opcoes['C031']);
$falso = $estoque(array($terceiro, array('indicador' => '1') + $terceiro));
[, $r] = $gerar($falso, $pedido, h: $decimais);
$obtido = array_values(preg_grep('/^\|(0150|H|K)/', $linhas($r)) ?: array());
exigir(str_starts_with($obtido[0] ?? '', '|0150|15|') && str_starts_with($obtido[1] ?? '', '|0150|16|'), 'quem tem saldo de terceiros entra no cadastro: ' . json_encode($obtido));
exigir(array_slice($obtido, 2) === array(
    '|H001|0|',
    '|H005|28112026|29,97|01|',
    '|H010|PF-1|PC|10,500|1,234560|12,96|0|||1.1.04|12,96|',
    '|H010|PF-3|PC|1,000|0,005000|0,01|0|||1.1.04|0,01|',
    '|H010|PF-2|CX|4,250|2,000000|8,50|2|16|||8,50|',
    '|H010|PF-2|CX|4,250|2,000000|8,50|1|16|||8,50|',
    '|H990|7|',
    // O K200 leva a data final do período, mesmo com outra data de inventário.
    '|K001|0|', '|K010|0|', '|K100|01112026|30112026|',
    '|K200|30112026|PF-1|10,50|0||',
    '|K200|30112026|PF-3|1,00|0||',
    '|K200|30112026|PF-2|4,25|2|16|',
    '|K200|30112026|PF-2|4,25|1|16|',
    '|K990|8|',
), 'o inventário e o K200: ' . json_encode($obtido));
exigir(str_contains($falso->ultima('AS saldo_proprio'), "<= '2026-11-28'") && !str_contains($falso->ultima('AS saldo_proprio'), 'D001_C004_Id'), 'na data do inventário, com os produtos de todas as empresas');

// O custo manual vale para o estoque próprio; o bloco H tem data própria; só os produtos da empresa; sem K200.
$falso = $estoque(array($terceiro));
[, $r] = $gerar($falso, array('tipoCusto' => '3', 'dataBlocoH' => '31/10/2026', 'gerarK200' => 'N', 'apenasProdutoEmpresa' => 'S') + $pedido, h: $decimais);
$obtido = array_values(preg_grep('/^\|(H0|K)/', $linhas($r)) ?: array());
exigir(array_slice($obtido, 1, 2) === array('|H005|31102026|43,00|01|', '|H010|PF-1|PC|10,500|3,000000|31,50|0|||1.1.04|31,50|') && array_slice($obtido, 4) === array('|H010|PF-2|CX|4,250|2,000000|8,50|2|16|||8,50|', '|K001|0|', '|K010|0|', '|K100|01112026|30112026|', '|K990|4|'), 'custo manual, na data do bloco H, e sem K200: ' . json_encode($obtido));
exigir(str_contains($falso->ultima('AS saldo_proprio'), "<= '2026-10-31'") && str_contains($falso->ultima('AS saldo_proprio'), 'D001_C004_Id') && str_contains($falso->ultima('AS saldo_terceiros'), 'D001_C004_Id'), 'a data do bloco H e a empresa');

// As pendências do inventário.
[, $r] = $gerar($estoque(array(array('participante' => null, 'custo' => '0.00400') + $terceiro)), array('confirmado' => '') + $pedido);
$pergunta = (string) ($r['confirmar'] ?? '');
exigir(str_contains($pergunta, 'O bloco H sai pelo custo médio') && str_contains($pergunta, 'O total do inventário (12,98) difere da soma dos itens (12,99)') && str_contains($pergunta, 'O produto PF-2 tem saldo de terceiros sem o participante'), 'avisa do inventário: ' . $pergunta);

// Bloco G: o crédito do ativo imobilizado, e os cadastros dele no bloco 0.
$ativo = array(
    'id' => '7', 'valor' => '100.00000', 'parcelas' => '48', 'parcela_atual' => '1', 'inicio' => '2026-11-10', 'fim' => '0000-00-00', 'bem' => 'BEM-1 ', 'utilizacao' => 'Usinagem', 'quantidade' => '1.000', 'produto' => '901', 'codigo' => 'PF-9',
    'descricao' => 'TORNO | É', 'unidade' => 'PC', 'participante' => '16', 'serie' => '1', 'numero' => '77', 'chave' => 'CH77', 'emissao' => '2025-10-05 08:00:00', 'conta_id' => '5', 'conta' => '1.2.03',
    'conta_nome' => 'MAQUINAS', 'conta_data' => '2020-01-02', 'centro_id' => '2', 'centro' => 'FABRICA', 'mes_anterior' => '2026-11', 'hoje' => '2026-12-22',
);
$ultima = array('id' => '8', 'valor' => '48', 'parcelas' => '12', 'parcela_atual' => '12', 'inicio' => '2025-12-01', 'bem' => '', 'codigo' => 'PF-10 ') + $ativo;
$meio = array('id' => '9', 'valor' => '36', 'parcelas' => '12', 'parcela_atual' => '5', 'bem' => 'BEM-3') + $ativo;
$ciap = static fn (array $ativos, array $saidas = array('saidas_tributadas' => '750', 'saidas' => '1000')): BancoFalso => (new BancoFalso())->quando('AS parcela_atual', $ativos)->quando('AS saidas_tributadas', array($saidas))
    ->quando('FROM D001', array(array('id' => '901', 'codigo' => 'PF-9', 'descricao' => 'TORNO', 'barras' => '', 'unidade_id' => '', 'unidade' => 'PC', 'tipo' => '08', 'ncm' => '84581199', 'icms' => '19.5', 'cest' => '')))
    ->quando('AS intermediador', array())->quando('FROM C004', array($empresa))->quando('FROM C007 LEFT', array($contador))->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ')))
    ->quando('AS citados', array($participante))->quando('FROM D024', array($fisica));
$pedido = array('gerarBlocoG' => 'S', 'confirmado' => 'S') + $envio;
$falso = $ciap(array($ativo, $ultima, $meio));
[, $r] = $gerar($falso, $pedido);
$obtido = array_values(preg_grep('/^\|(0150|03|05|06|G)/', $linhas($r)) ?: array());
exigir(str_starts_with($obtido[1] ?? '', '|0150|16|') && array_slice($obtido, 2) === array(
    '|0300|BEM-1|1|TORNO  É||1.2.03|48|', '|0305|2|Usinagem||',
    '|0300|PF-10|1|TORNO  É||1.2.03|12|', '|0305|2|Usinagem||',
    '|0300|BEM-3|1|TORNO  É||1.2.03|12|', '|0305|2|Usinagem||',
    '|0500|02012020|01|A|1|1.2.03|MAQUINAS|',
    '|0600|10102012|2|FABRICA|',
    '|G001|0|',
    '|G110|01112026|30112026|148,00|9,08|750,00|1000,00|0,75000000|6,81|0,00|',
    '|G125|BEM-1|01112026|SI|100,00|0,00|0,00|0,00|1|2,08|',
    '|G130|1|16|55|1|77|CH77|05102025||',
    '|G140|1|PF-9|1,00000|PC|100,00|0,00|0,00|0,00|',
    // A última parcela sai com o saldo e, em seguida, com a baixa.
    '|G125|PF-10|01112026|SI|48,00|0,00|0,00|0,00|12|4,00|',
    '|G130|1|16|55|1|77|CH77|05102025||',
    '|G140|1|PF-10 |1,00000|PC|48,00|0,00|0,00|0,00|',
    '|G125|PF-10|01112026|BA|||||||',
    '|G130|1|16|55|1|77|CH77|05102025||',
    '|G140|1|PF-10 |1,00000|PC|48,00|0,00|0,00|0,00|',
    '|G125|BEM-3|01112026|IM|36,00|0,00|0,00|0,00|5|3,00|',
    '|G130|1|16|55|1|77|CH77|05102025||',
    '|G140|1|PF-9|1,00000|PC|36,00|0,00|0,00|0,00|',
    '|G990|15|',
), 'o bloco G e os cadastros do ativo: ' . json_encode($obtido, JSON_UNESCAPED_UNICODE));
exigir($falso->passos === array(), 'gerar o bloco G não dá baixa: ' . json_encode($falso->passos));
exigir(str_contains($falso->ultima('AS parcela_atual'), "T013_C004_Id = '3'") && str_contains($falso->ultima('AS parcela_atual'), "T007_C004_Id = '3'"), 'os ativos da empresa');

// Sem venda no período não há índice; sem ativo, ou sem pedir, não há movimento.
[, $r] = $gerar($ciap(array($meio), array('saidas_tributadas' => null, 'saidas' => null)), $pedido);
exigir(in_array('|G110|01112026|30112026|0,00|3,00|0,00|0,00|0,00000000|0,00|0,00|', $linhas($r), true), 'sem saída o índice é zero');
foreach (array(array($ciap(array()), $pedido), array($ciap(array($ativo)), array('gerarBlocoG' => 'N') + $pedido)) as [$b, $post]) {
    [, $r] = $gerar($b, $post);
    exigir(array_values(preg_grep('/^\|(03|05|06|G)/', $linhas($r)) ?: array()) === array('|G001|1|', '|G990|2|'), 'sem movimento no bloco G');
}

// O que o validador recusaria vira pendência.
$semCadastro = array('conta_id' => null, 'conta' => null, 'centro_id' => null, 'centro' => null, 'mes_anterior' => '2027-01', 'valor' => '100', 'parcelas' => '48', 'parcela_atual' => '3');
[, $r] = $gerar($ciap(array($semCadastro + $ativo, $semCadastro + array('bem' => 'BEM-2') + $ativo)), array('confirmado' => '') + $pedido);
$pergunta = (string) ($r['confirmar'] ?? '');
exigir(str_contains($pergunta, 'BEM-1 não tem conta contábil') && str_contains($pergunta, 'BEM-2 não tem centro de custo') && str_contains($pergunta, 'conta as parcelas até hoje') && str_contains($pergunta, 'A soma das parcelas do CIAP (4,17) difere da soma dos bens (4,16)'), 'avisa do CIAP: ' . $pergunta);
[, $r] = $gerar($ciap(array($meio)), array('confirmado' => '') + $pedido);
exigir(!str_contains((string) ($r['confirmar'] ?? ''), 'CIAP') && ($r['ok'] ?? null) === true, 'sem o que avisar, entrega direto: ' . json_encode($r));

// A baixa é um comando à parte: mostra os ativos, pede confirmação e registra a auditoria.
$baixar = static fn (BancoFalso $b, array $post = array(), array $permissoes = array(174)): array => pedirJson('fis', 'spedfiscal', 'comando/baixar', post: $post, envio: true, permissoes: $permissoes, banco: $b, hardness: $opcoes);
[$status] = $baixar($ciap(array($ultima)), array(), array(160));
exigir($status === 403, 'sem a C029 174 não dá baixa');
$falso = $ciap(array($ultima, array('id' => '10', 'bem' => 'BEM-4', 'parcela_atual' => '20') + $ultima));
[, $r] = $baixar($falso);
$pergunta = (string) ($r['confirmar'] ?? '');
exigir(($r['ok'] ?? null) === false && str_contains($pergunta, 'PF-10 (12 parcelas desde 12/2025)') && str_contains($pergunta, 'BEM-4') && str_contains($pergunta, 'antes') && $falso->passos === array(), 'mostra os ativos e não grava: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
[, $r] = $baixar($falso, array('confirmado' => 'S'));
exigir(($r['ok'] ?? null) === true && str_contains($falso->passos[0] ?? '', "T316_Flag_Ativo_Baixado = 'S'") && str_contains($falso->passos[0], "T316_Data_Fim_Apropriacao_Credito = '2026-12-22'") && str_contains($falso->passos[0], "IN ('8', '10')") && $falso->passos[1] === 'COMMIT', 'dá baixa na mesma transação: ' . json_encode($falso->passos));
exigir(count(preg_grep('/INTO T162/', $falso->passos) ?: array()) === 2 && str_contains($falso->ultima('AS parcela_atual'), 'FOR UPDATE'), 'audita cada ativo: ' . json_encode($falso->passos));
$falso = $ciap(array($ultima));
$falso->recusar = array('UPDATE T316');
[, $r] = $baixar($falso, array('confirmado' => 'S'));
exigir(($r['ok'] ?? null) === false && isset($r['geral']) && $falso->passos === array('ROLLBACK'), 'a falha desfaz: ' . json_encode($falso->passos));
[, $r] = $baixar($ciap(array()), array('confirmado' => 'S'));
exigir(($r['ok'] ?? null) === false && str_contains((string) ($r['geral'] ?? ''), 'Nenhum ativo'), 'sem ativo terminado: ' . json_encode($r));

// Uma leitura que falha não vira arquivo incompleto.
$falha = (new BancoFalso())->quando('FROM C004', array($empresa))->quando('FROM C007 LEFT', array($contador))->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ')))->quando('JOIN D024', static fn (): mixed => false);
try {
    [, $r] = $gerar($falha, array('confirmado' => 'S') + $envio);
    exigir(($r['ok'] ?? null) === false && isset($r['geral']) && !isset($r['arquivo']), 'leitura que falha é erro: ' . json_encode($r));
} finally {
    array_map('unlink', glob($entregas . '/*') ?: array());
    @rmdir($entregas);
}

echo "ok\n";
