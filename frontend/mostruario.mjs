#!/usr/bin/env node
// O mostruário do desktop: constrói mostruario/ numa pasta fora do git e serve em
// 127.0.0.1, junto com o que a base serve em /fx/ (o tema, de onde vem o passo de densidade).
// Não precisa da Base local no ar: os dados são de exemplo.
//
//   node mostruario.mjs               constrói, serve e reconstrói a cada recarga da página
//   node mostruario.mjs --construir   só constrói (para medir o pacote ou rodar uma prova)
//   PORTA=5180 node mostruario.mjs    serve em outra porta
import { build } from "esbuild";
import { execFileSync } from "node:child_process";
import { existsSync, mkdirSync, readFileSync, statSync } from "node:fs";
import { createServer } from "node:http";
import { dirname, extname, join, normalize, sep } from "node:path";
import { fileURLToPath } from "node:url";
import { gzipSync } from "node:zlib";

const aqui = dirname(fileURLToPath(import.meta.url));
const fontes = join(aqui, "mostruario");
const saida = join(aqui, ".mostruario");
const servido = join(aqui, "..", "backend", "publico");
const porta = Number(process.env.PORTA ?? 5173);

async function construir({ mapa }) {
  mkdirSync(saida, { recursive: true });
  await build({
    absWorkingDir: aqui,
    entryPoints: [join(fontes, "mostruario.tsx")],
    outfile: join(saida, "mostruario.js"),
    bundle: true,
    format: "iife",
    target: ["es2020"],
    jsx: "automatic",
    charset: "utf8",
    minify: true,
    sourcemap: mapa ? "inline" : false,
    define: { "process.env.NODE_ENV": '"production"' },
    logLevel: "warning",
  });
  execFileSync(
    process.execPath,
    [
      join(aqui, "node_modules", "@tailwindcss", "cli", "dist", "index.mjs"),
      "-i",
      join(fontes, "mostruario.css"),
      "-o",
      join(saida, "mostruario.css"),
    ],
    { cwd: aqui, stdio: ["ignore", "ignore", "pipe"] },
  );
}

const TIPOS = {
  ".html": "text/html; charset=utf-8",
  ".js": "text/javascript; charset=utf-8",
  ".css": "text/css; charset=utf-8",
  ".png": "image/png",
  ".svg": "image/svg+xml",
  ".ico": "image/x-icon",
};

// O arquivo pedido, dentro da pasta. Caminho que sai da pasta não é servido.
function dentro(pasta, caminho) {
  const alvo = normalize(join(pasta, caminho));
  if (alvo !== pasta && !alvo.startsWith(pasta + sep)) return null;
  return existsSync(alvo) && statSync(alvo).isFile() ? alvo : null;
}

function arquivoDe(caminho) {
  if (caminho === "/") return join(fontes, "index.html");
  if (caminho.startsWith("/fx/")) return dentro(servido, caminho.slice(4));
  return dentro(saida, caminho.slice(1));
}

const soConstruir = process.argv.includes("--construir");
await construir({ mapa: !soConstruir });

if (soConstruir) {
  for (const nome of ["mostruario.js", "mostruario.css"]) {
    const bytes = readFileSync(join(saida, nome));
    console.log(nome + ": " + bytes.length + " bytes, " + gzipSync(bytes).length + " com gzip");
  }
  process.exit(0);
}

createServer(async (pedido, resposta) => {
  const caminho = decodeURIComponent(new URL(pedido.url ?? "/", "http://127.0.0.1").pathname);
  try {
    // Recarregar a página reconstrói: quem mexe num componente só aperta F5.
    if (caminho === "/") await construir({ mapa: true });
  } catch (erro) {
    resposta.writeHead(500, { "content-type": "text/plain; charset=utf-8" });
    resposta.end("O mostruário não construiu:\n\n" + (erro?.stderr?.toString() || erro?.message || String(erro)));
    return;
  }
  const arquivo = arquivoDe(caminho);
  if (!arquivo) {
    resposta.writeHead(404, { "content-type": "text/plain; charset=utf-8" });
    resposta.end("Não encontrado: " + caminho);
    return;
  }
  resposta.writeHead(200, {
    "content-type": TIPOS[extname(arquivo)] ?? "application/octet-stream",
    "cache-control": "no-store",
  });
  resposta.end(readFileSync(arquivo));
}).listen(porta, "127.0.0.1", () => {
  console.log("Mostruário em http://127.0.0.1:" + porta + "/ (Ctrl+C encerra)");
});
