// O que o shell lembra enquanto a página está aberta e as ações sobre isso: abas, menu
// aberto, flutuante aberto, paleta, pergunta e a janela do usuário. A bancada pinta a partir daqui.
//
// A lista de abas vive só nesta página: recarregar ou entrar de novo abre vazia. Os grupos
// abertos, a árvore recolhida, o tema, o destaque e as medidas das regiões da bancada
// (ADR 0047) ficam no localStorage.
//
// O shell não conhece o Hardness: o que depende dele entra pelos `ganchos`, que legado.ts
// preenche. Quando o legado sair, os ganchos ficam no padrão e nada aqui muda.

import { entradaDaRaiz } from "./menu";

export interface Aba {
  /** A raiz das janelas da aba (janelaIdRoot no Hardness) ou a rota da tela nova. */
  raiz: string;
  titulo: string;
}

/** Os flutuantes do topo e do trilho. Só um fica aberto. */
export type Pop = "empresa" | "grupo" | "avatar" | "troca" | "apps" | "sino";

export interface Pergunta {
  titulo: string;
  texto: string;
  /** O que se perde, um por linha. */
  itens: string[];
  /** O rótulo da resposta que segue em frente. */
  confirmar: string;
  aoConfirmar: () => void;
}

export interface Conta {
  login: string;
  perfil: string;
  /** Nome completo da empresa em uso. */
  empresa: string;
  /** As empresas da troca. Vazia quando há uma só. */
  empresas: { id: string; nome: string }[];
  empresaAtual: string;
  /** Os usuários da troca. Vazia quando a troca não é oferecida. */
  usuarios: { id: string; login: string }[];
  usuarioAtual: string;
  /** O passo de densidade. */
  passo: "12" | "13" | "14";
}

// --- Preferências deste navegador. Sem localStorage o shell segue com o padrão.

export function lerPreferencia(chave: string): string {
  try {
    return window.localStorage.getItem(chave) || "";
  } catch {
    return "";
  }
}

export function gravarPreferencia(chave: string, valor: string): void {
  try {
    window.localStorage.setItem(chave, valor);
  } catch {
    // Navegação privada ou cota cheia: a escolha vale só até recarregar.
  }
}

function lerGruposAbertos(): string[] {
  try {
    const lista: unknown = JSON.parse(lerPreferencia("fx-grupos") || "[]");
    return Array.isArray(lista) ? (lista as string[]) : [];
  } catch {
    return [];
  }
}

// --- Estado

export type Tema = "claro" | "escuro" | "sistema";

/** A cor de destaque (ADR 0047). Os valores casam com :root[data-fx-acento] em tokens.css. */
export const ACENTOS = ["azul", "rosa", "violeta", "petroleo", "grafite"] as const;
export type Acento = (typeof ACENTOS)[number];

// O padrão é o claro (modelo F). Quem escolheu o do sistema ou o escuro continua nele.
function lerTema(): Tema {
  const tema = lerPreferencia("fx-tema");
  return tema === "sistema" || tema === "escuro" ? tema : "claro";
}

function lerAcento(): Acento {
  const acento = lerPreferencia("fx-acento");
  return (ACENTOS as readonly string[]).includes(acento) ? (acento as Acento) : "azul";
}

/** As regiões da bancada que uma tela pode ocupar além do centro. */
export type Regiao = "inspetor" | "painel";

/** Medida gravada, dentro dos limites; fora deles ou sem gravação, o padrão. */
function lerMedida(chave: string, padrao: number, minimo: number, maximo: number): number {
  const valor = Number(lerPreferencia(chave));
  return Number.isFinite(valor) && valor >= minimo && valor <= maximo ? valor : padrao;
}

/** Os limites de cada divisa, em pixels. */
export const MEDIDAS = {
  arvore: { chave: "fx-largura-arvore", padrao: 210, minimo: 160, maximo: 380 },
  inspetor: { chave: "fx-largura-inspetor", padrao: 300, minimo: 220, maximo: 560 },
  painel: { chave: "fx-altura-painel", padrao: 210, minimo: 120, maximo: 520 },
} as const;
export type Medida = keyof typeof MEDIDAS;

