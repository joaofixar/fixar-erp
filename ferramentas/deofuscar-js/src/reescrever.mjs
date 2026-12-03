// Reescreve o programa ofuscado. Cada troca é local e mantém o que o programa faz:
//
//   1. a chamada com número vira o texto que ela devolve; o preâmbulo e os apelidos dele saem;
//   2. objeto['nome'] vira objeto.nome, ![] vira false, !![] vira true, 0x12c vira 300;
//   3. a instrução que é só uma lista com vírgulas vira uma instrução por item;
//      a && b(); vira if (a) b();   a || b(); vira if (!a) b();   a ? b() : c(); vira if/else;
//      return a(), b; vira a(); return b;   if ((a(), b)) vira a(); if (b).
//
// Os nomes _0x… das variáveis locais ficam: o ofuscador não guardou o nome original.
// A conferência (conferir.mjs) é quem diz se o resultado é o mesmo programa.
import geradorDeCodigo from "@babel/generator";
import percorrerArvore from "@babel/traverse";
import * as t from "@babel/types";
import { Falha } from "./falha.mjs";
import { acharPreambulo, analisar, montarDecodificador } from "./preambulo.mjs";

const gerar = geradorDeCodigo.default ?? geradorDeCodigo;
const percorrer = percorrerArvore.default ?? percorrerArvore;

/**
 * @returns {{ codigo: string, numeros: { textos: number, apelidos: number, membros: number, instrucoes: number } }}
 */
export function reescrever(fonte) {
  const ast = analisar(fonte);
  const preambulo = acharPreambulo(ast, fonte);
  const traduzir = montarDecodificador(preambulo);
  const numeros = { textos: 0, apelidos: 0, membros: 0, instrucoes: 0 };

  trocarTextos(ast, preambulo, traduzir, numeros);
  limparFolhas(ast, numeros);
  abrirInstrucoes(ast, numeros);

  const { code } = gerar(ast, { comments: false, jsescOption: { minimal: true } });
  return { codigo: code, numeros };
}

function trocarTextos(ast, preambulo, traduzir, numeros) {
  let programa;
  percorrer(ast, {
    Program(caminho) {
      programa = caminho;
      caminho.stop();
    },
  });
  const origem = programa.scope.getBinding(preambulo.decodificador);
  if (!origem) throw new Falha("a função que traduz não está no escopo do programa");

  // Apelido: var _0x1 = <função que traduz>; ou var _0x2 = <outro apelido>;, nunca reatribuído.
  const apelidos = new Set([origem]);
  const declaracoes = new Set();
  for (let cresceu = true; cresceu; ) {
    cresceu = false;
    percorrer(ast, {
      VariableDeclarator(caminho) {
        const { id, init } = caminho.node;
        if (id.type !== "Identifier" || init?.type !== "Identifier") return;
        const alvo = caminho.scope.getBinding(init.name);
        if (!alvo || !apelidos.has(alvo)) return;
        const propria = caminho.scope.getBinding(id.name);
        if (!propria) throw new Falha("apelido " + id.name + " sem declaração no escopo");
        declaracoes.add(caminho.node);
        if (apelidos.has(propria)) return;
        if (!propria.constant) throw new Falha("o apelido " + id.name + " recebe outro valor depois de declarado");
        apelidos.add(propria);
        cresceu = true;
      },
    });
  }
  numeros.apelidos = apelidos.size - 1;

  const doPreambulo = (caminho) =>
    caminho.parentPath.isProgram() &&
    (caminho.node.id.name === preambulo.vetor || caminho.node.id.name === preambulo.decodificador);

  percorrer(ast, {
    // A função que traduz chama a si mesma com os parâmetros; ela sai inteira, então não se olha dentro.
    FunctionDeclaration(caminho) {
      if (doPreambulo(caminho)) caminho.skip();
    },
    CallExpression(caminho) {
      const { callee, arguments: argumentos } = caminho.node;
      if (callee.type !== "Identifier") return;
      const alvo = caminho.scope.getBinding(callee.name);
      if (!alvo || !apelidos.has(alvo)) return;
      if (argumentos.length !== 1 || argumentos[0].type !== "NumericLiteral") {
        throw new Falha("chamada de " + callee.name + " sem um número só como argumento");
      }
      caminho.replaceWith(t.stringLiteral(traduzir(argumentos[0].value)));
      numeros.textos++;
    },
  });

  percorrer(ast, {
    VariableDeclarator(caminho) {
      if (declaracoes.has(caminho.node)) caminho.remove();
    },
    FunctionDeclaration(caminho) {
      if (doPreambulo(caminho)) caminho.remove();
    },
    SequenceExpression: {
      exit(caminho) {
        const restantes = caminho.node.expressions.filter((expressao) => expressao !== preambulo.giro);
        if (restantes.length === caminho.node.expressions.length) return;
        if (restantes.length === 0) caminho.remove();
        else if (restantes.length === 1) caminho.replaceWith(restantes[0]);
        else caminho.node.expressions = restantes;
      },
    },
    ExpressionStatement(caminho) {
      if (caminho.node.expression === preambulo.giro) caminho.remove();
    },
  });

  // Sobrou alguma referência ao preâmbulo ou a um apelido? Então o apelido é usado como valor e a troca não fecha.
  const proibidos = new Set([preambulo.vetor, preambulo.decodificador]);
  for (const apelido of apelidos) proibidos.add(apelido.identifier.name);
  t.traverseFast(ast, (no) => {
    if (no.type === "Identifier" && proibidos.has(no.name)) {
      throw new Falha("sobrou uma referência a " + no.name + " depois da troca dos textos");
    }
  });
}

