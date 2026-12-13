/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  measureViewportEarly,
  trackKeyboard
} from "./telas-chunk-XOLG7Q67.js";
import {
  Botao,
  CONTROLE,
  Connected,
  FormInputs,
  HandleScope,
  Icone,
  ListItems,
  LugarDosAtalhosProvider,
  Placed,
  SEM_OPCOES,
  SheetHeaderContext,
  activeElement,
  alertDialogPreset,
  announcePending,
  ariaKeyshortcuts,
  bindPartShortcut,
  bindPopupContent,
  bindTrigger,
  changeSource,
  checkName,
  comboboxApi,
  comboboxSlots,
  controlRender,
  createAsyncOptions,
  createParts,
  createPopup,
  cx,
  definePrimitive,
  dialogPreset,
  disabledTriggerAttrs,
  elements,
  filterAttribute,
  hasChild,
  inSheetHeader,
  initialApple,
  initialComboboxState,
  isDismissal,
  isTabbable,
  learnLabels,
  log,
  measureScrollerEarly,
  modalAttribute,
  openAttrs,
  pointerModalAttribute,
  popupContentAttrs,
  popupDescription,
  popupTitle,
  popupTrigger,
  popupTriggerAttrs,
  popupViewport,
  registerPopupElement,
  renderElement,
  renderPopup,
  require_jsx_runtime,
  require_react,
  runAction,
  settleFlag,
  sheetHeader,
  sheetViewport,
  shortcutOf,
  shortcutSlot,
  styleReset,
  syncComboboxState,
  trackInput,
  useControllerEntry,
  useFieldControl,
  useHandle,
  useLugarDosAtalhos,
  useNearest,
  useOwnContainer,
  usePart,
  usePlaceContent,
  usePlacedContent,
  usePopupContainer,
  usePrimitive
} from "./telas-chunk-V7XPAD6M.js";
import {
  isBrowser
} from "./telas-chunk-PTGA4RXY.js";
import {
  awake,
  dev,
  firstAsleep,
  nextAsleep,
  onProps,
  propsAsleep,
  warn
} from "./telas-chunk-I6QYNWBF.js";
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

