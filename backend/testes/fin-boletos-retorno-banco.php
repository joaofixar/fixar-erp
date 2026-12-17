<?php

// Retorno bancário nativo (Fx\Prog\Fin\Boletos\Retorno) contra um MariaDB de verdade, com as
// rotinas T002_Gravar_Totalizacao e T002_Baixar_Titulo do Hardness: importa um retorno do Itaú,
// baixa o pago exato e o pago com juros pela baixa nova, deixa pendente o pago a menor e o
// título que não existe, ignora a entrada e recusa o mesmo arquivo duas vezes.
// Só roda com FX_BANCO_TESTE apontando para o socket de uma base de teste (descartável).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$socket = (string) getenv('FX_BANCO_TESTE');
if ($socket === '') {
    echo "pulado (sem FX_BANCO_TESTE)\n";
    exit(0);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Banco\Mysqli;
use Fx\Framework\Contexto;
use Fx\Prog\Fin\Boletos\Retorno;

const E = 990003;

mysqli_report(MYSQLI_REPORT_OFF);
$cru = new \mysqli('localhost', (string) (getenv('FX_BANCO_USUARIO') ?: 'root'), (string) getenv('FX_BANCO_SENHA'), (string) (getenv('FX_BANCO_NOME') ?: 'fixar'), 0, $socket);
$cru->set_charset('latin1');
$cru->query("SET SESSION sql_mode = ''");

function limpar(\mysqli $cru): void
{
    $cru->query('DELETE FROM T038 WHERE T038_C004_Id = ' . E);
    $cru->query('DELETE FROM T037 WHERE T037_C004_Id = ' . E);
    $cru->query('DELETE FROM T019 WHERE T019_C004_Id = ' . E);
    $cru->query('DELETE FROM T020 WHERE T020_C004_Id = ' . E);
    $cru->query('DELETE FROM T045 WHERE T045_C004_Id = ' . E);
    foreach (array('T002 WHERE T002_C004_Id', 'T117 WHERE T117_C004_Id', 'D007 WHERE D007_C004_Id', 'D062 WHERE D062_Id', 'D027 WHERE D027_Id', 'D024 WHERE D024_Id', 'C004 WHERE C004_Id') as $alvo) {
        $cru->query('DELETE FROM ' . $alvo . ' = ' . E);
    }
}

function linha(int $tam, array $campos): string
{
    $l = str_repeat(' ', $tam);
    foreach ($campos as $de => $valor) {
        $l = substr_replace($l, $valor, $de - 1, strlen($valor));
    }
    return substr($l, 0, $tam);
}

function um(\mysqli $cru, string $sql): array
{
    $r = $cru->query($sql);
    return $r ? ($r->fetch_assoc() ?? array()) : array();
}

limpar($cru);
$fixtures = array(
    'INSERT INTO C004 (C004_Id, C004_Nome_Empresa) VALUES (' . E . ", 'EMPRESA RETORNO')",
    'INSERT INTO D062 (D062_Id, D062_Numero_Banco, D062_Nome_Banco) VALUES (' . E . ", '341', 'ITAU')",
    'INSERT INTO D007 (D007_Id, D007_C004_Id, D007_D062_Id, D007_Nome_Banco, D007_Numero_Agencia, D007_Numero_Conta, D007_Digito_Verificador_Conta, D007_Flag_Ativo, D007_Baixar_Automatico_Valor_Excedido_Retorno) VALUES ('
        . E . ', ' . E . ', ' . E . ", 'ITAU TESTE', '1234', '056789', '3', 'S', 'N')",
    'INSERT INTO D027 (D027_Id, D027_Portador) VALUES (' . E . ", 'CARTEIRA TESTE')",
    'INSERT INTO D024 (D024_Id, D024_Nome_Empresa) VALUES (' . E . ", 'CLIENTE TESTE')",
);
foreach (array(1 => 100.00, 2 => 200.00, 3 => 300.00) as $n => $valor) {
    $t002 = E * 10 + $n;
    $t117 = E * 10 + $n;
    $fixtures[] = 'INSERT INTO T117 (T117_Id, T117_C004_Id, T117_D007_Id, T117_D024_Id, T117_Nosso_Numero, T117_Valor_Total, T117_T002_Id) VALUES ('
        . "$t117, " . E . ', ' . E . ', ' . E . ", '" . str_pad((string) (500 + $n), 8, '0', STR_PAD_LEFT) . "', $valor, $t002)";
    $fixtures[] = 'INSERT INTO T002 (T002_Id, T002_C004_Id, T002_D024_Id, T002_D027_Id, T002_T117_Id, T002_Numero_Duplicata, T002_Nome_Cliente, T002_Data_Emissao, T002_Data_Vencimento,'
        . ' T002_Valor_Duplicata, T002_Valor_Total, T002_Valor_Saldo, T002_Observacao_Reparcelamento) VALUES ('
        . "$t002, " . E . ', ' . E . ', ' . E . ", $t117, 'DUP-$n', 'CLIENTE TESTE', '2026-11-10', '2026-12-10', $valor, $valor, $valor, '')";
}
foreach ($fixtures as $sql) {
    if (!$cru->query($sql)) {
        fwrite(STDERR, $cru->error . "\n" . $sql . "\n");
        exit(1);
    }
}

$cru->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
$contexto = new Contexto(banco: new Mysqli($cru), empresa: E, usuario: 1, permissoes: array(35, 267));

/** Detalhe Itaú: nosso número, ocorrência, principal (creditado), tarifa, juros, id do boleto. */
function detalhe(string $nosso, string $ocorrencia, int $principal, int $tarifa, int $juros, string $boleto, int $seq): string
{
    return linha(400, array(
        1 => '102', 18 => '1234', 24 => '56789', 29 => '3', 38 => $boleto, 63 => $nosso, 83 => '109',
        109 => $ocorrencia, 111 => '141226', 117 => 'DOC', 147 => '101226', 153 => str_pad((string) ($principal + $tarifa - $juros), 13, '0', STR_PAD_LEFT),
        166 => '341', 176 => str_pad((string) $tarifa, 13, '0', STR_PAD_LEFT), 254 => str_pad((string) $principal, 13, '0', STR_PAD_LEFT),
        267 => str_pad((string) $juros, 13, '0', STR_PAD_LEFT), 296 => '151226', 395 => str_pad((string) $seq, 6, '0', STR_PAD_LEFT),
    ));
}
$arquivo = implode("\r\n", array(
    linha(400, array(1 => '02RETORNO01COBRANCA', 27 => '1234', 31 => '00', 33 => '56789', 38 => '3', 77 => '341BANCO ITAU SA', 95 => '151226', 109 => '00777', 395 => '000001')),
    detalhe('00000501', '06', 9650, 350, 0, '', 2),                          // 1: pago 100,00 = saldo
    detalhe('00000502', '06', 20150, 350, 500, (string) (E * 10 + 2), 3),     // 2: pago 205,00 = saldo + 5,00 de juros
    detalhe('00000503', '06', 14650, 350, 0, '', 4),                          // 3: pago 150,00 de 300,00
    detalhe('00009999', '06', 4650, 350, 0, '', 5),                           // não existe
    detalhe('00000503', '02', 0, 0, 0, '', 6),                                // entrada confirmada
    linha(400, array(1 => '9201341', 395 => '000007')),
)) . "\r\n";

$r = Retorno::importar($contexto, 'CN15126A.RET', $arquivo);
exigir(!empty($r['ok']), 'importa o retorno: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
exigir(($r['resumo'] ?? array()) === array('baixados' => 2, 'pendentes' => 2, 'outros' => 1), 'resumo: 2 baixados, 2 pendentes, 1 aviso');
exigir(($r['mensagem'] ?? '') === 'Retorno importado: 2 títulos baixados, 2 pendentes para conferir, 1 aviso sem pagamento.', 'mensagem do resumo');
$t037 = um($cru, 'SELECT * FROM T037 WHERE T037_C004_Id = ' . E);
exigir((int) $t037['T037_D007_Id'] === E && $t037['T037_Codigo_Banco'] === '341' && (int) $t037['T037_Numero_Titulos'] === 5, 'T037 na conta do arquivo');

$a = um($cru, 'SELECT * FROM T002 WHERE T002_Id = ' . (E * 10 + 1));
exigir($a['T002_Data_Recebimento'] === '2026-12-15' && (float) $a['T002_Valor_Saldo'] === 0.0 && (float) $a['T002_Valor_Recebido'] === 100.0, 'título 1 baixado pelo saldo, na data de crédito');
exigir((int) $a['T002_D007_Id'] === E, 'título 1 na conta do retorno');
$b = um($cru, 'SELECT * FROM T002 WHERE T002_Id = ' . (E * 10 + 2));
exigir($b['T002_Data_Recebimento'] === '2026-12-15' && (float) $b['T002_Valor_Juros'] === 5.0 && (float) $b['T002_Valor_Recebido'] === 205.0, 'título 2 baixado com 5,00 de juros');
$c = um($cru, 'SELECT * FROM T002 WHERE T002_Id = ' . (E * 10 + 3));
exigir(in_array($c['T002_Data_Recebimento'], array(null, '0000-00-00'), true) && (float) $c['T002_Valor_Saldo'] === 300.0, 'título 3 (pago a menor) continua aberto');
$t019 = um($cru, 'SELECT COUNT(*) AS n, SUM(T019_Valor_Lancamento) AS v FROM T019 WHERE T019_C004_Id = ' . E . ' AND T019_D007_Id = ' . E);
exigir((int) $t019['n'] === 2 && (float) $t019['v'] === 305.0, 'dois lançamentos no banco, 305,00');

$situacoes = array();
$q = $cru->query('SELECT T038_Nosso_Numero, T038_Codigo_Natureza_Recebimento, T038_Descricao_Situacao, T038_Flag_Autorizado, T038_T002_Id FROM T038 WHERE T038_C004_Id = ' . E . ' ORDER BY T038_Id');
foreach ($q->fetch_all(MYSQLI_ASSOC) as $l) {
    $situacoes[] = $l['T038_Descricao_Situacao'] . '/' . $l['T038_Flag_Autorizado'];
}
exigir($situacoes === array('Baixado/S', 'Baixado com juros/S', 'Pago a menor/N', 'Título não encontrado/N', 'Ocorrência 02 (sem pagamento)/S'), 'situação de cada linha: ' . implode(', ', $situacoes));

$r = Retorno::importar($contexto, 'CN15126A.RET', $arquivo);
exigir(empty($r['ok']) && str_contains((string) ($r['geral'] ?? ''), 'já foi importado'), 'o mesmo arquivo não entra duas vezes');

// Processar de novo: com a conta mandando baixar o excedente nada muda no pago a menor; nada se baixa duas vezes.
$resumo = Retorno::processar($contexto, (string) $t037['T037_Id']);
exigir($resumo === array('baixados' => 0, 'pendentes' => 2, 'outros' => 0), 'processar de novo só olha as pendentes');
exigir((int) um($cru, 'SELECT COUNT(*) AS n FROM T019 WHERE T019_C004_Id = ' . E)['n'] === 2, 'nenhum lançamento repetido');

// Conta desconhecida.
$outro = str_replace('1234  56789', '9999  56789', $arquivo);
$outro = substr_replace($arquivo, '9999', 26, 4);
$r = Retorno::importar($contexto, 'OUTRO.RET', $outro);
exigir(empty($r['ok']) && str_contains((string) ($r['geral'] ?? ''), 'agência 9999'), 'conta que não existe é recusada com a agência');

limpar($cru);
echo "ok\n";
