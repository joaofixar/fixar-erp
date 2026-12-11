// A empresa em uso fica no topo, onde a pessoa olha em qualquer tela. É rótulo quando há
// uma só; com mais de uma, o nome é o controle que abre a lista da troca. A troca de
// usuário é o pop ao lado da conta. O avatar e a densidade ficam no chrome.
import {
  empresaAtual,
  empresas,
  nomeCompleto,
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

export function pintarApps(): void {
  const botao = document.querySelector<HTMLElement>("[data-fx-apps]");
  if (!botao) return;
  botao.hidden = !grupoApps();
  botao.setAttribute("aria-expanded", estado.pop === "apps" ? "true" : "false");
}
