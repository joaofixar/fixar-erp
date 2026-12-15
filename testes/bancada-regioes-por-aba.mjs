// A bancada (ADR 0047): o inspetor e o painel inferior só aparecem para a aba cuja tela os
// pediu. A aba do Hardness e a tela que não pede ficam com a área toda. Ctrl I e Ctrl J
// escondem e mostram; a barra de status ganha os botões e o texto da tela.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { test } from "node:test";
import { carregarJsdom } from "./apoio/dependencias.mjs";
import { esperarItem, instalarMenu } from "./apoio/menu-do-shell.mjs";

const JSDOM = carregarJsdom();
const fonte = readFileSync(new URL("../backend/publico/shell.js", import.meta.url), "utf8");

const relatorios =
  "abrirJanela(event, divIdRootAberto(), '', menuId('rel'), 'Relatórios', '', '/rel/', '', 'auto', false, 'center'); return false;";

const menu = {
  grupos: [
    {
      nome: "Vendas",
      entradas: [
        { nome: "Pedidos", tela: "ven/pedidos" },
        { nome: "Condições", tela: "ven/condicoes" },
      ],
    },
    { nome: "Gerencial", entradas: [{ nome: "Relatórios", acao: relatorios }] },
  ],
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
  // O pacote das telas de mentira: a tela de pedidos ocupa o inspetor e o painel e escreve na
  // barra de status; a de condições não pede nada.
  window.fxTelas = {
    montar(no, desktop) {
      if (!no.getAttribute("data-fx-tela").includes("pedidos")) return;
      desktop.regiao(no, "inspetor").textContent = "Pedido 595236";
      desktop.regiao(no, "painel").textContent = "Itens (3)";
      desktop.status(no, "3 marcados · 1.234,56");
    },
    desmontar() {},
    retomar() {},
    seguraFechamento: () => false,
    alterada: () => false,
  };
  instalarMenu(window, menu);
  window.eval(fonte);
  return window;
}

const esperar = () => new Promise((pronto) => setTimeout(pronto, 30));

function tecla(window, key, ctrlKey = true) {
  window.document.body.dispatchEvent(new window.KeyboardEvent("keydown", { key, ctrlKey, bubbles: true, cancelable: true }));
}

const inspetor = (doc) => doc.getElementById("fx-inspetor");
const painel = (doc) => doc.getElementById("fx-painel-inferior");
const textoDaRegiao = (doc, qual) =>
  [...doc.querySelectorAll('[data-fx-regiao="' + qual + '"] > [data-fx-regiao-de]')].filter((no) => !no.hidden).map((no) => no.textContent);

async function abrir(window, nome) {
  (await esperarItem(window, nome)).click();
  await esperar();
  await esperar();
}

test("sem aba, nem inspetor nem painel; a área fica inteira", async () => {
  const window = pagina();
  await esperarItem(window, "Pedidos");
  const doc = window.document;
  assert.ok(doc.getElementById("fx-area"));
  assert.equal(inspetor(doc).hidden, true);
  assert.equal(painel(doc).hidden, true);
  assert.equal(doc.querySelector("[data-fx-divisa='inspetor']"), null);
  assert.equal(doc.querySelector("[data-fx-alternar]"), null, "a barra não oferece o que a aba não tem");
});

