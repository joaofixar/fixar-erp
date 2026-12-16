/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  measureViewportEarly,
  trackKeyboard
} from "./telas-chunk-XOLG7Q67.js";
import {
  Botao,
  Connected,
  HandleScope,
  LugarDosAtalhosProvider,
  NaBarraDeComandos,
  activeElement,
  alertDialogPreset,
  announcePending,
  ariaKeyshortcuts,
  bindPartShortcut,
  bindPopupContent,
  bindTrigger,
  changeSource,
  checkName,
  createParts,
  createPopup,
  definePrimitive,
  dialogPreset,
  disabledTriggerAttrs,
  elements,
  initialApple,
  isDismissal,
  isTabbable,
  log,
  measureScrollerEarly,
  modalAttribute,
  openAttrs,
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
  sheetViewport,
  shortcutOf,
  shortcutSlot,
  styleReset,
  trackInput,
  useControllerEntry,
  useEscopoDaTela,
  useHandle,
  useLugarDosAtalhos,
  useNearest,
  useOwnContainer,
  usePart,
  usePopupContainer,
  usePrimitive
} from "./telas-chunk-SLFZLBCP.js";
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
} from "./telas-chunk-6KNMIWXB.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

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
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var TriggerContext = React.createContext(null);
var text = (state) => state.text;
function dialogParts(primitive, name, viewport) {
  const parts2 = createParts(primitive, {
    title: "h2",
    description: "p",
    close: "button",
    trigger: "button"
  });
  const ContainerContext = React.createContext(void 0);
  function Root({
    children,
    container,
    ...options
  }) {
    const handle = usePrimitive(primitive, options);
    useControllerEntry(options.controller, handle);
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(HandleScope, { handle, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ContainerContext.Provider, { value: container, children }) });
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
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(TriggerContext.Provider, { value: { shortcut }, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Connected,
      {
        primitive,
        controller,
        fallback: unconnected,
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(parts2.Trigger, { ...props })
      }
    ) });
  }
  function Backdrop(props) {
    const target = usePopupContainer(React.useContext(ContainerContext));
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
      useOwnContainer(container, ContainerContext)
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
    const trigger = React.useContext(TriggerContext);
    if (useNearest(primitive)) {
      return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ShortcutPart, { inherited: trigger?.shortcut, ...props });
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
    Title: parts2.Title,
    Description: parts2.Description,
    Close: parts2.Close,
    Shortcut
  };
}

// node_modules/@ui-sdk/react/dist/dialog.js
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
var parts = dialogParts(dialog, "Dialog", sheetViewport);
var Dialog = parts.Root;
var DialogBackdrop = parts.Backdrop;
var DialogContent = parts.Content;
var DialogTitle = parts.Title;
var DialogDescription = parts.Description;
var DialogClose = parts.Close;
var DialogShortcut = parts.Shortcut;

