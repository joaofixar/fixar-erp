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
  bindTabStop,
  bindTrigger,
  buttonElement,
  changeSource,
  checkName,
  comboboxApi,
  comboboxSlots,
  controlRender,
  createAsyncOptions,
  createChange,
  createParts,
  createPopup,
  createRovingFocus,
  cx,
  definePrimitive,
  deriveFromOptions,
  dialogPreset,
  disabledTriggerAttrs,
  elements,
  filterAttribute,
  hasChild,
  idPart,
  inSheetHeader,
  initialApple,
  initialComboboxState,
  isDismissal,
  isTabbable,
  itemIconPart,
  learnLabels,
  live,
  log,
  measureScrollerEarly,
  modalAttribute,
  moveIndex,
  openAttrs,
  opensElsewhere,
  orientationOf,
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
  resolveSource,
  runAction,
  scrollToShow,
  settleFlag,
  sheetHeader,
  sheetViewport,
  shortcutOf,
  shortcutSlot,
  stepFor,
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
} from "./telas-chunk-3UJSCZMD.js";
import {
  isBrowser,
  isRTL
} from "./telas-chunk-GXE63PAK.js";
import {
  animateIn,
  animateOut,
  awake,
  bindFindable,
  dev,
  firstAsleep,
  hiddenAttrs,
  nextAsleep,
  onProps,
  propsAsleep,
  selects,
  subscribe,
  warn
} from "./telas-chunk-DX7PXALH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// node_modules/@ui-sdk/core/dist/foundation/platform/layout.js
var isTransformed = (style) => style.transform !== "none" || style.translate !== "none" || style.scale !== "none" || style.rotate !== "none";
function movesRects(node, parent) {
  for (let el = node; el && el !== parent; ) {
    const scrolled = el !== node && (el.scrollLeft || el.scrollTop);
    if (scrolled || isTransformed(getComputedStyle(el))) {
      return true;
    }
    el = el.parentElement;
  }
  return false;
}
function offsetIn(node, parent) {
  const offset = {
    x: node.offsetLeft + parent.clientLeft,
    y: node.offsetTop + parent.clientTop
  };
  if (parent === node.ownerDocument.body || movesRects(node, parent)) {
    return offset;
  }
  const rect = node.getBoundingClientRect();
  const parentRect = parent.getBoundingClientRect();
  const size = layoutSize(parent);
  const x = (rect.left - parentRect.left) * size.width / parentRect.width + parent.scrollLeft;
  const y = (rect.top - parentRect.top) * size.height / parentRect.height + parent.scrollTop;
  return {
    x: Math.abs(x - offset.x) < 1 ? x : offset.x,
    y: Math.abs(y - offset.y) < 1 ? y : offset.y
  };
}
function layoutOrigin(el) {
  let x = 0;
  let y = 0;
  for (let node = el; node; node = node.offsetParent) {
    const parent = node.offsetParent;
    if (!parent) {
      x += node.offsetLeft;
      y += node.offsetTop;
      continue;
    }
    const offset = offsetIn(node, parent);
    x += offset.x;
    y += offset.y;
  }
  return { x, y };
}
function layoutSize(el) {
  const style = getComputedStyle(el);
  const total = (...names) => names.reduce(
    (sum, name) => sum + (parseFloat(style.getPropertyValue(name)) || 0),
    0
  );
  const contentBox = style.boxSizing !== "border-box";
  const width = parseFloat(style.width) + (contentBox ? total(
    "padding-left",
    "padding-right",
    "border-left-width",
    "border-right-width"
  ) : 0);
  const height = parseFloat(style.height) + (contentBox ? total(
    "padding-top",
    "padding-bottom",
    "border-top-width",
    "border-bottom-width"
  ) : 0);
  return {
    width: Number.isFinite(width) ? width : el.offsetWidth,
    height: Number.isFinite(height) ? height : el.offsetHeight
  };
}
function scrollArea(container) {
  const style = getComputedStyle(container);
  const size = layoutSize(container);
  const edge = (start, end) => (parseFloat(style.getPropertyValue(start)) || 0) + (parseFloat(style.getPropertyValue(end)) || 0);
  const padding = (outer, border, offset, client) => {
    const inner = outer - border;
    return Math.abs(inner - client) < 1 ? inner : inner - Math.max(0, offset - client - Math.round(border));
  };
  return {
    width: container.scrollWidth > container.clientWidth ? container.scrollWidth : padding(
      size.width,
      edge("border-left-width", "border-right-width"),
      container.offsetWidth,
      container.clientWidth
    ),
    height: container.scrollHeight > container.clientHeight ? container.scrollHeight : padding(
      size.height,
      edge("border-top-width", "border-bottom-width"),
      container.offsetHeight,
      container.clientHeight
    )
  };
}
function layoutBox(el, container) {
  const at = layoutOrigin(el);
  const origin = layoutOrigin(container);
  const left = at.x - origin.x - container.clientLeft;
  const top = at.y - origin.y - container.clientTop;
  const { width, height } = layoutSize(el);
  const area = scrollArea(container);
  return {
    left,
    top,
    width,
    height,
    right: area.width - (left + width),
    bottom: area.height - (top + height)
  };
}

