#!/usr/bin/env bash
# A senha trocada pelo link do e-mail do Hardness vale na entrada, com o acesso já virado para as
# tabelas próprias (docs/adr/0061), e a antiga deixa de valer.
# Escreve na base: cria um usuário de teste sem empresa, liga a fonte própria enquanto roda e, no
# fim, apaga o usuário e devolve a fonte. Nunca aponte para a produção.
#   BASE_URL=http://127.0.0.1:8080 WEB=<contêiner web> testes/senha-redefinida-vale-no-login.sh
set -euo pipefail

base="${BASE_URL:-http://127.0.0.1:8080}"
web="${WEB:-$(docker compose ps -q web)}"
falhou=0

banco() {
  docker exec -i -e ACAO="$1" -e FONTE="${2:-}" "$web" php <<'P'
<?php
require '/backend/autoload.php';
use Fx\Dominio\Acesso\Estrutura;
use Fx\Dominio\Acesso\Reflexo;
$banco = Fx\Framework\Banco\Configuracao::doAmbiente(getenv())->conectar();
$login = 'teste_senha_link';
Estrutura::garantir($banco);
$apagar = static function () use ($banco, $login): void {
    $banco->executar('DELETE FROM C007 WHERE C007_Login = ?', array($login));
    foreach ($banco->consultar('SELECT id FROM fx_usuario WHERE login = ?', array($login)) as $u) {
        Reflexo::usuario($banco, (int) $u['id']);
    }
};
$fonte = static fn (string $valor) => $banco->executar("REPLACE INTO fx_acesso_estado (chave, valor) VALUES ('fonte', ?)", array($valor));
$apagar();
if (getenv('ACAO') === 'apagar') {
    getenv('FONTE') === '-' ? $banco->executar("DELETE FROM fx_acesso_estado WHERE chave = 'fonte'") : $fonte((string) getenv('FONTE'));
    exit;
}
$antes = $banco->consultar("SELECT valor FROM fx_acesso_estado WHERE chave = 'fonte'")[0]['valor'] ?? '-';
$hash = password_hash('Antiga123', PASSWORD_BCRYPT);
$banco->executar("INSERT INTO C007 (C007_Login, C007_Nome, C007_Senha, C007_Email, C007_Ativo, C007_Tema_Layout) VALUES (?, 'Teste', ?, 'invalido', 'S', '')", array($login, $hash));
$id = (int) $banco->consultar('SELECT C007_Id FROM C007 WHERE C007_Login = ?', array($login))[0]['C007_Id'];
Reflexo::usuario($banco, $id) || exit(1);
$fonte('fx');
$dados = $id . '.' . (time() + 600);
$assinatura = hash_hmac('sha256', $dados, hash('sha256', 'hardness-recuperacao-senha-v1|' . $hash));
echo $antes, ' ', rtrim(strtr(base64_encode($dados . '.' . $assinatura), '+/', '-_'), '=');
P
}

# Sem empresa, a senha certa para em "Não há empresa ativa" e a errada em "Login ou senha inválidos": não abre sessão.
entrar() {
  local r
  r="$(curl -sS --max-time 30 -H 'Content-Type: application/json' -d "{\"login\":\"teste_senha_link\",\"senha\":\"$1\"}" "$base/fx/entrar.php")"
  if [[ "$r" != *"$2"* ]]; then
    echo "FALHOU: $3: a entrada respondeu '$r'; esperado '$2'" >&2
    falhou=1
  fi
}

fonte=''
trap '[ -z "$fonte" ] || banco apagar "$fonte"' EXIT
saida="$(banco criar)"
fonte="${saida%% *}"
token="${saida#* }"

entrar Antiga123 'Não há empresa ativa' 'antes da troca, a senha antiga'
pagina="$(curl -sS --max-time 30 -d "token=$token&novaSenha=NovaSenha9&confirmacaoNovaSenha=NovaSenha9" "$base/login/redefinir_senha.php")"
if [[ "$pagina" != *'Senha alterada com sucesso'* ]]; then
  echo "FALHOU: a página do link não trocou a senha" >&2
  falhou=1
fi
entrar NovaSenha9 'Não há empresa ativa' 'depois da troca, a senha nova'
entrar Antiga123 'Login ou senha inválidos' 'depois da troca, a senha antiga'

[ "$falhou" -eq 0 ] || exit 1
echo "A senha trocada pelo link vale na entrada."
