// A porta do dia a dia, no navegador, contra a base já no ar.
// Entra, recusa, mostra a senha, pede a empresa quando há mais de uma, esquece a senha,
// sai e volta, e manda a transação de autorização que veio no endereço.
import assert from "node:assert/strict";
import { execFileSync } from "node:child_process";
import { existsSync } from "node:fs";
import { join } from "node:path";
import { fileURLToPath } from "node:url";
import { carregarPlaywright } from "./apoio/dependencias.mjs";

const base = process.env.BASE_URL || "http://127.0.0.1:8080";
const usuario = process.env.USUARIO_LOCAL || "fixar";
const senha = process.env.SENHA_LOCAL || "fixar-local";
const raiz = join(fileURLToPath(new URL(".", import.meta.url)), "..");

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

function sql(comando) {
  return execFileSync(
    "docker",
    ["compose", "exec", "-T", "db", "mariadb", "-ufixar", "-pfixar", "fixar", "-N", "-B", "-e", comando],
    { encoding: "utf8", cwd: raiz, env: { ...process.env, MSYS_NO_PATHCONV: "1" } },
  ).trim();
}

const empresasDoUsuario = () =>
  sql(
    "SELECT C004_Id, C004_Nome_Empresa FROM C007"
      + " JOIN C019 ON C019_C007_Id = C007_Id"
      + " JOIN C004 ON C004_Id = C019_C004_Id"
      + " WHERE C007_Login = '" + usuario + "' AND C007_Ativo = 'S' AND C004_Flag_Ativo = 'S'"
      + " ORDER BY C004_Ordem_Empresa, C004_Id",
  );

let empresaExtra = 0;
function garantirDuasEmpresas() {
  const linhas = empresasDoUsuario().split("\n").filter(Boolean);
  if (linhas.length > 1) return linhas.length;
  const usuarioId = sql("SELECT C007_Id FROM C007 WHERE C007_Login = '" + usuario + "' LIMIT 1");
  const perfil = sql(
    "SELECT C019_C021_Id FROM C019 JOIN C007 ON C007_Id = C019_C007_Id"
      + " WHERE C007_Login = '" + usuario + "' LIMIT 1",
  );
  if (!/^\d+$/.test(usuarioId) || !/^\d+$/.test(perfil)) {
    throw new Error("não há usuário ou perfil para a segunda empresa");
  }
  sql(
    "INSERT INTO C004 (C004_Nome_Empresa, C004_Nome_Abreviado, C004_Flag_Ativo, C004_Ordem_Empresa,"
      + " C004_Conta_Clientes, C004_Cojnta_Fornecedores, C004_Conta_Frete, C004_Logo_Etiqueta)"
      + " VALUES ('Empresa do percurso', 'Percurso', 'S', 9, 0, 0, 0, '')",
  );
  empresaExtra = Number(
    sql("SELECT C004_Id FROM C004 WHERE C004_Nome_Empresa = 'Empresa do percurso' ORDER BY C004_Id DESC LIMIT 1"),
  );
  if (!empresaExtra) throw new Error("a segunda empresa não foi criada");
  sql(
    "INSERT INTO C019 (C019_C007_Id, C019_C004_Id, C019_C021_Id, C019_Ordem_Empresa)"
      + " VALUES (" + usuarioId + ", " + empresaExtra + ", " + perfil + ", 0)",
  );
  return 2;
}

function recolherLigacao() {
  if (empresaExtra > 0) {
    sql("DELETE FROM C004 WHERE C004_Id = " + empresaExtra);
    empresaExtra = 0;
  }
}

const { chromium } = carregarPlaywright();
const navegador = await chromium.launch({
  executablePath: chrome(),
  headless: true,
  args: ["--disable-gpu", "--disable-dev-shm-usage"],
});
const contexto = await navegador.newContext({ viewport: { width: 1440, height: 900 } });
const pagina = await contexto.newPage();
pagina.setDefaultTimeout(20000);

