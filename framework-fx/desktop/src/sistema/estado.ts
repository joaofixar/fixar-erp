// O estado do desktop, em variáveis globais que as telas também leem e escrevem.
// O tipo de cada uma vem do uso nas partes de src/sistema. A que nenhuma parte usa fica
// com o tipo do valor inicial. As partes ainda sem checagem não são conferidas contra
// estes tipos; o shell é.

/** Uma janela em windows[raiz][id]. O abrirJanela cria; o close do diálogo marca remove. */
interface JanelaAberta {
  open: boolean;
  active: boolean;
  tituloBtn: string;
  remove?: boolean;
}

var desktopHeight: number, // sem valor até o primeiro fixDesktopSize
  desktopWidth: number, // idem
  desktopUp = 51,
  desktopUpFull = 51,
  desktopDown = 0,
  desktopLeft = 0,
  desktopRight = 0,
  toolbarLeft = 40,
  toolbarRight = 40,
  dialogBorder = 2,
  zIndex = 1001,
  closeLastBtn = true,
  spaceBtw = 0,
  ctrlAltPressed = false,
  windows: Record<string, Record<string, JanelaAberta>> = {},
  /** Ids de janela, na ordem em que o janelasHistorico anotou. */
  windowsHistory: string[] = [],
  /** Id de janela que o menuId sorteou para cada código de tela. */
  menuUniques: Record<string, string> = {},
  oneWindow = true,
  /** O campo do ui.form que está com o foco. */
  currentFocus: HTMLElement | null = null,
  prevenirColunaEditarDuplo = false,
  diagramaNodeDataArray: Array<Record<string, unknown>> = [],
  diagramaLinkDataArray: Array<Record<string, unknown>> = [],
  diagramaProgs: string[] = [],
  myDiagram: Record<string, unknown> = {},
  diagramaId = "",
  messageAlertHover = false,
  fontSizeOption = false,
  codBarraLastTime = 0,
  codBarraScan = "",
  codBarraLendo = false,
  /** Por id de alerta: [0] o momento em que saiu (getTime() / 100), [1] o style que tinha. */
  alertasRemovidos: unknown[][] = [],
  abrirJanelaPermissao = "",
  funcoesMensagens: Record<string, () => void> = {},
  canvasImg: string, // sem valor até o abrirEmailSuporte
  notificacoesSuporte: unknown[] = [],
  /** Vazio, ou o id da linha e o índice da célula em que o Tab clicou por último. */
  ultimoCampoTab: [] | [linha: string | undefined, celula: number] = [],
  menuOut = true,
  /** false, ou o id do setTimeout em curso. */
  menuKeyboardTimeout: number | false = false,
  linhaSelecionadaModoCelula = true,
  colunaSelecionadaBackgroud = "",
  cabecalhoeditorTelaItemSelecionado = false,
  corpoeditorTelaItemSelecionado = false,
  rodapeeditorTelaItemSelecionado = false,
  contadorAnterior: string, // sem valor até a primeira contagem de alertas
  contador = 0,
  /** Por id de div, os pedidos que o abortarRequisicoesAjax aborta. */
  requisicoesAjax: Record<string, JQuery.jqXHR[]> = {};
