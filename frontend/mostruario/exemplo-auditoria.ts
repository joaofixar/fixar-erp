// Auditoria de exemplo: a tela livre de backend/prog/etc/auditoria com dados na memória.
// Responde às mesmas consultas (registros e registro), com os mesmos filtros.
import type * as z from "zod/mini";
import type { Fonte } from "../src/desktop";

type Registro = {
  id: string;
  acao: string;
  quem: string;
  login: string;
  tabela: string;
  registro: string;
  quando: string;
  ip: string;
  campos: { campo: string; de?: string; para: string; longo: boolean }[];
};

const espera = (ms: number) => new Promise((pronto) => setTimeout(pronto, ms));

const REGISTROS: Registro[] = [
  {
    id: "3",
    acao: "Alteração",
    quem: "ANA SOUZA",
    login: "ana",
    tabela: "D022",
    registro: "10",
    quando: "04/12/2026 10:20:30",
    ip: "10.0.0.1",
    campos: [
      { campo: "Nome_Empresa", de: "TRANSPORTES VELHA", para: "TRANSPORTES NOVA", longo: false },
      { campo: "Observacao", de: "", para: "x".repeat(600), longo: true },
    ],
  },
  {
    id: "2",
    acao: "Inclusão",
    quem: "BRUNO LIMA",
    login: "bruno",
    tabela: "D024",
    registro: "15",
    quando: "03/12/2026 08:00:00",
    ip: "10.0.0.2",
    campos: [{ campo: "Nome_Empresa", para: "ACME LTDA", longo: false }],
  },
  {
    id: "1",
    acao: "Exclusão",
    quem: "ANA SOUZA",
    login: "ana",
    tabela: "D013",
    registro: "92",
    quando: "02/12/2026 17:45:10",
    ip: "10.0.0.1",
    campos: [],
  },
];

const ACOES: Record<string, string> = { I: "Inclusão", U: "Alteração", D: "Exclusão" };

function diaIso(valor: string | undefined): string | null {
  if (!valor) return null;
  const iso = /^(\d{4}-\d{2}-\d{2})/.exec(valor.trim());
  if (iso?.[1]) return iso[1];
  const br = /^(\d{2})\/(\d{2})\/(\d{4})/.exec(valor.trim());
  return br?.[1] && br[2] && br[3] ? `${br[3]}-${br[2]}-${br[1]}` : null;
}

function filtrar(dados: Record<string, string>): Registro[] {
  const de = diaIso(dados["de"]);
  const ate = diaIso(dados["ate"]);
  return REGISTROS.filter((item) => {
    const dia = diaIso(item.quando.slice(0, 10));
    return (
      (!dados["tabela"] || item.tabela === dados["tabela"].toUpperCase()) &&
      (!dados["registro"] || item.registro === dados["registro"]) &&
      (!dados["acao"] || item.acao === ACOES[dados["acao"]]) &&
      (!dados["quem"] || (item.quem + " " + item.login).toLowerCase().includes(dados["quem"].toLowerCase())) &&
      (de === null || (dia !== null && dia >= de)) &&
      (ate === null || (dia !== null && dia <= ate))
    );
  });
}

export function auditoria(): Fonte {
  return {
    id: "exemplo/auditoria",
    lista: () => Promise.reject(new Error("A auditoria não tem lista.")),
    formulario: () => Promise.reject(new Error("A auditoria não tem formulário.")),
    gravar: () => Promise.reject(new Error("A auditoria não grava.")),
    async consultar<T>(nome: string, dados: Record<string, string>, esquema: z.ZodMiniType<T>): Promise<T> {
      await espera(120);
      if (nome === "registros") {
        const achados = filtrar(dados);
        const linhas = achados.map(({ campos, ...linha }) => ({ ...linha, detalhe: campos.length > 0 }));
        return esquema.parse({ linhas, total: linhas.length, pagina: 1, porPagina: 20 });
      }
      const achado = REGISTROS.find((item) => item.id === dados["id"]);
      if (!achado) throw new Error("Não encontrado.");
      return esquema.parse(achado);
    },
  };
}
