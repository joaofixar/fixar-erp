// A lista na bancada (ADR 0049), no mostruário com ?tela=bancada: a linha focada alimenta o
// inspetor e o painel inferior; o clique só foca, e o duplo clique ou o Enter abrem a ficha.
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
  await pagina.locator("[data-fx-linha]").first().waitFor();
  return { pagina, erros, fechar: () => contexto.close() };
}

test("a primeira linha já aparece no inspetor, com o cabeçalho e as listas ligadas", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=bancada");
  const inspetor = pagina.locator('[data-fx-regiao="inspetor"]');
  await inspetor.locator("[data-fx-inspetor-total]").first().waitFor();
  assert.equal(await inspetor.locator("[data-fx-inspetor-titulo]").innerText(), "METALÚRGICA ALVORADA LTDA");
  const campos = await inspetor.locator("[data-fx-inspetor-campos] dt").allInnerTexts();
  assert.equal(new Set(campos).size, campos.length, "rótulo repetido: " + campos.join(", "));
  assert.ok(campos.includes("Contatos"), campos.join(", "));
  const painel = pagina.locator('[data-fx-regiao="painel"] [data-fx-painel-de="101"]');
  await painel.waitFor();
  assert.match(await painel.innerText(), /Contatos \(0\)/i, "a aba vem em maiúsculas (ADR 0052)");
  assert.deepEqual(erros, []);
  await fechar();
});

test("andar na grade troca o registro do inspetor; o clique só foca, a marcação vai para o status e o duplo clique abre", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=bancada");
  const titulo = pagina.locator("[data-fx-inspetor-titulo]");
  await pagina.locator('[data-fx-linha="0"] td').nth(1).click();
  assert.equal(await pagina.getByRole("button", { name: /Gravar/ }).count(), 0, "o clique abriu a ficha");
  await pagina.keyboard.press("ArrowDown");
  await pagina.waitForFunction(() => document.querySelector("[data-fx-inspetor-titulo]")?.textContent === "CONSTRUTORA HORIZONTE S.A.");
  assert.equal(await pagina.locator("[data-fx-focada]").getAttribute("data-fx-linha"), "1");
  await pagina.locator('[data-fx-linha="0"] td').nth(1).click();
  await pagina.waitForFunction(() => document.querySelector("[data-fx-inspetor-titulo]")?.textContent === "METALÚRGICA ALVORADA LTDA");
  assert.equal(await titulo.innerText(), "METALÚRGICA ALVORADA LTDA");
  await pagina.keyboard.press("Space");
  await pagina.waitForFunction(() => document.querySelector("[data-fx-status-da-tela]")?.textContent === "1 marcada");
  await pagina.locator('[data-fx-linha="0"] td').nth(1).dblclick();
  await pagina.getByRole("button", { name: /Gravar/ }).first().waitFor();
  assert.deepEqual(erros, []);
  await fechar();
});

test("o registro da janela padrão abre para edição no inspetor, e não numa janela por cima", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=bancada-centros");
  await pagina.locator('[data-fx-linha="0"] td').nth(2).dblclick();
  const edicao = pagina.locator('[data-fx-regiao="inspetor"] [data-fx-edicao-no-inspetor="1"]');
  await edicao.waitFor();
  assert.equal(await pagina.locator("[role=dialog]").count(), 0, "abriu janela por cima");
  const nome = edicao.getByRole("textbox", { name: /Nome/ });
  await nome.fill("ADMINISTRATIVO GERAL");
  await pagina.keyboard.press("Escape");
  await edicao.getByText("Descartar as alterações?").waitFor();
  await edicao.getByRole("button", { name: "Continuar editando" }).click();
  await edicao.getByRole("button", { name: /Gravar/ }).click();
  await edicao.waitFor({ state: "detached" });
  await pagina.locator('[data-fx-linha="0"]', { hasText: "ADMINISTRATIVO GERAL" }).waitFor();
  await pagina.locator("[data-fx-inspetor-campos]").waitFor();
  assert.deepEqual(erros, []);
  await fechar();
});

test("na bancada o filtro fica recolhido no comando Filtro, e o F3 o abre com o foco no primeiro campo", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=bancada");
  assert.equal(await pagina.locator("form[aria-label='Filtro']").count(), 0, "o filtro começa recolhido");
  await pagina.locator('[data-fx-linha="0"] td').nth(1).click();
  await pagina.keyboard.press("F3");
  const nome = pagina.locator("form[aria-label='Filtro']").getByRole("textbox", { name: "Nome" });
  await nome.waitFor();
  await pagina.waitForFunction(() => document.activeElement?.closest("form[aria-label='Filtro']") !== null);
  assert.equal(await pagina.locator("[data-fx-comando-filtro]").getAttribute("aria-expanded"), "true");
  assert.deepEqual(erros, []);
  await fechar();
});
