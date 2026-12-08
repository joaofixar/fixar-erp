<?php

// Horário, dia não útil e expiração da sessão (ADR 0027). O instante é unix.
// A conexão é o banco falso.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Seguranca\Recusa;
use Fx\Framework\Seguranca\Sessao;

// Quarta, 07:00 em Fortaleza, fora de 08:00–18:00.
$antes = instante('2026-12-09 07:00:00');
$cedo = conta(array(
    'C007_Acesso_Hora_Inicio' => '08:00:00',
    'C007_Acesso_Hora_Fim' => '18:00:00',
));
$fora = Sessao::entrar($cedo, 'ana', 'segredo', $antes, '127.0.0.1');
exigir($fora instanceof Recusa, 'antes do horario nao abre a sessao');
exigir($fora->mensagem === 'Fora do horário de acesso.', 'antes do horario tem a recusa do horario');

$depois = Sessao::entrar($cedo, 'ana', 'segredo', instante('2026-12-09 18:00:01'), '127.0.0.1');
exigir($depois instanceof Recusa, 'depois do horario nao abre a sessao');
exigir($depois->mensagem === 'Fora do horário de acesso.', 'depois do horario tem a mesma recusa');

$naAbertura = Sessao::entrar($cedo, 'ana', 'segredo', instante('2026-12-09 08:00:00'), '127.0.0.1');
exigir($naAbertura instanceof Sessao, 'a hora de inicio do intervalo abre a sessao');
$noFechamento = Sessao::entrar($cedo, 'ana', 'segredo', instante('2026-12-09 18:00:00'), '127.0.0.1');
exigir($noFechamento instanceof Sessao, 'a hora de fim do intervalo abre a sessao');

$semHorario = conta(array(
    'C007_Acesso_Hora_Inicio' => '',
    'C007_Acesso_Hora_Fim' => '',
));
$livre = Sessao::entrar($semHorario, 'ana', 'segredo', $antes, '127.0.0.1');
exigir($livre instanceof Sessao, 'horario vazio nao trava');

$meiaNoite = conta(array(
    'C007_Acesso_Hora_Inicio' => '00:00:00',
    'C007_Acesso_Hora_Fim' => '00:00:00',
));
$madrugada = Sessao::entrar($meiaNoite, 'ana', 'segredo', $antes, '127.0.0.1');
exigir($madrugada instanceof Sessao, 'meia-noite nos dois lados nao trava');

$soInicio = conta(array(
    'C007_Acesso_Hora_Inicio' => '08:00:00',
    'C007_Acesso_Hora_Fim' => '00:00:00',
));
$umLado = Sessao::entrar($soInicio, 'ana', 'segredo', $antes, '127.0.0.1');
exigir($umLado instanceof Sessao, 'um lado em meia-noite nao trava');

// Sábado, conta impedida em dia não útil.
$sabado = conta(array('C007_Acesso_Dias_Nao_Uteis' => 'N'));
$noSabado = Sessao::entrar($sabado, 'ana', 'segredo', instante('2026-12-12 10:00:00'), '127.0.0.1');
exigir($noSabado instanceof Recusa, 'sabado com a trava nao abre a sessao');
exigir($noSabado->mensagem === 'Acesso não permitido neste dia.', 'sabado tem a recusa do dia');

$noDomingo = Sessao::entrar($sabado, 'ana', 'segredo', instante('2026-12-13 10:00:00'), '127.0.0.1');
exigir($noDomingo instanceof Recusa, 'domingo com a trava nao abre a sessao');
exigir($noDomingo->mensagem === 'Acesso não permitido neste dia.', 'domingo tem a mesma recusa');

$semTrava = conta(array('C007_Acesso_Dias_Nao_Uteis' => 'S'));
$fimDeSemana = Sessao::entrar($semTrava, 'ana', 'segredo', instante('2026-12-12 10:00:00'), '127.0.0.1');
exigir($fimDeSemana instanceof Sessao, 'sem a trava o sabado abre a sessao');

$util = Sessao::entrar($sabado, 'ana', 'segredo', instante('2026-12-09 10:00:00'), '127.0.0.1');
exigir($util instanceof Sessao, 'dia util com a trava e sem feriado abre a sessao');

