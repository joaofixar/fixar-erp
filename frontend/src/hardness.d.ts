// O que o desktop usa da página do Hardness e não está em src/sistema: o objeto g de
// index.tpl, o jQuery da página e o shortcut.js. As globais do sistema.js (abrirJanela,
// fixDesktopSize, oneWindow…) não entram aqui: o tipo delas é o da declaração em
// src/sistema, e window.<nome> já as enxerga.
export {};

declare global {
  /** O objeto g que index.tpl escreve na página. Só os campos que o shell lê. */
  interface GlobaisDoHardness {
    nomeEmpresaAbreviado?: string;
    oneWindow?: unknown;
    /** Tamanho que a pessoa guardou para a janela, pela URL da tela. */
    tamanhosJanelas?: Record<string, unknown>;
  }

  /** Um atalho como o shortcut.js o guarda: o ouvinte, onde ele escuta e o tipo do evento. */
  interface AtalhoDoHardness {
    callback: (evento: Event) => unknown;
    target: EventTarget;
    event: string;
    /** O shell já cercou este atalho (shell/teclado.ts). */
    fxCercado?: boolean;
  }

  interface AtalhosDoHardness {
    all_shortcuts?: Record<string, AtalhoDoHardness>;
    add?: (atalho: string, funcao: (evento: Event) => unknown, opcoes?: object) => void;
    remove?: (atalho: string) => void;
    /** O add já cerca o que registra. */
    fxCercado?: boolean;
  }

  interface Window {
    g?: GlobaisDoHardness;
    jQuery?: JQueryStatic;
    shortcut?: AtalhosDoHardness;
    /** O pacote das telas em React (src/telas.tsx), depois de carregado. */
    fxTelas?: import("./desktop/tela/hospede").TelasDoDesktop;
  }
}
