// A tela de lista do desktop novo (frontend/src/desktop) no navegador, com os dados de
// exemplo do mostruário: o percurso inteiro pelo teclado, o foco, os atalhos, a ação
// indisponível, o erro no campo e os três passos de densidade.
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

// O que tem o foco, dito de um jeito que se compara: a parte, o nome e o texto.
function foco(pagina) {
  return pagina.evaluate(() => {
    const el = document.activeElement;
    if (!el || el === document.body) return "nada";
    const campo = el.closest("[data-slot='field']");
    const rotulo = campo?.querySelector("[data-slot='field-label']")?.textContent?.replace("*", "").trim();
    // O texto do atalho vem entre marcas de direção (U+2066 e U+2069), que não se veem.
    const texto = (rotulo || el.textContent?.trim().slice(0, 40) || el.getAttribute("aria-label") || "").replace(/[\u2066-\u2069]/g, "");
    return [el.getAttribute("data-slot") || el.tagName.toLowerCase(), texto].join(": ");
  });
}

const linhas = (pagina) => pagina.locator("[data-fx-tela-de-lista] tbody tr");
const janela = (pagina) => pagina.getByRole("dialog");
const estavel = (pagina) => pagina.locator("[data-fx-tela-de-lista] [aria-busy='true']").waitFor({ state: "detached" });

