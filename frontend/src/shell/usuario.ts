// A janela do usuário (ADR 0033): o cadastro de quem está na sessão, aberto pelo flutuante do
// topo. A janela é do shell, solta da aba: trocar de aba não a fecha, e abrir de novo traz a
// mesma. O miolo é o desenho livre da rota cad/usuario (desktop/livres/cad/usuario.tsx), que o
// pacote das telas monta como monta a tela de uma aba; gravar, a pergunta antes de descartar e
// o atalho de gravar são dele.
//
// Daqui também sai o nome de quem está na sessão, para o cabeçalho do flutuante: a consulta
// sessao da mesma rota, e o título que o desenho devolve depois de gravar. A mesma consulta dá
// o endereço temporário do avatar (ADR 0032): pedido ao abrir, depois que a janela troca ou
// remove a imagem, e de novo quando a imagem não carrega.
import type { DesktopDasTelas } from "../desktop/tela/hospede";
import { esconderJanelaDoUsuario, estado, marcarSemCadastro, mostrarAvatar, nomearLogin, nomearUsuario } from "./estado";
import { carregar, lerNoDaTela } from "./telas";

const ROTA = "/fx/cad/usuario/";
const TITULO = "Usuário";

/** O nó [data-fx-tela] montado na janela aberta. */
let montado: HTMLElement | null = null;

/**
 * Lê o nome e o login de quem está na sessão. Sem resposta, o flutuante fica com o login que o
 * legado escreveu na página. O 404 é a rota dizendo que esta sessão não tem o próprio cadastro:
 * o item sai.
 */
export async function carregarSessao(): Promise<void> {
  try {
    const resposta = await fetch(ROTA + "consulta/sessao/", { credentials: "same-origin", headers: { Accept: "application/json" } });
    if (resposta.status === 401) window.dispatchEvent(new Event("fx:sessao-terminada"));
    marcarSemCadastro(resposta.status === 404);
    if (resposta.status === 404) mostrarAvatar("");
    if (!resposta.ok) return;
    const dados = (await resposta.json()) as { nome?: unknown; login?: unknown; avatar?: unknown };
    nomearUsuario(typeof dados.nome === "string" ? dados.nome.trim() : "");
    nomearLogin(typeof dados.login === "string" ? dados.login.trim().toUpperCase() : "");
    mostrarAvatar(typeof dados.avatar === "string" ? dados.avatar : "");
  } catch {
    // O cabeçalho continua com o login, e o avatar com o que estava.
  }
}

/** Falso depois de pedir outro endereço, até uma imagem carregar. */
let podePedirDeNovo = true;

/** A imagem do avatar carregou: a próxima falha pode pedir outro endereço. */
export function avatarCarregou(): void {
  podePedirDeNovo = true;
}

/**
 * A imagem do avatar não carregou: o endereço temporário venceu, ou o arquivo saiu. Pede outro
 * à sessão. Cada endereço novo é outro (a assinatura muda), então o pedido só sai uma vez até
 * uma imagem carregar: a que sempre falha não vira laço. Sem endereço novo, fica a inicial.
 */
export function avatarNaoCarregou(endereco: string): void {
  if (!endereco || endereco !== estado.usuario.avatar || !podePedirDeNovo) return;
  podePedirDeNovo = false;
  void carregarSessao();
}

const desktop: DesktopDasTelas = {
  // A ficha do próprio cadastro não abre outro registro.
  abrirFicha() {},
  // O título da ficha é o nome gravado (ou o login, sem nome): o flutuante acompanha. O login
  // também pode ter mudado na gravação, e só a sessão o diz: o topo relê.
  identificar(_no, _chave, titulo) {
    if (titulo) nomearUsuario(titulo);
    void carregarSessao();
  },
  // A ficha já perguntou, ou não tinha o que perder.
  fechar() {
    fecharJanelaDoUsuario(true);
  },
  // A janela trocou ou removeu a imagem: o botão e o flutuante acompanham.
  avatarMudou() {
    void carregarSessao();
  },
};

/**
 * Põe a ficha no corpo da janela e a monta. Devolve o desmontar, que a janela chama ao fechar.
 * O corpo é um nó que o React do shell não preenche: a ficha é de outra raiz, a do pacote.
 */
export function montarJanelaDoUsuario(corpo: HTMLElement): () => void {
  let vivo = true;
  void (async () => {
    const html = await lerNoDaTela(ROTA, ROTA);
    if (!vivo) return;
    corpo.innerHTML = html;
    const no = corpo.querySelector<HTMLElement>("[data-fx-tela]");
    if (!no) return;
    // Livre também no reserva, quando a rota não respondeu o nó: o desenho mostra o erro da
    // leitura, com o Tentar de novo.
    no.setAttribute("data-fx-livre", "");
    no.setAttribute("data-fx-montada", "");
    no.className = "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col";
    try {
      const telas = await carregar();
      if (!vivo || !no.isConnected) return;
      montado = no;
      telas.montar(no, desktop);
    } catch (erro) {
      if (vivo && erro instanceof Error) no.textContent = erro.message;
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

/** O nome da janela, quando ela tem alteração não gravada: a troca de usuário pergunta por ela. */
export function janelaAlterada(): string[] {
  return estado.usuario.janelaAberta && montado && window.fxTelas?.alterada(montado) ? [TITULO] : [];
}
