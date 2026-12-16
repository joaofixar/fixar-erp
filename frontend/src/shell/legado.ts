// A ponte com o Hardness. A página logada ainda é o index.tpl dele (ADR 0034): o shell
// entra pelo gancho do template e convive com as globais do sistema.js. Tudo o que fala
// com o Hardness mora aqui (e os acertos visuais das janelas dele, em miolo.ts). A
// bancada só conhece o estado e os ganchos; quando a última tela migrar, este arquivo e
// o miolo.ts saem e o resto do shell fica como está.
//
//   - a tela do legado abre o diálogo dela dentro da aba do shell (abrirJanela);
//   - o #desktop vira uma camada fixa sobre a área do shell;
//   - quem está logado e em que empresa, lido do que o Hardness escreve na página;
//   - a troca de empresa e de usuário, o sino e a densidade usam as rotinas dele;
//   - a área de trabalho do Início reaproveita o que ele põe no #desktop;
//   - os atalhos de teclado dele saem do caminho do shell e das telas em React.
import { abrirAba, esconderJanelaDoUsuario, estado, fecharPops, fecharTodas, ganchos, indiceDaAba, mostrarAvatar, mudou, perguntar, type Conta } from "./estado";
import { entradaDaRaiz, entradaDaTela, gruposDoMenu, TELA_DO_MENU } from "./menu";
import { abasAlteradas, abrirTelaDoMenu } from "./telas";
import { carregarSessao, janelaAlterada } from "./usuario";

function jq(): JQueryStatic {
  return window.jQuery as JQueryStatic;
}

export function umaLinha(texto: string | null | undefined): string {
  return String(texto ?? "")
    .replace(/\s+/g, " ")
    .trim();
}

function decodificar(texto: string): string {
  const el = document.createElement("textarea");
  el.innerHTML = texto;
  return el.value;
}

// ---------------------------------------------------------------------------------------
// Quem está logado: o rodapé, os selects de troca e a meta do gancho de index.tpl.

function select(id: string): HTMLSelectElement | null {
  return document.getElementById(id) as HTMLSelectElement | null;
}

function nomeDaEmpresa(): string {
  const meta = document.querySelector<HTMLMetaElement>('meta[name="fx-empresa-nome"]');
  const completo = meta ? meta.content.trim() : "";
  if (completo) return completo;
  const campo = document.querySelector("#campoEmpresa span")?.textContent?.trim();
  if (campo) return campo;
  const abreviado = window.g?.nomeEmpresaAbreviado;
  return abreviado ? String(abreviado).trim() : "";
}

// O rodapé traz o login e o perfil em texto solto, separados por "|", antes do <font title>.
function fatiasAntesDoBanco(): string[] {
  const fonte = document.querySelector("#footer > div > font[title]");
  if (!fonte) return [];
  let no = fonte.previousSibling;
  while (no && no.nodeType !== Node.TEXT_NODE) no = no.previousSibling;
  if (!no) return [];
  return (no.textContent ?? "")
    .replace(/\u00a0/g, " ")
    .split("|")
    .map(umaLinha)
    .filter(Boolean);
}

function login(): string {
  const campo = document.querySelector("#campoUsuario span");
  if (campo?.textContent?.trim()) return umaLinha(campo.textContent);
  const fatias = fatiasAntesDoBanco();
  if (fatias.length >= 2) return fatias[fatias.length - 2] ?? "";
  return fatias[0] ?? "";
}

function perfil(): string {
  const fatias = fatiasAntesDoBanco();
  if (!fatias.length) return "";
  if (document.getElementById("campoUsuario")) return fatias[0] ?? "";
  return fatias[fatias.length - 1] ?? "";
}

/** Com uma empresa só o Hardness não oferece a troca, e a lista sai vazia. */
function empresas(): Conta["empresas"] {
  const origem = select("selecionaEmpresa");
  if (!origem || origem.options.length < 2) return [];
  const lista: Conta["empresas"] = [];
  for (const opcao of Array.from(origem.options)) {
    const nome = umaLinha(opcao.getAttribute("data-nome") || opcao.textContent);
    if (nome) lista.push({ id: opcao.value, nome });
  }
  return lista;
}

function usuarios(): Conta["usuarios"] {
  const origem = select("selecionaUsuario");
  if (!origem) return [];
  const lista: Conta["usuarios"] = [];
  for (const opcao of Array.from(origem.options)) {
    const nome = umaLinha((opcao.textContent ?? "").replace(/\u00a0/g, " ")).split(" ")[0] || "";
    if (nome) lista.push({ id: opcao.value, login: nome });
  }
  return lista;
}

