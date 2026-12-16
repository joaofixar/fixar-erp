// O menu do perfil, lido da rota /fx/menu (docs/adr/0024). Cada entrada tem um destino:
// a tela do framework, que o shell abre na aba, ou a ação do legado, copiada como está.
import { estado, mudou } from "./estado";

export interface Entrada {
  nome: string;
  acao?: string;
  tela?: string;
  atalho?: string;
  /** O código de transação (ADR 0048), que o Ir para aceita: CLI, VEN, REC. */
  codigo?: string;
}

export interface Grupo {
  nome: string;
  entradas: Entrada[];
}

export interface EntradaDaRaiz {
  grupo: string;
  chave: string;
  nome: string;
  codigo?: string;
}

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

/** Sem acento, sem ponto e em minúsculas, para comparar nomes do menu. */
export function dobrar(texto: unknown): string {
  return String(texto)
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .replace(/\./g, "")
    .toLowerCase();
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

function lerGrupos(lista: unknown[]): Grupo[] {
  const proximos: Grupo[] = [];
  for (const bruto of lista) {
    if (!bruto || typeof bruto !== "object") continue;
    const grupo = bruto as { nome?: unknown; entradas?: unknown };
    const nome = tituloDaEntrada(texto(grupo.nome));
    if (!nome || !Array.isArray(grupo.entradas)) continue;
    const entradas: Entrada[] = [];
    for (const itemBruto of grupo.entradas) {
      if (!itemBruto || typeof itemBruto !== "object") continue;
      const item = itemBruto as { nome?: unknown; atalho?: unknown; tela?: unknown; acao?: unknown; codigo?: unknown };
      const nomeItem = tituloDaEntrada(texto(item.nome));
      if (!nomeItem) continue;
      const entrada: Entrada = { nome: nomeItem };
      if (typeof item.tela === "string" && item.tela !== "") entrada.tela = item.tela;
      else if (typeof item.acao === "string" && item.acao !== "") entrada.acao = item.acao;
      else continue;
      if (typeof item.atalho === "string" && item.atalho !== "") entrada.atalho = item.atalho;
      if (typeof item.codigo === "string" && /^[A-Z]{3}$/.test(item.codigo)) entrada.codigo = item.codigo;
      entradas.push(entrada);
    }
    if (entradas.length) proximos.push({ nome, entradas });
  }
  return proximos;
}

/**
 * Busca o menu da rota. Sem resposta, o chrome segue com o menu que tinha e a sidebar oferece
 * tentar de novo; a conexão que volta pede de novo sozinha.
 */
export async function carregarMenu(): Promise<void> {
  let resposta: Response | null = null;
  try {
    resposta = await fetch("/fx/menu", {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
  } catch (erro) {
    // O fetch rejeita com TypeError quando a rede não responde.
    if ((erro as { name?: unknown } | null)?.name === "TypeError") window.dispatchEvent(new Event("fx:sem-resposta"));
  }
  if (resposta?.status === 401) window.dispatchEvent(new Event("fx:sessao-terminada"));
  let falhou = !resposta?.ok;
  if (resposta?.ok) {
    try {
      const json = (await resposta.json()) as { grupos?: unknown };
      grupos = lerGrupos(Array.isArray(json.grupos) ? json.grupos : []);
    } catch {
      falhou = true;
    }
  }
  estado.menuPronto = true;
  estado.menuFalhou = falhou;
  mudou();
}

export function chaveDoGrupo(nome: string): string {
  return dobrar(nome).replace(/[^a-z0-9]/g, "");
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

/** A entrada do código de transação, sem diferença de maiúsculas. */
export function entradaDoCodigo(codigo: string): Entrada | null {
  const procurado = codigo.trim().toUpperCase();
  for (const grupo of gruposDoMenu()) {
    for (const entrada of grupo.entradas) {
      if (entrada.codigo === procurado) return entrada;
    }
  }
  return null;
}

/** A entrada que abre uma tela do framework pela rota, quando o menu a conhece. */
export function entradaDaTela(rota: string): Entrada | null {
  for (const grupo of gruposDoMenu()) {
    for (const entrada of grupo.entradas) {
      if (entrada.tela === rota) return entrada;
    }
  }
  return null;
}

// O cadastro do menu abre sobre a aba visível (divIdRootAberto). No shell a
// raiz dele é o código do menuId, para virar aba própria.
export const TELA_DO_MENU =
  /(abrirJanela\(\s*event\s*,\s*)divIdRootAberto\(\)(\s*,\s*'[^']*'\s*,\s*menuId\('([^']*)'\))/;

/** O id de raiz que a ação do legado abre. */
export function raizDaAcao(acao: string): string {
  const texto = String(acao);
  const direta = texto.match(/abrirJanela\(\s*event\s*,\s*'([^']*)'/);
  if (direta) return direta[1] ?? "";
  return texto.match(TELA_DO_MENU)?.[3] ?? "";
}

/** A raiz da aba deste destino: a rota da tela nova, ou o id que a ação do legado abre. */
export function raizDaEntrada(entrada: Entrada): string {
  if (entrada.tela) return entrada.tela;
  return raizDaAcao(entrada.acao ?? "");
}

export function entradaDaRaiz(raiz: unknown): EntradaDaRaiz | null {
  if (raiz == null) return null;
  for (const grupo of gruposDoMenu()) {
    for (const entrada of grupo.entradas) {
      if (raizDaEntrada(entrada) === String(raiz)) {
        return { grupo: grupo.nome, chave: chaveDoGrupo(grupo.nome), nome: entrada.nome, codigo: entrada.codigo };
      }
    }
  }
  return null;
}
