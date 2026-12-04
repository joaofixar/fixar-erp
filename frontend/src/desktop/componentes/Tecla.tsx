// O atalho escrito ao lado do rótulo da ação, do jeito que o teclado da pessoa mostra.
import { useShortcutHint } from "@ui-sdk/react/shortcuts";
import { cx } from "../classes";

export function Tecla({ atalho, sobreAcento }: { atalho: string; sobreAcento?: boolean }) {
  const dica = useShortcutHint(atalho);
  return (
    <kbd
      aria-hidden="true"
      className={cx(
        "tw:inline-block tw:rounded-sm tw:border tw:px-1 tw:text-cromado-rotulo tw:font-medium tw:whitespace-nowrap",
        sobreAcento ? "tw:border-on-accent/40 tw:text-on-accent/85" : "tw:border-line tw:bg-paper tw:text-muted",
      )}
    >
      {dica.text}
    </kbd>
  );
}
