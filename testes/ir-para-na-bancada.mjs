// O Ir para da bancada (ADR 0048): a paleta aceita o código de transação, e o código com o número
// abre o registro na tela (VEN 174688). A árvore mostra o código na frente da tela, e as telas
// fixadas e recentes ficam no topo dela.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { test } from "node:test";
import { carregarJsdom } from "./apoio/dependencias.mjs";
import { esperarItem } from "./apoio/menu-do-shell.mjs";

const JSDOM = carregarJsdom();
const fonte = readFileSync(new URL("../backend/publico/shell.js", import.meta.url), "utf8");

const relatorios =
  "abrirJanela(event, divIdRootAberto(), '', menuId('rel'), 'Relatórios', '', '/rel/', '', 'auto', false, 'center'); return false;";

const menu = {
  grupos: [
    { nome: "Cadastros", entradas: [{ nome: "Clientes", codigo: "CLI", tela: "cad/clientes", atalho: "F2" }] },
    { nome: "Vendas", entradas: [{ nome: "Orçamentos e pedidos", codigo: "VEN", tela: "ven/crm" }] },
    { nome: "Gerencial", entradas: [{ nome: "Relatórios", codigo: "REL", acao: relatorios }] },
  ],
};

// O que a rota /fx/ir responderia para este perfil.
const ir = {
  "VEN 174688": { status: 200, corpo: { codigo: "VEN", nome: "Orçamentos e pedidos", grupo: "Vendas", tela: "ven/crm", cheia: true, chave: "174688" } },
  "PED 595236": { status: 200, corpo: { codigo: "VEN", nome: "Orçamentos e pedidos", grupo: "Vendas", tela: "ven/crm", cheia: true, aba: "pedidos", chave: "595236" } },
  "VEN 999": { status: 404, corpo: { erro: "VEN 999 não existe, ou não está entre os que você vê." } },
  "FIN001": { status: 404, corpo: { erro: "Não há tela com o código FIN001." } },
};

function pagina() {
  const dom = new JSDOM(
    '<!DOCTYPE html><html><head><meta name="fx-empresa-nome" content="Empresa de validação"></head><body>' +
      '<div id="topo"><div id="topoMenu"><ul id="barra"></ul></div></div><div id="desktop"></div>' +
      '<div id="footer"><div><font id="campoEmpresa"><span>VAL</span></font></div></div>' +
      "</body></html>",
    { url: "http://localhost/erp", runScripts: "outside-only" },
  );
  const window = dom.window;
  window.jQuery = function () {
    return { each() {}, unbind() {}, data: () => undefined };
  };
  window.abertas = [];
  window.abrirJanela = function () {
    window.abertas.push(Array.from(arguments));
  };
  window.g = { empresaAtual: "1", oneWindow: "0", tamanhosJanelas: {} };
  window.menuUniques = {};
  window.menuId = (codigo) => "u-" + codigo;
  window.divIdRootAberto = () => "aberta";
  window.pedidosAoIr = [];
  window.fetch = (url) => {
    const endereco = String(url);
    if (endereco.endsWith("/fx/menu")) return Promise.resolve({ ok: true, json: () => Promise.resolve(menu) });
    if (endereco.startsWith("/fx/ir/?q=")) {
      const q = decodeURIComponent(endereco.slice("/fx/ir/?q=".length));
      window.pedidosAoIr.push(q);
      const resposta = ir[q] ?? { status: 404, corpo: { erro: "Não há tela com o código." } };
      return Promise.resolve({ ok: resposta.status === 200, status: resposta.status, json: () => Promise.resolve(resposta.corpo) });
    }
    return Promise.resolve({ ok: false, status: 404, text: () => Promise.resolve("") });
  };
  // O pacote das telas de mentira: guarda a montagem e os registros pedidos.
  window.montadas = [];
  window.registros = [];
  window.fxTelas = {
    montar(no) {
      window.montadas.push(no.getAttribute("data-fx-tela"));
    },
    abrirRegistro(no, chave, aba) {
      window.registros.push([no.getAttribute("data-fx-tela"), chave, aba]);
    },
    desmontar() {},
    retomar() {},
    seguraFechamento: () => false,
    alterada: () => false,
  };
  window.eval(fonte);
  return window;
}

const esperar = () => new Promise((pronto) => setTimeout(pronto, 30));

function tecla(window, key) {
  window.document.body.dispatchEvent(new window.KeyboardEvent("keydown", { key, bubbles: true, cancelable: true }));
}

/** Abre a paleta pelo F6 e digita, como o navegador faz no campo controlado pelo React. */
async function digitar(window, texto) {
  const doc = window.document;
  if (!doc.getElementById("fx-paleta-filtro")) tecla(window, "F6");
  await esperar();
  const filtro = doc.getElementById("fx-paleta-filtro");
  Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, "value").set.call(filtro, texto);
  filtro.dispatchEvent(new window.Event("input", { bubbles: true }));
  await esperar();
}

