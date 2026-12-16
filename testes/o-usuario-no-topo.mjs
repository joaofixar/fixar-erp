// O flutuante do usuário no topo e a janela do usuário (ADR 0033). O flutuante mostra quem
// está na sessão (o nome e o perfil), o item Usuário, o tema e a densidade em switch na mesma
// linha, e Sair no fim. O item Usuário abre a janela do shell, solta da aba, com a ficha do
// próprio cadastro (cad/usuario) montada pelo pacote das telas.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { afterEach, test } from "node:test";
import { carregarJsdom } from "./apoio/dependencias.mjs";
import { instalarMenu } from "./apoio/menu-do-shell.mjs";

const JSDOM = carregarJsdom();
const fonte = readFileSync(new URL("../backend/publico/shell.js", import.meta.url), "utf8");

// Um popup aberto mantém o laço de animação vivo: a página fecha no fim de cada teste, mesmo
// quando uma conferência falha no meio.
const abertas = [];
afterEach(() => {
  for (const window of abertas.splice(0)) window.close();
});

const NO_DA_FICHA = '<div data-fx-tela="/fx/cad/usuario/" data-fx-livre="" data-fx-ficha="7"></div>';

// O fechar do desenho (o X do cabeçalho), sem alteração pendente: pede ao hóspede.
function fecharPeloDesenho(window) {
  const { no, desktop } = window.montadas.at(-1);
  desktop.fechar(no);
}

// O login vem da sessão em maiúsculas, como o legado mostra.
// avatares: o endereço que cada consulta sessao devolve, na ordem; a última se repete.
function pagina({ tema = "", acento = "", nome = "Val Souza", troca = false, sessao = 200, avatares = [null], pacote = true, versao = "" } = {}) {
  const dom = new JSDOM(
    '<!DOCTYPE html><html><head><meta name="fx-empresa-nome" content="Empresa de validação">' +
      (versao ? '<meta name="fx-telas" content="' + versao + '">' : "") +
      "</head>" +
      '<body data-fx-passo="12"><div id="topo"></div><div id="desktop"></div>' +
      '<div id="footer"><div><span id="campoUsuario"><span>val</span></span>Diretor | val | <font title="banco">banco</font></div></div>' +
      (troca
        ? '<select id="selecionaUsuario"><option value="7" selected>val</option><option value="8">ana</option></select>' +
          '<select id="selecionaEmpresa"><option value="1" selected data-nome="Empresa de validação">A</option><option value="2" data-nome="Outra">B</option></select>'
        : "") +
      "</body></html>",
    { url: "http://localhost/erp", runScripts: "outside-only" },
  );
  const window = dom.window;
  abertas.push(window);
  if (tema) window.localStorage.setItem("fx-tema", tema);
  if (acento) window.localStorage.setItem("fx-acento", acento);
  window.jQuery = function () {
    return { each() {}, unbind() {}, data: () => undefined };
  };
  // A troca do Hardness: um pedido, e a página nova na resposta.
  window.trocas = [];
  window.jQuery.ajax = function (opcoes) {
    opcoes.success("");
  };
  window.changeUsuarioAtual = function (select) {
    window.trocas.push(select.value);
    window.jQuery.ajax({ success() {} });
  };
  window.changeEmpresaAtual = function (select) {
    window.trocas.push("empresa " + select.value);
    window.jQuery.ajax({ success() {} });
  };
  window.abrirJanela = function () {};
  window.g = { empresaAtual: "1", oneWindow: "0", tamanhosJanelas: {} };
  window.menuUniques = {};
  window.menuId = (codigo) => "u-" + codigo;
  window.divIdRootAberto = () => "aberta";
  window.passos = [];
  window.alterarTamanhoFonte = (passo) => window.passos.push(passo);
  // O menu não tem mais o cadastro do próprio usuário: só a ficha dos outros.
  instalarMenu(window, { grupos: [{ nome: "Configuração", entradas: [{ nome: "Usuários/Perfis", tela: "cad/usuarios" }] }] });
  const doMenu = window.fetch;
  // O que está gravado no cadastro: a consulta sessao lê daqui, e o teste troca como a janela grava.
  window.gravado = { login: "val", nome };
  window.pedidos = [];
  window.fetch = (url, opcoes) => {
    const endereco = String(url);
    window.pedidos.push(endereco);
    if (endereco === "/fx/cad/usuario/consulta/sessao/") {
      if (sessao !== 200) return Promise.resolve({ ok: false, status: sessao, json: () => Promise.resolve({ erro: "Não encontrado." }) });
      const avatar = avatares.length > 1 ? avatares.shift() : avatares[0];
      const { login, nome: gravado } = window.gravado;
      return Promise.resolve({ ok: true, status: 200, json: () => Promise.resolve({ login, nome: gravado, avatar }) });
    }
    if (endereco === "/fx/cad/usuario/") {
      return Promise.resolve({ ok: true, text: () => Promise.resolve(NO_DA_FICHA) });
    }
    return doMenu(url, opcoes);
  };
  // O pacote das telas já está na página: o shell usa este em vez de pedir o /fx/telas.js.
  window.montadas = [];
  window.desmontadas = [];
  window.segura = false;
  if (pacote) window.fxTelas = {
    montar(no, desktop) {
      window.montadas.push({ no, desktop });
    },
    desmontar(no) {
      window.desmontadas.push(no);
    },
    retomar() {},
    seguraFechamento: () => window.segura,
    alterada: () => window.segura,
  };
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
  assert.ok(menu, "o flutuante do usuário não abriu");
  return menu;
}

