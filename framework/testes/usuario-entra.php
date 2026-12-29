<?php

// O usuário comum entra pela sessão (ADR 0027). A conexão é o banco falso.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once __DIR__ . '/apoio/teste-de-tela.php';

use Fx\Framework\Seguranca\Recusa;
use Fx\Framework\Seguranca\Sessao;

// Quarta de manhã em Fortaleza: horário vazio não trava, e o dia não é fim de semana.
$naQuarta = (new DateTimeImmutable('2026-12-09 10:00:00', new DateTimeZone('America/Fortaleza')))->getTimestamp();

// Senha armazenada como hash: a sessão abre com empresa, usuário, perfil e alçada zero.
// O login atual não grava a alçada numérica na entrada (nivelAlcadaUsuarioSistema).
$hash = password_hash('segredo', PASSWORD_BCRYPT);
$banco = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '7',
        'C007_Senha' => $hash,
        'C007_Ativo' => 'S',
        'C007_IP_Acesso' => '',
    )))
    ->quando('FROM C019', array(array(
        'C019_C004_Id' => '1',
        'C019_C021_Id' => '57',
        'C019_Ordem_Empresa' => '1',
        'C004_Id' => '1',
        'C004_Ordem_Empresa' => '1',
        'C004_Flag_Ativo' => 'S',
    )));

$sessao = Sessao::entrar($banco, 'ana', 'segredo', $naQuarta, '127.0.0.1');
exigir($sessao instanceof Sessao, 'senha em hash abre a sessao');
exigir(
    array($sessao->empresa, $sessao->usuario, $sessao->perfil, $sessao->alcada) === array(1, 7, 57, 0),
    'empresa, usuario, perfil e alcada da entrada'
);

// Senha no formato antigo: igualdade com o texto codificado em base64.
$antiga = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '8',
        'C007_Senha' => base64_encode('segredo'),
        'C007_Ativo' => 'S',
        'C007_IP_Acesso' => '',
    )))
    ->quando('FROM C019', array(array(
        'C019_C004_Id' => '2',
        'C019_C021_Id' => '12',
        'C019_Ordem_Empresa' => '0',
        'C004_Id' => '2',
        'C004_Ordem_Empresa' => '1',
        'C004_Flag_Ativo' => 'S',
    )));
$peloAntigo = Sessao::entrar($antiga, 'bia', 'segredo', $naQuarta, '127.0.0.1');
exigir($peloAntigo instanceof Sessao, 'senha no formato antigo abre a sessao');
exigir(
    array($peloAntigo->empresa, $peloAntigo->usuario, $peloAntigo->perfil, $peloAntigo->alcada) === array(2, 8, 12, 0),
    'empresa, usuario, perfil e alcada da senha antiga'
);

// Alguma ligação com ordem maior que zero: essa ordem, depois o id da empresa. Empresa inativa fica de fora.
$porLigacao = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '7',
        'C007_Senha' => $hash,
        'C007_Ativo' => 'S',
        'C007_IP_Acesso' => '',
    )))
    ->quando('FROM C019', array(
        array('C019_C004_Id' => '30', 'C019_C021_Id' => '3', 'C019_Ordem_Empresa' => '9', 'C004_Id' => '30', 'C004_Ordem_Empresa' => '1', 'C004_Flag_Ativo' => 'S'),
        array('C019_C004_Id' => '10', 'C019_C021_Id' => '4', 'C019_Ordem_Empresa' => '2', 'C004_Id' => '10', 'C004_Ordem_Empresa' => '8', 'C004_Flag_Ativo' => 'S'),
        array('C019_C004_Id' => '20', 'C019_C021_Id' => '5', 'C019_Ordem_Empresa' => '1', 'C004_Id' => '20', 'C004_Ordem_Empresa' => '1', 'C004_Flag_Ativo' => 'N'),
        array('C019_C004_Id' => '40', 'C019_C021_Id' => '6', 'C019_Ordem_Empresa' => '2', 'C004_Id' => '40', 'C004_Ordem_Empresa' => '1', 'C004_Flag_Ativo' => 'S'),
    ));
