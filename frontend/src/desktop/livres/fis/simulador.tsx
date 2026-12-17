// Simulador fiscal: "por que esse imposto?". A pessoa monta um item (cliente, produto, CFOP,
// documento, data e valor) e vê cada imposto com a trilha de onde veio cada número: qual tabela,
// qual coluna, qual regra mandou. Roda sobre o cálculo de hoje e não grava nada (fase 0 do motor
// fiscal, docs/adr/0068). O servidor é backend/prog/fis/simulador.
import { useQuery } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Campo, Entrada } from "../../componentes/Campo";
import { Carregando } from "../../componentes/Carregando";
import { Data } from "../../componentes/Data";
import { Escolha } from "../../componentes/Escolha";
import { Procura } from "../../componentes/Procura";
import { Vazio } from "../../componentes/Vazio";
import { Opcoes, mensagemDe } from "../../tela/contrato";
import type { PropsDaTelaLivre } from "../registro";

const Linha = z.object({
  imposto: z.string(),
  cst: z.string(),
  base: z.string(),
  aliquota: z.string(),
  valor: z.string(),
  porque: z.array(z.string()),
  rotuloAliquota: z.string(),
});

const Resultado = z.object({
  cfop: z.string(),
  resumo: z.object({
    uf: z.string(),
    contribuinte: z.string(),
    regime: z.string(),
    ncm: z.string(),
    origem: z.string(),
    documento: z.string(),
    data: z.string(),
    valor: z.string(),
  }),
  linhas: z.array(Linha),
  total: z.string(),
});
type Resultado = z.infer<typeof Resultado>;

const DOCUMENTOS = [
  { valor: "6", rotulo: "NF-e" },
  { valor: "8", rotulo: "NFC-e" },
  { valor: "1", rotulo: "Pedido comum" },
  { valor: "3", rotulo: "Sem nota" },
];

// Destino da mercadoria (Cabecalho::DESTINOS): entra nas regras de CFOP como no orçamento.
const DESTINOS = [
  { valor: "1", rotulo: "1 · Industrialização" },
  { valor: "2", rotulo: "2 · Revenda" },
  { valor: "3", rotulo: "3 · Consumo" },
  { valor: "4", rotulo: "4 · Especial" },
  { valor: "5", rotulo: "5 · Bonificação" },
  { valor: "6", rotulo: "6 · Troca" },
  { valor: "7", rotulo: "7 · Demonstração" },
  { valor: "8", rotulo: "8 · Consignação" },
  { valor: "9", rotulo: "9 · Venda futura" },
  { valor: "10", rotulo: "10 · Venda conta e ordem" },
  { valor: "11", rotulo: "11 · Venda pró-emprego" },
  { valor: "12", rotulo: "12 · Remessa para conserto" },
  { valor: "13", rotulo: "13 · Remessa para industrialização" },
  { valor: "14", rotulo: "14 · Outras saídas" },
  { valor: "15", rotulo: "15 · Amostra" },
  { valor: "16", rotulo: "16 · Doação" },
  { valor: "17", rotulo: "17 · Venda de ativo imobilizado" },
  { valor: "18", rotulo: "18 · Transferência entre empresas" },
  { valor: "19", rotulo: "19 · Remessa triangular" },
  { valor: "20", rotulo: "20 · Remessa venda futura" },
  { valor: "21", rotulo: "21 · Pró-emprego consumo" },
  { valor: "22", rotulo: "22 · Pró-emprego sem destaque" },
  { valor: "23", rotulo: "23 · Conta e ordem (transformação)" },
  { valor: "24", rotulo: "24 · Sucata" },
  { valor: "25", rotulo: "25 · Drawback" },
  { valor: "26", rotulo: "26 · REIDI" },
  { valor: "27", rotulo: "27 · Material publicitário" },
];

const ORIGENS = [
  { valor: "0", rotulo: "0 · Nacional" },
  { valor: "1", rotulo: "1 · Importação direta" },
  { valor: "2", rotulo: "2 · Importada no mercado interno" },
  { valor: "3", rotulo: "3 · Nacional, importado > 40%" },
  { valor: "5", rotulo: "5 · Nacional, importado ≤ 40%" },
  { valor: "8", rotulo: "8 · Nacional, importado > 70%" },
];

const CONTRIBUINTE: Record<string, string> = { "1": "contribuinte", "2": "isento", "9": "não contribuinte" };

type Cenario = Record<string, string>;

function Rotulo({ children }: { children: React.ReactNode }) {
  return <h2 className="tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">{children}</h2>;
}

