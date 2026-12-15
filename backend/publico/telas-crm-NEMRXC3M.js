/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  GrupoDeAbas,
  ListaDeAbas,
  PainelDeAba
} from "./telas-chunk-V45YJSHY.js";
import {
  chamarLegado,
  textoDoLegado
} from "./telas-chunk-HS33CJNY.js";
import {
  Carregando,
  Grade,
  Vazio,
  dataVencida
} from "./telas-chunk-34D73D6Y.js";
import "./telas-chunk-NBT6AEI6.js";
import "./telas-chunk-HZ2HN2F5.js";
import {
  Avatar,
  AvatarFallback,
  AvatarImage
} from "./telas-chunk-3Y5JG3MC.js";
import {
  Procura
} from "./telas-chunk-43DEE27L.js";
import {
  Janela
} from "./telas-chunk-UX2OE4FC.js";
import "./telas-chunk-XOLG7Q67.js";
import {
  Escolha
} from "./telas-chunk-RDFBY5QA.js";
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
  Tooltip,
  TooltipContent,
  TooltipTrigger,
  _enum,
  array,
  boolean,
  checkName,
  createParts,
  createRovingFocus,
  cx,
  definePrimitive,
  direct,
  flagWhileBound,
  idPart,
  keyWhileBound,
  live,
  mensagemDe,
  number,
  object,
  optional,
  orientationOf,
  require_jsx_runtime,
  require_react,
  string,
  useQuery,
  useQueryClient
} from "./telas-chunk-BTO64W3P.js";
import "./telas-chunk-7CXIVOQO.js";
import "./telas-chunk-PTGA4RXY.js";
import {
  dev,
  selects
} from "./telas-chunk-I6QYNWBF.js";
import "./telas-chunk-BXD244GH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/ven/crm.tsx
var React = __toESM(require_react(), 1);

