<?php

// Ticket 27: o PDF da ordem de compra, o e-mail com ele em anexo e o WhatsApp (comandos da ficha de est/ordens).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Email\Modelos;
use Fx\Framework\Contexto;
use Fx\Prog\Est\Ordens\Envio;
use Fx\Prog\Est\Ordens\Impressao;

// A OC 500 (fornecedor ACME LTDA) é da empresa 3 (FIXAR PARAFUSOS); quem envia (7) tem caixa de e-mail.
$cabeca = array('T224_Id' => '500', 'T224_Data_Emissao' => '2026-12-15', 'T224_Forma_Pagamento' => '28', 'T224_Flag_Frete' => '1', 'T224_Valor_Total_Produtos' => '100', 'T224_Valor_Total' => '110',
    'T224_Valor_Desconto_Manual' => '5', 'D024_Nome_Empresa' => 'ACME LTDA', 'C007_Primeiro_Nome' => 'ANA', 'Analista' => 'JHON', 'T224_Liberou_Alcada_Data' => '2026-12-16 10:00:00', 'T224_Nome_Status' => 'Aprovado');
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T224_Id FROM T224 WHERE T224_Id = 500 AND T224_C004_Id = 3', array(array('T224_Id' => '500')))
    ->quando('SELECT D006_Flag_Gera_Contas', array(array('D006_Flag_Gera_Contas' => 'N', 'T224_Valor_Total' => '110', 'parcelas' => null)))
    ->quando('FROM C004 LEFT JOIN D018', array(array('C004_Nome_Empresa' => 'FIXAR PARAFUSOS', 'C004_Observacao_Ordem_Compra' => 'Entregar até as 17h')))
    ->quando('SELECT T224_Id, T224_Data_Emissao', array($cabeca))
    ->quando('FROM T225 LEFT JOIN D009', array(array('T225_Item' => '1', 'T225_Codigo_Produto' => 'AF-1', 'T225_Descricao_Produto' => 'PARAFUSO', 'T225_Quantidade' => '2',
        'T225_Valor_Preco_Sem_Desconto_Unitario' => '50', 'T225_Valor_Total_Preco' => '100', 'T225A_Valor_FCP_ST' => '1.5')))
    ->quando('fx_oc_itens', array(array('T225_Codigo_Produto' => 'AF-1', 'T225_Descricao_Produto' => 'PARAFUSO', 'T225_Quantidade' => '2')))
    ->quando('fx_oc_fone', array(array('D013_DDD_Celular' => '11', 'D013_Celular' => '99999-8888', 'D024_Celular' => '')))
    ->quando('SELECT D013_E_Mail, D024_E_Mail', array(array('D013_E_Mail' => '', 'D024_E_Mail' => 'vendas@acme.test')))
    ->quando('SELECT C007_Nome FROM C007', array(array('C007_Nome' => 'ANA COMPRAS')))
    ->quando('C007_Email_SMTP_Usuario', array(array('C007_Email' => 'ana@fixar.test', 'C007_Primeiro_Nome' => 'ANA', 'C007_Email_SMTP_Senha' => 'x', 'C007_Email_Assinatura' => '')))
    ->quando('SELECT T224_Id, T224_C004_Id', array(array('T224_Id' => '500', 'T224_C004_Id' => '3', 'T224_Data_Emissao' => '2026-12-15', 'T224_Prazo' => '28', 'D024_Nome_Empresa' => 'ACME LTDA',
        'D024_Nome_Fantasia' => '', 'D024_E_Mail' => 'vendas@acme.test', 'D013_Nome_Contato' => '', 'D013_E_Mail' => '', 'C004_Nome_Empresa' => 'FIXAR PARAFUSOS', 'C004_Nome_Abreviado' => '')))
    ->quando('SELECT T225_Codigo_Produto, T225_Descricao_Produto, T225_Quantidade FROM T225', array(array('T225_Codigo_Produto' => 'AF-1', 'T225_Descricao_Produto' => 'PARAFUSO', 'T225_Quantidade' => '2')));
$contexto = static fn (BancoFalso $b, array $c031 = array()): Contexto => new Contexto(banco: $b, empresa: 3, usuario: 7, configuracoes: $c031);
/** O texto das páginas: o TCPDF comprime e grava em UTF-16BE. */
$texto = static function (string $pdf): string {
    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $partes);
    $tudo = '';
    foreach ($partes[1] as $parte) {
        $tudo .= (string) @gzuncompress($parte);
    }
    return str_replace("\0", '', $tudo);
};

