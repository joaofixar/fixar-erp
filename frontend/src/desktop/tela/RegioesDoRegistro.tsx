// O inspetor e o painel inferior de um registro aberto em aba (a ficha livre do perfil, da equipe,
// do usuário): as seções vão para o inspetor e as tabelas, uma aba cada, para o painel. Fora da
// bancada (sem hóspede com regiões), nada aparece. Leve de propósito: não puxa a lista.
import * as React from "react";
import { createPortal } from "react-dom";
import { Abas } from "../componentes/Abas";
import type { Inspetor } from "./contrato";
import type { Hospede } from "./hospede";
import { SecaoDoInspetor, TabelaDoPainel, useRegiao } from "./regiao";

type Props = {
  hospede?: Hospede;
  // O que o registro é ("Perfil · 59") e como se chama.
  rotulo: string;
  titulo: string;
  secoes: NonNullable<Inspetor["secoes"]>;
  tabelas: NonNullable<Inspetor["tabelas"]>;
  // O que vem antes das seções (as alterações pendentes da ficha).
  topo?: React.ReactNode;
};

export function RegioesDoRegistro({ hospede, rotulo, titulo, secoes, tabelas, topo }: Props) {
  const noDoInspetor = useRegiao(hospede, "inspetor", true);
  const noDoPainel = useRegiao(hospede, "painel", tabelas.length > 0);
  const [aba, setAba] = React.useState("");
  const visivel = tabelas.some((t) => t.id === aba) ? aba : (tabelas[0]?.id ?? "");
  return (
    <>
      {noDoInspetor
        ? createPortal(
            <div data-fx-inspetor-de={rotulo} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-auto">
              <div className="tw:flex tw:flex-col tw:gap-0.5 tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2">
                <p className="tw:m-0 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">{rotulo}</p>
                <p className="tw:m-0 tw:font-semibold tw:text-ink">{titulo}</p>
              </div>
              {topo}
              {secoes.map((secao) => (
                <SecaoDoInspetor key={secao.titulo} secao={secao} />
              ))}
            </div>,
            noDoInspetor,
          )
        : null}
      {noDoPainel && tabelas.length
        ? createPortal(
            <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
              <Abas
                plana
                maiusculas
                rotulo={"Ligados a " + titulo}
                valor={visivel}
                aoMudar={setAba}
                abas={tabelas.map((tabela) => ({ id: tabela.id, rotulo: tabela.titulo + " (" + tabela.linhas.length + ")", conteudo: <TabelaDoPainel tabela={tabela} /> }))}
              />
            </div>,
            noDoPainel,
          )
        : null}
    </>
  );
}
