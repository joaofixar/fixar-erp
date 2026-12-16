// A espera e a falha no shell: o "Carregando" da aba que acabou de abrir, a falha com Tentar
// de novo quando o pacote das telas não vem, e o aviso de conexão no topo da área.
//
// A conexão: quem pede ao servidor e não tem resposta (a Fonte das telas, o menu, a aba) avisa
// com semResposta(). O navegador avisa também (offline/online). Caída a conexão, o shell
// sonda o servidor com espera crescente até ele responder; respondeu, o aviso diz que voltou e
// some, e o menu que não veio é pedido de novo.
import { Button } from "@ui-sdk/react/button";
import { CircleCheck, WifiOff } from "lucide-react";
import { createElement, type ReactElement } from "react";
import { flushSync } from "react-dom";
import { createRoot, type Root } from "react-dom/client";
import { classesDoBotao } from "../desktop/componentes/Botao";
import { estado, mudou } from "./estado";

// O desenho do LoaderCircle (lucide), em texto: a aba mostra isto antes de qualquer React.
// Só aparece se a espera passar de 300 ms (animate-surgir), para a carga rápida não piscar.
export const CARREGANDO_HTML =
  '<div role="status" aria-live="polite" data-fx-carregando="" class="tw:flex tw:h-full tw:min-h-24 tw:items-center tw:justify-center tw:gap-2 tw:bg-paper tw:text-muted tw:animate-surgir">' +
  '<svg aria-hidden="true" viewBox="0 0 24 24" class="tw:size-4 tw:shrink-0 tw:animate-spin tw:fill-none tw:stroke-current tw:stroke-2 tw:motion-reduce:animate-none"><path d="M21 12a9 9 0 1 1-6.219-8.56" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
  "<span>Carregando…</span></div>";

// --- Falha dentro da aba, com Tentar de novo (Button do UI SDK).

const raizes = new WeakMap<HTMLElement, Root>();

function Falha({ texto, aoTentar }: { texto: string; aoTentar: () => void }): ReactElement {
  return (
    <div role="alert" data-fx-falha="" className="tw:flex tw:h-full tw:flex-col tw:items-center tw:justify-center tw:gap-3 tw:bg-paper tw:px-6 tw:text-center">
      <WifiOff size={20} aria-hidden="true" className="tw:text-muted" />
      <p className="tw:m-0 tw:max-w-96 tw:text-ink">{texto}</p>
      <Button className={classesDoBotao("primario")} onClick={aoTentar}>
        Tentar de novo
      </Button>
    </div>
  );
}

/** Mostra a falha no lugar do conteúdo do nó. soltar() tira antes de o nó receber outra coisa. */
export function mostrarFalha(no: HTMLElement, texto: string, aoTentar: () => void): void {
  soltar(no);
  no.textContent = "";
  const raiz = createRoot(no);
  raizes.set(no, raiz);
  flushSync(() => raiz.render(createElement(Falha, { texto, aoTentar })));
}

export function soltar(no: HTMLElement): void {
  const raiz = raizes.get(no);
  if (!raiz) return;
  raizes.delete(no);
  raiz.unmount();
}

// --- Conexão

const SONDA = "/fx/favicon.svg";
const ESPERAS = [2000, 4000, 8000, 15000, 30000];
let tentativa = 0;
let sondando: number | undefined;
let sumir: number | undefined;
const aoVoltar = new Set<() => void>();

/** Roda quando a conexão volta. O menu que falhou usa para pedir de novo. */
export function quandoVoltar(fn: () => void): void {
  aoVoltar.add(fn);
}

function mudarConexao(conexao: typeof estado.conexao): void {
  if (estado.conexao === conexao) return;
  estado.conexao = conexao;
  mudou();
}

/** Um pedido ficou sem resposta (rede caída, servidor fora). */
export function semResposta(): void {
  window.clearTimeout(sumir);
  if (estado.conexao === "caiu") return;
  mudarConexao("caiu");
  tentativa = 0;
  agendar();
}

function agendar(): void {
  window.clearTimeout(sondando);
  sondando = window.setTimeout(() => void sondar(), ESPERAS[Math.min(tentativa, ESPERAS.length - 1)]);
  tentativa += 1;
}

