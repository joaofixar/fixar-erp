// O topo: a empresa em uso, o avatar e o botão Apps. A empresa fica onde a pessoa olha em
// qualquer tela, para saber de que empresa são os dados. É rótulo quando há uma só; com mais
// de uma, o nome é o controle que abre a lista da troca. O avatar mostra o login e, abaixo,
// o perfil; a lista de usuários vem em seguida, só se o rodapé já oferece a troca. Depois
// dela ficam Pequeno, Médio e Grande, com o passo atual marcado. O nome da pessoa fica de
// fora.
import {
  empresaAtual,
  empresas,
  loginDoAcesso,
  nomeCompleto,
  passoAtual,
  perfilDoAcesso,
  usuarioAtual,
  usuariosDoAcesso,
} from "./acesso";
import { estado } from "./estado";
import { icone } from "./icones";
import { grupoApps } from "./menu";
import { escapar } from "./texto";

const ROTULO_DO_POP =
  'class="tw:px-2 tw:pb-1 tw:pt-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted"';

export function pintarEmpresa(): void {
  const caixa = document.getElementById("fx-empresa");
  if (!caixa) return;
  const nome = nomeCompleto();
  const miolo =
    icone("empresa", 16, "tw:shrink-0 tw:text-muted") +
    '<span class="tw:min-w-0 tw:truncate tw:font-medium">' +
    escapar(nome) +
    "</span>";
  if (empresas().length < 2) {
    caixa.innerHTML =
      '<p class="tw:m-0 tw:flex tw:min-w-0 tw:items-center tw:gap-2 tw:px-2 tw:text-ink" title="' +
      escapar(nome) +
      '">' +
      miolo +
      "</p>";
    return;
  }
  caixa.innerHTML =
    '<button type="button" data-fx-empresa class="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-ink tw:hover:bg-black/5" title="' +
    escapar(nome) +
    '" aria-label="Empresa: ' +
    escapar(nome) +
    '. Trocar de empresa" aria-haspopup="listbox" aria-expanded="' +
    (estado.pop === "empresa" ? "true" : "false") +
    '">' +
    miolo +
    icone("subirDescer", 14, "tw:shrink-0 tw:text-muted") +
    "</button>";
}

export function htmlPopEmpresa(): string {
  const atual = empresaAtual();
  return (
    '<div data-fx-pop role="listbox" aria-label="Empresas" class="tw:fixed tw:z-200002 tw:w-72 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante">' +
    "<div " +
    ROTULO_DO_POP +
    ">Empresas</div>" +
    empresas()
      .map((empresa) => {
        const marcada = String(empresa.id) === atual;
        return (
          '<button type="button" role="option" data-fx-empresa-item="' +
          escapar(empresa.id) +
          '" aria-selected="' +
          (marcada ? "true" : "false") +
          '" class="tw:flex tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink' +
          (marcada ? " tw:font-medium" : "") +
          ' tw:hover:bg-black/5"><span class="tw:min-w-0 tw:flex-1 tw:truncate">' +
          escapar(empresa.nome) +
          "</span>" +
          (marcada ? icone("marcado", 15, "tw:shrink-0 tw:text-accent") : "") +
          "</button>"
        );
      })
      .join("") +
    "</div>"
  );
}

export function pintarAvatar(): void {
  const caixa = document.getElementById("fx-avatar");
  if (!caixa) return;
  const login = loginDoAcesso();
  caixa.innerHTML =
    '<button type="button" data-fx-avatar class="tw:ml-1 tw:grid tw:size-8 tw:place-items-center tw:rounded-full tw:bg-accent tw:text-xs tw:font-semibold tw:uppercase tw:text-white tw:hover:shadow-[0_0_0_3px_#e6eef8]" aria-label="Usuário" aria-expanded="' +
    (estado.pop === "avatar" ? "true" : "false") +
    '">' +
    escapar(login ? login.charAt(0) : "") +
    "</button>";
}

function htmlDensidade(): string {
  const atual = passoAtual();
  return [
    { passo: "12", nome: "Pequeno" },
    { passo: "13", nome: "Médio" },
    { passo: "14", nome: "Grande" },
  ]
    .map((item) => {
      const marcada = item.passo === atual;
      return (
        '<button type="button" role="menuitemradio" data-fx-passo="' +
        item.passo +
        '" aria-checked="' +
        (marcada ? "true" : "false") +
        '" class="tw:rounded tw:py-1 tw:text-center tw:text-xs' +
        (marcada
          ? " tw:bg-paper tw:font-medium tw:text-ink tw:shadow-superficie"
          : " tw:text-muted tw:hover:text-ink") +
        '">' +
        item.nome +
        "</button>"
      );
    })
    .join("");
}

export function htmlPopAvatar(): string {
  const login = loginDoAcesso();
  const perfil = perfilDoAcesso();
  const atual = usuarioAtual();
  const lista = usuariosDoAcesso()
    .map((usuario) => {
      const marcada = String(usuario.id) === atual;
      return (
        '<button type="button" role="menuitem" data-fx-usuario-item="' +
        escapar(usuario.id) +
        '" class="tw:flex tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink' +
        (marcada ? " tw:font-medium" : "") +
        ' tw:hover:bg-black/5"><span class="tw:min-w-0 tw:flex-1 tw:truncate">' +
        escapar(usuario.login) +
        "</span>" +
        (marcada ? icone("marcado", 15, "tw:shrink-0 tw:text-accent") : "") +
        "</button>"
      );
    })
    .join("");
  const linha = '<div class="tw:mx-1 tw:my-1.5 tw:h-px tw:bg-line"></div>';
  return (
    '<div data-fx-pop role="menu" aria-label="Usuário" class="tw:fixed tw:z-200002 tw:w-64 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante">' +
    '<div class="tw:flex tw:items-center tw:gap-2.5 tw:px-2 tw:py-1.5">' +
    '<span aria-hidden="true" class="tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-full tw:bg-accent tw:text-xs tw:font-semibold tw:uppercase tw:text-white">' +
    escapar(login ? login.charAt(0) : "") +
    "</span>" +
    '<div class="tw:min-w-0">' +
    '<p class="tw:m-0 tw:truncate tw:font-semibold tw:text-ink">' +
    escapar(login) +
    "</p>" +
    '<p class="tw:m-0 tw:truncate tw:text-xs tw:text-muted">' +
    escapar(perfil) +
    "</p></div></div>" +
    (lista ? linha + "<div " + ROTULO_DO_POP + ">Trocar de usuário</div>" + lista : "") +
    linha +
    "<div " +
    ROTULO_DO_POP +
    ">Densidade</div>" +
    '<div role="group" aria-label="Densidade" class="tw:mx-2 tw:mb-1 tw:grid tw:grid-cols-3 tw:gap-0.5 tw:rounded-md tw:bg-header tw:p-0.5">' +
    htmlDensidade() +
    "</div>" +
    linha +
    '<button type="button" data-fx-sair role="menuitem" class="tw:flex tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink tw:hover:bg-black/5">' +
    icone("sair", 15, "tw:text-muted") +
    "<span>Sair</span></button>" +
    "</div>"
  );
}

export function pintarApps(): void {
  const botao = document.querySelector<HTMLElement>("[data-fx-apps]");
  if (!botao) return;
  botao.hidden = !grupoApps();
  botao.setAttribute("aria-expanded", estado.pop === "apps" ? "true" : "false");
}
