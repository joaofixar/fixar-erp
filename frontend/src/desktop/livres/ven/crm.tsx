// A janela livre do C.R.M. (docs/adr/0019): a lista é a padrão (backend/prog/ven/crm), e só o
// corpo da janela do orçamento e do pedido é desenho próprio, no traço da variante B do
// protótipo de referência (novo-erp/resources/js/prototype/documento, "Painel lateral"): o
// cabeçalho em cima, os itens no centro e o painel à direita com os badges de situação e de
// aprovação, a alçada, os totais, as parcelas gravadas, os documentos ligados e o histórico.
// O vínculo empilha outra janela. Sem gravar/gerar/aprovar no documento (o mostruário), os
// botões ficam visíveis e desabilitados. Com a permissão do servidor, a janela grava.
import { useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { ATALHOS } from "../../atalhos";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Campo, Entrada } from "../../componentes/Campo";
import { Escolha } from "../../componentes/Escolha";
import { Grade, type ColunaDaGrade } from "../../componentes/Grade";
import { Janela } from "../../componentes/Janela";
import { Tecla } from "../../componentes/Tecla";
import { Vazio } from "../../componentes/Vazio";
import { GUARDADO, Opcoes, mensagemDe, type Fonte, type Gravacao } from "../../tela/contrato";
import type { PropsDaJanelaLivre } from "../registro";

const Vinculo = z.object({ tipo: z.enum(["orcamento", "pedido"]), id: z.string(), rotulo: z.string() });

const Documento = z.object({
  tipo: z.enum(["orcamento", "pedido"]),
  id: z.string(),
  titulo: z.string(),
  emissao: z.string(),
  cliente: z.string(),
  clienteId: z.optional(z.string()),
  documentoCliente: z.string(),
  cfop: z.string(),
  ordemCompra: z.string(),
  prazoEntrega: z.string(),
  observacao: z.string(),
  listaPreco: z.string(),
  forma: z.string(),
  validade: z.string(),
  condicoes: z.array(z.string()),
  parcelas: z.array(z.object({ numero: z.string(), prazo: z.string(), vencimento: z.string(), valor: z.string() })),
  prazoMedio: z.string(),
  totais: z.object({
    tabela: z.string(),
    desconto: z.string(),
    descontoPercentual: z.string(),
    produtos: z.string(),
    frete: z.string(),
    total: z.string(),
  }),
  status: z.string(),
  alcada: z.string(),
  // O eixo de aprovação (Não exige, Exige aprovação, Aguardando, Aprovada, Negada). Vazio quando a base ainda não o conhece.
  aprovacao: z.string(),
  anexos: z.number(),
  arquivos: z.optional(
    z.array(
      z.object({
        id: z.string(),
        descricao: z.string(),
        nome: z.string(),
        quem: z.string(),
        quando: z.string(),
        somenteLeitura: z.boolean(),
      }),
    ),
  ),
  gravar: z.optional(z.object({ permitido: z.boolean(), motivo: z.optional(z.string()) })),
  editarItens: z.optional(z.object({ permitido: z.boolean(), motivo: z.optional(z.string()) })),
  gerar: z.optional(z.object({ permitido: z.boolean(), motivo: z.optional(z.string()) })),
  aprovar: z.optional(z.object({ permitido: z.boolean(), motivo: z.optional(z.string()) })),
  historico: z.array(z.object({ quando: z.string(), quem: z.string(), texto: z.string() })),
  vendedor: z.string(),
  precoBruto: z.boolean(),
  vinculos: z.array(Vinculo),
  itens: z.array(
    z.object({
      id: z.string(),
      item: z.string(),
      codigo: z.string(),
      produto: z.string(),
      marca: z.string(),
      estoque: z.string(),
      oc: z.string(),
      op: z.string(),
      unidade: z.string(),
      quantidade: z.string(),
      precoTabela: z.string(),
      desconto: z.string(),
      precoVenda: z.string(),
      total: z.string(),
    }),
  ),
});
type Documento = z.infer<typeof Documento>;

type Tipo = "orcamento" | "pedido";
type Aberto = { tipo: Tipo; id: string };

// O mesmo motivo do Incluir da lista (backend/prog/ven/crm/Regras.php): a ação aparece, e não grava.
const AINDA_NAO_GRAVA = "A inclusão e a edição ainda não estão no desktop novo.";

// Marca, OC, OP e Estoque são as da grade de itens (ven001/grid.php:351, 358 e 382; ven002/grid.php:316, 323, 324 e 329).
// A OP só existe na grade do pedido. Com preço bruto, os rótulos de preço são os da grade (ven001/grid.php:408-411).
function colunasDoItem(documento: Documento): ColunaDaGrade[] {
  const direita = { alinhar: "direita" as const, estreita: true };
  const precos: ColunaDaGrade[] = documento.precoBruto
    ? [
        { id: "precoTabela", rotulo: "Tabela", ...direita },
        { id: "desconto", rotulo: "% Desc", ...direita },
        { id: "precoVenda", rotulo: "Preço", ...direita },
        { id: "total", rotulo: "Total", ...direita },
      ]
    : [
        { id: "precoTabela", rotulo: "Preço tabela", ...direita },
        { id: "desconto", rotulo: "Desc. %", ...direita },
        { id: "precoVenda", rotulo: "Preço venda", ...direita },
        { id: "total", rotulo: "Total", ...direita },
      ];
  const meio: ColunaDaGrade[] = [
    { id: "marca", rotulo: "Marca", estreita: true },
    { id: "oc", rotulo: "OC", ...direita },
    ...(documento.tipo === "pedido" ? [{ id: "op", rotulo: "OP", ...direita }] : []),
    { id: "estoque", rotulo: "Estoque", ...direita },
  ];
  return [
    { id: "item", rotulo: "It", estreita: true },
    { id: "codigo", rotulo: "Código", estreita: true },
    { id: "produto", rotulo: "Produto" },
    ...meio,
    { id: "unidade", rotulo: "Un", estreita: true },
    { id: "quantidade", rotulo: "Qtde", ...direita },
    ...precos,
  ];
}

