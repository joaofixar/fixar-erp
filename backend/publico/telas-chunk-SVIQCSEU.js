/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Button,
  Icone,
  createParts,
  cx,
  definePrimitive,
  require_jsx_runtime,
  require_react,
  require_react_dom
} from "./telas-chunk-THPVCW3M.js";
import {
  isRTL
} from "./telas-chunk-PTGA4RXY.js";
import {
  selects
} from "./telas-chunk-6KNMIWXB.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/componentes/Carregando.tsx
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
function Carregando({ texto = "Carregando…", area = false, className }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "div",
    {
      role: "status",
      "aria-live": "polite",
      className: cx(
        "tw:flex tw:items-center tw:gap-2 tw:text-passo tw:text-muted tw:animate-surgir",
        area && "tw:h-full tw:min-h-24 tw:flex-1 tw:justify-center",
        className
      ),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Icone, { nome: "carregando", className: "tw:animate-spin tw:motion-reduce:animate-none" }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { children: texto })
      ]
    }
  );
}

// src/desktop/componentes/Grade.tsx
var React = __toESM(require_react(), 1);
var import_react_dom = __toESM(require_react_dom(), 1);

// node_modules/@ui-sdk/core/dist/foundation/focus/grid-focus.js
var sameCell = (a, b) => !!a && !!b && a.row === b.row && a.col === b.col;
var cellName = (cell) => `${cell.row}:${cell.col}`;
var byCell = {
  values: ({ props }) => [cellName(props)],
  moved(previous, next, notify) {
    if (!previous || !next) {
      return true;
    }
    notify(cellName(previous));
    notify(cellName(next));
  }
};
function createGridFocus(context, options) {
  const { store } = context;
  const cells = /* @__PURE__ */ new Map();
  const active = () => store.get()[options.key];
  let pending = null;
  let first;
  const allowed = (cell) => cell.row >= 0 && cell.col >= 0 && cell.row < options.rows() && cell.col < options.cols() && !options.disabled?.(cell);
  function firstAllowed(state) {
    const rows = options.rows();
    const cols = options.cols();
    const current = context.options();
    if (first?.state === state && first.options === current && first.rows === rows && first.cols === cols) {
      return first.cell;
    }
    let cell = null;
    for (let row = 0; row < rows && !cell; row++) {
      for (let col = 0; col < cols && !cell; col++) {
        if (allowed({ row, col })) {
          cell = { row, col };
        }
      }
    }
    first = { state, options: current, rows, cols, cell };
    return cell;
  }
  function step(cell, dr, dc) {
    let next = { row: cell.row + dr, col: cell.col + dc };
    while (next.row >= 0 && next.col >= 0 && next.row < options.rows() && next.col < options.cols()) {
      if (allowed(next)) {
        return next;
      }
      next = { row: next.row + dr, col: next.col + dc };
    }
    return cell;
  }
  function end(forward) {
    const rows = options.rows();
    const col = forward ? -1 : options.cols();
    for (let i = 0; i < rows; i++) {
      const row = forward ? i : rows - 1 - i;
      const cell = step({ row, col }, 0, forward ? 1 : -1);
      if (cell.col !== col) {
        return cell;
      }
    }
  }
  function places() {
    const rendered = new Map(cells);
    for (const part of context.parts()) {
      const props = part.props;
      if (part.el && cells.has(part.el) && typeof props.row === "number" && typeof props.col === "number") {
        rendered.set(part.el, { row: props.row, col: props.col });
      }
    }
    return rendered;
  }
  function elementAt(cell) {
    let found;
    for (const [el, place] of places()) {
      if (sameCell(place, cell)) {
        found = el;
      }
    }
    return found;
  }
  function focusElement(cell) {
    const el = elementAt(cell);
    if (el?.isConnected) {
      pending = null;
      if (el.ownerDocument.activeElement !== el) {
        el.focus({ preventScroll: false });
      }
    } else {
      pending = cell;
    }
  }
  const api = {
    /** The active cell, which has the tab stop. */
    active,
    /**
     * `"0"` for the active cell, else `"-1"`, for a `tabindex` attribute. Before
     * the grid is entered, the first cell that isn't disabled has it, row by row.
     */
    tabIndex(state, cell) {
      return sameCell(
        state[options.key] ?? firstAllowed(state),
        cell
      ) ? "0" : "-1";
    },
    /** Whether a cell is the active one. */
    isActive(state, cell) {
      return sameCell(state[options.key], cell);
    },
    /** Where a joined cell's element is now, like the one under a dragging pointer. */
    placeOf: (el) => places().get(el),
    /** Joins a rendered cell, so focus can reach it. Return its cleanup from the slot's `bind`. */
    bind(el, cell) {
      cells.delete(el);
      cells.set(el, { row: cell.row, col: cell.col });
      if (sameCell(pending, cell)) {
        queueMicrotask(() => sameCell(pending, cell) && focusElement(cell));
      }
      return () => {
        cells.delete(el);
      };
    },
    /** Makes a cell active and focuses it, scrolling it in through `reveal` first. */
    focus(cell, details = {
      reason: "imperative"
    }) {
      if (!allowed(cell)) {
        return false;
      }
      const from = active();
      if (!sameCell(from, cell)) {
        store.set({
          [options.key]: { row: cell.row, col: cell.col }
        });
      }
      options.reveal?.(cell);
      focusElement(cell);
      if (!sameCell(from, cell)) {
        options.onMove?.(cell, {
          from,
          reason: details.reason,
          event: details.event,
          shift: !!details.shift
        });
      }
      return true;
    },
    /**
     * Handles a key pressed in the grid and returns whether it moved. Arrows
     * move a cell, flipped left to right in right-to-left text; Home and End
     * go to the row's ends, or with Control (Command on a Mac) the grid's;
     * Page Up and Page Down move `pageSize` rows.
     */
    keydown(event) {
      if (event.defaultPrevented || event.altKey) {
        return false;
      }
      const from = active() ?? firstAllowed(store.get());
      if (!from) {
        return false;
      }
      const rtl = event.target instanceof Element && isRTL(event.target);
      const page = options.pageSize?.() ?? 10;
      const last = { row: options.rows() - 1, col: options.cols() - 1 };
      let to;
      const ctrl = event.ctrlKey || event.metaKey;
      if (event.key === "ArrowUp" && !ctrl) {
        to = step(from, -1, 0);
      } else if (event.key === "ArrowDown" && !ctrl) {
        to = step(from, 1, 0);
      } else if (event.key === "ArrowLeft" && !ctrl) {
        to = step(from, 0, rtl ? 1 : -1);
      } else if (event.key === "ArrowRight" && !ctrl) {
        to = step(from, 0, rtl ? -1 : 1);
      } else if (event.key === "Home") {
        to = ctrl ? end(true) : step({ row: from.row, col: -1 }, 0, 1);
      } else if (event.key === "End") {
        to = ctrl ? end(false) : step({ row: from.row, col: last.col + 1 }, 0, -1);
      } else if (event.key === "PageUp") {
        to = step(
          { row: Math.max(0, from.row - page) + 1, col: from.col },
          -1,
          0
        );
      } else if (event.key === "PageDown") {
        to = step(
          { row: Math.min(last.row, from.row + page) - 1, col: from.col },
          1,
          0
        );
      }
      if (!to) {
        return false;
      }
      event.preventDefault();
      return api.focus(to, {
        reason: "list-navigation",
        event,
        shift: event.shiftKey
      });
    }
  };
  return api;
}

