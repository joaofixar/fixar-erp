// A bancada (ADR 0047): o chrome do desktop logado no modelo F. Substitui o AppShell da
// ADR 0034 e guarda o que ele fazia (menu, abas, flutuantes, paleta, pergunta, janela do
// usuário), com as regiões novas:
//
//   Topo        marca, ir para (F6), caminho, empresa, Apps, sino, conta      Topo.tsx
//   Trilho      Início, telas (Ctrl B), pesquisa e os módulos                 Trilho.tsx
//   Árvore      os módulos e as telas do menu do perfil                       Arvore.tsx
//   Abas        as telas abertas                                              Abas.tsx
//   Centro      #fx-area, onde a tela (nova ou do Hardness) abre              Regioes.tsx
//   Inspetor    à direita, quando a tela da aba o pede (Ctrl I)               Regioes.tsx
//   Painel      embaixo, quando a tela da aba o pede (Ctrl J)                 Regioes.tsx
//   Status      base, quem, empresa, o texto da tela, não lidas, hora         Status.tsx
//   Sino        o painel das notificações, os avisos e as preferências         Notificacoes.tsx
//
// Tudo sai dos componentes do UI SDK (ADR 0019), pintados pelos tokens. O estado vem de
// estado.ts; o que vem do Hardness chega pelos ganchos que legado.ts preenche.
import { useEffect, useLayoutEffect, type ReactElement } from "react";
import { AvisoDeConexao } from "../carga";
import { alternarPaleta, alternarRecolhida, alternarRegiao, estado, fecharPops, regiaoDaAba } from "../estado";
import { Arvore } from "./Arvore";
import { useEstado } from "./comum";
import { Divisa } from "./Divisa";
import { Flutuantes } from "./Flutuantes";
import { JanelaDoUsuario } from "./JanelaDoUsuario";
import { AvisosNaTela, JanelaDePreferencias, PainelDoSino } from "./Notificacoes";
import { Paleta } from "./Paleta";
import { Pergunta } from "./Pergunta";
import { Regioes } from "./Regioes";
import { Status } from "./Status";
import { Topo } from "./Topo";
import { Trilho } from "./Trilho";

function soCtrl(evento: KeyboardEvent): boolean {
  return evento.ctrlKey && !evento.metaKey && !evento.altKey && !evento.shiftKey;
}

function tomar(evento: KeyboardEvent): void {
  evento.preventDefault();
  evento.stopPropagation();
}

/**
 * O teclado da bancada, na captura. Ctrl K e F6 abrem a pesquisa; Ctrl B, a árvore; Ctrl I e
 * Ctrl J, o inspetor e o painel, só quando a tela da aba os tem (fora disso a tecla segue para
 * a página). O resto é dos componentes; só o painel do sino fecha aqui no Esc e no clique fora.
 */
function aoTecla(evento: KeyboardEvent): void {
  if (estado.pergunta) return;
  const tecla = evento.key?.toLowerCase();
  if ((soCtrl(evento) && tecla === "k") || (evento.key === "F6" && !evento.ctrlKey && !evento.altKey && !evento.metaKey && !evento.shiftKey)) {
    tomar(evento);
    alternarPaleta();
    return;
  }
  if (soCtrl(evento) && tecla === "b") {
    tomar(evento);
    alternarRecolhida();
    return;
  }
  if (soCtrl(evento) && (tecla === "i" || tecla === "j")) {
    const regiao = tecla === "i" ? "inspetor" : "painel";
    if (!regiaoDaAba(regiao)) return;
    tomar(evento);
    alternarRegiao(regiao);
    return;
  }
  if (estado.pop === "sino" && evento.key === "Escape" && !document.querySelector("[data-fx-preferencias]")) {
    tomar(evento);
    fecharPops();
  }
}

/**
 * As teclas que o navegador usaria (F3 procurar, F1 ajuda, F7 cursor, F11 tela cheia, Ctrl S
 * salvar a página, Ctrl P imprimir) ficam com o sistema. Corre no fim (window, na bolha): os
 * atalhos das telas já tiveram a vez. F5 (recarregar) e F12 (ferramentas) seguem com o navegador.
 */
function prenderTeclasDoNavegador(evento: KeyboardEvent): void {
  const f = /^F([1-9]|1[01])$/.test(evento.key) && evento.key !== "F5";
  const ctrl = (evento.ctrlKey || evento.metaKey) && !evento.altKey && ["s", "p"].includes(evento.key?.toLowerCase());
  if (f || ctrl) evento.preventDefault();
}

function aoClicarFora(evento: MouseEvent): void {
  if (estado.pop !== "sino") return;
  // A janela de preferências e os avisos não fecham o painel. O caminho do evento, e não o alvo:
  // o botão da notificação some no mesmo clique (vira "Confirmar") e já não tem ancestrais.
  const dentro = "[data-fx-sino], [data-fx-alertas], [data-fx-notificacoes], [data-fx-preferencias], [data-fx-avisos]";
  const caminho = typeof evento.composedPath === "function" ? evento.composedPath() : [evento.target];
  if (caminho.some((no) => no instanceof Element && no.matches(dentro))) return;
  fecharPops();
}

export function Bancada({ raiz }: { raiz: HTMLElement }): ReactElement {
  useEstado();
  useLayoutEffect(() => {
    raiz.toggleAttribute("data-fx-recolhida", estado.recolhida);
  });
  useEffect(() => {
    document.addEventListener("keydown", aoTecla, true);
    document.addEventListener("click", aoClicarFora);
    window.addEventListener("keydown", prenderTeclasDoNavegador);
    return () => {
      window.removeEventListener("keydown", prenderTeclasDoNavegador);
      document.removeEventListener("keydown", aoTecla, true);
      document.removeEventListener("click", aoClicarFora);
    };
  }, []);
  return (
    <>
      <Topo />
      <AvisoDeConexao />
      <div className="tw:flex tw:min-h-0 tw:min-w-0">
        <Trilho />
        <Arvore />
        {estado.recolhida ? null : <Divisa qual="arvore" rotulo="Largura da árvore de telas" />}
        <Regioes />
      </div>
      <Status />
      <Flutuantes />
      <Paleta />
      <Pergunta />
      <JanelaDoUsuario />
      <PainelDoSino />
      <AvisosNaTela />
      <JanelaDePreferencias />
    </>
  );
}
