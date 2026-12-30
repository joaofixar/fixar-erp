#!/usr/bin/env bash
# As contas do fornecedor (root, hard_*) recebem 403 em toda porta que fica no ar, antes de
# qualquer código do Hardness (docs/adr/0075). A regra mora no arquivo pré-carregado
# infra/docker/php/compatibilidade{,.prod}.php.
# Pela base no ar, sem sessão e sem escrever nada:
#   BASE_URL=http://127.0.0.1:8080 testes/contas-do-fornecedor-nao-entram.sh
# Com WEB=<contêiner web>, confere também o log.
# Com CONTA63=1 (e WEB), cria uma conta 63 fictícia, de login comum, e uma pessoa comum; entra com a 63
# pela porta nova, tenta a 63 com senha errada em cada porta e apaga as duas. Só numa base descartável,
# sem a conta 63; nunca na compartilhada nem na produção.
set -euo pipefail

base="${BASE_URL:-http://127.0.0.1:8080}"
web="${WEB:-}"
falhou=0
corpo="$(mktemp)"
trap 'rm -f "$corpo"' EXIT

reclamar() {
  echo "FALHOU: $1" >&2
  falhou=1
}

# Cada pedido sai de um IP de cliente próprio, para o limite de tentativas do nginx não responder no lugar.
pedidos=0
pedir() {
  pedidos=$((pedidos + 1))
  curl -sS --max-time 30 -o "$corpo" -w '%{http_code}' -H "CF-Connecting-IP: 203.0.113.$pedidos" "$@"
}

recusado() {
  local rotulo="$1" status
  shift
  status="$(pedir "$@")"
  if [ "$status" != 403 ] || [ "$(cat "$corpo")" != 'Acesso negado.' ]; then
    reclamar "$rotulo respondeu $status; esperado o 403 da regra"
  fi
}

passa() {
  local rotulo="$1"
  shift
  pedir "$@" >/dev/null
  [ "$(cat "$corpo")" != 'Acesso negado.' ] || reclamar "$rotulo foi barrado pela regra"
}

antiga="$base/hardness3/outros/login/index.php"

# Endereço, campo do login e campo da senha.
portas="$(cat <<'PORTAS'
/hardness3/outros/login/index.php login senha
/hardness3/outros/login/index_api.php login senha
/hardness3/outros/loginPdv/index.php login senha
/hardness3/outros/loginb2b/index.php login senha
/hardness3/outros/b2b/index.php login senha
/hardness3/old/login.php l s
/hardness3/old/lib/login.php l s
/hardness3/mobile/coletor/validarLoginPorUser.php login senha
/hardness3/mobile/honeywell/validaSessao.php login senha
/hardness3/mobile/tablet_nao_usar/login.php login senha
/hardness3/mobile/tablet_separacao/login.php login password
/hardness3/mobile/tablet_separacao/qr-login.php tablet_separacao_qr_login tablet_separacao_qr_password
/hardness3/inecel/apontamento/index.php login senha
/hardness3/inecel/coletor/index.php login senha
/hardness3/inecel/coletor/index_api.php login senha
/hardness3/inecel/rh/index.php login senha
/hardness3/observability/public/index.php login senha
/balanco/login.php login password
/balanco/qr-login.php balanco_qr_login balanco_qr_password
/apontamento/login.php login password
/sistema/funcoes/login/login/ telaLoginForm[Login] telaLoginForm[Senha]
/sistema/funcoes/autoriza/form/ form-autorizaForm[C035_Login] form-autorizaForm[C035_Senha]
/sistema/funcoes/autoriza/formAbrirGaveta/ form-autorizaForm[login] form-autorizaForm[senha]
/ven/ven003/form_func-ajax/verificarAutorizacaoCupom/ login pass
/fx/entrar.php login senha
PORTAS
)"

echo "Cada porta, com o nome do campo dela"
while read -r caminho campo _; do
  recusado "$caminho ($campo)" --data-urlencode "$campo=hard_teste" -d senha=x "$base$caminho"
  passa "$caminho ($campo) com login comum" --data-urlencode "$campo=ninguem-com-este-login" -d senha=x "$base$caminho"
done <<<"$portas"