const janela = (window) => window.document.querySelector("[data-fx-janela-usuario]");

async function abrirJanela(window) {
  const menu = await abrirMenu(window);
  clicar(window, menu.querySelector("[data-fx-meu-usuario]"));
  await esperar();
  await esperar();
  assert.ok(janela(window), "a janela do usuário não abriu");
  return janela(window);
}

function tecla(window, alvo, key) {
  alvo.dispatchEvent(new window.KeyboardEvent("keydown", { key, bubbles: true, cancelable: true }));
}

test("o flutuante mostra o nome e o perfil, Usuário, tema, destaque, densidade e Sair, nessa ordem", async () => {
  const window = pagina();
  const menu = await abrirMenu(window);
  const textos = [...menu.querySelectorAll("p")].map((p) => p.textContent.trim());
  assert.deepEqual(textos.slice(0, 2), ["Val Souza", "Diretor"]);
  const itens = [...menu.querySelectorAll("[role=menuitem]")].map(
    (item) => item.getAttribute("aria-label") || item.textContent.trim(),
  );
  assert.deepEqual(itens, ["Usuário", "Tema: Claro", "Destaque: Azul", "Densidade: Pequeno", "Sair"]);
  const passos = [...menu.querySelectorAll("[data-fx-passo]")].map((item) => item.textContent.trim());
  assert.deepEqual(passos, ["Pequeno", "Médio", "Grande"]);
});

test("sem nome gravado, o flutuante mostra o login; o botão do topo mostra a inicial e o login", async () => {
  const window = pagina({ nome: "" });
  const menu = await abrirMenu(window);
  assert.equal(menu.querySelector("p").textContent.trim(), "VAL");
  const botao = window.document.querySelector("[data-fx-avatar]");
  assert.equal(botao.textContent.replace(/\s+/g, ""), "V", "o botão do topo é só o avatar");
  assert.equal(botao.getAttribute("title"), "VAL");
});

test("o item Usuário fecha o flutuante e abre a janela com a ficha de quem está na sessão, sem aba", async () => {
  const window = pagina();
  const doc = window.document;
  const aberta = await abrirJanela(window);
  assert.equal(doc.querySelector('[data-fx-pop][aria-label="Usuário"]'), null, "o flutuante ficou aberto");
  assert.equal(aberta.getAttribute("role"), "dialog");
  assert.equal(aberta.getAttribute("aria-label"), "Usuário");
  assert.deepEqual([...doc.querySelectorAll("#fx-faixa [role=tab]")], [], "a janela virou aba");
  assert.equal(window.montadas.length, 1);
  const { no } = window.montadas[0];
  assert.ok(aberta.contains(no), "a ficha não foi montada dentro da janela");
  assert.equal(no.getAttribute("data-fx-tela"), "/fx/cad/usuario/");
  assert.equal(no.getAttribute("data-fx-ficha"), "7");
  assert.ok(no.hasAttribute("data-fx-livre"), "a janela não montou o desenho livre");
});

