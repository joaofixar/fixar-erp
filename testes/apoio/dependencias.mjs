// O que os testes de navegador usam vem de frontend/node_modules (npm ci em frontend):
// o Playwright e o jsdom são dependências de desenvolvimento do repositório, na versão do
// package-lock.json. O navegador é o Chrome da máquina (CHROME_PATH).
import { existsSync } from "node:fs";
import { createRequire } from "node:module";
import { fileURLToPath } from "node:url";

const pacote = fileURLToPath(new URL("../../frontend/package.json", import.meta.url));

function carregar(nome) {
  if (!existsSync(pacote)) throw new Error("frontend/package.json ausente.");
  try {
    return createRequire(pacote)(nome);
  } catch (erro) {
    throw new Error(nome + " ausente. Rode npm ci em frontend. (" + erro.message + ")");
  }
}

export function carregarPlaywright() {
  return carregar("@playwright/test");
}

export function carregarJsdom() {
  return carregar("jsdom").JSDOM;
}
