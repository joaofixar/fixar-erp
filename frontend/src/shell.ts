// Shell do desktop logado: a sidebar com o menu, o topo, a faixa de abas e a área, em volta
// do miolo que o Hardness desenha. O chrome é do shell (ADR 0034). Entra pelo gancho de
// index.tpl (ADR 0006) e sai em backend/publico/shell.js. Cada parte explica a sua regra
// no arquivo dela, em ./shell. A nuvem sai do topo. Modo IDE e Editando App não são desenhados.
import { createElement } from "react";
import { flushSync } from "react-dom";
import { createRoot } from "react-dom/client";
import { irParaInicio, mostrarAba, soltarAba } from "./shell/abas";
import { ficarNaFrenteDaRaizAberta, ficarNaFrenteDoAbrirJanela } from "./shell/abrir";
import { passoAtual } from "./shell/acesso";
import { observarContagem } from "./shell/alertas";
import { Chrome } from "./shell/chrome";
import { escolherItem } from "./shell/destino";
import { estado } from "./shell/estado";
import {
  alternarPop,
  alternarSino,
  aoClicarNoPainel,
  aoPesquisar,
  fecharPops,
  redesenharAcesso,
} from "./shell/flutuantes";
import { aplicarMiolo, medirArea } from "./shell/janelas";
import { carregarMenu } from "./shell/menu";
import { limparFiltroDoVazio, observarMiolo } from "./shell/miolo";
import { fecharPaleta } from "./shell/paleta";
import { gravarPreferencia } from "./shell/preferencias";
import { aplicarRecolhida } from "./shell/sidebar";
import { aoTecla, cercarAtalhosDoHardness, tirarAtalhosDoMenu, tirarTeclasDoMenu } from "./shell/teclado";
import { fecharTela } from "./shell/telas";
import { atualizarTrabalho, montarTrabalho } from "./shell/trabalho";
import { trocar } from "./shell/troca";

function tirarNuvemESelos(): void {
  document.querySelector("#topo .lojaApp")?.remove();
  const footer = document.getElementById("footer");
  if (!footer) return;
  for (const span of Array.from(footer.querySelectorAll("span")).reverse()) {
    const texto = span.textContent || "";
    if (texto.includes("Modo IDE") || texto.includes("Editando App")) span.remove();
  }
}

// As janelas de módulo se reposicionam pelo resize do Hardness (sistema.js),
// que lê desktopLeft depois de fixDesktopSize. Sem animação na coluna: o
// miolo não acompanha uma transição e pularia no fim dela.
function alternarRecolhida(): void {
  estado.recolhida = !estado.recolhida;
  gravarPreferencia("fx-sidebar", estado.recolhida ? "recolhida" : "");
  fecharPops();
  aplicarRecolhida();
  window.dispatchEvent(new Event("resize"));
}

function alvo(evento: Event, seletor: string): Element | null {
  return (evento.target as Element).closest(seletor);
}

function aoClicarNoShell(evento: MouseEvent): void {
  if (alvo(evento, "[data-fx-recolher]")) {
    evento.preventDefault();
    alternarRecolhida();
    return;
  }
  if (alvo(evento, "[data-fx-inicio]")) {
    evento.preventDefault();
    irParaInicio();
    return;
  }
  if (alvo(evento, "[data-fx-apps]")) {
    evento.preventDefault();
    alternarPop("apps");
    return;
  }
  if (alvo(evento, "[data-fx-sino]")) {
    evento.preventDefault();
    alternarSino();
    return;
  }
  if (alvo(evento, "[data-fx-empresa]")) {
    evento.preventDefault();
    alternarPop("empresa");
    return;
  }
  if (alvo(evento, "[data-fx-trocar]")) {
    evento.preventDefault();
    alternarPop("troca");
    return;
  }
  if (alvo(evento, "[data-fx-avatar]")) {
    evento.preventDefault();
    alternarPop("avatar");
  }
}

// Os pops e o estado vazio nascem fora do shell, por isso o clique é ouvido no documento.
function aoClicarNoDocumento(evento: MouseEvent): void {
  const item = alvo(evento, "[data-fx-item]");
  if (item) {
    evento.preventDefault();
    fecharPops();
    fecharPaleta();
    escolherItem(item, evento);
    return;
  }
  const limparVazio = alvo(evento, "[data-fx-vazio-limpar]");
  if (limparVazio) {
    evento.preventDefault();
    limparFiltroDoVazio(limparVazio);
    return;
  }
  const empresa = alvo(evento, "[data-fx-empresa-item]");
  if (empresa) {
    evento.preventDefault();
    trocar("selecionaEmpresa", "changeEmpresaAtual", empresa.getAttribute("data-fx-empresa-item"));
    return;
  }
  const usuario = alvo(evento, "[data-fx-usuario-item]");
  if (usuario) {
    evento.preventDefault();
    trocar("selecionaUsuario", "changeUsuarioAtual", usuario.getAttribute("data-fx-usuario-item"));
    return;
  }
  if (alvo(evento, "[data-fx-sair]")) {
    evento.preventDefault();
    window.location.href = "/logout";
    return;
  }
  // Escolher o passo grava o mesmo campo da tela de configuração, e a página abre de novo
  // nesse passo (alterarTamanhoFonte, em sistema.js).
  const densidade = alvo(evento, "[data-fx-pop] [data-fx-passo]");
  if (densidade) {
    evento.preventDefault();
    const escolhido = densidade.getAttribute("data-fx-passo");
    if (
      (escolhido === "12" || escolhido === "13" || escolhido === "14") &&
      escolhido !== passoAtual() &&
      typeof window.alterarTamanhoFonte === "function"
    ) {
      window.alterarTamanhoFonte(escolhido);
    }
    fecharPops();
    return;
  }
  if (!estado.pop) return;
  // Clique dentro de um flutuante, ou no controle que o abre, não fecha.
  if (
    alvo(
      evento,
      "[data-fx-pop], [data-fx-empresa], [data-fx-avatar], [data-fx-trocar], [data-fx-sino], [data-fx-apps], [data-fx-grupo-titulo], #messageAlert, .ui-datepicker",
    )
  ) {
    return;
  }
  fecharPops();
}

