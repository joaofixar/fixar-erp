#!/usr/bin/env node
// Gera o que a base serve em /fx/ a partir das fontes do desktop:
//   shell.js    empacotado com o esbuild;
//   shell.css   com o Tailwind, que lê as classes do shell.js gerado;
//   telas.js    as telas em React e o que elas usam, módulo ES que o shell carrega sob demanda;
//   telas-*.js  os pedaços do telas.js: cada tela livre e o que só ela usa (docs/adr/0019);
//   telas.css   com o Tailwind, que lê as classes das fontes de src/desktop;
//   sistema.js  as partes de src/sistema emendadas, só sem os tipos;
//   jquery.js   o jQuery oficial de vendor/ com os ajustes de src/jquery/compat.ts;
//   tema.css    a folha de src/tema.css, com o aviso no topo;
//   o que está em estatico/, byte a byte.
// A saída entra no git: a imagem PHP não tem Node (ADR 0008 e ADR 0015).
//
//   node construir.mjs             grava a saída
//   node construir.mjs --conferir  não grava; falha se a saída no repositório está defasada
import { build } from "esbuild";
import { execFileSync } from "node:child_process";
import { createHash } from "node:crypto";
import { existsSync, mkdtempSync, readdirSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { stripTypeScriptTypes } from "node:module";
import { tmpdir } from "node:os";
import { basename, dirname, join } from "node:path";
import { fileURLToPath } from "node:url";

const aqui = dirname(fileURLToPath(import.meta.url));
// Esta pasta e a pasta que a base serve em /fx/, ditas a partir da raiz do repositório.
const fontes = "frontend";
const publico = "backend/publico";
const servido = join(aqui, "..", ...publico.split("/"));

// Cada entrada vira um arquivo de um segmento em /fx/ (ADR 0014).
// O telas.js é dividido: cada tela livre vira um pedaço telas-*.js, pedido por import() quando
// ela abre. Os pedaços ficam na mesma pasta, com um segmento só.
const saidas = [
  { entrada: "src/shell.ts", arquivo: "shell.js" },
  { entrada: "src/telas.tsx", arquivo: "telas.js", pedacos: "telas-" },
  { entrada: "src/porta.tsx", arquivo: "porta.js" },
];

// O CSS do shell nasce de src/entrada.css, que aponta o Tailwind para o shell.js gerado
// (@source). O das telas nasce de src/telas.css, que lê as fontes dos componentes.
const folhas = [
  { entrada: "src/entrada.css", arquivo: "shell.css", origem: " e às classes de " + publico + "/shell.js" },
  { entrada: "src/telas.css", arquivo: "telas.css", origem: " e às classes de " + fontes + "/src/desktop" },
  { entrada: "src/porta.css", arquivo: "porta.css", origem: " e às classes de " + fontes + "/src/porta.tsx" },
];

// A folha do tema é servida como foi escrita. A imagem do shell também.
const tema = { fonte: "src/tema.css", arquivo: "tema.css" };
const estatico = { pasta: "estatico" };

// O sistema.js é script clássico: o que as partes declaram no topo é global, e as telas
// do Hardness chamam essas globais pelo nome (ADR 0016). Por isso as partes não são
// empacotadas, só emendadas nesta ordem. A ordem importa para o que roda no carregamento,
// que está em partida, estado, senha, janelas e formulario; função pode ficar em qualquer
// parte.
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

// O jQuery do desktop (ADR 0017): o arquivo oficial, guardado em vendor/ e conferido pelo
// sha256, com os ajustes de src/jquery/compat.ts emendados logo depois. Um arquivo só: os
// ajustes têm de estar postos quando o jQuery UI carrega.
const jquery = {
  arquivo: "jquery.js",
  versao: "1.8.3",
  oficial: "vendor/jquery-1.8.3.min.js",
  // sha256 de https://code.jquery.com/jquery-1.8.3.min.js. Em base64 é o integrity que o
  // site publica para o arquivo: sha256-YcbK69I5IXQftf/mYD8WY0/KmEDCv1asggHpJk1trM8=
  sha256: "61c6caebd23921741fb5ffe6603f16634fca9840c2bf56ac8201e9264d6daccf",
  compat: "src/jquery/compat.ts",
};

const aviso =
  "/* Gerado de " + fontes + "/%s por construir.mjs. Não editar aqui:\n" +
  "   mudar a fonte e rodar npm run build em " + fontes + ". */";

// Devolve [arquivo, texto] de cada saída: só a entrada, ou ela e os pedaços.
async function empacotar(entrada, arquivo, pedacos) {
  const dividir = pedacos !== undefined;
  const resultado = await build({
    absWorkingDir: aqui,
    entryPoints: [entrada],
    bundle: true,
    format: dividir ? "esm" : "iife",
    ...(dividir
      ? { splitting: true, outdir: servido, entryNames: arquivo.replace(/\.js$/, ""), chunkNames: pedacos + "[name]-[hash]" }
      : {}),
    target: ["es2020"],
    charset: "utf8",
    jsx: "automatic",
    // O React escolhe a versão de produção por esta variável; sem ela o pacote levaria a de
    // desenvolvimento, maior e mais lenta.
    define: { "process.env.NODE_ENV": '"production"' },
    // Minificado: o shell cai de 1,6 MB para cerca de 620 KB, e a porta (login) de 1,4 MB para
    // cerca de 520 KB. O sistema.js não passa por aqui: é script clássico emendado (ADR 0016).
    minify: true,
    legalComments: "none",
    banner: { js: aviso.replace("%s", entrada) },
    write: false,
    logLevel: "warning",
  });
  if (!dividir) return [[arquivo, resultado.outputFiles[0].text]];
  return resultado.outputFiles.map((saida) => [basename(saida.path), saida.text]);
}

// Os pedaços de uma construção anterior que esta não gerou: apagados, ou acusados na conferência.
function limparPedacos(pedacos, gerados) {
  for (const nome of readdirSync(servido)) {
    if (!nome.startsWith(pedacos) || !nome.endsWith(".js") || gerados.includes(nome)) continue;
    if (conferir) {
      defasados.push([nome, "nenhuma fonte (pedaço que sobrou)"]);
      continue;
    }
    rmSync(join(servido, nome));
    console.log("apagado: " + publico + "/" + nome);
  }
}

function gerarCss(folha) {
  const pasta = mkdtempSync(join(tmpdir(), "fx-desktop-"));
  try {
    const destino = join(pasta, folha.arquivo);
    execFileSync(
      process.execPath,
      [
        join(aqui, "node_modules", "@tailwindcss", "cli", "dist", "index.mjs"),
        "-i",
        join(aqui, folha.entrada),
        "-o",
        destino,
      ],
      { cwd: aqui, stdio: ["ignore", "ignore", "pipe"] },
    );
    return readFileSync(destino, "utf8");
  } finally {
    rmSync(pasta, { recursive: true, force: true });
  }
}

function copiarTema() {
  const fonte = readFileSync(join(aqui, tema.fonte), "utf8").replace(/\r\n/g, "\n");
  return aviso.replace("%s", tema.fonte) + "\n" + fonte;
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
      " * Gerado de " + fontes + "/" + sistema.pasta + " por construir.mjs. Não editar aqui:\n" +
      " * mudar a fonte e rodar npm run build em " + fontes + ".\n" +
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

function emendarJquery() {
  const oficial = readFileSync(join(aqui, jquery.oficial), "utf8").replace(/\r\n/g, "\n");
  const resumo = createHash("sha256").update(oficial).digest("hex");
  if (resumo !== jquery.sha256) {
    parar(jquery.oficial + " não é o arquivo oficial: sha256 " + resumo + ", esperado " + jquery.sha256);
  }
  if (!oficial.includes("jQuery v" + jquery.versao + " ")) {
    parar(jquery.oficial + " não se apresenta como jQuery " + jquery.versao);
  }
  const fonte = readFileSync(join(aqui, jquery.compat), "utf8").replace(/\r\n/g, "\n");
  if (/^(import|export)\b/m.test(fonte)) {
    parar(jquery.compat + " tem import ou export; vai emendado no jquery.js como script");
  }
  const compat = stripTypeScriptTypes(fonte, { mode: "strip" });
  return (
    "/* jQuery " + jquery.versao + " do desktop. Gerado de " + fontes + "/" + jquery.oficial + " e\n" +
    "   " + jquery.compat + " por construir.mjs. Não editar aqui: mudar a fonte e rodar\n" +
    "   npm run build em " + fontes + ". */\n" +
    oficial.replace(/\s+$/, "") + "\n\n" +
    "// --- " + jquery.compat + "\n" +
    compat.replace(/\s+$/, "") + "\n"
  );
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
  console.log("gravado: " + publico + "/" + arquivo + " (" + texto.length + " caracteres)");
}

// Imagem não tem fim de linha para acertar: vai e é conferida byte a byte.
function entregarEstatico(arquivo) {
  const bytes = readFileSync(join(aqui, estatico.pasta, arquivo));
  const destino = join(servido, arquivo);
  if (conferir) {
    if (!existsSync(destino) || !readFileSync(destino).equals(bytes)) {
      defasados.push([arquivo, fontes + "/" + estatico.pasta + "/" + arquivo]);
    }
    return;
  }
  writeFileSync(destino, bytes);
  console.log("gravado: " + publico + "/" + arquivo + " (" + bytes.length + " bytes)");
}

for (const { entrada, arquivo, pedacos } of saidas) {
  const gerados = await empacotar(entrada, arquivo, pedacos);
  for (const [nome, texto] of gerados) entregar(nome, texto, fontes + "/" + entrada);
  if (pedacos !== undefined) limparPedacos(pedacos, gerados.map(([nome]) => nome));
}

// Com o JavaScript defasado, o CSS sairia das classes antigas: a conferência para antes.
if (!defasados.length) {
  for (const folha of folhas) {
    entregar(folha.arquivo, gerarCss(folha), fontes + "/" + folha.entrada + folha.origem);
  }
}

entregar(sistema.arquivo, emendarSistema(), fontes + "/" + sistema.pasta);

entregar(jquery.arquivo, emendarJquery(), fontes + "/" + jquery.oficial + " e " + jquery.compat);

entregar(tema.arquivo, copiarTema(), fontes + "/" + tema.fonte);

for (const arquivo of readdirSync(join(aqui, estatico.pasta)).sort()) {
  entregarEstatico(arquivo);
}

if (defasados.length) {
  for (const [arquivo, origem] of defasados) {
    console.error("FALHOU: " + publico + "/" + arquivo + " não corresponde a " + origem);
  }
  console.error("Rode npm run build em " + fontes + " e inclua a saída no commit.");
  process.exit(1);
}
if (conferir) console.log("ok: a saída em " + publico + " corresponde às fontes");
