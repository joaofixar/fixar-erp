// A barra de ações da tela de lista. Fica sempre no mesmo lugar, em cima, com a ação
// principal primeiro. O que sobra à direita é lugar de informação, não de ação.
// A ficha não usa a barra: as ações dela ficam no cabeçalho, ao lado do nome do registro.
import type * as React from "react";

type Props = {
  rotulo?: string;
  // Informação à direita da barra: contagem, selo, situação.
  ladoDireito?: React.ReactNode;
  children: React.ReactNode;
};

export function Barra({ rotulo = "Ações", ladoDireito, children }: Props) {
  return (
    <div className="tw:flex tw:shrink-0 tw:items-center tw:gap-2">
      <div role="group" aria-label={rotulo} className="tw:flex tw:items-center tw:gap-1.5">
        {children}
      </div>
      {ladoDireito && <div className="tw:ml-auto tw:flex tw:items-center tw:gap-2 tw:text-muted">{ladoDireito}</div>}
    </div>
  );
}
