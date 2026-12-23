// A bancada do C.R.M. antigo (crm001): as seções que o perfil libera, cada uma com a lista
// já migrada. Ticket 01: Orçamentos e Pedidos. O servidor é backend/prog/crm/crm.
import { useQuery } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { Abas } from "../../componentes/Abas";
import { Aviso } from "../../componentes/Aviso";
import { Carregando } from "../../componentes/Carregando";
import { Vazio } from "../../componentes/Vazio";
import { fonteHttp } from "../../tela/http";
import { TelaDeLista } from "../../tela/TelaDeLista";
import { mensagemDe } from "../../tela/contrato";
import type { Hospede } from "../../tela/hospede";
import type { PropsDaTelaLivre } from "../registro";

const Aba = z.object({
  id: z.string(),
  rotulo: z.string(),
  rota: z.string(),
});

const Bancada = z.object({
  abas: z.array(Aba),
});

// A lista da seção abre o documento na própria janela livre, não na rota da bancada.
function hospedeDaLista(hospede: Hospede | undefined): Hospede | undefined {
  if (hospede === undefined) return undefined;
  return { ...hospede, abrirDocumento: undefined };
}

export default function Crm({ fonte, hospede, tomarFoco = true }: PropsDaTelaLivre) {
  const consultar = fonte.consultar;
  const bancada = useQuery({
    queryKey: [fonte.id, "bancada"],
    queryFn: () => {
      if (!consultar) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("bancada", {}, Bancada);
    },
  });
  const abas = bancada.data?.abas ?? [];
  const [atual, setAtual] = React.useState("");
  React.useEffect(() => {
    const primeira = abas[0];
    if (primeira !== undefined && !abas.some((aba) => aba.id === atual)) setAtual(primeira.id);
  }, [abas, atual]);
  const daLista = hospedeDaLista(hospede);

  if (bancada.isPending) {
    return (
      <div data-fx-react="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper">
        <Carregando />
      </div>
    );
  }
  if (bancada.error) {
    return (
      <div data-fx-react="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper">
        <Aviso tom="erro">{mensagemDe(bancada.error)}</Aviso>
      </div>
    );
  }
  if (abas.length === 0) {
    return (
      <div data-fx-react="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper">
        <Vazio titulo="Nenhuma seção do C.R.M. está liberada neste perfil." />
      </div>
    );
  }

  return (
    <div data-fx-react="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper">
      <Abas
        rotulo="C.R.M."
        plana
        valor={atual}
        aoMudar={setAtual}
        manterMontadas
        abas={abas.map((aba) => ({
          id: aba.id,
          rotulo: aba.rotulo,
          conteudo: (
            <TelaDeLista
              fonte={fonteHttp(aba.rota)}
              hospede={daLista}
              tomarFoco={tomarFoco && aba.id === atual}
              naFaixa
              aVista={aba.id === atual}
            />
          ),
        }))}
      />
    </div>
  );
}
