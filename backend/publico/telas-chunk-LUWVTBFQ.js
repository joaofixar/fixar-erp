/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  FormInputs,
  ListItems,
  Placed,
  SEM_OPCOES,
  hasChild,
  learnLabels,
  usePlaceContent,
  usePlacedContent
} from "./telas-chunk-YNDGH46L.js";
import {
  controlRender,
  useFieldControl
} from "./telas-chunk-DDEUZUSL.js";
import {
  CONTROLE,
  HandleScope,
  Icone,
  SheetHeaderContext,
  comboboxApi,
  comboboxSlots,
  createAsyncOptions,
  createParts,
  cx,
  definePrimitive,
  filterAttribute,
  inSheetHeader,
  initialComboboxState,
  pointerModalAttribute,
  renderPopup,
  require_jsx_runtime,
  require_react,
  sheetHeader,
  sheetViewport,
  syncComboboxState,
  useControllerEntry,
  useHandle,
  useOwnContainer,
  usePart,
  usePopupContainer,
  usePrimitive
} from "./telas-chunk-GSELL4XN.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// node_modules/@ui-sdk/core/dist/components/combobox/combobox.js
var comboboxPrimitive = /* @__PURE__ */ definePrimitive({
  name: "combobox",
  options: {
    container: "value",
    value: "string",
    defaultValue: "string",
    onValueChange: "callback",
    query: "string",
    defaultQuery: "string",
    onQueryChange: "callback",
    open: "boolean",
    defaultOpen: "boolean",
    onOpenChange: "callback",
    onOpenChangeComplete: "callback",
    multiple: "boolean",
    maxSelected: "number",
    pendingAnnouncement: "string",
    items: "value",
    emptyItems: "value",
    filter: filterAttribute(["contains", "startsWith"], "contains"),
    itemToValue: "value",
    itemToLabel: "value",
    isItemEqualToValue: "value",
    autoHighlight: (attribute) => attribute === null ? void 0 : attribute === "always" || attribute === "selected" ? attribute : attribute !== "false",
    keepQuery: "boolean",
    allowCustomValue: "boolean",
    status: "string",
    onHighlight: "callback",
    onLoadMore: "callback",
    announcement: "value",
    loop: "boolean",
    modal: pointerModalAttribute,
    presentation: "string",
    disabled: "boolean",
    readOnly: "boolean",
    required: "boolean",
    name: "string",
    form: "string",
    controller: "value",
    dismissible: "boolean",
    onDismissAttempt: "callback"
  },
  state: initialComboboxState,
  live: ["highlighted", "labels"],
  controlled: ["open", "value", "query"],
  sync: syncComboboxState,
  api: comboboxApi,
  // An arrow function, so TypeScript infers the slot names before it checks the parts.
  slots: (slot) => comboboxSlots(slot),
  agent: {
    actions: ["setOpen", "setValue", "clear", "setQuery"],
    closed: true
  }
});
var combobox = comboboxPrimitive;

