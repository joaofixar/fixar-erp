/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Janela
} from "./telas-chunk-2UMGUQYO.js";
import "./telas-chunk-XOLG7Q67.js";
import {
  Aviso,
  Botao,
  Campo,
  Entrada,
  Escolha,
  Grade,
  Vazio,
  _enum,
  array,
  boolean,
  mensagemDe,
  object,
  require_jsx_runtime,
  require_react,
  string,
  useQuery
} from "./telas-chunk-OCAX2SMB.js";
import "./telas-chunk-7CXIVOQO.js";
import "./telas-chunk-GXE63PAK.js";
import "./telas-chunk-DX7PXALH.js";
import "./telas-chunk-BXD244GH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/ven/crm.tsx
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var Vinculo = object({ tipo: _enum(["orcamento", "pedido"]), id: string(), rotulo: string() });
var Documento = object({
  tipo: _enum(["orcamento", "pedido"]),
  id: string(),
  titulo: string(),
  emissao: string(),
  cliente: string(),
  documentoCliente: string(),
  cfop: string(),
  ordemCompra: string(),
  prazoEntrega: string(),
  observacao: string(),
  listaPreco: string(),
  forma: string(),
  validade: string(),
  condicoes: array(string()),
  parcelas: array(object({ numero: string(), prazo: string(), vencimento: string(), valor: string() })),
  prazoMedio: string(),
  totais: object({
    tabela: string(),
    desconto: string(),
    descontoPercentual: string(),
    produtos: string(),
    frete: string(),
    total: string()
  }),
  status: string(),
  alcada: string(),
  vendedor: string(),
  precoBruto: boolean(),
  vinculos: array(Vinculo),
  itens: array(
    object({
      id: string(),
      item: string(),
      codigo: string(),
      produto: string(),
      marca: string(),
      estoque: string(),
      oc: string(),
      op: string(),
      unidade: string(),
      quantidade: string(),
      precoTabela: string(),
      desconto: string(),
      precoVenda: string(),
      total: string()
    })
  )
});
var AINDA_NAO_GRAVA = "A inclusão e a edição ainda não estão no desktop novo.";
function colunasDoItem(documento) {
  const direita = { alinhar: "direita", estreita: true };
  const precos = documento.precoBruto ? [
    { id: "precoTabela", rotulo: "Tabela", ...direita },
    { id: "desconto", rotulo: "% Desc", ...direita },
    { id: "precoVenda", rotulo: "Preço", ...direita },
    { id: "total", rotulo: "Total", ...direita }
  ] : [
    { id: "precoTabela", rotulo: "Preço tabela", ...direita },
    { id: "desconto", rotulo: "Desc. %", ...direita },
    { id: "precoVenda", rotulo: "Preço venda", ...direita },
    { id: "total", rotulo: "Total", ...direita }
  ];
  const meio = [
    { id: "marca", rotulo: "Marca", estreita: true },
    { id: "oc", rotulo: "OC", ...direita },
    ...documento.tipo === "pedido" ? [{ id: "op", rotulo: "OP", ...direita }] : [],
    { id: "estoque", rotulo: "Estoque", ...direita }
  ];
  return [
    { id: "item", rotulo: "It", estreita: true },
    { id: "codigo", rotulo: "Código", estreita: true },
    { id: "produto", rotulo: "Produto" },
    ...meio,
    { id: "unidade", rotulo: "Un", estreita: true },
    { id: "quantidade", rotulo: "Qtde", ...direita },
    ...precos
  ];
}
function celulasDoItem(documento, item) {
  const meio = documento.tipo === "pedido" ? [item.marca, item.oc, item.op, item.estoque] : [item.marca, item.oc, item.estoque];
  return [item.item, item.codigo, item.produto, ...meio, item.unidade, item.quantidade, item.precoTabela, item.desconto, item.precoVenda, item.total];
}
function corDoStatus(documento) {
  if (documento.tipo !== "orcamento") return "tw:text-muted";
  if (documento.status === "Negado") return "tw:text-danger";
  if (documento.status === "Vencido" || documento.status === "Cancelado") return "tw:text-atencao";
  return "tw:text-accent";
}
function Etiqueta({ cor, children }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { className: "tw:inline-flex tw:items-center tw:gap-1.5 tw:rounded-full tw:border tw:border-line tw:bg-paper tw:px-2 tw:py-0.5", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { "aria-hidden": true, className: cor, children: "●" }),
    children
  ] });
}
function Leitura({ rotulo, valor, span }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: rotulo, rotulo, className: span, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { readOnly: true, value: valor }) });
}
function Condicao({ documento }) {
  if (documento.condicoes.length === 0) {
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "Condição de pagamento", valor: "Não há condição para este valor.", span: "tw:col-span-4" });
  }
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Condição de pagamento", rotulo: "Condição de pagamento", className: "tw:col-span-4", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    Escolha,
    {
      disabled: true,
      opcoes: documento.condicoes.map((condicao) => ({ valor: condicao, rotulo: condicao })),
      placeholder: "Escolha a condição"
    }
  ) });
}
function Cabecalho({ documento }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "Cliente", valor: documento.cliente, span: "tw:col-span-5" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "Lista de preço", valor: documento.listaPreco, span: "tw:col-span-2" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "Vendedor", valor: documento.vendedor, span: "tw:col-span-3" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "Emissão", valor: documento.emissao, span: "tw:col-span-2" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Condicao, { documento }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "Forma de pagamento", valor: documento.forma, span: "tw:col-span-3" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "Validade", valor: documento.validade, span: "tw:col-span-2" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "Frete", valor: documento.totais.frete, span: "tw:col-span-1" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "CNPJ/CPF", valor: documento.documentoCliente, span: "tw:col-span-2" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "CFOP", valor: documento.cfop, span: "tw:col-span-2" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "Ordem de compra", valor: documento.ordemCompra, span: "tw:col-span-3" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "Prazo de entrega", valor: documento.prazoEntrega, span: "tw:col-span-2" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Leitura, { rotulo: "Observação", valor: documento.observacao, span: "tw:col-span-5" })
  ] });
}
function EntradaDeItem() {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:rounded-md tw:border tw:border-line tw:bg-header tw:p-2", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:grid-cols-[minmax(0,1fr)_96px_80px_112px_112px_auto] tw:items-end tw:gap-2", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Produto", rotulo: "Produto", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: true, placeholder: "Código ou descrição" }) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Quantidade", rotulo: "Quantidade", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: true }) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Desc", rotulo: "Desc. %", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: true }) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Preço venda", rotulo: "Preço venda", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: true }) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Total do item", rotulo: "Total", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: true, value: "—" }) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { disabled: true, motivo: AINDA_NAO_GRAVA, children: "Incluir" })
  ] }) });
}
function Secao({ titulo, children }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("section", { "aria-label": titulo, className: "tw:flex tw:flex-col tw:gap-1.5", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h3", { className: "tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: titulo }),
    children
  ] });
}
function Totais({ totais }) {
  const linha = (rotulo, valor) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:items-baseline tw:justify-between tw:gap-2", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dt", { className: "tw:text-muted", children: rotulo }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dd", { className: "tw:tabular-nums", children: valor || "—" })
  ] });
  const desconto = totais.descontoPercentual ? totais.desconto + " (" + totais.descontoPercentual + "%)" : totais.desconto;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("dl", { className: "tw:flex tw:flex-col tw:gap-1", children: [
    linha("Tabela", totais.tabela),
    linha("Desconto", desconto),
    linha("Produtos", totais.produtos),
    linha("Frete", totais.frete),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:my-0.5 tw:border-t tw:border-line" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:items-baseline tw:justify-between tw:gap-2 tw:font-semibold", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dt", { children: "Total" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dd", { className: "tw:tabular-nums", children: totais.total || "—" })
    ] })
  ] });
}
function Painel({ documento, aoAbrir }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "aside",
    {
      "aria-label": "Resumo do documento",
      className: "tw:flex tw:w-75 tw:shrink-0 tw:flex-col tw:gap-4 tw:self-start tw:rounded-lg tw:border tw:border-line tw:bg-header tw:p-2.5",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Situação", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:flex-wrap tw:gap-1.5", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Etiqueta, { cor: corDoStatus(documento), children: documento.status || "—" }) }) }),
        documento.alcada !== "" && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Alçada", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-danger", children: documento.alcada }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Totais", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Totais, { totais: documento.totais }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: documento.prazoMedio ? "Parcelas · prazo médio " + documento.prazoMedio + " dias" : "Parcelas", children: documento.parcelas.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: "Nenhuma parcela gravada." }) : /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("table", { className: "tw:w-full", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("thead", { children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("tr", { className: "tw:text-muted", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("th", { className: "tw:text-left tw:font-medium", children: "#" }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("th", { className: "tw:text-right tw:font-medium", children: "Prazo" }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("th", { className: "tw:text-right tw:font-medium", children: "Vencimento" }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("th", { className: "tw:text-right tw:font-medium", children: "Valor" })
          ] }) }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("tbody", { children: documento.parcelas.map((parcela) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("tr", { children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("td", { children: parcela.numero }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("td", { className: "tw:text-right tw:tabular-nums", children: parcela.prazo }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("td", { className: "tw:text-right tw:tabular-nums", children: parcela.vencimento }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("td", { className: "tw:text-right tw:tabular-nums", children: parcela.valor })
          ] }, parcela.numero)) })
        ] }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Documentos ligados", children: documento.vinculos.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: documento.tipo === "orcamento" ? "Nenhum Pedido gerado." : "Sem Orçamento de origem." }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:flex-col tw:items-start tw:gap-1", children: documento.vinculos.map((vinculo) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { onClick: () => aoAbrir(vinculo.tipo, vinculo.id), children: vinculo.rotulo }, vinculo.tipo + vinculo.id)) }) })
      ]
    }
  );
}
function JanelaDoDocumento({
  aberto,
  fonte,
  aoFechar,
  aoAbrir
}) {
  const consultar = fonte.consultar;
  const documento = useQuery({
    queryKey: [fonte.id, "documento", aberto.tipo, aberto.id],
    queryFn: () => {
      if (!consultar) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("documento", { tipo: aberto.tipo, id: aberto.id }, Documento);
    }
  });
  const dados = documento.data;
  const titulo = dados?.titulo ?? (aberto.tipo === "pedido" ? "Pedido " : "Orçamento ") + aberto.id;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    Janela,
    {
      aberta: true,
      titulo,
      largura: 1200,
      aoFechar,
      rodape: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { disabled: true, motivo: AINDA_NAO_GRAVA, children: "Gerar Pedido" }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { onClick: aoFechar, children: "Fechar" }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "primario", disabled: true, motivo: AINDA_NAO_GRAVA, children: "Gravar" })
      ] }),
      children: documento.error ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: mensagemDe(documento.error) }) : dados ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Corpo, { documento: dados, aoAbrir }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { role: "status", className: "tw:text-muted", children: "Carregando…" })
    }
  );
}
function Corpo({ documento, aoAbrir }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { "data-fx-documento": documento.tipo + "-" + documento.id, className: "tw:flex tw:min-w-0 tw:gap-3", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-3", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Cabecalho, { documento }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(EntradaDeItem, {}),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        Grade,
        {
          rotulo: "Itens",
          colunas: colunasDoItem(documento),
          linhas: documento.itens.map((item) => ({
            chave: item.id,
            celulas: celulasDoItem(documento, item)
          })),
          total: documento.itens.length,
          vazio: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Vazio, { titulo: "Nenhum item" })
        }
      )
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Painel, { documento, aoAbrir })
  ] });
}
function JanelaDoCrm({ fonte, chave, aba, aoFechar }) {
  const [pilha, setPilha] = React.useState([{ tipo: aba === "pedidos" ? "pedido" : "orcamento", id: chave }]);
  function abrir(tipo, id) {
    setPilha((atual) => {
      const topo = atual[atual.length - 1];
      return topo?.tipo === tipo && topo.id === id ? atual : [...atual, { tipo, id }];
    });
  }
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(import_jsx_runtime.Fragment, { children: pilha.map((aberto, indice) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    JanelaDoDocumento,
    {
      aberto,
      fonte,
      aoFechar: indice === 0 ? aoFechar : () => setPilha((atual) => atual.slice(0, indice)),
      aoAbrir: abrir
    },
    indice + ":" + aberto.tipo + ":" + aberto.id
  )) });
}
export {
  JanelaDoCrm as default
};
