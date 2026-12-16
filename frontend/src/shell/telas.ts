// As telas em React dentro do desktop (docs/adr/0020 e 0034). A tela nova abre numa aba
// que o shell cria: o painel pede a rota e recebe o nó [data-fx-tela]. O shell carrega o
// pacote das telas uma vez (telas.js e telas.css, só quando a primeira tela nova aparece)
// e pede a montagem. Quando o nó sai da página (a aba fechou), a tela é desmontada.
//
// A ficha de um registro é outra aba, com raiz própria. Fechar a ficha volta para a aba da
// lista que a abriu.
import type { DesktopDasTelas, TelasDoDesktop } from "../desktop/tela/hospede";
import { CARREGANDO_HTML, mostrarFalha, soltar } from "./carga";
import { registrarRegistro, renomearRegistro } from "./preferidas";
import { abrirAba, alternarRegiao, escreverStatus, estado, fecharAba, indiceDaAba, mostrarAba, ocuparRegiao, renomearAba, type Aba, type Regiao } from "./estado";

const PACOTE = { js: "/fx/telas.js", css: "/fx/telas.css" };

/**
 * O endereço do pacote com a versão que a página traz (meta fx-telas, a data dos arquivos na
 * imagem). Cada deploy muda o endereço, e nem o navegador nem a Cloudflare servem o pacote de
 * antes: os dois guardam por endereço. Sem a meta, o endereço puro.
 */
function versionado(endereco: string): string {
  const versao = document.querySelector<HTMLMetaElement>('meta[name="fx-telas"]')?.content.trim();
  return versao ? endereco + "?v=" + encodeURIComponent(versao) : endereco;
}
const NOVA =
  "[data-fx-painel] > [data-fx-tela]:not([data-fx-montada]), .ui-dialog-content > [data-fx-tela]:not([data-fx-montada])";
const FALHA_DE_CARGA = "Não foi possível carregar a tela. Confira a conexão e tente de novo.";

let carga: Promise<TelasDoDesktop> | null = null;
let falhas = 0;
const montadas = new Set<HTMLElement>();
// Raiz da aba da ficha -> raiz da aba que a abriu.
const origens = new Map<string, string>();
// Tela e registro -> raiz da aba pedida para ele. A ficha só diz de que registro é depois
// de ler o servidor; até lá é isto que impede o segundo clique de abrir outra.
const pedidas = new Map<string, string>();
let fichas = 0;
// Raiz da aba -> o registro que o Ir para pediu antes de a tela montar (ADR 0048).
const registrosPendentes = new Map<string, { chave: string; aba: string }>();

/** O pacote das telas, carregado uma vez. A janela do usuário (usuario.ts) monta por ele também. */
export function carregar(): Promise<TelasDoDesktop> {
  // Pacote já posto na página (o teste do shell põe um de mentira): não há o que carregar.
  if (!carga && window.fxTelas) carga = Promise.resolve(window.fxTelas);
  if (carga) return carga;
  // O navegador guarda o import() que falhou e não pede o mesmo endereço de novo: a nova
  // tentativa leva outro endereço (&tentativa=N).
  const extra = falhas ? (s: string) => s + (s.includes("?") ? "&" : "?") + "tentativa=" + falhas : (s: string) => s;
  carga ??= new Promise<TelasDoDesktop>((pronto, falhou) => {
    document.querySelector("link[data-fx-telas-css]")?.remove();
    const folha = document.createElement("link");
    folha.rel = "stylesheet";
    folha.href = extra(versionado(PACOTE.css));
    folha.setAttribute("data-fx-telas-css", "");
    document.head.appendChild(folha);
    // O telas.js é módulo ES: os pedaços das telas livres vêm dele, por import(). A rota fica
    // numa variável para o esbuild não tentar empacotar o pacote dentro do shell.
    const modulo: string = extra(versionado(PACOTE.js));
    import(modulo).then(
      () => (window.fxTelas ? pronto(window.fxTelas) : falhou(new Error(FALHA_DE_CARGA))),
      () => {
        window.dispatchEvent(new Event("fx:sem-resposta"));
        falhou(new Error(FALHA_DE_CARGA));
      },
    );
  });
  // Falhou, a próxima tela tenta de novo.
  carga.catch(() => {
    carga = null;
    falhas += 1;
  });
  return carga;
}

