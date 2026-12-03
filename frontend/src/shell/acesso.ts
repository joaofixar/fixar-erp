// Quem está logado e em que empresa, lido do que o Hardness já escreve na página:
// o rodapé, os selects de troca e a meta do gancho de index.tpl.
import { umaLinha } from "./texto";

export interface Empresa {
  id: string;
  nome: string;
}

export interface Usuario {
  id: string;
  login: string;
}

function select(id: string): HTMLSelectElement | null {
  return document.getElementById(id) as HTMLSelectElement | null;
}

export function nomeCurto(): string {
  const campo = document.querySelector("#campoEmpresa span");
  const texto = campo?.textContent?.trim();
  if (texto) return texto;
  const abreviado = window.g?.nomeEmpresaAbreviado;
  return abreviado ? String(abreviado).trim() : "";
}

export function nomeCompleto(): string {
  const meta = document.querySelector<HTMLMetaElement>('meta[name="fx-empresa-nome"]');
  return (meta ? meta.content.trim() : "") || nomeCurto();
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

export function loginDoAcesso(): string {
  const campo = document.querySelector("#campoUsuario span");
  if (campo?.textContent?.trim()) return umaLinha(campo.textContent);
  const fatias = fatiasAntesDoBanco();
  if (fatias.length >= 2) return fatias[fatias.length - 2] ?? "";
  return fatias[0] ?? "";
}

export function perfilDoAcesso(): string {
  const fatias = fatiasAntesDoBanco();
  if (!fatias.length) return "";
  if (document.getElementById("campoUsuario")) return fatias[0] ?? "";
  return fatias[fatias.length - 1] ?? "";
}

function loginDaOpcao(texto: string | null): string {
  return (
    String(texto)
      .replace(/\u00a0/g, " ")
      .replace(/\s+/g, " ")
      .trim()
      .split(" ")[0] || ""
  );
}

/** As empresas da troca. Com uma só o Hardness não oferece a troca, e a lista sai vazia. */
export function empresas(): Empresa[] {
  const origem = select("selecionaEmpresa");
  if (!origem || origem.options.length < 2) return [];
  const lista: Empresa[] = [];
  for (const opcao of Array.from(origem.options)) {
    const nome = umaLinha(opcao.getAttribute("data-nome") || opcao.textContent);
    if (!nome) continue;
    lista.push({ id: opcao.value, nome });
  }
  return lista;
}

export function empresaAtual(): string {
  const origem = select("selecionaEmpresa");
  return origem ? String(origem.value) : "";
}

/** Os usuários da troca, só quando o rodapé já oferece a troca. */
export function usuariosDoAcesso(): Usuario[] {
  const origem = select("selecionaUsuario");
  if (!origem) return [];
  const lista: Usuario[] = [];
  for (const opcao of Array.from(origem.options)) {
    const login = loginDaOpcao(opcao.textContent);
    if (!login) continue;
    lista.push({ id: opcao.value, login });
  }
  return lista;
}

export function usuarioAtual(): string {
  const origem = select("selecionaUsuario");
  return origem ? String(origem.value) : "";
}

export type Passo = "12" | "13" | "14";

export function passoAtual(): Passo {
  const marca = document.body.getAttribute("data-fx-passo");
  return marca === "13" || marca === "14" ? marca : "12";
}