$primeiraLigacao = Sessao::entrar($porLigacao, 'ana', 'segredo', $naQuarta, '127.0.0.1');
exigir($primeiraLigacao instanceof Sessao, 'a ordem da ligacao abre a sessao');
exigir(
    array($primeiraLigacao->empresa, $primeiraLigacao->usuario, $primeiraLigacao->perfil, $primeiraLigacao->alcada) === array(10, 7, 4, 0),
    'a primeira ligacao ativa e a de menor ordem e, no empate, menor id'
);

// Nenhuma ligação com ordem maior que zero: a ordem da empresa, depois o id.
$porEmpresa = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '7',
        'C007_Senha' => $hash,
        'C007_Ativo' => 'S',
        'C007_IP_Acesso' => '',
    )))
    ->quando('FROM C019', array(
        array('C019_C004_Id' => '30', 'C019_C021_Id' => '3', 'C019_Ordem_Empresa' => '0', 'C004_Id' => '30', 'C004_Ordem_Empresa' => '2', 'C004_Flag_Ativo' => 'S'),
        array('C019_C004_Id' => '10', 'C019_C021_Id' => '1', 'C019_Ordem_Empresa' => '0', 'C004_Id' => '10', 'C004_Ordem_Empresa' => '2', 'C004_Flag_Ativo' => 'S'),
        array('C019_C004_Id' => '20', 'C019_C021_Id' => '2', 'C019_Ordem_Empresa' => '0', 'C004_Id' => '20', 'C004_Ordem_Empresa' => '1', 'C004_Flag_Ativo' => 'S'),
        array('C019_C004_Id' => '15', 'C019_C021_Id' => '8', 'C019_Ordem_Empresa' => '0', 'C004_Id' => '15', 'C004_Ordem_Empresa' => '1', 'C004_Flag_Ativo' => 'S'),
        array('C019_C004_Id' => '5', 'C019_C021_Id' => '9', 'C019_Ordem_Empresa' => '0', 'C004_Id' => '5', 'C004_Ordem_Empresa' => '0', 'C004_Flag_Ativo' => 'N'),
    ));
$primeiraEmpresa = Sessao::entrar($porEmpresa, 'ana', 'segredo', $naQuarta, '127.0.0.1');
exigir($primeiraEmpresa instanceof Sessao, 'a ordem da empresa abre a sessao');
exigir(
    array($primeiraEmpresa->empresa, $primeiraEmpresa->usuario, $primeiraEmpresa->perfil, $primeiraEmpresa->alcada) === array(15, 7, 8, 0),
    'sem ordem de ligacao, a primeira e a de menor ordem de empresa e, no empate, menor id'
);

$senhaErrada = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '7',
        'C007_Senha' => $hash,
        'C007_Ativo' => 'S',
        'C007_IP_Acesso' => '',
    )))
    ->quando('FROM C019', array(array(
        'C019_C004_Id' => '1',
        'C019_C021_Id' => '57',
        'C019_Ordem_Empresa' => '1',
        'C004_Id' => '1',
        'C004_Ordem_Empresa' => '1',
        'C004_Flag_Ativo' => 'S',
    )));
$recusaSenha = Sessao::entrar($senhaErrada, 'ana', 'errada', $naQuarta, '127.0.0.1');
exigir($recusaSenha instanceof Recusa, 'senha errada nao abre a sessao');
exigir($recusaSenha->mensagem === 'Login ou senha inválidos.', 'senha errada recebe a recusa generica');

$inexistente = Sessao::entrar(new BancoFalso(), 'ninguem', 'segredo', $naQuarta, '127.0.0.1');
exigir($inexistente instanceof Recusa, 'login inexistente nao abre a sessao');
exigir($inexistente->mensagem === 'Login ou senha inválidos.', 'login inexistente recebe a mesma recusa');

