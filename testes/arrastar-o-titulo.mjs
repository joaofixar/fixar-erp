// Arrastar o título da coluna. O mostruário mostra o que a pessoa vê e faz: a marca no
// intervalo, a ordem que muda ao soltar e o clique parado que continua ordenando.
// Não olha o estado interno da tabela.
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

async function rotulos(pagina) {
  return pagina.locator("[data-fx-tela-de-lista] thead th").evaluateAll((ths) =>
    ths.map((th) => (th.innerText ?? "").replace(/\s+/g, " ").trim()).filter((texto) => texto !== ""),
  );
}

async function caixa(locator) {
  const medida = await locator.boundingBox();
  assert.ok(medida, "o elemento está na tela");
  return medida;
}

const marca = (pagina) => pagina.getByRole("separator", { name: "A coluna cai aqui" });

// O ponteiro parte do meio do rótulo e vai até o x. steps faz o arraste, não um clique.
async function puxar(pagina, rotulo, x) {
  const origem = await caixa(botaoDoTitulo(pagina, rotulo));
  const y = origem.y + origem.height / 2;
  await pagina.mouse.move(origem.x + origem.width / 2, y);
  await pagina.mouse.down();
  await pagina.mouse.move(x, y, { steps: 12 });
}

test("arrastar o título e soltar entre duas colunas muda a ordem, com a marca no intervalo", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    const antes = ["Código", "Descrição", "Un.", "Grupo", "Preço", "Saldo", "Revisão", "Situação"];
    assert.deepEqual(await rotulos(pagina), antes);

    const grupo = await caixa(titulo(pagina, "Grupo"));
    const preco = await caixa(titulo(pagina, "Preço"));
    const intervalo = (grupo.x + grupo.width + preco.x) / 2;
    await puxar(pagina, "Código", intervalo);

    const risca = await caixa(marca(pagina));
    assert.ok(risca.x + risca.width / 2 >= grupo.x + grupo.width - 6, "a marca fica depois de Grupo");
    assert.ok(risca.x + risca.width / 2 <= preco.x + 6, "a marca fica antes de Preço");

    await pagina.mouse.up();
    assert.equal(await marca(pagina).count(), 0, "soltar tira a marca");
    assert.deepEqual(await rotulos(pagina), ["Descrição", "Un.", "Grupo", "Código", "Preço", "Saldo", "Revisão", "Situação"]);
    assert.equal(await pagina.locator("[aria-busy='true']").count(), 0, "soltar não pede a lista de novo");
    assert.equal(await titulo(pagina, "Código").getAttribute("aria-sort"), "none", "arrastar não ordena");
    await botaoDoTitulo(pagina, "Código").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Código").getAttribute("aria-sort"), "ascending", "o clique seguinte ordena");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("o clique parado no rótulo ordena e o botão do menu não arrasta", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await botaoDoTitulo(pagina, "Centro de custo").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Centro de custo").getAttribute("aria-sort"), "ascending");
    assert.deepEqual(await rotulos(pagina), ["Id", "Centro de custo"]);

    const acoes = await caixa(titulo(pagina, "Id").getByRole("button", { name: "Ações" }));
    const centro = await caixa(titulo(pagina, "Centro de custo"));
    const y = acoes.y + acoes.height / 2;
    await pagina.mouse.move(acoes.x + acoes.width / 2, y);
    await pagina.mouse.down();
    await pagina.mouse.move(centro.x + centro.width / 2, y, { steps: 12 });
    assert.equal(await marca(pagina).count(), 0, "o botão do menu não mostra a marca");
    await pagina.mouse.up();
    assert.deepEqual(await rotulos(pagina), ["Id", "Centro de custo"]);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a escondida é pulada e a coluna de marcar não entra no arraste", async () => {
  const consulta = await abrir("/?tela=consulta");
  try {
    await linhas(consulta.pagina).first().waitFor();
    await estavel(consulta.pagina);
    await titulo(consulta.pagina, "Un.").getByRole("button", { name: "Ações" }).click();
    await consulta.pagina.getByRole("menuitem", { name: "Esconder", exact: true }).click();

    const grupo = await caixa(titulo(consulta.pagina, "Grupo"));
    const preco = await caixa(titulo(consulta.pagina, "Preço"));
    await puxar(consulta.pagina, "Descrição", (grupo.x + grupo.width + preco.x) / 2);
    await consulta.pagina.mouse.up();
    assert.deepEqual(await rotulos(consulta.pagina), ["Código", "Grupo", "Descrição", "Preço", "Saldo", "Revisão", "Situação"]);

    await titulo(consulta.pagina, "Código").getByRole("button", { name: "Ações" }).click();
    await consulta.pagina.getByRole("menuitem", { name: "Colunas", exact: true }).click();
    const nomes = await consulta.pagina.getByRole("group", { name: "Colunas" }).getByRole("checkbox").evaluateAll((els) =>
      els.map((el) => ({ nome: el.getAttribute("aria-label"), marcado: el.checked })),
    );
    assert.deepEqual(nomes[0], { nome: "Código", marcado: true });
    assert.deepEqual(nomes[1], { nome: "Grupo", marcado: true });
    assert.deepEqual(nomes[2], { nome: "Un.", marcado: false });
    assert.deepEqual(nomes[3], { nome: "Descrição", marcado: true });
    assert.deepEqual(consulta.erros, []);
  } finally {
    await consulta.fechar();
  }

  const clientes = await abrir("/?tela=clientes");
  try {
    await linhas(clientes.pagina).first().waitFor();
    await estavel(clientes.pagina);
    const cabecalhos = clientes.pagina.locator("[data-fx-tela-de-lista] thead th");
    const caixaDeMarcar = await caixa(cabecalhos.first().getByRole("checkbox", { name: "Marcar as linhas da página" }));
    const razao = await caixa(titulo(clientes.pagina, "Razão social"));
    await clientes.pagina.mouse.move(caixaDeMarcar.x + caixaDeMarcar.width / 2, caixaDeMarcar.y + caixaDeMarcar.height / 2);
    await clientes.pagina.mouse.down();
    await clientes.pagina.mouse.move(razao.x + razao.width / 2, razao.y + razao.height / 2, { steps: 12 });
    assert.equal(await marca(clientes.pagina).count(), 0, "a coluna de marcar não arrasta");
    await clientes.pagina.mouse.up();

    const codigo = await caixa(titulo(clientes.pagina, "Código"));
    await puxar(clientes.pagina, "Razão social", codigo.x + 4);
    await clientes.pagina.mouse.up();
    assert.equal(await cabecalhos.first().getByRole("checkbox", { name: "Marcar as linhas da página" }).count(), 1);
    assert.equal(await cabecalhos.first().getByRole("button", { name: "Ações" }).count(), 0);
    assert.deepEqual(await rotulos(clientes.pagina), ["Razão social", "Código", "CNPJ", "Cidade", "UF"]);
    assert.deepEqual(clientes.erros, []);
  } finally {
    await clientes.fechar();
  }
});

