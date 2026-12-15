// As telas fixadas e as recentes da árvore (ADR 0048). Ficam neste navegador, por login: duas
// pessoas no mesmo computador não misturam as listas. Cada tela é guardada pela raiz da aba
// (a rota da tela nova ou o menuId do legado), a mesma que o menu dá para a entrada.
import { estado, gravarPreferencia, lerPreferencia, mudou } from "./estado";
import { gruposDoMenu, raizDaEntrada, type Entrada } from "./menu";

const RECENTES = 6;

function chave(lista: "fixados" | "recentes"): string {
  const login = estado.usuario.login.trim().toLowerCase();
  return "fx-" + lista + (login ? ":" + login : "");
}

function ler(lista: "fixados" | "recentes"): string[] {
  try {
    const valor: unknown = JSON.parse(lerPreferencia(chave(lista)) || "[]");
    return Array.isArray(valor) ? valor.filter((item): item is string => typeof item === "string" && item !== "") : [];
  } catch {
    return [];
  }
}

/** As entradas do menu nessas raízes, na ordem guardada. A que saiu do menu do perfil some. */
function entradas(raizes: string[]): Entrada[] {
  const doMenu = new Map<string, Entrada>();
  for (const grupo of gruposDoMenu()) {
    for (const entrada of grupo.entradas) {
      const raiz = raizDaEntrada(entrada);
      if (raiz && !doMenu.has(raiz)) doMenu.set(raiz, entrada);
    }
  }
  return raizes.flatMap((raiz) => doMenu.get(raiz) ?? []);
}

export function fixadas(): Entrada[] {
  return entradas(ler("fixados"));
}

/** As últimas abertas, sem as fixadas (já estão à vista). */
export function recentes(): Entrada[] {
  const fixados = new Set(ler("fixados"));
  return entradas(ler("recentes").filter((raiz) => !fixados.has(raiz)));
}

export function estaFixada(entrada: Entrada): boolean {
  return ler("fixados").includes(raizDaEntrada(entrada));
}

export function alternarFixada(entrada: Entrada): void {
  const raiz = raizDaEntrada(entrada);
  if (!raiz) return;
  const atuais = ler("fixados");
  gravarPreferencia(chave("fixados"), JSON.stringify(atuais.includes(raiz) ? atuais.filter((item) => item !== raiz) : [...atuais, raiz]));
  mudou();
}

/** A tela aberta pelo menu, pela paleta ou pelo código vai para o topo das recentes. */
export function registrarRecente(entrada: Entrada): void {
  const raiz = raizDaEntrada(entrada);
  if (!raiz) return;
  const atuais = ler("recentes");
  if (atuais[0] === raiz) return;
  gravarPreferencia(chave("recentes"), JSON.stringify([raiz, ...atuais.filter((item) => item !== raiz)].slice(0, RECENTES)));
}
