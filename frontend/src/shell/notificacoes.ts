// As notificações do framework (ADR 0060): o sino do trilho, o painel, o aviso na tela, a
// notificação do Windows e as preferências. Os dados vêm de /fx/etc/notificacoes/.
//
// A sonda: uma consulta leve (consulta/resumo) a cada 30 s, só da aba do navegador que está à
// frente. Sem nenhuma aba à frente (o ERP minimizado), uma delas segue a cada 60 s, para a
// notificação do Windows. Quem sondou conta às outras abas pelo BroadcastChannel, e o selo de
// todas acompanha. A mesma consulta roda a vigia do servidor, que vira as marcas dos documentos
// em notificação: não há rotina agendada.
import { createToaster } from "@ui-sdk/react/toast";
import { estado, ganchos, mudou } from "./estado";
import { abrirCodigo } from "./ir";

export type AcaoDaNotificacao = {
  rotulo: string;
  tipo: "abrir" | "comando";
  /** abrir: o código do Ir para ("PED 595240"). */
  ir?: string;
  /** comando: a rota da tela, o nome e a chave, como o botão da tela manda. */
  rota?: string;
  nome?: string;
  chave?: string;
  /** Pergunta antes de mandar. */
  confirmar?: string;
  principal?: boolean;
};

export type Notificacao = {
  id: number;
  tipo: string;
  assunto: string;
  /** ok, ng (negado), ac (acento), at (atenção), mu (apagado). */
  tom: string;
  titulo: string;
  detalhe: string;
  documento: string;
  numero: string;
  acoes: AcaoDaNotificacao[];
  /** AAAA-MM-DDTHH:MM:SS, hora do servidor. */
  criada: string;
  lida: boolean;
};

export type PreferenciaDoTipo = {
  tipo: string;
  assunto: string;
  rotulo: string;
  quem: string;
  tela: boolean;
  windows: boolean;
};

/** O que a ação de uma notificação está fazendo agora, no painel e no aviso. */
export type Andamento =
  | { fase: "perguntando"; acao: AcaoDaNotificacao; texto: string }
  | { fase: "rodando"; acao: AcaoDaNotificacao }
  | { fase: "feito"; texto: string; abrir?: string }
  | { fase: "erro"; texto: string; abrir?: string };

export const ROTA = "/fx/etc/notificacoes/";
const SONDA_A_FRENTE = 30_000;
const SONDA_ESCONDIDA = 60_000;
const TIQUE = 5_000;
const LIDER = "fx-notificacoes-lider";
const CANAL = "fx-notificacoes";
const FALHA = "Não foi possível falar com o servidor. Tente de novo.";

export const caixa = {
  naoLidas: 0,
  /** O maior id que esta página já conhece: o que vier depois é aviso novo. */
  ultima: 0,
  aba: "naoLidas" as "naoLidas" | "todas",
  assunto: "",
  assuntos: {} as Record<string, string>,
  itens: [] as Notificacao[],
  mais: false,
  carregando: false,
  erro: "",
  andamento: {} as Record<number, Andamento>,
  preferencias: null as PreferenciaDoTipo[] | null,
  preferenciasAbertas: false,
  gravandoPreferencias: false,
  erroDasPreferencias: "",
};

// --- Conversa com o servidor

type Resumo = { naoLidas: number; ultima: number; novas?: Notificacao[]; empresa?: number };

/** O status da última resposta: 404 na sonda quer dizer servidor sem as notificações. */
let ultimoStatus = 0;