/** Qualquer resposta do servidor, até um 404, quer dizer que ele está ao alcance. */
export async function sondar(): Promise<void> {
  if (estado.conexao !== "caiu") return;
  window.clearTimeout(sondando);
  try {
    await fetch(SONDA + "?sonda=" + Date.now(), { method: "HEAD", cache: "no-store", credentials: "same-origin" });
  } catch (erro) {
    // Só a falha de rede (TypeError) sonda de novo; outra falha é desta página, não da conexão.
    if (estado.conexao === "caiu" && (erro as { name?: unknown } | null)?.name === "TypeError") agendar();
    return;
  }
  voltou();
}

function voltou(): void {
  if (estado.conexao !== "caiu") return;
  window.clearTimeout(sondando);
  mudarConexao("voltou");
  for (const fn of aoVoltar) fn();
  sumir = window.setTimeout(() => mudarConexao("ok"), 4000);
}

/** Liga os avisos do navegador. O online ainda sonda: rede de volta não quer dizer servidor de volta. */
export function ligarConexao(): void {
  window.addEventListener("offline", semResposta);
  window.addEventListener("online", () => void sondar());
  window.addEventListener("fx:sem-resposta", semResposta);
  ligarSessao();
}

// --- Sessão
//
// A sessão vence por inatividade no servidor (o mesmo prazo do Hardness). Quem pede ao servidor e
// recebe 401 avisa com fx:sessao-terminada, e a página inteira vai para o login, em vez de cada
// aba mostrar "A sessão terminou". Ao voltar para a aba depois de um tempo escondida, o shell
// confere a sessão antes de a pessoa clicar em algo.

const LOGIN = "/login/";
const CONFERE_SESSAO = "/fx/cad/usuario/consulta/sessao/";
/** Escondida por menos que isto, a volta não confere: a sessão não venceu nesse meio-tempo. */
const ESCONDIDA_MS = 5 * 60 * 1000;
let indoAoLogin = false;
let escondidaDesde = 0;

/** Leva a página ao login uma vez só, sem deixar a página vencida no histórico. */
export function sessaoTerminou(): void {
  if (indoAoLogin) return;
  indoAoLogin = true;
  window.location.replace(LOGIN);
}

async function conferirSessao(): Promise<void> {
  try {
    const resposta = await fetch(CONFERE_SESSAO, { credentials: "same-origin", cache: "no-store", headers: { Accept: "application/json" } });
    if (resposta.status === 401) sessaoTerminou();
  } catch {
    // Sem rede: o aviso de conexão cuida.
  }
}

function ligarSessao(): void {
  window.addEventListener("fx:sessao-terminada", sessaoTerminou);
  document.addEventListener("visibilitychange", () => {
    if (document.visibilityState === "hidden") {
      escondidaDesde = Date.now();
      return;
    }
    if (escondidaDesde > 0 && Date.now() - escondidaDesde >= ESCONDIDA_MS) void conferirSessao();
    escondidaDesde = 0;
  });
  // A página que o navegador devolve do cache de voltar/avançar pode ser de uma sessão vencida.
  window.addEventListener("pageshow", (evento) => {
    if (evento.persisted) void conferirSessao();
  });
}

/** A faixa do aviso, entre o topo e as abas. Sem aviso ela fica vazia, sem altura. */
export function AvisoDeConexao(): ReactElement {
  const conexao = estado.conexao;
  if (conexao === "ok") return <div data-fx-conexao="ok" />;
  const caiu = conexao === "caiu";
  return (
    <div
      role={caiu ? "alert" : "status"}
      data-fx-conexao={conexao}
      className={
        "tw:flex tw:items-center tw:gap-2 tw:border-b tw:px-3 tw:py-1.5 " +
        (caiu ? "tw:border-danger-line tw:bg-danger-soft tw:text-danger" : "tw:border-success-line tw:bg-success-soft tw:text-success")
      }
    >
      {caiu ? <WifiOff size={16} aria-hidden="true" className="tw:shrink-0" /> : <CircleCheck size={16} aria-hidden="true" className="tw:shrink-0" />}
      <p className="tw:m-0 tw:min-w-0 tw:flex-1 tw:truncate">
        {caiu ? "Sem conexão com o servidor. Tentando reconectar…" : "Conexão restabelecida."}
      </p>
      {caiu && (
        <Button data-fx-reconectar="" className={classesDoBotao("discreto")} onClick={() => void sondar()}>
          Tentar agora
        </Button>
      )}
    </div>
  );
}