function conta(): Conta {
  const passo = document.body.getAttribute("data-fx-passo");
  return {
    login: login(),
    perfil: perfil(),
    empresa: nomeDaEmpresa(),
    empresas: empresas(),
    empresaAtual: String(select("selecionaEmpresa")?.value ?? ""),
    usuarios: usuarios(),
    usuarioAtual: String(select("selecionaUsuario")?.value ?? ""),
    passo: passo === "13" || passo === "14" ? passo : "12",
  };
}

// ---------------------------------------------------------------------------------------
// Janelas. São diálogos do jQuery UI dentro do #desktop; cada uma guarda a raiz
// (janelaIdRoot) com que o abrirJanela a abriu. A aba do shell é a raiz: a janela de
// módulo e o que a tela empilha por cima dela aparecem e somem juntos.

// O novoDialog e o resize do sistema.js posicionam as janelas por estas medidas.
export function medirArea(): void {
  const area = document.getElementById("fx-area");
  if (!area) return;
  const rect = area.getBoundingClientRect();
  window.oneWindow = false;
  window.desktopLeft = Math.round(rect.left);
  window.desktopRight = 0;
  // O que fica embaixo da área (a barra de status e o painel inferior da bancada). O resize do
  // sistema.js mede a janela cheia pela altura da página menos o de cima e o de baixo.
  window.desktopDown = Math.max(0, Math.round(window.innerHeight - rect.bottom));
  window.desktopUp = Math.round(rect.top);
  window.desktopUpFull = window.desktopUp;
  window.desktopWidth = Math.round(rect.right);
  window.desktopHeight = Math.round(rect.height);
  const desktop = document.getElementById("desktop");
  if (!desktop) return;
  desktop.style.position = "fixed";
  desktop.style.top = rect.top + "px";
  desktop.style.left = rect.left + "px";
  desktop.style.width = rect.width + "px";
  desktop.style.height = rect.height + "px";
  desktop.style.margin = "0";
}

/**
 * A janela de módulo do Hardness (noBorder) ocupa a altura da página menos o topo, no resize
 * do sistema.js (calc(100% - desktopUp)). Na bancada há a barra de status embaixo da área:
 * sem este acerto a janela passaria por cima dela. Roda depois do resize do sistema.js.
 */
function encaixarJanelasCheias(): void {
  const embaixo = Number(window.desktopDown) || 0;
  if (!embaixo || !window.jQuery) return;
  const extraVertical = (window as unknown as { getExtraVerticalSpace?: (janela: JQuery) => number }).getExtraVerticalSpace;
  for (const janela of document.querySelectorAll<HTMLElement>(".ui-dialog.noBorder")) {
    const extra = typeof extraVertical === "function" ? Number(extraVertical(jq()(janela))) || 0 : 0;
    janela.style.height = "calc(100% - " + window.desktopUp + "px - " + embaixo + "px - " + extra + "px)";
  }
}

/** Os conteúdos dos diálogos da raiz, do mais novo ao mais antigo. */
function conteudosDaRaiz(raiz: string): JQuery[] {
  const lista: JQuery[] = [];
  jq()(".ui-dialog-content").each(function () {
    const conteudo = jq()(this);
    if (String(conteudo.data("janelaIdRoot")) === String(raiz)) lista.push(conteudo);
  });
  return lista.reverse();
}

/** A tela nova ocupa a área. O #desktop, com o diálogo do legado, sai da frente. */
function aplicarPaineis(): void {
  let nova = false;
  for (const painel of document.querySelectorAll<HTMLElement>("[data-fx-painel]")) {
    const aberto = painel.getAttribute("data-fx-painel") === estado.visivel;
    painel.hidden = !aberto;
    if (aberto) nova = true;
  }
  document.getElementById("fx-shell")?.toggleAttribute("data-fx-tela-nova", nova);
}

/** Mostra as janelas da aba visível e esconde as das outras abas. Janela solta fica como está. */
function aplicarMiolo(): void {
  aplicarPaineis();
  jq()(".ui-dialog-content").each(function () {
    const conteudo = jq()(this);
    const raiz: unknown = conteudo.data("janelaIdRoot");
    if (indiceDaAba(raiz) < 0) return;
    const aberto = raiz === estado.visivel;
    const caixa = conteudo.parent();
    caixa.toggle(aberto);
    if (aberto) caixa.removeClass("ui-widget-content-gray").css("opacity", "1");
    jq()("#w-overlay-" + conteudo.attr("id")).toggle(aberto);
  });
}

// O abrirJanela cria o diálogo 100 ms depois da chamada.
function esperarMiolo(raiz: string, pronto: () => void): void {
  let tentativas = 0;
  (function olhar() {
    if (conteudosDaRaiz(raiz).length || tentativas > 40) {
      pronto();
      return;
    }
    tentativas += 1;
    window.setTimeout(olhar, 50);
  })();
}