// node_modules/@ui-sdk/core/dist/foundation/selection/indicator.js
function trackHover(options) {
  let hovered;
  let listened;
  const set = (item) => {
    if (item !== hovered) {
      hovered = item;
      options.onChange();
    }
  };
  const over = (event) => {
    if (event.pointerType === "touch" || !options.enabled()) {
      return;
    }
    const item = options.itemOf(event.target);
    if (item && !item.matches('[disabled], [aria-disabled="true"]')) {
      set(item);
    }
  };
  const leave = () => set(void 0);
  const stop = () => {
    listened?.removeEventListener("pointerover", over);
    listened?.removeEventListener("pointerleave", leave);
    listened = void 0;
  };
  return {
    hovered: () => options.enabled() && hovered && listened?.contains(hovered) ? hovered : void 0,
    listen() {
      const list = options.list() ?? void 0;
      if (list === listened) {
        return;
      }
      stop();
      hovered = void 0;
      list?.addEventListener("pointerover", over);
      list?.addEventListener("pointerleave", leave);
      listened = list;
    },
    stop
  };
}
function bindIndicator(options) {
  const update = () => {
    const list2 = options.list();
    if (list2?.checkVisibility?.() === false) {
      return;
    }
    const item = hover.hovered() ?? options.active();
    options.write(item && list2 ? layoutBox(item, list2) : void 0);
  };
  const hover = trackHover({
    list: options.list,
    itemOf: (target) => {
      const item = target.closest(options.itemSelector);
      return item && options.list()?.contains(item) ? item : void 0;
    },
    enabled: options.followHover,
    onChange: update
  });
  const observer = typeof ResizeObserver === "undefined" ? void 0 : new ResizeObserver(update);
  const observed = /* @__PURE__ */ new Set();
  const remeasure = () => {
    const list2 = options.list();
    const targets = new Set(
      list2 ? [list2, ...list2.querySelectorAll(options.itemSelector)] : []
    );
    for (const target of observed) {
      if (!targets.has(target)) {
        observed.delete(target);
        observer?.unobserve(target);
      }
    }
    for (const target of targets) {
      if (observed.has(target)) {
        continue;
      }
      observed.add(target);
      observer?.observe(target);
    }
    hover.listen();
    update();
  };
  const unsubscribe = options.subscribe(remeasure);
  const flips = typeof MutationObserver === "undefined" ? void 0 : new MutationObserver(update);
  const list = options.list();
  const root = list && (list.ownerDocument.documentElement ?? globalThis.document?.documentElement);
  if (root) {
    flips?.observe(root, { attributeFilter: ["dir"], subtree: true });
  }
  queueMicrotask(remeasure);
  return () => {
    unsubscribe();
    observer?.disconnect();
    flips?.disconnect();
    hover.stop();
  };
}
function directionBetween(from, to, orientation) {
  if (!from || !to) {
    return "none";
  }
  const [a, b] = orientation === "vertical" ? [from.top, to.top] : [from.left, to.left];
  if (b === a) {
    return "none";
  }
  if (orientation === "vertical") {
    return b > a ? "down" : "up";
  }
  return b > a ? "right" : "left";
}

