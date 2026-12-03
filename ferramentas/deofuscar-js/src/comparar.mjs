// Confere que o arquivo legível é o mesmo programa que o ofuscado.
//
// Os dois arquivos viram uma mesma forma de comparação e as formas têm de ser idênticas, nó a nó.
// A forma só apaga as diferenças que reescrever.mjs tem licença para criar:
//
//   - no original, a chamada com número vale o texto que o preâmbulo do próprio original devolve,
//     e o preâmbulo e os apelidos dele não contam;
//   - objeto['nome'] e objeto.nome são o mesmo acesso; {'a': 1} e {a: 1} são a mesma chave;
//   - ![] é false, !![] é true, e número e texto valem pelo valor, não pela grafia;
//   - a || (b || c) e (a || b) || c são a mesma cadeia (o formatador reagrupa); idem para && e ??;
//   - a instrução solta e o bloco de uma instrução só são o mesmo corpo;
//   - a expressão usada como instrução com vírgula, &&, || ou ?: é a sequência de instruções e ifs equivalente,
//     e a vírgula no return, no throw e no teste do if sai para antes da instrução.
//
// Este arquivo não usa reescrever.mjs. Os apelidos aqui saem só dos nomes, sem olhar escopo; lá saem do escopo.
// Se os dois caminhos discordam, a conferência falha.
import * as t from "@babel/types";
import { Falha } from "./falha.mjs";
import { acharPreambulo, analisar, eGiro, montarDecodificador } from "./preambulo.mjs";

const NOME_SIMPLES = /^[A-Za-z_$][A-Za-z0-9_$]*$/;
const IGNORADOS = new Set([
  "type",
  "start",
  "end",
  "loc",
  "range",
  "extra",
  "leadingComments",
  "trailingComments",
  "innerComments",
  "errors",
  "comments",
  "tokens",
]);
const LISTAS = { Program: "body", BlockStatement: "body", SwitchCase: "consequent" };
const VAGAS = new Set([
  "ForStatement",
  "ForInStatement",
  "ForOfStatement",
  "WhileStatement",
  "DoWhileStatement",
  "LabeledStatement",
  "WithStatement",
]);

/**
 * @returns {{ instrucoes: number, textos: number }} o que foi comparado
 * @throws {Falha} com o lugar da primeira diferença
 */
export function comparar(fonteOriginal, fonteLegivel) {
  const original = analisar(fonteOriginal);
  const preambulo = acharPreambulo(original, fonteOriginal);
  const contexto = {
    traduzir: montarDecodificador(preambulo),
    apelidos: apelidosPorNome(original, preambulo.decodificador),
    preambulo,
    textos: 0,
  };
  const legivel = analisar(fonteLegivel);
  recusarRestos(legivel, contexto);

  const a = formaDaLista(original.program.body, contexto);
  const b = formaDaLista(legivel.program.body, null);
  const diferenca = primeiraDiferenca(a, b, "programa");
  if (diferenca) throw new Falha(diferenca);
  return { instrucoes: a.length, textos: contexto.textos };
}

/** Fecho por nome: quem recebe a função que traduz, ou recebe outro apelido, é apelido. */
function apelidosPorNome(ast, decodificador) {
  const apelidos = new Set([decodificador]);
  const pares = [];
  t.traverseFast(ast, (no) => {
    if (no.type === "VariableDeclarator" && no.id.type === "Identifier" && no.init?.type === "Identifier") {
      pares.push([no.id.name, no.init.name]);
    }
  });
  for (let cresceu = true; cresceu; ) {
    cresceu = false;
    for (const [nome, valor] of pares) {
      if (apelidos.has(valor) && !apelidos.has(nome)) {
        apelidos.add(nome);
        cresceu = true;
      }
    }
  }
  return apelidos;
}

/** O legível não pode citar o preâmbulo nem um apelido, nem guardar chamada com número em nome _0x…. */
function recusarRestos(legivel, contexto) {
  t.traverseFast(legivel, (no) => {
    if (no.type === "Identifier" && (contexto.apelidos.has(no.name) || no.name === contexto.preambulo.vetor)) {
      throw new Falha("o legível ainda cita " + no.name + ", que é do preâmbulo do original");
    }
  });
}

function eApelido(no, contexto) {
  return contexto !== null && no.type === "Identifier" && contexto.apelidos.has(no.name);
}

function formaDaLista(instrucoes, contexto) {
  return instrucoes.flatMap((instrucao) => formaDaInstrucao(instrucao, contexto));
}

