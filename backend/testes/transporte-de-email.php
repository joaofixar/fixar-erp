<?php

// O envio e a leitura de e-mail do Hardness pelo provedor do ambiente (TransporteDeEmail, ADR 0070).
// A leitura das variáveis está em email-provedor.php; aqui, a troca no mailer e aonde a biblioteca
// do legado conecta, com um SMTP falso.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';
$hardness = dirname(__DIR__, 2) . '/src/hardness3/';
require_once $hardness . 'bibliotecas/classes/TransporteDeEmail.php';

$mailer = static function (string $usuario): stdClass {
    $mail = new stdClass();
    $mail->Host = 'smtp.antigo.test';
    $mail->Port = '587';
    $mail->SMTPSecure = 'tls';
    $mail->Username = $usuario;
    $mail->Password = 'x';
    $mail->From = 'nfe@fixar.test';
    $mail->SMTPAuth = '';
    return $mail;
};
$mail = $mailer('ana@fixar.test');
TransporteDeEmail::aplicar($mail);
exigir($mail->Host === 'smtp.hostinger.com' && $mail->Port === 465 && $mail->SMTPSecure === 'ssl', 'sem variável, a Hostinger vence o servidor gravado');

exigir($mail->Username === 'ana@fixar.test' && $mail->SMTPAuth === '', 'com usuário, a entrada fica como veio');
$mail = $mailer('');
TransporteDeEmail::aplicar($mail);
exigir($mail->Username === 'nfe@fixar.test' && $mail->SMTPAuth === true, 'a caixa só com endereço e senha entra com o endereço');

// A fila da NF-e (etapa 4) aceita a caixa da empresa só com endereço e senha. O arquivo roda a fila ao
// carregar: aqui entra só a função que escolhe as caixas.
$etapa4 = str_replace("\r\n", "\n", (string) file_get_contents($hardness . 'scripts/queueNF/etapa4-enviarEmail.php'));
exigir(preg_match('/function configuracoesEmailEtapa4\(.*?\n    \}\n/s', $etapa4, $funcao) === 1, 'a função da etapa 4');
eval($funcao[0]);
$caixas = configuracoesEmailEtapa4(array('NFe_Email' => 'nfe@fixar.test', 'NFe_Email_SMTP_Senha' => 'x'), null, 'DANFE');
exigir(($caixas[0]['origem'] ?? '') === 'empresa' && $caixas[0]['C007']['C007_Email'] === 'nfe@fixar.test', 'a caixa da NF-e sem servidor vale na fila');
$caixas = configuracoesEmailEtapa4(array('NFe_Email' => 'nfe@fixar.test'), null, 'DANFE');
exigir(($caixas[0]['origem'] ?? '') !== 'empresa', 'sem senha, a caixa da NF-e não vale na fila');

// A conta do fornecedor (o suporte e o remetente reserva do Hardness) fica no servidor dela: a senha
// dela não vai para o nosso provedor.
foreach (array('nfe@hardness.com.br', 'SuporteInterno@Hardness.com.br', 'suporte@chasistemas.com.br') as $conta) {
    $mail = $mailer($conta);
    TransporteDeEmail::aplicar($mail);
    exigir($mail->Host === 'smtp.antigo.test' && $mail->Port === '587' && $mail->SMTPSecure === 'tls', $conta . ' fica no servidor dela');
}
exigir(TransporteDeEmail::imap('imap.antigo.test', '143', 'ana@fixar.test') === array('imap.hostinger.com', 993), 'o IMAP também é o do ambiente');
exigir(TransporteDeEmail::imap('mail.hardness.com.br', '143', 'suporteinterno@hardness.com.br') === array('mail.hardness.com.br', '143'), 'o IMAP do fornecedor fica');
exigir(TransporteDeEmail::imap('', '', 'ana@fixar.test') === array('', ''), 'sem servidor gravado, o recebimento segue desligado');

// A biblioteca do legado conecta no servidor do ambiente, e não no de quem chamou.
$smtp = new class {
    public mixed $do_debug = false;
    public string $conectou = '';

    public function Connected(): bool
    {
        return false;
    }

    public function Connect(string $servidor, int $porta): bool
    {
        $this->conectou = $servidor . ':' . $porta;
        return false;
    }

    public function Reset(): void
    {
    }
};
error_reporting(E_ALL & ~E_DEPRECATED & ~E_WARNING & ~E_NOTICE);
require_once $hardness . 'bibliotecas/phpmailer/class.phpmailer.php';
putenv('FX_EMAIL_SMTP_SERVIDOR=smtp.outro.test');
putenv('FX_EMAIL_SMTP_PORTA=2465');
putenv('FX_EMAIL_SMTP_SEGURANCA=ssl');
$mail = new PHPMailer();
$mail->Host = 'smtp.antigo.test';
$mail->Username = 'ana@fixar.test';
(new ReflectionProperty(PHPMailer::class, 'smtp'))->setValue($mail, $smtp);
try {
    $mail->SmtpConnect();
} catch (phpmailerException) {
    // O SMTP falso recusa: só interessa aonde a conexão foi.
}
exigir($smtp->conectou === 'ssl://smtp.outro.test:2465', 'o SmtpConnect do Hardness vai ao servidor do ambiente: ' . $smtp->conectou);

echo "ok\n";
