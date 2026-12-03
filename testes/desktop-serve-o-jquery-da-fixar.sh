#!/usr/bin/env bash
# Prova que o desktop pede o jQuery da Fixar, /fx/jquery.js, no lugar do jQuery 1.6.2 da
# publicação, que o arquivo é o jQuery 1.8.3 oficial com os ajustes emendados, e que o
# adaptador recoloca o pedido quando a publicação o desfaz (docs/adr/0017). A base não sobe.
set -euo pipefail

raiz_repo="$(cd "$(dirname "$0")/.." && pwd)"
pagina="$raiz_repo/src/hardness3/sistema/index-framework.php"
nosso="$raiz_repo/backend/publico/jquery.js"
adaptador="$raiz_repo/ferramentas/adaptar-hardness.py"
falhou=0

reclamar() {
  echo "FALHOU: $1" >&2
  falhou=1
}

caminho_nativo() {
  if command -v cygpath >/dev/null 2>&1; then
    cygpath -w "$1"
  else
    printf '%s\n' "$1"
  fi
}

deles="\$g['conteudo']['jsArquivo'][] = \$g['pathWeb'] . 'static/js/jquery-1.6.2.min.js';"
pedido="\$g['conteudo']['jsArquivo'][] = '/fx/jquery.js';"
seguinte="\$g['conteudo']['jsArquivo'][] = \$g['pathWeb'] . 'static/js/jquery-ui-1.8.16.custom.min.js';"

# --- a página logada pede o nosso, uma vez, antes do jQuery UI ---

if [ ! -f "$pagina" ]; then
  reclamar "falta src/hardness3/sistema/index-framework.php, que monta a lista de scripts do desktop"
else
  if grep -q -F -- "$deles" "$pagina"; then
    reclamar "o desktop voltou a pedir static/js/jquery-1.6.2.min.js. Rode ferramentas/adaptar-hardness.py em src/hardness3"
  fi
  vezes="$({ grep -o -F -- "$pedido" "$pagina" || true; } | wc -l | tr -d ' ')"
  if [ "$vezes" != "1" ]; then
    reclamar "o desktop pede /fx/jquery.js $vezes vezes; tem de pedir uma"
  fi
  if ! grep -q -F -- "$pedido $seguinte" "$pagina"; then
    reclamar "o /fx/jquery.js não vem logo antes do jQuery UI 1.8.16, que guarda as medidas do jQuery quando carrega"
  fi
fi

# --- o arquivo servido é o 1.8.3 com os ajustes do desktop ---

if [ ! -f "$nosso" ]; then
  reclamar "falta backend/publico/jquery.js. Rode npm run build em frontend"
else
  if ! grep -q -F -- 'jQuery v1.8.3 ' "$nosso"; then
    reclamar "backend/publico/jquery.js não é o jQuery 1.8.3"
  fi
  if ! grep -q -F -- '// --- src/jquery/compat.ts' "$nosso"; then
    reclamar "backend/publico/jquery.js saiu sem os ajustes de src/jquery/compat.ts"
  fi
fi

# --- o adaptador recoloca o pedido em cima do que a publicação manda ---

if command -v python >/dev/null 2>&1; then
  python="python"
elif command -v python3 >/dev/null 2>&1; then
  python="python3"
else
  python=""
  reclamar "falta o Python para rodar ferramentas/adaptar-hardness.py"
fi

if [ -n "$python" ] && [ -f "$pagina" ]; then
  trabalho="$(mktemp -d)"
  erro="$(mktemp)"
  trap 'rm -rf "$trabalho" "$erro"' EXIT
  mkdir -p "$trabalho/sistema"
  copia="$trabalho/sistema/index-framework.php"

  # Como a publicação manda: com o pedido do 1.6.2.
  "$python" - "$(caminho_nativo "$pagina")" "$(caminho_nativo "$copia")" "$pedido" "$deles" <<'PY'
import sys
origem, destino, nosso, deles = sys.argv[1:5]
texto = open(origem, "rb").read()
open(destino, "wb").write(texto.replace(nosso.encode(), deles.encode(), 1))
PY
  if ! grep -q -F -- "$deles" "$copia"; then
    reclamar "não deu para montar a cópia com o pedido do jQuery 1.6.2"
  elif ! "$python" "$(caminho_nativo "$adaptador")" "$(caminho_nativo "$trabalho")" >/dev/null 2>"$erro"; then
    reclamar "o adaptador parou na cópia da publicação: $(cat "$erro")"
  elif ! cmp -s "$copia" "$pagina"; then
    reclamar "o adaptador não deixou a cópia da publicação igual ao index-framework.php do repositório"
  else
    mudou="$("$python" "$(caminho_nativo "$adaptador")" "$(caminho_nativo "$trabalho")" 2>"$erro")"
    if [ -n "$mudou" ]; then
      reclamar "o adaptador mexeu de novo no que já estava adaptado: $mudou"
    fi
  fi

  # Sem o pedido que ele conhece, o adaptador tem de parar, e não seguir com o jQuery errado.
  "$python" - "$(caminho_nativo "$pagina")" "$(caminho_nativo "$copia")" "$pedido" <<'PY'
import sys
origem, destino, nosso = sys.argv[1:4]
texto = open(origem, "rb").read()
open(destino, "wb").write(texto.replace(nosso.encode(), b"$g['conteudo']['jsArquivo'][] = $g['pathWeb'] . 'static/js/jquery-9.9.9.min.js';", 1))
PY
  if "$python" "$(caminho_nativo "$adaptador")" "$(caminho_nativo "$trabalho")" >/dev/null 2>"$erro"; then
    reclamar "o adaptador aceitou uma publicação que pede outro jQuery"
  elif ! grep -q -F -- 'sistema/index-framework.php' "$erro"; then
    reclamar "o adaptador parou sem dizer que foi no index-framework.php: $(cat "$erro")"
  fi
fi

if [ "$falhou" -ne 0 ]; then
  exit 1
fi
echo "O desktop pede o jQuery da Fixar."
