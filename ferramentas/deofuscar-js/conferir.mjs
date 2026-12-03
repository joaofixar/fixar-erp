#!/usr/bin/env node
// Uso: node ferramentas/deofuscar-js/conferir.mjs <ofuscado.js> <legivel.js>
//
// Sai com 0 se o legível é o mesmo programa que o ofuscado e com 1, dizendo onde, se não é.
import { readFileSync } from "node:fs";
import { comparar } from "./src/comparar.mjs";
import { Falha } from "./src/falha.mjs";

const [origem, legivel] = process.argv.slice(2);
if (!origem || !legivel) {
  console.error("uso: node conferir.mjs <ofuscado.js> <legivel.js>");
  process.exit(2);
}

try {
  const conferido = comparar(readFileSync(origem, "utf8"), readFileSync(legivel, "utf8"));
  console.log("ok: " + conferido.instrucoes + " instruções do programa e " + conferido.textos + " textos conferem");
} catch (erro) {
  if (!(erro instanceof Falha)) throw erro;
  console.error("FALHOU: " + erro.message);
  process.exit(1);
}
