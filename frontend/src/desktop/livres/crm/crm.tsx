// A bancada do C.R.M. antigo (crm001): as seções que o perfil libera, cada uma com a lista
// já migrada. Ticket 01: Orçamentos e Pedidos. Ticket 02: Clientes, recentes e painel.
// O servidor é backend/prog/crm/crm.
import { useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { Abas } from "../../componentes/Abas";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Carregando } from "../../componentes/Carregando";
import { Vazio } from "../../componentes/Vazio";
import { cx } from "../../classes";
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

const Recente = z.object({
  id: z.string(),
  rotulo: z.string(),
});

const Bancada = z.object({
  abas: z.array(Aba),
  recentes: z.optional(z.array(Recente)),
});

const Painel = z.object({
  id: z.string(),
  cadastro: z.object({
    razao: z.string(),
    fantasia: z.string(),
    endereco: z.string(),
    bairro: z.string(),
    cidade: z.string(),
    documento: z.string(),
    ie: z.string(),
    telefone: z.string(),
    contato: z.string(),
    email: z.string(),
    vendedor: z.string(),
  }),
  financeiro: z.object({
    limite: z.string(),
    ultimaCompra: z.string(),
    maiorCompra: z.string(),
    maiorAtraso: z.string(),
    aberto: z.string(),
    atrasado: z.string(),
  }),
  observacoes: z.object({
    comercial: z.string(),
    financeiro: z.string(),
  }),
});

function hospedeDaLista(hospede: Hospede | undefined): Hospede | undefined {
  if (hospede === undefined) return undefined;
  return { ...hospede, abrirDocumento: undefined };
}

function ListasDoCliente({
  cliente,
  abas,
  hospede,
  aVista,
}: {
  cliente: string;
  abas: { id: string; rotulo: string; rota: string }[];
  hospede: Hospede | undefined;
  aVista: boolean;
}) {
  const listas = abas.filter((aba) => aba.id === "orcamentos" || aba.id === "pedidos");
  const [atual, setAtual] = React.useState(listas[0]?.id ?? "");
  if (listas.length === 0) return null;
  return (
    <Abas
      rotulo="Listas do cliente"
      plana
      valor={atual}
      aoMudar={setAtual}
      manterMontadas
      abas={listas.map((aba) => ({
        id: aba.id,
        rotulo: aba.rotulo,
        conteudo: (
          <TelaDeLista
            fonte={fonteHttp(aba.rota)}
            hospede={hospede}
            filtroInicial={{ T003_D024_Id: cliente, T005_D024_Id: cliente }}
            tomarFoco={false}
            naFaixa
            aVista={aVista && aba.id === atual}
          />
        ),
      }))}
    />
  );
}

function CampoDoPainel({ rotulo, valor, numero = false }: { rotulo: string; valor: string; numero?: boolean }) {
  return (
    <div className="tw:min-w-0">
      <p className="tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">{rotulo}</p>
      <p className={cx("tw:truncate tw:text-cromado", numero && "tw:tabular-nums tw:text-right")}>{valor === "" ? "—" : valor}</p>
    </div>
  );
}

