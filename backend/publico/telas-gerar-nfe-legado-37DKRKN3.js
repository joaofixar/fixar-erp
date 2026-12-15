/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  chamarLegado,
  textoDoLegado
} from "./telas-chunk-HS33CJNY.js";
import "./telas-chunk-4KS7FWJK.js";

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
    linhas.push(
      (feitos.length === 1 ? "Nota gerada para o pedido " : "Notas geradas para os pedidos ") + feitos.join(", ") + ". A transmissão segue pela fila Enviar NFe para Sefaz."
    );
  }
  linhas.push(...falhas);
  return { ok: falhas.length === 0, texto: linhas.join("\n\n") };
};
var gerar_nfe_legado_default = gerarNfe;
export {
  gerar_nfe_legado_default as default
};
