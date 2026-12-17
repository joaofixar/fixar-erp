#!/bin/sh
# Roda dentro do node:22-slim que o ./subir e o run.ps1 abrem: instala as dependências quando o
# package-lock.json mudou (ficam no volume fixar-erp-desktop-modulos, com binários do Linux) e
# grava a saída do desktop em backend/publico (docs/adr/0066).
#   DONO=uid:gid  devolve a saída a este dono (Linux; no Windows o compartilhamento não liga)
set -eu
cd /repo/frontend
export npm_config_cache=/repo/frontend/node_modules/.cache-npm
instalado="$(sha256sum < node_modules/.lock-instalado 2>/dev/null || true)"
if [ "$(sha256sum < package-lock.json)" != "$instalado" ]; then
  npm ci --no-audit --no-fund
  cp package-lock.json node_modules/.lock-instalado
fi
node construir.mjs >/dev/null
if [ -n "${DONO:-}" ]; then
  chown -R "$DONO" /repo/backend/publico
fi
echo "Desktop gerado em backend/publico."
