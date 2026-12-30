#!/usr/bin/env bash
# Confere as rotas do nginx (infra/docker/php/nginx.conf, docs/adr/0035) contra a base
# já no ar, sem sessão. Cada linha: método, caminho, status esperado e, no 3xx, o Location.
# "!404" quer dizer só que o pedido chegou ao PHP (a resposta depende da base).
# Não sobe a base. Só escreve se receber DADOS, a pasta dados_usuarios que a base serve: cria nela
# uma empresa de mentira, confere o que abre e o que não abre, e apaga.
#   BASE_URL=http://127.0.0.1:8080 DADOS=src/hardness3/dados_usuarios testes/rotas-do-nginx.sh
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
# O link do e-mail do Hardness: o token bem formado chega à consulta do usuário (assinatura falsa, nada é gravado).
token="$(printf '1.9999999999.%064d' 0 | base64 | tr '+/' '-_' | tr -d '=\n')"
conferir GET  "/login/redefinir_senha.php?token=$token" 200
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

# --- telas do Hardness fechadas por não conferir a senha ou não ter a trava da conta 63 (docs/adr/0075) ---
for tela in phone/login honeywell/verificaLogin coletor/validaLoginPorId; do
  for caminho in "/hardness3/mobile/$tela.php" "/hardness/mobile/$tela.php" "/mobile/$tela.php" "/hardness3//mobile//$tela.php" \
    "/hardness3/mobile/x/%2e%2e/$tela.php" "/hardness3/%6dobile/$tela%2ephp" "/hardness3/MOBILE/$tela.PHP" "/hardness3/mobile/$tela.php?a=1"; do
    conferir GET  "$caminho" 403
    conferir POST "$caminho" 403
  done
  conferir GET "/fixar/mobile/$tela.php" 302 "/hardness3/mobile/$tela.php"
  # Com algo depois do .php, ou pedido pelo roteador, o endereço cai na página do roteador, e não na tela.
  for caminho in "/hardness3/mobile/$tela.php/x" "/hardness3/index.php?r=mobile/$tela" "/hardness3/index.php?r=../mobile/$tela.php"; do
    if curl -sS --max-time 30 -L -d 'scan=1&idUsuario=1&login=x&senha=x' "$base$caminho" | grep -qE 'name="scan"|name="idUsuario"|id="pageLogin"|Login ou senha inválidos'; then
      echo "FALHOU: $caminho chegou à tela fechada" >&2
      falhou=1
    fi
  done
done
# O resto das duas pastas do coletor segue aberto.
conferir GET  /hardness3/mobile/honeywell/validaSessao.php !403
conferir GET  /hardness3/mobile/coletor/loginPorUser.php !403

# --- a pasta da empresa: o que só o PHP lê não sai; o que a tela abre pelo endereço continua ---
fechados=(
  nfe/cert/1.pfx nfe/cert/1_key.pem nfe/cert/1.pem nfe/cert/1_cert.pem nfe/certs/1.pem
  nfe/xml/autorizado/202601/1.xml nfe/danfe/danfe_1.pdf cte/xml/recebido/1.xml
  mdfe/certs/1.pem mdfe/xml/autorizado/1.xml mdfe/damdfe/1.pdf
  rest_api/1.json logs/1.txt di/1.pdf veiculos/1.pdf cotacaoNovo/1.pdf ordemCompra/1.pdf
  pedidoExterno/1.json ecommerce/xmlPedido/1.xml pluggto/1/pedido_1 portalPostal/1.xml PDV/1/1.xml
  importacaoCSV/1.csv importacaoDeDadosViaGrid/1.csv documentos/contas_pagar/1.pdf
  documentos/contas_receber/1.pdf tmp/duimp/1.json tmp/notificacoes/1.txt tmp/impressao/1.txt
  anexosEmail/1-0
)
abertos=(
  imagens/logo/1.png imagens/avisos/1.png produtos/1/fotos/1.jpg produtos/linhas/1.jpg
  documentos/D024_00001/1.pdf certificados/1.pdf orcamento/1.pdf pedido/1.pdf anexosNF/1.pdf
  anexosEmail/1/1.docx arquivoEmail/1/1.png etiquetas/ML/1.pdf tmp/pedido-1.pdf tmp/CCe1.xml
  pdf/boleto_1.pdf nfce/qrcode/1.jpg mdfe/qrcode/1.jpg usuarios/u_000001/tmp/1.csv tmpImportacaoCSV.csv
)
empresa=/hardness3/dados_usuarios/teste-rotas
if [ -n "${DADOS:-}" ]; then
  if [ -e "$DADOS/teste-rotas" ]; then
    echo "FALHOU: $DADOS/teste-rotas já existe" >&2
    exit 1
  fi
  trap 'rm -rf "$DADOS/teste-rotas"' EXIT
  for arquivo in "${fechados[@]}" "${abertos[@]}"; do
    mkdir -p "$(dirname "$DADOS/teste-rotas/$arquivo")"
    echo falso > "$DADOS/teste-rotas/$arquivo"
  done
  chmod -R a+rX "$DADOS/teste-rotas"
  for arquivo in "${abertos[@]}"; do
    conferir GET "$empresa/$arquivo" 200
  done
fi
for arquivo in "${fechados[@]}"; do
  conferir GET "$empresa/$arquivo" 403
done
# As outras formas de escrever o mesmo caminho.
conferir GET  /hardness3/dados_usuarios/teste-rotas/NFE/Cert/1.pfx 403
conferir GET  /hardness3//dados_usuarios//teste-rotas//nfe//cert//1.pfx 403
conferir GET  /hardness3/dados_usuarios/teste-rotas/%6efe/cert/1%2epfx 403
conferir GET  /hardness3/dados_usuarios/teste-rotas/imagens/%2e%2e/nfe/cert/1.pfx 403
conferir GET  /hardness/dados_usuarios/teste-rotas/nfe/cert/1.pfx 403
conferir GET  /fixar/dados_usuarios/teste-rotas/nfe/cert/1.pfx 302 /hardness3/dados_usuarios/teste-rotas/nfe/cert/1.pfx
conferir GET  /hardness3/dados_usuarios/observability/mysql/1.json 403
conferir GET  /hardness3/dados_usuarios/logs/1.txt 403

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