// src/desktop/componentes/grade-primitivo.ts
var grade = definePrimitive({
  name: "grade",
  options: { linhas: "number", colunas: "number", porPagina: "number", onAbrir: "callback", onMarcar: "callback", onMarcarCelula: "callback", focaNoClique: "boolean", editavel: "callback", onEditar: "callback" },
  state: (_opcoes) => ({ ativa: null }),
  api: (context) => {
    const foco = createGridFocus(context, {
      key: "ativa",
      rows: () => context.options().linhas,
      cols: () => context.options().colunas,
      pageSize: () => context.options().porPagina ?? 10
    });
    context.onOptions((opcoes) => {
      const ativa = context.store.get().ativa;
      if (ativa && (ativa.row >= opcoes.linhas || ativa.col >= opcoes.colunas)) {
        context.store.set({ ativa: null });
      }
    });
    return {
      foco,
      abrir: (linha) => context.options().onAbrir?.(linha),
      focaNoClique: () => context.options().focaNoClique === true,
      // false: a grade não marca linhas, e o Espaço segue o caminho dele.
      marcar: (linha) => {
        const marcar = context.options().onMarcar;
        marcar?.(linha);
        return marcar !== void 0;
      },
      editavel: (coluna) => context.options().editavel?.(coluna) === true,
      editar: (linha, coluna) => context.options().onEditar?.(linha, coluna),
      marcarCelula: (linha, coluna) => context.options().onMarcarCelula?.(linha, coluna) === true
    };
  },
  slots: (slot) => ({
    root: slot({
      role: "grid",
      keys: { none: "O foco fica na célula, e o keydown dela trata as teclas." }
    }),
    linha: slot({
      props: { id: "string" },
      role: "row"
    }),
    titulo: slot({
      props: { id: "string" },
      role: "columnheader"
    }),
    celula: slot({
      props: { id: "string", row: "number", col: "number" },
      role: "gridcell",
      focus: "roving",
      selects: selects({ ativa: byCell }),
      keys: ["ArrowUp", "ArrowDown", "ArrowLeft", "ArrowRight", "Home", "End", "mod+Home", "mod+End", "PageUp", "PageDown", "Enter", "F2", " "],
      attrs: (state, { props, api }) => ({
        tabindex: api.foco.tabIndex(state, props),
        "data-ativa": api.foco.isActive(state, props) ? "" : void 0
      }),
      press: ({ api, props }) => {
        if (!api.editavel(props.col) && !api.marcarCelula(props.row, props.col) && !api.focaNoClique()) api.abrir(props.row);
      },
      on: {
        keydown: (evento, { api, props }) => {
          if (api.foco.keydown(evento)) return;
          if ((evento.key === "Enter" || evento.key === "F2") && api.editavel(props.col)) {
            evento.preventDefault();
            api.editar(props.row, props.col);
          } else if (evento.key === "Enter") {
            evento.preventDefault();
            api.abrir(props.row);
          }
          if (evento.key === " " && (api.marcarCelula(props.row, props.col) || api.marcar(props.row))) evento.preventDefault();
        },
        dblclick: (_evento, { api, props }) => {
          if (api.editavel(props.col)) api.editar(props.row, props.col);
          else if (api.focaNoClique()) api.abrir(props.row);
        },
        pointerdown: (evento, { api, props }) => {
          api.foco.focus(props, { reason: "item-press", event: evento });
        }
      },
      bind: (el, { api, props }) => api.foco.bind(el, props)
    })
  }),
  agent: { actions: ["abrir", "marcar", "marcarCelula", "editar"] }
});

