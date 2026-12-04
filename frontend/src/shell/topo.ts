// O topo: a empresa em uso, o avatar e o botão Apps. A empresa fica onde a pessoa olha em
// qualquer tela, para saber de que empresa são os dados. É rótulo quando há uma só; com mais
// de uma, o nome é o controle que abre a lista da troca. O avatar mostra o login e, abaixo,
// o perfil. A troca de usuário é outro controle, ao lado da conta, e só quando há outro
// usuário. O menu da conta fica com a densidade (Pequeno, Médio e Grande). O nome da
// pessoa fica de fora.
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

function htmlInicial(letra: string): string {
  return (
    '<span aria-hidden="true" class="tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded-full tw:bg-accent tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:text-on-accent">' +
    escapar(letra) +
    "</span>"
  );
}

export function pintarAvatar(): void {
  const caixa = document.getElementById("fx-avatar");
  if (!caixa) return;
  const login = loginDoAcesso();
  const troca =
    usuariosDoAcesso().length > 1
      ? '<button type="button" data-fx-trocar class="tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-black/5 tw:hover:text-ink" aria-label="Trocar de usuário" title="Trocar de usuário" aria-haspopup="menu" aria-expanded="' +
        (estado.pop === "troca" ? "true" : "false") +
        '">' +
        icone("trocar", 15) +
        "</button>"
      : "";
  caixa.innerHTML =
    '<div class="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:rounded-md tw:pr-0.5 tw:hover:bg-black/5">' +
    '<button type="button" data-fx-avatar class="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:gap-2 tw:rounded-md tw:px-1 tw:text-ink" aria-label="Usuário ' +
    escapar(login) +
    '" aria-haspopup="menu" aria-expanded="' +
    (estado.pop === "avatar" ? "true" : "false") +
    '">' +
    htmlInicial(login ? login.charAt(0) : "") +
    '<span class="tw:max-w-32 tw:truncate tw:font-medium">' +
    escapar(login) +
    "</span></button>" +
    troca +
    "</div>";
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

function htmlUsuario(id: string, login: string, marcada: boolean): string {
  return (
    '<button type="button" role="menuitem" data-fx-usuario-item="' +
    escapar(id) +
    '" class="tw:flex tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink' +
    (marcada ? " tw:font-medium" : "") +
    ' tw:hover:bg-black/5">' +
    htmlInicial(login ? login.charAt(0) : "") +
    '<span class="tw:min-w-0 tw:flex-1 tw:truncate">' +
    escapar(login) +
    "</span>" +
    (marcada ? icone("marcado", 15, "tw:shrink-0 tw:text-accent") : "") +
    "</button>"
  );
}

export function htmlPopTroca(): string {
  const atual = usuarioAtual();
  return (
    '<div data-fx-pop role="menu" aria-label="Trocar de usuário" class="tw:fixed tw:z-200002 tw:w-64 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante">' +
    usuariosDoAcesso()
      .map((usuario) => htmlUsuario(usuario.id, usuario.login, String(usuario.id) === atual))
      .join("") +
    "</div>"
  );
}

export function htmlPopAvatar(): string {
  const login = loginDoAcesso();
  const perfil = perfilDoAcesso();
  const linha = '<div class="tw:mx-1 tw:my-1.5 tw:h-px tw:bg-line"></div>';
  return (
    '<div data-fx-pop role="menu" aria-label="Usuário" class="tw:fixed tw:z-200002 tw:w-64 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante">' +
    '<div class="tw:flex tw:items-center tw:gap-2.5 tw:px-2 tw:py-1.5">' +
    htmlInicial(login ? login.charAt(0) : "") +
    '<div class="tw:min-w-0">' +
    '<p class="tw:m-0 tw:truncate tw:font-semibold tw:text-ink">' +
    escapar(login) +
    "</p>" +
    '<p class="tw:m-0 tw:truncate tw:text-cromado-rotulo tw:text-muted">' +
    escapar(perfil) +
    "</p></div></div>" +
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
