// C.R.M. de exemplo: a lista padrão de backend/prog/ven/crm (orçamentos e a aba Pedidos),
// com a edição na janela livre, e o documento por consultar(). Dois orçamentos e um pedido.
import type * as z from "zod/mini";
import type { Fonte, Lista, ValoresDoFiltro } from "../src/desktop";
import { arquivoDeExemplo } from "./arquivo-de-exemplo";

type Item = {
  id: string;
  confirmado?: boolean;
  item: string;
  codigo: string;
  produto: string;
  unidade: string;
  quantidade: string;
  marca: string;
  estoque: string;
  oc: string;
  op: string;
  precoTabela: string;
  desconto: string;
  precoVenda: string;
  total: string;
};

type Parcela = { numero: string; prazo: string; vencimento: string; valor: string };

// A foto de exemplo do histórico: um quadrado com a inicial, sem arquivo de fora.
const AVATAR_DE_EXEMPLO =
  "data:image/svg+xml," +
  encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#2f5d9e"/><circle cx="32" cy="25" r="12" fill="#eaf0f8"/><rect x="12" y="42" width="40" height="22" rx="11" fill="#eaf0f8"/></svg>');

type Evento = { quando: string; quem: string; texto: string; avatar?: string };

type Totais = {
  tabela: string;
  desconto: string;
  descontoPercentual: string;
  produtos: string;
  frete: string;
  total: string;
};

type Orcamento = {
  id: string;
  emissao: string;
  cliente: string;
  documentoCliente: string;
  cfop: string;
  ordemCompra: string;
  prazoEntrega: string;
  observacao: string;
  listaPreco: string;
  forma: string;
  validade: string;
  condicoes: string[];
  parcelas: Parcela[];
  prazoMedio: string;
  total: string;
  totais: Totais;
  status: string;
  alcada: string;
  aprovacao: string;
  anexos: number;
  historico: Evento[];
  flag: string;
  vendedor: string;
  precoBruto: boolean;
  pedido: string | null;
  itens: Item[];
};

type Pedido = {
  id: string;
  emissao: string;
  cliente: string;
  documentoCliente: string;
  cfop: string;
  ordemCompra: string;
  prazoEntrega: string;
  observacao: string;
  listaPreco: string;
  forma: string;
  validade: string;
  condicoes: string[];
  parcelas: Parcela[];
  prazoMedio: string;
  total: string;
  totais: Totais;
  status: string;
  alcada: string;
  aprovacao: string;
  anexos: number;
  historico: Evento[];
  vendedor: string;
  precoBruto: boolean;
  orcamento: string;
  itens: Item[];
};

const PARA = {
  id: "1",
  item: "1",
  codigo: "M8",
  produto: "Parafuso sextavado M8",
  unidade: "UN",
  quantidade: "100,000",
  marca: "CISER",
  estoque: "1.200,00",
  oc: "40,00",
  op: "",
  precoTabela: "15,80",
  desconto: "5,0",
  precoVenda: "15,01",
  total: "1.501,00",
};

const TOTAIS_PARA: Totais = {
  tabela: "1.580,00",
  desconto: "79,00",
  descontoPercentual: "5,0",
  produtos: "1.501,00",
  frete: "0,00",
  total: "1.501,00",
};

