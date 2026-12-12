#!/usr/bin/env bash
# Prova que nenhum .htaccess voltou ao repositório. O nginx não lê .htaccess: as rotas e
# os bloqueios moram em infra/docker/php/nginx.conf (docs/adr/0035). O trazer da
# publicação (docs/adr/0005) pode trazer um .htaccess novo; a regra dele tem de ser
# levada ao nginx.conf à mão, e o arquivo, apagado. A base não sobe.
set -euo pipefail

raiz_repo="$(cd "$(dirname "$0")/.." && pwd)"
achados="$(git -C "$raiz_repo" ls-files -- '*.htaccess' '.htaccess')"

if [ -n "$achados" ]; then
  echo "FALHOU: há .htaccess no repositório, e o nginx não o lê:" >&2
  printf '  %s\n' $achados >&2
  echo "Leve a regra para infra/docker/php/nginx.conf, rode testes/rotas-do-nginx.sh e apague o arquivo." >&2
  exit 1
fi
echo "Nenhum .htaccess: as rotas estão no nginx.conf."
