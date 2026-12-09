<?php

// O BancoFalso recebe SQL com ? e valores, como o Mysqli, e guarda o comando com os valores
// postos: os testes leem o SQL final. Quantidade de ? diferente da de valores é erro de quem chamou.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

$banco = (new BancoFalso())->quando("D034_Nome = 'O\\'Neil'", array(array('achou' => 1)));

$linhas = $banco->consultar('SELECT 1 AS achou FROM D034 WHERE D034_Nome = ? AND D034_Id = ?', array("O'Neil", 7));
exigir($linhas === array(array('achou' => 1)), 'a regra casa com o valor posto e escapado');
exigir($banco->ultima('D034') === "SELECT 1 AS achou FROM D034 WHERE D034_Nome = 'O\\'Neil' AND D034_Id = '7'", 'guarda o SQL final: ' . $banco->ultima('D034'));

$banco->executar('UPDATE D034 SET D034_Obs = ? WHERE D034_Id = ?', array(null, '3'));
exigir($banco->passos === array("UPDATE D034 SET D034_Obs = NULL WHERE D034_Id = '3'"), 'null vira NULL');

$banco->executar("UPDATE D034 SET D034_Obs = 'sem valores?'");
exigir(end($banco->passos) === "UPDATE D034 SET D034_Obs = 'sem valores?'", 'sem valores o SQL fica como veio, ? e tudo');

try {
    $banco->consultar('SELECT ? , ?', array('1'));
    exigir(false, 'faltou valor e passou');
} catch (LogicException) {
}

echo "ok\n";
