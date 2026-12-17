#!/usr/bin/env bash
# Prova que o que a base serve em /fx/ saiu das fontes TypeScript de frontend:
# as fontes passam na checagem de tipos e o build grava a saída em backend/publico
# (docs/adr/0066). A base não sobe.
set -euo pipefail

raiz_repo="$(cd "$(dirname "$0")/.." && pwd)"
desktop="$raiz_repo/frontend"

if ! command -v node >/dev/null 2>&1; then
  echo "FALHOU: falta o Node para conferir o desktop" >&2
  exit 1
fi
if [ ! -d "$desktop/node_modules/esbuild" ] || [ ! -d "$desktop/node_modules/typescript" ]; then
  echo "FALHOU: faltam as dependências do build. Rode npm ci em frontend" >&2
  exit 1
fi

cd "$desktop"
if ! node node_modules/typescript/bin/tsc --noEmit; then
  echo "FALHOU: as fontes do desktop não passam na checagem de tipos" >&2
  exit 1
fi
node construir.mjs >/dev/null
echo "O desktop servido saiu das fontes TypeScript."
