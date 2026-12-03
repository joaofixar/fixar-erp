// O menu do perfil, lido do #barra que o Hardness desenha (e que o fxMenuDoShell, em
// backend/publico/menu.php, já ajustou). A ação de cada item é o onclick que o Hardness escreveu.
import type { NomeDeIcone } from "./icones";
import { dobrar, umaLinha } from "./texto";

export interface Entrada {
  nome: string;
  acao: string;
}

export interface Grupo {
  nome: string;
  entradas: Entrada[];
}

export interface EntradaDaRaiz {
  grupo: string;
  chave: string;
  nome: string;
}

const ICONE_DO_GRUPO: Record<string, NomeDeIcone> = {
  cadastros: "usuarios",
  vendas: "carrinho",
  estoque: "pacote",
  financeiro: "carteira",
  fiscal: "recibo",
  comex: "globo",
  contabil: "calculadora",
  gerencial: "grafico",
  apps: "grade",
  outros: "pasta",
  configuracao: "engrenagem",
};

// Grupo fora da lista fica na seção do grupo anterior, na ordem do menu.
export const SECOES = [
  { nome: "Operação", grupos: ["cadastros", "vendas", "estoque"] },
  { nome: "Financeiro e fiscal", grupos: ["financeiro", "fiscal", "comex", "contabil"] },
  { nome: "Gestão", grupos: ["gerencial"] },
  { nome: "Sistema", grupos: ["outros", "configuracao"] },
];

export function gruposDoMenu(): Grupo[] {
  const barra = document.querySelector("#barra");
  if (!barra) return [];
  const grupos: Grupo[] = [];
  for (const grupo of Array.from(barra.children)) {
    if (grupo.id === "menuInicio" || grupo.id === "menuSair") continue;
    const titulo = grupo.querySelector(":scope > a");
    if (!titulo) continue;
    const lista = grupo.querySelector(":scope > ul.menu");
    if (!lista) continue;
    const entradas: Entrada[] = [];
    for (const linha of Array.from(lista.children)) {
      const ancora = linha.querySelector("a");
      if (!ancora) continue;
      const acao = ancora.getAttribute("onclick");
      if (!acao) continue;
      entradas.push({ nome: umaLinha(ancora.textContent), acao });
    }
    if (!entradas.length) continue;
    grupos.push({ nome: umaLinha(titulo.textContent), entradas });
  }
  return grupos;
}

export function chaveDoGrupo(nome: string): string {
  return dobrar(nome).replace(/[^a-z0-9]/g, "");
}

export function iconeDoGrupo(chave: string): NomeDeIcone {
  return ICONE_DO_GRUPO[chave] ?? "pasta";
}

export function secaoDoGrupo(chave: string): string {
  return SECOES.find((secao) => secao.grupos.includes(chave))?.nome ?? "";
}

export function grupoDaChave(chave: string | null): Grupo | null {
  let achado: Grupo | null = null;
  for (const grupo of gruposDoMenu()) {
    if (chaveDoGrupo(grupo.nome) === chave) achado = grupo;
  }
  return achado;
}

export function grupoApps(): Grupo | null {
  return gruposDoMenu().find((grupo) => chaveDoGrupo(grupo.nome) === "apps") ?? null;
}

export function entradaDaLoja(): Entrada | null {
  for (const grupo of gruposDoMenu()) {
    for (const entrada of grupo.entradas) {
      if (entrada.acao.includes("lojaApps")) return entrada;
    }
  }
  return null;
}

// O cadastro do menu abre sobre a aba visível (divIdRootAberto). No shell a
// raiz dele é o código do menuId, para virar aba própria.
const TELA_DO_MENU =
  /(abrirJanela\(\s*event\s*,\s*)divIdRootAberto\(\)(\s*,\s*'[^']*'\s*,\s*menuId\('([^']*)'\))/;

export function raizDaAcao(acao: string): string {
  const texto = String(acao);
  const direta = texto.match(/abrirJanela\(\s*event\s*,\s*'([^']*)'/);
  if (direta) return direta[1] ?? "";
  return texto.match(TELA_DO_MENU)?.[3] ?? "";
}

export function acaoNoShell(acao: string): string {
  return String(acao).replace(TELA_DO_MENU, "$1'$3'$2");
}

/** A ação do item sem o "return false" do fim, para a paleta. */
export function acaoDoMenu(acao: string): string {
  return acaoNoShell(acao).replace(/\s*return false;\s*$/i, "");
}

// A inclusão que a tela abre herda a mesma raiz; só a chamada do menu
// chega sem pai e com o id do menuId.
export function ehTelaDoMenu(raiz: unknown, pai: unknown, id: unknown): boolean {
  const ids = window.menuUniques;
  if (raiz == null || pai || !ids || id !== ids[String(raiz)]) return false;
  for (const grupo of gruposDoMenu()) {
    for (const entrada of grupo.entradas) {
      if (String(entrada.acao).match(TELA_DO_MENU)?.[3] === String(raiz)) return true;
    }
  }
  return false;
}

// Exportação e SPED abrem em caixa pequena e continuam janela.
export function tamanhoDeTela(tamanho: unknown): boolean {
  if (
    tamanho == null ||
    tamanho === false ||
    tamanho === "auto" ||
    tamanho === "forcarAuto" ||
    tamanho === "full"
  ) {
    return true;
  }
  const largura = Array.isArray(tamanho)
    ? Number(tamanho[0])
    : Number((String(tamanho).match(/^\[\s*(\d+)/) || [])[1]);
  return largura >= 900;
}

export function entradaDaRaiz(raiz: unknown): EntradaDaRaiz | null {
  if (raiz == null) return null;
  for (const grupo of gruposDoMenu()) {
    for (const entrada of grupo.entradas) {
      if (raizDaAcao(entrada.acao) === String(raiz)) {
        return { grupo: grupo.nome, chave: chaveDoGrupo(grupo.nome), nome: entrada.nome };
      }
    }
  }
  return null;
}
