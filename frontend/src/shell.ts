// Shell do desktop logado: a sidebar com o menu, o topo, a faixa de abas e a área, em volta
// do miolo que o Hardness desenha. Entra pelo gancho de index.tpl (ADR 0006) e sai em
// backend/publico/shell.js. Cada parte explica a sua regra no arquivo dela, em ./shell.
// A nuvem sai do topo. Modo IDE e Editando App não são desenhados.
import { irParaInicio, mostrarAba, soltarAba } from "./shell/abas";
import { ficarNaFrenteDaRaizAberta, ficarNaFrenteDoAbrirJanela } from "./shell/abrir";
import { passoAtual } from "./shell/acesso";
import { observarContagem } from "./shell/alertas";
import { estado } from "./shell/estado";
import {
  alternarGrupoNoPop,
  alternarPop,
  alternarSino,
  aoClicarNoPainel,
  aoPesquisar,
  fecharPops,
  redesenharAcesso,
} from "./shell/flutuantes";
import { icone } from "./shell/icones";
import { aplicarMiolo, medirArea } from "./shell/janelas";
import { limparFiltroDoVazio, observarMiolo } from "./shell/miolo";
import { gravarPreferencia } from "./shell/preferencias";
import { alternarGrupo, aplicarRecolhida, htmlMenu } from "./shell/sidebar";
import { aoTecla, cercarAtalhosDoHardness, tirarAtalhosDoMenu, tirarTeclasDoMenu } from "./shell/teclado";
import { fecharTela } from "./shell/telas";
import { pintarCaminho } from "./shell/topo";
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