try {
  await pagina.goto(base + "/login/", { waitUntil: "domcontentloaded" });
  await pagina.getByRole("heading", { name: "Entrar" }).waitFor();
  assert.equal(await pagina.locator("a").count(), 0, "a porta tem link");
  assert.equal(await pagina.getByText("Conectar").count(), 0, "a porta oferece conectar");
  const senhaCampo = pagina.locator("#login-password");
  assert.equal(await senhaCampo.getAttribute("type"), "password");
  await pagina.locator("#ver-senha").click();
  assert.equal(await senhaCampo.getAttribute("type"), "text", "a senha não pôde ser exibida");
  await pagina.locator("#ver-senha").click();
  assert.equal(await senhaCampo.getAttribute("type"), "password");

  await pagina.locator("#login-user").fill(usuario);
  await senhaCampo.fill("senha-que-nao-e");
  await pagina.locator("#form-login button[type=submit]").click();
  await pagina.locator("#login-erro").waitFor();
  assert.match(await pagina.locator("#login-erro").innerText(), /Login ou senha inválidos/);
  assert.equal(await pagina.locator("#login-user").inputValue(), usuario);
  assert.equal(await pagina.getByLabel("Empresa").count(), 0, "uma recusa de senha pediu a empresa");

  await pagina.getByRole("button", { name: "Esqueceu a senha?" }).click();
  await pagina.locator("#esqueci-login").fill("login-que-nao-existe");
  await pagina.getByRole("button", { name: "Enviar" }).click();
  await pagina.getByText("Login inválido").waitFor();

  const quantas = empresasDoUsuario().split("\n").filter(Boolean).length;
  if (quantas < 2) {
    await pagina.goto(base + "/login/", { waitUntil: "domcontentloaded" });
    await pagina.locator("#login-user").fill(usuario);
    await pagina.locator("#login-password").fill(senha);
    await pagina.locator("#form-login button[type=submit]").click();
    await pagina.locator("#fx-shell").waitFor({ timeout: 45000 });
    assert.equal(await pagina.getByLabel("Empresa").count(), 0, "uma empresa pediu a escolha");
    await pagina.locator("[data-fx-avatar]").click();
    await pagina.locator("[data-fx-sair]").click();
    await pagina.getByRole("heading", { name: "Entrar" }).waitFor();
    garantirDuasEmpresas();
  }
  await pagina.goto(base + "/login/", { waitUntil: "domcontentloaded" });
  await pagina.locator("#login-user").fill(usuario);
  await pagina.locator("#login-password").fill(senha);
  await pagina.locator("#form-login button[type=submit]").click();
  const empresa = pagina.getByRole("combobox", { name: "Empresa" });
  await empresa.waitFor();
  assert.equal(await pagina.locator("#fx-shell").count(), 0, "mais de uma empresa entrou sem escolher");
  await pagina.locator("#form-login button[type=submit]").click();
  await pagina.getByText("Selecione a empresa.").waitFor();
  await empresa.click();
  await pagina.getByRole("option").first().click();

  const transacao = "abcdefghijklmnopqrst";
  let enviouTransacao = false;
  await pagina.route("**/fx/entrar.php", async (rota) => {
    const corpo = rota.request().postDataJSON();
    if (corpo && corpo.transacao === transacao) enviouTransacao = true;
    await rota.continue();
  });
  await pagina.goto(base + "/login/?mcp_oauth_tx=" + transacao, { waitUntil: "domcontentloaded" });
  await pagina.locator("#login-user").fill(usuario);
  await pagina.locator("#login-password").fill(senha);
  await pagina.locator("#form-login button[type=submit]").click();
  await pagina.getByRole("combobox", { name: "Empresa" }).waitFor();
  assert.equal(enviouTransacao, true, "a transação do endereço não foi com a entrada");
  await pagina.getByRole("combobox", { name: "Empresa" }).click();
  await pagina.getByRole("option").first().click();
  await pagina.locator("#form-login button[type=submit]").click();
  await pagina.locator("#fx-shell").waitFor({ timeout: 45000 });
  assert.match(pagina.url(), /^https?:\/\/[^/]+\/(?:\?.*)?$/, "sem o cookie da autorização, entrar não abriu o shell");
  await pagina.unroute("**/fx/entrar.php");

  await pagina.locator("[data-fx-avatar]").click();
  await pagina.locator("[data-fx-sair]").click();
  await pagina.getByRole("heading", { name: "Entrar" }).waitFor();
  assert.match(pagina.url(), /\/login\/?/);

  const semSessao = await contexto.newPage();
  await semSessao.goto(base + "/", { waitUntil: "domcontentloaded" });
  await semSessao.getByRole("heading", { name: "Entrar" }).waitFor();
  assert.match(semSessao.url(), /\/login\/?/, "a sessão vencida não voltou para a porta");
  await semSessao.close();
} finally {
  recolherLigacao();
  await navegador.close();
}

console.log("A porta React pede a entrada e volta para ela.");
