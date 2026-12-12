// O menu do usuário no topo (user nav): quem está na sessão, Meu usuário, o tema e a
// densidade em switch na mesma linha, e Sair no fim. O tema fica neste navegador;
// a densidade continua gravando o passo pelo Hardness.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { test } from "node:test";
import { carregarJsdom } from "./apoio/dependencias.mjs";
import { instalarMenu } from "./apoio/menu-do-shell.mjs";

const JSDOM = carregarJsdom();
const fonte = readFileSync(new URL("../backend/publico/shell.js", import.meta.url), "utf8");

function pagina({ temMeuUsuario = true, tema = "" } = {}) {
  const dom = new JSDOM(
    '<!DOCTYPE html><html><head><meta name="fx-empresa-nome" content="Empresa de validação"></head>' +
      '<body data-fx-passo="12"><div id="topo"></div><div id="desktop"></div>' +
      '<div id="footer"><div><span id="campoUsuario"><span>val</span></span>Diretor | val | <font title="banco">banco</font></div></div>' +
      "</body></html>",
    { url: "http://localhost/erp", runScripts: "outside-only" },
  );
  const window = dom.window;
  if (tema) window.localStorage.setItem("fx-tema", tema);
  window.jQuery = function () {
    return { each() {}, unbind() {}, data: () => undefined };
  };
  window.abrirJanela = function () {};
  window.g = { empresaAtual: "1", oneWindow: "0", tamanhosJanelas: {} };
  window.menuUniques = {};
  window.menuId = (codigo) => "u-" + codigo;
  window.divIdRootAberto = () => "aberta";
  window.passos = [];
  window.alterarTamanhoFonte = (passo) => window.passos.push(passo);
  const entradas = [{ nome: "Usuários/Perfis", tela: "cad/usuarios" }];
  if (temMeuUsuario) entradas.push({ nome: "Usuário", tela: "cad/usuario" });
  instalarMenu(window, { grupos: [{ nome: "Configuração", entradas }] });
  window.eval(fonte);
  return window;
}

const esperar = (ms = 30) => new Promise((pronto) => setTimeout(pronto, ms));

function clicar(window, alvo) {
  alvo.dispatchEvent(new window.PointerEvent("pointerdown", { bubbles: true, cancelable: true }));
  alvo.dispatchEvent(new window.MouseEvent("mousedown", { bubbles: true, cancelable: true }));
  alvo.dispatchEvent(new window.PointerEvent("pointerup", { bubbles: true, cancelable: true }));
  alvo.dispatchEvent(new window.MouseEvent("mouseup", { bubbles: true, cancelable: true }));
  alvo.dispatchEvent(new window.MouseEvent("click", { bubbles: true, cancelable: true }));
}

async function abrirMenu(window) {
  const doc = window.document;
  for (let i = 0; i < 40 && !doc.querySelector('[data-fx-menu="pronto"]'); i += 1) await esperar();
  doc.querySelector("[data-fx-avatar]").click();
  await esperar();
  const menu = doc.querySelector('[data-fx-pop][aria-label="Usuário"]');
  assert.ok(menu, "o menu do usuário não abriu");
  return menu;
}

test("o menu mostra quem está, Meu usuário, tema, densidade e Sair, nessa ordem", async () => {
  const window = pagina();
  const menu = await abrirMenu(window);
  const textos = [...menu.querySelectorAll("p")].map((p) => p.textContent.trim());
  assert.deepEqual(textos.slice(0, 2), ["val", "Diretor"]);
  const itens = [...menu.querySelectorAll("[role=menuitem]")].map(
    (item) => item.getAttribute("aria-label") || item.textContent.trim(),
  );
  assert.deepEqual(itens, ["Meu usuário", "Tema: Do sistema", "Densidade: Pequeno", "Sair"]);
  const passos = [...menu.querySelectorAll("[data-fx-passo]")].map((item) => item.textContent.trim());
  assert.deepEqual(passos, ["Pequeno", "Médio", "Grande"]);
  window.close();
});

test("sem a tela do usuário no perfil, o menu não mostra Meu usuário", async () => {
  const window = pagina({ temMeuUsuario: false });
  const menu = await abrirMenu(window);
  assert.equal(menu.querySelector("[data-fx-meu-usuario]"), null);
  window.close();
});

test("Meu usuário abre a tela do usuário numa aba e fecha o menu", async () => {
  const window = pagina();
  const menu = await abrirMenu(window);
  clicar(window, menu.querySelector("[data-fx-meu-usuario]"));
  await esperar();
  const abas = [...window.document.querySelectorAll("#fx-faixa [role=tab]")].map((aba) => aba.textContent.trim());
  assert.deepEqual(abas, ["Usuário"]);
  assert.equal(window.document.querySelector('[data-fx-pop][aria-label="Usuário"]'), null, "o menu ficou aberto");
  window.close();
});

test("o switch do tema troca o tema na hora, grava no navegador e o menu fica aberto", async () => {
  const window = pagina();
  const doc = window.document;
  assert.equal(doc.documentElement.getAttribute("data-fx-tema"), "claro", "sem preferência e sem matchMedia, o tema é o claro");
  const menu = await abrirMenu(window);
  clicar(window, menu.querySelector('[data-fx-tema-opcao="escuro"]'));
  await esperar();
  assert.equal(doc.documentElement.getAttribute("data-fx-tema"), "escuro");
  assert.equal(window.localStorage.getItem("fx-tema"), "escuro");
  assert.ok(doc.querySelector('[data-fx-pop][aria-label="Usuário"]'), "o menu fechou ao trocar o tema");
  assert.equal(doc.querySelector('[data-fx-preferencia="tema"]').getAttribute("aria-label"), "Tema: Escuro");
  clicar(window, doc.querySelector('[data-fx-tema-opcao="sistema"]'));
  await esperar();
  assert.equal(window.localStorage.getItem("fx-tema"), "");
  assert.equal(doc.documentElement.getAttribute("data-fx-tema"), "claro");
  window.close();
});

test("o tema gravado vale ao carregar", () => {
  const window = pagina({ tema: "escuro" });
  assert.equal(window.document.documentElement.getAttribute("data-fx-tema"), "escuro");
  window.close();
});

test("as setas para os lados trocam a opção da linha realçada", async () => {
  const window = pagina();
  const doc = window.document;
  await abrirMenu(window);
  const linha = doc.querySelector('[data-fx-preferencia="tema"]');
  linha.dispatchEvent(new window.KeyboardEvent("keydown", { key: "ArrowLeft", bubbles: true, cancelable: true }));
  await esperar();
  assert.equal(doc.documentElement.getAttribute("data-fx-tema"), "escuro", "a seta para a esquerda não foi para Escuro");
  const densidade = doc.querySelector('[data-fx-preferencia="densidade"]');
  densidade.dispatchEvent(new window.KeyboardEvent("keydown", { key: "ArrowRight", bubbles: true, cancelable: true }));
  await esperar();
  assert.deepEqual(window.passos, ["13"]);
  window.close();
});

test("o switch da densidade grava o passo pelo Hardness", async () => {
  const window = pagina();
  const menu = await abrirMenu(window);
  assert.ok(menu.querySelector('[data-fx-passo="12"]').hasAttribute("data-checked"));
  clicar(window, menu.querySelector('[data-fx-passo="14"]'));
  await esperar();
  assert.deepEqual(window.passos, ["14"]);
  window.close();
});