test("a tela que pede o inspetor e o painel os ganha só na aba dela", async () => {
  const window = pagina();
  const doc = window.document;
  await abrir(window, "Pedidos");
  assert.equal(inspetor(doc).hidden, false);
  assert.equal(painel(doc).hidden, false);
  assert.deepEqual(textoDaRegiao(doc, "inspetor"), ["Pedido 595236"]);
  assert.deepEqual(textoDaRegiao(doc, "painel"), ["Itens (3)"]);
  assert.ok(doc.querySelector("[data-fx-divisa='inspetor']"));
  assert.equal(doc.querySelector("[data-fx-status-tela]").textContent, "3 marcados · 1.234,56");

  await abrir(window, "Condições");
  assert.equal(inspetor(doc).hidden, true, "a tela que não pediu ganhou o inspetor");
  assert.equal(painel(doc).hidden, true);
  assert.equal(doc.querySelector("[data-fx-status-tela]"), null, "o texto de outra aba ficou na barra");

  await abrir(window, "Relatórios");
  assert.equal(inspetor(doc).hidden, true, "a aba do Hardness ganhou o inspetor");

  await abrir(window, "Pedidos");
  assert.equal(inspetor(doc).hidden, false, "voltar à aba não trouxe o inspetor");
  assert.deepEqual(textoDaRegiao(doc, "inspetor"), ["Pedido 595236"]);
});

test("Ctrl I e Ctrl J escondem e mostram, e a escolha fica gravada", async () => {
  const window = pagina();
  const doc = window.document;
  await abrir(window, "Pedidos");
  tecla(window, "i");
  assert.equal(inspetor(doc).hidden, true);
  assert.equal(window.localStorage.getItem("fx-inspetor"), "fechado");
  assert.equal(doc.querySelector("[data-fx-alternar='inspetor']").getAttribute("aria-pressed"), "false");
  tecla(window, "j");
  assert.equal(painel(doc).hidden, true);
  doc.querySelector("[data-fx-alternar='inspetor']").click();
  assert.equal(inspetor(doc).hidden, false, "o botão da barra não trouxe o inspetor");
  tecla(window, "j");
  assert.equal(painel(doc).hidden, false);
  assert.equal(window.localStorage.getItem("fx-painel"), "");
});

test("Ctrl I numa aba sem inspetor segue para a página", async () => {
  const window = pagina();
  await abrir(window, "Condições");
  const evento = new window.KeyboardEvent("keydown", { key: "i", ctrlKey: true, bubbles: true, cancelable: true });
  window.document.body.dispatchEvent(evento);
  assert.equal(evento.defaultPrevented, false);
});

test("fechar a aba leva os nós dela nas regiões", async () => {
  const window = pagina();
  const doc = window.document;
  await abrir(window, "Pedidos");
  doc.querySelector('[data-fx-fechar="ven/pedidos"]').click();
  await esperar();
  assert.equal(doc.querySelectorAll("[data-fx-regiao-de]").length, 0);
  assert.equal(inspetor(doc).hidden, true);
});

test("Ctrl B recolhe e mostra a árvore; a divisa da árvore some junto", async () => {
  const window = pagina();
  const doc = window.document;
  await esperarItem(window, "Pedidos");
  const arvore = doc.querySelector("aside[aria-label='Telas']");
  assert.equal(arvore.hidden, false);
  tecla(window, "b");
  assert.equal(arvore.hidden, true);
  assert.equal(doc.querySelector("[data-fx-divisa='arvore']"), null);
  assert.equal(window.localStorage.getItem("fx-sidebar"), "recolhida");
  tecla(window, "b");
  assert.equal(arvore.hidden, false);
});

test("a divisa anda pelas setas dentro dos limites e grava a medida", async () => {
  const window = pagina();
  const doc = window.document;
  await abrir(window, "Pedidos");
  const divisa = doc.querySelector("[data-fx-divisa='inspetor']");
  assert.equal(divisa.getAttribute("aria-valuenow"), "300");
  divisa.dispatchEvent(new window.KeyboardEvent("keydown", { key: "ArrowLeft", bubbles: true, cancelable: true }));
  assert.equal(doc.querySelector("[data-fx-divisa='inspetor']").getAttribute("aria-valuenow"), "316", "a seta para a esquerda não alargou o inspetor");
  assert.equal(window.localStorage.getItem("fx-largura-inspetor"), "316");
  doc.querySelector("[data-fx-divisa='inspetor']").dispatchEvent(new window.KeyboardEvent("keydown", { key: "End", bubbles: true, cancelable: true }));
  assert.equal(inspetor(doc).style.width, "560px");
});
