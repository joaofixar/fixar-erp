// A largura da coluna. O mostruário mostra a borda, Estreitar, Alargar e o duplo clique.
// Não olha a linha gravada: isso fica no teste do arranjo no servidor.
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
const PASSO = 16;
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
  pagina.on("console", (mensagem) => {
    if (mensagem.type() === "error") erros.push(mensagem.text());
  });
  await pagina.goto(base + caminho, { waitUntil: "load" });
  return { pagina, erros, fechar: () => contexto.close() };
}

const linhas = (pagina) => pagina.locator("[data-fx-tela-de-lista] tbody tr");
const estavel = (pagina) => pagina.locator("[data-fx-tela-de-lista] [aria-busy='true']").waitFor({ state: "detached" });

function ancora(rotulo) {
  return new RegExp("^" + rotulo.replace(/[.*+?^${}()|[\]\\]/g, "\\$&") + "(?:\\s|$)");
}

function titulo(pagina, rotulo) {
  return pagina.getByRole("columnheader", { name: ancora(rotulo) });
}

function borda(pagina, rotulo) {
  return titulo(pagina, rotulo).getByRole("separator", { name: "Largura", exact: true });
}

async function caixa(locator) {
  const medida = await locator.boundingBox();
  assert.ok(medida, "o elemento está na tela");
  return medida;
}

async function largura(pagina, rotulo) {
  return Math.round((await caixa(titulo(pagina, rotulo))).width);
}

async function abrirAcoes(pagina, rotulo) {
  await titulo(pagina, rotulo).getByRole("button", { name: "Ações" }).click();
  await pagina.getByRole("menu").waitFor();
}

