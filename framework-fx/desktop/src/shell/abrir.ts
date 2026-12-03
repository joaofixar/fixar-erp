// O shell fica na frente do abrirJanela do Hardness e decide o que vira aba.
// A tela do menu vira aba que ocupa a área; a caixa pequena e a inclusão continuam janela.
// A janela (inclusão, Cliente/Fornecedor) usa a raiz da aba visível, empilha por cima e some
// junto quando a aba fecha ou quando outra aba fica visível.
// Com a faixa vazia, a primeira janela auto ou forcarAuto no centro ocupa a área e segue
// fechável. O atalho F2 manda forcarAuto; o abrirJanela do sistema.js troca isso por auto,
// e o novoDialog, sem diálogo aberto, trocaria o caso por full sem barra de título. Abrir um
// módulo fecha essa janela solta e o que estiver empilhado nela; ela não volta.
// O cockpit que o sistema abre sozinho no login não vira aba.
import { lembrarAba } from "./abas";
import { estado, indiceDaAba } from "./estado";
import { fecharJanelasSoltas, medirArea, semDialogoVisivel } from "./janelas";
import { ehTelaDoMenu, entradaDaRaiz, tamanhoDeTela } from "./menu";

// Posições da lista de argumentos do abrirJanela (src/fx/sistema.js).
const RAIZ = 1;
const PAI = 2;
const ID = 3;
const TITULO = 4;
const URL_DA_TELA = 6;
const TAMANHO = 8;
const TAMANHO_MINIMO = 9;
const POSICAO = 10;
const COM_MOLDURA = 11;

let abrirOriginal: AbrirJanela | null = null;

function ehCockpitInicial(raiz: unknown, titulo: unknown, url: unknown): boolean {
  return String(raiz) === "Cockpit" && !titulo && String(url).includes("etc011ContentCockpit");
}

function deveOcuparAArea(tamanho: unknown, posicao: unknown): boolean {
  const auto = tamanho === "auto" || tamanho === "forcarAuto" || typeof tamanho === "undefined";
  const centro = posicao === "center" || typeof posicao === "undefined";
  return estado.visivel == null && auto && centro && semDialogoVisivel();
}

// O abrirJanela troca o tamanho pedido pelo que a pessoa guardou para a URL.
// A aba ocupa a área inteira.
function abrirSemTamanhoGuardado(contexto: unknown, argumentos: unknown[]): unknown {
  const original = abrirOriginal as AbrirJanela;
  const guardados = window.g?.tamanhosJanelas;
  const url = argumentos[URL_DA_TELA] as string;
  if (!guardados || !Object.prototype.hasOwnProperty.call(guardados, url)) {
    return original.apply(contexto, argumentos);
  }
  const guardado = guardados[url];
  delete guardados[url];
  try {
    return original.apply(contexto, argumentos);
  } finally {
    guardados[url] = guardado;
  }
}

function aoAbrirJanela(this: unknown, ...argumentos: unknown[]): unknown {
  const original = abrirOriginal as AbrirJanela;
  const evento = argumentos[0] as { ctrlKey?: boolean } | null | undefined;
  let raiz = argumentos[RAIZ];
  let titulo = argumentos[TITULO];
  const tamanho = argumentos[TAMANHO];
  let posicao = argumentos[POSICAO];
  // Com Ctrl o Hardness abre a tela em outra janela do navegador.
  if (evento && evento.ctrlKey) {
    return original.apply(this, argumentos);
  }
  if (ehCockpitInicial(raiz, titulo, argumentos[URL_DA_TELA])) return undefined;
  medirArea();
  if (ehTelaDoMenu(raiz, argumentos[PAI], argumentos[ID])) {
    if (tamanhoDeTela(tamanho)) {
      argumentos[TAMANHO] = "full";
      argumentos[TAMANHO_MINIMO] = false;
      argumentos[POSICAO] = "topleft";
      argumentos[COM_MOLDURA] = false;
      posicao = "topleft";
      if (!titulo) titulo = entradaDaRaiz(raiz)?.nome ?? "";
    } else {
      argumentos[RAIZ] = window.divIdRootAberto?.();
      raiz = argumentos[RAIZ];
    }
  }
  if (deveOcuparAArea(tamanho, posicao)) {
    argumentos[TAMANHO] = "full";
  }
  if (posicao === "topleft" && raiz) {
    fecharJanelasSoltas();
    const resultado = abrirSemTamanhoGuardado(this, argumentos);
    lembrarAba(String(raiz), titulo ? String(titulo) : String(raiz));
    return resultado;
  }
  return original.apply(this, argumentos);
}

export function ficarNaFrenteDoAbrirJanela(): void {
  abrirOriginal = window.abrirJanela ?? null;
  window.abrirJanela = aoAbrirJanela;
}

// O Hardness fecha a janela que deixou de ser a visível. A aba precisa ficar.
// No Início as abas ficam escondidas; a janela aberta ali não pode herdar a raiz de uma
// delas, senão nasce escondida.
export function ficarNaFrenteDaRaizAberta(): void {
  window.closeLastBtn = false;
  const raizAbertaOriginal = window.divIdRootAberto;
  if (typeof raizAbertaOriginal !== "function") return;
  window.divIdRootAberto = function (this: unknown) {
    if (estado.visivel != null) return estado.visivel;
    const raiz = raizAbertaOriginal.apply(this);
    if (indiceDaAba(String(raiz)) >= 0) return "fx-inicio-" + Date.now();
    return raiz;
  };
}
