// O sino abre o pop Alertas pendurado no ícone. A lista, a contagem do que não está oculto,
// ocultar, atualizar, enviar e o suporte continuam os do Hardness (alertAdicionar e
// acoesNotificacoes em sistema.js, o painel #messageAlert de index.tpl). O Aviso fica na
// área de trabalho. Fechar descarta o rascunho.
import { estado } from "./estado";

function painelAlertas(): HTMLElement | null {
  return document.querySelector<HTMLElement>("#messageAlert .messages");
}

export function tituloAlertas(): void {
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
  const select = caixa.querySelector("select");
  if (select) select.selectedIndex = 0;
  const data = caixa.querySelector<HTMLInputElement>(".campoData");
  if (data) data.value = "";
  const tempo = caixa.querySelector<HTMLInputElement>(".campoTempo");
  if (tempo) tempo.value = "";
  const travar = caixa.querySelector<HTMLInputElement>('input[name="msgTravar"]');
  if (travar) travar.checked = false;
  for (const erro of Array.from(caixa.querySelectorAll("span"))) erro.style.display = "none";
  caixa.style.display = "none";
}

function restaurarItensOcultos(): void {
  for (const item of Array.from(document.querySelectorAll("#messageAlert li.msgalert"))) {
    const estilo = item.getAttribute("style") || "";
    if (!/lightgreen/i.test(estilo)) item.setAttribute("style", "");
  }
  const olho = document.querySelector("#messageAlert .exibirOcultarNotificacoes");
  if (!olho) return;
  olho.classList.remove("exibindo");
  olho.setAttribute("src", "/hardness3/static/img/check.png");
  // Rótulo de index.tpl com o olho desligado. O item do pop continua Alerta.
  olho.setAttribute("title", "Exibir notificações desabilitadas");
}

function posicionarSino(): void {
  const botao = document.querySelector("[data-fx-sino]");
  const painel = painelAlertas();
  if (!botao || !painel) return;
  const rect = botao.getBoundingClientRect();
  const largura = painel.offsetWidth || 450;
  let esquerda = rect.right - largura;
  if (esquerda < 8) esquerda = 8;
  painel.style.position = "fixed";
  painel.style.top = rect.bottom + 4 + "px";
  painel.style.right = "auto";
  painel.style.left = esquerda + "px";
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
  const observador = new MutationObserver(() => {
    if (estado.pop !== "sino") return;
    if (titulo.textContent !== "Alertas") titulo.textContent = "Alertas";
  });
  observador.observe(titulo, { childList: true, characterData: true, subtree: true });
}

export function abrirPainelAlertas(): void {
  const alerta = document.getElementById("messageAlert");
  const painel = painelAlertas();
  if (!alerta || !painel) return;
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
}

export function fecharPainelAlertas(): void {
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

export function pintarSino(): void {
  const botao = document.querySelector("[data-fx-sino]");
  if (!botao) return;
  botao.setAttribute("aria-expanded", estado.pop === "sino" ? "true" : "false");
  const origem = document.querySelector("#messageAlert .alerts");
  let numero = origem ? parseInt(origem.textContent ?? "", 10) : 0;
  if (isNaN(numero) || numero < 0) numero = 0;
  const selo = botao.querySelector<HTMLElement>("[data-fx-sino-contagem]");
  if (!selo) return;
  selo.textContent = numero ? String(numero) : "";
  selo.hidden = numero === 0;
}

/** O selo do sino acompanha a contagem que o Hardness atualiza no painel. */
export function observarContagem(): void {
  const origem = document.querySelector<HTMLElement>("#messageAlert .alerts");
  if (!origem || origem.dataset.fxObservado) return;
  origem.dataset.fxObservado = "1";
  if (typeof MutationObserver !== "function") return;
  new MutationObserver(pintarSino).observe(origem, {
    childList: true,
    characterData: true,
    subtree: true,
  });
}
