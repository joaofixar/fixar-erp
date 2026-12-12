// Acertos no que o Hardness escreve dentro das janelas: o filtro da grade, a grade sem
// linha, o asterisco do campo obrigatório e o rodapé do formulário. O HTML chega por pedido
// e muda a toda hora; o shell olha o body e refaz os acertos no quadro seguinte. É nessa
// mesma olhada que a tela em React é montada no nó que o servidor devolveu (telas.ts).
import { umaLinha } from "./legado";
import { montarTelas } from "./telas";

// Os três traços do estado vazio, no desenho do Lucide (ISC), viewBox 24.
const TRACOS = {
  funil:
    '<path d="M10 20a1 1 0 0 0 .553.895l2 1A1 1 0 0 0 14 21v-7a2 2 0 0 1 .517-1.341L21.74 4.67A1 1 0 0 0 21 3H3a1 1 0 0 0-.742 1.67l7.225 7.989A2 2 0 0 1 10 14z"/>',
  buscaVazia:
    '<path d="m13.5 8.5-5 5"/><path d="m8.5 8.5 5 5"/><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
  fechar: '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
};

function icone(nome: keyof typeof TRACOS, tamanho: number): string {
  return (
    `<svg width="${tamanho}" height="${tamanho}" viewBox="0 0 24 24" fill="none" stroke="currentColor" ` +
    `stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${TRACOS[nome]}</svg>`
  );
}

function escapar(texto: string): string {
  const el = document.createElement("span");
  el.textContent = texto;
  return el.innerHTML;
}

function htmlVazio(nomeIcone: keyof typeof TRACOS, titulo: string, texto: string, limpar: boolean): string {
  return (
    '<div data-fx-vazio role="status">' +
    "<span data-fx-vazio-icone>" +
    icone(nomeIcone, 22) +
    "</span>" +
    "<p data-fx-vazio-titulo>" +
    escapar(titulo) +
    "</p>" +
    (texto ? "<p data-fx-vazio-texto>" + escapar(texto) + "</p>" : "") +
    (limpar
      ? '<button type="button" data-fx-vazio-limpar>' + icone("fechar", 14) + "Limpar filtro</button>"
      : "") +
    "</div>"
  );
}

// O Hardness escreve o aviso do filtro obrigatório e a grade sem linha
// (interfaceUsuario.php). A frase da tela não entra: o vazio é o mesmo.
function pintarVazios(): void {
  const avisos = document.querySelectorAll(".ui-dialog .gridMsgFiltre:not([data-fx-vazio-pronto])");
  for (const aviso of Array.from(avisos)) {
    aviso.setAttribute("data-fx-vazio-pronto", "");
    aviso.innerHTML = htmlVazio(
      "funil",
      "Utilize o filtro",
      "Preencha um campo do filtro e clique em Filtrar para ver os registros.",
      false,
    );
  }
  const tabelas = document.querySelectorAll<HTMLTableElement>(
    ".ui-dialog .divToScroll > table.grid",
  );
  for (const tabela of Array.from(tabelas)) {
    const vazia = !!tabela.tHead && tabela.tBodies.length > 0 && !tabela.querySelector("tbody tr");
    const proximo = tabela.nextElementSibling;
    const temVazio = !!proximo && proximo.hasAttribute("data-fx-vazio");
    if (vazia && !temVazio) {
      const painel = tabela.closest(".ui-tabs-panel, .ui-dialog-content");
      const comFiltro = !!(painel && painel.querySelector(".gridFiltro .limparFiltro"));
      tabela.insertAdjacentHTML(
        "afterend",
        htmlVazio(
          "buscaVazia",
          "Nenhum registro encontrado",
          comFiltro
            ? "Nenhum registro atende ao filtro. Ajuste os campos ou limpe o filtro."
            : "Ainda não há registro para mostrar.",
          comFiltro,
        ),
      );
    } else if (!vazia && proximo && temVazio) {
      proximo.remove();
    }
  }
}

/** O botão do estado vazio aciona o limpar do filtro da mesma grade. */
function limparFiltroDoVazio(evento: MouseEvent): void {
  const botao = (evento.target as Element).closest("[data-fx-vazio-limpar]");
  if (!botao) return;
  evento.preventDefault();
  const painel = botao.closest(".ui-tabs-panel, .ui-dialog-content");
  painel?.querySelector<HTMLElement>(".gridFiltro .limparFiltro")?.click();
}

let regua: CanvasRenderingContext2D | null = null;

function larguraDoTexto(texto: string, fonte: string): number {
  if (!regua) {
    const canvas = document.createElement("canvas");
    regua = canvas.getContext ? canvas.getContext("2d") : null;
    if (!regua) return 0;
  }
  regua.font = fonte;
  return regua.measureText(texto).width;
}