/**
 * O HTML com o nó [data-fx-tela] que a rota devolve. Sem ele, o reserva: o pacote monta a tela
 * pela rota mesmo assim, e o erro aparece dentro dela.
 */
export async function lerNoDaTela(url: string, reserva: string): Promise<string> {
  try {
    const resposta = await fetch(url, { credentials: "same-origin" });
    // Sem sessão a rota desvia para o login: o shell leva a página inteira para lá.
    if (resposta.redirected && new URL(resposta.url).pathname.startsWith("/login")) {
      window.dispatchEvent(new Event("fx:sessao-terminada"));
    }
    if (resposta.ok) {
      const corpo = await resposta.text();
      if (corpo.includes("data-fx-tela")) return corpo;
    }
  } catch (erro) {
    // Fica o reserva; a tela mostra a falha dela. Sem rede (TypeError), o shell avisa da conexão.
    if ((erro as { name?: unknown } | null)?.name === "TypeError") window.dispatchEvent(new Event("fx:sem-resposta"));
  }
  return '<div data-fx-tela="' + reserva.replace(/"/g, "") + '"></div>';
}

function raizDe(no: Element): string | null {
  const painel = no.closest("[data-fx-painel]");
  const doPainel = painel?.getAttribute("data-fx-painel");
  if (doPainel) return doPainel;
  const conteudo = no.closest(".ui-dialog-content");
  const raiz: unknown = conteudo && window.jQuery ? window.jQuery(conteudo).data("janelaIdRoot") : null;
  return typeof raiz === "string" ? raiz : null;
}

function colocarPainel(raiz: string): HTMLElement {
  const painel = document.createElement("div");
  painel.setAttribute("data-fx-painel", raiz);
  painel.className = "tw:absolute tw:inset-0 tw:min-h-0";
  // A aba nova mostra que está carregando já, sem ficar em branco enquanto a rota responde.
  painel.innerHTML = CARREGANDO_HTML;
  document.getElementById("fx-area")?.appendChild(painel);
  return painel;
}

/** Pede o HTML da rota. Sem o nó da tela, fica o reserva para o pacote montar mesmo assim. */
async function preencherPainel(painel: HTMLElement, url: string, reserva: string, ficha = ""): Promise<void> {
  const html = await lerNoDaTela(url, reserva);
  if (!painel.isConnected) return;
  painel.innerHTML = html;
  const no = painel.querySelector("[data-fx-tela]");
  if (no && ficha && !no.getAttribute("data-fx-ficha")) no.setAttribute("data-fx-ficha", ficha);
  // Até o pacote montar a tela (na primeira vez ele ainda vem pela rede), segue o Carregando.
  // A montagem do React troca o que estiver no nó.
  if (no && !no.childElementCount) no.innerHTML = CARREGANDO_HTML;
  montarTelas();
}

/** A tela do framework abre na aba, sem o Hardness criar a janela. A mesma rota volta para a aba. */
export function abrirTelaDoMenu(rota: string, titulo: string): void {
  if (indiceDaAba(rota) >= 0) {
    mostrarAba(rota);
    return;
  }
  const painel = colocarPainel(rota);
  abrirAba(rota, titulo);
  const caminho = "/fx/" + rota.replace(/^\/+|\/+$/g, "") + "/";
  void preencherPainel(painel, caminho, caminho);
}

/**
 * O Ir para com número (VEN 174688, ADR 0048): abre a aba da tela, ou volta para ela, e pede o
 * registro à lista principal. A tela que ainda não montou recebe o pedido quando montar.
 */
export function abrirRegistroDaTela(rota: string, titulo: string, chave: string, aba = ""): void {
  abrirTelaDoMenu(rota, titulo);
  const no = telasDaRaiz(rota)[0];
  if (no && window.fxTelas?.abrirRegistro) {
    window.fxTelas.abrirRegistro(no, chave, aba);
    return;
  }
  registrosPendentes.set(rota, { chave, aba });
}

function telasDaRaiz(raiz: string): HTMLElement[] {
  return [...montadas].filter((no) => no.isConnected && raizDe(no) === raiz);
}

const desktop: DesktopDasTelas = {
  abrirFicha(no, chave, titulo, rota = no.getAttribute("data-fx-tela") ?? "") {
    // A faixa monta outra tela no miolo: a ficha é da tela de destino, e a aba que volta
    // a ser visível continua sendo a que o menu abriu.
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
    registrarRegistro({ rota, aba: "", chave, titulo });
    const painel = colocarPainel(raiz);
    abrirAba(raiz, titulo);
    const url = rota + "ficha/" + (chave ? "?acaoId=" + encodeURIComponent(chave) : "");
    void preencherPainel(painel, url, rota, chave);
  },

  // O documento da janela livre numa aba própria (ADR 0051). O nó nasce aqui: não há HTML a
  // pedir ao servidor, a tela desenha o documento pela rota e pela chave.
  abrirDocumento(no, chave, titulo, aba) {
    const rota = no.getAttribute("data-fx-tela") ?? "";
    const chaveDoPedido = rota + "?" + aba + ":" + chave;
    const pedida = chave === "" ? undefined : pedidas.get(chaveDoPedido);
    if (pedida && indiceDaAba(pedida) >= 0) {
      mostrarAba(pedida);
      return;
    }
    fichas += 1;
    const raiz = "fx-ficha-" + fichas;
    const origem = raizDe(no);
    if (origem) origens.set(raiz, origem);
    if (chave !== "") pedidas.set(chaveDoPedido, raiz);
    registrarRegistro({ rota, aba, chave, titulo });
    const painel = colocarPainel(raiz);
    abrirAba(raiz, titulo);
    const novo = document.createElement("div");
    novo.setAttribute("data-fx-tela", rota);
    novo.setAttribute("data-fx-ficha", chave);
    novo.setAttribute("data-fx-em-aba", aba);
    novo.className = "tw:h-full";
    novo.innerHTML = CARREGANDO_HTML;
    painel.replaceChildren(novo);
    montarTelas();
  },

  identificar(no, chave, titulo) {
    no.setAttribute("data-fx-ficha", chave);
    renomearAba(raizDe(no), titulo);
    renomearRegistro(no.getAttribute("data-fx-tela") ?? "", chave, titulo);
  },

  fechar(no) {
    const raiz = raizDe(no);
    if (raiz) fecharTela(raiz, true);
  },

  regiao(no, qual) {
    const raiz = raizDe(no);
    if (!raiz) return null;
    return noDaRegiao(raiz, qual);
  },

  mostrarRegiao(_no, qual) {
    if (!estado.abertas[qual]) alternarRegiao(qual);
  },

  status(no, texto) {
    const raiz = raizDe(no);
    if (raiz) escreverStatus(raiz, texto);
  },
};

/**
 * O nó da aba dentro da região da bancada. Cada aba tem o seu; a bancada mostra só o da aba
 * visível (Regioes.tsx). Fechar a aba remove o nó (estado.ts, fecharAba).
 */
function noDaRegiao(raiz: string, qual: Regiao): HTMLElement | null {
  const lugar = document.querySelector<HTMLElement>('[data-fx-regiao="' + qual + '"]');
  if (!lugar) return null;
  let no = [...lugar.children].find((filho) => filho.getAttribute("data-fx-regiao-de") === raiz) as HTMLElement | undefined;
  if (!no) {
    no = document.createElement("div");
    no.setAttribute("data-fx-regiao-de", raiz);
    // Quem desenha aqui é a tela React: os atalhos do Hardness (Ctrl+S) ficam de fora, como na aba.
    no.setAttribute("data-fx-react", "");
    no.className = "tw:flex tw:h-full tw:min-h-0 tw:flex-col";
    lugar.appendChild(no);
  }
  ocuparRegiao(raiz, qual);
  return no;
}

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
        const raiz = raizDe(no);
        const pedido = raiz ? registrosPendentes.get(raiz) : undefined;
        if (raiz && pedido) {
          registrosPendentes.delete(raiz);
          telas.abrirRegistro?.(no, pedido.chave, pedido.aba);
        }
      }
    },
    (erro: unknown) => {
      // A marca fica: sem ela cada mudança da página tentaria carregar de novo. Tentar de novo
      // tira a marca e pede o pacote outra vez (a carga que falhou não fica guardada).
      const texto = erro instanceof Error ? erro.message : FALHA_DE_CARGA;
      for (const no of novas) {
        if (!no.isConnected) continue;
        mostrarFalha(no, texto, () => {
          soltar(no);
          no.innerHTML = CARREGANDO_HTML;
          no.removeAttribute("data-fx-montada");
          montarTelas();
        });
      }
    },
  );
}
