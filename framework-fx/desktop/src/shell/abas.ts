// A faixa de abas fica fora do #desktop e não usa a classe .tabs: o C.R.M. chama $('.tabs')
// na página inteira. Cada aba é uma raiz de janelas do Hardness.
import { estado, indiceDaAba } from "./estado";
import { fecharPops } from "./flutuantes";
import { icone } from "./icones";
import { aplicarMiolo, esperarMiolo, fecharJanelas } from "./janelas";
import { entradaDaRaiz, iconeDoGrupo } from "./menu";
import { abrirGrupoDaAba, atualizarMenu } from "./sidebar";
import { escapar } from "./texto";
import { pintarCaminho } from "./topo";
import { atualizarTrabalho, montarTrabalho } from "./trabalho";

function htmlFaixa(): string {
  return estado.abas
    .map((aba) => {
      const ativa = aba.raiz === estado.visivel;
      const entrada = entradaDaRaiz(aba.raiz);
      const classe =
        "tw:group tw:flex tw:h-7 tw:max-w-56 tw:shrink-0 tw:cursor-default tw:select-none tw:items-center tw:gap-1.5 tw:rounded-md tw:pl-2.5 tw:pr-1 " +
        (ativa
          ? "tw:bg-paper tw:text-ink tw:shadow-superficie"
          : "tw:text-muted tw:hover:bg-black/5 tw:hover:text-ink");
      return (
        '<div role="tab" draggable="true" class="' +
        classe +
        '" data-fx-aba="' +
        escapar(aba.raiz) +
        '" aria-selected="' +
        (ativa ? "true" : "false") +
        '" title="' +
        escapar(aba.titulo) +
        '">' +
        (entrada
          ? icone(
              iconeDoGrupo(entrada.chave),
              14,
              ativa ? "tw:shrink-0 tw:text-accent" : "tw:shrink-0",
            )
          : "") +
        '<span class="tw:min-w-0 tw:flex-1 tw:truncate tw:text-left' +
        (ativa ? " tw:font-medium" : "") +
        '">' +
        escapar(aba.titulo) +
        "</span>" +
        '<button type="button" class="tw:grid tw:size-5 tw:shrink-0 tw:place-items-center tw:rounded tw:text-muted tw:hover:bg-black/10 tw:hover:text-ink' +
        (ativa ? "" : " tw:opacity-0 tw:group-hover:opacity-100 tw:focus-visible:opacity-100") +
        '" data-fx-fechar="' +
        escapar(aba.raiz) +
        '" aria-label="Fechar ' +
        escapar(aba.titulo) +
        '">' +
        icone("fechar", 12) +
        "</button></div>"
      );
    })
    .join("");
}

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

/** Repinta o que depende das abas: a faixa, o caminho, o item ativo do menu e a área de trabalho. */
export function desenharFaixa(): void {
  const faixa = document.getElementById("fx-faixa");
  if (!faixa) return;
  faixa.innerHTML = htmlFaixa();
  mostrarVisivel(faixa);
  pintarCaminho();
  atualizarMenu();
  if (!document.getElementById("fx-trabalho")) montarTrabalho();
  atualizarTrabalho();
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
