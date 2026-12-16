<?php

// O módulo de e-mail (docs/adr/0062): a tabela bate com infra/banco/email.sql, os endereços se
// leem do jeito do cadastro, o modelo do orçamento monta o rascunho, o envio confere, manda pelo
// carteiro e registra no histórico (aceito ou recusado), e a tela etc/email confere permissão e
// carteira antes de tudo.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Email\Caixa;
use Fx\Dominio\Email\Enderecos;
use Fx\Dominio\Email\Envio;
use Fx\Dominio\Email\Estrutura;
use Fx\Dominio\Email\Layout;
use Fx\Dominio\Email\Modelos;
use Fx\Dominio\Fiscal\Nfe\EmailDaNota;
use Fx\Dominio\Vendas\EmailDeVenda;
use Fx\Dominio\Vendas\EmailDoOrcamento;
use Fx\Framework\Contexto;
use Fx\Prog\Etc\Email\Tela;

$raiz = dirname(__DIR__, 2);

// --- Estrutura: o mesmo DDL no arquivo da subida do banco e no código, aplicado em toda subida.
$arquivo = (string) file_get_contents($raiz . '/infra/banco/email.sql');
$normal = static fn (string $sql): string => trim((string) preg_replace('/\s+/', ' ', $sql));
foreach (Estrutura::TABELAS as $ddl) {
    exigir(str_contains($normal($arquivo), $normal($ddl) . ';'), 'infra/banco/email.sql tem o mesmo DDL: ' . substr($ddl, 0, 60));
}
exigir(substr_count($arquivo, 'CREATE TABLE') === count(Estrutura::TABELAS), 'nenhuma tabela a mais no arquivo');
foreach (array('docker-compose.yml', 'infra/docker/db/Dockerfile', 'infra/docker/db/subir.sh', 'infra/banco/subir-com-rotinas.sh') as $subida) {
    exigir(str_contains((string) file_get_contents($raiz . '/' . $subida), 'email'), $subida . ' aplica o histórico de e-mails');
}

// --- Endereços como o cadastro guarda.
exigir(Enderecos::ler('Compras@Cliente.test; Ana <ana@cliente.test>, compras@cliente.test') === array('compras@cliente.test', 'ana@cliente.test'), 'lê ; , e Nome <e-mail>, sem repetir');
exigir(Enderecos::invalidos('ok@cliente.test; sem-arroba') === array('sem-arroba'), 'aponta o inválido');

// --- Modelos: um por documento, pela chave.
exigir(Modelos::de('orcamento') instanceof EmailDoOrcamento && Modelos::de('nfe') instanceof EmailDaNota && Modelos::de('T003') === null, 'modelo pela chave');
foreach (Modelos::LISTA as $chave => $classe) {
    exigir((new $classe())->chave() === $chave, $chave . ' responde pela própria chave');
}

// --- O orçamento: rascunho com o contato do documento, resumo e itens.
$documento = array(
    'id' => '174688', 'empresa' => '3', 'cliente' => '56162', 'emissao' => '2026-12-14', 'validade' => '10 DIAS', 'prazo' => '5 DIAS ÚTEIS',
    'oc' => '', 'produtos' => '1200.5', 'desconto' => '0', 'frete' => '35', 'total' => '1235.5', 'condicao' => '28/56',
    'D024_Nome_Empresa' => 'ACME <Indústria> LTDA', 'D024_Nome_Fantasia' => 'ACME', 'D024_E_Mail' => 'geral@acme.test',
    'D013_Nome_Contato' => 'Ana', 'D013_E_Mail' => 'Ana <ana@acme.test>', 'C004_Nome_Empresa' => 'FIXAR INDUSTRIAL LTDA', 'C004_Nome_Abreviado' => 'FIXAR',
    'Vendedor' => 'BRUNO',
);
$caixaDoUsuario = array(
    'C007_Email' => 'Bruno@Fixar.test', 'C007_Primeiro_Nome' => 'Bruno', 'C007_Email_SMTP_Usuario' => '', 'C007_Email_SMTP_Senha' => 'x',
    'C007_Email_SMTP_Servidor' => 'smtp.hostinger.com', 'C007_Email_SMTP_Porta' => '465', 'C007_Email_SMTP_Seguranca' => '1',
    'C007_Email_Assinatura' => '<p>Bruno · Vendas</p>',
);
$novoBanco = static fn (array $caixa = array()): BancoFalso => (new BancoFalso())
    ->quando('FROM T003', array($documento))
    ->quando('FROM T004', array(
        array('codigo' => 'I02103', 'descricao' => 'PARAFUSO 1/4', 'unidade' => 'UN', 'quantidade' => '100.0000', 'unitario' => '2.5', 'total' => '250'),
        array('codigo' => 'I02104', 'descricao' => 'PORCA', 'unidade' => 'CX', 'quantidade' => '2.5000', 'unitario' => '380.2', 'total' => '950.5'),
    ))
    ->quando('FROM C007 WHERE C007_Id', $caixa === array() ? array() : array($caixa))
    ->quando('FROM fx_email_envio', array());