// src/desktop/componentes/Janela.tsx
var React2 = __toESM(require_react(), 1);
var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
var PedidosDaJanela = React2.createContext({ pedirFechamento: () => {
} });
function useJanela() {
  return React2.useContext(PedidosDaJanela);
}
var JanelaNaAba = React2.createContext(null);
var JanelaNaAbaProvider = JanelaNaAba.Provider;
function useJanelaNaAba() {
  return React2.useContext(JanelaNaAba);
}
function Janela(props) {
  const naAba = React2.useContext(JanelaNaAba);
  if (naAba && !props.acima) return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(JanelaComoAba, { ...props, hospede: naAba.hospede, chave: naAba.chave });
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(JanelaModal, { ...props });
}
function Rodape({ perguntando, continuar, aoFechar, rodape }) {
  if (perguntando)
    return (
      // As chaves separam os dois rodapés: sem elas o React reaproveita o botão
      // apertado, que viraria o Gravar ainda dentro do mesmo clique.
      /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
        "div",
        {
          role: "alert",
          className: "tw:flex tw:shrink-0 tw:items-center tw:justify-end tw:gap-2 tw:border-t tw:border-line tw:bg-header tw:px-3 tw:py-2",
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("span", { className: "tw:mr-auto tw:font-medium tw:text-atencao", children: "Há alterações não gravadas." }),
            /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Botao, { autoFocus: true, onClick: continuar, children: "Continuar editando" }),
            /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Botao, { variante: "perigo", onClick: aoFechar, children: "Descartar" })
          ]
        },
        "pergunta"
      )
    );
  if (!rodape) return null;
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("div", { className: "tw:flex tw:shrink-0 tw:items-center tw:justify-end tw:gap-2 tw:border-t tw:border-line tw:bg-header tw:px-3 tw:py-2", children: rodape }, "rodape");
}
function JanelaComoAba({ aberta, titulo, alta = false, suja = false, aoFechar, rodape, comandos, selos, children, hospede, chave }) {
  const raiz = React2.useRef(null);
  const corpo = React2.useRef(null);
  const { lugar, aoFocar, aoDesfocar } = useEscopoDaTela(raiz);
  const [perguntando, setPerguntando] = React2.useState(false);
  React2.useEffect(() => {
    if (!suja) setPerguntando(false);
    hospede.marcarAlterada(suja);
  }, [suja, hospede]);
  React2.useEffect(() => {
    if (aberta && titulo) hospede.identificar(chave, titulo);
  }, [aberta, titulo, chave, hospede]);
  React2.useEffect(() => {
    if (aberta && !raiz.current?.contains(document.activeElement)) raiz.current?.focus();
  }, [aberta]);
  React2.useEffect(
    () => hospede.aoPedirFechamento(() => {
      if (!suja) return false;
      setPerguntando(true);
      return true;
    }),
    [hospede, suja]
  );
  const pedidos = React2.useMemo(() => ({ pedirFechamento: () => suja ? setPerguntando(true) : aoFechar() }), [suja, aoFechar]);
  if (!aberta) return null;
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
    "div",
    {
      ref: raiz,
      "data-fx-react": "",
      "data-fx-janela-em-aba": "",
      tabIndex: -1,
      role: "region",
      "aria-label": titulo,
      onFocus: aoFocar,
      onBlur: aoDesfocar,
      onKeyDown: (evento) => {
        if (evento.key !== "Escape" || evento.defaultPrevented) return;
        if (evento.target instanceof Element && evento.target.closest("[role='dialog']")) return;
        evento.preventDefault();
        pedidos.pedirFechamento();
      },
      className: "tw:relative tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper tw:text-ink tw:outline-none",
      children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(LugarDosAtalhosProvider, { value: lugar, children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(PedidosDaJanela.Provider, { value: pedidos, children: /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(JanelaNaAba.Provider, { value: null, children: [
        (comandos ?? rodape) && /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("div", { className: "tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-0.5 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-header tw:px-1.5 tw:py-1", role: "toolbar", "aria-label": "Comandos de " + titulo, children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(NaBarraDeComandos, { value: true, children: comandos ?? rodape }) }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-2 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-3 tw:py-1.5", children: [
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("h2", { className: "tw:m-0 tw:text-cromado-titulo tw:font-semibold", children: titulo }),
          selos
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
          "div",
          {
            ref: corpo,
            className: cxCorpo(alta, comandos !== void 0),
            children
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
          Rodape,
          {
            perguntando,
            continuar: () => {
              setPerguntando(false);
              corpo.current?.querySelector("input:not([type='hidden']), textarea, [data-slot='select-trigger']")?.focus();
            },
            aoFechar,
            rodape: comandos ? rodape : null
          }
        )
      ] }) }) })
    }
  );
}
function cxCorpo(alta, plano) {
  const folga = plano ? "" : " tw:p-3";
  return alta ? "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-hidden" + folga : "tw:min-h-0 tw:flex-1 tw:overflow-auto" + folga;
}
function JanelaModal({ aberta, titulo, largura = 480, alta = false, acima = false, suja = false, aoFechar, rodape, children }) {
  const conteudo = React2.useRef(null);
  const [perguntando, setPerguntando] = React2.useState(false);
  const daTela = useLugarDosAtalhos();
  const lugar = React2.useMemo(() => ({ ...daTela, camada: conteudo }), [daTela]);
  React2.useEffect(() => {
    if (!aberta || !suja) setPerguntando(false);
  }, [aberta, suja]);
  const antesDaPergunta = React2.useRef(null);
  const corpo = React2.useRef(null);
  const perguntar = React2.useCallback(() => {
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
  const pedidos = React2.useMemo(
    () => ({ pedirFechamento: () => suja ? perguntar() : aoFechar() }),
    [suja, aoFechar, perguntar]
  );
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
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
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(DialogBackdrop, { className: acima ? "tw:absolute tw:inset-0 tw:z-4 tw:bg-veu" : "tw:absolute tw:inset-0 tw:z-2 tw:bg-veu" }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
          DialogContent,
          {
            ref: conteudo,
            inline: true,
            style: { width: largura },
            className: (
              // A janela alta (documento com grade) ocupa a altura da área com a mesma margem em cima e
              // embaixo: o aviso que aparece no corpo tira espaço da grade, nunca cresce a janela.
              "tw:absolute tw:left-1/2 tw:flex tw:max-w-[calc(100%-2rem)] tw:-translate-x-1/2 tw:flex-col tw:overflow-hidden tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:text-ink tw:shadow-flutuante tw:outline-none " + (acima ? "tw:z-5" : "tw:z-3") + (alta ? " tw:top-4 tw:h-[calc(100%-2rem)]" : " tw:top-12 tw:max-h-[calc(100%-4rem)]")
            ),
            children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(LugarDosAtalhosProvider, { value: lugar, children: /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(PedidosDaJanela.Provider, { value: pedidos, children: [
              /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(DialogTitle, { className: "tw:shrink-0 tw:border-b tw:border-line tw:bg-header tw:px-3 tw:py-2 tw:text-cromado-titulo tw:font-semibold", children: titulo }),
              /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
                "div",
                {
                  ref: corpo,
                  className: alta ? "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-hidden tw:p-3" : "tw:min-h-0 tw:flex-1 tw:overflow-auto tw:p-3",
                  children
                }
              ),
              /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Rodape, { perguntando, continuar, aoFechar, rodape })
            ] }) })
          }
        )
      ]
    }
  );
}

export {
  Dialog,
  DialogBackdrop,
  DialogContent,
  DialogTitle,
  useJanela,
  JanelaNaAbaProvider,
  useJanelaNaAba,
  Janela
};
