// Uma tela em React (frontend/src/desktop) dentro de uma aba do desktop logado, contra a
// base já no ar: o CSS do Hardness não muda o desenho dela e o teclado dela não aciona o
// Hardness. A tela usa os dados de exemplo do mostruário: nada é gravado na base.
// Não troca o checkout, não sobe a base e não roda o trazer.
import assert from "node:assert/strict";
import { execFileSync } from "node:child_process";
import { existsSync, readFileSync } from "node:fs";
import { createRequire } from "node:module";
import { homedir } from "node:os";
import { join } from "node:path";
import { after, before, test } from "node:test";
import { fileURLToPath } from "node:url";

const base = process.env.BASE_URL || "http://127.0.0.1:8080";
const usuario = process.env.USUARIO_LOCAL || "fixar";
const senha = process.env.SENHA_LOCAL || "fixar-local";

function carregarPlaywright() {
  const prefixos = [
    process.env.PLAYWRIGHT_PREFIX,
    join(homedir(), "AppData", "Local", "Temp", "fx-test-deps"),
    "/tmp/fx-test-deps",
  ].filter(Boolean);
  for (const prefixo of prefixos) {
    const pacote = join(prefixo, "node_modules", "playwright-core", "package.json");
    if (!existsSync(pacote)) continue;
    return createRequire(pacote)("playwright-core");
  }
  throw new Error("playwright-core ausente. Instale com: npm install --prefix /tmp/fx-test-deps playwright-core");
}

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

const frontend = fileURLToPath(new URL("../frontend/", import.meta.url));
const saida = join(frontend, ".mostruario");
let navegador;
let contexto;

before(async () => {
  execFileSync(process.execPath, ["mostruario.mjs", "--construir"], { cwd: frontend, stdio: "ignore" });
  navegador = await carregarPlaywright().chromium.launch({
    executablePath: chrome(),
    headless: true,
    args: ["--disable-gpu"],
  });
  contexto = await navegador.newContext({ viewport: { width: 1440, height: 900 } });
});

after(async () => {
  await navegador?.close();
});

// Entra na base, abre Centro de custos e monta a tela de exemplo por cima do conteúdo da aba.
async function noDesktop(tela) {
  const pagina = await contexto.newPage();
  const erros = [];
  pagina.on("pageerror", (erro) => erros.push(String(erro.message)));
  await pagina.goto(base + "/login", { waitUntil: "domcontentloaded" });
  if (!(await pagina.locator("#fx-shell").count())) {
    await pagina.locator("#login-user").fill(usuario);
    await pagina.locator("#login-password").fill(senha);
    await pagina.locator("#form-login button[type=submit]").click();
  }
  await pagina.locator("#fx-shell").waitFor({ timeout: 45000 });
  await pagina.locator("#fx-menu [data-fx-item]").first().waitFor({ state: "attached", timeout: 20000 });
  await pagina.evaluate(() =>
    [...document.querySelectorAll("#fx-menu [data-fx-item]")]
      .find((item) => /^\s*Centro de custos\s*$/i.test(item.textContent))
      .click(),
  );
  await pagina.locator(".ui-dialog:visible .grid").first().waitFor({ timeout: 30000 });
  await pagina.addStyleTag({ content: readFileSync(join(saida, "mostruario.css"), "utf8") });
  await pagina.evaluate((qual) => {
    const conteudo = [...document.querySelectorAll(".ui-dialog .ui-dialog-content")].find((el) => el.getClientRects().length);
    const no = document.createElement("div");
    no.id = "mostruario";
    no.setAttribute("data-tela", qual);
    no.style.cssText = "position:absolute;inset:0;z-index:5;";
    conteudo.style.position = "relative";
    conteudo.appendChild(no);
  }, tela);
  await pagina.addScriptTag({ content: readFileSync(join(saida, "mostruario.js"), "utf8") });
  await pagina.locator("[data-fx-tela-de-lista] tbody tr").first().waitFor({ timeout: 20000 });
  return { pagina, erros };
}

// Só o desenho: altura, largura e margem automática dependem do tamanho de onde a tela está.
const PROPRIEDADES = [
  "font-family", "font-size", "font-weight", "font-style", "line-height", "letter-spacing", "text-transform",
  "text-align", "text-decoration-line", "text-shadow", "white-space", "vertical-align", "color", "background-color",
  "background-image", "padding-top", "padding-right", "padding-bottom", "padding-left", "border-top-width",
  "border-right-width", "border-bottom-width", "border-left-width", "border-top-color", "border-top-style",
  "border-bottom-color", "border-bottom-style", "border-top-left-radius", "box-shadow", "box-sizing", "display",
  "outline-style", "cursor", "float", "position", "opacity", "border-collapse", "border-spacing", "list-style-type",
  "text-indent",
];

function medir(propriedades) {
  const raiz = document.querySelector("[data-fx-tela-de-lista]");
  return [raiz, ...raiz.querySelectorAll("*")].map((el) => {
    const estilo = getComputedStyle(el);
    const slot = el.getAttribute("data-slot");
    return {
      nome: el.tagName.toLowerCase() + (slot ? "[" + slot + "]" : ""),
      valores: propriedades.map((propriedade) => estilo.getPropertyValue(propriedade)),
    };
  });
}