// node_modules/@ui-sdk/core/dist/components/timeline/timeline.js
var noPositions = {};
var itemSelector = '[data-slot="timeline-item"]';
var fromOptions = (options) => ({
  orientation: orientationOf(options.orientation, "vertical"),
  feed: !!options.feed,
  busy: !!options.busy
});
var statusAttrs = (status) => ({
  "data-complete": status === "complete" ? "" : void 0,
  "data-current": status === "current" ? "" : void 0,
  "data-upcoming": status === "upcoming" ? "" : void 0
});
var pageStep = (event) => event.altKey || event.ctrlKey || event.metaKey || event.shiftKey ? void 0 : event.key === "PageDown" ? 1 : event.key === "PageUp" ? -1 : void 0;
var partId = (id, part, key) => `${id}-${part}-${idPart(key)}`;
function timelineApiBody(context) {
  const { store, options } = context;
  const roving = createRovingFocus(context, {
    slot: "item",
    key: "stop",
    orientation: () => store.get().orientation,
    loop: () => options().loop ?? true,
    preferred: (item) => item.props?.status === "current",
    onItemsChange: measure
  });
  function measure() {
    const items = roving.items();
    const keys = items.map((item) => item.key);
    context.element("root")?.style.setProperty("--timeline-count", String(keys.length));
    items.forEach(
      (item, index) => item.el.style.setProperty("--timeline-index", String(index))
    );
    const { feed } = store.get();
    store.set({
      first: keys[0] ?? null,
      last: keys[keys.length - 1] ?? null,
      positions: feed ? Object.fromEntries(keys.map((key, index) => [key, index + 1])) : noPositions,
      size: feed ? keys.length : 0
    });
  }
  function keydown(event, el) {
    if (event.defaultPrevented) {
      return;
    }
    const step = store.get().feed ? pageStep(event) : void 0;
    if (step) {
      const items = roving.items();
      const next = items[items.findIndex((item) => item.el === el) + step];
      if (next) {
        event.preventDefault();
        next.el.focus();
      }
      return;
    }
    if (event.target === el && !event.shiftKey) {
      roving.keydown(event, el);
    }
  }
  return {
    focus: (value) => roving.focus(value),
    internal: {
      roving,
      measure,
      keydown
    }
  };
}
var timelineApi = timelineApiBody;
var itemState = (state, props) => ({
  status: props.status,
  orientation: state.orientation
});
var itemPartAttrs = (state, props) => ({
  ...statusAttrs(props.status),
  "data-orientation": state.orientation
});
var insideItem = selects({
  stop: [],
  first: [],
  last: [],
  positions: [],
  size: [],
  titles: [],
  times: [],
  descriptions: [],
  bound: []
});
var itemProps = {
  value: { kind: "string", from: "item" },
  status: { kind: "string", from: "item.status" }
};
var timelinePrimitive = /* @__PURE__ */ definePrimitive({
  name: "timeline",
  options: {
    orientation: "string",
    loop: "boolean",
    feed: "boolean",
    busy: "boolean",
    controller: "value"
  },
  state: (options) => ({
    ...fromOptions(options),
    stop: null,
    first: null,
    last: null,
    positions: noPositions,
    size: 0,
    titles: [],
    times: [],
    descriptions: [],
    bound: false
  }),
  live: ["first", "last", "positions", "size", "times", "descriptions"],
  sync: fromOptions,
  api: timelineApi,
  slots: (slot) => ({
    root: slot({
      role: (state) => state.feed ? "feed" : "list",
      roles: ["list", "feed"],
      selects: selects({
        stop: [],
        first: [],
        last: [],
        positions: [],
        size: [],
        titles: [],
        times: [],
        descriptions: [],
        bound: []
      }),
      state: (state) => ({
        orientation: state.orientation,
        feed: state.feed,
        busy: state.busy
      }),
      attrs: (state) => ({
        "aria-busy": state.feed && state.busy ? "true" : void 0,
        "data-orientation": state.orientation,
        "data-busy": state.feed && state.busy ? "" : void 0
      }),
      bind(el, { api, id, store }) {
        if (dev && store.get().feed) {
          checkName(el, "Timeline", { component: "timeline", id });
        }
        api.internal.measure();
        let feed = store.get().feed;
        const unflag = flagWhileBound(store, "bound");
        const unsubscribe = store.subscribe(() => {
          if (store.get().feed !== feed) {
            feed = store.get().feed;
            queueMicrotask(api.internal.measure);
          }
        });
        if (typeof MutationObserver === "undefined") {
          return () => {
            unflag();
            unsubscribe();
          };
        }
        const observer = new MutationObserver((records) => {
          const moved = records.some(
            ({ addedNodes }) => [...addedNodes].some(
              (node) => node instanceof Element && (node.matches(itemSelector) || !!node.querySelector(itemSelector))
            )
          );
          if (moved) {
            queueMicrotask(api.internal.measure);
          }
        });
        observer.observe(el, { childList: true, subtree: true });
        return () => {
          observer.disconnect();
          unflag();
          unsubscribe();
          el.style.removeProperty("--timeline-count");
        };
      }
    }),
    item: slot({
      role: (state) => state.feed ? "article" : "listitem",
      roles: ["listitem", "article"],
      props: { value: "id", status: "string" },
      selects: selects({
        stop: ({ key }) => [key, null],
        first: ({ key }) => [key],
        last: ({ key }) => [key],
        positions: ({ key }) => [key],
        titles: ({ key }) => [key],
        times: ({ key }) => [key],
        descriptions: ({ key }) => [key]
      }),
      state: (state, { props }) => itemState(state, props),
      attrs: (state, { id, key, props, api }) => ({
        tabindex: api.internal.roving.tabIndex(state, { key, props }),
        "aria-current": props.status === "current" ? "step" : void 0,
        "aria-labelledby": !state.bound || state.titles.includes(key) ? partId(id, "title", key) : void 0,
        ...itemPartAttrs(state, props)
      }),
      // A title binding moves the name without rendering the item again.
      direct: direct(["aria-labelledby"]),
      live: live((state, { id, key }) => {
        const position = state.positions[key];
        const described = [
          state.times.includes(key) && partId(id, "time", key),
          state.descriptions.includes(key) && partId(id, "description", key)
        ].filter(Boolean);
        return {
          "aria-describedby": described.length ? described.join(" ") : void 0,
          "aria-posinset": position === void 0 ? void 0 : String(position),
          "aria-setsize": position === void 0 ? void 0 : String(state.size),
          "data-first": state.first === key ? "" : void 0,
          "data-last": state.last === key ? "" : void 0
        };
      }),
      on: {
        keydown: (event, { el, api }) => api.internal.keydown(event, el)
      },
      bind(el, part) {
        const leave = part.api.internal.roving.bind(el, part);
        return () => {
          leave();
          el.style.removeProperty("--timeline-index");
        };
      }
    }),
    marker: slot({
      props: itemProps,
      selects: insideItem,
      state: (state, { props }) => itemState(state, props),
      attrs: (state, { props }) => ({
        "aria-hidden": "true",
        ...itemPartAttrs(state, props)
      })
    }),
    connector: slot({
      props: itemProps,
      selects: insideItem,
      state: (state, { props }) => itemState(state, props),
      attrs: (state, { props }) => ({
        "aria-hidden": "true",
        ...itemPartAttrs(state, props)
      })
    }),
    time: slot({
      props: itemProps,
      selects: insideItem,
      state: (state, { props }) => itemState(state, props),
      attrs: (state, { id, key, props }) => ({
        id: partId(id, "time", key),
        ...itemPartAttrs(state, props)
      }),
      bind: (el, { key, store }) => keyWhileBound(store, "times", key)
    }),
    title: slot({
      props: itemProps,
      selects: insideItem,
      state: (state, { props }) => itemState(state, props),
      attrs: (state, { id, key, props }) => ({
        id: partId(id, "title", key),
        ...itemPartAttrs(state, props)
      }),
      bind: (el, { key, store }) => keyWhileBound(store, "titles", key)
    }),
    description: slot({
      props: itemProps,
      selects: insideItem,
      state: (state, { props }) => itemState(state, props),
      attrs: (state, { id, key, props }) => ({
        id: partId(id, "description", key),
        ...itemPartAttrs(state, props)
      }),
      bind: (el, { key, store }) => keyWhileBound(store, "descriptions", key)
    })
  })
});
var timeline = timelinePrimitive;

// node_modules/@ui-sdk/react/dist/timeline.js
var parts = createParts(timeline, {
  root: "div",
  item: "div",
  marker: "div",
  connector: "div",
  time: "time",
  title: "div",
  description: "div"
});
var Timeline = parts.Root;
var TimelineItem = parts.Item;
var TimelineMarker = parts.Marker;
var TimelineConnector = parts.Connector;
var TimelineTime = parts.Time;
var TimelineTitle = parts.Title;
var TimelineDescription = parts.Description;

