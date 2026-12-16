// Shell do desktop logado (ADR 0034). Entra pelo gancho de index.tpl (ADR 0006) e sai em
// backend/publico/shell.js.
//
//   shell/bancada/      o chrome no modelo F (ADR 0047): topo, trilho, árvore, abas,
//                       centro, inspetor, painel inferior, status, flutuantes, paleta;
//   shell/estado.ts     o que o shell lembra e as ações sobre isso;
//   shell/menu.ts       o menu do perfil, da rota /fx/menu;
//   shell/telas.ts      a tela nova em React, montada na aba;
//   shell/carga.tsx     o Carregando e a falha da aba, e o aviso de conexão;
//   shell/usuario.ts    a janela do usuário e o nome de quem está na sessão;
//   shell/notificacoes.ts  o sino: a sonda, a caixa, os avisos e as preferências (ADR 0060);
//   shell/legado.ts     a ponte com o Hardness (sai quando a última tela migrar);
//   shell/miolo.ts      os acertos visuais nas janelas do Hardness (idem).
import { createElement } from "react";
import { flushSync } from "react-dom";
import { createRoot } from "react-dom/client";
import { Bancada } from "./shell/bancada/Bancada";
import { estado, ligarTema } from "./shell/estado";
import { ligarLegado, prepararLegado, tirarNuvemESelos } from "./shell/legado";
import { ligarConexao, quandoVoltar } from "./shell/carga";
import { carregarMenu } from "./shell/menu";
import { observarMiolo } from "./shell/miolo";
import { ligarNotificacoes } from "./shell/notificacoes";
import { carregarSessao } from "./shell/usuario";

// Os componentes do UI SDK medem e rolam a página. O jsdom dos testes não tem estas APIs.
function garantirMedicao(): void {
  if (typeof window.ResizeObserver !== "function") {
    window.ResizeObserver = function ResizeObserver(this: ResizeObserver) {
      this.observe = () => {};
      this.unobserve = () => {};
      this.disconnect = () => {};
    } as unknown as typeof ResizeObserver;
  }
  if (typeof window.performance.getEntriesByType !== "function") {
    window.performance.getEntriesByType = () => [];
  }
  if (typeof Element.prototype.scrollIntoView !== "function") {
    Element.prototype.scrollIntoView = () => {};
  }
  if (typeof Element.prototype.getAnimations !== "function") {
    Element.prototype.getAnimations = () => [];
  }
  if (typeof window.requestAnimationFrame !== "function") {
    window.requestAnimationFrame = (fn) => window.setTimeout(() => fn(Date.now()), 0);
    window.cancelAnimationFrame = (id) => window.clearTimeout(id);
  }
}

function montar(): void {
  if (!document.getElementById("topo") || !document.getElementById("desktop")) return;
  garantirMedicao();
  tirarNuvemESelos();
  if (document.getElementById("fx-shell")) return;
  // Na janela avulsa do Hardness (oneWindow) não há shell.
  if (window.g && String(window.g.oneWindow) === "1") return;

  const raiz = document.createElement("div");
  raiz.id = "fx-shell";
  raiz.className = "tw:fixed tw:inset-0 tw:grid tw:h-dvh tw:bg-canvas tw:font-sans tw:text-cromado tw:text-ink";
  document.body.appendChild(raiz);
  prepararLegado();
  flushSync(() => {
    createRoot(raiz).render(createElement(Bancada, { raiz }));
  });
  ligarConexao();
  // O menu que não veio é pedido de novo quando a conexão volta.
  quandoVoltar(() => {
    if (estado.menuFalhou) void carregarMenu();
  });
  void carregarMenu();
  void carregarSessao();
  ligarLegado();
  observarMiolo();
  ligarNotificacoes();
}

// O shell só monta quando o jQuery e o abrirJanela do Hardness já existem.
function iniciar(): void {
  if (typeof window.abrirJanela !== "function" || !window.jQuery) {
    window.setTimeout(iniciar, 30);
    return;
  }
  montar();
}

// O tema entra antes de esperar o Hardness, para a página não piscar no claro.
ligarTema();

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", iniciar);
} else {
  iniciar();
}
