<?php

// A tela cad/usuariosapi (D178, legado cad030GridUsuariosApi e cad030FormUsuariosApi): a C029 248,
// o token como segredo e as regras da configuracoes/D178.php.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/autoload.php';
require_once dirname(__DIR__, 2) . '/framework/testes/apoio/teste-de-tela.php';

use Fx\Prog\Cad\Usuariosapi\Regras;

[$status] = pedirJson('cad', 'usuariosapi', permissoes: array(84));
exigir($status === 403, 'sem a C029 248 a tela recusa, mesmo com a 84');

[$status, $lista, $banco] = pedirJson('cad', 'usuariosapi', '', 'D178_Nome_Usuario=loja', permissoes: array(248));
exigir($status === 200 && array_column($lista['colunas'], 'rotulo') === array('Nome', 'Descrição', 'Empresa', 'Ativo', 'Produtos', 'Estoque (quantidade)', 'Estoque (disponibilidade)'), 'as colunas do legado: ' . json_encode(array_column($lista['colunas'] ?? array(), 'rotulo')));
exigir(array_column($lista['filtros'], 'id') === array('D178_Nome_Usuario', 'D178_Descricao_Usuario') && str_contains($banco->ultima('FROM D178'), "LIKE '%loja%'") && !str_contains($banco->ultima('FROM D178'), 'D178_Token'), 'os filtros, e a lista não lê o token: ' . $banco->ultima('FROM D178'));

$api = static fn (array $outro = array()): BancoFalso => (new BancoFalso())
    ->quando('D178_Id <> ', $outro)
    ->quando('FROM D178', array(array('D178_Id' => '4', 'D178_Key' => 'LOJA', 'D178_Token' => 'tok-guardado', 'D178_Nome_Usuario' => 'LOJA', 'D178_Flag_Ativo' => 'S', 'D178_C004_Id' => '1', 'D178_Permissao_Produto' => 'S', 'D178_Permissao_Estoque_Quantidade' => 'N', 'D178_Permissao_Estoque_Disponibilidade' => 'S')))
    ->quando('FROM C004', array(array('1' => '1')));
[$status, $ficha] = pedirJson('cad', 'usuariosapi', 'form', 'acaoId=4', permissoes: array(248), banco: $api());
$campos = array_column($ficha['campos'] ?? array(), null, 'id');
exigir($status === 200 && array_keys($campos) === array('D178_Key', 'D178_Token', 'D178_Descricao_Usuario', 'D178_Nome_Usuario', 'D178_Flag_Ativo', 'D178_C004_Id', 'D178_Permissao_Produto', 'D178_Permissao_Estoque_Disponibilidade', 'D178_Permissao_Estoque_Quantidade'), 'a ficha: key, token, nome, empresa e as permissões: ' . json_encode(array_keys($campos)));
exigir(($campos['D178_Token']['segredo'] ?? false) === true && !str_contains((string) json_encode($ficha), 'tok-guardado'), 'o token é segredo e não volta');

$gravar = static fn (array $post, BancoFalso $banco, string $query = ''): array => pedirJson('cad', 'usuariosapi', 'form', $query, post: $post, envio: true, permissoes: array(248), banco: $banco);
$novo = array('D178_Key' => 'loja', 'D178_Nome_Usuario' => 'Loja', 'D178_Flag_Ativo' => 'S', 'D178_C004_Id' => '1', 'D178_Permissao_Produto' => 'S', 'D178_Permissao_Estoque_Disponibilidade' => 'N', 'D178_Permissao_Estoque_Quantidade' => 'N');
[, $r, $banco] = $gravar(array('D178_Key' => '', 'D178_Nome_Usuario' => '', 'D178_Token' => '') + $novo, $api());
exigir(array_keys($r['erros'] ?? array()) === array('D178_Key', 'D178_Nome_Usuario') && $banco->passos === array(), 'key e nome obrigatórios (configuracoes/D178.php): ' . json_encode($r));
[, $r] = $gravar($novo + array('D178_Token' => ''), $api());
exigir(($r['erros']['D178_Token'] ?? '') === Regras::SEM_TOKEN, 'a inclusão exige o token: ' . json_encode($r));
[, $r] = $gravar($novo + array('D178_Token' => 'Tok-Novo'), $api(array(array('D178_Id' => '7'))));
exigir(($r['erros']['D178_Token'] ?? '') === Regras::REPETIDO, 'a key e o token juntos são únicos: ' . json_encode($r));
[, $r, $banco] = $gravar($novo + array('D178_Token' => 'Tok-Novo'), $api());
$auditoria = implode('', array_filter($banco->passos, static fn (string $s): bool => str_contains($s, 'T162')));
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'INSERT INTO D178 ') && str_contains($banco->passos[0], "'Tok-Novo'") && str_contains($banco->passos[0], "'LOJA'"), 'inclui com o token como digitado: ' . json_encode($banco->passos));
exigir($auditoria !== '' && !str_contains($auditoria, 'Tok-Novo'), 'a T162 não guarda o token: ' . $auditoria);
[, $r, $banco] = $gravar($novo + array('D178_Token' => ''), $api(), 'acaoId=4');
exigir(($r['ok'] ?? null) === true && str_starts_with($banco->passos[0] ?? '', 'UPDATE D178 SET') && !str_contains($banco->passos[0], 'D178_Token'), 'na alteração, o token em branco fica o gravado: ' . json_encode($banco->passos));
