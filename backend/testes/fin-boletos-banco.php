<?php

// Boleto e remessa nativos (Fx\Dominio\Financeiro\Cobranca\GeracaoDoBoleto e GeracaoDaRemessa)
// contra um MariaDB de verdade: gera os boletos de títulos do Itaú e do BB 240 (nosso número da
// conta, barras, linha, T117A, marca de envio), gera as remessas (T035, títulos marcados, sequencial
// do BB) e fecha o ciclo com o retorno do Itaú baixando o título pelo boleto gerado.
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

use Fx\Dominio\Financeiro\Cobranca\CodigoDeBarras;
use Fx\Dominio\Financeiro\Cobranca\EmailDoBoleto;
use Fx\Dominio\Financeiro\Cobranca\PdfDoBoleto;
use Fx\Dominio\Financeiro\Cobranca\GeracaoDaRemessa;
use Fx\Dominio\Financeiro\Cobranca\GeracaoDoBoleto;
use Fx\Framework\Banco\Mysqli;
use Fx\Framework\Contexto;
use Fx\Prog\Fin\Boletos\Retorno;

const E = 990004;
const ITAU = 9900041;
const BB = 9900042;

mysqli_report(MYSQLI_REPORT_OFF);
$cru = new \mysqli('localhost', (string) (getenv('FX_BANCO_USUARIO') ?: 'root'), (string) getenv('FX_BANCO_SENHA'), (string) (getenv('FX_BANCO_NOME') ?: 'fixar'), 0, $socket);
$cru->set_charset('latin1');
$cru->query("SET SESSION sql_mode = ''");

function limpar(\mysqli $cru): void
{
    foreach (array('T038 WHERE T038_C004_Id', 'T037 WHERE T037_C004_Id', 'T019 WHERE T019_C004_Id', 'T020 WHERE T020_C004_Id', 'T045 WHERE T045_C004_Id',
        'T117A WHERE T117A_T117_Id IN (SELECT T117_Id FROM T117 WHERE T117_C004_Id', 'T002 WHERE T002_C004_Id', 'T117 WHERE T117_C004_Id',
        'T035 WHERE T035_C004_Id', 'D007 WHERE D007_C004_Id') as $alvo) {
        $cru->query('DELETE FROM ' . $alvo . ' = ' . E . (str_contains($alvo, 'IN (') ? ')' : ''));
    }
    foreach (array('D062 WHERE D062_Id IN (' . ITAU . ', ' . BB . ')', 'D027 WHERE D027_Id = ' . E, 'D024 WHERE D024_Id = ' . E, 'D020 WHERE D020_Id = ' . E, 'D018 WHERE D018_Id = ' . E, 'C004 WHERE C004_Id = ' . E) as $alvo) {
        $cru->query('DELETE FROM ' . $alvo);
    }
}

function um(\mysqli $cru, string $sql): array
{
    $r = $cru->query($sql);
    return $r ? ($r->fetch_assoc() ?? array()) : array();
}

