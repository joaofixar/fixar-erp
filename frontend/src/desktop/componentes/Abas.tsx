// Abas dentro de uma tela ou janela: uma parada do Tab, setas entre as abas.
//
// Num formulário as abas são seções dele: os campos das abas de trás continuam na página e
// vão no mesmo envio. A aba com erro mostra quantos.
import { Tabs, TabsList, TabsPanel, TabsTab } from "@ui-sdk/react/tabs";
import type * as React from "react";

export type Aba = {
  id: string;
  rotulo: string;
  conteudo: React.ReactNode;
  desabilitada?: boolean;
  // Quantos campos da aba estão com erro.
  erros?: number;
};

type Props = {
  rotulo: string;
  abas: Aba[];
  inicial?: string;
  // Com valor, quem escolhe a aba é quem usa o componente.
  valor?: string;
  aoMudar?: (id: string) => void;
  // As abas de trás ficam na página, escondidas.
  manterMontadas?: boolean;
};

export function Abas({ rotulo, abas, inicial, valor, aoMudar, manterMontadas }: Props) {
  return (
    <Tabs
      value={valor}
      defaultValue={valor === undefined ? (inicial ?? abas[0]?.id) : undefined}
      onValueChange={(id) => typeof id === "string" && aoMudar?.(id)}
      className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col"
    >
      <TabsList aria-label={rotulo} className="tw:flex tw:shrink-0 tw:gap-0.5 tw:border-b tw:border-line">
        {abas.map((aba) => (
          <TabsTab
            key={aba.id}
            value={aba.id}
            disabled={aba.desabilitada}
            className="tw:-mb-px tw:h-(--fx-aba) tw:rounded-t-md tw:border tw:border-transparent tw:px-3 tw:text-passo tw:text-muted tw:outline-none tw:hover:text-ink tw:focus-visible:shadow-foco tw:data-disabled:opacity-55 tw:data-selected:border-line tw:data-selected:border-b-paper tw:data-selected:bg-paper tw:data-selected:font-semibold tw:data-selected:text-ink"
          >
            {aba.rotulo}
            {aba.erros ? (
              <span
                aria-label={aba.erros === 1 ? "1 campo com erro" : aba.erros + " campos com erro"}
                className="tw:ml-1.5 tw:rounded-sm tw:bg-danger-soft tw:px-1 tw:text-cromado-rotulo tw:font-semibold tw:text-danger tw:tabular-nums"
              >
                {aba.erros}
              </span>
            ) : null}
          </TabsTab>
        ))}
      </TabsList>
      {abas.map((aba) => (
        <TabsPanel
          key={aba.id}
          value={aba.id}
          keepMounted={manterMontadas}
          // A folga dos lados é do anel de foco, que a rolagem cortaria.
          className="tw:-mx-1 tw:min-h-0 tw:flex-1 tw:overflow-auto tw:px-1 tw:pt-3 tw:pb-1 tw:outline-none"
        >
          {aba.conteudo}
        </TabsPanel>
      ))}
    </Tabs>
  );
}