// node_modules/@ui-sdk/core/dist/components/dialog/dialog-api.js
var dialogLayers = /* @__PURE__ */ new WeakMap();
var contents = /* @__PURE__ */ new WeakSet();
function ownsKey(el, event) {
  for (let node = event.target; node; node = node.parentElement) {
    if (contents.has(node)) {
      return node === el;
    }
  }
  return false;
}
var closesWhilePending = ["imperative", "action", "parent-close"];
function dialogRefusal(reason, policy) {
  const dismissal = isDismissal(reason);
  const refused = policy.pending && !closesWhilePending.includes(reason) || dismissal && (!policy.dismissible || reason === "outside-press" && !policy.outsidePress);
  if (!refused) {
    return void 0;
  }
  return dismissal && !(reason === "outside-press" && policy.beside) ? "attempt" : "silent";
}
function resolveElements(list) {
  if (!list || !isBrowser) {
    return [];
  }
  if (typeof list === "function") {
    return list();
  }
  return list.flatMap(
    (item) => typeof item === "string" ? Array.from(document.querySelectorAll(item)) : [item]
  );
}
function dialogApiBody(context, alert, extra = {}) {
  const { store, element } = context;
  const options = context.options;
  announcePending(context, () => store.get().pending !== null);
  const modal = () => store.get().modal;
  let session = 0;
  const closesOnOutsidePress = () => !alert && (options().closeOnOutsidePress ?? modal() !== false);
  let parent;
  const children = /* @__PURE__ */ new Set();
  function restack() {
    const stack = children.size ? Math.max(...[...children].map((child) => child.stack() + 1)) : 0;
    if (stack === store.get().stack) {
      return;
    }
    store.set({ stack });
    parent?.add(nesting);
  }
  const nesting = {
    close: (reason) => control.hide({ reason }),
    stack: () => store.get().stack,
    add(child) {
      children.add(child);
      restack();
    },
    remove(child) {
      children.delete(child);
      restack();
    }
  };
  const popup = createPopup(
    context,
    {
      // A modal dialog wraps Tab, pauses the page's shortcuts and blocks the
      // page, its trigger included. A non-modal one is part of the page, and
      // focus leaving doesn't close it. Either stays open whatever has focus.
      preset: extra.preset ?? alertDialogPreset,
      role: alert ? "alertdialog" : "dialog",
      rules: (core) => ({
        persistent: () => resolveElements(options().persistentElements),
        // A non-modal dialog closes on Escape only while focus is inside it.
        takesEscape: () => modal() !== false || !!core.popup.element()?.contains(activeElement()),
        onEscape(event) {
          core.control.hide({ reason: "escape-key", event });
        },
        onShow(layer) {
          dialogLayers.set(layer, nesting);
          parent = void 0;
          for (let up = layer.parent; up && !parent; up = up.parent) {
            parent = dialogLayers.get(up);
          }
          parent?.add(nesting);
          store.set({ nested: !!parent });
          const cleanup = extra.onShow?.(layer);
          return () => {
            cleanup?.();
            dialogLayers.delete(layer);
          };
        },
        onOpenChange(open) {
          extra.onOpenChange?.(open);
          if (open) {
            if (isBrowser) {
              const doc = core.triggerElement()?.ownerDocument ?? document;
              if (modal() === true) {
                measureScrollerEarly(doc);
              }
              measureViewportEarly(doc.defaultView);
            }
            return;
          }
          session++;
          store.set({ pending: null });
          for (const child of [...children]) {
            child.close("parent-close");
          }
          parent?.remove(nesting);
          parent = void 0;
        },
        // Close parts' errors are from the last time it was open.
        open(_, open) {
          store.set({ errors: {} });
          open();
        },
        // How Dialog refuses a close, before any rule hears it.
        refusal: (reason) => dialogRefusal(reason, {
          dismissible: options().dismissible !== false,
          outsidePress: closesOnOutsidePress(),
          pending: store.get().pending !== null,
          beside: modal() !== true && !alert
        }),
        refused: (reason) => extra.onRefuse?.(reason),
        dismiss(reason, details) {
          if (!extra.intercept?.(reason, details.event)) {
            core.control.hide({ reason, ...details });
          }
        },
        // `"auto"` focuses an autofocused element first, and an alert dialog its
        // least destructive action, before the first focusable element.
        preferredFocus() {
          const content = core.popup.element();
          const auto = content?.querySelector(
            "[autofocus], [data-autofocus]"
          );
          if (auto && isTabbable(auto)) {
            return auto;
          }
          if (alert) {
            return elements(context, "close").find(({ el }) => isTabbable(el))?.el;
          }
        },
        bind: extra.bind
      })
    }
  );
  const { control } = popup.internal;
  function closePress(key, props, event) {
    if (!store.get().open || store.get().pending !== null) {
      return;
    }
    const action = props.action;
    if (!action) {
      return control.hide({
        reason: "close-press",
        event,
        returnValue: props.value
      });
    }
    const { [key]: _, ...errors } = store.get().errors;
    store.set({ errors });
    const source = changeSource("action", event);
    let waited = false;
    const started = session;
    runAction((details) => action(event, details), source, {
      pending(pending) {
        if (started !== session) {
          return;
        }
        waited = true;
        store.set({ pending: pending ? key : null });
        log(context, "pending", pending, { reason: "action", source });
      },
      done() {
        if (started !== session) {
          return;
        }
        control.hide({
          reason: "action",
          event: waited ? void 0 : event,
          returnValue: props.value
        });
      },
      failed: (error) => {
        if (started !== session) {
          return;
        }
        store.set({ errors: { ...store.get().errors, [key]: error } });
        log(context, "error", error, { reason: "action", source });
      }
    });
  }
  function shortcutPress(key, event) {
    const props = context.props("trigger", key) ?? {};
    if (props.disabled) {
      return;
    }
    if (store.get().open) {
      return control.hide({ reason: "shortcut", event });
    }
    control.show({
      event,
      by: "keyboard",
      reason: "shortcut",
      trigger: key,
      payload: props.payload
    });
  }
  return {
    ...popup,
    // Internal. Used by slots and adapters.
    internal: Object.assign(popup.internal, {
      options,
      show: control.show,
      hide: control.hide,
      takeOver: control.takeOver,
      alert,
      // Where focus goes on open, for a drawer, which binds its content itself.
      initialFocus: () => {
        const { press, popup: layer, contentProps, rules } = popup.internal;
        return press.initialFocus(
          layer.element(),
          contentProps().initialFocus,
          rules?.preferredFocus
        );
      },
      chosenFocus: () => (popup.internal.contentProps().initialFocus ?? "auto") !== "auto",
      closePress,
      shortcutPress,
      // The shortcut of the trigger an element sits in or beside.
      shortcutOf: (el) => shortcutOf(context, "trigger", el, { beside: true }),
      backdropElement: () => element("backdrop")
    })
  };
}
var dialogApi = dialogApiBody;