// O PDF é um PDF, com o nome do legado (form_func-ajax.php:1035), os valores e a autorização.
$b = $banco();
$resposta = Impressao::ordem($contexto($b, array('exibirMarcaImpressaoCompra' => 'S')), '500');
$conteudo = $resposta['arquivo']['conteudo'] ?? '';
exigir(($resposta['ok'] ?? false) === true && $resposta['arquivo']['nome'] === 'ordem-compra-500-FIXAR-ACME.pdf' && str_starts_with($conteudo, '%PDF') && str_contains($conteudo, '%%EOF')
    && str_contains($conteudo, 'startxref'), 'o pdf: ' . json_encode($resposta['geral'] ?? $resposta['arquivo']['nome'] ?? ''));
foreach (array('Ordem compra', '000500', 'AF-1', 'R$ 110,00', 'R$ 5,00', 'JHON', 'Aprovado') as $trecho) {
    exigir(str_contains($texto($conteudo), $trecho), 'o pdf leva ' . $trecho);
}
exigir(str_contains(implode("\n", $b->consultas), "T225_Flag_Cancelada != 'S'"), 'o item cancelado fica fora (EST016.php:393)');

// Moeda estrangeira: na moeda, pela cotação da OC (EST016.php:286-326).
$resposta = Impressao::ordem($contexto($banco(array('SELECT T224_Id, T224_Data_Emissao' => array(array('T224A_D044_Id' => '2', 'T224A_Cotacao_Moeda' => '5', 'D044_Id' => '2', 'D044_Simbolo' => 'US$') + $cabeca)))), '500');
exigir(str_contains($texto($resposta['arquivo']['conteudo'] ?? ''), 'US$ 22,00'), 'o total em dólar');

// As parcelas, com o CFOP que gera contas (1048-1074): existem e somam o total. Consulta que falha recusa.
$contas = static fn (?string $parcelas): array => array('SELECT D006_Flag_Gera_Contas' => array(array('D006_Flag_Gera_Contas' => 'R', 'T224_Valor_Total' => '110', 'parcelas' => $parcelas)));
$falha = static fn (string $trecho): BancoFalso => $banco(array($trecho => static fn (): bool => false));
exigir(Impressao::conferirParcelas($contexto($banco($contas(null))), '500') === Impressao::SEM_PARCELAS, 'sem parcelas');
exigir(Impressao::conferirParcelas($contexto($banco($contas('100'))), '500') === Impressao::PARCELAS, 'parcelas nao somam');
exigir(Impressao::conferirParcelas($contexto($banco($contas('110.00'))), '500') === '', 'parcelas somam o total');
foreach (array('SELECT D006_Flag_Gera_Contas', 'FROM C004 LEFT JOIN D018', 'SELECT T224_Id, T224_Data_Emissao', 'FROM T225 LEFT JOIN D009') as $trecho) {
    exigir((Impressao::ordem($contexto($falha($trecho)), '500')['geral'] ?? '') === Impressao::FALHA, 'consulta que falha nao vira pdf: ' . $trecho);
}