$contexto = static fn (BancoFalso $banco, array $permissoes = array(14)): Contexto => new Contexto(banco: $banco, permissoes: $permissoes, empresa: 3, usuario: 236);

$modelo = new EmailDoOrcamento();
$rascunho = $modelo->rascunho($contexto($novoBanco()), 174688);
exigir(is_array($rascunho), 'rascunho do orçamento: ' . json_encode($rascunho));
exigir($rascunho['para'] === array('ana@acme.test') && $rascunho['documento'] === 'VEN 174688' && $rascunho['assunto'] === 'Orçamento 174688 - FIXAR', 'contato do documento, código e assunto: ' . json_encode($rascunho));
exigir(str_starts_with($rascunho['texto'], "Ana,\n\nSegue o orçamento 174688"), 'texto padrão com a saudação ao contato');
exigir(count($rascunho['itens']['linhas']) === 2 && $rascunho['itens']['linhas'][1][3] === '2,5' && $rascunho['itens']['linhas'][1][5] === 'R$ 950,50', 'itens formatados: ' . json_encode($rascunho['itens']));
$rotulos = array_column($rascunho['resumo'], 'valor', 'rotulo');
exigir($rotulos['Total'] === 'R$ 1.235,50' && $rotulos['Frete'] === 'R$ 35,00' && !isset($rotulos['Desconto']) && $rotulos['Condição de pagamento'] === '28/56', 'resumo sem o desconto zerado: ' . json_encode($rotulos));
exigir(!class_exists(EmailDeVenda::PDF) ? $rascunho['avisos'] === array(EmailDeVenda::SEM_PDF) && $rascunho['anexos'] === array() : true, 'sem a classe do PDF, avisa e não anexa');
exigir($modelo->rascunho(new Contexto(banco: $novoBanco(), empresa: 9, usuario: 236), 174688) === EmailDeVenda::NAO_ACHADO, 'documento de outra empresa não abre');

// --- Layout: tudo escapado, número à direita, assinatura como a pessoa gravou.
$html = Layout::html($rascunho, "Olá <b>Ana</b>\n\nSegundo parágrafo", '<p>Bruno · Vendas</p>');
exigir(str_contains($html, 'ACME &lt;Indústria&gt; LTDA') && str_contains($html, 'Olá &lt;b&gt;Ana&lt;/b&gt;') && substr_count($html, '<p style="margin:0 0 12px;">') === 2, 'texto e dados escapados, em parágrafos');
exigir(str_contains($html, '>VEN 174688<') && str_contains($html, 'align="right"') && str_contains($html, '<p>Bruno · Vendas</p>'), 'código, números à direita e assinatura');
exigir(!str_contains($html, 'var(--'), 'sem variável de CSS: o cliente de e-mail não lê');
$texto = Layout::texto($rascunho, 'Olá', '<p>Bruno<br>Vendas</p>');
exigir(str_contains($texto, 'Total: R$ 1.235,50') && str_ends_with($texto, "Bruno\nVendas"), 'versão em texto: ' . $texto);