limpar($cru);
$fixtures = array(
    'INSERT INTO C004 (C004_Id, C004_Nome_Empresa, C004_Cnpj) VALUES (' . E . ", 'FIXAR TESTE LTDA', '09.597.355/0001-84')",
    'INSERT INTO D018 (D018_Id, D018_UF, D018_Estado) VALUES (' . E . ", 'PR', 'PARANA')",
    'INSERT INTO D020 (D020_Id, D020_D018_Id, D020_Nome_Cidade, D020_UF) VALUES (' . E . ', ' . E . ", 'CURITIBA', 'PR')",
    'INSERT INTO D024 (D024_Id, D024_D020_Id, D024_Nome_Empresa, D024_Flag_Pessoa_Fisica_Juridica, D024_Cnpj, D024_Endereco, D024_Numero, D024_Bairro, D024_Cep, D024_E_Mail, D024_E_Mail_Boleto) VALUES ('
        . E . ', ' . E . ", 'CLIENTE BOLETO LTDA', 'J', '11.222.333/0001-81', 'RUA DAS FLORES', '100', 'CENTRO', '80000-000', 'geral@cliente.test', 'boleto@cliente.test')",
    'INSERT INTO D027 (D027_Id, D027_Portador) VALUES (' . E . ", 'BOLETO TESTE')",
    'INSERT INTO D062 (D062_Id, D062_Numero_Banco, D062_Nome_Banco) VALUES (' . ITAU . ", '341', 'ITAU'), (" . BB . ", '001', 'BANCO DO BRASIL')",
    'INSERT INTO D007 (D007_Id, D007_C004_Id, D007_D062_Id, D007_Nome_Banco, D007_Nome_Conta, D007_Numero_Agencia, D007_Numero_Conta, D007_Digito_Verificador_Conta,'
        . " D007_Tipo_Carteira_Banco_Brasil, D007_Nosso_Numero, D007_Flag_Tipo_Registro, D007_Flag_Layout, D007_Layout_Cobranca, D007_Percentual_Juros_Dia, D007_Percentual_Multa, D007_Flag_Tipo_Multa, D007_Flag_Ativo) VALUES ("
        . ITAU . ', ' . E . ', ' . ITAU . ", 'ITAU COBRANCA', 'FIXAR TESTE', '1234', '56789', '3', '109', '100', 1, '1', '1', 3.00, 2.00, 'P', 'S')",
    'INSERT INTO D007 (D007_Id, D007_C004_Id, D007_D062_Id, D007_Nome_Banco, D007_Nome_Conta, D007_Numero_Agencia, D007_Digito_Verificador_Agencia, D007_Numero_Conta, D007_Digito_Verificador_Conta,'
        . ' D007_Numero_Convenio, D007_Tipo_Carteira_Banco_Brasil, D007_Variacao_Carteira, D007_Nosso_Numero, D007_Flag_Tipo_Registro, D007_Flag_Layout, D007_Layout_Cobranca, D007_Numero_Sequencial_Remessa, D007_Flag_Ativo) VALUES ('
        . BB . ', ' . E . ', ' . BB . ", 'BB COBRANCA', 'FIXAR TESTE', '1234', '5', '45678', '9', '2345678', '17', '019', '41', 1, '1', '2', 5, 'S')",
);
foreach (array(1 => array(150.00, ITAU), 2 => array(275.50, ITAU), 3 => array(90.10, BB)) as $n => [$valor]) {
    $fixtures[] = 'INSERT INTO T002 (T002_Id, T002_C004_Id, T002_D024_Id, T002_D027_Id, T002_Numero_Duplicata, T002_Nome_Cliente, T002_Data_Emissao, T002_Data_Vencimento,'
        . ' T002_Valor_Duplicata, T002_Valor_Total, T002_Valor_Saldo, T002_Data_Recebimento, T002_Flag_Cancelada, T002_Observacao_Reparcelamento) VALUES ('
        . (E * 10 + $n) . ', ' . E . ', ' . E . ', ' . E . ", '1010$n-A', 'CLIENTE BOLETO LTDA', '2026-12-16', '2027-01-15', $valor, $valor, $valor, '0000-00-00', 'N', '')";
}
foreach ($fixtures as $sql) {
    if (!$cru->query($sql)) {
        fwrite(STDERR, $cru->error . "\n" . $sql . "\n");
        exit(1);
    }
}
$cru->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
$db = new Mysqli($cru);
$t1 = (string) (E * 10 + 1);
$t2 = (string) (E * 10 + 2);
$t3 = (string) (E * 10 + 3);