// src/desktop/componentes/LinhaDoTempo.tsx
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var DATA_DO_BANCO = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/;
function quandoLegivel(quando) {
  const partes = DATA_DO_BANCO.exec(quando);
  if (!partes) return quando;
  const [, ano, mes, dia, hora, minuto] = partes;
  return `${dia}/${mes}/${ano}` + (hora ? ` ${hora}:${minuto}` : "");
}
function PontoDoEvento({ evento, grande }) {
  const ponto = /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    Avatar,
    {
      className: "tw:grid tw:place-items-center tw:overflow-hidden tw:rounded-full tw:bg-accent-soft tw:font-semibold tw:uppercase tw:text-accent tw:ring-2 tw:ring-header " + (grande ? "tw:size-9 tw:text-cromado-titulo" : "tw:size-6 tw:text-cromado-rotulo"),
      children: [
        evento.avatar ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(AvatarImage, { src: evento.avatar, alt: "", className: "tw:size-full tw:object-cover" }) : null,
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(AvatarFallback, { children: (evento.quem.trim().charAt(0) || "?").toUpperCase() })
      ]
    }
  );
  if (!evento.avatar) return ponto;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(Tooltip, { children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(TooltipTrigger, { render: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:block tw:cursor-zoom-in" }), children: ponto }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(TooltipContent, { side: "left", sideOffset: 8, className: "tw:z-50 tw:flex tw:flex-col tw:items-center tw:gap-1.5 tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:p-2 tw:shadow-flutuante", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("img", { src: evento.avatar, alt: "", className: "tw:size-32 tw:rounded-md tw:object-cover" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-cromado-rotulo tw:font-medium tw:text-ink", children: evento.quem })
    ] })
  ] });
}
function LinhaDoTempo({ eventos, rotulo = "Histórico", grande = false }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Timeline, { "aria-label": rotulo, className: "tw:flex tw:flex-col", children: eventos.map((evento, indice) => {
    const ultimo = indice === eventos.length - 1;
    return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
      TimelineItem,
      {
        className: (grande ? "tw:relative tw:grid tw:grid-cols-[2.25rem_1fr] tw:gap-x-3 tw:rounded-md" : "tw:relative tw:grid tw:grid-cols-[1.5rem_1fr] tw:gap-x-2 tw:rounded-md") + " tw:outline-none tw:focus-visible:ring-2 tw:focus-visible:ring-accent" + (ultimo ? "" : grande ? " tw:pb-4" : " tw:pb-3"),
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(TimelineMarker, { className: "tw:relative tw:z-10 tw:row-span-2 tw:pt-px", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(PontoDoEvento, { evento, grande }) }),
          !ultimo && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(TimelineConnector, { className: "tw:absolute tw:bottom-1 tw:w-px tw:-translate-x-1/2 tw:bg-line " + (grande ? "tw:top-10 tw:left-[1.125rem]" : "tw:top-7 tw:left-3") }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(TimelineTitle, { className: "tw:col-start-2 tw:leading-snug", children: evento.texto }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:col-start-2 tw:flex tw:flex-wrap tw:items-baseline tw:gap-x-1.5 tw:text-cromado-rotulo tw:text-muted", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(TimelineDescription, { className: "tw:font-medium", children: evento.quem || "—" }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(TimelineTime, { dateTime: evento.quando, children: quandoLegivel(evento.quando) })
          ] })
        ]
      },
      indice + evento.quando + evento.quem + evento.texto
    );
  }) });
}

// src/desktop/livres/ven/alcada-legado.ts
var PERGUNTA = /^A libera[çc][ãa]o deste or[çc]amento exige maior al[çc]ada, pedir libera[çc][ãa]o\?\s*/i;
async function conferirAlcadaDoOrcamento(id) {
  const r = await chamarLegado(
    "/ven/ven001/form_func-ajax/",
    "verificaAlcadaNovo",
    { T003_Id: id, gerarPedido: "1" },
    "conferir a alçada"
  );
  if (r.code === true) return { tipo: "dentro" };
  if (r.code === false) return { tipo: "fora", motivo: soOMotivo(textoDoLegado(r.data).replace(PERGUNTA, "")) };
  return { tipo: "nada" };
}
function soOMotivo(texto) {
  const linhas = texto.split("\n").map((linha) => linha.trim()).filter((linha) => linha !== "");
  let saida = [];
  let achouMotivo = false;
  for (const linha of linhas) {
    if (/^REGRAS\b/i.test(linha)) break;
    if (!achouMotivo && /^Motivo\b/i.test(linha)) {
      achouMotivo = true;
      saida = [];
    }
    saida.push(linha);
  }
  return saida.join("\n").trim();
}

