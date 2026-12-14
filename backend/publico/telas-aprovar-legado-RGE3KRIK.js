/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  chamarLegado,
  textoDoLegado
} from "./telas-chunk-HS33CJNY.js";
import "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/ven/aprovar-legado.ts
async function aprovarOrcamento(id) {
  const r = await chamarLegado(
    "/ven/ven005/grid_func-ajax/",
    "ven005AprovarOrcamento",
    { T003_Id: id },
    "aprovar o orçamento"
  );
  return r.code === false ? textoDoLegado(r.data) || "Não foi possível aprovar o orçamento." : null;
}
async function aprovarPedido(id) {
  const r = await chamarLegado(
    "/ven/ven013/grid_func-ajax/",
    "ven013AprovarPedido",
    { T005_Id: id },
    "aprovar o pedido"
  );
  const texto = textoDoLegado(r.data);
  return /aprovado com sucesso/i.test(texto) ? { erro: null, texto } : { erro: texto || "Não foi possível aprovar o pedido.", texto };
}
async function registrarAprovacao(ids) {
  try {
    await fetch("/fx/ven/analiseorcamento/comando/registrarAprovacao/", {
      method: "POST",
      body: new URLSearchParams({ chave: ids.join(",") }),
      credentials: "same-origin",
      headers: { Accept: "application/json" }
    });
  } catch {
  }
}
function aprovador(tipo) {
  const rotulo = tipo === "pedido" ? "Pedido" : "Orçamento";
  return async (chaves, avisar) => {
    const feitos = [];
    const falhas = [];
    const extras = [];
    for (const [indice, id] of chaves.entries()) {
      avisar(
        "Aprovando o " + rotulo.toLowerCase() + " " + id + " (" + (indice + 1) + " de " + chaves.length + ")…"
      );
      try {
        if (tipo === "pedido") {
          const r = await aprovarPedido(id);
          if (r.erro !== null) falhas.push(rotulo + " " + id + ": " + r.erro);
          else {
            feitos.push(id);
            const resto = r.texto.replace(/^[\s\S]*?aprovado com sucesso!?/i, "").trim();
            if (resto) extras.push(rotulo + " " + id + ": " + resto);
          }
        } else {
          const erro = await aprovarOrcamento(id);
          if (erro !== null) falhas.push(rotulo + " " + id + ": " + erro);
          else feitos.push(id);
        }
      } catch (erro) {
        falhas.push(
          rotulo + " " + id + ": " + (erro instanceof Error ? erro.message : String(erro))
        );
        break;
      }
    }
    if (tipo === "orcamento" && feitos.length) await registrarAprovacao(feitos);
    const linhas = [];
    if (feitos.length) {
      const plural = tipo === "pedido" ? "Pedidos aprovados: " : "Orçamentos aprovados: ";
      linhas.push(
        feitos.length === 1 ? rotulo + " " + feitos[0] + " aprovado." : plural + feitos.join(", ") + "."
      );
    }
    linhas.push(...extras, ...falhas);
    return { ok: falhas.length === 0, texto: linhas.join("\n\n") };
  };
}
var aprovarOrcamentos = aprovador("orcamento");
var aprovarPedidos = aprovador("pedido");
export {
  aprovarOrcamentos,
  aprovarPedidos
};