const abas = (doc) => [...doc.querySelectorAll("#fx-faixa [role=tab]")].map((aba) => aba.getAttribute("title"));

test("a árvore mostra o código na frente da tela", async () => {
  const window = pagina();
  const item = await esperarItem(window, "Orçamentos e pedidos");
  assert.equal(item.querySelector("[data-fx-codigo]").textContent, "VEN");
  assert.equal(window.document.querySelector("[data-fx-atalhos]"), null, "sem fixada nem recente, a árvore não tem atalhos");
});

test("VEN 174688 abre a tela numa aba e entrega o registro quando ela monta", async () => {
  const window = pagina();
  await esperarItem(window, "Orçamentos e pedidos");
  const doc = window.document;
  await digitar(window, "ven 174688");
  const ir = doc.querySelector("[data-fx-paleta-ir]");
  assert.ok(ir, "o código com número vira o item Ir para");
  assert.match(ir.textContent, /Ir para VEN 174688/);
  ir.click();
  await esperar();
  await esperar();
  assert.deepEqual(window.pedidosAoIr, ["VEN 174688"]);
  assert.equal(doc.getElementById("fx-paleta-filtro"), null, "a paleta fecha");
  assert.deepEqual(abas(doc), ["Orçamentos e pedidos"]);
  assert.equal(window.montadas.length, 1, "a tela montou uma vez");
  assert.deepEqual(window.registros.at(-1)?.slice(1), ["174688", ""], "a tela recebe o registro depois de montar");

  // Com a aba aberta, o pedido vai direto para a tela que já está lá, na aba dos pedidos.
  await digitar(window, "PED 595236");
  doc.querySelector("[data-fx-paleta-ir]").click();
  await esperar();
  assert.deepEqual(abas(doc), ["Orçamentos e pedidos"], "não abre outra aba");
  assert.deepEqual(window.registros.at(-1)?.slice(1), ["595236", "pedidos"]);
});

test("o registro que não existe deixa a paleta aberta com o motivo", async () => {
  const window = pagina();
  await esperarItem(window, "Orçamentos e pedidos");
  const doc = window.document;
  await digitar(window, "VEN 999");
  doc.querySelector("[data-fx-paleta-ir]").click();
  await esperar();
  await esperar();
  assert.ok(doc.getElementById("fx-paleta-filtro"), "a paleta continua aberta");
  assert.equal(doc.querySelector("[data-fx-paleta-aviso]").textContent, "VEN 999 não existe, ou não está entre os que você vê.");
  assert.deepEqual(abas(doc), []);
  assert.deepEqual(window.registros, []);
});

test("o código sozinho põe a tela no topo da lista e abre sem perguntar ao servidor", async () => {
  const window = pagina();
  await esperarItem(window, "Relatórios");
  const doc = window.document;
  await digitar(window, "rel");
  assert.equal(doc.querySelector("[data-fx-paleta-ir]"), null, "o código conhecido não precisa do Ir para");
  const primeiro = doc.querySelector("[data-fx-paleta-item]");
  assert.equal(primeiro.querySelector("[data-fx-rotulo]").textContent, "Relatórios");
  assert.equal(primeiro.querySelector("[data-fx-codigo]").textContent, "REL");
  // O código do legado (letras e números) vai ao servidor, que diz se existe.
  await digitar(window, "fin001");
  assert.ok(doc.querySelector("[data-fx-paleta-ir]"));
  assert.deepEqual(window.pedidosAoIr, []);
});

test("fixar põe a tela no topo da árvore, e a aberta vai para as recentes", async () => {
  const window = pagina();
  const doc = window.document;
  (await esperarItem(window, "Clientes")).click();
  await esperar();
  const recentes = doc.querySelector('[data-fx-atalhos="recentes"]');
  assert.ok(recentes, "a tela aberta entra nas recentes");
  assert.deepEqual([...recentes.querySelectorAll("[data-fx-rotulo]")].map((rotulo) => rotulo.textContent), ["Clientes"]);

  doc.querySelector('[data-fx-grupo="vendas"] [data-fx-fixar="ven/crm"]').click();
  await esperar();
  const fixadas = doc.querySelector('[data-fx-atalhos="fixadas"]');
  assert.deepEqual([...fixadas.querySelectorAll("[data-fx-rotulo]")].map((rotulo) => rotulo.textContent), ["Orçamentos e pedidos"]);
  assert.equal(window.localStorage.getItem("fx-fixados"), '["ven/crm"]');

  // Desafixar pelo alfinete da própria seção tira a seção.
  fixadas.querySelector("[data-fx-fixar]").click();
  await esperar();
  assert.equal(doc.querySelector('[data-fx-atalhos="fixadas"]'), null);
});
