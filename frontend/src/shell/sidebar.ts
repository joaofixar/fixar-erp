// Os pops da sidebar recolhida e do Apps. A sidebar em si é o chrome em React. Recolhida,
// o clique no grupo abre os itens num pop ao lado. O grupo Apps fica no topo, ao lado do sino.
import { estado, mudou } from "./estado";
import { icone } from "./icones";
import { entradaDaLoja, entradaDaRaiz, grupoApps, grupoDaChave, raizDaEntrada, type Entrada } from "./menu";
import { gravarGruposAbertos } from "./preferencias";
import { escapar } from "./texto";

function ehAVisivel(entrada: Entrada): boolean {
  return estado.visivel != null && raizDaEntrada(entrada) === estado.visivel;
}

function destino(entrada: Entrada): string {
  if (entrada.tela) {
    return ' data-fx-tela="' + escapar(entrada.tela) + '" data-fx-titulo="' + escapar(entrada.nome) + '"';
  }
  return ' data-fx-acao="' + escapar(entrada.acao ?? "") + '"';
}

export function htmlItem(entrada: Entrada, noPop: boolean): string {
  const ativo = ehAVisivel(entrada);
  const fora = entrada.acao?.includes("window.open(") ?? false;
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
    destino(entrada) +
    ' class="' +
    classe +
    '"><span data-fx-rotulo class="tw:min-w-0 tw:flex-1 tw:truncate">' +
    escapar(entrada.nome) +
    "</span>" +
    (entrada.atalho ? "<kbd data-fx-tecla>" + escapar(entrada.atalho) + "</kbd>" : "") +
    (fora ? icone("fora", 12, "tw:shrink-0 tw:opacity-60") : "") +
    "</button>"
  );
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
      ? '<div class="tw:mx-1 tw:my-1 tw:h-px tw:bg-line"></div>' + htmlItem(loja, true)
      : "") +
    "</div>"
  );
}

export function atualizarMenu(): void {
  mudou();
}

export function alternarGrupo(chave: string): void {
  const indice = estado.gruposAbertos.indexOf(chave);
  if (indice >= 0) estado.gruposAbertos.splice(indice, 1);
  else estado.gruposAbertos.push(chave);
  gravarGruposAbertos(estado.gruposAbertos);
  mudou();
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
