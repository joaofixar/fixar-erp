// As fórmulas dos filtros (ADR 0057), do lado do desktop: conferir a caixa antes de pedir a
// lista e descrever o filtro aplicado nos chips. Quem traduz para SQL é o servidor
// (Grade\Filtro::clausula); aqui vale a mesma gramática.
//
//   texto:  abc (contém), abc% (começa), %abc (termina), =abc (igual), !abc (não contém),
//           = (vazio), ! (preenchido)
//   número: 10, >0, >=10, <5, <=5, 10..20, !3, = (vazio), ! (preenchido)
//   data:   hoje, ontem, -7 (últimos 7 dias), +7, mês, mês-1, ano, 15/12, >01/12, 01/12..15/12
//   todas:  a;b (um ou outro), !a;b (nenhum deles)

export type TipoDaFormula = "texto" | "numero" | "data" | "escolha" | "busca";

const OPERADOR = /^(>=|<=|!=|<>|>|<|=|!)?\s*(.+)$/;
const ENTRE = /^(.+?)\.\.(.+)$/;
const RELATIVA = /^(hoje|ontem|[+-]\d{1,4}|m[eê]s(-\d{1,2})?|ano)$/;

function numero(texto: string): boolean {
  let limpo = texto.trim();
  if (limpo.includes(",")) limpo = limpo.replace(/\./g, "").replace(",", ".");
  return /^-?\d+(\.\d+)?$/.test(limpo);
}

function dia(texto: string): boolean {
  const limpo = texto.trim();
  const br = /^(\d{1,2})\/(\d{1,2})(?:\/(\d{2}|\d{4}))?$/.exec(limpo);
  const iso = /^(\d{4})-(\d{2})-(\d{2})$/.exec(limpo);
  let d: number, m: number, a: number;
  if (br) {
    d = Number(br[1]);
    m = Number(br[2]);
    a = br[3] === undefined ? new Date().getFullYear() : br[3].length === 2 ? 2000 + Number(br[3]) : Number(br[3]);
  } else if (iso) {
    a = Number(iso[1]);
    m = Number(iso[2]);
    d = Number(iso[3]);
  } else return false;
  const data = new Date(a, m - 1, d);
  return data.getFullYear() === a && data.getMonth() === m - 1 && data.getDate() === d;
}

function termoValido(tipo: TipoDaFormula, termo: string): boolean {
  if (termo === "=" || termo === "!") return true;
  if (tipo === "numero") {
    const entre = ENTRE.exec(termo);
    if (entre) return numero(entre[1] ?? "") && numero(entre[2] ?? "");
    const op = OPERADOR.exec(termo);
    return !!op && numero(op[2] ?? "");
  }
  if (tipo === "data") {
    if (RELATIVA.test(termo.toLowerCase())) return true;
    const entre = ENTRE.exec(termo);
    if (entre) return dia(entre[1] ?? "") && dia(entre[2] ?? "");
    const op = OPERADOR.exec(termo);
    return !!op && dia(op[2] ?? "");
  }
  if (termo === "!=") return false;
  return true;
}

function pedacos(valor: string): { negado: boolean; termos: string[] } {
  let texto = valor.trim();
  if (texto.toLowerCase() === "*vazio*") texto = "=";
  const negado = texto.length > 1 && texto.startsWith("!") && texto.includes(";");
  const termos = texto
    .split(";")
    .map((pedaco) => pedaco.trim())
    .filter((pedaco) => pedaco !== "")
    .map((pedaco) => (negado && !pedaco.startsWith("!") ? "!" + pedaco : pedaco));
  return { negado, termos };
}

/** Vazio quando a fórmula fecha; senão, o que a pessoa pode digitar. */
export function validar(tipo: TipoDaFormula, valor: string): string {
  if (valor.trim() === "" || tipo === "busca") return "";
  const { termos } = pedacos(valor);
  if (termos.length && termos.every((termo) => termoValido(tipo, termo))) return "";
  if (tipo === "numero") return "Número inválido. Use 10, >0, <=5, 10..20, = (vazio) ou ! (preenchido).";
  if (tipo === "data") return "Data inválida. Use 15/12, >01/12, 01/12..15/12, hoje, -7, mês ou ano.";
  return "Fórmula inválida.";
}

