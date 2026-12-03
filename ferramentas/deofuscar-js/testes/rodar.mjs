// Uso: node ferramentas/deofuscar-js/testes/rodar.mjs
//
// A amostra tem a forma que o ofuscador dá ao sistema.js: vetor de textos girado, apelidos em cada função,
// vírgulas, ternários e && no lugar de instruções, return![] sem espaço.
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { dirname, join } from "node:path";
import { fileURLToPath } from "node:url";
import vm from "node:vm";
import * as prettier from "prettier";
import { comparar } from "../src/comparar.mjs";
import { Falha } from "../src/falha.mjs";
import { reescrever } from "../src/reescrever.mjs";

const aqui = dirname(fileURLToPath(import.meta.url));
const original = readFileSync(join(aqui, "amostras", "ofuscado.js"), "utf8");
let conferencias = 0;

function conferir(condicao, mensagem) {
  assert.ok(condicao, mensagem);
  conferencias++;
}

/** Roda o programa e chama cada função com cada entrada; devolve tudo o que ele devolveu e registrou. */
function executar(codigo) {
  const contexto = vm.createContext({ registro: [] });
  vm.runInContext(codigo, contexto, { timeout: 5000 });
  const chamadas = {
    tamanho: [["ab"], ["abcd"], [[]], [[1, 2, 3, 4, 5]]],
    vazio: [[0], [1], [""], ["x"], [null]],
    classificar: [[0], [3], [6], [7], [8], [11]],
    agrupar: [[1], [2], [3], [4], [6], [8], [9], [0]],
    escolher: [[0], [1], [2], [3], [9]],
  };
  const saida = [];
  for (const [nome, entradas] of Object.entries(chamadas)) {
    for (const entrada of entradas) {
      saida.push([nome, entrada, vm.runInContext(nome, contexto)(...entrada)]);
    }
  }
  const compor = vm.runInContext("compor", contexto);
  for (const [a, b] of [["ab", "c"], ["abc", "de"], ["", ""], ["a", "bc"]]) {
    saida.push(["compor", [a, b], compor(a)(b)]);
  }
  return JSON.stringify({ saida, registro: contexto.registro });
}

const { codigo, numeros } = reescrever(original);
const legivel = await prettier.format(codigo, { parser: "babel", printWidth: 100 });

// O legível é o mesmo programa: pela forma e rodando os dois lado a lado.
conferir(comparar(original, legivel).instrucoes === 7, "a conferência cobre as sete instruções do programa");
conferir(comparar(original, codigo).instrucoes === 7, "a conferência não depende do formatador");
const esperado = executar(original);
conferir(executar(legivel) === esperado, "o legível devolve e registra o mesmo que o ofuscado");
conferir(esperado.includes('"grande"') && esperado.includes('"impar"'), "a execução passou pelos ramos da amostra");
conferir(numeros.textos > 20 && numeros.apelidos === 8, "os textos e os apelidos foram contados");

// O preâmbulo e os apelidos saíram.
for (const resto of ["a0_0x", "_0x11", "_0x13", "_0x15", "_0x19", "_0x1b", "_0x1d", "parseInt"]) {
  conferir(!legivel.includes(resto), "o legível não guarda " + resto);
}
conferir(!/(^|[^_0-9A-Za-z])0x[0-9a-f]+/.test(legivel), "o legível não guarda número em hexadecimal");

// O defeito da versão antiga: return![] virava returnfalse, que só quebra quando roda.
conferir(!/\b(return|else|typeof|case)(true|false)\b/.test(legivel), "return![] não vira returnfalse");
conferir(/if \(!_0x12\) return false;\s+return true;/.test(legivel), "return![] vira return false");

// As instruções ficaram abertas.
for (const trecho of [
  'registro.push("grande");\n    return true;',
  "} else if (_0x14 > 5) {",
  "if (_0x14) {\n    registro.push(_0x16.nome);",
  'if (!_0x14) {\n    registro.push(_0x16["flex-direction"]);',
  "if (_0x14) {\n    registro.push(_0x16[1]);",
  'registro.push("teste");\n    if (_0x14 === 8) registro.push("oito");',
  'registro.push("erro");\n      throw new Error("soma");',
  'registro.push("um");\n      registro.push("uno");\n      break;',
  "for (var _0x17 = 0; _0x17 < 2; _0x17++) {\n    if (_0x17) {",
  "while (_0x1c-- > 0) {\n    if (_0x1c % 2) {",
  'registro.push(_0x16["class"]);',
  '"flex-direction": "vazio",',
]) {
  conferir(legivel.includes(trecho), "o legível tem: " + trecho.split("\n")[0]);
}

// A conferência recusa um legível que não é o mesmo programa.
const adulteracoes = {
  "um texto trocado": (texto) => texto.replace('"grande"', '"grandes"'),
  "um return invertido": (texto) => texto.replace("if (!_0x12) return false;", "if (!_0x12) return true;"),
  "uma instrução a menos": (texto) => texto.replace('registro.push("uno");', ""),
  "uma instrução a mais": (texto) => texto.replace('registro.push("uno");', 'registro.push("uno");\n registro.push("uno");'),
  "um ramo trocado": (texto) => texto.replace('"impar"', '"par"'),
  "uma comparação trocada": (texto) => texto.replace("_0x14 > 5", "_0x14 >= 5"),
  "um teste negado": (texto) => texto.replace("if (!_0x14) {", "if (_0x14) {"),
  "a ordem trocada": (texto) =>
    texto.replace('registro.push("um");\n      registro.push("uno");', 'registro.push("uno");\n      registro.push("um");'),
  "um número trocado": (texto) => texto.replace("_0x17 < 2", "_0x17 < 3"),
  "um acesso trocado": (texto) => texto.replace("_0x16.nome", "_0x16.nomes"),
  "uma chave trocada": (texto) => texto.replace("nome: _0x14", "nomes: _0x14"),
  "um operando fora da cadeia": (texto) => texto.replace("_0x1a === 1 || _0x1a === 2 || _0x1a === 3", "_0x1a === 1 || _0x1a === 3"),
  "um && no lugar de ||": (texto) => texto.replace("_0x1a === 1 || _0x1a === 2", "_0x1a === 1 && _0x1a === 2"),
  "uma função a menos": (texto) => texto.replace(/function vazio[\s\S]*?\n}\n/, ""),
  "um apelido que sobrou": (texto) => texto + "\nvar sobra = a0_0xdec0;\n",
};
for (const [nome, adulterar] of Object.entries(adulteracoes)) {
  const adulterado = adulterar(legivel);
  conferir(adulterado !== legivel, "a adulteração '" + nome + "' encaixou na amostra");
  assert.throws(() => comparar(original, adulterado), Falha, "a conferência aceitou " + nome);
  conferencias++;
}

// A ferramenta para quando o arquivo não tem a forma esperada.
assert.throws(() => reescrever("function a(){return 1;}"), Falha, "arquivo sem preâmbulo foi aceito");
conferencias++;
assert.throws(
  () => reescrever(original.replace("return function(_0x1a){var _0x1b=_0x19;", "return function(_0x1a){var _0x1b=_0x19;_0x1b=null;")),
  Falha,
  "apelido reatribuído foi aceito",
);
conferencias++;
assert.throws(
  () => reescrever(original.replace("function vazio(_0x12){var _0x13=a0_0xaaa1;", "function vazio(_0x12){var _0x13=a0_0xaaa1;registro.push(_0x13);")),
  Falha,
  "apelido usado como valor foi aceito",
);
conferencias++;

console.log("ok: " + conferencias + " conferências");