// node_modules/@ui-sdk/core/dist/components/dialog/dialog-parts.js
function dialogSlots(slot, { name, alert = false }) {
  const trigger = popupTrigger(slot);
  return {
    // A popup trigger whose `shortcut` presses it. A modal dialog's trigger
    // is inert while it's open, and "collapsed" once it closes says nothing
    // useful, so it leaves `aria-expanded` out. A non-modal one keeps it, and
    // so does one that only traps focus, since the page still takes presses.
    trigger: slot({
      props: {
        id: "id",
        disabled: "boolean",
        focusableWhenDisabled: "boolean",
        payload: "value",
        shortcut: "string"
      },
      state: trigger.state,
      attrs: (state, part) => ({
        ...popupTriggerAttrs(
          state,
          part.id,
          "dialog",
          part.key,
          state.trigger === null ? firstAsleep(part, "trigger") ?? part.api.internal.firstTrigger() : void 0
        ),
        "aria-haspopup": "dialog",
        type: "button",
        ...disabledTriggerAttrs(part.props),
        ...state.modal === true && { "aria-expanded": void 0 },
        "aria-keyshortcuts": part.props.shortcut ? ariaKeyshortcuts(part.props.shortcut, state.apple) : void 0
      }),
      on: { keydown: trigger.on.keydown },
      press: trigger.press,
      asleep(el, part) {
        const { key, id, store } = part;
        if (dev) {
          checkName(el, "The trigger", { component: name, id });
        }
        styleReset.prepareClient(name, "content");
        trackInput();
        const unbind = bindTrigger(
          store,
          key,
          (leaving) => nextAsleep(part, "trigger", leaving)
        );
        if (store.get().trigger === key && !el.hasAttribute("id")) {
          el.id = `${id}-trigger`;
        }
        const offShortcut = bindPartShortcut(
          () => part.props.shortcut,
          (event) => awake(part).internal.shortcutPress(key, event),
          { layer: el },
          (listener) => onProps(part, listener),
          store
        );
        return () => {
          offShortcut();
          unbind();
        };
      }
    }),
    backdrop: slot({
      state: (state) => ({
        open: state.open,
        nested: state.nested,
        nestedOpen: state.stack > 0
      }),
      // Kept mounted with the content, so both show together.
      present: (state, part) => state.mounted || !!(propsAsleep(part, "content") ?? part.api.internal.contentProps()).keepMounted,
      role: "presentation",
      attrs: (state) => ({
        hidden: state.mounted ? void 0 : "",
        ...openAttrs(state.open),
        "data-nested": state.nested ? "" : void 0,
        "data-nested-open": state.stack > 0 ? "" : void 0
      }),
      bind(el, { api }) {
        api.internal.preset.resetStyles?.bind(el);
        return api.internal.popup.backdrop(el);
      }
    }),
    content: slot({
      props: {
        container: "value",
        initialFocus: "string",
        finalFocus: "string",
        keepMounted: "boolean",
        inline: "boolean"
      },
      connect: registerPopupElement,
      role: alert ? "alertdialog" : "dialog",
      state: (state) => ({
        open: state.open,
        modal: state.modal,
        nested: state.nested,
        nestedOpen: state.stack > 0,
        stack: state.stack,
        payload: state.payload,
        pending: state.pending !== null,
        presentation: state.presentation
      }),
      present: (state, { props }) => state.mounted || !!props.keepMounted,
      attrs: (state, { id, api }) => ({
        ...popupContentAttrs(state, id),
        ...api.internal.triggerName?.contentAttrs(state, id),
        "aria-describedby": state.described ? `${id}-description` : void 0,
        "data-nested": state.nested ? "" : void 0,
        "data-nested-open": state.stack > 0 ? "" : void 0,
        // Only a dialog presents, so only a dialog says how.
        "data-presentation": api.internal.presentation && state.presentation
      }),
      on: {
        keydown(event, { api, el }) {
          if (ownsKey(el, event)) {
            api.internal.popup.keydown(event);
          }
        }
      },
      bind(el, { api, store, id, key }) {
        const stack = () => el.style.setProperty("--dialog-stack", String(store.get().stack));
        stack();
        const offStack = store.subscribe(stack);
        if (dev && el.parentElement?.closest("form")) {
          warn(
            "The content renders inside a form, so its fields belong to that form and Enter in one can submit it. Pass `container` to render it elsewhere.",
            { component: name, id }
          );
        }
        contents.add(el);
        const unbind = bindPopupContent(el, api.internal, key);
        settleFlag(store, "titled");
        const offKeyboard = store.get().presentation === "sheet" ? void 0 : trackKeyboard(el);
        return () => {
          offStack();
          offKeyboard?.();
          unbind();
          contents.delete(el);
          el.style.removeProperty("--dialog-stack");
        };
      }
    }),
    title: popupTitle(slot),
    description: popupDescription(slot),
    close: slot({
      props: { id: "id", value: "string", action: "action" },
      state: (state, { key }) => ({
        pending: state.pending === key,
        error: state.errors[key]
      }),
      attrs: (state, { key }) => {
        const blocked = state.pending !== null && state.pending !== key;
        return {
          type: "button",
          "data-pending": state.pending === key ? "" : void 0,
          "aria-busy": state.pending === key ? "true" : void 0,
          // Presses on every Close part do nothing while one is pending. Not the
          // native attribute, which would drop focus.
          "aria-disabled": state.pending !== null ? "true" : void 0,
          "data-disabled": blocked ? "" : void 0
        };
      },
      press: ({ api, key, props }, event) => api.internal.closePress(key, props, event)
    }),
    // Without keys of its own, it shows the shortcut of the trigger it sits in.
    shortcut: shortcutSlot(
      slot,
      (_state, el, part) => el && part && shortcutOf(part, "trigger", el, { beside: true })
    )
  };
}