function Resumo({ resultado }: { resultado: Resultado }) {
  const r = resultado.resumo;
  const itens: [string, string][] = [
    ["UF de destino", r.uf || "—"],
    ["Cliente", CONTRIBUINTE[r.contribuinte] ?? (r.contribuinte || "—")],
    ["CRT do cliente", r.regime || "—"],
    ["NCM", r.ncm || "—"],
    ["Origem", r.origem || "—"],
    ["Documento", r.documento],
    ["Data", r.data],
    ["Valor do item", r.valor],
    ["Total com IPI", resultado.total],
  ];
  return (
    <dl className="tw:grid tw:grid-cols-[auto_1fr] tw:gap-x-3 tw:gap-y-0.5">
      {itens.map(([rotulo, valor]) => (
        <React.Fragment key={rotulo}>
          <dt className="tw:text-muted">{rotulo}</dt>
          <dd className="tw:tabular-nums">{valor}</dd>
        </React.Fragment>
      ))}
    </dl>
  );
}

function Tabela({ resultado }: { resultado: Resultado }) {
  return (
    <table data-fx-simulacao="" className="tw:w-full tw:border-collapse">
      <thead>
        <tr className="tw:border-b tw:border-line tw:bg-header tw:text-left">
          <th className="tw:px-2 tw:py-1 tw:font-medium">Imposto</th>
          <th className="tw:px-2 tw:py-1 tw:font-medium">CST</th>
          <th className="tw:px-2 tw:py-1 tw:text-right tw:font-medium">Base</th>
          <th className="tw:px-2 tw:py-1 tw:text-right tw:font-medium">Alíquota</th>
          <th className="tw:px-2 tw:py-1 tw:text-right tw:font-medium">Valor</th>
          <th className="tw:px-2 tw:py-1 tw:font-medium">Por quê</th>
        </tr>
      </thead>
      <tbody>
        {resultado.linhas.map((linha) => (
          <tr key={linha.imposto} data-fx-imposto={linha.imposto} className="tw:border-b tw:border-line tw:align-top">
            <th scope="row" className="tw:px-2 tw:py-1 tw:text-left tw:font-semibold">
              {linha.imposto}
            </th>
            <td className="tw:px-2 tw:py-1 tw:tabular-nums">{linha.cst || "—"}</td>
            <td className="tw:px-2 tw:py-1 tw:text-right tw:tabular-nums">{linha.base || "—"}</td>
            <td className="tw:px-2 tw:py-1 tw:text-right tw:tabular-nums">
              {linha.aliquota ? linha.aliquota + (linha.rotuloAliquota ? " " + linha.rotuloAliquota : "") : "—"}
            </td>
            <td className="tw:px-2 tw:py-1 tw:text-right tw:tabular-nums">{linha.valor || "—"}</td>
            <td className="tw:px-2 tw:py-1">
              {linha.porque.length === 0 ? (
                <span className="tw:text-muted">—</span>
              ) : (
                <ol className="tw:list-decimal tw:pl-4">
                  {linha.porque.map((passo, i) => (
                    <li key={i}>{passo}</li>
                  ))}
                </ol>
              )}
            </td>
          </tr>
        ))}
      </tbody>
    </table>
  );
}

