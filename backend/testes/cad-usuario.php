<?php

// A tela cad/usuario (a janela do usuário no shell, legado cad030FormCadastroUsuarioSimples) abre direto
// no cadastro de quem está na sessão (Tela\Base::registro): sem lista, sem incluir, sem abrir nem
// gravar outro usuário, e nunca a conta 63 (ADR 0027).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

$ana = static fn (): BancoFalso => (new BancoFalso())->quando('FROM C007', array(array(
    'C007_Id' => '7', 'C007_Login' => 'ana', 'C007_Nome' => 'ANA SILVA', 'C007_Email' => 'ana@fixar.com.br',
    'C007_Senha' => password_hash('Segredo1', PASSWORD_BCRYPT), 'C007_Senha_Anterior_1' => 'velha',
    'C007_Email_SMTP_Senha' => 'smtp-guardada',
)));
$campos = array('C007_Login' => 'outro', 'C007_Nome' => 'Ana Souza', 'C007_Cpf' => '', 'C007_Email' => 'Ana@Fixar.com.br');

// Ticket 03 de usuario-no-shell: a janela do shell abre o próprio usuário sem permissão. A antiga
// C029 86 (Configuração > Usuário) não decide mais nada.
[$status, $lista] = pedirJson('cad', 'usuario', permissoes: array());
exigir($status === 200 && $lista === array('titulo' => 'Usuário', 'edicao' => 'ficha', 'registro' => '7'), 'sem permissão e sem lista: a rota diz o registro da sessão: ' . json_encode($lista));

// O flutuante do shell mostra o nome de quem está na sessão: a consulta sessao dá o login e o nome,
// nunca a senha, e não responde à conta 63.
[$status, $sessao] = pedirJson('cad', 'usuario', 'consulta/sessao', banco: $ana());
exigir($status === 200 && $sessao === array('login' => 'ana', 'nome' => 'ANA SILVA'), 'a consulta sessao dá o login e o nome: ' . json_encode($sessao));
[$status] = pedirJson('cad', 'usuario', 'consulta/sessao', banco: $ana(), usuario: 63);
exigir($status === 404, 'a consulta sessao não responde à conta 63');

