/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  LinhaDoTempo
} from "./telas-chunk-GFMPCQG5.js";
import {
  SecaoDoInspetor,
  useRegiao
} from "./telas-chunk-V3YF5XKJ.js";
import {
  Abas,
  GrupoDeAbas,
  ListaDeAbas,
  PainelDeAba
} from "./telas-chunk-CKV76OM3.js";
import "./telas-chunk-ENWHGMGS.js";
import {
  Procura
} from "./telas-chunk-SEFMBEER.js";
import {
  Escolha
} from "./telas-chunk-XXRS5GIC.js";
import {
  Carregando,
  Grade,
  Vazio,
  dataVencida
} from "./telas-chunk-H3AQDDM5.js";
import "./telas-chunk-NBT6AEI6.js";
import "./telas-chunk-HZ2HN2F5.js";
import {
  Janela,
  useJanelaNaAba
} from "./telas-chunk-FB5D2EMH.js";
import "./telas-chunk-XOLG7Q67.js";
import {
  ATALHOS,
  AreaDeTexto,
  Aviso,
  Botao,
  Campo,
  Entrada,
  GUARDADO,
  Icone,
  Opcoes,
  Tecla,
  _enum,
  array,
  boolean,
  cx,
  mensagemDe,
  number,
  object,
  optional,
  require_jsx_runtime,
  require_react,
  require_react_dom,
  string,
  useQuery,
  useQueryClient
} from "./telas-chunk-33KUOQV7.js";
import "./telas-chunk-7CXIVOQO.js";
import "./telas-chunk-PTGA4RXY.js";
import "./telas-chunk-6KNMIWXB.js";
import "./telas-chunk-ANJ5UC2X.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/ven/crm.tsx
var React = __toESM(require_react(), 1);
var import_react_dom = __toESM(require_react_dom(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var Vinculo = object({
  tipo: _enum(["orcamento", "pedido"]),
  id: string(),
  rotulo: string()
});
var Previa = object({
  parcelas: array(
    object({
      numero: string(),
      prazo: string(),
      vencimento: string(),
      valor: string()
    })
  ),
  prazoMedio: string()
});
var Documento = object({
  tipo: _enum(["orcamento", "pedido"]),
  id: string(),
  titulo: string(),
  emissao: string(),
  cliente: string(),
  clienteId: optional(string()),
  documentoCliente: string(),
  ordemCompra: string(),
  prazoEntrega: string(),
  observacao: string(),
  listaPreco: string(),
  validade: string(),
  fretePorConta: optional(string()),
  transportadoraId: optional(string()),
  transportadora: optional(string()),
  tipoTransporteId: optional(string()),
  tipoTransporte: optional(string()),
  portadorId: optional(string()),
  portador: optional(string()),
  portadorSomenteLeitura: optional(boolean()),
  portadores: optional(
    array(object({ valor: string(), rotulo: string() }))
  ),
  tiposTransporte: optional(
    array(object({ valor: string(), rotulo: string() }))
  ),
  // Destino da mercadoria (T003/T005_Flag_Destino_Produto): a regra de CFOP do item usa.
  destino: optional(string()),
  destinos: optional(
    array(object({ valor: string(), rotulo: string() }))
  ),
  condicoes: array(string()),
  parcelas: array(
    object({
      numero: string(),
      prazo: string(),
      vencimento: string(),
      valor: string()
    })
  ),
  prazoMedio: string(),
  // O vendedor de fato (C007_Flag_Vendedor V) altera só o valor da parcela.
  parcelaSoValor: optional(boolean()),
  // Aberto pela análise comercial (ven/analiseorcamento, ven/analisepedido): só para ler. Some o
  // que edita (incluir item, confirmar, Gravar, Gerar Pedido); a decisão fica na lista da análise.
  somenteLeitura: optional(boolean()),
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
  // O eixo de aprovação (Não exige, Exige aprovação, Aguardando, Aprovada, Negada). Vazio quando a base ainda não o conhece.
  aprovacao: string(),
  anexos: number(),
  arquivos: optional(
    array(
      object({
        id: string(),
        descricao: string(),
        nome: string(),
        quem: string(),
        quando: string(),
        somenteLeitura: boolean()
      })
    )
  ),
  gravar: optional(
    object({ permitido: boolean(), motivo: optional(string()) })
  ),
  editarItens: optional(
    object({ permitido: boolean(), motivo: optional(string()) })
  ),
  gerar: optional(
    object({ permitido: boolean(), motivo: optional(string()) })
  ),
  aprovar: optional(
    object({ permitido: boolean(), motivo: optional(string()) })
  ),
  // Só no pedido: o Liberar para Expedição (o Faturar do ven002) e, se a liberação parou antes
  // da Separação (status Imprimir), o envio que falta.
  liberar: optional(
    object({ permitido: boolean(), motivo: optional(string()) })
  ),
  separar: optional(
    object({ permitido: boolean(), motivo: optional(string()) })
  ),
  historico: array(
    object({
      quando: string(),
      quem: string(),
      texto: string(),
      avatar: optional(string())
    })
  ),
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
      total: string(),
      cfop: optional(string()),
      // Só no orçamento: a quantidade confirmada (o Gerar Pedido leva só estes) e se já virou pedido.
      confirmado: optional(boolean()),
      noPedido: optional(boolean())
    })
  )
});
var FRETE = [
  { valor: "0", rotulo: "0 - Contratação por conta do Remetente" },
  { valor: "1", rotulo: "1 - Contratação por conta do Destinatário" },
  { valor: "2", rotulo: "2 - Contratação por conta de Terceiros" },
  { valor: "3", rotulo: "3 - Próprio por conta do Remetente" },
  { valor: "4", rotulo: "4 - Próprio por conta do Destinatário" },
  { valor: "9", rotulo: "9 - Sem frete" }
];
function freteEditavel(flag) {
  return flag === "0" || flag === "1" || flag === "2" || flag === "3" || flag === "4";
}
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
    { id: "cfop", rotulo: "CFOP", estreita: true },
    ...meio,
    { id: "unidade", rotulo: "Un", estreita: true },
    { id: "quantidade", rotulo: "Qtde", ...direita },
    ...precos
  ];
}
function celulasDoItem(documento, item) {
  const meio = documento.tipo === "pedido" ? [item.marca, item.oc, item.op, item.estoque] : [item.marca, item.oc, item.estoque];
  return [
    item.item,
    item.codigo,
    item.produto,
    item.cfop ?? "",
    ...meio,
    item.unidade,
    item.quantidade,
    item.precoTabela,
    item.desconto,
    item.precoVenda,
    item.total
  ];
}
function corDoStatus(documento) {
  if (documento.tipo !== "orcamento") return "tw:text-muted";
  if (documento.status === "Negado") return "tw:text-danger";
  if (documento.status === "Vencido" || documento.status === "Cancelado")
    return "tw:text-atencao";
  return "tw:text-accent";
}
function corDaAprovacao(aprovacao) {
  if (aprovacao === "Aprovada") return "tw:text-success";
  if (aprovacao === "Negada") return "tw:text-danger";
  if (aprovacao === "Exige aprovação" || aprovacao === "Aguardando")
    return "tw:text-atencao";
  return "tw:text-muted";
}
function Etiqueta({
  cor,
  children
}) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { className: "tw:inline-flex tw:items-center tw:gap-1.5 tw:rounded-full tw:border tw:border-line tw:bg-paper tw:px-2 tw:py-0.5", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { "aria-hidden": true, className: cor, children: "●" }),
    children
  ] });
}
function Leitura({
  rotulo,
  valor,
  span,
  vencida
}) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: rotulo, rotulo, className: span, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    Entrada,
    {
      readOnly: true,
      value: valor,
      className: vencida ? CLASSE_VENCIDA : void 0,
      title: vencida ? rotulo + " vencida." : void 0
    }
  ) });
}
var CLASSE_VENCIDA = "tw:font-medium tw:text-danger";
function emAberto(documento) {
  if (documento.tipo === "orcamento")
    return ["Pendente", "Análise", "Aprovado"].includes(documento.status);
  return documento.gravar?.permitido === true;
}
function Cabecalho({ documento }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:shrink-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "Cliente",
        valor: documento.cliente,
        span: "tw:col-span-5"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "CNPJ/CPF",
        valor: documento.documentoCliente,
        span: "tw:col-span-3"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "Lista de preço",
        valor: documento.listaPreco,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "Vendedor",
        valor: documento.vendedor,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "Emissão",
        valor: documento.emissao,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "Validade",
        valor: documento.validade,
        span: "tw:col-span-2",
        vencida: emAberto(documento) && dataVencida(documento.validade)
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "Ordem de compra",
        valor: documento.ordemCompra,
        span: "tw:col-span-4"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "Prazo de entrega",
        valor: documento.prazoEntrega,
        span: "tw:col-span-4"
      }
    )
  ] });
}
var ITEM_VAZIO = {
  id: "",
  produto: "",
  texto: "",
  quantidade: "",
  desconto: "",
  preco: ""
};
function totalDoItem(quantidade, preco) {
  const q = Number(quantidade.replace(/\./g, "").replace(",", "."));
  const p = Number(preco.replace(/\./g, "").replace(",", "."));
  if (!Number.isFinite(q) || !Number.isFinite(p) || quantidade === "" || preco === "")
    return "—";
  return (Math.round(q * p * 100) / 100).toLocaleString("pt-BR", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
}
function EntradaDeItem({
  editavel,
  motivo,
  item,
  aoMudar,
  aoEnviar,
  produtoRef,
  aoBuscarProduto
}) {
  if (!editavel) {
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:shrink-0 tw:rounded-md tw:border tw:border-line tw:bg-header tw:p-2", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:grid-cols-[minmax(0,1fr)_96px_80px_112px_112px_auto] tw:items-end tw:gap-2", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Produto", rotulo: "Produto", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: true, placeholder: "Código ou descrição" }) }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Quantidade", rotulo: "Quantidade", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: true }) }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Desc", rotulo: "Desc. %", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: true }) }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Preço venda", rotulo: "Preço venda", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: true }) }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Total do item", rotulo: "Total", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: true, value: "—" }) }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { disabled: true, motivo, children: "Incluir" })
    ] }) });
  }
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    "form",
    {
      className: "tw:shrink-0 tw:rounded-md tw:border tw:border-line tw:bg-header tw:p-2",
      onSubmit: (evento) => {
        evento.preventDefault();
        aoEnviar();
      },
      children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:grid-cols-[minmax(0,1fr)_96px_80px_112px_112px_auto] tw:items-end tw:gap-2", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { ref: produtoRef, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Produto", rotulo: "Produto", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Procura,
          {
            aoBuscar: aoBuscarProduto,
            opcoes: item.texto === "" ? [] : [{ valor: item.produto || "atual", rotulo: item.texto }],
            defaultValue: item.produto || (item.texto === "" ? "" : "atual"),
            placeholder: "Código ou descrição",
            semResultado: "Nada casou.",
            aoMudar: (valor, rotulo) => {
              if (valor === "" || valor === "atual") {
                aoMudar({
                  ...item,
                  produto: "",
                  texto: valor === "atual" ? item.texto : ""
                });
                return;
              }
              aoMudar({ ...item, produto: valor, texto: rotulo ?? "" });
            }
          },
          item.id + ":" + (item.produto || item.texto)
        ) }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Quantidade", rotulo: "Quantidade", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Entrada,
          {
            value: item.quantidade,
            onChange: (evento) => aoMudar({ ...item, quantidade: evento.target.value })
          }
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Desc", rotulo: "Desc. %", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Entrada,
          {
            value: item.desconto,
            onChange: (evento) => aoMudar({ ...item, desconto: evento.target.value })
          }
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Preço venda", rotulo: "Preço venda", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Entrada,
          {
            value: item.preco,
            onChange: (evento) => aoMudar({ ...item, preco: evento.target.value })
          }
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Total do item", rotulo: "Total", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { readOnly: true, value: totalDoItem(item.quantidade, item.preco) }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { type: "submit", children: item.id ? "Alterar" : "Incluir" })
      ] })
    }
  );
}
function Secao({
  titulo,
  acao,
  children,
  className
}) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "section",
    {
      "aria-label": titulo,
      className: cx("tw:flex tw:flex-col tw:gap-1.5", className),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:shrink-0 tw:items-center tw:justify-between tw:gap-2", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h3", { className: "tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: titulo }),
          acao
        ] }),
        children
      ]
    }
  );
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
function comAtual(opcoes, valor, rotulo) {
  if (valor === "" || rotulo === "" || opcoes.some((opcao) => opcao.valor === valor))
    return opcoes;
  return [{ valor, rotulo }, ...opcoes];
}
function Resumo({
  documento,
  aoAbrir
}) {
  const dentroDaAlcada = documento.aprovacao === "Não exige";
  const notaDaAlcada = documento.alcada !== "";
  const eventos = documento.historico;
  const [historicoAberto, setHistoricoAberto] = React.useState(false);
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "aside",
    {
      "aria-label": "Resumo do documento",
      className: "tw:flex tw:min-h-0 tw:w-75 tw:shrink-0 tw:flex-col tw:gap-4 tw:overflow-hidden tw:rounded-lg tw:border tw:border-line tw:bg-header tw:p-2.5",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-1.5", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Etiqueta, { cor: corDoStatus(documento), children: documento.status || "—" }),
          documento.aprovacao !== "" && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(Etiqueta, { cor: corDaAprovacao(documento.aprovacao), children: [
            "Aprovação: ",
            documento.aprovacao
          ] })
        ] }),
        (dentroDaAlcada || notaDaAlcada) && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(Secao, { titulo: "Alçada", className: "tw:shrink-0", children: [
          dentroDaAlcada && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-success", children: "Dentro da Alçada." }),
          notaDaAlcada && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            "p",
            {
              className: "tw:whitespace-pre-line " + (documento.aprovacao === "" ? "tw:text-danger" : corDaAprovacao(documento.aprovacao)),
              children: documento.alcada
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Totais", className: "tw:shrink-0", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Totais, { totais: documento.totais }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Documentos ligados", className: "tw:shrink-0", children: documento.vinculos.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: documento.tipo === "orcamento" ? "Nenhum Pedido gerado." : "Sem Orçamento de origem." }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:flex-col tw:items-start tw:gap-1", children: documento.vinculos.map((vinculo) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            onClick: () => aoAbrir(vinculo.tipo, vinculo.id),
            children: vinculo.rotulo
          },
          vinculo.tipo + vinculo.id
        )) }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Secao,
          {
            titulo: "Histórico",
            className: "tw:min-h-0 tw:flex-1",
            acao: eventos.length > 0 && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              Botao,
              {
                variante: "discreto",
                "aria-label": "Ver o histórico inteiro",
                title: "Ver o histórico inteiro",
                className: "tw:h-6 tw:px-1",
                onClick: () => setHistoricoAberto(true),
                children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Icone, { nome: "expandir" })
              }
            ),
            children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:min-h-0 tw:flex-1 tw:overflow-auto", children: eventos.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: "Nada registrado ainda." }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LinhaDoTempo, { eventos }) })
          }
        ),
        historicoAberto && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Janela,
          {
            aberta: true,
            acima: true,
            titulo: "Histórico do " + documento.titulo,
            largura: 560,
            aoFechar: () => setHistoricoAberto(false),
            rodape: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { autoFocus: true, onClick: () => setHistoricoAberto(false), children: "Fechar" }),
            children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              LinhaDoTempo,
              {
                eventos,
                rotulo: "Histórico do " + documento.titulo,
                grande: true
              }
            )
          }
        )
      ]
    }
  );
}
function SecaoDeFrete({
  documento,
  editavel,
  campos,
  aoCampos,
  erros,
  aoBuscarTransportadora
}) {
  const freteAberto = editavel && freteEditavel(campos.fretePorConta);
  const tipos = comAtual(
    documento.tiposTransporte ?? [],
    campos.tipoTransporteId,
    documento.tipoTransporte ?? ""
  );
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:min-w-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { "data-fx-campo": "fretePorConta", className: "tw:col-span-8", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Campo,
      {
        nome: "Frete por conta",
        rotulo: "Por conta de quem",
        desabilitado: !editavel,
        erro: erros.fretePorConta,
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Escolha,
          {
            disabled: !editavel,
            opcoes: FRETE,
            defaultValue: campos.fretePorConta,
            placeholder: "Selecione",
            aoMudar: (valor) => {
              if (valor === "9") {
                aoCampos({
                  ...campos,
                  fretePorConta: "9",
                  frete: "0,00",
                  transportadoraId: "",
                  transportadora: "",
                  tipoTransporteId: ""
                });
                return;
              }
              aoCampos({ ...campos, fretePorConta: valor });
            }
          },
          documento.tipo + documento.id + ":" + (documento.fretePorConta ?? "")
        )
      }
    ) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { "data-fx-campo": "frete", className: "tw:col-span-4", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Campo,
      {
        nome: "Valor do frete",
        rotulo: "Valor",
        desabilitado: !freteAberto,
        erro: erros.frete,
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Entrada,
          {
            numero: true,
            disabled: !freteAberto,
            value: campos.frete,
            onChange: (evento) => aoCampos({ ...campos, frete: evento.target.value })
          }
        )
      }
    ) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Campo,
      {
        nome: "Transportadora",
        rotulo: "Transportadora",
        desabilitado: !freteAberto,
        className: "tw:col-span-6",
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Procura,
          {
            disabled: !freteAberto,
            aoBuscar: aoBuscarTransportadora,
            opcoes: campos.transportadoraId === "" ? [] : [
              {
                valor: campos.transportadoraId,
                rotulo: campos.transportadora
              }
            ],
            defaultValue: campos.transportadoraId,
            placeholder: "Nome da transportadora",
            semResultado: "Nada casou.",
            aoMudar: (valor, rotulo) => aoCampos({
              ...campos,
              transportadoraId: valor,
              transportadora: rotulo ?? ""
            })
          },
          documento.id + ":" + campos.fretePorConta + ":" + campos.transportadoraId
        )
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Campo,
      {
        nome: "Tipo de transporte",
        rotulo: "Tipo",
        desabilitado: !freteAberto,
        className: "tw:col-span-6",
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Escolha,
          {
            disabled: !freteAberto,
            opcoes: tipos,
            defaultValue: campos.tipoTransporteId,
            placeholder: "Selecione",
            aoMudar: (valor) => aoCampos({ ...campos, tipoTransporteId: valor })
          },
          documento.id + ":" + campos.fretePorConta + ":" + campos.tipoTransporteId
        )
      }
    )
  ] });
}
function SecaoDeParcelas({
  documento,
  editavel,
  campos,
  aoCampos,
  aoParcela,
  previa
}) {
  const portadores = comAtual(
    documento.portadores ?? [],
    campos.portadorId,
    documento.portador ?? ""
  );
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-3", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:shrink-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5", children: [
      documento.condicoes.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:col-span-6 tw:text-muted", children: "Não há condição para este valor." }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        Campo,
        {
          nome: "Condição de pagamento",
          rotulo: "Condição de pagamento",
          desabilitado: !editavel,
          className: "tw:col-span-6",
          children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Escolha,
            {
              disabled: !editavel,
              opcoes: documento.condicoes.map((condicao) => ({
                valor: condicao,
                rotulo: condicao
              })),
              defaultValue: campos.condicao,
              placeholder: "Escolha a condição",
              aoMudar: (valor) => aoCampos({ ...campos, condicao: valor })
            },
            campos.condicaoInicial
          )
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        Campo,
        {
          nome: "Portador",
          rotulo: "Portador",
          className: "tw:col-span-6",
          desabilitado: !editavel || documento.portadorSomenteLeitura === true,
          descricao: documento.portadorSomenteLeitura ? "O portador do cliente não se troca nesta alçada." : void 0,
          children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Escolha,
            {
              disabled: !editavel || documento.portadorSomenteLeitura === true,
              opcoes: portadores,
              defaultValue: campos.portadorId,
              placeholder: "Selecione",
              aoMudar: (valor) => aoCampos({ ...campos, portadorId: valor })
            },
            documento.id + ":" + (documento.portadorId ?? "")
          )
        }
      )
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      GradeDeParcelas,
      {
        documento,
        aoParcela,
        previa
      }
    )
  ] });
}
function somaDasParcelas(parcelas) {
  if (parcelas.length === 0) return void 0;
  const centavos = parcelas.reduce(
    (soma, parcela) => soma + Math.round(
      Number(parcela.valor.replace(/\./g, "").replace(",", ".")) * 100 || 0
    ),
    0
  );
  return (centavos / 100).toLocaleString("pt-BR", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
}
var COLUNAS_DA_PARCELA = [
  { id: "numero", rotulo: "Parcela", alinhar: "direita", estreita: true },
  { id: "prazo", rotulo: "Prazo (dias)", alinhar: "direita" },
  { id: "vencimento", rotulo: "Vencimento", alinhar: "direita" },
  { id: "valor", rotulo: "Valor", alinhar: "direita" }
];
function EditorDaParcela({
  valor,
  rotulo,
  numero,
  aoGravar,
  sair
}) {
  const feito = React.useRef(false);
  const gravar = (texto) => {
    if (feito.current) return;
    feito.current = true;
    if (texto.trim() !== valor) aoGravar(texto.trim());
    sair();
  };
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    Entrada,
    {
      numero,
      defaultValue: valor,
      "aria-label": rotulo,
      onKeyDown: (evento) => {
        if (evento.key === "Enter" || evento.key === "Tab") {
          if (evento.key === "Enter") evento.preventDefault();
          gravar(evento.currentTarget.value);
        }
        if (evento.key === "Escape") feito.current = true;
      },
      onBlur: (evento) => gravar(evento.target.value)
    }
  );
}
function GradeDeParcelas({
  documento,
  aoParcela,
  previa
}) {
  const emPrevia = previa !== void 0;
  const parcelas = emPrevia ? previa.dados?.parcelas ?? [] : documento.parcelas;
  const prazoMedio = emPrevia ? previa.dados?.prazoMedio ?? "" : documento.prazoMedio;
  const soValor = documento.parcelaSoValor === true;
  const editor = (campo, rotulo, numero) => aoParcela && !emPrevia && (campo === "valor" || !soValor) ? (linha, sair) => {
    const atual = documento.parcelas.find(
      (parcela) => parcela.numero === linha.chave
    );
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      EditorDaParcela,
      {
        valor: atual?.[campo] ?? "",
        numero,
        rotulo: rotulo + " da parcela " + linha.chave,
        aoGravar: (texto) => aoParcela(linha.chave, { [campo]: texto }),
        sair
      }
    );
  } : void 0;
  const colunas = COLUNAS_DA_PARCELA.map(
    (coluna) => coluna.id === "prazo" ? { ...coluna, editor: editor("prazo", "Prazo", true) } : coluna.id === "vencimento" ? {
      ...coluna,
      editor: editor("vencimento", "Vencimento", false),
      vence: emAberto(documento)
    } : coluna.id === "valor" ? {
      ...coluna,
      editor: editor("valor", "Valor", true),
      total: somaDasParcelas(parcelas)
    } : coluna
  );
  let nota = "";
  if (emPrevia) {
    nota = previa.erro !== "" ? previa.erro : previa.dados ? "Prévia da condição " + previa.condicao + ". Grave para aplicar." : "Calculando as parcelas…";
  } else if (aoParcela && parcelas.length > 0) {
    nota = soValor ? "Enter no valor altera a parcela. Prazo e vencimento seguem a condição." : "Enter na célula altera prazo, vencimento ou valor.";
  }
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-1", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Grade,
      {
        rotulo: "Parcelas",
        colunas,
        linhas: parcelas.map((parcela) => ({
          chave: parcela.numero,
          celulas: [
            parcela.numero,
            parcela.prazo,
            parcela.vencimento,
            parcela.valor
          ]
        })),
        total: parcelas.length,
        ocupada: emPrevia && !previa.dados && previa.erro === "",
        vazio: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Vazio,
          {
            titulo: emPrevia ? "A condição não gera parcelas." : "Nenhuma parcela gravada."
          }
        )
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
      "div",
      {
        role: "status",
        className: "tw:flex tw:h-6 tw:shrink-0 tw:items-center tw:gap-3 tw:text-cromado-rotulo tw:text-muted",
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            "span",
            {
              className: cx(emPrevia && previa.erro !== "" && "tw:text-danger"),
              children: nota
            }
          ),
          prazoMedio !== "" && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { className: "tw:ms-auto", children: [
            "Prazo médio ",
            prazoMedio,
            " dias"
          ] })
        ]
      }
    )
  ] });
}
function AjudaDosItens({
  quantidade,
  atalhos = true,
  children
}) {
  const conta = quantidade === 1 ? "1 item" : quantidade + " itens";
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:h-6 tw:shrink-0 tw:items-center tw:gap-3 tw:text-cromado-rotulo tw:text-muted", children: [
    atalhos && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Tecla, { atalho: "Enter" }),
        " altera a linha"
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Tecla, { atalho: "Del" }),
        " remove"
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Tecla, { atalho: "Ins" }),
        " novo item"
      ] })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:ms-auto", children: conta }),
    children
  ] });
}
function itens(quantos) {
  return quantos === 1 ? "1 item" : quantos + " itens";
}
function condicaoAtual(documento) {
  const junta = documento.parcelas.map((parcela) => parcela.prazo).join("/");
  if (documento.condicoes.includes(junta)) return junta;
  if (documento.parcelas.length === 0 && documento.condicoes.some(
    (condicao) => condicao.toLowerCase() === "a combinar"
  )) {
    return documento.condicoes.find(
      (condicao) => condicao.toLowerCase() === "a combinar"
    ) ?? "";
  }
  return "";
}
function camposDe(documento) {
  const condicao = condicaoAtual(documento);
  return {
    clienteId: documento.clienteId ?? "",
    cliente: documento.cliente,
    condicao,
    condicaoInicial: condicao,
    validade: documento.validade,
    fretePorConta: documento.fretePorConta ?? "",
    frete: documento.totais.frete,
    transportadoraId: documento.transportadoraId ?? "",
    transportadora: documento.transportadora ?? "",
    tipoTransporteId: documento.tipoTransporteId ?? "",
    portadorId: documento.portadorId ?? "",
    ordemCompra: documento.ordemCompra,
    prazoEntrega: documento.prazoEntrega,
    observacao: documento.observacao,
    destino: documento.destino ?? ""
  };
}
var CAMPOS_COM_LUGAR = ["fretePorConta", "frete"];
var SECAO_DO_CAMPO = {
  fretePorConta: "frete",
  frete: "frete"
};
var SECOES = [
  { id: "itens", rotulo: "Itens" },
  { id: "frete", rotulo: "Frete" },
  { id: "parcelas", rotulo: "Parcelas" }
];
function contagemDe(secao, erros) {
  return CAMPOS_COM_LUGAR.filter(
    (campo) => SECAO_DO_CAMPO[campo] === secao && Boolean(erros[campo])
  ).length;
}
function primeiroErrado(erros) {
  return CAMPOS_COM_LUGAR.find((campo) => Boolean(erros[campo]));
}
var FOCAVEL = "input:not([type='hidden']):not([readonly]):not([disabled]), textarea:not([readonly]), [data-slot='select-trigger']:not([data-readonly])";
function textoDo(resultado) {
  if (resultado.ok) return "";
  const soltos = Object.entries(resultado.erros ?? {}).filter(
    ([campo, texto]) => Boolean(texto) && !CAMPOS_COM_LUGAR.includes(campo)
  ).map(([, texto]) => texto);
  return [resultado.geral, ...soltos].filter(Boolean).join(" ");
}
function chaveDaLinha(alvo) {
  if (!(alvo instanceof HTMLElement)) return "";
  const id = alvo.closest("tr")?.id ?? "";
  const marca = id.indexOf("l:");
  return marca < 0 ? "" : id.slice(marca + 2);
}
function JanelaDoDocumento({
  aberto,
  fonte,
  aoFechar,
  aoAbrir,
  aoTrocar,
  bancada
}) {
  const consultar = fonte.consultar;
  const guardado = useQueryClient();
  const documento = useQuery({
    queryKey: [fonte.id, "documento", aberto.tipo, aberto.id],
    queryFn: () => {
      if (!consultar) throw new Error("A tela não sabe consultar o servidor.");
      if (aberto.id === "") return consultar("novo", {}, Documento);
      return consultar(
        "documento",
        { tipo: aberto.tipo, id: aberto.id },
        Documento
      );
    }
  });
  const dados = documento.data;
  const editavel = dados?.gravar?.permitido === true;
  const editavelItens = dados?.editarItens?.permitido === true;
  const motivoGravar = dados?.gravar?.motivo ?? AINDA_NAO_GRAVA;
  const motivoItens = dados?.editarItens?.motivo ?? motivoGravar;
  const [campos, setCampos] = React.useState(null);
  const [base, setBase] = React.useState("");
  const [marcados, setMarcados] = React.useState(
    /* @__PURE__ */ new Set()
  );
  const chaveDoc = dados ? dados.tipo + ":" + dados.id : "";
  if (dados && base !== chaveDoc) {
    setBase(chaveDoc);
    setCampos(camposDe(dados));
    setMarcados(/* @__PURE__ */ new Set());
  }
  const condicaoNova = campos && dados && dados.id !== "" && campos.condicao !== "" && campos.condicao !== campos.condicaoInicial ? campos.condicao : "";
  const previa = useQuery({
    queryKey: [fonte.id, "parcelas", dados?.tipo, dados?.id, condicaoNova],
    enabled: condicaoNova !== "" && consultar !== void 0,
    queryFn: () => {
      if (!consultar || !dados)
        throw new Error("A tela não sabe consultar o servidor.");
      return consultar(
        "parcelas",
        { tipo: dados.tipo, id: dados.id, condicao: condicaoNova },
        Previa
      );
    }
  });
  const [item, setItem] = React.useState(ITEM_VAZIO);
  const [aviso, setAviso] = React.useState({ tom: "erro", texto: "" });
  const [erros, setErros] = React.useState({});
  const [secao, setSecao] = React.useState("itens");
  const [foco, setFoco] = React.useState(
    null
  );
  const [anexos, setAnexos] = React.useState(false);
  const [itemFocado, setItemFocado] = React.useState("");
  const [enviando, setEnviando] = React.useState(false);
  const [pergunta, setPergunta] = React.useState(null);
  const produtoRef = React.useRef(null);
  const cabecalhoSujo = editavel && campos !== null && dados !== void 0 && JSON.stringify(campos) !== JSON.stringify(camposDe(dados));
  const itemSujo = editavelItens && (item.texto !== "" || item.quantidade !== "" || item.preco !== "" || item.id !== "");
  const suja = cabecalhoSujo || itemSujo;
  async function comando(nome, dadosPost, chave = dados?.id ?? "") {
    if (!fonte.comando) {
      setAviso({ tom: "erro", texto: "A tela não sabe gravar." });
      return null;
    }
    setEnviando(true);
    try {
      const resultado = await fonte.comando(nome, chave, dadosPost);
      const texto = textoDo(resultado);
      setAviso({ tom: "erro", texto });
      if (!resultado.ok) {
        const doCampo = resultado.erros ?? {};
        setErros(doCampo);
        const primeiro = primeiroErrado(doCampo);
        if (primeiro) {
          setSecao(SECAO_DO_CAMPO[primeiro]);
          setFoco((atual) => ({ id: primeiro, vez: (atual?.vez ?? 0) + 1 }));
        }
        return null;
      }
      setErros({});
      if ((nome === "gravar" || nome === "item" && dadosPost.acao !== "confirmar") && chave !== "" && (dadosPost.tipo === "orcamento" || dadosPost.tipo === "pedido")) {
        const recalculo = await fonte.comando("recalcular", chave, { tipo: dadosPost.tipo }).catch(
          (erro) => ({
            ok: false,
            geral: mensagemDe(erro)
          })
        );
        if (!recalculo.ok)
          setAviso({
            tom: "erro",
            texto: (texto ? texto + "\n\n" : "") + textoDo(recalculo)
          });
      }
      void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
      if (chave !== "") {
        const renovado = await documento.refetch();
        if (renovado.data) {
          setCampos(camposDe(renovado.data));
          setBase(renovado.data.tipo + ":" + renovado.data.id);
        }
      }
      return resultado.chave;
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
      return null;
    } finally {
      setEnviando(false);
    }
  }
  function mudarCampos(proximos) {
    setErros((atuais) => {
      if (!campos || proximos.fretePorConta === campos.fretePorConta && proximos.frete === campos.frete)
        return atuais;
      const seguintes = { ...atuais };
      if (proximos.fretePorConta !== campos.fretePorConta)
        delete seguintes.fretePorConta;
      if (proximos.frete !== campos.frete) delete seguintes.frete;
      return seguintes;
    });
    setCampos(proximos);
  }
  async function gravar() {
    if (!dados || !campos) return;
    const post = {
      tipo: dados.tipo,
      validade: campos.validade,
      ordemCompra: campos.ordemCompra,
      prazoEntrega: campos.prazoEntrega,
      observacao: campos.observacao,
      fretePorConta: campos.fretePorConta,
      frete: campos.frete,
      transportadora: campos.transportadoraId,
      tipoTransporte: campos.tipoTransporteId,
      portador: campos.portadorId,
      destino: campos.destino
    };
    if (campos.condicao !== campos.condicaoInicial)
      post.condicao = campos.condicao;
    if (dados.tipo === "orcamento") post.cliente = campos.clienteId;
    const chaveNova = await comando("gravar", post);
    if (chaveNova === null) return;
    if (dados.id === "" && chaveNova !== "") aoTrocar(chaveNova);
  }
  async function gerarPedido() {
    if (!dados || dados.tipo !== "orcamento") return;
    const id = await comando("gerar", {});
    if (id) aoAbrir("pedido", id);
  }
  async function passo(fazer) {
    setEnviando(true);
    try {
      return await fazer();
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
      return null;
    } finally {
      setEnviando(false);
    }
  }
  async function atualizar() {
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
    await documento.refetch();
  }
  async function liberar(confirmado = false) {
    if (!dados || dados.tipo !== "pedido" || !fonte.comando) return;
    const id = dados.id;
    const comandar = fonte.comando.bind(fonte);
    setAviso({ tom: "erro", texto: "" });
    const resposta = await passo(
      () => comandar("liberar", id, confirmado ? { confirmado: "S" } : {})
    );
    if (!resposta) return;
    if (resposta.ok) {
      const renovado = await documento.refetch();
      void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
      setAviso({
        tom: "info",
        texto: renovado.data?.status === "Financeiro" ? "O cliente tem restrições de crédito: o pedido foi para a análise de crédito." : "Pedido liberado e enviado para a separação."
      });
      return;
    }
    if (resposta.confirmar) {
      setPergunta({
        texto: resposta.confirmar,
        sim: "Liberar",
        aoSim: () => void liberar(true)
      });
      return;
    }
    const alcada = resposta.erros?.alcada;
    if (alcada) {
      await atualizar();
      setPergunta({
        texto: alcada + "\n\nPedir aprovação?",
        sim: "Pedir aprovação",
        aoSim: () => void pedirAprovacao(id)
      });
      return;
    }
    setAviso({ tom: "erro", texto: textoDo(resposta) });
    await atualizar();
  }
  async function pedirAprovacao(id) {
    if (!fonte.comando) return;
    const comandar = fonte.comando.bind(fonte);
    const resposta = await passo(() => comandar("pedirAnalise", id, {}));
    if (!resposta) return;
    setAviso(
      resposta.ok ? { tom: "info", texto: "Pedido enviado para a análise comercial." } : { tom: "erro", texto: textoDo(resposta) }
    );
    await atualizar();
  }
  async function separar(mensagem = "") {
    const resposta = await passo(
      () => fonte.comando ? fonte.comando("separar", dados?.id ?? "", {}) : Promise.reject(new Error("A tela não sabe gravar."))
    );
    await atualizar();
    if (!resposta) return;
    if (!resposta.ok) {
      setAviso({ tom: "erro", texto: textoDo(resposta) });
      return;
    }
    setAviso({
      tom: "info",
      texto: mensagem !== "" ? mensagem : "Pedido enviado para a separação."
    });
  }
  async function enviarItem() {
    if (!dados || !editavelItens) return;
    const post = {
      tipo: dados.tipo,
      acao: item.id ? "alterar" : "incluir",
      produto: item.produto,
      quantidade: item.quantidade,
      desconto: item.desconto,
      preco: item.preco,
      descricao: item.texto
    };
    if (item.id) post.item = item.id;
    if (await comando("item", post) !== null) setItem(ITEM_VAZIO);
  }
  async function confirmarItens(valor) {
    if (!dados || dados.tipo !== "orcamento" || marcados.size === 0) return;
    const quantos = marcados.size;
    const feito = await comando("item", {
      tipo: "orcamento",
      acao: "confirmar",
      itens: [...marcados].join(","),
      valor
    });
    if (feito === null) return;
    setMarcados(/* @__PURE__ */ new Set());
    setAviso({
      tom: "info",
      texto: (valor === "S" ? "Confirmado: " : "Confirmação tirada: ") + itens(quantos) + "."
    });
  }
  async function removerItem(id) {
    if (!dados || !editavelItens || id === "") return;
    const removido = await comando("item", {
      tipo: dados.tipo,
      acao: "remover",
      item: id
    });
    if (removido !== null)
      setItem((atual) => atual.id === id ? ITEM_VAZIO : atual);
  }
  async function buscar(nome, texto) {
    if (!consultar || texto.trim() === "") return [];
    try {
      const resposta = await consultar(nome, { q: texto }, Opcoes);
      return resposta.opcoes;
    } catch {
      return [];
    }
  }
  const titulo = dados?.titulo ?? (aberto.id === "" ? "Novo orçamento" : (aberto.tipo === "pedido" ? "Pedido " : "Orçamento ") + aberto.id);
  const doServidor = dados?.arquivos !== void 0;
  const somenteLeitura = dados?.somenteLeitura === true;
  const proximo = aberto.tipo === "orcamento" && !somenteLeitura ? {
    rotulo: enviando ? "Gerando o pedido…" : "Gerar pedido",
    permitido: dados?.gerar?.permitido === true && !enviando,
    motivo: enviando ? "Gerando o pedido…" : dados?.gerar?.motivo ?? AINDA_NAO_GRAVA,
    fazer: () => void gerarPedido()
  } : dados?.liberar ? {
    rotulo: "Liberar para expedição",
    permitido: dados.liberar.permitido && !enviando && !suja,
    motivo: enviando ? "Liberando…" : suja ? "Grave as alterações antes de liberar." : dados.liberar.motivo,
    fazer: () => void liberar()
  } : void 0;
  const comandosDaBarra = bancada ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
    !somenteLeitura && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Botao,
      {
        variante: "comandoPrimario",
        icone: "gravar",
        atalho: ATALHOS.gravar,
        disabled: !editavel || enviando,
        motivo: enviando ? "Gravando…" : editavel ? void 0 : motivoGravar,
        onClick: () => void gravar(),
        children: enviando ? "Gravando…" : "Gravar"
      }
    ),
    dados?.aprovar && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Botao,
      {
        variante: "comando",
        icone: "confirmar",
        disabled: !dados.aprovar.permitido || enviando,
        motivo: enviando ? "Enviando…" : dados.aprovar.motivo,
        onClick: () => void comando("aprovar", { tipo: "orcamento" }),
        children: "Pedir aprovação"
      }
    ),
    proximo && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Botao,
      {
        variante: "comando",
        icone: "executar",
        atalho: ATALHOS.proximoPasso,
        disabled: !proximo.permitido,
        motivo: proximo.permitido ? void 0 : proximo.motivo,
        onClick: proximo.fazer,
        children: proximo.rotulo
      }
    ),
    dados?.separar && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Botao,
      {
        variante: "comando",
        icone: "executar",
        disabled: !dados.separar.permitido || enviando || suja,
        motivo: suja ? "Grave as alterações antes." : dados.separar.motivo,
        onClick: () => void separar(),
        children: "Enviar para separação"
      }
    ),
    !somenteLeitura && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { "aria-hidden": true, className: "tw:mx-1 tw:h-4 tw:w-px tw:bg-line" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
        Botao,
        {
          variante: "comando",
          icone: "incluir",
          disabled: !editavelItens,
          motivo: editavelItens ? void 0 : motivoItens,
          onClick: () => produtoRef.current?.querySelector("input")?.focus(),
          children: [
            "Item ",
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("kbd", { "data-fx-tecla": "", children: "Ins" })
          ]
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
        Botao,
        {
          variante: "comando",
          icone: "excluir",
          disabled: !editavelItens || itemFocado === "",
          motivo: !editavelItens ? motivoItens : itemFocado === "" ? "Escolha o item na grade." : void 0,
          onClick: () => void removerItem(itemFocado),
          children: [
            "Excluir item ",
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("kbd", { "data-fx-tecla": "", children: "Del" })
          ]
        }
      )
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:ml-auto" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "comando", icone: "atualizar", onClick: () => void atualizar(), children: "Atualizar" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "comando", icone: "fechar", onClick: aoFechar, children: "Fechar" })
  ] }) : void 0;
  const selos = bancada && dados ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Etiqueta, { cor: corDoStatus(dados), children: dados.status || "—" }),
    dados.aprovacao !== "" && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Etiqueta, { cor: corDaAprovacao(dados.aprovacao), children: "Alçada: " + dados.aprovacao.toLowerCase() }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-muted", children: "Emissão " + dados.emissao })
  ] }) : void 0;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    Janela,
    {
      aberta: true,
      titulo,
      largura: 1200,
      alta: true,
      suja,
      aoFechar,
      comandos: comandosDaBarra,
      selos,
      rodape: bancada && !pergunta ? void 0 : pergunta ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:mr-auto tw:font-medium tw:whitespace-pre-line tw:text-atencao", children: pergunta.texto }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            onClick: () => {
              pergunta.aoNao?.();
              setPergunta(null);
            },
            children: "Não"
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            variante: "primario",
            autoFocus: true,
            onClick: () => {
              const sim = pergunta.aoSim;
              setPergunta(null);
              sim();
            },
            children: pergunta.sim
          }
        )
      ] }) : /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            className: "tw:mr-auto",
            disabled: !doServidor,
            motivo: doServidor ? void 0 : AINDA_NAO_GRAVA,
            onClick: () => setAnexos((atual) => !atual),
            children: "Anexos " + (dados?.anexos ?? 0)
          }
        ),
        dados?.aprovar && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            disabled: !dados.aprovar.permitido || enviando,
            motivo: enviando ? "Enviando…" : dados.aprovar.motivo,
            onClick: () => void comando("aprovar", { tipo: "orcamento" }),
            children: enviando ? "Enviando…" : "Pedir aprovação"
          }
        ),
        aberto.tipo === "orcamento" && dados?.somenteLeitura !== true && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            disabled: dados?.gerar?.permitido !== true || enviando,
            motivo: enviando ? "Gerando o pedido…" : dados?.gerar?.motivo ?? AINDA_NAO_GRAVA,
            onClick: () => void gerarPedido(),
            children: enviando ? "Gerando o pedido…" : "Gerar Pedido"
          }
        ),
        dados?.separar && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            disabled: !dados.separar.permitido || enviando || suja,
            motivo: suja ? "Grave as alterações antes." : dados.separar.motivo,
            onClick: () => void separar(),
            children: "Enviar para separação"
          }
        ),
        dados?.liberar && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            disabled: !dados.liberar.permitido || enviando || suja,
            motivo: enviando ? "Liberando…" : suja ? "Grave as alterações antes de liberar." : dados.liberar.motivo,
            onClick: () => void liberar(),
            children: "Liberar para Expedição"
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            onClick: aoFechar,
            variante: dados?.somenteLeitura === true ? "primario" : void 0,
            children: "Fechar"
          }
        ),
        dados?.somenteLeitura !== true && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            variante: "primario",
            atalho: ATALHOS.gravar,
            disabled: !editavel || enviando,
            motivo: enviando ? "Gravando…" : editavel ? void 0 : motivoGravar,
            onClick: () => void gravar(),
            children: enviando ? "Gravando…" : "Gravar"
          }
        )
      ] }),
      children: documento.error ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: mensagemDe(documento.error) }) : dados && campos ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        Corpo,
        {
          documento: dados,
          aoAbrir,
          editavel,
          editavelItens,
          motivo: motivoItens,
          campos,
          aoCampos: mudarCampos,
          erros,
          aoBuscarCliente: (texto) => buscar("clientes", texto),
          aoBuscarProduto: (texto) => buscar("produtos", texto),
          aoBuscarTransportadora: (texto) => buscar("transportadoras", texto),
          item,
          aoItem: setItem,
          aoEnviarItem: () => void enviarItem(),
          aoRemoverItem: (id) => void removerItem(id),
          marcados,
          aoMarcar: (chaves, marcar) => setMarcados((atuais) => {
            const proximos = new Set(atuais);
            for (const chave of chaves) {
              if (marcar) proximos.add(chave);
              else proximos.delete(chave);
            }
            return proximos;
          }),
          aoConfirmar: (valor) => void confirmarItens(valor),
          enviando,
          produtoRef,
          aviso,
          secao,
          aoSecao: setSecao,
          foco,
          anexos,
          aoAnexo: (descricao, nome) => void comando("anexo", { tipo: dados.tipo, descricao, nome }),
          aoAbrirArquivo: async (id, tipo) => {
            if (!consultar) return;
            try {
              const arquivo = await consultar(
                "arquivo",
                tipo === "cliente" ? { origem: "cliente", id } : { tipo, id },
                object({ nome: string(), descricao: string() })
              );
              setAviso({
                tom: "info",
                texto: arquivo.descricao + " (" + arquivo.nome + ")"
              });
            } catch (erro) {
              setAviso({ tom: "erro", texto: mensagemDe(erro) });
            }
          },
          aoParcela: editavel ? (numero, campos2) => void comando("parcela", {
            tipo: dados.tipo,
            numero,
            ...campos2
          }) : void 0,
          previa: condicaoNova === "" ? void 0 : {
            condicao: condicaoNova,
            dados: previa.data,
            erro: previa.error ? mensagemDe(previa.error) : ""
          },
          bancada,
          itemFocado,
          aoFocarItem: setItemFocado,
          proximo
        }
      ) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Carregando, {})
    }
  );
}
function Corpo({
  documento,
  aoAbrir,
  editavel,
  editavelItens,
  motivo,
  campos,
  aoCampos,
  erros,
  aoBuscarCliente,
  aoBuscarProduto,
  aoBuscarTransportadora,
  item,
  aoItem,
  aoEnviarItem,
  aoRemoverItem,
  marcados,
  aoMarcar,
  aoConfirmar,
  enviando,
  produtoRef,
  aviso,
  secao,
  aoSecao,
  foco,
  anexos,
  aoAnexo,
  aoAbrirArquivo,
  aoParcela,
  previa,
  bancada,
  itemFocado = "",
  aoFocarItem,
  proximo
}) {
  const [novoAnexo, setNovoAnexo] = React.useState({ descricao: "", nome: "" });
  const raiz = React.useRef(null);
  const confirma = documento.tipo === "orcamento" && documento.id !== "" && documento.itens.length > 0 && documento.somenteLeitura !== true;
  const confirmados = React.useMemo(
    () => new Set(
      documento.itens.filter((linha) => linha.confirmado === true).map((linha) => linha.id)
    ),
    [documento.itens]
  );
  React.useEffect(() => {
    if (!foco) return;
    const campo = raiz.current?.querySelector(
      "[data-fx-campo='" + CSS.escape(foco.id) + "']"
    );
    campo?.querySelector(FOCAVEL)?.focus();
  }, [foco]);
  if (bancada)
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      CorpoNaBancada,
      {
        hospede: bancada,
        documento,
        aoAbrir,
        editavel,
        editavelItens,
        motivo,
        campos,
        aoCampos,
        erros,
        aoBuscarCliente,
        aoBuscarProduto,
        aoBuscarTransportadora,
        item,
        aoItem,
        aoEnviarItem,
        aoRemoverItem,
        marcados,
        aoMarcar,
        aoConfirmar,
        enviando,
        produtoRef,
        aviso,
        secao,
        aoSecao,
        foco,
        aoAnexo,
        aoAbrirArquivo,
        aoParcela,
        previa,
        itemFocado,
        aoFocarItem: aoFocarItem ?? (() => {
        }),
        proximo,
        confirma,
        confirmados
      }
    );
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "div",
    {
      ref: raiz,
      "data-fx-documento": documento.tipo + "-" + (documento.id || "novo"),
      className: "tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-3 tw:overflow-hidden",
      children: [
        aviso.texto !== "" && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: aviso.tom, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:whitespace-pre-line", children: aviso.texto }) }),
        anexos && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
          "section",
          {
            "aria-label": "Anexos",
            className: "tw:flex tw:shrink-0 tw:flex-col tw:gap-2 tw:rounded-md tw:border tw:border-line tw:p-2",
            children: [
              (documento.arquivos ?? []).length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: "Nenhum anexo." }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)("ul", { className: "tw:flex tw:list-none tw:flex-col tw:gap-1 tw:p-0", children: (documento.arquivos ?? []).map((arquivo) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)("li", { children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
                "button",
                {
                  type: "button",
                  className: "tw:text-left",
                  onClick: () => aoAbrirArquivo(
                    arquivo.id,
                    arquivo.somenteLeitura ? "cliente" : documento.tipo
                  ),
                  children: [
                    arquivo.descricao || arquivo.nome,
                    arquivo.somenteLeitura ? " (cliente)" : "",
                    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { className: "tw:text-muted", children: [
                      " ",
                      "· ",
                      arquivo.quem,
                      " · ",
                      arquivo.quando
                    ] })
                  ]
                }
              ) }, arquivo.id + arquivo.nome)) }),
              editavel && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
                "form",
                {
                  className: "tw:flex tw:items-end tw:gap-2",
                  onSubmit: (evento) => {
                    evento.preventDefault();
                    aoAnexo(novoAnexo.descricao, novoAnexo.nome);
                    setNovoAnexo({ descricao: "", nome: "" });
                  },
                  children: [
                    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Descrição do anexo", rotulo: "Descrição", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                      Entrada,
                      {
                        value: novoAnexo.descricao,
                        onChange: (evento) => setNovoAnexo({
                          ...novoAnexo,
                          descricao: evento.target.value
                        })
                      }
                    ) }),
                    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Arquivo", rotulo: "Arquivo", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                      Entrada,
                      {
                        value: novoAnexo.nome,
                        onChange: (evento) => setNovoAnexo({ ...novoAnexo, nome: evento.target.value })
                      }
                    ) }),
                    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { type: "submit", children: "Incluir anexo" })
                  ]
                }
              )
            ]
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:gap-3", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
            GrupoDeAbas,
            {
              valor: secao,
              aoMudar: aoSecao,
              className: "tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col",
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  ListaDeAbas,
                  {
                    rotulo: "Seções do documento",
                    className: "tw:border-b tw:border-line",
                    abas: SECOES.map((daSecao) => ({
                      id: daSecao.id,
                      rotulo: daSecao.rotulo,
                      erros: contagemDe(daSecao.id, erros)
                    }))
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  PainelDeAba,
                  {
                    id: "itens",
                    manterMontada: true,
                    className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-3 tw:overflow-hidden tw:pt-3",
                    children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
                      "div",
                      {
                        className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-3",
                        onKeyDown: (evento) => {
                          if (!editavelItens) return;
                          if (evento.key === "Insert") {
                            evento.preventDefault();
                            produtoRef.current?.querySelector("input")?.focus();
                          }
                          if (evento.key === "Delete" && evento.target instanceof HTMLElement && evento.target.closest("table")) {
                            const id = chaveDaLinha(evento.target);
                            if (id !== "") {
                              evento.preventDefault();
                              aoRemoverItem(id);
                            }
                          }
                        },
                        children: [
                          editavel ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                            CabecalhoEditavel,
                            {
                              documento,
                              campos,
                              aoMudar: aoCampos,
                              aoBuscarCliente
                            }
                          ) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Cabecalho, { documento }),
                          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                            Campo,
                            {
                              nome: "Observação",
                              rotulo: "Observação",
                              desabilitado: !editavel,
                              className: "tw:shrink-0",
                              children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                                AreaDeTexto,
                                {
                                  disabled: !editavel,
                                  value: campos.observacao,
                                  onChange: (evento) => aoCampos({ ...campos, observacao: evento.target.value })
                                }
                              )
                            }
                          ),
                          documento.somenteLeitura !== true && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                            EntradaDeItem,
                            {
                              editavel: editavelItens,
                              motivo,
                              item,
                              aoMudar: aoItem,
                              aoEnviar: aoEnviarItem,
                              produtoRef,
                              aoBuscarProduto
                            }
                          ),
                          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-1", children: [
                            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                              Grade,
                              {
                                rotulo: "Itens",
                                colunas: colunasDoItem(documento),
                                linhas: documento.itens.map((linha) => ({
                                  chave: linha.id,
                                  celulas: celulasDoItem(documento, linha)
                                })),
                                total: documento.itens.length,
                                aoAbrir: editavelItens ? (linha) => {
                                  const achado = documento.itens.find(
                                    (atual) => atual.id === linha.chave
                                  );
                                  if (!achado) return;
                                  aoItem({
                                    id: achado.id,
                                    produto: "",
                                    texto: achado.produto,
                                    quantidade: achado.quantidade,
                                    desconto: achado.desconto,
                                    preco: achado.precoVenda
                                  });
                                } : void 0,
                                marcadas: confirma ? marcados : void 0,
                                aoMarcar: confirma ? aoMarcar : void 0,
                                destacadas: confirmados,
                                vazio: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Vazio, { titulo: "Nenhum item" })
                              }
                            ),
                            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                              AjudaDosItens,
                              {
                                quantidade: documento.itens.length,
                                atalhos: documento.somenteLeitura !== true,
                                children: confirma && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
                                  /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-success", children: confirmados.size + " de " + documento.itens.length + " confirmados" }),
                                  /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                                    Botao,
                                    {
                                      disabled: marcados.size === 0 || enviando,
                                      motivo: marcados.size === 0 ? "Marque os itens na grade." : void 0,
                                      onClick: () => aoConfirmar("N"),
                                      children: "Tirar confirmação"
                                    }
                                  ),
                                  /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                                    Botao,
                                    {
                                      variante: "primario",
                                      disabled: marcados.size === 0 || enviando,
                                      motivo: marcados.size === 0 ? "Marque os itens na grade." : void 0,
                                      onClick: () => aoConfirmar("S"),
                                      children: marcados.size === 0 ? "Confirmar itens" : "Confirmar " + itens(marcados.size)
                                    }
                                  )
                                ] })
                              }
                            )
                          ] })
                        ]
                      }
                    )
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  PainelDeAba,
                  {
                    id: "frete",
                    manterMontada: true,
                    className: "tw:min-h-0 tw:flex-1 tw:overflow-auto tw:pt-3",
                    children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                      SecaoDeFrete,
                      {
                        documento,
                        editavel,
                        campos,
                        aoCampos,
                        erros,
                        aoBuscarTransportadora
                      }
                    )
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  PainelDeAba,
                  {
                    id: "parcelas",
                    manterMontada: true,
                    className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:pt-3",
                    children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                      SecaoDeParcelas,
                      {
                        documento,
                        editavel,
                        campos,
                        aoCampos,
                        aoParcela,
                        previa
                      }
                    )
                  }
                )
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Resumo, { documento, aoAbrir })
        ] })
      ]
    }
  );
}
function CabecalhoEditavel({
  documento,
  campos,
  aoMudar,
  aoBuscarCliente
}) {
  const pedido = documento.tipo === "pedido";
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:shrink-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5", children: [
    pedido ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "Cliente",
        valor: documento.cliente,
        span: "tw:col-span-5"
      }
    ) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Cliente", rotulo: "Cliente", className: "tw:col-span-5", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Procura,
      {
        aoBuscar: aoBuscarCliente,
        opcoes: campos.clienteId === "" ? [] : [{ valor: campos.clienteId, rotulo: campos.cliente }],
        defaultValue: campos.clienteId,
        placeholder: "Nome do cliente",
        semResultado: "Nada casou.",
        aoMudar: (valor, rotulo) => aoMudar({ ...campos, clienteId: valor, cliente: rotulo ?? "" })
      },
      documento.id + ":" + campos.clienteId
    ) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "CNPJ/CPF",
        valor: documento.documentoCliente,
        span: "tw:col-span-3"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "Lista de preço",
        valor: documento.listaPreco,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "Vendedor",
        valor: documento.vendedor,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Leitura,
      {
        rotulo: "Emissão",
        valor: documento.emissao,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Validade", rotulo: "Validade", className: "tw:col-span-2", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Entrada,
      {
        value: campos.validade,
        className: emAberto(documento) && dataVencida(campos.validade) ? CLASSE_VENCIDA : void 0,
        title: emAberto(documento) && dataVencida(campos.validade) ? "Validade vencida." : void 0,
        onChange: (evento) => aoMudar({ ...campos, validade: evento.target.value })
      }
    ) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Destino", rotulo: "Destino", className: "tw:col-span-3", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Escolha,
      {
        opcoes: documento.destinos ?? [],
        defaultValue: campos.destino,
        placeholder: "Padrão do cliente",
        aoMudar: (valor) => aoMudar({ ...campos, destino: valor })
      },
      documento.tipo + documento.id + ":" + (documento.destino ?? "")
    ) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Campo,
      {
        nome: "Ordem de compra",
        rotulo: "Ordem de compra",
        className: "tw:col-span-3",
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Entrada,
          {
            value: campos.ordemCompra,
            onChange: (evento) => aoMudar({ ...campos, ordemCompra: evento.target.value })
          }
        )
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Campo,
      {
        nome: "Prazo de entrega",
        rotulo: "Prazo de entrega",
        className: "tw:col-span-2",
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Entrada,
          {
            value: campos.prazoEntrega,
            mascara: documento.tipo === "pedido" ? "data" : void 0,
            onChange: (evento) => aoMudar({ ...campos, prazoEntrega: evento.target.value })
          }
        )
      }
    )
  ] });
}
var TOM_DA_APROVACAO = {
  Aprovada: "sucesso",
  "Não exige": "sucesso",
  Negada: "perigo",
  "Exige aprovação": "atencao",
  Aguardando: "atencao"
};
function CorpoNaBancada({
  hospede,
  documento,
  aoAbrir,
  editavel,
  editavelItens,
  motivo,
  campos,
  aoCampos,
  erros,
  aoBuscarCliente,
  aoBuscarProduto,
  aoBuscarTransportadora,
  item,
  aoItem,
  aoEnviarItem,
  aoRemoverItem,
  marcados,
  aoMarcar,
  aoConfirmar,
  enviando,
  produtoRef,
  aviso,
  secao,
  aoSecao,
  foco,
  aoAnexo,
  aoAbrirArquivo,
  aoParcela,
  previa,
  itemFocado,
  aoFocarItem,
  proximo,
  confirma,
  confirmados
}) {
  const noDoInspetor = useRegiao(hospede, "inspetor", true);
  const noDoPainel = useRegiao(hospede, "painel", true);
  React.useEffect(() => {
    hospede.mostrarRegiao?.("inspetor");
    hospede.mostrarRegiao?.("painel");
  }, [hospede]);
  React.useEffect(() => {
    if (!foco) return;
    hospede.mostrarRegiao?.("painel");
    const campo = noDoPainel?.querySelector("[data-fx-campo='" + CSS.escape(foco.id) + "']");
    campo?.querySelector(FOCAVEL)?.focus();
  }, [foco, hospede, noDoPainel]);
  const focado = documento.itens.find((linha) => linha.id === itemFocado);
  const colunas = colunasDoItem(documento).map((coluna) => coluna.id === "total" ? { ...coluna, total: documento.totais.produtos } : coluna);
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { "data-fx-documento": documento.tipo + "-" + (documento.id || "novo"), "data-fx-modelo": "f", className: "tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col", children: [
    aviso.texto !== "" && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:shrink-0 tw:px-3 tw:pt-2", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: aviso.tom, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:whitespace-pre-line", children: aviso.texto }) }) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(CabecalhoNaBancada, { documento, editavel, campos, aoMudar: aoCampos, aoBuscarCliente }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
      "div",
      {
        className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col",
        onKeyDown: (evento) => {
          if (!editavelItens) return;
          if (evento.key === "Insert") {
            evento.preventDefault();
            produtoRef.current?.querySelector("input")?.focus();
          }
          if (evento.key === "Delete" && evento.target instanceof HTMLElement && evento.target.closest("table")) {
            const id = chaveDaLinha(evento.target);
            if (id !== "") {
              evento.preventDefault();
              aoRemoverItem(id);
            }
          }
        },
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Grade,
            {
              rotulo: "Itens",
              colunas,
              linhas: documento.itens.map((linha) => ({ chave: linha.id, celulas: celulasDoItem(documento, linha) })),
              total: documento.itens.length,
              focada: itemFocado,
              aoFocarLinha: (linha) => aoFocarItem(linha.chave),
              aoAbrir: editavelItens ? (linha) => {
                const achado = documento.itens.find((atual) => atual.id === linha.chave);
                if (!achado) return;
                aoItem({ id: achado.id, produto: "", texto: achado.produto, quantidade: achado.quantidade, desconto: achado.desconto, preco: achado.precoVenda });
                produtoRef.current?.querySelector("input")?.focus();
              } : void 0,
              marcadas: confirma ? marcados : void 0,
              aoMarcar: confirma ? aoMarcar : void 0,
              destacadas: confirmados,
              vazio: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Vazio, { titulo: "Nenhum item" })
            }
          ) }),
          documento.somenteLeitura !== true && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(EntradaNaLinha, { editavel: editavelItens, motivo, item, aoMudar: aoItem, aoEnviar: aoEnviarItem, produtoRef, aoBuscarProduto }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:shrink-0 tw:items-center tw:gap-3 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:bg-header tw:px-3 tw:py-1 tw:text-muted", children: [
            documento.somenteLeitura !== true && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("kbd", { "data-fx-tecla": "", children: "Ins" }),
              " inclui · ",
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("kbd", { "data-fx-tecla": "", children: "Enter" }),
              " altera · ",
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("kbd", { "data-fx-tecla": "", children: "Del" }),
              " remove"
            ] }),
            confirma && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-success", children: confirmados.size + " de " + documento.itens.length + " confirmados" }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "comando", icone: "cancelar", disabled: marcados.size === 0 || enviando, motivo: marcados.size === 0 ? "Marque os itens na grade." : void 0, onClick: () => aoConfirmar("N"), children: "Tirar confirmação" }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "comando", icone: "confirmar", disabled: marcados.size === 0 || enviando, motivo: marcados.size === 0 ? "Marque os itens na grade." : void 0, onClick: () => aoConfirmar("S"), children: marcados.size === 0 ? "Confirmar itens" : "Confirmar " + itens(marcados.size) })
            ] }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:ml-auto tw:tabular-nums", children: itens(documento.itens.length) })
          ] })
        ]
      }
    ),
    noDoInspetor ? (0, import_react_dom.createPortal)(/* @__PURE__ */ (0, import_jsx_runtime.jsx)(InspetorDoDocumento, { documento, focado, aoAbrir, proximo }), noDoInspetor) : null,
    noDoPainel ? (0, import_react_dom.createPortal)(
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        PainelDoDocumento,
        {
          documento,
          editavel,
          campos,
          aoCampos,
          erros,
          aoBuscarTransportadora,
          aoParcela,
          previa,
          secao,
          aoSecao,
          aoAnexo,
          aoAbrirArquivo
        }
      ),
      noDoPainel
    ) : null
  ] });
}
function LeituraAoLado({ rotulo, valor, vencida }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: rotulo, rotulo, aoLado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { readOnly: true, value: valor, className: vencida ? CLASSE_VENCIDA : void 0, title: vencida ? rotulo + " vencida." : void 0 }) });
}
function CabecalhoNaBancada({
  documento,
  editavel,
  campos,
  aoMudar,
  aoBuscarCliente
}) {
  const clienteEditavel = editavel && documento.tipo === "orcamento";
  const vencida = emAberto(documento) && dataVencida(campos.validade);
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:shrink-0 tw:grid-cols-3 tw:gap-x-6 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-3 tw:py-2", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-w-0 tw:flex-col tw:gap-1", children: [
      clienteEditavel ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Cliente", rotulo: "Cliente", aoLado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        Procura,
        {
          aoBuscar: aoBuscarCliente,
          opcoes: campos.clienteId === "" ? [] : [{ valor: campos.clienteId, rotulo: campos.cliente }],
          defaultValue: campos.clienteId,
          placeholder: "Nome do cliente",
          semResultado: "Nada casou.",
          aoMudar: (valor, rotulo) => aoMudar({ ...campos, clienteId: valor, cliente: rotulo ?? "" })
        },
        documento.id + ":" + campos.clienteId
      ) }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LeituraAoLado, { rotulo: "Cliente", valor: documento.cliente }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LeituraAoLado, { rotulo: "CNPJ/CPF", valor: documento.documentoCliente }),
      editavel ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Ordem de compra", rotulo: "OC do cliente", aoLado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { value: campos.ordemCompra, onChange: (evento) => aoMudar({ ...campos, ordemCompra: evento.target.value }) }) }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LeituraAoLado, { rotulo: "OC do cliente", valor: documento.ordemCompra })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-w-0 tw:flex-col tw:gap-1", children: [
      documento.condicoes.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LeituraAoLado, { rotulo: "Condição", valor: campos.condicao || "Sem condição para o valor" }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Condição de pagamento", rotulo: "Condição", aoLado: true, desabilitado: !editavel, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        Escolha,
        {
          disabled: !editavel,
          opcoes: documento.condicoes.map((condicao) => ({ valor: condicao, rotulo: condicao })),
          defaultValue: campos.condicao,
          placeholder: "Escolha a condição",
          aoMudar: (valor) => aoMudar({ ...campos, condicao: valor })
        },
        campos.condicaoInicial
      ) }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LeituraAoLado, { rotulo: "Lista de preço", valor: documento.listaPreco }),
      editavel ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Destino", rotulo: "Destino", aoLado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        Escolha,
        {
          opcoes: documento.destinos ?? [],
          defaultValue: campos.destino,
          placeholder: "Padrão do cliente",
          aoMudar: (valor) => aoMudar({ ...campos, destino: valor })
        },
        documento.tipo + documento.id + ":" + (documento.destino ?? "")
      ) }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LeituraAoLado, { rotulo: "Destino", valor: (documento.destinos ?? []).find((opcao) => opcao.valor === documento.destino)?.rotulo ?? "Padrão do cliente" })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-w-0 tw:flex-col tw:gap-1", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LeituraAoLado, { rotulo: "Vendedor", valor: documento.vendedor }),
      editavel ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Validade", rotulo: "Validade", aoLado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        Entrada,
        {
          value: campos.validade,
          className: vencida ? CLASSE_VENCIDA : void 0,
          title: vencida ? "Validade vencida." : void 0,
          onChange: (evento) => aoMudar({ ...campos, validade: evento.target.value })
        }
      ) }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LeituraAoLado, { rotulo: "Validade", valor: documento.validade, vencida }),
      editavel ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Prazo de entrega", rotulo: "Entrega", aoLado: true, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { value: campos.prazoEntrega, mascara: documento.tipo === "pedido" ? "data" : void 0, onChange: (evento) => aoMudar({ ...campos, prazoEntrega: evento.target.value }) }) }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LeituraAoLado, { rotulo: "Entrega", valor: documento.prazoEntrega })
    ] })
  ] });
}
function EntradaNaLinha({
  editavel,
  motivo,
  item,
  aoMudar,
  aoEnviar,
  produtoRef,
  aoBuscarProduto
}) {
  const semRotulo = "tw:[&_label]:sr-only";
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "form",
    {
      "data-fx-entrada-de-item": "",
      "aria-label": item.id ? "Alterar item" : "Incluir item",
      className: "tw:grid tw:shrink-0 tw:grid-cols-[minmax(0,1fr)_96px_80px_112px_112px_auto] tw:items-center tw:gap-1.5 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:bg-paper tw:px-2 tw:py-1",
      onSubmit: (evento) => {
        evento.preventDefault();
        if (editavel) aoEnviar();
      },
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { ref: produtoRef, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Produto", rotulo: "Produto", desabilitado: !editavel, className: semRotulo, children: editavel ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Procura,
          {
            aoBuscar: aoBuscarProduto,
            opcoes: item.texto === "" ? [] : [{ valor: item.produto || "atual", rotulo: item.texto }],
            defaultValue: item.produto || (item.texto === "" ? "" : "atual"),
            placeholder: "Ins inclui · produto por código ou descrição",
            semResultado: "Nada casou.",
            aoMudar: (valor, rotulo) => {
              if (valor === "" || valor === "atual") {
                aoMudar({ ...item, produto: "", texto: valor === "atual" ? item.texto : "" });
                return;
              }
              aoMudar({ ...item, produto: valor, texto: rotulo ?? "" });
            }
          },
          item.id + ":" + (item.produto || item.texto)
        ) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: true, placeholder: "Produto" }) }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Quantidade", rotulo: "Quantidade", desabilitado: !editavel, className: semRotulo, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: !editavel, placeholder: "Qtde", value: item.quantidade, onChange: (evento) => aoMudar({ ...item, quantidade: evento.target.value }) }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Desc", rotulo: "Desc. %", desabilitado: !editavel, className: semRotulo, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: !editavel, placeholder: "Desc. %", value: item.desconto, onChange: (evento) => aoMudar({ ...item, desconto: evento.target.value }) }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Preço venda", rotulo: "Preço venda", desabilitado: !editavel, className: semRotulo, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { disabled: !editavel, placeholder: "Preço", value: item.preco, onChange: (evento) => aoMudar({ ...item, preco: evento.target.value }) }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Total do item", rotulo: "Total", desabilitado: true, className: semRotulo, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { readOnly: true, value: totalDoItem(item.quantidade, item.preco) }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { type: "submit", variante: "comando", icone: item.id ? "editar" : "incluir", disabled: !editavel, motivo: editavel ? void 0 : motivo, children: item.id ? "Alterar" : "Incluir" })
      ]
    }
  );
}
function InspetorDoDocumento({
  documento,
  focado,
  aoAbrir,
  proximo
}) {
  const t = documento.totais;
  const desconto = t.descontoPercentual ? t.desconto + " (" + t.descontoPercentual + "%)" : t.desconto;
  const tomDaAprovacao = TOM_DA_APROVACAO[documento.aprovacao];
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { "data-fx-inspetor-de": documento.tipo + "-" + documento.id, className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-auto", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:shrink-0 tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:m-0 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: (documento.tipo === "pedido" ? "Pedido" : "Orçamento") + " · " + (documento.id || "novo") }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:m-0 tw:truncate tw:font-semibold", title: documento.cliente, children: documento.cliente || "—" })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      SecaoDoInspetor,
      {
        secao: {
          titulo: "Totais",
          linhas: [
            { rotulo: "Tabela", valor: t.tabela || "—" },
            { rotulo: "Desconto", valor: desconto || "—" },
            { rotulo: "Produtos", valor: t.produtos || "—" },
            { rotulo: "Frete", valor: t.frete || "—" },
            { rotulo: "Total", valor: t.total || "—", destaque: true }
          ]
        }
      }
    ),
    focado ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      SecaoDoInspetor,
      {
        secao: {
          titulo: "Item " + focado.item,
          linhas: [
            { rotulo: "Código", valor: focado.codigo },
            { rotulo: "Produto", valor: focado.produto },
            ...focado.cfop ? [{ rotulo: "CFOP", valor: focado.cfop }] : [],
            ...focado.marca ? [{ rotulo: "Marca", valor: focado.marca }] : [],
            { rotulo: "Quantidade", valor: focado.quantidade + (focado.unidade ? " " + focado.unidade : "") },
            { rotulo: "Preço tabela", valor: focado.precoTabela },
            { rotulo: "Desconto", valor: focado.desconto ? focado.desconto + "%" : "—" },
            { rotulo: "Preço venda", valor: focado.precoVenda },
            { rotulo: "Estoque livre", valor: focado.estoque || "—", ...Number(focado.estoque.replace(/\./g, "").replace(",", ".")) <= 0 ? { tom: "perigo" } : {} },
            ...focado.oc && focado.oc !== "0" ? [{ rotulo: "Em compra", valor: focado.oc }] : [],
            { rotulo: "Total", valor: focado.total, destaque: true }
          ]
        }
      }
    ) : /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("section", { className: "tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h3", { className: "tw:m-0 tw:mb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: "Item" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:m-0 tw:text-muted", children: documento.itens.length ? "Escolha um item na grade." : "Nenhum item ainda." })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("section", { "data-fx-inspetor-secao": "Alçada", className: "tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h3", { className: "tw:m-0 tw:mb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: "Alçada" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("dl", { className: "tw:m-0 tw:grid tw:grid-cols-[auto_minmax(0,1fr)] tw:gap-x-3 tw:gap-y-0.5", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dt", { className: "tw:text-muted", children: "Aprovação" }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dd", { className: cx("tw:m-0 tw:text-right", tomDaAprovacao === "sucesso" ? "tw:text-success" : tomDaAprovacao === "perigo" ? "tw:text-danger" : tomDaAprovacao === "atencao" ? "tw:text-atencao" : "tw:text-ink"), children: documento.aprovacao || "—" })
      ] }),
      documento.alcada !== "" && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: cx("tw:m-0 tw:mt-1 tw:whitespace-pre-line", documento.aprovacao === "" ? "tw:text-danger" : corDaAprovacao(documento.aprovacao)), children: documento.alcada })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("section", { "data-fx-inspetor-secao": "Fluxo", className: "tw:px-2.5 tw:py-2", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h3", { className: "tw:m-0 tw:mb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: "Fluxo" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("ol", { className: "tw:m-0 tw:flex tw:list-none tw:flex-col tw:gap-1 tw:p-0", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("li", { className: "tw:flex tw:items-center tw:justify-between tw:gap-2", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-muted", children: documento.tipo === "pedido" ? "Pedido" : "Orçamento" }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: corDoStatus(documento) + " tw:font-medium", children: documento.status || "—" })
        ] }),
        documento.vinculos.map((vinculo) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("li", { className: "tw:flex tw:items-center tw:justify-between tw:gap-2", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-muted", children: vinculo.tipo === "pedido" ? "Pedido" : "Orçamento" }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "discreto", className: "tw:h-6 tw:px-1", onClick: () => aoAbrir(vinculo.tipo, vinculo.id), children: vinculo.rotulo })
        ] }, vinculo.tipo + vinculo.id)),
        documento.vinculos.length === 0 && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("li", { className: "tw:text-muted", children: documento.tipo === "orcamento" ? "Nenhum pedido gerado." : "Sem orçamento de origem." })
      ] }),
      proximo && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(Botao, { variante: "primario", className: "tw:mt-2 tw:w-full", disabled: !proximo.permitido, motivo: proximo.permitido ? void 0 : proximo.motivo, onClick: proximo.fazer, children: [
        proximo.rotulo,
        " ",
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("kbd", { "data-fx-tecla": "", children: "F9" })
      ] })
    ] })
  ] });
}
function PainelDoDocumento({
  documento,
  editavel,
  campos,
  aoCampos,
  erros,
  aoBuscarTransportadora,
  aoParcela,
  previa,
  secao,
  aoSecao,
  aoAnexo,
  aoAbrirArquivo
}) {
  const [novoAnexo, setNovoAnexo] = React.useState({ descricao: "", nome: "" });
  const arquivos = documento.arquivos ?? [];
  const portadores = comAtual(documento.portadores ?? [], campos.portadorId, documento.portador ?? "");
  const folga = "tw:px-3 tw:py-2";
  const abas = [
    {
      id: "parcelas",
      rotulo: "Parcelas (" + documento.parcelas.length + ")",
      conteudo: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-col tw:gap-2 " + folga, children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:grid tw:max-w-xl tw:grid-cols-1 tw:gap-1", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Campo,
          {
            nome: "Portador",
            rotulo: "Portador",
            aoLado: true,
            desabilitado: !editavel || documento.portadorSomenteLeitura === true,
            descricao: documento.portadorSomenteLeitura ? "O portador do cliente não se troca nesta alçada." : void 0,
            children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              Escolha,
              {
                disabled: !editavel || documento.portadorSomenteLeitura === true,
                opcoes: portadores,
                defaultValue: campos.portadorId,
                placeholder: "Selecione",
                aoMudar: (valor2) => aoCampos({ ...campos, portadorId: valor2 })
              },
              documento.id + ":" + (documento.portadorId ?? "")
            )
          }
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(GradeDeParcelas, { documento, aoParcela, previa })
      ] })
    },
    {
      id: "frete",
      rotulo: "Frete e volumes" + (contagemDe("frete", erros) ? " (" + contagemDe("frete", erros) + " erro)" : ""),
      conteudo: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: folga, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(SecaoDeFrete, { documento, editavel, campos, aoCampos, erros, aoBuscarTransportadora }) })
    },
    {
      id: "observacao",
      rotulo: "Observação",
      conteudo: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: folga, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Observação", rotulo: "Observação", desabilitado: !editavel, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(AreaDeTexto, { disabled: !editavel, value: campos.observacao, onChange: (evento) => aoCampos({ ...campos, observacao: evento.target.value }) }) }) })
    },
    {
      id: "historico",
      rotulo: "Histórico (" + documento.historico.length + ")",
      conteudo: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: folga, children: documento.historico.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:m-0 tw:text-muted", children: "Nada registrado ainda." }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LinhaDoTempo, { eventos: documento.historico }) })
    },
    {
      id: "anexos",
      rotulo: "Anexos (" + documento.anexos + ")",
      conteudo: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-col tw:gap-2 " + folga, children: [
        documento.arquivos === void 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:m-0 tw:text-muted", children: AINDA_NAO_GRAVA }) : arquivos.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:m-0 tw:text-muted", children: "Nenhum anexo." }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)("ul", { className: "tw:m-0 tw:flex tw:list-none tw:flex-col tw:gap-1 tw:p-0", children: arquivos.map((arquivo) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("li", { children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "discreto", className: "tw:h-6 tw:px-1", onClick: () => aoAbrirArquivo(arquivo.id, arquivo.somenteLeitura ? "cliente" : documento.tipo), children: (arquivo.descricao || arquivo.nome) + (arquivo.somenteLeitura ? " (cliente)" : "") }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { className: "tw:text-muted", children: [
            " ",
            "· ",
            arquivo.quem,
            " · ",
            arquivo.quando
          ] })
        ] }, arquivo.id + arquivo.nome)) }),
        editavel && documento.arquivos !== void 0 && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
          "form",
          {
            className: "tw:flex tw:items-end tw:gap-2",
            onSubmit: (evento) => {
              evento.preventDefault();
              aoAnexo(novoAnexo.descricao, novoAnexo.nome);
              setNovoAnexo({ descricao: "", nome: "" });
            },
            children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Descrição do anexo", rotulo: "Descrição", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { value: novoAnexo.descricao, onChange: (evento) => setNovoAnexo({ ...novoAnexo, descricao: evento.target.value }) }) }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "Arquivo", rotulo: "Arquivo", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { value: novoAnexo.nome, onChange: (evento) => setNovoAnexo({ ...novoAnexo, nome: evento.target.value }) }) }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { type: "submit", variante: "comando", icone: "incluir", children: "Incluir anexo" })
            ]
          }
        )
      ] })
    }
  ];
  const valor = abas.some((aba) => aba.id === secao) ? secao : "parcelas";
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { "data-fx-painel-de": documento.tipo + "-" + documento.id, className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Abas, { plana: true, maiusculas: true, manterMontadas: true, rotulo: "Partes do documento", valor, aoMudar: aoSecao, abas }) });
}
function JanelaDoCrm({
  fonte,
  chave,
  aba,
  aoFechar
}) {
  const naAba = useJanelaNaAba();
  const [pilha, setPilha] = React.useState([
    { tipo: aba === "pedidos" ? "pedido" : "orcamento", id: chave }
  ]);
  function abrir(tipo, id) {
    setPilha((atual) => {
      const aberto = atual.findIndex(
        (item) => item.tipo === tipo && item.id === id
      );
      return aberto >= 0 ? atual.slice(0, aberto + 1) : [...atual, { tipo, id }];
    });
  }
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(import_jsx_runtime.Fragment, { children: pilha.map((aberto, indice) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    JanelaDoDocumento,
    {
      aberto,
      fonte,
      aoFechar: indice === 0 ? aoFechar : () => setPilha((atual) => atual.slice(0, indice)),
      aoAbrir: abrir,
      bancada: naAba && indice === pilha.length - 1 ? naAba.hospede : void 0,
      aoTrocar: (id) => setPilha(
        (atual) => atual.map((item, i) => i === indice ? { ...item, id } : item)
      )
    },
    indice + ":" + aberto.tipo + ":" + aberto.id
  )) });
}
function JanelaDaAnaliseDeOrcamento(props) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(JanelaDoCrm, { ...props, aba: "" });
}
function JanelaDaAnaliseDePedido(props) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(JanelaDoCrm, { ...props, aba: "pedidos" });
}
export {
  JanelaDaAnaliseDeOrcamento,
  JanelaDaAnaliseDePedido,
  JanelaDoCrm as default
};
