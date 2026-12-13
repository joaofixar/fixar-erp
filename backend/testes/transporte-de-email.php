<?php

// A decisão de transporte do envio (src/hardness3/bibliotecas/classes/TransporteDeEmail.php, ADR
// 0031): dada a caixa gravada no usuário, a Hostinger sai em SSL na porta 465. Um teste só para a
// decisão, não um por cópia de envio, e nenhuma conexão aberta.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';
require_once dirname(__DIR__, 2) . '/src/hardness3/bibliotecas/classes/TransporteDeEmail.php';

use Fx\Dominio\Usuario\CaixaDeEmail;

// A linha que a gravação da caixa escreve (CaixaDeEmail::gravacao), com a porta como sai do banco.
$hostinger = array(
    'C007_Email_SMTP_Servidor' => CaixaDeEmail::SERVIDOR_SMTP,
    'C007_Email_SMTP_Porta' => CaixaDeEmail::PORTA_SMTP,
    'C007_Email_SMTP_Seguranca' => '1',
);
exigir(TransporteDeEmail::decidir($hostinger) === array('seguranca' => 'ssl', 'porta' => '465'), 'a caixa da Hostinger sai em SSL na porta 465');

// O servidor antigo continua valendo até a próxima gravação: para ele a decisão não opina, e o envio
// segue com a lista de hosts que já tinha.
exigir(TransporteDeEmail::decidir(array('C007_Email_SMTP_Servidor' => 'smtp.gmail.com', 'C007_Email_SMTP_Porta' => '587', 'C007_Email_SMTP_Seguranca' => '2')) === null, 'outro servidor: a decisão não opina');
exigir(TransporteDeEmail::decidir(array()) === null, 'sem caixa: a decisão não opina');
// A linha gravada à mão no legado pode ter maiúsculas e espaço.
exigir(TransporteDeEmail::decidir(array('C007_Email_SMTP_Servidor' => ' SMTP.Hostinger.com ')) === array('seguranca' => 'ssl', 'porta' => '465'), 'a grafia do servidor não muda a decisão');

// O envio aplica a decisão no mailer depois da lista de hosts dele: para a Hostinger, ela vence a
// porta e a segurança que a lista deixou; para outro servidor, o mailer fica como estava.
$mailer = new stdClass();
$mailer->SMTPSecure = 'tls';
$mailer->Port = '587';
TransporteDeEmail::aplicar($mailer, $hostinger);
exigir($mailer->SMTPSecure === 'ssl' && $mailer->Port === '465', 'o mailer da Hostinger sai em SSL na porta 465');

$mailer = new stdClass();
$mailer->SMTPSecure = 'tls';
$mailer->Port = '587';
TransporteDeEmail::aplicar($mailer, array('C007_Email_SMTP_Servidor' => 'smtp.office365.com'));
exigir($mailer->SMTPSecure === 'tls' && $mailer->Port === '587', 'o mailer de outro servidor fica como a lista deixou');
