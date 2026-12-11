// A faixa de abas fica fora do #desktop e não usa a classe .tabs: o C.R.M. chama $('.tabs')
// na página inteira. Cada aba é uma raiz de janelas do Hardness.
import { estado, indiceDaAba, mudou } from "./estado";
import { fecharPops } from "./flutuantes";
import { aplicarMiolo, esperarMiolo, fecharJanelas } from "./janelas";
import { abrirGrupoDaAba } from "./sidebar";
import { atualizarTrabalho, montarTrabalho } from "./trabalho";

// Rola a faixa até a aba visível caber nela.
function mostrarVisivel(faixa: HTMLElement): void {
  if (estado.visivel == null) return;
  let aba: Element | null = null;
  for (const filho of Array.from(faixa.children)) {
    if (filho.getAttribute("data-fx-aba") === estado.visivel) aba = filho;
  }
  if (!aba) return;
  const faixaRect = faixa.getBoundingClientRect();
  const abaRect = aba.getBoundingClientRect();
  if (abaRect.left < faixaRect.left) {
    faixa.scrollLeft -= faixaRect.left - abaRect.left;
  } else if (abaRect.right > faixaRect.right) {
    faixa.scrollLeft += abaRect.right - faixaRect.right;
  }
}

/** Repinta o que depende das abas: a faixa, o item ativo do menu e a área de trabalho. */
export function desenharFaixa(): void {
  mudou();
  if (!document.getElementById("fx-trabalho")) montarTrabalho();
  atualizarTrabalho();
}

/** Rola a faixa até a aba visível caber nela. O chrome chama depois de pintar. */
export function enquadrarAbaVisivel(): void {
  const faixa = document.getElementById("fx-faixa");
  if (faixa) mostrarVisivel(faixa);
}

export function mostrarAba(raiz: string | null): void {
  estado.visivel = raiz;
  desenharFaixa();
  aplicarMiolo();
}

export function irParaInicio(): void {
  fecharPops();
  if (estado.visivel == null) return;
  mostrarAba(null);
}

export function fecharAba(raiz: string | null): void {
  const indice = indiceDaAba(raiz);
  if (indice < 0 || raiz == null) return;
  const eraVisivel = estado.visivel === raiz;
  estado.abas.splice(indice, 1);
  if (eraVisivel) {
    const proxima = estado.abas[indice] || estado.abas[indice - 1] || null;
    estado.visivel = proxima ? proxima.raiz : null;
  }
  for (const painel of document.querySelectorAll("[data-fx-painel]")) {
    if (painel.getAttribute("data-fx-painel") === raiz) painel.remove();
  }
  fecharJanelas(raiz);
  desenharFaixa();
  aplicarMiolo();
  window.setTimeout(aplicarMiolo, 400);
}

/** Solta a aba arrastada no lugar da aba de destino. */
export function soltarAba(destino: string | null): void {
  if (!estado.arrastando || destino === estado.arrastando) return;
  const de = indiceDaAba(estado.arrastando);
  const para = indiceDaAba(destino);
  if (de < 0 || para < 0) return;
  const [item] = estado.abas.splice(de, 1);
  if (item) estado.abas.splice(para, 0, item);
  estado.arrastando = null;
  desenharFaixa();
}

/** A janela de módulo que acabou de abrir vira aba, ou a aba dela volta a ser a visível. */
export function lembrarAba(raiz: string, titulo: string): void {
  if (indiceDaAba(raiz) < 0) {
    estado.abas.push({ raiz, titulo: titulo || raiz });
  }
  estado.visivel = raiz;
  abrirGrupoDaAba(raiz);
  desenharFaixa();
  esperarMiolo(raiz, aplicarMiolo);
}
