// A lista enche a altura: a fonte que atende o tamanho recebe as linhas que cabem na grade, e
// redimensionar pede de novo. A fonte que não atende (as outras do mostruário) fica com 20.
import assert from "node:assert/strict";
import { spawn } from "node:child_process";
import { existsSync } from "node:fs";
import { createServer } from "node:net";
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


async function abrir(caminho, altura) {
  const contexto = await navegador.newContext({ viewport: { width: 1100, height: altura } });
  const pagina = await contexto.newPage();
  const erros = [];
  pagina.on("pageerror", (erro) => erros.push(String(erro.message)));
  await pagina.goto(base + caminho, { waitUntil: "load" });
  return { pagina, erros, fechar: () => contexto.close() };
}

const linhas = (pagina) => pagina.locator("[data-fx-tela-de-lista] tbody tr");

async function cabeSemRolar(pagina) {
  return pagina.evaluate(() => {
    const rolagem = document.querySelector("[data-fx-tela-de-lista] table")?.parentElement;
    return rolagem ? rolagem.scrollHeight <= rolagem.clientHeight + 1 : false;
  });
}

test("a lista pede as linhas que cabem na altura e pede de novo ao redimensionar", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros-ajusta", 1000);
  try {
    await pagina.waitForFunction(() => document.querySelectorAll("[data-fx-tela-de-lista] tbody tr").length > 20);
    const altas = await linhas(pagina).count();
    assert.ok(altas > 20 && altas <= 51, "na tela alta cabem mais de 20: " + altas);
    assert.ok(await cabeSemRolar(pagina), "as linhas cabem sem rolar");
    await pagina.setViewportSize({ width: 1100, height: 600 });
    await pagina.waitForFunction((antes) => document.querySelectorAll("[data-fx-tela-de-lista] tbody tr").length < antes, altas);
    const baixas = await linhas(pagina).count();
    assert.ok(baixas >= 5 && baixas < altas, "na tela baixa cabem menos: " + baixas);
    assert.ok(await cabeSemRolar(pagina), "depois de redimensionar, ainda sem rolar");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a fonte que não atende o tamanho fica com a página dela", async () => {
  const { pagina, fechar } = await abrir("/?tela=centros", 1000);
  try {
    await pagina.waitForFunction(() => document.querySelectorAll("[data-fx-tela-de-lista] tbody tr").length > 0);
    await pagina.waitForTimeout(600);
    assert.equal(await linhas(pagina).count(), 20);
  } finally {
    await fechar();
  }
});