const NOME_SIMPLES = /^[A-Za-z_$][A-Za-z0-9_$]*$/;

function limparFolhas(ast, numeros) {
  percorrer(ast, {
    UnaryExpression(caminho) {
      const logico = booleano(caminho.node);
      if (logico !== null) caminho.replaceWith(t.booleanLiteral(logico));
    },
    MemberExpression(caminho) {
      const no = caminho.node;
      if (!no.computed || no.property.type !== "StringLiteral") return;
      const nome = no.property.value;
      if (!NOME_SIMPLES.test(nome) || !t.isValidIdentifier(nome)) return;
      no.computed = false;
      no.property = t.identifier(nome);
      numeros.membros++;
    },
    // Sem o texto original do literal, o gerador escreve 300 em vez de 0x12c e "a b" em vez de 'a\x20b'.
    NumericLiteral(caminho) {
      delete caminho.node.extra;
    },
    StringLiteral(caminho) {
      delete caminho.node.extra;
    },
  });
}

/** ![] é false e !![] é true; qualquer outra coisa devolve null. */
export function booleano(no) {
  if (no.type !== "UnaryExpression" || no.operator !== "!") return null;
  const vazio = (alvo) => alvo.type === "ArrayExpression" && alvo.elements.length === 0;
  if (vazio(no.argument)) return false;
  if (no.argument.type === "UnaryExpression" && no.argument.operator === "!" && vazio(no.argument.argument)) return true;
  return null;
}

function abrirInstrucoes(ast, numeros) {
  const lista = (instrucoes) => instrucoes.flatMap((instrucao) => abrir(instrucao, numeros));
  const vaga = (no, chave) => {
    const atual = no[chave];
    if (!atual || atual.type === "BlockStatement") return;
    const abertas = abrir(atual, numeros);
    if (abertas.length === 1 && abertas[0] === atual) return;
    no[chave] = abertas.length === 1 && chave === "alternate" && abertas[0].type === "IfStatement"
      ? abertas[0]
      : t.blockStatement(abertas);
  };
  const corpo = {
    exit(caminho) {
      vaga(caminho.node, "body");
    },
  };
  const instrucoes = (campo) => ({
    exit(caminho) {
      caminho.node[campo] = lista(caminho.node[campo]);
    },
  });
  // Na saída, os filhos já foram abertos; aqui só se abre a instrução do próprio nó.
  percorrer(ast, {
    Program: instrucoes("body"),
    BlockStatement: instrucoes("body"),
    SwitchCase: instrucoes("consequent"),
    IfStatement: {
      exit(caminho) {
        vaga(caminho.node, "consequent");
        vaga(caminho.node, "alternate");
      },
    },
    ForStatement: corpo,
    ForInStatement: corpo,
    ForOfStatement: corpo,
    WhileStatement: corpo,
    DoWhileStatement: corpo,
    LabeledStatement: corpo,
    WithStatement: corpo,
  });
}

/** Uma instrução vira a lista de instruções que faz o mesmo. Quem não muda volta sozinha na lista. */
function abrir(instrucao, numeros) {
  if (instrucao.type === "ExpressionStatement") {
    const abertas = abrirExpressao(instrucao.expression, numeros, instrucao);
    if (abertas.length !== 1 || abertas[0] !== instrucao) numeros.instrucoes++;
    return abertas;
  }
  if (
    (instrucao.type === "ReturnStatement" || instrucao.type === "ThrowStatement") &&
    instrucao.argument?.type === "SequenceExpression"
  ) {
    const partes = instrucao.argument.expressions;
    instrucao.argument = partes[partes.length - 1];
    numeros.instrucoes++;
    return [...partes.slice(0, -1).flatMap((parte) => abrirExpressao(parte, numeros)), instrucao];
  }
  if (instrucao.type === "IfStatement" && instrucao.test.type === "SequenceExpression") {
    const partes = instrucao.test.expressions;
    instrucao.test = partes[partes.length - 1];
    numeros.instrucoes++;
    return [...partes.slice(0, -1).flatMap((parte) => abrirExpressao(parte, numeros)), instrucao];
  }
  return [instrucao];
}

/** A expressão usada como instrução: o valor dela é jogado fora, então a forma com if faz o mesmo. */
function abrirExpressao(expressao, numeros, original = null) {
  if (expressao.type === "SequenceExpression") {
    return expressao.expressions.flatMap((parte) => abrirExpressao(parte, numeros));
  }
  if (expressao.type === "LogicalExpression" && expressao.operator === "&&") {
    return abrir(t.ifStatement(expressao.left, bloco(abrirExpressao(expressao.right, numeros))), numeros);
  }
  if (expressao.type === "LogicalExpression" && expressao.operator === "||") {
    return abrir(t.ifStatement(negar(expressao.left), bloco(abrirExpressao(expressao.right, numeros))), numeros);
  }
  if (expressao.type === "ConditionalExpression") {
    return abrir(
      t.ifStatement(
        expressao.test,
        bloco(abrirExpressao(expressao.consequent, numeros)),
        senao(abrirExpressao(expressao.alternate, numeros)),
      ),
      numeros,
    );
  }
  return [original ?? t.expressionStatement(expressao)];
}

function bloco(instrucoes) {
  return t.blockStatement(instrucoes);
}

function senao(instrucoes) {
  return instrucoes.length === 1 && instrucoes[0].type === "IfStatement" ? instrucoes[0] : bloco(instrucoes);
}

/** Dentro de um if, !(!a) decide igual a a. */
function negar(expressao) {
  if (expressao.type === "UnaryExpression" && expressao.operator === "!") return expressao.argument;
  return t.unaryExpression("!", expressao);
}
