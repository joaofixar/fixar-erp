// Abas dentro de uma tela ou janela: uma parada do Tab, setas entre as abas.
import { Tabs, TabsList, TabsPanel, TabsTab } from "@ui-sdk/react/tabs";
import type * as React from "react";

export type Aba = { id: string; rotulo: string; conteudo: React.ReactNode; desabilitada?: boolean };

type Props = {
  rotulo: string;
  abas: Aba[];
  inicial?: string;
};

export function Abas({ rotulo, abas, inicial }: Props) {
  return (
    <Tabs defaultValue={inicial ?? abas[0]?.id} className="tw:flex tw:min-h-0 tw:flex-col">
      <TabsList aria-label={rotulo} className="tw:flex tw:shrink-0 tw:gap-0.5 tw:border-b tw:border-line">
        {abas.map((aba) => (
          <TabsTab
            key={aba.id}
            value={aba.id}
            disabled={aba.desabilitada}
            className="tw:-mb-px tw:h-(--fx-aba) tw:rounded-t-md tw:border tw:border-transparent tw:px-3 tw:text-passo tw:text-muted tw:outline-none tw:hover:text-ink tw:focus-visible:shadow-foco tw:data-disabled:opacity-55 tw:data-selected:border-line tw:data-selected:border-b-paper tw:data-selected:bg-paper tw:data-selected:font-semibold tw:data-selected:text-ink"
          >
            {aba.rotulo}
          </TabsTab>
        ))}
      </TabsList>
      {abas.map((aba) => (
        <TabsPanel key={aba.id} value={aba.id} className="tw:min-h-0 tw:flex-1 tw:pt-3 tw:outline-none">
          {aba.conteudo}
        </TabsPanel>
      ))}
    </Tabs>
  );
}
