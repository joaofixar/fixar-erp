// A empresa em uso fica no topo, ao lado do caminho da aba: quem olha qualquer tela sabe
// de que empresa são os dados. Com mais de uma empresa o nome é o controle da troca.
// A troca fecha todas as abas; com alteração não gravada numa tela, o shell pergunta antes.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { test } from "node:test";
import { carregarJsdom } from "./apoio/dependencias.mjs";
import { esperarItem, instalarMenu } from "./apoio/menu-do-shell.mjs";

const JSDOM = carregarJsdom();
const fonte = readFileSync(new URL("../backend/publico/shell.js", import.meta.url), "utf8");

const clientes =
  "abrirJanelaPermissao = '1'; abrirJanela(event, divIdRootAberto(), '', menuId('clientes'), 'Clientes', '.: Clientes :.', '/fx/cad/clientes/', '', 'auto', false, 'center'); return false;";

function pagina({ empresas = 2 } = {}) {
  const opcoes = [
    '<option value="1" selected data-nome="Empresa de validação">Empresa de validação</option>',
    '<option value="2" data-nome="Outra Empresa Ltda">Outra Empresa Ltda</option>',
  ].slice(0, empresas);
  const dom = new JSDOM(
    "<!DOCTYPE html><html><head>" +
      '<meta name="fx-empresa-nome" content="Empresa de validação">' +
      "</head><body>" +
      '<div id="topo"><div id="topoMenu"><ul id="barra">' +
      '<li id="menuInicio"><a href="/erp/">Início</a></li>' +
      '<li><a>Cadastros</a><ul class="menu">' +
      '<li><a onclick="' + clientes + '">Clientes</a></li>' +
      "</ul></li></ul></div></div>" +
      '<div id="desktop"></div>' +
      '<div id="footer"><div><font id="campoEmpresa"><span>VAL</span></font> | Diretor | <font title="banco">banco</font></div></div>' +
      '<select id="selecionaEmpresa">' + opcoes.join("") + "</select>" +
      "</body></html>",
    { url: "http://localhost/erp", runScripts: "outside-only" },
  );
  const window = dom.window;
  // Do jQuery o shell usa aqui só a raiz que a janela guarda.
  window.jQuery = function (alvo) {
    return {
      each() {},
      unbind() {},
      data: (chave) => (chave === "janelaIdRoot" && alvo?.getAttribute ? (alvo.getAttribute("data-raiz") ?? undefined) : undefined),
    };
  };
  // A troca do Hardness: um pedido, e a página nova na resposta.
  window.trocas = [];
  window.jQuery.ajax = function (opcoes) {
    opcoes.success('<meta name="fx-empresa-nome" content="Outra Empresa Ltda">');
  };
  window.changeEmpresaAtual = function (select) {
    window.trocas.push(select.value);
    window.jQuery.ajax({ success() {} });
  };
  window.abrirJanela = function () {};
  window.g = { empresaAtual: "1", oneWindow: "0", tamanhosJanelas: {} };
  window.menuUniques = {};
  window.menuId = function (codigo) {
    if (!window.menuUniques[codigo]) window.menuUniques[codigo] = "u-" + codigo;
    return window.menuUniques[codigo];
  };
  window.divIdRootAberto = () => "aberta";
  instalarMenu(window);
  window.eval(fonte);
  return window;
}

const esperar = () => new Promise((pronto) => setTimeout(pronto, 30));

function clicar(window, alvo) {
  alvo.dispatchEvent(new window.MouseEvent("click", { bubbles: true, cancelable: true }));
}

function tecla(window, nome) {
  const evento = new window.KeyboardEvent("keydown", { key: nome, bubbles: true, cancelable: true });
  (window.document.activeElement || window.document.body).dispatchEvent(evento);
}

function abas(window) {
  return [...window.document.querySelectorAll("#fx-faixa [role=tab] span")].map((aba) => aba.textContent);
}

async function abrirClientes(window) {
  (await esperarItem(window, "Clientes")).click();
}

// A tela em React da aba Clientes, montada pelo pacote das telas, que aqui é de mentira:
// só responde se a tela tem alteração não gravada.
async function montarTelaDeClientes(window, alterada) {
  const doc = window.document;
  const raiz = doc.querySelector("#fx-faixa [data-fx-aba]").getAttribute("data-fx-aba");
  // O pacote já está na página: o shell usa este em vez de pedir o /fx/telas.js.
  window.fxTelas = {
    montar() {},
    desmontar() {},
    retomar() {},
    seguraFechamento: () => false,
    alterada: () => alterada,
  };
  doc.getElementById("desktop").innerHTML =
    '<div class="ui-dialog"><div class="ui-dialog-content" data-raiz="' + raiz + '"><div data-fx-tela="/fx/cad/clientes/"></div></div></div>';
  await esperar();
  await esperar();
}

const topo = (window) => window.document.querySelector("#fx-shell header");
const pergunta = (window) => window.document.querySelector("[role=alertdialog]");
const botao = (window, nome) => [...pergunta(window).querySelectorAll("button")].find((b) => b.textContent.trim() === nome);

