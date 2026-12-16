// As telas fixadas e as recentes da árvore (ADR 0048). Ficam neste navegador, por login: duas
// pessoas no mesmo computador não misturam as listas. Cada tela é guardada pela raiz da aba
// (a rota da tela nova ou o menuId do legado), a mesma que o menu dá para a entrada.
import { estado, gravarPreferencia, lerPreferencia, mudou } from "./estado";
import { gruposDoMenu, raizDaEntrada, type Entrada } from "./menu";

const RECENTES = 6;

function chave(lista: "fixados" | "recentes" | "registros" | "favoritos"): string {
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

// Os registros da árvore (modelo F, ADR 0055): os últimos documentos e fichas abertos (VEN
// 174688, PED 595236) e os que a pessoa marcou como favoritos. Também neste navegador, por login.
export type Registro = { rota: string; aba: string; chave: string; titulo: string };

const REGISTROS = 8;

/** A rota da tela no nó ("/fx/ven/crm/") vira a raiz do menu ("ven/crm"): é por ela que a aba da tela abre. */
function raizDoRegistro(rota: string): string {
  return rota.replace(/^\/+|\/+$/g, "").replace(/^fx\//, "");
}

function lerRegistros(lista: "registros" | "favoritos"): Registro[] {
  try {
    const valor: unknown = JSON.parse(lerPreferencia(chave(lista)) || "[]");
    if (!Array.isArray(valor)) return [];
    return valor.flatMap((item: unknown): Registro[] => {
      const r = item as Partial<Registro> | null;
      return r && typeof r.rota === "string" && typeof r.chave === "string" && r.chave !== ""
        ? [{ rota: raizDoRegistro(r.rota), aba: typeof r.aba === "string" ? r.aba : "", chave: r.chave, titulo: typeof r.titulo === "string" ? r.titulo : r.chave }]
        : [];
    });
  } catch {
    return [];
  }
}

function gravarRegistros(lista: "registros" | "favoritos", registros: Registro[]): void {
  gravarPreferencia(chave(lista), JSON.stringify(registros));
}

function mesmo(a: Registro, b: { rota: string; aba?: string; chave: string }): boolean {
  return a.rota === raizDoRegistro(b.rota) && a.chave === b.chave && (b.aba === undefined || a.aba === b.aba);
}

export function favoritos(): Registro[] {
  return lerRegistros("favoritos");
}

/** Os últimos registros abertos, sem os favoritos (já estão à vista). */
export function registrosRecentes(): Registro[] {
  const marcados = favoritos();
  return lerRegistros("registros").filter((r) => !marcados.some((f) => mesmo(f, r)));
}

export function ehFavorito(registro: Registro): boolean {
  return favoritos().some((f) => mesmo(f, registro));
}

export function alternarFavorito(registro: Registro): void {
  const atuais = favoritos();
  gravarRegistros("favoritos", ehFavorito(registro) ? atuais.filter((f) => !mesmo(f, registro)) : [...atuais, registro]);
  mudou();
}

/** O documento ou a ficha aberta vai para o topo dos registros recentes. */
export function registrarRegistro(registro: Registro): void {
  if (registro.chave === "") return;
  const atuais = lerRegistros("registros");
  const anterior = atuais.find((r) => mesmo(r, registro));
  const titulo = registro.titulo && registro.titulo !== registro.chave ? registro.titulo : (anterior?.titulo ?? registro.titulo);
  gravarRegistros("registros", [{ ...registro, rota: raizDoRegistro(registro.rota), titulo }, ...atuais.filter((r) => !mesmo(r, registro))].slice(0, REGISTROS));
  mudou();
}

/** O título que o documento deu à aba ("Orçamento Nº 174688") passa para a lista e os favoritos. */
export function renomearRegistro(rota: string, chaveDoRegistro: string, titulo: string): void {
  if (chaveDoRegistro === "" || titulo === "") return;
  let mudouAlgo = false;
  for (const lista of ["registros", "favoritos"] as const) {
    const atuais = lerRegistros(lista);
    if (!atuais.some((r) => mesmo(r, { rota, chave: chaveDoRegistro }) && r.titulo !== titulo)) continue;
    gravarRegistros(lista, atuais.map((r) => (mesmo(r, { rota, chave: chaveDoRegistro }) ? { ...r, titulo } : r)));
    mudouAlgo = true;
  }
  if (mudouAlgo) mudou();
}