function medidaInicial(qual: Medida): number {
  const { chave, padrao, minimo, maximo } = MEDIDAS[qual];
  return lerMedida(chave, padrao, minimo, maximo);
}

export const estado = {
  abas: [] as Aba[],
  /** Raiz da aba à mostra. null é o Início, com a área de trabalho. */
  visivel: null as string | null,
  pop: null as Pop | null,
  /** Chave do grupo que o pop "grupo" lista, com a árvore recolhida. */
  grupoDoPop: null as string | null,
  recolhida: lerPreferencia("fx-sidebar") === "recolhida",
  gruposAbertos: lerGruposAbertos(),
  /** Claro, escuro ou o do sistema operacional. Fica neste navegador, como a árvore. */
  tema: lerTema(),
  /** A cor de destaque, sobre o tema. */
  acento: lerAcento(),
  /** Largura da árvore e do inspetor e altura do painel inferior, em pixels. */
  medidas: { arvore: medidaInicial("arvore"), inspetor: medidaInicial("inspetor"), painel: medidaInicial("painel") },
  /** Inspetor e painel inferior abertos (Ctrl+I, Ctrl+J). Valem para toda tela que os tem. */
  abertas: { inspetor: lerPreferencia("fx-inspetor") !== "fechado", painel: lerPreferencia("fx-painel") !== "fechado" },
  /** As regiões que a tela de cada aba ocupou. Aba sem registro (a do Hardness) fica com a área toda. */
  regioes: {} as Record<string, Partial<Record<Regiao, true>>>,
  /** O texto que a tela da aba pôs na barra de status (a soma da seleção, por exemplo). */
  status: {} as Record<string, string>,
  /** Raiz da aba que está sendo arrastada na faixa. */
  arrastando: null as string | null,
  /** A rota /fx/menu já respondeu, com ou sem entradas. */
  menuPronto: false,
  paleta: { aberta: false, filtro: "", aviso: "", indo: false },
  pergunta: null as Pergunta | null,
  /**
   * Quem está na sessão, além do que o legado escreve na página, e a janela do próprio
   * cadastro (ADR 0033). A janela é do shell: não pertence a aba nenhuma e fica até a pessoa
   * fechar. `pedidosDeAbrir` sobe a cada pedido, para a janela que já está aberta vir à frente.
   * `semCadastro`: a rota não reconhece quem está na sessão, e o item não aparece.
   * `avatar`: o endereço temporário da imagem (ADR 0032); vazio, a inicial do login.
   * `login`: o login gravado, lido da sessão; vazio, vale o que o legado escreveu na página, que
   * só muda quando a página recarrega.
   */
  usuario: { nome: "", login: "", avatar: "", janelaAberta: false, pedidosDeAbrir: 0, semCadastro: false },
  /** Falha da rota /fx/menu: a árvore oferece tentar de novo. */
  menuFalhou: false,
  /** ok; caiu (um pedido ficou sem resposta, o shell sonda o servidor); voltou (some sozinho). */
  conexao: "ok" as "ok" | "caiu" | "voltou",
  /** Sobe a cada mudança que o chrome precisa pintar. */
  revisao: 0,
};

/** O que vem do legado. legado.ts troca cada um pela versão que fala com o Hardness. */
export const ganchos = {
  conta: (): Conta => ({
    login: "",
    perfil: "",
    empresa: "",
    empresas: [],
    empresaAtual: "",
    usuarios: [],
    usuarioAtual: "",
    passo: "12",
  }),
  /** O número do selo do sino. Vazio quando não há alerta. */
  contagem: (): string => "",
  /** Abre o painel de alertas. false quando não há painel. */
  abrirSino: (): boolean => false,
  fecharSino: (): void => {},
  trocarEmpresa: (_id: string): void => {},
  trocarUsuario: (_id: string): void => {},
  densidade: (_passo: string): void => {},
  /** Roda a ação de uma entrada do menu que ainda é tela do legado. */
  executar: (_acao: string, _evento: { ctrlKey: boolean }): void => {},
  /** A aba visível mudou: o legado mostra as janelas dela e esconde as outras. */
  abaMudou: (): void => {},
  /** A aba fechou: o legado fecha as janelas dela. */
  abaFechou: (_raiz: string): void => {},
};

