#!/usr/bin/env bash
# A rota /fx/cad/cad007 fica no framework novo. Sem sessão vai ao login.
# Com o usuário local, a grade responde 200 e não é a tela do Hardness.
set -euo pipefail

raiz="$(cd "$(dirname "$0")/.." && pwd)"
cd "$raiz"

base="${BASE_URL:-http://127.0.0.1:8080}"
usuario="${USUARIO_LOCAL:-fixar}"
senha="${SENHA_LOCAL:-fixar-local}"

corpo="$(mktemp)"
cabecalhos="$(mktemp)"
biscuits="$(mktemp)"
trap 'rm -f "$corpo" "$cabecalhos" "$biscuits"' EXIT

echo "Sem empresa, a rota nao abre a grade"
codigo="$(curl -sS -o "$corpo" -D "$cabecalhos" -w '%{http_code}' --max-time 20 "$base/fx/cad/cad007/")"
if [ "$codigo" != "302" ]; then
  echo "FALHOU: sem empresa esperava 302 e veio $codigo" >&2
  exit 1
fi
grep -qi '^Location: .*/login' "$cabecalhos" || {
  echo "FALHOU: sem empresa nao foi para /login" >&2
  exit 1
}
if grep -q 'Certificadora' "$corpo"; then
  echo "FALHOU: sem empresa a grade apareceu" >&2
  exit 1
fi

echo "Entrando com o usuario local"
curl -sS --max-time 30 -o "$corpo" -c "$biscuits" -b "$biscuits" \
  -d "login=${usuario}" -d "senha=${senha}" \
  "$base/hardness3/outros/login/index.php" >/dev/null

echo "A grade do certificado responde 200"
codigo="$(curl -sS -o "$corpo" -D "$cabecalhos" -w '%{http_code}' --max-time 30 -b "$biscuits" -c "$biscuits" "$base/fx/cad/cad007/")"
if [ "$codigo" != "200" ]; then
  echo "FALHOU: a grade esperava 200 e veio $codigo" >&2
  exit 1
fi
grep -q 'Certificadora' "$corpo" || {
  echo "FALHOU: a grade nao mostrou a coluna" >&2
  exit 1
}
grep -q 'divToScroll' "$corpo" || {
  echo "FALHOU: a grade nao ficou em divToScroll" >&2
  exit 1
}
grep -q 'gridFiltro' "$corpo" || {
  echo "FALHOU: a grade nao trouxe o filtro" >&2
  exit 1
}
grep -q 'buttonsBottomTop' "$corpo" || {
  echo "FALHOU: a grade nao trouxe a barra" >&2
  exit 1
}