$inativo = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '7',
        'C007_Senha' => $hash,
        'C007_Ativo' => 'N',
        'C007_IP_Acesso' => '',
    )))
    ->quando('FROM C019', array(array(
        'C019_C004_Id' => '1',
        'C019_C021_Id' => '57',
        'C019_Ordem_Empresa' => '1',
        'C004_Id' => '1',
        'C004_Ordem_Empresa' => '1',
        'C004_Flag_Ativo' => 'S',
    )));
$recusaInativo = Sessao::entrar($inativo, 'ana', 'segredo', $naQuarta, '127.0.0.1');
exigir($recusaInativo instanceof Recusa, 'usuario inativo nao abre a sessao');
exigir($recusaInativo->mensagem === 'Login ou senha inválidos.', 'usuario inativo recebe a mesma recusa');

$root = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '63',
        'C007_Senha' => $hash,
        'C007_Ativo' => 'S',
        'C007_IP_Acesso' => '',
    )))
    ->quando('FROM C019', array(array(
        'C019_C004_Id' => '1',
        'C019_C021_Id' => '12',
        'C019_Ordem_Empresa' => '1',
        'C004_Id' => '1',
        'C004_Ordem_Empresa' => '1',
        'C004_Flag_Ativo' => 'S',
    )));
$recusaRoot = Sessao::entrar($root, 'root', 'segredo', $naQuarta, '127.0.0.1');
exigir($recusaRoot instanceof Recusa, 'conta root nao abre a sessao');
exigir($recusaRoot->mensagem === 'Login ou senha inválidos.', 'conta root recebe a mesma recusa');

$recusaSuporte = Sessao::entrar($root, 'hard_ana', 'segredo', $naQuarta, '127.0.0.1');
exigir($recusaSuporte instanceof Recusa, 'login hard_ nao abre a sessao');
exigir($recusaSuporte->mensagem === 'Login ou senha inválidos.', 'login hard_ recebe a mesma recusa');

// ADR 0036: a conta 63 entra pela porta nova, com a própria senha.
$contaEspecial = Sessao::entrar($root, 'ana', 'segredo', $naQuarta, '127.0.0.1');
exigir(!($contaEspecial instanceof Recusa), 'usuario 63 abre a sessao com a propria senha');
$senhaErrada63 = Sessao::entrar($root, 'ana', 'outra', $naQuarta, '127.0.0.1');
exigir($senhaErrada63 instanceof Recusa, 'usuario 63 com a senha errada nao entra');

$semEmpresa = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '7',
        'C007_Senha' => $hash,
        'C007_Ativo' => 'S',
        'C007_IP_Acesso' => '',
    )))
    ->quando('FROM C019', array(array(
        'C019_C004_Id' => '1',
        'C019_C021_Id' => '57',
        'C019_Ordem_Empresa' => '1',
        'C004_Id' => '1',
        'C004_Ordem_Empresa' => '1',
        'C004_Flag_Ativo' => 'N',
    )));
$recusaEmpresa = Sessao::entrar($semEmpresa, 'ana', 'segredo', $naQuarta, '127.0.0.1');
exigir($recusaEmpresa instanceof Recusa, 'sem empresa ativa nao abre a sessao');
exigir($recusaEmpresa->mensagem === 'Não há empresa ativa para este usuário.', 'sem empresa ativa tem recusa propria');

$outroEndereco = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '7',
        'C007_Senha' => $hash,
        'C007_Ativo' => 'S',
        'C007_IP_Acesso' => '192.168.0',
    )))
    ->quando('FROM C019', array(array(
        'C019_C004_Id' => '1',
        'C019_C021_Id' => '57',
        'C019_Ordem_Empresa' => '1',
        'C004_Id' => '1',
        'C004_Ordem_Empresa' => '1',
        'C004_Flag_Ativo' => 'S',
    )));
$recusaIp = Sessao::entrar($outroEndereco, 'ana', 'segredo', $naQuarta, '10.1.1.5');
exigir($recusaIp instanceof Recusa, 'ip diferente nao abre a sessao');
exigir($recusaIp->mensagem === 'Acesso não permitido deste endereço.', 'ip diferente tem recusa propria');

