<?php

// Esqueci a senha e a janela da senha vencida (backend/dominio/Usuario/Recuperacao e JanelaDaSenha): o link
// aleatório de 30 minutos e de um uso, a política da troca, o aviso sem a senha e o silêncio sobre quem tem conta.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Dominio\Usuario\JanelaDaSenha;
use Fx\Dominio\Usuario\Recuperacao;
use Fx\Framework\Contexto;
use Fx\Framework\Seguranca\Senha;

ini_set('error_log', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null');

$agora = 1_800_000_000;
$url = 'https://erp.exemplo.test';
$nova = 'Nova12345';
$atual = Senha::hash('Atual1234');
$pessoa = array(
    'C007_Id' => '7', 'C007_Login' => 'ana', 'C007_Nome' => 'Ana Souza', 'C007_Primeiro_Nome' => 'Ana', 'C007_Email' => 'ana@exemplo.test', 'C007_Ativo' => 'S',
    'C007_Senha' => $atual, 'C007_Senha_Anterior_1' => Senha::hash('Velha1234'), 'C007_Senha_Anterior_2' => null, 'C007_Senha_Anterior_3' => null,
);
$empresa = array('C004_Id' => '1', 'C004_Nome_Empresa' => 'Fixar');
$caixa = array(array('C031_Campo' => 'NFe_Email', 'C031_Valor' => 'nfe@exemplo.test'), array('C031_Campo' => 'NFe_Email_SMTP_Senha', 'C031_Valor' => 'da-caixa'));
// A conta como estava no pedido: a senha e o e-mail, resumidos com o token.
$token = str_repeat('ab', 32);
$conta = static fn (string $token): string => hash_hmac('sha256', $atual . '|ana@exemplo.test', $token);
$link = static fn (array $mudou = array()): array => array($mudou + array('conta' => $conta($token), 'id' => '5', 'usuario' => '7', 'vence_em' => date('Y-m-d H:i:s', $agora + 60), 'usada_em' => null));

$banco = static fn (?array $quem = null, array $links = array()): BancoFalso => (new BancoFalso())
    ->quando('FROM fx_senha_recuperacao', $links)
    ->quando('FROM C019', array($empresa))
    ->quando('FROM C031', $caixa)
    ->quando('FROM C007', $quem ?? array($pessoa));
$enviadas = array();
$carteiro = static function (array $de, array $mensagem) use (&$enviadas): ?string {
    $enviadas[] = array('de' => $de) + $mensagem;
    return null;
};

// --- Pedir: o link vai para o e-mail do cadastro, da caixa da empresa, e o banco só guarda o resumo.
$b = $banco();
exigir(Recuperacao::pedir($b, ' ana ', $agora, $url, $carteiro) === null, 'envia');
exigir(count($enviadas) === 1 && $enviadas[0]['para'] === array('ana@exemplo.test') && $enviadas[0]['de']['endereco'] === 'nfe@exemplo.test' && $enviadas[0]['de']['nome'] === 'Fixar', 'da caixa da empresa para o cadastro');
exigir(preg_match('~https://erp\.exemplo\.test/login/#redefinir=([a-f0-9]{64})~', $enviadas[0]['texto'], $m) === 1 && str_contains($enviadas[0]['html'], '<a href="https://erp.exemplo.test/login/#redefinir=' . $m[1] . '"'), 'o link: ' . $enviadas[0]['texto']);
$enviado = $m[1] ?? '';
$passos = implode("\n", $b->passos);
exigir(str_contains($passos, hash('sha256', $enviado)) && str_contains($passos, $conta($enviado)) && !str_contains($passos, $enviado), 'o banco guarda o resumo, nunca o token');
exigir(str_contains($passos, date('Y-m-d H:i:s', $agora + 1800)), 'vale 30 minutos');
exigir(strpos($passos, "DELETE FROM fx_senha_recuperacao WHERE usuario = '7'") < strpos($passos, 'INSERT INTO fx_senha_recuperacao'), 'o pedido novo apaga o anterior: ' . $passos);
Recuperacao::pedir($banco(), 'ana', $agora, $url, $carteiro);
exigir(!str_contains($enviadas[1]['texto'], $enviado), 'cada pedido tem outro token');

// --- Quem não recebe: nenhum e-mail, nenhum link gravado, e o motivo só para o log.
$enviadas = array();
$sem = array(
    'login inexistente' => array($banco(array()), 'ninguem', $url),
    'login vazio' => array($banco(), ' ', $url),
    'login repetido' => array($banco(array($pessoa, $pessoa)), 'ana', $url),
    'conta do fornecedor' => array($banco(array(array('C007_Login' => 'Hard_Suporte') + $pessoa)), ' Hard_Suporte', $url),
    // O banco iguala o acento: vale o login que ele devolve, não o digitado.
    'root' => array($banco(array(array('C007_Login' => 'root') + $pessoa)), 'róot', $url),
    'sem e-mail' => array($banco(array(array('C007_Email' => '') + $pessoa)), 'ana', $url),
    'sem senha definida' => array($banco(array(array('C007_Senha' => '') + $pessoa)), 'ana', $url),
    'sem o endereço do link' => array($banco(), 'ana', ''),
    'endereço que não é site' => array($banco(), 'ana', 'javascript:alert(1)'),
    'endereço sem https' => array($banco(), 'ana', 'http://erp.exemplo.test'),
    'sem caixa' => array((new BancoFalso())->quando('FROM C019', array($empresa))->quando('FROM C031', array())->quando('FROM C007', array($pessoa)), 'ana', $url),
);
foreach ($sem as $caso => [$b, $login, $endereco]) {
    $motivo = Recuperacao::pedir($b, $login, $agora, $endereco, $carteiro);
    exigir(is_string($motivo) && $motivo !== '' && $enviadas === array() && !str_contains(implode("\n", $b->passos), 'INSERT INTO fx_senha'), $caso . ' não envia nem grava');
    exigir(!str_contains((string) $motivo, 'ana@'), $caso . ': o log não leva o e-mail');
}
exigir(str_contains((string) Recuperacao::pedir($banco(), 'ana', $agora, $url, static fn (): string => 'recusado pelo servidor'), 'recusado pelo servidor'), 'a falha do envio vai para o log');
$b = $banco();
$b->recusar = array('INSERT INTO fx_senha');
exigir(is_string(Recuperacao::pedir($b, 'ana', $agora, $url, $carteiro)) && $enviadas === array(), 'sem gravar o link não manda');

// --- Redefinir: a política, o histórico, o uso e a senha na mesma transação.
$dados = array('token' => $token, 'nova' => $nova, 'confirmacao' => $nova, 'usuario' => '99');
$b = $banco(null, $link());
$r = Recuperacao::redefinir($b, $dados, $agora, '10.0.0.1');
exigir($r === array('ok' => true, 'usuario' => 7), 'redefine: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
$passos = implode("\n", $b->passos);
exigir(str_contains($b->ultima('vence_em, usada_em'), "resumo = '" . hash('sha256', $token) . "' FOR UPDATE") && str_contains($b->ultima('SELECT C007_Senha, C007_Email'), 'FOR UPDATE'), 'trava o link, pelo resumo, e a conta');
$uso = strpos($passos, 'UPDATE fx_senha_recuperacao SET usada_em');
exigir($uso !== false && $uso < strpos($passos, 'UPDATE C007') && strpos($passos, 'UPDATE C007') < strpos($passos, 'COMMIT'), 'o uso e a senha na mesma transação: ' . $passos);
exigir(str_contains($passos, "DELETE FROM fx_senha_recuperacao WHERE usuario = '7' AND usada_em IS NULL"), 'usar um link invalida os outros');
exigir(str_contains($passos, "WHERE C007_Id = '7'") && !str_contains($passos, "'99'"), 'o dono é o do link, não o do envio');
$auditoria = implode("\n", array_filter($b->passos, static fn (string $s): bool => str_contains($s, 'T162')));
exigir(str_contains($auditoria, 'recuperação') && str_contains($auditoria, 'VALUES (7,') && !str_contains($auditoria, $nova) && !str_contains($auditoria, '$2y$'), 'a auditoria diz a origem, sem a senha nem o hash');

$recusas = array(
    // Quem pediu pode ser o invasor: a senha ou o e-mail trocados por outro caminho matam o link.
    'com a senha já trocada' => array($banco(array(array('C007_Senha' => Senha::hash('Trocada123')) + $pessoa), $link()), $dados),
    'com o e-mail já trocado' => array($banco(array(array('C007_Email' => 'nova@exemplo.test') + $pessoa), $link()), $dados),
    'desconhecido' => array($banco(null, array()), $dados),
    'vencido' => array($banco(null, $link(array('vence_em' => date('Y-m-d H:i:s', $agora - 1)))), $dados),
    'usado' => array($banco(null, $link(array('usada_em' => date('Y-m-d H:i:s', $agora - 1)))), $dados),
    'usuário sem senha' => array($banco(array(array('C007_Senha' => null) + $pessoa), $link()), $dados),
    'usuário inativo ou apagado' => array($banco(array(), $link()), $dados),
    'fora do formato' => array($banco(null, $link()), array('token' => 'x') + $dados),
    'em lista' => array($banco(null, $link()), array('token' => array($token)) + $dados),
);
foreach ($recusas as $caso => [$b, $envio]) {
    $r = Recuperacao::redefinir($b, $envio, $agora, '');
    exigir($r === array('ok' => false, 'link' => false, 'geral' => Recuperacao::LINK) && !str_contains(implode("\n", $b->passos), 'UPDATE C007'), 'link ' . $caso . ' é recusado: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
}
// Dois envios do mesmo link: o segundo só vê o uso depois da trava.
$leituras = 0;
$b = (new BancoFalso())->quando('FROM fx_senha_recuperacao', static function () use (&$leituras, $link): array {
    return $link(++$leituras > 1 ? array('usada_em' => '2027-01-15 00:00:00') : array());
})->quando('FROM C007', array($pessoa));
$r = Recuperacao::redefinir($b, $dados, $agora, '');
exigir($r === array('ok' => false, 'link' => false, 'geral' => Recuperacao::LINK) && in_array('ROLLBACK', $b->passos, true) && !str_contains(implode("\n", $b->passos), 'UPDATE C007'), 'o link usado entre a leitura e a trava é recusado');

// A senha recusada diz o motivo no campo e não gasta o link.
foreach (array(array('curta', 'curta', 'nova'), array($nova, 'Outra12345', 'confirmacao'), array('Atual1234', 'Atual1234', 'nova'), array('Velha1234', 'Velha1234', 'nova')) as [$n, $c, $campo]) {
    $b = $banco(null, $link());
    $r = Recuperacao::redefinir($b, array('token' => $token, 'nova' => $n, 'confirmacao' => $c), $agora, '');
    exigir($r['ok'] === false && ($r['erros'][$campo] ?? '') !== '' && $b->passos === array(), $n . ' é recusada em ' . $campo . ' sem gastar o link');
}
$b = $banco(null, $link());
$b->recusar = array('UPDATE C007');
$r = Recuperacao::redefinir($b, $dados, $agora, '');
exigir($r['ok'] === false && !isset($r['link']) && in_array('ROLLBACK', $b->passos, true) && !in_array('COMMIT', $b->passos, true), 'sem gravar a senha, o link não é gasto');

// --- O aviso da troca não leva a senha.
$enviadas = array();
exigir(Recuperacao::avisar($banco(), 7, $carteiro) === true && count($enviadas) === 1, 'avisa');
exigir(!str_contains($enviadas[0]['texto'] . $enviadas[0]['html'], $nova) && !str_contains($enviadas[0]['html'], '$2y$') && str_contains($enviadas[0]['texto'], 'fale com a T.I.'), 'o aviso não leva a senha: ' . $enviadas[0]['texto']);
exigir(Recuperacao::avisar($banco(), 7, static fn (): string => 'caiu') === false, 'a falha do aviso não derruba a troca');

// --- A janela da senha vencida (sistema/senha.ts) recebe o formato de sempre, pela troca do framework.
$enviadas = array();
$janela = static fn (BancoFalso $b, array $post): array => JanelaDaSenha::alterar(
    new Contexto(banco: $b, usuario: 7), $post, 120, new DateTimeImmutable('2026-12-28'), $carteiro
);
$post = array('csrf' => 'o Hardness não guarda', 'novaSenha' => $nova, 'confirmacaoNovaSenha' => $nova, 'novoEmail' => 'outro@exemplo.test');
$b = $banco();
$r = $janela($b, $post);
exigir($r === array('code' => true, 'dataVencimento' => '27/04/2027', 'email' => 'ana@exemplo.test', 'emailEnviado' => true), 'troca: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
exigir(str_contains(implode("\n", $b->passos), "WHERE C007_Id = '7'") && !str_contains($enviadas[0]['texto'], $nova), 'grava pela troca do framework e o aviso não leva a senha');
$b = $banco();
$r = $janela($b, array('novaSenha' => 'curta') + $post);
exigir($r['code'] === false && is_array($r['data']) && count($r['data']) === 2 && $b->passos === array(), 'os motivos em lista: ' . json_encode($r, JSON_UNESCAPED_UNICODE));
exigir($janela($banco(array()), $post)['code'] === false, 'usuário inativo não troca');

// O prazo: o último arquivo que o define vale; linha comentada não conta.
$pasta = sys_get_temp_dir() . '/fx-prazo-' . getmypid();
file_put_contents($pasta . 'a', "<?php\n\$conf['ini']['senhaPrazoVencimentoDias'] = 90; // dias\n");
file_put_contents($pasta . 'b', "<?php\n//\$conf['ini']['senhaPrazoVencimentoDias'] = 5;\n");
exigir(JanelaDaSenha::prazo(array($pasta . 'a', $pasta . 'b', $pasta . 'nao-existe')) === 90 && JanelaDaSenha::prazo(array()) === 120, 'o prazo da senha');
unlink($pasta . 'a');
unlink($pasta . 'b');

echo "ok\n";
