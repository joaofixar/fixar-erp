// Clientes e Fornecedores no desktop, no navegador, contra a Base local já no ar: as duas
// telas sobre a D024, a ficha em aba, a inclusão pelo teclado, o CNPJ que já existe no mesmo
// papel, no outro papel e inativo, e a alteração não gravada.
// Grava só na Base local e só registros com a razão social começada por PROVA FX, que saem
// antes e depois. A auditoria (T162) das gravações fica.
import assert from "node:assert/strict";
import { execFileSync } from "node:child_process";
import { existsSync } from "node:fs";
import { join } from "node:path";
import { after, before, test } from "node:test";
import { fileURLToPath } from "node:url";
import { carregarPlaywright } from "./apoio/dependencias.mjs";

const base = process.env.BASE_URL || "http://127.0.0.1:8080";
const usuario = process.env.USUARIO_LOCAL || "fixar";
const senha = process.env.SENHA_LOCAL || "fixar-local";
const raiz = join(fileURLToPath(new URL(".", import.meta.url)), "..");
const capturas = process.env.CAPTURAS || "";

// CNPJs de exemplo, com dígito verificador certo.
const CNPJ = { digitos: "11444777000161", escrito: "11.444.777/0001-61" };
// A gravação guarda o documento sem pontuação (Formulario\Gravacao, ticket 06); a base tem os dois.
const DO_CNPJ = "D024_Cnpj IN ('" + CNPJ.digitos + "', '" + CNPJ.escrito + "')";
const RAZAO = "PROVA FX TECLADO LTDA";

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

function limpar() {
  banco("DELETE FROM D024 WHERE D024_Nome_Empresa LIKE 'PROVA FX %'");
}

// O perfil da Base local libera todas as C029, até as que desabilitam as abas Cadastros, Fiscal,
// Comercial e Financeiro (231, 234, 235 e 236; prog/cad/cad001/form.php:79-95): com elas a ficha
// nasce só para leitura. O teste as tira do perfil do usuário e as devolve no fim.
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

let navegador;
let pagina;
const erros = [];

before(async () => {
  const { hostname } = new URL(base);
  if (hostname !== "127.0.0.1" && hostname !== "localhost") {
    throw new Error("Este teste grava. Só roda contra a Base local, e a base informada é " + base + ".");
  }
  limpar();
  const ocupado = banco("SELECT COUNT(*) FROM D024 WHERE " + DO_CNPJ);
  if (ocupado !== "0") throw new Error("O CNPJ de prova " + CNPJ.escrito + " já está na D024 da Base local.");
  tirarTravas();

  navegador = await carregarPlaywright().chromium.launch({
    executablePath: chrome(),
    headless: true,
    args: ["--disable-gpu"],
  });
  const contexto = await navegador.newContext({ viewport: { width: 1440, height: 900 } });
  pagina = await contexto.newPage();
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
  devolverTravas();
});

const lista = () => pagina.locator("[data-fx-tela-de-lista]:visible");
const ficha = () => pagina.locator("[data-fx-ficha-aberta]:visible");
const campo = (id) => ficha().locator("[data-fx-campo='" + id + "']");
const entrada = (id) => campo(id).locator("input").first();
const abas = () => pagina.locator("#fx-faixa [data-fx-aba]").allTextContents().then((nomes) => nomes.map((nome) => nome.trim()));
const selos = () => ficha().locator("[data-fx-selo]").allTextContents();
const secoes = () => ficha().getByRole("tab").allTextContents();
const comFoco = () =>
  pagina.evaluate(() => {
    const el = document.activeElement;
    if (el?.closest("[data-fx-campo]")) return "campo " + el.closest("[data-fx-campo]").getAttribute("data-fx-campo");
    if (el?.closest("[data-fx-tela-de-lista] tbody tr")) return "linha " + el.closest("tr").textContent;
    return el ? el.tagName : "";
  });

// Espera a condição em vez de dormir: a resposta do servidor não tem hora marcada.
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

// Quanto do elemento passa do fim da área do desktop, em px. Zero = cabe inteiro.
async function sobraAbaixo(local) {
  const fim = await local.evaluate((el) => el.getBoundingClientRect().bottom);
  const area = await pagina.locator("#fx-area").evaluate((el) => el.getBoundingClientRect().bottom);
  return Math.max(0, Math.round(fim - area));
}

async function semCarga() {
  await ate(async () => (await lista().locator("[aria-busy='true']").count()) === 0, "a lista não terminou de carregar");
}

async function foto(nome) {
  if (!capturas) return;
  await pagina.waitForTimeout(300);
  await pagina.screenshot({ path: join(capturas, nome + ".png") });
}

