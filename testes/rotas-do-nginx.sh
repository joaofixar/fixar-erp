#!/usr/bin/env bash
# Confere as rotas do nginx (infra/docker/php/nginx.conf, docs/adr/0035) contra a base
# já no ar, sem sessão. Cada linha: método, caminho, status esperado e, no 3xx, o Location.
# "!404" quer dizer só que o pedido chegou ao PHP (a resposta depende da base).
# Não sobe a base e não escreve nada.
#   BASE_URL=http://127.0.0.1:8080 testes/rotas-do-nginx.sh
set -euo pipefail

base="${BASE_URL:-http://127.0.0.1:8080}"
falhou=0

conferir() {
  local metodo="$1" caminho="$2" status="$3" destino="${4:-}"
  local saida obtido local_
  saida="$(curl -sS --max-time 30 -o /dev/null -X "$metodo" -w '%{http_code} %header{location}' "$base$caminho")"
  obtido="${saida%% *}"
  local_="${saida#* }"
  if [ "${status#!}" != "$status" ]; then
    # "!404": chega ao PHP; a resposta é dele e muda com a configuração da base.
    if [ "$obtido" = "${status#!}" ]; then
      echo "FALHOU: $metodo $caminho respondeu $obtido" >&2
      falhou=1
    fi
  elif [ "$obtido" != "$status" ]; then
    echo "FALHOU: $metodo $caminho respondeu $obtido; esperado $status" >&2
    falhou=1
  elif [ -n "$destino" ] && [ "$local_" != "$destino" ]; then
    echo "FALHOU: $metodo $caminho foi para '$local_'; esperado '$destino'" >&2
    falhou=1
  fi
}

# --- URL pública: /login sem sessão e / para o sistema ---
conferir GET  /login                 302 /login/
conferir GET  "/login?x=1"           302 "/login/?x=1"
conferir GET  /login/                200
conferir GET  /login/fixar.png       200
conferir GET  /                      302 /login/
conferir GET  /fixar/erp/            302 /
conferir GET  "/fixar/erp/?x=1"      302 "/?x=1"
conferir GET  /hardness3/erp         302 /
conferir GET  /hardness3/erp/        302 /
conferir GET  /erp/                  302 /
conferir GET  /fixar/static/img/check.png 302 /hardness3/static/img/check.png

# --- porta antiga do Hardness: GET direto no arquivo volta para /login/ ---
conferir GET  /hardness3/login       302 /login/
conferir GET  /hardness3/outros/login/index.php 302 /login/
conferir GET  "/hardness3/outros/login/index.php?a=1" 302 "/login/?a=1"
conferir POST /hardness3/outros/login/index.php 200
conferir GET  /login/index.php       200

# --- o que o Hardness e o shell pedem por dentro ---
conferir GET  /hardness3/static/js/sistema.js 200
conferir GET  /hardness3/static/js/jquery-1.6.2.min.js 200
conferir GET  /favicon.ico          200
conferir GET  /hardness3/favicon.ico 200
conferir GET  /apple-touch-icon.png 200
conferir GET  /fx/favicon.svg       200
conferir GET  /fx/sistema.js         200
conferir GET  /fx/shell.js           200
conferir GET  /fx/menu               401
conferir GET  /fx/ir/?q=CLI          401
conferir GET  "/fx/pdf/?d=o1-1-x"     404
conferir GET  /fx/recuperar.php      405
conferir GET  /fx/redefinir.php      405
conferir POST /sistema/funcoes/senha/alterar/ 200
# Esqueci a senha não diz se o login existe (ADR 0072). Sem FX_URL, como na base local, nada é gravado.
existe="$(curl -sS --max-time 30 -H 'Content-Type: application/json' -d '{"login":"fixar"}' "$base/fx/recuperar.php")"
nao_existe="$(curl -sS --max-time 30 -H 'Content-Type: application/json' -d '{"login":"ninguem-com-este-login"}' "$base/fx/recuperar.php")"
if [ "$existe" != "$nao_existe" ] || [ "${existe#*\"ok\":true}" = "$existe" ]; then
  echo "FALHOU: /fx/recuperar.php respondeu '$existe' e '$nao_existe'" >&2
  falhou=1
fi
conferir GET  /fx/cad/clientes/      302 /login
conferir GET  "/hardness3/prog/ven/ven002/ven002/?ajax=true" 200

# --- aplicações com URL curta ---
conferir GET  /balanco/              302 /balanco/login.php
conferir GET  /hardness3/aplicacoes/balanco/public/login.php 302 /balanco/login.php
conferir GET  /hardness3/aplicacoes/pcp/apontamento/public/ 302 /apontamento/
conferir GET  /balanco/naoexiste.php 404

# --- MCP e OAuth ---
conferir GET  /.well-known/oauth-authorization-server !404
conferir GET  /mcp/c/abcdefghijklmnopqrstuvwx !404

# --- o que não é servido ---
conferir GET  /hardness3/.gitignore  403
conferir GET  /hardness3/site/dump.sql 403
conferir GET  /hardness3/global.sql  403
conferir GET  /hardness3/bibliotecas/composer/composer.json 403
conferir GET  /hardness3/bibliotecas/composer/vendor/autoload.php 403
conferir GET  /hardness3/aplicacoes/balanco/config/ 403
conferir GET  /hardness3/mcp/config/ 403
conferir GET  /hardness3/mcp/README.md 403
conferir GET  /hardness3/observability/README.md 403
conferir GET  /hardness3/painel-personalizado/x.php 403
conferir GET  /hardness3/dados_usuarios/x.php 403
conferir GET  /hardness3/importadores/importador_orcamento_pdf/storage/ 403

# --- cabeçalho que era do .htaccess ---
cache="$(curl -sS --max-time 30 -o /dev/null -D - "$base/hardness3/dashboard-personalizado/dashboard.js" | tr -d '\r' | sed -n 's/^[Cc]ache-[Cc]ontrol: //p')"
if [ "$cache" != "no-store, no-cache, must-revalidate, max-age=0" ]; then
  echo "FALHOU: dashboard-personalizado saiu com Cache-Control '$cache'" >&2
  falhou=1
fi

# --- o pacote de nome fixo revalida a cada uso; o pedaço com hash fica guardado ---
cache="$(curl -sS --max-time 30 -o /dev/null -D - "$base/fx/telas.js" | tr -d '\r' | sed -n 's/^[Cc]ache-[Cc]ontrol: //p')"
if [ "$cache" != "no-cache" ]; then
  echo "FALHOU: /fx/telas.js saiu com Cache-Control '$cache'" >&2
  falhou=1
fi

# --- o sistema.js servido é o da Fixar (docs/adr/0014) ---
if [ "$(curl -sS "$base/hardness3/static/js/sistema.js" | sha256sum)" != "$(curl -sS "$base/fx/sistema.js" | sha256sum)" ]; then
  echo "FALHOU: /hardness3/static/js/sistema.js não é o /fx/sistema.js" >&2
  falhou=1
fi

if [ "$falhou" -ne 0 ]; then
  exit 1
fi
echo "As rotas do nginx respondem como o esperado."