[$status, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', permissoes: array(), banco: $ana());
$ids = array_column($ficha['campos'] ?? array(), 'id');
exigir($status === 200 && in_array('C007_Nome', $ids, true) && !in_array('C007_Email_POP_Servidor', $ids, true), 'abre a ficha do próprio usuário: ' . json_encode($ids));
exigir(($ficha['cabecalho'] ?? null) === array('titulo' => 'ANA SILVA', 'resumo' => array(array('rotulo' => 'Login', 'valor' => 'ana')), 'selos' => array()), 'o cabeçalho da janela é o nome, com o login: ' . json_encode($ficha['cabecalho'] ?? null));
exigir(!str_contains(json_encode($ficha), 'C007_Senha"') && !str_contains(json_encode($ficha), '$2y$'), 'a ficha não leva a senha nem o hash');
exigir(!array_filter($ficha['comandos'] ?? array(), static fn (array $c): bool => ($c['nome'] ?? '') === 'excluir'), 'a ficha não exclui');

// ADR 0031: a caixa de e-mail mostra endereço, senha e assinatura, e nunca o servidor, nem com o
// recebimento de e-mail ligado.
$daCaixa = static fn (array $ids): array => array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'C007_Email')));
[, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', permissoes: array(), banco: $ana(), hardness: array('C031' => array('recebimentoEmail' => 'S')));
exigir($daCaixa(array_column($ficha['campos'] ?? array(), 'id')) === array('C007_Email', 'C007_Email_SMTP_Senha', 'C007_Email_Assinatura'), 'a caixa só pede endereço, senha e assinatura: ' . json_encode(array_column($ficha['campos'] ?? array(), 'id')));
$assinatura = array_values(array_filter($ficha['campos'], static fn (array $c): bool => $c['id'] === 'C007_Email_Assinatura'))[0] ?? array();
exigir(($assinatura['tipo'] ?? '') === 'area', 'a assinatura continua área de texto: ' . json_encode($assinatura));

[$status] = pedirJson('cad', 'usuario', 'form', 'acaoId=8', permissoes: array(), banco: $ana());
exigir($status === 404, 'não abre o cadastro de outro usuário');
[$status] = pedirJson('cad', 'usuario', 'form', permissoes: array(), banco: $ana());
exigir($status === 404, 'não abre a ficha de inclusão');

[, $recusa, $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=8', post: $campos, envio: true, permissoes: array(), banco: $ana());
exigir(($recusa['ok'] ?? null) === false && $banco->passos === array(), 'não grava outro usuário: ' . json_encode($recusa));
[, $recusa, $banco] = pedirJson('cad', 'usuario', 'form', post: $campos, envio: true, permissoes: array(), banco: $ana());
exigir(($recusa['ok'] ?? null) === false && $banco->passos === array(), 'não inclui: ' . json_encode($recusa));

[$status] = pedirJson('cad', 'usuario', 'form', 'acaoId=63', permissoes: array(), banco: $ana(), usuario: 63);
exigir($status === 404, 'a conta 63 não abre (ADR 0027)');

[$status, $gravou, $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: $campos, envio: true, permissoes: array(), banco: $ana());
$update = (string) ($banco->passos[0] ?? '');
exigir(($gravou['ok'] ?? null) === true && str_contains($update, "C007_Nome = 'ANA SOUZA'") && str_contains($update, "C007_Email = 'ana@fixar.com.br'"), 'grava o próprio cadastro, com o e-mail em minúsculas: ' . $update . json_encode($gravou));
exigir(!str_contains($update, 'C007_Login') && !str_contains($update, 'C007_Senha'), 'o login e a senha não se gravam por aqui: ' . $update);

// A janela do usuário não tem CNPJ: o campo não vem, e o que chegar nele não grava nem é validado.
[, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', permissoes: array(), banco: $ana());
exigir(!in_array('C007_Cnpj', array_column($ficha['campos'] ?? array(), 'id'), true), 'a janela não mostra o CNPJ: ' . json_encode(array_column($ficha['campos'] ?? array(), 'id')));
[, $gravou, $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array('C007_Cnpj' => '123') + $campos, envio: true, permissoes: array(), banco: $ana());
exigir(($gravou['ok'] ?? null) === true && !str_contains((string) ($banco->passos[0] ?? ''), 'C007_Cnpj'), 'o CNPJ não grava pela janela: ' . json_encode($gravou) . ($banco->passos[0] ?? ''));

[, $recusa] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array('C007_Nome' => '', 'C007_Cpf' => '123') + $campos, envio: true, permissoes: array(), banco: $ana());
exigir(array_keys($recusa['erros'] ?? array()) === array('C007_Nome', 'C007_Cpf'), 'nome obrigatório e CPF válido (configuracoes/C007.php): ' . json_encode($recusa));

// Ticket 03: a senha do SMTP é campo segredo. Grava o que vier, mas não volta ao navegador.
[, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', permissoes: array(), banco: $ana());
$smtp = array_values(array_filter($ficha['campos'], static fn (array $c): bool => $c['id'] === 'C007_Email_SMTP_Senha'))[0] ?? array();
exigir(($smtp['valor'] ?? null) === '' && ($smtp['segredo'] ?? false) === true && !str_contains(json_encode($ficha), 'smtp-guardada'), 'a ficha não traz a senha do SMTP: ' . json_encode($smtp));

[, , $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array('C007_Email_SMTP_Senha' => '') + $campos, envio: true, permissoes: array(), banco: $ana());
exigir(!str_contains($banco->passos[0] ?? '', 'C007_Email_SMTP_Senha'), 'vazia, a senha do SMTP fica como está: ' . ($banco->passos[0] ?? ''));

[, , $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array('C007_Email_SMTP_Senha' => 'NovaSmtp9') + $campos, envio: true, permissoes: array(), banco: $ana());
exigir(str_contains($banco->passos[0] ?? '', "C007_Email_SMTP_Senha = 'NovaSmtp9'"), 'preenchida, grava como veio, sem maiúsculas: ' . ($banco->passos[0] ?? ''));
$auditoria = implode("\n", array_filter($banco->passos, static fn (string $sql): bool => str_contains($sql, 'T162')));
exigir($auditoria !== '' && !str_contains($auditoria, 'NovaSmtp9') && !str_contains($auditoria, 'smtp-guardada') && str_contains($auditoria, "C007_Email_SMTP_Senha = \'***\'"), 'a T162 não guarda a senha do SMTP: ' . $auditoria);

// ADR 0031: com endereço, a gravação escreve a Hostinger, com o usuário SMTP igual ao endereço.
$gravacao = static fn (BancoFalso $banco): string => implode("\n", array_filter($banco->passos, static fn (string $sql): bool => str_starts_with($sql, 'UPDATE C007 ')));
[, $gravou, $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: $campos, envio: true, permissoes: array(), banco: $ana());
$sql = $gravacao($banco);
exigir(($gravou['ok'] ?? null) === true
    && str_contains($sql, "C007_Email_SMTP_Servidor = 'smtp.hostinger.com'") && str_contains($sql, "C007_Email_SMTP_Porta = '465'")
    && str_contains($sql, 'C007_Email_SMTP_Seguranca = 1') && str_contains($sql, "C007_Email_SMTP_Autenticacao = 'true'")
    && str_contains($sql, "C007_Email_SMTP_Usuario = 'ana@fixar.com.br'"), 'grava o SMTP da Hostinger: ' . $sql);
exigir(str_contains($sql, "C007_Email_POP_Servidor = 'imap.hostinger.com'") && str_contains($sql, 'C007_Email_POP_Porta = 993'), 'grava o IMAP da Hostinger, mesmo sem o recebimento ligado: ' . $sql);

// A senha: em branco mantém a gravada só com o mesmo endereço; endereço novo, ou sem senha gravada, exige.
use Fx\Dominio\Usuario\CaixaDeEmail;

[, $recusa, $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array('C007_Email' => 'ana.souza@fixar.com.br', 'C007_Email_SMTP_Senha' => '') + $campos, envio: true, permissoes: array(), banco: $ana());
exigir(($recusa['erros'] ?? array()) === array('C007_Email_SMTP_Senha' => CaixaDeEmail::SENHA_OBRIGATORIA) && $gravacao($banco) === '', 'trocar o endereço exige senha nova: ' . json_encode($recusa));
[, $gravou, $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array('C007_Email' => 'ana.souza@fixar.com.br', 'C007_Email_SMTP_Senha' => 'Caixa123') + $campos, envio: true, permissoes: array(), banco: $ana());
$sql = $gravacao($banco);
exigir(($gravou['ok'] ?? null) === true && str_contains($sql, "C007_Email_SMTP_Senha = 'Caixa123'") && str_contains($sql, "C007_Email_SMTP_Usuario = 'ana.souza@fixar.com.br'"), 'com a senha nova, grava o endereço novo: ' . $sql);
$auditoria = implode("\n", array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'T162')));
exigir($auditoria !== '' && !str_contains($auditoria, 'Caixa123'), 'a T162 não guarda a senha da caixa: ' . $auditoria);
$semSenha = static fn (): BancoFalso => (new BancoFalso())->quando('FROM C007', array(array('C007_Id' => '7', 'C007_Login' => 'ana', 'C007_Nome' => 'ANA', 'C007_Email' => 'ana@fixar.com.br', 'C007_Email_SMTP_Senha' => null)));
[, $recusa] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array('C007_Email_SMTP_Senha' => '') + $campos, envio: true, permissoes: array(), banco: $semSenha());
exigir(($recusa['erros'] ?? array()) === array('C007_Email_SMTP_Senha' => CaixaDeEmail::SENHA_OBRIGATORIA), 'endereço sem senha gravada exige senha: ' . json_encode($recusa));

