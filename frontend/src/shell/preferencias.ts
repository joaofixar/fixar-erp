// Preferências da pessoa neste navegador. Sem localStorage o shell segue com o padrão.

export function lerPreferencia(chave: string): string {
  try {
    return window.localStorage.getItem(chave) || "";
  } catch {
    return "";
  }
}

export function gravarPreferencia(chave: string, valor: string): void {
  try {
    window.localStorage.setItem(chave, valor);
  } catch {
    // Navegação privada ou cota cheia: a escolha vale só até recarregar.
  }
}

export function lerGruposAbertos(): string[] {
  try {
    const lista: unknown = JSON.parse(lerPreferencia("fx-grupos") || "[]");
    return Array.isArray(lista) ? (lista as string[]) : [];
  } catch {
    return [];
  }
}

export function gravarGruposAbertos(grupos: string[]): void {
  gravarPreferencia("fx-grupos", JSON.stringify(grupos));
}