const ouvintes = new Set<() => void>();

/** A bancada assina isto. O aviso é síncrono: o teste lê o DOM no mesmo clique. */
export function ouvir(fn: () => void): () => void {
  ouvintes.add(fn);
  return () => {
    ouvintes.delete(fn);
  };
}

export function mudou(): void {
  estado.revisao += 1;
  for (const fn of ouvintes) fn();
}

// A raiz que o Hardness guarda na janela pode não ser texto; só a igual, sem conversão, é aba.
export function indiceDaAba(raiz: unknown): number {
  return estado.abas.findIndex((aba) => aba.raiz === raiz);
}

// --- Abas

export function mostrarAba(raiz: string | null): void {
  estado.visivel = raiz;
  mudou();
  ganchos.abaMudou();
}

export function irParaInicio(): void {
  fecharPops();
  if (estado.visivel == null) return;
  mostrarAba(null);
}

/** Acrescenta a aba, abre o grupo dela na árvore e a deixa visível. */
export function abrirAba(raiz: string, titulo: string): void {
  if (indiceDaAba(raiz) < 0) estado.abas.push({ raiz, titulo: titulo || raiz });
  abrirGrupoDaAba(raiz);
  mostrarAba(raiz);
}

export function renomearAba(raiz: unknown, titulo: string): void {
  const aba = estado.abas[indiceDaAba(raiz)];
  if (!aba || aba.titulo === titulo) return;
  aba.titulo = titulo;
  mudou();
}

export function fecharAba(raiz: string | null): void {
  const indice = indiceDaAba(raiz);
  if (indice < 0 || raiz == null) return;
  const eraVisivel = estado.visivel === raiz;
  estado.abas.splice(indice, 1);
  if (eraVisivel) {
    const proxima = estado.abas[indice] || estado.abas[indice - 1] || null;
    estado.visivel = proxima ? proxima.raiz : null;
  }
  for (const painel of document.querySelectorAll("[data-fx-painel], [data-fx-regiao-de]")) {
    if (painel.getAttribute("data-fx-painel") === raiz || painel.getAttribute("data-fx-regiao-de") === raiz) painel.remove();
  }
  delete estado.regioes[raiz];
  delete estado.status[raiz];
  ganchos.abaFechou(raiz);
  mudou();
  ganchos.abaMudou();
}

/** Esvazia a faixa: a troca de empresa ou de usuário fecha todas as abas. */
export function fecharTodas(): void {
  estado.abas = [];
  estado.regioes = {};
  estado.status = {};
  estado.visivel = null;
  estado.pop = null;
  mudou();
}

/** Solta a aba arrastada no lugar da aba de destino. */
export function soltarAba(destino: string | null): void {
  if (!estado.arrastando || destino === estado.arrastando) return;
  const de = indiceDaAba(estado.arrastando);
  const para = indiceDaAba(destino);
  if (de < 0 || para < 0) return;
  const [item] = estado.abas.splice(de, 1);
  if (item) estado.abas.splice(para, 0, item);
  estado.arrastando = null;
  mudou();
}

// --- Árvore e regiões da bancada. As janelas do Hardness se reposicionam pelo resize, que lê
// a medida da área: a bancada avisa quando a área muda de tamanho (Bancada.tsx). Sem animação
// nas colunas: o miolo não acompanha uma transição e pularia no fim dela.

export function alternarRecolhida(): void {
  estado.recolhida = !estado.recolhida;
  gravarPreferencia("fx-sidebar", estado.recolhida ? "recolhida" : "");
  fecharPops();
  mudou();
}