async function menu(nome) {
  await pagina.evaluate((texto) => {
    const item = [...document.querySelectorAll("#fx-menu [data-fx-item]")].find((el) => el.textContent.trim() === texto);
    if (!item) throw new Error("o menu não tem " + texto);
    item.click();
  }, nome);
  await pagina.locator("[data-fx-tela-de-lista][aria-label='" + nome + "']:visible").waitFor({ timeout: 20000 });
  await semCarga();
}

async function incluir() {
  await pagina.keyboard.press("Alt+i");
  await ficha().waitFor({ timeout: 20000 });
  await ate(async () => (await comFoco()) === "campo D024_Flag_Pessoa_Fisica_Juridica", "a inclusão não abriu com o foco em Pessoa");
}

// Sair do campo confere o documento no servidor; devolve o que o servidor respondeu.
async function informarCnpj() {
  await entrada("D024_Cnpj").fill(CNPJ.digitos);
  const resposta = pagina.waitForResponse((r) => r.url().includes("/consulta/documento/"));
  await pagina.keyboard.press("Tab");
  return (await resposta).json();
}

test("clientes e fornecedores no desktop", async (t) => {
  await t.test("a inclusão vazia mostra o erro no campo, conta na seção e leva o foco ao primeiro", async () => {
    await menu("Clientes");
    assert.deepEqual(await abas(), ["Clientes"]);
    assert.equal(await sobraAbaixo(lista().getByRole("status")), 0, "a contagem de registros fica fora da área visível");
    await incluir();
    assert.deepEqual(await abas(), ["Clientes", "Novo cliente"], "a ficha abre em aba própria");
    assert.deepEqual(await secoes(), ["Cadastro", "Comercial", "Financeiro", "Fiscal"]);
    assert.equal(await sobraAbaixo(ficha()), 0, "a ficha passa do fim da área visível");
    const acoes = await ficha().locator("header").getByRole("group", { name: "Ações" }).getByRole("button").allTextContents();
    assert.deepEqual(acoes.map((texto) => texto.match(/^[\p{L} ]+/u)?.[0].trim()), ["Fechar", "Gravar"], "as ações ficam no cabeçalho, com o Gravar por último");

    await pagina.keyboard.press("Control+s");
    await ate(async () => (await comFoco()) === "campo D024_Nome_Empresa", "o foco não foi ao primeiro campo com erro");
    const cadastro = ficha().getByRole("tab", { name: /Cadastro/ });
    assert.match(await cadastro.locator("[aria-label$='com erro']").getAttribute("aria-label"), /^\d+ campos com erro$/);
    assert.ok(await campo("D024_Nome_Empresa").locator("[data-slot='field-error']").count(), "o erro fica no campo");
    assert.equal(banco("SELECT COUNT(*) FROM D024 WHERE D024_Nome_Empresa LIKE 'PROVA FX %'"), "0");
    await foto("1-inclusao-vazia");
  });

  await t.test("o cliente se cadastra pelo teclado, com máscara e cidade pela UF", async () => {
    assert.deepEqual(await informarCnpj(), { tom: "ok" }, "o CNPJ novo está livre");
    assert.equal(await entrada("D024_Cnpj").inputValue(), CNPJ.escrito, "a máscara escreve o CNPJ");
    await pagina.keyboard.type("prova fx teclado ltda");
    await pagina.keyboard.press("Tab");
    await pagina.keyboard.type("prova fx");
    assert.equal(await comFoco(), "campo D024_Nome_Fantasia", "o Tab segue a ordem dos campos");

    await entrada("D024_Bairro").fill("centro");
    assert.match(await entrada("D024_D020_Id").getAttribute("placeholder"), /Escolha UF primeiro/);
    await campo("D024_D018_Id").locator("button").click();
    const cidades = pagina.waitForResponse((r) => r.url().includes("/form/opcoes/"));
    await pagina.getByRole("option", { name: "SC", exact: true }).click();
    await cidades;
    await ate(async () => !(await entrada("D024_D020_Id").getAttribute("placeholder"))?.includes("primeiro"), "a cidade não liberou depois da UF");
    await entrada("D024_D020_Id").click();
    await pagina.keyboard.type("joinv");
    await ate(async () => (await pagina.getByRole("option").allTextContents()).join("|") === "JOINVILLE", "a procura não ficou só com JOINVILLE");
    await foto("2-cidade-pela-uf");
    await pagina.keyboard.press("Enter");
    assert.equal(await entrada("D024_D020_Id").inputValue(), "JOINVILLE");
    await entrada("D024_DDD_Telefone_1").fill("47");
    await entrada("D024_Telefone_1").fill("34331000");
    assert.equal(await entrada("D024_Telefone_1").inputValue(), "3433-1000");

    await pagina.keyboard.press("Control+s");
    await ate(async () => (await ficha().getByRole("status").allTextContents()).some((texto) => /^Gravado às \d\d:\d\d$/.test(texto.trim())), "a ficha não disse que gravou");
    await ate(async () => (await abas()).join("|") === "Clientes|" + RAZAO, "a aba não ganhou o nome do registro");
    assert.deepEqual(await selos(), ["Cliente", "Pré-cadastro"]);
    assert.equal(await comFoco(), "campo D024_Telefone_1", "o foco volta ao campo em que estava");
    assert.equal(await entrada("D024_DDD_Celular").inputValue(), "", "o DDD não preenchido abre vazio, não 0");
    assert.equal(
      banco("SELECT CONCAT_WS('|', D024_Flag_Cliente, D024_Flag_Fornecedor, D024_Cnpj, D024_Nome_Fantasia) FROM D024 WHERE D024_Nome_Empresa = '" + RAZAO + "'"),
      "S|N|" + CNPJ.digitos + "|PROVA FX",
    );
    await foto("3-gravado");
  });

  await t.test("a alteração não gravada segura o fechamento da aba", async () => {
    await entrada("D024_Nome_Fantasia").fill("prova fx mudou");
    await pagina.locator("#fx-faixa [data-fx-fechar]").last().click();
    await ficha().getByRole("alert").filter({ hasText: "Há alterações não gravadas." }).waitFor();
    assert.deepEqual(await abas(), ["Clientes", RAZAO], "a aba continua aberta");
    await foto("4-pergunta");

    await pagina.getByRole("button", { name: "Descartar e fechar" }).click();
    await ate(async () => (await abas()).length === 1, "a ficha não fechou");
    const linha = lista().locator("tbody tr").filter({ hasText: RAZAO });
    await linha.waitFor();
    await ate(async () => (await comFoco()).startsWith("linha "), "o foco não voltou para a grade");
    assert.match(await linha.textContent(), /JOINVILLE/, "a lista já mostra o registro gravado");
    assert.equal(banco("SELECT D024_Nome_Fantasia FROM D024 WHERE D024_Nome_Empresa = '" + RAZAO + "'"), "PROVA FX", "o descarte não gravou");
    await foto("5-lista");
  });

  await t.test("o duplo clique na linha abre uma ficha só", async () => {
    await lista().locator("tbody tr").filter({ hasText: RAZAO }).dblclick();
    await ficha().waitFor({ timeout: 20000 });
    assert.deepEqual(await abas(), ["Clientes", RAZAO], "o segundo clique abriu outra ficha do mesmo registro");

    await ficha().getByRole("button", { name: /^Fechar/ }).click();
    await ate(async () => (await abas()).length === 1, "a ficha não fechou");
    await ate(async () => (await comFoco()).startsWith("linha "), "o foco não voltou para a grade");
  });

  await t.test("o CNPJ que já é cliente não vira segundo cliente", async () => {
    await incluir();
    assert.equal((await informarCnpj()).tom, "erro");
    await campo("D024_Cnpj").locator("[data-fx-conferencia='erro']").waitFor();
    assert.ok(await campo("D024_Cnpj").locator("[data-slot='field-error']").count(), "o erro fica no campo");
    await foto("6-ja-e-cliente");
    await campo("D024_Cnpj").getByRole("button", { name: "Abrir cadastro" }).click();
    // O cadastro que já existe abre na aba dele; a inclusão fica onde estava, sem perder o digitado.
    await ate(async () => (await abas()).join("|") === "Clientes|Novo cliente|" + RAZAO, "o atalho não abriu o cadastro que já existe");
    assert.equal(banco("SELECT COUNT(*) FROM D024 WHERE " + DO_CNPJ), "1");
    await ficha().getByRole("button", { name: "Fechar" }).click();
    await ate(async () => (await abas()).join("|") === "Clientes|Novo cliente", "a ficha do cadastro não fechou");
    await ficha().getByRole("button", { name: "Fechar" }).click();
    await pagina.getByRole("button", { name: "Descartar e fechar" }).click();
    await ate(async () => (await abas()).length === 1, "a inclusão não fechou");
  });

  await t.test("em fornecedores, quem só é cliente vira também fornecedor no mesmo registro", async () => {
    await menu("Fornecedores");
    assert.equal(await lista().locator("tbody tr").filter({ hasText: RAZAO }).count(), 0, "o cliente não aparece em fornecedores");
    await incluir();
    assert.equal((await informarCnpj()).tom, "atencao");
    assert.match(await campo("D024_Cnpj").locator("[data-fx-conferencia='atencao']").textContent(), new RegExp("Já cadastrado como cliente: " + RAZAO));
    await foto("7-so-cliente");

    await pagina.getByRole("button", { name: "Tornar também fornecedor" }).click();
    await ate(async () => (await abas()).includes(RAZAO), "a ficha não virou a do registro");
    await ate(async () => (await selos()).includes("Fornecedor"), "o registro não ganhou o papel de fornecedor");
    assert.deepEqual(await secoes(), ["Cadastro", "Financeiro", "Fiscal"], "fornecedor não tem a seção Comercial");
    assert.equal(
      banco("SELECT CONCAT_WS('|', COUNT(*), MAX(D024_Flag_Cliente), MAX(D024_Flag_Fornecedor)) FROM D024 WHERE " + DO_CNPJ),
      "1|S|S",
    );
    await foto("8-tambem-fornecedor");
  });

  await t.test("o inativo sai da lista e o CNPJ dele oferece reativar", async () => {
    await ficha().getByRole("tab", { name: "Financeiro" }).click();
    await campo("D024_Flag_Ativo").locator("button").click();
    await pagina.getByRole("option", { name: "Não", exact: true }).click();
    await pagina.keyboard.press("Control+s");
    await ate(async () => (await selos()).includes("Inativo"), "a ficha não mostrou o registro inativo");
    await ficha().getByRole("button", { name: "Fechar" }).click();
    await ate(async () => (await abas()).length === 2, "a ficha não fechou");
    await semCarga();
    assert.equal(await lista().locator("tbody tr").filter({ hasText: RAZAO }).count(), 0, "o inativo não aparece na lista");

    await incluir();
    await informarCnpj();
    await campo("D024_Cnpj").getByRole("button", { name: "Reativar como fornecedor" }).waitFor();
    await foto("9-inativo");
    await campo("D024_Cnpj").getByRole("button", { name: "Reativar como fornecedor" }).click();
    await ate(async () => (await abas()).includes(RAZAO), "a ficha não virou a do registro");
    await ate(async () => !(await selos()).includes("Inativo") && (await selos()).includes("Fornecedor"), "o registro não voltou a ficar ativo");
    assert.equal(banco("SELECT CONCAT_WS('|', COUNT(*), MAX(D024_Flag_Ativo)) FROM D024 WHERE " + DO_CNPJ), "1|S");
    await foto("10-reativado");
  });

  await t.test("juntar passa o cadastro da ficha para o código que fica e apaga o antigo", async () => {
    const QUE_FICA = "PROVA FX JUNTAR LTDA";
    banco(
      "INSERT INTO D024 (D024_Nome_Empresa, D024_Flag_Cliente, D024_Flag_Fornecedor, D024_Flag_Ativo, D024_Flag_Pre_Cadastro) " +
        "VALUES ('" + QUE_FICA + "', 'S', 'S', 'S', 'S')",
    );
    const antigo = banco("SELECT D024_Id FROM D024 WHERE D024_Nome_Empresa = '" + RAZAO + "'");
    const fica = banco("SELECT D024_Id FROM D024 WHERE D024_Nome_Empresa = '" + QUE_FICA + "'");

    await ficha().getByRole("button", { name: "Juntar a outro cadastro" }).click();
    const janela = pagina.getByRole("dialog", { name: "Juntar a outro cadastro" });
    await janela.locator("input[name='D024_Id_Novo']").fill(antigo);
    await janela.getByRole("button", { name: "Continuar" }).click();
    await janela.locator("[data-slot='field-error']").filter({ hasText: "Os códigos não podem ser o mesmo." }).waitFor();

    await janela.locator("input[name='D024_Id_Novo']").fill(fica);
    await janela.getByRole("button", { name: "Continuar" }).click();
    await janela.getByText("Juntar " + RAZAO + " (" + antigo + ") em " + QUE_FICA + " (" + fica + ")?", { exact: false }).waitFor();
    assert.equal(banco("SELECT COUNT(*) FROM D024 WHERE D024_Id = " + antigo), "1", "perguntar não grava");
    await foto("11-juntar-pergunta");

    await janela.getByRole("button", { name: "Confirmar" }).click();
    await ate(async () => (await abas()).includes(QUE_FICA), "a ficha não virou a do cadastro que fica");
    assert.equal(banco("SELECT COUNT(*) FROM D024 WHERE D024_Id = " + antigo), "0", "o antigo foi apagado");
    await foto("12-juntado");
  });

  assert.deepEqual(erros, [], "a página lançou erro");
});