// node_modules/@ui-sdk/core/dist/components/dialog/dialog-primitive.js
function defineDialog(name, alert, options, extension) {
  return definePrimitive({
    name,
    // Spread from the shared and own schemas, which TypeScript can't check
    // against `Options` while it's generic. Each half `satisfies` its type.
    options: {
      container: "value",
      open: "boolean",
      defaultOpen: "boolean",
      onOpenChangeComplete: "callback",
      dismissible: "boolean",
      onDismissAttempt: "callback",
      persistentElements: "list",
      pendingAnnouncement: "string",
      ...options
    },
    state: (options2) => ({
      open: options2.defaultOpen ?? false,
      mounted: options2.open ?? options2.defaultOpen ?? false,
      // Unknown until the parts bind: the server names an open dialog by its title.
      titled: null,
      described: false,
      trigger: null,
      payload: void 0,
      modal: true,
      nested: false,
      stack: 0,
      pending: null,
      errors: {},
      apple: initialApple(),
      presentation: "dialog"
    }),
    // A dialog that may present as a sheet sets that up as it mounts.
    asleep: (options2) => options2.open === void 0 && !options2.defaultOpen && !options2.controller && !options2.presentation,
    sync: (options2) => ({
      ...options2.open !== void 0 && { open: options2.open },
      // An alert dialog is always modal.
      modal: alert ? true : options2.modal ?? true
    }),
    api: (context) => dialogApi(
      context,
      alert,
      extension?.rules(context.store, context.options)
    ),
    // Without an extension there are no extra parts, and spreading undefined adds none.
    slots: (slot) => ({
      ...dialogSlots(slot, { name, alert }),
      ...extension?.slots(slot)
    }),
    agent: { actions: ["setOpen"] }
  });
}

// node_modules/@ui-sdk/core/dist/components/dialog/dialog.js
var presentable = {
  rules() {
    let sheet;
    return {
      preset: dialogPreset,
      bind: () => ({ onSheet: (next) => sheet = next }),
      onRefuse: () => sheet?.nudge()
    };
  },
  slots: (slot) => ({
    viewport: popupViewport(slot)
  })
};
var dialogPrimitive = /* @__PURE__ */ defineDialog(
  "dialog",
  false,
  {
    onOpenChange: "callback",
    onPayloadChange: "callback",
    modal: modalAttribute,
    closeOnOutsidePress: "boolean",
    presentation: "string",
    controller: "value"
  },
  presentable
);
var dialog = dialogPrimitive;