// node_modules/@ui-sdk/react/dist/combobox.js
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var parts = createParts(combobox, {
  label: "label",
  trigger: "button",
  item: "div",
  "item-indicator": "span",
  group: "div",
  "group-label": "div",
  separator: "div",
  status: "div",
  clear: "button",
  arrow: "div"
});
var ContainerContext = React.createContext(void 0);
var ChipContext = React.createContext(null);
function useCombobox() {
  return useHandle(combobox);
}
function Combobox({
  children,
  container,
  ...options
}) {
  const field = useFieldControl();
  const combobox2 = usePrimitive(combobox, {
    ...options,
    name: options.name ?? field?.name,
    disabled: options.disabled || field?.disabled
  });
  useControllerEntry(options.controller, combobox2);
  learnLabels(combobox2.api.internal, children, itemDecorations);
  const header = React.useState(null);
  const found = hasChild(children, ComboboxContent);
  const [placed, place] = usePlacedContent(!!options.items && !found);
  const own = placed || found;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(HandleScope, { handle: combobox2, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ContainerContext.Provider, { value: container, children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(SheetHeaderContext.Provider, { value: header, children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Placed, { value: place, children }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Placed, { value: null, children: options.items && !own && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ComboboxContent, {}) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(FormInputs, { handle: combobox2 })
  ] }) }) });
}
var ComboboxLabel = parts.Label;
function ComboboxInput({
  render,
  ...props
}) {
  const [header] = React.useContext(SheetHeaderContext);
  const element = {
    ...props,
    render: controlRender(useFieldControl(props), "input", render)
  };
  const input = usePart(combobox, "input", {}, element, "input");
  return input && inSheetHeader(input, header);
}
var ComboboxTrigger = parts.Trigger;
function ComboboxContent({
  side,
  align,
  sideOffset,
  alignOffset,
  collisionPadding,
  arrowPadding,
  anchor,
  keepMounted,
  container,
  render,
  children,
  ...props
}) {
  usePlaceContent();
  const combobox2 = useCombobox();
  const target = usePopupContainer(useOwnContainer(container, ContainerContext));
  const content = {
    side,
    align,
    sideOffset,
    alignOffset,
    collisionPadding,
    arrowPadding,
    anchor,
    keepMounted
  };
  const [, setHeader] = React.useContext(SheetHeaderContext);
  const body = (state) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
    sheetHeader(combobox2, setHeader),
    typeof children === "function" ? children(state) : children ?? (state.items && combobox2.state.items && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ComboboxList, {}))
  ] });
  const element = usePart(combobox2, "content", content, {
    ...props,
    children: body,
    render: sheetViewport(combobox2, render)
  });
  return element && renderPopup(element, target);
}
function ComboboxList({
  children = listItems,
  ...props
}) {
  return usePart(combobox, "list", {}, { ...props, children });
}
var listItems = (state) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ComboboxItems, { items: state.items });
var ComboboxItem = parts.Item;
var ComboboxItemIndicator = parts.ItemIndicator;
var itemDecorations = /* @__PURE__ */ new Set([ComboboxItemIndicator]);
var ComboboxGroup = parts.Group;
var ComboboxGroupLabel = parts.GroupLabel;
var ComboboxSeparator = parts.Separator;
function ComboboxEmpty({
  children,
  ...props
}) {
  const content = (state) => typeof children === "function" ? children(state) : state.empty ? children : null;
  return usePart(
    combobox,
    "empty",
    {},
    { ...props, children: content }
  );
}
var ComboboxStatus = parts.Status;
var ComboboxClear = parts.Clear;
var ComboboxArrow = parts.Arrow;
function ComboboxItems({ items }) {
  const combobox2 = useCombobox();
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    ListItems,
    {
      items,
      parts: listParts,
      keyOf: combobox2.api.internal.keyOf
    }
  );
}
var listParts = {
  Item: ComboboxItem,
  Group: ComboboxGroup,
  GroupLabel: ComboboxGroupLabel,
  Separator: ComboboxSeparator
};

// node_modules/@ui-sdk/react/dist/async-options.js
var React2 = __toESM(require_react(), 1);
function useAsyncOptions(load, options) {
  const latest = React2.useRef(load);
  React2.useLayoutEffect(() => {
    latest.current = load;
  });
  const [{ helper, immediate, initial }] = React2.useState(() => {
    const helper2 = createAsyncOptions(
      (query, context) => latest.current(query, context),
      {
        ...options,
        immediate: false
      }
    );
    return {
      helper: helper2,
      immediate: !!options?.immediate,
      initial: helper2.getState()
    };
  });
  const mounted = React2.useRef(false);
  React2.useEffect(() => {
    mounted.current = true;
    const { status, items } = helper.getState();
    if (immediate && status === "idle" && !items.length) {
      helper.reload();
    }
    return () => {
      mounted.current = false;
      queueMicrotask(() => !mounted.current && helper.cancel());
    };
  }, [helper, immediate]);
  const state = React2.useSyncExternalStore(
    helper.subscribe,
    helper.getState,
    helper.getState
  );
  return {
    ...state,
    // Until it starts, an immediate load shows as loading, so nothing says "no match" first.
    ...immediate && state === initial && { status: "loading" },
    setQuery: helper.setQuery,
    reload: helper.reload,
    loadMore: helper.loadMore
  };
}

