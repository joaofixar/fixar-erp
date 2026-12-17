<?php

// Ticket 21, parte 3: mandar a cotação por e-mail (com o PDF) e por WhatsApp (comandos da ficha de est/cotacoes).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacoes\Envio;

// A cotação 700 é da empresa 3; o contato tem celular e e-mail; quem envia (7) tem caixa de e-mail.
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T218_Id FROM T218 WHERE T218_Id = 700 AND T218_C004_Id = 3', array(array('T218_Id' => '700')))
    ->quando('SELECT D024_DDD_Celular', array(array('D024_DDD_Celular' => '11', 'D024_Celular' => '99999-0000', 'D013_DDD_Celular' => '21', 'D013_Celular' => '98888-1111')))
    ->quando('SELECT D013_E_Mail, D024_E_Mail', array(array('D013_E_Mail' => '', 'D024_E_Mail' => 'vendas@acme.com')))
    ->quando('SELECT T219_Codigo_Produto, T219_Descricao_Produto, T219_Quantidade', array(array('T219_Codigo_Produto' => 'P10', 'T219_Descricao_Produto' => 'PARAFUSO', 'T219_Quantidade' => '10')))
    ->quando('SELECT C007_Nome FROM C007', array(array('C007_Nome' => 'ANA COMPRAS')))
    ->quando('C007_Email_SMTP_Usuario', array(array('C007_Email' => 'ana@fixar.com', 'C007_Primeiro_Nome' => 'ANA', 'C007_Email_SMTP_Senha' => 'x', 'C007_Email_SMTP_Servidor' => 'smtp.exemplo.com',
        'C007_Email_SMTP_Porta' => '465', 'C007_Email_SMTP_Seguranca' => '1', 'C007_Email_Assinatura' => '')))
    ->quando('SELECT D006_Flag_Gera_Contas', array())
    ->quando('SELECT T218_Id, T218_Data_Emissao', array(array('T218_Id' => '700', 'D024_Nome_Empresa' => 'ACME')))
    ->quando('FROM T219 LEFT JOIN D009', array())
    ->quando('SELECT T218_Id, T218_C004_Id', array(array('T218_Id' => '700', 'T218_C004_Id' => '3', 'T218_Data_Emissao' => '2026-12-15', 'T218_Valor_Total_Produtos' => '10',
        'T218_Valor_Total' => '10', 'T218_Forma_Pagamento' => '', 'D024_Nome_Empresa' => 'ACME', 'D024_Nome_Fantasia' => '', 'D024_E_Mail' => 'vendas@acme.com',
        'D013_Nome_Contato' => '', 'D013_E_Mail' => '', 'C004_Nome_Empresa' => 'FIXAR', 'C004_Nome_Abreviado' => '')));
$contexto = static fn (BancoFalso $b): Contexto => new Contexto(banco: $b, empresa: 3, usuario: 7);

// A ficha traz e-mail e WhatsApp, com o destinatário e o celular do contato (est015PhoneWhats, montarEmail).
[, $ficha] = pedirJson('est', 'cotacoes', 'form', 'acaoId=700', permissoes: array(170), banco: $banco());
$comandos = array_column($ficha['comandos'] ?? array(), null, 'nome');
exigir(array_column($comandos['email']['campos'] ?? array(), 'valor', 'id') === array('para' => 'vendas@acme.com', 'assunto' => 'Cotação de Compra Nº 700', 'mensagem' => 'Segue nossa cotação de Compra 700 em anexo.'), 'o e-mail: ' . json_encode($comandos['email'] ?? null));
exigir(($comandos['whatsapp']['arquivo'] ?? false) === true && ($comandos['whatsapp']['campos'][0]['valor'] ?? '') === '+5521988881111', 'o whatsapp: ' . json_encode($comandos['whatsapp'] ?? null));

