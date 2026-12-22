<?php

// Configuração > Opções (legado cad058): tela livre sobre a C031 da empresa atual, uma seção por
// assunto. Cobre Geral, Cadastros e Interface (ticket 05 de .scratch/configuracao) e Vendas,
// Estoque e Financeiro (ticket 06) e Comex, MDF-e, SPED e Jobs (ticket 07).
//
//  GET  consulta/opcoes/    as seções que a pessoa vê, cada chave com valor, padrão, explicação e destaque
//  POST comando/gravar/     secao + valores[chave]: grava só as chaves da seção, só na empresa atual
//  POST comando/padrao/     chave: volta a chave ao C031_Valor_Padrao

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Cad\Opcoes\Tela;

$c031 = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM C031', array(
        array('C031_Campo' => 'usarDescontoProdutos', 'C031_Valor' => 'S', 'C031_Valor_Padrao' => 'N', 'C031_Observacao' => 'Libera o desconto por produto no pedido.'),
        array('C031_Campo' => 'campoNomeEmpresa', 'C031_Valor' => 'fantasia', 'C031_Valor_Padrao' => 'fantasia', 'C031_Observacao' => ''),
        array('C031_Campo' => 'NFe_Email_SMTP_Senha', 'C031_Valor' => 'segredo123', 'C031_Valor_Padrao' => '', 'C031_Observacao' => ''),
        array('C031_Campo' => 'grupoSTContasPagar', 'C031_Valor' => '4', 'C031_Valor_Padrao' => '', 'C031_Observacao' => ''),
        array('C031_Campo' => 'contaSTContasPagar', 'C031_Valor' => '77', 'C031_Valor_Padrao' => '', 'C031_Observacao' => ''),
        array('C031_Campo' => 'codigoClienteCupomFiscal', 'C031_Valor' => '10', 'C031_Valor_Padrao' => '', 'C031_Observacao' => ''),
        array('C031_Campo' => 'duimpClientSecretProducao', 'C031_Valor' => 'segredoDuimp', 'C031_Valor_Padrao' => '', 'C031_Observacao' => ''),
        array('C031_Campo' => 'numeroMaxParcelas', 'C031_Valor' => '6', 'C031_Valor_Padrao' => '6', 'C031_Observacao' => ''),
        array('C031_Campo' => 'numeroParcelasPadrao', 'C031_Valor' => '1', 'C031_Valor_Padrao' => '1', 'C031_Observacao' => ''),
    ))
    ->quando('FROM D032', array(array('D032_Id' => '4', 'D032_Descricao' => 'Impostos'), array('D032_Id' => '5', 'D032_Descricao' => 'Fretes')))
    ->quando('FROM D014', static fn (string $sql): array => str_contains($sql, "D014_D032_Id = '5'")
        ? array(array('D014_Id' => '90', 'D014_SubConta' => 'Frete sobre venda'))
        : array(array('D014_Id' => '78', 'D014_SubConta' => 'ICMS ST')))
    ->quando('FROM D024', static fn (string $sql): array => str_contains($sql, "D024_Id = '10'") ? array(array('texto' => '10 - Consumidor final')) : array())
    ->quando('FROM C007', array(array('C007_Tamanho_Fonte_Sistema' => '13')));
$secoes = static fn (array $r): array => array_column($r['secoes'] ?? array(), 'rotulo');
$campos = static function (array $r, string $secao): array {
    $lista = array();
    foreach ($r['secoes'] ?? array() as $s) {
        if ($s['id'] !== $secao) {
            continue;
        }
        foreach ($s['grupos'] as $grupo) {
            foreach ($grupo['campos'] as $campo) {
                $lista[$campo['campo']] = $campo + array('grupo' => $grupo['rotulo']);
            }
        }
    }
    return $lista;
};

