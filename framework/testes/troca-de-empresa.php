<?php

// Troca de empresa da sessão (ADR 0027). A conexão é o banco falso.
// A rota empresa do legado grava a empresa e, se o perfil muda, o perfil da ligação C019/C021.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Seguranca\Recusa;
use Fx\Framework\Seguranca\Sessao;

// Quarta de manhã em Fortaleza: horário vazio não trava.
$aberta = (new DateTimeImmutable('2026-12-09 10:00:00', new DateTimeZone('America/Fortaleza')))->getTimestamp();

// Duas ligações ativas. A entrada cai na de menor ordem (empresa 1, perfil 57).
// A outra empresa da pessoa é a 20, com o perfil 8 da ligação.
$banco = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '7',
        'C007_Senha' => password_hash('segredo', PASSWORD_BCRYPT),
        'C007_Ativo' => 'S',
        'C007_IP_Acesso' => '',
        'tempoDeslogarInatividade' => '90',
    )))
    ->quando('FROM C019', array(
        array(
            'C019_C004_Id' => '1',
            'C019_C021_Id' => '57',
            'C021_Id' => '57',
            'C019_Ordem_Empresa' => '1',
            'C004_Id' => '1',
            'C004_Ordem_Empresa' => '1',
            'C004_Flag_Ativo' => 'S',
        ),
        array(
            'C019_C004_Id' => '20',
            'C019_C021_Id' => '8',
            'C021_Id' => '8',
            'C019_Ordem_Empresa' => '2',
            'C004_Id' => '20',
            'C004_Ordem_Empresa' => '2',
            'C004_Flag_Ativo' => 'S',
        ),
    ));

$origem = Sessao::entrar($banco, 'ana', 'segredo', $aberta, '127.0.0.1');
exigir($origem instanceof Sessao, 'a entrada abre a sessao na primeira empresa');
exigir(array($origem->empresa, $origem->perfil) === array(1, 57), 'a origem fica na empresa 1 com o perfil 57');

$trocada = $origem->trocarEmpresa($banco, 20);
exigir($trocada instanceof Sessao, 'empresa da pessoa devolve outra sessao');
exigir(
    array($trocada->empresa, $trocada->usuario, $trocada->perfil, $trocada->alcada) === array(20, 7, 8, 0),
    'a sessao nova fica na empresa 20, com o mesmo usuario e o perfil 8 da ligacao'
);

// O instante e o limite de inatividade continuam os da origem. A nova não reabre o relógio.
exigir($trocada->vigente($aberta + 90), 'a sessao trocada ainda vale no segundo do limite de origem');
exigir(!$trocada->vigente($aberta + 91), 'a sessao trocada vence no mesmo segundo que a origem');
exigir(array($origem->empresa, $origem->perfil) === array(1, 57), 'trocar nao muda a empresa nem o perfil da origem');
exigir($origem->vigente($aberta + 90) && !$origem->vigente($aberta + 91), 'o instante e o limite da origem permanecem');

$alheia = $origem->trocarEmpresa($banco, 99);
exigir($alheia instanceof Recusa, 'empresa sem ligacao nao troca a sessao');
exigir($alheia->mensagem === 'Você não tem acesso a esta empresa.', 'sem ligacao tem a recusa da empresa');
exigir(array($origem->empresa, $origem->perfil) === array(1, 57), 'a recusa deixa a origem na empresa atual');
exigir($origem->vigente($aberta + 90) && !$origem->vigente($aberta + 91), 'a recusa deixa a origem vigente no mesmo prazo');
