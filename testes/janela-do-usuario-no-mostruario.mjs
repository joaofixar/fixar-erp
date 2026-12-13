// A janela do usuário (ADR 0033), no desenho livre de frontend/src/desktop/livres/cad/usuario.tsx:
// o cabeçalho com quem está na sessão, o cadastro e a caixa num corpo só, gravar sem fechar, a
// recusa no campo, a pergunta antes de descartar e o Alterar senha. Sobe o mostruário numa porta
// própria, com o formulário de exemplo copiado da rota. Não precisa da Base local.
import assert from "node:assert/strict";
import { spawn } from "node:child_process";
import { existsSync } from "node:fs";
import { createServer } from "node:net";
import { homedir } from "node:os";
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
async function abrir() {
  const contexto = await navegador.newContext({ viewport: { width: 1280, height: 860 } });
  const pagina = await contexto.newPage();
  const erros = [];
  pagina.on("pageerror", (erro) => erros.push(String(erro.message)));
  pagina.on("console", (mensagem) => {
    if (mensagem.type() === "error") erros.push(mensagem.text());
  });
  await pagina.goto(base + "/?tela=usuario", { waitUntil: "load" });
  const janela = pagina.getByRole("dialog", { name: "Usuário" });
  await janela.locator("[data-fx-campo='C007_Nome'] input").waitFor();
  return { pagina, janela, erros, fechar: () => contexto.close() };
}

const campo = (janela, id) => janela.locator("[data-fx-campo='" + id + "'] :is(input, textarea)");

