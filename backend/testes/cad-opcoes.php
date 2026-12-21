<?php

// Configuração > Opções (legado cad058): tela livre sobre a C031 da empresa atual, uma seção por
// assunto. Este arquivo cobre Geral, Cadastros e Interface (ticket 05 de .scratch/configuracao).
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
    ))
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
exigir($secoes($r) === array('Geral', 'Cadastros', 'Interface'), 'com a 185, as seções deste ticket: ' . json_encode($secoes($r)));
[, $r63] = pedirJson('cad', 'opcoes', 'consulta/opcoes', permissoes: array(), banco: $c031(), usuario: 63);
exigir($secoes($r63) === array('Geral', 'Cadastros', 'Interface'), 'a conta 63 vê tudo');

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

echo "ok\n";