test("abrir Usuário de novo traz a janela que já está aberta", async () => {
  const window = pagina();
  await abrirJanela(window);
  await abrirJanela(window);
  assert.equal(window.document.querySelectorAll("[data-fx-janela-usuario]").length, 1);
  assert.equal(window.montadas.length, 1, "a ficha foi montada duas vezes");
});

test("a janela permanece quando a aba visível muda", async () => {
  const window = pagina();
  const doc = window.document;
  await abrirJanela(window);
  clicar(window, doc.querySelector('#fx-menu [data-fx-grupo-titulo="configuracao"]'));
  await esperar();
  clicar(window, doc.querySelector('#fx-menu [data-fx-tela="cad/usuarios"]'));
  await esperar();
  await esperar();
  assert.deepEqual([...doc.querySelectorAll("#fx-faixa [role=tab]")].map((aba) => aba.getAttribute("title")), ["Usuários/Perfis"]);
  assert.ok(janela(window), "trocar de aba fechou a janela");
  clicar(window, doc.querySelector("[data-fx-inicio]"));
  await esperar();
  assert.ok(janela(window), "voltar ao Início fechou a janela");
});

test("sem alteração pendente, Fechar e Esc fecham na hora", async () => {
  const window = pagina();
  let aberta = await abrirJanela(window);
  fecharPeloDesenho(window);
  await esperar();
  assert.equal(janela(window), null, "o Fechar não fechou");
  assert.equal(window.desmontadas.length, 1, "a ficha não foi desmontada");
  aberta = await abrirJanela(window);
  tecla(window, aberta, "Escape");
  await esperar();
  assert.equal(janela(window), null, "o Esc não fechou");
});

test("com alteração pendente, o Esc deixa o desenho perguntar, e descartar fecha", async () => {
  const window = pagina();
  const aberta = await abrirJanela(window);
  window.segura = true;
  tecla(window, aberta, "Escape");
  await esperar();
  assert.ok(janela(window), "o Esc descartou sem perguntar");
  // Descartar e fechar, na pergunta do desenho, pede o fechamento ao hóspede.
  const { no, desktop } = window.montadas[0];
  desktop.fechar(no);
  await esperar();
  assert.equal(janela(window), null, "descartar não fechou a janela");
});

test("o Esc que nasce numa janela de dentro da ficha não fecha a janela do usuário", async () => {
  const window = pagina();
  await abrirJanela(window);
  const { no } = window.montadas[0];
  no.innerHTML = '<div role="dialog" aria-label="Alterar senha"><input id="atual"></div>';
  tecla(window, window.document.getElementById("atual"), "Escape");
  await esperar();
  assert.ok(janela(window), "o Esc da janela do comando fechou a do usuário");
});

test("gravar o nome na janela troca o nome do flutuante", async () => {
  const window = pagina();
  await abrirJanela(window);
  const { no, desktop } = window.montadas[0];
  window.gravado.nome = "Valéria Souza";
  desktop.identificar(no, "7", "Valéria Souza");
  await esperar();
  const menu = await abrirMenu(window);
  assert.equal(menu.querySelector("p").textContent.trim(), "Valéria Souza");
});

test("gravar o login na janela troca o login do botão do topo, sem recarregar a página", async () => {
  const window = pagina();
  await abrirJanela(window);
  const botao = window.document.querySelector("[data-fx-avatar]");
  assert.match(botao.getAttribute("title"), /VAL/);
  const { no, desktop } = window.montadas[0];
  window.gravado.login = "valeria";
  desktop.identificar(no, "7", "Val Souza");
  await esperar();
  await esperar();
  assert.match(botao.getAttribute("title"), /VALERIA/);
  assert.doesNotMatch(window.document.querySelector("#campoUsuario").textContent, /VALERIA/i, "o teste devia ler da sessão, não do legado");
});