$naFaixa = Sessao::entrar($outroEndereco, 'ana', 'segredo', $naQuarta, '192.168.0.15');
exigir($naFaixa instanceof Sessao, 'ip na faixa gravada abre a sessao');
exigir(
    array($naFaixa->empresa, $naFaixa->usuario, $naFaixa->perfil, $naFaixa->alcada) === array(1, 7, 57, 0),
    'a faixa compara o ip sem o ultimo octeto'
);

$registrouAcesso = false;
foreach ($banco->passos as $passo) {
    if (str_contains($passo, 'C007_Ultimo_Acesso') && str_contains($passo, '7')) {
        $registrouAcesso = true;
    }
}
exigir($registrouAcesso, 'a entrada registra o ultimo acesso do usuario');
exigir(
    !passosTemUltimoAcesso($senhaErrada) && !passosTemUltimoAcesso($semEmpresa),
    'recusa nao registra o ultimo acesso'
);

// Ausente e só de dispositivo móvel (login antigo, outros/login/index.php:190-193): recusados depois da
// senha, também na lista de empresas, e a conta 63 como as outras.
$ausente = 'Usuário marcado como ausente. Fale com a gerência.';
$movel = 'Acesso não liberado neste dispositivo. Fale com a gerência.';
$marcado = static fn (array $marcas): BancoFalso => (new BancoFalso())
    ->quando('FROM C007', array($marcas + array('C007_Id' => '7', 'C007_Senha' => $hash, 'C007_Ativo' => 'S', 'C007_IP_Acesso' => '')))
    ->quando('FROM C019', array(array(
        'C019_C004_Id' => '1', 'C019_C021_Id' => '57', 'C019_Ordem_Empresa' => '1', 'C004_Id' => '1', 'C004_Ordem_Empresa' => '1', 'C004_Flag_Ativo' => 'S',
    )));
$travas = array(
    'ausente' => array(array('C007_Flag_Ausente' => 'S', 'C007_Dispositivo_Acesso' => '0'), $ausente),
    'so movel' => array(array('C007_Flag_Ausente' => 'N', 'C007_Dispositivo_Acesso' => '2'), $movel),
    'conta 63 ausente' => array(array('C007_Id' => '63', 'C007_Flag_Ausente' => 'S', 'C007_Dispositivo_Acesso' => '0'), $ausente),
    'conta 63 so movel' => array(array('C007_Id' => '63', 'C007_Flag_Ausente' => 'N', 'C007_Dispositivo_Acesso' => '2'), $movel),
);
foreach ($travas as $caso => [$marcas, $frase]) {
    $travado = $marcado($marcas);
    $r = Sessao::entrar($travado, 'ana', 'segredo', $naQuarta, '127.0.0.1');
    exigir($r instanceof Recusa && $r->mensagem === $frase, $caso . ' e recusado com a frase de hoje');
    exigir(!passosTemUltimoAcesso($travado), $caso . ' nao registra o ultimo acesso');
    $r = Sessao::empresas($travado, 'ana', 'segredo', $naQuarta, '127.0.0.1');
    exigir($r instanceof Recusa && $r->mensagem === $frase, $caso . ' nao recebe a lista de empresas');
    $r = Sessao::entrar($travado, 'ana', 'errada', $naQuarta, '127.0.0.1');
    exigir($r instanceof Recusa && $r->mensagem === 'Login ou senha inválidos.', $caso . ' com a senha errada nao revela a trava');
}
foreach (array(array('N', '0'), array('N', '1'), array(null, null), array('', '')) as [$flag, $dispositivo]) {
    $r = Sessao::entrar($marcado(array('C007_Flag_Ausente' => $flag, 'C007_Dispositivo_Acesso' => $dispositivo)), 'ana', 'segredo', $naQuarta, '127.0.0.1');
    exigir($r instanceof Sessao, 'sem marca entra: ' . json_encode(array($flag, $dispositivo)));
}
foreach (array('erro' => false, 'sem linha' => array()) as $caso => $resposta) {
    $semLeitura = (new BancoFalso())->quando('C007_Flag_Ausente', static fn (): array|false => $resposta)
        ->quando('FROM C007', array(array('C007_Id' => '7', 'C007_Senha' => $hash, 'C007_Ativo' => 'S', 'C007_IP_Acesso' => '')))
        ->quando('FROM C019', array(array('C019_C004_Id' => '1', 'C019_C021_Id' => '57', 'C004_Id' => '1', 'C004_Flag_Ativo' => 'S')));
    $r = Sessao::entrar($semLeitura, 'ana', 'segredo', $naQuarta, '127.0.0.1');
    exigir($r instanceof Recusa && $r->mensagem === 'Não foi possível entrar.', 'sem ler as marcas nao abre a sessao: ' . $caso);
}