test("o percurso de editar um registro se faz só pelo teclado", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    assert.equal(await foco(pagina), "input: Busca rápida", "a tela abre com o foco na busca rápida");

    await pagina.keyboard.type("manut");
    await pagina.keyboard.press("Enter");
    await pagina.getByRole("status").filter({ hasText: "3 registros" }).waitFor();
    assert.equal(await linhas(pagina).count(), 3);
    assert.match(await foco(pagina), /^grade-celula: /, "filtrar leva o foco para a grade");

    await pagina.keyboard.press("ArrowDown");
    await pagina.keyboard.press("ArrowRight");
    assert.equal(await foco(pagina), "grade-celula: MANUTENÇÃO MECÂNICA");

    await pagina.keyboard.press("Enter");
    await janela(pagina).getByLabel("Nome").waitFor();
    assert.equal(await foco(pagina), "input: Nome", "a janela abre com o foco no primeiro campo");
    assert.equal(await janela(pagina).getByLabel("Nome").inputValue(), "MANUTENÇÃO MECÂNICA");

    // O Tab não sai da janela.
    for (let vez = 0; vez < 8; vez++) {
      await pagina.keyboard.press("Tab");
      assert.ok(await pagina.evaluate(() => !!document.activeElement?.closest("[role='dialog']")), "o Tab saiu da janela");
    }

    await janela(pagina).getByLabel("Nome").focus();
    await pagina.keyboard.press("End");
    await pagina.keyboard.type(" pesada");

    // Com alteração não gravada, Esc pergunta antes de fechar.
    await pagina.keyboard.press("Escape");
    await janela(pagina).getByText("Há alterações não gravadas.").waitFor();
    assert.equal(await foco(pagina), "button: Continuar editando");
    await pagina.keyboard.press("Enter");
    await janela(pagina).getByRole("button", { name: "Gravar" }).waitFor();
    assert.equal(await janela(pagina).getByLabel("Nome").inputValue(), "MANUTENÇÃO MECÂNICA pesada");
    assert.equal(await foco(pagina), "input: Nome", "continuar devolve o foco para o campo");

    await pagina.keyboard.press("Control+s");
    await janela(pagina).waitFor({ state: "detached" });
    await pagina.getByRole("gridcell", { name: "MANUTENÇÃO MECÂNICA PESADA" }).waitFor();
    await estavel(pagina);
    assert.match(await foco(pagina), /^grade-celula: /, "gravar devolve o foco para a grade");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("os atalhos da tela ficam ao lado do rótulo e fazem o que o botão faz", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    const tela = pagina.locator("[data-fx-tela-de-lista]");
    assert.equal(await tela.getByRole("button", { name: "Incluir" }).getAttribute("aria-keyshortcuts"), "Alt+I");
    assert.match(await tela.getByRole("button", { name: "Incluir" }).innerText(), /Alt\+I/);
    // As ferramentas da lista (Atualizar) levam a tecla na dica, não no rótulo.
    assert.equal(await tela.getByRole("button", { name: "Atualizar" }).getAttribute("aria-keyshortcuts"), "Alt+F5");
    assert.match(await tela.getByRole("button", { name: "Atualizar" }).getAttribute("title"), /Alt\+F5/);

    // F3 leva à busca rápida de qualquer lugar da tela; Ctrl+F3 abre e fecha a linha de filtro.
    await linhas(pagina).first().locator("td").first().focus();
    await pagina.keyboard.press("F3");
    assert.equal(await foco(pagina), "input: Busca rápida");
    const caixas = tela.locator("[data-fx-linha-de-filtro]");
    const antes = await caixas.count();
    await pagina.keyboard.press("Control+F3");
    await pagina.waitForFunction((n) => document.querySelectorAll("[data-fx-linha-de-filtro]").length !== n, antes);
    await pagina.keyboard.press("Control+F3");
    await pagina.waitForFunction((n) => document.querySelectorAll("[data-fx-linha-de-filtro]").length === n, antes);

    // Alt+F5 consulta de novo.
    const ocupada = tela.locator("[aria-busy='true']").waitFor({ state: "attached" });
    await pagina.keyboard.press("Alt+F5");
    await ocupada;
    await estavel(pagina);

    // Alt+I abre a inclusão; com a janela aberta, os atalhos da tela ficam parados.
    await pagina.keyboard.press("Alt+i");
    await janela(pagina).getByLabel("Nome").waitFor();
    assert.equal(await janela(pagina).getByRole("heading").innerText(), "Incluir centro de custo");
    assert.match(await janela(pagina).getByRole("button", { name: "Gravar" }).innerText(), /Ctrl\+S/);
    await pagina.keyboard.press("Alt+i");
    await pagina.keyboard.press("F3");
    assert.equal(await janela(pagina).count(), 1);
    assert.equal(await foco(pagina), "input: Nome");

    // Sem alteração, Esc fecha direto e o foco volta para onde estava.
    await pagina.keyboard.press("Escape");
    await janela(pagina).waitFor({ state: "detached" });
    assert.equal(await foco(pagina), "input: Busca rápida");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("o erro do servidor aparece no campo e sai quando o campo é corrigido", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    await pagina.keyboard.press("Alt+i");
    const nome = janela(pagina).getByLabel("Nome");
    await nome.waitFor();

    // Campo obrigatório vazio: o erro é do campo, e nada vai ao servidor.
    await pagina.keyboard.press("Control+s");
    await janela(pagina).getByText("Preencha este campo.").waitFor();
    assert.equal(await foco(pagina), "input: Nome");

    await pagina.keyboard.type("compras");
    await pagina.keyboard.press("Control+s");
    await janela(pagina).getByText(/Já existe um centro de custo com este nome/).waitFor();
    assert.equal(await nome.getAttribute("aria-invalid"), "true");
    assert.equal(await janela(pagina).count(), 1, "a janela continua aberta");

    await pagina.keyboard.type(" 2");
    assert.equal(await janela(pagina).getByText(/Já existe um centro de custo/).count(), 0);
    await pagina.keyboard.press("Control+s");
    await janela(pagina).waitFor({ state: "detached" });
    await pagina.getByRole("gridcell", { name: "COMPRAS 2", exact: true }).waitFor();
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a lupa aparece em cada estado", async () => {
  const { pagina, erros, fechar } = await abrir("/");
  try {
    const secao = pagina.locator("#lupa");
    await secao.waitFor();
    assert.equal(await secao.locator("[aria-label='Fornecedor escolhido']").inputValue(), "ALFA");
    assert.equal(await secao.locator("[aria-label='Fornecedor leitura']").inputValue(), "BETA");
    assert.equal(await secao.getByRole("button", { name: "Escolher Fornecedor leitura", exact: true }).getAttribute("aria-disabled"), "true");
    assert.equal(await secao.getByRole("button", { name: "Escolher Fornecedor sem lista", exact: true }).getAttribute("aria-disabled"), "true");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a lupa do filtro escolhe o registro pelo teclado", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=faixa");
  try {
    await linhas(pagina).first().waitFor();
    // O filtro sem coluna à vista (a lupa) mora em Mais filtros.
    await pagina.locator("[data-fx-mais-filtros]:visible").click();
    const lupa = pagina.locator("[data-fx-lupa]").filter({ has: pagina.locator("[aria-label='Fornecedor']") });
    await lupa.getByRole("button", { name: "Escolher Fornecedor", exact: true }).click();
    const escolha = pagina.getByRole("dialog", { name: "Fornecedor" });
    await escolha.locator("tbody tr").first().waitFor();
    assert.equal(await escolha.getByRole("tablist", { name: "Listas da tela" }).count(), 0, "a lupa mostrou a faixa do destino");
    await escolha.locator("tbody td").first().focus();
    await pagina.keyboard.press("Enter");
    await escolha.waitFor({ state: "hidden" });
    // Escolher aplica o filtro; o chip mostra o título, não a chave.
    const chip = pagina.locator("[data-fx-filtro-aplicado]");
    await chip.getByText("ALFA").waitFor();
    await pagina.locator("[data-fx-mais-filtros]:visible").click();
    assert.equal(await lupa.locator("[data-fx-busca-titulo]").inputValue(), "ALFA");
    assert.equal(await lupa.locator("[data-fx-busca-chave]").inputValue(), "1");
    await lupa.getByRole("button", { name: "Limpar", exact: true }).click();
    await chip.waitFor({ state: "detached" });
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("o atalho de CSV não trava o resto da lista", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=centros");
  try {
    await linhas(pagina).first().waitFor();
    // CSV e PDF moram no menu Exportar; a tecla roda com o menu fechado.
    const exportar = pagina.getByRole("button", { name: "Exportar", exact: true });
    await linhas(pagina).first().locator("td").first().focus();
    await pagina.keyboard.press("Alt+Shift+C");
    assert.equal(await pagina.getByRole("searchbox", { name: "Busca rápida" }).isEnabled(), true);
    assert.equal(await exportar.isEnabled(), true);
    assert.equal(await pagina.getByRole("alert").count(), 0);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a outra tela na faixa usa a mesma folga da lista da aba", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=faixa");
  try {
    await linhas(pagina).first().waitFor();
    const folga = () =>
      pagina.evaluate(() => {
        const lista = [...document.querySelectorAll("[data-fx-tela-de-lista]")].find((el) => el.getClientRects().length > 0);
        const estilo = getComputedStyle(lista);
        const painel = lista.closest("[role='tabpanel']");
        const barra = lista.querySelector("button");
        return {
          padding: [estilo.paddingTop, estilo.paddingRight, estilo.paddingBottom, estilo.paddingLeft].join(" "),
          topo: Math.round(barra.getBoundingClientRect().top - painel.getBoundingClientRect().top),
          esquerda: Math.round(barra.getBoundingClientRect().left - painel.getBoundingClientRect().left),
        };
      });
    const principal = await folga();
    await pagina.getByRole("tab", { name: "Inativas", exact: true }).click();
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Inativas']:visible").waitFor();
    assert.deepEqual(await folga(), principal, "a outra lista da mesma tela mudou a folga");
    await pagina.getByRole("tab", { name: "Marcas", exact: true }).click();
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Marcas']:visible").waitFor();
    assert.deepEqual(await folga(), principal, "a outra tela na faixa ficou com margem maior");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("o botão da lista traz o item da faixa", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=faixa");
  try {
    await linhas(pagina).first().waitFor();
    await pagina.getByRole("button", { name: "Ver marcas", exact: true }).click();
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Marcas']:visible").waitFor();
    assert.equal(await pagina.getByRole("dialog").count(), 0, "o botão abriu uma janela em vez de trazer o item");
    assert.equal(await pagina.getByRole("tab", { name: "Marcas", exact: true }).getAttribute("aria-selected"), "true");
    assert.equal(await pagina.getByRole("tablist", { name: "Listas da tela" }).count(), 1, "a tela montada ganhou faixa própria");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a ação indisponível continua visível, alcançável e diz o motivo", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta");
  try {
    await linhas(pagina).first().waitFor();
    const incluir = pagina.getByRole("button", { name: "Incluir" });
    assert.equal(await incluir.getAttribute("aria-disabled"), "true");

    // Da busca rápida, Shift+Tab volta ao Incluir.
    await pagina.keyboard.press("Shift+Tab");
    assert.equal(await foco(pagina), "button: IncluirAlt+I", "o Tab para no botão desabilitado");
    await pagina.getByText("Seu perfil só consulta os itens.").waitFor();

    await pagina.keyboard.press("Enter");
    await pagina.keyboard.press("Alt+i");
    await pagina.waitForTimeout(300);
    assert.equal(await janela(pagina).count(), 0, "nem o clique nem o atalho rodam a ação");

    // A consulta abre o registro, e Gravar diz por que não grava.
    await linhas(pagina).first().locator("td").first().focus();
    await pagina.keyboard.press("Enter");
    const gravar = janela(pagina).getByRole("button", { name: "Gravar" });
    await janela(pagina).getByLabel("Descrição").waitFor();
    assert.equal(await gravar.getAttribute("aria-disabled"), "true");
    await pagina.keyboard.press("Control+s");
    await pagina.waitForTimeout(300);
    assert.equal(await janela(pagina).count(), 1);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("número fica à direita e o passo de densidade muda a altura, não o desenho", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=consulta");
  try {
    await linhas(pagina).first().waitFor();
    const medir = () =>
      pagina.evaluate(() => {
        const celulas = [...document.querySelectorAll("[data-fx-tela-de-lista] tbody tr:first-child td")];
        const estilo = (el) => getComputedStyle(el);
        const campo = document.querySelector("[data-fx-tela-de-lista] [data-fx-busca-rapida]");
        const botao = document.querySelector("[data-fx-tela-de-lista] button");
        return {
          alinhamento: celulas.map((celula) => estilo(celula).textAlign),
          fonte: estilo(celulas[1]).fontSize,
          linha: Math.round(celulas[1].closest("tr").getBoundingClientRect().height),
          campo: Math.round(campo.getBoundingClientRect().height),
          botao: Math.round(botao.getBoundingClientRect().height),
          raio: estilo(botao).borderRadius,
          familia: estilo(celulas[1]).fontFamily,
        };
      });

    const medidas = {};
    for (const passo of ["12", "13", "14"]) {
      await pagina.evaluate((valor) => document.body.setAttribute("data-fx-passo", valor), passo);
      medidas[passo] = await medir();
    }
    // Código, Preço e Saldo são número; o resto é texto ou data.
    assert.deepEqual(medidas["12"].alinhamento, ["right", "left", "left", "left", "right", "right", "left", "left"]);
    assert.deepEqual(
      ["12", "13", "14"].map((passo) => [medidas[passo].fonte, medidas[passo].campo, medidas[passo].botao]),
      [
        ["12px", 24, 24],
        ["13px", 26, 26],
        ["14px", 30, 30],
      ],
    );
    assert.ok(medidas["12"].linha < medidas["13"].linha && medidas["13"].linha < medidas["14"].linha);
    assert.equal(medidas["12"].raio, medidas["14"].raio);
    assert.equal(medidas["12"].familia, medidas["14"].familia);
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("com duas telas na página, o atalho roda só na tela em uso", async () => {
  const { pagina, erros, fechar } = await abrir("/");
  try {
    const tela = pagina.getByRole("heading", { name: "Itens: perfil que edita", exact: true }).locator("..").locator("[data-fx-tela-de-lista]");
    await tela.locator("tbody tr").first().waitFor();
    assert.equal(await foco(pagina), "nada", "tela dentro de outra página não toma o foco");

    await pagina.keyboard.press("Alt+i");
    await pagina.waitForTimeout(300);
    assert.equal(await janela(pagina).count(), 0, "sem tela em uso, o atalho não roda");

    await tela.locator("tbody td").first().focus();
    await pagina.keyboard.press("Alt+i");
    await janela(pagina).getByLabel("Descrição").waitFor();
    assert.equal(await janela(pagina).count(), 1);
    assert.equal(await tela.getByRole("dialog").count(), 1, "a janela abre na tela em uso");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a tela diz quando o servidor não responde e deixa tentar de novo", async () => {
  const { pagina, fechar } = await abrir("/?tela=fora");
  try {
    await pagina.getByRole("alert").filter({ hasText: "O servidor não respondeu" }).waitFor();
    await pagina.getByRole("button", { name: "Tentar de novo" }).waitFor();
  } finally {
    await fechar();
  }
});

test("Espaço marca linhas e o comando da seleção leva as marcadas", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=clientes");
  try {
    await linhas(pagina).first().waitFor();
    const inativar = pagina.getByRole("button", { name: /^Inativar/ });
    assert.equal(await inativar.getAttribute("aria-disabled"), "true", "sem linha marcada o comando espera");

    await linhas(pagina).first().locator("td").nth(1).focus();
    await pagina.keyboard.press("Space");
    await pagina.keyboard.press("ArrowDown");
    await pagina.keyboard.press("Space");
    await pagina.keyboard.press("ArrowUp");
    await pagina.keyboard.press("Space");
    assert.equal(await linhas(pagina).first().getAttribute("aria-selected"), "false", "Espaço de novo desmarca");
    assert.equal(await linhas(pagina).nth(1).getAttribute("aria-selected"), "true");
    assert.equal((await inativar.textContent())?.trim(), "Inativar (1)", "o botão conta as marcadas");

    await inativar.click();
    await janela(pagina).getByText("Inativar 1 cliente(s)? Eles saem da lista.").waitFor();
    await janela(pagina).getByRole("button", { name: "Confirmar" }).click();
    await janela(pagina).waitFor({ state: "detached" });
    await pagina.waitForFunction(() => document.querySelectorAll("[data-fx-tela-de-lista] tbody tr").length === 1);
    assert.equal(await inativar.getAttribute("aria-disabled"), "true", "depois de agir nada fica marcado");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("sair da razão social preenche o nome fantasia vazio, sem trocar o que a pessoa digitou", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=clientes");
  try {
    await linhas(pagina).first().waitFor();
    await pagina.getByRole("button", { name: "Incluir" }).click();
    const nome = pagina.getByLabel("Razão social");
    const fantasia = pagina.getByLabel("Nome fantasia");
    await nome.waitFor();

    await nome.fill("delta ltda");
    // O Tab leva ao fantasia: ele recebe o valor, fica com o foco e com o texto selecionado.
    await fantasia.focus();
    await pagina.waitForFunction(() => document.querySelector("[data-fx-campo='fantasia'] input")?.value === "DELTA LTDA");
    assert.equal(
      await pagina.evaluate(() => {
        const ativo = document.activeElement;
        return ativo instanceof HTMLInputElement && ativo.closest("[data-fx-campo='fantasia']") !== null && ativo.selectionEnd - ativo.selectionStart;
      }),
      "DELTA LTDA".length,
      "o foco volta ao fantasia, com o texto selecionado",
    );
    await pagina.keyboard.type("delta");
    assert.equal(await fantasia.inputValue(), "delta", "o que a pessoa digita troca o calculado");

    await fantasia.fill("DELTA");
    await nome.focus();
    await pagina.getByLabel("Telefone").focus();
    await pagina.waitForTimeout(300);
    assert.equal(await fantasia.inputValue(), "DELTA", "o fantasia preenchido fica");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("a ficha desenha as listas filhas: desabilitadas na inclusão, em janela e ao lado, e o pai lê de novo", async () => {
  const { pagina, erros, fechar } = await abrir("/?tela=clientes");
  try {
    const ficha = pagina.locator("[data-fx-ficha-aberta]");
    await linhas(pagina).first().waitFor();
    await pagina.getByRole("button", { name: "Incluir" }).click();
    await ficha.getByRole("tab", { name: "Contatos" }).waitFor();
    assert.equal(await ficha.getByRole("tab", { name: "Contatos" }).isDisabled(), true, "na inclusão a filha espera a gravação");
    await ficha.getByRole("button", { name: "Fechar" }).click();

    await linhas(pagina).first().locator("td").nth(1).click();
    await ficha.getByRole("tab", { name: "Contatos" }).click();
    const contatos = ficha.getByRole("region", { name: "Contatos" });
    await contatos.getByRole("button", { name: /^Incluir/ }).click();
    await janela(pagina).getByLabel("Nome").fill("ana");
    await janela(pagina).getByRole("button", { name: /^Gravar/ }).click();
    await contatos.locator("tbody tr").filter({ hasText: "ANA" }).waitFor();
    // Gravar na filha devolve atualizarPai: o resumo do cliente conta o contato novo.
    await ficha.locator("dl > div").filter({ hasText: "Contatos" }).getByText("1", { exact: true }).waitFor();

    await ficha.getByRole("tab", { name: "E-mails" }).click();
    const aoLado = ficha.getByRole("region", { name: "Incluir registro" });
    await aoLado.getByLabel("Nome").fill("compras@exemplo.com");
    await aoLado.getByRole("button", { name: /^Gravar/ }).click();
    await ficha.getByRole("region", { name: "E-mails" }).locator("tbody tr").filter({ hasText: "COMPRAS@EXEMPLO.COM" }).waitFor();
    await pagina.waitForFunction(() => document.querySelector("[aria-label='Incluir registro'] input[name='nome']")?.value === "");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});