test("o switch do tema troca o tema na hora, grava no navegador e o flutuante fica aberto", async () => {
  const window = pagina();
  const doc = window.document;
  assert.equal(doc.documentElement.getAttribute("data-fx-tema"), "claro", "sem preferência e sem matchMedia, o tema é o claro");
  const menu = await abrirMenu(window);
  clicar(window, menu.querySelector('[data-fx-tema-opcao="escuro"]'));
  await esperar();
  assert.equal(doc.documentElement.getAttribute("data-fx-tema"), "escuro");
  assert.equal(window.localStorage.getItem("fx-tema"), "escuro");
  assert.ok(doc.querySelector('[data-fx-pop][aria-label="Usuário"]'), "o flutuante fechou ao trocar o tema");
  assert.equal(doc.querySelector('[data-fx-preferencia="tema"]').getAttribute("aria-label"), "Tema: Escuro");
  clicar(window, doc.querySelector('[data-fx-tema-opcao="sistema"]'));
  await esperar();
  assert.equal(window.localStorage.getItem("fx-tema"), "sistema");
  assert.equal(doc.documentElement.getAttribute("data-fx-tema"), "claro", "sem matchMedia, o do sistema é o claro");
  clicar(window, doc.querySelector('[data-fx-tema-opcao="claro"]'));
  await esperar();
  assert.equal(window.localStorage.getItem("fx-tema"), "", "o claro é o padrão e não se grava");
});

test("o destaque troca a cor de acento na hora e fica gravado; azul é o padrão", async () => {
  const window = pagina();
  const doc = window.document;
  assert.equal(doc.documentElement.getAttribute("data-fx-acento"), null);
  const menu = await abrirMenu(window);
  clicar(window, menu.querySelector('[data-fx-acento-opcao="rosa"]'));
  await esperar();
  assert.equal(doc.documentElement.getAttribute("data-fx-acento"), "rosa");
  assert.equal(window.localStorage.getItem("fx-acento"), "rosa");
  assert.equal(doc.querySelector('[data-fx-preferencia="destaque"]').getAttribute("aria-label"), "Destaque: Rosa");
  clicar(window, doc.querySelector('[data-fx-acento-opcao="azul"]'));
  await esperar();
  assert.equal(doc.documentElement.getAttribute("data-fx-acento"), null);
  assert.equal(window.localStorage.getItem("fx-acento"), "");
});

test("o destaque gravado vale ao carregar, com o tema escuro também", () => {
  const window = pagina({ tema: "escuro", acento: "violeta" });
  assert.equal(window.document.documentElement.getAttribute("data-fx-tema"), "escuro");
  assert.equal(window.document.documentElement.getAttribute("data-fx-acento"), "violeta");
});

test("o tema gravado vale ao carregar", () => {
  const window = pagina({ tema: "escuro" });
  assert.equal(window.document.documentElement.getAttribute("data-fx-tema"), "escuro");
});

test("as setas para os lados trocam a opção da linha realçada", async () => {
  const window = pagina();
  const doc = window.document;
  await abrirMenu(window);
  const linha = doc.querySelector('[data-fx-preferencia="tema"]');
  linha.dispatchEvent(new window.KeyboardEvent("keydown", { key: "ArrowRight", bubbles: true, cancelable: true }));
  await esperar();
  assert.equal(doc.documentElement.getAttribute("data-fx-tema"), "escuro", "a seta para a direita não foi para Escuro");
  const densidade = doc.querySelector('[data-fx-preferencia="densidade"]');
  densidade.dispatchEvent(new window.KeyboardEvent("keydown", { key: "ArrowRight", bubbles: true, cancelable: true }));
  await esperar();
  assert.deepEqual(window.passos, ["13"]);
});

test("o switch da densidade grava o passo pelo Hardness", async () => {
  const window = pagina();
  const menu = await abrirMenu(window);
  assert.ok(menu.querySelector('[data-fx-passo="12"]').hasAttribute("data-checked"));
  clicar(window, menu.querySelector('[data-fx-passo="14"]'));
  await esperar();
  assert.deepEqual(window.passos, ["14"]);
});

