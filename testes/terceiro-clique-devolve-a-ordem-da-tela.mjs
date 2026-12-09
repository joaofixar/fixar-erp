// O terceiro clique no título da coluna (docs/adr/0029): crescente, decrescente e a ordem
// da tela, sem ícone. O mostruário mostra o ícone e o ciclo no cabeçalho. Não olha o
// estado interno da tabela. Sobe o mostruário numa porta própria.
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

function botaoDoTitulo(pagina, rotulo) {
  return titulo(pagina, rotulo).getByRole("button", { name: ancora(rotulo) });
}

async function nomes(pagina) {
  return linhas(pagina).evaluateAll((trs) => trs.map((tr) => tr.cells[1]?.textContent?.trim() ?? ""));
}

test("o terceiro clique no título devolve a ordem da tela e tira o ícone", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Id").getAttribute("aria-sort"), "none", "sem ordem da pessoa o título não mostra ícone");
    assert.equal(await titulo(pagina, "Centro de custo").getAttribute("aria-sort"), "none");
    assert.equal((await nomes(pagina))[3], "COMERCIAL EXTERNO", "a lista abre na ordem da tela");

    // A ordem da tela já é a do nome. O primeiro clique ainda grava a crescente e mostra o ícone.
    await botaoDoTitulo(pagina, "Centro de custo").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Centro de custo").getAttribute("aria-sort"), "ascending");
    assert.equal(await titulo(pagina, "Centro de custo").getByRole("img", { name: "Ordem crescente" }).count(), 1);
    assert.equal(await titulo(pagina, "Id").getAttribute("aria-sort"), "none", "a ordem é uma coluna só");
    assert.equal((await nomes(pagina))[0], "ADMINISTRATIVO");
    assert.equal((await nomes(pagina))[3], "COMERCIAL EXTERNO");

    await botaoDoTitulo(pagina, "Centro de custo").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Centro de custo").getAttribute("aria-sort"), "descending");
    assert.equal(await titulo(pagina, "Centro de custo").getByRole("img", { name: "Ordem decrescente" }).count(), 1);
    assert.equal((await nomes(pagina))[0], "ZINCAGEM");

    // Outra coluna recomeça em crescente.
    await botaoDoTitulo(pagina, "Id").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Id").getAttribute("aria-sort"), "ascending");
    assert.equal(await titulo(pagina, "Centro de custo").getAttribute("aria-sort"), "none");
    assert.equal((await nomes(pagina))[3], "COMPRAS");

    await botaoDoTitulo(pagina, "Id").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Id").getAttribute("aria-sort"), "descending");
    assert.equal((await nomes(pagina))[0], "ZINCAGEM");

    await botaoDoTitulo(pagina, "Id").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Id").getAttribute("aria-sort"), "none", "a terceira ativação tira o ícone");
    assert.equal(await titulo(pagina, "Centro de custo").getAttribute("aria-sort"), "none");
    assert.equal(await titulo(pagina, "Id").getByRole("img", { name: /^Ordem / }).count(), 0);
    assert.equal((await nomes(pagina))[0], "ADMINISTRATIVO");
    assert.equal((await nomes(pagina))[3], "COMERCIAL EXTERNO", "a lista volta à ordem da tela, não à crescente da coluna");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a terceira ativação volta à primeira página e solta a marcação", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await botaoDoTitulo(pagina, "Id").click();
    await estavel(pagina);
    await botaoDoTitulo(pagina, "Id").click();
    await estavel(pagina);
    await pagina.getByRole("navigation", { name: "Páginas" }).getByRole("button", { name: "2", exact: true }).click();
    await estavel(pagina);
    assert.equal((await nomes(pagina))[0], "PINTURA", "a segunda página da ordem decrescente");

    await botaoDoTitulo(pagina, "Id").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Id").getAttribute("aria-sort"), "none");
    assert.equal((await nomes(pagina))[0], "ADMINISTRATIVO", "a terceira ativação volta à primeira página, na ordem da tela");
    assert.equal(
      await pagina.getByRole("navigation", { name: "Páginas" }).getByRole("button", { name: "1", exact: true }).getAttribute("aria-current"),
      "page",
    );
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a terceira ativação solta as linhas marcadas", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=clientes");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await botaoDoTitulo(pagina, "Código").click();
    await estavel(pagina);
    await botaoDoTitulo(pagina, "Código").click();
    await estavel(pagina);
    assert.match(await linhas(pagina).first().innerText(), /CONSTRUTORA HORIZONTE/);

    await linhas(pagina).first().locator("[data-slot='grade-celula']").first().focus();
    await pagina.keyboard.press("Space");
    assert.equal(await linhas(pagina).first().getAttribute("aria-selected"), "true");

    await botaoDoTitulo(pagina, "Código").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Código").getAttribute("aria-sort"), "none");
    assert.equal(await pagina.locator("[data-fx-tela-de-lista] [aria-selected='true']").count(), 0, "a marcação se solta");
    assert.match(await linhas(pagina).first().innerText(), /METALÚRGICA ALVORADA/, "volta à ordem da tela");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

async function rotulos(pagina) {
  return pagina.locator("[data-fx-tela-de-lista] thead th").evaluateAll((ths) =>
    ths.map((th) => (th.innerText ?? "").replace(/[↑↓]/g, "").replace(/\s+/g, " ").trim()).filter((texto) => texto !== ""),
  );
}