// Sem a C029 185 (e fora da conta 63) só Interface aparece, como no cad058 (tab.php:14-28).
[$status, $r] = pedirJson('cad', 'opcoes', 'consulta/opcoes', permissoes: array(), banco: $c031());
exigir($status === 200 && $secoes($r) === array('Interface'), 'sem a 185 só Interface: ' . json_encode($secoes($r)));
[, $r] = pedirJson('cad', 'opcoes', 'consulta/opcoes', permissoes: array(185), banco: $c031());
$todas = array('Geral', 'Cadastros', 'Vendas', 'Estoque', 'Financeiro', 'Comex', 'MDF-e', 'SPED', 'Jobs', 'Interface');
exigir($secoes($r) === $todas, 'com a 185, as seções na ordem das abas do cad058: ' . json_encode($secoes($r)));
[, $r63] = pedirJson('cad', 'opcoes', 'consulta/opcoes', permissoes: array(), banco: $c031(), usuario: 63);
exigir($secoes($r63) === $todas, 'a conta 63 vê tudo');

// A explicação vem da C031_Observacao e o destaque do C031_Valor diferente do padrão (form.php:163-178).
$geral = $campos($r, 'geral');
$desconto = $geral['usarDescontoProdutos'] ?? array();
exigir(($desconto['valor'] ?? null) === 'S' && ($desconto['padrao'] ?? null) === 'N' && ($desconto['alterada'] ?? null) === true && ($desconto['explicacao'] ?? '') === 'Libera o desconto por produto no pedido.', 'a opção mostra valor, padrão, explicação e destaque: ' . json_encode($desconto));
exigir(($geral['campoNomeEmpresa']['alterada'] ?? null) === false, 'igual ao padrão não fica destacada');
exigir(($desconto['opcoes'] ?? null) === array(array('valor' => 'S', 'rotulo' => 'Sim'), array('valor' => 'N', 'rotulo' => 'Não')), 'as opções da escolha, na ordem do legado');
exigir(!isset($geral['tipoSistema']) && isset($campos($r63, 'geral')['tipoSistema']), 'tipoSistema, usarSenhaRootPadrao e alertasSqlLentos só para a conta 63 (form.php:145)');
exigir(!isset($campos($r, 'cadastros')['precoTabelado']) && isset($campos($r, 'cadastros')['tipoCusto']), 'o que o form_editor esconde fica fora');
exigir(($campos($r, 'interface')['C007_Tamanho_Fonte_Sistema']['valor'] ?? null) === '13', 'Interface é o tamanho da fonte de quem está na sessão (C007)');

// Gravar: só as chaves da seção enviada, só da empresa atual (3); a chave de outra seção não vai.
[, $ok, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'geral', 'valores' => array('usarDescontoProdutos' => 'N', 'tipoCusto' => 'X', 'alertasSqlLentos' => '9')), envio: true, permissoes: array(185), banco: $c031());
$updates = array_values(array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'UPDATE')));
exigir(($ok['ok'] ?? null) === true && $updates === array("UPDATE C031 SET C031_Valor = 'N' WHERE C031_C004_Id = '3' AND C031_Campo = 'usarDescontoProdutos'"), 'grava só a chave da seção, na empresa atual: ' . json_encode($banco->passos));
exigir(str_contains((string) ($ok['aviso'] ?? ''), 'Hardness'), 'avisa quando o Hardness passa a usar: ' . json_encode($ok));
[, $recusa, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'geral', 'valores' => array('usarDescontoProdutos' => 'talvez')), envio: true, permissoes: array(185), banco: $c031());
exigir(isset($recusa['erros']['usarDescontoProdutos']) && $banco->passos === array(), 'valor fora das opções é recusado sem gravar: ' . json_encode($recusa));
[, $recusa, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'geral', 'valores' => array('usarDescontoProdutos' => 'N')), envio: true, permissoes: array(), banco: $c031());
exigir(($recusa['ok'] ?? null) === false && $banco->passos === array(), 'sem a 185 não grava Geral');
[, $ok, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'cadastros', 'valores' => array('ticketMedioClienteClasseA' => '1.234,50')), envio: true, permissoes: array(185), banco: $c031());
exigir(str_contains(implode(' ', $banco->passos), "C031_Valor = '1234.50'"), 'o valor grava com ponto decimal, como o gCorrigeNumeroInverte: ' . json_encode($banco->passos));

[, $recusa, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'geral', 'valores' => array('tipoCusto' => 'X')), envio: true, permissoes: array(185), banco: $c031());
exigir(($recusa['geral'] ?? '') === Tela::NADA && $banco->passos === array(), 'sem chave da seção não diz que gravou');

