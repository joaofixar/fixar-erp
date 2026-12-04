// A sidebar reparte os grupos do menu em seções, na ordem do menu. Cada grupo abre e fecha
// os itens. Recolhida, ela mostra só os ícones, e o clique no grupo abre os itens num pop
// ao lado. O grupo Apps fica no topo, ao lado do sino; a paleta continua listando.
import { estado } from "./estado";
import { icone } from "./icones";
import {
  SECOES,
  acaoNoShell,
  chaveDoGrupo,
  entradaDaLoja,
  entradaDaRaiz,
  grupoApps,
  grupoDaChave,
  gruposDoMenu,
  iconeDoGrupo,
  raizDaAcao,
  secaoDoGrupo,
  type Entrada,
  type Grupo,
} from "./menu";
import { gravarGruposAbertos } from "./preferencias";
import { escapar } from "./texto";

function ehAVisivel(entrada: Entrada): boolean {
  return estado.visivel != null && raizDaAcao(entrada.acao) === estado.visivel;
}

export function htmlItem(entrada: Entrada, noPop: boolean): string {
  const ativo = ehAVisivel(entrada);
  const fora = entrada.acao.includes("window.open(");
  const classe = noPop
    ? "tw:flex tw:h-8 tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-left " +
      (ativo
        ? "tw:bg-accent-soft tw:font-medium tw:text-accent"
        : "tw:text-ink tw:hover:bg-black/5")
    : "tw:flex tw:h-7 tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-left " +
      (ativo
        ? "tw:bg-white/10 tw:font-medium tw:text-white"
        : "tw:text-side-muted tw:hover:bg-white/5 tw:hover:text-side-ink");
  return (
    '<button type="button" data-fx-item' +
    (noPop ? ' role="menuitem"' : "") +
    (ativo ? ' aria-current="page"' : "") +
    ' class="' +
    classe +
    '" onclick="' +
    escapar(acaoNoShell(entrada.acao)) +
    '"><span class="tw:min-w-0 tw:flex-1 tw:truncate">' +
    escapar(entrada.nome) +
    "</span>" +
    (fora ? icone("fora", 12, "tw:shrink-0 tw:opacity-60") : "") +
    "</button>"
  );
}

function htmlGrupo(grupo: Grupo): string {
  const chave = chaveDoGrupo(grupo.nome);
  const aberto = estado.gruposAbertos.includes(chave);
  const temAtivo = grupo.entradas.some(ehAVisivel);
  const itens = grupo.entradas.map((entrada) => htmlItem(entrada, false)).join("");
  return (
    '<div data-fx-grupo="' +
    chave +
    '">' +
    '<button type="button" data-fx-grupo-titulo="' +
    chave +
    '"' +
    (temAtivo ? " data-fx-ativo" : "") +
    ' aria-expanded="' +
    (aberto ? "true" : "false") +
    '" title="' +
    escapar(grupo.nome) +
    '" class="tw:mx-2 tw:flex tw:h-8 tw:w-[calc(100%-1rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:text-left tw:hover:bg-white/10 ' +
    (temAtivo ? "tw:text-white" : "tw:text-side-ink") +
    '">' +
    icone(iconeDoGrupo(chave), 16, "tw:shrink-0 tw:opacity-90") +
    '<span data-fx-rotulo class="tw:min-w-0 tw:flex-1 tw:truncate">' +
    escapar(grupo.nome) +
    "</span>" +
    '<span data-fx-rotulo data-fx-seta class="tw:grid tw:text-side-muted">' +
    icone("seta", 14) +
    "</span></button>" +
    '<div data-fx-itens role="group" aria-label="' +
    escapar(grupo.nome) +
    '" class="tw:mb-1 tw:ml-[1.45rem] tw:mr-2 tw:mt-0.5 tw:border-l tw:border-white/10 tw:pl-2"' +
    (aberto ? "" : " hidden") +
    ">" +
    itens +
    "</div></div>"
  );
}

// Início, no topo da sidebar, mostra a área de trabalho sem fechar as abas.
function htmlInicio(): string {
  const ativo = estado.visivel == null;
  return (
    '<div class="tw:pt-3">' +
    '<button type="button" data-fx-inicio title="Início"' +
    (ativo ? ' aria-current="page"' : "") +
    ' class="tw:mx-2 tw:flex tw:h-8 tw:w-[calc(100%-1rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:text-left ' +
    (ativo
      ? "tw:bg-white/10 tw:font-medium tw:text-white"
      : "tw:text-side-ink tw:hover:bg-white/10") +
    '">' +
    icone("casa", 16, "tw:shrink-0 tw:opacity-90") +
    '<span data-fx-rotulo class="tw:min-w-0 tw:flex-1 tw:truncate">Início</span>' +
    "</button></div>"
  );
}

