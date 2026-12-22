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
    'C004_Flag_Natureza_Pessoa_Juridica' => '00', 'C004_Flag_Tipo_Atividade' => '2', 'C004_Flag_Incidencia_Tributaria' => '1', 'C004_Flag_Metodo_Apropriacao_Credito' => '1', 'C004_Flag_Tipo_Contribuicao' => '1',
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
$produto = array('id' => '901', 'codigo' => 'SV-1', 'descricao' => 'USINAGEM É', 'unidade_id' => '4', 'unidade' => 'UN', 'unidade_descricao' => 'UNIDADE', 'tipo' => '09', 'ncm' => '84581199');
$conta = array('id' => '5', 'codigo' => '3.1.01', 'nome' => 'RECEITA', 'data' => '2020-01-02', 'natureza' => '04', 'indicador' => 'A', 'referencial' => '3.01', 'centro_id' => '2', 'centro' => 'FABRICA');
$recebida = array('id' => '70', 'numero' => '321', 'participante' => '15', 'emissao' => '2026-11-03 10:00:00', 'execucao' => '2026-11-05', 'total' => '1000', 'pis' => '16.5', 'cofins' => '76', 'desconto' => '0', 'base_pis' => '1000', 'base_cofins' => '1000', 'parcelas' => '2');
$emitida = array('id' => '80', 'numero' => '55', 'participante' => '16', 'execucao' => null, 'parcelas' => '1') + $recebida;
$item = array('nota' => '70', 'produto' => 'SV-1', 'descricao' => 'USINAGEM É', 'valor' => '1000', 'desconto' => '0', 'cst_pis' => '50', 'base_pis' => '1000', 'aliquota_pis' => '1.65', 'pis' => '16.5', 'cst_cofins' => '50', 'base_cofins' => '1000', 'aliquota_cofins' => '7.6', 'cofins' => '76', 'credito' => '03', 'conta_id' => '5', 'conta' => '3.1.01');
$banco = static fn (array $casos = array()): BancoFalso => (new BancoFalso())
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
    '|C001|1|', '|C990|2|', '|D001|1|', '|D990|2|', '|M001|1|', '|M990|2|', '|P001|1|', '|P990|2|', '|1001|1|', '|1990|2|', '|9001|0|',
);
exigir(array_slice($obtido, 0, count($esperado)) === $esperado, 'os blocos 0 e A: ' . json_encode(array_values(array_diff($obtido, $esperado)), JSON_UNESCAPED_UNICODE));
// O 9900 dos próprios 9900 conta só os registros anteriores, como no Hardness (contribuicoes.php:81).
exigir(array_slice($obtido, -5) === array('|9900|9990|1|', '|9900|9999|1|', '|9900|9900|27|', '|9990|33|', '|9999|65|') && count($obtido) === 65, 'o encerramento: ' . json_encode(array_slice($obtido, -6)) . count($obtido));
exigir(in_array('|9900|0150|2|', $obtido, true) && in_array('|9900|9001|1|', $obtido, true), 'conta cada registro');
exigir($falso->passos === array(), 'gerar não grava: ' . json_encode($falso->passos));
exigir(str_contains($falso->ultima('T154_T013_Id'), 'T013_Data_Entrada >= ') && str_contains($falso->ultima('T154_T013_Id'), 'DATE(T013_Data_Entrada_Estoque) AS execucao') && str_contains($falso->ultima('T154_T013_Id'), "'2026-11-30 23:59:59'"), 'as datas da nota recebida seguem a C031');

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
exigir(($r['ok'] ?? null) === false && str_contains($pergunta, 'os blocos C, D e M') && str_contains($pergunta, 'Falta CPF do contador') && str_contains($pergunta, 'Falta CRC do contador') && str_contains($pergunta, 'A conta 4.1 está inativa'), 'pergunta antes de entregar: ' . $pergunta);
[, $r] = $gerar($banco(array('movimento' => array(), 'recebidas' => array(array('id' => '70') + $recebida))), array('confirmado' => ''));
exigir(str_contains((string) ($r['confirmar'] ?? ''), 'nota de serviço'), 'serviço sem abertura de bloco 0: ' . json_encode($r));

// Uma leitura que falha não vira arquivo incompleto.
[, $r] = $gerar((new BancoFalso())->quando('AS movimento', static fn (): mixed => false)->quando('FROM C004 LEFT', array($empresa))->quando('FROM C004', array(array('id' => '3', 'nome' => 'FIXAR')))->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ'))));
exigir(($r['ok'] ?? null) === false && isset($r['geral']) && !isset($r['arquivo']), 'leitura que falha: ' . json_encode($r));

array_map('unlink', glob($entregas . '/*') ?: array());
@rmdir($entregas);
echo "ok\n";
