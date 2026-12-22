<?php

// A tela cad/usuario (a janela do usuário no shell, legado cad030FormCadastroUsuarioSimples) abre direto
// no cadastro de quem está na sessão (Tela\Base::registro): sem lista, sem incluir, sem abrir nem
// gravar outro usuário. A conta 63 abre o próprio cadastro como as outras (ADR 0036).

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
// nunca a senha.
[$status, $sessao] = pedirJson('cad', 'usuario', 'consulta/sessao', banco: $ana());
exigir($status === 200 && $sessao === array('login' => 'ana', 'nome' => 'ANA SILVA', 'avatar' => null), 'a consulta sessao dá o login e o nome, e sem armazenador não há avatar: ' . json_encode($sessao));
// Meu acesso (ADR 0061): as seções do inspetor de Usuários, de quem está na sessão, sem a C029 84.
[$status, $acesso] = pedirJson('cad', 'usuario', 'consulta/acesso', banco: $ana());
exigir($status === 200 && array_column($acesso['secoes'] ?? array(), 'titulo') === array('Acesso', 'Comercial', 'Empresas') && !str_contains((string) json_encode($acesso), '$2y$'), 'a consulta acesso dá o meu acesso, sem senha: ' . json_encode($acesso));
[$status] = pedirJson('cad', 'usuario', 'consulta/sessao', banco: $ana(), usuario: 63);
exigir($status === 200, 'a consulta sessao responde também à conta 63 (ADR 0036)');

