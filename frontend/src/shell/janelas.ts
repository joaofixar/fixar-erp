// As janelas do Hardness são diálogos do jQuery UI dentro do #desktop. Cada uma guarda a
// raiz (janelaIdRoot) com que o abrirJanela a abriu. A aba do shell é a raiz: a janela de
// módulo e o que a tela empilha por cima dela aparecem e somem juntos.
import { estado, indiceDaAba } from "./estado";
import { posicionarPaleta, paletaAberta } from "./paleta";

function jq(): JQueryStatic {
  return window.jQuery as JQueryStatic;
}

// O novoDialog e o resize do sistema.js posicionam as janelas por estas medidas. O #desktop
// vira uma camada fixa sobre a área do shell.
export function medirArea(): void {
  const area = document.getElementById("fx-area");
  if (!area) return;
  const rect = area.getBoundingClientRect();
  const desktop = document.getElementById("desktop");
  window.oneWindow = false;
  window.desktopLeft = Math.round(rect.left);
  window.desktopRight = 0;
  window.desktopDown = 0;
  window.desktopUp = Math.round(rect.top);
  window.desktopUpFull = window.desktopUp;
  window.desktopWidth = Math.round(rect.right);
  window.desktopHeight = Math.round(rect.height);
  if (!desktop) return;
  desktop.style.position = "fixed";
  desktop.style.top = rect.top + "px";
  desktop.style.left = rect.left + "px";
  desktop.style.width = rect.width + "px";
  desktop.style.height = rect.height + "px";
  desktop.style.margin = "0";
  if (paletaAberta()) posicionarPaleta();
}

function caixas(raiz: string): JQuery[] {
  const lista: JQuery[] = [];
  jq()(".ui-dialog-content").each(function () {
    const conteudo = jq()(this);
    if (conteudo.data("janelaIdRoot") !== raiz) return;
    lista.push(conteudo.parent());
  });
  return lista;
}

/** A tela nova ocupa a área. O #desktop, com o diálogo do legado, sai da frente. */
export function aplicarPaineis(): void {
  const shell = document.getElementById("fx-shell");
  let nova = false;
  for (const painel of document.querySelectorAll<HTMLElement>("[data-fx-painel]")) {
    const aberto = painel.getAttribute("data-fx-painel") === estado.visivel;
    painel.hidden = !aberto;
    if (aberto) nova = true;
  }
  shell?.toggleAttribute("data-fx-tela-nova", nova);
}

/** Mostra as janelas da aba visível e esconde as das outras abas. Janela solta fica como está. */
export function aplicarMiolo(): void {
  aplicarPaineis();
  jq()(".ui-dialog-content").each(function () {
    const conteudo = jq()(this);
    const raiz: unknown = conteudo.data("janelaIdRoot");
    if (indiceDaAba(raiz) < 0) return;
    const aberto = raiz === estado.visivel;
    const caixa = conteudo.parent();
    caixa.toggle(aberto);
    if (aberto) {
      caixa.removeClass("ui-widget-content-gray").css("opacity", "1");
    }
    jq()("#w-overlay-" + conteudo.attr("id")).toggle(aberto);
  });
}

// O abrirJanela cria o diálogo 100 ms depois da chamada.
export function esperarMiolo(raiz: string, pronto: () => void): void {
  let tentativas = 0;
  (function olhar() {
    if (caixas(raiz).length || tentativas > 40) {
      pronto();
      return;
    }
    tentativas += 1;
    window.setTimeout(olhar, 50);
  })();
}

function conteudosDaRaiz(raiz: string): JQuery[] {
  const lista: JQuery[] = [];
  jq()(".ui-dialog-content").each(function () {
    const conteudo = jq()(this);
    if (String(conteudo.data("janelaIdRoot")) !== String(raiz)) return;
    lista.push(conteudo);
  });
  lista.reverse();
  return lista;
}

// Fecha com dialog("close"), sem a tecla Esc. A pergunta de algumas janelas continua no
// Esc delas (beforeClose em sistema.js, keyCode 27).
export function fecharJanelas(raiz: string): void {
  for (const conteudo of conteudosDaRaiz(raiz)) {
    conteudo.parent().hide();
    jq()("#w-overlay-" + conteudo.attr("id")).remove();
    if (!conteudo.data("dialog")) continue;
    try {
      // A janela já fechada fica um instante na página até o Hardness tirá-la. Fechá-la de
      // novo faz o close dele rodar sobre um registro que ele já apagou.
      if (!conteudo.dialog("isOpen")) continue;
      conteudo.dialog("close");
    } catch {
      // A falha ao fechar uma janela não impede de fechar as outras.
    }
  }
}

/** Fecha as janelas cuja raiz não é aba: a janela solta e o que estiver empilhado nela. */
export function fecharJanelasSoltas(): void {
  const raizes: string[] = [];
  jq()(".ui-dialog-content").each(function () {
    const guardada: unknown = jq()(this).data("janelaIdRoot");
    if (guardada == null) return;
    const raiz = String(guardada);
    if (indiceDaAba(raiz) >= 0) return;
    if (!raizes.includes(raiz)) raizes.push(raiz);
  });
  raizes.forEach(fecharJanelas);
}

export function semDialogoVisivel(): boolean {
  let algum = false;
  jq()(".ui-dialog").each(function () {
    if (jq()(this).is(":visible")) algum = true;
  });
  return !algum;
}
