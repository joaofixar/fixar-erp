// As telas em React dentro do desktop (docs/adr/0020). A tela nova continua abrindo pelo
// abrirJanela do Hardness; o que o servidor devolve para ela é só um nó [data-fx-tela] com a
// rota. O shell acha o nó, carrega o pacote das telas uma vez (telas.js e telas.css, só
// quando a primeira tela nova aparece) e pede a montagem. Quando o nó sai da página (a aba
// fechou, a janela foi atualizada), a tela é desmontada.
//
// A ficha de um registro é outra aba, com raiz própria. Fechar a ficha volta para a aba da
// lista que a abriu.
import type { DesktopDasTelas, TelasDoDesktop } from "../desktop/tela/hospede";
import { desenharFaixa, fecharAba, mostrarAba } from "./abas";
import { estado, indiceDaAba, type Aba } from "./estado";

const PACOTE = { js: "/fx/telas.js", css: "/fx/telas.css" };
const NOVA = ".ui-dialog-content > [data-fx-tela]:not([data-fx-montada])";
const FALHA_DE_CARGA = "Não foi possível carregar a tela. Atualize a página (F5) e abra de novo.";

let carga: Promise<TelasDoDesktop> | null = null;
const montadas = new Set<HTMLElement>();
// Raiz da aba da ficha -> raiz da aba que a abriu.
const origens = new Map<string, string>();
// Tela e registro -> raiz da aba pedida para ele. A ficha só diz de que registro é depois
// de ler o servidor; até lá é isto que impede o segundo clique de abrir outra.
const pedidas = new Map<string, string>();
let fichas = 0;

function carregar(): Promise<TelasDoDesktop> {
  // Pacote já posto na página (o teste do shell põe um de mentira): não há o que carregar.
  if (!carga && window.fxTelas) carga = Promise.resolve(window.fxTelas);
  carga ??= new Promise<TelasDoDesktop>((pronto, falhou) => {
    const folha = document.createElement("link");
    folha.rel = "stylesheet";
    folha.href = PACOTE.css;
    document.head.appendChild(folha);
    // O telas.js é módulo ES: os pedaços das telas livres vêm dele, por import(). A rota fica
    // numa variável para o esbuild não tentar empacotar o pacote dentro do shell.
    const modulo: string = PACOTE.js;
    import(modulo).then(
      () => (window.fxTelas ? pronto(window.fxTelas) : falhou(new Error(FALHA_DE_CARGA))),
      () => falhou(new Error(FALHA_DE_CARGA)),
    );
  });
  return carga;
}

function raizDe(no: Element): string | null {
  const conteudo = no.closest(".ui-dialog-content");
  const raiz: unknown = conteudo && window.jQuery ? window.jQuery(conteudo).data("janelaIdRoot") : null;
  return typeof raiz === "string" ? raiz : null;
}

function telasDaRaiz(raiz: string): HTMLElement[] {
  return [...montadas].filter((no) => no.isConnected && raizDe(no) === raiz);
}

const desktop: DesktopDasTelas = {
  abrirFicha(no, chave, titulo, rotaInformada?: string) {
    // A faixa monta outra tela no miolo: a ficha é da tela de destino, e a aba que volta
    // a ser visível continua sendo a que o menu abriu.
    const rota = rotaInformada || no.getAttribute("data-fx-tela") || "";
    // O registro que já tem ficha aberta volta para a frente: um registro, uma ficha.
    const pedida = chave === "" ? undefined : pedidas.get(rota + "?" + chave);
    if (pedida && indiceDaAba(pedida) >= 0) {
      mostrarAba(pedida);
      for (const outra of telasDaRaiz(pedida)) window.fxTelas?.retomar(outra);
      return;
    }
    for (const outra of montadas) {
      const raiz = raizDe(outra);
      if (chave === "" || !raiz || !outra.isConnected) continue;
      if (outra.getAttribute("data-fx-tela") === rota && outra.getAttribute("data-fx-ficha") === chave) {
        mostrarAba(raiz);
        window.fxTelas?.retomar(outra);
        return;
      }
    }
    fichas += 1;
    const raiz = "fx-ficha-" + fichas;
    const origem = raizDe(no);
    if (origem) origens.set(raiz, origem);
    if (chave !== "") pedidas.set(rota + "?" + chave, raiz);
    // Sem evento: a ficha não nasce de um clique numa linha de grade do Hardness.
    window.abrirJanela(
      false,
      raiz,
      "",
      raiz + "-tela",
      titulo,
      ".: " + titulo + " :.",
      rota + "ficha/" + (chave ? "?acaoId=" + encodeURIComponent(chave) : ""),
      "",
      "full",
      false,
      "topleft",
      false,
    );
  },

  identificar(no, chave, titulo) {
    no.setAttribute("data-fx-ficha", chave);
    const aba = estado.abas[indiceDaAba(raizDe(no))];
    if (!aba || aba.titulo === titulo) return;
    aba.titulo = titulo;
    desenharFaixa();
  },

  fechar(no) {
    const raiz = raizDe(no);
    if (raiz) fecharTela(raiz, true);
  },
};

/** As abas com alteração não gravada em alguma tela, na ordem da faixa. */
export function abasAlteradas(): Aba[] {
  return estado.abas.filter((aba) => telasDaRaiz(aba.raiz).some((no) => window.fxTelas?.alterada(no)));
}

/**
 * Fecha a aba. A tela com alteração não gravada segura o fechamento e pergunta, a não ser
 * que a pessoa já tenha respondido (decidido). Fechada a ficha, a aba que a abriu volta.
 */
export function fecharTela(raiz: string | null, decidido = false): void {
  if (raiz == null) return;
  if (!decidido) {
    const seguram = telasDaRaiz(raiz).filter((no) => window.fxTelas?.seguraFechamento(no));
    if (seguram.length) {
      mostrarAba(raiz);
      return;
    }
  }
  const origem = origens.get(raiz);
  origens.delete(raiz);
  fecharAba(raiz);
  if (!origem || indiceDaAba(origem) < 0) return;
  mostrarAba(origem);
  for (const no of telasDaRaiz(origem)) window.fxTelas?.retomar(no);
}

/** Monta as telas que chegaram e desmonta as que saíram da página. Roda a cada mudança do miolo. */
export function montarTelas(): void {
  for (const no of montadas) {
    if (no.isConnected) continue;
    montadas.delete(no);
    window.fxTelas?.desmontar(no);
  }
  const novas = Array.from(document.querySelectorAll<HTMLElement>(NOVA));
  if (!novas.length) return;
  for (const no of novas) no.setAttribute("data-fx-montada", "");
  carregar().then(
    (telas) => {
      for (const no of novas) {
        if (!no.isConnected) continue;
        montadas.add(no);
        telas.montar(no, desktop);
      }
    },
    (erro: unknown) => {
      // A marca fica: sem ela cada mudança da página tentaria carregar de novo.
      carga = null;
      for (const no of novas) no.textContent = erro instanceof Error ? erro.message : FALHA_DE_CARGA;
    },
  );
}
