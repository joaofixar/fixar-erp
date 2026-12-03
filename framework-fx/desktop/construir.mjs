#!/usr/bin/env node
// Gera o que a base serve em /fx/ a partir das fontes do desktop: o JavaScript, com o
// esbuild, e o CSS do shell, com o Tailwind, que lê as classes do JavaScript gerado.
// A saída entra no git: a imagem PHP não tem Node (ADR 0008 e ADR 0015).
//
//   node construir.mjs             grava a saída
//   node construir.mjs --conferir  não grava; falha se a saída no repositório está defasada
import { build } from "esbuild";
import { execFileSync } from "node:child_process";
import { existsSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const aqui = dirname(fileURLToPath(import.meta.url));
const servido = join(aqui, "..", "..", "src", "fx");

// Cada entrada vira um arquivo de um segmento em /fx/ (ADR 0014).
const saidas = [{ entrada: "src/shell.ts", arquivo: "shell.js" }];

// O CSS nasce de src/fx/entrada.css, que aponta o Tailwind para o shell.js (@source).
const folha = { entrada: "entrada.css", arquivo: "shell.css" };

const aviso =
  "/* Gerado de framework-fx/desktop/%s por construir.mjs. Não editar aqui:\n" +
  "   mudar a fonte e rodar npm run build em framework-fx/desktop. */";

async function empacotar(entrada) {
  const resultado = await build({
    absWorkingDir: aqui,
    entryPoints: [entrada],
    bundle: true,
    format: "iife",
    target: ["es2020"],
    charset: "utf8",
    legalComments: "none",
    banner: { js: aviso.replace("%s", entrada) },
    write: false,
    logLevel: "warning",
  });
  return resultado.outputFiles[0].text;
}

// A entrada do CSS fica em src/fx, que não tem node_modules. O NODE_PATH faz o
// @import "tailwindcss/…" achar o pacote instalado aqui.
function gerarCss() {
  const pasta = mkdtempSync(join(tmpdir(), "fx-desktop-"));
  try {
    const destino = join(pasta, folha.arquivo);
    execFileSync(
      process.execPath,
      [
        join(aqui, "node_modules", "@tailwindcss", "cli", "dist", "index.mjs"),
        "-i",
        join(servido, folha.entrada),
        "-o",
        destino,
      ],
      { env: { ...process.env, NODE_PATH: join(aqui, "node_modules") }, stdio: ["ignore", "ignore", "pipe"] },
    );
    return readFileSync(destino, "utf8");
  } finally {
    rmSync(pasta, { recursive: true, force: true });
  }
}

function noRepositorio(arquivo) {
  const destino = join(servido, arquivo);
  return existsSync(destino) ? readFileSync(destino, "utf8").replace(/\r\n/g, "\n") : "";
}

const conferir = process.argv.includes("--conferir");
const defasados = [];
for (const { entrada, arquivo } of saidas) {
  const texto = await empacotar(entrada);
  if (conferir) {
    if (noRepositorio(arquivo) !== texto) defasados.push([arquivo, "framework-fx/desktop/" + entrada]);
    continue;
  }
  writeFileSync(join(servido, arquivo), texto);
  console.log("gravado: src/fx/" + arquivo + " (" + texto.length + " caracteres)");
}

// Com o JavaScript defasado, o CSS sairia das classes antigas: a conferência para antes.
if (!defasados.length) {
  const css = gerarCss();
  if (!conferir) {
    writeFileSync(join(servido, folha.arquivo), css);
    console.log("gravado: src/fx/" + folha.arquivo + " (" + css.length + " caracteres)");
  } else if (noRepositorio(folha.arquivo) !== css) {
    defasados.push([folha.arquivo, "src/fx/" + folha.entrada + " e às classes de src/fx/shell.js"]);
  }
}

if (defasados.length) {
  for (const [arquivo, origem] of defasados) {
    console.error("FALHOU: src/fx/" + arquivo + " não corresponde a " + origem);
  }
  console.error("Rode npm run build em framework-fx/desktop e inclua a saída no commit.");
  process.exit(1);
}
if (conferir) console.log("ok: a saída em src/fx corresponde às fontes");
