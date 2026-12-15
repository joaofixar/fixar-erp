<?php

// Os comandos que a tela declara chegam ao contrato da ficha com a permissão de quem vê.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';

use Fx\Framework\Contexto;
use Fx\Framework\Json\Desenho;

function falhar($mensagem)
{
    fwrite(STDERR, "FALHOU: {$mensagem}\n");
    exit(1);
}

function exigir($ok, $mensagem)
{
    if (!$ok) {
        falhar($mensagem);
    }
}

$declarados = array(
    array('nome' => 'livre', 'rotulo' => 'Livre'),
    array(
        'nome' => 'juntar',
        'rotulo' => 'Juntar',
        'permissao' => 103,
        'perigo' => true,
        'arquivo' => true,
        'campos' => array(array('id' => 'Novo', 'rotulo' => 'Código que fica', 'tipo' => 'inteiro')),
    ),
);

$com103 = Desenho::comandos($declarados, new Contexto(permissoes: array(103)));
exigir(array_column($com103, 'nome') === array('livre', 'juntar'), 'os comandos seguem a ordem da tela');
exigir($com103[0] === array('nome' => 'livre', 'rotulo' => 'Livre', 'permitido' => array('permitido' => true)), 'comando sem C029 e sempre permitido, sem perigo nem campos');
exigir($com103[1]['permitido'] === array('permitido' => true), 'com a C029 o comando e permitido');
exigir($com103[1]['perigo'] === true, 'o perigo chega ao contrato');
exigir(($com103[1]['arquivo'] ?? false) === true && !isset($com103[0]['arquivo']), 'so o comando que devolve arquivo reserva a aba');
exigir(
    $com103[1]['campos'] === array(array('id' => 'Novo', 'rotulo' => 'Código que fica', 'tipo' => 'inteiro', 'valor' => '')),
    'os campos do comando chegam vazios'
);

$sem103 = Desenho::comandos($declarados, new Contexto(permissoes: array(1)));
exigir(
    $sem103[1]['permitido'] === array('permitido' => false, 'motivo' => Desenho::SEM_PERMISSAO_DO_COMANDO),
    'sem a C029 o comando aparece recusado, com o motivo'
);
exigir($sem103[0]['permitido'] === array('permitido' => true), 'a recusa e por comando');
exigir(Desenho::comandos(array(), new Contexto()) === array(), 'tela sem comandos nao leva nenhum');

echo "ok\n";
