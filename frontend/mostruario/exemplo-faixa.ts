// A faixa mista do mostruário: outra lista desta tela, outra tela, a lupa no filtro
// e o botão que traz o item da faixa. Nada vai ao servidor.
import type { Fonte, Gravacao, Lista, ValoresDoFiltro } from "../src/desktop";

const espera = (ms: number) => new Promise((resolver) => window.setTimeout(resolver, ms));

const VAZIO = async (chave: string): Promise<Gravacao> => ({ ok: true, chave });

function formularioVazio(chave: string) {
  return Promise.resolve({
    chave,
    campos: [{ id: "nome", rotulo: "Nome", tipo: "texto" as const, valor: "" }],
    gravar: { permitido: true },
  });
}

export const ROTA_DAS_MARCAS = "exemplo/marcas/";
export const ROTA_DOS_FORNECEDORES = "exemplo/fornecedores/";

export function marcasDaFaixa(): Fonte {
  return {
    id: ROTA_DAS_MARCAS,
    async lista(): Promise<Lista> {
      await espera(80);
      return {
        titulo: "Marcas",
        colunas: [{ id: "nome", rotulo: "Marca", tipo: "texto" }],
        filtros: [{ id: "nome", rotulo: "Marca", tipo: "texto" }],
        linhas: [{ chave: "1", titulo: "PROVA MARCA", celulas: ["PROVA MARCA"] }],
        total: 1,
        pagina: 1,
        porPagina: 20,
        incluir: { permitido: true },
        janela: { incluir: "Incluir marca", editar: "Marca" },
      };
    },
    formulario: formularioVazio,
    gravar: VAZIO,
  };
}

export function fornecedoresDaLupa(): Fonte {
  const linhas = [
    { chave: "1", titulo: "ALFA" },
    { chave: "2", titulo: "BETA" },
  ];
  return {
    id: ROTA_DOS_FORNECEDORES,
    async lista(filtro: ValoresDoFiltro): Promise<Lista> {
      await espera(40);
      const nome = (filtro["nome"] ?? "").toUpperCase();
      const achados = linhas.filter((linha) => linha.titulo.includes(nome));
      return {
        titulo: "Fornecedores",
        colunas: [{ id: "nome", rotulo: "Nome", tipo: "texto" }],
        filtros: [{ id: "nome", rotulo: "Nome", tipo: "texto" }],
        linhas: achados.map((linha) => ({ chave: linha.chave, titulo: linha.titulo, celulas: [linha.titulo] })),
        total: achados.length,
        pagina: 1,
        porPagina: 20,
        incluir: { permitido: false, motivo: "A lupa só escolhe." },
        janela: { incluir: "Fornecedor", editar: "Fornecedor" },
      };
    },
    formulario: formularioVazio,
    gravar: VAZIO,
  };
}

export function configuracaoDaFaixa(): Fonte {
  return {
    id: "exemplo/faixa/",
    async lista(_filtro, _pagina, aba = ""): Promise<Lista> {
      await espera(40);
      if (aba === "inativas") {
        return {
          titulo: "Inativas",
          colunas: [{ id: "nome", rotulo: "Departamento", tipo: "texto" }],
          filtros: [],
          linhas: [{ chave: "9", celulas: ["INATIVA"] }],
          total: 1,
          pagina: 1,
          porPagina: 20,
          incluir: { permitido: true },
          janela: { incluir: "Departamento", editar: "Departamento" },
        };
      }
      return {
        titulo: "Departamentos",
        colunas: [{ id: "nome", rotulo: "Departamento", tipo: "texto" }],
        filtros: [{ id: "fornecedor", rotulo: "Fornecedor", tipo: "busca", busca: { rota: ROTA_DOS_FORNECEDORES } }],
        linhas: [{ chave: "3", celulas: ["COMPRAS"] }],
        total: 1,
        pagina: 1,
        porPagina: 20,
        incluir: { permitido: true },
        janela: { incluir: "Departamento", editar: "Departamento" },
        abas: [
          { id: "", rotulo: "Departamentos" },
          { id: "inativas", rotulo: "Inativas" },
          { id: "marcas", rotulo: "Marcas", rota: ROTA_DAS_MARCAS },
        ],
        comandos: [
          {
            nome: "ver-marcas",
            rotulo: "Ver marcas",
            permitido: { permitido: true },
            onde: "lista",
            aba: "marcas",
          },
        ],
      };
    },
    formulario: formularioVazio,
    gravar: VAZIO,
    daRota(rota) {
      if (rota === ROTA_DOS_FORNECEDORES) return fornecedoresDaLupa();
      throw new Error("Não há lista para esta busca.");
    },
  };
}