async function comJanelaAberta(pagina) {
  await pagina.locator("[data-fx-tela-de-lista] tbody td").first().focus();
  await pagina.keyboard.press("Enter");
  await pagina.locator("[data-fx-tela-de-lista] [role='dialog'] input").first().waitFor();
  await pagina.locator("[data-fx-tela-de-lista] [aria-busy='true']").waitFor({ state: "detached" });
}

test("o CSS do Hardness não muda o desenho da tela em React", async () => {
  const { pagina, erros } = await noDesktop("edicao");
  await comJanelaAberta(pagina);
  const passo = await pagina.evaluate(() => document.body.getAttribute("data-fx-passo"));
  const noHardness = await pagina.evaluate(medir, PROPRIEDADES);

  // A mesma tela, sozinha numa página que só tem a folha dos componentes e o tema.
  const limpa = await contexto.newPage();
  await limpa.route("http://mostruario.local/**", (rota) => {
    const caminho = new URL(rota.request().url()).pathname;
    if (caminho === "/") {
      return rota.fulfill({
        contentType: "text/html",
        body: '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><link rel="stylesheet" href="/tema.css"><link rel="stylesheet" href="/mostruario.css"></head><body data-fx-passo="' + passo + '"><div id="mostruario" data-tela="edicao" style="position:absolute;inset:0"></div><script src="/mostruario.js"></script></body></html>',
      });
    }
    const arquivo = caminho === "/tema.css" ? join(frontend, "..", "backend", "publico", "tema.css") : join(saida, caminho.slice(1));
    return existsSync(arquivo) ? rota.fulfill({ path: arquivo }) : rota.fulfill({ status: 404, body: "" });
  });
  await limpa.goto("http://mostruario.local/");
  await limpa.locator("[data-fx-tela-de-lista] tbody tr").first().waitFor();
  await comJanelaAberta(limpa);
  const sozinha = await limpa.evaluate(medir, PROPRIEDADES);

  assert.equal(noHardness.length, sozinha.length, "as duas telas têm os mesmos elementos");
  assert.ok(noHardness.length > 400, "a medição alcança a grade inteira e a janela");
  const diferencas = new Set();
  for (let indice = 0; indice < sozinha.length; indice++) {
    assert.equal(noHardness[indice].nome, sozinha[indice].nome);
    PROPRIEDADES.forEach((propriedade, posicao) => {
      const esperado = sozinha[indice].valores[posicao];
      const achado = noHardness[indice].valores[posicao];
      if (esperado !== achado) diferencas.add(sozinha[indice].nome + " | " + propriedade + " | " + esperado + " -> " + achado);
    });
  }
  assert.deepEqual([...diferencas].sort(), [], "elemento | propriedade | sozinha -> dentro do Hardness");
  assert.deepEqual(erros, []);
  await limpa.close();
  await pagina.close();
});

test("o teclado da tela em React não aciona o Hardness", async () => {
  const { pagina, erros } = await noDesktop("centros");
  const tela = pagina.locator("[data-fx-tela-de-lista]");
  // Pedido à base que não é a verificação de empresa que o Hardness faz sozinho.
  const pedidos = [];
  pagina.on("request", (pedido) => {
    const url = pedido.url();
    if (url.startsWith(base) && !url.includes("verificaEmpresaAtual")) pedidos.push(pedido.method() + " " + url.slice(base.length));
  });
  const naTela = () => pagina.evaluate(() => !!document.activeElement?.closest("[data-fx-tela-de-lista]"));
  const janela = tela.getByRole("dialog");

  await tela.locator("form input").first().focus();
  await pagina.keyboard.type("manut");
  await pagina.keyboard.press("Enter");
  await tela.getByRole("status").filter({ hasText: "3 registros" }).waitFor();
  for (const tecla of ["ArrowDown", "ArrowRight", "End", "Home", "PageDown", "Shift+Tab", "Tab"]) {
    await pagina.keyboard.press(tecla);
    assert.ok(await naTela(), tecla + " tirou o foco da tela");
  }

  await pagina.keyboard.press("Enter");
  await janela.getByLabel("Nome").waitFor();
  await pagina.keyboard.type(" x");
  await pagina.keyboard.press("Escape");
  await janela.getByText("Há alterações não gravadas.").waitFor();
  await pagina.keyboard.press("Enter");
  await janela.getByRole("button", { name: "Gravar" }).waitFor();
  assert.ok(await naTela(), "continuar editando tirou o foco da tela");

  await pagina.keyboard.press("Control+s");
  await janela.waitFor({ state: "detached" });
  await pagina.keyboard.press("Alt+F5");
  await pagina.keyboard.press("F3");
  await pagina.keyboard.press("Alt+i");
  await janela.getByLabel("Nome").waitFor();
  await pagina.keyboard.press("Escape");
  await janela.waitFor({ state: "detached" });
  await pagina.keyboard.press("Escape");
  await pagina.waitForTimeout(500);

  assert.ok(await naTela(), "o foco terminou fora da tela");
  assert.equal(await tela.locator("tbody tr").count(), 3, "a tela continua montada, com o filtro aplicado");
  assert.deepEqual(await pagina.evaluate(() => [...document.querySelectorAll("#fx-faixa [data-fx-aba]")].map((aba) => aba.textContent.trim())), ["Centro de custos"], "a aba do Hardness continua aberta");
  assert.deepEqual(pedidos, [], "o Hardness consultou ou gravou por causa de uma tecla da tela em React");
  assert.deepEqual(erros, []);
  await pagina.close();
});