async function pedir<T>(caminho: string, corpo?: URLSearchParams): Promise<T | null> {
  try {
    const http = await fetch(ROTA + caminho, {
      method: corpo ? "POST" : "GET",
      body: corpo,
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
    if (http.status === 401) {
      window.dispatchEvent(new Event("fx:sessao-terminada"));
      return null;
    }
    ultimoStatus = http.status;
    if (!http.ok) return null;
    return (await http.json().catch(() => null)) as T | null;
  } catch (erro) {
    if ((erro as { name?: unknown } | null)?.name === "TypeError") window.dispatchEvent(new Event("fx:sem-resposta"));
    return null;
  }
}

function ler(chave: string): string {
  try {
    return window.localStorage.getItem(chave) ?? "";
  } catch {
    return "";
  }
}

function gravar(chave: string, valor: string): void {
  try {
    window.localStorage.setItem(chave, valor);
  } catch {
    // Sem localStorage cada aba sonda por si.
  }
}

// --- A sonda

const eu = Math.random().toString(36).slice(2);
let canal: BroadcastChannel | null = null;
let ultimaSonda = 0;
let sondando = false;
let relogio = 0;

function aFrente(): boolean {
  return document.visibilityState !== "hidden";
}

/** A aba à frente sonda; sem nenhuma, a que segura a vez (ou a primeira que a pega vencida). */
function minhaVez(agora: number): boolean {
  if (aFrente()) {
    gravar(LIDER, eu + ":" + (agora + SONDA_ESCONDIDA * 1.5));
    return true;
  }
  const [dono, ate] = ler(LIDER).split(":");
  if (dono === eu || !dono || Number(ate) < agora) {
    gravar(LIDER, eu + ":" + (agora + SONDA_ESCONDIDA * 1.5));
    return true;
  }
  return false;
}

function aplicarResumo(resumo: Resumo, avisar: boolean): void {
  const mudouAContagem = resumo.naoLidas !== caixa.naoLidas;
  caixa.naoLidas = resumo.naoLidas;
  const novas = (resumo.novas ?? []).filter((n) => n.id > caixa.ultima);
  if (resumo.ultima > caixa.ultima) caixa.ultima = resumo.ultima;
  if (avisar && novas.length) avisarNovas(novas);
  // O painel aberto mostra as novas na hora.
  if (novas.length && estado.pop === "sino" && !caixa.carregando) void carregarLista();
  if (mudouAContagem || novas.length) mudou();
}

/** Uma sonda. A página empresa diferente da sessão (trocada em outra aba) recarrega. */
export async function sondar(): Promise<void> {
  if (sondando) return;
  sondando = true;
  ultimaSonda = Date.now();
  const resumo = await pedir<Resumo>("consulta/resumo/" + (caixa.ultima ? "?desde=" + caixa.ultima : ""));
  sondando = false;
  if (!resumo && ultimoStatus === 404 && relogio) {
    // Servidor sem a rota (deploy antigo do web): para de sondar até recarregar a página.
    window.clearInterval(relogio);
    relogio = 0;
    return;
  }
  if (!resumo || typeof resumo.naoLidas !== "number") return;
  const daPagina = ganchos.conta().empresaAtual;
  if (resumo.empresa && daPagina && String(resumo.empresa) !== daPagina) {
    window.location.reload();
    return;
  }
  aplicarResumo(resumo, true);
  canal?.postMessage({ resumo });
}

function tique(): void {
  const agora = Date.now();
  const intervalo = aFrente() ? SONDA_A_FRENTE : SONDA_ESCONDIDA;
  if (agora - ultimaSonda < intervalo) return;
  if (!minhaVez(agora)) return;
  void sondar();
}

/** Liga a sonda. A primeira sonda só fixa o ponto de partida: o que já existia vai para o selo. */
export function ligarNotificacoes(): void {
  if (relogio) return;
  if (typeof BroadcastChannel === "function") {
    canal = new BroadcastChannel(CANAL);
    canal.onmessage = (evento: MessageEvent<{ resumo?: Resumo; lidas?: number }>) => {
      if (evento.data?.resumo) aplicarResumo(evento.data.resumo, false);
    };
  }
  document.addEventListener("visibilitychange", () => {
    // A aba que volta à frente sonda logo, se a última foi há mais de 5 s.
    if (aFrente() && Date.now() - ultimaSonda > TIQUE) void sondar();
  });
  relogio = window.setInterval(tique, TIQUE);
  void sondar();
}

// --- Avisos novos: na tela e no Windows

function preferenciaDe(tipo: string): { tela: boolean; windows: boolean } {
  const dela = caixa.preferencias?.find((p) => p.tipo === tipo);
  // Antes de ler as preferências, o aviso na tela vale para tudo e o Windows para nada.
  return dela ?? { tela: true, windows: false };
}

function avisarNovas(novas: Notificacao[]): void {
  const naTela: Notificacao[] = [];
  for (const nova of novas.slice().reverse()) {
    const preferencia = preferenciaDe(nova.tipo);
    if (!aFrente() && preferencia.windows) notificarNoWindows(nova);
    else if (aFrente() && preferencia.tela) naTela.push(nova);
  }
  // No máximo três de uma vez; o resto fica no sino.
  for (const nova of naTela.slice(-3)) {
    avisos({ id: String(nova.id), title: nova.titulo, description: nova.detalhe, data: nova });
  }
}

/** Os avisos na tela (o Toast do UI SDK, em bancada/Notificacoes.tsx). */
export const avisos = createToaster({ duration: 8000 });

export function tirarAviso(id: number): void {
  avisos.dismiss(String(id));
}

function notificarNoWindows(nova: Notificacao): void {
  if (typeof Notification !== "function" || Notification.permission !== "granted") return;
  try {
    const aviso = new Notification(nova.titulo, { body: nova.detalhe, tag: "fx-" + nova.id, icon: "/fx/favicon.svg" });
    aviso.onclick = () => {
      window.focus();
      aviso.close();
      const abrir = nova.acoes.find((a) => a.tipo === "abrir");
      if (abrir?.ir) void abrirDaNotificacao(nova, abrir);
    };
  } catch {
    // O navegador recusou (sem contexto seguro, por exemplo): fica no sino.
  }
}

/** Pede ao navegador a permissão do Windows. Devolve o que ficou. */
export async function pedirPermissaoDoWindows(): Promise<string> {
  if (typeof Notification !== "function") return "sem";
  if (Notification.permission !== "default") return Notification.permission;
  try {
    return await Notification.requestPermission();
  } catch {
    return Notification.permission;
  }
}

export function permissaoDoWindows(): string {
  return typeof Notification === "function" ? Notification.permission : "sem";
}

// --- O painel do sino

export async function carregarLista(mais = false): Promise<void> {
  caixa.carregando = true;
  caixa.erro = "";
  mudou();
  const antes = mais && caixa.itens.length ? caixa.itens[caixa.itens.length - 1]!.id : 0;
  const consulta = new URLSearchParams({ aba: caixa.aba });
  if (caixa.assunto) consulta.set("assunto", caixa.assunto);
  if (antes) consulta.set("antes", String(antes));
  const resposta = await pedir<{ itens: Notificacao[]; mais: boolean; assuntos: Record<string, string>; naoLidas: number; ultima: number }>(
    "consulta/lista/?" + consulta.toString(),
  );
  caixa.carregando = false;
  if (!resposta || !Array.isArray(resposta.itens)) {
    caixa.erro = "Não foi possível ler as notificações.";
    mudou();
    return;
  }
  caixa.itens = mais ? [...caixa.itens, ...resposta.itens] : resposta.itens;
  caixa.mais = resposta.mais;
  caixa.assuntos = resposta.assuntos ?? {};
  caixa.naoLidas = resposta.naoLidas;
  if (resposta.ultima > caixa.ultima) caixa.ultima = resposta.ultima;
  mudou();
}

/** O sino abriu: lê a primeira página e as preferências (para o aviso respeitar a escolha). */
export function sinoAbriu(): void {
  void carregarLista();
  if (!caixa.preferencias) void carregarPreferencias();
}

export function escolherAba(aba: "naoLidas" | "todas"): void {
  if (caixa.aba === aba) return;
  caixa.aba = aba;
  void carregarLista();
}

export function escolherAssunto(assunto: string): void {
  caixa.assunto = caixa.assunto === assunto ? "" : assunto;
  void carregarLista();
}

function marcarNaPagina(ids: number[]): void {
  let tirou = 0;
  for (const item of caixa.itens) {
    if (ids.includes(item.id) && !item.lida) {
      item.lida = true;
      tirou += 1;
    }
  }
  caixa.naoLidas = Math.max(0, caixa.naoLidas - tirou);
}

export async function marcarLida(id: number): Promise<void> {
  const item = caixa.itens.find((i) => i.id === id);
  if (item?.lida) return;
  if (item) marcarNaPagina([id]);
  mudou();
  const corpo = new URLSearchParams();
  corpo.append("chaves[]", String(id));
  const resposta = await pedir<Resumo & { ok: boolean }>("comando/lidas/", corpo);
  if (resposta?.ok) {
    caixa.naoLidas = resposta.naoLidas;
    canal?.postMessage({ resumo: { naoLidas: resposta.naoLidas, ultima: resposta.ultima } });
    mudou();
  }
}

export async function marcarTodas(): Promise<void> {
  marcarNaPagina(caixa.itens.map((i) => i.id));
  caixa.naoLidas = 0;
  mudou();
  const resposta = await pedir<Resumo & { ok: boolean }>("comando/todasLidas/", new URLSearchParams());
  if (resposta?.ok) {
    caixa.naoLidas = resposta.naoLidas;
    canal?.postMessage({ resumo: { naoLidas: resposta.naoLidas, ultima: resposta.ultima } });
  }
  if (caixa.aba === "naoLidas") void carregarLista();
  else mudou();
}

// --- As ações da notificação

function andar(id: number, andamento: Andamento | null): void {
  if (andamento) caixa.andamento[id] = andamento;
  else delete caixa.andamento[id];
  mudou();
}

export async function abrirDaNotificacao(notificacao: Notificacao, acao: AcaoDaNotificacao): Promise<void> {
  if (!acao.ir) return;
  void marcarLida(notificacao.id);
  const erro = await abrirCodigo(acao.ir);
  if (erro) andar(notificacao.id, { fase: "erro", texto: erro });
  else {
    tirarAviso(notificacao.id);
    andar(notificacao.id, null);
  }
}

type RespostaDoComando = { ok?: boolean; chave?: string; confirmar?: string; geral?: string; erros?: Record<string, string> };

/** O comando da tela, como o botão dela manda; o que o servidor perguntar, o painel pergunta. */
export async function rodarAcao(notificacao: Notificacao, acao: AcaoDaNotificacao, confirmado = false): Promise<void> {
  if (acao.tipo === "abrir") {
    await abrirDaNotificacao(notificacao, acao);
    return;
  }
  if (!acao.rota || !acao.nome || !acao.chave) return;
  if (acao.confirmar && !confirmado) {
    andar(notificacao.id, { fase: "perguntando", acao, texto: acao.confirmar });
    return;
  }
  andar(notificacao.id, { fase: "rodando", acao });
  const corpo = new URLSearchParams({ chave: acao.chave });
  // O servidor já perguntou (Liberacao::liberar responde confirmar): vai confirmado.
  if (confirmado) corpo.set("confirmado", "S");
  let resposta: RespostaDoComando | null = null;
  try {
    const http = await fetch(acao.rota + "comando/" + encodeURIComponent(acao.nome) + "/", {
      method: "POST",
      body: corpo,
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
    if (http.status === 401) window.dispatchEvent(new Event("fx:sessao-terminada"));
    resposta = (await http.json().catch(() => null)) as RespostaDoComando | null;
    if (!http.ok && resposta && !resposta.geral) resposta = { geral: (resposta as { erro?: string }).erro ?? FALHA };
  } catch {
    resposta = null;
  }
  const doc = documentoDoCodigo(notificacao);
  if (!resposta) {
    andar(notificacao.id, { fase: "erro", texto: FALHA });
    return;
  }
  if (resposta.confirmar && !confirmado) {
    andar(notificacao.id, { fase: "perguntando", acao: { ...acao, confirmar: undefined }, texto: resposta.confirmar });
    return;
  }
  if (resposta.ok) {
    void marcarLida(notificacao.id);
    if (acao.nome === "gerar" && resposta.chave) {
      andar(notificacao.id, { fase: "feito", texto: "Pedido " + resposta.chave + " gerado.", abrir: "PED " + resposta.chave });
    } else if (acao.nome === "liberar") {
      andar(notificacao.id, { fase: "feito", texto: "Pedido " + acao.chave + " liberado para a expedição.", abrir: doc });
    } else {
      andar(notificacao.id, { fase: "feito", texto: "Feito.", abrir: doc });
    }
    return;
  }
  const alcada = resposta.erros?.alcada;
  const texto = alcada
    ? alcada.split("\n")[0] + " Abra o pedido para pedir aprovação."
    : resposta.geral ?? Object.values(resposta.erros ?? {})[0] ?? FALHA;
  andar(notificacao.id, { fase: "erro", texto, abrir: doc });
}

export function cancelarAcao(id: number): void {
  andar(id, null);
}

function documentoDoCodigo(notificacao: Notificacao): string | undefined {
  return notificacao.acoes.find((a) => a.tipo === "abrir")?.ir;
}

// --- Preferências

export async function carregarPreferencias(): Promise<void> {
  const resposta = await pedir<{ tipos: PreferenciaDoTipo[] }>("consulta/preferencias/");
  if (resposta && Array.isArray(resposta.tipos)) {
    caixa.preferencias = resposta.tipos;
    mudou();
  }
}

export function abrirPreferencias(): void {
  caixa.preferenciasAbertas = true;
  caixa.erroDasPreferencias = "";
  if (!caixa.preferencias) void carregarPreferencias();
  mudou();
}

export function fecharPreferencias(): void {
  caixa.preferenciasAbertas = false;
  mudou();
}

export async function gravarPreferencias(escolhas: PreferenciaDoTipo[]): Promise<boolean> {
  caixa.gravandoPreferencias = true;
  caixa.erroDasPreferencias = "";
  mudou();
  const corpo = new URLSearchParams();
  for (const escolha of escolhas) {
    corpo.set(`preferencias[${escolha.tipo}][tela]`, escolha.tela ? "1" : "0");
    corpo.set(`preferencias[${escolha.tipo}][windows]`, escolha.windows ? "1" : "0");
  }
  const resposta = await pedir<{ ok: boolean; geral?: string }>("comando/preferencias/", corpo);
  caixa.gravandoPreferencias = false;
  if (!resposta?.ok) {
    caixa.erroDasPreferencias = resposta?.geral ?? FALHA;
    mudou();
    return false;
  }
  caixa.preferencias = escolhas.map((e) => ({ ...e }));
  caixa.preferenciasAbertas = false;
  mudou();
  return true;
}

/** "2 min", "1 h", "ontem 17:40", "14/12 09:12", com a hora do servidor (a mesma do Brasil). */
export function quando(criada: string, agora = new Date()): string {
  const data = new Date(criada);
  if (Number.isNaN(data.getTime())) return "";
  const minutos = Math.floor((agora.getTime() - data.getTime()) / 60_000);
  const hora = data.toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" });
  if (minutos < 1) return "agora";
  if (minutos < 60) return minutos + " min";
  const mesmoDia = data.toDateString() === agora.toDateString();
  if (mesmoDia) return Math.floor(minutos / 60) + " h";
  const ontem = new Date(agora);
  ontem.setDate(agora.getDate() - 1);
  if (data.toDateString() === ontem.toDateString()) return "ontem " + hora;
  return data.toLocaleDateString("pt-BR", { day: "2-digit", month: "2-digit" }) + " " + hora;
}

/** Hoje, Ontem ou a data: o grupo do painel. */
export function grupoDoDia(criada: string, agora = new Date()): string {
  const data = new Date(criada);
  if (Number.isNaN(data.getTime())) return "";
  if (data.toDateString() === agora.toDateString()) return "Hoje";
  const ontem = new Date(agora);
  ontem.setDate(agora.getDate() - 1);
  if (data.toDateString() === ontem.toDateString()) return "Ontem";
  return data.toLocaleDateString("pt-BR", { day: "2-digit", month: "2-digit", year: "numeric" });
}
