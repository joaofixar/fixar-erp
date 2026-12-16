// O documento do C.R.M. na bancada (modelo F, ADR 0054), no mostruário com ?tela=bancada-crm: a
// barra de comandos no topo, o cabeçalho em três colunas, TOTAIS/ITEM/ALÇADA/FLUXO no inspetor e
// PARCELAS/FRETE/... no painel. Sobe o mostruário numa porta própria e não grava nada.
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


test("o documento desenha a barra no topo, o cabeçalho com rótulo ao lado e o resto nas regiões", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=bancada-crm");
  const barra = pagina.getByRole("toolbar", { name: /Comandos de Orçamento/ });
  await barra.waitFor();
  for (const nome of [/Gravar/, /Gerar pedido/, /Item/, /Excluir item/, /Fechar/]) assert.equal(await barra.getByRole("button", { name: nome }).count(), 1, String(nome));
  assert.equal(await pagina.locator("[data-fx-modelo='f']").count(), 1);
  assert.equal(await pagina.getByLabel("Condição").count() > 0, true, "a condição sobe ao cabeçalho");
  const inspetor = pagina.locator('[data-fx-regiao="inspetor"]');
  assert.deepEqual(await inspetor.locator("h3").allInnerTexts().then((t) => t.map((x) => x.toUpperCase())), ["TOTAIS", "ITEM", "ALÇADA", "FLUXO"]);
  assert.match(await inspetor.innerText(), /Gerar pedido/);
  const painel = pagina.locator('[data-fx-regiao="painel"]');
  assert.match((await painel.getByRole("tab").allInnerTexts()).join(" | "), /PARCELAS \(3\).*FRETE E VOLUMES.*OBSERVAÇÃO.*HISTÓRICO \(3\).*ANEXOS \(2\)/i);
  assert.deepEqual(erros, []);
  await fechar();
});

test("o item focado na grade aparece no inspetor", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=bancada-crm");
  await pagina.locator("[data-fx-documento] [data-fx-linha]").nth(1).locator("td").nth(3).click();
  const item = pagina.locator("[data-fx-inspetor-secao='Item 2']");
  await item.waitFor();
  assert.match(await item.innerText(), /M10/);
  assert.deepEqual(erros, []);
  await fechar();
});