// Interface grava no usuário da sessão, sem a 185.
[, $ok, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'interface', 'valores' => array('C007_Tamanho_Fonte_Sistema' => '14')), envio: true, permissoes: array(), banco: $c031());
exigir(($ok['ok'] ?? null) === true && in_array("UPDATE C007 SET C007_Tamanho_Fonte_Sistema = '14' WHERE C007_Id = '7'", $banco->passos, true), 'Interface grava a fonte de quem está na sessão: ' . json_encode($banco->passos));

// Voltar ao padrão.
[, $ok, $banco] = pedirJson('cad', 'opcoes', 'comando/padrao', post: array('chave' => 'usarDescontoProdutos'), envio: true, permissoes: array(185), banco: $c031());
exigir(($ok['ok'] ?? null) === true && in_array("UPDATE C031 SET C031_Valor = C031_Valor_Padrao WHERE C031_C004_Id = '3' AND C031_Campo = 'usarDescontoProdutos'", $banco->passos, true), 'volta a chave ao padrão, na empresa atual: ' . json_encode($banco->passos));
[, $recusa, $banco] = pedirJson('cad', 'opcoes', 'comando/padrao', post: array('chave' => 'tipoSistema'), envio: true, permissoes: array(185), banco: $c031());
exigir(($recusa['ok'] ?? null) === false && $banco->passos === array(), 'chave que a pessoa não vê não volta ao padrão');
[, $recusa, $banco] = pedirJson('cad', 'opcoes', 'comando/padrao', post: array('chave' => 'chaveQueNaoExiste'), envio: true, permissoes: array(185), banco: $c031());
exigir(($recusa['geral'] ?? '') === Tela::SEM_CHAVE && $banco->passos === array(), 'chave fora da definição não grava');

// Ticket 06: uma chave de cada seção grava na C031 da empresa atual.
foreach (array('vendas' => array('exibirLimitesOrcamentoPedido', 'S'), 'estoque' => array('usarDescontoProdutosCompras', 'N'), 'financeiro' => array('verificarSaldoConta', 'S')) as $secao => [$chave, $valor]) {
    [, $ok, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => $secao, 'valores' => array($chave => $valor)), envio: true, permissoes: array(185), banco: $c031());
    exigir(($ok['ok'] ?? null) === true && in_array("UPDATE C031 SET C031_Valor = '{$valor}' WHERE C031_C004_Id = '3' AND C031_Campo = '{$chave}'", $banco->passos, true), "{$secao} grava {$chave} na C031 certa: " . json_encode(array($ok, $banco->passos)));
}

// As alçadas do vendedor saem do laço do cad058 (form.php:661-668), com número no rótulo e ponto decimal.
$vendas = $campos($r, 'vendas');
exigir(($vendas['alcadaVenda_valorInicial10']['rotulo'] ?? '') === 'Valor inicial 10' && ($vendas['alcadaVenda_valorInicial10']['tipo'] ?? '') === 'valor', 'as dez faixas da alçada: ' . json_encode($vendas['alcadaVenda_valorInicial10'] ?? null));
[, $ok, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'vendas', 'valores' => array('alcadaVenda_valorFinal01' => '2.500,00')), envio: true, permissoes: array(185), banco: $c031());
exigir(str_contains(implode(' ', $banco->passos), "C031_Valor = '2500.00'"), 'a alçada grava com ponto decimal: ' . json_encode($banco->passos));