// node_modules/@ui-sdk/core/dist/components/tabs/tabs.js
var indicatorVariables = [
  "left",
  "right",
  "top",
  "bottom",
  "width",
  "height"
];
function writeIndicator(el, rect) {
  for (const name of indicatorVariables) {
    if (rect) {
      el.style.setProperty(`--active-tab-${name}`, `${rect[name]}px`);
    } else {
      el.style.removeProperty(`--active-tab-${name}`);
    }
  }
  el.toggleAttribute("data-visible", rect !== void 0);
}
function tabsApiBody(context) {
  const { id, store, options, element, props } = context;
  const change = createChange(context);
  const panels = /* @__PURE__ */ new Set();
  let changed = false;
  let checked = false;
  let awaited = options().defaultValue ?? null;
  let standIn = null;
  let agentOn = null;
  const tabsChanged = /* @__PURE__ */ new Set();
  const orientation = () => store.get().orientation;
  const controlled = () => options().value !== void 0;
  const enabled = (tab) => !tab.props?.disabled;
  const roving = createRovingFocus(context, {
    slot: "tab",
    key: "stop",
    orientation,
    loop: () => options().loop ?? true,
    remember: false,
    disabled: (tab) => !enabled(tab),
    preferred: (tab) => store.get().value === tab.key,
    claims: (state, tab) => state.value === null ? enabled(tab) : state.value === tab.key,
    // Tabs the page hides, like one shown only in some states, are out of the
    // arrows' reach. They stay tabs, so a hidden selected tab keeps its value.
    move: (event, { from, items, rtl }) => {
      const step = stepFor(event.key, orientation(), rtl);
      if (step === void 0) {
        return;
      }
      const shown = items.filter((tab) => tab === from || rendered(tab.el));
      return shown[moveIndex(
        shown.indexOf(from),
        step,
        shown.length,
        options().loop ?? true
      )]?.key;
    },
    onItemsChange: check
  });
  let navigation;
  const tabs2 = roving.items;
  function check() {
    const list = tabs2();
    if (list.length) {
      const initial = !checked;
      checked = true;
      const has = (key) => list.some((tab) => tab.key === key);
      let { value } = store.get();
      if (controlled()) {
        awaited = null;
      }
      if (awaited !== null && has(awaited)) {
        const from = value;
        value = awaited;
        awaited = standIn = null;
        if (from !== value) {
          store.set({ value });
        }
      }
      const streamed = awaited !== null && value === awaited && !!list[0].el.ownerDocument.getElementById(
        `${id}-tab-${idPart(awaited)}`
      );
      if (!controlled() && !has(value) && !streamed) {
        const first = list.find(enabled);
        if (first && initial) {
          standIn = awaited === null ? null : first.key;
          store.set({ value: first.key });
        } else if (first) {
          change("value", first.key, { reason: "item-removed" });
        }
      }
    }
    for (const listener of tabsChanged) {
      listener();
    }
  }
  function shows(state, key) {
    if (checked || state.value !== null || controlled()) {
      return state.value === key;
    }
    const tab = props("tab", key);
    return !!tab && roving.tabIndex(state, { key, props: tab }) === "0";
  }
  function reveal(value) {
    const list = element("list");
    const tab = value === null ? void 0 : element("tab", value);
    if (!list || !tab) {
      return;
    }
    if (list.scrollWidth <= list.clientWidth && list.scrollHeight <= list.clientHeight) {
      return;
    }
    const rect = layoutBox(tab, list);
    const rtl = isRTL(list);
    const scrolled = scrollToShow(
      rtl ? -list.scrollLeft : list.scrollLeft,
      list.clientWidth,
      rtl ? list.clientWidth - rect.left - rect.width : rect.left,
      rect.width
    );
    list.scrollLeft = rtl ? -scrolled : scrolled;
    list.scrollTop = scrollToShow(
      list.scrollTop,
      list.clientHeight,
      rect.top,
      rect.height
    );
  }
  let arriving;
  function arrived(key, el) {
    if (arriving?.value !== key || store.get().value !== key) {
      return;
    }
    const { from } = arriving;
    arriving = void 0;
    const to = el.getBoundingClientRect();
    store.set({
      direction: directionBetween(
        from,
        to,
        store.get().orientation
      )
    });
    reveal(key);
  }
  function selecting(state, value) {
    const from = state.value;
    const rect = (key) => key === null ? void 0 : element("tab", key)?.getBoundingClientRect();
    const start = rect(from);
    arriving = value !== null && start && !element("tab", value) ? { value, from: start } : void 0;
    return {
      direction: directionBetween(
        start,
        rect(value),
        state.orientation
      ),
      exiting: [
        ...state.exiting.filter((key) => key !== value),
        ...from !== null && panels.has(from) && !state.exiting.includes(from) ? [from] : []
      ]
    };
  }
  deriveFromOptions(
    context,
    ["direction", "exiting", "kept", "stop"],
    (synced, state) => {
      if (!("value" in synced) || synced.value === state.value) {
        return;
      }
      const value = synced.value ?? null;
      const stop = roving.stopFor((tab) => tab.key === value);
      const left = value === agentOn ? null : state.value;
      agentOn = value === agentOn ? agentOn : null;
      return {
        ...selecting(state, value),
        ...stop !== void 0 && { stop },
        ...left !== null && state.kept.includes(left) && {
          kept: state.kept.filter((key) => key !== left)
        }
      };
    }
  );
  let previous = store.get().value;
  store.subscribe(() => {
    const state = store.get();
    if (state.value === previous) {
      return;
    }
    const from = previous;
    previous = state.value;
    if (state.value !== standIn) {
      awaited = null;
    }
    changed = true;
    store.set(selecting({ ...state, value: from }, state.value));
    roving.check();
    reveal(state.value);
  });
  const release = (key) => {
    const { kept } = store.get();
    if (kept.includes(key)) {
      store.set({ kept: kept.filter((value) => value !== key) });
    }
  };
  function select(value, { reason = "imperative", event } = {}) {
    if (value !== null && props("tab", value)?.disabled) {
      return false;
    }
    const { value: from, kept } = store.get();
    const leaves = from !== null && from !== value;
    const agent = resolveSource(reason) === "agent";
    const was = agentOn;
    const keeps = leaves && agent && from !== was && !kept.includes(from);
    if (keeps) {
      store.set({ kept: [...kept, from] });
    }
    agentOn = agent ? value : null;
    if (!change("value", value, { reason, event })) {
      agentOn = was;
      if (keeps) {
        release(from);
      }
      return false;
    }
    if (leaves && !agent) {
      release(from);
    }
    return true;
  }
  const api = {
    getValue: () => store.get().value,
    setValue: select,
    select,
    // Moves focus to the tab that holds the tab stop, the selected one unless it left.
    focus: () => roving.focus(),
    internal: {
      id,
      options,
      orientation,
      shows,
      isChanged: () => changed,
      listElement: () => element("list"),
      tabElement: (value) => element("tab", value),
      onTabsChange(listener) {
        tabsChanged.add(listener);
        return () => tabsChanged.delete(listener);
      },
      roving,
      registerPanel(key) {
        panels.add(key);
        store.set({ panels: [...panels] });
        return () => {
          panels.delete(key);
          const { exiting } = store.get();
          store.set({
            panels: [...panels],
            exiting: exiting.filter((value) => value !== key)
          });
        };
      },
      arrived,
      setElement(key, el) {
        const element2 = buttonElement(el);
        const { elements: elements2 } = store.get();
        if ((elements2[key] ?? "button") !== element2) {
          store.set({ elements: { ...elements2, [key]: element2 } });
        }
      },
      finishExit(key) {
        store.set({
          exiting: store.get().exiting.filter((value) => value !== key)
        });
      },
      // How a press selects: as a press, or as the arrow key that clicked a link tab.
      pressDetails: (event) => navigation ? { reason: "list-navigation", event: navigation } : { reason: "item-press", event },
      onKeyDown(event) {
        if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
          return;
        }
        const current = tabs2().find((tab) => tab.el === event.target);
        if (!current) {
          return;
        }
        const el = current.el;
        if (event.key === "Enter" || event.key === " ") {
          const native = el.tagName === "BUTTON" || event.key === "Enter" && el.matches("a[href]");
          if (native) {
            return;
          }
          event.preventDefault();
          if (el.matches("a[href]")) {
            el.click();
          } else if (enabled(current)) {
            select(current.key, { reason: "item-press", event });
          }
          return;
        }
        const moved = roving.keydown(event, el);
        const next = moved && moved.key !== moved.from ? tabs2().find((tab) => tab.key === moved.key) : void 0;
        if (!next || options().activation === "manual" || !enabled(next)) {
          return;
        }
        if (next.el.matches("a[href]")) {
          navigation = event;
          try {
            next.el.click();
          } finally {
            navigation = void 0;
          }
        } else {
          select(next.key, { reason: "list-navigation", event });
        }
      }
    }
  };
  return api;
}
var tabsApi = tabsApiBody;
var rendered = (el) => !el.closest("[inert]") && (el.checkVisibility?.({ visibilityProperty: true }) ?? !el.closest("[hidden]"));
var findable = (state, props) => props.hiddenUntilFound ?? state.hiddenUntilFound;
var tabsPrimitive = /* @__PURE__ */ definePrimitive({
  name: "tabs",
  options: {
    value: "string",
    defaultValue: "string",
    onValueChange: "callback",
    orientation: "string",
    activation: "string",
    loop: "boolean",
    hiddenUntilFound: "boolean",
    controller: "value"
  },
  state: (options) => ({
    value: options.defaultValue ?? null,
    orientation: orientationOf(options.orientation, "horizontal"),
    hiddenUntilFound: options.hiddenUntilFound ?? false,
    direction: "none",
    exiting: [],
    kept: [],
    stop: null,
    panels: [],
    elements: {}
  }),
  live: ["panels"],
  sync: (options) => ({
    orientation: orientationOf(options.orientation, "horizontal"),
    hiddenUntilFound: options.hiddenUntilFound ?? false,
    ...options.value === void 0 ? {} : { value: options.value }
  }),
  api: tabsApi,
  slots: (slot) => ({
    root: slot({
      state: (state, { api }) => ({
        value: state.value,
        orientation: api.internal.orientation(),
        direction: state.direction
      }),
      attrs: (state, { api }) => ({
        "data-orientation": api.internal.orientation(),
        "data-activation-direction": state.direction
      })
    }),
    list: slot({
      role: "tablist",
      keys: (state) => [
        ...state.orientation === "vertical" ? ["ArrowUp", "ArrowDown"] : ["ArrowLeft", "ArrowRight"],
        "Home",
        "End",
        "Enter",
        " "
      ],
      state: (state, { api }) => ({ orientation: api.internal.orientation() }),
      attrs: (state, { api }) => ({
        "aria-orientation": api.internal.orientation() === "vertical" ? "vertical" : void 0,
        "data-orientation": api.internal.orientation(),
        "data-activation-direction": state.direction
      }),
      on: {
        keydown: (event, { api }) => api.internal.onKeyDown(event)
      }
    }),
    tab: slot({
      role: "tab",
      focus: "roving",
      props: { value: "string", disabled: "boolean" },
      // Until there's a stop, the selected tab holds it, or with nothing
      // selected, the first enabled one claims it: those hear a change to null.
      // Tabs never read which panels are exiting, which changes on every
      // switch, and point only at their own panel.
      selects: selects({
        value: ({ key }) => [key, null],
        stop: ({ key }) => [key, null],
        exiting: [],
        kept: [],
        panels: ({ key }) => [key],
        elements: ({ key }) => [key]
      }),
      state: (state, { key, props, api }) => ({
        selected: api.internal.shows(state, key),
        disabled: !!props.disabled
      }),
      attrs: (state, part) => {
        const { id, key, props, api } = part;
        const selected = api.internal.shows(state, key);
        return {
          id: `${id}-tab-${idPart(key)}`,
          // On a link, `type` names the linked file's kind, so only a button gets one.
          type: (state.elements[key] ?? "button") === "button" ? "button" : void 0,
          tabindex: api.internal.roving.tabIndex(state, part),
          "aria-selected": String(selected),
          "aria-disabled": props.disabled ? "true" : void 0,
          "data-selected": selected ? "" : void 0,
          "data-disabled": props.disabled ? "" : void 0,
          "data-orientation": api.internal.orientation(),
          "data-activation-direction": state.direction
        };
      },
      // Only panels in the page can be pointed at.
      live: live((state, { id, key }) => ({
        "aria-controls": state.panels.includes(key) ? `${id}-panel-${idPart(key)}` : void 0
      })),
      press({ api, el, key, props }, event) {
        if (props.disabled) {
          event?.preventDefault();
          return;
        }
        if (opensElsewhere(event, el)) {
          return;
        }
        if (el && document.activeElement !== el) {
          el.focus({ preventScroll: true });
        }
        api.select(key, api.internal.pressDetails(event));
      },
      bind(el, part) {
        part.api.internal.setElement(part.key, el);
        part.api.internal.arrived(part.key, el);
        return part.api.internal.roving.bind(el, part);
      }
    }),
    "tab-icon": slot(
      itemIconPart({
        component: "tabs",
        item: '[role="tab"]',
        list: '[role="tablist"]'
      })
    ),
    indicator: slot({
      role: "presentation",
      props: { followHover: "boolean" },
      state: (state, { api }) => ({
        orientation: api.internal.orientation(),
        direction: state.direction
      }),
      attrs: (state, { api }) => ({
        "data-orientation": api.internal.orientation(),
        "data-activation-direction": state.direction
      }),
      bind(el, part) {
        const { api, store } = part;
        let value = store.get().value;
        return bindIndicator({
          followHover: () => !!part.props.followHover,
          list: () => api.internal.listElement() ?? el.parentElement,
          active: () => {
            const { value: value2 } = store.get();
            return value2 === null ? void 0 : api.internal.tabElement(value2);
          },
          itemSelector: '[role="tab"]',
          subscribe(remeasure) {
            const unsubscribe = store.subscribe(() => {
              if (store.get().value === value) {
                return;
              }
              value = store.get().value;
              el.setAttribute(
                "data-activation-direction",
                store.get().direction
              );
              remeasure();
            });
            const offTabsChange = api.internal.onTabsChange(remeasure);
            return () => {
              unsubscribe();
              offTabsChange();
            };
          },
          write: (box) => writeIndicator(el, box)
        });
      }
    }),
    panel: slot({
      role: "tabpanel",
      props: {
        value: "string",
        keepMounted: "boolean",
        hiddenUntilFound: "boolean"
      },
      // Panels never read the tab stop, which moves with every arrow key, or
      // which panels are in the page, and only ask whether they're exiting.
      // The one showing through the claim hears a change to or from null.
      selects: selects({
        value: ({ key }) => [key, null],
        stop: [],
        exiting: ({ key }) => [key],
        kept: ({ key }) => [key],
        panels: [],
        elements: []
      }),
      present: (state, { key, props, api }) => !!props.keepMounted || findable(state, props) || api.internal.shows(state, key) || state.exiting.includes(key) || state.kept.includes(key),
      state: (state, { key, api }) => ({
        selected: api.internal.shows(state, key)
      }),
      attrs: (state, { id, key, props, api }) => ({
        id: `${id}-panel-${idPart(key)}`,
        "aria-labelledby": `${id}-tab-${idPart(key)}`,
        ...hiddenAttrs(
          api.internal.shows(state, key) || state.exiting.includes(key),
          findable(state, props)
        ),
        "data-selected": api.internal.shows(state, key) ? "" : void 0,
        "data-orientation": api.internal.orientation(),
        "data-activation-direction": state.direction
      }),
      bind(el, part) {
        const { api, key, store } = part;
        const cleanups = [api.internal.registerPanel(key)];
        const found = bindFindable(el, {
          shown: () => api.internal.shows(store.get(), key) || store.get().exiting.includes(key),
          findable: () => findable(store.get(), part.props),
          reveal: (event) => api.select(key, { reason: "find-in-page", event })
        });
        cleanups.push(
          found,
          subscribe(part, found.check),
          onProps(part, found.check)
        );
        const tabStop = bindTabStop(el, () => true);
        cleanups.push(tabStop.stop);
        let stop;
        let selected = api.internal.shows(store.get(), key);
        if (selected && api.internal.isChanged()) {
          stop = animateIn(el);
        }
        cleanups.push(
          subscribe(part, () => {
            const { exiting } = store.get();
            if (api.internal.shows(store.get(), key) === selected) {
              return;
            }
            selected = !selected;
            stop?.();
            stop = void 0;
            el.toggleAttribute("data-selected", selected);
            if (selected) {
              stop = animateIn(el);
            } else if (exiting.includes(key)) {
              stop = animateOut(el, () => {
                stop = void 0;
                api.internal.finishExit(key);
              });
            }
          })
        );
        cleanups.push(() => stop?.());
        return () => cleanups.forEach((cleanup) => cleanup());
      }
    })
  }),
  agent: { actions: ["setValue"], closed: true, reveals: true }
});
var tabs = tabsPrimitive;

