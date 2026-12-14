/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */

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

export {
  chamarLegado,
  textoDoLegado
};
