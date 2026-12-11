// A paleta pesquisa o menu do perfil e nasce no body, fora do #desktop. Esc ou um clique
// fora fecha sem abrir. Ela alcança o grupo Apps e a loja porque lista o mesmo menu.
import { icone } from "./icones";
import { chaveDoGrupo, gruposDoMenu, iconeDoGrupo } from "./menu";
import { dobrar, escapar } from "./texto";

interface ItemDaPaleta {
  grupo: string;
  nome: string;
  acao?: string;
  tela?: string;
  atalho?: string;
}

let aberta = false;
let filtro = "";
let destaque = -1;

export function paletaAberta(): boolean {
  return aberta;
}

function itens(): ItemDaPaleta[] {
  const chave = dobrar(filtro.trim());
  const lista: ItemDaPaleta[] = [];
  for (const grupo of gruposDoMenu()) {
    for (const entrada of grupo.entradas) {
      if (
        !chave ||
        dobrar(entrada.nome).includes(chave) ||
        dobrar(grupo.nome).includes(chave)
      ) {
        lista.push({
          grupo: grupo.nome,
          nome: entrada.nome,
          acao: entrada.acao,
          tela: entrada.tela,
          atalho: entrada.atalho,
        });
      }
    }
  }
  return lista;
}

function destino(item: ItemDaPaleta): string {
  if (item.tela) {
    return ' data-fx-tela="' + escapar(item.tela) + '" data-fx-titulo="' + escapar(item.nome) + '"';
  }
  return ' data-fx-acao="' + escapar(item.acao ?? "") + '"';
}

function htmlLista(lista: ItemDaPaleta[]): string {
  if (!lista.length) {
    return '<p class="tw:m-0 tw:px-3.5 tw:py-4 tw:text-muted">Não há item</p>';
  }
  let grupo = "";
  return lista
    .map((item, indice) => {
      let titulo = "";
      if (item.grupo !== grupo) {
        grupo = item.grupo;
        titulo =
          '<p class="tw:m-0 tw:px-3.5 tw:pb-0.5 tw:pt-2.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">' +
          escapar(item.grupo) +
          "</p>";
      }
      const ativo = indice === destaque;
      return (
        titulo +
        '<button type="button" role="option" data-fx-item data-fx-paleta-item="' +
        indice +
        '" aria-selected="' +
        (ativo ? "true" : "false") +
        '"' +
        destino(item) +
        ' class="tw:mx-1.5 tw:flex tw:w-[calc(100%-0.75rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left' +
        (ativo ? " tw:bg-accent-soft tw:text-accent" : " tw:text-ink") +
        '">' +
        icone(
          iconeDoGrupo(chaveDoGrupo(item.grupo)),
          15,
          ativo ? "tw:shrink-0" : "tw:shrink-0 tw:text-muted",
        ) +
        '<span data-fx-rotulo class="tw:min-w-0 tw:flex-1 tw:truncate">' +
        escapar(item.nome) +
        "</span>" +
        (item.atalho ? "<kbd data-fx-tecla>" + escapar(item.atalho) + "</kbd>" : "") +
        "</button>"
      );
    })
    .join("");
}

/** A paleta fica no meio da área, não da janela do navegador. */
export function posicionarPaleta(): void {
  const caixa = document.querySelector<HTMLElement>("[data-fx-paleta-caixa]");
  const area = document.getElementById("fx-area");
  if (!caixa || !area) return;
  const rect = area.getBoundingClientRect();
  caixa.style.left = rect.left + rect.width / 2 + "px";
  caixa.style.top = rect.top + rect.height / 2 + "px";
  caixa.style.transform = "translate(-50%, -50%)";
}

function pintar(): void {
  const lista = document.getElementById("fx-paleta-lista");
  if (!lista) return;
  const achados = itens();
  if (!achados.length) destaque = -1;
  else if (destaque < 0 || destaque >= achados.length) destaque = 0;
  lista.innerHTML = htmlLista(achados);
  const ativo = lista.querySelector('[aria-selected="true"]');
  if (ativo && ativo.scrollIntoView) ativo.scrollIntoView({ block: "nearest" });
}

function criarCamada(): void {
  const camada = document.createElement("div");
  camada.id = "fx-paleta";
  camada.innerHTML =
    '<div data-fx-paleta-fundo class="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/40"></div>' +
    '<div data-fx-paleta-caixa role="dialog" aria-modal="true" aria-label="Pesquisar o menu" class="tw:fixed tw:z-200001 tw:flex tw:w-[min(560px,calc(100%-32px))] tw:max-h-[min(540px,68vh)] tw:flex-col tw:overflow-hidden tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:text-cromado tw:text-ink tw:shadow-flutuante">' +
    '<div class="tw:flex tw:items-center tw:gap-2.5 tw:border-b tw:border-line tw:px-3.5 tw:text-muted">' +
    icone("lupa", 16, "tw:shrink-0") +
    '<input id="fx-paleta-filtro" type="text" autocomplete="off" spellcheck="false" placeholder="Filtrar o menu" aria-label="Filtrar o menu" class="tw:w-full tw:bg-paper tw:py-3.5 tw:text-cromado-titulo tw:text-ink tw:outline-none"></div>' +
    '<div id="fx-paleta-lista" role="listbox" class="tw:min-h-0 tw:flex-1 tw:overflow-auto tw:py-1.5"></div>' +
    '<div aria-hidden="true" class="tw:flex tw:items-center tw:gap-4 tw:border-t tw:border-line tw:bg-header tw:px-3.5 tw:py-2 tw:text-cromado-rotulo tw:text-muted">' +
    "<span><kbd data-fx-tecla>↑</kbd> <kbd data-fx-tecla>↓</kbd> navegar</span>" +
    "<span><kbd data-fx-tecla>Enter</kbd> abrir</span>" +
    "<span><kbd data-fx-tecla>Esc</kbd> fechar</span></div></div>";
  document.body.appendChild(camada);
  camada.querySelector("[data-fx-paleta-fundo]")?.addEventListener("click", fecharPaleta);
  // O item roda a ação do menu no onclick dele; aqui a paleta só sai da frente.
  camada.querySelector("#fx-paleta-lista")?.addEventListener("click", (evento) => {
    if (!(evento.target as Element).closest("[data-fx-paleta-item]")) return;
    fecharPaleta();
  });
  camada.querySelector("#fx-paleta-filtro")?.addEventListener("input", (evento) => {
    filtro = (evento.target as HTMLInputElement).value;
    destaque = 0;
    pintar();
  });
}

export function abrirPaleta(): void {
  aberta = true;
  filtro = "";
  destaque = 0;
  if (!document.getElementById("fx-paleta")) criarCamada();
  const campo = document.getElementById("fx-paleta-filtro") as HTMLInputElement;
  campo.value = "";
  pintar();
  posicionarPaleta();
  campo.focus();
}

export function fecharPaleta(): void {
  aberta = false;
  filtro = "";
  destaque = -1;
  document.getElementById("fx-paleta")?.remove();
}

export function focarPaleta(): void {
  document.getElementById("fx-paleta-filtro")?.focus();
}

export function moverDestaque(passo: number): void {
  const achados = itens();
  if (!achados.length || destaque < 0) return;
  let proximo = destaque + passo;
  if (proximo < 0) proximo = 0;
  if (proximo >= achados.length) proximo = achados.length - 1;
  if (proximo === destaque) return;
  destaque = proximo;
  pintar();
}

export function escolherDestaque(): void {
  const lista = document.getElementById("fx-paleta-lista");
  lista?.querySelector<HTMLElement>('[aria-selected="true"]')?.click();
}
