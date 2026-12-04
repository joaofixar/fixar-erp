// Os atalhos do Hardness (shortcut.js) escutam o document inteiro. A tecla que nasce numa
// tela em React ([data-fx-react]) é da tela: o shell cerca cada atalho do Hardness para
// ele não rodar nem cancelar essa tecla. Fora da tela em React, tudo segue como era.
import assert from "node:assert/strict";
import { existsSync, readFileSync } from "node:fs";
import { createRequire } from "node:module";
import { homedir } from "node:os";
import { join } from "node:path";
import { test } from "node:test";

function carregarJsdom() {
  const prefixos = [
    process.env.JSDOM_PREFIX,
    join(homedir(), "AppData", "Local", "Temp", "fx-test-deps"),
    "/tmp/fx-test-deps",
  ].filter(Boolean);
  for (const prefixo of prefixos) {
    const pacote = join(prefixo, "node_modules", "jsdom", "package.json");
    if (!existsSync(pacote)) continue;
    return createRequire(pacote)("jsdom").JSDOM;
  }
  throw new Error("jsdom ausente. Instale com: npm install --prefix /tmp/fx-test-deps jsdom");
}

const JSDOM = carregarJsdom();
const shell = readFileSync(new URL("../backend/publico/shell.js", import.meta.url), "utf8");
const atalhos = readFileSync(new URL("../src/hardness3/static/js/shortcut.js", import.meta.url), "utf8");

// A página do Hardness com o shortcut.js de verdade, um atalho registrado antes do shell
// (como os de sistema.js) e uma tela em React ao lado de um campo do Hardness.
function pagina() {
  const dom = new JSDOM(
    "<!DOCTYPE html><html><head>" +
      '<meta name="fx-empresa-nome" content="Empresa de validação">' +
      "</head><body>" +
      '<div id="topo"><div id="topoMenu"><ul id="barra">' +
      '<li id="menuInicio"><a href="/erp/">Início</a></li>' +
      "</ul></div></div>" +
      '<div id="desktop">' +
      '<input id="do-hardness">' +
      '<div data-fx-react><input id="da-tela"></div>' +
      "</div>" +
      '<div id="footer"><div><font id="campoEmpresa"><span>VAL</span></font></div></div>' +
      "</body></html>",
    { url: "http://localhost/erp", runScripts: "outside-only" },
  );
  const window = dom.window;
  window.jQuery = function () {
    return { each() {}, unbind() {}, trigger() {} };
  };
  window.abrirJanela = function () {};
  window.g = { empresaAtual: "1", oneWindow: "0", tamanhosJanelas: {} };
  window.menuId = (codigo) => "u-" + codigo;
  window.divIdRootAberto = () => "aberta";
  window.eval(atalhos);
  window.rodou = [];
  window.eval(
    'shortcut.add("Ctrl+S", function () { rodou.push("Ctrl+S"); });' +
      'shortcut.add("Enter", function () { rodou.push("Enter"); }, { propagate: true });',
  );
  window.eval(shell);
  return window;
}

// Aperta a tecla no elemento e diz se ela foi cancelada.
function apertar(window, id, tecla) {
  const evento = new window.KeyboardEvent("keydown", { bubbles: true, cancelable: true, ...tecla });
  window.document.getElementById(id).dispatchEvent(evento);
  return evento.defaultPrevented;
}

const CTRL_S = { keyCode: 83, ctrlKey: true };
const ENTER = { keyCode: 13 };

test("fora da tela em React o atalho do Hardness roda como antes", () => {
  const window = pagina();
  assert.equal(apertar(window, "do-hardness", CTRL_S), true, "Ctrl+S continua cancelado: o navegador não salva a página");
  apertar(window, "do-hardness", ENTER);
  assert.deepEqual([...window.rodou], ["Ctrl+S", "Enter"]);
});

test("a tecla que nasce na tela em React não roda nem é cancelada pelo Hardness", () => {
  const window = pagina();
  assert.equal(apertar(window, "da-tela", CTRL_S), false);
  assert.equal(apertar(window, "da-tela", ENTER), false);
  assert.deepEqual([...window.rodou], []);
});

test("o atalho que uma tela do Hardness registra depois também fica cercado", () => {
  const window = pagina();
  window.eval('shortcut.add("Alt+F5", function () { rodou.push("Alt+F5"); });');
  const altF5 = { keyCode: 116, altKey: true };
  apertar(window, "da-tela", altF5);
  assert.deepEqual([...window.rodou], []);
  apertar(window, "do-hardness", altF5);
  assert.deepEqual([...window.rodou], ["Alt+F5"]);
});

test("remover o atalho continua soltando o ouvinte", () => {
  const window = pagina();
  window.eval('shortcut.remove("Ctrl+S")');
  assert.equal(apertar(window, "do-hardness", CTRL_S), false);
  assert.deepEqual([...window.rodou], []);
});