const ORCAMENTOS: Orcamento[] = [
  {
    id: "40",
    emissao: "04/12/2026",
    cliente: "ACME",
    documentoCliente: "33.000.167/0001-01",
    cfop: "5102",
    ordemCompra: "OC-2026-118",
    prazoEntrega: "10 DIAS",
    observacao: "Entregar no galpão 2, com agendamento.",
    listaPreco: "Preço 1",
    forma: "Boleto",
    validade: "07/12/2026",
    condicoes: ["28", "35", "28/42", "28/35/42"],
    parcelas: [
      { numero: "1", prazo: "28", vencimento: "01/01/2027", valor: "500,33" },
      { numero: "2", prazo: "35", vencimento: "08/01/2027", valor: "500,33" },
      { numero: "3", prazo: "42", vencimento: "15/01/2027", valor: "500,34" },
    ],
    prazoMedio: "35",
    total: "1.501,00",
    totais: TOTAIS_PARA,
    status: "Em aberto",
    alcada: "Aprovada por BRUNO em 04/12/2026.",
    aprovacao: "Aprovada",
    anexos: 2,
    historico: [
      { quando: "2026-12-04 10:40:00", quem: "ANA", texto: "Gerou o Pedido Nº 9." },
      { quando: "2026-12-04 09:58:00", quem: "BRUNO", texto: "Aprovou o Orçamento na alçada.", avatar: AVATAR_DE_EXEMPLO },
      { quando: "2026-12-04 09:12:00", quem: "ANA", texto: "Incluiu o Orçamento." },
    ],
    flag: "P",
    vendedor: "ANA",
    precoBruto: false,
    pedido: "9",
    itens: [{ ...PARA, confirmado: true }, { ...PARA, id: "2", item: "2", codigo: "M10", produto: "Parafuso sextavado M10", confirmado: false }],
  },
  {
    id: "39",
    emissao: "02/12/2026",
    cliente: "VELHA",
    documentoCliente: "191.000.000-00",
    cfop: "5102",
    ordemCompra: "",
    prazoEntrega: "",
    observacao: "",
    listaPreco: "",
    forma: "",
    validade: "",
    condicoes: [],
    parcelas: [],
    prazoMedio: "",
    total: "80,00",
    totais: { tabela: "80,00", desconto: "0,00", descontoPercentual: "", produtos: "80,00", frete: "0,00", total: "80,00" },
    status: "Vencido",
    alcada: "",
    aprovacao: "",
    anexos: 0,
    historico: [],
    flag: "V",
    vendedor: "BRUNO",
    precoBruto: false,
    pedido: null,
    itens: [],
  },
];

const PEDIDOS: Pedido[] = [
  {
    id: "9",
    emissao: "04/12/2026",
    cliente: "ACME",
    documentoCliente: "33.000.167/0001-01",
    cfop: "5102",
    ordemCompra: "OC-2026-118",
    prazoEntrega: "10 DIAS",
    observacao: "Entregar no galpão 2, com agendamento.",
    listaPreco: "Preço 1",
    forma: "",
    validade: "07/12/2026",
    condicoes: ["28", "35", "28/42", "28/35/42"],
    parcelas: [
      { numero: "1", prazo: "28", vencimento: "01/01/2027", valor: "500,33" },
      { numero: "2", prazo: "35", vencimento: "08/01/2027", valor: "500,33" },
      { numero: "3", prazo: "42", vencimento: "15/01/2027", valor: "500,34" },
    ],
    prazoMedio: "35",
    total: "1.501,00",
    totais: TOTAIS_PARA,
    status: "Pendente",
    alcada: "",
    aprovacao: "",
    anexos: 0,
    historico: [{ quando: "04/12/2026 10:40", quem: "ANA", texto: "Gerado do Orçamento Nº 40." }],
    vendedor: "ANA",
    precoBruto: false,
    orcamento: "40",
    itens: [{ ...PARA, quantidade: "100,00" }],
  },
];

const STATUS = [
  { valor: "", rotulo: "Todos" },
  { valor: "P", rotulo: "Pendente" },
  { valor: "F", rotulo: "Finalizado" },
  { valor: "C", rotulo: "Cancelado" },
  { valor: "V", rotulo: "Vencido" },
  { valor: "A", rotulo: "Aprovado" },
  { valor: "N", rotulo: "Negado" },
  { valor: "L", rotulo: "Análise" },
];

const INCLUIR = { permitido: false, motivo: "A inclusão e a edição ainda não estão no desktop novo." };

const espera = (ms: number) => new Promise((pronto) => setTimeout(pronto, ms));

function diaIso(valor: string | undefined): string | null {
  if (!valor) return null;
  const iso = /^(\d{4}-\d{2}-\d{2})/.exec(valor.trim());
  if (iso?.[1]) return iso[1];
  const br = /^(\d{2})\/(\d{2})\/(\d{4})/.exec(valor.trim());
  return br?.[1] && br[2] && br[3] ? `${br[3]}-${br[2]}-${br[1]}` : null;
}

function noPeriodo(emissao: string, de: string | undefined, ate: string | undefined): boolean {
  const dia = diaIso(emissao);
  const inicio = diaIso(de);
  const fim = diaIso(ate);
  return (inicio === null || (dia !== null && dia >= inicio)) && (fim === null || (dia !== null && dia <= fim));
}