// WhatsApp: grava na T139 e devolve o endereço do api.whatsapp.com, que a rota repassa como está.
[, $resposta, $b] = pedirJson('est', 'cotacoes', 'comando/whatsapp', post: array('chave' => '700', 'celular' => '+5521988881111'), envio: true, permissoes: array(170), banco: $banco(), usuario: 7);
$texto = "Cotação N. 700\n\r---------------------------------\nCódigo: P10\nDescrição: PARAFUSO\nQuantidade: 10,00\n---------------------------------\n";
exigir(($resposta['ok'] ?? false) === true && ($resposta['arquivo']['rota'] ?? '') === 'https://api.whatsapp.com/send?phone=%2B5521988881111&text=' . rawurlencode($texto), 'abre o whatsapp: ' . json_encode($resposta));
$t139 = implode("\n", $b->passos);
exigir(str_contains($t139, "SELECT 'S', 0, 'Cotação N. 700', 'ANA COMPRAS', 'Whatsapp: +5521988881111', NOW()") && str_contains($t139, 'T218_D024_Id, T218_D013_Id, T218_Id, 7 FROM T218 WHERE T218_Id = 700'), 'grava na T139: ' . $t139);
[, $resposta] = pedirJson('est', 'cotacoes', 'comando/whatsapp', post: array('chave' => '700', 'celular' => ' '), envio: true, permissoes: array(170), banco: $banco());
exigir(($resposta['erros']['celular'] ?? '') === Envio::SEM_CELULAR, 'sem celular: ' . json_encode($resposta));

// E-mail: pelo módulo de e-mail (modelo cotacao), com o PDF em anexo pela caixa de quem envia;
// registra em fx_email_envio e grava na T139 como enviado (o S.R.M. do Hardness lê de lá).
$enviado = null;
$carteiro = static function (array $caixa, array $mensagem) use (&$enviado): ?string {
    $enviado = array($caixa, $mensagem);
    return null;
};
$b = $banco();
$resposta = Envio::email($contexto($b), '700', array('para' => 'vendas@acme.com; compras@acme.com', 'assunto' => 'Cotação de Compra Nº 700', 'mensagem' => "Segue <a>\nem anexo."), $carteiro);
exigir(($resposta['ok'] ?? false) === true && $enviado !== null, 'envia: ' . json_encode($resposta));
[$caixa, $mensagem] = $enviado;
exigir($caixa['endereco'] === 'ana@fixar.com' && $mensagem['para'] === array('vendas@acme.com', 'compras@acme.com') && str_contains($mensagem['html'], 'Segue &lt;a&gt;')
    && ($mensagem['anexos'][0]['nome'] ?? '') === 'cotacao-compra-700.pdf' && str_starts_with($mensagem['anexos'][0]['conteudo'] ?? '', '%PDF'), 'a mensagem: ' . json_encode(array($caixa['endereco'], $mensagem['para'], $mensagem['anexos'][0]['nome'] ?? '')));
$passos = implode("\n", $b->passos);
exigir(str_contains($passos, "'\"ANA\" <ana@fixar.com>', 'vendas@acme.com, compras@acme.com'") && str_contains($passos, 'fx_email_envio'), 'grava o enviado: ' . $passos);

// Recusas: destinatário e assunto, sem caixa de e-mail, e a falha do envio não grava na T139.
$resposta = Envio::email($contexto($banco()), '700', array('para' => '', 'assunto' => ''), $carteiro);
exigir(isset($resposta['erros']['para'], $resposta['erros']['assunto']), 'para e assunto: ' . json_encode($resposta));
$resposta = Envio::email($contexto($banco(array('C007_Email_SMTP_Usuario' => array()))), '700', array('para' => 'a@b.com', 'assunto' => 'X'), $carteiro);
exigir(($resposta['ok'] ?? true) === false && ($resposta['geral'] ?? '') !== '', 'sem caixa: ' . json_encode($resposta));
$b = $banco();
$resposta = Envio::email($contexto($b), '700', array('para' => 'a@b.com', 'assunto' => 'X'), static fn (): ?string => 'recusado');
exigir(str_ends_with($resposta['geral'] ?? '', 'recusado') && !str_contains(implode("\n", $b->passos), 'INSERT INTO T139'), 'falha nao grava: ' . json_encode($resposta));
[$status] = pedirJson('est', 'cotacoes', 'comando/whatsapp', post: array('chave' => '700', 'celular' => '1'), envio: true, permissoes: array(), banco: $banco());
exigir($status === 403, 'sem a C029 170: ' . $status);

echo "ok\n";
