// Abas dentro de uma tela ou janela: uma parada do Tab, setas entre as abas. A aba aberta
// leva o sublinhado da cor de acento.
//
// Num formulário as abas são seções dele: os campos das abas de trás continuam na página e
// vão no mesmo envio. A aba com erro mostra quantos.
//
// Abas entrega a lista e os painéis juntos. Quem precisa da lista num lugar e dos painéis em
// outro (a ficha põe a lista no cabeçalho) monta com GrupoDeAbas, ListaDeAbas e PainelDeAba.
import { Tabs, TabsList, TabsPanel, TabsTab } from "@ui-sdk/react/tabs";
import type * as React from "react";
import { cx } from "../classes";

export type RotuloDaAba = {
  id: string;
  rotulo: string;
  desabilitada?: boolean;
  // Quantos campos da aba estão com erro.
  erros?: number;
};

export type Aba = RotuloDaAba & { conteudo: React.ReactNode };

type PropsDoGrupo = {
  inicial?: string;
  // Com valor, quem escolhe a aba é quem usa o componente.
  valor?: string;
  aoMudar?: (id: string) => void;
  className?: string;
  children: React.ReactNode;
};

/** O que liga uma lista de abas aos painéis dela. Os dois ficam dentro, em qualquer lugar. */
export function GrupoDeAbas({ inicial, valor, aoMudar, className, children }: PropsDoGrupo) {
  return (
    <Tabs
      value={valor}
      defaultValue={valor === undefined ? inicial : undefined}
      onValueChange={(id) => typeof id === "string" && aoMudar?.(id)}
      className={className}
    >
      {children}
    </Tabs>
  );
}

const ABA =
  "tw:-mb-px tw:h-(--fx-aba) tw:border-b-2 tw:border-transparent tw:text-passo tw:text-muted tw:outline-none tw:hover:text-ink " +
  "tw:focus-visible:shadow-foco tw:data-disabled:opacity-55 tw:data-selected:border-accent tw:data-selected:font-semibold tw:data-selected:text-ink";

export function ListaDeAbas({ rotulo, abas, className }: { rotulo: string; abas: RotuloDaAba[]; className?: string }) {
  return (
    <TabsList aria-label={rotulo} className={cx("tw:flex tw:shrink-0 tw:gap-5", className)}>
      {abas.map((aba) => (
        <TabsTab key={aba.id} value={aba.id} disabled={aba.desabilitada} className={ABA}>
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
  );
}

type PropsDoPainel = {
  id: string;
  // A aba de trás fica na página, escondida.
  manterMontada?: boolean;
  className?: string;
  children: React.ReactNode;
};

export function PainelDeAba({ id, manterMontada, className, children }: PropsDoPainel) {
  return (
    <TabsPanel value={id} keepMounted={manterMontada} className={cx("tw:outline-none", className)}>
      {children}
    </TabsPanel>
  );
}

type Props = {
  rotulo: string;
  abas: Aba[];
  inicial?: string;
  valor?: string;
  aoMudar?: (id: string) => void;
  // As abas de trás ficam na página, escondidas.
  manterMontadas?: boolean;
  // As abas da bancada (ADR 0052): a faixa de ponta a ponta e o conteúdo sem folga. maiusculas é a
  // do painel inferior (MOVIMENTOS (4)).
  plana?: boolean;
  maiusculas?: boolean;
};

export function Abas({ rotulo, abas, inicial, valor, aoMudar, manterMontadas, plana = false, maiusculas = false }: Props) {
  return (
    <GrupoDeAbas valor={valor} inicial={inicial ?? abas[0]?.id} aoMudar={aoMudar} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
      <ListaDeAbas
        rotulo={rotulo}
        abas={abas}
        className={cx(
          "tw:border-b tw:border-line",
          // Plana, a faixa não quebra o nome da aba: rola de lado quando não cabe (o S.R.M. com o inspetor aberto).
          plana && "tw:gap-4 tw:px-2.5 tw:overflow-x-auto tw:[&_[role=tab]]:shrink-0 tw:[&_[role=tab]]:whitespace-nowrap",
          // O tamanho e a caixa vão no próprio role="tab": o ui-sdk fixa o texto dele.
          maiusculas && "tw:[&_[role=tab]]:text-cromado-rotulo tw:[&_[role=tab]]:uppercase tw:[&_[role=tab]]:tracking-wide",
        )}
      />
      {abas.map((aba) => (
        <PainelDeAba
          key={aba.id}
          id={aba.id}
          manterMontada={manterMontadas}
          // A folga dos lados é do anel de foco, que a rolagem cortaria.
          className={plana ? "tw:min-h-0 tw:flex-1 tw:overflow-auto" : "tw:-mx-1 tw:min-h-0 tw:flex-1 tw:overflow-auto tw:px-1 tw:pt-3 tw:pb-1"}
        >
          {aba.conteudo}
        </PainelDeAba>
      ))}
    </GrupoDeAbas>
  );
}
