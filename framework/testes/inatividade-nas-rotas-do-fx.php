<?php

// O prazo de inatividade do Hardness nas rotas do fx (Sessao::manterNoLegado): a rota renova o
// relógio da sessão vigente e tira a vencida, para a página ir ao login em vez de mostrar a
// sessão terminada aba por aba.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Seguranca\Sessao;

$agora = 1_800_000_000;

$vigente = array('Empresa_Atual' => 1, 'Usuario_Atual' => 7, 'Data_Hora_Login' => $agora - 600, 'tempoDeslogarInatividade' => 2400);
exigir(Sessao::manterNoLegado($vigente, $agora), 'dentro do prazo a sessao vale');
exigir($vigente['Data_Hora_Login'] === $agora, 'a sessao vigente renova o relogio');
exigir(Sessao::doLegado($vigente)->temEmpresa(), 'a sessao vigente segue com a empresa');

$noLimite = array('Empresa_Atual' => 1, 'Data_Hora_Login' => $agora - 2400, 'tempoDeslogarInatividade' => 2400);
exigir(Sessao::manterNoLegado($noLimite, $agora), 'no segundo do limite ainda vale, como no Hardness');

$vencida = array('Empresa_Atual' => 1, 'Usuario_Atual' => 7, 'Data_Hora_Login' => $agora - 2401, 'tempoDeslogarInatividade' => 2400);
exigir(!Sessao::manterNoLegado($vencida, $agora), 'passado o prazo a sessao vence');
exigir($vencida === array(), 'a sessao vencida perde as chaves');
exigir(!Sessao::doLegado($vencida)->temEmpresa(), 'sem as chaves a rota responde sem sessao');

$padrao = array('Empresa_Atual' => 1, 'Data_Hora_Login' => $agora - 2401);
exigir(!Sessao::manterNoLegado($padrao, $agora), 'sem limite gravado vale o padrao de 2400 s');

$longo = array('Empresa_Atual' => 1, 'Data_Hora_Login' => $agora - 7000, 'tempoDeslogarInatividade' => 7200);
exigir(Sessao::manterNoLegado($longo, $agora), 'o limite da conta vale no lugar do padrao');

$semRelogio = array('Empresa_Atual' => 1, 'Usuario_Atual' => 7);
exigir(!Sessao::manterNoLegado($semRelogio, $agora), 'sem relogio a sessao vence, como no Hardness');
exigir($semRelogio === array(), 'sem relogio as chaves saem');

$semEmpresa = array('Data_Hora_Login' => $agora - 99999, 'outra' => 'fica');
exigir(!Sessao::manterNoLegado($semEmpresa, $agora), 'sem empresa nao ha sessao');
exigir($semEmpresa === array('Data_Hora_Login' => $agora - 99999, 'outra' => 'fica'), 'sem empresa a sessao nao muda');

echo "ok\n";
