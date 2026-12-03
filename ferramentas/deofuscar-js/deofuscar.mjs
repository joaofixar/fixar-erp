#!/usr/bin/env node
// Uso: node ferramentas/deofuscar-js/deofuscar.mjs <ofuscado.js> <legivel.js>
//
// Reescreve o sistema.js ofuscado em JavaScript legível, confere que é o mesmo programa e só então grava.
import { createHash } from "node:crypto";
import { mkdirSync, readFileSync, writeFileSync } from "node:fs";
import { dirname } from "node:path";
import * as prettier from "prettier";
import { comparar } from "./src/comparar.mjs";
import { Falha } from "./src/falha.mjs";
import { reescrever } from "./src/reescrever.mjs";

const [origem, destino] = process.argv.slice(2);
if (!origem || !destino) {
  console.error("uso: node deofuscar.mjs <ofuscado.js> <legivel.js>");
  process.exit(2);
}

try {
  const fonte = readFileSync(origem, "utf8");
  const { codigo, numeros } = reescrever(fonte);
  const formatado = await prettier.format(codigo, { parser: "babel", printWidth: 100 });
  const conferido = comparar(fonte, formatado);
  const sha256 = createHash("sha256").update(readFileSync(origem)).digest("hex");
  // A linha "Origem:" é lida pelo teste que avisa quando a publicação muda o arquivo ofuscado.
  const cabecalho =
    "/**\n" +
    " * Nasceu do sistema.js que o Hardness publica ofuscado, reescrito por ferramentas/deofuscar-js.\n" +
    " * Os nomes _0x… são os que o ofuscador deixou; cada um ganha nome quando a parte dele for reescrita.\n" +
    " *\n" +
    " * Origem: sha256 " + sha256 + "\n" +
    " */\n\n";
  mkdirSync(dirname(destino), { recursive: true });
  writeFileSync(destino, cabecalho + formatado);
  console.log(
    "ok: " +
      numeros.textos + " textos, " +
      numeros.apelidos + " apelidos, " +
      numeros.membros + " acessos, " +
      numeros.instrucoes + " instruções abertas; conferidas " +
      conferido.instrucoes + " instruções do programa e " +
      conferido.textos + " textos",
  );
} catch (erro) {
  if (!(erro instanceof Falha)) throw erro;
  console.error("FALHOU: " + erro.message);
  process.exit(1);
}
