// Ctrl+K alterna a paleta. Os atalhos Alt+letra do menu do Hardness (sistema.js,
// abrirMenuPorNome e Alt+M) saem. Setas, Enter e Esc deixam de andar nesse menu e seguem
// no miolo.
import { estado } from "./estado";
import { alternarPaleta, fecharPaleta, fecharPops, paletaAberta } from "./flutuantes";
import { escolherDestaque, moverDestaque } from "./paleta";

function consumir(evento: KeyboardEvent): void {
  evento.preventDefault();
  evento.stopPropagation();
}

export function aoTecla(evento: KeyboardEvent): void {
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
