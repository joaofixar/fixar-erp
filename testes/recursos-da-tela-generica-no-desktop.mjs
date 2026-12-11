// Recursos da tela genérica no desktop, no navegador, contra a Base local já no ar.
// O que se olha é o que a pessoa vê e o que o navegador recebe: o nome da aba, qual lista está
// no miolo, o título no campo, o arquivo que chega, e o filtro e a ordem que o CSV e o PDF levam.
// Grava só na Base local, com a marca PROVA FX, e apaga o que criou.
import assert from "node:assert/strict";
import { execFileSync } from "node:child_process";
import { existsSync, mkdirSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { join } from "node:path";
import { after, before, test } from "node:test";
import { fileURLToPath } from "node:url";
import { carregarPlaywright } from "./apoio/dependencias.mjs";

const base = process.env.BASE_URL || "http://127.0.0.1:8080";
const usuario = process.env.USUARIO_LOCAL || "fixar";
const senha = process.env.SENHA_LOCAL || "fixar-local";
const raiz = join(fileURLToPath(new URL(".", import.meta.url)), "..");
const certificados = join(raiz, "src", "hardness3", "dados_usuarios", "fixar", "certificados");

const PDF = Buffer.from("%PDF-1.4\n%prova fx\n");
const PNG = Buffer.from(
  "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==",
  "base64",
);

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

function banco(sql) {
  return execFileSync(
    "docker",
    ["compose", "exec", "-T", "db", "mariadb", "-ufixar", "-pfixar", "fixar", "-N", "-B", "-e", sql],
    { encoding: "utf8", cwd: raiz, env: { ...process.env, MSYS_NO_PATHCONV: "1" } },
  ).trim();
}

const arquivos = [];

function limpar() {
  for (const caminho of arquivos) rmSync(caminho, { force: true });
  arquivos.length = 0;
  banco(
    "DELETE FROM T140 WHERE T140_Certificadora = 'PROVA FX CERT';"
      + "DELETE FROM D087 WHERE D087_Descricao LIKE 'PROVA FX DOC%';"
      + "DELETE FROM T007 WHERE T007_Numero_Protocolo_Nfe = 'FXPROVA9001';"
      + "DELETE FROM D082 WHERE D082_Marca LIKE 'PROVA FX %';"
      + "DELETE FROM D024 WHERE D024_Nome_Empresa LIKE 'PROVA FX LUPA %';"
      + "DELETE FROM C008 WHERE C008_Tipo LIKE 'PROVA FX %';"
      + "DELETE FROM fx_arranjo_grade WHERE lista IN ("
      + "'/fx/cad/produtosconfig/','/fx/cad/transportadoras/','/fx/cad/transportadoras/lista/inativas/',"
      + "'/fx/ven/crm/','/fx/ven/crm/lista/pedidos/'"
      + ") AND usuario_id = (SELECT C007_Id FROM C007 WHERE C007_Login = '" + usuario + "' LIMIT 1)",
  );
}

function preparar() {
  const departamentos = [];
  const nomesExtra = [];
  for (let indice = 1; indice <= 21; indice += 1) {
    departamentos.push("('PROVA FX DEP " + String(indice).padStart(2, "0") + "')");
    nomesExtra.push("PROVA FX LUPA PAG " + String(indice).padStart(2, "0"));
  }
  banco(
    "INSERT INTO C008 (C008_Tipo) VALUES " + departamentos.join(",") + ";"
      + "INSERT INTO D082 (D082_Marca, D082_Flag_Ativo) VALUES ('PROVA FX MARCA', 'S');"
      + "INSERT INTO D024 (D024_Nome_Empresa, D024_Flag_Fornecedor, D024_Flag_Cliente, D024_Flag_Ativo, D024_Flag_Pre_Cadastro)"
      + " VALUES ('PROVA FX LUPA UM', 'S', 'N', 'S', 'N'), ('PROVA FX LUPA DOIS', 'S', 'N', 'S', 'N')"
      + nomesExtra.map((nome) => ", ('" + nome + "', 'S', 'N', 'S', 'N')").join("") + ";"
      + "INSERT INTO T140 (T140_Tipo_Certificado, T140_Certificadora, T140_Nome_Arquivo, T140_D024_Id) VALUES"
      + " ('pdf', 'PROVA FX CERT', 'prova.pdf', (SELECT D024_Id FROM D024 WHERE D024_Nome_Empresa = 'PROVA FX LUPA UM' LIMIT 1)),"
      + " ('png', 'PROVA FX CERT', 'prova.png', NULL),"
      + " ('vazio', 'PROVA FX CERT', '', NULL)",
  );
  const linhas = banco(
    "SELECT T140_Id, T140_Tipo_Certificado FROM T140 WHERE T140_Certificadora = 'PROVA FX CERT'",
  ).split("\n");
  const ids = {};
  for (const linha of linhas) {
    const [id, tipo] = linha.split("\t");
    ids[tipo] = id;
  }
  mkdirSync(certificados, { recursive: true });
  const pdf = join(certificados, ids.pdf + ".pdf");
  const png = join(certificados, ids.png + ".png");
  writeFileSync(pdf, PDF);
  writeFileSync(png, PNG);
  arquivos.push(pdf, png);

  const cliente = banco("SELECT D024_Id FROM D024 WHERE D024_Nome_Empresa = 'PROVA FX LUPA UM' LIMIT 1");
  if (!/^\d+$/.test(cliente)) throw new Error("o fornecedor de prova não tem id");
  banco(
    "INSERT INTO D087 (D087_D024_Id, D087_Nome_Arquivo, D087_Descricao) VALUES"
      + " (" + cliente + ", 'prova-doc.txt', 'PROVA FX DOC'),"
      + " (" + cliente + ", '', 'PROVA FX DOC VAZIO')",
  );
  const docId = banco(
    "SELECT D087_Id FROM D087 WHERE D087_Descricao = 'PROVA FX DOC' AND D087_D024_Id = " + cliente + " LIMIT 1",
  );
  if (!/^\d+$/.test(docId)) throw new Error("o documento de prova não tem id");
  const pastaDoc = join(raiz, "src", "hardness3", "dados_usuarios", "fixar", "documentos", "D024_" + cliente.padStart(5, "0"));
  mkdirSync(pastaDoc, { recursive: true });
  const doc = join(pastaDoc, docId + ".txt");
  writeFileSync(doc, "prova fx documento\n");
  arquivos.push(doc);

  banco(
    "INSERT INTO T007 (T007_C004_Id, T007_Numero_Controle, T007_Serie, T007_Flag_Indicador_Presenca,"
      + " T007_Numero_Nota_Fiscal, T007_Numero_Protocolo_Nfe, T007_Data_Emissao, T007_Codigo_CFOP,"
      + " T007_Flag_ACP, T007_Flag_SCAN, T007_Flag_Cancelada, T007_Cliente_Razao)"
      + " VALUES (1, 'FX', '1', '1', 'FX9001', 'FXPROVA9001', '2026-12-11', '5.102', '6', 'N', 'N', 'PROVA FX XML')",
  );
  const pastaXml = join(raiz, "src", "hardness", "dados_usuarios", "fixar", "nfe", "xml", "autorizado", "2026-12");
  mkdirSync(pastaXml, { recursive: true });
  const xml = join(pastaXml, "FXPROVA9001.xml");
  writeFileSync(xml, "<nfe>prova</nfe>");
  arquivos.push(xml);
  return ids;
}

// O perfil da Base local libera as C029 que deixam a ficha só para leitura. O teste as tira e devolve.
let travas = "";

function tirarTravas() {
  travas = banco(
    "SELECT IFNULL(GROUP_CONCAT(C030_Id), '') FROM C030 WHERE C030_C029_Id IN (231, 234, 235, 236)"
      + " AND C030_Acesso_Liberado = 'S' AND C030_C021_Id IN (SELECT C019_C021_Id FROM C019"
      + " JOIN C007 ON C007_Id = C019_C007_Id WHERE C007_Login = '" + usuario + "')",
  );
  if (/^\d+(,\d+)*$/.test(travas)) banco("UPDATE C030 SET C030_Acesso_Liberado = 'N' WHERE C030_Id IN (" + travas + ")");
}

function devolverTravas() {
  if (/^\d+(,\d+)*$/.test(travas)) banco("UPDATE C030 SET C030_Acesso_Liberado = 'S' WHERE C030_Id IN (" + travas + ")");
}

// A C029 248 é a da aba Usuários API. O teste tira e devolve o que o perfil tinha.
let apiOriginal = null;

function loginDoTeste() {
  if (!/^[A-Za-z0-9._-]{1,64}$/.test(usuario)) throw new Error("USUARIO_LOCAL não entra no SQL.");
  return usuario;
}

function lerApi() {
  return banco(
    "SELECT C030_Id, C030_Acesso_Liberado FROM C030 WHERE C030_C029_Id = 248 AND C030_C021_Id IN"
      + " (SELECT C019_C021_Id FROM C019 JOIN C007 ON C007_Id = C019_C007_Id WHERE C007_Login = '" + loginDoTeste() + "')",
  );
}

// A C029 1 é a de Cliente/Fornecedor, destino da lupa. O teste tira e devolve.
let fornecedorOriginal = null;

function lerFornecedor() {
  return banco(
    "SELECT C030_Id, C030_Acesso_Liberado FROM C030 WHERE C030_C029_Id = 1 AND C030_C021_Id IN"
      + " (SELECT C019_C021_Id FROM C019 JOIN C007 ON C007_Id = C019_C007_Id WHERE C007_Login = '" + loginDoTeste() + "')",
  );
}

function devolverFornecedor() {
  if (fornecedorOriginal === null) return;
  const originais = new Map();
  for (const linha of fornecedorOriginal.split("\n").filter(Boolean)) {
    const [id, flag] = linha.split("\t");
    if (/^\d+$/.test(id) && (flag === "S" || flag === "N")) originais.set(id, flag);
  }
  for (const linha of lerFornecedor().split("\n").filter(Boolean)) {
    const id = linha.split("\t")[0];
    if (/^\d+$/.test(id) && !originais.has(id)) banco("DELETE FROM C030 WHERE C030_Id = " + id);
  }
  for (const [id, flag] of originais) {
    banco("UPDATE C030 SET C030_Acesso_Liberado = '" + flag + "' WHERE C030_Id = " + id);
  }
  fornecedorOriginal = null;
}

function semFornecedor() {
  if (fornecedorOriginal === null) fornecedorOriginal = lerFornecedor();
  const ids = [...lerFornecedor().matchAll(/^(\d+)\tS$/gm)].map((achado) => achado[1]);
  if (ids.length) banco("UPDATE C030 SET C030_Acesso_Liberado = 'N' WHERE C030_Id IN (" + ids.join(",") + ")");
}

function devolverApi() {
  if (apiOriginal === null) return;
  const originais = new Map();
  for (const linha of apiOriginal.split("\n").filter(Boolean)) {
    const [id, flag] = linha.split("\t");
    if (/^\d+$/.test(id) && (flag === "S" || flag === "N")) originais.set(id, flag);
  }
  for (const linha of lerApi().split("\n").filter(Boolean)) {
    const id = linha.split("\t")[0];
    if (/^\d+$/.test(id) && !originais.has(id)) banco("DELETE FROM C030 WHERE C030_Id = " + id);
  }
  for (const [id, flag] of originais) {
    banco("UPDATE C030 SET C030_Acesso_Liberado = '" + flag + "' WHERE C030_Id = " + id);
  }
  apiOriginal = null;
}

function semApi() {
  if (apiOriginal === null) apiOriginal = lerApi();
  const ids = [...lerApi().matchAll(/^(\d+)\tS$/gm)].map((achado) => achado[1]);
  if (ids.length) banco("UPDATE C030 SET C030_Acesso_Liberado = 'N' WHERE C030_Id IN (" + ids.join(",") + ")");
}

function comApi() {
  if (apiOriginal === null) apiOriginal = lerApi();
  const ids = [...apiOriginal.matchAll(/^(\d+)\t/gm)].map((achado) => achado[1]);
  if (ids.length) {
    banco("UPDATE C030 SET C030_Acesso_Liberado = 'S' WHERE C030_Id IN (" + ids.join(",") + ")");
    return;
  }
  banco(
    "INSERT INTO C030 (C030_C021_Id, C030_C029_Id, C030_Id_Perfil, C030_Acesso_Liberado)"
      + " SELECT C019_C021_Id, 248, C019_C021_Id, 'S' FROM C019"
      + " JOIN C007 ON C007_Id = C019_C007_Id WHERE C007_Login = '" + loginDoTeste() + "'"
      + " AND NOT EXISTS (SELECT 1 FROM C030 WHERE C030_C021_Id = C019_C021_Id AND C030_C029_Id = 248)",
  );
}

// A Base local não tem a C029 7, e o menu só mostra Certificados com ela. O teste libera no perfil
// e tira no fim. A tela em si não exige essa C029.
function recolherCertificados() {
  banco(
    "DELETE FROM C030 WHERE C030_C029_Id = 7 AND C030_C021_Id IN (SELECT C019_C021_Id FROM C019"
      + " JOIN C007 ON C007_Id = C019_C007_Id WHERE C007_Login = '" + usuario + "')",
  );
}

function liberarCertificados() {
  banco(
    "INSERT INTO C030 (C030_C021_Id, C030_C029_Id, C030_Id_Perfil, C030_Acesso_Liberado)"
      + " SELECT C019_C021_Id, 7, C019_C021_Id, 'S' FROM C019"
      + " JOIN C007 ON C007_Id = C019_C007_Id WHERE C007_Login = '" + usuario + "'"
      + " AND NOT EXISTS (SELECT 1 FROM C030 WHERE C030_C021_Id = C019_C021_Id AND C030_C029_Id = 7)",
  );
}

let navegador;
let pagina;
let ids;
const erros = [];

before(async () => {
  const { hostname } = new URL(base);
  if (hostname !== "127.0.0.1" && hostname !== "localhost") {
    throw new Error("Este teste grava. Só roda contra a Base local, e a base informada é " + base + ".");
  }
  recolherCertificados();
  limpar();
  ids = preparar();
  liberarCertificados();
  // A permissão fica em cache no processo do servidor. Sem reiniciar, o menu não mostra o item.
  execFileSync("docker", ["compose", "restart", "web"], { cwd: raiz, stdio: "pipe", timeout: 90000 });
  const prazo = Date.now() + 60000;
  let noAr = false;
  while (Date.now() < prazo) {
    try {
      const resposta = await fetch(base + "/login");
      if (resposta.status < 500) {
        noAr = true;
        break;
      }
    } catch {
      // o servidor ainda está subindo
    }
    await new Promise((resolver) => setTimeout(resolver, 500));
  }
  if (!noAr) throw new Error("o servidor não voltou depois de reiniciar");
  tirarTravas();

  navegador = await carregarPlaywright().chromium.launch({
    executablePath: chrome(),
    headless: true,
    args: ["--disable-gpu"],
  });
  const contexto = await navegador.newContext({ acceptDownloads: true, viewport: { width: 1440, height: 900 } });
  pagina = await contexto.newPage();
  pagina.setDefaultTimeout(15000);
  pagina.setDefaultNavigationTimeout(20000);
  pagina.on("pageerror", (erro) => erros.push(erro.stack || erro.message));

  await pagina.goto(base + "/login", { waitUntil: "domcontentloaded" });
  await pagina.locator("#login-user").fill(usuario);
  await pagina.locator("#login-password").fill(senha);
  await pagina.locator("#form-login button[type=submit]").click();
  await pagina.locator("#fx-shell").waitFor({ timeout: 45000 });
  await pagina.locator("#fx-menu [data-fx-item]").first().waitFor({ state: "attached", timeout: 20000 });
});

after(async () => {
  await navegador?.close();
  limpar();
  recolherCertificados();
  devolverTravas();
  devolverApi();
  devolverFornecedor();
});

const lista = () => pagina.locator("[data-fx-tela-de-lista]:visible");
const ficha = () => pagina.locator("[data-fx-ficha-aberta]:visible");
const faixas = () => pagina.getByRole("tablist", { name: "Listas da tela" }).filter({ visible: true });

async function nomesDasAbas() {
  const nomes = await pagina.locator("#fx-faixa [data-fx-aba]").allTextContents();
  return nomes.map((nome) => nome.trim());
}

async function ate(condicao, mensagem) {
  const limite = Date.now() + 10000;
  let visto;
  while (Date.now() < limite) {
    visto = await condicao();
    if (visto) return visto;
    await pagina.waitForTimeout(100);
  }
  assert.fail(mensagem + (visto === undefined ? "" : " (visto: " + JSON.stringify(visto) + ")"));
}

async function semCarga() {
  await ate(async () => (await pagina.locator("[data-fx-tela-de-lista]:visible [aria-busy='true']").count()) === 0, "a lista não terminou de carregar");
}

// A C029 7 não está na Base local e a C030 fica em cache no processo do servidor. Sem o item no
// menu, a tela abre pela mesma chamada que o item faria. A tela não exige essa permissão.
async function abrirCertificados() {
  const peloMenu = await pagina.evaluate(() => {
    const bloco = [...document.querySelectorAll("#fx-menu [role=group]")].find((el) => el.getAttribute("aria-label") === "Cadastros");
    const item = [...(bloco?.querySelectorAll("[data-fx-item]") ?? [])].find((el) => el.textContent.includes("Certificados"));
    if (!item) return false;
    item.click();
    return true;
  });
  if (!peloMenu) {
    await pagina.evaluate(() => {
      abrirJanela(false, divIdRootAberto(), "", menuId("cad007"), "Certificados", ".: Certificados :.", "/fx/cad/cad007/", "", "auto", false, "center");
    });
  }
  await pagina.locator("[data-fx-tela-de-lista][aria-label='Certificados']:visible").waitFor({ timeout: 20000 });
  await semCarga();
}

async function abrirNoGrupo(grupo, texto, rotuloDaLista) {
  const achou = await pagina.evaluate(({ grupo, texto }) => {
    const bloco = [...document.querySelectorAll("#fx-menu [role=group]")].find((el) => el.getAttribute("aria-label") === grupo);
    if (!bloco) return "o menu não tem o grupo " + grupo;
    const itens = [...bloco.querySelectorAll("[data-fx-item]")].map((el) => el.textContent.trim());
    const item = [...bloco.querySelectorAll("[data-fx-item]")].find((el) => el.textContent.includes(texto));
    if (!item) return "o menu não tem " + texto + " em " + grupo + ": " + itens.join(" | ");
    item.click();
    return "";
  }, { grupo, texto });
  if (achou) throw new Error(achou);
  await pagina.locator("[data-fx-tela-de-lista][aria-label='" + rotuloDaLista + "']:visible").waitFor({ timeout: 20000 });
  await semCarga();
}

async function aba(nome) {
  await faixas().getByRole("tab", { name: nome, exact: true }).click();
}

function campoDoFiltro(raiz, rotulo) {
  return raiz.getByRole("form", { name: "Filtro" }).getByLabel(rotulo);
}

async function primeiraLinha() {
  return (await lista().locator("tbody tr").first().innerText()).replace(/\s+/g, " ").trim();
}

async function idsDasColunas() {
  return lista().locator("thead [data-fx-coluna]").evaluateAll((els) => els.map((el) => el.getAttribute("data-fx-coluna")));
}

function respostaCom(trecho) {
  return pagina.context().waitForEvent("response", {
    predicate: (resposta) => resposta.url().includes(trecho),
    timeout: 20000,
  });
}

test("recursos da tela genérica no desktop", { timeout: 300000 }, async (t) => {
  await t.test("a faixa mostra a outra tela na mesma aba", async () => {
    await abrirNoGrupo("Configuração", "Produtos", "Departamentos");
    assert.deepEqual(await nomesDasAbas(), ["Produtos"], "a aba fica com o nome do menu");
    const rotulos = (await faixas().first().getByRole("tab").allTextContents()).map((nome) => nome.trim());
    assert.ok(rotulos.includes("Departamentos") && rotulos.includes("Marcas") && rotulos.includes("Locações"), rotulos.join(" | "));

    await faixas().getByRole("tab", { name: "Departamentos", exact: true }).focus();
    await pagina.keyboard.press("ArrowRight");
    await ate(
      async () => (await faixas().getByRole("tab", { name: "Setores", exact: true }).getAttribute("aria-selected")) === "true",
      "a seta não foi para Setores",
    );
    assert.deepEqual(await nomesDasAbas(), ["Produtos"], "a seta na faixa não abre outra aba");
    await aba("Departamentos");
    await lista().waitFor();

    let seguir;
    const espera = new Promise((resolver) => {
      seguir = resolver;
    });
    let concluida = Promise.resolve();
    const segurar = (route) => {
      concluida = espera.then(() => route.continue());
      return concluida;
    };
    await pagina.route(/\/fx\/cad\/marcas/, segurar);
    try {
      await aba("Marcas");
      assert.deepEqual(await nomesDasAbas(), ["Produtos"], "enquanto a outra tela carrega a aba continua a do menu");
      const durante = (await faixas().first().getByRole("tab").allTextContents()).map((nome) => nome.trim());
      assert.ok(durante.includes("Departamentos") && durante.includes("Marcas"), durante.join(" | "));
      await pagina.getByText("Carregando…").first().waitFor();
    } finally {
      seguir();
      await concluida.catch(() => {});
      await pagina.unroute(/\/fx\/cad\/marcas/, segurar);
    }
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Marcas']:visible").waitFor({ timeout: 20000 });
    await semCarga();
    assert.equal(await lista().getAttribute("aria-label"), "Marcas");
    assert.deepEqual(await nomesDasAbas(), ["Produtos"]);

    await aba("Departamentos");
    await campoDoFiltro(lista(), "Departamento").fill("PROVA FX DEP 01");
    await lista().getByRole("button", { name: "Filtrar", exact: true }).click();
    await ate(async () => (await lista().getByRole("status").innerText()).includes("1 registro"), "o filtro não ficou em um departamento");
    await aba("Marcas");
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Marcas']:visible").waitFor();
    await aba("Departamentos");
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Departamentos']:visible").waitFor();
    assert.equal(await campoDoFiltro(lista(), "Departamento").inputValue(), "PROVA FX DEP 01", "o filtro não sobreviveu à volta");
    assert.match(await lista().getByRole("status").innerText(), /1 registro/);

    await lista().getByRole("button", { name: "Limpar", exact: true }).click();
    await ate(async () => (await lista().getByRole("status").innerText()).includes("21 registro"), "a lista não voltou aos 21 departamentos");
    const pedidoDaPagina = pagina.waitForRequest((pedido) => pedido.url().includes("/fx/cad/produtosconfig/") && pedido.url().includes("pagina=2"));
    await lista().locator("[aria-label='Páginas']").getByText("2", { exact: true }).click();
    await pedidoDaPagina;
    await semCarga();
    const linhaDaPagina2 = await primeiraLinha();
    assert.equal(linhaDaPagina2.includes("PROVA FX DEP 01"), false, "a página 2 ainda mostra o primeiro departamento");
    await aba("Marcas");
    await aba("Departamentos");
    await semCarga();
    assert.equal(await primeiraLinha(), linhaDaPagina2, "a página não sobreviveu à volta");

    await lista().locator("thead [data-fx-coluna='C008_Id']").getByRole("button", { name: "Ações" }).click();
    await pagina.getByRole("menuitem", { name: "Esconder", exact: true }).click();
    await ate(async () => (await idsDasColunas()).includes("C008_Id") === false, "a coluna Código não escondeu");
    const linhaSemCodigo = await primeiraLinha();
    await aba("Marcas");
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Marcas']:visible").waitFor();
    await aba("Departamentos");
    await semCarga();
    assert.equal((await idsDasColunas()).includes("C008_Id"), false, "o arranjo não sobreviveu à volta");
    assert.equal(await primeiraLinha(), linhaSemCodigo, "a página não sobreviveu depois do arranjo");

    await aba("Locações");
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Locações']:visible").waitFor({ timeout: 20000 });
    assert.equal(await faixas().count(), 2, "a locação não trouxe a faixa dela");
    await aba("Armazéns");
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Armazéns']:visible").waitFor({ timeout: 20000 });
    assert.deepEqual(await nomesDasAbas(), ["Produtos"], "a faixa aninhada não abre outra aba");
    const origem = (await faixas().first().getByRole("tab").allTextContents()).map((nome) => nome.trim());
    assert.ok(origem.includes("Departamentos") && origem.includes("Locações"), origem.join(" | "));

    await aba("Marcas");
    await campoDoFiltro(lista(), "Marca").fill("PROVA FX MARCA");
    await lista().getByRole("button", { name: "Filtrar", exact: true }).click();
    await lista().locator("tbody tr").filter({ hasText: "PROVA FX MARCA" }).waitFor();
    const idMarca = banco("SELECT D082_Id FROM D082 WHERE D082_Marca = 'PROVA FX MARCA'");
    await lista().locator("tbody tr").filter({ hasText: "PROVA FX MARCA" }).click();
    const dialogo = pagina.getByRole("dialog", { name: "Marcas " + idMarca });
    await dialogo.waitFor();
    assert.deepEqual(await nomesDasAbas(), ["Produtos"], "a janela da marca abriu outra aba");

    const antes = await nomesDasAbas();
    await abrirNoGrupo("Cadastros", "Produtos", "Produtos");
    assert.deepEqual(await nomesDasAbas(), [...antes, "Produtos"], "abrir pelo menu não criou a segunda aba");
    assert.equal(await dialogo.isVisible(), false, "a janela da marca ficou sobre a outra aba");
    await pagina.locator("#fx-faixa [data-fx-aba]").nth(0).click();
    await dialogo.waitFor();
    await pagina.keyboard.press("Escape");
    await dialogo.waitFor({ state: "hidden" });
    await pagina.locator("#fx-faixa [data-fx-aba]").nth(1).locator("[data-fx-fechar]").click();
    await ate(async () => (await nomesDasAbas()).length === antes.length, "fechar a aba do menu não voltou para a anterior");
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Marcas']:visible").waitFor();

    await pagina.keyboard.press("Control+k");
    await pagina.locator("#fx-paleta-filtro").fill("Marcas");
    await pagina.getByText("Não há item").waitFor();
    await pagina.keyboard.press("Escape");

    await abrirNoGrupo("Fiscal", "ICMS", "ICMS");
    const compras = pagina.waitForRequest((pedido) => pedido.url().includes("/fx/fis/icms/lista/compras/"));
    await aba("ICMS Compras");
    const pedidoCompras = await compras;
    assert.equal(pedidoCompras.url().includes("/fx/fis/icmscompras/"), false);
    assert.ok((await nomesDasAbas()).includes("ICMS"));
    const transporte = pagina.waitForRequest((pedido) => pedido.url().includes("/fx/fis/icmstransporte/"));
    await aba("ICMS Transporte");
    const pedidoTransporte = await transporte;
    assert.equal(pedidoTransporte.url().includes("/fx/fis/icms/lista/transporte/"), false, pedidoTransporte.url());
    await pagina.locator("[data-fx-tela-de-lista][aria-label='ICMS Transporte']:visible").waitFor({ timeout: 20000 });
    assert.ok((await nomesDasAbas()).includes("ICMS"), "o transporte abriu outra aba: " + (await nomesDasAbas()).join(" | "));

    await abrirNoGrupo("Fiscal", "CFOP", "Vendas");
    const geral = pagina.waitForRequest((pedido) => pedido.url().includes("/fx/fis/cfop/lista/geral/"));
    await aba("Geral");
    await geral;
    const regras = pagina.waitForRequest((pedido) => pedido.url().includes("/fx/fis/regrasvenda/"));
    await aba("Regras venda");
    const pedidoRegras = await regras;
    assert.equal(pedidoRegras.url().includes("/fx/fis/cfop/lista/regrasvenda/"), false, pedidoRegras.url());
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Regras CFOP venda']:visible").waitFor({ timeout: 20000 });
    assert.ok((await nomesDasAbas()).includes("CFOP"));

    await abrirNoGrupo("Fiscal", "Países", "Países");
    assert.equal(await faixas().count(), 0, "a tela de uma lista só ganhou faixa");

    semApi();
    await abrirNoGrupo("Configuração", "Usuários/Perfis", "Usuários");
    const rotulosDaFaixa = async () => (await faixas().first().getByRole("tab").allTextContents()).map((nome) => nome.trim());
    const daFaixa = await rotulosDaFaixa();
    assert.ok(daFaixa.includes("Usuários") && daFaixa.includes("Perfis") && daFaixa.includes("Feriados"), daFaixa.join(" | "));
    assert.equal(daFaixa.includes("Usuários API"), false, "sem a C029 248 a faixa mostra Usuários API: " + daFaixa.join(" | "));
    comApi();
    await lista().getByRole("button", { name: "Atualizar", exact: true }).click();
    await ate(async () => (await rotulosDaFaixa()).includes("Usuários API"), "com a C029 248 a faixa não mostrou Usuários API");
    semApi();
    await lista().getByRole("button", { name: "Atualizar", exact: true }).click();
    await ate(async () => (await rotulosDaFaixa()).includes("Usuários API") === false, "tirar a C029 248 deixou Usuários API na faixa");
    assert.ok((await rotulosDaFaixa()).includes("Perfis"), "a faixa sumiu junto com o item sem permissão");

    const abasAntes = (await nomesDasAbas()).length;
    const linhaDoUsuario = lista().locator("tbody tr").first();
    await linhaDoUsuario.click();
    await ficha().waitFor({ timeout: 20000 });
    assert.equal((await nomesDasAbas()).length, abasAntes + 1, "a ficha do usuário não abriu");
    await pagina.locator("#fx-faixa [data-fx-aba]").filter({ hasText: "Usuários/Perfis" }).click();
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Usuários']:visible").waitFor();
    await linhaDoUsuario.click();
    await ficha().waitFor();
    assert.equal((await nomesDasAbas()).length, abasAntes + 1, "o mesmo usuário abriu outra ficha");
    await pagina.locator("#fx-faixa [data-fx-aba]").filter({ hasText: "Usuários/Perfis" }).click();
    await aba("Perfis");
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Perfis']:visible").waitFor({ timeout: 20000 });
    await pagina.locator("#fx-faixa [data-fx-aba]").nth(abasAntes).click();
    await ficha().getByRole("button", { name: /^Fechar/ }).click();
    await ficha().waitFor({ state: "hidden" });
    await ate(
      async () => (await faixas().getByRole("tab", { name: "Perfis", exact: true }).getAttribute("aria-selected")) === "true",
      "fechar a ficha não voltou ao item da faixa",
    );
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Perfis']:visible").waitFor();
  });

  await t.test("a lupa escolhe o registro", async () => {
    await abrirCertificados();
    await campoDoFiltro(lista(), "Certificadora").fill("PROVA FX CERT");
    await lista().getByRole("button", { name: "Filtrar", exact: true }).click();
    await lista().locator("tbody tr").filter({ hasText: "prova.pdf" }).click();
    await ficha().waitFor({ timeout: 20000 });

    const lupa = ficha().locator("[data-fx-lupa]").filter({ has: pagina.locator("[aria-label='Fornecedor']") });
    const titulo = lupa.locator("[data-fx-busca-titulo]");
    const chave = lupa.locator("[data-fx-busca-chave]");
    const idUm = banco("SELECT D024_Id FROM D024 WHERE D024_Nome_Empresa = 'PROVA FX LUPA UM'");
    const idDois = banco("SELECT D024_Id FROM D024 WHERE D024_Nome_Empresa = 'PROVA FX LUPA DOIS'");
    assert.equal(await titulo.inputValue(), "PROVA FX LUPA UM", "o registro aberto mostra o id em vez do título");
    assert.equal(await chave.inputValue(), idUm);

    await lupa.getByRole("button", { name: "Escolher Fornecedor", exact: true }).click();
    const escolha = pagina.getByRole("dialog", { name: "Fornecedor" });
    await escolha.locator("[data-fx-tela-de-lista]").waitFor();
    assert.equal(await escolha.getByRole("tablist", { name: "Listas da tela" }).count(), 0, "a lupa mostrou a faixa do destino");
    const primeiraLinha = () => escolha.locator("tbody tr").first().innerText();
    const linhaDaPrimeira = (await primeiraLinha()).trim();
    const paginaSeguinte = pagina.waitForRequest((pedido) => pedido.url().includes("/fx/cad/fornecedores/") && pedido.url().includes("pagina=2"));
    await escolha.getByRole("button", { name: "Próxima", exact: true }).click();
    await paginaSeguinte;
    await ate(async () => (await primeiraLinha()).trim() !== linhaDaPrimeira, "a página seguinte não mostrou outra linha");
    await campoDoFiltro(escolha, "Nome").fill("ZZZ NADA PROVA");
    const vistos = [];
    const ouvir = (resposta) => vistos.push(resposta.request().method() + " " + resposta.status() + " " + resposta.url());
    pagina.on("response", ouvir);
    await escolha.getByRole("button", { name: "Filtrar", exact: true }).click();
    try {
      await escolha.getByText("Nenhum registro com este filtro").waitFor({ timeout: 10000 });
    } catch (erro) {
      const texto = await escolha.innerText().catch(() => "");
      throw new Error(vistos.filter((url) => url.includes("/fx/")).slice(-6).join("\n") + "\n" + texto.slice(0, 500) + "\n" + erro);
    } finally {
      pagina.off("response", ouvir);
    }

    const nomeDaLupa = campoDoFiltro(escolha, "Nome");
    await nomeDaLupa.fill("LUPA DOIS");
    await nomeDaLupa.press("Enter");
    await ate(async () => {
      const ativo = await pagina.evaluate(() => document.activeElement?.closest("tbody tr")?.textContent ?? "");
      return ativo.includes("LUPA DOIS");
    }, "o Enter do filtro não levou o foco para a linha");
    await pagina.keyboard.press("Enter");
    await escolha.waitFor({ state: "hidden" });
    assert.equal(await titulo.inputValue(), "PROVA FX LUPA DOIS");
    assert.equal(await chave.inputValue(), idDois);

    await lupa.getByRole("button", { name: "Limpar", exact: true }).click();
    assert.equal(await titulo.inputValue(), "");
    assert.equal(await chave.inputValue(), "");

    await ficha().getByRole("button", { name: /^Fechar/ }).click();
    await pagina.getByRole("button", { name: "Descartar e fechar" }).click();
    await ficha().waitFor({ state: "hidden" });

    await abrirNoGrupo("Fiscal", "NCM por Grupo", "NCM por Grupo");
    const ncm = () => pagina.locator("[data-fx-tela-de-lista][aria-label='NCM por Grupo']:visible");
    const lupaDoFiltro = () => ncm().locator("[data-fx-lupa]").filter({ has: pagina.locator("[aria-label='Fornecedor']") });
    await lupaDoFiltro().getByRole("button", { name: "Escolher Fornecedor", exact: true }).click();
    const escolhaDoFiltro = pagina.getByRole("dialog", { name: "Fornecedor" });
    await escolhaDoFiltro.locator("[data-fx-tela-de-lista]").waitFor();
    assert.equal(await escolhaDoFiltro.getByRole("tablist", { name: "Listas da tela" }).count(), 0, "a lupa do filtro mostrou a faixa do destino");
    await campoDoFiltro(escolhaDoFiltro, "Nome").fill("LUPA UM");
    await escolhaDoFiltro.getByRole("button", { name: "Filtrar", exact: true }).click();
    await ate(async () => {
      const ativo = await pagina.evaluate(() => document.activeElement?.closest("tbody tr")?.textContent ?? "");
      return ativo.includes("PROVA FX LUPA UM");
    }, "o filtro da lupa não levou o foco para a linha");
    await pagina.keyboard.press("Enter");
    await escolhaDoFiltro.waitFor({ state: "hidden" });
    const tituloDoFiltro = lupaDoFiltro().locator("[data-fx-busca-titulo]");
    const chaveDoFiltro = lupaDoFiltro().locator("[data-fx-busca-chave]");
    assert.equal(await tituloDoFiltro.inputValue(), "PROVA FX LUPA UM");
    assert.equal(await chaveDoFiltro.inputValue(), idUm);
    const comChave = pagina.waitForRequest((pedido) => pedido.url().includes("/fx/fis/ncmgrupo/") && pedido.url().includes("T025_D024_Id=" + idUm));
    await ncm().getByRole("button", { name: "Filtrar", exact: true }).click();
    await comChave;
    assert.equal(await tituloDoFiltro.inputValue(), "PROVA FX LUPA UM", "filtrar trocou o título pelo id");

    await lupaDoFiltro().getByRole("button", { name: "Escolher Fornecedor", exact: true }).click();
    await escolhaDoFiltro.locator("[data-fx-tela-de-lista]").waitFor();
    const nomeDoFiltro = campoDoFiltro(escolhaDoFiltro, "Nome");
    await nomeDoFiltro.fill("LUPA DOIS");
    await nomeDoFiltro.press("Enter");
    await ate(async () => {
      const ativo = await pagina.evaluate(() => document.activeElement?.closest("tbody tr")?.textContent ?? "");
      return ativo.includes("LUPA DOIS");
    }, "trocar a escolha não levou o foco para a linha");
    await pagina.keyboard.press("Enter");
    await escolhaDoFiltro.waitFor({ state: "hidden" });
    assert.equal(await tituloDoFiltro.inputValue(), "PROVA FX LUPA DOIS");
    assert.equal(await chaveDoFiltro.inputValue(), idDois);
    await lupaDoFiltro().getByRole("button", { name: "Limpar", exact: true }).click();
    assert.equal(await tituloDoFiltro.inputValue(), "");
    assert.equal(await chaveDoFiltro.inputValue(), "");
    const semChave = pagina.waitForRequest((pedido) => {
      const url = pedido.url();
      return url.includes("/fx/fis/ncmgrupo/") && url.includes("pagina=1") && !url.includes("T025_D024_Id");
    });
    await ncm().getByRole("button", { name: "Filtrar", exact: true }).click();
    await semChave;

    await ncm().getByRole("button", { name: /^Incluir/ }).click();
    const janela = pagina.getByRole("dialog", { name: "NCM por Grupo" });
    await janela.waitFor();
    await janela.getByRole("button", { name: "Escolher Fornecedor", exact: true }).click();
    const escolhaDaJanela = pagina.getByRole("dialog", { name: "Fornecedor" });
    await escolhaDaJanela.locator("[data-fx-tela-de-lista]").waitFor();
    assert.equal(await escolhaDaJanela.getByRole("tab", { name: "Inativos", exact: true }).count(), 0);
    assert.equal(await escolhaDaJanela.getByRole("tab", { name: "Contatos", exact: true }).count(), 0);
    await campoDoFiltro(escolhaDaJanela, "Nome").fill("LUPA UM");
    await escolhaDaJanela.getByRole("button", { name: "Filtrar", exact: true }).click();
    await ate(async () => {
      const ativo = await pagina.evaluate(() => document.activeElement?.closest("tbody tr")?.textContent ?? "");
      return ativo.includes("PROVA FX LUPA UM");
    }, "o filtro da janela não levou o foco para a linha");
    await pagina.keyboard.press("Enter");
    await escolhaDaJanela.waitFor({ state: "hidden" });
    const tituloDaJanela = janela.locator("[data-fx-busca-titulo]");
    assert.equal(await tituloDaJanela.inputValue(), "PROVA FX LUPA UM");
    assert.equal(await janela.locator("[data-fx-busca-chave]").inputValue(), idUm);
    await pagina.keyboard.press("Escape");
    const descartar = pagina.getByRole("button", { name: "Descartar", exact: true });
    if (await descartar.isVisible()) await descartar.click();
    await janela.waitFor({ state: "hidden" });

    semFornecedor();
    try {
      await abrirCertificados();
      await campoDoFiltro(lista(), "Certificadora").fill("PROVA FX CERT");
      await lista().getByRole("button", { name: "Filtrar", exact: true }).click();
      await lista().locator("tbody tr").filter({ hasText: "prova.pdf" }).click();
      await ficha().waitFor({ timeout: 20000 });
      const lupaSem = ficha().locator("[data-fx-lupa]").filter({ has: pagina.locator("[aria-label='Fornecedor']") });
      const botaoSem = lupaSem.getByRole("button", { name: "Escolher Fornecedor", exact: true });
      await ate(async () => (await botaoSem.getAttribute("aria-disabled")) === "true", "sem a tela de fornecedores a lupa da ficha abriu");
      assert.equal(await lupaSem.locator("[data-fx-busca-titulo]").inputValue(), "PROVA FX LUPA UM", "sem permissão o título sumiu");
      await botaoSem.click({ force: true });
      assert.equal(await pagina.getByRole("dialog", { name: "Fornecedor" }).count(), 0, "o clique na lupa sem permissão abriu a lista");
      await ficha().getByRole("button", { name: /^Fechar/ }).click();
      await ficha().waitFor({ state: "hidden" });

      await abrirNoGrupo("Fiscal", "NCM por Grupo", "NCM por Grupo");
      const ncmSem = pagina.locator("[data-fx-tela-de-lista][aria-label='NCM por Grupo']:visible");
      await ncmSem.getByRole("button", { name: "Atualizar", exact: true }).click();
      const botaoDoFiltro = ncmSem.locator("[data-fx-lupa]").getByRole("button", { name: "Escolher Fornecedor", exact: true });
      await ate(async () => (await botaoDoFiltro.getAttribute("aria-disabled")) === "true", "sem a tela de fornecedores a lupa do filtro abriu");
    } finally {
      devolverFornecedor();
    }
  });

  await t.test("o comando entrega o arquivo", async () => {
    // A prova da lupa divide a mesma página. O que ela deixou aberto não entra nesta.
    for (let i = 0; i < 4 && (await pagina.getByRole("dialog").count()) > 0; i += 1) {
      await pagina.keyboard.press("Escape");
      await pagina.waitForTimeout(150);
    }
    const descartar = pagina.getByRole("button", { name: "Descartar e fechar" });
    if (await descartar.isVisible().catch(() => false)) await descartar.click();
    const fecharFicha = ficha().getByRole("button", { name: /^Fechar/ });
    if (await fecharFicha.isVisible().catch(() => false)) {
      await fecharFicha.click();
      if (await descartar.isVisible().catch(() => false)) await descartar.click();
      await ficha().waitFor({ state: "hidden", timeout: 5000 }).catch(() => {});
    }
    await abrirCertificados();
    await campoDoFiltro(lista(), "Certificadora").fill("PROVA FX CERT");
    await lista().getByRole("button", { name: "Filtrar", exact: true }).click();
    const abasAntes = (await nomesDasAbas()).length;
    await lista().locator("tbody tr").filter({ hasText: "prova.pdf" }).click();
    await ficha().waitFor({ timeout: 20000 });
    assert.equal((await nomesDasAbas()).length, abasAntes + 1);
    await pagina.locator("#fx-faixa [data-fx-aba]").filter({ hasText: "Certificados" }).click();
    await lista().locator("tbody tr").filter({ hasText: "prova.pdf" }).click();
    assert.equal((await nomesDasAbas()).length, abasAntes + 1, "o mesmo certificado abriu outra ficha");
    await ficha().waitFor();

    const popup = pagina.waitForEvent("popup", { timeout: 15000 });
    const resposta = respostaCom("/arquivo/");
    await ficha().getByRole("button", { name: "Abrir arquivo", exact: true }).click();
    const janela = await popup;
    const http = await resposta;
    const corpo = await http.body();
    const visto = [http.status(), http.headers()["content-length"], http.url(), http.headers()["content-type"], http.headers()["content-disposition"], corpo.subarray(0, 80).toString()].join(" | ");
    // O Chrome entrega o PDF no cabeçalho e desenha o visor por cima; o corpo que o Playwright lê
    // pode ser o HTML do visor. O arquivo de prova tem poucos bytes.
    assert.equal(http.status(), 200, visto);
    assert.match(http.headers()["content-type"] ?? "", /application\/pdf/, visto);
    assert.match(http.headers()["content-disposition"] ?? "", /inline/, visto);
    assert.ok(Number(http.headers()["content-length"]) > 4 && Number(http.headers()["content-length"]) < 200, visto);
    const primeira = http.url();
    await janela.close();

    const popup2 = pagina.waitForEvent("popup", { timeout: 15000 });
    const resposta2 = respostaCom("/arquivo/");
    await ficha().getByRole("button", { name: "Abrir arquivo", exact: true }).click();
    const janela2 = await popup2;
    const http2 = await resposta2;
    assert.notEqual(http2.url(), primeira, "pedir de novo reaproveitou o endereço");
    assert.equal(http2.status(), 200);
    assert.ok(Number(http2.headers()["content-length"]) > 4 && Number(http2.headers()["content-length"]) < 200, http2.headers()["content-length"]);
    await janela2.close();
    const deNovo = await pagina.evaluate(async (url) => {
      const repetida = await fetch(url);
      return { status: repetida.status, texto: await repetida.text() };
    }, primeira);
    assert.equal(deNovo.status, 404);
    assert.match(deNovo.texto, /Peça de novo/);

    await ficha().getByRole("button", { name: /^Fechar/ }).click();
    await ficha().waitFor({ state: "hidden" });

    await lista().locator("tbody tr").filter({ hasText: "prova.png" }).click();
    await ficha().waitFor({ timeout: 20000 });
    const downloadPng = pagina.context().waitForEvent("download", { timeout: 15000 });
    const popupPng = pagina.waitForEvent("popup", { timeout: 15000 });
    const respostaPng = respostaCom("/arquivo/");
    await ficha().getByRole("button", { name: "Abrir arquivo", exact: true }).click();
    const janelaPng = await popupPng;
    const httpPng = await respostaPng;
    assert.match(httpPng.headers()["content-disposition"] ?? "", /attachment/);
    assert.match(httpPng.headers()["content-disposition"] ?? "", /prova\.png/);
    const download = await downloadPng;
    assert.equal(download.suggestedFilename(), "prova.png");
    await janelaPng.close().catch(() => {});
    await ficha().getByRole("button", { name: /^Fechar/ }).click();
    await ficha().waitFor({ state: "hidden" });

    await lista().locator("tbody tr").filter({ hasText: "vazio" }).click();
    await ficha().waitFor({ timeout: 20000 });
    let popups = 0;
    const contar = () => {
      popups += 1;
    };
    pagina.on("popup", contar);
    await ficha().getByRole("button", { name: "Abrir arquivo", exact: true }).click();
    await pagina.getByRole("dialog", { name: "Abrir arquivo" }).getByText("Este certificado não tem arquivo guardado.").waitFor();
    // O clique reserva a aba antes da resposta. A falha fecha essa aba e não pede o arquivo.
    assert.ok(popups <= 1, "a falha abriu o arquivo");
    pagina.off("popup", contar);
    await pagina.getByRole("button", { name: "Cancelar", exact: true }).click();
    await ficha().getByRole("button", { name: /^Fechar/ }).click();
    await ficha().waitFor({ state: "hidden" });

    await abrirNoGrupo("Cadastros", "Fornecedores", "Fornecedores");
    await campoDoFiltro(lista(), "Nome").fill("PROVA FX LUPA UM");
    await lista().getByRole("button", { name: "Filtrar", exact: true }).click();
    await lista().locator("tbody tr").filter({ hasText: "PROVA FX LUPA UM" }).click();
    await ficha().waitFor({ timeout: 20000 });
    await ficha().getByRole("tab", { name: "Documentos", exact: true }).click();
    const documentos = ficha().locator("[data-fx-tela-de-lista][aria-label='Documentos']");
    await documentos.waitFor();
    await semCarga();
    await documentos.locator("tbody tr").filter({ hasText: "prova-doc.txt" }).click();
    const alterar = ficha().getByRole("region", { name: "Alterar registro" });
    const abrirDocumento = alterar.getByRole("button", { name: "Abrir arquivo", exact: true });
    await abrirDocumento.waitFor();

    const downloadDoc = pagina.context().waitForEvent("download", { timeout: 15000 });
    const popupDoc = pagina.waitForEvent("popup", { timeout: 15000 });
    const respostaDoc = respostaCom("/arquivo/");
    await abrirDocumento.click();
    const janelaDoc = await popupDoc;
    const httpDoc = await respostaDoc;
    assert.equal(httpDoc.status(), 200);
    assert.match(httpDoc.headers()["content-disposition"] ?? "", /attachment/);
    assert.match(httpDoc.headers()["content-disposition"] ?? "", /prova-doc\.txt/);
    const arquivoDoc = await downloadDoc;
    assert.equal(arquivoDoc.suggestedFilename(), "prova-doc.txt");
    assert.equal(readFileSync(await arquivoDoc.path(), "utf8"), "prova fx documento\n");
    const rotaDoc = httpDoc.url();
    await janelaDoc.close().catch(() => {});

    const downloadDoc2 = pagina.context().waitForEvent("download", { timeout: 15000 });
    const popupDoc2 = pagina.waitForEvent("popup", { timeout: 15000 });
    const respostaDoc2 = respostaCom("/arquivo/");
    await abrirDocumento.click();
    const janelaDoc2 = await popupDoc2;
    const httpDoc2 = await respostaDoc2;
    assert.notEqual(httpDoc2.url(), rotaDoc, "pedir o documento de novo reaproveitou o endereço");
    assert.equal((await downloadDoc2).suggestedFilename(), "prova-doc.txt");
    await janelaDoc2.close().catch(() => {});
    const docDeNovo = await pagina.evaluate(async (url) => {
      const repetida = await fetch(url);
      return repetida.status;
    }, rotaDoc);
    assert.equal(docDeNovo, 404);

    await documentos.locator("tbody tr").filter({ hasText: "PROVA FX DOC VAZIO" }).click();
    const alterarVazio = ficha().getByRole("region", { name: "Alterar registro" });
    let popupsDoc = 0;
    const contarDoc = () => {
      popupsDoc += 1;
    };
    pagina.on("popup", contarDoc);
    await alterarVazio.getByRole("button", { name: "Abrir arquivo", exact: true }).click();
    const falhaDoDocumento = pagina.getByRole("dialog", { name: "Abrir arquivo" });
    await falhaDoDocumento.getByText("Arquivo não encontrado. Por favor, contate o suporte tecnico.").waitFor();
    assert.ok(popupsDoc <= 1, "a falha do documento abriu o arquivo");
    pagina.off("popup", contarDoc);
    await falhaDoDocumento.getByRole("button", { name: "Cancelar", exact: true }).click();
    await ficha().getByRole("button", { name: /^Fechar/ }).click();
    await ficha().waitFor({ state: "hidden" });

    await pagina.evaluate(() => {
      abrirJanela(false, divIdRootAberto(), "", menuId("xmlnfe"), "Exportar XML NF-e", ".: Exportar XML NF-e :.", "/fx/fis/xmlnfe/", "", "auto", false, "center");
    });
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Notas emitidas']:visible").waitFor({ timeout: 20000 });
    await semCarga();
    await lista().getByRole("button", { name: "Exportar XML", exact: true }).click();
    const exportacao = pagina.getByRole("dialog", { name: "Exportar XML", exact: true });
    await exportacao.waitFor();
    let popupsXml = 0;
    const downloadsXml = [];
    const contarXml = () => {
      popupsXml += 1;
    };
    const guardarDownload = (arquivo) => {
      downloadsXml.push(arquivo);
    };
    pagina.on("popup", contarXml);
    pagina.context().on("download", guardarDownload);
    await exportacao.getByRole("button", { name: "Continuar", exact: true }).click();
    await exportacao.getByText("Preencha este campo.").first().waitFor();
    assert.ok(popupsXml <= 1, "a exportação vazia abriu o arquivo");
    assert.equal(downloadsXml.length, 0, "a exportação vazia baixou um arquivo");
    pagina.off("popup", contarXml);
    pagina.context().off("download", guardarDownload);

    const dataInicial = exportacao.getByLabel("Data inicial");
    const dataFinal = exportacao.getByLabel("Data final");
    await dataInicial.fill("11/12/2026");
    await dataInicial.press("Tab");
    await dataFinal.fill("11/12/2026");
    await dataFinal.press("Tab");
    const enviado = await exportacao.locator("form").evaluate((form) => Object.fromEntries(new FormData(form).entries()));
    assert.equal(enviado.inicio, "2026-12-11", "a data inicial não entrou no envio: " + JSON.stringify(enviado));
    assert.equal(enviado.fim, "2026-12-11", "a data final não entrou no envio: " + JSON.stringify(enviado));
    assert.equal(enviado.empresa, "1", "a empresa da sessão não entrou no envio: " + JSON.stringify(enviado));
    const downloadXml = pagina.context().waitForEvent("download", { timeout: 20000 });
    const popupXml = pagina.waitForEvent("popup", { timeout: 20000 });
    const respostaXml = respostaCom("/arquivo/");
    await exportacao.getByRole("button", { name: "Continuar", exact: true }).click();
    const janelaXml = await popupXml;
    const httpXml = await respostaXml;
    assert.equal(httpXml.status(), 200);
    assert.match(httpXml.headers()["content-type"] ?? "", /application\/zip/);
    assert.match(httpXml.headers()["content-disposition"] ?? "", /attachment/);
    const arquivoXml = await downloadXml;
    assert.equal(arquivoXml.suggestedFilename(), "11_12_2026_a_11_12_2026_Empresa_1_UF_.zip");
    assert.equal(readFileSync(await arquivoXml.path()).subarray(0, 2).toString(), "PK");
    const rotaXml = httpXml.url();
    await janelaXml.close().catch(() => {});
    const xmlDeNovo = await pagina.evaluate(async (url) => {
      const repetida = await fetch(url);
      return repetida.status;
    }, rotaXml);
    assert.equal(xmlDeNovo, 404, "o zip servido uma vez abriu de novo");
  });

  await t.test("a lista sai em CSV e PDF", async () => {
    await abrirNoGrupo("Cadastros", "Transportadoras", "Transportadoras");
    const csv = () => lista().getByRole("button", { name: "CSV", exact: true });
    const pdf = () => lista().getByRole("button", { name: "PDF", exact: true });
    assert.equal(await csv().getAttribute("aria-disabled"), "true");
    assert.equal(await pdf().getAttribute("aria-disabled"), "true");
    await csv().hover();
    await pagina.getByRole("tooltip").getByText("Preencha um campo do filtro e filtre para exportar.").waitFor();
    let pediu = false;
    const ouvir = (pedido) => {
      if (pedido.url().includes("/csv/") || pedido.url().includes("/pdf/")) pediu = true;
    };
    pagina.on("request", ouvir);
    await csv().focus();
    await pagina.keyboard.press("Enter");
    await pagina.waitForTimeout(400);
    pagina.off("request", ouvir);
    assert.equal(pediu, false, "a lista sem filtro exportou");

    await campoDoFiltro(lista(), "Nome empresa").fill("PROVA FX NENHUMA");
    await lista().getByRole("button", { name: "Filtrar", exact: true }).click();
    await ate(async () => (await csv().getAttribute("aria-disabled")) !== "true", "o filtro não liberou a exportação");

    const pedidoCsv = pagina.waitForRequest((pedido) => pedido.url().includes("/csv/"));
    const downloadCsv = pagina.waitForEvent("download");
    await csv().focus();
    await pagina.keyboard.press("Enter");
    const urlCsv = (await pedidoCsv).url();
    const arquivoCsv = await downloadCsv;
    assert.equal(new URL(urlCsv).searchParams.get("D022_Nome_Empresa"), "PROVA FX NENHUMA");
    assert.equal(urlCsv.includes("congelada"), false);
    const textoFiltrado = readFileSync(await arquivoCsv.path(), "utf8");

    await lista().locator("thead [data-fx-rotulo]").filter({ hasText: "Nome empresa" }).click();
    await ate(async () => (await idsDasColunas()).length > 0 && (await lista().locator("[aria-sort='ascending']").count()) > 0, "a coluna não ordenou");
    const pedidoOrdem = pagina.waitForRequest((pedido) => pedido.url().includes("/csv/") && pedido.url().includes("ordem="));
    const downloadOrdem = pagina.waitForEvent("download");
    await csv().click();
    const urlOrdem = (await pedidoOrdem).url();
    const textoOrdenado = readFileSync(await (await downloadOrdem).path(), "utf8");
    assert.equal(new URL(urlOrdem).searchParams.get("ordem"), "D022_Nome_Empresa");
    assert.match(urlOrdem, /D022_Nome_Empresa=/);

    const antesDeCongelar = await idsDasColunas();
    await lista().locator("thead [data-fx-coluna='D022_Bairro']").getByRole("button", { name: "Ações" }).click();
    await pagina.getByRole("menuitem", { name: "Congelar", exact: true }).click();
    await ate(async () => (await idsDasColunas())[0] === "D022_Bairro", "a coluna congelada não foi para a esquerda");
    assert.notDeepEqual(await idsDasColunas(), antesDeCongelar);
    const pedidoCongelada = pagina.waitForRequest((pedido) => pedido.url().includes("/csv/"));
    const downloadCongelada = pagina.waitForEvent("download");
    await csv().click();
    const urlCongelada = (await pedidoCongelada).url();
    const textoCongelado = readFileSync(await (await downloadCongelada).path(), "utf8");
    assert.equal(urlCongelada.includes("congelada"), false);
    assert.equal(textoCongelado.split("\n")[0], textoOrdenado.split("\n")[0], "a coluna congelada mudou o CSV");
    assert.equal(textoFiltrado.split("\n")[0], textoCongelado.split("\n")[0]);

    const popupPdf = pagina.waitForEvent("popup");
    const pedidoPdf = pagina.waitForRequest((pedido) => pedido.url().includes("/pdf/"));
    await pdf().focus();
    await pagina.keyboard.press("Enter");
    const janelaPdf = await popupPdf;
    const urlPdf = (await pedidoPdf).url();
    assert.match(urlPdf, /D022_Nome_Empresa=/);
    assert.equal(new URL(urlPdf).searchParams.get("ordem"), "D022_Nome_Empresa");
    assert.equal(urlPdf.includes("congelada"), false, "a coluna congelada mudou o PDF");
    await janelaPdf.waitForURL(/blob:/);
    await janelaPdf.close();

    await aba("Inativas");
    await pagina.locator("[data-fx-tela-de-lista]:visible").waitFor();
    assert.equal(await csv().getAttribute("aria-disabled"), "true", "a outra lista exportou sem o filtro obrigatório");
    await campoDoFiltro(lista(), "Nome empresa").fill("PROVA FX NENHUMA");
    await lista().getByRole("button", { name: "Filtrar", exact: true }).click();
    await ate(async () => (await csv().getAttribute("aria-disabled")) !== "true", "o filtro da outra lista não liberou a exportação");
    const pedidoInativas = pagina.waitForRequest((pedido) => pedido.url().includes("/csv/"));
    const downloadInativas = pagina.waitForEvent("download");
    await csv().click();
    assert.match((await pedidoInativas).url(), /\/lista\/inativas\/csv\//);
    await downloadInativas;

    await abrirNoGrupo("Vendas", "Orçamentos e pedidos", "Orçamentos");
    assert.equal(await csv().isEnabled(), true);
    assert.equal(await pdf().isEnabled(), true);
    await aba("Pedidos");
    await pagina.locator("[data-fx-tela-de-lista]:visible").waitFor();
    const pedidoPedidos = pagina.waitForRequest((pedido) => pedido.url().includes("/csv/"));
    const downloadPedidos = pagina.waitForEvent("download");
    await csv().click();
    assert.match((await pedidoPedidos).url(), /\/fx\/ven\/crm\/lista\/pedidos\/csv\//);
    await downloadPedidos;

    const achouMarcas = await pagina.evaluate(() => {
      const bloco = [...document.querySelectorAll("#fx-menu [role=group]")].find((el) => el.getAttribute("aria-label") === "Configuração");
      const item = [...(bloco?.querySelectorAll("[data-fx-item]") ?? [])].find((el) => el.textContent.includes("Produtos"));
      if (!item) return "o menu não tem Produtos em Configuração";
      item.click();
      return "";
    });
    if (achouMarcas) throw new Error(achouMarcas);
    await aba("Marcas");
    await pagina.locator("[data-fx-tela-de-lista][aria-label='Marcas']:visible").waitFor({ timeout: 20000 });
    await semCarga();
    const pedidoMarcas = pagina.waitForRequest((pedido) => pedido.url().includes("/csv/"));
    const downloadMarcas = pagina.waitForEvent("download");
    await csv().click();
    const urlMarcas = (await pedidoMarcas).url();
    assert.match(urlMarcas, /\/fx\/cad\/marcas\/csv\//, "a tela montada pela faixa não exportou a própria lista");
    assert.equal(urlMarcas.includes("produtosconfig"), false, "Marcas exportou a lista da tela de origem");
    await downloadMarcas;

    await pagina.route(/\/csv\//, (route) => route.fulfill({
      status: 500,
      contentType: "application/json",
      body: JSON.stringify({ erro: "falhou a prova" }),
    }));
    try {
      await csv().click();
      await lista().getByRole("alert").filter({ hasText: "falhou a prova" }).waitFor();
      assert.equal(await lista().getByRole("button", { name: "Filtrar", exact: true }).isEnabled(), true, "a falha travou a lista");
    } finally {
      await pagina.unroute(/\/csv\//);
    }

    assert.deepEqual(erros, []);
  });
});
