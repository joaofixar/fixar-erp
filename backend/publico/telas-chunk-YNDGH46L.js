/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  controlRender,
  useFieldControl
} from "./telas-chunk-DDEUZUSL.js";
import {
  CONTROLE,
  Connected,
  HandleScope,
  Icone,
  createParts,
  cx,
  definePrimitive,
  filterAttribute,
  initialSelectState,
  pointerModalAttribute,
  readIn,
  renderElement,
  renderPopup,
  require_jsx_runtime,
  require_react,
  selectApi,
  selectSlots,
  sheetViewport,
  slotIn,
  syncSelectState,
  useControllerEntry,
  useHandle,
  useNearest,
  useOwnContainer,
  usePart,
  usePopupContainer,
  usePrimitive
} from "./telas-chunk-GSELL4XN.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// node_modules/@ui-sdk/core/dist/components/select/select.js
var selectPrimitive = /* @__PURE__ */ definePrimitive({
  name: "select",
  options: {
    container: "value",
    value: "string",
    defaultValue: "string",
    onValueChange: "callback",
    open: "boolean",
    defaultOpen: "boolean",
    onOpenChange: "callback",
    onOpenChangeComplete: "callback",
    multiple: "boolean",
    items: "value",
    emptyItems: "value",
    query: "string",
    defaultQuery: "string",
    onQueryChange: "callback",
    filter: filterAttribute(["contains", "startsWith"], "contains"),
    status: "string",
    onLoadMore: "callback",
    announcement: "value",
    placeholder: "string",
    itemToValue: "value",
    itemToLabel: "value",
    isItemEqualToValue: "value",
    onHighlight: "callback",
    loop: "boolean",
    virtualFocus: "boolean",
    modal: pointerModalAttribute,
    presentation: "string",
    disabled: "boolean",
    readOnly: "boolean",
    required: "boolean",
    name: "string",
    form: "string",
    autoComplete: "string",
    controller: "value",
    dismissible: "boolean",
    onDismissAttempt: "callback"
  },
  state: initialSelectState,
  live: ["highlighted", "labels"],
  controlled: ["open", "value", "query"],
  sync: syncSelectState,
  api: selectApi,
  // An arrow function, so TypeScript infers the slot names before it checks the parts.
  slots: (slot) => selectSlots(slot),
  agent: {
    actions: ["setOpen", "setValue", "clear", "setQuery"],
    closed: true
  }
});
var select = selectPrimitive;

// node_modules/@ui-sdk/react/dist/select.js
var React2 = __toESM(require_react(), 1);

// node_modules/@ui-sdk/react/dist/children.js
var React = __toESM(require_react(), 1);
function hasChild(children, type) {
  for (const child of React.Children.toArray(children)) {
    if (React.isValidElement(child) && (child.type === type || hasChild(child.props.children, type))) {
      return true;
    }
  }
  return false;
}
var PlacedContext = React.createContext(null);
function usePlacedContent(wanted) {
  const placed = React.useRef(0);
  const rendersOwn = React.useRef(wanted);
  const [, rerender] = React.useReducer((count) => count + 1, 0);
  const seen = placed.current > 0;
  React.useLayoutEffect(() => {
    rendersOwn.current = wanted;
    if (wanted && placed.current > 0 !== seen) {
      rerender();
    }
  });
  const register = React.useCallback(() => {
    placed.current += 1;
    if (rendersOwn.current) {
      rerender();
    }
    return () => {
      placed.current -= 1;
      if (rendersOwn.current && !placed.current) {
        rerender();
      }
    };
  }, []);
  return [seen, register];
}
var Placed = PlacedContext.Provider;
function usePlaceContent() {
  const register = React.useContext(PlacedContext);
  React.useLayoutEffect(() => register?.(), [register]);
}
var notLabelKey = /* @__PURE__ */ Symbol.for("ui-sdk.not-label");
function learnLabels(internal, children, skip) {
  internal.learnLabels((keys) => {
    const found = [];
    const text = (node) => typeof node === "string" || typeof node === "number" ? String(node) : Array.isArray(node) ? node.map(text).join("") : React.isValidElement(node) && !skip.has(node.type) && !node.type[notLabelKey] && !node.props["aria-hidden"] ? text(node.props.children) : "";
    const visit = (node) => {
      if (Array.isArray(node)) {
        return node.forEach(visit);
      }
      if (!React.isValidElement(node)) {
        return;
      }
      const { value, label, children: children2 } = node.props;
      if (value === void 0 || typeof node.type === "string" || !keys.has(internal.keyOf(value))) {
        return visit(children2);
      }
      const shown = typeof label === "string" ? label : text(children2).replace(/\s+/g, " ").trim();
      if (shown) {
        found.push({ value, label: shown });
      }
    };
    visit(children);
    return found;
  });
}