test("a primeira visível não anda para a esquerda e a última não anda para a direita", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    const id = await caixa(titulo(pagina, "Id"));
    await puxar(pagina, "Id", Math.max(2, id.x - 40));
    assert.equal(await marca(pagina).count(), 0, "à esquerda da primeira não há intervalo");
    await pagina.mouse.up();
    assert.deepEqual(await rotulos(pagina), ["Id", "Centro de custo"]);

    const centro = await caixa(titulo(pagina, "Centro de custo"));
    await puxar(pagina, "Centro de custo", centro.x + centro.width + 30);
    assert.equal(await marca(pagina).count(), 0, "à direita da última não há intervalo");
    await pagina.mouse.up();
    assert.deepEqual(await rotulos(pagina), ["Id", "Centro de custo"]);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("mover pelo menu continua um passo e pula a escondida", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await titulo(pagina, "Un.").getByRole("button", { name: "Ações" }).click();
    await pagina.getByRole("menuitem", { name: "Esconder", exact: true }).click();
    await titulo(pagina, "Descrição").getByRole("button", { name: "Ações" }).click();
    await pagina.getByRole("menuitem", { name: "Mover para a direita", exact: true }).click();
    assert.deepEqual(await rotulos(pagina), ["Código", "Grupo", "Descrição", "Preço", "Saldo", "Revisão", "Situação"]);

    await titulo(pagina, "Código").getByRole("button", { name: "Ações" }).click();
    assert.equal(await pagina.getByRole("menuitem", { name: /Mover para a esquerda/ }).getAttribute("aria-disabled"), "true");
    await pagina.keyboard.press("Escape");
    await titulo(pagina, "Situação").getByRole("button", { name: "Ações" }).click();
    assert.equal(await pagina.getByRole("menuitem", { name: /Mover para a direita/ }).getAttribute("aria-disabled"), "true");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a grade do CRM e a da auditoria não arrastam o título", async () => {
  const crm = await abrir("/?tela=crm");
  try {
    await crm.pagina.getByRole("gridcell", { name: "ACME" }).click();
    const documento = crm.pagina.locator("[data-fx-documento='orcamento-40']");
    await documento.getByText("Parafuso sextavado M8").waitFor();
    const produto = documento.getByRole("columnheader", { name: "Produto", exact: true });
    const origem = await caixa(produto);
    const antes = await documento.locator("thead th").evaluateAll((ths) =>
      ths.map((th) => (th.innerText ?? "").replace(/\s+/g, " ").trim()).filter((texto) => texto !== ""),
    );
    await crm.pagina.mouse.move(origem.x + origem.width / 2, origem.y + origem.height / 2);
    await crm.pagina.mouse.down();
    await crm.pagina.mouse.move(origem.x + origem.width + 80, origem.y + origem.height / 2, { steps: 12 });
    assert.equal(await marca(crm.pagina).count(), 0);
    await crm.pagina.mouse.up();
    const titulos = await documento.locator("thead th").evaluateAll((ths) =>
      ths.map((th) => (th.innerText ?? "").replace(/\s+/g, " ").trim()).filter((texto) => texto !== ""),
    );
    assert.deepEqual(titulos, antes);
    assert.deepEqual(crm.erros, []);
  } finally {
    await crm.fechar();
  }

  const auditoria = await abrir("/?tela=auditoria");
  try {
    const grade = auditoria.pagina.getByRole("grid", { name: "Registros de auditoria" });
    await grade.getByRole("gridcell", { name: "Alteração" }).waitFor();
    const quem = grade.getByRole("columnheader", { name: "Quem", exact: true });
    const origem = await caixa(quem);
    const tabela = await caixa(grade.getByRole("columnheader", { name: "Tabela", exact: true }));
    await auditoria.pagina.mouse.move(origem.x + origem.width / 2, origem.y + origem.height / 2);
    await auditoria.pagina.mouse.down();
    await auditoria.pagina.mouse.move(tabela.x + tabela.width / 2, origem.y + origem.height / 2, { steps: 12 });
    assert.equal(await marca(auditoria.pagina).count(), 0);
    await auditoria.pagina.mouse.up();
    const titulos = await grade.locator("thead th").evaluateAll((ths) =>
      ths.map((th) => (th.innerText ?? "").replace(/\s+/g, " ").trim()).filter((texto) => texto !== ""),
    );
    assert.deepEqual(titulos, ["Data/hora", "Ação", "Quem", "Tabela", "Registro", "IP"]);
    assert.deepEqual(auditoria.erros, []);
  } finally {
    await auditoria.fechar();
  }
});