// src/desktop/livres/ven/aliquotas-legado.ts
var ROTAS = {
  orcamento: { caminho: "/ven/ven001/form_func-ajax/", chave: "T003_Id" },
  pedido: { caminho: "/ven/ven002/form_func-ajax/", chave: "T005_Id" }
};
var VOLTAS = 200;
async function atualizarAliquotas(tipo, id) {
  const rota = ROTAS[tipo];
  for (let volta = 0; volta < VOLTAS; volta++) {
    const r = await chamarLegado(
      rota.caminho,
      "atualizarAliquota",
      {
        [rota.chave]: id,
        inicio: volta === 0 ? "1" : "0",
        // O legado faz get_object_vars(json_decode(opcoes)): sem objeto, o PHP 8 para com erro.
        opcoes: "{}",
        extra: ""
      },
      "atualizar as alíquotas"
    );
    if (r.code === false) {
      return textoDoLegado(r.data) || textoDoLegado(r.erros) || "Não foi possível atualizar as alíquotas.";
    }
    if (Number(r.concluido) === 1) {
      return Number(r.erro) > 0 ? textoDoLegado(r.erros) || "Alguns itens ficaram sem alíquotas." : null;
    }
  }
  return "A atualização das alíquotas não terminou.";
}

// src/desktop/livres/ven/faturar-legado.ts
function chamar(acao, parametros) {
  return chamarLegado("/ven/ven002/form_func-ajax/", acao, parametros, "liberar o pedido");
}
async function conferirAlcada(pedido) {
  const r = await chamar("verificaAlcadaNovo", { T005_Id: pedido, acao: "faturar" });
  if (r.code === true) return { tipo: "liberado" };
  if (r.code === "erro") return { tipo: "erro", texto: textoDoLegado(r.data) };
  return { tipo: "analise", codigo: String(r.code), texto: textoDoLegado(r.data) };
}
async function faturar(pedido) {
  const r = await chamar("faturarPedido", { T005_Id: pedido });
  return { ok: r.code === true, texto: textoDoLegado(r.data) };
}
async function desistir(pedido) {
  await chamar("abortouFaturarPedido", { T005_Id: pedido });
}
async function pedirAnalise(pedido, codigo) {
  const r = await chamar("enviarParaAnalise", { T005_Id: pedido, alcadaUpdate: codigo, acao: "faturar" });
  return { ok: r.code === true, texto: textoDoLegado(r.data) };
}
async function conferirNFe(pedido) {
  const r = await chamar("validarCamposNFe", { T005_Id: pedido });
  return { ok: r.code === true, texto: textoDoLegado(r.data) };
}