// Pela rota: entrega o arquivo; recusa sem parcelas; 403 sem a C029 171.
$entregas = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-ordemenvio-' . getmypid();
register_shutdown_function(static function () use ($entregas): void {
    @array_map('unlink', glob($entregas . '/*') ?: array());
    @rmdir($entregas);
});
[, $resposta] = pedirJson('est', 'ordens', 'comando/pdf', post: array('chave' => '500'), envio: true, permissoes: array(171), banco: $banco(), entregas: $entregas);
exigir(($resposta['ok'] ?? false) === true && isset($resposta['arquivo']['rota']), 'entrega o pdf: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'ordens', 'comando/pdf', post: array('chave' => '500'), envio: true, permissoes: array(171), banco: $banco($contas(null)), entregas: $entregas);
exigir(($resposta['geral'] ?? '') === Impressao::SEM_PARCELAS, 'recusa sem parcelas: ' . json_encode($resposta));
foreach (array('pdf', 'email', 'whatsapp') as $comando) {
    [$status] = pedirJson('est', 'ordens', 'comando/' . $comando, post: array('chave' => '500'), envio: true, permissoes: array(), banco: $banco(), entregas: $entregas);
    exigir($status === 403, $comando . ' sem a C029 171: ' . $status);
}

// A ficha traz o destinatário e o celular do contato (EST016::montarEmail, EST016.php:115; est016PhoneWhats).
[, $ficha] = pedirJson('est', 'ordens', 'form', 'acaoId=500', permissoes: array(171), banco: $banco());
$comandos = array_column($ficha['comandos'] ?? array(), null, 'nome');
exigir(array_column($comandos['email']['campos'] ?? array(), 'valor', 'id') === array('para' => 'vendas@acme.test', 'assunto' => 'Ordem de Compra Nº 500', 'mensagem' => 'Segue nossa ordem de Compra 500 em anexo.'), 'o e-mail: ' . json_encode($comandos['email'] ?? null));
exigir(($comandos['whatsapp']['campos'][0]['valor'] ?? '') === '+5511999998888', 'o whatsapp: ' . json_encode($comandos['whatsapp'] ?? null));

// E-mail: carteiro falso; o PDF em anexo, o histórico e a T139 com o De da caixa.
$enviado = null;
$carteiro = static function (array $caixa, array $mensagem) use (&$enviado): ?string {
    $enviado = array($caixa, $mensagem);
    return null;
};
$dados = array('para' => 'vendas@acme.test; compras@acme.test', 'assunto' => 'Ordem de Compra Nº 500', 'mensagem' => 'Segue <a> em anexo.');
$b = $banco();
$resposta = Envio::email($contexto($b), '500', $dados, $carteiro);
exigir(($resposta['ok'] ?? false) === true && $enviado !== null, 'envia: ' . json_encode($resposta));
[$caixa, $mensagem] = $enviado;
exigir($caixa['endereco'] === 'ana@fixar.test' && $mensagem['para'] === array('vendas@acme.test', 'compras@acme.test') && str_contains($mensagem['html'], 'Segue &lt;a&gt;')
    && $mensagem['anexos'][0]['nome'] === 'ordem-compra-500.pdf' && str_starts_with($mensagem['anexos'][0]['conteudo'], '%PDF'), 'a mensagem: ' . json_encode(array($mensagem['para'], $mensagem['anexos'][0]['nome'] ?? '')));
$passos = implode("\n", $b->passos);
exigir(str_contains($passos, "'\"ANA\" <ana@fixar.test>', 'vendas@acme.test, compras@acme.test'") && str_contains($passos, 'T139_T224_Id') && str_contains($passos, 'fx_email_envio'), 'grava o enviado: ' . $passos);
exigir(Modelos::de('ordem')?->permissoes() === array(171), 'o modelo da ordem, com a C029 171');

// Recusas: nada sai, nada vai para a T139.
$recusas = array(
    'sem destinatário' => array($banco(), array('para' => '') + $dados, $carteiro, 'para'),
    'sem caixa' => array($banco(array('C007_Email_SMTP_Usuario' => array())), $dados, $carteiro, ''),
    'sem parcelas' => array($banco($contas(null)), $dados, $carteiro, ''),
    'servidor recusa' => array($banco(), $dados, static fn (): ?string => 'recusado', ''),
);
foreach ($recusas as $caso => [$b, $entrada, $quem, $campo]) {
    $enviado = null;
    $resposta = Envio::email($contexto($b), '500', $entrada, $quem);
    exigir(($resposta['ok'] ?? true) === false && ($campo === '' ? ($resposta['geral'] ?? '') !== '' : isset($resposta['erros'][$campo])) && $enviado === null
        && !str_contains(implode("\n", $b->passos), 'INSERT INTO T139'), $caso . ': ' . json_encode($resposta));
}

// Enviado, mas a T139 recusou: diz que saiu, para ninguém mandar de novo.
$b = $banco();
$b->recusar = array('INSERT INTO T139');
$resposta = Envio::email($contexto($b), '500', $dados, $carteiro);
exigir(($resposta['ok'] ?? false) === true && str_contains($resposta['mensagem'], Envio::SEM_REGISTRO), 'enviado sem registro: ' . json_encode($resposta));

// WhatsApp: consulta que falha não vira texto sem item nem De vazio.
foreach (array('fx_oc_itens', 'SELECT C007_Nome FROM C007') as $trecho) {
    $b = $falha($trecho);
    $resposta = Envio::whatsapp($contexto($b), '500', '+5511999998888');
    exigir(($resposta['geral'] ?? '') === Envio::FALHA && $b->passos === array(), 'whatsapp com consulta que falha: ' . $trecho . ' ' . json_encode($resposta));
}

echo "ok\n";
