// O sino do shell abre o painel de notificações do framework (docs/adr/0060), lido de
// /fx/etc/notificacoes/, e o #messageAlert do Hardness fica escondido.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { test } from "node:test";
import { carregarJsdom } from "./apoio/dependencias.mjs";

const JSDOM = carregarJsdom();
const fonte = readFileSync(new URL("../backend/publico/shell.js", import.meta.url), "utf8");

const itens = [
  {
    id: 7, tipo: "estoque_chegou", assunto: "estoque", tom: "ac", titulo: "Entrou estoque para o pedido 595240",
    detalhe: "ACME · os 3 itens têm estoque agora", documento: "pedido", numero: "595240",
    acoes: [
      // Gravada antes de as ações saírem da notificação: o painel ignora.
      { rotulo: "Liberar para expedição", tipo: "comando", rota: "/fx/ven/crm/", nome: "liberar", chave: "595240", principal: true },
      { rotulo: "Abrir pedido", tipo: "abrir", ir: "PED 595240" },
    ],
    criada: new Date().toISOString().slice(0, 19), lida: false,
  },
];

function pagina() {
  const pedidos = [];
  const dom = new JSDOM(
    '<!DOCTYPE html><html><head><meta name="fx-empresa-nome" content="Empresa de validação"></head><body>' +
      '<div id="topo"></div><div id="desktop"></div>' +
      '<div id="footer"><div><font id="campoEmpresa"><span>VAL</span></font> | Diretor | <font title="banco">banco</font></div></div>' +
      '<select id="selecionaEmpresa"><option value="1" selected data-nome="Empresa de validação">Empresa de validação</option></select>' +
      '<ul id="barra"><li><a>Comercial</a><ul class="menu"><li><a onclick="return false;">Clientes</a></li></ul></li></ul>' +
      '<div id="messageAlert"><div class="click"><div class="alerts">4</div></div></div>' +
      "</body></html>",
    { url: "http://localhost/erp", runScripts: "outside-only", pretendToBeVisual: true },
  );
  const window = dom.window;
  window.jQuery = function () { return { each() {}, unbind() {}, data: () => undefined }; };
  window.abrirJanela = function () {};
  window.g = { empresaAtual: "1" };
  window.fetch = async function (endereco, opcoes) {
    const url = new URL(String(endereco), "http://localhost");
    pedidos.push({ caminho: url.pathname, corpo: opcoes && opcoes.body ? String(opcoes.body) : "" });
    let corpo = {};
    if (url.pathname === "/fx/etc/notificacoes/consulta/resumo/") corpo = { naoLidas: 1, ultima: 7, novas: [], empresa: 1 };
    if (url.pathname === "/fx/etc/notificacoes/consulta/lista/") corpo = { itens, mais: false, assuntos: { aprovacoes: "Aprovações", estoque: "Estoque", credito: "Crédito" }, naoLidas: 1, ultima: 7 };
    if (url.pathname === "/fx/etc/notificacoes/comando/lidas/") corpo = { ok: true, naoLidas: 0, ultima: 7 };
    return { ok: true, status: 200, json: async () => corpo, text: async () => JSON.stringify(corpo) };
  };
  window.eval(fonte);
  return { window, pedidos };
}

async function esperar(condicao, limite = 2000) {
  const inicio = Date.now();
  while (Date.now() - inicio < limite) {
    const valor = condicao();
    if (valor) return valor;
    await new Promise((r) => setTimeout(r, 20));
  }
  throw new Error("não apareceu a tempo");
}

function clicar(window, alvo) {
  alvo.dispatchEvent(new window.MouseEvent("click", { bubbles: true, cancelable: true }));
}

test("o sino mostra as não lidas, abre o painel e marca como lida", async () => {
  const { window, pedidos } = pagina();
  const doc = window.document;
  await esperar(() => doc.querySelector("[data-fx-sino]"));
  const rotulo = () => doc.querySelector("[data-fx-sino]").getAttribute("aria-label") || "";
  await esperar(() => pedidos.some((p) => p.caminho === "/fx/etc/notificacoes/consulta/resumo/"));
  await esperar(() => /1 não lida$/.test(rotulo()));
  assert.equal(doc.getElementById("messageAlert").style.display, "none", "o alerta do Hardness fica escondido");

  clicar(window, doc.querySelector("[data-fx-sino]"));
  const item = await esperar(() => doc.querySelector('[data-fx-notificacao="7"]'));
  assert.ok(item.textContent.includes("Entrou estoque para o pedido 595240"));
  const botoes = [...item.querySelectorAll("[data-fx-notificacao-acao]")].map((b) => b.textContent);
  assert.deepEqual(botoes, ["PED 595240"], "a notificação só abre o documento, pelo código");

  clicar(window, await esperar(() => doc.querySelector('[data-fx-notificacao="7"] [data-fx-notificacao-lida]')));
  await esperar(() => pedidos.some((p) => p.caminho === "/fx/etc/notificacoes/comando/lidas/" && p.corpo.includes("7")));
  await esperar(() => /^Notificações$/.test(rotulo()));

  clicar(window, doc.querySelector("[data-fx-sino]"));
  await esperar(() => !doc.querySelector("[data-fx-notificacoes]"));
  window.close();
});