/** A dica das caixas: a gramática do tipo, curta. */
export function dicaDaFormula(tipo: TipoDaFormula): string {
  if (tipo === "numero") return "10 · >0 · <=5 · 10..20 · !3 · = vazio · ! preenchido · a;b um ou outro";
  if (tipo === "data") return "15/12 · >01/12 · 01/12..15/12 · hoje · ontem · -7 · mês · mês-1 · ano · = vazio";
  if (tipo === "escolha") return "Escolha um valor";
  return "abc contém · abc% começa · %abc termina · =abc igual · !abc não contém · = vazio · ! preenchido · a;b";
}

function descreverTermo(tipo: TipoDaFormula, termo: string, rotuloDe: (valor: string) => string): string {
  if (termo === "=") return "vazio";
  if (termo === "!") return "preenchido";
  if (tipo === "escolha") {
    if (termo.startsWith("!=")) return "não " + rotuloDe(termo.slice(2));
    if (termo.startsWith("!")) return "não " + rotuloDe(termo.slice(1));
    return rotuloDe(termo.replace(/^=+/, ""));
  }
  if (tipo === "numero" || tipo === "data") {
    const minuscula = termo.toLowerCase();
    if (tipo === "data") {
      if (minuscula === "hoje" || minuscula === "ontem" || minuscula === "ano") return minuscula === "ano" ? "este ano" : minuscula;
      const rel = /^([+-])(\d{1,4})$/.exec(minuscula);
      if (rel) return (rel[1] === "-" ? "últimos " : "próximos ") + rel[2] + " dias";
      const mes = /^m[eê]s(?:-(\d{1,2}))?$/.exec(minuscula);
      if (mes) return mes[1] ? "mês −" + mes[1] : "este mês";
    }
    const entre = ENTRE.exec(termo);
    if (entre) return (entre[1] ?? "").trim() + " a " + (entre[2] ?? "").trim();
    const op = OPERADOR.exec(termo);
    const valor = (op?.[2] ?? termo).trim();
    switch (op?.[1]) {
      case ">":
        return tipo === "data" ? "depois de " + valor : "> " + valor;
      case ">=":
        return tipo === "data" ? "a partir de " + valor : "≥ " + valor;
      case "<":
        return tipo === "data" ? "antes de " + valor : "< " + valor;
      case "<=":
        return tipo === "data" ? "até " + valor : "≤ " + valor;
      case "!":
      case "!=":
      case "<>":
        return "≠ " + valor;
      default:
        return valor;
    }
  }
  if (termo.startsWith("!=")) return "≠ " + termo.slice(2);
  if (termo.startsWith("!")) return "não contém " + termo.slice(1);
  if (termo.startsWith("=")) return "= " + termo.slice(1);
  const comeca = !termo.startsWith("%") && termo.endsWith("%");
  const termina = termo.startsWith("%") && !termo.endsWith("%");
  if (comeca) return "começa com " + termo.slice(0, -1);
  if (termina) return "termina com " + termo.slice(1);
  return termo.includes("%") ? termo : "contém " + termo;
}

/** O filtro aplicado em português, para o chip: "começa com PAR", "> 0", "últimos 7 dias". */
export function descrever(tipo: TipoDaFormula, valor: string, rotuloDe: (valor: string) => string = (v) => v): string {
  if (tipo === "busca") return rotuloDe(valor);
  const { negado, termos } = pedacos(valor);
  if (negado) return "nenhum de " + termos.map((termo) => descreverTermo(tipo, termo.slice(1), rotuloDe)).join(", ");
  return termos.map((termo) => descreverTermo(tipo, termo, rotuloDe)).join(" ou ");
}