// Sem endereço, a gravação apaga a caixa inteira: o envio volta a recusar.
[, $gravou, $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array('C007_Email' => '', 'C007_Email_SMTP_Senha' => '') + $campos, envio: true, permissoes: array(), banco: $ana());
$sql = $gravacao($banco);
foreach (array('C007_Email_SMTP_Servidor', 'C007_Email_SMTP_Porta', 'C007_Email_SMTP_Usuario', 'C007_Email_SMTP_Senha', 'C007_Email_POP_Servidor', 'C007_Email_POP_Porta') as $coluna) {
    exigir(($gravou['ok'] ?? null) === true && str_contains($sql, $coluna . ' = NULL'), 'sem endereço, apaga ' . $coluna . ': ' . $sql);
}
exigir(!str_contains($sql, 'hostinger'), 'sem endereço, não escreve a Hostinger: ' . $sql);
// Sem o endereço no envio, a caixa fica como está.
[, , $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: array_diff_key($campos, array('C007_Email' => '')), envio: true, permissoes: array(), banco: $ana());
exigir(!str_contains($gravacao($banco), 'C007_Email_SMTP'), 'sem o endereço no envio, não mexe na caixa: ' . $gravacao($banco));

// Ticket 04: o comando senha troca a senha de quem está na sessão, com a atual (senha.php do legado).
use Fx\Framework\Seguranca\Senha;
use Fx\Framework\Seguranca\TrocaDeSenha;
use Fx\Framework\Rota\Tela as Rota;

$comSenhas = static fn (): BancoFalso => (new BancoFalso())->quando('FROM C007', array(array(
    'C007_Id' => '7', 'C007_Nome' => 'ANA',
    'C007_Senha' => password_hash('Segredo1', PASSWORD_BCRYPT),
    'C007_Senha_Anterior_1' => base64_encode('Velha123'),
    'C007_Senha_Anterior_2' => '', 'C007_Senha_Anterior_3' => null,
)));
$trocar = static fn (array $envio, int $usuario = 7): array => pedirJson('cad', 'usuario', 'comando/senha', post: $envio, envio: true, permissoes: array(), banco: $comSenhas(), usuario: $usuario);

[, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', permissoes: array(), banco: $ana());
$comando = array_values(array_filter($ficha['comandos'] ?? array(), static fn (array $c): bool => $c['nome'] === 'senha'))[0] ?? array();
exigir(array_column($comando['campos'] ?? array(), 'id') === array('atual', 'nova', 'confirmacao') && array_unique(array_column($comando['campos'], 'segredo')) === array(true), 'a ficha tem o comando Alterar senha, com os três campos segredo: ' . json_encode($comando));

[, $r, $banco] = $trocar(array('atual' => 'Errada1x', 'nova' => 'NovaSenha9', 'confirmacao' => 'NovaSenha9'));
exigir(($r['erros']['atual'] ?? '') === Senha::ATUAL_ERRADA && !array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'UPDATE')), 'recusa a senha atual errada, sem gravar: ' . json_encode($r));
[, $r] = $trocar(array('atual' => 'Segredo1', 'nova' => 'NovaSenha9', 'confirmacao' => 'OutraSenha9'));
exigir(($r['erros']['confirmacao'] ?? '') === Senha::CONFIRMACAO, 'recusa a confirmação diferente: ' . json_encode($r));
[, $r] = $trocar(array('atual' => 'Segredo1', 'nova' => 'curta', 'confirmacao' => 'curta'));
exigir(str_contains($r['erros']['nova'] ?? '', 'entre 8 e 20') && str_contains($r['erros']['nova'], 'maiúscula') && str_contains($r['erros']['nova'], 'número'), 'recusa fora da política, com as mensagens do legado: ' . json_encode($r));
[, $r] = $trocar(array('atual' => 'Segredo1', 'nova' => 'Segredo1', 'confirmacao' => 'Segredo1'));
exigir(($r['erros']['nova'] ?? '') === Senha::REPETIDA, 'recusa repetir a atual: ' . json_encode($r));
[, $r] = $trocar(array('atual' => 'Segredo1', 'nova' => 'Velha123', 'confirmacao' => 'Velha123'));
exigir(($r['erros']['nova'] ?? '') === Senha::REPETIDA, 'recusa repetir uma anterior (base64): ' . json_encode($r));

[, $r, $banco] = $trocar(array('atual' => 'Segredo1', 'nova' => 'NovaSenha9', 'confirmacao' => 'NovaSenha9', 'acaoId' => '8'));
$update = array_values(array_filter($banco->passos, static fn (string $s): bool => str_starts_with($s, 'UPDATE C007')))[0] ?? '';
exigir($r === array('ok' => true, 'chave' => '7') && str_ends_with($update, "WHERE C007_Id = '7'"), 'grava sempre o usuário da sessão, e a resposta não leva hash: ' . json_encode($r) . $update);
preg_match_all("/'([^']*)'/", $update, $valores);
[$hash, $anterior1, $anterior2, $data] = $valores[1];
exigir(Senha::confere('NovaSenha9', $hash) && Senha::confere('Segredo1', $anterior1) && Senha::confere('Velha123', $anterior2) && str_contains($update, 'C007_Senha_Anterior_3 = NULL') && $data === date('Y-m-d'), 'grava o bcrypt, gira o histórico (a anterior em base64 só anda) e a data: ' . $update);
exigir(in_array('COMMIT', $banco->passos, true), 'numa transação');
$auditoria = implode('', array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'T162')));
exigir($auditoria !== '' && !str_contains($auditoria, '$2y$') && !str_contains($auditoria, base64_encode('Velha123')), 'audita sem a senha nem o hash: ' . $auditoria);

[, $r] = $trocar(array('atual' => 'Segredo1', 'nova' => 'NovaSenha9', 'confirmacao' => 'NovaSenha9'), 63);
exigir(($r['ok'] ?? null) === false && ($r['geral'] ?? '') === TrocaDeSenha::NAO_ACHADO, 'a conta 63 não troca a senha por aqui: ' . json_encode($r));

// Desktop: a janela do usuário tem desenho livre (ADR 0019, emenda da janela do usuário), e o nó
// HTML já traz o registro da sessão, que o desenho lê pelo formulário da rota. Nem o acaoId do
// endereço troca o registro.
foreach (array('', 'ficha') as $caminho) {
    $no = Rota::atender(true, new BancoFalso(), caminho: $caminho, query: 'acaoId=8', modulo: 'cad', tela: 'usuario', usuario: 7);
    exigir($no['corpo'] === '<div data-fx-tela="/fx/cad/usuario/" data-fx-livre="" data-fx-ficha="7"></div>', 'o nó abre o desenho livre no registro da sessão: ' . $no['corpo']);
}
$no = Rota::atender(true, new BancoFalso(), permissoes: array(84), modulo: 'cad', tela: 'usuarios', usuario: 7);
exigir($no['corpo'] === '<div data-fx-tela="/fx/cad/usuarios/"></div>', 'a tela sem registro abre na lista: ' . $no['corpo']);
