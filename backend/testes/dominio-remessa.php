<?php

// A remessa CNAB nativa (backend/dominio/Financeiro/Cobranca/Remessa) contra os layouts do legado
// (bibliotecas/layouts_remessa), rodados com um banco de mentira (testes/apoio/remessa-do-legado.php):
// o arquivo tem de sair igual, byte a byte, para os mesmos dados.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Financeiro\Cobranca\Remessa;

$layouts = dirname(__DIR__, 2) . '/src/hardness3/bibliotecas/layouts_remessa/';

/** Roda o layout do legado num processo à parte e devolve o arquivo. */
function remessaDoLegado(string $layout, array $dados): string
{
    $json = tempnam(sys_get_temp_dir(), 'rem');
    file_put_contents($json, json_encode($dados));
    $raiz = dirname(__DIR__, 2) . '/src/hardness3';
    $proc = proc_open(array(PHP_BINARY, '-d', 'error_reporting=0', __DIR__ . '/apoio/remessa-do-legado.php', $layout, $json), array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $canos, $raiz);
    $saida = (string) stream_get_contents($canos[1]);
    $erro = (string) stream_get_contents($canos[2]);
    $codigo = proc_close($proc);
    unlink($json);
    exigir($codigo === 0 && !str_starts_with($saida, 'Erro'), 'legado rodou (' . $layout . '): ' . $codigo . ' ' . $saida . $erro);
    return $saida;
}

function comparar(string $nome, string $esperado, string $obtido): void
{
    if ($esperado === $obtido) {
        return;
    }
    $a = explode("\r\n", $esperado);
    $b = explode("\r\n", $obtido);
    foreach ($a as $i => $linha) {
        $outra = $b[$i] ?? '(sem linha)';
        if ($linha !== $outra) {
            for ($p = 0; $p < max(strlen($linha), strlen($outra)) && ($linha[$p] ?? '') === ($outra[$p] ?? ''); $p++);
            falhar("$nome: linha " . ($i + 1) . ', posição ' . ($p + 1) . "\nlegado: " . substr($linha, max(0, $p - 10), 40) . "\nnovo:   " . substr($outra, max(0, $p - 10), 40));
        }
    }
    falhar("$nome: tamanho diferente (" . strlen($esperado) . ' x ' . strlen($obtido) . ')');
}

$empresa = array('C004_Cnpj' => '12.345.678/0001-90', 'C004_Nome_Empresa' => 'FIXAR INDUSTRIAL LTDA - ME', 'D007_C004_Id' => 1, 'D007_D062_Id' => 3);
$boletos = array(
    array(
        'T117_Id' => 145001, 'T002_Id' => 900001, 'T117_Nosso_Numero' => '00012345', 'T002_Numero_Duplicata' => '101244A',
        'T117_Data_Vencimento' => '2027-01-15', 'T117_Data_Emissao' => '2026-12-16', 'T117_Valor_Total' => '1234.56', 'T002_Valor_Total' => '1234.56',
        'T117_Percentual_Juros_Dia' => '2.00', 'T117_Percentual_Multa' => '2.00', 'T117_Aceite' => 'N', 'T117_Instrucoes' => 'NÃO RECEBER APÓS 30 DIAS',
        'D024_Flag_Pessoa_Fisica_Juridica' => 'J', 'D024_Cnpj' => '11.222.333/0001-81', 'D024_Cpf' => '', 'D024_Nome_Empresa' => 'MÁQUINAS & FERRAGENS SÃO JOSÉ LTDA',
        'D024_Endereco' => 'RUA DOS INCONFIDENTES', 'D024_Numero' => '1500', 'D024_Complemento' => 'GALPÃO 2', 'D024_Bairro' => 'JARDIM BOTÂNICO',
        'D024_Cep' => '80.210-170', 'D020_Nome_Cidade' => 'CURITIBA', 'D018_UF' => 'PR', 'D024_Flag_Protestar' => 'S',
    ),
    array(
        'T117_Id' => 145002, 'T002_Id' => 900002, 'T117_Nosso_Numero' => '00012346', 'T002_Numero_Duplicata' => '101245',
        'T117_Data_Vencimento' => '2027-02-01', 'T117_Data_Emissao' => '2026-12-16', 'T117_Valor_Total' => '50', 'T002_Valor_Total' => '50',
        'T117_Percentual_Juros_Dia' => '0', 'T117_Percentual_Multa' => '0', 'T117_Aceite' => 'S', 'T117_Instrucoes' => '',
        'D024_Flag_Pessoa_Fisica_Juridica' => 'F', 'D024_Cnpj' => '', 'D024_Cpf' => '123.456.789-09', 'D024_Nome_Empresa' => 'João da Silva Conceição',
        'D024_Endereco' => 'Av. Brasil', 'D024_Numero' => '12', 'D024_Complemento' => '', 'D024_Bairro' => 'Centro',
        'D024_Cep' => '01001000', 'D020_Nome_Cidade' => 'SÃO PAULO', 'D018_UF' => 'SP', 'D024_Flag_Protestar' => 'N',
    ),
);
$agora = time();
$hoje = (new DateTimeImmutable())->setTimestamp($agora);