echo "Maiúsculas, espaços em volta e a forma do pedido não contornam a regra"
for conta in root ROOT ' root ' hard_ 'HARD_X' '  Hard_Suporte ' $'\thard_x\n'; do
  recusado "login '$conta'" --data-urlencode "login=$conta" -d senha=x "$antiga"
done
recusado 'login no endereço' "$base/hardness3/mobile/tablet_nao_usar/login.php?login=hard_teste&senha=x"
recusado 'login no endereço, com outro no corpo' -d login=comum -d senha=x "$antiga?login=hard_teste"
recusado 'login no cookie' -b 'login=hard_teste' -d senha=x "$antiga"
recusado 'login em multipart' -F login=hard_teste -F senha=x "$antiga"

echo "A porta nova recusa pela própria resposta"
pedir -H 'Content-Type: application/json' -d '{"login":"hard_teste","senha":"x"}' "$base/fx/entrar.php" >/dev/null
grep -q '"recusa":"Login ou senha inválidos."' "$corpo" || reclamar "a porta nova respondeu $(cat "$corpo")"

echo "Quem só tem o nome parecido passa"
for conta in rooteiro hardware; do
  passa "login '$conta'" --data-urlencode "login=$conta" -d senha=x "$antiga"
done

if [ -n "$web" ]; then
  echo "O log tem a tentativa e a origem, numa linha só e sem a senha"
  marca="$RANDOM$RANDOM"
  recusado 'o pedido do log' -H 'X-Forwarded-For: 198.51.100.7' \
    --data-urlencode "login=hard_$marca"$'\nlinha-forjada' -d "senha=segredo-$marca" "$antiga"
  sleep 1
  log="$(docker logs --since 1m "$web" 2>&1)"
  grep -q "conta do fornecedor recusada.*hard_$marca.*linha-forjada.*198\.51\.100\.7" <<<"$log" \
    || reclamar 'o log não tem a tentativa e a origem numa linha'
  ! grep -q "segredo-$marca" <<<"$log" || reclamar 'o log tem a senha'
fi