export default function Simulador({ fonte }: PropsDaTelaLivre) {
  const consultar = fonte.consultar;
  const [cenario, setCenario] = React.useState<Cenario | null>(null);
  const [data, setData] = React.useState("");
  const [escolhas, setEscolhas] = React.useState<Cenario>({ documento: "6" });

  const faixas = useQuery({
    queryKey: [fonte.id, "faixas"],
    queryFn: () => {
      if (!consultar) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("faixas", {}, Opcoes);
    },
  });
  const simulacao = useQuery({
    queryKey: [fonte.id, "simular", cenario],
    queryFn: () => {
      if (!consultar || cenario === null) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("simular", cenario, Resultado);
    },
    enabled: cenario !== null,
    retry: false,
  });

  async function buscar(nome: string, texto: string): Promise<{ valor: string; rotulo: string }[]> {
    if (!consultar || texto.trim() === "") return [];
    try {
      return (await consultar(nome, { q: texto }, Opcoes)).opcoes;
    } catch {
      return [];
    }
  }

  function escolher(nome: string, valor: string) {
    setEscolhas((antes) => ({ ...antes, [nome]: valor }));
  }

  function simular(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    const valores: Cenario = { ...escolhas };
    for (const [nome, valor] of new FormData(evento.currentTarget)) {
      if (typeof valor === "string" && valor.trim() !== "") valores[nome] = valor.trim();
    }
    if (data !== "") valores["data"] = data;
    setCenario(valores);
  }

  const pronto = (escolhas["cliente"] ?? "") !== "" && (escolhas["produto"] ?? "") !== "";

  return (
    <div data-fx-react="" data-fx-simulador="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:gap-2 tw:bg-paper tw:p-3">
      <form
        onSubmit={simular}
        aria-label="Cenário"
        className="tw:grid tw:shrink-0 tw:grid-cols-[minmax(0,2fr)_minmax(0,2fr)_minmax(0,2fr)] tw:items-end tw:gap-x-3 tw:gap-y-2 tw:rounded-md tw:border tw:border-line tw:bg-header tw:px-2.5 tw:py-2"
      >
        <Campo nome="cliente" rotulo="Cliente">
          <Procura
            opcoes={[]}
            aoBuscar={(texto) => buscar("clientes", texto)}
            aoMudar={(valor) => escolher("cliente", valor)}
            placeholder="Nome do cliente"
            semResultado="Nenhum cliente casou."
          />
        </Campo>
        <Campo nome="produto" rotulo="Produto">
          <Procura
            opcoes={[]}
            aoBuscar={(texto) => buscar("produtos", texto)}
            aoMudar={(valor) => escolher("produto", valor)}
            placeholder="Código ou descrição"
            semResultado="Nenhum produto casou."
          />
        </Campo>
        <Campo nome="cfop" rotulo="CFOP (vazio = pelas regras)">
          <Procura
            opcoes={[]}
            aoBuscar={(texto) => buscar("cfops", texto)}
            aoMudar={(valor) => escolher("cfop", valor)}
            placeholder="Código ou descrição"
            semResultado="Nenhum CFOP casou."
          />
        </Campo>
        <div className="tw:col-span-3 tw:flex tw:flex-wrap tw:items-end tw:gap-x-3 tw:gap-y-2">
          <Campo nome="documento" rotulo="Documento" className="tw:w-36">
            <Escolha opcoes={DOCUMENTOS} defaultValue="6" aoMudar={(valor) => escolher("documento", valor)} />
          </Campo>
          <Campo nome="data" rotulo="Data" className="tw:w-36">
            <Data valor="" aoMudar={setData} />
          </Campo>
          <Campo nome="valor" rotulo="Valor do item" className="tw:w-32">
            <Entrada name="valor" numero defaultValue="1000,00" />
          </Campo>
          <Campo nome="destino" rotulo="Destino (vazio = do cliente)" className="tw:w-56">
            <Escolha opcoes={DESTINOS} placeholder="Do cliente" aoMudar={(valor) => escolher("destino", valor)} />
          </Campo>
          <Campo nome="origem" rotulo="Origem (vazio = do produto)" className="tw:w-64">
            <Escolha opcoes={ORIGENS} placeholder="Do produto" aoMudar={(valor) => escolher("origem", valor)} />
          </Campo>
          <Campo nome="faixa" rotulo="Faixa do Simples" className="tw:w-64">
            <Escolha
              opcoes={faixas.data?.opcoes ?? []}
              placeholder="A da empresa"
              aoMudar={(valor) => escolher("faixa", valor)}
            />
          </Campo>
          <div className="tw:ml-auto">
            <Botao type="submit" variante="primario" disabled={!pronto} motivo="Escolha o cliente e o produto.">
              Simular
            </Botao>
          </div>
        </div>
      </form>

      <div className="tw:flex tw:min-h-0 tw:flex-1 tw:gap-3">
        <section aria-label="Impostos" className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-1.5 tw:overflow-auto">
          <Rotulo>Impostos e por quê</Rotulo>
          {cenario === null ? (
            <Vazio
              titulo="Monte um item para simular"
              texto="Escolha cliente e produto. O CFOP sai das regras se ficar vazio. Nada é gravado."
            />
          ) : simulacao.error ? (
            <Aviso tom="erro">{mensagemDe(simulacao.error)}</Aviso>
          ) : simulacao.data ? (
            <Tabela resultado={simulacao.data} />
          ) : (
            <Carregando />
          )}
        </section>
        <aside aria-label="Resumo" className="tw:flex tw:w-72 tw:shrink-0 tw:flex-col tw:gap-1.5 tw:overflow-auto tw:border-l tw:border-line tw:pl-3">
          <Rotulo>Cenário</Rotulo>
          {simulacao.data ? (
            <Resumo resultado={simulacao.data} />
          ) : (
            <p className="tw:text-muted">O resumo do cenário aparece depois de simular.</p>
          )}
          <p className="tw:mt-2 tw:text-muted">
            Os valores são de conferência: base cheia do item, sem frete, seguro nem desconto. A nota calcula do mesmo
            jeito, com os totais do documento.
          </p>
        </aside>
      </div>
    </div>
  );
}