test("o mostruário mostra uma coluna com largura ajustada", async () => {
  const { pagina, erros, fechar } = await abrir("/");
  try {
    const grupo = pagina.getByRole("group", { name: "Cabeçalho com largura ajustada" });
    await grupo.getByRole("columnheader", { name: /Cliente/ }).getByRole("separator", { name: "Largura", exact: true }).waitFor();
    const cliente = await caixa(grupo.getByRole("columnheader", { name: /Cliente/ }));
    const pedido = await caixa(grupo.getByRole("columnheader", { name: /Pedido/ }));
    assert.ok(Math.abs(cliente.width - 240) <= 1, "a coluna ajustada tem a largura pedida, " + cliente.width);
    assert.ok(pedido.width < 160, "a estreita que ninguém ajustou segue o tamanho da tela, " + pedido.width);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("arrastar a borda muda a largura na hora e a estreita que ninguém ajustou fica", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    const antes = await largura(pagina, "Centro de custo");
    const idAntes = await largura(pagina, "Id");
    const origem = await caixa(borda(pagina, "Centro de custo"));
    await pagina.mouse.move(origem.x + origem.width / 2, origem.y + origem.height / 2);
    await pagina.mouse.down();
    await pagina.mouse.move(origem.x + 120, origem.y + origem.height / 2, { steps: 8 });
    await pagina.waitForFunction(
      ({ minimo }) => {
        const th = [...document.querySelectorAll("[data-fx-tela-de-lista] th")].find((el) =>
          (el.innerText ?? "").replace(/\s+/g, " ").trim().startsWith("Centro de custo"),
        );
        return th !== undefined && th.getBoundingClientRect().width >= minimo;
      },
      { minimo: antes + 40 },
    );
    const durante = await largura(pagina, "Centro de custo");
    await pagina.mouse.up();
    const depois = await largura(pagina, "Centro de custo");
    assert.ok(Math.abs(depois - durante) <= 1, "soltar fica na largura arrastada, " + durante + " e " + depois);
    assert.ok(Math.abs((await largura(pagina, "Id")) - idAntes) <= 1, "a estreita segue o tamanho da tela");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("Estreitar e Alargar andam um passo fixo, e no mínimo Estreitar diz o motivo", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);

    await abrirAcoes(pagina, "Id");
    const estreitar = pagina.getByRole("menuitem", { name: /Estreitar/ });
    assert.equal(await estreitar.getAttribute("aria-disabled"), "true");
    assert.match(await estreitar.innerText(), /rótulo e dos ícones/);
    await pagina.keyboard.press("Escape");

    const idAntes = await largura(pagina, "Id");
    await abrirAcoes(pagina, "Id");
    await pagina.getByRole("menuitem", { name: "Alargar", exact: true }).click();
    assert.equal((await largura(pagina, "Id")) - idAntes, PASSO, "Alargar parte da largura desenhada");
    await abrirAcoes(pagina, "Id");
    assert.equal(await pagina.getByRole("menuitem", { name: "Estreitar", exact: true }).getAttribute("aria-disabled"), null);
    await pagina.getByRole("menuitem", { name: "Estreitar", exact: true }).click();
    assert.equal(await largura(pagina, "Id"), idAntes, "Estreitar desfaz o passo");
    await abrirAcoes(pagina, "Id");
    assert.equal(await pagina.getByRole("menuitem", { name: /Estreitar/ }).getAttribute("aria-disabled"), "true");
    await pagina.keyboard.press("Escape");

    const piso = await largura(pagina, "Id");
    const th = await caixa(titulo(pagina, "Id"));
    const bordaId = await caixa(borda(pagina, "Id"));
    await pagina.mouse.move(bordaId.x + bordaId.width / 2, bordaId.y + bordaId.height / 2);
    await pagina.mouse.down();
    await pagina.mouse.move(th.x + piso + 8, bordaId.y + bordaId.height / 2, { steps: 6 });
    await pagina.mouse.up();
    const acima = await largura(pagina, "Id");
    assert.ok(acima > piso && acima < piso + PASSO, "fica entre o mínimo e o passo, " + acima);
    await abrirAcoes(pagina, "Id");
    assert.equal(await pagina.getByRole("menuitem", { name: "Estreitar", exact: true }).getAttribute("aria-disabled"), null);
    await pagina.getByRole("menuitem", { name: "Estreitar", exact: true }).click();
    assert.equal(await largura(pagina, "Id"), piso, "o último passo encosta no mínimo");
    await abrirAcoes(pagina, "Id");
    assert.match(await pagina.getByRole("menuitem", { name: /Estreitar/ }).innerText(), /rótulo e dos ícones/);
    await pagina.keyboard.press("Escape");

    for (const passo of ["12", "13", "14"]) {
      await pagina.evaluate((valor) => document.body.setAttribute("data-fx-passo", valor), passo);
      const antes = await largura(pagina, "Centro de custo");
      await abrirAcoes(pagina, "Centro de custo");
      await pagina.getByRole("menuitem", { name: "Alargar", exact: true }).click();
      const alargada = await largura(pagina, "Centro de custo");
      assert.equal(alargada - antes, PASSO, "no passo " + passo + " Alargar anda " + PASSO);
      const rolagem = await pagina.locator("[data-fx-tela-de-lista] [role='grid']").evaluate((tabela) => {
        const pai = tabela.parentElement;
        return pai !== null && pai.scrollWidth > pai.clientWidth + 1;
      });
      assert.equal(rolagem, true, "no passo " + passo + " Alargar não tem teto e a grade rola");
      await abrirAcoes(pagina, "Centro de custo");
      await pagina.getByRole("menuitem", { name: "Estreitar", exact: true }).click();
      assert.equal(await largura(pagina, "Centro de custo"), antes, "no passo " + passo + " Estreitar volta o passo");
    }
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("o duplo clique na borda devolve a coluna ao tamanho da tela", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    const antes = await largura(pagina, "Centro de custo");
    const idAntes = await largura(pagina, "Id");
    await abrirAcoes(pagina, "Centro de custo");
    await pagina.getByRole("menuitem", { name: "Alargar", exact: true }).click();
    await abrirAcoes(pagina, "Centro de custo");
    await pagina.getByRole("menuitem", { name: "Alargar", exact: true }).click();
    assert.equal((await largura(pagina, "Centro de custo")) - antes, PASSO * 2);
    await borda(pagina, "Centro de custo").dblclick();
    assert.equal(await largura(pagina, "Centro de custo"), antes, "o duplo clique devolve o tamanho da tela");
    assert.equal(await largura(pagina, "Id"), idAntes, "o duplo clique não mexe na outra coluna");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("esconder a coluna guarda a largura e mostrar a devolve", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await abrirAcoes(pagina, "Id");
    await pagina.getByRole("menuitem", { name: "Alargar", exact: true }).click();
    const ajustada = await largura(pagina, "Id");
    await abrirAcoes(pagina, "Id");
    await pagina.getByRole("menuitem", { name: "Esconder", exact: true }).click();
    assert.equal(await titulo(pagina, "Id").count(), 0);
    await abrirAcoes(pagina, "Centro de custo");
    await pagina.getByRole("menuitem", { name: "Colunas", exact: true }).click();
    await pagina.getByRole("checkbox", { name: "Id", exact: true }).check();
    assert.equal(await largura(pagina, "Id"), ajustada, "mostrar devolve a largura");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a grade do CRM e a da auditoria não ganham a borda", async () => {
  const crm = await abrir("/?tela=crm");
  try {
    await crm.pagina.getByRole("gridcell", { name: "ACME" }).click();
    const documento = crm.pagina.locator("[data-fx-documento='orcamento-40']");
    await documento.getByText("Parafuso sextavado M8").waitFor();
    const produto = documento.getByRole("columnheader", { name: "Produto", exact: true });
    assert.equal(await produto.getByRole("separator").count(), 0);
    assert.deepEqual(crm.erros, []);
  } finally {
    await crm.fechar();
  }

  const auditoria = await abrir("/?tela=auditoria");
  try {
    const grade = auditoria.pagina.getByRole("grid", { name: "Registros de auditoria" });
    await grade.getByRole("gridcell", { name: "Alteração" }).waitFor();
    const quem = grade.getByRole("columnheader", { name: "Quem", exact: true });
    assert.equal(await quem.getByRole("separator").count(), 0);
    assert.deepEqual(auditoria.erros, []);
  } finally {
    await auditoria.fechar();
  }
});
