<?php

// As C029 do perfil (Seguranca\Permissoes), lidas da C030 como o legado faz ao entrar na empresa.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Seguranca\Permissoes;

$comLiberadas = static fn (): BancoFalso => (new BancoFalso())
    ->quando('FROM C030', array(array('C030_C029_Id' => '1'), array('C030_C029_Id' => '103'), array('C030_C029_Id' => '53')));

// Sem perfil ou sem banco nada é liberado, e nem se pergunta à base.
$banco = $comLiberadas();
exigir(Permissoes::doPerfil($banco, 0, 7) === array(), 'perfil 0 nao tem permissao');
exigir($banco->consultas === array(), 'perfil 0 nao consulta a base');
exigir(Permissoes::doPerfil(null, 12, 7) === array(), 'sem banco nao ha permissao');

// Só as liberadas do perfil.
$banco = $comLiberadas();
exigir(Permissoes::doPerfil($banco, 12, 7) === array(1, 103, 53), 'o perfil traz as C029 liberadas');
exigir(
    $banco->consultas === array("SELECT C030_C029_Id FROM C030 WHERE C030_C021_Id = 12 AND C030_Acesso_Liberado = 'S'"),
    'a consulta e a do legado: ' . json_encode($banco->consultas)
);

// O usuário 63 é o root do legado: ganha 53, 54 e 84, sem repetir as que já tem.
exigir(Permissoes::doPerfil($comLiberadas(), 12, 63) === array(1, 103, 53, 54, 84), 'o root ganha 53, 54 e 84');

// A consulta que falha não libera nada.
exigir(Permissoes::doPerfil(new BancoFalso(), 12, 7) === array(), 'perfil sem liberadas nao tem permissao');
$falha = (new BancoFalso())->quando('FROM C030', static fn (): bool|array => false);
exigir(Permissoes::doPerfil($falha, 12, 63) === array(), 'consulta que falha nao libera nada, nem ao root');

// O ponto de entrada só chama a classe: a consulta da C030 não está mais nele.
$entrada = (string) file_get_contents(dirname(__DIR__, 2) . '/backend/publico/tela.php');
exigir(!str_contains($entrada, 'C030') && str_contains($entrada, 'Permissoes::doPerfil('), 'o tela.php usa Seguranca\\Permissoes');
