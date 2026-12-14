// Os estados de espera e de falha do shell: o menu que não veio oferece tentar de novo, o
// pedido sem resposta liga o aviso de conexão no topo, e o aviso diz quando a conexão volta.
// A aba de uma tela nova mostra o Carregando enquanto a rota não responde.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { test } from "node:test";
import { carregarJsdom } from "./apoio/dependencias.mjs";

const JSDOM = carregarJsdom();
const fonte = readFileSync(new URL("../backend/publico/shell.js", import.meta.url), "utf8");

const MENU = {
  grupos: [{ nome: "Cadastros", entradas: [{ nome: "Clientes", tela: "cad/clientes" }] }],
};

/** rede.caida: todo pedido falha como a rede caída. rede.tela: a promessa da rota da tela. */
function pagina(rede) {
  const dom = new JSDOM(
    "<!DOCTYPE html><html><head></head><body>" +
      '<div id="topo"></div><div id="desktop"></div>' +
      '<div id="footer"><div><font id="campoEmpresa"><span>VAL</span></font></div></div>' +
      "</body></html>",
    { url: "http://localhost/erp", runScripts: "outside-only" },
  );
  const window = dom.window;
  window.jQuery = function () {
    return { each() {}, unbind() {} };
  };
  window.abrirJanela = function () {};
  window.g = { empresaAtual: "1", oneWindow: "0" };
  window.pedidos = [];
  window.fetch = (url, opcoes) => {
    const endereco = String(url);
    window.pedidos.push(endereco + " " + (opcoes?.method ?? "GET"));
    if (rede.caida) return Promise.reject(new TypeError("Failed to fetch"));
    if (endereco.endsWith("/fx/menu")) return Promise.resolve({ ok: true, json: () => Promise.resolve(MENU) });
    if (endereco.startsWith("/fx/cad/clientes/") && rede.tela) return rede.tela;
    return Promise.resolve({ ok: false, status: 404, text: () => Promise.resolve("") });
  };
  window.eval(fonte);
  return window;
}

function ate(window, seletor) {
  return new Promise((pronto, falhou) => {
    const inicio = Date.now();
    const ver = () => {
      const achado = window.document.querySelector(seletor);
      if (achado) return pronto(achado);
      if (Date.now() - inicio > 2000) return falhou(new Error("não apareceu: " + seletor));
      setTimeout(ver, 10);
    };
    ver();
  });
}

test("o menu que não veio avisa da conexão e oferece tentar de novo", async () => {
  const rede = { caida: true };
  const window = pagina(rede);
  const falha = await ate(window, "[data-fx-menu-falhou]");
  assert.match(falha.textContent, /Não foi possível carregar o menu/);
  const aviso = await ate(window, '[data-fx-conexao="caiu"]');
  assert.match(aviso.textContent, /Sem conexão com o servidor/);
  assert.equal(window.document.querySelector("[data-fx-menu-carregando]"), null);
  window.close();
});

test("Tentar agora sonda o servidor; respondeu, o aviso diz que voltou e o menu vem", async () => {
  const rede = { caida: true };
  const window = pagina(rede);
  const aviso = await ate(window, '[data-fx-conexao="caiu"]');
  rede.caida = false;
  aviso.querySelector("[data-fx-reconectar]").click();
  const voltou = await ate(window, '[data-fx-conexao="voltou"]');
  assert.match(voltou.textContent, /Conexão restabelecida/);
  assert.ok(window.pedidos.some((pedido) => pedido.includes("/fx/favicon.svg") && pedido.endsWith("HEAD")));
  await ate(window, "#fx-menu [data-fx-item]");
  assert.equal(window.document.querySelector("[data-fx-menu-falhou]"), null);
  window.close();
});

test("a aba da tela nova mostra o Carregando enquanto a rota não responde", async () => {
  const rede = { caida: false, tela: new Promise(() => {}) };
  const window = pagina(rede);
  const item = await ate(window, "#fx-menu [data-fx-item]");
  item.click();
  const painel = await ate(window, '[data-fx-painel="cad/clientes"]');
  assert.ok(painel.querySelector("[data-fx-carregando]"), "a aba não ficou em branco");
  assert.match(painel.textContent, /Carregando…/);
  window.close();
});