if [ "${CONTA63:-}" = 1 ]; then
  : "${web:?CONTA63 pede o WEB}"
  echo "A conta 63 entra pela porta nova com a própria senha"
  senha="$(od -An -N12 -tx1 /dev/urandom | tr -d ' \n')"
  banco() {
    docker exec -i -e ACAO="$1" -e SENHA="$senha" "$web" php <<'P'
<?php
require '/backend/autoload.php';
$banco = Fx\Framework\Banco\Configuracao::doAmbiente(getenv())->conectar();
if (getenv('ACAO') === 'apagar') {
    $banco->executar("DELETE C019 FROM C019 JOIN C007 ON C007_Id = C019_C007_Id WHERE C007_Login IN ('teste_conta_63', 'teste_conta_comum')");
    $banco->executar("DELETE FROM C007 WHERE C007_Login IN ('teste_conta_63', 'teste_conta_comum')");
    exit;
}
if ($banco->consultar('SELECT C007_Id FROM C007 WHERE C007_Id IN (63, 64)') !== array()) {
    fwrite(STDERR, "A base já tem a conta 63 ou a 64: não é descartável.\n");
    exit(1);
}
// A comum tem a senha no formato antigo, o único que o tablet marcado para não usar aceita.
foreach (array('63' => 'teste_conta_63', '64' => 'teste_conta_comum') as $id => $login) {
    $senha = (string) getenv('SENHA');
    $banco->executar(
        "INSERT INTO C007 (C007_Id, C007_Login, C007_Senha, C007_Nome, C007_Ativo, C007_Flag_Ausente, C007_Dispositivo_Acesso)"
        . " VALUES (?, ?, ?, 'Teste', 'S', 'N', 0)",
        array($id, $login, $id === 63 ? password_hash($senha, PASSWORD_BCRYPT) : base64_encode($senha))
    );
    $banco->executar("INSERT INTO C019 (C019_C021_Id, C019_C004_Id, C019_C007_Id) SELECT MIN(C021_Id), (SELECT MIN(C004_Id) FROM C004 WHERE C004_Flag_Ativo = 'S'), ? FROM C021", array($id));
}
P
  }
  # Quantas sessões no servidor são da conta $1. Apaga as que acha, para a porta seguinte começar do zero.
  sessoes_da() {
    docker exec -i -e CONTA="$1" "$web" php <<'P'
<?php
$achadas = 0;
foreach (glob((ini_get('session.save_path') ?: sys_get_temp_dir()) . '/sess_*') as $arquivo) {
    if (preg_match('/(?:i:|s:2:")' . getenv('CONTA') . '"?;/', (string) file_get_contents($arquivo)) === 1) {
        $achadas++;
        unlink($arquivo);
    }
}
echo $achadas;
P
  }
  # O formulário com token pede a página antes; quem não tem token ignora o campo a mais.
  tentar() {
    local caminho="$1" campo="$2" login="$3" campo_da_senha="$4" senha_tentada="$5" jarro token
    jarro="$(mktemp)"
    pedir -b "$jarro" -c "$jarro" "$base$caminho" >/dev/null
    token="$(sed -n 's/.*name="csrf" value="\([^"]*\)".*/\1/p' "$corpo" | head -1)"
    pedir -b "$jarro" -c "$jarro" --data-urlencode "$campo=$login" --data-urlencode "$campo_da_senha=$senha_tentada" --data-urlencode "csrf=$token" "$base$caminho" >"$corpo.status"
    [ "$(cat "$corpo.status")" != 429 ] || reclamar "$caminho: o limite de tentativas respondeu no lugar da porta"
    rm -f "$jarro" "$corpo.status"
  }
  banco criar
  sessoes_da 63 >/dev/null
  trap 'rm -f "$corpo"; banco apagar' EXIT
  pedir -H 'Content-Type: application/json' -d "{\"login\":\"teste_conta_63\",\"senha\":\"$senha\"}" "$base/fx/entrar.php" >/dev/null
  grep -q '"destino"' "$corpo" || reclamar "a conta 63 não entrou: $(cat "$corpo")"
  [ "$(sessoes_da 63)" = 1 ] || reclamar 'a sessão da conta 63 não foi achada: a conferência das portas não valeria'
  pedir -H 'Content-Type: application/json' -d '{"login":"teste_conta_63","senha":"outra"}' "$base/fx/entrar.php" >/dev/null
  grep -q '"recusa"' "$corpo" || reclamar "a conta 63 entrou com outra senha: $(cat "$corpo")"

  echo "A conta 63, de login comum, não abre sessão em porta nenhuma com senha errada nem com as fixas do fornecedor"
  # As fixas saem do código do fornecedor na hora, para não ficarem escritas aqui.
  mapfile -t fixas < <(docker exec "$web" sh -c "cd /var/www/html/hardness3 && grep -hoE \"base64_encode\('[^']+'\)\" mobile/tablet_nao_usar/login.php outros/loginPdv/index.php prog/sistema/funcoes/login.php" | sed "s/^[^']*'//; s/'.*//" | sort -u)
  [ "${#fixas[@]}" -gt 0 ] || reclamar 'não achou as senhas fixas do fornecedor: reveja a busca'
  while read -r caminho campo campo_da_senha; do
    login=teste_conta_63
    # Estas recebem o código do usuário no campo do login.
    case "$caminho" in */honeywell/* | */validaLoginPorId.php) login=63 ;; esac
    for tentada in errada "${fixas[@]}"; do
      tentar "$caminho" "$campo" "$login" "$campo_da_senha" "$tentada" </dev/null
      [ "$(sessoes_da 63)" = 0 ] || reclamar "$caminho abriu sessão da conta 63 sem a senha dela"
    done
  done <<<"$portas
/hardness3/mobile/phone/login.php login senha
/hardness3/mobile/honeywell/verificaLogin.php scan senha
/hardness3/mobile/coletor/validaLoginPorId.php idUsuario senha"

  echo "No tablet marcado para não usar, só a conta 63 é recusada"
  tentar /hardness3/mobile/tablet_nao_usar/login.php login teste_conta_comum senha "$senha"
  [ "$(sessoes_da 64)" = 1 ] || reclamar 'a conta comum não entrou no tablet marcado para não usar'
fi

[ "$falhou" -eq 0 ] || exit 1
echo "As contas do fornecedor não entram por nenhuma porta."