// node_modules/@ui-sdk/react/dist/dialog.js
var import_react = __toESM(require_react(), 1);

// node_modules/@ui-sdk/react/dist/dialog-parts.js
var React4 = __toESM(require_react(), 1);
var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
var TriggerContext = React4.createContext(null);
var text = (state) => state.text;
function dialogParts(primitive, name, viewport) {
  const parts3 = createParts(primitive, {
    title: "h2",
    description: "p",
    close: "button",
    trigger: "button"
  });
  const ContainerContext2 = React4.createContext(void 0);
  function Root({
    children,
    container,
    ...options
  }) {
    const handle = usePrimitive(primitive, options);
    useControllerEntry(options.controller, handle);
    return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(HandleScope, { handle, children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(ContainerContext2.Provider, { value: container, children }) });
  }
  function Trigger({
    controller,
    ...props
  }) {
    const {
      disabled,
      focusableWhenDisabled,
      payload: _,
      shortcut,
      render,
      ...rest
    } = props;
    const unconnected = () => renderElement(
      "button",
      {
        type: "button",
        disabled: disabled && !focusableWhenDisabled,
        "aria-disabled": disabled && focusableWhenDisabled || void 0,
        ...rest
      },
      render,
      {
        open: false,
        disabled: !!disabled
      }
    );
    return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(TriggerContext.Provider, { value: { shortcut }, children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
      Connected,
      {
        primitive,
        controller,
        fallback: unconnected,
        children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(parts3.Trigger, { ...props })
      }
    ) });
  }
  function Backdrop(props) {
    const target = usePopupContainer(React4.useContext(ContainerContext2));
    const element = usePart(primitive, "backdrop", {}, props);
    return element && renderPopup(element, target);
  }
  function Content({
    initialFocus,
    finalFocus,
    keepMounted,
    inline,
    container,
    render,
    ...props
  }) {
    const handle = useHandle(primitive);
    const target = usePopupContainer(
      useOwnContainer(container, ContainerContext2)
    );
    const partProps = {
      ...props,
      render: viewport ? viewport(handle, render) : render
    };
    const element = usePart(
      handle,
      "content",
      { initialFocus, finalFocus, keepMounted, inline },
      partProps
    );
    return element && (inline ? element : renderPopup(element, target));
  }
  function Shortcut(props) {
    const trigger = React4.useContext(TriggerContext);
    if (useNearest(primitive)) {
      return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(ShortcutPart, { inherited: trigger?.shortcut, ...props });
    }
    if (trigger) {
      return null;
    }
    throw new Error(`${name} parts must be used inside <${name}>.`);
  }
  function ShortcutPart({
    inherited,
    shortcut,
    children = text,
    ...props
  }) {
    return usePart(
      primitive,
      "shortcut",
      { shortcut: shortcut ?? inherited },
      { ...props, children },
      "span"
    );
  }
  return {
    Root,
    Trigger,
    Backdrop,
    Content,
    Title: parts3.Title,
    Description: parts3.Description,
    Close: parts3.Close,
    Shortcut
  };
}

// node_modules/@ui-sdk/react/dist/dialog.js
var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);
var parts2 = dialogParts(dialog, "Dialog", sheetViewport);
var Dialog = parts2.Root;
var DialogBackdrop = parts2.Backdrop;
var DialogContent = parts2.Content;
var DialogTitle = parts2.Title;
var DialogDescription = parts2.Description;
var DialogClose = parts2.Close;
var DialogShortcut = parts2.Shortcut;

