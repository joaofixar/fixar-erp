// Ponte com o Faturar do pedido no Hardness (ven002), enquanto as regras dele não migram para o
// framework. O Liberar para Expedição do desktop novo segue o mesmo caminho do botão Faturar do
// legado (src/hardness3/prog/ven/ven002/content.php:606-750): confere a alçada, pergunta, fatura
// ou manda para análise. Alçada, crédito, estoque, transporte e pedido para a matriz ficam
// iguais aos de hoje. Quando o VEN002::faturarPedido migrar, este arquivo sai.
//
// As rotas respondem JSONP (form_func-ajax.php, última linha); o callback fixo é tirado aqui.

type Resposta = { code: unknown; data: unknown };

const CALLBACK = "fxFaturar";

async function chamar(acao: string, parametros: Record<string, string>): Promise<Resposta> {
  const busca = new URLSearchParams({ ajax: "true", ...parametros, callback: CALLBACK });
  const resposta = await fetch("/ven/ven002/form_func-ajax/" + acao + "/?" + busca.toString(), {
    credentials: "same-origin",
    headers: { "X-Requested-With": "XMLHttpRequest" },
  });
  if (!resposta.ok) throw new Error("O sistema não respondeu ao liberar o pedido (" + resposta.status + ").");
  const texto = await resposta.text();
  // Aviso do PHP pode vir antes; vale a última chamada do callback.
  const inicio = texto.lastIndexOf(CALLBACK + "(");
  const fim = texto.lastIndexOf(")");
  if (inicio < 0 || fim <= inicio) throw new Error("O sistema respondeu fora do esperado ao liberar o pedido.");
  return JSON.parse(texto.slice(inicio + CALLBACK.length + 1, fim)) as Resposta;
}

// As mensagens do legado vêm com <br>, <b> e entidades. Aqui viram texto com quebra de linha.
export function textoDoLegado(valor: unknown): string {
  if (typeof valor !== "string") return "";
  const comQuebras = valor.replace(/<br\s*\/?>/gi, "\n").replace(/<\/p>/gi, "\n");
  const doc = new DOMParser().parseFromString(comQuebras, "text/html");
  return (doc.body.textContent ?? "").replace(/\n{3,}/g, "\n\n").trim();
}

export type Alcada =
  | { tipo: "liberado" }
  | { tipo: "erro"; texto: string }
  // Exige maior alçada: o legado pergunta se manda para análise, levando o code de volta.
  | { tipo: "analise"; codigo: string; texto: string };

// verificaAlcadaNovo (form_func-ajax.php:1524): true libera, 'erro' recusa, o resto pede análise.
export async function conferirAlcada(pedido: string): Promise<Alcada> {
  const r = await chamar("verificaAlcadaNovo", { T005_Id: pedido, acao: "faturar" });
  if (r.code === true) return { tipo: "liberado" };
  if (r.code === "erro") return { tipo: "erro", texto: textoDoLegado(r.data) };
  return { tipo: "analise", codigo: String(r.code), texto: textoDoLegado(r.data) };
}

// faturarPedido (form_func-ajax.php:736): true fatura; senão a lista de validações.
export async function faturar(pedido: string): Promise<{ ok: boolean; texto: string }> {
  const r = await chamar("faturarPedido", { T005_Id: pedido });
  return { ok: r.code === true, texto: textoDoLegado(r.data) };
}

// abortouFaturarPedido (form_func-ajax.php:756): registra no histórico que a pessoa desistiu.
export async function desistir(pedido: string): Promise<void> {
  await chamar("abortouFaturarPedido", { T005_Id: pedido });
}

// enviarParaAnalise (form_func-ajax.php:1282), com o code da alçada.
export async function pedirAnalise(pedido: string, codigo: string): Promise<{ ok: boolean; texto: string }> {
  const r = await chamar("enviarParaAnalise", { T005_Id: pedido, alcadaUpdate: codigo, acao: "faturar" });
  return { ok: r.code === true, texto: textoDoLegado(r.data) };
}

// validarCamposNFe (form_func-ajax.php:767): com a C031 validarNFEFaturarPedido = N responde true.
// Com S, devolve os alertas e o legado deixa continuar mesmo assim.
export async function conferirNFe(pedido: string): Promise<{ ok: boolean; texto: string }> {
  const r = await chamar("validarCamposNFe", { T005_Id: pedido });
  return { ok: r.code === true, texto: textoDoLegado(r.data) };
}
