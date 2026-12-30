#!/usr/bin/env bash
# As contas do fornecedor (root, hard_*) recebem 403 em toda porta que fica no ar, antes de
# qualquer código do Hardness (docs/adr/0075). A regra mora no arquivo pré-carregado
# infra/docker/php/compatibilidade{,.prod}.php.
# Pela base no ar, sem sessão e sem escrever nada:
#   BASE_URL=http://127.0.0.1:8080 testes/contas-do-fornecedor-nao-entram.sh
# Com WEB=<contêiner web>, confere também o log.
# Com CONTA63=1 (e WEB), cria uma conta 63 fictícia, entra com ela pela porta nova e apaga. Só numa
# base descartável, sem a conta 63; nunca na compartilhada nem na produção.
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

echo "Cada porta, com o nome do campo dela"
while read -r caminho campo; do
  recusado "$caminho ($campo)" --data-urlencode "$campo=hard_teste" -d senha=x "$base$caminho"
  passa "$caminho ($campo) com login comum" --data-urlencode "$campo=ninguem-com-este-login" -d senha=x "$base$caminho"
done <<'PORTAS'
/hardness3/outros/login/index.php login
/hardness3/outros/login/index_api.php login
/hardness3/outros/loginPdv/index.php login
/hardness3/outros/loginb2b/index.php login
/hardness3/outros/b2b/index.php login
/hardness3/old/login.php l
/hardness3/old/lib/login.php l
/hardness3/mobile/phone/login.php login
/hardness3/mobile/coletor/validarLoginPorUser.php login
/hardness3/mobile/honeywell/validaSessao.php login
/hardness3/mobile/tablet_nao_usar/login.php login
/hardness3/mobile/tablet_separacao/login.php login
/hardness3/mobile/tablet_separacao/qr-login.php tablet_separacao_qr_login
/hardness3/inecel/apontamento/index.php login
/hardness3/inecel/coletor/index.php login
/hardness3/inecel/coletor/index_api.php login
/hardness3/inecel/rh/index.php login
/hardness3/observability/public/index.php login
/balanco/login.php login
/balanco/qr-login.php balanco_qr_login
/apontamento/login.php login
/sistema/funcoes/login/login/ telaLoginForm[Login]
/sistema/funcoes/autoriza/form/ form-autorizaForm[C035_Login]
/sistema/funcoes/autoriza/formAbrirGaveta/ form-autorizaForm[login]
/ven/ven003/form_func-ajax/verificarAutorizacaoCupom/ login
/fx/entrar.php login
PORTAS

echo "Maiúsculas, espaços em volta e a forma do pedido não contornam a regra"
for conta in root ROOT ' root ' hard_ 'HARD_X' '  Hard_Suporte ' $'\thard_x\n'; do
  recusado "login '$conta'" --data-urlencode "login=$conta" -d senha=x "$antiga"
done
recusado 'login no endereço' "$base/hardness3/mobile/phone/login.php?login=hard_teste&senha=x"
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
    $banco->executar("DELETE FROM C019 WHERE C019_C007_Id = 63");
    $banco->executar("DELETE FROM C007 WHERE C007_Id = 63 AND C007_Login = 'teste_conta_63'");
    exit;
}
if ($banco->consultar('SELECT C007_Id FROM C007 WHERE C007_Id = 63') !== array()) {
    fwrite(STDERR, "A base já tem a conta 63: não é descartável.\n");
    exit(1);
}
$banco->executar(
    "INSERT INTO C007 (C007_Id, C007_Login, C007_Senha, C007_Nome, C007_Ativo, C007_Flag_Ausente, C007_Dispositivo_Acesso)"
    . " VALUES (63, 'teste_conta_63', ?, 'Teste', 'S', 'N', 0)",
    array(password_hash((string) getenv('SENHA'), PASSWORD_BCRYPT))
);
$banco->executar("INSERT INTO C019 (C019_C021_Id, C019_C004_Id, C019_C007_Id) SELECT MIN(C021_Id), (SELECT MIN(C004_Id) FROM C004 WHERE C004_Flag_Ativo = 'S'), 63 FROM C021");
P
  }
  banco criar
  trap 'rm -f "$corpo"; banco apagar' EXIT
  pedir -H 'Content-Type: application/json' -d "{\"login\":\"teste_conta_63\",\"senha\":\"$senha\"}" "$base/fx/entrar.php" >/dev/null
  grep -q '"destino"' "$corpo" || reclamar "a conta 63 não entrou: $(cat "$corpo")"
  pedir -H 'Content-Type: application/json' -d '{"login":"teste_conta_63","senha":"outra"}' "$base/fx/entrar.php" >/dev/null
  grep -q '"recusa"' "$corpo" || reclamar "a conta 63 entrou com outra senha: $(cat "$corpo")"
fi

[ "$falhou" -eq 0 ] || exit 1
echo "As contas do fornecedor não entram por nenhuma porta."