function htmlShell(): string {
  return (
    '<aside class="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-col tw:overflow-hidden tw:bg-side tw:text-side-ink">' +
    '<div data-fx-marca class="tw:relative tw:flex tw:h-13 tw:shrink-0 tw:items-center tw:gap-2.5 tw:border-b tw:border-white/10 tw:px-3">' +
    '<img data-fx-logo src="/fx/fixar-branca.png" alt="Fixar Industrial" width="48" height="24" class="tw:block tw:h-6 tw:w-12 tw:shrink-0">' +
    '<div data-fx-rotulo class="tw:min-w-0 tw:flex-1">' +
    '<p class="tw:m-0 tw:truncate tw:text-cromado-titulo tw:font-semibold tw:leading-tight tw:text-white">FX ERP</p>' +
    '<div id="fx-empresa"></div></div>' +
    '<span data-fx-rotulo data-fx-troca hidden class="tw:pointer-events-none tw:shrink-0 tw:text-side-muted">' +
    icone("subirDescer", 16) +
    "</span></div>" +
    '<nav id="fx-menu" aria-label="Menu" class="tw:min-h-0 tw:flex-1 tw:overflow-y-auto tw:overflow-x-hidden tw:pb-4">' +
    htmlMenu() +
    "</nav></aside>" +
    '<div class="tw:grid tw:min-h-0 tw:min-w-0 tw:grid-rows-[52px_40px_minmax(0,1fr)]">' +
    '<header class="tw:flex tw:min-w-0 tw:items-center tw:gap-2 tw:border-b tw:border-line tw:bg-paper tw:pl-2 tw:pr-3">' +
    '<button type="button" data-fx-recolher class="tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-black/5 tw:hover:text-ink">' +
    icone("painel", 18) +
    "</button>" +
    '<span aria-hidden="true" class="tw:h-4 tw:w-px tw:shrink-0 tw:bg-line"></span>' +
    '<nav id="fx-caminho" aria-label="Caminho" class="tw:flex tw:min-w-0 tw:flex-1 tw:items-center tw:gap-1.5 tw:px-1"></nav>' +
    '<button type="button" data-fx-pesquisar class="tw:flex tw:h-8 tw:w-56 tw:shrink-0 tw:items-center tw:gap-2 tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-header tw:px-2.5 tw:text-muted tw:hover:border-scroll-handle tw:hover:text-ink" aria-label="Pesquisar o menu">' +
    icone("lupa", 15, "tw:shrink-0") +
    '<span class="tw:flex-1 tw:text-left">Pesquisar…</span>' +
    "<kbd data-fx-tecla>Ctrl K</kbd>" +
    "</button>" +
    '<button type="button" data-fx-apps hidden class="tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-black/5 tw:hover:text-ink" aria-label="Apps" title="Apps" aria-haspopup="menu" aria-expanded="false">' +
    icone("grade", 18) +
    "</button>" +
    '<button type="button" data-fx-sino class="tw:relative tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-black/5 tw:hover:text-ink" aria-label="Alertas" aria-haspopup="dialog" aria-expanded="false">' +
    icone("sino", 18) +
    '<span data-fx-sino-contagem hidden aria-hidden="true" class="tw:pointer-events-none tw:absolute tw:top-0.5 tw:right-0.5 tw:min-w-3.5 tw:rounded-full tw:bg-accent tw:px-0.5 tw:text-center tw:text-[10px] tw:font-semibold tw:leading-3.5 tw:text-white"></span>' +
    "</button>" +
    '<div id="fx-avatar" class="tw:relative tw:shrink-0"></div></header>' +
    '<div id="fx-faixa" role="tablist" aria-label="Telas abertas" class="tw:flex tw:min-w-0 tw:items-center tw:gap-1 tw:overflow-x-auto tw:bg-canvas tw:px-2"></div>' +
    '<div id="fx-area" class="tw:min-h-0 tw:min-w-0"></div></div>'
  );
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
  const grupo = alvo(evento, "[data-fx-grupo-titulo]");
  if (grupo) {
    evento.preventDefault();
    const chave = grupo.getAttribute("data-fx-grupo-titulo") ?? "";
    if (estado.recolhida) {
      alternarGrupoNoPop(chave);
      return;
    }
    fecharPops();
    alternarGrupo(chave);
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
  if (alvo(evento, "[data-fx-avatar]")) {
    evento.preventDefault();
    alternarPop("avatar");
  }
}

// Os pops e o estado vazio nascem fora do shell, por isso o clique é ouvido no documento.
function aoClicarNoDocumento(evento: MouseEvent): void {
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
  if (alvo(evento, "[data-fx-pop] [data-fx-item]")) {
    fecharPops();
    return;
  }
  // Clique dentro de um flutuante, ou no controle que o abre, não fecha.
  if (
    alvo(
      evento,
      "[data-fx-pop], [data-fx-empresa], [data-fx-avatar], [data-fx-sino], [data-fx-apps], [data-fx-grupo-titulo], #messageAlert, .ui-datepicker",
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

function montar(): void {
  if (!document.getElementById("topo") || !document.getElementById("desktop")) return;
  tirarNuvemESelos();
  if (document.getElementById("fx-shell")) return;
  // Na janela avulsa do Hardness (oneWindow) não há shell.
  if (window.g && String(window.g.oneWindow) === "1") return;

  const shell = document.createElement("div");
  shell.id = "fx-shell";
  shell.className =
    "tw:fixed tw:inset-0 tw:grid tw:h-dvh tw:bg-canvas tw:font-sans tw:text-cromado tw:text-ink";
  shell.innerHTML = htmlShell();
  document.body.appendChild(shell);
  aplicarRecolhida();
  pintarCaminho();
  observarContagem();
  document.getElementById("messageAlert")?.addEventListener("click", aoClicarNoPainel);
  redesenharAcesso();
  shell.addEventListener("click", aoClicarNoShell);
  document.addEventListener("click", aoClicarNoDocumento);
  shell.querySelector("[data-fx-pesquisar]")?.addEventListener("click", aoPesquisar);
  document.addEventListener("keydown", aoTecla, true);
  tirarAtalhosDoMenu();
  tirarTeclasDoMenu();
  cercarAtalhosDoHardness();
  window.setTimeout(tirarAtalhosDoMenu, 0);

  ligarFaixa(document.getElementById("fx-faixa") as HTMLElement);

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