test("o cabeçalho é quem está na sessão, e o cadastro e a caixa vêm num corpo só", async () => {
  const { pagina, janela, erros, fechar } = await abrir();
  try {
    assert.equal(await janela.getByRole("heading", { level: 1 }).innerText(), "ANA SILVA");
    assert.match(await janela.locator("header").innerText(), /Login\s+ana/);
    // O login aparece no cabeçalho e não é campo da janela.
    assert.equal(await janela.locator("[data-fx-campo='C007_Login']").count(), 0, "o login virou campo");
    assert.equal(await janela.locator("[data-fx-campo='C007_Cnpj']").count(), 0, "a janela pede CNPJ");
    assert.deepEqual(await janela.getByRole("heading", { level: 2 }).allInnerTexts(), ["CADASTRO", "CAIXA DE E-MAIL"]);
    // O telefone é um campo só: o rótulo e, lado a lado, o DDD e o número.
    const ddd = await campo(janela, "C007_DDD_Telefone").boundingBox();
    const numero = await campo(janela, "C007_Telefone").boundingBox();
    assert.ok(Math.abs(ddd.y - numero.y) < 2 && ddd.x < numero.x, "o DDD não ficou ao lado do número");
    assert.equal(await janela.locator("label", { hasText: /^Telefone/ }).count(), 1);
    // Um fechar só: o do cabeçalho.
    assert.equal(await janela.getByRole("button", { name: "Fechar" }).count(), 1);
    // O foco começa no primeiro campo editável.
    assert.equal(await pagina.evaluate(() => document.activeElement?.closest("[data-fx-campo]")?.getAttribute("data-fx-campo")), "C007_Nome");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("gravar pelo atalho não fecha, confirma e traz o nome novo ao cabeçalho", async () => {
  const { pagina, janela, fechar } = await abrir();
  try {
    await campo(janela, "C007_Nome").fill("Ana Souza");
    await pagina.keyboard.press("Control+s");
    await janela.getByRole("status").filter({ hasText: /Gravado às/ }).waitFor();
    assert.equal(await janela.count(), 1, "gravar fechou a janela");
    await janela.getByRole("heading", { level: 1, name: "ANA SOUZA" }).waitFor();
  } finally {
    await fechar();
  }
});

test("a recusa do servidor fica no campo, e o foco vai para o primeiro errado", async () => {
  const { pagina, janela, fechar } = await abrir();
  try {
    await campo(janela, "C007_Cpf").fill("123");
    await campo(janela, "C007_Nome").fill("");
    await janela.getByRole("button", { name: /Gravar/ }).click();
    await janela.getByText("Preencha o campo.").waitFor();
    await janela.getByText("O CPF tem 11 números: 000.000.000-00.").waitFor();
    assert.equal(await pagina.evaluate(() => document.activeElement?.closest("[data-fx-campo]")?.getAttribute("data-fx-campo")), "C007_Nome");
    // Trocar o e-mail sem a senha da caixa: a recusa vai para a senha.
    await campo(janela, "C007_Nome").fill("Ana");
    await campo(janela, "C007_Cpf").fill("");
    await campo(janela, "C007_Email").fill("nova@fixar.com.br");
    await janela.getByRole("button", { name: /Gravar/ }).click();
    await janela.getByText("Informe a senha da caixa de e-mail.").waitFor();
    assert.equal(await pagina.evaluate(() => document.activeElement?.closest("[data-fx-campo]")?.getAttribute("data-fx-campo")), "C007_Email_SMTP_Senha");
  } finally {
    await fechar();
  }
});

test("com alteração pendente, Alterar senha espera, e Esc e Fechar perguntam antes", async () => {
  const { pagina, janela, fechar } = await abrir();
  try {
    await campo(janela, "C007_Numero").fill("121");
    assert.equal(await janela.getByRole("button", { name: "Alterar senha" }).isDisabled(), true, "o comando não esperou gravar ou descartar");
    await pagina.keyboard.press("Escape");
    await janela.getByText("Há alterações não gravadas.").waitFor();
    await janela.getByRole("button", { name: "Continuar editando" }).click();
    assert.equal(await campo(janela, "C007_Numero").inputValue(), "121", "continuar perdeu o digitado");
    await janela.getByRole("button", { name: "Fechar" }).click();
    await janela.getByRole("button", { name: "Descartar e fechar" }).click();
    await pagina.locator("[data-fx-janela-fechada]").waitFor();
  } finally {
    await fechar();
  }
});

test("sem alteração pendente, Esc fecha na hora", async () => {
  const { pagina, fechar } = await abrir();
  try {
    await pagina.keyboard.press("Escape");
    await pagina.locator("[data-fx-janela-fechada]").waitFor();
  } finally {
    await fechar();
  }
});

test("Alterar senha troca a senha de entrada numa janela própria, e o Esc fecha só ela", async () => {
  const { pagina, janela, fechar } = await abrir();
  try {
    await janela.getByRole("button", { name: "Alterar senha" }).click();
    const comando = pagina.getByRole("dialog", { name: "Alterar senha" });
    await comando.waitFor();
    await pagina.keyboard.press("Escape");
    await comando.waitFor({ state: "detached" });
    assert.equal(await janela.count(), 1, "o Esc da senha fechou a janela do usuário");
    await janela.getByRole("button", { name: "Alterar senha" }).click();
    // Senha obrigatória não tem "em branco, mantém o gravado": em branco, o servidor recusa.
    assert.equal(await comando.getByText("Em branco, mantém o gravado.").count(), 0, "a troca de senha promete manter o gravado");
    await comando.getByRole("textbox", { name: "Senha atual", exact: true }).fill("Errada1x");
    await comando.getByRole("textbox", { name: "Nova senha", exact: true }).fill("NovaSenha9");
    await comando.getByRole("textbox", { name: "Confirme a nova senha", exact: true }).fill("NovaSenha9");
    await comando.getByRole("button", { name: "Continuar" }).click();
    await comando.getByText("A senha atual informada não confere.").waitFor();
  } finally {
    await fechar();
  }
});

test("a releitura depois de gravar não tira o foco da janela que a pessoa já abriu", async () => {
  const { pagina, janela, fechar } = await abrir();
  try {
    await campo(janela, "C007_Complemento").fill("SALA 2");
    await pagina.keyboard.press("Control+s");
    // Gravou e a releitura ainda não chegou: a pessoa já vai para a senha.
    await janela.getByRole("status").filter({ hasText: /Gravado às/ }).waitFor();
    await janela.getByRole("button", { name: "Alterar senha" }).click();
    const comando = pagina.getByRole("dialog", { name: "Alterar senha" });
    await comando.waitFor();
    await pagina.waitForTimeout(900);
    assert.equal(
      await comando.evaluate((no) => no.contains(document.activeElement)),
      true,
      "a releitura levou o foco para trás da janela da senha",
    );
    await pagina.keyboard.press("Escape");
    await comando.waitFor({ state: "detached" });
    assert.equal(await janela.count(), 1, "o Esc da senha fechou a janela do usuário");
  } finally {
    await fechar();
  }
});