// node_modules/@ui-sdk/react/dist/tabs.js
var parts = createParts(tabs, {
  root: "div",
  list: "div",
  tab: "button",
  "tab-icon": "span",
  indicator: "span",
  panel: "div"
});
var Tabs = parts.Root;
var TabsList = parts.List;
var TabsTab = parts.Tab;
var TabsTabIcon = parts.TabIcon;
var TabsIndicator = parts.Indicator;
var TabsPanel = parts.Panel;

// src/desktop/componentes/Abas.tsx
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
function GrupoDeAbas({ inicial, valor, aoMudar, className, children }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    Tabs,
    {
      value: valor,
      defaultValue: valor === void 0 ? inicial : void 0,
      onValueChange: (id) => typeof id === "string" && aoMudar?.(id),
      className,
      children
    }
  );
}
var ABA = "tw:-mb-px tw:h-(--fx-aba) tw:border-b-2 tw:border-transparent tw:text-passo tw:text-muted tw:outline-none tw:hover:text-ink tw:focus-visible:shadow-foco tw:data-disabled:opacity-55 tw:data-selected:border-accent tw:data-selected:font-semibold tw:data-selected:text-ink";
function ListaDeAbas({ rotulo, abas, className }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(TabsList, { "aria-label": rotulo, className: cx("tw:flex tw:shrink-0 tw:gap-5", className), children: abas.map((aba) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(TabsTab, { value: aba.id, disabled: aba.desabilitada, className: ABA, children: [
    aba.rotulo,
    aba.erros ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      "span",
      {
        "aria-label": aba.erros === 1 ? "1 campo com erro" : aba.erros + " campos com erro",
        className: "tw:ml-1.5 tw:rounded-sm tw:bg-danger-soft tw:px-1 tw:text-cromado-rotulo tw:font-semibold tw:text-danger tw:tabular-nums",
        children: aba.erros
      }
    ) : null
  ] }, aba.id)) });
}
function PainelDeAba({ id, manterMontada, className, children }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(TabsPanel, { value: id, keepMounted: manterMontada, className: cx("tw:outline-none", className), children });
}
function Abas({ rotulo, abas, inicial, valor, aoMudar, manterMontadas }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(GrupoDeAbas, { valor, inicial: inicial ?? abas[0]?.id, aoMudar, className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ListaDeAbas, { rotulo, abas, className: "tw:border-b tw:border-line" }),
    abas.map((aba) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      PainelDeAba,
      {
        id: aba.id,
        manterMontada: manterMontadas,
        className: "tw:-mx-1 tw:min-h-0 tw:flex-1 tw:overflow-auto tw:px-1 tw:pt-3 tw:pb-1",
        children: aba.conteudo
      },
      aba.id
    ))
  ] });
}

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
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
var parts2 = createParts(combobox, {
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(HandleScope, { handle: combobox2, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ContainerContext.Provider, { value: container, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(SheetHeaderContext.Provider, { value: header, children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Placed, { value: place, children }),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Placed, { value: null, children: options.items && !own && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ComboboxContent, {}) }),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(FormInputs, { handle: combobox2 })
  ] }) }) });
}
var ComboboxLabel = parts2.Label;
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
var ComboboxTrigger = parts2.Trigger;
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
  const body = (state) => /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
    sheetHeader(combobox2, setHeader),
    typeof children === "function" ? children(state) : children ?? (state.items && combobox2.state.items && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ComboboxList, {}))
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
var listItems = (state) => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ComboboxItems, { items: state.items });
var ComboboxItem = parts2.Item;
var ComboboxItemIndicator = parts2.ItemIndicator;
var itemDecorations = /* @__PURE__ */ new Set([ComboboxItemIndicator]);
var ComboboxGroup = parts2.Group;
var ComboboxGroupLabel = parts2.GroupLabel;
var ComboboxSeparator = parts2.Separator;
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
var ComboboxStatus = parts2.Status;
var ComboboxClear = parts2.Clear;
var ComboboxArrow = parts2.Arrow;
function ComboboxItems({ items }) {
  const combobox2 = useCombobox();
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
function semAcento(texto) {
  return texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
}
function casa(item, procurado) {
  return semAcento(item.label ?? "").includes(semAcento(procurado));
}
function Procura({ aoBuscar, ...props }) {
  if (aoBuscar) return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(ProcuraNaBase, { ...props, aoBuscar });
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(ProcuraLocal, { ...props });
}
function ProcuraLocal({ opcoes, defaultValue, aoMudar, placeholder, semResultado, className, ...resto }) {
  const escolhiveis = opcoes.filter((opcao) => opcao.valor !== "" && opcao.rotulo.trim() !== "");
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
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
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "tw:relative tw:flex tw:min-w-0", children: [
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
            ComboboxInput,
            {
              autoComplete: "off",
              placeholder,
              className: cx(CONTROLE, "tw:pr-7 tw:data-open:border-accent", className)
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
            ComboboxTrigger,
            {
              tabIndex: -1,
              "aria-label": "Mostrar as opções",
              className: "tw:absolute tw:inset-y-0 tw:right-0 tw:grid tw:w-7 tw:place-items-center tw:text-muted tw:outline-none tw:data-disabled:opacity-55",
              children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Icone, { nome: "seta" })
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
          ComboboxContent,
          {
            sideOffset: 2,
            className: "tw:max-h-[min(var(--available-height),20rem)] tw:min-w-(--anchor-width) tw:overflow-auto tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-passo tw:text-ink tw:shadow-flutuante",
            children: [
              /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(ComboboxEmpty, { className: "tw:px-2 tw:py-1 tw:text-muted", children: escolhiveis.length === 0 ? placeholder ?? SEM_OPCOES : semResultado ?? "Nenhuma opção com este texto." }),
              /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(ComboboxList, { children: escolhiveis.map((opcao) => /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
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
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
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
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "tw:relative tw:flex tw:min-w-0", children: [
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
            ComboboxInput,
            {
              autoComplete: "off",
              placeholder,
              className: cx(CONTROLE, "tw:pr-7 tw:data-open:border-accent", className)
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
            ComboboxTrigger,
            {
              tabIndex: -1,
              "aria-label": "Mostrar as opções",
              className: "tw:absolute tw:inset-y-0 tw:right-0 tw:grid tw:w-7 tw:place-items-center tw:text-muted tw:outline-none tw:data-disabled:opacity-55",
              children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Icone, { nome: "seta" })
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
          ComboboxContent,
          {
            sideOffset: 2,
            className: "tw:max-h-[min(var(--available-height),20rem)] tw:min-w-(--anchor-width) tw:overflow-auto tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-passo tw:text-ink tw:shadow-flutuante",
            children: [
              /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(ComboboxEmpty, { className: "tw:px-2 tw:py-1 tw:text-muted", children: busca.query.trim() === "" ? placeholder ?? SEM_OPCOES : semResultado ?? NADA_CASOU }),
              /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(ComboboxList, { children: busca.items.map((item) => /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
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
var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);
var TriggerContext = React4.createContext(null);
var text = (state) => state.text;
function dialogParts(primitive, name, viewport) {
  const parts4 = createParts(primitive, {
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
    return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(HandleScope, { handle, children: /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(ContainerContext2.Provider, { value: container, children }) });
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
    return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(TriggerContext.Provider, { value: { shortcut }, children: /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
      Connected,
      {
        primitive,
        controller,
        fallback: unconnected,
        children: /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(parts4.Trigger, { ...props })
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
      return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(ShortcutPart, { inherited: trigger?.shortcut, ...props });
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
    Title: parts4.Title,
    Description: parts4.Description,
    Close: parts4.Close,
    Shortcut
  };
}

// node_modules/@ui-sdk/react/dist/dialog.js
var import_jsx_runtime5 = __toESM(require_jsx_runtime(), 1);
var parts3 = dialogParts(dialog, "Dialog", sheetViewport);
var Dialog = parts3.Root;
var DialogBackdrop = parts3.Backdrop;
var DialogContent = parts3.Content;
var DialogTitle = parts3.Title;
var DialogDescription = parts3.Description;
var DialogClose = parts3.Close;
var DialogShortcut = parts3.Shortcut;

// src/desktop/componentes/Janela.tsx
var React5 = __toESM(require_react(), 1);
var import_jsx_runtime6 = __toESM(require_jsx_runtime(), 1);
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
  return /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)(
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
        /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(DialogBackdrop, { className: acima ? "tw:absolute tw:inset-0 tw:z-4 tw:bg-veu" : "tw:absolute tw:inset-0 tw:z-2 tw:bg-veu" }),
        /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
          DialogContent,
          {
            ref: conteudo,
            inline: true,
            style: { width: largura },
            className: "tw:absolute tw:top-12 tw:left-1/2 tw:flex tw:max-h-[calc(100%-4rem)] tw:max-w-[calc(100%-2rem)] tw:-translate-x-1/2 tw:flex-col tw:overflow-hidden tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:text-ink tw:shadow-flutuante tw:outline-none " + (acima ? "tw:z-5" : "tw:z-3") + (alta ? " tw:h-[calc(100%-4rem)]" : ""),
            children: /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(LugarDosAtalhosProvider, { value: lugar, children: /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)(PedidosDaJanela.Provider, { value: pedidos, children: [
              /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(DialogTitle, { className: "tw:shrink-0 tw:border-b tw:border-line tw:bg-header tw:px-3 tw:py-2 tw:text-cromado-titulo tw:font-semibold", children: titulo }),
              /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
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
                /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)(
                  "div",
                  {
                    role: "alert",
                    className: "tw:flex tw:shrink-0 tw:items-center tw:justify-end tw:gap-2 tw:border-t tw:border-line tw:bg-header tw:px-3 tw:py-2",
                    children: [
                      /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("span", { className: "tw:mr-auto tw:font-medium tw:text-atencao", children: "Há alterações não gravadas." }),
                      /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(Botao, { autoFocus: true, onClick: continuar, children: "Continuar editando" }),
                      /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(Botao, { variante: "perigo", onClick: aoFechar, children: "Descartar" })
                    ]
                  },
                  "pergunta"
                )
              ) : rodape && /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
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
  GrupoDeAbas,
  ListaDeAbas,
  PainelDeAba,
  Abas,
  Procura,
  useJanela,
  Janela
};
