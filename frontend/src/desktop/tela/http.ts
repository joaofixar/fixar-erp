// A Fonte do servidor: a tela pedida em JSON na própria rota dela (docs/adr/0020).
// Toda resposta é conferida contra o contrato antes de chegar à tela.
import type * as z from "zod/mini";
import { Calculo, CelulaGravada, Conferencia, Formulario, Gravacao, GravacaoDoArranjo, Inspetor, Lista, Opcoes, type Fonte } from "./contrato";

// A sessão acabou (401). A tela oferece entrar de novo em vez de tentar de novo.
export class SessaoTerminada extends Error {}

const SEM_RESPOSTA = "Sem resposta do servidor. Confira a conexão e tente de novo.";
const FORA_DO_ACORDO = "A resposta do servidor não veio no formato esperado";

function mensagemDoServidor(dados: unknown, status: number): string {
  if (typeof dados === "object" && dados !== null && "erro" in dados && typeof dados.erro === "string") {
    return dados.erro;
  }
  return "O servidor respondeu " + status + ".";
}

async function pedir<T>(esquema: z.ZodMiniType<T>, url: string, corpo?: URLSearchParams | FormData): Promise<T> {
  let resposta: Response;
  try {
    resposta = await fetch(url, {
      method: corpo ? "POST" : "GET",
      body: corpo,
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
  } catch (erro) {
    // Sem rede o fetch rejeita com TypeError: o shell, quando há, mostra o aviso de conexão e
    // sonda o servidor até ele voltar.
    if ((erro as { name?: unknown } | null)?.name === "TypeError") window.dispatchEvent(new Event("fx:sem-resposta"));
    throw new Error(SEM_RESPOSTA);
  }
  let dados: unknown = null;
  try {
    dados = await resposta.json();
  } catch {
    if (resposta.ok) throw new Error(FORA_DO_ACORDO + ".");
  }
  if (resposta.status === 401) {
    // No shell a página inteira vai para o login (shell/carga.tsx); fora dele, a tela oferece entrar de novo.
    window.dispatchEvent(new Event("fx:sessao-terminada"));
    throw new SessaoTerminada(mensagemDoServidor(dados, 401));
  }
  if (!resposta.ok) throw new Error(mensagemDoServidor(dados, resposta.status));
  const lido = esquema.safeParse(dados);
  if (!lido.success) {
    const onde = lido.error.issues[0]?.path.join(".") ?? "";
    throw new Error(FORA_DO_ACORDO + (onde ? " (" + onde + ")." : "."));
  }
  return lido.data;
}

function consulta(valores: Record<string, string>): string {
  const texto = new URLSearchParams(valores).toString();
  return texto ? "?" + texto : "";
}

// csv/ e pdf/ na lista principal; lista/{aba}/csv/ e lista/{aba}/pdf/ na aba. A filha já traz a
// rota dela em id, então o arquivo sai dessa rota. ordem ausente: vale a gravada, como na lista.
function urlDaExportacao(rota: string, formato: "csv" | "pdf", filtro: Record<string, string>, aba: string, ordem?: string): string {
  return rota + (aba ? "lista/" + encodeURIComponent(aba) + "/" : "") + formato + "/" + consulta({ ...filtro, ...(ordem !== undefined ? { ordem } : {}) });
}

function emTexto(dados: FormData): URLSearchParams {
  const corpo = new URLSearchParams();
  for (const [nome, valor] of dados) {
    if (typeof valor === "string") corpo.append(nome, valor);
  }
  return corpo;
}

/** rota: a da tela, como "/fx/cad/clientes/". */
export function fonteHttp(rota: string): Fonte {
  return {
    id: rota,
    ajustaTamanho: true,
    // ordem ausente: vale a gravada. ordem vazia: esta leitura pede a ordem da tela.
    lista: (filtro, pagina, aba = "", ordem?: string, tamanho?: number) =>
      pedir(
        Lista,
        rota +
          (aba ? "lista/" + encodeURIComponent(aba) + "/" : "") +
          consulta({
            ...filtro,
            pagina: String(pagina),
            ...(tamanho !== undefined ? { tamanho: String(tamanho) } : {}),
            ...(ordem !== undefined ? { ordem } : {}),
          }),
      ),
    exportar: (formato, filtro, aba = "", ordem) => urlDaExportacao(rota, formato, filtro, aba, ordem),
    gravarArranjo(aba, arranjo) {
      const corpo = new URLSearchParams();
      if ("restaurar" in arranjo) {
        corpo.set("restaurar", "1");
      } else {
        if (arranjo.ordem) corpo.set("ordem", arranjo.ordem);
        for (const id of arranjo.colunas) corpo.append("colunas[]", id);
        for (const id of arranjo.escondidas) corpo.append("escondidas[]", id);
        for (const [id, px] of Object.entries(arranjo.larguras ?? {})) corpo.append(`larguras[${id}]`, String(px));
        if (arranjo.congelada) corpo.set("congelada", arranjo.congelada);
      }
      return pedir(GravacaoDoArranjo, rota + (aba ? "lista/" + encodeURIComponent(aba) + "/" : ""), corpo);
    },
    formulario: (chave) => pedir(Formulario, rota + "form/" + consulta(chave ? { acaoId: chave } : {})),
    inspetor: (chave, aba) => pedir(Inspetor, rota + "inspetor/" + encodeURIComponent(chave) + "/" + consulta(aba ? { aba } : {})),
    gravar(chave, dados) {
      const corpo = emTexto(dados);
      if (chave) corpo.set("acaoId", chave);
      return pedir(Gravacao, rota + "form/", corpo);
    },
    opcoes: async (campo, valor) => (await pedir(Opcoes, rota + "form/opcoes/" + consulta({ campo, valor }))).opcoes,
    consultar: (nome, dados, esquema) => pedir(esquema, rota + "consulta/" + encodeURIComponent(nome) + "/" + consulta(dados)),
    conferir: (nome, dados) => pedir(Conferencia, rota + "consulta/" + encodeURIComponent(nome) + "/" + consulta(dados)),
    calcular(campo, valores, chave) {
      const corpo = new URLSearchParams({ ...valores, campo });
      if (chave) corpo.set("acaoId", chave);
      return pedir(Calculo, rota + "form/calcular/", corpo);
    },
    comando(nome, chave, dados = {}, chaves = []) {
      // Com arquivo, multipart (o PHP o recebe em $_FILES, pelo id do campo); sem, como formulário.
      const comArquivo = Object.values(dados).some((valor) => valor instanceof File);
      const corpo = comArquivo ? new FormData() : new URLSearchParams();
      for (const [campo, valor] of Object.entries(dados)) {
        if (valor instanceof File) (corpo as FormData).append(campo, valor, valor.name);
        else corpo.append(campo, valor);
      }
      corpo.set("chave", chave);
      for (const marcada of chaves) corpo.append("chaves[]", marcada);
      return pedir(Gravacao, rota + "comando/" + encodeURIComponent(nome) + "/", corpo);
    },
    daRota: fonteHttp,
    celula: (chave, campo, valor, aba = "") =>
      pedir(
        CelulaGravada,
        rota + (aba ? "lista/" + encodeURIComponent(aba) + "/" : "") + "celula/",
        new URLSearchParams({ chave, campo, valor }),
      ),
    marcar: (chave, valor) => pedir(CelulaGravada, rota + "marcar/", new URLSearchParams({ chave, valor })),
  };
}