// A escolha da base traz as opções da tabela, com a vazia primeiro; a conta segue o grupo.
exigir(($vendas['grupoSTContasPagar']['opcoes'] ?? null) === array(array('valor' => '0', 'rotulo' => '...'), array('valor' => '4', 'rotulo' => 'Impostos'), array('valor' => '5', 'rotulo' => 'Fretes')), 'o grupo vem da D032: ' . json_encode($vendas['grupoSTContasPagar'] ?? null));
exigir(($vendas['contaSTContasPagar']['depende'] ?? '') === 'grupoSTContasPagar' && array_column($vendas['contaSTContasPagar']['opcoes'], 'valor') === array('0', '78'), 'a conta lista as do grupo guardado');
[, $escolhas] = pedirJson('cad', 'opcoes', 'consulta/escolhas', 'chave=contaSTContasPagar&de=5', permissoes: array(185), banco: $c031());
exigir(array_column($escolhas['opcoes'] ?? array(), 'rotulo') === array('...', 'Frete sobre venda'), 'a conta de outro grupo: ' . json_encode($escolhas));
[, $recusa, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'vendas', 'valores' => array('grupoSTContasPagar' => '5', 'contaSTContasPagar' => '78')), envio: true, permissoes: array(185), banco: $c031());
exigir(isset($recusa['erros']['contaSTContasPagar']) && $banco->passos === array(), 'a conta é conferida contra o grupo enviado: ' . json_encode($recusa));
[, $ok, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'vendas', 'valores' => array('grupoSTContasPagar' => '4', 'contaSTContasPagar' => '77')), envio: true, permissoes: array(185), banco: $c031());
exigir(($ok['ok'] ?? null) === true, 'o valor já guardado passa, mesmo fora das opções de hoje: ' . json_encode($ok));

// O servidor da caixa da NF-e vem do ambiente (ADR 0070): a seção não o pede nem o grava.
exigir(isset($vendas['NFe_Email']) && array_intersect(array('NFe_Email_SMTP_Servidor', 'NFe_Email_SMTP_Porta', 'NFe_Email_SMTP_Seguranca'), array_keys($vendas)) === array(), 'a caixa da NF-e não pede servidor: ' . json_encode(array_keys($vendas)));
[, , $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'vendas', 'valores' => array('NFe_Email_SMTP_Servidor' => 'smtp.outro.test', 'exibirLimitesOrcamentoPedido' => 'N')), envio: true, permissoes: array(185), banco: $c031());
exigir(!str_contains(implode(' ', $banco->passos), 'NFe_Email_SMTP_Servidor'), 'o servidor enviado não grava: ' . json_encode($banco->passos));

// A senha do SMTP nunca volta, e vazia mantém a guardada.
exigir(array_key_exists('valor', $vendas['NFe_Email_SMTP_Senha'] ?? array()) && $vendas['NFe_Email_SMTP_Senha']['valor'] === null && ($vendas['NFe_Email_SMTP_Senha']['definida'] ?? null) === true && !str_contains(json_encode($r), 'segredo123'), 'a senha guardada não sai na consulta');
[, $ok, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'vendas', 'valores' => array('NFe_Email_SMTP_Senha' => '', 'exibirLimitesOrcamentoPedido' => 'N')), envio: true, permissoes: array(185), banco: $c031());
exigir(($ok['ok'] ?? null) === true && !str_contains(implode(' ', $banco->passos), 'NFe_Email_SMTP_Senha') && str_contains(implode(' ', $banco->passos), 'exibirLimitesOrcamentoPedido'), 'a senha vazia não grava, o resto grava');
[, $ok, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'vendas', 'valores' => array('NFe_Email_SMTP_Senha' => 'nova')), envio: true, permissoes: array(185), banco: $c031());
exigir(in_array("UPDATE C031 SET C031_Valor = 'nova' WHERE C031_C004_Id = '3' AND C031_Campo = 'NFe_Email_SMTP_Senha'", $banco->passos, true), 'a senha nova grava');

// A busca do cliente do cupom mostra o nome e recusa cadastro que não existe.
exigir(($vendas['codigoClienteCupomFiscal']['busca'] ?? '') === 'cad/clientes' && ($vendas['codigoClienteCupomFiscal']['texto'] ?? '') === '10 - Consumidor final', 'a busca traz a tela e o nome: ' . json_encode($vendas['codigoClienteCupomFiscal'] ?? null));
[, $recusa, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'vendas', 'valores' => array('codigoClienteCupomFiscal' => '999')), envio: true, permissoes: array(185), banco: $c031());
exigir(($recusa['erros']['codigoClienteCupomFiscal'] ?? '') === Tela::SEM_CADASTRO && $banco->passos === array(), 'cadastro inexistente é recusado');
[, , $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'estoque', 'valores' => array('fornecedorPadraoCotacao' => '10')), envio: true, permissoes: array(185), banco: $c031());
exigir(str_contains($banco->ultima("D024_Id = '10'"), "D024_Flag_Ativo = 'S'"), 'o fornecedor da cotação precisa estar ativo');