async function trocarParaAna(window) {
  const doc = window.document;
  clicar(window, doc.querySelector("[data-fx-trocar]"));
  await esperar();
  clicar(window, doc.querySelector('[data-fx-pop] [data-fx-usuario-item="8"]'));
  await esperar();
}

test("a troca de usuário fecha a janela, que depois dela seria de outra pessoa", async () => {
  const window = pagina({ troca: true });
  await abrirJanela(window);
  await trocarParaAna(window);
  assert.deepEqual(window.trocas, ["8"]);
  assert.equal(janela(window), null, "a janela ficou aberta depois da troca");
  assert.equal(window.desmontadas.length, 1, "a ficha não foi desmontada");
});

test("com alteração pendente na janela, a troca de usuário pergunta antes e cita a janela", async () => {
  const window = pagina({ troca: true });
  const doc = window.document;
  await abrirJanela(window);
  window.segura = true;
  await trocarParaAna(window);
  const pergunta = doc.querySelector("[role=alertdialog]");
  assert.ok(pergunta, "a troca não perguntou");
  assert.deepEqual([...pergunta.querySelectorAll("li")].map((item) => item.textContent.trim()), ["Usuário"]);
  assert.deepEqual(window.trocas, [], "trocou antes da resposta");
  clicar(window, pergunta.querySelector("[data-fx-pergunta-confirmar]"));
  await esperar();
  assert.deepEqual(window.trocas, ["8"]);
  assert.equal(janela(window), null, "a janela ficou aberta depois da troca");
});

test("a sessão que a rota não reconhece não vê o item Usuário", async () => {
  const window = pagina({ sessao: 404 });
  await esperar();
  const menu = await abrirMenu(window);
  assert.equal(menu.querySelector("[data-fx-meu-usuario]"), null, "o item Usuário apareceu sem cadastro");
});

test("a troca de empresa não fecha a janela: o usuário é o mesmo", async () => {
  const window = pagina({ troca: true });
  const doc = window.document;
  await abrirJanela(window);
  window.segura = true;
  clicar(window, doc.querySelector("[data-fx-empresa]"));
  await esperar();
  clicar(window, doc.querySelector('[data-fx-pop] [data-fx-empresa-item="2"]'));
  await esperar();
  assert.equal(doc.querySelector("[role=alertdialog]"), null, "a troca de empresa perguntou pela janela, que não se perde");
  assert.deepEqual(window.trocas, ["empresa 2"]);
  assert.ok(janela(window), "a troca de empresa fechou a janela");
  assert.equal(window.desmontadas.length, 0, "a ficha foi desmontada");
});

test("fechar a janela devolve o foco a quem a abriu", async () => {
  const window = pagina();
  const doc = window.document;
  await abrirJanela(window);
  const antes = doc.querySelector("[data-fx-pesquisar]");
  antes.focus();
  await abrirJanela(window);
  fecharPeloDesenho(window);
  await esperar();
  assert.equal(janela(window), null);
  assert.equal(doc.activeElement, antes, "o foco não voltou");
});

// O avatar (ADR 0032): o endereço temporário vem da consulta sessao, e a imagem aparece no
// botão do topo e no flutuante. Sem imagem, a inicial do login.
const AVATAR = "https://armazem.falso/usuarios/7/avatar.webp?assinatura=1";
const pedidosDaSessao = (window) => window.pedidos.filter((url) => url === "/fx/cad/usuario/consulta/sessao/").length;
const imagens = (raiz) => [...raiz.querySelectorAll("img[data-fx-avatar-imagem]")].map((img) => img.getAttribute("src"));

// O jsdom não baixa imagem: o evento diz o que o navegador diria.
async function imagemResponde(window, raiz, evento) {
  for (const img of raiz.querySelectorAll("img[data-fx-avatar-imagem]")) img.dispatchEvent(new window.Event(evento));
  await esperar();
}

test("com avatar, o botão do topo e o flutuante mostram a imagem da sessão", async () => {
  const window = pagina({ avatares: [AVATAR] });
  const menu = await abrirMenu(window);
  const botao = window.document.querySelector("[data-fx-avatar]");
  await imagemResponde(window, window.document, "load");
  assert.deepEqual(imagens(botao), [AVATAR]);
  assert.deepEqual(imagens(menu), [AVATAR]);
});

