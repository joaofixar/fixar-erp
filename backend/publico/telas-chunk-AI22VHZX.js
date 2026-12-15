/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Avatar,
  AvatarFallback,
  AvatarImage
} from "./telas-chunk-WWOTWA56.js";
import {
  Icone,
  Tooltip,
  TooltipContent,
  TooltipTrigger,
  checkName,
  createParts,
  createRovingFocus,
  definePrimitive,
  direct,
  flagWhileBound,
  idPart,
  keyWhileBound,
  live,
  orientationOf,
  require_jsx_runtime
} from "./telas-chunk-MOMBW65V.js";
import {
  dev,
  selects
} from "./telas-chunk-I6QYNWBF.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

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
var SINAIS = {
  baixa: { icone: "baixa", cor: "tw:bg-success-soft tw:text-success" },
  estorno: { icone: "estorno", cor: "tw:bg-accent-soft tw:text-atencao" },
  alerta: { icone: "erro", cor: "tw:bg-danger-soft tw:text-danger" },
  inicio: { icone: "documento", cor: "tw:bg-accent-soft tw:text-accent" }
};
var DATA_DO_BANCO = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/;
function quandoLegivel(quando) {
  const partes = DATA_DO_BANCO.exec(quando);
  if (!partes) return quando;
  const [, ano, mes, dia, hora, minuto] = partes;
  return `${dia}/${mes}/${ano}` + (hora ? ` ${hora}:${minuto}` : "");
}
function PontoDoEvento({ evento, grande }) {
  if (evento.sinal) {
    const sinal = SINAIS[evento.sinal];
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:grid tw:place-items-center tw:rounded-full tw:ring-2 tw:ring-header " + sinal.cor + (grande ? " tw:size-9" : " tw:size-6"), children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Icone, { nome: sinal.icone, className: "tw:size-3.5" }) });
  }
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
            evento.quem || !evento.sinal ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(TimelineDescription, { className: "tw:font-medium", children: evento.quem || "—" }) : null,
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(TimelineTime, { dateTime: evento.quando, children: quandoLegivel(evento.quando) })
          ] })
        ]
      },
      indice + evento.quando + evento.quem + evento.texto
    );
  }) });
}

export {
  LinhaDoTempo
};