function ligarFaixa(faixa: HTMLElement): void {
  faixa.addEventListener("click", (evento) => {
    const fechar = alvo(evento, "[data-fx-fechar]");
    if (fechar) {
      evento.preventDefault();
      fecharTela(fechar.getAttribute("data-fx-fechar"));
      return;
    }
    const aba = alvo(evento, "[data-fx-aba]");
    if (!aba) return;
    mostrarAba(aba.getAttribute("data-fx-aba"));
  });
  faixa.addEventListener("dragstart", (evento) => {
    if (alvo(evento, "[data-fx-fechar]")) {
      evento.preventDefault();
      return;
    }
    const aba = alvo(evento, "[data-fx-aba]");
    if (!aba) return;
    estado.arrastando = aba.getAttribute("data-fx-aba");
    const dados = evento.dataTransfer as DataTransfer;
    dados.effectAllowed = "move";
    dados.setData("text/plain", estado.arrastando ?? "");
  });
  faixa.addEventListener("dragover", (evento) => {
    if (!estado.arrastando) return;
    if (!alvo(evento, "[data-fx-aba]")) return;
    evento.preventDefault();
    (evento.dataTransfer as DataTransfer).dropEffect = "move";
  });
  faixa.addEventListener("drop", (evento) => {
    const aba = alvo(evento, "[data-fx-aba]");
    if (!aba || !estado.arrastando) return;
    evento.preventDefault();
    soltarAba(aba.getAttribute("data-fx-aba"));
  });
  faixa.addEventListener("dragend", () => {
    estado.arrastando = null;
  });
  // A roda do mouse rola a faixa de lado quando as abas não cabem.
  faixa.addEventListener(
    "wheel",
    (evento) => {
      if (evento.deltaX || !evento.deltaY) return;
      if (faixa.scrollWidth <= faixa.clientWidth) return;
      evento.preventDefault();
      faixa.scrollLeft += evento.deltaY;
    },
    { passive: false },
  );
}

// O ScrollArea do UI SDK mede o viewport. O jsdom dos testes não tem esses dois.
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

  const shell = document.createElement("div");
  shell.id = "fx-shell";
  shell.className =
    "tw:fixed tw:inset-0 tw:grid tw:h-dvh tw:bg-canvas tw:font-sans tw:text-cromado tw:text-ink";
  document.body.appendChild(shell);
  const raiz = createRoot(shell);
  flushSync(() => {
    raiz.render(createElement(Chrome));
  });
  aplicarRecolhida();
  observarContagem();
  document.getElementById("messageAlert")?.addEventListener("click", aoClicarNoPainel);
  redesenharAcesso();
  void carregarMenu();
  shell.addEventListener("click", aoClicarNoShell);
  document.addEventListener("click", aoClicarNoDocumento);
  shell.querySelector("[data-fx-pesquisar]")?.addEventListener("click", aoPesquisar);
  document.addEventListener("keydown", aoTecla, true);
  tirarAtalhosDoMenu();
  tirarTeclasDoMenu();
  cercarAtalhosDoHardness();
  window.setTimeout(tirarAtalhosDoMenu, 0);

  const faixa = document.getElementById("fx-faixa");
  if (faixa) ligarFaixa(faixa);

  ficarNaFrenteDaRaizAberta();
  window.fixDesktopSize = medirArea;
  medirArea();
  // O resize do sistema.js põe display:flex em toda janela de módulo.
  // Este roda depois dele e devolve só a aba visível.
  window.addEventListener("resize", () => {
    medirArea();
    fecharPops();
    aplicarMiolo();
  });

  montarTrabalho();
  atualizarTrabalho();
  observarMiolo();
  ficarNaFrenteDoAbrirJanela();
}

// O shell só monta quando o jQuery e o abrirJanela do Hardness já existem.
function iniciar(): void {
  if (typeof window.abrirJanela !== "function" || !window.jQuery) {
    window.setTimeout(iniciar, 30);
    return;
  }
  montar();
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", iniciar);
} else {
  iniciar();
}
