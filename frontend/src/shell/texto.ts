const ENTIDADES: Record<string, string> = {
  "&": "&amp;",
  "<": "&lt;",
  ">": "&gt;",
  '"': "&quot;",
  "'": "&#39;",
};

export function escapar(texto: unknown): string {
  return String(texto).replace(/[&<>"']/g, (caractere) => ENTIDADES[caractere] ?? caractere);
}

export function decodificar(texto: string): string {
  const el = document.createElement("textarea");
  el.innerHTML = texto;
  return el.value;
}

/** Sem acento, sem ponto e em minúsculas, para comparar nomes do menu. */
export function dobrar(texto: unknown): string {
  return String(texto)
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g, "")
    .replace(/\./g, "")
    .toLowerCase();
}

export function umaLinha(texto: string | null | undefined): string {
  return String(texto ?? "")
    .replace(/\s+/g, " ")
    .trim();
}
