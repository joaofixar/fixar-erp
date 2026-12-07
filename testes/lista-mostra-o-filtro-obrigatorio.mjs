// A lista com filtro obrigatório chega com pedeFiltro e sem linha. A tela mostra o aviso
// do filtro, o mesmo que o shell escreve para o gridMsgFiltre (frontend/src/shell/miolo.ts).
// Sem o aviso, o vazio continua o de lista vazia ou o de filtro sem resultado.
import assert from "node:assert/strict";
import { createRequire } from "node:module";
import { after, test } from "node:test";
import { fileURLToPath } from "node:url";
import { carregarJsdom } from "./apoio/dependencias.mjs";

const frontend = fileURLToPath(new URL("../frontend/", import.meta.url));
const exigir = createRequire(fileURLToPath(new URL("../frontend/package.json", import.meta.url)));
const JSDOM = carregarJsdom();

const AVISO = "Por favor, utilize o filtro.";
const VAZIO = "O primeiro aparece aqui depois de incluído.";
const USE = "Utilize o filtro";
const PREENCHA = "Preencha um campo do filtro e clique em Filtrar para ver os registros.";

function lista(extra = {}) {
  return {
    titulo: "Agenda",
    colunas: [
      { id: "nome", rotulo: "Nome", tipo: "texto" },
      { id: "cidade", rotulo: "Cidade", tipo: "texto" },
    ],
    filtros: [{ id: "nome", rotulo: "Nome", tipo: "texto" }],
    linhas: [],
    total: 0,
    pagina: 1,
    porPagina: 20,
    incluir: { permitido: true },
    janela: { incluir: "Incluir", editar: "Editar" },
    ...extra,
  };
}

const harness = `
import { createElement } from "react";
import { createRoot } from "react-dom/client";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { TelaDeLista } from "./src/desktop/tela/TelaDeLista.tsx";

let raiz;
window.montar = (dados) => {
  if (raiz) raiz.unmount();
  const fonte = {
    id: "teste/filtro-obrigatorio",
    lista: () => Promise.resolve(dados),
    formulario: () => Promise.reject(new Error("nao")),
    gravar: () => Promise.reject(new Error("nao")),
  };
  const cliente = new QueryClient({ defaultOptions: { queries: { retry: false } } });
  raiz = createRoot(document.getElementById("app"));
  raiz.render(
    createElement(
      QueryClientProvider,
      { client: cliente },
      createElement(TelaDeLista, { fonte, tomarFoco: false }),
    ),
  );
};
`;

const construido = await exigir("esbuild").build({
  stdin: { contents: harness, loader: "tsx", resolveDir: frontend },
  bundle: true,
  format: "iife",
  platform: "browser",
  write: false,
  jsx: "automatic",
  define: { "process.env.NODE_ENV": '"development"' },
  logLevel: "silent",
});

function pagina() {
  const dom = new JSDOM('<!DOCTYPE html><body><div id="app"></div></body>', {
    url: "http://localhost/erp",
    pretendToBeVisual: true,
    runScripts: "outside-only",
  });
  const window = dom.window;
  window.performance.getEntriesByType ??= () => [];
  window.matchMedia = () => ({ matches: false, addEventListener() {}, removeEventListener() {} });
  window.ResizeObserver = class {
    observe() {}
    unobserve() {}
    disconnect() {}
  };
  window.eval(construido.outputFiles[0].text);
  return window;
}

let marcas = 0;

async function mostrar(window, dados) {
  const marca = "marca-" + ++marcas;
  window.montar({
    ...dados,
    colunas: [{ id: "marca", rotulo: marca, tipo: "texto" }, ...dados.colunas],
  });
  const inicio = Date.now();
  while (Date.now() - inicio < 2000) {
    const texto = window.document.body.textContent;
    if (texto.includes(marca)) return texto;
    await new Promise((resolver) => setTimeout(resolver, 20));
  }
  throw new Error("a lista nao montou: " + window.document.body.textContent);
}

const window = pagina();
after(() => window.close());

test("sem filtro a lista pede para filtrar em vez do vazio de cadastro", async () => {
  const texto = await mostrar(window, lista({ pedeFiltro: AVISO }));
  assert.equal(texto.includes(USE), true, texto);
  assert.equal(texto.includes(PREENCHA), true, texto);
  assert.equal(texto.includes(VAZIO), false, texto);
});

test("o texto proprio do filtro obrigatorio aparece no lugar do aviso padrao", async () => {
  const texto = await mostrar(window, lista({ pedeFiltro: "Escolha o periodo." }));
  assert.equal(texto.includes("Escolha o periodo."), true, texto);
  assert.equal(texto.includes(PREENCHA), false, texto);
  assert.equal(texto.includes(VAZIO), false, texto);
});

test("lista vazia sem filtro obrigatorio continua o vazio de cadastro", async () => {
  const texto = await mostrar(window, lista());
  assert.equal(texto.includes("Nenhum registro"), true, texto);
  assert.equal(texto.includes(VAZIO), true, texto);
  assert.equal(texto.includes(USE), false, texto);
});
