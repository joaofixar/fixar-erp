// A porta não perde a sessão para um pedido que saiu antes do login. Contra a base já no ar.
//
// O navegador pede /favicon.ico sozinho quando a página não declara ícone. Esse pedido sai sem
// cookie, cai no index do Hardness e volta com um PHPSESSID novo e vazio. Se ele chega depois
// da resposta do /fx/entrar.php (quem entra rápido, ou um teste), o cookie do login é trocado
// pelo vazio e o desktop abre sem sessão: o menu e as telas em /fx/ respondem 401. A corrida
// é rara à mão; o teste confere a causa: a porta, antes de entrar, não pede nada que volte
// com um PHPSESSID. O favicon não passa pelo route do Playwright, então a escuta é pelo CDP.
import assert from "node:assert/strict";
import { existsSync } from "node:fs";
import { after, before, test } from "node:test";
import { carregarPlaywright } from "./apoio/dependencias.mjs";

const base = process.env.BASE_URL || "http://127.0.0.1:8080";
const usuario = process.env.USUARIO_LOCAL || "fixar";
const senha = process.env.SENHA_LOCAL || "fixar-local";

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

let navegador;

before(async () => {
  const { chromium } = carregarPlaywright();
  navegador = await chromium.launch({ executablePath: chrome(), headless: true });
});

after(async () => {
  await navegador?.close();
});

test("a porta não pede, antes de entrar, nada que devolva outra sessão", async () => {
  const contexto = await navegador.newContext({ viewport: { width: 1440, height: 900 } });
  try {
    const pagina = await contexto.newPage();
    const cdp = await contexto.newCDPSession(pagina);
    await cdp.send("Network.enable");
    const enderecos = new Map();
    const sessoesNovas = [];
    let naPorta = true;
    cdp.on("Network.requestWillBeSent", (evento) => enderecos.set(evento.requestId, new URL(evento.request.url).pathname));
    cdp.on("Network.responseReceivedExtraInfo", (evento) => {
      const caminho = enderecos.get(evento.requestId) ?? "?";
      const cookies = Object.entries(evento.headers)
        .filter(([nome]) => nome.toLowerCase() === "set-cookie")
        .map(([, valor]) => valor)
        .join("\n");
      // O /fx/entrar.php é quem deve dar a sessão; qualquer outro, enquanto a porta está aberta, disputa com ele.
      if (naPorta && caminho !== "/fx/entrar.php" && /PHPSESSID=/.test(cookies)) sessoesNovas.push(caminho);
    });

    await pagina.goto(base + "/login/", { waitUntil: "load" });
    await pagina.locator("#login-user").fill(usuario);
    await pagina.locator("#login-password").fill(senha);
    // O que a página pede sozinha (o ícone) sai logo depois do load: espera voltar.
    await pagina.waitForTimeout(1500);
    naPorta = false;
    assert.deepEqual(sessoesNovas, [], "a porta pediu algo que devolve outra sessão e disputa com o login");

    await pagina.locator("#form-login button[type=submit]").click();
    await pagina.locator("#fx-shell").waitFor({ timeout: 45000 });
    const menu = await pagina.evaluate(async () => (await fetch("/fx/menu", { headers: { Accept: "application/json" } })).status);
    assert.equal(menu, 200, "o desktop abriu sem sessão");
  } finally {
    await contexto.close();
  }
});