// src/desktop/livres/ven/crm.tsx
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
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
var FORA_DA_ALCADA = "Este orçamento está fora da alçada. Peça aprovação antes de gerar o pedido.";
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("span", { className: "tw:inline-flex tw:items-center tw:gap-1.5 tw:rounded-full tw:border tw:border-line tw:bg-paper tw:px-2 tw:py-0.5", children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { "aria-hidden": true, className: cor, children: "●" }),
    children
  ] });
}
function Leitura({
  rotulo,
  valor,
  span,
  vencida
}) {
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: rotulo, rotulo, className: span, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:grid tw:shrink-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5", children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "Cliente",
        valor: documento.cliente,
        span: "tw:col-span-5"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "CNPJ/CPF",
        valor: documento.documentoCliente,
        span: "tw:col-span-3"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "Lista de preço",
        valor: documento.listaPreco,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "Vendedor",
        valor: documento.vendedor,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "Emissão",
        valor: documento.emissao,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "Validade",
        valor: documento.validade,
        span: "tw:col-span-2",
        vencida: emAberto(documento) && dataVencida(documento.validade)
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "Ordem de compra",
        valor: documento.ordemCompra,
        span: "tw:col-span-4"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "tw:shrink-0 tw:rounded-md tw:border tw:border-line tw:bg-header tw:p-2", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:grid tw:grid-cols-[minmax(0,1fr)_96px_80px_112px_112px_auto] tw:items-end tw:gap-2", children: [
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Produto", rotulo: "Produto", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Entrada, { disabled: true, placeholder: "Código ou descrição" }) }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Quantidade", rotulo: "Quantidade", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Entrada, { disabled: true }) }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Desc", rotulo: "Desc. %", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Entrada, { disabled: true }) }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Preço venda", rotulo: "Preço venda", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Entrada, { disabled: true }) }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Total do item", rotulo: "Total", desabilitado: true, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Entrada, { disabled: true, value: "—" }) }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { disabled: true, motivo, children: "Incluir" })
    ] }) });
  }
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
    "form",
    {
      className: "tw:shrink-0 tw:rounded-md tw:border tw:border-line tw:bg-header tw:p-2",
      onSubmit: (evento) => {
        evento.preventDefault();
        aoEnviar();
      },
      children: /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:grid tw:grid-cols-[minmax(0,1fr)_96px_80px_112px_112px_auto] tw:items-end tw:gap-2", children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { ref: produtoRef, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Produto", rotulo: "Produto", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Quantidade", rotulo: "Quantidade", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Entrada,
          {
            value: item.quantidade,
            onChange: (evento) => aoMudar({ ...item, quantidade: evento.target.value })
          }
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Desc", rotulo: "Desc. %", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Entrada,
          {
            value: item.desconto,
            onChange: (evento) => aoMudar({ ...item, desconto: evento.target.value })
          }
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Preço venda", rotulo: "Preço venda", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Entrada,
          {
            value: item.preco,
            onChange: (evento) => aoMudar({ ...item, preco: evento.target.value })
          }
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Total do item", rotulo: "Total", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Entrada, { readOnly: true, value: totalDoItem(item.quantidade, item.preco) }) }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { type: "submit", children: item.id ? "Alterar" : "Incluir" })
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
    "section",
    {
      "aria-label": titulo,
      className: cx("tw:flex tw:flex-col tw:gap-1.5", className),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:flex tw:shrink-0 tw:items-center tw:justify-between tw:gap-2", children: [
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("h3", { className: "tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: titulo }),
          acao
        ] }),
        children
      ]
    }
  );
}
function Totais({ totais }) {
  const linha = (rotulo, valor) => /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:flex tw:items-baseline tw:justify-between tw:gap-2", children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("dt", { className: "tw:text-muted", children: rotulo }),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("dd", { className: "tw:tabular-nums", children: valor || "—" })
  ] });
  const desconto = totais.descontoPercentual ? totais.desconto + " (" + totais.descontoPercentual + "%)" : totais.desconto;
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("dl", { className: "tw:flex tw:flex-col tw:gap-1", children: [
    linha("Tabela", totais.tabela),
    linha("Desconto", desconto),
    linha("Produtos", totais.produtos),
    linha("Frete", totais.frete),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "tw:my-0.5 tw:border-t tw:border-line" }),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:flex tw:items-baseline tw:justify-between tw:gap-2 tw:font-semibold", children: [
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("dt", { children: "Total" }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("dd", { className: "tw:tabular-nums", children: totais.total || "—" })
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
    "aside",
    {
      "aria-label": "Resumo do documento",
      className: "tw:flex tw:min-h-0 tw:w-75 tw:shrink-0 tw:flex-col tw:gap-4 tw:overflow-hidden tw:rounded-lg tw:border tw:border-line tw:bg-header tw:p-2.5",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-1.5", children: [
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Etiqueta, { cor: corDoStatus(documento), children: documento.status || "—" }),
          documento.aprovacao !== "" && /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(Etiqueta, { cor: corDaAprovacao(documento.aprovacao), children: [
            "Aprovação: ",
            documento.aprovacao
          ] })
        ] }),
        (dentroDaAlcada || notaDaAlcada) && /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(Secao, { titulo: "Alçada", className: "tw:shrink-0", children: [
          dentroDaAlcada && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("p", { className: "tw:text-success", children: "Dentro da Alçada." }),
          notaDaAlcada && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
            "p",
            {
              className: "tw:whitespace-pre-line " + (documento.aprovacao === "" ? "tw:text-danger" : corDaAprovacao(documento.aprovacao)),
              children: documento.alcada
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Secao, { titulo: "Totais", className: "tw:shrink-0", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Totais, { totais: documento.totais }) }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Secao, { titulo: "Documentos ligados", className: "tw:shrink-0", children: documento.vinculos.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("p", { className: "tw:text-muted", children: documento.tipo === "orcamento" ? "Nenhum Pedido gerado." : "Sem Orçamento de origem." }) : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "tw:flex tw:flex-col tw:items-start tw:gap-1", children: documento.vinculos.map((vinculo) => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Botao,
          {
            onClick: () => aoAbrir(vinculo.tipo, vinculo.id),
            children: vinculo.rotulo
          },
          vinculo.tipo + vinculo.id
        )) }) }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Secao,
          {
            titulo: "Histórico",
            className: "tw:min-h-0 tw:flex-1",
            acao: eventos.length > 0 && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
              Botao,
              {
                variante: "discreto",
                "aria-label": "Ver o histórico inteiro",
                title: "Ver o histórico inteiro",
                className: "tw:h-6 tw:px-1",
                onClick: () => setHistoricoAberto(true),
                children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Icone, { nome: "expandir" })
              }
            ),
            children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "tw:min-h-0 tw:flex-1 tw:overflow-auto", children: eventos.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("p", { className: "tw:text-muted", children: "Nada registrado ainda." }) : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(LinhaDoTempo, { eventos }) })
          }
        ),
        historicoAberto && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Janela,
          {
            aberta: true,
            acima: true,
            titulo: "Histórico do " + documento.titulo,
            largura: 560,
            aoFechar: () => setHistoricoAberto(false),
            rodape: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { autoFocus: true, onClick: () => setHistoricoAberto(false), children: "Fechar" }),
            children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:grid tw:min-w-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5", children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { "data-fx-campo": "fretePorConta", className: "tw:col-span-8", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Campo,
      {
        nome: "Frete por conta",
        rotulo: "Por conta de quem",
        desabilitado: !editavel,
        erro: erros.fretePorConta,
        children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { "data-fx-campo": "frete", className: "tw:col-span-4", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Campo,
      {
        nome: "Valor do frete",
        rotulo: "Valor",
        desabilitado: !freteAberto,
        erro: erros.frete,
        children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Campo,
      {
        nome: "Transportadora",
        rotulo: "Transportadora",
        desabilitado: !freteAberto,
        className: "tw:col-span-6",
        children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Campo,
      {
        nome: "Tipo de transporte",
        rotulo: "Tipo",
        desabilitado: !freteAberto,
        className: "tw:col-span-6",
        children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-3", children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:grid tw:shrink-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5", children: [
      documento.condicoes.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("p", { className: "tw:col-span-6 tw:text-muted", children: "Não há condição para este valor." }) : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
        Campo,
        {
          nome: "Condição de pagamento",
          rotulo: "Condição de pagamento",
          desabilitado: !editavel,
          className: "tw:col-span-6",
          children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
        Campo,
        {
          nome: "Portador",
          rotulo: "Portador",
          className: "tw:col-span-6",
          desabilitado: !editavel || documento.portadorSomenteLeitura === true,
          descricao: documento.portadorSomenteLeitura ? "O portador do cliente não se troca nesta alçada." : void 0,
          children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-1", children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
        vazio: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Vazio,
          {
            titulo: emPrevia ? "A condição não gera parcelas." : "Nenhuma parcela gravada."
          }
        )
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
      "div",
      {
        role: "status",
        className: "tw:flex tw:h-6 tw:shrink-0 tw:items-center tw:gap-3 tw:text-cromado-rotulo tw:text-muted",
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
            "span",
            {
              className: cx(emPrevia && previa.erro !== "" && "tw:text-danger"),
              children: nota
            }
          ),
          prazoMedio !== "" && /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("span", { className: "tw:ms-auto", children: [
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:flex tw:h-6 tw:shrink-0 tw:items-center tw:gap-3 tw:text-cromado-rotulo tw:text-muted", children: [
    atalhos && /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("span", { children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Tecla, { atalho: "Enter" }),
        " altera a linha"
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("span", { children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Tecla, { atalho: "Del" }),
        " remove"
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("span", { children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Tecla, { atalho: "Ins" }),
        " novo item"
      ] })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:ms-auto", children: conta }),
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
  aoTrocar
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
  const [alcadaAoVivo, setAlcadaAoVivo] = React.useState({
    tipo: "nada"
  });
  const conferirAoVivo = dados && dados.tipo === "orcamento" && dados.id !== "" && dados.status === "Pendente" && dados.somenteLeitura !== true && dados.gravar?.permitido === true;
  const pesoDaAlcada = dados ? [
    dados.id,
    dados.totais.total,
    dados.totais.desconto,
    dados.prazoMedio,
    dados.itens.length
  ].join("|") : "";
  React.useEffect(() => {
    if (!conferirAoVivo || !dados) {
      setAlcadaAoVivo({ tipo: "nada" });
      return;
    }
    let valendo = true;
    conferirAlcadaDoOrcamento(dados.id).then((resposta) => valendo && setAlcadaAoVivo(resposta)).catch(() => valendo && setAlcadaAoVivo({ tipo: "nada" }));
    return () => {
      valendo = false;
    };
  }, [conferirAoVivo, pesoDaAlcada]);
  const comAlcada = dados && dados.aprovacao === "" && alcadaAoVivo.tipo !== "nada" ? {
    ...dados,
    aprovacao: alcadaAoVivo.tipo === "dentro" ? "Não exige" : "Exige aprovação",
    alcada: alcadaAoVivo.tipo === "fora" ? alcadaAoVivo.motivo || "Fora da alçada." : ""
  } : dados;
  const foraDaAlcada = alcadaAoVivo.tipo === "fora";
  const [erros, setErros] = React.useState({});
  const [secao, setSecao] = React.useState("itens");
  const [foco, setFoco] = React.useState(
    null
  );
  const [anexos, setAnexos] = React.useState(false);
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
        const falha = await atualizarAliquotas(dadosPost.tipo, chave).catch(
          (erro) => mensagemDe(erro)
        );
        if (falha !== null)
          setAviso({
            tom: "erro",
            texto: (texto ? texto + "\n\n" : "") + "Alíquotas: " + falha
          });
        else {
          const parcelas = await fonte.comando("recalcularParcelas", chave, { tipo: dadosPost.tipo }).catch(
            (erro) => ({
              ok: false,
              geral: mensagemDe(erro)
            })
          );
          if (!parcelas.ok)
            setAviso({ tom: "erro", texto: "Parcelas: " + textoDo(parcelas) });
        }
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
    const alcada = await passo(() => conferirAlcadaDoOrcamento(dados.id));
    if (alcada === null) return;
    if (alcada.tipo === "fora") {
      setAviso({
        tom: "erro",
        texto: "O orçamento saiu da alçada aprovada. Peça aprovação de novo." + (alcada.motivo ? "\n\n" + alcada.motivo : "")
      });
      await atualizar();
      return;
    }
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
  async function liberar() {
    if (!dados || dados.tipo !== "pedido") return;
    const id = dados.id;
    setAviso({ tom: "erro", texto: "" });
    const nfe = await passo(() => conferirNFe(id));
    if (!nfe) return;
    if (!nfe.ok) {
      setAviso({ tom: "erro", texto: nfe.texto });
      setPergunta({
        texto: "A NF-e tem alertas de validação. Continuar mesmo assim?",
        sim: "Continuar",
        aoSim: () => void conferirLiberacao(id)
      });
      return;
    }
    await conferirLiberacao(id);
  }
  async function conferirLiberacao(id) {
    const alcada = await passo(() => conferirAlcada(id));
    if (!alcada) return;
    if (alcada.tipo === "erro") {
      setAviso({ tom: "erro", texto: alcada.texto });
      return;
    }
    if (alcada.tipo === "analise") {
      setPergunta({
        texto: alcada.texto,
        sim: "Pedir liberação",
        aoSim: () => void analisar(id, alcada.codigo)
      });
      return;
    }
    setPergunta({
      texto: "Liberar o pedido " + id + " para a expedição?",
      sim: "Liberar",
      aoSim: () => void efetivar(id),
      aoNao: () => void desistir(id).catch(() => void 0)
    });
  }
  async function analisar(id, codigo) {
    const resposta = await passo(() => pedirAnalise(id, codigo));
    if (!resposta) return;
    setAviso({ tom: resposta.ok ? "info" : "erro", texto: resposta.texto });
    await atualizar();
  }
  async function efetivar(id) {
    const faturado = await passo(() => faturar(id));
    if (!faturado) return;
    if (!faturado.ok) {
      setAviso({ tom: "erro", texto: faturado.texto });
      await atualizar();
      return;
    }
    await separar(faturado.texto);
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
    Janela,
    {
      aberta: true,
      titulo,
      largura: 1200,
      alta: true,
      suja,
      aoFechar,
      rodape: pergunta ? /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:mr-auto tw:font-medium tw:whitespace-pre-line tw:text-atencao", children: pergunta.texto }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Botao,
          {
            onClick: () => {
              pergunta.aoNao?.();
              setPergunta(null);
            },
            children: "Não"
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
      ] }) : /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Botao,
          {
            className: "tw:mr-auto",
            disabled: !doServidor,
            motivo: doServidor ? void 0 : AINDA_NAO_GRAVA,
            onClick: () => setAnexos((atual) => !atual),
            children: "Anexos " + (dados?.anexos ?? 0)
          }
        ),
        dados?.aprovar && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Botao,
          {
            disabled: !dados.aprovar.permitido || enviando,
            motivo: enviando ? "Enviando…" : dados.aprovar.motivo,
            onClick: () => void comando("aprovar", { tipo: "orcamento" }),
            children: enviando ? "Enviando…" : "Pedir aprovação"
          }
        ),
        aberto.tipo === "orcamento" && dados?.somenteLeitura !== true && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Botao,
          {
            disabled: dados?.gerar?.permitido !== true || foraDaAlcada || enviando,
            motivo: enviando ? "Gerando o pedido…" : foraDaAlcada ? FORA_DA_ALCADA : dados?.gerar?.motivo ?? AINDA_NAO_GRAVA,
            onClick: () => void gerarPedido(),
            children: enviando ? "Gerando o pedido…" : "Gerar Pedido"
          }
        ),
        dados?.separar && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Botao,
          {
            disabled: !dados.separar.permitido || enviando || suja,
            motivo: suja ? "Grave as alterações antes." : dados.separar.motivo,
            onClick: () => void separar(),
            children: "Enviar para separação"
          }
        ),
        dados?.liberar && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Botao,
          {
            disabled: !dados.liberar.permitido || enviando || suja,
            motivo: enviando ? "Liberando…" : suja ? "Grave as alterações antes de liberar." : dados.liberar.motivo,
            onClick: () => void liberar(),
            children: "Liberar para Expedição"
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Botao,
          {
            onClick: aoFechar,
            variante: dados?.somenteLeitura === true ? "primario" : void 0,
            children: "Fechar"
          }
        ),
        dados?.somenteLeitura !== true && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
      children: documento.error ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Aviso, { tom: "erro", children: mensagemDe(documento.error) }) : dados && campos ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
        Corpo,
        {
          documento: comAlcada ?? dados,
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
          }
        }
      ) : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Carregando, {})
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
  previa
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
    "div",
    {
      ref: raiz,
      "data-fx-documento": documento.tipo + "-" + (documento.id || "novo"),
      className: "tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-3 tw:overflow-hidden",
      children: [
        aviso.texto !== "" && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Aviso, { tom: aviso.tom, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:whitespace-pre-line", children: aviso.texto }) }),
        anexos && /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
          "section",
          {
            "aria-label": "Anexos",
            className: "tw:flex tw:shrink-0 tw:flex-col tw:gap-2 tw:rounded-md tw:border tw:border-line tw:p-2",
            children: [
              (documento.arquivos ?? []).length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("p", { className: "tw:text-muted", children: "Nenhum anexo." }) : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("ul", { className: "tw:flex tw:list-none tw:flex-col tw:gap-1 tw:p-0", children: (documento.arquivos ?? []).map((arquivo) => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("li", { children: /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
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
                    /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("span", { className: "tw:text-muted", children: [
                      " ",
                      "· ",
                      arquivo.quem,
                      " · ",
                      arquivo.quando
                    ] })
                  ]
                }
              ) }, arquivo.id + arquivo.nome)) }),
              editavel && /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
                "form",
                {
                  className: "tw:flex tw:items-end tw:gap-2",
                  onSubmit: (evento) => {
                    evento.preventDefault();
                    aoAnexo(novoAnexo.descricao, novoAnexo.nome);
                    setNovoAnexo({ descricao: "", nome: "" });
                  },
                  children: [
                    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Descrição do anexo", rotulo: "Descrição", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                      Entrada,
                      {
                        value: novoAnexo.descricao,
                        onChange: (evento) => setNovoAnexo({
                          ...novoAnexo,
                          descricao: evento.target.value
                        })
                      }
                    ) }),
                    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Arquivo", rotulo: "Arquivo", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                      Entrada,
                      {
                        value: novoAnexo.nome,
                        onChange: (evento) => setNovoAnexo({ ...novoAnexo, nome: evento.target.value })
                      }
                    ) }),
                    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { type: "submit", children: "Incluir anexo" })
                  ]
                }
              )
            ]
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:gap-3", children: [
          /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
            GrupoDeAbas,
            {
              valor: secao,
              aoMudar: aoSecao,
              className: "tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col",
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
                /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                  PainelDeAba,
                  {
                    id: "itens",
                    manterMontada: true,
                    className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-3 tw:overflow-hidden tw:pt-3",
                    children: /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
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
                          editavel ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                            CabecalhoEditavel,
                            {
                              documento,
                              campos,
                              aoMudar: aoCampos,
                              aoBuscarCliente
                            }
                          ) : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Cabecalho, { documento }),
                          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                            Campo,
                            {
                              nome: "Observação",
                              rotulo: "Observação",
                              desabilitado: !editavel,
                              className: "tw:shrink-0",
                              children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                                AreaDeTexto,
                                {
                                  disabled: !editavel,
                                  value: campos.observacao,
                                  onChange: (evento) => aoCampos({ ...campos, observacao: evento.target.value })
                                }
                              )
                            }
                          ),
                          documento.somenteLeitura !== true && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
                          /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-1", children: [
                            /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
                                vazio: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Vazio, { titulo: "Nenhum item" })
                              }
                            ),
                            /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                              AjudaDosItens,
                              {
                                quantidade: documento.itens.length,
                                atalhos: documento.somenteLeitura !== true,
                                children: confirma && /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
                                  /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:text-success", children: confirmados.size + " de " + documento.itens.length + " confirmados" }),
                                  /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                                    Botao,
                                    {
                                      disabled: marcados.size === 0 || enviando,
                                      motivo: marcados.size === 0 ? "Marque os itens na grade." : void 0,
                                      onClick: () => aoConfirmar("N"),
                                      children: "Tirar confirmação"
                                    }
                                  ),
                                  /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
                /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                  PainelDeAba,
                  {
                    id: "frete",
                    manterMontada: true,
                    className: "tw:min-h-0 tw:flex-1 tw:overflow-auto tw:pt-3",
                    children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
                /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                  PainelDeAba,
                  {
                    id: "parcelas",
                    manterMontada: true,
                    className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:pt-3",
                    children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Resumo, { documento, aoAbrir })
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:grid tw:shrink-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5", children: [
    pedido ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "Cliente",
        valor: documento.cliente,
        span: "tw:col-span-5"
      }
    ) : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Cliente", rotulo: "Cliente", className: "tw:col-span-5", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "CNPJ/CPF",
        valor: documento.documentoCliente,
        span: "tw:col-span-3"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "Lista de preço",
        valor: documento.listaPreco,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "Vendedor",
        valor: documento.vendedor,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Leitura,
      {
        rotulo: "Emissão",
        valor: documento.emissao,
        span: "tw:col-span-2"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Validade", rotulo: "Validade", className: "tw:col-span-2", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Entrada,
      {
        value: campos.validade,
        className: emAberto(documento) && dataVencida(campos.validade) ? CLASSE_VENCIDA : void 0,
        title: emAberto(documento) && dataVencida(campos.validade) ? "Validade vencida." : void 0,
        onChange: (evento) => aoMudar({ ...campos, validade: evento.target.value })
      }
    ) }),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: "Destino", rotulo: "Destino", className: "tw:col-span-3", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Escolha,
      {
        opcoes: documento.destinos ?? [],
        defaultValue: campos.destino,
        placeholder: "Padrão do cliente",
        aoMudar: (valor) => aoMudar({ ...campos, destino: valor })
      },
      documento.tipo + documento.id + ":" + (documento.destino ?? "")
    ) }),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Campo,
      {
        nome: "Ordem de compra",
        rotulo: "Ordem de compra",
        className: "tw:col-span-3",
        children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Entrada,
          {
            value: campos.ordemCompra,
            onChange: (evento) => aoMudar({ ...campos, ordemCompra: evento.target.value })
          }
        )
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Campo,
      {
        nome: "Prazo de entrega",
        rotulo: "Prazo de entrega",
        className: "tw:col-span-2",
        children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
function JanelaDoCrm({
  fonte,
  chave,
  aba,
  aoFechar
}) {
  const [pilha, setPilha] = React.useState([
    { tipo: aba === "pedidos" ? "pedido" : "orcamento", id: chave }
  ]);
  function abrir(tipo, id) {
    setPilha((atual) => {
      const topo = atual[atual.length - 1];
      return topo?.tipo === tipo && topo.id === id ? atual : [...atual, { tipo, id }];
    });
  }
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(import_jsx_runtime2.Fragment, { children: pilha.map((aberto, indice) => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
    JanelaDoDocumento,
    {
      aberto,
      fonte,
      aoFechar: indice === 0 ? aoFechar : () => setPilha((atual) => atual.slice(0, indice)),
      aoAbrir: abrir,
      aoTrocar: (id) => setPilha(
        (atual) => atual.map((item, i) => i === indice ? { ...item, id } : item)
      )
    },
    indice + ":" + aberto.tipo + ":" + aberto.id
  )) });
}
function JanelaDaAnaliseDeOrcamento(props) {
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(JanelaDoCrm, { ...props, aba: "" });
}
function JanelaDaAnaliseDePedido(props) {
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(JanelaDoCrm, { ...props, aba: "pedidos" });
}
export {
  JanelaDaAnaliseDeOrcamento,
  JanelaDaAnaliseDePedido,
  JanelaDoCrm as default
};