function escolherOutraEmpresa(window) {
  clicar(window, topo(window).querySelector("[data-fx-empresa]"));
  clicar(window, window.document.querySelector('[data-fx-pop] [data-fx-empresa-item="2"]'));
}

test("com uma empresa o topo mostra o nome dela, sem controle de troca", async () => {
  const window = pagina({ empresas: 1 });
  const doc = window.document;
  assert.equal(topo(window).querySelector("#fx-empresa").textContent.trim(), "Empresa de validação");
  assert.equal(doc.querySelector("[data-fx-empresa]"), null, "com uma empresa não há o que trocar");
  assert.equal(doc.querySelector("#fx-shell [data-fx-marca]").textContent.trim(), "FX ERP", "a empresa saiu de baixo da marca");

  await abrirClientes(window);
  assert.deepEqual(abas(window), ["Clientes"]);
  assert.equal(topo(window).querySelector("#fx-empresa").textContent.trim(), "Empresa de validação", "a aba aberta não tira a empresa do topo");
  // Na bancada (ADR 0047) o caminho da aba voltou ao topo, ao lado da empresa.
  assert.deepEqual(
    [...(doc.getElementById("fx-caminho")?.querySelectorAll("span") ?? [])].map((parte) => parte.textContent),
    ["Cadastros", "Clientes"],
    "o topo não mostra o caminho da aba",
  );
});

test("com mais de uma empresa o nome abre a lista, com a atual marcada", () => {
  const window = pagina();
  const doc = window.document;
  const controle = topo(window).querySelector("[data-fx-empresa]");
  assert.equal(controle.textContent.trim(), "Empresa de validação");
  assert.equal(controle.getAttribute("aria-expanded"), "false");

  clicar(window, controle);
  const lista = doc.querySelector("[data-fx-pop]");
  assert.equal(lista.getAttribute("aria-label"), "Empresas");
  assert.deepEqual(
    [...lista.querySelectorAll("[role=menuitemradio]")].map((opcao) => [opcao.textContent, opcao.getAttribute("aria-checked")]),
    [
      ["Empresa de validação", "true"],
      ["Outra Empresa Ltda", "false"],
    ],
  );
  assert.equal(topo(window).querySelector("[data-fx-empresa]").getAttribute("aria-expanded"), "true");
  // O menu aberto reposiciona a cada quadro; fechar a janela solta o processo.
  window.close();
});

test("sem alteração não gravada a troca acontece direto e o topo passa a mostrar a outra empresa", async () => {
  const window = pagina();
  await abrirClientes(window);
  await montarTelaDeClientes(window, false);

  escolherOutraEmpresa(window);
  assert.equal(pergunta(window), null, "não há o que perguntar");
  assert.deepEqual(window.trocas, ["2"]);
  assert.deepEqual(abas(window), [], "a troca fecha as abas");
  assert.equal(topo(window).querySelector("[data-fx-empresa]").textContent.trim(), "Outra Empresa Ltda");
});

test("com alteração não gravada a troca pergunta antes, e Voltar deixa tudo como estava", async () => {
  const window = pagina();
  const doc = window.document;
  await abrirClientes(window);
  await montarTelaDeClientes(window, true);

  escolherOutraEmpresa(window);
  assert.ok(pergunta(window), "a troca não perguntou");
  assert.equal(doc.querySelector("[data-fx-pop]"), null, "a lista de empresas sai da frente");
  assert.deepEqual([...pergunta(window).querySelectorAll("li")].map((li) => li.textContent), ["Clientes"], "a pergunta diz o que está sem gravar");
  assert.deepEqual(window.trocas, [], "a troca não espera a resposta");
  // O foco é do AlertDialog do UI SDK, que nasce em Voltar. O jsdom não mede elemento, e o
  // diálogo não acha onde pôr o foco aqui; o percurso no navegador confere o foco de verdade.
  assert.equal(pergunta(window).getAttribute("aria-modal"), "true", "a pergunta segura a página");
  assert.equal(pergunta(window).querySelector("button")?.textContent.trim(), "Voltar", "a resposta que não perde nada vem primeiro");

  clicar(window, botao(window, "Voltar"));
  assert.equal(pergunta(window), null);
  assert.deepEqual(window.trocas, []);
  assert.deepEqual(abas(window), ["Clientes"]);
  assert.equal(doc.getElementById("selecionaEmpresa").value, "1");
});

test("Esc na pergunta é Voltar", async () => {
  const window = pagina();
  await abrirClientes(window);
  await montarTelaDeClientes(window, true);

  escolherOutraEmpresa(window);
  tecla(window, "Escape");
  assert.equal(pergunta(window), null);
  assert.deepEqual(window.trocas, []);
  assert.deepEqual(abas(window), ["Clientes"]);
});

test("Descartar e trocar faz a troca", async () => {
  const window = pagina();
  await abrirClientes(window);
  await montarTelaDeClientes(window, true);

  escolherOutraEmpresa(window);
  clicar(window, botao(window, "Descartar e trocar"));
  assert.equal(pergunta(window), null);
  assert.deepEqual(window.trocas, ["2"]);
  assert.deepEqual(abas(window), []);
});