// Mais de uma empresa: a lista sai na ordem da entrada, e a empresa pedida é a que abre.
$comNomes = (new BancoFalso())
    ->quando('FROM C007', array(array(
        'C007_Id' => '7',
        'C007_Senha' => $hash,
        'C007_Ativo' => 'S',
        'C007_IP_Acesso' => '',
    )))
    ->quando('FROM C019', array(
        array('C019_C004_Id' => '30', 'C019_C021_Id' => '3', 'C019_Ordem_Empresa' => '9', 'C004_Id' => '30', 'C004_Ordem_Empresa' => '1', 'C004_Flag_Ativo' => 'S', 'C004_Nome_Empresa' => 'Depósito'),
        array('C019_C004_Id' => '10', 'C019_C021_Id' => '4', 'C019_Ordem_Empresa' => '2', 'C004_Id' => '10', 'C004_Ordem_Empresa' => '8', 'C004_Flag_Ativo' => 'S', 'C004_Nome_Empresa' => 'Matriz'),
        array('C019_C004_Id' => '20', 'C019_C021_Id' => '5', 'C019_Ordem_Empresa' => '1', 'C004_Id' => '20', 'C004_Ordem_Empresa' => '1', 'C004_Flag_Ativo' => 'N', 'C004_Nome_Empresa' => 'Inativa'),
        array('C019_C004_Id' => '40', 'C019_C021_Id' => '6', 'C019_Ordem_Empresa' => '2', 'C004_Id' => '40', 'C004_Ordem_Empresa' => '1', 'C004_Flag_Ativo' => 'S', 'C004_Nome_Empresa' => 'Filial'),
    ));
$lista = Sessao::empresas($comNomes, 'ana', 'segredo', $naQuarta, '127.0.0.1');
exigir($lista === array(
    array('id' => 10, 'nome' => 'Matriz'),
    array('id' => 40, 'nome' => 'Filial'),
    array('id' => 30, 'nome' => 'Depósito'),
), 'as empresas ativas saem na ordem da entrada, sem a inativa');
exigir(!passosTemUltimoAcesso($comNomes), 'listar empresas nao registra o ultimo acesso');

$naFilial = Sessao::entrar($comNomes, 'ana', 'segredo', $naQuarta, '127.0.0.1', 40);
exigir($naFilial instanceof Sessao, 'a empresa pedida abre a sessao');
exigir($naFilial->empresa === 40 && $naFilial->perfil === 6, 'a sessao fica na empresa pedida, com o perfil dela');

$alheia = Sessao::entrar($comNomes, 'ana', 'segredo', $naQuarta, '127.0.0.1', 99);
exigir($alheia instanceof Recusa && $alheia->mensagem === 'Você não tem acesso a esta empresa.', 'empresa de fora nao abre a sessao');

$fonte = (string) file_get_contents(dirname(__DIR__) . '/src/Seguranca/Sessao.php');
exigir(!str_contains($fonte, 'SegurancaSenha'), 'a sessao nao chama a senha do Hardness');
exigir(!str_contains($fonte, 'namespace hardness'), 'a sessao nao entra no namespace do Hardness');
exigir(!preg_match('/\b(require|include)(_once)?\b/', $fonte), 'a sessao nao inclui arquivo');

function passosTemUltimoAcesso(BancoFalso $banco): bool
{
    foreach ($banco->passos as $passo) {
        if (str_contains($passo, 'C007_Ultimo_Acesso')) {
            return true;
        }
    }
    return false;
}
