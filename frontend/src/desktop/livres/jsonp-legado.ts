// As rotas AJAX do Hardness respondem JSONP (form_func-ajax.php e grid_func-ajax.php, última
// linha): o callback fixo é tirado aqui e vale a última chamada dele, porque um aviso do PHP
// pode vir antes. As pontes com o legado (faturar, gerar NF-e) passam por aqui.
const CALLBACK = "fxLegado";

// caminho: a rota sem a ação, como "/ven/ven002/form_func-ajax/". o que: para a mensagem de falha.
export async function chamarLegado<T>(caminho: string, acao: string, parametros: Record<string, string>, oQue: string): Promise<T> {
  const busca = new URLSearchParams({ ajax: "true", ...parametros, callback: CALLBACK });
  const resposta = await fetch(caminho + acao + "/?" + busca.toString(), {
    credentials: "same-origin",
    headers: { "X-Requested-With": "XMLHttpRequest" },
  });
  if (!resposta.ok) throw new Error("O sistema não respondeu ao " + oQue + " (" + resposta.status + ").");
  const texto = await resposta.text();
  const inicio = texto.lastIndexOf(CALLBACK + "(");
  const fim = texto.lastIndexOf(")");
  if (inicio < 0 || fim <= inicio) throw new Error("O sistema respondeu fora do esperado ao " + oQue + ".");
  return JSON.parse(texto.slice(inicio + CALLBACK.length + 1, fim)) as T;
}

// As mensagens do legado vêm com <br>, <b> e entidades. Aqui viram texto com quebra de linha.
export function textoDoLegado(valor: unknown): string {
  if (typeof valor !== "string") return "";
  const comQuebras = valor.replace(/<br\s*\/?>/gi, "\n").replace(/<\/p>/gi, "\n");
  const doc = new DOMParser().parseFromString(comQuebras, "text/html");
  return (doc.body.textContent ?? "").replace(/\n{3,}/g, "\n\n").trim();
}
