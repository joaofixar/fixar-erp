// Fonte de exemplo da célula editável (ADR 0025): marcas com nome (texto, maiúsculas), ativo
// (escolha) e desconto (valor com casas). A aba Inativas é outra lista da mesma tela, e grava
// pelo mesmo celula/ com a aba. Marca vazia ou desconto acima de 100 voltam com o erro.
import type { CampoDoFormulario, CelulaGravada, Fonte, Lista } from "../src/desktop";
import { arquivoDeExemplo } from "./arquivo-de-exemplo";

const espera = (ms: number) => new Promise((resolver) => window.setTimeout(resolver, ms));

type Marca = { id: number; nome: string; ativo: string; desconto: number };

const ATIVO = [
  { valor: "S", rotulo: "Sim" },
  { valor: "N", rotulo: "Não" },
];

const emReais = (valor: number) => valor.toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export function marcas(): Fonte {
  const todas: Marca[] = ["ACME", "BOSCH", "CISER", "FISCHER", "MAKITA", "STANLEY", "TRAMONTINA", "VONDER"].map(
    (nome, indice) => ({ id: indice + 1, nome, ativo: indice % 4 === 3 ? "N" : "S", desconto: indice * 2.5 }),
  );
  const celulas = (marca: Marca) => [String(marca.id), marca.nome, marca.ativo === "S" ? "Sim" : "Não", emReais(marca.desconto)];

  return {
    id: "exemplo/marcas",
    async lista(_filtro, numero, aba = ""): Promise<Lista> {
      await espera(100);
      const linhas = todas.filter((marca) => marca.ativo === (aba === "inativas" ? "N" : "S"));
      return {
        titulo: "Marcas",
        colunas: [
          { id: "id", rotulo: "Id", tipo: "numero", estreita: true },
          { id: "nome", rotulo: "Marca", tipo: "texto", editavel: { tipo: "texto", maximo: 20, maiusculas: true, todos: false } },
          { id: "ativo", rotulo: "Ativo", tipo: "texto", estreita: true, editavel: { tipo: "escolha", opcoes: ATIVO, todos: false } },
          { id: "desconto", rotulo: "Desconto %", tipo: "numero", editavel: { tipo: "valor", casas: 2, todos: true } },
        ],
        filtros: [],
        linhas: linhas.map((marca) => ({ chave: String(marca.id), titulo: marca.nome, celulas: celulas(marca) })),
        total: linhas.length,
        pagina: numero,
        porPagina: 20,
        incluir: { permitido: false, motivo: "Só a célula se edita neste exemplo." },
        janela: { incluir: "Incluir marca", editar: "Marca", largura: 420 },
        ...(aba ? {} : { abas: [{ id: "", rotulo: "Ativas" }, { id: "inativas", rotulo: "Inativas" }] }),
      };
    },
    exportar(formato, _filtro, aba = "") {
      const linhas = todas.filter((marca) => marca.ativo === (aba === "inativas" ? "N" : "S"));
      return arquivoDeExemplo(
        formato,
        "Marcas",
        ["Id", "Marca", "Ativo", "Desconto %"],
        linhas.map((marca) => celulas(marca)),
      );
    },
    async formulario(chave) {
      const marca = todas.find((item) => String(item.id) === chave);
      const campos: CampoDoFormulario[] = [{ id: "nome", rotulo: "Marca", tipo: "texto", valor: marca?.nome ?? "", somenteLeitura: true }];
      return { chave, campos, gravar: { permitido: false, motivo: "Só a célula se edita neste exemplo." } };
    },
    gravar: async () => ({ ok: false, geral: "Só a célula se edita neste exemplo." }),
    async celula(chave, campo, valor): Promise<CelulaGravada> {
      await espera(300);
      const marca = todas.find((item) => String(item.id) === chave);
      if (!marca) return { ok: false, erro: "Registro não encontrado." };
      if (campo === "nome") {
        if (valor.trim() === "") return { ok: false, erro: "Informe a marca." };
        marca.nome = valor.trim().toUpperCase();
      } else if (campo === "ativo") {
        marca.ativo = valor === "N" ? "N" : "S";
      } else if (campo === "desconto") {
        const numero = Number(valor.replace(/\./g, "").replace(",", "."));
        if (!Number.isFinite(numero) || numero > 100) return { ok: false, erro: "O desconto vai de 0 a 100." };
        marca.desconto = numero;
      } else {
        return { ok: false, erro: "Não encontrado." };
      }
      return { ok: true, chave, celula: celulas(marca)[["id", "nome", "ativo", "desconto"].indexOf(campo)] ?? "" };
    },
  };
}
