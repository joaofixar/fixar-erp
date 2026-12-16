// O comportamento da grade de dados, que o UI SDK não traz pronta. Sai do createGridFocus
// do @ui-sdk/core: a grade inteira é uma parada só do Tab, e setas, Home, End, Page Up,
// Page Down e Ctrl+Home/End andam entre as células. Enter ou clique abre a linha, como
// no Hardness (na bancada, com focaNoClique, o clique só foca e o duplo clique abre). Na grade que marca linhas, Espaço marca ou desmarca a linha da célula.
// A célula editável não abre a linha: duplo clique, Enter ou F2 a põem em edição.
// Na célula de uma coluna de marcação, clique e Espaço marcam a caixa dela, e não a linha.
import { byCell, createGridFocus, definePrimitive, selects, type GridCell } from "@ui-sdk/core";

export type OpcoesDaGrade = {
  linhas: number;
  colunas: number;
  porPagina?: number;
  onAbrir?: (linha: number) => void;
  onMarcar?: (linha: number) => void;
  editavel?: (coluna: number) => boolean;
  onEditar?: (linha: number, coluna: number) => void;
  // true: a célula tem caixa de marcar e foi marcada; o clique não abre e o Espaço não marca a linha.
  onMarcarCelula?: (linha: number, coluna: number) => boolean;
  // A bancada (ADR 0049): com o inspetor ao lado, o clique só foca a linha; duplo clique ou Enter abrem.
  focaNoClique?: boolean;
};

export const grade = definePrimitive({
  name: "grade",
  options: { linhas: "number", colunas: "number", porPagina: "number", onAbrir: "callback", onMarcar: "callback", onMarcarCelula: "callback", focaNoClique: "boolean", editavel: "callback", onEditar: "callback" },
  state: (_opcoes: OpcoesDaGrade) => ({ ativa: null as GridCell | null }),
  api: (context) => {
    const foco = createGridFocus(context, {
      key: "ativa",
      rows: () => context.options().linhas,
      cols: () => context.options().colunas,
      pageSize: () => context.options().porPagina ?? 10,
    });
    // Filtro e página trocam as linhas: a célula ativa que ficou de fora deixa de valer.
    context.onOptions((opcoes) => {
      const ativa = context.store.get().ativa;
      if (ativa && (ativa.row >= opcoes.linhas || ativa.col >= opcoes.colunas)) {
        context.store.set({ ativa: null });
      }
    });
    return {
      foco,
      abrir: (linha: number) => context.options().onAbrir?.(linha),
      focaNoClique: () => context.options().focaNoClique === true,
      // false: a grade não marca linhas, e o Espaço segue o caminho dele.
      marcar: (linha: number) => {
        const marcar = context.options().onMarcar;
        marcar?.(linha);
        return marcar !== undefined;
      },
      editavel: (coluna: number) => context.options().editavel?.(coluna) === true,
      editar: (linha: number, coluna: number) => context.options().onEditar?.(linha, coluna),
      marcarCelula: (linha: number, coluna: number) => context.options().onMarcarCelula?.(linha, coluna) === true,
    };
  },
  slots: (slot) => ({
    root: slot({
      role: "grid",
      keys: { none: "O foco fica na célula, e o keydown dela trata as teclas." },
    }),
    linha: slot<{ id: string }>({
      props: { id: "string" },
      role: "row",
    }),
    titulo: slot<{ id: string }>({
      props: { id: "string" },
      role: "columnheader",
    }),
    celula: slot<{ id: string; row: number; col: number }>({
      props: { id: "string", row: "number", col: "number" },
      role: "gridcell",
      focus: "roving",
      selects: selects({ ativa: byCell }),
      keys: ["ArrowUp", "ArrowDown", "ArrowLeft", "ArrowRight", "Home", "End", "mod+Home", "mod+End", "PageUp", "PageDown", "Enter", "F2", " "],
      attrs: (state, { props, api }) => ({
        tabindex: api.foco.tabIndex(state, props),
        "data-ativa": api.foco.isActive(state, props) ? "" : undefined,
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
        },
      },
      bind: (el, { api, props }) => api.foco.bind(el, props),
    }),
  }),
  agent: { actions: ["abrir", "marcar", "marcarCelula", "editar"] },
});