// Sem a SMT012 na base, os motivos de parada somem, como no cad058 (form.php:1786-1791).
$estoque = $campos($r, 'estoque');
exigir(!isset($estoque['motivoParadaIntervalo']) && isset($estoque['locacaoPadraoProducao']), 'sem a SMT012 os motivos de parada ficam fora');
[, $comTabela] = pedirJson('cad', 'opcoes', 'consulta/opcoes', permissoes: array(185), banco: $c031()->quando('SHOW TABLES', array(array('t' => 'SMT012'))));
exigir(isset($campos($comTabela, 'estoque')['motivoParadaIntervalo']), 'com a SMT012 eles aparecem');

// Financeiro: parcelas padrão abaixo do máximo (form.php:2608).
[, $recusa, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'financeiro', 'valores' => array('numeroParcelasPadrao' => '6')), envio: true, permissoes: array(185), banco: $c031());
exigir(($recusa['erros']['numeroParcelasPadrao'] ?? '') === Tela::PARCELAS && $banco->passos === array(), 'parcelas padrão igual ao máximo é recusada: ' . json_encode($recusa));
[, $recusa] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'financeiro', 'valores' => array('numeroMaxParcelas' => '1')), envio: true, permissoes: array(185), banco: $c031());
exigir(($recusa['erros']['numeroMaxParcelas'] ?? '') === Tela::PARCELAS, 'o erro cai no campo enviado');
[, $ok] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'financeiro', 'valores' => array('verificarSaldoConta' => 'N')), envio: true, permissoes: array(185), banco: (new BancoFalso())->quando('FROM C031', array(array('C031_Campo' => 'numeroMaxParcelas', 'C031_Valor' => '1'), array('C031_Campo' => 'numeroParcelasPadrao', 'C031_Valor' => '5'))));
exigir(($ok['ok'] ?? null) === true, 'um par antigo fora da regra não trava outra chave do Financeiro: ' . json_encode($ok));

// Ticket 07: uma chave de cada seção grava na C031 da empresa atual; Integração fica fora, a Fixar não usa nenhuma.
foreach (array('comex' => array('modeloCalculosDI', '2'), 'mdfe' => array('habilitarInfoNotasObs', 'S'), 'sped' => array('PerfilSPEDFiscal', 'B'), 'jobs' => array('venceOrcamento', 'N')) as $secao => [$chave, $valor]) {
    [, $ok, $banco] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => $secao, 'valores' => array($chave => $valor)), envio: true, permissoes: array(185), banco: $c031());
    exigir(($ok['ok'] ?? null) === true && in_array("UPDATE C031 SET C031_Valor = '{$valor}' WHERE C031_C004_Id = '3' AND C031_Campo = '{$chave}'", $banco->passos, true), "{$secao} grava {$chave} na C031 certa: " . json_encode(array($ok, $banco->passos)));
}
[, $recusa] = pedirJson('cad', 'opcoes', 'comando/gravar', post: array('secao' => 'integracao', 'valores' => array('meliClientId' => 'x')), envio: true, permissoes: array(185), banco: $c031());
exigir(($recusa['geral'] ?? '') === Tela::SEM_SECAO, 'Integração fica sem tela');

// Comex: as contas da DI seguem o grupo, o fornecedor é busca, e o Client Secret da Duimp não sai.
$comex = $campos($r, 'comex');
exigir(($comex['contaXmlContasPagarIPI']['depende'] ?? '') === 'grupoXmlContasPagarDi' && ($comex['contaXmlContasPagarIPI']['rotulo'] ?? '') === 'Conta do IPI', 'as contas da DI: ' . json_encode($comex['contaXmlContasPagarIPI'] ?? null));
exigir(($comex['fornecedorXmlContasPagar']['busca'] ?? '') === 'cad/fornecedores' && ($comex['duimpClientIdProducao']['tipo'] ?? '') === 'texto', 'fornecedor e Client ID da Duimp');
exigir(($comex['duimpClientSecretProducao']['definida'] ?? null) === true && !str_contains(json_encode($r), 'segredoDuimp'), 'o Client Secret da Duimp não sai na consulta');

echo "ok\n";
