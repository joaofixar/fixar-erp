// Condições de pagamento de exemplo: a lista das faixas (backend/prog/ven/condicoes) e a faixa
// na janela livre, com valores e a lista de condições. Grava em memória.
import type * as z from "zod/mini";
import type { Fonte, Gravacao, Lista } from "../src/desktop";
import { arquivoDeExemplo } from "./arquivo-de-exemplo";

type Faixa = { id: string; minimo: string; maximo: string; condicoes: string[] };

const espera = (ms: number) => new Promise((pronto) => setTimeout(pronto, ms));

export function condicoes(): Fonte {
  const faixas: Faixa[] = [
    { id: "1", minimo: "300,00", maximo: "500,00", condicoes: ["15", "21"] },
    { id: "4", minimo: "1.201,00", maximo: "2.000,00", condicoes: ["28", "35", "28/42", "28/35/42"] },
    { id: "8", minimo: "12.001,00", maximo: "100.000,00", condicoes: ["30", "42", "30/45/60", "30/60", "30/60/90", "30/45/60/75/90"] },
  ];
  let proximo = 9;
  const lista = (): Lista => ({
    titulo: "Condições de pagamento",
    colunas: [
      { id: "id", rotulo: "Id", tipo: "numero", estreita: true },
      { id: "parcelas", rotulo: "Parcelas", tipo: "texto" },
      { id: "Minimo", rotulo: "Valor mínimo", tipo: "numero", estreita: true },
      { id: "Maximo", rotulo: "Valor máximo", tipo: "numero", estreita: true },
    ],
    filtros: [{ id: "parcelas", rotulo: "Parcelas", tipo: "texto" }],
    linhas: faixas.map((faixa) => ({
      chave: faixa.id,
      titulo: "Faixa " + faixa.minimo + " a " + faixa.maximo,
      celulas: [faixa.id, faixa.condicoes.join(" - "), faixa.minimo, faixa.maximo],
    })),
    total: faixas.length,
    pagina: 1,
    porPagina: 20,
    incluir: { permitido: true },
    edicao: "livre",
    janela: { incluir: "Condição de pagamento", editar: "Condição de pagamento", largura: 560 },
  });
  return {
    id: "exemplo/condicoes",
    async lista() {
      await espera(100);
      return lista();
    },
    exportar(formato) {
      const atual = lista();
      return arquivoDeExemplo(formato, atual.titulo, atual.colunas.map((coluna) => coluna.rotulo), atual.linhas.map((linha) => linha.celulas));
    },
    formulario: () => Promise.reject(new Error("A faixa edita na janela livre.")),
    gravar: () => Promise.reject(new Error("A faixa grava por comando.")),
    async consultar<T>(nome: string, dados: Record<string, string>, esquema: z.ZodMiniType<T>): Promise<T> {
      await espera(80);
      if (nome !== "faixa") throw new Error("Consulta desconhecida.");
      if (!dados["id"]) return esquema.parse({ id: "", minimo: "", maximo: "", condicoes: [] });
      const achada = faixas.find((faixa) => faixa.id === dados["id"]);
      if (!achada) throw new Error("Não encontrado.");
      return esquema.parse({ ...achada, condicoes: [...achada.condicoes] });
    },
    async comando(nome: string, chave: string, dados: Record<string, string> = {}): Promise<Gravacao> {
      await espera(120);
      if (nome === "excluir") {
        const indice = faixas.findIndex((faixa) => faixa.id === chave);
        if (indice >= 0) faixas.splice(indice, 1);
        return { ok: true, chave: "" };
      }
      const lidas = (dados["condicoes"] ?? "").split("\n").filter(Boolean);
      if (lidas.length === 0) return { ok: false, erros: { condicoes: "Inclua ao menos uma condição." } };
      if (!dados["minimo"]) return { ok: false, erros: { minimo: "Informe o valor." } };
      if (!dados["maximo"]) return { ok: false, erros: { maximo: "Informe o valor." } };
      const faixa = { id: chave || String(proximo++), minimo: dados["minimo"], maximo: dados["maximo"], condicoes: lidas };
      const indice = faixas.findIndex((atual) => atual.id === faixa.id);
      if (indice >= 0) faixas[indice] = faixa;
      else faixas.push(faixa);
      return { ok: true, chave: faixa.id };
    },
  };
}
