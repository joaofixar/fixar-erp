<?php

// O provedor de e-mail vem do ambiente (FX_EMAIL_*, docs/adr/0070): a leitura, a gravação da caixa do
// usuário, a caixa que envia, e o Hardness, que lê as mesmas variáveis no próprio código.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';
require_once dirname(__DIR__, 2) . '/src/hardness3/bibliotecas/classes/TransporteDeEmail.php';

use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Provedor;
use Fx\Dominio\Usuario\CaixaDeEmail;

const OUTRO = array('FX_EMAIL_SMTP_SERVIDOR' => 'smtp.outro.test', 'FX_EMAIL_SMTP_PORTA' => '587', 'FX_EMAIL_SMTP_SEGURANCA' => 'tls',
    'FX_EMAIL_IMAP_SERVIDOR' => 'imap.outro.test', 'FX_EMAIL_IMAP_PORTA' => '1993');

/** Põe as FX_EMAIL_* no ambiente do processo; a que faltar em $valores sai. */
function ambiente(array $valores): void
{
    foreach (array_keys(OUTRO) as $nome) {
        putenv(isset($valores[$nome]) ? $nome . '=' . $valores[$nome] : $nome);
    }
}

$campos = static fn (Provedor $p): array => array($p->smtpServidor, $p->smtpPorta, $p->smtpSeguranca, $p->imapServidor, $p->imapPorta);
$hostinger = array('smtp.hostinger.com', 465, 'ssl', 'imap.hostinger.com', 993);

// --- A leitura. Os dois lados (framework e Hardness) dão o mesmo para cada ambiente.
$casos = array(
    'sem nada, a Hostinger' => array(array(), $hostinger),
    'em branco, a Hostinger' => array(array_fill_keys(array_keys(OUTRO), ''), $hostinger),
    'preenchido' => array(OUTRO, array('smtp.outro.test', 587, 'tls', 'imap.outro.test', 1993)),
    'grafia solta' => array(array('FX_EMAIL_SMTP_SERVIDOR' => ' SMTP.Outro.test ', 'FX_EMAIL_SMTP_SEGURANCA' => 'TLS') + OUTRO, array('smtp.outro.test', 587, 'tls', 'imap.outro.test', 1993)),
    'sem criptografia' => array(array('FX_EMAIL_SMTP_SEGURANCA' => 'nenhuma') + OUTRO, array('smtp.outro.test', 587, '', 'imap.outro.test', 1993)),
    'inválidos' => array(array('FX_EMAIL_SMTP_SERVIDOR' => 'ssl://x y', 'FX_EMAIL_SMTP_PORTA' => '70000', 'FX_EMAIL_SMTP_SEGURANCA' => 'x', 'FX_EMAIL_IMAP_SERVIDOR' => 'a b', 'FX_EMAIL_IMAP_PORTA' => '0'), $hostinger),
);
foreach ($casos as $nome => [$valores, $esperado]) {
    exigir($campos(Provedor::doAmbiente($valores)) === $esperado, $nome . ': ' . json_encode($campos(Provedor::doAmbiente($valores))));
    exigir(array_values(TransporteDeEmail::provedor($valores)) === $esperado, 'o Hardness, ' . $nome . ': ' . json_encode(TransporteDeEmail::provedor($valores)));
}

// --- A gravação da caixa do usuário escreve o provedor do ambiente.
ambiente(OUTRO);
$sql = CaixaDeEmail::gravacao('7', array('C007_Email' => 'ana@fixar.test'))[0];
exigir(str_contains($sql, "C007_Email_SMTP_Servidor = 'smtp.outro.test'") && str_contains($sql, "C007_Email_SMTP_Porta = '587'")
    && str_contains($sql, 'C007_Email_SMTP_Seguranca = 2') && str_contains($sql, "C007_Email_POP_Servidor = 'imap.outro.test'")
    && str_contains($sql, 'C007_Email_POP_Porta = 1993'), 'grava o provedor do ambiente: ' . $sql);

// --- A caixa que envia: o servidor é o do ambiente, não o gravado antes no usuário nem na C031.
$pessoa = array('C007_Email' => 'ana@fixar.test', 'C007_Primeiro_Nome' => 'Ana', 'C007_Email_SMTP_Senha' => 'x', 'C007_Email_SMTP_Usuario' => '',
    'C007_Email_SMTP_Servidor' => 'smtp.antigo.test', 'C007_Email_SMTP_Porta' => '465', 'C007_Email_SMTP_Seguranca' => '1', 'C007_Email_Assinatura' => '');
$banco = static fn (array $linha): BancoFalso => (new BancoFalso())->quando('FROM C007', array($linha));
$saida = static fn (?array $c): array => array($c['endereco'] ?? null, $c['servidor'] ?? null, $c['porta'] ?? null, $c['seguranca'] ?? null);
exigir($saida(Caixa::doUsuario($banco($pessoa), 7)) === array('ana@fixar.test', 'smtp.outro.test', 587, 'tls'), 'o usuário envia pelo ambiente');
$nfe = array('NFe_Email' => 'nfe@fixar.test', 'NFe_Email_SMTP_Senha' => 'y', 'NFe_Email_SMTP_Servidor' => 'smtp.antigo.test', 'NFe_Email_SMTP_Porta' => '465', 'NFe_Email_SMTP_Seguranca' => '1');
exigir($saida(Caixa::daNfe($banco($pessoa), $nfe, 7)) === array('nfe@fixar.test', 'smtp.outro.test', 587, 'tls'), 'a caixa da NF-e envia pelo ambiente');
exigir($saida(Caixa::daNfe($banco($pessoa), array('NFe_Email' => 'nfe@fixar.test', 'NFe_Email_SMTP_Senha' => 'y'), 7))[0] === 'nfe@fixar.test', 'a caixa da NF-e vale só com endereço e senha');
exigir(Caixa::doUsuario($banco(array('C007_Email_SMTP_Senha' => '') + $pessoa), 7) === null, 'sem senha não há caixa');
exigir(Caixa::doUsuario($banco(array('C007_Email' => 'ana') + $pessoa), 7) === null, 'sem endereço válido não há caixa');
ambiente(array());
exigir($saida(Caixa::doUsuario($banco($pessoa), 7)) === array('ana@fixar.test', 'smtp.hostinger.com', 465, 'ssl'), 'sem variável, a Hostinger');

// --- As variáveis chegam a quem envia: o web e a fila da NF-e na produção, e o web da Base local.
$raiz = dirname(__DIR__, 2);
foreach (array_keys(OUTRO) as $nome) {
    exigir(substr_count((string) file_get_contents($raiz . '/docker-compose.prod.yml'), $nome . ': ${' . $nome . ':-}') === 2, $nome . ' no web e na fila da produção');
    exigir(str_contains((string) file_get_contents($raiz . '/docker-compose.yml'), $nome . ': ${' . $nome . ':-}'), $nome . ' na Base local');
    exigir(str_contains((string) file_get_contents($raiz . '/.env.example'), "\n" . $nome . '='), $nome . ' no .env.example');
}

echo "ok\n";