// src/desktop/componentes/Janela.tsx
var React5 = __toESM(require_react(), 1);
var import_jsx_runtime5 = __toESM(require_jsx_runtime(), 1);
var PedidosDaJanela = React5.createContext({ pedirFechamento: () => {
} });
function useJanela() {
  return React5.useContext(PedidosDaJanela);
}
function Janela({ aberta, titulo, largura = 480, alta = false, acima = false, suja = false, aoFechar, rodape, children }) {
  const conteudo = React5.useRef(null);
  const [perguntando, setPerguntando] = React5.useState(false);
  const daTela = useLugarDosAtalhos();
  const lugar = React5.useMemo(() => ({ ...daTela, camada: conteudo }), [daTela]);
  React5.useEffect(() => {
    if (!aberta || !suja) setPerguntando(false);
  }, [aberta, suja]);
  const antesDaPergunta = React5.useRef(null);
  const corpo = React5.useRef(null);
  const perguntar = React5.useCallback(() => {
    const comFoco = document.activeElement;
    antesDaPergunta.current = comFoco instanceof HTMLElement ? comFoco : null;
    setPerguntando(true);
  }, []);
  function continuar() {
    const antes = antesDaPergunta.current;
    const alvo = antes && corpo.current?.contains(antes) ? antes : corpo.current?.querySelector("input:not([type='hidden']), textarea, [data-slot='select-trigger']");
    alvo?.focus();
    setPerguntando(false);
  }
  const pedidos = React5.useMemo(
    () => ({ pedirFechamento: () => suja ? perguntar() : aoFechar() }),
    [suja, aoFechar, perguntar]
  );
  return /* @__PURE__ */ (0, import_jsx_runtime5.jsxs)(
    Dialog,
    {
      open: aberta,
      onOpenChange: (abrindo) => {
        if (!abrindo) aoFechar();
      },
      modal: "trap-focus",
      closeOnOutsidePress: false,
      dismissible: !suja,
      onDismissAttempt: perguntar,
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(DialogBackdrop, { className: acima ? "tw:absolute tw:inset-0 tw:z-4 tw:bg-veu" : "tw:absolute tw:inset-0 tw:z-2 tw:bg-veu" }),
        /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(
          DialogContent,
          {
            ref: conteudo,
            inline: true,
            style: { width: largura },
            className: "tw:absolute tw:top-12 tw:left-1/2 tw:flex tw:max-h-[calc(100%-4rem)] tw:max-w-[calc(100%-2rem)] tw:-translate-x-1/2 tw:flex-col tw:overflow-hidden tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:text-ink tw:shadow-flutuante tw:outline-none " + (acima ? "tw:z-5" : "tw:z-3") + (alta ? " tw:h-[calc(100%-4rem)]" : ""),
            children: /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(LugarDosAtalhosProvider, { value: lugar, children: /* @__PURE__ */ (0, import_jsx_runtime5.jsxs)(PedidosDaJanela.Provider, { value: pedidos, children: [
              /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(DialogTitle, { className: "tw:shrink-0 tw:border-b tw:border-line tw:bg-header tw:px-3 tw:py-2 tw:text-cromado-titulo tw:font-semibold", children: titulo }),
              /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(
                "div",
                {
                  ref: corpo,
                  className: alta ? "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-hidden tw:p-3" : "tw:min-h-0 tw:flex-1 tw:overflow-auto tw:p-3",
                  children
                }
              ),
              perguntando ? (
                // As chaves separam os dois rodapés: sem elas o React reaproveita o botão
                // apertado, que viraria o Gravar ainda dentro do mesmo clique.
                /* @__PURE__ */ (0, import_jsx_runtime5.jsxs)(
                  "div",
                  {
                    role: "alert",
                    className: "tw:flex tw:shrink-0 tw:items-center tw:justify-end tw:gap-2 tw:border-t tw:border-line tw:bg-header tw:px-3 tw:py-2",
                    children: [
                      /* @__PURE__ */ (0, import_jsx_runtime5.jsx)("span", { className: "tw:mr-auto tw:font-medium tw:text-atencao", children: "Há alterações não gravadas." }),
                      /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Botao, { autoFocus: true, onClick: continuar, children: "Continuar editando" }),
                      /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Botao, { variante: "perigo", onClick: aoFechar, children: "Descartar" })
                    ]
                  },
                  "pergunta"
                )
              ) : rodape && /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(
                "div",
                {
                  className: "tw:flex tw:shrink-0 tw:items-center tw:justify-end tw:gap-2 tw:border-t tw:border-line tw:bg-header tw:px-3 tw:py-2",
                  children: rodape
                },
                "rodape"
              )
            ] }) })
          }
        )
      ]
    }
  );
}

export {
  Procura,
  useJanela,
  Janela
};