// ---------- Boleto ----------
$r = GeracaoDoBoleto::gerar($db, E, (string) ITAU, array($t1, $t2));
exigir($r['ok'] === true && count($r['boletos'] ?? array()) === 2, 'gera dois boletos do Itaú: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
$b1 = um($cru, 'SELECT * FROM T117 WHERE T117_T002_Id = ' . $t1);
$b2 = um($cru, 'SELECT * FROM T117 WHERE T117_T002_Id = ' . $t2);
exigir($b1['T117_Nosso_Numero'] === '00000100' && $b2['T117_Nosso_Numero'] === '00000101', 'Itaú: nosso número começa no próximo da conta (' . $b1['T117_Nosso_Numero'] . ', ' . $b2['T117_Nosso_Numero'] . ')');
exigir(um($cru, 'SELECT D007_Nosso_Numero FROM D007 WHERE D007_Id = ' . ITAU)['D007_Nosso_Numero'] === '102', 'Itaú: a conta guarda o próximo (102)');
$lido = CodigoDeBarras::ler($b1['T117_Codigo_Barras']);
exigir(strlen($b1['T117_Codigo_Barras']) === 44 && substr($b1['T117_Codigo_Barras'], 0, 3) === '341' && abs($lido['valor'] - 150.0) < 0.001 && str_pad((string) $lido['fator'], 4, '0', STR_PAD_LEFT) === CodigoDeBarras::fator('2027-01-15'), 'Itaú: barras com banco, valor e vencimento');
exigir(strlen((string) preg_replace('/\D/', '', $b1['T117_Linha_Digitavel'])) === 47 && CodigoDeBarras::linhaDigitavel($b1['T117_Codigo_Barras']) === $b1['T117_Linha_Digitavel'], 'Itaú: linha digitável de 47 dígitos');
exigir($b1['T117_Flag_Com_Registro'] === 'S' && $b1['T117_Valor_Total'] === '150.00' && (int) $b1['T117_D007_Id'] === ITAU && $b1['T117_Data_Emissao'] === date('Y-m-d'), 'Itaú: T117 com registro, valor, conta, emissão');
$titulo = um($cru, 'SELECT * FROM T002 WHERE T002_Id = ' . $t1);
exigir((int) $titulo['T002_T117_Id'] === (int) $b1['T117_Id'] && (int) $titulo['T002_D007_Id'] === ITAU && $titulo['T002_Flag_Enviar_Banco'] === 'S' && $titulo['T002_Data_Vencimento_1'] === '2027-01-15', 'título: boleto, conta, enviar ao banco, histórico do vencimento');
exigir(um($cru, 'SELECT T117A_Mensagem_Juros_Multa AS m FROM T117A WHERE T117A_T117_Id = ' . $b1['T117_Id'])['m'] === 'Após o vencimento cobrar multa de 2,00% e juros de 3,00% ao mês.', 'T117A: mensagem de juros e multa');
$r = GeracaoDoBoleto::gerar($db, E, (string) ITAU, array($t1));
exigir($r['ok'] === false && str_contains((string) $r['erro'], GeracaoDoBoleto::TITULO), 'título com boleto não gera outro');

$r = GeracaoDoBoleto::gerar($db, E, (string) BB, array($t3));
$b3 = um($cru, 'SELECT * FROM T117 WHERE T117_T002_Id = ' . $t3);
exigir($r['ok'] === true && $b3['T117_Nosso_Numero'] === '23456780000000042', 'BB convênio 7: nosso número = convênio + sequência (42)');
exigir(um($cru, 'SELECT D007_Nosso_Numero FROM D007 WHERE D007_Id = ' . BB)['D007_Nosso_Numero'] === '42', 'BB: a conta guarda o último usado (42)');
exigir(substr($b3['T117_Codigo_Barras'], 19, 6) === '000000' && substr($b3['T117_Codigo_Barras'], 25, 17) === '23456780000000042' && substr($b3['T117_Codigo_Barras'], 42, 2) === '17', 'BB: campo livre 000000 + nosso número + carteira');

// ---------- Remessa ----------
$hoje = new \DateTimeImmutable('2026-12-16 10:20:30');
$r = GeracaoDaRemessa::gerar($db, E, (string) ITAU, $hoje);
exigir($r['ok'] === true && $r['titulos'] === 2 && abs($r['total'] - 425.5) < 0.001, 'remessa Itaú com 2 títulos: ' . json_encode(array_diff_key($r, array('conteudo' => 1)), JSON_UNESCAPED_UNICODE));
$linhas = explode("\r\n", rtrim((string) $r['conteudo'], "\r\n"));
exigir(count($linhas) === 4 && array_unique(array_map('strlen', $linhas)) === array(400) && str_starts_with($linhas[0], '01REMESSA'), 'remessa Itaú: header, 2 detalhes e trailer de 400');
exigir(str_contains($linhas[1], '00000100') && str_contains($linhas[2], '00000101'), 'remessa Itaú: os nossos números nos detalhes');
$t035 = um($cru, 'SELECT * FROM T035 WHERE T035_Id = ' . $r['remessa']);
exigir($t035['T035_Nome_Arquivo'] === $r['nome'] && str_starts_with($r['nome'], '161226') && $t035['T035_Conteudo_Arquivo'] === $r['conteudo'] && (int) $t035['T035_Numero_Titulos'] === 2, 'T035 com nome ddmmaa+número, conteúdo e quantidade');
$titulo = um($cru, 'SELECT * FROM T002 WHERE T002_Id = ' . $t1);
exigir((int) $titulo['T002_T035_Id'] === (int) $r['remessa'] && $titulo['T002_Flag_Enviar_Banco'] === 'N', 'título marcado com a remessa e fora do envio');
$r = GeracaoDaRemessa::gerar($db, E, (string) ITAU, $hoje);
exigir($r['ok'] === false && $r['erro'] === GeracaoDaRemessa::NADA, 'sem boleto esperando, nada se gera');

$r = GeracaoDaRemessa::gerar($db, E, (string) BB, $hoje);
exigir($r['ok'] === true && $r['titulos'] === 1, 'remessa BB 240: ' . json_encode(array_diff_key($r, array('conteudo' => 1)), JSON_UNESCAPED_UNICODE));
$linhas = explode("\r\n", rtrim((string) $r['conteudo'], "\r\n"));
exigir(array_unique(array_map('strlen', $linhas)) === array(240) && substr($linhas[2], 13, 1) === 'P', 'remessa BB 240: linhas de 240 com segmento P');
exigir((int) um($cru, 'SELECT D007_Numero_Sequencial_Remessa AS s FROM D007 WHERE D007_Id = ' . BB)['s'] === 6, 'BB 240: sequencial da conta avança');
exigir(str_ends_with($r['nome'], '02'), 'segunda remessa do dia termina em 02');


// ---------- PDF e e-mail ----------
$pdf = PdfDoBoleto::gerar($db, E, array($b1['T117_Id'], $b3['T117_Id']));
exigir(is_array($pdf) && str_starts_with($pdf['pdf'], '%PDF') && $pdf['nome'] === 'boletos.pdf', 'PDF de dois boletos');
exigir(PdfDoBoleto::gerar($db, E + 1, array($b1['T117_Id'])) === PdfDoBoleto::NAO_ACHADO, 'PDF de boleto de outra empresa é recusado');
$dados = PdfDoBoleto::dados($db, E, $b1['T117_Id']);
exigir($dados['nossoNumero'] === '109/00000100-' . substr($dados['nossoNumero'], -1) && $dados['bancoComDv'] === '341-7' && $dados['valor'] === '150,00' && $dados['vencimento'] === '15/01/2027', 'PDF: nosso número impresso, banco, valor e vencimento');
$caixa = array('NFe_Email' => 'cobranca@fixar.test', 'NFe_Email_SMTP_Servidor' => 'smtp.test', 'NFe_Email_SMTP_Senha' => 'x', 'NFe_Email_SMTP_Porta' => '587');
$enviado = null;
$carteiro = static function (array $c, array $m) use (&$enviado): ?string {
    $enviado = array($c, $m);
    return null;
};
$r = EmailDoBoleto::enviar($db, E, $b1['T117_Id'], $caixa, 1, $carteiro);
exigir(is_array($r) && $enviado[1]['para'] === array('boleto@cliente.test') && $enviado[0]['endereco'] === 'cobranca@fixar.test', 'e-mail vai ao e-mail de boleto do cliente, pela caixa da empresa');
exigir($enviado[1]['anexos'][0]['tipo'] === 'application/pdf' && str_contains($enviado[1]['html'], $b1['T117_Linha_Digitavel']), 'e-mail com o PDF e a linha digitável');
exigir(!str_starts_with((string) um($cru, 'SELECT T117_Data_Envio_Email AS d FROM T117 WHERE T117_Id = ' . $b1['T117_Id'])['d'], '0000'), 'marca a data do envio');
exigir(EmailDoBoleto::enviar($db, E, $b1['T117_Id'], array(), 999999, $carteiro) === \Fx\Dominio\Email\Caixa::SEM_CAIXA, 'sem caixa de e-mail, avisa');

// ---------- Conferências da remessa ----------
$problemas = GeracaoDaRemessa::conferir(array(
    array('T002_Numero_Duplicata' => 'X-1', 'T117_Nosso_Numero' => '1', 'T117_Linha_Digitavel' => '34191.09008 00010.012345 67890.123456 1 00000000000000', 'D024_Nome_Empresa' => 'SEM CEP', 'D024_Flag_Pessoa_Fisica_Juridica' => 'F', 'D024_Endereco' => 'R', 'D024_Bairro' => 'B', 'D020_Nome_Cidade' => 'C', 'D024_Cep' => '-'),
    array('T002_Numero_Duplicata' => 'X-2', 'T117_Nosso_Numero' => '1', 'T117_Linha_Digitavel' => '1', 'D024_Nome_Empresa' => 'OK', 'D024_Flag_Pessoa_Fisica_Juridica' => 'J', 'D024_Cnpj' => '1', 'D024_Endereco' => 'R', 'D024_Bairro' => 'B', 'D020_Nome_Cidade' => 'C', 'D024_Cep' => '1', 'T002_T007_Id' => '5', 'T007_Flag_ACP' => '6', 'T007_Numero_Nota_Fiscal' => '101'),
));
exigir(in_array('Cliente SEM CEP está sem CPF, CEP.', $problemas, true), 'confere: cliente sem CPF e CEP');
exigir(in_array('O boleto do título X-1 está com a linha digitável sem valor.', $problemas, true), 'confere: linha sem valor');
exigir(in_array('A nota 101 do título X-2 ainda não foi autorizada.', $problemas, true), 'confere: nota sem autorização');
exigir(in_array('O nosso número 1 se repete nos títulos X-1, X-2.', $problemas, true), 'confere: nosso número repetido');

// ---------- Retorno do boleto gerado ----------
function linha(int $tam, array $campos): string
{
    $l = str_repeat(' ', $tam);
    foreach ($campos as $de => $valor) {
        $l = substr_replace($l, $valor, $de - 1, strlen($valor));
    }
    return $l;
}
$retorno = implode("\r\n", array(
    linha(400, array(1 => '02RETORNO01COBRANCA', 27 => '1234', 31 => '00', 33 => '56789', 38 => '3', 77 => '341BANCO ITAU SA', 95 => '201226', 109 => '00001', 395 => '000001')),
    linha(400, array(1 => '102', 38 => $b1['T117_Id'], 63 => $b1['T117_Nosso_Numero'], 83 => '109', 109 => '06', 111 => '190127', 147 => '150127',
        153 => '0000000015000', 166 => '341', 176 => '0000000000250', 254 => '0000000014750', 267 => '0000000000000', 296 => '200127', 395 => '000002')),
    linha(400, array(1 => '9201341', 395 => '000003')),
));
$contexto = new Contexto(banco: $db, empresa: E, usuario: 1, permissoes: array(35));
$r = Retorno::importar($contexto, 'RET.TXT', $retorno);
exigir(($r['resumo']['baixados'] ?? 0) === 1, 'o retorno baixa o título pelo boleto gerado: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
exigir(um($cru, 'SELECT T002_Data_Recebimento AS d FROM T002 WHERE T002_Id = ' . $t1)['d'] === '2027-01-20', 'título 1 recebido na data de crédito');

// A lista da tela, em cada aba, lê da base sem erro e mostra os boletos desta empresa.
$tela = new \Fx\Prog\Fin\Boletos\Tela();
foreach (array('', 'nobanco', 'pagos', 'cancelados', 'todos') as $aba) {
    $r = \Fx\Framework\Servico\Json::atender($tela, $contexto, $aba === '' ? '' : 'lista/' . $aba, 'pagina=1&tamanho=20', array(), false);
    exigir($r['status'] === 200, 'lista ' . ($aba ?: 'a enviar') . ' abre: ' . json_encode($r['dados'], JSON_UNESCAPED_UNICODE));
}
$r = \Fx\Framework\Servico\Json::atender($tela, $contexto, 'lista/todos', 'pagina=1&tamanho=20', array(), false);
exigir(count($r['dados']['linhas'] ?? array()) >= 2, 'a aba Todos lista os boletos gerados: ' . json_encode($r['dados'], JSON_UNESCAPED_UNICODE));

if (getenv('FX_MANTER') === false) {
    limpar($cru);
}
echo "ok\n";
