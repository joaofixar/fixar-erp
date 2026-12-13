// A nuvem e os selos saem do desktop. A sidebar e a paleta listam o menu.
// O grupo Apps sai da sidebar para o pop ao lado do sino e abre numa aba
// nova do navegador, sem virar aba do desktop.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { homedir } from "node:os";
import { join } from "node:path";
import { test } from "node:test";
import { carregarJsdom } from "./apoio/dependencias.mjs";
import { esperarMenu, instalarMenu } from "./apoio/menu-do-shell.mjs";

const JSDOM = carregarJsdom();
const fonte = readFileSync(new URL("../backend/publico/shell.js", import.meta.url), "utf8");

const reforma =
  "window.open('/hardness3/aplicacoes/fiscal/reformaTributaria/public/', '_blank', 'noopener,noreferrer'); return false;";
const loja =
  "abrirJanela(event, 'Loja Apps', '', menuId('lojaAppsCliente'), 'Loja Apps', '.: Loja Apps :.', '/sistema/personalizacaoLowCode/content/appsListarCliente/', '', 'full', false, 'topleft', false); return false;";

function pagina({ comApps = true } = {}) {
  const apps = comApps
    ? "<li><a>Apps</a><ul class=\"menu\">" +
      '<li><a onclick="' + reforma + '">Reforma Tributária</a></li>' +
      "</ul></li>"
    : "";
  const dom = new JSDOM(
    "<!DOCTYPE html><html><head>" +
      '<meta name="fx-empresa-nome" content="Empresa de validação">' +
      "</head><body>" +
      '<div id="topo">' +
      '<div id="topoMenu"><ul id="barra">' +
      '<li id="menuInicio"><a href="/erp/">Início</a></li>' +
      "<li><a>Gerencial</a><ul class=\"menu\">" +
      '<li><a onclick="abrirJanela(event, \'relatorios\', \'\', \'id\', \'Relatórios\', \'\', \'/rel/\', \'\', \'full\', false, \'topleft\', false); return false;">Relatórios</a></li>' +
      "</ul></li>" +
      apps +
      "<li><a>Outros</a><ul class=\"menu\">" +
      '<li><a onclick="return false;">Log Erros</a></li>' +
      "</ul></li>" +
      "<li><a>Configuração</a><ul class=\"menu\">" +
      '<li><a onclick="' + loja + '">Loja de apps</a></li>' +
      "</ul></li>" +
      "</ul></div>" +
      '<div class="lojaApp"><span class="material-icons">cloud_download</span></div>' +
      "</div>" +
      '<div id="desktop"></div>' +
      '<div id="footer"><div>' +
      '<font id="campoEmpresa"><span>VAL</span></font>' +
      " | Diretor | " +
      '<font title="banco">banco</font>' +
      '<span> &nbsp; *** Modo IDE *** &nbsp; </span>' +
      '<span id="modoDesenvolvedorApp"> &nbsp; *** Editando App: Pacote *** &nbsp; </span>' +
      "</div></div>" +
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
  window.abertasFora = [];
  window.open = function (url) {
    window.abertasFora.push(url);
    return { focus() {} };
  };
  window.g = { empresaAtual: "1", oneWindow: "0" };
  window.menuId = function (id) {
    return id;
  };
  instalarMenu(window);
  window.eval(fonte);
  return window;
}

function grupos(window) {
  return [...window.document.querySelectorAll("#fx-menu [data-fx-grupo]")].map(function (grupo) {
    return {
      nome: grupo.querySelector("[data-fx-grupo-titulo]").textContent.replace(/\s+/g, " ").trim(),
      itens: [...grupo.querySelectorAll("[data-fx-item]")].map(function (botao) {
        return botao.textContent.replace(/\s+/g, " ").trim();
      }),
    };
  });
}

test("a nuvem sai do topo e os selos não aparecem", () => {
  const window = pagina();
  const doc = window.document;
  assert.equal(doc.querySelector(".lojaApp"), null);
  assert.equal(doc.getElementById("modoDesenvolvedorApp"), null);
  assert.equal(doc.body.textContent.includes("Modo IDE"), false);
  assert.equal(doc.body.textContent.includes("Editando App"), false);
  assert.equal(doc.querySelector("#fx-shell header .lojaApp"), null);
  assert.equal(doc.querySelector("#campoEmpresa span").textContent, "VAL");
});

function itensDoPopApps(window) {
  const doc = window.document;
  doc.querySelector("[data-fx-apps]").click();
  const pop = doc.querySelector("[data-fx-pop][aria-label='Apps']");
  assert.ok(pop, "o pop de Apps não abriu");
  return [...pop.querySelectorAll("[data-fx-item]")];
}

test("o grupo Apps sai da sidebar e a paleta alcança Apps e a Loja de apps", async () => {
  const window = pagina();
  await esperarMenu(window);
  const doc = window.document;
  assert.deepEqual(grupos(window), [
    { nome: "Gerencial", itens: ["Relatórios"] },
    { nome: "Outros", itens: ["Log Erros"] },
    { nome: "Configuração", itens: ["Loja de apps"] },
  ]);

  doc.querySelector("[data-fx-pesquisar]").click();
  const filtro = doc.getElementById("fx-paleta-filtro");
  // O campo é o CommandInput do UI SDK, controlado pelo React: digitar é trocar o valor pelo
  // setter nativo e soltar o input que sobe, como o navegador faz.
  Object.getOwnPropertyDescriptor(window.HTMLInputElement.prototype, "value").set.call(filtro, "apps");
  filtro.dispatchEvent(new window.Event("input", { bubbles: true }));
  const lista = doc.getElementById("fx-paleta-lista").textContent;
  assert.equal(lista.includes("Apps"), true);
  assert.equal(lista.includes("Reforma Tributária"), true);
  assert.equal(lista.includes("Loja de apps"), true);
  assert.equal(lista.includes("Relatórios"), false);
  // A paleta aberta reposiciona a cada quadro; fechar a janela solta o processo.
  window.close();
});

function acionar(botao) {
  botao.click();
}

test("o botão Apps do topo lista os apps e a Loja de apps", async () => {
  const window = pagina();
  await esperarMenu(window);
  const doc = window.document;
  const botao = doc.querySelector("#fx-shell header [data-fx-apps]");
  assert.equal(botao.hidden, false);
  const itens = itensDoPopApps(window);
  assert.deepEqual(
    itens.map((item) => item.textContent.replace(/\s+/g, " ").trim()),
    ["Reforma Tributária", "Loja de apps"],
  );
  assert.equal(botao.getAttribute("aria-expanded"), "true");
  botao.click();
  assert.equal(doc.querySelector("[data-fx-pop]"), null);
  assert.equal(botao.getAttribute("aria-expanded"), "false");
});

test("sem grupo Apps o botão do topo não aparece", async () => {
  const window = pagina({ comApps: false });
  const doc = window.document;
  await esperarMenu(window);
  doc.querySelector("[data-fx-avatar]").click();
  assert.equal(doc.querySelector("[data-fx-apps]").hidden, true);
  window.close();
});

test("o item do grupo Apps abre o endereço de hoje e não vira aba", async () => {
  const window = pagina();
  const doc = window.document;
  await esperarMenu(window);
  const botao = itensDoPopApps(window).find(function (item) {
    return item.textContent.replace(/\s+/g, " ").trim() === "Reforma Tributária";
  });
  acionar(botao);
  assert.deepEqual(window.abertasFora, [
    "/hardness3/aplicacoes/fiscal/reformaTributaria/public/",
  ]);
  assert.equal(window.abertas.length, 0);
  assert.equal(doc.querySelector("[data-fx-aba]"), null);
});

test("a Loja de apps abre o catálogo", async () => {
  const window = pagina();
  const doc = window.document;
  await esperarMenu(window);
  const botao = [...doc.querySelectorAll("#fx-menu [data-fx-item]")].find(function (item) {
    return item.textContent.replace(/\s+/g, " ").trim() === "Loja de apps";
  });
  acionar(botao);
  assert.equal(window.abertas.length, 1);
  assert.equal(
    window.abertas[0][6],
    "/sistema/personalizacaoLowCode/content/appsListarCliente/",
  );
  assert.equal(window.abertasFora.length, 0);
});
