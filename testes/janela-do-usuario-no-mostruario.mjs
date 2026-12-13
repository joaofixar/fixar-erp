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
import { crc32, deflateSync } from "node:zlib";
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

// O avatar (ADR 0032): Trocar e Remover no cabeçalho, cada um grava na hora. A imagem escolhida
// passa pelo tipo e pelo tamanho antes de tudo; o recorte é um quadrado, e confirmar envia o
// WebP de 256 px que o canvas do navegador desenhou.

// Um PNG de verdade, de uma cor só, sem biblioteca: assinatura, IHDR, IDAT e IEND.
function png(largura, altura) {
  const bloco = (tipo, dados) => {
    const tamanho = Buffer.alloc(4);
    tamanho.writeUInt32BE(dados.length);
    const corpo = Buffer.concat([Buffer.from(tipo, "ascii"), dados]);
    const verificacao = Buffer.alloc(4);
    verificacao.writeUInt32BE(crc32(corpo));
    return Buffer.concat([tamanho, corpo, verificacao]);
  };
  const cabecalho = Buffer.alloc(13);
  cabecalho.writeUInt32BE(largura, 0);
  cabecalho.writeUInt32BE(altura, 4);
  cabecalho.set([8, 2, 0, 0, 0], 8);
  const linha = Buffer.concat([Buffer.from([0]), Buffer.alloc(largura * 3, 0x3a)]);
  const pixels = deflateSync(Buffer.concat(Array.from({ length: altura }, () => linha)));
  return Buffer.concat([Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]), bloco("IHDR", cabecalho), bloco("IDAT", pixels), bloco("IEND", Buffer.alloc(0))]);
}

const avatar = (janela) => janela.locator("[data-fx-avatar-da-janela]");
const escolher = (janela, arquivo) => janela.locator("[data-fx-avatar-arquivo]").setInputFiles(arquivo);
const recebidos = (pagina) => pagina.evaluate(() => (window.fxAvataresRecebidos ?? []).length);

test("sem avatar, a inicial do login; Trocar e Remover ficam no cabeçalho, fora do rodapé", async () => {
  const { janela, erros, fechar } = await abrir();
  try {
    assert.equal((await avatar(janela).innerText()).trim().toUpperCase(), "A");
    assert.equal(await avatar(janela).locator("img").count(), 0);
    assert.equal(await janela.locator("header").getByRole("button", { name: "Trocar avatar" }).count(), 1);
    // Sem imagem, o Remover fica visível e desabilitado (CODING_STANDARDS.md, Frontend).
    assert.equal(await janela.getByRole("button", { name: "Remover avatar" }).isDisabled(), true, "Remover sem imagem");
    const doRodape = (await janela.locator("footer").getByRole("button").allInnerTexts()).map((texto) => texto.trim());
    assert.ok(doRodape.includes("Alterar senha") && !doRodape.some((texto) => texto.includes("avatar")), "o avatar foi para o rodapé: " + doRodape.join(", "));
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("outro tipo, ou mais de 2 MB, é recusado antes do recorte e de qualquer envio", async () => {
  const { pagina, janela, fechar } = await abrir();
  try {
    await escolher(janela, { name: "a.gif", mimeType: "image/gif", buffer: Buffer.from("GIF89a") });
    await janela.getByRole("alert").filter({ hasText: "Escolha uma imagem JPEG, PNG ou WebP de até 2 MB." }).waitFor();
    await escolher(janela, { name: "grande.png", mimeType: "image/png", buffer: Buffer.concat([png(4, 4), Buffer.alloc(2 * 1024 * 1024)]) });
    await janela.getByRole("alert").filter({ hasText: "até 2 MB" }).waitFor();
    assert.equal(await pagina.getByRole("dialog", { name: "Recortar avatar" }).count(), 0, "abriu o recorte");
    assert.equal(await recebidos(pagina), 0);
  } finally {
    await fechar();
  }
});

test("cancelar o recorte não envia; confirmar grava o WebP de 256 px e a imagem aparece", async () => {
  const { pagina, janela, erros, fechar } = await abrir();
  try {
    await escolher(janela, { name: "foto.png", mimeType: "image/png", buffer: png(300, 200) });
    const recorte = pagina.getByRole("dialog", { name: "Recortar avatar" });
    await recorte.waitFor();
    await recorte.getByRole("button", { name: "Cancelar" }).click();
    await recorte.waitFor({ state: "detached" });
    assert.equal(await recebidos(pagina), 0, "cancelar enviou");

    await escolher(janela, { name: "foto.png", mimeType: "image/png", buffer: png(300, 200) });
    await recorte.waitFor();
    // O teclado enquadra: + aproxima, e a seta anda.
    const zoom = recorte.getByRole("slider", { name: "Zoom" });
    await recorte.getByRole("group", { name: "Enquadramento" }).focus();
    await pagina.keyboard.press("+");
    await pagina.keyboard.press("ArrowRight");
    assert.ok(Number(await zoom.inputValue()) > 1, "o + não aproximou");
    await recorte.getByRole("button", { name: "Confirmar" }).click();
    await recorte.waitFor({ state: "detached" });
    const enviado = await pagina.evaluate(async () => {
      const arquivo = window.fxAvataresRecebidos[0];
      const imagem = await createImageBitmap(arquivo);
      return { nome: arquivo.name, tipo: arquivo.type, largura: imagem.width, altura: imagem.height };
    });
    assert.deepEqual(enviado, { nome: "avatar.webp", tipo: "image/webp", largura: 256, altura: 256 });
    await janela.getByRole("status").filter({ hasText: "Avatar gravado." }).waitFor();
    await avatar(janela).locator("img").waitFor();
    assert.equal(await janela.getByRole("button", { name: "Remover avatar" }).isEnabled(), true, "Remover não habilitou com a imagem");
    assert.deepEqual(erros, []);
  } finally {
    await fechar();
  }
});

test("se o envio falha, a imagem anterior fica e a janela diz que não gravou; remover volta a inicial", async () => {
  const { pagina, janela, fechar } = await abrir();
  try {
    await escolher(janela, { name: "foto.png", mimeType: "image/png", buffer: png(64, 64) });
    const recorte = pagina.getByRole("dialog", { name: "Recortar avatar" });
    await recorte.getByRole("button", { name: "Confirmar" }).click();
    await recorte.waitFor({ state: "detached" });
    const anterior = await avatar(janela).locator("img").getAttribute("src");

    await pagina.evaluate(() => (window.fxAvatarFalha = true));
    await escolher(janela, { name: "outra.png", mimeType: "image/png", buffer: png(80, 120) });
    await recorte.getByRole("button", { name: "Confirmar" }).click();
    await recorte.getByText("O avatar não foi gravado. A imagem anterior continua.").waitFor();
    await recorte.getByRole("button", { name: "Cancelar" }).click();
    assert.equal(await avatar(janela).locator("img").getAttribute("src"), anterior, "a imagem anterior saiu");

    await janela.getByRole("button", { name: "Remover avatar" }).click();
    await janela.getByRole("status").filter({ hasText: "Avatar removido." }).waitFor();
    await avatar(janela).locator("img").waitFor({ state: "detached" });
    assert.equal((await avatar(janela).innerText()).trim().toUpperCase(), "A");
    assert.equal(await pagina.evaluate(() => document.activeElement?.textContent?.trim()), "Trocar avatar", "o foco se perdeu com o Remover");
  } finally {
    await fechar();
  }
});
