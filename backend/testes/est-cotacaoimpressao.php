<?php

// Ticket 21, parte 2: imprimir a cotação em PDF (comando da ficha de est/cotacoes).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Contexto;
use Fx\Prog\Est\Cotacoes\Impressao;

// A cotação 700 (fornecedor ACME LTDA) é da empresa 3 (FIXAR PARAFUSOS), com dois itens.
$banco = static fn (array $antes = array()): BancoFalso => array_reduce(array_keys($antes), static fn (BancoFalso $b, string $trecho): BancoFalso => $b->quando($trecho, $antes[$trecho]), new BancoFalso(array(array('existe' => '1'))))
    ->quando('SELECT T218_Id FROM T218 WHERE T218_Id = 700 AND T218_C004_Id = 3', array(array('T218_Id' => '700')))
    ->quando('SELECT D006_Flag_Gera_Contas', array(array('D006_Flag_Gera_Contas' => 'N', 'T218_Valor_Total' => '110', 'parcelas' => null)))
    ->quando('FROM C004 LEFT JOIN D018', array(array('C004_Nome_Empresa' => 'FIXAR PARAFUSOS', 'C004_Cnpj' => '00.000.000/0001-00', 'C004_Observacao_Cotacao' => 'Entregar até as 17h')))
    ->quando('SELECT T218_Id, T218_Data_Emissao', array(array('T218_Id' => '700', 'T218_Data_Emissao' => '2026-12-15', 'T218_Flag_Frete' => '1', 'T218_Valor_Total' => '110',
        'D024_Nome_Empresa' => 'ACME LTDA', 'C007_Primeiro_Nome' => 'ANA', 'T218_Observacao' => "Linha 1\nLinha 2")))
    ->quando('FROM T219 LEFT JOIN D009', array(
        array('T219_Item' => '1', 'T219_Codigo_Produto' => 'P10', 'T219_Descricao_Produto' => 'PARAFUSO', 'T219_Quantidade' => '10', 'T219_Valor_Preco_Sem_Desconto_Unitario' => '10',
            'T219_Valor_Total_Preco' => '100', 'T219_Observacao_Entrega' => '5', 'T219A_Valor_FCP_ST' => '1.5'),
        array('T219_Item' => '2', 'T219_Codigo_Produto' => 'P20', 'T219_Descricao_Produto' => 'PORCA', 'T219_Observacao' => 'urgente', 'T219_Quantidade' => '1', 'T219_Valor_Total_Preco' => '10'),
    ));

// Direto: o PDF, com o nome do legado (form_func-ajax.php:954).
$resposta = Impressao::cotacao(new Contexto(banco: $banco(), empresa: 3, configuracoes: array('exibirMarcaImpressaoCompra' => 'S')), '700');
exigir(($resposta['ok'] ?? false) === true && ($resposta['arquivo']['nome'] ?? '') === 'cotacao-700-FIXAR-ACME.pdf' && ($resposta['arquivo']['tipo'] ?? '') === 'application/pdf'
    && str_starts_with($resposta['arquivo']['conteudo'] ?? '', '%PDF'), 'o pdf: ' . json_encode(array_diff_key($resposta, array('arquivo' => 1)) + array('nome' => $resposta['arquivo']['nome'] ?? '')));

// Com CFOP que gera contas a receber, as parcelas têm de existir e somar o total (973-987).
$contas = static fn (?string $parcelas): BancoFalso => $banco(array('SELECT D006_Flag_Gera_Contas' => array(array('D006_Flag_Gera_Contas' => 'R', 'T218_Valor_Total' => '110', 'parcelas' => $parcelas))));
exigir(Impressao::conferirParcelas(new Contexto(banco: $contas(null), empresa: 3), '700') === Impressao::SEM_PARCELAS, 'sem parcelas');
exigir(Impressao::conferirParcelas(new Contexto(banco: $contas('100'), empresa: 3), '700') === Impressao::PARCELAS, 'parcelas nao somam');
exigir(Impressao::conferirParcelas(new Contexto(banco: $contas('110.00'), empresa: 3), '700') === '', 'parcelas somam o total');

// Pela rota: o comando da ficha entrega o arquivo; recusa sem parcelas; 403 sem a C029 170.
$entregas = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-cotacaoimpressao-' . getmypid();
register_shutdown_function(static function () use ($entregas): void {
    @array_map('unlink', glob($entregas . '/*') ?: array());
    @rmdir($entregas);
});
[$status, $ficha] = pedirJson('est', 'cotacoes', 'form', 'acaoId=700', permissoes: array(170), banco: $banco());
$comando = array_column($ficha['comandos'] ?? array(), null, 'nome')['imprimir'] ?? array();
exigir(($comando['arquivo'] ?? false) === true, 'imprimir na ficha devolve arquivo: ' . json_encode($comando));
[, $resposta] = pedirJson('est', 'cotacoes', 'comando/imprimir', post: array('chave' => '700'), envio: true, permissoes: array(170), banco: $banco(), entregas: $entregas);
exigir(($resposta['ok'] ?? false) === true && isset($resposta['arquivo']['rota']), 'entrega o pdf: ' . json_encode($resposta));
[, $resposta] = pedirJson('est', 'cotacoes', 'comando/imprimir', post: array('chave' => '700'), envio: true, permissoes: array(170), banco: $contas(null), entregas: $entregas);
exigir(($resposta['geral'] ?? '') === Impressao::SEM_PARCELAS, 'recusa sem parcelas: ' . json_encode($resposta));
[$status] = pedirJson('est', 'cotacoes', 'comando/imprimir', post: array('chave' => '700'), envio: true, permissoes: array(), banco: $banco(), entregas: $entregas);
exigir($status === 403, 'imprimir sem a C029 170: ' . $status);

echo "ok\n";
