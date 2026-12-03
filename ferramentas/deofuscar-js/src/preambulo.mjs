// O ofuscador guarda todo texto do programa num vetor e troca cada texto por uma chamada com um número.
// O preâmbulo são as três peças que fazem isso funcionar: a função que devolve o vetor, a função que
// traduz o número e a chamada que gira o vetor até a posição certa.
import vm from "node:vm";
import { parse } from "@babel/parser";
import { Falha } from "./falha.mjs";

export function analisar(fonte) {
  return parse(fonte, { sourceType: "script", errorRecovery: false });
}

/**
 * Acha as três peças no nível do programa.
 *
 * @returns {{ vetor: string, decodificador: string, giro: object, trechos: string[] }}
 */
export function acharPreambulo(ast, fonte) {
  const funcoes = ast.program.body.filter((no) => no.type === "FunctionDeclaration");

  const vetores = funcoes.filter((no) => {
    const primeira = no.body.body[0];
    const inicial = primeira?.type === "VariableDeclaration" ? primeira.declarations[0]?.init : null;
    return (
      inicial?.type === "ArrayExpression" &&
      inicial.elements.length > 0 &&
      inicial.elements.every((elemento) => elemento?.type === "StringLiteral")
    );
  });
  if (vetores.length !== 1) throw new Falha("esperava uma função com o vetor de textos, achei " + vetores.length);
  const vetor = vetores[0];

  // A função que traduz é a única outra função do programa que chama a do vetor.
  const chama = (no, nome) => fonte.slice(no.start, no.end).includes(nome + "()");
  const decodificadores = funcoes.filter((no) => no !== vetor && chama(no, vetor.id.name));
  if (decodificadores.length !== 1) {
    throw new Falha("esperava uma função que traduz o número em texto, achei " + decodificadores.length);
  }
  const decodificador = decodificadores[0];

  const giros = [];
  for (const instrucao of ast.program.body) {
    if (instrucao.type !== "ExpressionStatement") continue;
    const expressoes =
      instrucao.expression.type === "SequenceExpression" ? instrucao.expression.expressions : [instrucao.expression];
    for (const expressao of expressoes) {
      if (eGiro(expressao, vetor.id.name)) giros.push(expressao);
    }
  }
  if (giros.length !== 1) throw new Falha("esperava uma chamada que gira o vetor, achei " + giros.length);

  return {
    vetor: vetor.id.name,
    decodificador: decodificador.id.name,
    giro: giros[0],
    trechos: [
      fonte.slice(vetor.start, vetor.end),
      fonte.slice(decodificador.start, decodificador.end),
      "(" + fonte.slice(giros[0].start, giros[0].end) + ")",
    ],
  };
}

/** A chamada que gira o vetor: (function (...) {...})(<função do vetor>, <número>). */
export function eGiro(no, nomeDoVetor) {
  return (
    no.type === "CallExpression" &&
    no.callee.type === "FunctionExpression" &&
    no.arguments.length === 2 &&
    no.arguments[0].type === "Identifier" &&
    no.arguments[0].name === nomeDoVetor &&
    no.arguments[1].type === "NumericLiteral"
  );
}

/**
 * Roda as três peças do original e devolve a tradução número -> texto.
 *
 * O giro só termina quando a conta que o próprio ofuscador gravou fecha com o número esperado; depois
 * dele o vetor está na posição em que o navegador o usa. Nada mais do programa é executado.
 */
export function montarDecodificador(preambulo) {
  const codigo = preambulo.trechos.join(";\n") + ";\n" + preambulo.decodificador + ";";
  let traduzir;
  try {
    traduzir = vm.runInNewContext(codigo, Object.create(null), { timeout: 10000 });
  } catch (erro) {
    throw new Falha("o preâmbulo do original não rodou: " + erro.message);
  }
  if (typeof traduzir !== "function") throw new Falha("o preâmbulo não devolveu a função que traduz");
  const vistos = new Map();
  return (numero) => {
    if (!vistos.has(numero)) {
      const texto = traduzir(numero);
      if (typeof texto !== "string") throw new Falha("o número " + numero + " não traduz para um texto");
      vistos.set(numero, texto);
    }
    return vistos.get(numero);
  };
}
