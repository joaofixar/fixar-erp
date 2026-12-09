// A coluna congelada. O mostruário mostra o que a pessoa vê e faz: congelar, o desenho
// na esquerda e a recusa do arraste. Não olha a linha gravada: isso fica no teste do
// arranjo no servidor.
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

async function abrir(caminho, largura = 1100) {
  const contexto = await navegador.newContext({ viewport: { width: largura, height: 800 } });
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

async function abrirAcoes(pagina, rotulo) {
  await titulo(pagina, rotulo).getByRole("button", { name: "Ações" }).click();
  await pagina.getByRole("menu").waitFor();
}

async function caixa(locator) {
  const medida = await locator.boundingBox();
  assert.ok(medida, "o elemento está na tela");
  return medida;
}

async function borda(locator) {
  return locator.evaluate((el) => {
    const estilo = getComputedStyle(el);
    return { position: estilo.position, left: estilo.left };
  });
}

function presa(estilo) {
  return estilo.position === "sticky" && estilo.left !== "auto";
}

async function rolar(pagina, nome, px) {
  const grade = pagina.getByRole("grid", { name: nome });
  return grade.evaluate((el, distancia) => {
    const caixa = el.parentElement;
    if (!caixa) return { andou: false, antes: 0 };
    const antes = caixa.scrollLeft;
    caixa.scrollLeft = distancia;
    return { andou: caixa.scrollLeft > antes, agora: caixa.scrollLeft };
  }, px);
}

const marca = (pagina) => pagina.getByRole("separator", { name: "A coluna cai aqui" });

async function puxar(pagina, rotulo, x) {
  const origem = await caixa(botaoDoTitulo(pagina, rotulo));
  const y = origem.y + origem.height / 2;
  await pagina.mouse.move(origem.x + origem.width / 2, y);
  await pagina.mouse.down();
  await pagina.mouse.move(x, y, { steps: 12 });
}

const ORDEM = ["Código", "Descrição", "Un.", "Grupo", "Preço", "Saldo", "Revisão", "Situação"];

test("congelar desenha a coluna na esquerda, sem rolar e sem mudar a ordem, e descongelar devolve", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta", 640);
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    assert.deepEqual(await rotulos(pagina), ORDEM);

    await abrirAcoes(pagina, "Grupo");
    await pagina.getByRole("menuitem", { name: "Congelar", exact: true }).click();
    assert.deepEqual(await rotulos(pagina), ["Grupo", "Código", "Descrição", "Un.", "Preço", "Saldo", "Revisão", "Situação"]);
    assert.equal(await pagina.locator("[aria-busy='true']").count(), 0, "congelar não pede a lista de novo");
    assert.ok(presa(await borda(titulo(pagina, "Grupo"))), "Grupo fica preso na esquerda");
    assert.equal(presa(await borda(titulo(pagina, "Código"))), false, "a seguinte continua rolando");

    const grupoAntes = await caixa(titulo(pagina, "Grupo"));
    const situacaoAntes = await caixa(titulo(pagina, "Situação"));
    const rolou = await rolar(pagina, "Itens", 280);
    assert.ok(rolou.andou && rolou.agora >= 8, "a grade rola na horizontal");
    const grupo = await caixa(titulo(pagina, "Grupo"));
    const situacao = await caixa(titulo(pagina, "Situação"));
    assert.ok(Math.abs(grupo.x - grupoAntes.x) <= 1, "a congelada não acompanha a rolagem");
    assert.ok(situacao.x < situacaoAntes.x - rolou.agora + 4, "as outras andam com a rolagem");

    await abrirAcoes(pagina, "Grupo");
    assert.equal(await pagina.getByRole("menuitem", { name: "Congelar", exact: true }).count(), 0);
    await pagina.getByRole("menuitem", { name: "Descongelar", exact: true }).click();
    assert.deepEqual(await rotulos(pagina), ORDEM);
    assert.equal(presa(await borda(titulo(pagina, "Grupo"))), false, "descongelar devolve o desenho ao lugar da ordem");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("congelar outra substitui, e a coluna de marcar fica à esquerda", async () => {
  const consulta = await abrir("/?tela=consulta");
  try {
    await linhas(consulta.pagina).first().waitFor();
    await estavel(consulta.pagina);
    await abrirAcoes(consulta.pagina, "Grupo");
    await consulta.pagina.getByRole("menuitem", { name: "Congelar", exact: true }).click();
    await abrirAcoes(consulta.pagina, "Preço");
    await consulta.pagina.getByRole("menuitem", { name: "Congelar", exact: true }).click();
    assert.deepEqual(await rotulos(consulta.pagina), ["Preço", "Código", "Descrição", "Un.", "Grupo", "Saldo", "Revisão", "Situação"]);
    assert.ok(presa(await borda(titulo(consulta.pagina, "Preço"))));
    assert.equal(presa(await borda(titulo(consulta.pagina, "Grupo"))), false, "a anterior volta ao lugar da ordem");
    await abrirAcoes(consulta.pagina, "Grupo");
    assert.equal(await consulta.pagina.getByRole("menuitem", { name: "Congelar", exact: true }).count(), 1);
    assert.deepEqual(consulta.erros, []);
  } finally {
    await consulta.fechar();
  }

  const { pagina, erros, fechar } = await abrir("/?tela=clientes", 480);
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await abrirAcoes(pagina, "Cidade");
    await pagina.getByRole("menuitem", { name: "Congelar", exact: true }).click();
    assert.deepEqual(await rotulos(pagina), ["Cidade", "Código", "Razão social", "CNPJ", "UF"]);
    const marcar = pagina.getByRole("checkbox", { name: "Marcar as linhas da página" }).locator("xpath=ancestor::th[1]");
    const cidade = titulo(pagina, "Cidade");
    const caixaMarca = await caixa(marcar);
    const caixaCidade = await caixa(cidade);
    assert.ok(caixaMarca.x + caixaMarca.width <= caixaCidade.x + 1, "a coluna de marcar fica à esquerda da congelada");
    const bordaMarca = await borda(marcar);
    const bordaCidade = await borda(cidade);
    assert.ok(presa(bordaMarca) && bordaMarca.left === "0px", "a coluna de marcar também não rola");
    assert.ok(presa(bordaCidade) && bordaCidade.left !== "0px", "a congelada encosta na coluna de marcar");
    const antes = caixaCidade.x;
    const rolou = await rolar(pagina, "Clientes", 200);
    assert.equal(rolou.andou, true, "a lista de clientes rola na horizontal");
    assert.ok(Math.abs((await caixa(cidade)).x - antes) <= 1, "a congelada permanece");
    assert.ok(Math.abs((await caixa(marcar)).x - caixaMarca.x) <= 1, "a coluna de marcar permanece");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("presa, a coluna não entra no arraste nem no mover, e arrastar não congela", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await abrirAcoes(pagina, "Grupo");
    await pagina.getByRole("menuitem", { name: "Congelar", exact: true }).click();
    const presos = await rotulos(pagina);

    const preco = await caixa(titulo(pagina, "Preço"));
    await puxar(pagina, "Grupo", preco.x + preco.width / 2);
    assert.equal(await marca(pagina).count(), 0, "arrastar a congelada não marca intervalo");
    await pagina.mouse.up();
    assert.deepEqual(await rotulos(pagina), presos, "arrastar a congelada não muda a ordem");
    assert.equal(await titulo(pagina, "Grupo").getAttribute("aria-sort"), "none", "o arraste recusado não ordena");

    await abrirAcoes(pagina, "Grupo");
    for (const lado of ["Mover para a esquerda", "Mover para a direita"]) {
      const item = pagina.getByRole("menuitem", { name: new RegExp(lado) });
      assert.equal(await item.getAttribute("aria-disabled"), "true", lado);
      assert.match(await item.innerText(), /A coluna congelada está à esquerda/);
    }
    await pagina.keyboard.press("Escape");

    const unidade = await caixa(titulo(pagina, "Un."));
    await puxar(pagina, "Código", unidade.x + unidade.width / 2);
    assert.equal(await marca(pagina).count(), 1, "a coluna que rola ainda arrasta");
    await pagina.mouse.up();
    assert.deepEqual(await rotulos(pagina), ["Grupo", "Descrição", "Código", "Un.", "Preço", "Saldo", "Revisão", "Situação"]);
    await abrirAcoes(pagina, "Código");
    assert.equal(await pagina.getByRole("menuitem", { name: "Congelar", exact: true }).count(), 1, "arrastar não congela");
    assert.ok(presa(await borda(titulo(pagina, "Grupo"))), "a que já estava presa continua");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("esconder a congelada guarda, mostrar devolve presa, e restaurar solta", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await abrirAcoes(pagina, "Grupo");
    await pagina.getByRole("menuitem", { name: "Congelar", exact: true }).click();
    await abrirAcoes(pagina, "Grupo");
    await pagina.getByRole("menuitem", { name: "Esconder", exact: true }).click();
    assert.equal(await titulo(pagina, "Grupo").count(), 0);
    assert.deepEqual((await rotulos(pagina))[0], "Código", "escondida, o desenho volta às que rolam");

    await abrirAcoes(pagina, "Código");
    await pagina.getByRole("menuitem", { name: "Colunas", exact: true }).click();
    await pagina.getByRole("checkbox", { name: "Grupo", exact: true }).check();
    assert.deepEqual((await rotulos(pagina))[0], "Grupo");
    assert.ok(presa(await borda(titulo(pagina, "Grupo"))), "mostrar devolve a coluna presa");

    await abrirAcoes(pagina, "Grupo");
    await pagina.getByRole("menuitem", { name: "Restaurar", exact: true }).click();
    await estavel(pagina);
    assert.deepEqual(await rotulos(pagina), ORDEM);
    await abrirAcoes(pagina, "Grupo");
    assert.equal(await pagina.getByRole("menuitem", { name: "Congelar", exact: true }).count(), 1, "restaurar solta");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("o mostruário mostra a coluna congelada", async () => {
  const { pagina, erros, fechar } = await abrir("/#grade");
  try {
    const grupo = pagina.getByRole("group", { name: "Cabeçalho com coluna congelada" });
    const cliente = grupo.getByRole("columnheader", { name: ancora("Cliente") });
    await cliente.waitFor();
    const pedido = grupo.getByRole("columnheader", { name: ancora("Pedido") });
    assert.ok((await caixa(cliente)).x < (await caixa(pedido)).x, "a congelada é desenhada antes");
    assert.ok(presa(await borda(cliente)));
    assert.equal(presa(await borda(pedido)), false);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a grade do CRM e a da auditoria não congelam", async () => {
  const crm = await abrir("/?tela=crm");
  try {
    await crm.pagina.getByRole("gridcell", { name: "ACME" }).click();
    const documento = crm.pagina.locator("[data-fx-documento='orcamento-40']");
    await documento.getByText("Parafuso sextavado M8").waitFor();
    const produto = documento.getByRole("columnheader", { name: "Produto", exact: true });
    assert.equal(await produto.getByRole("button", { name: "Ações" }).count(), 0);
    assert.deepEqual(crm.erros, []);
  } finally {
    await crm.fechar();
  }

  const auditoria = await abrir("/?tela=auditoria");
  try {
    const grade = auditoria.pagina.getByRole("grid", { name: "Registros de auditoria" });
    await grade.getByRole("gridcell", { name: "Alteração" }).waitFor();
    const quem = grade.getByRole("columnheader", { name: "Quem", exact: true });
    assert.equal(await quem.getByRole("button", { name: "Ações" }).count(), 0);
    assert.deepEqual(auditoria.erros, []);
  } finally {
    await auditoria.fechar();
  }
});
