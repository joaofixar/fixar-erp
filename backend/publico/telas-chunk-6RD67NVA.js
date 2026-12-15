/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  bindFindable,
  hiddenAttrs
} from "./telas-chunk-HZ2HN2F5.js";
import {
  bindTabStop,
  buttonElement,
  createChange,
  createParts,
  createRovingFocus,
  cx,
  definePrimitive,
  deriveFromOptions,
  idPart,
  itemIconPart,
  live,
  moveIndex,
  opensElsewhere,
  orientationOf,
  require_jsx_runtime,
  resolveSource,
  scrollToShow,
  stepFor
} from "./telas-chunk-BUBGMSIA.js";
import {
  isRTL
} from "./telas-chunk-PTGA4RXY.js";
import {
  animateIn,
  animateOut,
  onProps,
  selects,
  subscribe
} from "./telas-chunk-I6QYNWBF.js";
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
        const { elements } = store.get();
        if ((elements[key] ?? "button") !== element2) {
          store.set({ elements: { ...elements, [key]: element2 } });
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
function Abas({ rotulo, abas, inicial, valor, aoMudar, manterMontadas, plana = false, maiusculas = false }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(GrupoDeAbas, { valor, inicial: inicial ?? abas[0]?.id, aoMudar, className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      ListaDeAbas,
      {
        rotulo,
        abas,
        className: cx(
          "tw:border-b tw:border-line",
          plana && "tw:gap-4 tw:px-2.5",
          // O tamanho e a caixa vão no próprio role="tab": o ui-sdk fixa o texto dele.
          maiusculas && "tw:[&_[role=tab]]:text-cromado-rotulo tw:[&_[role=tab]]:uppercase tw:[&_[role=tab]]:tracking-wide"
        )
      }
    ),
    abas.map((aba) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      PainelDeAba,
      {
        id: aba.id,
        manterMontada: manterMontadas,
        className: plana ? "tw:min-h-0 tw:flex-1 tw:overflow-auto" : "tw:-mx-1 tw:min-h-0 tw:flex-1 tw:overflow-auto tw:px-1 tw:pt-3 tw:pb-1",
        children: aba.conteudo
      },
      aba.id
    ))
  ] });
}

export {
  GrupoDeAbas,
  ListaDeAbas,
  PainelDeAba,
  Abas
};