$calendarioSemDia = conta(array(
    'C007_Acesso_Dias_Nao_Uteis' => 'N',
    'C007_D206_Id' => '4',
));
$semFeriadoNaData = Sessao::entrar($calendarioSemDia, 'ana', 'segredo', instante('2026-12-09 10:00:00'), '127.0.0.1');
exigir($semFeriadoNaData instanceof Sessao, 'calendario sem feriado na data abre a sessao');

// Quarta, calendário da conta, e o banco responde o feriado que o login consulta.
$feriado = conta(array(
    'C007_Acesso_Dias_Nao_Uteis' => 'N',
    'C007_D206_Id' => '4',
))->quando('FROM D207', array(array(
    'D207_Data' => '2026-12-09',
    'D207_Descricao_Feriado' => 'Dia da cidade',
)));
$noFeriado = Sessao::entrar($feriado, 'ana', 'segredo', instante('2026-12-09 10:00:00'), '127.0.0.1');
exigir($noFeriado instanceof Recusa, 'feriado do calendario da conta nao abre a sessao');
exigir($noFeriado->mensagem === 'Acesso não permitido neste dia.', 'feriado tem a recusa do dia');

// Sem limite próprio: vence 2400 segundos depois de abrir. No segundo exato ainda vale.
$aberta = instante('2026-12-09 10:00:00');
$padrao = Sessao::entrar(conta(array()), 'ana', 'segredo', $aberta, '127.0.0.1');
exigir($padrao instanceof Sessao, 'sem limite proprio a sessao abre');
exigir($padrao->vigente($aberta + 2400), '2400 segundos depois a sessao ainda vale');
exigir(!$padrao->vigente($aberta + 2401), '2401 segundos depois a sessao venceu');

$curta = Sessao::entrar(conta(array('tempoDeslogarInatividade' => '90')), 'ana', 'segredo', $aberta, '127.0.0.1');
exigir($curta instanceof Sessao, 'limite gravado abre a sessao');
exigir($curta->vigente($aberta + 90), 'no segundo do limite gravado a sessao ainda vale');
exigir(!$curta->vigente($aberta + 91), 'depois do limite gravado a sessao venceu');

$zerado = Sessao::entrar(conta(array('tempoDeslogarInatividade' => '0')), 'ana', 'segredo', $aberta, '127.0.0.1');
exigir($zerado instanceof Sessao && $zerado->vigente($aberta + 2400) && !$zerado->vigente($aberta + 2401), 'limite zero cai no padrao de 2400');

$renovada = $curta->renovar($aberta + 91);
exigir(
    array($renovada->empresa, $renovada->usuario, $renovada->perfil) === array($curta->empresa, $curta->usuario, $curta->perfil),
    'renovar mantem empresa, usuario e perfil'
);
exigir($renovada->vigente($aberta + 91), 'a sessao renovada vale no instante novo');
exigir($renovada->vigente($aberta + 91 + 90), 'a renovada usa o mesmo limite');
exigir(!$renovada->vigente($aberta + 91 + 91), 'a renovada vence depois do mesmo limite');
exigir(!$curta->vigente($aberta + 91), 'renovar nao reabre a sessao de origem');

function instante(string $local): int
{
    return (new DateTimeImmutable($local, new DateTimeZone('America/Fortaleza')))->getTimestamp();
}

/** @param array<string, mixed> $usuario */
function conta(array $usuario): BancoFalso
{
    $hash = password_hash('segredo', PASSWORD_BCRYPT);
    return (new BancoFalso())
        ->quando('FROM C007', array(array_merge(array(
            'C007_Id' => '7',
            'C007_Senha' => $hash,
            'C007_Ativo' => 'S',
            'C007_IP_Acesso' => '',
        ), $usuario)))
        ->quando('FROM C019', array(array(
            'C019_C004_Id' => '1',
            'C019_C021_Id' => '57',
            'C019_Ordem_Empresa' => '1',
            'C004_Id' => '1',
            'C004_Ordem_Empresa' => '1',
            'C004_Flag_Ativo' => 'S',
        )));
}
