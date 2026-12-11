// O menu do perfil, lido da rota /fx/menu (docs/adr/0024). Cada entrada tem um destino:
// a tela do framework, que o shell abre na aba, ou a ação do legado, copiada como está.
import type { NomeDeIcone } from "./icones";
import { estado, mudou } from "./estado";
import { dobrar } from "./texto";

export interface Entrada {
  nome: string;
  acao?: string;
  tela?: string;
  atalho?: string;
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

let grupos: Grupo[] = [];

export function gruposDoMenu(): Grupo[] {
  return grupos;
}

/** O nome como a pessoa lê: sem o recuo que a fonte guarda na frente de alguns itens. */
export function tituloDaEntrada(nome: string): string {
  return nome
    .replace(/&nbsp;/gi, " ")
    .replace(/\u00a0/g, " ")
    .replace(/^[\s>]+/, "")
    .trim();
}

function texto(valor: unknown): string {
  return typeof valor === "string" ? valor : "";
}

/** Busca o menu da rota. Sem resposta, o chrome segue com a lista vazia. */
export async function carregarMenu(): Promise<void> {
  try {
    const resposta = await fetch("/fx/menu", {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
    if (resposta.ok) {
      const json = (await resposta.json()) as { grupos?: unknown };
      const lista = Array.isArray(json.grupos) ? json.grupos : [];
      const proximos: Grupo[] = [];
      for (const bruto of lista) {
        if (!bruto || typeof bruto !== "object") continue;
        const grupo = bruto as { nome?: unknown; entradas?: unknown };
        const nome = tituloDaEntrada(texto(grupo.nome));
        if (!nome || !Array.isArray(grupo.entradas)) continue;
        const entradas: Entrada[] = [];
        for (const itemBruto of grupo.entradas) {
          if (!itemBruto || typeof itemBruto !== "object") continue;
          const item = itemBruto as { nome?: unknown; atalho?: unknown; tela?: unknown; acao?: unknown };
          const nomeItem = tituloDaEntrada(texto(item.nome));
          if (!nomeItem) continue;
          const entrada: Entrada = { nome: nomeItem };
          if (typeof item.tela === "string" && item.tela !== "") entrada.tela = item.tela;
          else if (typeof item.acao === "string" && item.acao !== "") entrada.acao = item.acao;
          else continue;
          if (typeof item.atalho === "string" && item.atalho !== "") entrada.atalho = item.atalho;
          entradas.push(entrada);
        }
        if (entradas.length) proximos.push({ nome, entradas });
      }
      grupos = proximos;
    }
  } catch {
    // A rota falhou. O chrome continua, e o menu fica como estava.
  }
  estado.menuPronto = true;
  mudou();
}

/** A raiz da aba deste destino: a rota da tela nova, ou o id que a ação do legado abre. */
export function raizDaEntrada(entrada: Entrada): string {
  if (entrada.tela) return entrada.tela;
  return raizDaAcao(entrada.acao ?? "");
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
      if (entrada.acao?.includes("lojaApps")) return entrada;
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

// A inclusão que a tela abre herda a mesma raiz; só a chamada do menu
// chega sem pai e com o id do menuId.
export function ehTelaDoMenu(raiz: unknown, pai: unknown, id: unknown): boolean {
  const ids = window.menuUniques;
  if (raiz == null || pai || !ids || id !== ids[String(raiz)]) return false;
  for (const grupo of gruposDoMenu()) {
    for (const entrada of grupo.entradas) {
      if (String(entrada.acao ?? "").match(TELA_DO_MENU)?.[3] === String(raiz)) return true;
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
      if (raizDaEntrada(entrada) === String(raiz)) {
        return { grupo: grupo.nome, chave: chaveDoGrupo(grupo.nome), nome: entrada.nome };
      }
    }
  }
  return null;
}
