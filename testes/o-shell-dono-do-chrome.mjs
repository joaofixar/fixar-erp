// O shell cria a aba. A tela nova não passa pelo abrirJanela. A tela do Hardness
// abre o diálogo dentro da aba, e outra janela aberta de dentro dela também.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { test } from "node:test";
import { carregarJsdom } from "./apoio/dependencias.mjs";
import { esperarItem, instalarMenu } from "./apoio/menu-do-shell.mjs";

const JSDOM = carregarJsdom();
const fonte = readFileSync(new URL("../backend/publico/shell.js", import.meta.url), "utf8");

const relatorios =
  "abrirJanela(event, divIdRootAberto(), '', menuId('rel'), 'Relatórios', '', '/rel/', '', 'auto', false, 'center'); return false;";

function pagina(menu, { oneWindow = "0" } = {}) {
  const dom = new JSDOM(
    "<!DOCTYPE html><html><head>" +
      '<meta name="fx-empresa-nome" content="Empresa de validação">' +
      "</head><body>" +
      '<div id="topo"><div id="topoMenu"><ul id="barra"></ul></div></div>' +
      '<div id="desktop"></div>' +
      '<div id="footer"><div><font id="campoEmpresa"><span>VAL</span></font></div></div>' +
      "</body></html>",
    { url: "http://localhost/erp", runScripts: "outside-only" },
  );
  const window = dom.window;
  window.jQuery = function () {
    return { each() {}, unbind() {} };
  };
  window.abertas = [];
  window.abrirJanela = function () {
    window.abertas.push(Array.from(arguments));
  };
  window.g = { empresaAtual: "1", oneWindow, tamanhosJanelas: {} };
  window.menuUniques = {};
  window.menuId = function (codigo) {
    if (!window.menuUniques[codigo]) window.menuUniques[codigo] = "u-" + codigo;
    return window.menuUniques[codigo];
  };
  window.divIdRootAberto = () => "aberta";
  instalarMenu(window, menu);
  window.eval(fonte);
  return window;
}

const menu = {
  grupos: [
    {
      nome: "Cadastros",
      entradas: [{ nome: "Clientes", atalho: "F2", tela: "cad/clientes", cheia: false }],
    },
    {
      nome: "Gerencial",
      entradas: [{ nome: "Relatórios", acao: relatorios }],
    },
  ],
};

function abas(window) {
  return [...window.document.querySelectorAll("#fx-faixa [role=tab] span")].map((aba) => aba.textContent);
}

async function painelDaTela(window) {
  const inicio = Date.now();
  while (Date.now() - inicio < 2000) {
    const no = window.document.querySelector('[data-fx-painel="cad/clientes"] [data-fx-tela="/fx/cad/clientes/"]');
    if (no) return no;
    await new Promise((pronto) => setTimeout(pronto, 10));
  }
  return null;
}

test("a tela nova abre na aba sem o Hardness criar a janela", async () => {
  const window = pagina(menu);
  (await esperarItem(window, "Clientes")).click();
  assert.equal(window.abertas.length, 0);
  assert.deepEqual(abas(window), ["Clientes"]);
  assert.ok(await painelDaTela(window), "a aba não recebeu a tela");

  (await esperarItem(window, "Clientes")).click();
  assert.equal(window.abertas.length, 0);
  assert.deepEqual(abas(window), ["Clientes"]);

  window.abrirJanela({}, "qualquer", "", "id", "Clientes", "", "/fx/cad/clientes/", "", "auto", false, "center");
  assert.equal(window.abertas.length, 0, "o atalho da tela nova não cria janela");
  assert.deepEqual(abas(window), ["Clientes"]);
});

test("a tela do Hardness abre o diálogo na aba, e outra janela de dentro também", async () => {
  const window = pagina(menu);
  (await esperarItem(window, "Relatórios")).click();
  assert.equal(window.abertas.length, 1);
  assert.equal(window.abertas[0][1], "rel");
  assert.equal(window.abertas[0][8], "full");
  assert.equal(window.abertas[0][10], "topleft");
  assert.equal(window.abertas[0][11], false);
  assert.deepEqual(abas(window), ["Relatórios"]);

  window.abrirJanela(false, "notas", "", "id", "Notas", "", "/notas/", "", "full", false, "topleft", false);
  assert.deepEqual(abas(window), ["Relatórios", "Notas"]);

  window.abrirJanela(false, "rel", "pai", "caixa", "Caixa", "", "/caixa/", "", [400, 300], false, "center");
  assert.deepEqual(abas(window), ["Relatórios", "Notas"]);
  assert.equal(window.abertas.length, 3);
});

test("a janela avulsa continua sem shell", () => {
  const window = pagina(menu, { oneWindow: "1" });
  assert.equal(window.document.getElementById("fx-shell"), null);
});