// O filtro da lista, com os nomes das colunas como no servidor; o período vem como campo[0]/campo[1].
function cabe(tabela: "T003" | "T005", filtro: ValoresDoFiltro, item: { id: string; cliente: string; vendedor: string; emissao: string; flag?: string }): boolean {
  const cliente = filtro["D024_Nome_Empresa, D024_Nome_Fantasia"];
  const vendedor = filtro["Vendedor.C007_Primeiro_Nome"];
  return (
    (!filtro[tabela + "_Id"] || item.id === filtro[tabela + "_Id"]) &&
    (!cliente || item.cliente.toLowerCase().includes(cliente.toLowerCase())) &&
    (!vendedor || item.vendedor.toLowerCase().includes(vendedor.toLowerCase())) &&
    (!filtro["T003_Flag_Status_Orcamento"] || item.flag === filtro["T003_Flag_Status_Orcamento"]) &&
    noPeriodo(item.emissao, filtro[tabela + "_Data_Emissao[0]"], filtro[tabela + "_Data_Emissao[1]"])
  );
}

function contagemPorStatus(itens: { flag: string }[]): Lista["contagem"] {
  const tons = { P: "info", A: "sucesso", N: "perigo", V: "atencao", L: "atencao", F: "neutro", C: "apagado" } as const;
  const valores = STATUS.filter((opcao) => opcao.valor !== "")
    .map((opcao) => ({
      valor: opcao.valor,
      rotulo: opcao.rotulo,
      quantidade: itens.filter((item) => item.flag === opcao.valor).length,
      tom: tons[opcao.valor as keyof typeof tons],
    }))
    .filter((item) => item.quantidade > 0);
  return { filtro: "T003_Flag_Status_Orcamento", valores };
}

function orcamentos(filtro: ValoresDoFiltro): Lista {
  const linhas = ORCAMENTOS.filter((item) => cabe("T003", filtro, item));
  return {
    titulo: "Orçamentos",
    colunas: [
      { id: "T003_Id", rotulo: "Orçamento", tipo: "numero", estreita: true },
      { id: "T003_Data_Emissao", rotulo: "Emissão", tipo: "texto", estreita: true },
      { id: "D024_Nome_Fantasia", rotulo: "Nome fantasia", tipo: "texto" },
      { id: "D006_Codigo_CFOP", rotulo: "CFOP", tipo: "texto", estreita: true },
      { id: "Total", rotulo: "Valor total", tipo: "numero", estreita: true },
      { id: "Status", rotulo: "Status", tipo: "texto", estreita: true, tons: { "em aberto": "info", pendente: "info", "análise": "atencao", aprovado: "sucesso", finalizado: "neutro", negado: "perigo", vencido: "atencao", cancelado: "apagado" } },
      { id: "Pedidos", rotulo: "Pedidos", tipo: "texto", abreAba: "pedidos" },
      { id: "Vendedor", rotulo: "Vendedor", tipo: "texto" },
    ],
    filtros: [
      { id: "T003_Id", rotulo: "Orçamento", tipo: "numero" },
      { id: "D024_Nome_Empresa, D024_Nome_Fantasia", rotulo: "Cliente", tipo: "texto" },
      { id: "Vendedor.C007_Primeiro_Nome", rotulo: "Vendedor", tipo: "texto" },
      { id: "T003_Flag_Status_Orcamento", rotulo: "Status", tipo: "escolha", opcoes: STATUS },
      { id: "T003_Data_Emissao", rotulo: "Emissão", tipo: "data" },
    ],
    linhas: linhas.map((item) => ({
      chave: item.id,
      titulo: "Orçamento Nº " + item.id,
      celulas: [item.id, item.emissao, item.cliente, item.cfop, item.total, item.status, item.pedido ? item.pedido + " - Pendente - 1501.00" : "", item.vendedor],
    })),
    // A contagem por status ignora o próprio filtro de status, como no servidor.
    contagem: contagemPorStatus(ORCAMENTOS.filter((item) => cabe("T003", { ...filtro, T003_Flag_Status_Orcamento: "" }, item))),
    total: linhas.length,
    pagina: 1,
    porPagina: 20,
    incluir: INCLUIR,
    edicao: "livre",
    janela: { incluir: "Orçamento", editar: "Orçamento", largura: 840 },
    abas: [
      { id: "", rotulo: "Orçamentos" },
      { id: "pedidos", rotulo: "Pedidos" },
    ],
  };
}