export default function Crm({ fonte, hospede, tomarFoco = true }: PropsDaTelaLivre) {
  const consultar = fonte.consultar;
  const comando = fonte.comando;
  const guardado = useQueryClient();
  const bancada = useQuery({
    queryKey: [fonte.id, "bancada"],
    queryFn: () => {
      if (!consultar) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("bancada", {}, Bancada);
    },
  });
  const abas = bancada.data?.abas ?? [];
  const recentes = bancada.data?.recentes ?? [];
  const [atual, setAtual] = React.useState("");
  const [cliente, setCliente] = React.useState("");
  const [aviso, setAviso] = React.useState("");
  React.useEffect(() => {
    const primeira = abas[0];
    if (primeira !== undefined && !abas.some((aba) => aba.id === atual) && !recentes.some((aba) => aba.id === atual)) {
      setAtual(primeira.id);
    }
  }, [abas, atual, recentes]);
  const daLista = hospedeDaLista(hospede);
  const painel = useQuery({
    queryKey: [fonte.id, "painel", cliente],
    queryFn: () => {
      if (!consultar) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("painel", { cliente }, Painel);
    },
    enabled: cliente !== "",
  });

  async function abrirCliente(chave: string) {
    if (!comando) return;
    setAviso("");
    const abriu = await comando("abrir", chave, { cliente: chave });
    if (!abriu.ok) {
      setAviso(abriu.geral ?? "Não foi possível abrir o cliente.");
      return;
    }
    setCliente(chave);
    setAtual(chave);
    await guardado.invalidateQueries({ queryKey: [fonte.id, "bancada"] });
  }

  async function fecharCliente(chave: string) {
    if (!comando) return;
    await comando("fechar", chave, { cliente: chave });
    if (cliente === chave) {
      setCliente("");
      setAtual(abas[0]?.id ?? "");
    }
    await guardado.invalidateQueries({ queryKey: [fonte.id, "bancada"] });
  }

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
  if (abas.length === 0 && recentes.length === 0) {
    return (
      <div data-fx-react="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper">
        <Vazio titulo="Nenhuma seção do C.R.M. está liberada neste perfil." />
      </div>
    );
  }

  const secoes = [
    ...abas.map((aba) => ({
      id: aba.id,
      rotulo: aba.rotulo,
      conteudo:
        aba.id === "clientes" ? (
          <TelaDeLista
            fonte={fonteHttp(aba.rota)}
            hospede={daLista}
            tomarFoco={tomarFoco && aba.id === atual}
            naFaixa
            aVista={aba.id === atual}
            aoAbrir={(chave) => void abrirCliente(chave)}
          />
        ) : (
          <TelaDeLista
            fonte={fonteHttp(aba.rota)}
            hospede={daLista}
            tomarFoco={tomarFoco && aba.id === atual}
            naFaixa
            aVista={aba.id === atual}
          />
        ),
    })),
    ...recentes.map((aba) => ({
      id: aba.id,
      rotulo: aba.rotulo,
      conteudo: (
        <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
          <div className="tw:flex tw:items-center tw:justify-between tw:border-b tw:border-line tw:px-2.5 tw:py-1">
            <p className="tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Painel</p>
            <Botao variante="comando" onClick={() => void fecharCliente(aba.id)}>
              Fechar
            </Botao>
          </div>
          {painel.isPending && cliente === aba.id ? <Carregando /> : null}
          {painel.error && cliente === aba.id ? <Aviso tom="erro">{mensagemDe(painel.error)}</Aviso> : null}
          {painel.data && cliente === aba.id ? (
            <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
              <div className="tw:grid tw:grid-cols-4 tw:gap-2 tw:border-b tw:border-line tw:p-2.5">
                <CampoDoPainel rotulo="Razão social" valor={painel.data.cadastro.razao} />
                <CampoDoPainel rotulo="Fantasia" valor={painel.data.cadastro.fantasia} />
                <CampoDoPainel rotulo="Documento" valor={painel.data.cadastro.documento} />
                <CampoDoPainel rotulo="IE" valor={painel.data.cadastro.ie} />
                <CampoDoPainel rotulo="Endereço" valor={painel.data.cadastro.endereco} />
                <CampoDoPainel rotulo="Bairro" valor={painel.data.cadastro.bairro} />
                <CampoDoPainel rotulo="Cidade" valor={painel.data.cadastro.cidade} />
                <CampoDoPainel rotulo="Telefone" valor={painel.data.cadastro.telefone} />
                <CampoDoPainel rotulo="Contato" valor={painel.data.cadastro.contato} />
                <CampoDoPainel rotulo="Vendedor" valor={painel.data.cadastro.vendedor} />
                <CampoDoPainel rotulo="E-mail" valor={painel.data.cadastro.email} />
                <CampoDoPainel rotulo="Limite" valor={painel.data.financeiro.limite} numero />
                <CampoDoPainel rotulo="Última compra" valor={painel.data.financeiro.ultimaCompra} />
                <CampoDoPainel rotulo="Maior compra" valor={painel.data.financeiro.maiorCompra} numero />
                <CampoDoPainel rotulo="Maior atraso" valor={painel.data.financeiro.maiorAtraso} numero />
                <CampoDoPainel rotulo="Em aberto" valor={painel.data.financeiro.aberto} numero />
                <CampoDoPainel rotulo="Atrasado" valor={painel.data.financeiro.atrasado} numero />
              </div>
              <div className="tw:grid tw:grid-cols-2 tw:gap-2 tw:border-b tw:border-line tw:p-2.5">
                <CampoDoPainel rotulo="Observação comercial" valor={painel.data.observacoes.comercial} />
                <CampoDoPainel rotulo="Observação financeira" valor={painel.data.observacoes.financeiro} />
              </div>
              <ListasDoCliente
                cliente={aba.id}
                abas={abas}
                hospede={daLista}
                aVista={aba.id === atual}
              />
            </div>
          ) : null}
        </div>
      ),
    })),
  ];

  return (
    <div data-fx-react="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper">
      {aviso !== "" ? <Aviso tom="atencao">{aviso}</Aviso> : null}
      <Abas rotulo="C.R.M." plana valor={atual} aoMudar={(id) => {
        setAtual(id);
        if (recentes.some((aba) => aba.id === id)) setCliente(id);
      }} manterMontadas abas={secoes} />
    </div>
  );
}
