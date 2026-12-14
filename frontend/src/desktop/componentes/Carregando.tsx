// O que a tela mostra enquanto espera o servidor: o ícone girando com o texto, que só aparece
// depois de 300 ms (animate-surgir). A carga rápida não pisca; a lenta diz que está andando.
// Na primeira carga da lista e da ficha vai o esqueleto (Esqueleto.tsx), que já tem a forma da tela.
import { cx } from "../classes";
import { Icone } from "../icones";

type Props = {
  texto?: string;
  // Ocupa o espaço que sobra, com o texto no meio: a aba ou a janela inteira esperando.
  area?: boolean;
  className?: string;
};

export function Carregando({ texto = "Carregando…", area = false, className }: Props) {
  return (
    <div
      role="status"
      aria-live="polite"
      className={cx(
        "tw:flex tw:items-center tw:gap-2 tw:text-passo tw:text-muted tw:animate-surgir",
        area && "tw:h-full tw:min-h-24 tw:flex-1 tw:justify-center",
        className,
      )}
    >
      <Icone nome="carregando" className="tw:animate-spin tw:motion-reduce:animate-none" />
      <span>{texto}</span>
    </div>
  );
}
