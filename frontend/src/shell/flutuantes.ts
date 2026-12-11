// Os flutuantes do shell: os pops da empresa, do grupo, do avatar e do Apps, o pop do sino
// e a paleta. Só um fica aberto; abrir um fecha o outro. Os pops nascem no body, como a
// paleta: o #desktop é uma camada por cima da área, e um menu dentro do shell ficaria atrás
// da janela aberta.
import { abrirPainelAlertas, fecharPainelAlertas, pintarSino, tituloAlertas } from "./alertas";
import { montarConta, soltarConta } from "./conta";
import { estado, type Pop } from "./estado";
import { abrirPaleta, fecharPaleta, focarPaleta, paletaAberta } from "./paleta";
import { htmlPopApps, htmlPopGrupo } from "./sidebar";
import { htmlPopEmpresa, htmlPopTroca, pintarApps, pintarEmpresa } from "./topo";

type Lado = "esquerda" | "direita" | "lateral";

function soltarPop(): void {
  soltarConta();
  document.querySelector("[data-fx-pop]")?.remove();
}

function colocarPop(html: string, ancora: Element | null, lado: Lado): void {
  soltarPop();
  if (!html || !ancora) return;
  const suporte = document.createElement("div");
  suporte.innerHTML = html;
  const pop = suporte.firstElementChild as HTMLElement | null;
  if (!pop) return;
  document.body.appendChild(pop);
  const rect = ancora.getBoundingClientRect();
  if (lado === "lateral") {
    let topo = rect.top;
    const limite = window.innerHeight - pop.offsetHeight - 8;
    if (topo > limite) topo = limite;
    if (topo < 8) topo = 8;
    pop.style.top = topo + "px";
    pop.style.left = rect.right + 8 + "px";
    return;
  }
  pop.style.top = rect.bottom + 4 + "px";
  pop.style.left = "0px";
  let esquerda = lado === "direita" ? rect.right - pop.offsetWidth : rect.left;
  if (esquerda < 8) esquerda = 8;
  pop.style.left = esquerda + "px";
}

function sincronizarPop(): void {
  switch (estado.pop) {
    case "empresa":
      colocarPop(htmlPopEmpresa(), document.querySelector("[data-fx-empresa]"), "esquerda");
      return;
    case "grupo":
      colocarPop(
        htmlPopGrupo(estado.grupoDoPop),
        document.querySelector('[data-fx-grupo-titulo="' + estado.grupoDoPop + '"]'),
        "lateral",
      );
      return;
    case "avatar":
      soltarPop();
      montarConta(document.getElementById("fx-avatar"));
      return;
    case "troca":
      colocarPop(htmlPopTroca(), document.querySelector("[data-fx-trocar]"), "direita");
      return;
    case "apps":
      colocarPop(htmlPopApps(), document.querySelector("[data-fx-apps]"), "direita");
      return;
    default:
      // O sino usa o painel do Hardness, não um pop do shell.
      soltarPop();
  }
}

/** Repinta o que depende de quem está logado e do flutuante aberto. */
export function redesenharAcesso(): void {
  pintarEmpresa();
  pintarSino();
  pintarApps();
  sincronizarPop();
}

export function fecharPops(): void {
  if (!estado.pop) return;
  const sino = estado.pop === "sino";
  estado.pop = null;
  if (sino) fecharPainelAlertas();
  redesenharAcesso();
}

export function alternarPop(nome: Exclude<Pop, "sino" | "grupo">): void {
  if (paletaAberta()) fecharPaleta();
  if (estado.pop === "sino") fecharPainelAlertas();
  estado.pop = estado.pop === nome ? null : nome;
  redesenharAcesso();
}

/** Com a sidebar recolhida, o clique no grupo abre os itens dele num pop ao lado. */
export function alternarGrupoNoPop(chave: string): void {
  if (paletaAberta()) fecharPaleta();
  if (estado.pop === "sino") fecharPainelAlertas();
  if (estado.pop === "grupo" && estado.grupoDoPop === chave) {
    estado.pop = null;
  } else {
    estado.pop = "grupo";
    estado.grupoDoPop = chave;
  }
  redesenharAcesso();
}

export function alternarSino(): void {
  if (estado.pop === "sino") {
    fecharPops();
    return;
  }
  if (!document.getElementById("messageAlert")) return;
  if (paletaAberta()) fecharPaleta();
  if (estado.pop) {
    estado.pop = null;
    soltarPop();
  }
  estado.pop = "sino";
  abrirPainelAlertas();
  redesenharAcesso();
}

// O clique que tira o alerta da lista fecha o pop.
export function aoClicarNoPainel(evento: Event): void {
  if (estado.pop !== "sino") return;
  tituloAlertas();
  const item = (evento.target as Element).closest("li.msgalert");
  if (!item || item.isConnected) return;
  estado.pop = null;
  fecharPainelAlertas();
  redesenharAcesso();
}

export function abrirPaletaDoMenu(): void {
  if (estado.pop) fecharPops();
  abrirPaleta();
}

/** A lupa abre a paleta ou, com ela aberta, devolve o foco ao campo. */
export function aoPesquisar(): void {
  if (paletaAberta()) {
    focarPaleta();
    return;
  }
  abrirPaletaDoMenu();
}

/** Ctrl+K alterna a paleta. */
export function alternarPaleta(): void {
  if (paletaAberta()) fecharPaleta();
  else abrirPaletaDoMenu();
}

export { fecharPaleta, paletaAberta };
