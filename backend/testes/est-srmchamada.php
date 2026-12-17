<?php

// A nota, a cotação e a OC abrem o S.R.M. do fornecedor (est004/outro.php:51, est015/outro.php:83, est016/outro.php:82).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Json\Desenho;
use Fx\Prog\Est\Srm\Chamada;

/** @param array<string, mixed> $fornecedor */
function bancoDaChamada(array $fornecedor): BancoFalso
{
    return (new BancoFalso(array(array('1' => '1'))))->quando('fx_srm_chamada', array($fornecedor));
}

/** @return array<string, string> */
function fornecedorDaChamada(string $id, string $nome): array
{
    return array(
        'T013_D024_Id' => $id, 'T218_D024_Id' => $id, 'T224_D024_Id' => $id, 'D024_Nome_Empresa' => $nome,
    );
}

/** @param list<int> $permissoes */
function abreOFornecedor(string $tela, int $c029, string $coluna, array $permissoes): void
{
    $banco = bancoDaChamada(fornecedorDaChamada('55', 'ACO FORTE'));
    [$status, $ficha] = pedirJson('est', $tela, 'form', 'acaoId=900', permissoes: array_merge($permissoes, array(181)), banco: $banco);
    $comando = array_column($ficha['comandos'] ?? array(), null, 'nome')['srm'] ?? array();
    exigir($status === 200 && ($comando['rotulo'] ?? '') === 'S.R.M.' && ($comando['permitido']['permitido'] ?? false) === true, $tela . ' oferece o S.R.M.: ' . json_encode($comando));

    [, $ficha] = pedirJson('est', $tela, 'form', 'acaoId=900', permissoes: $permissoes, banco: bancoDaChamada(array()));
    $comando = array_column($ficha['comandos'] ?? array(), null, 'nome')['srm'] ?? array();
    exigir(($comando['permitido']['permitido'] ?? true) === false && ($comando['permitido']['motivo'] ?? '') === Desenho::SEM_PERMISSAO_DO_COMANDO, $tela . ' esconde o S.R.M. sem a 181: ' . json_encode($comando));

    [$status] = pedirJson('est', $tela, 'comando/srm', post: array('chave' => '900'), envio: true, permissoes: array(181));
    exigir($status === 403, $tela . ' sem a ' . $c029 . ' nao abre: ' . $status);

    [$status, $resposta] = pedirJson('est', $tela, 'comando/srm', post: array('chave' => '900'), envio: true, permissoes: $permissoes, banco: bancoDaChamada(fornecedorDaChamada('55', 'ACO FORTE')));
    exigir($status === 200 && ($resposta['ok'] ?? true) === false && ($resposta['geral'] ?? '') === Desenho::SEM_PERMISSAO_DO_COMANDO, $tela . ' recusa sem a 181: ' . json_encode($resposta));

    [$status, $resposta, $banco] = pedirJson('est', $tela, 'comando/srm', post: array('chave' => '900'), envio: true, permissoes: array_merge($permissoes, array(181)), banco: bancoDaChamada(fornecedorDaChamada('55', 'ACO FORTE')));
    exigir($status === 200 && ($resposta['abrir'] ?? null) === array('chave' => '55', 'titulo' => 'ACO FORTE', 'rota' => '/fx/est/srm/'), $tela . ' abre o fornecedor: ' . json_encode($resposta));
    exigir(str_contains($banco->ultima('fx_srm_chamada'), $coluna) && str_contains($banco->ultima('fx_srm_chamada'), '_C004_Id = 3'), $tela . ' le o fornecedor da empresa: ' . $banco->ultima('fx_srm_chamada'));

    [, $resposta] = pedirJson('est', $tela, 'comando/srm', post: array('chave' => '900'), envio: true, permissoes: array_merge($permissoes, array(181)), banco: bancoDaChamada(fornecedorDaChamada('', '')));
    exigir(($resposta['ok'] ?? true) === false && ($resposta['geral'] ?? '') === Chamada::SEM_FORNECEDOR && !isset($resposta['abrir']), $tela . ' sem fornecedor nao abre: ' . json_encode($resposta));
}

abreOFornecedor('notasrecebidas', 21, 'T013_D024_Id', array(21));
abreOFornecedor('cotacoes', 170, 'T218_D024_Id', array(170));
abreOFornecedor('ordens', 171, 'T224_D024_Id', array(171));

echo "ok\n";