// Fecha com dialog("close"), sem a tecla Esc. A pergunta de algumas janelas continua no
// Esc delas (beforeClose em sistema.js, keyCode 27).
function fecharJanelas(raiz: string): void {
  for (const conteudo of conteudosDaRaiz(raiz)) {
    conteudo.parent().hide();
    jq()("#w-overlay-" + conteudo.attr("id")).remove();
    if (!conteudo.data("dialog")) continue;
    try {
      // A janela já fechada fica um instante na página até o Hardness tirá-la. Fechá-la de
      // novo faz o close dele rodar sobre um registro que ele já apagou.
      if (!conteudo.dialog("isOpen")) continue;
      conteudo.dialog("close");
    } catch {
      // A falha ao fechar uma janela não impede de fechar as outras.
    }
  }
}

/** Fecha as janelas cuja raiz não é aba: a janela solta e o que estiver empilhado nela. */
function fecharJanelasSoltas(): void {
  const raizes: string[] = [];
  jq()(".ui-dialog-content").each(function () {
    const guardada: unknown = jq()(this).data("janelaIdRoot");
    if (guardada == null) return;
    const raiz = String(guardada);
    if (indiceDaAba(raiz) < 0 && !raizes.includes(raiz)) raizes.push(raiz);
  });
  raizes.forEach(fecharJanelas);
}

function semDialogoVisivel(): boolean {
  let algum = false;
  jq()(".ui-dialog").each(function () {
    if (jq()(this).is(":visible")) algum = true;
  });
  return !algum;
}

// ---------------------------------------------------------------------------------------
// O shell fica na frente do abrirJanela e decide o que vira aba.
// A tela do menu vira aba que ocupa a área; a caixa pequena e a inclusão continuam janela.
// A janela (inclusão, Cliente/Fornecedor) usa a raiz da aba visível, empilha por cima e some
// junto quando a aba fecha ou quando outra aba fica visível.
// Com a faixa vazia, a primeira janela auto ou forcarAuto no centro ocupa a área e segue
// fechável. O atalho F2 manda forcarAuto; o abrirJanela do sistema.js troca isso por auto,
// e o novoDialog, sem diálogo aberto, trocaria o caso por full sem barra de título. Abrir um
// módulo fecha essa janela solta e o que estiver empilhado nela; ela não volta.
// O cockpit que o sistema abre sozinho no login não vira aba.

type AbrirJanela = typeof abrirJanela;
type Argumentos = Parameters<AbrirJanela>;
type Devolvido = ReturnType<AbrirJanela>;

// Posições da lista de argumentos do abrirJanela (src/sistema/janelas.ts).
const RAIZ = 1;
const PAI = 2;
const ID = 3;
const TITULO = 4;
const URL_DA_TELA = 6;
const TAMANHO = 8;
const TAMANHO_MINIMO = 9;
const POSICAO = 10;
const COM_MOLDURA = 11;

let abrirOriginal: AbrirJanela | null = null;

// A inclusão que a tela abre herda a mesma raiz; só a chamada do menu chega sem pai e com
// o id do menuId.
function ehTelaDoMenu(raiz: unknown, pai: unknown, id: unknown): boolean {
  const ids = window.menuUniques;
  if (raiz == null || pai || !ids || id !== ids[String(raiz)]) return false;
  return gruposDoMenu().some((grupo) =>
    grupo.entradas.some((entrada) => String(entrada.acao ?? "").match(TELA_DO_MENU)?.[3] === String(raiz)),
  );
}