function celulasDoItem(documento: Documento, item: Documento["itens"][number]): string[] {
  const meio = documento.tipo === "pedido" ? [item.marca, item.oc, item.op, item.estoque] : [item.marca, item.oc, item.estoque];
  return [item.item, item.codigo, item.produto, ...meio, item.unidade, item.quantidade, item.precoTabela, item.desconto, item.precoVenda, item.total];
}

// A cor da bolinha da etiqueta de status (os rótulos do campoStatus,
// ven001/grid_func-callback.php:49-72). O status do pedido é texto livre da T005 e fica neutro.
function corDoStatus(documento: Documento): string {
  if (documento.tipo !== "orcamento") return "tw:text-muted";
  if (documento.status === "Negado") return "tw:text-danger";
  if (documento.status === "Vencido" || documento.status === "Cancelado") return "tw:text-atencao";
  return "tw:text-accent";
}

// A cor da bolinha do eixo de aprovação, no critério da variante B.
function corDaAprovacao(aprovacao: string): string {
  if (aprovacao === "Aprovada") return "tw:text-success";
  if (aprovacao === "Negada") return "tw:text-danger";
  if (aprovacao === "Exige aprovação" || aprovacao === "Aguardando") return "tw:text-atencao";
  return "tw:text-muted";
}

function Etiqueta({ cor, children }: { cor: string; children: React.ReactNode }) {
  return (
    <span className="tw:inline-flex tw:items-center tw:gap-1.5 tw:rounded-full tw:border tw:border-line tw:bg-paper tw:px-2 tw:py-0.5">
      <span aria-hidden className={cor}>
        ●
      </span>
      {children}
    </span>
  );
}

// Um campo do documento, em leitura: o mesmo rótulo e controle do formulário, sem editar.
function Leitura({ rotulo, valor, span }: { rotulo: string; valor: string; span: string }) {
  return (
    <Campo nome={rotulo} rotulo={rotulo} className={span}>
      <Entrada readOnly value={valor} />
    </Campo>
  );
}

// O cabeçalho do documento, no arranjo largo da variante B: duas linhas de 12 colunas.
function Condicao({ documento }: { documento: Documento }) {
  if (documento.condicoes.length === 0) {
    return <Leitura rotulo="Condição de pagamento" valor="Não há condição para este valor." span="tw:col-span-4" />;
  }
  return (
    <Campo nome="Condição de pagamento" rotulo="Condição de pagamento" className="tw:col-span-4" desabilitado>
      <Escolha
        disabled
        opcoes={documento.condicoes.map((condicao) => ({ valor: condicao, rotulo: condicao }))}
        placeholder="Escolha a condição"
      />
    </Campo>
  );
}

function Cabecalho({ documento }: { documento: Documento }) {
  return (
    <div className="tw:grid tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5">
      <Leitura rotulo="Cliente" valor={documento.cliente} span="tw:col-span-5" />
      <Leitura rotulo="Lista de preço" valor={documento.listaPreco} span="tw:col-span-2" />
      <Leitura rotulo="Vendedor" valor={documento.vendedor} span="tw:col-span-3" />
      <Leitura rotulo="Emissão" valor={documento.emissao} span="tw:col-span-2" />
      <Condicao documento={documento} />
      <Leitura rotulo="Forma de pagamento" valor={documento.forma} span="tw:col-span-3" />
      <Leitura rotulo="Validade" valor={documento.validade} span="tw:col-span-2" />
      <Leitura rotulo="Frete" valor={documento.totais.frete} span="tw:col-span-1" />
      <Leitura rotulo="CNPJ/CPF" valor={documento.documentoCliente} span="tw:col-span-2" />
      <Leitura rotulo="CFOP" valor={documento.cfop} span="tw:col-span-2" />
      <Leitura rotulo="Ordem de compra" valor={documento.ordemCompra} span="tw:col-span-3" />
      <Leitura rotulo="Prazo de entrega" valor={documento.prazoEntrega} span="tw:col-span-2" />
      <Leitura rotulo="Observação" valor={documento.observacao} span="tw:col-span-5" />
    </div>
  );
}

type ItemRascunho = { id: string; produto: string; texto: string; quantidade: string; desconto: string; preco: string };

const ITEM_VAZIO: ItemRascunho = { id: "", produto: "", texto: "", quantidade: "", desconto: "", preco: "" };

