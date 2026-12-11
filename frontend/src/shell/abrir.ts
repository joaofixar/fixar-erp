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
import { ehTelaDoMenu, entradaDaRaiz, gruposDoMenu, tamanhoDeTela } from "./menu";
import { abrirTelaDoMenu } from "./telas";

// O abrirJanela é o de src/sistema/janelas.ts. O shell repassa a lista de argumentos como
// chegou e só troca posições dela.
type AbrirJanela = typeof abrirJanela;
type Argumentos = Parameters<AbrirJanela>;
type Devolvido = ReturnType<AbrirJanela>;

// Posições da lista de argumentos.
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

// A tela do framework, quando o menu já a conhece, é aba do shell. O F2 do Hardness
// chega como abrirJanela; a mesma rota não vira diálogo.
function rotaDoMenu(url: unknown): string | null {
  const achado = String(url ?? "").match(/^\/fx\/([a-z0-9]+\/[a-z0-9]+)\/?$/i);
  const rota = achado?.[1];
  if (!rota) return null;
  for (const grupo of gruposDoMenu()) {
    for (const entrada of grupo.entradas) {
      if (entrada.tela === rota) return rota;
    }
  }
  return null;
}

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
function abrirSemTamanhoGuardado(contexto: unknown, argumentos: Argumentos): Devolvido {
  const original = abrirOriginal as AbrirJanela;
  const guardados = window.g?.tamanhosJanelas;
  const url = argumentos[URL_DA_TELA];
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

function aoAbrirJanela(this: unknown, ...argumentos: Argumentos): Devolvido | undefined {
  const original = abrirOriginal as AbrirJanela;
  const evento = argumentos[0];
  let raiz = argumentos[RAIZ];
  let titulo = argumentos[TITULO];
  const tamanho = argumentos[TAMANHO];
  let posicao = argumentos[POSICAO];
  // Com Ctrl o Hardness abre a tela em outra janela do navegador.
  if (evento && evento.ctrlKey) {
    return original.apply(this, argumentos);
  }
  if (ehCockpitInicial(raiz, titulo, argumentos[URL_DA_TELA])) return undefined;
  const rota = rotaDoMenu(argumentos[URL_DA_TELA]);
  if (rota) {
    abrirTelaDoMenu(rota, titulo ? String(titulo) : rota);
    return undefined;
  }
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
  // A versão do shell devolve undefined quando barra o cockpit do login; o tipo do
  // abrirJanela só conhece true e false.
  window.abrirJanela = aoAbrirJanela as AbrirJanela;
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