export function htmlMenu(): string {
  let html = htmlInicio();
  let secaoAtual: string | null = null;
  for (const grupo of gruposDoMenu()) {
    const chave = chaveDoGrupo(grupo.nome);
    if (chave === "apps") continue;
    const secao: string = secaoDoGrupo(chave) || secaoAtual || SECOES[0]!.nome;
    if (secao !== secaoAtual) {
      if (secaoAtual !== null) html += "</div>";
      html +=
        '<div data-fx-secao class="tw:pt-3">' +
        '<p data-fx-secao-titulo class="tw:m-0 tw:truncate tw:px-4 tw:pb-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-side-muted">' +
        escapar(secao) +
        "</p>";
      secaoAtual = secao;
    }
    html += htmlGrupo(grupo);
  }
  if (secaoAtual !== null) html += "</div>";
  return html;
}

const ROTULO_DO_POP =
  "tw:px-2 tw:pb-1 tw:pt-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted";

/** Os itens do grupo, para a sidebar recolhida. */
export function htmlPopGrupo(chave: string | null): string {
  const grupo = grupoDaChave(chave);
  if (!grupo) return "";
  return (
    '<div data-fx-pop role="menu" aria-label="' +
    escapar(grupo.nome) +
    '" class="tw:fixed tw:z-200002 tw:max-h-[70vh] tw:w-60 tw:overflow-auto tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante">' +
    '<div class="' +
    ROTULO_DO_POP +
    '">' +
    escapar(grupo.nome) +
    "</div>" +
    grupo.entradas.map((entrada) => htmlItem(entrada, true)).join("") +
    "</div>"
  );
}

// O grupo Apps abre num pop pelo botão ao lado do sino, com a Loja de apps no pé quando o
// menu tem a loja. Cada item abre o endereço de hoje numa aba nova do navegador.
export function htmlPopApps(): string {
  const grupo = grupoApps();
  if (!grupo) return "";
  const loja = entradaDaLoja();
  return (
    '<div data-fx-pop role="menu" aria-label="Apps" class="tw:fixed tw:z-200002 tw:max-h-[70vh] tw:w-64 tw:overflow-auto tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante">' +
    '<div class="' +
    ROTULO_DO_POP +
    '">Apps</div>' +
    grupo.entradas.map((entrada) => htmlItem(entrada, true)).join("") +
    (loja
      ? '<div class="tw:mx-1 tw:my-1 tw:h-px tw:bg-line"></div>' +
        htmlItem({ nome: "Loja de apps", acao: loja.acao }, true)
      : "") +
    "</div>"
  );
}

export function atualizarMenu(): void {
  const menu = document.getElementById("fx-menu");
  if (menu) menu.innerHTML = htmlMenu();
}

export function alternarGrupo(chave: string): void {
  const indice = estado.gruposAbertos.indexOf(chave);
  if (indice >= 0) estado.gruposAbertos.splice(indice, 1);
  else estado.gruposAbertos.push(chave);
  gravarGruposAbertos(estado.gruposAbertos);
  const titulo = document.querySelector('[data-fx-grupo-titulo="' + chave + '"]');
  if (!titulo) return;
  titulo.setAttribute("aria-expanded", indice >= 0 ? "false" : "true");
  const itens = titulo.parentElement?.querySelector<HTMLElement>("[data-fx-itens]");
  if (itens) itens.hidden = indice >= 0;
}

/** Abrir uma aba abre também o grupo dela na sidebar. */
export function abrirGrupoDaAba(raiz: string): void {
  const entrada = entradaDaRaiz(raiz);
  if (!entrada || estado.gruposAbertos.includes(entrada.chave)) return;
  estado.gruposAbertos.push(entrada.chave);
  gravarGruposAbertos(estado.gruposAbertos);
}

export function aplicarRecolhida(): void {
  const shell = document.getElementById("fx-shell");
  if (!shell) return;
  shell.toggleAttribute("data-fx-recolhida", estado.recolhida);
  const botao = shell.querySelector("[data-fx-recolher]");
  if (!botao) return;
  const texto = estado.recolhida ? "Expandir o menu" : "Recolher o menu";
  botao.setAttribute("aria-label", texto);
  botao.setAttribute("title", texto);
  botao.setAttribute("aria-pressed", estado.recolhida ? "true" : "false");
}