function totalDoItem(quantidade: string, preco: string): string {
  const q = Number(quantidade.replace(/\./g, "").replace(",", "."));
  const p = Number(preco.replace(/\./g, "").replace(",", "."));
  if (!Number.isFinite(q) || !Number.isFinite(p) || quantidade === "" || preco === "") return "—";
  return (Math.round(q * p * 100) / 100).toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// A linha de inserir produto. Sem permissão de gravar, fica visível e desabilitada.
function EntradaDeItem({
  editavel,
  motivo,
  item,
  aoMudar,
  aoEnviar,
  produtoRef,
  opcoes,
  aoProcurar,
}: {
  editavel: boolean;
  motivo: string;
  item: ItemRascunho;
  aoMudar: (item: ItemRascunho) => void;
  aoEnviar: () => void;
  produtoRef: React.RefObject<HTMLDivElement | null>;
  opcoes: { valor: string; rotulo: string }[];
  aoProcurar: (texto: string) => void;
}) {
  if (!editavel) {
    return (
      <div className="tw:rounded-md tw:border tw:border-line tw:bg-header tw:p-2">
        <div className="tw:grid tw:grid-cols-[minmax(0,1fr)_96px_80px_112px_112px_auto] tw:items-end tw:gap-2">
          <Campo nome="Produto" rotulo="Produto" desabilitado>
            <Entrada disabled placeholder="Código ou descrição" />
          </Campo>
          <Campo nome="Quantidade" rotulo="Quantidade" desabilitado>
            <Entrada disabled />
          </Campo>
          <Campo nome="Desc" rotulo="Desc. %" desabilitado>
            <Entrada disabled />
          </Campo>
          <Campo nome="Preço venda" rotulo="Preço venda" desabilitado>
            <Entrada disabled />
          </Campo>
          <Campo nome="Total do item" rotulo="Total" desabilitado>
            <Entrada disabled value="—" />
          </Campo>
          <Botao disabled motivo={motivo}>
            Incluir
          </Botao>
        </div>
      </div>
    );
  }
  return (
    <form
      className="tw:rounded-md tw:border tw:border-line tw:bg-header tw:p-2"
      onSubmit={(evento) => {
        evento.preventDefault();
        aoEnviar();
      }}
    >
      <div className="tw:grid tw:grid-cols-[minmax(0,1fr)_96px_80px_112px_112px_auto] tw:items-end tw:gap-2">
        <div ref={produtoRef}>
          <Campo nome="Produto" rotulo="Produto">
            <Entrada
              value={item.texto}
              placeholder="Código ou descrição"
              onChange={(evento) => {
                aoMudar({ ...item, texto: evento.target.value, produto: "" });
                aoProcurar(evento.target.value);
              }}
            />
          </Campo>
        </div>
        <Campo nome="Quantidade" rotulo="Quantidade">
          <Entrada value={item.quantidade} onChange={(evento) => aoMudar({ ...item, quantidade: evento.target.value })} />
        </Campo>
        <Campo nome="Desc" rotulo="Desc. %">
          <Entrada value={item.desconto} onChange={(evento) => aoMudar({ ...item, desconto: evento.target.value })} />
        </Campo>
        <Campo nome="Preço venda" rotulo="Preço venda">
          <Entrada value={item.preco} onChange={(evento) => aoMudar({ ...item, preco: evento.target.value })} />
        </Campo>
        <Campo nome="Total do item" rotulo="Total">
          <Entrada readOnly value={totalDoItem(item.quantidade, item.preco)} />
        </Campo>
        <Botao type="submit">{item.id ? "Alterar" : "Incluir"}</Botao>
      </div>
      {opcoes.length > 0 && item.produto === "" && (
        <div className="tw:mt-1 tw:flex tw:flex-col tw:items-start">
          {opcoes.map((opcao) => (
            <Botao
              key={opcao.valor}
              type="button"
              onClick={() => {
                aoMudar({ ...item, produto: opcao.valor, texto: opcao.rotulo });
                aoProcurar("");
              }}
            >
              {opcao.rotulo}
            </Botao>
          ))}
        </div>
      )}
    </form>
  );
}

// Uma seção do painel lateral, com o título pequeno da variante B.
function Secao({ titulo, children }: { titulo: string; children: React.ReactNode }) {
  return (
    <section aria-label={titulo} className="tw:flex tw:flex-col tw:gap-1.5">
      <h3 className="tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">{titulo}</h3>
      {children}
    </section>
  );
}

// Os totais gravados do documento, em coluna como na variante B.
function Totais({ totais }: { totais: Documento["totais"] }) {
  const linha = (rotulo: string, valor: string) => (
    <div className="tw:flex tw:items-baseline tw:justify-between tw:gap-2">
      <dt className="tw:text-muted">{rotulo}</dt>
      <dd className="tw:tabular-nums">{valor || "—"}</dd>
    </div>
  );
  const desconto = totais.descontoPercentual ? totais.desconto + " (" + totais.descontoPercentual + "%)" : totais.desconto;
  return (
    <dl className="tw:flex tw:flex-col tw:gap-1">
      {linha("Tabela", totais.tabela)}
      {linha("Desconto", desconto)}
      {linha("Produtos", totais.produtos)}
      {linha("Frete", totais.frete)}
      <div className="tw:my-0.5 tw:border-t tw:border-line" />
      <div className="tw:flex tw:items-baseline tw:justify-between tw:gap-2 tw:font-semibold">
        <dt>Total</dt>
        <dd className="tw:tabular-nums">{totais.total || "—"}</dd>
      </div>
    </dl>
  );
}

// O painel lateral da variante B: badges, alçada, totais, documentos ligados e o histórico.
function Painel({
  documento,
  aoAbrir,
  aoParcela,
}: {
  documento: Documento;
  aoAbrir: (tipo: Tipo, id: string) => void;
  aoParcela?: (numero: string, campos: Record<string, string>) => void;
}) {
  const dentro = documento.aprovacao === "Não exige";
  const nota = documento.alcada !== "";
  const eventos = documento.historico;
  return (
    <aside
      aria-label="Resumo do documento"
      className="tw:flex tw:w-75 tw:shrink-0 tw:flex-col tw:gap-4 tw:self-start tw:rounded-lg tw:border tw:border-line tw:bg-header tw:p-2.5"
    >
      <div className="tw:flex tw:flex-wrap tw:items-center tw:gap-1.5">
        <Etiqueta cor={corDoStatus(documento)}>{documento.status || "—"}</Etiqueta>
        {documento.aprovacao !== "" && (
          <Etiqueta cor={corDaAprovacao(documento.aprovacao)}>Aprovação: {documento.aprovacao}</Etiqueta>
        )}
      </div>
      {(dentro || nota) && (
        <Secao titulo="Alçada">
          {dentro && <p className="tw:text-success">Dentro da Alçada.</p>}
          {nota && <p className="tw:text-danger">{documento.alcada}</p>}
        </Secao>
      )}
      <Secao titulo="Totais">
        <Totais totais={documento.totais} />
      </Secao>
      <Secao titulo={documento.prazoMedio ? "Parcelas · prazo médio " + documento.prazoMedio + " dias" : "Parcelas"}>
        {documento.parcelas.length === 0 ? (
          <p className="tw:text-muted">Nenhuma parcela gravada.</p>
        ) : (
          <table className="tw:w-full">
            <thead>
              <tr className="tw:text-muted">
                <th className="tw:text-left tw:font-medium">#</th>
                <th className="tw:text-right tw:font-medium">Prazo</th>
                <th className="tw:text-right tw:font-medium">Vencimento</th>
                <th className="tw:text-right tw:font-medium">Valor</th>
              </tr>
            </thead>
            <tbody>
              {documento.parcelas.map((parcela) => (
                <tr key={parcela.numero}>
                  <td>{parcela.numero}</td>
                  <td className="tw:text-right tw:tabular-nums">
                    {aoParcela ? (
                      <Entrada
                        numero
                        defaultValue={parcela.prazo}
                        aria-label={"Prazo da parcela " + parcela.numero}
                        onBlur={(evento) => {
                          if (evento.target.value !== parcela.prazo) aoParcela(parcela.numero, { prazo: evento.target.value });
                        }}
                      />
                    ) : (
                      parcela.prazo
                    )}
                  </td>
                  <td className="tw:text-right tw:tabular-nums">
                    {aoParcela ? (
                      <Entrada
                        defaultValue={parcela.vencimento}
                        aria-label={"Vencimento da parcela " + parcela.numero}
                        onBlur={(evento) => {
                          if (evento.target.value !== parcela.vencimento) aoParcela(parcela.numero, { vencimento: evento.target.value });
                        }}
                      />
                    ) : (
                      parcela.vencimento
                    )}
                  </td>
                  <td className="tw:text-right tw:tabular-nums">
                    {aoParcela ? (
                      <Entrada
                        key={parcela.numero + parcela.valor}
                        numero
                        defaultValue={parcela.valor}
                        aria-label={"Valor da parcela " + parcela.numero}
                        onBlur={(evento) => {
                          if (evento.target.value !== parcela.valor) aoParcela(parcela.numero, { valor: evento.target.value });
                        }}
                      />
                    ) : (
                      parcela.valor
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </Secao>
      <Secao titulo="Documentos ligados">
        {documento.vinculos.length === 0 ? (
          <p className="tw:text-muted">{documento.tipo === "orcamento" ? "Nenhum Pedido gerado." : "Sem Orçamento de origem."}</p>
        ) : (
          <div className="tw:flex tw:flex-col tw:items-start tw:gap-1">
            {documento.vinculos.map((vinculo) => (
              <Botao key={vinculo.tipo + vinculo.id} onClick={() => aoAbrir(vinculo.tipo, vinculo.id)}>
                {vinculo.rotulo}
              </Botao>
            ))}
          </div>
        )}
      </Secao>
      <Secao titulo="Histórico">
        {eventos.length === 0 ? (
          <p className="tw:text-muted">Nada registrado ainda.</p>
        ) : (
          <ol className="tw:flex tw:list-none tw:flex-col tw:gap-1.5 tw:p-0">
            {eventos.map((evento) => (
              <li key={evento.quando + evento.quem + evento.texto}>
                <div>{evento.texto}</div>
                <div className="tw:text-cromado-rotulo tw:text-muted">
                  {evento.quando} · {evento.quem}
                </div>
              </li>
            ))}
          </ol>
        )}
      </Secao>
    </aside>
  );
}

// Ajuda da grade de itens da variante B. As teclas ainda não editam: a grade é só leitura.
function AjudaDosItens({ quantidade }: { quantidade: number }) {
  const conta = quantidade === 1 ? "1 item" : quantidade + " itens";
  return (
    <div className="tw:flex tw:h-6 tw:shrink-0 tw:items-center tw:gap-3 tw:text-cromado-rotulo tw:text-muted">
      <span>
        <Tecla atalho="Enter" /> altera a linha
      </span>
      <span>
        <Tecla atalho="Del" /> remove
      </span>
      <span>
        <Tecla atalho="Ins" /> novo item
      </span>
      <span className="tw:ms-auto">{conta}</span>
    </div>
  );
}

type Campos = {
  clienteId: string;
  cliente: string;
  condicao: string;
  condicaoInicial: string;
  forma: string;
  validade: string;
  frete: string;
  cfop: string;
  ordemCompra: string;
  prazoEntrega: string;
  observacao: string;
};

function condicaoAtual(documento: Documento): string {
  const junta = documento.parcelas.map((parcela) => parcela.prazo).join("/");
  if (documento.condicoes.includes(junta)) return junta;
  if (documento.parcelas.length === 0 && documento.condicoes.some((condicao) => condicao.toLowerCase() === "a combinar")) {
    return documento.condicoes.find((condicao) => condicao.toLowerCase() === "a combinar") ?? "";
  }
  return "";
}

function camposDe(documento: Documento): Campos {
  const condicao = condicaoAtual(documento);
  return {
    clienteId: documento.clienteId ?? "",
    cliente: documento.cliente,
    condicao,
    condicaoInicial: condicao,
    forma: documento.forma,
    validade: documento.validade,
    frete: documento.totais.frete,
    cfop: documento.cfop,
    ordemCompra: documento.ordemCompra,
    prazoEntrega: documento.prazoEntrega,
    observacao: documento.observacao,
  };
}

function textoDo(resultado: Gravacao): string {
  if (resultado.ok) return "";
  if (resultado.geral) return resultado.geral;
  return Object.values(resultado.erros ?? {}).filter(Boolean).join(" ");
}

function chaveDaLinha(alvo: EventTarget | null): string {
  if (!(alvo instanceof HTMLElement)) return "";
  const id = alvo.closest("tr")?.id ?? "";
  const marca = id.indexOf("l:");
  return marca < 0 ? "" : id.slice(marca + 2);
}

function JanelaDoDocumento({
  aberto,
  fonte,
  aoFechar,
  aoAbrir,
  aoTrocar,
}: {
  aberto: Aberto;
  fonte: Fonte;
  aoFechar: () => void;
  aoAbrir: (tipo: Tipo, id: string) => void;
  aoTrocar: (id: string) => void;
}) {
  const consultar = fonte.consultar;
  const guardado = useQueryClient();
  const documento = useQuery({
    queryKey: [fonte.id, "documento", aberto.tipo, aberto.id],
    queryFn: () => {
      if (!consultar) throw new Error("A tela não sabe consultar o servidor.");
      if (aberto.id === "") return consultar("novo", {}, Documento);
      return consultar("documento", { tipo: aberto.tipo, id: aberto.id }, Documento);
    },
  });
  const dados = documento.data;
  const editavel = dados?.gravar?.permitido === true;
  const editavelItens = dados?.editarItens?.permitido === true;
  const motivoGravar = dados?.gravar?.motivo ?? AINDA_NAO_GRAVA;
  const motivoItens = dados?.editarItens?.motivo ?? motivoGravar;
  const [campos, setCampos] = React.useState<Campos | null>(null);
  const [base, setBase] = React.useState("");
  const chaveDoc = dados ? dados.tipo + ":" + dados.id : "";
  if (dados && base !== chaveDoc) {
    setBase(chaveDoc);
    setCampos(camposDe(dados));
  }
  const [item, setItem] = React.useState<ItemRascunho>(ITEM_VAZIO);
  const [opcoes, setOpcoes] = React.useState<{ valor: string; rotulo: string }[]>([]);
  const [clientes, setClientes] = React.useState<{ valor: string; rotulo: string }[]>([]);
  const [aviso, setAviso] = React.useState<{ tom: "erro" | "info"; texto: string }>({ tom: "erro", texto: "" });
  const [anexos, setAnexos] = React.useState(false);
  const [enviando, setEnviando] = React.useState(false);
  const produtoRef = React.useRef<HTMLDivElement>(null);
  const cabecalhoSujo = editavel && campos !== null && dados !== undefined && JSON.stringify(campos) !== JSON.stringify(camposDe(dados));
  const itemSujo = editavelItens && (item.texto !== "" || item.quantidade !== "" || item.preco !== "" || item.id !== "");
  const suja = cabecalhoSujo || itemSujo;

  async function comando(nome: string, dadosPost: Record<string, string>, chave = dados?.id ?? ""): Promise<string | null> {
    if (!fonte.comando) {
      setAviso({ tom: "erro", texto: "A tela não sabe gravar." });
      return null;
    }
    setEnviando(true);
    try {
      const resultado = await fonte.comando(nome, chave, dadosPost);
      const texto = textoDo(resultado);
      setAviso({ tom: "erro", texto });
      if (!resultado.ok) return null;
      void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
      if (chave !== "") await documento.refetch();
      return resultado.chave;
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
      return null;
    } finally {
      setEnviando(false);
    }
  }

  async function gravar() {
    if (!dados || !campos) return;
    const post: Record<string, string> = {
      tipo: dados.tipo,
      validade: campos.validade,
      frete: campos.frete,
      cfop: campos.cfop,
      ordemCompra: campos.ordemCompra,
      prazoEntrega: campos.prazoEntrega,
      observacao: campos.observacao,
    };
    if (campos.condicao !== campos.condicaoInicial) post.condicao = campos.condicao;
    if (dados.tipo === "orcamento") {
      post.cliente = campos.clienteId;
      post.forma = campos.forma;
    }
    const chaveNova = await comando("gravar", post);
    if (chaveNova === null) return;
    if (dados.id === "" && chaveNova !== "") aoTrocar(chaveNova);
    else setCampos({ ...campos, condicaoInicial: campos.condicao });
  }

  async function gerarPedido() {
    const id = await comando("gerar", {});
    if (id) aoAbrir("pedido", id);
  }

  async function enviarItem() {
    if (!dados || !editavelItens) return;
    const post: Record<string, string> = {
      tipo: dados.tipo,
      acao: item.id ? "alterar" : "incluir",
      produto: item.produto,
      quantidade: item.quantidade,
      desconto: item.desconto,
      preco: item.preco,
      descricao: item.texto,
    };
    if (item.id) post.item = item.id;
    if ((await comando("item", post)) !== null) setItem(ITEM_VAZIO);
  }

  async function removerItem(id: string) {
    if (!dados || !editavelItens || id === "") return;
    await comando("item", { tipo: dados.tipo, acao: "remover", item: id });
  }

  async function procurar(nome: string, texto: string, guardar: (opcoes: { valor: string; rotulo: string }[]) => void) {
    if (!consultar || texto.trim() === "") {
      guardar([]);
      return;
    }
    try {
      const resposta = await consultar(nome, { q: texto }, Opcoes);
      guardar(resposta.opcoes);
    } catch {
      guardar([]);
    }
  }

  const titulo = dados?.titulo ?? (aberto.id === "" ? "Novo orçamento" : (aberto.tipo === "pedido" ? "Pedido " : "Orçamento ") + aberto.id);
  const doServidor = dados?.arquivos !== undefined;
  return (
    <Janela
      aberta
      titulo={titulo}
      largura={1200}
      suja={suja}
      aoFechar={aoFechar}
      rodape={
        <>
          <Botao className="tw:mr-auto" disabled={!doServidor} motivo={doServidor ? undefined : AINDA_NAO_GRAVA} onClick={() => setAnexos((atual) => !atual)}>
            {"Anexos " + (dados?.anexos ?? 0)}
          </Botao>
          {dados?.aprovar && (
            <Botao disabled={!dados.aprovar.permitido || enviando} motivo={enviando ? "Enviando…" : dados.aprovar.motivo} onClick={() => void comando("aprovar", { tipo: "orcamento" })}>
              {enviando ? "Enviando…" : "Pedir aprovação"}
            </Botao>
          )}
          {aberto.tipo === "orcamento" && (
            <Botao
              disabled={dados?.gerar?.permitido !== true || enviando}
              motivo={enviando ? "Gerando o pedido…" : (dados?.gerar?.motivo ?? AINDA_NAO_GRAVA)}
              onClick={() => void gerarPedido()}
            >
              {enviando ? "Gerando o pedido…" : "Gerar Pedido"}
            </Botao>
          )}
          <Botao onClick={aoFechar}>Fechar</Botao>
          <Botao variante="primario" atalho={ATALHOS.gravar} disabled={!editavel || enviando} motivo={enviando ? "Gravando…" : editavel ? undefined : motivoGravar} onClick={() => void gravar()}>
            {enviando ? "Gravando…" : "Gravar"}
          </Botao>
        </>
      }
    >
      {documento.error ? (
        <Aviso tom="erro">{mensagemDe(documento.error)}</Aviso>
      ) : dados && campos ? (
        <Corpo
          documento={dados}
          aoAbrir={aoAbrir}
          editavel={editavel}
          editavelItens={editavelItens}
          motivo={motivoItens}
          campos={campos}
          aoCampos={setCampos}
          clientes={clientes}
          aoProcurarCliente={(texto) => void procurar("clientes", texto, setClientes)}
          aoEscolherCliente={(valor, rotulo) => {
            setCampos({ ...campos, clienteId: valor, cliente: rotulo });
            setClientes([]);
          }}
          item={item}
          aoItem={setItem}
          opcoes={opcoes}
          aoProcurarProduto={(texto) => void procurar("produtos", texto, setOpcoes)}
          aoEnviarItem={() => void enviarItem()}
          aoRemoverItem={(id) => void removerItem(id)}
          produtoRef={produtoRef}
          aviso={aviso}
          anexos={anexos}
          aoAnexo={(descricao, nome) => void comando("anexo", { tipo: dados.tipo, descricao, nome })}
          aoAbrirArquivo={async (id, tipo) => {
            if (!consultar) return;
            try {
              const arquivo = await consultar(
                "arquivo",
                tipo === "cliente" ? { origem: "cliente", id } : { tipo, id },
                z.object({ nome: z.string(), descricao: z.string() }),
              );
              setAviso({ tom: "info", texto: arquivo.descricao + " (" + arquivo.nome + ")" });
            } catch (erro) {
              setAviso({ tom: "erro", texto: mensagemDe(erro) });
            }
          }}
          aoParcela={editavel ? (numero, campos) => void comando("parcela", { tipo: dados.tipo, numero, ...campos }) : undefined}
        />
      ) : (
        <p role="status" className="tw:text-muted">
          Carregando…
        </p>
      )}
    </Janela>
  );
}

function Corpo({
  documento,
  aoAbrir,
  editavel,
  editavelItens,
  motivo,
  campos,
  aoCampos,
  clientes,
  aoProcurarCliente,
  aoEscolherCliente,
  item,
  aoItem,
  opcoes,
  aoProcurarProduto,
  aoEnviarItem,
  aoRemoverItem,
  produtoRef,
  aviso,
  anexos,
  aoAnexo,
  aoAbrirArquivo,
  aoParcela,
}: {
  documento: Documento;
  aoAbrir: (tipo: Tipo, id: string) => void;
  editavel: boolean;
  editavelItens: boolean;
  motivo: string;
  campos: Campos;
  aoCampos: (campos: Campos) => void;
  clientes: { valor: string; rotulo: string }[];
  aoProcurarCliente: (texto: string) => void;
  aoEscolherCliente: (valor: string, rotulo: string) => void;
  item: ItemRascunho;
  aoItem: (item: ItemRascunho) => void;
  opcoes: { valor: string; rotulo: string }[];
  aoProcurarProduto: (texto: string) => void;
  aoEnviarItem: () => void;
  aoRemoverItem: (id: string) => void;
  produtoRef: React.RefObject<HTMLDivElement | null>;
  aviso: { tom: "erro" | "info"; texto: string };
  anexos: boolean;
  aoAnexo: (descricao: string, nome: string) => void;
  aoAbrirArquivo: (id: string, tipo: string) => void;
  aoParcela?: (numero: string, campos: Record<string, string>) => void;
}) {
  const [novoAnexo, setNovoAnexo] = React.useState({ descricao: "", nome: "" });
  return (
    <div
      data-fx-documento={documento.tipo + "-" + (documento.id || "novo")}
      className="tw:flex tw:min-w-0 tw:flex-col tw:gap-3"
      onKeyDown={(evento) => {
        if (!editavelItens) return;
        if (evento.key === "Insert") {
          evento.preventDefault();
          produtoRef.current?.querySelector("input")?.focus();
        }
        if (evento.key === "Delete" && evento.target instanceof HTMLElement && evento.target.closest("table")) {
          const id = chaveDaLinha(evento.target);
          if (id !== "") {
            evento.preventDefault();
            aoRemoverItem(id);
          }
        }
      }}
    >
      {aviso.texto !== "" && <Aviso tom={aviso.tom}>{aviso.texto}</Aviso>}
      {anexos && (
        <section aria-label="Anexos" className="tw:flex tw:flex-col tw:gap-2 tw:rounded-md tw:border tw:border-line tw:p-2">
          {(documento.arquivos ?? []).length === 0 ? (
            <p className="tw:text-muted">Nenhum anexo.</p>
          ) : (
            <ul className="tw:flex tw:list-none tw:flex-col tw:gap-1 tw:p-0">
              {(documento.arquivos ?? []).map((arquivo) => (
                <li key={arquivo.id + arquivo.nome}>
                  <button
                    type="button"
                    className="tw:text-left"
                    onClick={() => aoAbrirArquivo(arquivo.id, arquivo.somenteLeitura ? "cliente" : documento.tipo)}
                  >
                    {arquivo.descricao || arquivo.nome}
                    {arquivo.somenteLeitura ? " (cliente)" : ""}
                    <span className="tw:text-muted"> · {arquivo.quem} · {arquivo.quando}</span>
                  </button>
                </li>
              ))}
            </ul>
          )}
          {editavel && (
            <form
              className="tw:flex tw:items-end tw:gap-2"
              onSubmit={(evento) => {
                evento.preventDefault();
                aoAnexo(novoAnexo.descricao, novoAnexo.nome);
                setNovoAnexo({ descricao: "", nome: "" });
              }}
            >
              <Campo nome="Descrição do anexo" rotulo="Descrição">
                <Entrada value={novoAnexo.descricao} onChange={(evento) => setNovoAnexo({ ...novoAnexo, descricao: evento.target.value })} />
              </Campo>
              <Campo nome="Arquivo" rotulo="Arquivo">
                <Entrada value={novoAnexo.nome} onChange={(evento) => setNovoAnexo({ ...novoAnexo, nome: evento.target.value })} />
              </Campo>
              <Botao type="submit">Incluir anexo</Botao>
            </form>
          )}
        </section>
      )}
      <div className="tw:flex tw:min-w-0 tw:gap-3">
        <div className="tw:flex tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-3">
          {editavel ? (
            <CabecalhoEditavel
              documento={documento}
              campos={campos}
              aoMudar={aoCampos}
              clientes={clientes}
              aoProcurarCliente={aoProcurarCliente}
              aoEscolherCliente={aoEscolherCliente}
            />
          ) : (
            <Cabecalho documento={documento} />
          )}
          <EntradaDeItem
            editavel={editavelItens}
            motivo={motivo}
            item={item}
            aoMudar={aoItem}
            aoEnviar={aoEnviarItem}
            produtoRef={produtoRef}
            opcoes={opcoes}
            aoProcurar={aoProcurarProduto}
          />
          <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-1">
            <Grade
              rotulo="Itens"
              colunas={colunasDoItem(documento)}
              linhas={documento.itens.map((linha) => ({
                chave: linha.id,
                celulas: celulasDoItem(documento, linha),
              }))}
              total={documento.itens.length}
              aoAbrir={
                editavelItens
                  ? (linha) => {
                      const achado = documento.itens.find((atual) => atual.id === linha.chave);
                      if (!achado) return;
                      aoItem({
                        id: achado.id,
                        produto: "",
                        texto: achado.produto,
                        quantidade: achado.quantidade,
                        desconto: achado.desconto,
                        preco: achado.precoVenda,
                      });
                    }
                  : undefined
              }
              vazio={<Vazio titulo="Nenhum item" />}
            />
            <AjudaDosItens quantidade={documento.itens.length} />
          </div>
        </div>
        <Painel documento={documento} aoAbrir={aoAbrir} aoParcela={aoParcela} />
      </div>
    </div>
  );
}

function CabecalhoEditavel({
  documento,
  campos,
  aoMudar,
  clientes,
  aoProcurarCliente,
  aoEscolherCliente,
}: {
  documento: Documento;
  campos: Campos;
  aoMudar: (campos: Campos) => void;
  clientes: { valor: string; rotulo: string }[];
  aoProcurarCliente: (texto: string) => void;
  aoEscolherCliente: (valor: string, rotulo: string) => void;
}) {
  const pedido = documento.tipo === "pedido";
  return (
    <div className="tw:grid tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5">
      <Campo nome="Cliente" rotulo="Cliente" className="tw:col-span-5">
        <Entrada
          value={campos.cliente}
          readOnly={pedido}
          onChange={(evento) => {
            aoMudar({ ...campos, cliente: evento.target.value, clienteId: "" });
            aoProcurarCliente(evento.target.value);
          }}
        />
      </Campo>
      {clientes.length > 0 && (
        <div className="tw:col-span-12 tw:flex tw:flex-col tw:items-start">
          {clientes.map((opcao) => (
            <Botao key={opcao.valor} type="button" onClick={() => aoEscolherCliente(opcao.valor, opcao.rotulo)}>
              {opcao.rotulo}
            </Botao>
          ))}
        </div>
      )}
      <Leitura rotulo="Lista de preço" valor={documento.listaPreco} span="tw:col-span-2" />
      <Leitura rotulo="Vendedor" valor={documento.vendedor} span="tw:col-span-3" />
      <Leitura rotulo="Emissão" valor={documento.emissao} span="tw:col-span-2" />
      {documento.condicoes.length === 0 ? (
        <Leitura rotulo="Condição de pagamento" valor="Não há condição para este valor." span="tw:col-span-4" />
      ) : (
        <Campo nome="Condição de pagamento" rotulo="Condição de pagamento" className="tw:col-span-4">
          <Escolha
            key={campos.condicaoInicial}
            opcoes={documento.condicoes.map((condicao) => ({ valor: condicao, rotulo: condicao }))}
            defaultValue={campos.condicao}
            placeholder="Escolha a condição"
            aoMudar={(valor) => aoMudar({ ...campos, condicao: valor })}
          />
        </Campo>
      )}
      {pedido ? (
        <Leitura rotulo="Forma de pagamento" valor={documento.forma} span="tw:col-span-3" />
      ) : (
        <Campo nome="Forma de pagamento" rotulo="Forma de pagamento" className="tw:col-span-3">
          <Entrada value={campos.forma} onChange={(evento) => aoMudar({ ...campos, forma: evento.target.value })} />
        </Campo>
      )}
      <Campo nome="Validade" rotulo="Validade" className="tw:col-span-2">
        <Entrada value={campos.validade} onChange={(evento) => aoMudar({ ...campos, validade: evento.target.value })} />
      </Campo>
      <Campo nome="Frete" rotulo="Frete" className="tw:col-span-1">
        <Entrada numero value={campos.frete} onChange={(evento) => aoMudar({ ...campos, frete: evento.target.value })} />
      </Campo>
      <Leitura rotulo="CNPJ/CPF" valor={documento.documentoCliente} span="tw:col-span-2" />
      <Campo nome="CFOP" rotulo="CFOP" className="tw:col-span-2">
        <Entrada value={campos.cfop} onChange={(evento) => aoMudar({ ...campos, cfop: evento.target.value })} />
      </Campo>
      <Campo nome="Ordem de compra" rotulo="Ordem de compra" className="tw:col-span-3">
        <Entrada value={campos.ordemCompra} onChange={(evento) => aoMudar({ ...campos, ordemCompra: evento.target.value })} />
      </Campo>
      <Campo nome="Prazo de entrega" rotulo="Prazo de entrega" className="tw:col-span-2">
        <Entrada value={campos.prazoEntrega} onChange={(evento) => aoMudar({ ...campos, prazoEntrega: evento.target.value })} />
      </Campo>
      <Campo nome="Observação" rotulo="Observação" className="tw:col-span-5">
        <Entrada value={campos.observacao} onChange={(evento) => aoMudar({ ...campos, observacao: evento.target.value })} />
      </Campo>
    </div>
  );
}

export default function JanelaDoCrm({ fonte, chave, aba, aoFechar }: PropsDaJanelaLivre) {
  // A pilha de documentos: a linha da lista abre o primeiro, e cada vínculo empilha outro.
  const [pilha, setPilha] = React.useState<Aberto[]>([{ tipo: aba === "pedidos" ? "pedido" : "orcamento", id: chave }]);

  function abrir(tipo: Tipo, id: string) {
    setPilha((atual) => {
      const topo = atual[atual.length - 1];
      return topo?.tipo === tipo && topo.id === id ? atual : [...atual, { tipo, id }];
    });
  }

  return (
    <>
      {pilha.map((aberto, indice) => (
        <JanelaDoDocumento
          key={indice + ":" + aberto.tipo + ":" + aberto.id}
          aberto={aberto}
          fonte={fonte}
          aoFechar={indice === 0 ? aoFechar : () => setPilha((atual) => atual.slice(0, indice))}
          aoAbrir={abrir}
          aoTrocar={(id) => setPilha((atual) => atual.map((item, i) => (i === indice ? { ...item, id } : item)))}
        />
      ))}
    </>
  );
}