/** Mostra ou esconde o inspetor ou o painel inferior, em toda tela que o tem. */
export function alternarRegiao(regiao: Regiao): void {
  estado.abertas[regiao] = !estado.abertas[regiao];
  gravarPreferencia("fx-" + regiao, estado.abertas[regiao] ? "" : "fechado");
  mudou();
}

/** A tela da aba ocupou a região. */
export function ocuparRegiao(raiz: string, regiao: Regiao): void {
  const doAba = (estado.regioes[raiz] ??= {});
  if (doAba[regiao]) return;
  doAba[regiao] = true;
  mudou();
}

/** A região está à mostra: a aba visível a ocupou e a pessoa não a fechou. */
export function regiaoVisivel(regiao: Regiao): boolean {
  return estado.visivel != null && !!estado.regioes[estado.visivel]?.[regiao] && estado.abertas[regiao];
}

/** A aba visível tem a região, aberta ou fechada. */
export function regiaoDaAba(regiao: Regiao): boolean {
  return estado.visivel != null && !!estado.regioes[estado.visivel]?.[regiao];
}

/** Arrastar a divisa muda a medida. Gravar fica para o fim do arrasto. */
export function medir(qual: Medida, valor: number, gravar = false): void {
  const { chave, minimo, maximo } = MEDIDAS[qual];
  const limitado = Math.round(Math.min(maximo, Math.max(minimo, valor)));
  if (limitado !== estado.medidas[qual]) {
    estado.medidas[qual] = limitado;
    mudou();
  }
  if (gravar) gravarPreferencia(chave, String(limitado));
}

/** O texto da tela na barra de status. Vazio tira. */
export function escreverStatus(raiz: string, texto: string): void {
  if ((estado.status[raiz] ?? "") === texto) return;
  if (texto) estado.status[raiz] = texto;
  else delete estado.status[raiz];
  mudou();
}

// --- Tema. Os tokens escuros ficam em tokens.css, sob :root[data-fx-tema="escuro"].
// "sistema" segue o prefers-color-scheme e muda junto com ele.

const ESCURO_NO_SISTEMA = "(prefers-color-scheme: dark)";

export function aplicarTema(): void {
  const escuro =
    estado.tema === "escuro" ||
    (estado.tema === "sistema" && typeof window.matchMedia === "function" && window.matchMedia(ESCURO_NO_SISTEMA).matches);
  document.documentElement.setAttribute("data-fx-tema", escuro ? "escuro" : "claro");
  if (estado.acento === "azul") document.documentElement.removeAttribute("data-fx-acento");
  else document.documentElement.setAttribute("data-fx-acento", estado.acento);
}

export function escolherTema(tema: Tema): void {
  if (estado.tema === tema) return;
  estado.tema = tema;
  gravarPreferencia("fx-tema", tema === "claro" ? "" : tema);
  aplicarTema();
  mudou();
}

export function escolherAcento(acento: Acento): void {
  if (estado.acento === acento) return;
  estado.acento = acento;
  gravarPreferencia("fx-acento", acento === "azul" ? "" : acento);
  aplicarTema();
  mudou();
}

/** Liga o tema na página e acompanha a troca do sistema operacional. */
export function ligarTema(): void {
  aplicarTema();
  if (typeof window.matchMedia !== "function") return;
  window.matchMedia(ESCURO_NO_SISTEMA).addEventListener?.("change", () => {
    if (estado.tema === "sistema") aplicarTema();
  });
}

export function alternarGrupo(chave: string): void {
  const indice = estado.gruposAbertos.indexOf(chave);
  if (indice >= 0) estado.gruposAbertos.splice(indice, 1);
  else estado.gruposAbertos.push(chave);
  gravarPreferencia("fx-grupos", JSON.stringify(estado.gruposAbertos));
  mudou();
}

/** Abrir uma aba abre também o grupo dela na árvore. */
function abrirGrupoDaAba(raiz: string): void {
  const chave = entradaDaRaiz(raiz)?.chave;
  if (!chave || estado.gruposAbertos.includes(chave)) return;
  estado.gruposAbertos.push(chave);
  gravarPreferencia("fx-grupos", JSON.stringify(estado.gruposAbertos));
}

