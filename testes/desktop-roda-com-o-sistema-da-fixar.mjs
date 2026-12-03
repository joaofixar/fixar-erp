// O desktop roda com o sistema.js da Fixar. A URL que a página pede entrega src/fx/sistema.js,
// as funções globais que as telas chamam existem e um cadastro abre, filtra, inclui e fecha sem
// exceção. É a rede de segurança de quem mexe no desktop: TypeScript, jQuery, jQuery UI.
// Roda contra a base já no ar; não sobe a base e não grava registro.
import assert from "node:assert/strict";
import { existsSync, readFileSync } from "node:fs";
import { createRequire } from "node:module";
import { homedir, tmpdir } from "node:os";
import { join } from "node:path";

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
  throw new Error(
    "playwright-core ausente. Instale com: npm install --prefix /tmp/fx-test-deps playwright-core",
  );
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

function dizer(texto) {
  console.log(texto);
}

const { chromium } = carregarPlaywright();
const nosso = readFileSync(new URL("../src/fx/sistema.js", import.meta.url), "utf8");

// As funções do programa são o que o PHP das telas chama pelo nome. No arquivo formatado,
// declaração do programa é a que começa na coluna zero.
const declaradas = [
  ...new Set(
    [...nosso.matchAll(/^(?:async )?function ([A-Za-z_$][\w$]*)\(/gm)].map((achado) => achado[1]),
  ),
].sort();
assert.ok(declaradas.length > 100, "src/fx/sistema.js não declara as funções do desktop");

dizer("A URL que a página pede entrega o arquivo da Fixar");
let servido;
try {
  servido = await fetch(base + "/hardness3/static/js/sistema.js?load=1");
} catch (erro) {
  throw new Error(
    "a base não está no ar em " + base + "; o percurso não sobe a base (" + erro.message + ")",
  );
}
assert.equal(servido.status, 200);
assert.equal(
  await servido.text(),
  nosso,
  "/hardness3/static/js/sistema.js não entrega src/fx/sistema.js",
);

const browser = await chromium.launch({
  executablePath: chrome(),
  headless: true,
  args: ["--disable-gpu", "--disable-dev-shm-usage"],
});
const contexto = await browser.newContext({ viewport: { width: 1440, height: 900 } });
const pagina = await contexto.newPage();
pagina.setDefaultTimeout(30000);

// Exceção sem tratamento é o sinal de que o desktop quebrou. Erro de console só conta quando
// vem de arquivo da base: o kit de ícones é de fora e responde 403 sem a chave.
const excecoes = [];
const errosDeConsole = [];
pagina.on("pageerror", (erro) => excecoes.push(String(erro.message).slice(0, 200)));
pagina.on("console", (mensagem) => {
  if (mensagem.type() !== "error") return;
  const origem = mensagem.location().url || "";
  if (origem && !origem.startsWith(base)) return;
  // O Chrome avisa do unload que as abas do jQuery UI 1.8.16 registram (_tabify).
  // Sai quando o jQuery UI subir.
  if (/Permissions policy violation: unload/.test(mensagem.text())) return;
  errosDeConsole.push(mensagem.text().slice(0, 200));
});

async function item(nome) {
  const botao = pagina
    .locator("#fx-menu [data-fx-item]")
    .filter({
      hasText: new RegExp("^\\s*" + nome.replace(/[.*+?^${}()|[\]\\]/g, "\\$&") + "\\s*$"),
    })
    .first();
  await botao.waitFor({ state: "attached" });
  if (!(await botao.isVisible())) {
    await botao
      .locator("xpath=ancestor::*[@data-fx-grupo][1]")
      .locator("[data-fx-grupo-titulo]")
      .click();
  }
  await botao.waitFor();
  return botao;
}

// A inclusão monta os campos em pedidos seguidos; o formulário está pronto quando a rede
// sossega e a conta para.
async function camposDepoisDeAssentar(janela) {
  await pagina.waitForLoadState("networkidle").catch(() => {});
  let campos = -1;
  for (let iguais = 0, voltas = 0; iguais < 4 && voltas < 40; voltas++) {
    await pagina.waitForTimeout(700);
    const agora = await janela.locator("input, select, textarea").count();
    iguais = agora === campos ? iguais + 1 : 0;
    campos = agora;
  }
  return campos;
}

try {
  dizer("Entrando com o usuário local");
  await pagina.goto(base + "/login", { waitUntil: "domcontentloaded" });
  await pagina.locator("#login-user").fill(usuario);
  await pagina.locator("#login-password").fill(senha);
  await pagina.locator("#form-login button[type=submit]").click();
  await pagina.locator("#fx-shell").waitFor({ timeout: 45000 });

  dizer("As funções do desktop estão na página");
  const estado = await pagina.evaluate((nomes) => {
    const jq = window.jQuery;
    return {
      ausentes: nomes.filter((nome) => typeof window[nome] !== "function"),
      jquery: jq && jq.fn ? jq.fn.jquery : "",
      ui: jq && jq.ui ? jq.ui.version : "",
    };
  }, declaradas);
  assert.deepEqual(estado.ausentes, [], "funções do sistema.js que a página não tem");
  dizer("  " + declaradas.length + " funções; jQuery " + estado.jquery + ", jQuery UI " + estado.ui);

  dizer("O cadastro do menu vira aba com a grade");
  await (await item("Cliente/Fornecedor")).click();
  await pagina.locator("#fx-faixa [role=tab]", { hasText: "Clientes e Fornecedores" }).waitFor();
  const lista = pagina.locator(".ui-dialog.noBorder:visible").first();
  await lista.locator(".gridFiltro").first().waitFor();
  const filtros = await lista.locator(".gridFiltro .campoFiltro").count();
  assert.ok(filtros > 0, "a grade abriu sem campo de filtro");
  assert.equal(
    /Fatal error|Parse error|Uncaught/.test(await lista.innerText()),
    false,
    "a grade abriu com erro",
  );

  dizer("O filtro vai ao servidor e volta");
  const campoFiltro = lista.locator(".gridFiltro input.formInput[type=text]").first();
  await campoFiltro.fill("zzzz-sem-registro");
  await campoFiltro.press("Enter");
  const semRegistro = lista.locator(".divToScroll > [data-fx-vazio]");
  await semRegistro
    .locator("[data-fx-vazio-titulo]", { hasText: "Nenhum registro encontrado" })
    .waitFor();
  await semRegistro.locator("[data-fx-vazio-limpar]").click();
  await pagina.waitForFunction(
    () => {
      const campo = [
        ...document.querySelectorAll(".ui-dialog.noBorder .gridFiltro input.formInput[type=text]"),
      ].find((el) => el.offsetParent);
      return campo && campo.value === "";
    },
    null,
    { timeout: 30000 },
  );

  dizer("A inclusão abre em janela, com os campos e as abas");
  const incluir = pagina.locator("#cad001Incluir, button[botaoid='cad001Incluir']").first();
  await incluir.waitFor();
  await incluir.click();
  const janela = pagina
    .locator(".ui-dialog:visible")
    .filter({ has: pagina.locator(".ui-dialog-titlebar", { hasText: "Clientes/Fornecedores" }) })
    .last();
  await janela.waitFor();
  await janela.locator("input, select, textarea").first().waitFor({ state: "attached" });
  const campos = await camposDepoisDeAssentar(janela);
  const abas = await janela.locator(".ui-tabs-nav li").count();
  assert.ok(campos > 20, "a inclusão abriu com " + campos + " campos");
  assert.ok(abas > 1, "a inclusão abriu com " + abas + " abas");
  dizer("  " + filtros + " campos de filtro; inclusão com " + campos + " campos e " + abas + " abas");

  dizer("A janela e a aba fecham");
  const fechar = janela.locator("> .ui-dialog-titlebar .ui-dialog-titlebar-close");
  await fechar.click();
  try {
    await janela.waitFor({ state: "hidden", timeout: 8000 });
  } catch {
    await fechar.click();
    await janela.waitFor({ state: "hidden" });
  }
  await pagina.locator("#fx-faixa [aria-label='Fechar Clientes e Fornecedores']").click();
  await pagina.locator("#fx-faixa [role=tab]").first().waitFor({ state: "detached" });
  assert.equal(await pagina.locator(".ui-dialog:visible").count(), 0, "fechar a aba não valeu");

  assert.deepEqual(excecoes, [], "o desktop lançou exceção");
  assert.deepEqual(errosDeConsole, [], "o desktop escreveu erro no console");
  dizer("O desktop roda com o sistema.js da Fixar.");
} catch (erro) {
  const caminho = join(tmpdir(), "desktop-sistema-da-fixar.png");
  await pagina.screenshot({ path: caminho, fullPage: true }).catch(() => {});
  console.error("exceções: " + JSON.stringify(excecoes));
  console.error("erros de console: " + JSON.stringify(errosDeConsole));
  console.error("captura: " + caminho);
  throw erro;
} finally {
  await browser.close();
}
