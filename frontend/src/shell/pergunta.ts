// A pergunta do shell antes do que não se desfaz e alcança várias abas de uma vez. Nasce no
// body, como a paleta. O foco começa em Voltar, a resposta que não perde nada; Esc e o
// clique fora também são Voltar. Só existe uma por vez.
import { escapar } from "./texto";

export interface Pergunta {
  titulo: string;
  texto: string;
  /** O que se perde, um por linha. */
  itens: string[];
  /** O rótulo da resposta que segue em frente. */
  confirmar: string;
  aoConfirmar: () => void;
}

let aoConfirmar: (() => void) | null = null;
let focoDeAntes: Element | null = null;

export function perguntaAberta(): boolean {
  return document.getElementById("fx-pergunta") !== null;
}

export function fecharPergunta(): void {
  const camada = document.getElementById("fx-pergunta");
  if (!camada) return;
  camada.remove();
  aoConfirmar = null;
  if (focoDeAntes instanceof HTMLElement && focoDeAntes.isConnected) focoDeAntes.focus();
  focoDeAntes = null;
}

const BOTAO =
  "tw:h-8 tw:rounded-md tw:border tw:border-solid tw:bg-paper tw:px-3 tw:font-medium tw:outline-none tw:focus-visible:shadow-foco";

export function perguntar(pergunta: Pergunta): void {
  fecharPergunta();
  focoDeAntes = document.activeElement;
  aoConfirmar = pergunta.aoConfirmar;
  const camada = document.createElement("div");
  camada.id = "fx-pergunta";
  camada.innerHTML =
    '<div data-fx-pergunta-fundo class="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/40"></div>' +
    '<div role="alertdialog" aria-modal="true" aria-labelledby="fx-pergunta-titulo" aria-describedby="fx-pergunta-texto" class="tw:fixed tw:top-1/2 tw:left-1/2 tw:z-200001 tw:flex tw:w-[min(440px,calc(100%-32px))] tw:-translate-x-1/2 tw:-translate-y-1/2 tw:flex-col tw:gap-3 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-4 tw:font-sans tw:text-cromado tw:text-ink tw:shadow-flutuante">' +
    '<h2 id="fx-pergunta-titulo" class="tw:m-0 tw:text-cromado-titulo tw:font-semibold">' +
    escapar(pergunta.titulo) +
    "</h2>" +
    '<div id="fx-pergunta-texto" class="tw:flex tw:flex-col tw:gap-2">' +
    '<p class="tw:m-0 tw:text-muted">' +
    escapar(pergunta.texto) +
    "</p>" +
    '<ul class="tw:m-0 tw:max-h-40 tw:list-none tw:overflow-auto tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-header tw:p-0">' +
    pergunta.itens
      .map(
        (item) =>
          '<li class="tw:truncate tw:border-0 tw:border-b tw:border-solid tw:border-grid-line tw:px-2.5 tw:py-1.5 tw:font-medium tw:last:border-b-0">' +
          escapar(item) +
          "</li>",
      )
      .join("") +
    "</ul></div>" +
    '<div class="tw:flex tw:justify-end tw:gap-1.5">' +
    '<button type="button" data-fx-pergunta-voltar class="' +
    BOTAO +
    ' tw:border-line-strong tw:text-ink tw:hover:bg-hover">Voltar</button>' +
    '<button type="button" data-fx-pergunta-confirmar class="' +
    BOTAO +
    ' tw:border-danger-line tw:text-danger tw:hover:bg-danger-soft">' +
    escapar(pergunta.confirmar) +
    "</button></div></div>";
  document.body.appendChild(camada);
  camada.querySelector("[data-fx-pergunta-fundo]")?.addEventListener("click", fecharPergunta);
  camada.querySelector("[data-fx-pergunta-voltar]")?.addEventListener("click", fecharPergunta);
  camada.querySelector("[data-fx-pergunta-confirmar]")?.addEventListener("click", () => {
    const seguir = aoConfirmar;
    fecharPergunta();
    seguir?.();
  });
  camada.querySelector<HTMLElement>("[data-fx-pergunta-voltar]")?.focus();
}

/** O Tab anda só entre as respostas: o que está atrás da pergunta não recebe o foco. */
export function andarNaPergunta(paraTras: boolean): void {
  const botoes = Array.from(document.querySelectorAll<HTMLElement>("#fx-pergunta button"));
  if (!botoes.length) return;
  const atual = botoes.indexOf(document.activeElement as HTMLElement);
  const proximo = (atual + (paraTras ? -1 : 1) + botoes.length) % botoes.length;
  botoes[proximo]?.focus();
}