// O rótulo do campo escondido também conta, para abrir "Mais filtros" não
// cortar o nome. Acima de 11em o rótulo corta e o nome vai para o title.
function medirRotulos(filtro: HTMLElement): void {
  const titulos = filtro.querySelectorAll<HTMLElement>(".campoFiltro > .tituloFiltro");
  const primeiro = titulos[0];
  if (!primeiro) return;
  filtro.setAttribute("data-fx-rotulo", "");
  const estilo = window.getComputedStyle(primeiro);
  const fonte = estilo.fontWeight + " " + estilo.fontSize + " " + estilo.fontFamily;
  const teto = parseFloat(estilo.fontSize) * 11;
  let maior = 0;
  for (const titulo of Array.from(titulos)) {
    const texto = umaLinha(titulo.textContent);
    const largura = larguraDoTexto(texto, fonte);
    if (!largura) return;
    if (largura > teto && !titulo.title) titulo.title = texto;
    if (largura > maior) maior = largura;
  }
  filtro.style.setProperty("--fx-rotulo", Math.ceil(Math.min(maior, teto)) + 2 + "px");
}

const CAMPOS_PRINCIPAIS = 6;

function campoPreenchido(campo: Element): boolean {
  return Array.from(campo.querySelectorAll(".formInput")).some((entrada) =>
    entrada.classList.contains("amarela"),
  );
}

// Com filtro obrigatório e nada filtrado o servidor marca todo campo como
// filtrado, e nenhum vem com filtroOculto (interfaceUsuario.php). O shell
// devolve a classe aos que passam dos principais, e o botão do Hardness
// (button:eq(2)) volta a abrir e fechar esses campos.
function recolherObrigatorio(filtro: HTMLElement, botao: Element): void {
  if (filtro.hasAttribute("data-fx-principais")) return;
  filtro.setAttribute("data-fx-principais", "");
  if (!botao.classList.contains("botaoOculto")) return;
  if (!botao.classList.contains("ui-icon-plusthick")) return;
  const campos = filtro.querySelectorAll<HTMLElement>(".campoFiltro");
  if (filtro.querySelector(".campoFiltro.filtroOculto")) return;
  for (const campo of Array.from(campos).slice(CAMPOS_PRINCIPAIS)) {
    if (campoPreenchido(campo)) continue;
    campo.classList.add("filtroOculto");
    campo.style.display = "none";
  }
}

// O mesmo filtro obrigatório abre com display inline os campos que já
// vinham escondidos e deixa o botão no "+". O shell fecha de novo.
function arrumarFiltros(): void {
  const filtros = document.querySelectorAll<HTMLElement>(".ui-dialog .gridFiltro");
  for (const filtro of Array.from(filtros)) {
    if (!filtro.hasAttribute("data-fx-rotulo")) medirRotulos(filtro);
    const botao = filtro.querySelector(".ocultarExibirFiltros");
    if (!botao) continue;
    recolherObrigatorio(filtro, botao);
    const ocultos = filtro.querySelectorAll<HTMLElement>(".campoFiltro.filtroOculto");
    if (botao.getAttribute("data-fx-ocultos") !== String(ocultos.length)) {
      botao.setAttribute("data-fx-ocultos", String(ocultos.length));
    }
    if (!botao.classList.contains("ui-icon-plusthick")) continue;
    for (const oculto of Array.from(ocultos)) {
      if (oculto.style.display && oculto.style.display !== "none") {
        oculto.style.display = "none";
      }
    }
  }
}

// O "* " do rótulo obrigatório vem no texto (formEditor.tpl). Em span
// próprio ele ganha cor; o textContent continua o mesmo.
function marcarObrigatorios(raiz: Element): void {
  const rotulos = raiz.querySelectorAll(".form-rotulo:not([data-fx-obrigatorio])");
  for (const rotulo of Array.from(rotulos)) {
    rotulo.setAttribute("data-fx-obrigatorio", "");
    const texto = rotulo.firstChild;
    if (!texto || texto.nodeType !== Node.TEXT_NODE || !/^\s*\*\s/.test(texto.nodeValue ?? "")) {
      continue;
    }
    const marca = document.createElement("span");
    marca.className = "fx-asterisco";
    marca.textContent = "*";
    texto.nodeValue = (texto.nodeValue ?? "").replace(/^\s*\*/, "");
    rotulo.insertBefore(marca, texto);
  }
}

function marcarAsteriscos(): void {
  for (const formulario of Array.from(document.querySelectorAll(".ui-dialog .formFormulario"))) {
    marcarObrigatorios(formulario);
  }
}

