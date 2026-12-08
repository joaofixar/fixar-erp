<?php

// Centro de custos (cad/cad015) responde em JSON para o desktop novo.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Framework\Rota\Tela as Rota;

function bancoCentro(): BancoFalso
{
    return (new BancoFalso(array(array('D073_Id' => '9', 'D073_Nome' => 'Obra')), '9'))
        ->quando('COUNT(*)', array(array('n' => 25)))
        ->quando('FROM D073 WHERE D073_Id', array(array('D073_Nome' => 'Obra', 'D073_Flag_Ativo' => 'S')));
}

[$status] = pedirJson('cad', 'cad999');
exigir($status === 404, 'tela fora do registro responde 404');

// Pedida pela janela do Hardness (o menu abre /fx/cad/cad015/), a tela entrega o nó do React.
exigir(Rota::atender(true, modulo: 'cad', tela: 'cad015')['corpo'] === '<div data-fx-tela="/fx/cad/cad015/"></div>', 'a janela do hardness recebe o no do react');

[$status, $lista, $banco] = pedirJson('cad', 'cad015', query: 'D073_Nome=Alpha', permissoes: array(9), banco: bancoCentro());
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Id', 'Centro custos'), 'a lista mostra id e nome');
exigir($lista['linhas'][0]['chave'] === '9' && $lista['total'] === 25, 'a linha usa a chave da tela e o total pagina');
$select = $banco->ultima('LIMIT 0, 20');
exigir(substr_count($select, 'WHERE') === 1 && str_contains($select, "D073_Flag_Ativo = 'S' AND D073_Nome LIKE '%Alpha%'"), 'o filtro entra com and no ativo fixo: ' . $select);

[$status, $form] = pedirJson('cad', 'cad015', 'form', permissoes: array(9));
exigir($status === 200 && array_column($form['campos'], 'id') === array('D073_Nome', 'D073_Flag_Ativo'), 'o formulario leva nome e ativo');
exigir(array_column($form['campos'][1]['opcoes'], 'valor') === array('S', 'N'), 'ativo escolhe S ou N');

[, , $grava] = pedirJson('cad', 'cad015', 'form', post: array('D073_Nome' => 'Obra', 'D073_Flag_Ativo' => 'S'), envio: true, permissoes: array(9), banco: bancoCentro());
exigir(str_starts_with($grava->passos[0] ?? '', 'INSERT INTO D073') && str_contains($grava->passos[0], "'S'"), 'grava na D073: ' . ($grava->passos[0] ?? ''));

[$status, , $semPermissao] = pedirJson('cad', 'cad015', 'form', post: array('D073_Nome' => 'Obra', 'D073_Flag_Ativo' => 'S'), envio: true, permissoes: array(186, 187), banco: bancoCentro());
exigir($status === 403 && $semPermissao->passos === array(), 'sem a permissao 9 nao grava');

// A pilha do usuário oculta coluna e campo só para ele.
$pilha = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fx-centro-' . getmypid();
@mkdir($pilha . DIRECTORY_SEPARATOR . 'usuario', 0777, true);
$camada = $pilha . DIRECTORY_SEPARATOR . 'usuario' . DIRECTORY_SEPARATOR . '5.php';
file_put_contents($camada, "<?php\nreturn array('ocultar' => array('D073_Id', 'D073_Nome'));\n");
$pedir = static fn (string $caminho, int $usuario): array => json_decode(Rota::atender(
    true,
    caminho: $caminho,
    permissoes: array(9),
    modulo: 'cad',
    tela: 'cad015',
    diretorioPilha: $pilha,
    usuario: $usuario,
    formato: 'json',
)['corpo'], true);
exigir(array_column($pedir('', 6)['colunas'], 'id') === array('D073_Id', 'D073_Nome'), 'a camada de um usuario nao vale para outro');
exigir(array_column($pedir('', 5)['colunas'], 'id') === array(), 'a pilha oculta as colunas pedidas');
exigir(array_column($pedir('form', 5)['campos'], 'id') === array('D073_Flag_Ativo'), 'a pilha oculta o campo do formulario');
@unlink($camada);
@rmdir($pilha . DIRECTORY_SEPARATOR . 'usuario');
@rmdir($pilha);

// O menu sai de backend/menu/entradas.php (docs/adr/0024).
$menu = array_column(array_map(static fn ($e) => array($e['grupo'] . '|' . $e['nome'], $e), require dirname(__DIR__) . '/menu/entradas.php'), 1, 0);
$entrada = $menu['Cadastros|Centro de Custos'] ?? array();
exigir(($entrada['c029'] ?? null) === 9 && ($entrada['tela'] ?? '') === 'cad/cad015', 'o menu abre centro de custos com a permissao 9');