// --- Flutuantes. Só um fica aberto; abrir um fecha o outro e a paleta.

export function fecharPops(): void {
  if (!estado.pop) return;
  if (estado.pop === "sino") ganchos.fecharSino();
  estado.pop = null;
  mudou();
}

function soltarOutros(): void {
  estado.paleta = { aberta: false, filtro: "", aviso: "", indo: false };
  if (estado.pop === "sino") ganchos.fecharSino();
}

export function alternarPop(nome: Exclude<Pop, "sino" | "grupo">): void {
  soltarOutros();
  estado.pop = estado.pop === nome ? null : nome;
  mudou();
}

/** Com a árvore recolhida, o clique no módulo do trilho abre os itens dele num pop ao lado. */
export function alternarGrupoNoPop(chave: string): void {
  soltarOutros();
  if (estado.pop === "grupo" && estado.grupoDoPop === chave) {
    estado.pop = null;
  } else {
    estado.pop = "grupo";
    estado.grupoDoPop = chave;
  }
  mudou();
}

export function alternarSino(): void {
  if (estado.pop === "sino") {
    fecharPops();
    return;
  }
  if (!ganchos.abrirSino()) return;
  estado.paleta = { aberta: false, filtro: "", aviso: "", indo: false };
  estado.pop = "sino";
  mudou();
}

// --- Paleta

export function abrirPaleta(): void {
  if (estado.pop) fecharPops();
  estado.paleta = { aberta: true, filtro: "", aviso: "", indo: false };
  mudou();
}

export function fecharPaleta(): void {
  if (!estado.paleta.aberta) return;
  estado.paleta = { aberta: false, filtro: "", aviso: "", indo: false };
  mudou();
}

/** Ctrl+K alterna a paleta. */
export function alternarPaleta(): void {
  if (estado.paleta.aberta) fecharPaleta();
  else abrirPaleta();
}

// --- A janela do usuário. Quem a fecha perguntando antes à ficha é usuario.ts.

/** Abre a janela do próprio cadastro, ou traz à frente a que já está aberta. */
export function abrirJanelaDoUsuario(): void {
  soltarOutros();
  estado.pop = null;
  estado.usuario.janelaAberta = true;
  estado.usuario.pedidosDeAbrir += 1;
  mudou();
}

export function esconderJanelaDoUsuario(): void {
  if (!estado.usuario.janelaAberta) return;
  estado.usuario.janelaAberta = false;
  mudou();
}

/** O nome de quem está na sessão, para o cabeçalho do flutuante. */
export function nomearUsuario(nome: string): void {
  if (estado.usuario.nome === nome) return;
  estado.usuario.nome = nome;
  mudou();
}

/** O login de quem está na sessão, como o legado mostra (em maiúsculas). */
export function nomearLogin(login: string): void {
  if (estado.usuario.login === login) return;
  estado.usuario.login = login;
  // As telas (outro pacote) guardam as visões das listas por login (ADR 0059).
  document.documentElement.setAttribute("data-fx-login", login.trim().toLowerCase());
  mudou();
}

/** O endereço temporário do avatar de quem está na sessão; vazio, a inicial. */
export function mostrarAvatar(endereco: string): void {
  if (estado.usuario.avatar === endereco) return;
  estado.usuario.avatar = endereco;
  mudou();
}

/** A rota disse se reconhece quem está na sessão. */
export function marcarSemCadastro(sem: boolean): void {
  if (estado.usuario.semCadastro === sem) return;
  estado.usuario.semCadastro = sem;
  if (sem) estado.usuario.janelaAberta = false;
  mudou();
}

// --- Pergunta: antes do que não se desfaz e alcança várias abas de uma vez.

export function perguntar(pergunta: Pergunta): void {
  estado.pergunta = pergunta;
  mudou();
}

export function fecharPergunta(): void {
  if (!estado.pergunta) return;
  estado.pergunta = null;
  mudou();
}
