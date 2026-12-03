#!/usr/bin/env bash
# Prova que o que a base serve em /fx/ saiu das fontes TypeScript de framework-fx/desktop:
# as fontes passam na checagem de tipos e a saída no repositório é a que o build produz
# hoje (docs/adr/0015). A base não sobe.
set -euo pipefail

raiz_repo="$(cd "$(dirname "$0")/.." && pwd)"
desktop="$raiz_repo/framework-fx/desktop"

if ! command -v node >/dev/null 2>&1; then
  echo "FALHOU: falta o Node para conferir o desktop" >&2
  exit 1
fi
if [ ! -d "$desktop/node_modules/esbuild" ] || [ ! -d "$desktop/node_modules/typescript" ]; then
  echo "FALHOU: faltam as dependências do build. Rode npm ci em framework-fx/desktop" >&2
  exit 1
fi

cd "$desktop"
if ! node node_modules/typescript/bin/tsc --noEmit; then
  echo "FALHOU: as fontes do desktop não passam na checagem de tipos" >&2
  exit 1
fi
node construir.mjs --conferir >/dev/null
echo "O desktop servido saiu das fontes TypeScript."
