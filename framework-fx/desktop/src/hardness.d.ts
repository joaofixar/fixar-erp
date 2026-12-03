// O que o shell usa do Hardness em execução: as globais do sistema.js, do shortcut.js e de
// index.tpl. Cada nome sai desta lista quando a parte dele do sistema.js virar módulo.
export {};

declare global {
  /** O objeto g que index.tpl escreve na página. Só os campos que o shell lê. */
  interface GlobaisDoHardness {
    nomeEmpresaAbreviado?: string;
    oneWindow?: unknown;
    /** Tamanho que a pessoa guardou para a janela, pela URL da tela. */
    tamanhosJanelas?: Record<string, unknown>;
  }

  /**
   * abrirJanela(evento, raiz, pai, id, tituloDoBotao, tituloDaJanela, url, variaveis,
   * tamanho, tamanhoMinimo, posicao, comMoldura), em src/fx/sistema.js.
   * O shell repassa a lista como chegou e só troca posições dela.
   */
  type AbrirJanela = (this: unknown, ...argumentos: unknown[]) => unknown;

  /** O teclado do miolo. O shell marca a versão dele para não embrulhar duas vezes. */
  type EventosTeclado = ((this: unknown, ...argumentos: unknown[]) => unknown) & {
    fxSemMenu?: boolean;
  };

  interface Window {
    g?: GlobaisDoHardness;
    jQuery?: JQueryStatic;
    shortcut?: { remove?: (atalho: string) => void };
    /** Id de janela que o menuId devolve para cada código de tela. */
    menuUniques?: Record<string, unknown>;

    abrirJanela?: AbrirJanela;
    divIdRootAberto?: () => unknown;
    fixDesktopSize?: () => void;
    eventosTeclado?: EventosTeclado;
    changeEmpresaAtual?: (select: HTMLSelectElement) => unknown;
    changeUsuarioAtual?: (select: HTMLSelectElement) => unknown;
    alterarTamanhoFonte?: (passo: string) => unknown;

    // Medidas que o novoDialog e o resize do sistema.js leem.
    oneWindow?: boolean;
    desktopLeft?: number;
    desktopRight?: number;
    desktopDown?: number;
    desktopUp?: number;
    desktopUpFull?: number;
    desktopWidth?: number;
    desktopHeight?: number;

    closeLastBtn?: boolean;
    messageAlertHover?: boolean;
  }
}