async function abrirAcoes(pagina, rotulo) {
  await titulo(pagina, rotulo).getByRole("button", { name: "Ações" }).click();
  await pagina.getByRole("menu").waitFor();
}

test("a terceira ativação não mexe na ordem das colunas nem nas escondidas", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await abrirAcoes(pagina, "Centro de custo");
    await pagina.getByRole("menuitem", { name: "Mover para a esquerda" }).click();
    assert.deepEqual(await rotulos(pagina), ["Centro de custo", "Id"]);

    await abrirAcoes(pagina, "Id");
    await pagina.getByRole("menuitem", { name: "Esconder" }).click();
    assert.deepEqual(await rotulos(pagina), ["Centro de custo"]);

    await botaoDoTitulo(pagina, "Centro de custo").click();
    await estavel(pagina);
    await botaoDoTitulo(pagina, "Centro de custo").click();
    await estavel(pagina);
    await botaoDoTitulo(pagina, "Centro de custo").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Centro de custo").getAttribute("aria-sort"), "none");
    assert.deepEqual(await rotulos(pagina), ["Centro de custo"], "a terceira ativação não traz a coluna escondida nem desfaz a ordem");
    await abrirAcoes(pagina, "Centro de custo");
    await pagina.getByRole("menuitem", { name: "Colunas", exact: true }).click();
    assert.equal(await pagina.getByRole("checkbox", { name: "Id", exact: true }).isChecked(), false, "a coluna escondida continua desmarcada");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("esconder a coluna que ordena as linhas não tira essa ordem", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await botaoDoTitulo(pagina, "Id").click();
    await estavel(pagina);
    assert.equal((await nomes(pagina))[3], "COMPRAS");

    await abrirAcoes(pagina, "Id");
    await pagina.getByRole("menuitem", { name: "Esconder" }).click();
    const nomesVisiveis = await linhas(pagina).evaluateAll((trs) => trs.map((tr) => tr.cells[0]?.textContent?.trim() ?? ""));
    assert.equal(nomesVisiveis[3], "COMPRAS", "a ordem das linhas continua a do Id, que saiu da grade");
    assert.equal(await titulo(pagina, "Centro de custo").getAttribute("aria-sort"), "none");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("restaurar no meio do ciclo apaga a ordem e o arranjo", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await abrirAcoes(pagina, "Centro de custo");
    await pagina.getByRole("menuitem", { name: "Mover para a esquerda" }).click();
    await botaoDoTitulo(pagina, "Id").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Id").getAttribute("aria-sort"), "ascending");

    await abrirAcoes(pagina, "Id");
    await pagina.getByRole("menuitem", { name: "Restaurar" }).click();
    await estavel(pagina);
    assert.deepEqual(await rotulos(pagina), ["Id", "Centro de custo"]);
    assert.equal(await titulo(pagina, "Id").getAttribute("aria-sort"), "none");
    assert.equal(await titulo(pagina, "Centro de custo").getAttribute("aria-sort"), "none");
    assert.equal((await nomes(pagina))[0], "ADMINISTRATIVO");
    assert.equal((await nomes(pagina))[3], "COMERCIAL EXTERNO");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("um título que a tela não deixa ordenar não muda a ordem e não mostra ícone", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    const un = titulo(pagina, "Un.");
    assert.equal(await un.getAttribute("aria-sort"), null);
    const antes = await linhas(pagina).first().innerText();

    await botaoDoTitulo(pagina, "Un.").click();
    await pagina.waitForTimeout(400);
    assert.equal(await un.getAttribute("aria-sort"), null, "não mostra ícone");
    assert.equal(await linhas(pagina).first().innerText(), antes, "a ordem das linhas não muda");
    assert.equal(await un.getByRole("img", { name: /^Ordem / }).count(), 0);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a grade do CRM e a da auditoria ficam na ordem da tela, sem ciclo", async () => {
  const crm = await abrir("/?tela=crm");
  try {
    await crm.pagina.getByRole("gridcell", { name: "ACME" }).click();
    const documento = crm.pagina.locator("[data-fx-documento='orcamento-40']");
    await documento.getByText("Parafuso sextavado M8").waitFor();
    const produto = documento.getByRole("columnheader", { name: "Produto", exact: true });
    assert.equal(await produto.getAttribute("aria-sort"), null);
    assert.equal(await produto.getByRole("button").count(), 0, "o título da grade do CRM não ordena");
    await produto.click();
    await crm.pagina.waitForTimeout(300);
    assert.equal(await documento.getByRole("gridcell", { name: "Parafuso sextavado M8" }).count(), 1);
    assert.equal(await produto.getAttribute("aria-sort"), null);
    assert.deepEqual(crm.erros, []);
  } finally {
    await crm.fechar();
  }

  const auditoria = await abrir("/?tela=auditoria");
  try {
    const grade = auditoria.pagina.getByRole("grid", { name: "Registros de auditoria" });
    await grade.getByRole("gridcell", { name: "Alteração" }).waitFor();
    const quem = grade.getByRole("columnheader", { name: "Quem", exact: true });
    assert.equal(await quem.getAttribute("aria-sort"), null);
    assert.equal(await quem.getByRole("button").count(), 0);
    await quem.click();
    await auditoria.pagina.waitForTimeout(300);
    assert.equal(await grade.getByRole("row").nth(1).getByRole("gridcell").nth(1).innerText(), "Alteração");
    assert.equal(await quem.getAttribute("aria-sort"), null);
    assert.deepEqual(auditoria.erros, []);
  } finally {
    await auditoria.fechar();
  }
});