/** Uma instrução vira zero, uma ou várias formas. */
function formaDaInstrucao(no, contexto) {
  switch (no.type) {
    case "EmptyStatement":
      return [];
    case "ExpressionStatement":
      return formaDaExpressaoSolta(no.expression, contexto);
    case "ReturnStatement":
    case "ThrowStatement": {
      const partes = no.argument?.type === "SequenceExpression" ? no.argument.expressions : [no.argument];
      const antes = partes.slice(0, -1).flatMap((parte) => formaDaExpressaoSolta(parte, contexto));
      return [...antes, { t: no.type, argumento: forma(partes[partes.length - 1], contexto) }];
    }
    case "IfStatement":
      return formaDoSe(no.test, corpo(no.consequent, contexto), no.alternate ? corpo(no.alternate, contexto) : null, contexto);
    case "VariableDeclaration": {
      const declaracao = formaDaDeclaracao(no, contexto);
      return declaracao ? [declaracao] : [];
    }
    case "FunctionDeclaration":
      if (contexto && (no.id.name === contexto.preambulo.vetor || no.id.name === contexto.preambulo.decodificador)) {
        return [];
      }
      return [forma(no, contexto)];
    default:
      return [forma(no, contexto)];
  }
}

/** O corpo de um if ou de um laço: a instrução solta e o bloco valem a mesma lista. */
function corpo(no, contexto) {
  return no.type === "BlockStatement" ? formaDaLista(no.body, contexto) : formaDaInstrucao(no, contexto);
}

function formaDoSe(teste, entao, senao, contexto) {
  const partes = teste.type === "SequenceExpression" ? teste.expressions : [teste];
  const antes = partes.slice(0, -1).flatMap((parte) => formaDaExpressaoSolta(parte, contexto));
  return [...antes, { t: "IfStatement", teste: formaDoTeste(partes[partes.length - 1], contexto), entao, senao }];
}

/** Num teste, !!a decide igual a a. O ![] e o !![] do ofuscador são valores e ficam como estão. */
function formaDoTeste(no, contexto) {
  let atual = no;
  while (
    atual.type === "UnaryExpression" &&
    atual.operator === "!" &&
    atual.argument.type === "UnaryExpression" &&
    atual.argument.operator === "!" &&
    booleano(atual) === null
  ) {
    atual = atual.argument.argument;
  }
  return forma(atual, contexto);
}

/** A expressão cujo valor é jogado fora. */
function formaDaExpressaoSolta(no, contexto) {
  if (no.type === "SequenceExpression") {
    return no.expressions
      .filter((parte) => !(contexto && eGiro(parte, contexto.preambulo.vetor)))
      .flatMap((parte) => formaDaExpressaoSolta(parte, contexto));
  }
  if (contexto && eGiro(no, contexto.preambulo.vetor)) return [];
  if (no.type === "LogicalExpression" && no.operator === "&&") {
    return formaDoSe(no.left, formaDaExpressaoSolta(no.right, contexto), null, contexto);
  }
  if (no.type === "LogicalExpression" && no.operator === "||") {
    return formaDoSe(t.unaryExpression("!", no.left), formaDaExpressaoSolta(no.right, contexto), null, contexto);
  }
  if (no.type === "ConditionalExpression") {
    return formaDoSe(
      no.test,
      formaDaExpressaoSolta(no.consequent, contexto),
      formaDaExpressaoSolta(no.alternate, contexto),
      contexto,
    );
  }
  return [{ t: "ExpressionStatement", expressao: forma(no, contexto) }];
}

/** A declaração sem os apelidos; null se só havia apelido. */
function formaDaDeclaracao(no, contexto) {
  const declaracoes = no.declarations.filter(
    (declaracao) => !(eApelido(declaracao.id, contexto) && declaracao.init && eApelido(declaracao.init, contexto)),
  );
  if (declaracoes.length === 0) return null;
  return { t: "VariableDeclaration", tipo: no.kind, declaracoes: declaracoes.map((declaracao) => forma(declaracao, contexto)) };
}

function booleano(no) {
  if (no.type !== "UnaryExpression" || no.operator !== "!") return null;
  const vazio = (alvo) => alvo.type === "ArrayExpression" && alvo.elements.length === 0;
  if (vazio(no.argument)) return false;
  if (no.argument.type === "UnaryExpression" && no.argument.operator === "!" && vazio(no.argument.argument)) return true;
  return null;
}

/** O texto de um nó, se ele é texto: literal, ou chamada com número no original. */
function textoDe(no, contexto) {
  if (no.type === "StringLiteral") return no.value;
  if (
    contexto &&
    no.type === "CallExpression" &&
    eApelido(no.callee, contexto) &&
    no.arguments.length === 1 &&
    no.arguments[0].type === "NumericLiteral"
  ) {
    contexto.textos++;
    return contexto.traduzir(no.arguments[0].value);
  }
  return null;
}

function chave(no, computada, contexto) {
  if (!computada && no.type === "Identifier") return { nome: no.name };
  const texto = textoDe(no, contexto);
  if (texto !== null) return { nome: texto };
  if (!computada && no.type === "NumericLiteral") return { nome: String(no.value) };
  return { calculada: forma(no, contexto) };
}