function pedidos(filtro: ValoresDoFiltro): Lista {
  const linhas = PEDIDOS.filter((item) => cabe("T005", filtro, item));
  return {
    titulo: "Pedidos",
    colunas: [
      { id: "T005_Id", rotulo: "Pedido", tipo: "numero", estreita: true },
      { id: "T005_Data_Emissao", rotulo: "Emissão", tipo: "texto", estreita: true },
      { id: "D024_Nome_Fantasia", rotulo: "Nome fantasia", tipo: "texto" },
      { id: "Total", rotulo: "Valor total", tipo: "numero", estreita: true },
      { id: "T005_Nome_Status", rotulo: "Status", tipo: "texto", estreita: true, tons: { pendente: "info", separando: "info", aprovado: "sucesso", coletado: "sucesso", financeiro: "atencao", cancelado: "apagado" } },
      { id: "Vendedor", rotulo: "Vendedor", tipo: "texto" },
    ],
    filtros: [
      { id: "T005_Id", rotulo: "Pedido", tipo: "numero" },
      { id: "D024_Nome_Empresa, D024_Nome_Fantasia", rotulo: "Cliente", tipo: "texto" },
      { id: "Vendedor.C007_Primeiro_Nome", rotulo: "Vendedor", tipo: "texto" },
      { id: "T005_Nome_Status", rotulo: "Status", tipo: "texto" },
      { id: "T005_Data_Emissao", rotulo: "Emissão", tipo: "data" },
    ],
    linhas: linhas.map((item) => ({
      chave: item.id,
      titulo: "Pedido Nº " + item.id,
      celulas: [item.id, item.emissao, item.cliente, item.total, item.status, item.vendedor],
    })),
    total: linhas.length,
    pagina: 1,
    porPagina: 20,
    incluir: INCLUIR,
    edicao: "livre",
    janela: { incluir: "Pedido", editar: "Pedido", largura: 840 },
  };
}

function comOrdem(lista: Lista, ordem: string): Lista {
  const colunas = lista.colunas.map((coluna) => ({ ...coluna, ordenavel: true as const }));
  const decrescente = ordem.startsWith("-");
  const id = decrescente ? ordem.slice(1) : ordem;
  const indice = colunas.findIndex((coluna) => coluna.id === id);
  if (indice < 0) return { ...lista, colunas };
  const linhas = lista.linhas.slice().sort((a, b) => {
    const comparado = (a.celulas[indice] ?? "").localeCompare(b.celulas[indice] ?? "", "pt-BR", { numeric: true });
    return decrescente ? -comparado : comparado;
  });
  return { ...lista, colunas, linhas, ordem };
}

export function crm(): Fonte {
  return {
    id: "exemplo/crm",
    async lista(filtro: ValoresDoFiltro, _pagina: number, aba = "", ordem = ""): Promise<Lista> {
      await espera(150);
      return comOrdem(aba === "pedidos" ? pedidos(filtro) : orcamentos(filtro), ordem);
    },
    exportar(formato, filtro, aba = "", ordem = "") {
      const lista = comOrdem(aba === "pedidos" ? pedidos(filtro) : orcamentos(filtro), ordem);
      return arquivoDeExemplo(
        formato,
        lista.titulo,
        lista.colunas.map((coluna) => coluna.rotulo),
        lista.linhas.map((linha) => linha.celulas),
      );
    },
    formulario: () => Promise.reject(new Error("O C.R.M. edita na janela livre.")),
    gravar: () => Promise.reject(new Error("O C.R.M. não grava.")),
    async consultar<T>(nome: string, dados: Record<string, string>, esquema: z.ZodMiniType<T>): Promise<T> {
      await espera(80);
      if (nome === "documento" && dados["tipo"] === "orcamento") {
        const achado = ORCAMENTOS.find((item) => item.id === dados["id"]);
        if (!achado) throw new Error("Não encontrado.");
        return esquema.parse({
          ...achado,
          tipo: "orcamento",
          titulo: "Orçamento Nº " + achado.id,
          vinculos: achado.pedido ? [{ tipo: "pedido", id: achado.pedido, rotulo: "Pedido Nº " + achado.pedido }] : [],
        });
      }
      if (nome === "documento" && dados["tipo"] === "pedido") {
        const achado = PEDIDOS.find((item) => item.id === dados["id"]);
        if (!achado) throw new Error("Não encontrado.");
        return esquema.parse({
          ...achado,
          tipo: "pedido",
          titulo: "Pedido Nº " + achado.id,
          vinculos: [{ tipo: "orcamento", id: achado.orcamento, rotulo: "Orçamento Nº " + achado.orcamento }],
          // O mostruário não fala com o Hardness: o botão aparece e não libera.
          liberar: { permitido: false, motivo: "O mostruário não libera pedido." },
        });
      }
      throw new Error("Consulta desconhecida.");
    },
  };
}
