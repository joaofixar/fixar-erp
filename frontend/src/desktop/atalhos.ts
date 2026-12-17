// Os atalhos do desktop, num lugar só: a mesma função tem o mesmo atalho em toda tela
// (CODING_STANDARDS.md, Frontend). O atalho mora no botão que mostra a ação: apertar as
// teclas é apertar o botão, então ação desabilitada ou em andamento não roda por fora.
//
// gravar e atualizar repetem o Hardness (frontend/src/sistema/partida.ts, Ctrl+S e
// Alt+F5). Alt+F, Alt+E e Alt+D ficam de fora: o Chrome abre o menu e a barra de endereço.
import { shortcuts, useShortcut } from "@ui-sdk/react/shortcuts";
import * as React from "react";

export const ATALHOS = {
  incluir: "alt+i",
  // A busca rápida da lista; com Ctrl, a linha de filtro embaixo dos títulos (ADR 0059).
  filtro: "f3",
  linhaDeFiltro: "ctrl+f3",
  atualizar: "alt+f5",
  gravar: "mod+s",
  // O próximo passo do documento (Gerar pedido, Liberar para expedição), como no modelo F.
  proximoPasso: "f9",
  // Alt sozinho abre o menu do Chrome. O par com Shift fica na página.
  csv: "alt+shift+c",
  pdf: "alt+shift+p",
  // Enviar o documento por e-mail (abre a janela) e, nela, mandar.
  email: "alt+shift+e",
  enviar: "mod+enter",
} as const;

export type Acao = keyof typeof ATALHOS;

type Lugar = {
  // A tela em que o atalho vale. Ele só roda enquanto ela é a tela em uso.
  escopo?: string;
  // A raiz da tela. Escondida (a aba de trás), a tela não responde.
  raiz?: React.RefObject<HTMLElement | null>;
  // A janela em que o atalho vale. Com janela aberta, os atalhos da tela ficam parados.
  camada?: React.RefObject<Element | null>;
};

// A tela responde se está à vista. Os atalhos dela param enquanto há janela aberta nela:
// a janela prende o foco, e o que está atrás do véu não se alcança.
function responde(lugar: Lugar): boolean {
  if (!lugar.raiz) return true;
  const raiz = lugar.raiz.current;
  if (!raiz || raiz.getClientRects().length === 0) return false;
  return lugar.camada !== undefined || raiz.querySelector("[role='dialog']") === null;
}

const LugarDosAtalhos = React.createContext<Lugar>({});

export const LugarDosAtalhosProvider = LugarDosAtalhos.Provider;

export function useLugarDosAtalhos(): Lugar {
  return React.useContext(LugarDosAtalhos);
}

// Registra o atalho no lugar em que o componente está: a tela, ou a janela aberta nela.
export function useAtalho(teclas: string | null | undefined, aoApertar: () => void, descricao?: string): void {
  const lugar = useLugarDosAtalhos();
  useShortcut(teclas, aoApertar, {
    scope: lugar.escopo,
    layer: lugar.camada,
    when: () => responde(lugar),
    allowInInput: true,
    description: descricao,
  });
}

// A tela em uso: a última que recebeu o foco. Uma só por vez, para o mesmo atalho não
// rodar em duas telas.
let emUso: string | null = null;

function usar(escopo: string | null): void {
  if (emUso === escopo) return;
  if (emUso) shortcuts.setScope(emUso, false);
  emUso = escopo;
  if (escopo) shortcuts.setScope(escopo, true);
}

// As telas montadas, para a tecla achar a tela em uso quando o foco está fora delas.
// `semFoco`: a tela que responde sem o foco dentro dela (a tela da aba na bancada). A tela dentro
// de outra página (a lista filha da ficha) só responde com o foco nela.
const registradas = new Map<string, { raiz: React.RefObject<HTMLElement | null>; semFoco: boolean }>();

function visivel(no: HTMLElement | null | undefined): no is HTMLElement {
  return !!no && no.isConnected && no.getClientRects().length > 0;
}

// Antes dos atalhos (na captura): o foco dentro de uma tela escolhe ela (a mais funda, na faixa
// de outra); fora de todas (a árvore, o inspetor, a faixa de abas), vale a última em uso se
// ainda está à vista, senão a primeira à vista. Sem isto, F3 só funcionava com o foco na grade.
function escolherPelaTecla(): void {
  const ativo = document.activeElement;
  let dona: [string, HTMLElement] | null = null;
  for (const [escopo, { raiz }] of registradas) {
    const no = raiz.current;
    if (!no || !ativo || !no.contains(ativo)) continue;
    if (!dona || dona[1].contains(no)) dona = [escopo, no];
  }
  if (dona) {
    usar(dona[0]);
    return;
  }
  if (emUso && visivel(registradas.get(emUso)?.raiz.current)) return;
  for (const [escopo, { raiz, semFoco }] of registradas) {
    if (!semFoco || !visivel(raiz.current)) continue;
    usar(escopo);
    return;
  }
}

if (typeof document !== "undefined") document.addEventListener("keydown", escolherPelaTecla, true);

// Liga os atalhos da tela quando o foco entra nela. Eles continuam ligados se o foco
// some (a linha focada saiu da grade) e desligam quando o foco vai para outro lugar.
export function useEscopoDaTela(raiz: React.RefObject<HTMLElement | null>, semFoco = false): {
  lugar: Lugar;
  aoFocar: () => void;
  aoDesfocar: (evento: React.FocusEvent<HTMLElement>) => void;
} {
  const escopo = "fx-tela-" + React.useId();
  React.useEffect(() => {
    registradas.set(escopo, { raiz, semFoco });
    return () => {
      registradas.delete(escopo);
      if (emUso === escopo) usar(null);
    };
  }, [escopo, raiz, semFoco]);
  const lugar = React.useMemo<Lugar>(() => ({ escopo, raiz }), [escopo, raiz]);
  return {
    lugar,
    aoFocar: () => usar(escopo),
    aoDesfocar: (evento) => {
      const destino = evento.relatedTarget;
      if (!(destino instanceof Node) || evento.currentTarget.contains(destino)) return;
      if (emUso === escopo) usar(null);
    },
  };
}
