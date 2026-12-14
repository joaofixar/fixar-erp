// Análise de Orçamento de exemplo: a fila de backend/prog/ven/analiseorcamento, com Aprovar e
// Negar nos marcados, e o orçamento na janela do C.R.M. só para leitura (Crm\Analise::documento).
import type * as z from "zod/mini";
import type { Fonte, Lista } from "../src/desktop";
import { crm } from "./exemplo-crm";

const SO_LEITURA = {
  permitido: false,
  motivo:
    "Na análise o documento é só para leitura. Aprove ou negue pela lista.",
};

function fila(): Lista {
  return {
    titulo: "Análise de Orçamento",
    colunas: [
      { id: "T003_Id", rotulo: "Orçamento", tipo: "numero", estreita: true },
      {
        id: "T003_Data_Emissao",
        rotulo: "Emissão",
        tipo: "texto",
        estreita: true,
      },
      {
        id: "T003_Flag_Alcada",
        rotulo: "Alçada",
        tipo: "texto",
        estreita: true,
      },
      { id: "D024_Nome_Empresa", rotulo: "Cliente", tipo: "texto" },
      { id: "Doc", rotulo: "Doc", tipo: "texto", estreita: true },
      { id: "Total", rotulo: "Valor total", tipo: "numero", estreita: true },
      {
        id: "Desconto",
        rotulo: "Desconto total",
        tipo: "numero",
        estreita: true,
      },
      { id: "T003_Motivo_Pedido_Liberacao", rotulo: "Motivo", tipo: "texto" },
      { id: "Vendedor", rotulo: "Vendedor", tipo: "texto", estreita: true },
    ],
    filtros: [],
    linhas: [
      {
        chave: "40",
        titulo: "ACME",
        celulas: [
          "40",
          "04/12/2026",
          "S",
          "ACME INDUSTRIA LTDA",
          "NFe",
          "12.480,00",
          "1.310,40",
          "Desconto acima da alçada",
          "Ana",
        ],
      },
      {
        chave: "39",
        titulo: "BETA",
        celulas: [
          "39",
          "02/12/2026",
          "S",
          "BETA COMERCIO",
          "NFe",
          "3.215,90",
          "0,00",
          "Prazo médio acima de 45 dias",
          "Ana",
        ],
      },
    ],
    total: 2,
    pagina: 1,
    porPagina: 20,
    incluir: {
      permitido: false,
      motivo: "O orçamento nasce em Orçamentos e pedidos.",
    },
    edicao: "livre",
    semIncluir: true,
    janela: { incluir: "Orçamento", editar: "Orçamento", largura: 930 },
    comandos: [
      {
        nome: "aprovarMarcados",
        rotulo: "Aprovar",
        permitido: { permitido: true },
        onde: "selecao",
      },
      {
        nome: "negarMarcados",
        rotulo: "Negar",
        permitido: { permitido: true },
        onde: "selecao",
        perigo: true,
        descricao: "O vendedor vê o motivo no orçamento.",
        campos: [
          {
            id: "motivo",
            rotulo: "Motivo",
            tipo: "area",
            valor: "",
            obrigatorio: true,
            maximo: 500,
          },
        ],
      },
    ],
  };
}

export function analiseDeOrcamento(): Fonte {
  const doCrm = crm();
  return {
    id: "exemplo/analise",
    lista: async () => fila(),
    formulario: () =>
      Promise.reject(new Error("A análise abre na janela do C.R.M.")),
    gravar: () => Promise.reject(new Error("A análise não grava.")),
    async consultar<T>(
      nome: string,
      dados: Record<string, string>,
      esquema: z.ZodMiniType<T>,
    ): Promise<T> {
      const documento = (await doCrm.consultar!(nome, dados, {
        parse: (v: unknown) => v,
      } as unknown as z.ZodMiniType<Record<string, unknown>>)) as Record<
        string,
        unknown
      >;
      const {
        aprovar: _aprovar,
        liberar: _liberar,
        separar: _separar,
        ...resto
      } = documento;
      return esquema.parse({
        ...resto,
        gravar: SO_LEITURA,
        editarItens: SO_LEITURA,
        gerar: SO_LEITURA,
        somenteLeitura: true,
      });
    },
    async comando(
      nome: string,
      _chave: string,
      _dados?: Record<string, string | File>,
      chaves?: string[],
    ) {
      return {
        ok: false as const,
        geral:
          "O mostruário não " +
          (nome === "negarMarcados" ? "nega" : "aprova") +
          " (" +
          (chaves ?? []).join(", ") +
          ").",
      };
    },
  };
}
