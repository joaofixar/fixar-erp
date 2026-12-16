// A ficha do produto na bancada (modelo F, ADR 0057), no mostruário com ?tela=bancada-produto: barra
// de comandos, blocos com o rótulo ao lado, a foto e os quadros no inspetor, o histórico no painel.
// Sobe o mostruário numa porta própria. Não precisa da Base local e não grava nada.
import assert from "node:assert/strict";
import { spawn } from "node:child_process";
import { existsSync } from "node:fs";
import { createServer } from "node:net";
import { homedir } from "node:os";
import { join } from "node:path";
import { after, before, test } from "node:test";
import { fileURLToPath } from "node:url";
import { carregarPlaywright } from "./apoio/dependencias.mjs";

function chrome() {
  const candidatos = [
    process.env.CHROME_PATH,
    "C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe",
    "/usr/bin/google-chrome",
    "/usr/bin/chromium",
  ].filter(Boolean);
  for (const caminho of candidatos) {
    if (existsSync(caminho)) return caminho;
  }
  throw new Error("Chrome ausente. Informe CHROME_PATH.");
}

function portaLivre() {
  return new Promise((resolver, rejeitar) => {
    const servidor = createServer();
    servidor.on("error", rejeitar);
    servidor.listen(0, "127.0.0.1", () => {
      const { port } = servidor.address();
      servidor.close(() => resolver(port));
    });
  });
}

const frontend = fileURLToPath(new URL("../frontend/", import.meta.url));
let servidor;
let navegador;
let base;

before(async () => {
  const porta = await portaLivre();
  base = "http://127.0.0.1:" + porta;
  servidor = spawn(process.execPath, ["mostruario.mjs"], {
    cwd: frontend,
    env: { ...process.env, PORTA: String(porta) },
    stdio: ["ignore", "pipe", "pipe"],
  });
  await new Promise((resolver, rejeitar) => {
    let erro = "";
    servidor.stdout.on("data", (texto) => String(texto).includes("Mostruário em") && resolver());
    servidor.stderr.on("data", (texto) => (erro += texto));
    servidor.on("exit", (codigo) => rejeitar(new Error("o mostruário saiu com " + codigo + "\n" + erro)));
  });
  navegador = await carregarPlaywright().chromium.launch({
    executablePath: chrome(),
    headless: true,
    args: ["--disable-gpu"],
  });
});

after(async () => {
  await navegador?.close();
  servidor?.kill();
});


async function abrir(caminho) {
  const contexto = await navegador.newContext({ viewport: { width: 1280, height: 800 } });
  const pagina = await contexto.newPage();
  const erros = [];
  pagina.on("pageerror", (erro) => erros.push(String(erro.message)));
  pagina.on("console", (mensagem) => mensagem.type() === "error" && erros.push(mensagem.text()));
  await pagina.goto(base + caminho, { waitUntil: "load" });
  await pagina.locator("[data-fx-ficha-aberta]").waitFor();
  return { pagina, erros, fechar: () => contexto.close() };
}

test("a ficha do produto tem a barra de comandos, blocos planos e campos com o rótulo ao lado", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=bancada-produto");
  const barra = pagina.getByRole("toolbar", { name: "Ações" });
  assert.deepEqual((await barra.getByRole("button").allInnerTexts()).map((t) => t.replace(/[\u2066-\u2069]/g, "").replace(/\s+/g, " ").trim()), ["Gravar Ctrl+S", "Atualizar", "Fechar"]);
  assert.equal(await pagina.getByRole("heading", { level: 1 }).innerText(), "I90 · CH PB 1/2X4 ZB");
  const blocos = await pagina.locator("[data-fx-bloco]").evaluateAll((nos) => nos.map((no) => no.getAttribute("data-fx-bloco")));
  assert.deepEqual(blocos, ["Identificação", "Classificação e fiscal", "Preço de venda", "Embalagem e medidas", "Compra e controle", "Textos"]);
  // Só o preço 1: os outros saíram da ficha.
  assert.equal(await pagina.locator("[data-fx-campo='D009_Preco_1']").count(), 1);
  assert.equal(await pagina.locator("[data-fx-campo='D009_Preco_2']").count(), 0);
  // O rótulo fica à esquerda do controle, na mesma linha.
  const rotulo = await pagina.locator("[data-fx-campo='D001_Codigo_Produto'] label").first().boundingBox();
  const controle = await pagina.locator("[data-fx-campo='D001_Codigo_Produto'] input").first().boundingBox();
  assert.ok(rotulo && controle && rotulo.x + rotulo.width <= controle.x && Math.abs(rotulo.y + rotulo.height / 2 - (controle.y + controle.height / 2)) < 6, "rótulo ao lado");
  assert.deepEqual(erros, []);
  await fechar();
});

test("a foto e os quadros vão para o inspetor, o histórico para o painel", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=bancada-produto");
  const inspetor = pagina.locator('[data-fx-regiao="inspetor"]');
  await inspetor.locator("[data-fx-fotos] img").waitFor();
  assert.deepEqual(await inspetor.locator("h3").allInnerTexts().then((t) => t.map((x) => x.toUpperCase())), ["ESTOQUE", "CUSTOS", "PREÇO", "PRODUTO"]);
  assert.match(await inspetor.locator("[data-fx-inspetor-secao='Estoque']").innerText(), /Livre\s+11\.750,00/);
  const painel = pagina.locator('[data-fx-regiao="painel"]');
  assert.match((await painel.getByRole("tab").allInnerTexts()).join(" | "), /MOVIMENTAÇÕES \(7\).*PEDIDOS EM ABERTO \(2\).*ORÇAMENTOS \(1\).*OC \(1\)/i);
  const saida = painel.locator("[data-fx-tabela-do-painel='movimentacoes'] tbody tr").first().locator("td").nth(6);
  assert.equal(await saida.innerText(), "-250,00");
  assert.match(await saida.getAttribute("class"), /text-danger/);
  // A foto amplia numa janela por cima.
  await inspetor.locator("[data-fx-fotos] button").first().click();
  const janela = pagina.getByRole("dialog");
  await janela.waitFor();
  assert.equal(await janela.locator("img").count(), 1);
  await pagina.keyboard.press("Escape");
  await janela.waitFor({ state: "detached" });
  assert.deepEqual(erros, []);
  await fechar();
});
