// A janela do usuário (ADR 0033): o cadastro de quem está na sessão, aberto pelo flutuante do
// topo. A janela é do shell, solta da aba: trocar de aba não a fecha, e abrir de novo traz a
// mesma. O miolo é a ficha da rota cad/usuario, que o pacote das telas monta como monta a
// ficha de uma aba; gravar, a pergunta antes de descartar e o atalho de gravar são dela.
//
// Daqui também sai o nome de quem está na sessão, para o cabeçalho do flutuante: a consulta
// sessao da mesma rota, e o título que a ficha devolve depois de gravar.
import type { DesktopDasTelas } from "../desktop/tela/hospede";
import { esconderJanelaDoUsuario, estado, nomearUsuario, type Aba } from "./estado";
import { carregar } from "./telas";

const ROTA = "/fx/cad/usuario/";
const TITULO = "Usuário";
const FALHA = "Não foi possível abrir o cadastro. Feche a janela e abra de novo.";

/** O nó [data-fx-tela] montado na janela aberta. */
let montado: HTMLElement | null = null;

/** Lê o nome de quem está na sessão. Sem resposta, o flutuante fica com o login. */
export async function carregarSessao(): Promise<void> {
  try {
    const resposta = await fetch(ROTA + "consulta/sessao/", { credentials: "same-origin", headers: { Accept: "application/json" } });
    if (!resposta.ok) return;
    const dados = (await resposta.json()) as { nome?: unknown };
    nomearUsuario(typeof dados.nome === "string" ? dados.nome.trim() : "");
  } catch {
    // O cabeçalho continua com o login.
  }
}

const desktop: DesktopDasTelas = {
  // A ficha do próprio cadastro não abre outro registro.
  abrirFicha() {},
  // O título da ficha é o nome gravado (ou o login, sem nome): o flutuante acompanha.
  identificar(_no, _chave, titulo) {
    if (titulo) nomearUsuario(titulo);
  },
  // A ficha já perguntou, ou não tinha o que perder.
  fechar() {
    fecharJanelaDoUsuario(true);
  },
};

/**
 * Põe a ficha no corpo da janela e a monta. Devolve o desmontar, que a janela chama ao fechar.
 * O corpo é um nó que o React do shell não preenche: a ficha é de outra raiz, a do pacote.
 */
export function montarJanelaDoUsuario(corpo: HTMLElement): () => void {
  let vivo = true;
  void (async () => {
    let html = "";
    try {
      const resposta = await fetch(ROTA, { credentials: "same-origin" });
      if (resposta.ok) html = await resposta.text();
    } catch {
      // Fica a falha.
    }
    if (!vivo) return;
    corpo.innerHTML = html.includes("data-fx-tela") ? html : "";
    const no = corpo.querySelector<HTMLElement>("[data-fx-tela]");
    if (!no) {
      corpo.textContent = FALHA;
      return;
    }
    no.setAttribute("data-fx-montada", "");
    no.className = "tw:h-full";
    try {
      const telas = await carregar();
      if (!vivo || !no.isConnected) return;
      montado = no;
      telas.montar(no, desktop);
    } catch (erro) {
      if (vivo) no.textContent = erro instanceof Error ? erro.message : FALHA;
    }
  })();
  return () => {
    vivo = false;
    const no = montado;
    montado = null;
    if (no) window.fxTelas?.desmontar(no);
    corpo.replaceChildren();
  };
}

/**
 * Fecha a janela. Com alteração não gravada, a ficha segura o fechamento e pergunta, a não ser
 * que a pessoa já tenha respondido (decidido).
 */
export function fecharJanelaDoUsuario(decidido = false): void {
  if (!decidido && montado && window.fxTelas?.seguraFechamento(montado)) return;
  esconderJanelaDoUsuario();
}

/** A janela, quando tem alteração não gravada: a troca de empresa ou de usuário pergunta por ela. */
export function janelaAlterada(): Aba[] {
  return estado.usuario.janela && montado && window.fxTelas?.alterada(montado) ? [{ raiz: "fx-usuario", titulo: TITULO }] : [];
}