// src/desktop/componentes/Procura.tsx
var React3 = __toESM(require_react(), 1);
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
function semAcento(texto) {
  return texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
}
function casa(item, procurado) {
  return semAcento(item.label ?? "").includes(semAcento(procurado));
}
function Procura({ aoBuscar, ...props }) {
  if (aoBuscar) return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ProcuraNaBase, { ...props, aoBuscar });
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ProcuraLocal, { ...props });
}
function ProcuraLocal({ opcoes, defaultValue, aoMudar, placeholder, semResultado, className, ...resto }) {
  const escolhiveis = opcoes.filter((opcao) => opcao.valor !== "" && opcao.rotulo.trim() !== "");
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
    Combobox,
    {
      ...resto,
      defaultValue: defaultValue || null,
      onValueChange: (valor) => {
        const id = typeof valor === "string" ? valor : "";
        aoMudar?.(id, opcoes.find((opcao) => opcao.valor === id)?.rotulo ?? "");
      },
      filter: casa,
      itemToLabel: (valor) => opcoes.find((opcao) => opcao.valor === valor)?.rotulo ?? "",
      autoHighlight: true,
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:relative tw:flex tw:min-w-0", children: [
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
            ComboboxInput,
            {
              autoComplete: "off",
              placeholder,
              className: cx(CONTROLE, "tw:pr-7 tw:data-open:border-accent", className)
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
            ComboboxTrigger,
            {
              tabIndex: -1,
              "aria-label": "Mostrar as opções",
              className: "tw:absolute tw:inset-y-0 tw:right-0 tw:grid tw:w-7 tw:place-items-center tw:text-muted tw:outline-none tw:data-disabled:opacity-55",
              children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Icone, { nome: "seta" })
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
          ComboboxContent,
          {
            sideOffset: 2,
            className: "tw:max-h-[min(var(--available-height),20rem)] tw:min-w-(--anchor-width) tw:overflow-auto tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-passo tw:text-ink tw:shadow-flutuante",
            children: [
              /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ComboboxEmpty, { className: "tw:px-2 tw:py-1 tw:text-muted", children: escolhiveis.length === 0 ? placeholder ?? SEM_OPCOES : semResultado ?? "Nenhuma opção com este texto." }),
              /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ComboboxList, { children: escolhiveis.map((opcao) => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                ComboboxItem,
                {
                  value: opcao.valor,
                  label: opcao.rotulo,
                  className: "tw:flex tw:h-campo tw:items-center tw:rounded-sm tw:px-2 tw:outline-none tw:data-highlighted:bg-accent-soft tw:data-selected:font-semibold",
                  children: opcao.rotulo
                },
                opcao.valor
              )) })
            ]
          }
        )
      ]
    }
  );
}
var NADA_CASOU = "Nada casou.";
function ProcuraNaBase({ opcoes, defaultValue, aoMudar, aoBuscar, placeholder, semResultado, className, ...resto }) {
  const consultaAnterior = React3.useRef("");
  const busca = useAsyncOptions(async (texto) => {
    if (texto.trim() === "") return [];
    const achadas = await aoBuscar(texto);
    return achadas.filter((opcao) => opcao.valor !== "" && opcao.rotulo.trim() !== "").map((opcao) => ({ value: opcao.valor, label: opcao.rotulo }));
  });
  const rotuloDe = (valor) => busca.items.find((item) => item.value === valor)?.label ?? opcoes.find((opcao) => opcao.valor === valor)?.rotulo ?? "";
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
    Combobox,
    {
      ...resto,
      items: busca.items,
      defaultValue: defaultValue || null,
      onValueChange: (valor) => {
        const id = typeof valor === "string" ? valor : "";
        aoMudar?.(id, rotuloDe(id));
      },
      filter: false,
      onQueryChange: (consulta, detalhes) => {
        if (detalhes?.composing) return;
        busca.setQuery(consulta, detalhes);
        if (consulta === "" && consultaAnterior.current !== "") aoMudar?.("");
        consultaAnterior.current = consulta;
      },
      itemToLabel: rotuloDe,
      autoHighlight: true,
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:relative tw:flex tw:min-w-0", children: [
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
            ComboboxInput,
            {
              autoComplete: "off",
              placeholder,
              className: cx(CONTROLE, "tw:pr-7 tw:data-open:border-accent", className)
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
            ComboboxTrigger,
            {
              tabIndex: -1,
              "aria-label": "Mostrar as opções",
              className: "tw:absolute tw:inset-y-0 tw:right-0 tw:grid tw:w-7 tw:place-items-center tw:text-muted tw:outline-none tw:data-disabled:opacity-55",
              children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Icone, { nome: "seta" })
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
          ComboboxContent,
          {
            sideOffset: 2,
            className: "tw:max-h-[min(var(--available-height),20rem)] tw:min-w-(--anchor-width) tw:overflow-auto tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-passo tw:text-ink tw:shadow-flutuante",
            children: [
              /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ComboboxEmpty, { className: "tw:px-2 tw:py-1 tw:text-muted", children: busca.query.trim() === "" ? placeholder ?? SEM_OPCOES : semResultado ?? NADA_CASOU }),
              /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ComboboxList, { children: busca.items.map((item) => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                ComboboxItem,
                {
                  value: item.value,
                  label: item.label,
                  className: "tw:flex tw:h-campo tw:items-center tw:rounded-sm tw:px-2 tw:outline-none tw:data-highlighted:bg-accent-soft tw:data-selected:font-semibold",
                  children: item.label
                },
                item.value
              )) })
            ]
          }
        )
      ]
    }
  );
}

export {
  Procura
};
