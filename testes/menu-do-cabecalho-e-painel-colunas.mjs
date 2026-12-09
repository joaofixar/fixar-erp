// O menu do cabeçalho e o painel Colunas. O mostruário mostra o que a pessoa vê e faz:
// ícones, menu, painel, teclado e ponteiro. Não olha o estado interno da tabela.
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

async function abrirAcoes(pagina, rotulo) {
  await titulo(pagina, rotulo).getByRole("button", { name: "Ações" }).click();
  await pagina.getByRole("menu").waitFor();
}

async function caixa(locator) {
  const medida = await locator.boundingBox();
  assert.ok(medida, "o elemento está na tela");
  return medida;
}

test("o ícone de menu fica na borda direita e o de ordenação só aparece à esquerda dele", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Centro de custo").getByRole("img", { name: /^Ordem / }).count(), 0, "sem ordem, o ícone de ordenação não aparece");

    async function encostado(rotulo) {
      const celula = await caixa(titulo(pagina, rotulo));
      const menu = await caixa(titulo(pagina, rotulo).getByRole("button", { name: "Ações" }));
      const folga = celula.x + celula.width - (menu.x + menu.width);
      assert.ok(folga >= 4 && folga <= 16, rotulo + " — o menu fica na borda direita, folga " + folga);
    }
    await encostado("Centro de custo");
    await encostado("Id");

    const texto = await botaoDoTitulo(pagina, "Id").evaluate((el) => {
      const faixa = document.createRange();
      faixa.selectNodeContents(el);
      const escrito = faixa.getBoundingClientRect();
      const botao = el.getBoundingClientRect();
      return { esquerda: escrito.left - botao.left, direita: botao.right - escrito.right };
    });
    assert.ok(texto.direita < 4, "o número fica à direita, no espaço antes dos ícones");

    await botaoDoTitulo(pagina, "Centro de custo").click();
    await estavel(pagina);
    const ordem = await caixa(titulo(pagina, "Centro de custo").getByRole("img", { name: "Ordem crescente" }));
    const menu = await caixa(titulo(pagina, "Centro de custo").getByRole("button", { name: "Ações" }));
    const intervalo = menu.x - (ordem.x + ordem.width);
    assert.ok(intervalo >= 0 && intervalo <= 8, "o ícone de ordenação fica imediatamente à esquerda do menu, intervalo " + intervalo);

    await botaoDoTitulo(pagina, "Centro de custo").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Centro de custo").getByRole("img", { name: "Ordem decrescente" }).count(), 1);

    await abrirAcoes(pagina, "Centro de custo");
    const campo = pagina.locator("[data-fx-tela-de-lista] input").first();
    for (const passo of ["12", "13", "14"]) {
      await pagina.evaluate((valor) => document.body.setAttribute("data-fx-passo", valor), passo);
      await encostado("Centro de custo");
      await pagina.keyboard.press("End");
      const alturaCampo = (await caixa(campo)).height;
      const item = pagina.getByRole("menuitem", { name: "Restaurar", exact: true });
      const alturaItem = (await caixa(item)).height;
      assert.ok(Math.abs(alturaItem - alturaCampo) <= 1, "no passo " + passo + " o item do menu tem a altura do campo");
      const realce = await item.evaluate((el) => {
        const fundo = getComputedStyle(el).backgroundColor;
        const sonda = document.createElement("div");
        sonda.style.background = "var(--tw-color-accent-soft)";
        document.body.appendChild(sonda);
        const esperado = getComputedStyle(sonda).backgroundColor;
        sonda.remove();
        return { fundo, esperado };
      });
      assert.equal(realce.fundo, realce.esperado, "no passo " + passo + " o realce é o do desktop");
    }
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("o rótulo fica no alinhamento da coluna, no espaço à esquerda dos ícones", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    async function lugarDoTexto(rotulo) {
      return botaoDoTitulo(pagina, rotulo).evaluate((el) => {
        const faixa = document.createRange();
        faixa.selectNodeContents(el);
        const escrito = faixa.getBoundingClientRect();
        const botao = el.getBoundingClientRect();
        return { sobraEsquerda: escrito.left - botao.left, sobraDireita: botao.right - escrito.right, largura: botao.width - escrito.width };
      });
    }
    const descricao = await lugarDoTexto("Descrição");
    assert.ok(descricao.largura > 16, "a coluna de texto é mais larga que o rótulo");
    assert.ok(descricao.sobraEsquerda < 4, "o texto fica à esquerda");
    assert.ok(descricao.sobraDireita > 16, "o espaço que sobra fica à direita, antes dos ícones");
    const preco = await lugarDoTexto("Preço");
    assert.ok(preco.largura > 16, "a coluna de número é mais larga que o rótulo");
    assert.ok(preco.sobraDireita < 4, "o número fica à direita, junto dos ícones");
    assert.ok(preco.sobraEsquerda > 16, "o espaço que sobra fica à esquerda do número");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("o menu traz as ações e o painel lista uma caixa por coluna, a escondida no lugar dela", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await abrirAcoes(pagina, "Grupo");
    const itens = await pagina.getByRole("menu").getByRole("menuitem").allInnerTexts();
    assert.deepEqual(
      itens.map((texto) => texto.split("\n")[0].trim()),
      ["Esconder", "Estreitar", "Alargar", "Congelar", "Mover para a esquerda", "Mover para a direita", "Colunas", "Restaurar"],
    );
    assert.equal(itens.some((texto) => texto.includes("Mostrar")), false, "o menu não lista uma opção de mostrar");

    await pagina.getByRole("menuitem", { name: "Colunas", exact: true }).click();
    const caixas = pagina.getByRole("group", { name: "Colunas" }).getByRole("checkbox");
    const nomes = await caixas.evaluateAll((els) => els.map((el) => el.getAttribute("aria-label")));
    assert.deepEqual(nomes, ["Código", "Descrição", "Un.", "Grupo", "Preço", "Saldo", "Revisão", "Situação"]);
    assert.equal(await pagina.getByRole("checkbox", { name: "Grupo", exact: true }).isChecked(), true);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("esconder tira a coluna na hora e marcar a caixa a devolve ao lugar", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    const antes = await rotulos(pagina);
    await abrirAcoes(pagina, "Grupo");
    await pagina.getByRole("menuitem", { name: "Esconder", exact: true }).click();
    assert.equal(await pagina.locator("[aria-busy='true']").count(), 0, "esconder não pede a lista de novo");
    assert.deepEqual(
      await rotulos(pagina),
      antes.filter((rotulo) => rotulo !== "Grupo"),
    );

    await abrirAcoes(pagina, "Descrição");
    await pagina.getByRole("menuitem", { name: "Colunas", exact: true }).click();
    const grupo = pagina.getByRole("checkbox", { name: "Grupo", exact: true });
    assert.equal(await grupo.isChecked(), false, "a escondida fica desmarcada no lugar dela");
    const nomes = await pagina.getByRole("group", { name: "Colunas" }).getByRole("checkbox").evaluateAll((els) =>
      els.map((el) => el.getAttribute("aria-label")),
    );
    assert.deepEqual(nomes, ["Código", "Descrição", "Un.", "Grupo", "Preço", "Saldo", "Revisão", "Situação"]);
    await grupo.check();
    assert.deepEqual(await rotulos(pagina), antes, "marcar devolve a coluna ao lugar dela na ordem");
    assert.equal(await pagina.locator("[aria-busy='true']").count(), 0);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a última coluna visível não se esconde, no menu nem no painel", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await abrirAcoes(pagina, "Id");
    await pagina.getByRole("menuitem", { name: "Esconder", exact: true }).click();
    assert.deepEqual(await rotulos(pagina), ["Centro de custo"]);

    await abrirAcoes(pagina, "Centro de custo");
    const esconder = pagina.getByRole("menuitem", { name: /Esconder/ });
    assert.equal(await esconder.getAttribute("aria-disabled"), "true");
    assert.match(await esconder.innerText(), /ao menos uma coluna visível/);
    await pagina.getByRole("menuitem", { name: "Colunas", exact: true }).click();
    const caixa = pagina.getByRole("checkbox", { name: /Centro de custo/ });
    assert.equal(await caixa.isChecked(), true);
    assert.equal(await caixa.getAttribute("aria-disabled"), "true");
    await caixa.focus();
    await pagina.keyboard.press("Space");
    assert.equal(await caixa.isChecked(), true, "a última caixa não desmarca");
    assert.deepEqual(await rotulos(pagina), ["Centro de custo"]);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("mover troca com a vizinha visível, pula a escondida e na borda diz o motivo", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await abrirAcoes(pagina, "Un.");
    await pagina.getByRole("menuitem", { name: "Esconder", exact: true }).click();

    await abrirAcoes(pagina, "Descrição");
    await pagina.getByRole("menuitem", { name: "Mover para a direita", exact: true }).click();
    assert.deepEqual(await rotulos(pagina), ["Código", "Grupo", "Descrição", "Preço", "Saldo", "Revisão", "Situação"]);

    await abrirAcoes(pagina, "Descrição");
    await pagina.getByRole("menuitem", { name: "Colunas", exact: true }).click();
    const nomes = await pagina.getByRole("group", { name: "Colunas" }).getByRole("checkbox").evaluateAll((els) =>
      els.map((el) => ({ nome: el.getAttribute("aria-label"), marcado: el.checked })),
    );
    assert.deepEqual(nomes, [
      { nome: "Código", marcado: true },
      { nome: "Grupo", marcado: true },
      { nome: "Un.", marcado: false },
      { nome: "Descrição", marcado: true },
      { nome: "Preço", marcado: true },
      { nome: "Saldo", marcado: true },
      { nome: "Revisão", marcado: true },
      { nome: "Situação", marcado: true },
    ]);
    await pagina.keyboard.press("Escape");

    await abrirAcoes(pagina, "Código");
    const esquerda = pagina.getByRole("menuitem", { name: /Mover para a esquerda/ });
    assert.equal(await esquerda.getAttribute("aria-disabled"), "true");
    assert.match(await esquerda.innerText(), /Esta é a primeira coluna/);
    await pagina.keyboard.press("Escape");

    await abrirAcoes(pagina, "Situação");
    const direita = pagina.getByRole("menuitem", { name: /Mover para a direita/ });
    assert.equal(await direita.getAttribute("aria-disabled"), "true");
    assert.match(await direita.innerText(), /Esta é a última coluna/);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a coluna de marcar fica onde está, fora da ordem", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=clientes");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    const cabecalhos = pagina.locator("[data-fx-tela-de-lista] thead th");
    assert.equal(await cabecalhos.first().getByRole("checkbox", { name: "Marcar as linhas da página" }).count(), 1);
    assert.equal(await cabecalhos.first().getByRole("button", { name: "Ações" }).count(), 0);

    await abrirAcoes(pagina, "Razão social");
    await pagina.getByRole("menuitem", { name: "Mover para a esquerda", exact: true }).click();
    assert.equal(await cabecalhos.first().getByRole("checkbox", { name: "Marcar as linhas da página" }).count(), 1);
    assert.equal(await cabecalhos.first().getByRole("button", { name: "Ações" }).count(), 0);
    assert.deepEqual(await rotulos(pagina), ["Razão social", "Código", "CNPJ", "Cidade", "UF"]);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("restaurar devolve a ordem das colunas, as escondidas e a ordem das linhas", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await abrirAcoes(pagina, "Centro de custo");
    await pagina.getByRole("menuitem", { name: "Mover para a esquerda", exact: true }).click();
    await abrirAcoes(pagina, "Id");
    await pagina.getByRole("menuitem", { name: "Esconder", exact: true }).click();
    await botaoDoTitulo(pagina, "Centro de custo").click();
    await estavel(pagina);
    assert.equal(await titulo(pagina, "Centro de custo").getAttribute("aria-sort"), "ascending");

    await abrirAcoes(pagina, "Centro de custo");
    await pagina.getByRole("menuitem", { name: "Restaurar", exact: true }).click();
    await estavel(pagina);
    assert.deepEqual(await rotulos(pagina), ["Id", "Centro de custo"]);
    assert.equal(await titulo(pagina, "Id").getByRole("img", { name: /^Ordem / }).count(), 0);
    assert.equal(await titulo(pagina, "Centro de custo").getByRole("img", { name: /^Ordem / }).count(), 0);
    const nomes = await linhas(pagina).evaluateAll((trs) => trs.map((tr) => tr.cells[1]?.textContent?.trim() ?? ""));
    assert.equal(nomes[0], "ADMINISTRATIVO");
    assert.equal(nomes[3], "COMERCIAL EXTERNO");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("o título, o menu e o painel se alcançam pelo teclado", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await estavel(pagina);
    await botaoDoTitulo(pagina, "Centro de custo").focus();
    await pagina.keyboard.press("ArrowDown");
    await pagina.getByRole("menu").waitFor();
    assert.equal(
      await pagina.getByRole("menuitem", { name: "Esconder", exact: true }).evaluate((el) => el === document.activeElement),
      true,
    );
    await pagina.keyboard.press("ArrowDown");
    await pagina.keyboard.press("ArrowDown");
    await pagina.keyboard.press("ArrowDown");
    await pagina.keyboard.press("ArrowDown");
    await pagina.keyboard.press("ArrowDown");
    await pagina.keyboard.press("ArrowDown");
    assert.equal(
      await pagina.getByRole("menuitem", { name: "Colunas", exact: true }).evaluate((el) => el === document.activeElement),
      true,
    );
    await pagina.keyboard.press("Enter");
    const id = pagina.getByRole("checkbox", { name: "Id", exact: true });
    await id.waitFor();
    assert.equal(await id.evaluate((el) => el === document.activeElement), true, "o painel recebe o foco");
    await pagina.keyboard.press("Space");
    assert.equal(await id.isChecked(), false);
    assert.equal(await titulo(pagina, "Id").count(), 0, "o espaço esconde a coluna");
    await pagina.keyboard.press("ArrowDown");
    const centro = pagina.getByRole("checkbox", { name: /Centro de custo/ });
    assert.equal(await centro.evaluate((el) => el === document.activeElement), true);
    await pagina.keyboard.press("Escape");
    assert.equal(await pagina.getByRole("group", { name: "Colunas" }).count(), 0);
    assert.equal(
      await titulo(pagina, "Centro de custo").getByRole("button", { name: "Ações" }).evaluate((el) => el === document.activeElement),
      true,
      "escapar devolve o foco ao menu",
    );
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("o mostruário mostra o cabeçalho sem ordem, em crescente, em decrescente e com coluna escondida", async () => {
  const { pagina, erros, fechar } = await abrir("/");
  try {
    const sem = pagina.getByRole("group", { name: "Cabeçalho sem ordem" });
    await sem.getByRole("button", { name: "Ações" }).first().waitFor();
    assert.equal(await sem.getByRole("img", { name: /^Ordem / }).count(), 0);

    const crescente = pagina.getByRole("group", { name: "Cabeçalho em crescente" });
    assert.equal(await crescente.getByRole("img", { name: "Ordem crescente" }).count(), 1);
    assert.equal(await crescente.getByRole("img", { name: "Ordem decrescente" }).count(), 0);

    const decrescente = pagina.getByRole("group", { name: "Cabeçalho em decrescente" });
    assert.equal(await decrescente.getByRole("img", { name: "Ordem decrescente" }).count(), 1);

    const escondida = pagina.getByRole("group", { name: "Cabeçalho com coluna escondida" });
    assert.equal(await escondida.getByRole("columnheader", { name: /Situação/ }).count(), 0);
    await escondida.getByRole("button", { name: "Ações" }).first().click();
    await pagina.getByRole("menuitem", { name: "Colunas", exact: true }).click();
    const situacao = pagina.getByRole("checkbox", { name: "Situação", exact: true });
    assert.equal(await situacao.isChecked(), false);
    assert.deepEqual(
      await pagina.getByRole("group", { name: "Colunas" }).getByRole("checkbox").evaluateAll((els) => els.map((el) => el.getAttribute("aria-label"))),
      ["Pedido", "Cliente", "Situação"],
    );
    await pagina.keyboard.press("Escape");

    const ultima = pagina.getByRole("group", { name: "Cabeçalho da última coluna" });
    await ultima.getByRole("button", { name: "Ações" }).click();
    const esconder = pagina.getByRole("menuitem", { name: /Esconder/ });
    assert.equal(await esconder.getAttribute("aria-disabled"), "true");
    assert.match(await esconder.innerText(), /ao menos uma coluna visível/);
    assert.match(await pagina.getByRole("menuitem", { name: /Mover para a esquerda/ }).innerText(), /Esta é a primeira coluna/);
    assert.match(await pagina.getByRole("menuitem", { name: /Mover para a direita/ }).innerText(), /Esta é a última coluna/);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a grade do CRM e a da auditoria não ganham o menu", async () => {
  const crm = await abrir("/?tela=crm");
  try {
    await crm.pagina.getByRole("gridcell", { name: "ACME" }).click();
    const documento = crm.pagina.locator("[data-fx-documento='orcamento-40']");
    await documento.getByText("Parafuso sextavado M8").waitFor();
    const produto = documento.getByRole("columnheader", { name: "Produto", exact: true });
    assert.equal(await produto.getByRole("button", { name: "Ações" }).count(), 0);
    assert.equal(await produto.getByRole("button").count(), 0);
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
    assert.equal(await quem.getByRole("button").count(), 0);
    assert.deepEqual(auditoria.erros, []);
  } finally {
    await auditoria.fechar();
  }
});
