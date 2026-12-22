<?php

// SPED Fiscal (fis/spedfiscal, o fis011ContentSpedFiscal do legado, C029 174): o comando Gerar monta o
// arquivo com Fx\Dominio\Fiscal\SpedFiscal\Arquivo, com os mesmos registros do bibliotecas/SPED/Fiscal.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$opcoes = array('C031' => array('CodigoLayoutSPED' => '013', 'PerfilSPEDFiscal' => 'A', 'CasasDecimaisSPED' => '2', 'dataNFRecebidaSPED' => '1', 'SeparaProdutoPorEmpresa' => 'N'));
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
    ->quando('SUM(', $pagamentos)
    ->quando('FROM C004', array($empresa))
    ->quando('FROM C007 LEFT', array($contador))
    ->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ')))
    ->quando('JOIN D024', $participantes);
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
exigir(str_contains($pergunta, 'C, D, E, G, H, K'), 'diz os blocos que ainda não saem: ' . $pergunta);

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
    '|C001|1|', '|C990|2|', '|D001|1|', '|D990|2|', '|E001|1|', '|E990|2|', '|G001|1|', '|G990|2|', '|H001|1|', '|H990|2|', '|K001|1|', '|K990|2|',
    '|1001|0|',
    '|1010|N|N|N|N|N|N|S|N|N|N|N|N|N|',
    '|1601|21|22|1234,50|0,00|0,00|',
    '|1990|4|',
    '|9001|0|',
    '|9900|0000|1|', '|9900|0001|1|', '|9900|0002|1|', '|9900|0005|1|', '|9900|0100|1|', '|9900|0150|2|', '|9900|0990|1|',
    '|9900|B001|1|', '|9900|B990|1|', '|9900|C001|1|', '|9900|C990|1|', '|9900|D001|1|', '|9900|D990|1|', '|9900|E001|1|', '|9900|E990|1|',
    '|9900|G001|1|', '|9900|G990|1|', '|9900|H001|1|', '|9900|H990|1|', '|9900|K001|1|', '|9900|K990|1|',
    '|9900|1001|1|', '|9900|1010|1|', '|9900|1601|1|', '|9900|1990|1|',
    '|9900|9001|1|', '|9900|9990|1|', '|9900|9999|1|', '|9900|9900|29|',
    '|9990|32|',
    '|9999|58|',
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
$outros = (new BancoFalso())->quando('SUM(', array())->quando('FROM C004', array(array('C004_Flag_Tipo_Atividade' => '1', 'C004_Numero_Suframa' => '123456789') + $empresa))->quando('FROM C007 LEFT', array($contador))->quando('FROM C007', array(array('id' => '443', 'nome' => 'JOSÉ')));
[, $r] = $gerar($outros, array('confirmado' => 'S', 'tipoEscrituracao' => '1', 'numeroRecibo' => 'ABC') + $envio, array(174), array('C031' => array('dataNFRecebidaSPED' => '3') + $opcoes['C031']));
$obtido = $linhas($r);
exigir($obtido[0] === '|0000|013|1|01112026|30112026|FIXACAO INDUSTRIAL|12345678000190||PR|10111111|4106902||123456789|A|1|' && $obtido[2] === '|0005|FIXAR|81350070|RUA SAO JOAO|75||CIC|4133334444||fiscal@exemplo.com.br|', 'retificadora de quem não é indústria: ' . json_encode(array_slice($obtido, 0, 3)));
exigir(in_array('|1010|N|N|N|N|N|N|N|N|N|N|N|N|N|', $obtido, true) && preg_grep('/^\|1601/', $obtido) === array(), 'sem venda por cartão');
exigir(str_contains($outros->ultima('JOIN D024'), "T013_Data_Entrada_Estoque >= '2026-11-01 00:00:00'"), 'a nota recebida entra pela data de Opções');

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
