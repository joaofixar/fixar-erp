#!/usr/bin/env node
// Gera o que a base serve em /fx/ a partir das fontes do desktop:
//   shell.js    empacotado com o esbuild;
//   shell.css   com o Tailwind, que lê as classes do shell.js gerado;
//   sistema.js  as partes de src/sistema emendadas, só sem os tipos.
// A saída entra no git: a imagem PHP não tem Node (ADR 0008 e ADR 0015).
//
//   node construir.mjs             grava a saída
//   node construir.mjs --conferir  não grava; falha se a saída no repositório está defasada
import { build } from "esbuild";
import { execFileSync } from "node:child_process";
import { existsSync, mkdtempSync, readdirSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { stripTypeScriptTypes } from "node:module";
import { tmpdir } from "node:os";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const aqui = dirname(fileURLToPath(import.meta.url));
const servido = join(aqui, "..", "..", "src", "fx");

// Cada entrada vira um arquivo de um segmento em /fx/ (ADR 0014).
const saidas = [{ entrada: "src/shell.ts", arquivo: "shell.js" }];

// O CSS nasce de src/fx/entrada.css, que aponta o Tailwind para o shell.js (@source).
const folha = { entrada: "entrada.css", arquivo: "shell.css" };

// O sistema.js é script clássico: o que as partes declaram no topo é global, e as telas
// do Hardness chamam essas globais pelo nome (ADR 0016). Por isso as partes não são
// empacotadas, só emendadas nesta ordem. A ordem importa para o que roda no carregamento,
// que está em partida, estado, senha, janelas, formulario e conteudo; função pode ficar
// em qualquer parte.
const sistema = {
  pasta: "src/sistema",
  arquivo: "sistema.js",
  // sha256 do static/js/sistema.js ofuscado de onde as partes saíram (ADR 0014).
  origem: "fa5a915b00e18643cddeb5cb5c9fcc1771ab4118999ce7b3c1a1ba347412c999",
  partes: [
    "partida",
    "estado",
    "senha",
    "janelas",
    "formulario",
    "conteudo",
    "grade",
    "grade-edicao",
    "grade-acoes",
    "personalizacao",
    "diagrama",
    "utilitarios",
    "menu",
    "notificacoes",
    "aparencia",
    "acesso",
    "teclado",
    "etapas",
    "impressao",
    "ajuda",
  ],
};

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

function parar(mensagem) {
  console.error("FALHOU: " + mensagem);
  process.exit(1);
}

// Tirar os tipos troca cada anotação por espaços: o resto do texto, os comentários e a
// linha de cada coisa ficam como na fonte. O esbuild reescreveria o código.
function emendarSistema() {
  const pasta = join(aqui, sistema.pasta);
  const naPasta = readdirSync(pasta)
    .filter((nome) => nome.endsWith(".ts"))
    .map((nome) => nome.slice(0, -3));
  const fora = naPasta.filter((nome) => !sistema.partes.includes(nome));
  const faltando = sistema.partes.filter((nome) => !naPasta.includes(nome));
  if (fora.length || faltando.length) {
    parar(
      "as partes de " + sistema.pasta + " não batem com a lista de construir.mjs" +
        (fora.length ? "; fora da lista: " + fora.join(", ") : "") +
        (faltando.length ? "; sem arquivo: " + faltando.join(", ") : ""),
    );
  }
  const blocos = [
    "/**\n" +
      " * Gerado de framework-fx/desktop/" + sistema.pasta + " por construir.mjs. Não editar aqui:\n" +
      " * mudar a fonte e rodar npm run build em framework-fx/desktop.\n" +
      " *\n" +
      " * Nasceu do sistema.js que o Hardness publica ofuscado, reescrito por ferramentas/deofuscar-js.\n" +
      " * Os nomes _0x… são os que o ofuscador deixou; cada um ganha nome quando a parte dele for reescrita.\n" +
      " *\n" +
      " * Origem: sha256 " + sistema.origem + "\n" +
      " */\n",
  ];
  for (const nome of sistema.partes) {
    const fonte = readFileSync(join(pasta, nome + ".ts"), "utf8").replace(/\r\n/g, "\n");
    if (/^(import|export)\b/m.test(fonte)) {
      parar(sistema.pasta + "/" + nome + ".ts tem import ou export; parte do sistema.js é script, não módulo");
    }
    const semTipos = stripTypeScriptTypes(fonte, { mode: "strip" }).replace(/^\/\/ @ts-nocheck\n/, "");
    blocos.push("// --- " + sistema.pasta + "/" + nome + ".ts\n" + semTipos.replace(/\s+$/, "") + "\n");
  }
  return blocos.join("\n");
}

function noRepositorio(arquivo) {
  const destino = join(servido, arquivo);
  return existsSync(destino) ? readFileSync(destino, "utf8").replace(/\r\n/g, "\n") : "";
}

const conferir = process.argv.includes("--conferir");
const defasados = [];

function entregar(arquivo, texto, origem) {
  if (conferir) {
    if (noRepositorio(arquivo) !== texto) defasados.push([arquivo, origem]);
    return;
  }
  writeFileSync(join(servido, arquivo), texto);
  console.log("gravado: src/fx/" + arquivo + " (" + texto.length + " caracteres)");
}

for (const { entrada, arquivo } of saidas) {
  entregar(arquivo, await empacotar(entrada), "framework-fx/desktop/" + entrada);
}

// Com o JavaScript defasado, o CSS sairia das classes antigas: a conferência para antes.
if (!defasados.length) {
  entregar(folha.arquivo, gerarCss(), "src/fx/" + folha.entrada + " e às classes de src/fx/shell.js");
}

entregar(sistema.arquivo, emendarSistema(), "framework-fx/desktop/" + sistema.pasta);

if (defasados.length) {
  for (const [arquivo, origem] of defasados) {
    console.error("FALHOU: src/fx/" + arquivo + " não corresponde a " + origem);
  }
  console.error("Rode npm run build em framework-fx/desktop e inclua a saída no commit.");
  process.exit(1);
}
if (conferir) console.log("ok: a saída em src/fx corresponde às fontes");