// --- Envio.
$enviados = array();
$carteiro = static function (array $caixa, array $mensagem) use (&$enviados): ?string {
    $enviados[] = array($caixa, $mensagem);
    return null;
};
// Sem caixa: nem tenta.
$banco = $novoBanco();
$r = Envio::enviar($contexto($banco), $modelo, 174688, null, $carteiro);
exigir($r === array('ok' => false, 'geral' => Caixa::SEM_CAIXA) && $enviados === array(), 'sem caixa: ' . json_encode($r));
// Endereço ruim e assunto vazio: erro no campo, nada sai.
$banco = $novoBanco($caixaDoUsuario);
$r = Envio::enviar($contexto($banco), $modelo, 174688, array('para' => 'ana@acme.test; lixo', 'cc' => '', 'cco' => '', 'assunto' => ' ', 'texto' => 'x'), $carteiro);
exigir($r['ok'] === false && $r['erros'] === array('para' => Envio::INVALIDO . 'lixo', 'assunto' => Envio::SEM_ASSUNTO) && $enviados === array(), 'erros por campo: ' . json_encode($r));
$r = Envio::enviar($contexto($banco), $modelo, 174688, array('para' => '', 'assunto' => 'A', 'texto' => ''), $carteiro);
exigir(($r['erros']['para'] ?? '') === Envio::SEM_PARA, 'sem destinatário');
// Aceito: a caixa do usuário em SSL, o cc sem repetir o para, o histórico gravado.
$r = Envio::enviar($contexto($banco), $modelo, 174688, array('para' => 'ana@acme.test', 'cc' => 'ana@acme.test; compras@acme.test', 'cco' => 'bruno@fixar.test',
    'assunto' => 'Seu orçamento', 'texto' => 'Bom dia'), $carteiro);
exigir($r['ok'] === true && $r['mensagem'] === 'Orçamento 174688: e-mail enviado para ana@acme.test.', 'enviado: ' . json_encode($r));
[$caixa, $mensagem] = $enviados[0];
exigir($caixa['endereco'] === 'bruno@fixar.test' && $caixa['seguranca'] === 'ssl' && $caixa['usuario'] === 'bruno@fixar.test', 'caixa do usuário na Hostinger: ' . json_encode($caixa));
exigir($mensagem['cc'] === array('compras@acme.test') && $mensagem['cco'] === array('bruno@fixar.test') && $mensagem['assunto'] === 'Seu orçamento', 'cópias e assunto da janela');
exigir(str_contains($mensagem['html'], 'Bom dia') && str_contains($mensagem['html'], 'Bruno · Vendas') && str_contains($mensagem['texto'], 'Bom dia'), 'corpo com texto e assinatura');
$insercao = implode("\n", array_filter($banco->passos, static fn (string $sql): bool => str_contains($sql, 'INSERT INTO fx_email_envio')));
exigir(str_contains($insercao, "'orcamento', '174688', 'VEN 174688', 'bruno@fixar.test', 'ana@acme.test'") && str_contains($insercao, "'Bom dia', '', '1', ''"), 'histórico do aceito: ' . $insercao);
// Recusado pelo servidor: volta o motivo e também fica no histórico.
$banco = $novoBanco($caixaDoUsuario);
$r = Envio::enviar($contexto($banco), $modelo, 174688, null, static fn (): ?string => 'SMTP Error: Could not authenticate.');
exigir($r === array('ok' => false, 'geral' => Envio::NAO_SAIU . 'SMTP Error: Could not authenticate.'), 'recusa volta: ' . json_encode($r));
$insercao = implode("\n", array_filter($banco->passos, static fn (string $sql): bool => str_contains($sql, 'INSERT INTO fx_email_envio')));
exigir(str_contains($insercao, "'0', 'SMTP Error: Could not authenticate.'"), 'histórico da recusa: ' . $insercao);
// A tabela ainda não existe: cria e grava.
Estrutura::esquecer();
$banco = $novoBanco($caixaDoUsuario);
$banco->recusar = array('INSERT INTO fx_email_envio');
$r = Envio::enviar($contexto($banco), $modelo, 174688, null, $carteiro);
exigir($r['ok'] === true && str_contains(implode("\n", $banco->passos), 'CREATE TABLE IF NOT EXISTS fx_email_envio'), 'sem a tabela, cria; o envio segue');