/** A forma de um nó qualquer. */
function forma(no, contexto) {
  if (no === null || no === undefined) return null;

  const texto = textoDe(no, contexto);
  if (texto !== null) return { t: "texto", v: texto };

  switch (no.type) {
    case "NumericLiteral":
      return { t: "numero", v: Object.is(no.value, -0) ? "-0" : String(no.value) };
    case "BooleanLiteral":
      return { t: "booleano", v: no.value };
    case "UnaryExpression": {
      const logico = booleano(no);
      if (logico !== null) return { t: "booleano", v: logico };
      break;
    }
    case "LogicalExpression": {
      // Os operandos na ordem em que são avaliados; o agrupamento não muda o valor nem onde a cadeia para.
      const operandos = (parte) =>
        parte.type === "LogicalExpression" && parte.operator === no.operator
          ? [...operandos(parte.left), ...operandos(parte.right)]
          : [parte];
      return { t: "LogicalExpression", operador: no.operator, operandos: operandos(no).map((parte) => forma(parte, contexto)) };
    }
    case "MemberExpression":
    case "OptionalMemberExpression": {
      const base = { t: no.type, objeto: forma(no.object, contexto), opcional: no.optional ?? null };
      if (!no.computed) return { ...base, nome: no.property.name };
      const nome = textoDe(no.property, contexto);
      if (nome !== null && NOME_SIMPLES.test(nome) && t.isValidIdentifier(nome)) return { ...base, nome };
      return { ...base, indice: nome !== null ? { t: "texto", v: nome } : forma(no.property, contexto) };
    }
    case "ObjectProperty":
      return {
        t: "ObjectProperty",
        chave: chave(no.key, no.computed, contexto),
        valor: forma(no.value, contexto),
      };
    case "ObjectMethod":
    case "ClassMethod":
    case "ClassProperty": {
      const resto = generica(no, contexto, new Set(["key", "computed"]));
      return { ...resto, chave: chave(no.key, no.computed, contexto) };
    }
    case "VariableDeclaration":
      // Só chega aqui a declaração do cabeçalho do for.
      return formaDaDeclaracao(no, contexto);
    case "IfStatement":
    case "ExpressionStatement":
    case "ReturnStatement":
    case "ThrowStatement":
    case "EmptyStatement":
      throw new Falha("instrução " + no.type + " fora de uma lista de instruções");
    default:
  }
  return generica(no, contexto, IGNORADOS);
}

function generica(no, contexto, fora) {
  const saida = { t: no.type };
  for (const campo of Object.keys(no).sort()) {
    if (IGNORADOS.has(campo) || fora.has(campo)) continue;
    const valor = no[campo];
    if (LISTAS[no.type] === campo) {
      saida[campo] = formaDaLista(valor, contexto);
    } else if (campo === "body" && VAGAS.has(no.type)) {
      saida[campo] = corpo(valor, contexto);
    } else if (Array.isArray(valor)) {
      saida[campo] = valor.map((item) => (item && typeof item === "object" ? forma(item, contexto) : item));
    } else if (valor && typeof valor === "object" && typeof valor.type === "string") {
      saida[campo] = forma(valor, contexto);
    } else if (valor && typeof valor === "object") {
      // Valor composto sem tipo (o texto cru do template, por exemplo).
      saida[campo] = JSON.stringify(valor);
    } else if (typeof valor === "bigint") {
      saida[campo] = String(valor) + "n";
    } else {
      saida[campo] = valor ?? null;
    }
  }
  return saida;
}

/** O caminho e os dois lados da primeira diferença, ou null. */
function primeiraDiferenca(a, b, caminho) {
  if (a === b) return null;
  const tipoA = Array.isArray(a) ? "lista" : a === null ? "nulo" : typeof a;
  const tipoB = Array.isArray(b) ? "lista" : b === null ? "nulo" : typeof b;
  if (tipoA !== tipoB) return descrever(caminho, a, b);
  if (tipoA === "lista") {
    const menor = Math.min(a.length, b.length);
    for (let i = 0; i < menor; i++) {
      const diferenca = primeiraDiferenca(a[i], b[i], caminho + "[" + i + "]");
      if (diferenca) return diferenca;
    }
    if (a.length !== b.length) {
      return caminho + ": o original tem " + a.length + " itens e o legível tem " + b.length;
    }
    return null;
  }
  if (tipoA === "object") {
    if (a.t !== b.t) return descrever(caminho, a, b);
    const campos = new Set([...Object.keys(a), ...Object.keys(b)]);
    for (const campo of campos) {
      const diferenca = primeiraDiferenca(a[campo], b[campo], caminho + "." + (a.t ?? "") + "/" + campo);
      if (diferenca) return diferenca;
    }
    return null;
  }
  return descrever(caminho, a, b);
}

function descrever(caminho, a, b) {
  const curto = (valor) => {
    const texto = JSON.stringify(valor) ?? String(valor);
    return texto.length > 220 ? texto.slice(0, 220) + "…" : texto;
  };
  return caminho + "\n  original: " + curto(a) + "\n  legível:  " + curto(b);
}