// Exportação e SPED abrem em caixa pequena e continuam janela.
function tamanhoDeTela(tamanho: unknown): boolean {
  if (tamanho == null || tamanho === false || tamanho === "auto" || tamanho === "forcarAuto" || tamanho === "full") {
    return true;
  }
  const largura = Array.isArray(tamanho)
    ? Number(tamanho[0])
    : Number((String(tamanho).match(/^\[\s*(\d+)/) || [])[1]);
  return largura >= 900;
}

// A tela do framework, quando o menu já a conhece, é aba do shell. O F2 do Hardness chega
// como abrirJanela; a mesma rota não vira diálogo.
function rotaDoMenu(url: unknown): string | null {
  const rota = String(url ?? "").match(/^\/fx\/([a-z0-9]+\/[a-z0-9]+)\/?$/i)?.[1];
  return rota && entradaDaTela(rota) ? rota : null;
}

function ehCockpitInicial(raiz: unknown, titulo: unknown, url: unknown): boolean {
  return String(raiz) === "Cockpit" && !titulo && String(url).includes("etc011ContentCockpit");
}

function deveOcuparAArea(tamanho: unknown, posicao: unknown): boolean {
  const auto = tamanho === "auto" || tamanho === "forcarAuto" || typeof tamanho === "undefined";
  const centro = posicao === "center" || typeof posicao === "undefined";
  return estado.visivel == null && auto && centro && semDialogoVisivel();
}

// O abrirJanela troca o tamanho pedido pelo que a pessoa guardou para a URL. A aba ocupa a
// área inteira.
function abrirSemTamanhoGuardado(contexto: unknown, argumentos: Argumentos): Devolvido {
  const original = abrirOriginal as AbrirJanela;
  const guardados = window.g?.tamanhosJanelas;
  const url = argumentos[URL_DA_TELA];
  if (!guardados || !Object.prototype.hasOwnProperty.call(guardados, url)) {
    return original.apply(contexto, argumentos);
  }
  const guardado = guardados[url];
  delete guardados[url];
  try {
    return original.apply(contexto, argumentos);
  } finally {
    guardados[url] = guardado;
  }
}

function aoAbrirJanela(this: unknown, ...argumentos: Argumentos): Devolvido | undefined {
  const original = abrirOriginal as AbrirJanela;
  let raiz = argumentos[RAIZ];
  let titulo = argumentos[TITULO];
  const tamanho = argumentos[TAMANHO];
  let posicao = argumentos[POSICAO];
  // Com Ctrl o Hardness abre a tela em outra janela do navegador.
  const evento = argumentos[0];
  if (evento && evento.ctrlKey) return original.apply(this, argumentos);
  if (ehCockpitInicial(raiz, titulo, argumentos[URL_DA_TELA])) return undefined;
  const rota = rotaDoMenu(argumentos[URL_DA_TELA]);
  if (rota) {
    abrirTelaDoMenu(rota, titulo ? String(titulo) : rota);
    return undefined;
  }
  medirArea();
  if (ehTelaDoMenu(raiz, argumentos[PAI], argumentos[ID])) {
    if (tamanhoDeTela(tamanho)) {
      argumentos[TAMANHO] = "full";
      argumentos[TAMANHO_MINIMO] = false;
      argumentos[POSICAO] = "topleft";
      argumentos[COM_MOLDURA] = false;
      posicao = "topleft";
      if (!titulo) titulo = entradaDaRaiz(raiz)?.nome ?? "";
    } else {
      argumentos[RAIZ] = window.divIdRootAberto?.();
      raiz = argumentos[RAIZ];
    }
  }
  if (deveOcuparAArea(tamanho, posicao)) argumentos[TAMANHO] = "full";
  if (posicao === "topleft" && raiz) {
    fecharJanelasSoltas();
    const resultado = abrirSemTamanhoGuardado(this, argumentos);
    // A janela de módulo que acabou de abrir vira aba, ou a aba dela volta a ser a visível.
    abrirAba(String(raiz), titulo ? String(titulo) : String(raiz));
    esperarMiolo(String(raiz), aplicarMiolo);
    return resultado;
  }
  return original.apply(this, argumentos);
}

// O Hardness fecha a janela que deixou de ser a visível. A aba precisa ficar.
// No Início as abas ficam escondidas; a janela aberta ali não pode herdar a raiz de uma
// delas, senão nasce escondida.
function ficarNaFrenteDaRaizAberta(): void {
  window.closeLastBtn = false;
  const raizAbertaOriginal = window.divIdRootAberto;
  if (typeof raizAbertaOriginal !== "function") return;
  window.divIdRootAberto = function (this: unknown) {
    if (estado.visivel != null) return estado.visivel;
    const raiz = raizAbertaOriginal.apply(this);
    if (indiceDaAba(String(raiz)) >= 0) return "fx-inicio-" + Date.now();
    return raiz;
  };
}

/** Roda a ação do menu que ainda é tela do Hardness. O cadastro do menu vira aba própria. */
function executar(acao: string, evento: { ctrlKey: boolean }): void {
  const codigo = String(acao).replace(TELA_DO_MENU, "$1'$3'$2");
  const rodar = new Function("event", codigo) as (evento: { ctrlKey: boolean }) => void;
  rodar({ ctrlKey: evento.ctrlKey });
}

// ---------------------------------------------------------------------------------------
// Área de trabalho. Com a faixa vazia, a área mostra o cartão do certificado quando ele
// existe, os avisos e as notas da mais nova à mais antiga. Uma aba visível tira os três.
// Versão, cobrança, últimas atualizações, logo de fundo e vídeo ficam de fora.

function blocoCertificado(desktop: HTMLElement): HTMLElement | null {
  for (const img of Array.from(desktop.getElementsByTagName("img"))) {
    if (!(img.getAttribute("src") || "").includes("certificadoDigital")) continue;
    const card = img.parentElement;
    return card && card !== desktop ? card : null;
  }
  return null;
}

function montarTrabalho(): void {
  const desktop = document.getElementById("desktop");
  if (!desktop || document.getElementById("fx-trabalho")) return;
  const certificado = blocoCertificado(desktop);
  const avisos = Array.from(desktop.querySelectorAll("[data-fx-aviso]"));
  const data = (nota: Element) => nota.querySelector("time")?.getAttribute("datetime") || "";
  const notas = Array.from(desktop.querySelectorAll("[data-fx-nota]")).sort((a, b) => {
    const da = data(a);
    const db = data(b);
    if (da === db) return 0;
    return da < db ? 1 : -1;
  });
  const trabalho = document.createElement("div");
  trabalho.id = "fx-trabalho";
  if (certificado) {
    certificado.setAttribute("data-fx-certificado", "");
    trabalho.appendChild(certificado);
  }
  for (const aviso of avisos) trabalho.appendChild(aviso);
  for (const nota of notas) {
    for (const midia of Array.from(nota.querySelectorAll("video, iframe"))) midia.remove();
    trabalho.appendChild(nota);
  }
  desktop.appendChild(trabalho);
  // O resto do que o Hardness põe no #desktop some; as janelas ficam.
  for (const filho of Array.from(desktop.children) as HTMLElement[]) {
    if (filho === trabalho || filho.classList?.contains("ui-dialog")) continue;
    filho.hidden = true;
  }
}

function atualizarTrabalho(): void {
  if (!document.getElementById("fx-trabalho")) montarTrabalho();
  const trabalho = document.getElementById("fx-trabalho");
  if (trabalho) trabalho.hidden = estado.visivel != null;
}

// ---------------------------------------------------------------------------------------
// Sino. O pop Alertas é o painel #messageAlert do Hardness (alertAdicionar e
// acoesNotificacoes em sistema.js), pendurado no ícone. A lista, a contagem, ocultar,
// atualizar, enviar e o suporte continuam os dele. Fechar descarta o rascunho.

function painelAlertas(): HTMLElement | null {
  return document.querySelector<HTMLElement>("#messageAlert .messages");
}

function tituloAlertas(): void {
  const painel = painelAlertas();
  if (!painel) return;
  const titulo = painel.querySelector(".header span");
  if (titulo) titulo.textContent = "Alertas";
  painel.setAttribute("role", "dialog");
  painel.setAttribute("aria-label", "Alertas");
}

function descartarRascunho(): void {
  const caixa = document.querySelector<HTMLElement>("#messageAlert .boxenviarmensagem");
  if (!caixa) return;
  const area = caixa.querySelector("textarea");
  if (area) area.value = "";
  const escolha = caixa.querySelector("select");
  if (escolha) escolha.selectedIndex = 0;
  for (const seletor of [".campoData", ".campoTempo"]) {
    const campo = caixa.querySelector<HTMLInputElement>(seletor);
    if (campo) campo.value = "";
  }
  const travar = caixa.querySelector<HTMLInputElement>('input[name="msgTravar"]');
  if (travar) travar.checked = false;
  for (const erro of Array.from(caixa.querySelectorAll("span"))) erro.style.display = "none";
  caixa.style.display = "none";
}

function restaurarItensOcultos(): void {
  for (const item of Array.from(document.querySelectorAll("#messageAlert li.msgalert"))) {
    if (!/lightgreen/i.test(item.getAttribute("style") || "")) item.setAttribute("style", "");
  }
  const olho = document.querySelector("#messageAlert .exibirOcultarNotificacoes");
  if (!olho) return;
  olho.classList.remove("exibindo");
  olho.setAttribute("src", "/hardness3/static/img/check.png");
  // Rótulo de index.tpl com o olho desligado.
  olho.setAttribute("title", "Exibir notificações desabilitadas");
}

function posicionarSino(): void {
  const botao = document.querySelector("[data-fx-sino]");
  const painel = painelAlertas();
  if (!botao || !painel) return;
  const rect = botao.getBoundingClientRect();
  const largura = painel.offsetWidth || 450;
  painel.style.position = "fixed";
  painel.style.right = "auto";
  // O sino mora no trilho (à esquerda): o painel abre ao lado dele, de cima para baixo.
  if (rect.left < window.innerWidth / 2) {
    painel.style.top = Math.max(8, Math.min(rect.top, window.innerHeight - 320)) + "px";
    painel.style.left = rect.right + 8 + "px";
  } else {
    painel.style.top = rect.bottom + 4 + "px";
    painel.style.left = Math.max(8, rect.right - largura) + "px";
  }
  painel.style.zIndex = "200002";
  const alerta = document.getElementById("messageAlert");
  if (alerta) alerta.style.zIndex = "200002";
  const corpo = painel.querySelector<HTMLElement>(".body");
  const area = document.getElementById("fx-area");
  if (!corpo || !area) return;
  const altura = area.getBoundingClientRect().height;
  const limite = altura > 80 ? altura - 32 : 0;
  corpo.style.height = "auto";
  if (limite && corpo.scrollHeight > limite) corpo.style.height = limite + "px";
}

// O Hardness abre e fecha o painel com animação; o shell para a que estiver no meio.
function pararAnimacaoDoPainel(): void {
  if (!window.jQuery) return;
  const api = window.jQuery("#messageAlert .messages");
  if (api && typeof api.stop === "function") api.stop(true, false);
  const painel = painelAlertas();
  if (!painel) return;
  painel.style.height = "";
  painel.style.overflow = "";
}

// O Hardness reescreve o título do painel; com o pop aberto ele volta a ser Alertas.
function vigiarTitulo(): void {
  const painel = painelAlertas();
  if (!painel || painel.dataset.fxTitulo) return;
  const titulo = painel.querySelector(".header span");
  if (!titulo || typeof MutationObserver !== "function") return;
  painel.dataset.fxTitulo = "1";
  new MutationObserver(() => {
    if (estado.pop === "sino" && titulo.textContent !== "Alertas") titulo.textContent = "Alertas";
  }).observe(titulo, { childList: true, characterData: true, subtree: true });
}

function abrirSino(): boolean {
  const alerta = document.getElementById("messageAlert");
  const painel = painelAlertas();
  if (!alerta || !painel) return false;
  pararAnimacaoDoPainel();
  window.messageAlertHover = true;
  if (window.jQuery) window.jQuery("body").unbind("click.message");
  const enviada = alerta.querySelector<HTMLElement>(".mensagemenviada");
  if (enviada) enviada.style.display = "none";
  const corpo = painel.querySelector<HTMLElement>(".body");
  if (corpo) corpo.style.display = "";
  for (const agendado of Array.from(alerta.querySelectorAll(".itemAgendado"))) agendado.remove();
  descartarRascunho();
  tituloAlertas();
  vigiarTitulo();
  painel.style.display = "block";
  alerta.classList.add("fx-aberto");
  posicionarSino();
  return true;
}

function fecharSino(): void {
  pararAnimacaoDoPainel();
  window.messageAlertHover = false;
  if (window.jQuery) window.jQuery("body").unbind("click.message");
  descartarRascunho();
  restaurarItensOcultos();
  const painel = painelAlertas();
  if (painel) painel.style.display = "none";
  const alerta = document.getElementById("messageAlert");
  if (!alerta) return;
  alerta.classList.remove("fx-aberto");
  alerta.style.zIndex = "";
}

function contagem(): string {
  const origem = document.querySelector("#messageAlert .alerts");
  const numero = origem ? parseInt(origem.textContent ?? "", 10) : 0;
  return numero > 0 ? String(numero) : "";
}

function ligarSino(): void {
  const alerta = document.getElementById("messageAlert");
  // O clique que tira o alerta da lista fecha o pop.
  alerta?.addEventListener("click", (evento) => {
    if (estado.pop !== "sino") return;
    tituloAlertas();
    const item = (evento.target as Element).closest("li.msgalert");
    if (!item || item.isConnected) return;
    fecharPops();
  });
  // O selo acompanha a contagem que o Hardness atualiza no painel.
  const origem = document.querySelector<HTMLElement>("#messageAlert .alerts");
  if (!origem || origem.dataset.fxObservado || typeof MutationObserver !== "function") return;
  origem.dataset.fxObservado = "1";
  new MutationObserver(mudou).observe(origem, { childList: true, characterData: true, subtree: true });
}

// ---------------------------------------------------------------------------------------
// Troca de empresa ou de usuário: chama a troca do Hardness (changeEmpresaAtual e
// changeUsuarioAtual, em sistema.js) e, no retorno, esvazia a faixa e as janelas. Se alguma
// tela tem alteração não gravada, o shell pergunta antes e diz quais são.

type Troca = "changeEmpresaAtual" | "changeUsuarioAtual";

// A resposta da troca é a página nova. Dela saem o nome completo e o abreviado da empresa.
function atualizarNomes(html: string): void {
  if (!html) return;
  const metaNova = html.match(/name="fx-empresa-nome"\s+content="([^"]*)"/);
  const meta = document.querySelector('meta[name="fx-empresa-nome"]');
  if (metaNova && meta) meta.setAttribute("content", decodificar(metaNova[1] ?? ""));
  const curto = html.match(/nomeEmpresaAbreviado'\s*:\s*'([^']*)'/);
  if (curto && window.g) window.g.nomeEmpresaAbreviado = decodificar(curto[1] ?? "");
}

function depoisDaTroca(html: string, nomeDaTroca: Troca): void {
  atualizarNomes(html);
  for (const painel of document.querySelectorAll("[data-fx-painel]")) painel.remove();
  fecharTodas();
  fecharJanelasSoltas();
  aplicarMiolo();
  atualizarTrabalho();
  medirArea();
  // Na troca de usuário a pessoa da sessão é outra: a janela do cadastro dela fecha. Na de
  // empresa a pessoa é a mesma, e a janela fica (ADR 0033).
  // O avatar é da pessoa, não da empresa (ADR 0032): só a troca de usuário o tira.
  if (nomeDaTroca === "changeUsuarioAtual") {
    esconderJanelaDoUsuario();
    mostrarAvatar("");
    void carregarSessao();
  }
}

// A troca do Hardness faz um pedido e trata a resposta sozinha. O shell entra no sucesso
// desse pedido, e só dele: o $.ajax volta ao original na primeira chamada.
function executarTroca(seletor: HTMLSelectElement, nomeDaTroca: Troca, id: string): void {
  const troca = window[nomeDaTroca];
  const $ = window.jQuery;
  if (typeof troca !== "function" || !$) return;
  seletor.value = id;
  const ajax = $.ajax;
  $.ajax = function (this: unknown, ...argumentos: unknown[]) {
    const opcoes = argumentos[0] as JQuery.AjaxSettings | undefined;
    if (opcoes && typeof opcoes.success === "function") {
      const sucesso = opcoes.success as (this: unknown, ...resposta: unknown[]) => unknown;
      opcoes.success = function (this: unknown, ...resposta: unknown[]) {
        const resultado = sucesso.apply(this, resposta);
        depoisDaTroca(typeof resposta[0] === "string" ? resposta[0] : "", nomeDaTroca);
        return resultado;
      };
    }
    $.ajax = ajax;
    return (ajax as (...a: unknown[]) => unknown).apply(this, argumentos);
  } as typeof $.ajax;
  try {
    troca(seletor);
  } finally {
    $.ajax = ajax;
  }
}

function trocar(selectId: string, nomeDaTroca: Troca, id: string): void {
  const seletor = select(selectId);
  const deEmpresa = nomeDaTroca === "changeEmpresaAtual";
  // Na troca de usuário a janela do usuário também fecha: o que não foi gravado nela entra na pergunta.
  const abas = abasAlteradas().map((aba) => aba.titulo);
  const alteradas = deEmpresa ? abas : [...abas, ...janelaAlterada()];
  if (!seletor || typeof window[nomeDaTroca] !== "function" || !window.jQuery || String(seletor.value) === id || !alteradas.length) {
    fecharPops();
    if (seletor && typeof window[nomeDaTroca] === "function" && window.jQuery && String(seletor.value) !== id) {
      executarTroca(seletor, nomeDaTroca, id);
    }
    return;
  }
  // A pergunta entra antes de o menu fechar: o foco vai para ela, e não volta ao topo.
  perguntar({
    titulo: "Há alterações não gravadas",
    texto: deEmpresa
      ? "Trocar de empresa fecha todas as abas. O que não foi gravado " + (alteradas.length === 1 ? "nesta aba" : "nestas abas") + " se perde:"
      : "Trocar de usuário fecha todas as abas e a janela do usuário. O que não foi gravado se perde:",
    itens: alteradas,
    confirmar: "Descartar e trocar",
    aoConfirmar: () => executarTroca(seletor, nomeDaTroca, id),
  });
  fecharPops();
}

// ---------------------------------------------------------------------------------------
// Teclado. Os atalhos Alt+letra do menu do Hardness saem. Setas, Enter e Esc deixam de
// andar no menu dele e seguem no miolo. Os atalhos dele não rodam com a tecla que nasce
// numa tela em React.

const ATALHOS_DO_MENU = ["Alt+M", "Alt+C", "Alt+V", "Alt+E", "Alt+F", "Alt+L", "Alt+X", "Alt+B", "Alt+G", "Alt+T", "Alt+O", "Alt+S"];

function tirarAtalhosDoMenu(): void {
  const atalhos = window.shortcut;
  if (!atalhos || typeof atalhos.remove !== "function") return;
  for (const atalho of ATALHOS_DO_MENU) atalhos.remove(atalho);
}

// Os atalhos do shortcut.js escutam o document inteiro e agem na última grade ou janela
// visível, venha a tecla de onde vier: Enter no filtro de uma tela em React consultava a
// grade do Hardness que estava atrás. Cada atalho passa a ignorar a tecla que nasce dentro
// de [data-fx-react].
function cercar(atalho: AtalhoDoHardness): void {
  if (atalho.fxCercado) return;
  const original = atalho.callback;
  const cercado = function (this: unknown, evento: Event): unknown {
    const alvo = evento.target;
    if (alvo instanceof Element && alvo.closest("[data-fx-react]") !== null) return undefined;
    return original.call(this, evento);
  };
  atalho.target.removeEventListener(atalho.event, original, false);
  atalho.target.addEventListener(atalho.event, cercado, false);
  // O remove do shortcut.js solta o ouvinte que está guardado aqui.
  atalho.callback = cercado;
  atalho.fxCercado = true;
}

// Cerca os atalhos já registrados e os que as telas do Hardness registrarem depois.
function cercarAtalhosDoHardness(): void {
  const atalhos = window.shortcut;
  if (!atalhos || !atalhos.all_shortcuts) return;
  for (const atalho of Object.values(atalhos.all_shortcuts)) cercar(atalho);
  const registrar = atalhos.add;
  if (atalhos.fxCercado || typeof registrar !== "function") return;
  atalhos.add = function (this: AtalhosDoHardness, nome, funcao, opcoes) {
    registrar.call(this, nome, funcao, opcoes);
    const registrado = this.all_shortcuts?.[nome.toLowerCase()];
    if (registrado) cercar(registrado);
  };
  atalhos.fxCercado = true;
}

const TECLAS_DO_MENU = ["Up", "Down", "Left", "Right", "Enter", "Esc"];
type EventosTeclado = typeof eventosTeclado & { fxSemMenu?: boolean };

// O eventosTeclado do Hardness anda no menu do topo quando um grupo dele está aberto.
// O shell fecha esse grupo antes, e a tecla segue para o miolo.
function tirarTeclasDoMenu(): void {
  const original: EventosTeclado = window.eventosTeclado;
  if (typeof original !== "function" || original.fxSemMenu) return;
  const semMenu: EventosTeclado = function (this: unknown, ...argumentos) {
    if (TECLAS_DO_MENU.includes(argumentos[0]) && document.querySelector("#topoMenu #barra li a.hover")) {
      window.jQuery?.("#topoMenu #barra li a.hover").trigger("mouseout");
    }
    return original.apply(this, argumentos);
  };
  semMenu.fxSemMenu = true;
  window.eventosTeclado = semMenu;
}

// ---------------------------------------------------------------------------------------

/** A nuvem sai do topo. Modo IDE e Editando App não são desenhados. */
export function tirarNuvemESelos(): void {
  document.querySelector("#topo .lojaApp")?.remove();
  const footer = document.getElementById("footer");
  if (!footer) return;
  for (const span of Array.from(footer.querySelectorAll("span")).reverse()) {
    const texto = span.textContent || "";
    if (texto.includes("Modo IDE") || texto.includes("Editando App")) span.remove();
  }
}

/** Antes de pintar: o que a bancada lê do legado. */
export function prepararLegado(): void {
  ganchos.conta = conta;
  ganchos.contagem = contagem;
  ganchos.abrirSino = abrirSino;
  ganchos.fecharSino = fecharSino;
  ganchos.trocarEmpresa = (id) => trocar("selecionaEmpresa", "changeEmpresaAtual", id);
  ganchos.trocarUsuario = (id) => trocar("selecionaUsuario", "changeUsuarioAtual", id);
  // Escolher o passo grava o mesmo campo da tela de configuração, e a página abre de novo
  // nesse passo (alterarTamanhoFonte, em sistema.js).
  ganchos.densidade = (passo) => {
    if (typeof window.alterarTamanhoFonte === "function") window.alterarTamanhoFonte(passo);
  };
  ganchos.executar = executar;
  ganchos.abaMudou = () => {
    aplicarMiolo();
    atualizarTrabalho();
  };
  ganchos.abaFechou = (raiz) => {
    fecharJanelas(raiz);
    window.setTimeout(aplicarMiolo, 400);
  };
}

/** Depois de pintar: o shell entra na frente das globais do Hardness. */
export function ligarLegado(): void {
  // O pedido do Hardness que fica sem resposta (status 0, sem ter sido cancelado) liga o aviso
  // de conexão do shell. O loading do Hardness em si fica como está: o legado sai inteiro.
  const documento = window.jQuery?.(document);
  if (typeof documento?.ajaxError === "function") {
    documento.ajaxError((_evento, xhr) => {
      if (xhr.status === 0 && xhr.statusText !== "abort") window.dispatchEvent(new Event("fx:sem-resposta"));
    });
  }
  ligarSino();
  tirarAtalhosDoMenu();
  tirarTeclasDoMenu();
  cercarAtalhosDoHardness();
  window.setTimeout(tirarAtalhosDoMenu, 0);
  ficarNaFrenteDaRaizAberta();
  window.fixDesktopSize = medirArea;
  medirArea();
  // O resize do sistema.js põe display:flex em toda janela de módulo. Este roda depois
  // dele e devolve só a aba visível.
  window.addEventListener("resize", () => {
    medirArea();
    encaixarJanelasCheias();
    fecharPops();
    aplicarMiolo();
  });
  montarTrabalho();
  atualizarTrabalho();
  abrirOriginal = window.abrirJanela ?? null;
  // A versão do shell devolve undefined quando barra o cockpit do login; o tipo do
  // abrirJanela só conhece true e false.
  window.abrirJanela = aoAbrirJanela as AbrirJanela;
}