// node_modules/@ui-sdk/react/dist/form-inputs.js
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
function FormInputs({ handle }) {
  const inputs = ({ value, ...input }) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("textarea", { ...input, defaultValue: value }),
    handle.state.multiple && readIn(handle, () => handle.api.internal.serialized()).map(
      (key) => {
        const { value: value2, ...hidden } = slotIn(handle, "value-input", {
          id: key,
          value: key
        });
        return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("input", { ...hidden, defaultValue: value2 }, key);
      }
    )
  ] });
  return usePart(handle, "form-input", {}, { render: inputs }, "textarea");
}

// node_modules/@ui-sdk/react/dist/list-items.js
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
function ListItems({
  items,
  parts: parts2,
  keyOf
}) {
  const { Item, Group, GroupLabel, Separator } = parts2;
  return items.map((entry, index) => {
    if (typeof entry === "string") {
      return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Item, { value: entry, children: entry }, entry);
    }
    if ("type" in entry && entry.type === "separator") {
      return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Separator, {}, `separator-${index}`);
    }
    if ("type" in entry && entry.type === "group") {
      return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(Group, { children: [
        entry.label && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(GroupLabel, { children: entry.label }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ListItems, { items: entry.items, parts: parts2, keyOf })
      ] }, `group-${entry.label ?? index}`);
    }
    const { value, label, disabled, keywords } = entry;
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Item,
      {
        value,
        label,
        disabled,
        ...keywords && { keywords },
        children: label
      },
      keyOf(value)
    );
  });
}

// node_modules/@ui-sdk/react/dist/select.js
var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
var parts = createParts(select, {
  label: "div",
  input: "input",
  status: "div",
  item: "div",
  "item-indicator": "span",
  group: "div",
  "group-label": "div",
  separator: "div",
  clear: "button",
  arrow: "div",
  "scroll-up-arrow": "div",
  "scroll-down-arrow": "div"
});
var ContainerContext = React2.createContext(void 0);
function useSelect() {
  return useHandle(select);
}
function Select({
  children,
  container,
  ...options
}) {
  const field = useFieldControl();
  const select2 = usePrimitive(select, {
    ...options,
    name: options.name ?? field?.name,
    disabled: options.disabled || field?.disabled
  });
  useControllerEntry(options.controller, select2);
  learnLabels(select2.api.internal, children, itemDecorations);
  const found = hasChild(children, SelectContent);
  const [placed, place] = usePlacedContent(!!options.items && !found);
  const own = placed || found;
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(HandleScope, { handle: select2, children: /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(ContainerContext.Provider, { value: container, children: [
    /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Placed, { value: place, children }),
    /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Placed, { value: null, children: options.items && !own && /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(SelectContent, {}) }),
    /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(FormInputs, { handle: select2 })
  ] }) });
}
var SelectLabel = parts.Label;
function SelectTrigger({
  disabled,
  controller,
  render,
  ...props
}) {
  const field = useFieldControl(props);
  const unconnected = () => renderElement(
    "button",
    { type: "button", disabled, ...props },
    controlRender(field, "button", render),
    {
      open: false,
      disabled: !!disabled,
      readOnly: false,
      required: false,
      placeholder: true
    }
  );
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
    Connected,
    {
      primitive: select,
      controller,
      fallback: unconnected,
      children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
        TriggerPart,
        {
          field,
          disabled,
          render,
          ...props
        }
      )
    }
  );
}
function TriggerPart({
  field,
  disabled,
  render,
  children = /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(SelectValue, {}),
  ...props
}) {
  const element = {
    ...props,
    children,
    render: controlRender(field, "button", render)
  };
  return usePart(
    select,
    "trigger",
    { disabled, named: !!field || props["aria-labelledby"] != null },
    element,
    "button"
  );
}
var unselected = {
  value: null,
  label: "",
  labels: [],
  placeholder: true
};
function SelectValue({
  placeholder,
  maxLabels,
  getMoreLabel,
  render,
  children,
  ...props
}) {
  if (!useNearest(select)) {
    return renderElement(
      "span",
      { ...props, children: children ?? placeholder ?? null },
      render,
      unselected
    );
  }
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
    ValuePart,
    {
      part: { placeholder, maxLabels, getMoreLabel },
      render,
      props,
      children
    }
  );
}
function ValuePart({
  part,
  render,
  props,
  children
}) {
  const select2 = useSelect();
  const { placeholder } = part;
  const content = (state) => typeof children === "function" ? children(state) : children ?? (state.placeholder ? placeholder ?? select2.state.placeholder ?? null : state.label);
  return usePart(
    select2,
    "value",
    part,
    { ...props, children: content, render },
    "span"
  );
}
function SelectContent({
  side,
  align,
  sideOffset,
  alignOffset,
  collisionPadding,
  arrowPadding,
  anchor,
  alignItemWithTrigger,
  keepMounted,
  container,
  render,
  children,
  ...props
}) {
  usePlaceContent();
  const select2 = useSelect();
  const target = usePopupContainer(useOwnContainer(container, ContainerContext));
  const content = {
    side,
    align,
    sideOffset,
    alignOffset,
    collisionPadding,
    arrowPadding,
    anchor,
    alignItemWithTrigger,
    keepMounted
  };
  const body = (state) => typeof children === "function" ? children(state) : children ?? (state.items && select2.state.items && /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(SelectItems, { items: state.items }));
  const element = usePart(select2, "content", content, {
    ...props,
    children: body,
    render: sheetViewport(select2, render)
  });
  return element && renderPopup(element, target);
}
var SelectInput = parts.Input;
var SelectStatus = parts.Status;
var SelectItem = parts.Item;
var SelectItemIndicator = parts.ItemIndicator;
var itemDecorations = /* @__PURE__ */ new Set([SelectItemIndicator]);
var SelectGroup = parts.Group;
var SelectGroupLabel = parts.GroupLabel;
var SelectSeparator = parts.Separator;
var SelectClear = parts.Clear;
var SelectArrow = parts.Arrow;
var SelectScrollUpArrow = parts.ScrollUpArrow;
var SelectScrollDownArrow = parts.ScrollDownArrow;
function SelectItems({ items }) {
  const select2 = useSelect();
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
    ListItems,
    {
      items,
      parts: listParts,
      keyOf: select2.api.internal.keyOf
    }
  );
}
var listParts = {
  Item: SelectItem,
  Group: SelectGroup,
  GroupLabel: SelectGroupLabel,
  Separator: SelectSeparator
};

