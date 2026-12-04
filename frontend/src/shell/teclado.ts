// Ctrl+K alterna a paleta. Os atalhos Alt+letra do menu do Hardness (sistema.js,
// abrirMenuPorNome e Alt+M) saem. Setas, Enter e Esc deixam de andar nesse menu e seguem
// no miolo. Os atalhos do Hardness não rodam com a tecla que nasce numa tela em React.
import { estado } from "./estado";
import { alternarPaleta, fecharPaleta, fecharPops, paletaAberta } from "./flutuantes";
import { escolherDestaque, moverDestaque } from "./paleta";
import { andarNaPergunta, fecharPergunta, perguntaAberta } from "./pergunta";

function consumir(evento: KeyboardEvent): void {
  evento.preventDefault();
  evento.stopPropagation();
}

export function aoTecla(evento: KeyboardEvent): void {
  // Com a pergunta aberta o teclado é dela: Esc volta, o Tab fica entre as respostas e
  // nenhum atalho alcança o que está atrás.
  if (perguntaAberta()) {
    if (evento.key === "Escape") {
      consumir(evento);
      fecharPergunta();
    } else if (evento.key === "Tab") {
      consumir(evento);
      andarNaPergunta(evento.shiftKey);
    } else {
      evento.stopPropagation();
    }
    return;
  }
  const ctrlK =
    evento.ctrlKey &&
    !evento.metaKey &&
    !evento.altKey &&
    !evento.shiftKey &&
    evento.key &&
    evento.key.toLowerCase() === "k";
  if (ctrlK) {
    if (!document.getElementById("fx-shell")) return;
    consumir(evento);
    alternarPaleta();
    return;
  }
  if (estado.pop && evento.key === "Escape") {
    consumir(evento);
    fecharPops();
    return;
  }
  if (!paletaAberta()) return;
  if (evento.key === "Escape") {
    consumir(evento);
    fecharPaleta();
    return;
  }
  if (evento.key === "ArrowDown" || evento.key === "ArrowUp") {
    consumir(evento);
    moverDestaque(evento.key === "ArrowDown" ? 1 : -1);
    return;
  }
  if (evento.key === "Enter") {
    consumir(evento);
    escolherDestaque();
  }
}

const ATALHOS_DO_MENU = [
  "Alt+M",
  "Alt+C",
  "Alt+V",
  "Alt+E",
  "Alt+F",
  "Alt+L",
  "Alt+X",
  "Alt+B",
  "Alt+G",
  "Alt+T",
  "Alt+O",
  "Alt+S",
];

export function tirarAtalhosDoMenu(): void {
  const atalhos = window.shortcut;
  if (!atalhos || typeof atalhos.remove !== "function") return;
  for (const atalho of ATALHOS_DO_MENU) atalhos.remove(atalho);
}

// As telas em React (src/desktop) respondem pelo próprio teclado. Os atalhos do Hardness
// escutam o document inteiro e agem na última grade ou janela visível dele, venha a tecla
// de onde vier: Enter no filtro de uma tela em React consultava a grade do Hardness que
// estava atrás. Cada atalho do shortcut.js passa a ignorar a tecla que nasce dentro de
// [data-fx-react].
function daTelaEmReact(evento: Event): boolean {
  const alvo = evento.target;
  return alvo instanceof Element && alvo.closest("[data-fx-react]") !== null;
}

function cercar(atalho: AtalhoDoHardness): void {
  if (atalho.fxCercado) return;
  const original = atalho.callback;
  const cercado = function (this: unknown, evento: Event): unknown {
    if (daTelaEmReact(evento)) return undefined;
    return original.call(this, evento);
  };
  atalho.target.removeEventListener(atalho.event, original, false);
  atalho.target.addEventListener(atalho.event, cercado, false);
  // O remove do shortcut.js solta o ouvinte que está guardado aqui.
  atalho.callback = cercado;
  atalho.fxCercado = true;
}

// Cerca os atalhos já registrados e os que as telas do Hardness registrarem depois.
export function cercarAtalhosDoHardness(): void {
  const atalhos = window.shortcut;
  if (!atalhos || !atalhos.all_shortcuts) return;
  for (const atalho of Object.values(atalhos.all_shortcuts)) cercar(atalho);
  const registrar = atalhos.add;
  if (atalhos.fxCercado || typeof registrar !== "function") return;
  atalhos.add = function (this: AtalhosDoHardness, nome, funcao, opcoes) {
    registrar.call(this, nome, funcao, opcoes);
    const registrado = this.all_shortcuts?.[nome.toLowerCase()];
    if (registrado) cercar(registrado);
  };
  atalhos.fxCercado = true;
}

const TECLAS_DO_MENU = ["Up", "Down", "Left", "Right", "Enter", "Esc"];

// O eventosTeclado é o de src/sistema/teclado.ts. O shell marca a versão dele para não
// embrulhar duas vezes.
type EventosTeclado = typeof eventosTeclado & { fxSemMenu?: boolean };

// O eventosTeclado do Hardness anda no menu do topo quando um grupo dele está aberto.
// O shell fecha esse grupo antes, e a tecla segue para o miolo.
export function tirarTeclasDoMenu(): void {
  const original: EventosTeclado = window.eventosTeclado;
  if (typeof original !== "function") return;
  if (original.fxSemMenu) return;
  const semMenu: EventosTeclado = function (this: unknown, ...argumentos) {
    if (TECLAS_DO_MENU.includes(argumentos[0])) {
      const aberto = document.querySelector("#topoMenu #barra li a.hover");
      if (aberto && window.jQuery) {
        window.jQuery("#topoMenu #barra li a.hover").trigger("mouseout");
      }
    }
    return original.apply(this, argumentos);
  };
  semMenu.fxSemMenu = true;
  window.eventosTeclado = semMenu;
}
