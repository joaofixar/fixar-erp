// O que a grade mostra quando não há linha: o que aconteceu e o que fazer em seguida.
import type * as React from "react";

type Props = {
  titulo: string;
  texto?: string;
  // O próximo passo, como um Botao.
  children?: React.ReactNode;
};

export function Vazio({ titulo, texto, children }: Props) {
  return (
    <div className="tw:flex tw:flex-col tw:items-center tw:gap-1 tw:px-6 tw:py-10 tw:text-center">
      <p className="tw:text-cromado-titulo tw:font-semibold tw:text-ink">{titulo}</p>
      {texto && <p className="tw:max-w-90 tw:text-passo tw:text-muted">{texto}</p>}
      {children && <div className="tw:mt-3">{children}</div>}
    </div>
  );
}