// src/desktop/componentes/Escolha.tsx
var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);
var SEM_OPCOES = "Nenhuma opção disponível.";
function comRotulo(opcao) {
  return opcao.rotulo.trim() !== "";
}
function Escolha({ opcoes, defaultValue, aoMudar, placeholder, className, ...resto }) {
  const mostradas = opcoes.filter(comRotulo);
  const valorInicial = mostradas.some((opcao) => opcao.valor === defaultValue) ? defaultValue : void 0;
  return /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)(
    Select,
    {
      ...resto,
      items: mostradas.map((opcao) => ({ value: opcao.valor, label: opcao.rotulo })),
      defaultValue: valorInicial,
      onValueChange: (valor) => aoMudar?.(typeof valor === "string" ? valor : ""),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)(
          SelectTrigger,
          {
            className: cx(
              CONTROLE,
              "tw:inline-flex tw:items-center tw:justify-between tw:gap-1.5 tw:text-left tw:data-open:border-accent",
              className
            ),
            children: [
              /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(SelectValue, { className: "tw:min-w-0 tw:truncate", placeholder }),
              /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Icone, { nome: "seta", className: "tw:text-muted" })
            ]
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
          SelectContent,
          {
            sideOffset: 2,
            className: "tw:max-h-(--available-height) tw:min-w-(--anchor-width) tw:overflow-auto tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-passo tw:text-ink tw:shadow-flutuante",
            children: mostradas.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("div", { className: "tw:px-2 tw:py-1 tw:text-muted", children: placeholder ?? SEM_OPCOES }) : mostradas.map((opcao) => /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
              SelectItem,
              {
                value: opcao.valor,
                className: "tw:flex tw:h-campo tw:items-center tw:rounded-sm tw:px-2 tw:outline-none tw:data-highlighted:bg-accent-soft tw:data-selected:font-semibold",
                children: opcao.rotulo
              },
              opcao.valor === "" ? "vazio" : opcao.valor
            ))
          }
        )
      ]
    }
  );
}

export {
  hasChild,
  usePlacedContent,
  Placed,
  usePlaceContent,
  learnLabels,
  FormInputs,
  ListItems,
  SEM_OPCOES,
  Escolha
};
