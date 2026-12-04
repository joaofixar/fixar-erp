// Junta classes, pulando o que não é texto. As classes tw: ficam inteiras na fonte: o
// Tailwind acha a classe lendo o arquivo, e classe montada por concatenação não entra no CSS.
export function cx(...partes: Array<string | false | null | undefined>): string {
  return partes.filter(Boolean).join(" ");
}

// O que todo controle de formulário tem em comum: altura e fonte do passo de densidade,
// borda, foco e os estados que o UI SDK marca com data-*.
export const CONTROLE_SEM_ALTURA =
  "tw:w-full tw:min-w-0 tw:rounded-sm tw:border tw:border-line-strong tw:bg-paper tw:px-2 " +
  "tw:text-passo tw:text-ink tw:outline-none tw:placeholder:text-muted " +
  "tw:focus-visible:border-accent tw:focus-visible:shadow-foco " +
  "tw:data-invalid:border-danger tw:data-readonly:bg-readonly " +
  "tw:data-disabled:bg-readonly tw:data-disabled:text-muted";

// Uma linha, na altura do passo. A área de texto tem a altura das linhas dela.
export const CONTROLE = "tw:h-campo " + CONTROLE_SEM_ALTURA;
