#!/usr/bin/env bash
# Prova que o desktop servido é o backend/publico/sistema.js e que ele ainda corresponde ao
# sistema.js ofuscado que a publicação envia. A base não sobe.
set -euo pipefail

raiz_repo="$(cd "$(dirname "$0")/.." && pwd)"
nosso="$raiz_repo/backend/publico/sistema.js"
deles="$raiz_repo/src/hardness3/static/js/sistema.js"
falhou=0

reclamar() {
  echo "FALHOU: $1" >&2
  falhou=1
}

resumo() {
  if command -v sha256sum >/dev/null 2>&1; then
    sha256sum "$1" | cut -d' ' -f1
  else
    shasum -a 256 "$1" | cut -d' ' -f1
  fi
}

# --- o arquivo da Fixar nasceu do ofuscado que está no repositório ---

if [ ! -f "$nosso" ]; then
  reclamar "falta backend/publico/sistema.js, o desktop que a base serve"
elif [ ! -f "$deles" ]; then
  reclamar "falta src/hardness3/static/js/sistema.js, a origem com que o trazer compara"
else
  origem="$(sed -n 's/^ \* Origem: sha256 \([0-9a-f]\{64\}\)$/\1/p' "$nosso" | head -n 1)"
  if [ -z "$origem" ]; then
    reclamar "backend/publico/sistema.js perdeu a linha Origem: sha256 do cabeçalho"
  elif [ "$origem" != "$(resumo "$deles")" ]; then
    reclamar "a publicação mudou static/js/sistema.js e a base serve backend/publico/sistema.js, que não recebeu a mudança. Compare as duas versões legíveis com ferramentas/deofuscar-js, leve a mudança para as partes em framework-fx/desktop/src/sistema, atualize a origem em framework-fx/desktop/construir.mjs e rode o build (docs/adr/0014 e 0016)"
  fi
  if grep -q 'a0_0x' "$nosso"; then
    reclamar "backend/publico/sistema.js tem resto do preâmbulo do ofuscador"
  fi
fi

# --- os dois .htaccess entregam o nosso antes de qualquer outra regra que sirva o pedido ---

linha_de() {
  { grep -n -F -- "$2" "$1" || true; } | head -n 1 | cut -d: -f1
}

regra_antes() {
  local arquivo="$1"
  local regra="$2"
  local depois="$3"
  local nome="${arquivo#"$raiz_repo"/}"
  local a b
  a="$(linha_de "$arquivo" "$regra")"
  b="$(linha_de "$arquivo" "$depois")"
  if [ -z "$a" ]; then
    reclamar "$nome não entrega /fx/sistema.js: falta a regra $regra"
  elif [ -z "$b" ]; then
    reclamar "$nome não tem mais a regra $depois; reveja a ordem das regras do desktop"
  elif [ "$a" -ge "$b" ]; then
    reclamar "$nome serve o pedido por $depois antes de chegar à regra do desktop"
  fi
}

regra_antes "$raiz_repo/src/hardness3/.htaccess" \
  'RewriteRule ^static/js/sistema\.js$ /fx/sistema.js [END]' \
  'RewriteRule ^(.*)$ /hardness3/index.php?r=$1 [QSA,B]'
regra_antes "$raiz_repo/src/.htaccess" \
  'RewriteRule ^fixar/static/js/sistema\.js$ /fx/sistema.js [END]' \
  'RewriteRule ^fixar/(.*)$ /hardness3/$1 [END]'

if [ "$falhou" -ne 0 ]; then
  exit 1
fi
echo "O desktop servido é o sistema.js da Fixar."