// src/desktop/componentes/Grade.tsx
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
var {
  Root: Raiz,
  Linha,
  Titulo,
  Celula
} = createParts(grade, {
  root: "table",
  linha: "tr",
  titulo: "th",
  celula: "td"
});
var TONS_DA_ETIQUETA = {
  sucesso: {
    fundo: "tw:bg-success-soft tw:text-success",
    ponto: "tw:bg-success"
  },
  perigo: { fundo: "tw:bg-danger-soft tw:text-danger", ponto: "tw:bg-danger" },
  atencao: {
    fundo: "tw:bg-atencao/12 tw:text-atencao",
    ponto: "tw:bg-atencao"
  },
  info: { fundo: "tw:bg-accent-soft tw:text-accent", ponto: "tw:bg-accent" },
  neutro: { fundo: "tw:bg-hover tw:text-ink", ponto: "tw:bg-muted" },
  apagado: {
    fundo: "tw:bg-hover tw:text-muted tw:line-through",
    ponto: "tw:bg-line-strong"
  },
  andamento: {
    fundo: "tw:bg-accent-soft tw:text-accent",
    ponto: "tw:bg-accent"
  }
};
function pontoDoTom(tom) {
  return TONS_DA_ETIQUETA[tom].ponto;
}
function tomDoTexto(tons, texto) {
  if (!tons) return null;
  const chave = texto.trim().toLocaleLowerCase("pt-BR");
  return tons[chave] ?? tons[chave.split(" - ")[0] ?? ""] ?? null;
}
function numeroDaCelula(texto) {
  const limpo = texto.trim().replace(/\./g, "").replace(",", ".");
  if (!/^-?\d+(\.\d+)?$/.test(limpo)) return null;
  return Number(limpo);
}
function dataVencida(texto, hoje = /* @__PURE__ */ new Date()) {
  const br = /^(\d{2})\/(\d{2})\/(\d{4})/.exec(texto.trim());
  const iso = /^(\d{4})-(\d{2})-(\d{2})/.exec(texto.trim());
  const [ano, mes, dia] = br ? [br[3], br[2], br[1]] : iso ? [iso[1], iso[2], iso[3]] : [];
  if (!ano || !mes || !dia) return false;
  const data = new Date(Number(ano), Number(mes) - 1, Number(dia));
  const inicioDeHoje = new Date(
    hoje.getFullYear(),
    hoje.getMonth(),
    hoje.getDate()
  );
  return data.getTime() < inicioDeHoje.getTime();
}
function ComNumerosEmLink({
  texto,
  aoAbrir
}) {
  const itens = texto.split(", ");
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(import_jsx_runtime2.Fragment, { children: itens.map((item, indice) => {
    const achado = /^(\d+)(.*)$/s.exec(item);
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(React.Fragment, { children: [
      indice > 0 && ", ",
      achado?.[1] ? /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Button,
          {
            "data-fx-abre": achado[1],
            className: "tw:cursor-pointer tw:font-medium tw:text-accent tw:underline-offset-2 tw:hover:underline",
            onClick: (evento) => {
              evento.stopPropagation();
              aoAbrir(achado[1] ?? "");
            },
            onKeyDown: (evento) => evento.stopPropagation(),
            children: achado[1]
          }
        ),
        achado[2]
      ] }) : item
    ] }, indice);
  }) });
}
function EtiquetaDeStatus({
  tom,
  children
}) {
  const cores = TONS_DA_ETIQUETA[tom];
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
    "span",
    {
      className: cx(
        "tw:inline-flex tw:items-center tw:gap-1.5 tw:rounded-full tw:px-2 tw:py-px tw:font-medium tw:whitespace-nowrap",
        cores.fundo
      ),
      children: [
        tom === "andamento" ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Icone,
          {
            nome: "carregando",
            className: "tw:animate-spin tw:motion-reduce:animate-none"
          }
        ) : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          "span",
          {
            "aria-hidden": true,
            className: cx("tw:size-1.5 tw:shrink-0 tw:rounded-full", cores.ponto)
          }
        ),
        children
      ]
    }
  );
}
var ALINHAR = {
  esquerda: "tw:text-left",
  centro: "tw:text-center",
  direita: "tw:text-right tw:tabular-nums"
};
function Caixa({
  marcada,
  parcial = false,
  ocupada = false,
  rotulo,
  aoMudar
}) {
  const caixa = React.useRef(null);
  React.useEffect(() => {
    if (caixa.current) caixa.current.indeterminate = parcial;
  }, [parcial]);
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
    "input",
    {
      ref: caixa,
      type: "checkbox",
      tabIndex: -1,
      "aria-label": rotulo,
      checked: marcada,
      disabled: ocupada,
      "aria-busy": ocupada || void 0,
      onChange: aoMudar,
      className: "tw:block tw:size-3.5 tw:cursor-pointer tw:accent-accent"
    }
  );
}
var PASSO_DO_ARRASTE = 4;
var PASSO_DA_LARGURA = 16;
var MOTIVO_ULTIMA = "A grade precisa de ao menos uma coluna visível.";
var MOTIVO_MINIMO = "A coluna já está no tamanho do rótulo e dos ícones.";
function quedaNoPonto(rolagem, id, x) {
  const caixas = [
    ...rolagem.querySelectorAll("[data-fx-coluna]")
  ].flatMap((th) => {
    if (th.hasAttribute("data-fx-congelada")) return [];
    const coluna = th.dataset.fxColuna;
    return coluna ? [{ id: coluna, caixa: th.getBoundingClientRect() }] : [];
  });
  const origem = caixas.findIndex((item) => item.id === id);
  const primeira = caixas[0];
  if (origem < 0 || !primeira) return null;
  let bruto = 0;
  for (const item of caixas) {
    if (x > item.caixa.left + item.caixa.width / 2) bruto += 1;
    else break;
  }
  const indice = bruto > origem ? bruto - 1 : bruto;
  if (indice === origem) return null;
  const referencia = bruto < caixas.length ? caixas[bruto]?.caixa.left : caixas[caixas.length - 1]?.caixa.right;
  if (referencia === void 0) return null;
  const topo = primeira.caixa.top;
  return {
    indice,
    marca: {
      left: referencia,
      top: topo,
      height: Math.max(
        rolagem.getBoundingClientRect().bottom - topo,
        primeira.caixa.height
      )
    }
  };
}
var MOTIVO_ESQUERDA = "Esta é a primeira coluna.";
var MOTIVO_DIREITA = "Esta é a última coluna.";
var MOTIVO_CONGELADA = "A coluna congelada está à esquerda.";
function estiloDaLargura(px) {
  if (!px) return void 0;
  return { width: px, minWidth: px, maxWidth: px };
}
function estiloDaColuna(px, esquerda) {
  const largura = estiloDaLargura(px);
  if (esquerda === void 0) return largura;
  return { ...largura, left: esquerda };
}
function minimoDoCabecalho(th) {
  const rotulo = th.querySelector("[data-fx-rotulo]");
  const icones = th.querySelector("[data-fx-icones]");
  if (!rotulo || !icones) return 1;
  const faixa = document.createRange();
  faixa.selectNodeContents(rotulo);
  const texto = faixa.getBoundingClientRect().width;
  const estilo = getComputedStyle(th);
  const padding = parseFloat(estilo.paddingLeft) + parseFloat(estilo.paddingRight);
  const borda = parseFloat(estilo.borderLeftWidth) + parseFloat(estilo.borderRightWidth);
  const miolo = rotulo.parentElement;
  const intervalo = miolo ? parseFloat(getComputedStyle(miolo).columnGap) : 0;
  return Math.ceil(
    texto + icones.getBoundingClientRect().width + padding + borda + (Number.isNaN(intervalo) ? 0 : intervalo)
  );
}
function BordaDaColuna({
  aoMudar,
  aoSoltar
}) {
  const arrastou = React.useRef(false);
  const inicio = React.useRef(null);
  const largura = React.useRef(0);
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
    "div",
    {
      role: "separator",
      "aria-orientation": "vertical",
      "aria-label": "Largura",
      onPointerDown: (evento) => {
        if (evento.button !== 0) return;
        const th = evento.currentTarget.closest("th");
        if (!th) return;
        evento.preventDefault();
        evento.stopPropagation();
        const caixa = th.getBoundingClientRect();
        inicio.current = { x: evento.clientX, esquerda: caixa.left };
        largura.current = Math.round(caixa.width);
        arrastou.current = false;
        evento.currentTarget.setPointerCapture(evento.pointerId);
      },
      onPointerMove: (evento) => {
        const ponto = inicio.current;
        if (!ponto) return;
        if (!arrastou.current && Math.abs(evento.clientX - ponto.x) < PASSO_DO_ARRASTE)
          return;
        arrastou.current = true;
        const th = evento.currentTarget.closest("th");
        const minimo = th ? minimoDoCabecalho(th) : 1;
        const proxima = Math.max(
          minimo,
          Math.round(evento.clientX - ponto.esquerda)
        );
        largura.current = proxima;
        aoMudar(proxima);
      },
      onPointerUp: () => {
        const foi = arrastou.current;
        const px = largura.current;
        inicio.current = null;
        arrastou.current = false;
        if (foi) aoSoltar(px);
      },
      onDoubleClick: (evento) => {
        evento.preventDefault();
        evento.stopPropagation();
        inicio.current = null;
        arrastou.current = false;
        aoSoltar(null);
      },
      className: "tw:absolute tw:inset-y-0 tw:right-0 tw:z-2 tw:w-2 tw:cursor-col-resize tw:touch-none",
      children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
        "span",
        {
          "aria-hidden": "true",
          className: "tw:absolute tw:inset-y-0 tw:right-0 tw:w-px tw:bg-line"
        }
      )
    }
  );
}
function ItemDoMenu({
  rotulo,
  motivo,
  aoAtivar
}) {
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
    "button",
    {
      type: "button",
      role: "menuitem",
      "aria-disabled": motivo ? true : void 0,
      "aria-label": motivo ? rotulo + ". " + motivo : void 0,
      title: motivo,
      onClick: () => {
        if (!motivo) aoAtivar();
      },
      className: cx(
        "tw:flex tw:w-full tw:flex-col tw:justify-center tw:rounded-sm tw:px-2 tw:text-left tw:whitespace-nowrap tw:text-ink tw:outline-none",
        "tw:hover:bg-accent-soft tw:focus-visible:bg-accent-soft",
        // Indisponível: o rótulo apagado e o motivo legível, sem realce ao passar.
        "tw:aria-disabled:text-muted tw:aria-disabled:hover:bg-transparent",
        motivo ? "tw:min-h-campo tw:py-1" : "tw:h-campo"
      ),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:block", children: rotulo }),
        motivo && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:block tw:text-cromado-rotulo tw:text-muted", children: motivo })
      ]
    }
  );
}
function CaixaDaColuna({
  coluna,
  ultima,
  aoAlternar
}) {
  const motivo = ultima ? MOTIVO_ULTIMA : void 0;
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("label", { className: "tw:flex tw:min-h-campo tw:cursor-pointer tw:items-center tw:gap-2 tw:rounded-sm tw:px-2 tw:text-ink tw:hover:bg-accent-soft", children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      "input",
      {
        type: "checkbox",
        checked: coluna.visivel,
        "aria-disabled": motivo ? true : void 0,
        "aria-label": motivo ? coluna.rotulo + ". " + motivo : coluna.rotulo,
        title: motivo,
        onClick: (evento) => {
          if (motivo) evento.preventDefault();
        },
        onKeyDown: (evento) => {
          if (motivo && (evento.key === " " || evento.key === "Enter"))
            evento.preventDefault();
        },
        onChange: () => {
          if (!motivo) aoAlternar(coluna.id, !coluna.visivel);
        },
        className: "tw:size-3.5 tw:accent-accent"
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("span", { children: [
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:block", children: coluna.rotulo }),
      motivo && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:block tw:text-cromado-rotulo tw:text-muted", children: motivo })
    ] })
  ] });
}
function TituloDaColuna({
  coluna,
  arraste
}) {
  const acoes = coluna.acoes;
  const raiz = React.useRef(null);
  const menu = React.useRef(null);
  const painel = React.useRef(null);
  const inicio = React.useRef(null);
  const arrastou = React.useRef(false);
  const [modo, setModo] = React.useState(null);
  const [noMinimo, setNoMinimo] = React.useState(false);
  const [lugar, setLugar] = React.useState({ top: 0, left: 0 });
  function cabecalho() {
    return raiz.current?.closest("th") ?? null;
  }
  function ajustar(delta) {
    const th = cabecalho();
    if (!th || !acoes) return;
    const desenhada = Math.round(th.getBoundingClientRect().width);
    const minimo = minimoDoCabecalho(th);
    const proxima = delta < 0 ? Math.max(minimo, desenhada + delta) : desenhada + delta;
    if (proxima === desenhada) return;
    acoes.aoAjustarLargura(proxima);
  }
  function abrirMenu() {
    const caixa = menu.current?.getBoundingClientRect();
    const th = cabecalho();
    if (!caixa || !th) return;
    const desenhada = Math.round(th.getBoundingClientRect().width);
    setNoMinimo(desenhada <= minimoDoCabecalho(th));
    setLugar({ top: caixa.bottom + 4, left: caixa.left });
    setModo("menu");
  }
  function fechar(devolverFoco = true) {
    setModo(null);
    if (devolverFoco) menu.current?.focus();
  }
  React.useLayoutEffect(() => {
    if (!modo || !painel.current) return;
    const caixa = painel.current.getBoundingClientRect();
    const margem = 8;
    if (caixa.left < margem - 1)
      setLugar((antes) => ({
        ...antes,
        left: antes.left + margem - caixa.left
      }));
    else if (caixa.right > window.innerWidth - margem + 1) {
      setLugar((antes) => ({
        ...antes,
        left: antes.left - (caixa.right - (window.innerWidth - margem))
      }));
    }
  }, [modo, lugar.left, lugar.top]);
  React.useEffect(() => {
    if (!modo) return;
    const seletor = modo === "menu" ? "[role='menuitem']" : "input[type='checkbox']";
    painel.current?.querySelector(seletor)?.focus();
    function teclado(evento) {
      if (!painel.current) return;
      if (evento.key === "Escape") {
        evento.preventDefault();
        evento.stopPropagation();
        fechar();
        return;
      }
      if (evento.key !== "ArrowDown" && evento.key !== "ArrowUp" && evento.key !== "Home" && evento.key !== "End")
        return;
      evento.preventDefault();
      evento.stopPropagation();
      const itens2 = [...painel.current.querySelectorAll(seletor)];
      const indice = itens2.indexOf(document.activeElement);
      if (evento.key === "Home") itens2[0]?.focus();
      else if (evento.key === "End") itens2[itens2.length - 1]?.focus();
      else {
        const passo = evento.key === "ArrowDown" ? 1 : -1;
        itens2[(indice + passo + itens2.length) % itens2.length]?.focus();
      }
    }
    function fora(evento) {
      const alvo = evento.target;
      if (!painel.current?.contains(alvo) && !menu.current?.contains(alvo))
        fechar(false);
    }
    document.addEventListener("keydown", teclado, true);
    document.addEventListener("mousedown", fora);
    return () => {
      document.removeEventListener("keydown", teclado, true);
      document.removeEventListener("mousedown", fora);
    };
  }, [modo]);
  if (!acoes) return coluna.rotulo;
  const alinhamento = coluna.alinhar ?? "esquerda";
  const visiveis = acoes.colunas.filter((item) => item.visivel).length;
  const itens = [];
  itens.push(
    acoes.podeEsconder ? { rotulo: "Esconder", aoAtivar: acoes.aoEsconder } : { rotulo: "Esconder", motivo: MOTIVO_ULTIMA, aoAtivar: () => {
    } }
  );
  itens.push(
    noMinimo ? { rotulo: "Estreitar", motivo: MOTIVO_MINIMO, aoAtivar: () => {
    } } : { rotulo: "Estreitar", aoAtivar: () => ajustar(-PASSO_DA_LARGURA) }
  );
  itens.push({ rotulo: "Alargar", aoAtivar: () => ajustar(PASSO_DA_LARGURA) });
  itens.push(
    coluna.congelada ? { rotulo: "Descongelar", aoAtivar: acoes.aoDescongelar } : { rotulo: "Congelar", aoAtivar: acoes.aoCongelar }
  );
  itens.push(
    acoes.podeMoverEsquerda && !coluna.congelada ? {
      rotulo: "Mover para a esquerda",
      aoAtivar: () => acoes.aoMover("esquerda")
    } : {
      rotulo: "Mover para a esquerda",
      motivo: coluna.congelada ? MOTIVO_CONGELADA : MOTIVO_ESQUERDA,
      aoAtivar: () => {
      }
    }
  );
  itens.push(
    acoes.podeMoverDireita && !coluna.congelada ? {
      rotulo: "Mover para a direita",
      aoAtivar: () => acoes.aoMover("direita")
    } : {
      rotulo: "Mover para a direita",
      motivo: coluna.congelada ? MOTIVO_CONGELADA : MOTIVO_DIREITA,
      aoAtivar: () => {
      }
    }
  );
  itens.push({
    rotulo: "Colunas",
    fecha: false,
    aoAtivar: () => setModo("colunas")
  });
  itens.push({ rotulo: "Restaurar", aoAtivar: acoes.aoRestaurar });
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
    "div",
    {
      ref: raiz,
      className: "tw:flex tw:w-full tw:min-w-0 tw:items-center tw:gap-1",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          "button",
          {
            type: "button",
            "data-fx-rotulo": "",
            onClick: () => {
              if (arrastou.current) {
                arrastou.current = false;
                return;
              }
              if (acoes.ordenavel) acoes.aoOrdenar();
            },
            onPointerDown: (evento) => {
              if (evento.button !== 0) return;
              inicio.current = { x: evento.clientX, y: evento.clientY };
              arrastou.current = false;
              evento.currentTarget.setPointerCapture(evento.pointerId);
            },
            onPointerMove: (evento) => {
              const ponto = inicio.current;
              if (!ponto) return;
              if (!arrastou.current && Math.hypot(evento.clientX - ponto.x, evento.clientY - ponto.y) < PASSO_DO_ARRASTE)
                return;
              arrastou.current = true;
              arraste?.aoMover(coluna.id, evento.clientX);
            },
            onPointerUp: (evento) => {
              if (!inicio.current) return;
              inicio.current = null;
              if (arrastou.current) arraste?.aoSoltar(coluna.id);
              if (evento.currentTarget.hasPointerCapture(evento.pointerId))
                evento.currentTarget.releasePointerCapture(evento.pointerId);
            },
            onPointerCancel: () => {
              const foi = arrastou.current;
              inicio.current = null;
              arrastou.current = false;
              if (foi) arraste?.aoCancelar();
            },
            onKeyDown: (evento) => {
              if (evento.key === "ArrowDown") {
                evento.preventDefault();
                abrirMenu();
              }
            },
            className: cx(
              "tw:min-w-0 tw:flex-1 tw:truncate tw:rounded-sm tw:font-semibold tw:outline-none tw:focus-visible:shadow-foco",
              alinhamento === "direita" && "tw:text-right",
              alinhamento === "centro" && "tw:text-center",
              alinhamento === "esquerda" && "tw:text-left"
            ),
            children: coluna.rotulo
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
          "span",
          {
            "data-fx-icones": "",
            className: "tw:flex tw:shrink-0 tw:items-center tw:gap-0.5",
            children: [
              acoes.ordenada === "asc" && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                Icone,
                {
                  nome: "crescente",
                  rotulo: "Ordem crescente",
                  className: "tw:text-muted"
                }
              ),
              acoes.ordenada === "desc" && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                Icone,
                {
                  nome: "decrescente",
                  rotulo: "Ordem decrescente",
                  className: "tw:text-muted"
                }
              ),
              /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                "button",
                {
                  ref: menu,
                  type: "button",
                  tabIndex: -1,
                  "aria-label": "Ações",
                  "aria-haspopup": "menu",
                  "aria-expanded": modo !== null,
                  onClick: () => modo ? fechar(false) : abrirMenu(),
                  className: "tw:grid tw:place-items-center tw:rounded-sm tw:p-0.5 tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:shadow-foco",
                  children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Icone, { nome: "seta" })
                }
              )
            ]
          }
        ),
        modo && // A janela do shell começa em z-index 9999. O menu nasce no body, por cima dela.
        (0, import_react_dom.createPortal)(
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
            "div",
            {
              ref: painel,
              "data-fx-react": "",
              role: modo === "menu" ? "menu" : "group",
              "aria-label": modo === "menu" ? "Ações da coluna " + coluna.rotulo : "Colunas",
              style: { top: lugar.top, left: lugar.left },
              className: "tw:fixed tw:z-100000 tw:max-h-[70vh] tw:w-max tw:min-w-44 tw:overflow-auto tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-left tw:text-passo tw:font-normal tw:text-ink tw:shadow-flutuante",
              children: modo === "menu" ? itens.map((item, indice) => /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(React.Fragment, { children: [
                (indice === 3 || indice === 6) && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                  "div",
                  {
                    role: "separator",
                    className: "tw:mx-1 tw:my-1 tw:h-px tw:bg-line"
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                  ItemDoMenu,
                  {
                    rotulo: item.rotulo,
                    motivo: item.motivo,
                    aoAtivar: () => {
                      item.aoAtivar();
                      if (item.fecha !== false) fechar();
                    }
                  }
                )
              ] }, item.rotulo)) : acoes.colunas.map((item) => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                CaixaDaColuna,
                {
                  coluna: item,
                  ultima: item.visivel && visiveis <= 1,
                  aoAlternar: acoes.aoAlternar
                },
                item.id
              ))
            }
          ),
          document.body
        )
      ]
    }
  );
}
function EditorDaCelula({
  sair,
  children
}) {
  const caixa = React.useRef(null);
  React.useEffect(() => {
    caixa.current?.querySelector(
      "input, textarea, [data-slot='select-trigger']"
    )?.focus();
  }, []);
  const parar = (evento) => evento.stopPropagation();
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
    "div",
    {
      ref: caixa,
      onPointerDown: parar,
      onClick: parar,
      onDoubleClick: parar,
      onKeyDown: (evento) => {
        evento.stopPropagation();
        if (evento.key === "Escape" || evento.key === "Tab") {
          evento.preventDefault();
          sair();
        }
      },
      children: children(sair)
    }
  );
}
function Grade({
  rotulo,
  colunas,
  linhas,
  total,
  primeira = 0,
  salto = 10,
  ocupada,
  aoAbrir,
  marcadas,
  aoMarcar,
  destacadas,
  vazio,
  controle,
  aoSoltar,
  aoFocarLinha,
  focada,
  linhaDeFiltro = false
}) {
  const prefixo = React.useId();
  const rolagem = React.useRef(null);
  const queda = React.useRef(null);
  const [risca, setRisca] = React.useState(null);
  const [aoVivo, setAoVivo] = React.useState(null);
  const [editando, setEditando] = React.useState(null);
  function larguraDe(coluna) {
    if (aoVivo?.id === coluna.id) return aoVivo.largura;
    return coluna.largura;
  }
  const arraste = React.useMemo(() => {
    if (!aoSoltar) return void 0;
    return {
      aoMover(id, x) {
        const achada = rolagem.current ? quedaNoPonto(rolagem.current, id, x) : null;
        queda.current = achada ? { id, indice: achada.indice } : null;
        setRisca(achada?.marca ?? null);
      },
      aoSoltar(id) {
        const destino = queda.current;
        queda.current = null;
        setRisca(null);
        if (destino && destino.id === id) aoSoltar(id, destino.indice);
      },
      aoCancelar() {
        queda.current = null;
        setRisca(null);
      }
    };
  }, [aoSoltar]);
  const linhaDosTitulos = React.useRef(null);
  const [alturaDosTitulos, setAlturaDosTitulos] = React.useState(0);
  React.useLayoutEffect(() => {
    const linha = linhaDosTitulos.current;
    if (!linhaDeFiltro || !linha) return;
    const medir = () => setAlturaDosTitulos(linha.getBoundingClientRect().height);
    medir();
    const observador = new ResizeObserver(medir);
    observador.observe(linha);
    return () => observador.disconnect();
  }, [linhaDeFiltro]);
  const temLargura = colunas.some((coluna) => larguraDe(coluna) !== void 0);
  const temCongelada = colunas.some((coluna) => coluna.congelada);
  const [marcaPx, setMarcaPx] = React.useState(0);
  React.useLayoutEffect(() => {
    if (!temCongelada) {
      setMarcaPx((atual) => atual === 0 ? atual : 0);
      return;
    }
    const th = rolagem.current?.querySelector("[data-fx-marca]");
    const px = th ? Math.round(th.getBoundingClientRect().width) : 0;
    setMarcaPx((atual) => atual === px ? atual : px);
  });
  const sobra = colunas.some(
    (coluna) => larguraDe(coluna) === void 0 && !coluna.estreita
  );
  const marca = aoMarcar !== void 0;
  const temTotal = colunas.some((coluna) => coluna.total !== void 0);
  const quantas = marca ? linhas.filter((linha) => marcadas?.has(linha.chave)).length : 0;
  const todas = linhas.length > 0 && quantas === linhas.length;
  const chaves = React.useMemo(() => {
    const vistas = /* @__PURE__ */ new Map();
    return linhas.map((linha) => {
      const vezes = vistas.get(linha.chave) ?? 0;
      vistas.set(linha.chave, vezes + 1);
      return vezes === 0 ? linha.chave : linha.chave + "#" + vezes;
    });
  }, [linhas]);
  React.useImperativeHandle(controle, () => ({
    focar() {
      const celulas = rolagem.current?.querySelectorAll(
        '[data-slot="grade-celula"]'
      );
      if (!celulas?.length) return;
      const ativa = Array.from(celulas).find((celula) => celula.tabIndex === 0);
      (ativa ?? celulas[0])?.focus();
    }
  }));
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
    "div",
    {
      ref: rolagem,
      "aria-busy": ocupada || void 0,
      className: "tw:min-h-0 tw:min-w-0 tw:flex-1 tw:overflow-auto tw:border-0 tw:border-y tw:border-solid tw:border-line tw:bg-paper",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
          Raiz,
          {
            linhas: linhas.length,
            colunas: colunas.length,
            porPagina: salto,
            focaNoClique: aoFocarLinha !== void 0,
            onAbrir: (indice) => {
              const linha = linhas[indice];
              if (linha) aoAbrir?.(linha);
            },
            onMarcarCelula: (indice, posicao) => {
              const coluna = colunas[posicao];
              const linha = linhas[indice];
              if (!coluna?.marcacao || !linha) return false;
              if (!coluna.marcacao.pendentes.has(linha.chave))
                coluna.marcacao.aoMarcar(
                  linha.chave,
                  linha.celulas[posicao] !== "S"
                );
              return true;
            },
            onMarcar: marca ? (indice) => {
              const linha = linhas[indice];
              if (linha) aoMarcar([linha.chave], !marcadas?.has(linha.chave));
            } : void 0,
            editavel: (posicao) => colunas[posicao]?.editor !== void 0,
            onEditar: (indice, posicao) => {
              const linha = linhas[indice];
              const coluna = colunas[posicao];
              if (linha && coluna)
                setEditando({ chave: linha.chave, coluna: coluna.id });
            },
            "aria-label": rotulo,
            "aria-multiselectable": marca || void 0,
            "aria-rowcount": total === void 0 ? void 0 : total + 1,
            className: cx(
              temLargura && !sobra ? "tw:w-max" : "tw:w-full",
              "tw:text-passo",
              ocupada && "tw:opacity-60"
            ),
            children: [
              /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("thead", { children: [
                /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(Linha, { ref: linhaDosTitulos, id: prefixo + "titulos", "aria-rowindex": 1, children: [
                  marca && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                    "th",
                    {
                      "data-fx-marca": temCongelada ? "" : void 0,
                      className: cx(
                        "tw:sticky tw:top-0 tw:w-px tw:border-b tw:border-r tw:border-line tw:bg-header tw:p-(--fx-cabeca)",
                        temCongelada ? "tw:left-0 tw:z-4" : "tw:z-1"
                      ),
                      children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                        Caixa,
                        {
                          marcada: todas,
                          parcial: quantas > 0 && !todas,
                          rotulo: "Marcar as linhas da página",
                          aoMudar: () => aoMarcar(
                            linhas.map((linha) => linha.chave),
                            !todas
                          )
                        }
                      )
                    }
                  ),
                  colunas.map((coluna) => {
                    const px = larguraDe(coluna);
                    return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
                      Titulo,
                      {
                        id: prefixo + "t:" + coluna.id,
                        "data-fx-coluna": coluna.id,
                        "data-fx-congelada": coluna.congelada ? "" : void 0,
                        "aria-sort": coluna.acoes?.ordenada === "asc" ? "ascending" : coluna.acoes?.ordenada === "desc" ? "descending" : coluna.acoes?.ordenavel ? "none" : void 0,
                        style: estiloDaColuna(
                          px,
                          coluna.congelada ? marcaPx : void 0
                        ),
                        className: cx(
                          "tw:sticky tw:top-0 tw:border-b tw:border-r tw:border-line tw:last:border-r-0 tw:bg-header tw:p-(--fx-cabeca) tw:font-semibold tw:whitespace-nowrap tw:text-ink",
                          temCongelada ? coluna.congelada ? "tw:z-3 tw:border-r tw:border-line" : "tw:z-2" : "tw:z-1",
                          ALINHAR[coluna.alinhar ?? "esquerda"],
                          coluna.acoes && "tw:relative",
                          coluna.filtro?.aplicado && "tw:text-accent!",
                          coluna.estreita && px === void 0 && "tw:w-px",
                          temLargura && px === void 0 && !coluna.estreita && "tw:w-full"
                        ),
                        children: [
                          coluna.filtro?.aplicado && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { "aria-hidden": true, "data-fx-filtrada": "", className: "tw:pointer-events-none tw:absolute tw:top-1 tw:right-1 tw:size-1.5 tw:rounded-full tw:bg-accent" }),
                          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                            TituloDaColuna,
                            {
                              coluna,
                              arraste: coluna.acoes && !coluna.congelada ? arraste : void 0
                            }
                          ),
                          coluna.acoes && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                            BordaDaColuna,
                            {
                              aoMudar: (largura) => setAoVivo({ id: coluna.id, largura }),
                              aoSoltar: (largura) => {
                                setAoVivo(null);
                                coluna.acoes?.aoAjustarLargura(largura);
                              }
                            }
                          )
                        ]
                      },
                      coluna.id
                    );
                  })
                ] }),
                linhaDeFiltro && // Fora do percurso das setas: as caixas são do filtro, não células da grade.
                /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("tr", { "data-fx-linha-de-filtro": "", "aria-label": "Filtro por coluna", children: [
                  marca && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                    "td",
                    {
                      style: { top: alturaDosTitulos },
                      className: cx("tw:sticky tw:border-b tw:border-r tw:border-line tw:bg-paper", temCongelada ? "tw:left-0 tw:z-4" : "tw:z-1")
                    }
                  ),
                  colunas.map((coluna) => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                    "td",
                    {
                      "data-fx-filtro-da-coluna": coluna.id,
                      style: { ...estiloDaColuna(larguraDe(coluna), coluna.congelada ? marcaPx : void 0), top: alturaDosTitulos },
                      className: cx(
                        "tw:sticky tw:border-b tw:border-r tw:border-line tw:last:border-r-0 tw:bg-paper tw:p-0.5",
                        temCongelada ? coluna.congelada ? "tw:z-3" : "tw:z-2" : "tw:z-1"
                      ),
                      onKeyDown: (evento) => evento.stopPropagation(),
                      onPointerDown: (evento) => evento.stopPropagation(),
                      children: coluna.filtro?.caixa
                    },
                    coluna.id
                  ))
                ] })
              ] }),
              /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                "tbody",
                {
                  onFocus: aoFocarLinha ? (evento) => {
                    const indice = Number(evento.target.closest("[data-fx-linha]")?.getAttribute("data-fx-linha"));
                    const linha = Number.isInteger(indice) ? linhas[indice] : void 0;
                    if (linha) aoFocarLinha(linha);
                  } : void 0,
                  children: linhas.map((linha, indice) => /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
                    Linha,
                    {
                      id: prefixo + "l:" + chaves[indice],
                      "aria-rowindex": primeira + indice + 2,
                      "aria-selected": marca ? marcadas?.has(linha.chave) === true : void 0,
                      "data-fx-destaque": destacadas?.has(linha.chave) ? "" : void 0,
                      "data-fx-apagada": linha.apagada ? "" : void 0,
                      "data-fx-linha": indice,
                      "data-fx-focada": focada !== void 0 && focada === linha.chave ? "" : void 0,
                      className: cx(
                        "tw:group tw:aria-selected:bg-accent-soft",
                        focada !== void 0 && focada === linha.chave && "tw:bg-selecao",
                        destacadas?.has(linha.chave) && "tw:bg-success/15",
                        linha.apagada && "tw:text-muted",
                        // A linha que abre ao clicar mostra a mão, inclusive sobre o texto.
                        aoAbrir && "tw:cursor-pointer"
                      ),
                      children: [
                        marca && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                          "td",
                          {
                            className: cx(
                              "tw:w-px tw:border-b tw:border-r tw:border-grid-line tw:p-(--fx-celula) tw:group-hover:bg-hover",
                              temCongelada && "tw:sticky tw:left-0 tw:z-1 tw:bg-paper tw:group-aria-selected:bg-accent-soft"
                            ),
                            children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                              Caixa,
                              {
                                marcada: marcadas?.has(linha.chave) === true,
                                rotulo: "Marcar a linha " + (linha.celulas[0] ?? linha.chave),
                                aoMudar: () => aoMarcar([linha.chave], !marcadas?.has(linha.chave))
                              }
                            )
                          }
                        ),
                        colunas.map((coluna, posicao) => {
                          const px = larguraDe(coluna);
                          const id = prefixo + "c:" + linha.chave + ":" + posicao;
                          const emEdicao = coluna.editor && editando?.chave === linha.chave && editando.coluna === coluna.id;
                          return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                            Celula,
                            {
                              id,
                              row: indice,
                              col: posicao,
                              title: emEdicao || coluna.marcacao ? void 0 : linha.celulas[posicao] || void 0,
                              style: estiloDaColuna(
                                px,
                                coluna.congelada ? marcaPx : void 0
                              ),
                              className: cx(
                                "tw:border-b tw:border-r tw:border-grid-line tw:last:border-r-0 tw:p-(--fx-celula) tw:outline-none tw:group-hover:bg-hover",
                                "tw:focus-visible:bg-selected-cell tw:focus-visible:shadow-celula",
                                ALINHAR[coluna.alinhar ?? "esquerda"],
                                coluna.apagarZero && (numeroDaCelula(linha.celulas[posicao] ?? "") ?? 1) <= 0 && "tw:text-muted",
                                coluna.vence && dataVencida(linha.celulas[posicao] ?? "") && "tw:font-medium tw:text-danger",
                                // Uma linha só por registro (altura fixa): a página que cabe na tela é
                                // exata e não oscila. O texto longo corta com reticências e aparece
                                // inteiro na dica e no inspetor.
                                "tw:max-w-96 tw:overflow-hidden tw:text-ellipsis tw:whitespace-nowrap",
                                temLargura && px === void 0 && !coluna.estreita && "tw:w-full",
                                px !== void 0 && "tw:overflow-hidden",
                                coluna.congelada && "tw:sticky tw:z-1 tw:border-r tw:border-line tw:bg-paper tw:group-aria-selected:bg-accent-soft"
                              ),
                              children: emEdicao ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                                EditorDaCelula,
                                {
                                  sair: () => {
                                    setEditando(null);
                                    document.getElementById(id)?.focus();
                                  },
                                  children: (sair) => coluna.editor?.(linha, sair)
                                }
                              ) : coluna.marcacao ? (
                                // Quem marca é a célula (clique ou Espaço, no grade-primitivo): a caixa só mostra.
                                /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:pointer-events-none tw:inline-block tw:align-middle", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                                  Caixa,
                                  {
                                    marcada: coluna.marcacao.pendentes.get(linha.chave) ?? linha.celulas[posicao] === "S",
                                    ocupada: coluna.marcacao.pendentes.has(linha.chave),
                                    rotulo: coluna.rotulo + ": " + (linha.celulas[0] ?? linha.chave),
                                    aoMudar: () => void 0
                                  }
                                ) })
                              ) : coluna.tons && tomDoTexto(coluna.tons, linha.celulas[posicao] ?? "") ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                                EtiquetaDeStatus,
                                {
                                  tom: tomDoTexto(
                                    coluna.tons,
                                    linha.celulas[posicao] ?? ""
                                  ) ?? "neutro",
                                  children: linha.celulas[posicao]
                                }
                              ) : coluna.aoAbrirNumero && (linha.celulas[posicao] ?? "") !== "" ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                                ComNumerosEmLink,
                                {
                                  texto: linha.celulas[posicao] ?? "",
                                  aoAbrir: coluna.aoAbrirNumero
                                }
                              ) : linha.celulas[posicao] ?? ""
                            },
                            coluna.id
                          );
                        })
                      ]
                    },
                    chaves[indice]
                  ))
                }
              ),
              temTotal && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("tfoot", { children: /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("tr", { children: [
                marca && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                  "td",
                  {
                    className: cx(
                      "tw:sticky tw:bottom-0 tw:border-t tw:border-line tw:bg-header tw:p-(--fx-celula)",
                      temCongelada && "tw:left-0 tw:z-4"
                    )
                  }
                ),
                colunas.map((coluna) => {
                  const px = larguraDe(coluna);
                  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                    "td",
                    {
                      style: estiloDaColuna(
                        px,
                        coluna.congelada ? marcaPx : void 0
                      ),
                      className: cx(
                        "tw:sticky tw:bottom-0 tw:border-t tw:border-line tw:bg-header tw:p-(--fx-celula) tw:font-semibold tw:whitespace-nowrap",
                        ALINHAR[coluna.alinhar ?? "esquerda"],
                        coluna.congelada && "tw:z-3 tw:border-r tw:border-line"
                      ),
                      children: coluna.total ?? ""
                    },
                    coluna.id
                  );
                })
              ] }) })
            ]
          }
        ),
        risca && (0, import_react_dom.createPortal)(
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
            "div",
            {
              role: "separator",
              "aria-orientation": "vertical",
              "aria-label": "A coluna cai aqui",
              style: { left: risca.left, top: risca.top, height: risca.height },
              className: "tw:pointer-events-none tw:fixed tw:z-20 tw:w-0.5 tw:-translate-x-1/2 tw:bg-accent"
            }
          ),
          document.body
        ),
        linhas.length === 0 && !ocupada && vazio
      ]
    }
  );
}

// src/desktop/componentes/Vazio.tsx
var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
function Vazio({ titulo, texto, children }) {
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "tw:flex tw:flex-col tw:items-center tw:gap-1 tw:px-6 tw:py-10 tw:text-center", children: [
    /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("p", { className: "tw:text-cromado-titulo tw:font-semibold tw:text-ink", children: titulo }),
    texto && /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("p", { className: "tw:max-w-90 tw:text-passo tw:text-muted", children: texto }),
    children && /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("div", { className: "tw:mt-3", children })
  ] });
}

export {
  Carregando,
  pontoDoTom,
  tomDoTexto,
  dataVencida,
  EtiquetaDeStatus,
  Grade,
  Vazio
};