// Rodapé do formulário em janela (FX-102, etapa 3). Os botões vêm do
// content.php de cada tela pelo buttons-floatBottom.tpl, em .buttonsBottom
// com .buttonsLeft e .buttonsRight. O botão de envio leva o id Form…_btn
// (ou Form…Btn) e o texto "Enviar"; aqui ele passa a "Gravar", também
// depois de um envio, quando o funcoesGerais.php devolve o texto original.
// O Cancelar do Hardness é o .btnFechar (fecharJanela), que vai para a
// esquerda; a tela que não tem um ganha um que só fecha a janela.
// Botão com botaoid próprio (SEFAZ, boleto e afins) fica como está.
const ENVIO_DO_FORMULARIO = /Form\w*_?btn$/i;

function botaoDeEnvio(rodape: Element): HTMLElement | null {
  const botoes = rodape.querySelectorAll<HTMLElement>(".buttonsRight button[type=submit][id]");
  for (const botao of Array.from(botoes)) {
    if (botao.hasAttribute("botaoid")) continue;
    if (ENVIO_DO_FORMULARIO.test(botao.id)) return botao;
  }
  return null;
}

function trocarEnviarPorGravar(botao: HTMLElement): void {
  const andar = document.createTreeWalker(botao, NodeFilter.SHOW_TEXT, null);
  let texto: Node | null;
  while ((texto = andar.nextNode())) {
    const valor = texto.nodeValue ?? "";
    if (valor.trim() === "Enviar") texto.nodeValue = valor.replace("Enviar", "Gravar");
  }
}

function criarCancelar(rodape: Element): HTMLElement | null {
  const janela = rodape.closest(".ui-dialog");
  const fechar = janela && janela.querySelector<HTMLElement>(".ui-dialog-titlebar-close");
  if (!fechar) return null;
  const botao = document.createElement("button");
  botao.type = "button";
  botao.className = "btnFechar fx-cancelar";
  botao.textContent = "Cancelar";
  botao.addEventListener("click", (evento) => {
    evento.preventDefault();
    fechar.click();
  });
  // O sistema.js faz botão jQuery UI de todo <button> da tela; este nasce depois.
  const jq = window.jQuery;
  if (jq && typeof jq.fn.button === "function") jq(botao).button();
  return botao;
}

function arrumarRodape(rodape: Element): void {
  const envio = botaoDeEnvio(rodape);
  if (!envio) return;
  rodape.classList.add("fx-rodape");
  envio.classList.add("fx-gravar");
  trocarEnviarPorGravar(envio);
  // Cancelar e Gravar ficam juntos à direita, o Cancelar antes do Gravar.
  const cancelar = rodape.querySelector(".btnFechar") || criarCancelar(rodape);
  if (cancelar && envio.previousElementSibling !== cancelar) {
    envio.parentNode?.insertBefore(cancelar, envio);
  }
  // O .buttonsMiddle do Hardness é absoluto com width: 100%; sem nada
  // dentro (só espaço do template) ele é escondido para não alargar.
  const meio = rodape.querySelector(".buttonsMiddle");
  if (meio && !meio.children.length) meio.classList.add("fx-vazio");
  // O pai do rodapé vira coluna: o miolo ocupa a sobra e o rodapé fica
  // com a altura dele, no fim da janela, quando ela é redimensionada.
  // Sem botoesId o rodapé fica dentro do .content; aí o pai do .content
  // também vira coluna, para o .content ocupar a janela toda.
  const pai = rodape.parentElement;
  if (!pai) return;
  pai.classList.add("fx-com-rodape");
  if (pai.classList.contains("content") && pai.parentElement) {
    pai.parentElement.classList.add("fx-com-rodape");
  }
}

function arrumarRodapes(): void {
  for (const rodape of Array.from(document.querySelectorAll(".ui-dialog .buttonsBottom"))) {
    arrumarRodape(rodape);
  }
}

function arrumar(): void {
  arrumarFiltros();
  pintarVazios();
  marcarAsteriscos();
  arrumarRodapes();
  montarTelas();
}

export function observarMiolo(): void {
  document.addEventListener("click", limparFiltroDoVazio);
  if (typeof MutationObserver !== "function") return;
  let agendado = false;
  const adiar: (retorno: () => void) => unknown =
    window.requestAnimationFrame || window.setTimeout;
  new MutationObserver(() => {
    if (agendado) return;
    agendado = true;
    adiar.call(window, () => {
      agendado = false;
      arrumar();
    });
  }).observe(document.body, { childList: true, subtree: true });
  arrumar();
}