test("sem avatar, o botão e o flutuante ficam com a inicial do login", async () => {
  const window = pagina();
  const menu = await abrirMenu(window);
  const botao = window.document.querySelector("[data-fx-avatar]");
  assert.deepEqual(imagens(window.document), []);
  assert.equal(botao.textContent.replace(/\s+/g, ""), "V");
  assert.match(menu.textContent, /^\s*VVal Souza/, "o flutuante não começa pela inicial");
});

test("a imagem que não carrega pede outro endereço uma vez, e só pede de novo depois de uma carregar", async () => {
  // Cada consulta assina um endereço novo: a imagem que sempre falha não pode virar laço.
  const endereco = (n) => AVATAR.replace("assinatura=1", "assinatura=" + n);
  const window = pagina({ avatares: [endereco(1), endereco(2), endereco(3), endereco(4)] });
  await abrirMenu(window);
  const antes = pedidosDaSessao(window);
  await imagemResponde(window, window.document, "error");
  assert.equal(pedidosDaSessao(window), antes + 1, "o endereço vencido não pediu outro");
  assert.deepEqual(imagens(window.document.querySelector("[data-fx-avatar]")), [endereco(2)]);
  // O novo também falha: não pede outra vez, e fica a inicial.
  await imagemResponde(window, window.document, "error");
  await imagemResponde(window, window.document, "error");
  assert.equal(pedidosDaSessao(window), antes + 1, "pediu em laço");
  // Depois que uma imagem carrega, a próxima falha pode pedir de novo.
  await imagemResponde(window, window.document, "load");
  await imagemResponde(window, window.document, "error");
  assert.equal(pedidosDaSessao(window), antes + 2, "depois de carregar, a falha não pediu outro");
});

test("a janela troca o avatar e o topo acompanha", async () => {
  const novo = AVATAR.replace("assinatura=1", "assinatura=9");
  const window = pagina({ avatares: [null, novo] });
  await abrirJanela(window);
  assert.deepEqual(imagens(window.document), []);
  const { no, desktop } = window.montadas[0];
  desktop.avatarMudou(no);
  await esperar();
  assert.deepEqual(imagens(window.document.querySelector("[data-fx-avatar]")), [novo]);
});

test("o avatar fica na troca de empresa e sai na troca de usuário", async () => {
  const window = pagina({ troca: true, avatares: [AVATAR, null] });
  const doc = window.document;
  await abrirMenu(window);
  tecla(window, doc.activeElement, "Escape");
  await esperar();
  clicar(window, doc.querySelector("[data-fx-empresa]"));
  await esperar();
  clicar(window, doc.querySelector('[data-fx-pop] [data-fx-empresa-item="2"]'));
  await esperar();
  assert.deepEqual(imagens(doc.querySelector("[data-fx-avatar]")), [AVATAR], "a troca de empresa tirou o avatar");
  await trocarParaAna(window);
  assert.deepEqual(imagens(doc.querySelector("[data-fx-avatar]")), [], "o avatar da pessoa anterior ficou");
});

// Depois do deploy, o pacote das telas tem de chegar novo sem Ctrl+F5: o navegador e a
// Cloudflare guardam por endereço, e a página traz a versão (meta fx-telas, a data dos arquivos).
for (const [versao, esperado] of [["1797258375-1797258376", "/fx/telas.css?v=1797258375-1797258376"], ["", "/fx/telas.css"]]) {
  test(versao ? "com a meta fx-telas, o pacote das telas leva a versão no endereço" : "sem a meta fx-telas, o endereço do pacote é o puro", async () => {
    const window = pagina({ pacote: false, versao });
    const menu = await abrirMenu(window);
    clicar(window, menu.querySelector("[data-fx-meu-usuario]"));
    await esperar();
    const folha = window.document.querySelector('link[href^="/fx/telas.css"]');
    assert.ok(folha, "o shell não pediu o pacote das telas");
    assert.equal(folha.getAttribute("href"), esperado);
  });
}
