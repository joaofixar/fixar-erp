// A bancada do C.R.M. antigo (crm001): as seções que o perfil libera, cada uma com a lista
// já migrada. Ticket 01: Orçamentos e Pedidos. Ticket 02: Clientes, recentes e painel.
// Ticket 03: Catálogo, Resumo e Tabela Preço.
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
import { JanelaLivre } from "../../tela/JanelaLivre";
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

const Par = z.object({ quantidade: z.string(), valor: z.string() });

const Resumo = z.object({
  amplo: z.boolean(),
  pedidos: z.object({
    ativos: Par,
    pendentes: Par,
    aprovados: Par,
    negados: Par,
    analiseComercial: Par,
    analiseFinanceiro: Par,
    imprimir: Par,
    separando: Par,
    conferindo: Par,
    gerarNf: Par,
    aguardandoColeta: Par,
    vencidos: Par,
  }),
  clientes: z.object({
    cadastrados: z.string(),
    ativos: z.string(),
    inativos: z.string(),
  }),
  mes: z.object({
    vendas: Par,
    orcamentos: Par,
  }),
  cancelados: z.array(z.object({ motivo: z.string(), quantidade: z.string(), valor: z.string() })),
  ativosPorCliente: z.array(z.object({ id: z.string(), nome: z.string(), pedidos: z.string(), total: z.string() })),
  diario: z.optional(z.array(z.object({
    data: z.string(),
    clientes: z.string(),
    orcamentos: Par,
    pedidos: Par,
    notas: Par,
  }))),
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

const STATUS_DO_PEDIDO: { id: keyof z.infer<typeof Resumo>["pedidos"]; rotulo: string }[] = [
  { id: "pendentes", rotulo: "Pendentes" },
  { id: "aprovados", rotulo: "Aprovados" },
  { id: "negados", rotulo: "Negados" },
  { id: "analiseComercial", rotulo: "Análise comercial" },
  { id: "analiseFinanceiro", rotulo: "Análise financeiro" },
  { id: "imprimir", rotulo: "Imprimir" },
  { id: "separando", rotulo: "Separando" },
  { id: "conferindo", rotulo: "Conferindo" },
  { id: "gerarNf", rotulo: "Gerar NF" },
  { id: "ativos", rotulo: "Ativos" },
  { id: "aguardandoColeta", rotulo: "Aguardando coleta" },
  { id: "vencidos", rotulo: "Vencidos" },
];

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

function AbaDoResumo({ fonte, aVista }: { fonte: PropsDaTelaLivre["fonte"]; aVista: boolean }) {
  const consultar = fonte.consultar;
  const resumo = useQuery({
    queryKey: [fonte.id, "resumo"],
    queryFn: () => {
      if (!consultar) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("resumo", {}, Resumo);
    },
    enabled: aVista,
  });
  if (resumo.isPending) return <Carregando />;
  if (resumo.error) return <Aviso tom="erro">{mensagemDe(resumo.error)}</Aviso>;
  if (!resumo.data) return null;
  const dados = resumo.data;
  return (
    <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-auto">
      <p className="tw:border-b tw:border-line tw:px-2.5 tw:py-1 tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Pedidos ativos</p>
      <TabelaDoResumo
        cabeca={["Status", "Qtde", "Valor R$"]}
        numeros={[1, 2]}
        linhas={STATUS_DO_PEDIDO.map((status) => [status.rotulo, dados.pedidos[status.id].quantidade, dados.pedidos[status.id].valor])}
      />
      <p className="tw:border-b tw:border-line tw:px-2.5 tw:py-1 tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Clientes</p>
      <TabelaDoResumo
        cabeca={["Descrição", "Qtde"]}
        numeros={[1]}
        linhas={[
          ["Ativos", dados.clientes.ativos],
          ["Inativos", dados.clientes.inativos],
          ["Cadastrados", dados.clientes.cadastrados],
        ]}
      />
      <p className="tw:border-b tw:border-line tw:px-2.5 tw:py-1 tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Mês</p>
      <TabelaDoResumo
        cabeca={["Descrição", "Qtde", "Valor R$"]}
        numeros={[1, 2]}
        linhas={[
          ["Vendas", dados.mes.vendas.quantidade, dados.mes.vendas.valor],
          ["Orçamentos", dados.mes.orcamentos.quantidade, dados.mes.orcamentos.valor],
        ]}
      />
      <p className="tw:border-b tw:border-line tw:px-2.5 tw:py-1 tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Orçamentos cancelados</p>
      <TabelaDoResumo
        cabeca={["Motivo", "Qtde", "Valor R$"]}
        numeros={[1, 2]}
        linhas={dados.cancelados.map((linha) => [linha.motivo === "" ? "—" : linha.motivo, linha.quantidade, linha.valor])}
      />
      <p className="tw:border-b tw:border-line tw:px-2.5 tw:py-1 tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Pedidos pendentes por cliente</p>
      <TabelaDoResumo
        cabeca={["Código", "Cliente", "Pedidos", "Total"]}
        numeros={[0, 2, 3]}
        linhas={dados.ativosPorCliente.map((linha) => [linha.id, linha.nome, linha.pedidos, linha.total])}
      />
      {dados.amplo && dados.diario ? (
        <>
          <p className="tw:border-b tw:border-line tw:px-2.5 tw:py-1 tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Resumo diário</p>
          <TabelaDoResumo
            cabeca={["Data", "Clientes", "Orçamentos", "Total orç.", "Pedidos", "Total ped.", "Notas", "Total notas"]}
            numeros={[1, 2, 3, 4, 5, 6, 7]}
            linhas={dados.diario.map((linha) => [
              linha.data,
              linha.clientes,
              linha.orcamentos.quantidade,
              linha.orcamentos.valor,
              linha.pedidos.quantidade,
              linha.pedidos.valor,
              linha.notas.quantidade,
              linha.notas.valor,
            ])}
          />
        </>
      ) : null}
    </div>
  );
}

function TabelaDoResumo({ cabeca, linhas, numeros }: { cabeca: string[]; linhas: string[][]; numeros: number[] }) {
  return (
    <table className="tw:w-full tw:border-b tw:border-line tw:text-cromado">
      <thead>
        <tr>
          {cabeca.map((coluna, indice) => (
            <th key={coluna} className={cx("tw:px-2.5 tw:py-1 tw:text-cromado-rotulo tw:font-normal tw:uppercase tw:tracking-wide tw:text-muted", numeros.includes(indice) ? "tw:text-right" : "tw:text-left")}>
              {coluna}
            </th>
          ))}
        </tr>
      </thead>
      <tbody>
        {linhas.length === 0 ? (
          <tr>
            <td className="tw:px-2.5 tw:py-1 tw:text-muted" colSpan={cabeca.length}>
              —
            </td>
          </tr>
        ) : (
          linhas.map((linha, indice) => (
            <tr key={indice} className="tw:border-t tw:border-grid-line">
              {linha.map((celula, coluna) => (
                <td key={coluna} className={cx("tw:px-2.5 tw:py-1", numeros.includes(coluna) && "tw:tabular-nums tw:text-right")}>
                  {celula === "" ? "—" : celula}
                </td>
              ))}
            </tr>
          ))
        )}
      </tbody>
    </table>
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
  const [tabela, setTabela] = React.useState("");
  const [orcamento, setOrcamento] = React.useState<{ chave: string; titulo: string } | null>(null);
  React.useEffect(() => {
    const primeira = abas[0];
    if (primeira !== undefined && !abas.some((aba) => aba.id === atual) && !recentes.some((aba) => aba.id === atual)) {
      setAtual(primeira.id);
    }
  }, [abas, atual, recentes]);
  const daLista = hospedeDaLista(hospede);
  const daCatalogo: Hospede | undefined = daLista === undefined ? undefined : {
    ...daLista,
    abrirFicha: (chave, titulo, rota) => {
      if (rota === "/fx/crm/orcamentos/") {
        setOrcamento({ chave, titulo });
        return;
      }
      daLista.abrirFicha(chave, titulo, rota);
    },
  };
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
        aba.id === "resumo" ? (
          <AbaDoResumo fonte={fonte} aVista={aba.id === atual} />
        ) : aba.id === "clientes" ? (
          <TelaDeLista
            fonte={fonteHttp(aba.rota)}
            hospede={daLista}
            tomarFoco={tomarFoco && aba.id === atual}
            naFaixa
            aVista={aba.id === atual}
            aoAbrir={(chave) => void abrirCliente(chave)}
          />
        ) : aba.id === "catalogo" ? (
          <TelaDeLista
            fonte={fonteHttp(aba.rota)}
            hospede={daCatalogo}
            tomarFoco={tomarFoco && aba.id === atual}
            naFaixa
            aVista={aba.id === atual}
          />
        ) : aba.id === "precos" ? (
          tabela === "" ? (
            <TelaDeLista
              fonte={fonteHttp(aba.rota)}
              hospede={daLista}
              tomarFoco={tomarFoco && aba.id === atual}
              naFaixa
              aVista={aba.id === atual}
              aoAbrir={(chave) => setTabela(chave)}
            />
          ) : (
            <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
              <div className="tw:flex tw:items-center tw:justify-between tw:border-b tw:border-line tw:px-2.5 tw:py-1">
                <p className="tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Preços do cliente</p>
                <Botao variante="comando" onClick={() => setTabela("")}>
                  Tabelas
                </Botao>
              </div>
              <TelaDeLista
                fonte={fonteHttp("/fx/crm/itenspreco/")}
                hospede={daLista}
                filtroInicial={{ D160_D161_Id: tabela }}
                tomarFoco={tomarFoco && aba.id === atual}
                naFaixa
                aVista={aba.id === atual}
              />
            </div>
          )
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
        if (id !== "precos") setTabela("");
      }} manterMontadas abas={secoes} />
      {orcamento ? (
        <JanelaLivre
          rota="/fx/crm/orcamentos/"
          fonte={fonteHttp("/fx/crm/orcamentos/")}
          chave={orcamento.chave}
          aba=""
          titulo={orcamento.titulo}
          aoFechar={() => setOrcamento(null)}
        />
      ) : null}
    </div>
  );
}
