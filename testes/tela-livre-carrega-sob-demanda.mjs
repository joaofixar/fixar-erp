// A tela livre e a janela livre (frontend/src/desktop/livres, docs/adr/0019): o código delas
// sai do telas.js num pedaço próprio. A Auditoria de exemplo do mostruário filtra e mostra o
// detalhe; o C.R.M. abre o documento na janela livre e o vínculo empilha outra janela.
// Sobe o mostruário numa porta própria. Não precisa da Base local e não grava nada.
import assert from "node:assert/strict";
import { spawn } from "node:child_process";
import { existsSync, readdirSync, readFileSync } from "node:fs";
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

// Uma página nova por teste: os dados de exemplo vivem na memória da página.
async function abrir(caminho) {
  const contexto = await navegador.newContext({ viewport: { width: 1280, height: 800 } });
  const pagina = await contexto.newPage();
  const erros = [];
  pagina.on("pageerror", (erro) => erros.push(String(erro.message)));
  pagina.on("console", (mensagem) => {
    if (mensagem.type() === "error") erros.push(mensagem.text());
  });
  await pagina.goto(base + caminho, { waitUntil: "load" });
  return { pagina, erros, fechar: () => contexto.close() };
}


const publico = fileURLToPath(new URL("../backend/publico/", import.meta.url));

test("o código da tela livre fica fora do telas.js e chega num pedaço próprio", () => {
  const principal = readFileSync(join(publico, "telas.js"), "utf8");
  assert.ok(!principal.includes("data-fx-auditoria"), "o telas.js não leva a auditoria");
  const pedacos = readdirSync(publico).filter((nome) => /^telas-auditoria-[A-Z0-9]+\.js$/.test(nome));
  assert.equal(pedacos.length, 1, "a auditoria tem um pedaço só");
  assert.ok(readFileSync(join(publico, pedacos[0]), "utf8").includes("data-fx-auditoria"));
  assert.match(principal, /import\(".\/telas-auditoria-[A-Z0-9]+\.js"\)/, "o telas.js pede o pedaço por import()");
});

test("a auditoria filtra e mostra o que mudou, de e para", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=auditoria");
  try {
    const linhas = pagina.locator("[data-fx-auditoria] tbody tr");
    await pagina.getByRole("status").filter({ hasText: "3 registros" }).waitFor();
    assert.equal(await linhas.count(), 3);

    await pagina.getByLabel("Tabela").fill("d022");
    await pagina.keyboard.press("Enter");
    await pagina.getByRole("status").filter({ hasText: "1 registro" }).waitFor();

    await linhas.first().locator("td").first().click();
    const detalhe = pagina.locator("[data-fx-detalhe='3']");
    await detalhe.waitFor();
    assert.match(await detalhe.getByRole("heading").innerText(), /Alteração em D022 10/);
    const nome = detalhe.getByRole("row", { name: /Nome_Empresa/ });
    assert.deepEqual(await nome.locator("td").allInnerTexts(), ["TRANSPORTES VELHA", "TRANSPORTES NOVA"]);
    assert.ok(await detalhe.getByText("600 caracteres").first().isVisible(), "o valor longo vem fechado");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("o código da janela livre do crm também sai num pedaço próprio", () => {
  const principal = readFileSync(join(publico, "telas.js"), "utf8");
  assert.ok(!principal.includes("data-fx-documento"), "o telas.js não leva o documento do crm");
  const pedacos = readdirSync(publico).filter((nome) => /^telas-crm-[A-Z0-9]+\.js$/.test(nome));
  assert.equal(pedacos.length, 1, "o crm tem um pedaço só");
  assert.ok(readFileSync(join(publico, pedacos[0]), "utf8").includes("data-fx-documento"));
});

test("a lista do crm abre o documento na janela livre, e o vínculo empilha outra", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=crm");
  try {
    await pagina.getByRole("status").filter({ hasText: "2 registros" }).waitFor();
    await pagina.getByRole("gridcell", { name: "ACME" }).click();

    const orcamento = pagina.locator("[data-fx-documento='orcamento-40']");
    await orcamento.waitFor();
    await pagina.getByRole("button", { name: "Pedido Nº 9" }).click();
    const pedido = pagina.locator("[data-fx-documento='pedido-9']");
    await pedido.waitFor();
    // O pedido tem o Liberar para Expedição (docs/adr/0036); o mostruário não libera.
    const liberar = pagina.getByRole("button", { name: "Liberar para Expedição" });
    assert.ok(await liberar.isVisible() && (await liberar.isDisabled()), "o pedido mostra o Liberar para Expedição desabilitado no mostruário");

    // Esc fecha só a janela de cima; a de baixo continua.
    await pagina.keyboard.press("Escape");
    await pedido.waitFor({ state: "detached" });
    assert.ok(await orcamento.isVisible(), "o orçamento segue aberto atrás");
    await pagina.keyboard.press("Escape");
    await orcamento.waitFor({ state: "detached" });
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("tela livre sem desenho diz o que houve, não fica em branco", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=livre-sem-desenho");
  try {
    await pagina.getByText("Esta tela ainda não tem desenho no desktop novo.").waitFor();
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});