// Itaú CNAB 400.
$contaItau = $empresa + array(
    'D007_Id' => 10, 'D007_Numero_Agencia' => '0057', 'D007_Numero_Conta' => '12345', 'D007_Digito_Verificador_Conta' => '6',
    'D007_Nome_Conta' => 'FIXAR INDUSTRIAL', 'D007_Tipo_Carteira_Banco_Brasil' => '109', 'D007_Instrucao_Protesto_1' => '09',
    'D007_Instrucao_Protesto_2' => '05', 'D007_Instrucao_Cobranca_2' => '', 'D007_Flag_Enviar_Multa_Remessa' => 'S', 'D007_Flag_Tipo_Multa' => 'P',
);
foreach (array('P', 'V') as $tipoMulta) {
    $conta = array('D007_Flag_Tipo_Multa' => $tipoMulta) + $contaItau;
    $dados = array('conta' => $conta, 'boletos' => $boletos, 'remessa' => 1641, 'agora' => $agora);
    $legado = remessaDoLegado($layouts . '341/remessa_341_com_registro.php', $dados);
    $novo = (new Remessa\Itau400())->gerar($conta, $boletos, 1641, $hoje);
    comparar('Itaú 400 multa ' . $tipoMulta, $legado, $novo);
}
exigir((new Remessa\Itau400())->problemaNaConta($contaItau) === null, 'conta Itaú ok');
exigir((new Remessa\Itau400())->problemaNaConta(array('D007_Numero_Conta' => '123456') + $contaItau) !== null, 'conta Itaú longa');

// Santander CNAB 400 (conta de 8 dígitos e conta longa, com e sem código de transmissão de 20).
$contaSan = $empresa + array(
    'D007_Id' => 11, 'D007_Numero_Agencia' => '4321', 'D007_Numero_Conta' => '13001234', 'D007_Digito_Verificador_Conta' => '5',
    'D007_Codigo_Cedente' => '1234567', 'D007_CNPJ' => '12.345.678/0001-90', 'D007_Instrucao_Protesto_1' => '06', 'D007_Instrucao_Protesto_2' => '05',
);
$santander = array(
    $contaSan,
    array('D007_Numero_Conta' => '130012345') + $contaSan,
    array('D007_Digito_Verificador_Conta' => '', 'D007_Instrucao_Protesto_1' => '00') + $contaSan,
);
$boletosSan = array_map(static fn (array $b): array => array('T117_Nosso_Numero' => '000000012345' . ($b['T117_Id'] % 10)) + $b, $boletos);
foreach ($santander as $i => $conta) {
    $legado = remessaDoLegado($layouts . '033/remessa_033_com_registro.php', array('conta' => $conta, 'boletos' => $boletosSan, 'remessa' => 1642, 'agora' => $agora));
    comparar('Santander 400 caso ' . $i, $legado, (new Remessa\Santander400())->gerar($conta, $boletosSan, 1642, $hoje));
}

// Banco do Brasil CNAB 400, convênio de 7, com e sem multa.
$contaBb = $empresa + array(
    'D007_Id' => 12, 'D007_Numero_Agencia' => '3456', 'D007_Digito_Verificador_Agencia' => 'X', 'D007_Numero_Conta' => '98765', 'D007_Digito_Verificador_Conta' => '0',
    'D007_Numero_Convenio' => '2345678', 'D007_Variacao_Carteira' => '019', 'D007_Tipo_Cobranca' => '', 'D007_Tipo_Carteira_Banco_Brasil' => '17',
    'D007_Instrucao_Protesto_1' => '06', 'D007_Instrucao_Protesto_2' => '05', 'D007_Percentual_Multa' => '2.00',
);
$boletosBb = array_map(static fn (array $b): array => array('T117_Nosso_Numero' => '234567800000' . $b['T117_Id'] % 100000) + $b, $boletos);
foreach (array($contaBb, array('D007_Percentual_Multa' => '0') + $contaBb) as $i => $conta) {
    $legado = remessaDoLegado($layouts . '001/remessa_001_com_registro.php', array('conta' => $conta, 'boletos' => $boletosBb, 'remessa' => 1643, 'agora' => $agora));
    comparar('BB 400 caso ' . $i, $legado, (new Remessa\BancoDoBrasil400())->gerar($conta, $boletosBb, 1643, $hoje));
}

// Banco do Brasil CNAB 240 (segmentos P, Q, R), multa em valor e em percentual.
$contaBb240 = array('D007_Instrucao_Protesto_1' => '1', 'D007_Codigo_Cedente' => '2345678', 'D007_CNPJ' => '12.345.678/0001-90', 'D007_Numero_Sequencial_Remessa' => '41', 'D007_Aceite' => 'N', 'D007_Flag_Tipo_Multa' => 'P') + $contaBb;
foreach (array($contaBb240, array('D007_Flag_Tipo_Multa' => 'V') + $contaBb240) as $i => $conta) {
    $legado = remessaDoLegado($layouts . '001/remessa_001_com_registro_CNAB240.php', array('conta' => $conta, 'boletos' => $boletosBb, 'remessa' => 1644, 'agora' => $agora));
    comparar('BB 240 caso ' . $i, $legado, (new Remessa\BancoDoBrasil240())->gerar($conta, $boletosBb, 1644, $hoje));
}

echo "ok\n";
