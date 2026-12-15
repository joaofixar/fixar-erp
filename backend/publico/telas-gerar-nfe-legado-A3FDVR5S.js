/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/jsonp-legado.ts
var CALLBACK = "fxLegado";
async function chamarLegado(caminho, acao, parametros, oQue) {
  const busca = new URLSearchParams({ ajax: "true", ...parametros, callback: CALLBACK });
  const resposta = await fetch(caminho + acao + "/?" + busca.toString(), {
    credentials: "same-origin",
    headers: { "X-Requested-With": "XMLHttpRequest" }
  });
  if (!resposta.ok) throw new Error("O sistema não respondeu ao " + oQue + " (" + resposta.status + ").");
  const texto = await resposta.text();
  const inicio = texto.lastIndexOf(CALLBACK + "(");
  const fim = texto.lastIndexOf(")");
  if (inicio < 0 || fim <= inicio) throw new Error("O sistema respondeu fora do esperado ao " + oQue + ".");
  return JSON.parse(texto.slice(inicio + CALLBACK.length + 1, fim));
}
function textoDoLegado(valor) {
  if (typeof valor !== "string") return "";
  const comQuebras = valor.replace(/<br\s*\/?>/gi, "\n").replace(/<\/p>/gi, "\n");
  const doc = new DOMParser().parseFromString(comQuebras, "text/html");
  return (doc.body.textContent ?? "").replace(/\n{3,}/g, "\n\n").trim();
}

// src/desktop/livres/est/gerar-nfe-legado.ts
var DO_FORMULARIO = "/ven/ven012/form_func-ajax/";
var DA_LISTA = "/ven/ven012/grid_func-ajax/";
function chamar(caminho, acao, parametros) {
  return chamarLegado(
    caminho,
    acao,
    parametros,
    "gerar a nota fiscal"
  );
}
async function totalizar(acao, pedido) {
  let inicio = "1";
  for (let volta = 0; volta < 500; volta++) {
    const r = await chamar(DO_FORMULARIO, acao, {
      T005_Id: pedido,
      inicio,
      opcoes: "{}"
    });
    if (r.code === false || String(r.concluido ?? "1") !== "0") return r;
    inicio = "0";
  }
  return { code: false, data: "A totalização não terminou." };
}
async function gerarUma(pedido) {
  const preparo = await chamar(DA_LISTA, "ven012PrepararFaturamentoLote", {
    T005_Id: pedido
  });
  if (preparo.code === false)
    return textoDoLegado(preparo.data) || "Não foi possível preparar o pedido para faturamento.";
  if (typeof preparo.erro === "string" && preparo.erro !== "")
    return textoDoLegado(preparo.erro);
  if (preparo.recuperado) return null;
  const formulario = {};
  for (const [campo, valor] of Object.entries(preparo.form ?? {})) {
    formulario["ven012FormPedido[" + campo + "]"] = valor === null || valor === void 0 ? "" : String(valor);
  }
  const validacao = await chamar(
    DO_FORMULARIO,
    "gerarNFValidacaoFormulario",
    formulario
  );
  if (validacao.code !== true)
    return textoDoLegado(validacao.data) || "Erro nas validações do pedido.";
  const doPedido = await totalizar("gerarNFTotalizarPedido", pedido);
  if (doPedido.code === false)
    return textoDoLegado(doPedido.data) || "Erro ao totalizar os produtos do pedido.";
  const nota = await chamar(DO_FORMULARIO, "gerarNotaFiscal", formulario);
  if (nota.code !== true) {
    const motivo = Array.isArray(nota.data) ? nota.data.map(textoDoLegado).join("\n") : textoDoLegado(nota.data);
    return motivo || "Não foi possível gerar a nota fiscal.";
  }
  const daNota = await totalizar("gerarNFTotalizar", pedido);
  if (daNota.code === false)
    return textoDoLegado(daNota.data) || "Erro ao totalizar os produtos da nota.";
  return null;
}
async function transmitir(pedidos) {
  const corpo = new URLSearchParams();
  for (const pedido of pedidos) corpo.append("chaves[]", pedido);
  try {
    const resposta = await fetch("/fx/est/expedicao/comando/transmitirNfe/", {
      method: "POST",
      body: corpo,
      credentials: "same-origin",
      headers: { Accept: "application/json" }
    });
    const dados = await resposta.json();
    if (resposta.ok && dados.ok === true) return null;
    return typeof dados.geral === "string" && dados.geral !== "" ? dados.geral : "Não foi possível mandar a nota para a Sefaz.";
  } catch {
    return "Não foi possível mandar a nota para a Sefaz.";
  }
}
var gerarNfe = async (chaves, avisar) => {
  const feitos = [];
  const falhas = [];
  for (const [indice, pedido] of chaves.entries()) {
    avisar(
      "Gerando a nota do pedido " + pedido + " (" + (indice + 1) + " de " + chaves.length + ")…"
    );
    let motivo;
    try {
      motivo = await gerarUma(pedido);
    } catch (erro) {
      falhas.push(
        "Pedido " + pedido + ": " + (erro instanceof Error ? erro.message : String(erro)) + " O pedido não foi processado de novo por segurança."
      );
      break;
    }
    try {
      await chamar(DA_LISTA, "ven012FinalizarFaturamentoLote", {
        T005_Id: pedido
      });
    } catch {
    }
    if (motivo === null) feitos.push(pedido);
    else falhas.push("Pedido " + pedido + ": " + motivo);
  }
  const linhas = [];
  if (feitos.length) {
    avisar("Mandando para a Sefaz…");
    const recusa = await transmitir(feitos);
    const notas = (feitos.length === 1 ? "Nota gerada para o pedido " : "Notas geradas para os pedidos ") + feitos.join(", ");
    if (recusa === null) {
      linhas.push(
        notas + " e enviada para a Sefaz. Acompanhe o retorno na aba Notas."
      );
    } else {
      linhas.push(notas + ", mas não foi para a Sefaz: " + recusa);
      falhas.push("Use Transmitir na aba Notas para mandar de novo.");
    }
  }
  linhas.push(...falhas);
  return { ok: falhas.length === 0, texto: linhas.join("\n\n") };
};
var gerar_nfe_legado_default = gerarNfe;
export {
  gerar_nfe_legado_default as default
};