[$status, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', permissoes: array(), banco: $ana());
$ids = array_column($ficha['campos'] ?? array(), 'id');
exigir($status === 200 && in_array('C007_Nome', $ids, true) && !in_array('C007_Email_POP_Servidor', $ids, true), 'abre a ficha do próprio usuário: ' . json_encode($ids));
exigir(($ficha['cabecalho'] ?? null) === array('titulo' => 'ANA SILVA', 'resumo' => array(array('rotulo' => 'Login', 'valor' => 'ana')), 'selos' => array()), 'o cabeçalho da janela é o nome, com o login: ' . json_encode($ficha['cabecalho'] ?? null));
exigir(!str_contains(json_encode($ficha), 'C007_Senha"') && !str_contains(json_encode($ficha), '$2y$'), 'a ficha não leva a senha nem o hash');
exigir(!array_filter($ficha['comandos'] ?? array(), static fn (array $c): bool => ($c['nome'] ?? '') === 'excluir'), 'a ficha não exclui');

// ADR 0070: a caixa de e-mail mostra endereço, senha e assinatura, e nunca o servidor, nem com o
// recebimento de e-mail ligado.
$daCaixa = static fn (array $ids): array => array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'C007_Email')));
[, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', permissoes: array(), banco: $ana(), hardness: array('C031' => array('recebimentoEmail' => 'S')));
exigir($daCaixa(array_column($ficha['campos'] ?? array(), 'id')) === array('C007_Email', 'C007_Email_SMTP_Senha', 'C007_Email_Assinatura'), 'a caixa só pede endereço, senha e assinatura: ' . json_encode(array_column($ficha['campos'] ?? array(), 'id')));
$assinatura = array_values(array_filter($ficha['campos'], static fn (array $c): bool => $c['id'] === 'C007_Email_Assinatura'))[0] ?? array();
exigir(($assinatura['tipo'] ?? '') === 'html' && ($assinatura['imagens'] ?? '') === 'imagemAssinatura', 'a assinatura é texto formatado com imagens: ' . json_encode($assinatura));

[$status] = pedirJson('cad', 'usuario', 'form', 'acaoId=8', permissoes: array(), banco: $ana());
exigir($status === 404, 'não abre o cadastro de outro usuário');
[$status] = pedirJson('cad', 'usuario', 'form', permissoes: array(), banco: $ana());
exigir($status === 404, 'não abre a ficha de inclusão');

[, $recusa, $banco] = pedirJson('cad', 'usuario', 'form', 'acaoId=8', post: $campos, envio: true, permissoes: array(), banco: $ana());
exigir(($recusa['ok'] ?? null) === false && $banco->passos === array(), 'não grava outro usuário: ' . json_encode($recusa));
[, $recusa, $banco] = pedirJson('cad', 'usuario', 'form', post: $campos, envio: true, permissoes: array(), banco: $ana());
exigir(($recusa['ok'] ?? null) === false && $banco->passos === array(), 'não inclui: ' . json_encode($recusa));

[$status] = pedirJson('cad', 'usuario', 'form', 'acaoId=63', permissoes: array(), banco: $ana(), usuario: 63);
exigir($status === 200, 'a conta 63 abre o próprio cadastro (ADR 0036)');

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
exigir(array_keys($recusa['erros'] ?? array()) === array('C007_Nome'), 'nome obrigatório (configuracoes/C007.php); o CPF saiu da janela: ' . json_encode($recusa));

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

// ADR 0070: com endereço, a gravação escreve o provedor do ambiente (sem variável, a Hostinger), com o usuário SMTP igual ao endereço.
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
exigir(($r['ok'] ?? null) === true, 'a conta 63 troca a própria senha como as outras (ADR 0036): ' . json_encode($r));

// Desktop: a janela do usuário tem desenho livre (ADR 0019, emenda da janela do usuário), e o nó
// HTML já traz o registro da sessão, que o desenho lê pelo formulário da rota. Nem o acaoId do
// endereço troca o registro.
foreach (array('', 'ficha') as $caminho) {
    $no = Rota::atender(true, new BancoFalso(), caminho: $caminho, query: 'acaoId=8', modulo: 'cad', tela: 'usuario', usuario: 7);
    exigir($no['corpo'] === '<div data-fx-tela="/fx/cad/usuario/" data-fx-livre="" data-fx-ficha="7"></div>', 'o nó abre o desenho livre no registro da sessão: ' . $no['corpo']);
}
$no = Rota::atender(true, new BancoFalso(), permissoes: array(84), modulo: 'cad', tela: 'usuarios', usuario: 7);
exigir($no['corpo'] === '<div data-fx-tela="/fx/cad/usuarios/"></div>', 'a tela sem registro abre na lista: ' . $no['corpo']);

// Ticket 04 de usuario-no-shell (ADR 0032): o avatar é um comando da própria pessoa, separado do
// Gravar, guardado privado no armazenador do ERP. Aqui o armazenador é o falso: nada fala com o
// Cloudflare. A janela recorta e converte; a rota só aceita o WebP quadrado de 256 px, até 2 MB.
use Fx\Dominio\Usuario\Avatar;

$webp = static function (int $largura, int $altura = 0, int $enchimento = 0): string {
    $chunk = 'VP8X' . pack('V', 10) . "\0\0\0\0" . substr(pack('V', $largura - 1), 0, 3) . substr(pack('V', ($altura ?: $largura) - 1), 0, 3);
    return 'RIFF' . pack('V', strlen($chunk) + 4 + $enchimento) . 'WEBP' . $chunk . str_repeat("\0", $enchimento);
};
$png = "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('NN', 256, 256) . "\x08\x06\0\0\0" . pack('N', 0);
$enviado = static function (string $conteudo, string $nome = 'avatar.webp'): array {
    $origem = tempnam(sys_get_temp_dir(), 'avatar');
    file_put_contents($origem, $conteudo);
    return array('imagem' => array('nome' => $nome, 'origem' => $origem));
};
$trocarAvatar = static fn (ArmazenadorFalso $armazem, array $arquivos, int $usuario = 7): array
    => pedirJson('cad', 'usuario', 'comando/avatar', post: array('chave' => (string) $usuario), envio: true, banco: $ana(), usuario: $usuario, arquivos: $arquivos, armazenador: $armazem);
$sessaoDe = static fn (ArmazenadorFalso $armazem, int $empresa = 3): array
    => pedirJson('cad', 'usuario', 'consulta/sessao', banco: $ana(), hardness: array('empresaAtual' => $empresa), armazenador: $armazem)[1];
$chave = 'usuarios/7/avatar.webp';

$armazem = new ArmazenadorFalso();
[, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', banco: $ana(), armazenador: $armazem);
$doAvatar = array_values(array_filter($ficha['comandos'] ?? array(), static fn (array $c): bool => $c['nome'] === 'avatar'))[0] ?? array();
exigir(($doAvatar['campos'][0]['id'] ?? '') === 'imagem' && ($doAvatar['campos'][0]['tipo'] ?? '') === 'arquivo' && in_array('semAvatar', array_column($ficha['comandos'], 'nome'), true), 'a janela tem os comandos do avatar: ' . json_encode($ficha['comandos'] ?? null));
exigir($sessaoDe($armazem)['avatar'] === null, 'sem imagem, a sessão não dá endereço: o shell mostra a inicial');

[, $r] = $trocarAvatar($armazem, $enviado($webp(256)));
exigir($r === array('ok' => true, 'chave' => '7') && array_keys($armazem->objetos) === array($chave) && $armazem->objetos[$chave] === array('conteudo' => $webp(256), 'tipo' => 'image/webp'), 'confirmar o recorte grava o WebP na hora: ' . json_encode($r));
$sessao = $sessaoDe($armazem);
exigir($sessao['avatar'] === $armazem->endereco($chave, Avatar::VALIDADE), 'a sessão dá o endereço temporário do arquivo privado: ' . json_encode($sessao));
exigir($sessaoDe($armazem, 5)['avatar'] === $sessao['avatar'], 'a mesma imagem em qualquer empresa da sessão');

[, $r] = $trocarAvatar($armazem, $enviado($webp(256, 256, 40)));
exigir(($r['ok'] ?? null) === true && array_keys($armazem->objetos) === array($chave) && $armazem->objetos[$chave]['conteudo'] === $webp(256, 256, 40), 'um novo envio substitui o anterior: ' . json_encode(array_keys($armazem->objetos)));

// Recusado antes de gravar: outro tipo, outro tamanho, ou mais de 2 MB. O arquivo anterior fica.
$antes = $armazem->objetos;
foreach (array(
    'PNG' => $enviado($png, 'avatar.png'),
    'PNG com nome de WebP' => $enviado($png),
    'texto' => $enviado('não sou imagem'),
    'WebP de 300 px' => $enviado($webp(300)),
    'WebP que não é quadrado' => $enviado($webp(256, 200)),
    'mais de 2 MB' => $enviado($webp(256, 256, Avatar::TAMANHO_MAXIMO)),
) as $caso => $arquivos) {
    [, $r] = $trocarAvatar($armazem, $arquivos);
    exigir(($r['ok'] ?? null) === false && ($r['erros']['imagem'] ?? '') !== '' && $armazem->objetos === $antes, 'recusa ' . $caso . ' sem gravar: ' . json_encode($r));
}
[, $r] = $trocarAvatar($armazem, array());
exigir(($r['ok'] ?? null) === false && $armazem->objetos === $antes, 'sem arquivo, nada grava: ' . json_encode($r));

// Se o envio falha, a imagem anterior permanece e a janela diz que não gravou.
$armazem->falhar = true;
[, $r] = $trocarAvatar($armazem, $enviado($webp(256)));
exigir($r === array('ok' => false, 'geral' => Avatar::NAO_GRAVOU) && $armazem->objetos === $antes, 'a falha do armazenador diz que não gravou e mantém a anterior: ' . json_encode($r));
[, $r] = pedirJson('cad', 'usuario', 'comando/semAvatar', post: array('chave' => '7'), envio: true, banco: $ana(), armazenador: $armazem);
exigir($r === array('ok' => false, 'geral' => Avatar::NAO_REMOVEU) && $armazem->objetos === $antes, 'a falha ao remover também diz: ' . json_encode($r));
$armazem->falhar = false;

// Remover apaga o arquivo na hora e volta a inicial.
[, $r] = pedirJson('cad', 'usuario', 'comando/semAvatar', post: array('chave' => '7'), envio: true, banco: $ana(), armazenador: $armazem);
exigir($r === array('ok' => true, 'chave' => '7') && $armazem->objetos === array() && $sessaoDe($armazem)['avatar'] === null, 'remover apaga o arquivo: ' . json_encode($r));

// O avatar é sempre o de quem está na sessão: a chave do envio não troca o dono. A conta 63 troca o dela (ADR 0036).
[, $r] = pedirJson('cad', 'usuario', 'comando/avatar', post: array('chave' => '8'), envio: true, banco: $ana(), arquivos: $enviado($webp(256)), armazenador: $armazem);
exigir(($r['ok'] ?? null) === true && array_keys($armazem->objetos) === array($chave), 'o envio grava só o avatar da sessão: ' . json_encode(array_keys($armazem->objetos)));
$armazem->objetos = array();
[, $r] = $trocarAvatar($armazem, $enviado($webp(256)), 63);
exigir(($r['ok'] ?? null) === true && ($r['chave'] ?? null) === '63', 'a conta 63 troca o próprio avatar: ' . json_encode($r));
$armazem->objetos = array();

// O Gravar do cadastro não mexe na imagem.
$armazem->objetos = array($chave => array('conteudo' => $webp(256), 'tipo' => 'image/webp'));
$armazem->removidos = array();
pedirJson('cad', 'usuario', 'form', 'acaoId=7', post: $campos, envio: true, banco: $ana(), armazenador: $armazem);
exigir(array_keys($armazem->objetos) === array($chave) && $armazem->removidos === array(), 'gravar o cadastro não troca nem apaga o avatar');

// Sem armazenador (a Base local sem o R2), a janela não oferece a troca, e o comando diz por quê.
[, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', banco: $ana());
exigir(array_column($ficha['comandos'] ?? array(), 'nome') === array('senha'), 'sem armazenador, só o Alterar senha: ' . json_encode(array_column($ficha['comandos'] ?? array(), 'nome')));
[, $r] = pedirJson('cad', 'usuario', 'comando/avatar', post: array('chave' => '7'), envio: true, banco: $ana(), arquivos: $enviado($webp(256)));
exigir($r === array('ok' => false, 'geral' => Avatar::INDISPONIVEL), 'sem armazenador, o comando recusa: ' . json_encode($r));

// A imagem da assinatura (editor de texto formatado): PNG ou JPEG até 1600 px e 1 MB, guardada pelo
// sha256 do conteúdo; o endereço público vai na chave da resposta, para o editor inserir.
use Fx\Dominio\Usuario\ImagemDeAssinatura;

$armazem = new ArmazenadorFalso();
[, $ficha] = pedirJson('cad', 'usuario', 'form', 'acaoId=7', banco: $ana(), armazenador: $armazem);
$daImagem = array_values(array_filter($ficha['comandos'] ?? array(), static fn (array $c): bool => $c['nome'] === ImagemDeAssinatura::COMANDO))[0] ?? array();
exigir(($daImagem['escondido'] ?? false) === true && ($daImagem['campos'][0]['tipo'] ?? '') === 'arquivo', 'a ficha tem o comando escondido da imagem: ' . json_encode($daImagem));
$mandarImagem = static fn (array $arquivos): array
    => pedirJson('cad', 'usuario', 'comando/' . ImagemDeAssinatura::COMANDO, post: array('chave' => '7'), envio: true, banco: $ana(), arquivos: $arquivos, armazenador: $armazem)[1];
$r = $mandarImagem($enviado($png, 'logo.png'));
$esperada = 'assinaturas/' . hash('sha256', $png) . '.png';
exigir($r === array('ok' => true, 'chave' => '/fx/imagem/' . $esperada) && ($armazem->objetos[$esperada]['tipo'] ?? '') === 'image/png', 'o PNG sobe com o nome do conteúdo: ' . json_encode($r));
exigir(ImagemDeAssinatura::chaveAceita($esperada) && !ImagemDeAssinatura::chaveAceita('usuarios/7/avatar.webp') && !ImagemDeAssinatura::chaveAceita('assinaturas/../x.png'), 'o endereço público só serve imagens de assinatura');
$grande = "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('NN', 2000, 100) . "\x08\x06\0\0\0" . pack('N', 0);
foreach (array('WebP' => $enviado($webp(256)), 'WebP com nome de PNG' => $enviado($webp(256), 'logo.png'), 'texto' => $enviado('oi', 'logo.png'), 'mais de 1600 px' => $enviado($grande, 'logo.png')) as $caso => $arquivos) {
    $r = $mandarImagem($arquivos);
    exigir(($r['erros']['imagem'] ?? '') !== '' && count($armazem->objetos) === 1, 'recusa ' . $caso . ': ' . json_encode($r));
}