// --- Tela etc/email.
$tela = new Tela();
$semPermissao = $tela->consulta('rascunho', $contexto($novoBanco($caixaDoUsuario), array()), array('modelo' => 'orcamento', 'id' => '174688'));
exigir($semPermissao === array('erro' => Tela::SEM_PERMISSAO), 'sem a C029 do documento: ' . json_encode($semPermissao));
exigir($tela->consulta('rascunho', $contexto($novoBanco()), array('modelo' => 'T003', 'id' => '1')) === array('erro' => Tela::SEM_MODELO), 'modelo desconhecido');
exigir($tela->consulta('rascunho', $contexto($novoBanco()), array('modelo' => 'orcamento', 'id' => '1 OR 1')) === array('erro' => Tela::SEM_MODELO), 'id só número');
$aberto = $tela->consulta('rascunho', $contexto($novoBanco($caixaDoUsuario)), array('modelo' => 'orcamento', 'id' => '174688'));
exigir(($aberto['para'] ?? '') === 'ana@acme.test' && ($aberto['remetente']['endereco'] ?? '') === 'bruno@fixar.test' && $aberto['semCaixa'] === '' && $aberto['historico'] === array(), 'rascunho da janela: ' . json_encode($aberto));
$semCaixa = $tela->consulta('rascunho', $contexto($novoBanco()), array('modelo' => 'orcamento', 'id' => '174688'));
exigir($semCaixa['remetente'] === null && $semCaixa['semCaixa'] === Tela::SEM_CAIXA, 'sem caixa a janela avisa');
$previa = $tela->consulta('previa', $contexto($novoBanco($caixaDoUsuario)), array('modelo' => 'orcamento', 'id' => '174688', 'texto' => 'Prévia <x>'));
exigir(str_contains($previa['html'] ?? '', 'Prévia &lt;x&gt;'), 'prévia com o texto da janela');
// Vendedor de fato fora da carteira: não abre nem envia.
$vendedor = (new BancoFalso())
    ->quando('SELECT C007_Flag_Vendedor', array(array('C007_Flag_Vendedor' => 'V')))
    ->quando('SELECT D024_C007_Vendedor_Interno', array(array('D024_C007_Vendedor_Interno' => '999')))
    ->quando('FROM T003', array($documento))
    ->quando('FROM T004', array());
exigir($tela->comando('enviar', $contexto($vendedor), array('modelo' => 'orcamento', 'id' => '174688')) === array('ok' => false, 'geral' => \Fx\Prog\Ven\Crm\Carteira::FORA), 'fora da carteira');
$feito = $tela->comando('enviar', $contexto($novoBanco($caixaDoUsuario)), array('modelo' => 'orcamento', 'id' => '174688', 'para' => 'ana@acme.test', 'assunto' => '', 'texto' => 'B'));
exigir($feito === array('ok' => false, 'erros' => array('assunto' => Envio::SEM_ASSUNTO)), 'pela tela, o erro do campo volta como na gravação: ' . json_encode($feito));

// --- Com o PDF do orçamento (Fx\Dominio\Vendas\Pdf): vai em anexo, sem aviso. O falso só entra
// enquanto a classe de verdade não existe.
if (!class_exists(EmailDeVenda::PDF)) {
    eval('namespace Fx\\Dominio\\Vendas; final class Pdf { public static array $pedidos = array();'
        . ' public static function orcamento($banco, int $id, string $dados = "", string $quem = ""): array|string {'
        . ' self::$pedidos[] = array($id, $dados, $quem); return array("nome" => "Orçamento " . $id . ".pdf", "conteudo" => "%PDF falso"); } }');
    $enviados = array();
    $banco = $novoBanco($caixaDoUsuario);
    $comPdf = $modelo->rascunho($contexto($banco), 174688);
    exigir($comPdf['anexos'] === array('Orçamento 174688.pdf') && $comPdf['avisos'] === array() && str_contains($comPdf['texto'], 'com o PDF em anexo'), 'com o PDF, o rascunho anuncia o anexo');
    $r = Envio::enviar(new Contexto(banco: $banco, permissoes: array(14), empresa: 3, usuario: 236, dados: '/dados/fixar'), $modelo, 174688, null, $carteiro);
    exigir($r['ok'] === true && $enviados[0][1]['anexos'] === array(array('nome' => 'Orçamento 174688.pdf', 'conteudo' => '%PDF falso', 'tipo' => 'application/pdf')), 'o PDF vai anexado: ' . json_encode($r));
    exigir(\Fx\Dominio\Vendas\Pdf::$pedidos === array(array(174688, '/dados/fixar', 'Bruno')), 'o PDF recebe a pasta da base e quem enviou: ' . json_encode(\Fx\Dominio\Vendas\Pdf::$pedidos));
}

echo "ok\n";
