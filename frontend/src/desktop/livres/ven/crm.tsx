// A janela livre do C.R.M. (docs/adr/0019): a lista é a padrão (backend/prog/ven/crm), e só o
// corpo da janela do orçamento e do pedido é desenho próprio. A coluna principal tem três
// seções, Itens, Frete e Parcelas, no controle sublinhado da ficha (ADR 0020). O painel à
// direita não rola: situação, aprovação, alçada, totais e documentos ligados ficam à vista,
// e a linha do tempo ocupa a altura que sobra. O vínculo empilha outra janela. Sem
// gravar/gerar/aprovar no documento (o mostruário), os botões ficam visíveis e desabilitados.
// Com a permissão do servidor, a janela grava o documento inteiro a partir de qualquer seção.
import { useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { ATALHOS } from "../../atalhos";
import { GrupoDeAbas, ListaDeAbas, PainelDeAba } from "../../componentes/Abas";
import { Aviso } from "../../componentes/Aviso";
import { Carregando } from "../../componentes/Carregando";
import { Botao } from "../../componentes/Botao";
import { AreaDeTexto, Campo, Entrada } from "../../componentes/Campo";
import { Escolha } from "../../componentes/Escolha";
import {
  dataVencida,
  Grade,
  type ColunaDaGrade,
} from "../../componentes/Grade";
import { Janela } from "../../componentes/Janela";
import { LinhaDoTempo } from "../../componentes/LinhaDoTempo";
import { Procura } from "../../componentes/Procura";
import { Tecla } from "../../componentes/Tecla";
import { Vazio } from "../../componentes/Vazio";
import { cx } from "../../classes";
import { Icone } from "../../icones";
import {
  GUARDADO,
  Opcoes,
  mensagemDe,
  type Fonte,
  type Gravacao,
} from "../../tela/contrato";
import type { PropsDaJanelaLivre } from "../registro";
import { type AlcadaAoVivo, conferirAlcadaDoOrcamento } from "./alcada-legado";
import { atualizarAliquotas } from "./aliquotas-legado";
import {
  conferirAlcada,
  conferirNFe,
  desistir,
  faturar,
  pedirAnalise,
} from "./faturar-legado";

const Vinculo = z.object({
  tipo: z.enum(["orcamento", "pedido"]),
  id: z.string(),
  rotulo: z.string(),
});

const Previa = z.object({
  parcelas: z.array(
    z.object({
      numero: z.string(),
      prazo: z.string(),
      vencimento: z.string(),
      valor: z.string(),
    }),
  ),
  prazoMedio: z.string(),
});
type Previa = z.infer<typeof Previa>;

const Documento = z.object({
  tipo: z.enum(["orcamento", "pedido"]),
  id: z.string(),
  titulo: z.string(),
  emissao: z.string(),
  cliente: z.string(),
  clienteId: z.optional(z.string()),
  documentoCliente: z.string(),
  ordemCompra: z.string(),
  prazoEntrega: z.string(),
  observacao: z.string(),
  listaPreco: z.string(),
  validade: z.string(),
  fretePorConta: z.optional(z.string()),
  transportadoraId: z.optional(z.string()),
  transportadora: z.optional(z.string()),
  tipoTransporteId: z.optional(z.string()),
  tipoTransporte: z.optional(z.string()),
  portadorId: z.optional(z.string()),
  portador: z.optional(z.string()),
  portadorSomenteLeitura: z.optional(z.boolean()),
  portadores: z.optional(
    z.array(z.object({ valor: z.string(), rotulo: z.string() })),
  ),
  tiposTransporte: z.optional(
    z.array(z.object({ valor: z.string(), rotulo: z.string() })),
  ),
  // Destino da mercadoria (T003/T005_Flag_Destino_Produto): a regra de CFOP do item usa.
  destino: z.optional(z.string()),
  destinos: z.optional(
    z.array(z.object({ valor: z.string(), rotulo: z.string() })),
  ),
  condicoes: z.array(z.string()),
  parcelas: z.array(
    z.object({
      numero: z.string(),
      prazo: z.string(),
      vencimento: z.string(),
      valor: z.string(),
    }),
  ),
  prazoMedio: z.string(),
  // O vendedor de fato (C007_Flag_Vendedor V) altera só o valor da parcela.
  parcelaSoValor: z.optional(z.boolean()),
  // Aberto pela análise comercial (ven/analiseorcamento, ven/analisepedido): só para ler. Some o
  // que edita (incluir item, confirmar, Gravar, Gerar Pedido); a decisão fica na lista da análise.
  somenteLeitura: z.optional(z.boolean()),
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
  gravar: z.optional(
    z.object({ permitido: z.boolean(), motivo: z.optional(z.string()) }),
  ),
  editarItens: z.optional(
    z.object({ permitido: z.boolean(), motivo: z.optional(z.string()) }),
  ),
  gerar: z.optional(
    z.object({ permitido: z.boolean(), motivo: z.optional(z.string()) }),
  ),
  aprovar: z.optional(
    z.object({ permitido: z.boolean(), motivo: z.optional(z.string()) }),
  ),
  // Só no pedido: o Liberar para Expedição (o Faturar do ven002) e, se a liberação parou antes
  // da Separação (status Imprimir), o envio que falta.
  liberar: z.optional(
    z.object({ permitido: z.boolean(), motivo: z.optional(z.string()) }),
  ),
  separar: z.optional(
    z.object({ permitido: z.boolean(), motivo: z.optional(z.string()) }),
  ),
  historico: z.array(
    z.object({
      quando: z.string(),
      quem: z.string(),
      texto: z.string(),
      avatar: z.optional(z.string()),
    }),
  ),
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
      cfop: z.optional(z.string()),
      // Só no orçamento: a quantidade confirmada (o Gerar Pedido leva só estes) e se já virou pedido.
      confirmado: z.optional(z.boolean()),
      noPedido: z.optional(z.boolean()),
    }),
  ),
});
type Documento = z.infer<typeof Documento>;

// Os rótulos do select de frete do ven001 (form.php:338-347). "Remetente", não "emitente".
const FRETE = [
  { valor: "0", rotulo: "0 - Contratação por conta do Remetente" },
  { valor: "1", rotulo: "1 - Contratação por conta do Destinatário" },
  { valor: "2", rotulo: "2 - Contratação por conta de Terceiros" },
  { valor: "3", rotulo: "3 - Próprio por conta do Remetente" },
  { valor: "4", rotulo: "4 - Próprio por conta do Destinatário" },
  { valor: "9", rotulo: "9 - Sem frete" },
];

function freteEditavel(flag: string): boolean {
  return (
    flag === "0" || flag === "1" || flag === "2" || flag === "3" || flag === "4"
  );
}

type Tipo = "orcamento" | "pedido";
type Aberto = { tipo: Tipo; id: string };

// O mesmo motivo do Incluir da lista (backend/prog/ven/crm/Regras.php): a ação aparece, e não grava.
const FORA_DA_ALCADA =
  "Este orçamento está fora da alçada. Peça aprovação antes de gerar o pedido.";
const AINDA_NAO_GRAVA =
  "A inclusão e a edição ainda não estão no desktop novo.";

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
    ...(documento.tipo === "pedido"
      ? [{ id: "op", rotulo: "OP", ...direita }]
      : []),
    { id: "estoque", rotulo: "Estoque", ...direita },
  ];
  return [
    { id: "item", rotulo: "It", estreita: true },
    { id: "codigo", rotulo: "Código", estreita: true },
    { id: "produto", rotulo: "Produto" },
    { id: "cfop", rotulo: "CFOP", estreita: true },
    ...meio,
    { id: "unidade", rotulo: "Un", estreita: true },
    { id: "quantidade", rotulo: "Qtde", ...direita },
    ...precos,
  ];
}

function celulasDoItem(
  documento: Documento,
  item: Documento["itens"][number],
): string[] {
  const meio =
    documento.tipo === "pedido"
      ? [item.marca, item.oc, item.op, item.estoque]
      : [item.marca, item.oc, item.estoque];
  return [
    item.item,
    item.codigo,
    item.produto,
    item.cfop ?? "",
    ...meio,
    item.unidade,
    item.quantidade,
    item.precoTabela,
    item.desconto,
    item.precoVenda,
    item.total,
  ];
}

// A cor da bolinha da etiqueta de status (os rótulos do campoStatus,
// ven001/grid_func-callback.php:49-72). O status do pedido é texto livre da T005 e fica neutro.
function corDoStatus(documento: Documento): string {
  if (documento.tipo !== "orcamento") return "tw:text-muted";
  if (documento.status === "Negado") return "tw:text-danger";
  if (documento.status === "Vencido" || documento.status === "Cancelado")
    return "tw:text-atencao";
  return "tw:text-accent";
}

// A cor da bolinha do eixo de aprovação, no critério da variante B.
function corDaAprovacao(aprovacao: string): string {
  if (aprovacao === "Aprovada") return "tw:text-success";
  if (aprovacao === "Negada") return "tw:text-danger";
  if (aprovacao === "Exige aprovação" || aprovacao === "Aguardando")
    return "tw:text-atencao";
  return "tw:text-muted";
}

function Etiqueta({
  cor,
  children,
}: {
  cor: string;
  children: React.ReactNode;
}) {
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
function Leitura({
  rotulo,
  valor,
  span,
  vencida,
}: {
  rotulo: string;
  valor: string;
  span: string;
  vencida?: boolean;
}) {
  return (
    <Campo nome={rotulo} rotulo={rotulo} className={span}>
      <Entrada
        readOnly
        value={valor}
        className={vencida ? CLASSE_VENCIDA : undefined}
        title={vencida ? rotulo + " vencida." : undefined}
      />
    </Campo>
  );
}

const CLASSE_VENCIDA = "tw:font-medium tw:text-danger";

// O documento ainda corre: o orçamento antes de virar pedido ou de vencer de vez, o pedido que
// ainda se edita. Só nele a data passada (validade, vencimento da parcela) é um alerta.
function emAberto(documento: Documento): boolean {
  if (documento.tipo === "orcamento")
    return ["Pendente", "Análise", "Aprovado"].includes(documento.status);
  return documento.gravar?.permitido === true;
}

// O cabeçalho do documento, no arranjo largo da variante B: duas linhas de 12 colunas.
function Cabecalho({ documento }: { documento: Documento }) {
  return (
    <div className="tw:grid tw:shrink-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5">
      <Leitura
        rotulo="Cliente"
        valor={documento.cliente}
        span="tw:col-span-5"
      />
      <Leitura
        rotulo="CNPJ/CPF"
        valor={documento.documentoCliente}
        span="tw:col-span-3"
      />
      <Leitura
        rotulo="Lista de preço"
        valor={documento.listaPreco}
        span="tw:col-span-2"
      />
      <Leitura
        rotulo="Vendedor"
        valor={documento.vendedor}
        span="tw:col-span-2"
      />
      <Leitura
        rotulo="Emissão"
        valor={documento.emissao}
        span="tw:col-span-2"
      />
      <Leitura
        rotulo="Validade"
        valor={documento.validade}
        span="tw:col-span-2"
        vencida={emAberto(documento) && dataVencida(documento.validade)}
      />
      <Leitura
        rotulo="Ordem de compra"
        valor={documento.ordemCompra}
        span="tw:col-span-4"
      />
      <Leitura
        rotulo="Prazo de entrega"
        valor={documento.prazoEntrega}
        span="tw:col-span-4"
      />
    </div>
  );
}

type ItemRascunho = {
  id: string;
  produto: string;
  texto: string;
  quantidade: string;
  desconto: string;
  preco: string;
};

const ITEM_VAZIO: ItemRascunho = {
  id: "",
  produto: "",
  texto: "",
  quantidade: "",
  desconto: "",
  preco: "",
};

function totalDoItem(quantidade: string, preco: string): string {
  const q = Number(quantidade.replace(/\./g, "").replace(",", "."));
  const p = Number(preco.replace(/\./g, "").replace(",", "."));
  if (
    !Number.isFinite(q) ||
    !Number.isFinite(p) ||
    quantidade === "" ||
    preco === ""
  )
    return "—";
  return (Math.round(q * p * 100) / 100).toLocaleString("pt-BR", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}

// A linha de inserir produto. Sem permissão de gravar, fica visível e desabilitada.
function EntradaDeItem({
  editavel,
  motivo,
  item,
  aoMudar,
  aoEnviar,
  produtoRef,
  aoBuscarProduto,
}: {
  editavel: boolean;
  motivo: string;
  item: ItemRascunho;
  aoMudar: (item: ItemRascunho) => void;
  aoEnviar: () => void;
  produtoRef: React.RefObject<HTMLDivElement | null>;
  aoBuscarProduto: (
    texto: string,
  ) => Promise<{ valor: string; rotulo: string }[]>;
}) {
  if (!editavel) {
    return (
      <div className="tw:shrink-0 tw:rounded-md tw:border tw:border-line tw:bg-header tw:p-2">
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
      className="tw:shrink-0 tw:rounded-md tw:border tw:border-line tw:bg-header tw:p-2"
      onSubmit={(evento) => {
        evento.preventDefault();
        aoEnviar();
      }}
    >
      <div className="tw:grid tw:grid-cols-[minmax(0,1fr)_96px_80px_112px_112px_auto] tw:items-end tw:gap-2">
        <div ref={produtoRef}>
          <Campo nome="Produto" rotulo="Produto">
            <Procura
              key={item.id + ":" + (item.produto || item.texto)}
              aoBuscar={aoBuscarProduto}
              opcoes={
                item.texto === ""
                  ? []
                  : [{ valor: item.produto || "atual", rotulo: item.texto }]
              }
              defaultValue={item.produto || (item.texto === "" ? "" : "atual")}
              placeholder="Código ou descrição"
              semResultado="Nada casou."
              aoMudar={(valor, rotulo) => {
                if (valor === "" || valor === "atual") {
                  aoMudar({
                    ...item,
                    produto: "",
                    texto: valor === "atual" ? item.texto : "",
                  });
                  return;
                }
                aoMudar({ ...item, produto: valor, texto: rotulo ?? "" });
              }}
            />
          </Campo>
        </div>
        <Campo nome="Quantidade" rotulo="Quantidade">
          <Entrada
            value={item.quantidade}
            onChange={(evento) =>
              aoMudar({ ...item, quantidade: evento.target.value })
            }
          />
        </Campo>
        <Campo nome="Desc" rotulo="Desc. %">
          <Entrada
            value={item.desconto}
            onChange={(evento) =>
              aoMudar({ ...item, desconto: evento.target.value })
            }
          />
        </Campo>
        <Campo nome="Preço venda" rotulo="Preço venda">
          <Entrada
            value={item.preco}
            onChange={(evento) =>
              aoMudar({ ...item, preco: evento.target.value })
            }
          />
        </Campo>
        <Campo nome="Total do item" rotulo="Total">
          <Entrada readOnly value={totalDoItem(item.quantidade, item.preco)} />
        </Campo>
        <Botao type="submit">{item.id ? "Alterar" : "Incluir"}</Botao>
      </div>
    </form>
  );
}

// Um grupo do resumo, com o título pequeno. A linha do tempo é a que cresce.
function Secao({
  titulo,
  acao,
  children,
  className,
}: {
  titulo: string;
  acao?: React.ReactNode;
  children: React.ReactNode;
  className?: string;
}) {
  return (
    <section
      aria-label={titulo}
      className={cx("tw:flex tw:flex-col tw:gap-1.5", className)}
    >
      <div className="tw:flex tw:shrink-0 tw:items-center tw:justify-between tw:gap-2">
        <h3 className="tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
          {titulo}
        </h3>
        {acao}
      </div>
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
  const desconto = totais.descontoPercentual
    ? totais.desconto + " (" + totais.descontoPercentual + "%)"
    : totais.desconto;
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

function comAtual(
  opcoes: { valor: string; rotulo: string }[],
  valor: string,
  rotulo: string,
): { valor: string; rotulo: string }[] {
  if (
    valor === "" ||
    rotulo === "" ||
    opcoes.some((opcao) => opcao.valor === valor)
  )
    return opcoes;
  return [{ valor, rotulo }, ...opcoes];
}

// O resumo fica à vista em qualquer seção. Não rola: a linha do tempo é que ocupa o que sobra.
function Resumo({
  documento,
  aoAbrir,
}: {
  documento: Documento;
  aoAbrir: (tipo: Tipo, id: string) => void;
}) {
  const dentroDaAlcada = documento.aprovacao === "Não exige";
  const notaDaAlcada = documento.alcada !== "";
  const eventos = documento.historico;
  const [historicoAberto, setHistoricoAberto] = React.useState(false);
  return (
    <aside
      aria-label="Resumo do documento"
      className="tw:flex tw:min-h-0 tw:w-75 tw:shrink-0 tw:flex-col tw:gap-4 tw:overflow-hidden tw:rounded-lg tw:border tw:border-line tw:bg-header tw:p-2.5"
    >
      <div className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-1.5">
        <Etiqueta cor={corDoStatus(documento)}>
          {documento.status || "—"}
        </Etiqueta>
        {documento.aprovacao !== "" && (
          <Etiqueta cor={corDaAprovacao(documento.aprovacao)}>
            Aprovação: {documento.aprovacao}
          </Etiqueta>
        )}
      </div>
      {(dentroDaAlcada || notaDaAlcada) && (
        <Secao titulo="Alçada" className="tw:shrink-0">
          {dentroDaAlcada && (
            <p className="tw:text-success">Dentro da Alçada.</p>
          )}
          {notaDaAlcada && (
            <p
              className={
                "tw:whitespace-pre-line " +
                (documento.aprovacao === ""
                  ? "tw:text-danger"
                  : corDaAprovacao(documento.aprovacao))
              }
            >
              {documento.alcada}
            </p>
          )}
        </Secao>
      )}
      <Secao titulo="Totais" className="tw:shrink-0">
        <Totais totais={documento.totais} />
      </Secao>
      <Secao titulo="Documentos ligados" className="tw:shrink-0">
        {documento.vinculos.length === 0 ? (
          <p className="tw:text-muted">
            {documento.tipo === "orcamento"
              ? "Nenhum Pedido gerado."
              : "Sem Orçamento de origem."}
          </p>
        ) : (
          <div className="tw:flex tw:flex-col tw:items-start tw:gap-1">
            {documento.vinculos.map((vinculo) => (
              <Botao
                key={vinculo.tipo + vinculo.id}
                onClick={() => aoAbrir(vinculo.tipo, vinculo.id)}
              >
                {vinculo.rotulo}
              </Botao>
            ))}
          </div>
        )}
      </Secao>
      <Secao
        titulo="Histórico"
        className="tw:min-h-0 tw:flex-1"
        acao={
          eventos.length > 0 && (
            <Botao
              variante="discreto"
              aria-label="Ver o histórico inteiro"
              title="Ver o histórico inteiro"
              className="tw:h-6 tw:px-1"
              onClick={() => setHistoricoAberto(true)}
            >
              <Icone nome="expandir" />
            </Botao>
          )
        }
      >
        <div className="tw:min-h-0 tw:flex-1 tw:overflow-auto">
          {eventos.length === 0 ? (
            <p className="tw:text-muted">Nada registrado ainda.</p>
          ) : (
            <LinhaDoTempo eventos={eventos} />
          )}
        </div>
      </Secao>
      {historicoAberto && (
        <Janela
          aberta
          acima
          titulo={"Histórico do " + documento.titulo}
          largura={560}
          aoFechar={() => setHistoricoAberto(false)}
          rodape={
            <Botao autoFocus onClick={() => setHistoricoAberto(false)}>
              Fechar
            </Botao>
          }
        >
          <LinhaDoTempo
            eventos={eventos}
            rotulo={"Histórico do " + documento.titulo}
            grande
          />
        </Janela>
      )}
    </aside>
  );
}

// Opção 9 zera e trava a contratação. Opção vazia aparece sem escolha e também trava.
function SecaoDeFrete({
  documento,
  editavel,
  campos,
  aoCampos,
  erros,
  aoBuscarTransportadora,
}: {
  documento: Documento;
  editavel: boolean;
  campos: Campos;
  aoCampos: (campos: Campos) => void;
  erros: Record<string, string>;
  aoBuscarTransportadora: (
    texto: string,
  ) => Promise<{ valor: string; rotulo: string }[]>;
}) {
  const freteAberto = editavel && freteEditavel(campos.fretePorConta);
  const tipos = comAtual(
    documento.tiposTransporte ?? [],
    campos.tipoTransporteId,
    documento.tipoTransporte ?? "",
  );
  return (
    <div className="tw:grid tw:min-w-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5">
      <div data-fx-campo="fretePorConta" className="tw:col-span-8">
        <Campo
          nome="Frete por conta"
          rotulo="Por conta de quem"
          desabilitado={!editavel}
          erro={erros.fretePorConta}
        >
          <Escolha
            key={
              documento.tipo +
              documento.id +
              ":" +
              (documento.fretePorConta ?? "")
            }
            disabled={!editavel}
            opcoes={FRETE}
            defaultValue={campos.fretePorConta}
            placeholder="Selecione"
            aoMudar={(valor) => {
              if (valor === "9") {
                aoCampos({
                  ...campos,
                  fretePorConta: "9",
                  frete: "0,00",
                  transportadoraId: "",
                  transportadora: "",
                  tipoTransporteId: "",
                });
                return;
              }
              aoCampos({ ...campos, fretePorConta: valor });
            }}
          />
        </Campo>
      </div>
      <div data-fx-campo="frete" className="tw:col-span-4">
        <Campo
          nome="Valor do frete"
          rotulo="Valor"
          desabilitado={!freteAberto}
          erro={erros.frete}
        >
          <Entrada
            numero
            disabled={!freteAberto}
            value={campos.frete}
            onChange={(evento) =>
              aoCampos({ ...campos, frete: evento.target.value })
            }
          />
        </Campo>
      </div>
      <Campo
        nome="Transportadora"
        rotulo="Transportadora"
        desabilitado={!freteAberto}
        className="tw:col-span-6"
      >
        <Procura
          key={
            documento.id +
            ":" +
            campos.fretePorConta +
            ":" +
            campos.transportadoraId
          }
          disabled={!freteAberto}
          aoBuscar={aoBuscarTransportadora}
          opcoes={
            campos.transportadoraId === ""
              ? []
              : [
                  {
                    valor: campos.transportadoraId,
                    rotulo: campos.transportadora,
                  },
                ]
          }
          defaultValue={campos.transportadoraId}
          placeholder="Nome da transportadora"
          semResultado="Nada casou."
          aoMudar={(valor, rotulo) =>
            aoCampos({
              ...campos,
              transportadoraId: valor,
              transportadora: rotulo ?? "",
            })
          }
        />
      </Campo>
      <Campo
        nome="Tipo de transporte"
        rotulo="Tipo"
        desabilitado={!freteAberto}
        className="tw:col-span-6"
      >
        <Escolha
          key={
            documento.id +
            ":" +
            campos.fretePorConta +
            ":" +
            campos.tipoTransporteId
          }
          disabled={!freteAberto}
          opcoes={tipos}
          defaultValue={campos.tipoTransporteId}
          placeholder="Selecione"
          aoMudar={(valor) => aoCampos({ ...campos, tipoTransporteId: valor })}
        />
      </Campo>
    </div>
  );
}

function SecaoDeParcelas({
  documento,
  editavel,
  campos,
  aoCampos,
  aoParcela,
  previa,
}: {
  documento: Documento;
  editavel: boolean;
  campos: Campos;
  aoCampos: (campos: Campos) => void;
  aoParcela?: (numero: string, campos: Record<string, string>) => void;
  previa?: PreviaDaCondicao;
}) {
  const portadores = comAtual(
    documento.portadores ?? [],
    campos.portadorId,
    documento.portador ?? "",
  );
  return (
    <div className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-3">
      <div className="tw:grid tw:shrink-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5">
        {documento.condicoes.length === 0 ? (
          <p className="tw:col-span-6 tw:text-muted">
            Não há condição para este valor.
          </p>
        ) : (
          <Campo
            nome="Condição de pagamento"
            rotulo="Condição de pagamento"
            desabilitado={!editavel}
            className="tw:col-span-6"
          >
            <Escolha
              key={campos.condicaoInicial}
              disabled={!editavel}
              opcoes={documento.condicoes.map((condicao) => ({
                valor: condicao,
                rotulo: condicao,
              }))}
              defaultValue={campos.condicao}
              placeholder="Escolha a condição"
              aoMudar={(valor) => aoCampos({ ...campos, condicao: valor })}
            />
          </Campo>
        )}
        <Campo
          nome="Portador"
          rotulo="Portador"
          className="tw:col-span-6"
          desabilitado={!editavel || documento.portadorSomenteLeitura === true}
          descricao={
            documento.portadorSomenteLeitura
              ? "O portador do cliente não se troca nesta alçada."
              : undefined
          }
        >
          <Escolha
            key={documento.id + ":" + (documento.portadorId ?? "")}
            disabled={!editavel || documento.portadorSomenteLeitura === true}
            opcoes={portadores}
            defaultValue={campos.portadorId}
            placeholder="Selecione"
            aoMudar={(valor) => aoCampos({ ...campos, portadorId: valor })}
          />
        </Campo>
      </div>
      <GradeDeParcelas
        documento={documento}
        aoParcela={aoParcela}
        previa={previa}
      />
    </div>
  );
}

// A soma das parcelas no rodapé: com juros da Empresa ela passa do total do documento.
function somaDasParcelas(parcelas: { valor: string }[]): string | undefined {
  if (parcelas.length === 0) return undefined;
  const centavos = parcelas.reduce(
    (soma, parcela) =>
      soma +
      Math.round(
        Number(parcela.valor.replace(/\./g, "").replace(",", ".")) * 100 || 0,
      ),
    0,
  );
  return (centavos / 100).toLocaleString("pt-BR", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}

type PreviaDaCondicao = { condicao: string; dados?: Previa; erro: string };

const COLUNAS_DA_PARCELA: ColunaDaGrade[] = [
  { id: "numero", rotulo: "Parcela", alinhar: "direita", estreita: true },
  { id: "prazo", rotulo: "Prazo (dias)", alinhar: "direita" },
  { id: "vencimento", rotulo: "Vencimento", alinhar: "direita" },
  { id: "valor", rotulo: "Valor", alinhar: "direita" },
];

// O editor da célula: Enter ou sair do campo grava, Esc desiste. Só grava o que mudou.
function EditorDaParcela({
  valor,
  rotulo,
  numero,
  aoGravar,
  sair,
}: {
  valor: string;
  rotulo: string;
  numero?: boolean;
  aoGravar: (texto: string) => void;
  sair: () => void;
}) {
  const feito = React.useRef(false);
  const gravar = (texto: string) => {
    if (feito.current) return;
    feito.current = true;
    if (texto.trim() !== valor) aoGravar(texto.trim());
    sair();
  };
  return (
    <Entrada
      numero={numero}
      defaultValue={valor}
      aria-label={rotulo}
      onKeyDown={(evento) => {
        if (evento.key === "Enter" || evento.key === "Tab") {
          if (evento.key === "Enter") evento.preventDefault();
          gravar(evento.currentTarget.value);
        }
        if (evento.key === "Escape") feito.current = true;
      }}
      onBlur={(evento) => gravar(evento.target.value)}
    />
  );
}

// As parcelas na grade do desktop. Com a condição trocada e ainda não gravada, a grade mostra a
// prévia, só leitura; gravada, Enter na célula edita (o vendedor V só edita o valor).
function GradeDeParcelas({
  documento,
  aoParcela,
  previa,
}: {
  documento: Documento;
  aoParcela?: (numero: string, campos: Record<string, string>) => void;
  previa?: PreviaDaCondicao;
}) {
  const emPrevia = previa !== undefined;
  const parcelas = emPrevia
    ? (previa.dados?.parcelas ?? [])
    : documento.parcelas;
  const prazoMedio = emPrevia
    ? (previa.dados?.prazoMedio ?? "")
    : documento.prazoMedio;
  const soValor = documento.parcelaSoValor === true;
  const editor = (
    campo: "prazo" | "vencimento" | "valor",
    rotulo: string,
    numero: boolean,
  ): ColunaDaGrade["editor"] =>
    aoParcela && !emPrevia && (campo === "valor" || !soValor)
      ? (linha, sair) => {
          const atual = documento.parcelas.find(
            (parcela) => parcela.numero === linha.chave,
          );
          return (
            <EditorDaParcela
              valor={atual?.[campo] ?? ""}
              numero={numero}
              rotulo={rotulo + " da parcela " + linha.chave}
              aoGravar={(texto) => aoParcela(linha.chave, { [campo]: texto })}
              sair={sair}
            />
          );
        }
      : undefined;
  const colunas = COLUNAS_DA_PARCELA.map((coluna) =>
    coluna.id === "prazo"
      ? { ...coluna, editor: editor("prazo", "Prazo", true) }
      : coluna.id === "vencimento"
        ? {
            ...coluna,
            editor: editor("vencimento", "Vencimento", false),
            vence: emAberto(documento),
          }
        : coluna.id === "valor"
          ? {
              ...coluna,
              editor: editor("valor", "Valor", true),
              total: somaDasParcelas(parcelas),
            }
          : coluna,
  );
  let nota = "";
  if (emPrevia) {
    nota =
      previa.erro !== ""
        ? previa.erro
        : previa.dados
          ? "Prévia da condição " + previa.condicao + ". Grave para aplicar."
          : "Calculando as parcelas…";
  } else if (aoParcela && parcelas.length > 0) {
    nota = soValor
      ? "Enter no valor altera a parcela. Prazo e vencimento seguem a condição."
      : "Enter na célula altera prazo, vencimento ou valor.";
  }
  return (
    <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-1">
      <Grade
        rotulo="Parcelas"
        colunas={colunas}
        linhas={parcelas.map((parcela) => ({
          chave: parcela.numero,
          celulas: [
            parcela.numero,
            parcela.prazo,
            parcela.vencimento,
            parcela.valor,
          ],
        }))}
        total={parcelas.length}
        ocupada={emPrevia && !previa.dados && previa.erro === ""}
        vazio={
          <Vazio
            titulo={
              emPrevia
                ? "A condição não gera parcelas."
                : "Nenhuma parcela gravada."
            }
          />
        }
      />
      <div
        role="status"
        className="tw:flex tw:h-6 tw:shrink-0 tw:items-center tw:gap-3 tw:text-cromado-rotulo tw:text-muted"
      >
        <span
          className={cx(emPrevia && previa.erro !== "" && "tw:text-danger")}
        >
          {nota}
        </span>
        {prazoMedio !== "" && (
          <span className="tw:ms-auto">Prazo médio {prazoMedio} dias</span>
        )}
      </div>
    </div>
  );
}

// Ajuda da grade. Enter, Del e Ins só chegam aqui: o ouvinte está nesta seção.
function AjudaDosItens({
  quantidade,
  atalhos = true,
  children,
}: {
  quantidade: number;
  atalhos?: boolean;
  children?: React.ReactNode;
}) {
  const conta = quantidade === 1 ? "1 item" : quantidade + " itens";
  return (
    <div className="tw:flex tw:h-6 tw:shrink-0 tw:items-center tw:gap-3 tw:text-cromado-rotulo tw:text-muted">
      {atalhos && (
        <>
          <span>
            <Tecla atalho="Enter" /> altera a linha
          </span>
          <span>
            <Tecla atalho="Del" /> remove
          </span>
          <span>
            <Tecla atalho="Ins" /> novo item
          </span>
        </>
      )}
      <span className="tw:ms-auto">{conta}</span>
      {children}
    </div>
  );
}

function itens(quantos: number): string {
  return quantos === 1 ? "1 item" : quantos + " itens";
}

type Campos = {
  clienteId: string;
  cliente: string;
  condicao: string;
  condicaoInicial: string;
  validade: string;
  fretePorConta: string;
  frete: string;
  transportadoraId: string;
  transportadora: string;
  tipoTransporteId: string;
  portadorId: string;
  ordemCompra: string;
  prazoEntrega: string;
  observacao: string;
  destino: string;
};

function condicaoAtual(documento: Documento): string {
  const junta = documento.parcelas.map((parcela) => parcela.prazo).join("/");
  if (documento.condicoes.includes(junta)) return junta;
  if (
    documento.parcelas.length === 0 &&
    documento.condicoes.some(
      (condicao) => condicao.toLowerCase() === "a combinar",
    )
  ) {
    return (
      documento.condicoes.find(
        (condicao) => condicao.toLowerCase() === "a combinar",
      ) ?? ""
    );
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
    validade: documento.validade,
    fretePorConta: documento.fretePorConta ?? "",
    frete: documento.totais.frete,
    transportadoraId: documento.transportadoraId ?? "",
    transportadora: documento.transportadora ?? "",
    tipoTransporteId: documento.tipoTransporteId ?? "",
    portadorId: documento.portadorId ?? "",
    ordemCompra: documento.ordemCompra,
    prazoEntrega: documento.prazoEntrega,
    observacao: documento.observacao,
    destino: documento.destino ?? "",
  };
}

// O erro destes campos fica no campo, na ordem do formulário. A seção mostra quantos.
const CAMPOS_COM_LUGAR = ["fretePorConta", "frete"] as const;
const SECAO_DO_CAMPO: Record<(typeof CAMPOS_COM_LUGAR)[number], string> = {
  fretePorConta: "frete",
  frete: "frete",
};

const SECOES = [
  { id: "itens", rotulo: "Itens" },
  { id: "frete", rotulo: "Frete" },
  { id: "parcelas", rotulo: "Parcelas" },
] as const;

function contagemDe(secao: string, erros: Record<string, string>): number {
  return CAMPOS_COM_LUGAR.filter(
    (campo) => SECAO_DO_CAMPO[campo] === secao && Boolean(erros[campo]),
  ).length;
}

function primeiroErrado(
  erros: Record<string, string>,
): (typeof CAMPOS_COM_LUGAR)[number] | undefined {
  return CAMPOS_COM_LUGAR.find((campo) => Boolean(erros[campo]));
}

// O mesmo alvo da ficha: o controle editável, e na Escolha o gatilho, não um botão qualquer.
const FOCAVEL =
  "input:not([type='hidden']):not([readonly]):not([disabled]), textarea:not([readonly]), [data-slot='select-trigger']:not([data-readonly])";

function textoDo(resultado: Gravacao): string {
  if (resultado.ok) return "";
  const soltos = Object.entries(resultado.erros ?? {})
    .filter(
      ([campo, texto]) =>
        Boolean(texto) &&
        !CAMPOS_COM_LUGAR.includes(campo as (typeof CAMPOS_COM_LUGAR)[number]),
    )
    .map(([, texto]) => texto);
  return [resultado.geral, ...soltos].filter(Boolean).join(" ");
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
      return consultar(
        "documento",
        { tipo: aberto.tipo, id: aberto.id },
        Documento,
      );
    },
  });
  const dados = documento.data;
  const editavel = dados?.gravar?.permitido === true;
  const editavelItens = dados?.editarItens?.permitido === true;
  const motivoGravar = dados?.gravar?.motivo ?? AINDA_NAO_GRAVA;
  const motivoItens = dados?.editarItens?.motivo ?? motivoGravar;
  const [campos, setCampos] = React.useState<Campos | null>(null);
  const [base, setBase] = React.useState("");
  // Os itens marcados na grade do orçamento, para Confirmar ou Tirar confirmação.
  const [marcados, setMarcados] = React.useState<ReadonlySet<string>>(
    new Set(),
  );
  const chaveDoc = dados ? dados.tipo + ":" + dados.id : "";
  if (dados && base !== chaveDoc) {
    setBase(chaveDoc);
    setCampos(camposDe(dados));
    setMarcados(new Set());
  }
  // A condição escolhida e ainda não gravada: a aba Parcelas mostra a grade que ela daria.
  const condicaoNova =
    campos &&
    dados &&
    dados.id !== "" &&
    campos.condicao !== "" &&
    campos.condicao !== campos.condicaoInicial
      ? campos.condicao
      : "";
  const previa = useQuery({
    queryKey: [fonte.id, "parcelas", dados?.tipo, dados?.id, condicaoNova],
    enabled: condicaoNova !== "" && consultar !== undefined,
    queryFn: () => {
      if (!consultar || !dados)
        throw new Error("A tela não sabe consultar o servidor.");
      return consultar(
        "parcelas",
        { tipo: dados.tipo, id: dados.id, condicao: condicaoNova },
        Previa,
      );
    },
  });
  const [item, setItem] = React.useState<ItemRascunho>(ITEM_VAZIO);
  const [aviso, setAviso] = React.useState<{
    tom: "erro" | "info";
    texto: string;
  }>({ tom: "erro", texto: "" });
  // A alçada do orçamento Pendente, antes de pedir aprovação: conferida no legado ao abrir e a
  // cada mudança do que pesa nela (total, desconto, prazo médio).
  const [alcadaAoVivo, setAlcadaAoVivo] = React.useState<AlcadaAoVivo>({
    tipo: "nada",
  });
  const conferirAoVivo =
    dados &&
    dados.tipo === "orcamento" &&
    dados.id !== "" &&
    dados.status === "Pendente" &&
    dados.somenteLeitura !== true &&
    dados.gravar?.permitido === true;
  const pesoDaAlcada = dados
    ? [
        dados.id,
        dados.totais.total,
        dados.totais.desconto,
        dados.prazoMedio,
        dados.itens.length,
      ].join("|")
    : "";
  React.useEffect(() => {
    if (!conferirAoVivo || !dados) {
      setAlcadaAoVivo({ tipo: "nada" });
      return;
    }
    let valendo = true;
    conferirAlcadaDoOrcamento(dados.id)
      .then((resposta) => valendo && setAlcadaAoVivo(resposta))
      .catch(() => valendo && setAlcadaAoVivo({ tipo: "nada" }));
    return () => {
      valendo = false;
    };
    // pesoDaAlcada resume o que muda a conferência.
  }, [conferirAoVivo, pesoDaAlcada]);
  const comAlcada =
    dados && dados.aprovacao === "" && alcadaAoVivo.tipo !== "nada"
      ? {
          ...dados,
          aprovacao:
            alcadaAoVivo.tipo === "dentro" ? "Não exige" : "Exige aprovação",
          alcada:
            alcadaAoVivo.tipo === "fora"
              ? alcadaAoVivo.motivo || "Fora da alçada."
              : "",
        }
      : dados;
  // A conferência ao vivo grava o 4 na T003, e o servidor também recusa; aqui o botão já trava.
  const foraDaAlcada = alcadaAoVivo.tipo === "fora";
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [secao, setSecao] = React.useState<string>("itens");
  const [foco, setFoco] = React.useState<{ id: string; vez: number } | null>(
    null,
  );
  const [anexos, setAnexos] = React.useState(false);
  const [enviando, setEnviando] = React.useState(false);
  // A pergunta toma o lugar do rodapé, como a de alteração não gravada da Janela.
  const [pergunta, setPergunta] = React.useState<{
    texto: string;
    sim: string;
    aoSim: () => void;
    aoNao?: () => void;
  } | null>(null);
  const produtoRef = React.useRef<HTMLDivElement>(null);
  const cabecalhoSujo =
    editavel &&
    campos !== null &&
    dados !== undefined &&
    JSON.stringify(campos) !== JSON.stringify(camposDe(dados));
  const itemSujo =
    editavelItens &&
    (item.texto !== "" ||
      item.quantidade !== "" ||
      item.preco !== "" ||
      item.id !== "");
  const suja = cabecalhoSujo || itemSujo;

  async function comando(
    nome: string,
    dadosPost: Record<string, string>,
    chave = dados?.id ?? "",
  ): Promise<string | null> {
    if (!fonte.comando) {
      setAviso({ tom: "erro", texto: "A tela não sabe gravar." });
      return null;
    }
    setEnviando(true);
    try {
      const resultado = await fonte.comando(nome, chave, dadosPost);
      const texto = textoDo(resultado);
      setAviso({ tom: "erro", texto });
      if (!resultado.ok) {
        const doCampo = resultado.erros ?? {};
        setErros(doCampo);
        const primeiro = primeiroErrado(doCampo);
        if (primeiro) {
          setSecao(SECAO_DO_CAMPO[primeiro]);
          setFoco((atual) => ({ id: primeiro, vez: (atual?.vez ?? 0) + 1 }));
        }
        return null;
      }
      setErros({});
      // Item novo, alterado ou removido muda os impostos: o legado recalcula as alíquotas. O
      // gravar do cabeçalho também (frete, destino e o total que ele grava sem os impostos).
      if (
        (nome === "gravar" ||
          (nome === "item" && dadosPost.acao !== "confirmar")) &&
        chave !== "" &&
        (dadosPost.tipo === "orcamento" || dadosPost.tipo === "pedido")
      ) {
        const falha = await atualizarAliquotas(dadosPost.tipo, chave).catch(
          (erro: unknown) => mensagemDe(erro),
        );
        if (falha !== null)
          setAviso({
            tom: "erro",
            texto: (texto ? texto + "\n\n" : "") + "Alíquotas: " + falha,
          });
        // Com o total final (impostos inclusos), as parcelas acompanham, como no legado.
        else {
          const parcelas = await fonte
            .comando("recalcularParcelas", chave, { tipo: dadosPost.tipo })
            .catch(
              (erro: unknown): Gravacao => ({
                ok: false,
                geral: mensagemDe(erro),
              }),
            );
          if (!parcelas.ok)
            setAviso({ tom: "erro", texto: "Parcelas: " + textoDo(parcelas) });
        }
      }
      void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
      if (chave !== "") {
        const renovado = await documento.refetch();
        if (renovado.data) {
          setCampos(camposDe(renovado.data));
          setBase(renovado.data.tipo + ":" + renovado.data.id);
        }
      }
      return resultado.chave;
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
      return null;
    } finally {
      setEnviando(false);
    }
  }

  function mudarCampos(proximos: Campos) {
    setErros((atuais) => {
      if (
        !campos ||
        (proximos.fretePorConta === campos.fretePorConta &&
          proximos.frete === campos.frete)
      )
        return atuais;
      const seguintes = { ...atuais };
      if (proximos.fretePorConta !== campos.fretePorConta)
        delete seguintes.fretePorConta;
      if (proximos.frete !== campos.frete) delete seguintes.frete;
      return seguintes;
    });
    setCampos(proximos);
  }

  async function gravar() {
    if (!dados || !campos) return;
    const post: Record<string, string> = {
      tipo: dados.tipo,
      validade: campos.validade,
      ordemCompra: campos.ordemCompra,
      prazoEntrega: campos.prazoEntrega,
      observacao: campos.observacao,
      fretePorConta: campos.fretePorConta,
      frete: campos.frete,
      transportadora: campos.transportadoraId,
      tipoTransporte: campos.tipoTransporteId,
      portador: campos.portadorId,
      destino: campos.destino,
    };
    if (campos.condicao !== campos.condicaoInicial)
      post.condicao = campos.condicao;
    if (dados.tipo === "orcamento") post.cliente = campos.clienteId;
    const chaveNova = await comando("gravar", post);
    if (chaveNova === null) return;
    if (dados.id === "" && chaveNova !== "") aoTrocar(chaveNova);
  }

  // Como o Gerar Pedido do ven001 (form_func-ajax.php:1870): a alçada é conferida de novo,
  // contra os valores aprovados (VEN001::verificaAlcadaNovo). Item mudado depois da aprovação
  // pode tirar o orçamento da alçada; aí o legado grava 4 e o servidor recusa.
  async function gerarPedido() {
    if (!dados || dados.tipo !== "orcamento") return;
    const alcada = await passo(() => conferirAlcadaDoOrcamento(dados.id));
    if (alcada === null) return;
    if (alcada.tipo === "fora") {
      setAviso({
        tom: "erro",
        texto:
          "O orçamento saiu da alçada aprovada. Peça aprovação de novo." +
          (alcada.motivo ? "\n\n" + alcada.motivo : ""),
      });
      await atualizar();
      return;
    }
    const id = await comando("gerar", {});
    if (id) aoAbrir("pedido", id);
  }

  async function passo<T>(fazer: () => Promise<T>): Promise<T | null> {
    setEnviando(true);
    try {
      return await fazer();
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
      return null;
    } finally {
      setEnviando(false);
    }
  }

  async function atualizar() {
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
    await documento.refetch();
  }

  // O caminho do botão Faturar do ven002 (content.php:606-750), pela ponte com o Hardness:
  // alertas da NF-e, alçada, a pergunta, e o faturamento ou o pedido de análise. Liberado, o
  // pedido vai direto para a Separação (comando separar), sem a etapa Imprimir.
  async function liberar() {
    if (!dados || dados.tipo !== "pedido") return;
    const id = dados.id;
    setAviso({ tom: "erro", texto: "" });
    const nfe = await passo(() => conferirNFe(id));
    if (!nfe) return;
    if (!nfe.ok) {
      setAviso({ tom: "erro", texto: nfe.texto });
      setPergunta({
        texto: "A NF-e tem alertas de validação. Continuar mesmo assim?",
        sim: "Continuar",
        aoSim: () => void conferirLiberacao(id),
      });
      return;
    }
    await conferirLiberacao(id);
  }

  async function conferirLiberacao(id: string) {
    const alcada = await passo(() => conferirAlcada(id));
    if (!alcada) return;
    if (alcada.tipo === "erro") {
      setAviso({ tom: "erro", texto: alcada.texto });
      return;
    }
    if (alcada.tipo === "analise") {
      setPergunta({
        texto: alcada.texto,
        sim: "Pedir liberação",
        aoSim: () => void analisar(id, alcada.codigo),
      });
      return;
    }
    setPergunta({
      texto: "Liberar o pedido " + id + " para a expedição?",
      sim: "Liberar",
      aoSim: () => void efetivar(id),
      aoNao: () => void desistir(id).catch(() => undefined),
    });
  }

  async function analisar(id: string, codigo: string) {
    const resposta = await passo(() => pedirAnalise(id, codigo));
    if (!resposta) return;
    setAviso({ tom: resposta.ok ? "info" : "erro", texto: resposta.texto });
    await atualizar();
  }

  async function efetivar(id: string) {
    const faturado = await passo(() => faturar(id));
    if (!faturado) return;
    if (!faturado.ok) {
      setAviso({ tom: "erro", texto: faturado.texto });
      await atualizar();
      return;
    }
    await separar(faturado.texto);
  }

  // Pedido em análise de crédito (Financeiro) fica como está: o comando só move quem está em Imprimir.
  async function separar(mensagem = "") {
    const resposta = await passo(() =>
      fonte.comando
        ? fonte.comando("separar", dados?.id ?? "", {})
        : Promise.reject(new Error("A tela não sabe gravar.")),
    );
    await atualizar();
    if (!resposta) return;
    if (!resposta.ok) {
      setAviso({ tom: "erro", texto: textoDo(resposta) });
      return;
    }
    setAviso({
      tom: "info",
      texto: mensagem !== "" ? mensagem : "Pedido enviado para a separação.",
    });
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

  // Confirmar é o que o Gerar Pedido leva (a coluna Conf do ven001): a quantidade toda do item.
  async function confirmarItens(valor: "S" | "N") {
    if (!dados || dados.tipo !== "orcamento" || marcados.size === 0) return;
    const quantos = marcados.size;
    const feito = await comando("item", {
      tipo: "orcamento",
      acao: "confirmar",
      itens: [...marcados].join(","),
      valor,
    });
    if (feito === null) return;
    setMarcados(new Set());
    setAviso({
      tom: "info",
      texto:
        (valor === "S" ? "Confirmado: " : "Confirmação tirada: ") +
        itens(quantos) +
        ".",
    });
  }

  async function removerItem(id: string) {
    if (!dados || !editavelItens || id === "") return;
    const removido = await comando("item", {
      tipo: dados.tipo,
      acao: "remover",
      item: id,
    });
    // O formulário não fica alterando o item que saiu.
    if (removido !== null)
      setItem((atual) => (atual.id === id ? ITEM_VAZIO : atual));
  }

  async function buscar(
    nome: string,
    texto: string,
  ): Promise<{ valor: string; rotulo: string }[]> {
    if (!consultar || texto.trim() === "") return [];
    try {
      const resposta = await consultar(nome, { q: texto }, Opcoes);
      return resposta.opcoes;
    } catch {
      return [];
    }
  }

  const titulo =
    dados?.titulo ??
    (aberto.id === ""
      ? "Novo orçamento"
      : (aberto.tipo === "pedido" ? "Pedido " : "Orçamento ") + aberto.id);
  const doServidor = dados?.arquivos !== undefined;
  return (
    <Janela
      aberta
      titulo={titulo}
      largura={1200}
      alta
      suja={suja}
      aoFechar={aoFechar}
      rodape={
        pergunta ? (
          <>
            <span className="tw:mr-auto tw:font-medium tw:whitespace-pre-line tw:text-atencao">
              {pergunta.texto}
            </span>
            <Botao
              onClick={() => {
                pergunta.aoNao?.();
                setPergunta(null);
              }}
            >
              Não
            </Botao>
            <Botao
              variante="primario"
              autoFocus
              onClick={() => {
                const sim = pergunta.aoSim;
                setPergunta(null);
                sim();
              }}
            >
              {pergunta.sim}
            </Botao>
          </>
        ) : (
          <>
            <Botao
              className="tw:mr-auto"
              disabled={!doServidor}
              motivo={doServidor ? undefined : AINDA_NAO_GRAVA}
              onClick={() => setAnexos((atual) => !atual)}
            >
              {"Anexos " + (dados?.anexos ?? 0)}
            </Botao>
            {dados?.aprovar && (
              <Botao
                disabled={!dados.aprovar.permitido || enviando}
                motivo={enviando ? "Enviando…" : dados.aprovar.motivo}
                onClick={() => void comando("aprovar", { tipo: "orcamento" })}
              >
                {enviando ? "Enviando…" : "Pedir aprovação"}
              </Botao>
            )}
            {aberto.tipo === "orcamento" && dados?.somenteLeitura !== true && (
              <Botao
                disabled={
                  dados?.gerar?.permitido !== true || foraDaAlcada || enviando
                }
                motivo={
                  enviando
                    ? "Gerando o pedido…"
                    : foraDaAlcada
                      ? FORA_DA_ALCADA
                      : (dados?.gerar?.motivo ?? AINDA_NAO_GRAVA)
                }
                onClick={() => void gerarPedido()}
              >
                {enviando ? "Gerando o pedido…" : "Gerar Pedido"}
              </Botao>
            )}
            {dados?.separar && (
              <Botao
                disabled={!dados.separar.permitido || enviando || suja}
                motivo={
                  suja ? "Grave as alterações antes." : dados.separar.motivo
                }
                onClick={() => void separar()}
              >
                Enviar para separação
              </Botao>
            )}
            {dados?.liberar && (
              <Botao
                disabled={!dados.liberar.permitido || enviando || suja}
                motivo={
                  enviando
                    ? "Liberando…"
                    : suja
                      ? "Grave as alterações antes de liberar."
                      : dados.liberar.motivo
                }
                onClick={() => void liberar()}
              >
                Liberar para Expedição
              </Botao>
            )}
            <Botao
              onClick={aoFechar}
              variante={dados?.somenteLeitura === true ? "primario" : undefined}
            >
              Fechar
            </Botao>
            {dados?.somenteLeitura !== true && (
              <Botao
                variante="primario"
                atalho={ATALHOS.gravar}
                disabled={!editavel || enviando}
                motivo={
                  enviando ? "Gravando…" : editavel ? undefined : motivoGravar
                }
                onClick={() => void gravar()}
              >
                {enviando ? "Gravando…" : "Gravar"}
              </Botao>
            )}
          </>
        )
      }
    >
      {documento.error ? (
        <Aviso tom="erro">{mensagemDe(documento.error)}</Aviso>
      ) : dados && campos ? (
        <Corpo
          documento={comAlcada ?? dados}
          aoAbrir={aoAbrir}
          editavel={editavel}
          editavelItens={editavelItens}
          motivo={motivoItens}
          campos={campos}
          aoCampos={mudarCampos}
          erros={erros}
          aoBuscarCliente={(texto) => buscar("clientes", texto)}
          aoBuscarProduto={(texto) => buscar("produtos", texto)}
          aoBuscarTransportadora={(texto) => buscar("transportadoras", texto)}
          item={item}
          aoItem={setItem}
          aoEnviarItem={() => void enviarItem()}
          aoRemoverItem={(id) => void removerItem(id)}
          marcados={marcados}
          aoMarcar={(chaves, marcar) =>
            setMarcados((atuais) => {
              const proximos = new Set(atuais);
              for (const chave of chaves) {
                if (marcar) proximos.add(chave);
                else proximos.delete(chave);
              }
              return proximos;
            })
          }
          aoConfirmar={(valor) => void confirmarItens(valor)}
          enviando={enviando}
          produtoRef={produtoRef}
          aviso={aviso}
          secao={secao}
          aoSecao={setSecao}
          foco={foco}
          anexos={anexos}
          aoAnexo={(descricao, nome) =>
            void comando("anexo", { tipo: dados.tipo, descricao, nome })
          }
          aoAbrirArquivo={async (id, tipo) => {
            if (!consultar) return;
            try {
              const arquivo = await consultar(
                "arquivo",
                tipo === "cliente" ? { origem: "cliente", id } : { tipo, id },
                z.object({ nome: z.string(), descricao: z.string() }),
              );
              setAviso({
                tom: "info",
                texto: arquivo.descricao + " (" + arquivo.nome + ")",
              });
            } catch (erro) {
              setAviso({ tom: "erro", texto: mensagemDe(erro) });
            }
          }}
          aoParcela={
            editavel
              ? (numero, campos) =>
                  void comando("parcela", {
                    tipo: dados.tipo,
                    numero,
                    ...campos,
                  })
              : undefined
          }
          previa={
            condicaoNova === ""
              ? undefined
              : {
                  condicao: condicaoNova,
                  dados: previa.data,
                  erro: previa.error ? mensagemDe(previa.error) : "",
                }
          }
        />
      ) : (
        <Carregando />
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
  erros,
  aoBuscarCliente,
  aoBuscarProduto,
  aoBuscarTransportadora,
  item,
  aoItem,
  aoEnviarItem,
  aoRemoverItem,
  marcados,
  aoMarcar,
  aoConfirmar,
  enviando,
  produtoRef,
  aviso,
  secao,
  aoSecao,
  foco,
  anexos,
  aoAnexo,
  aoAbrirArquivo,
  aoParcela,
  previa,
}: {
  documento: Documento;
  aoAbrir: (tipo: Tipo, id: string) => void;
  editavel: boolean;
  editavelItens: boolean;
  motivo: string;
  campos: Campos;
  aoCampos: (campos: Campos) => void;
  erros: Record<string, string>;
  aoBuscarCliente: (
    texto: string,
  ) => Promise<{ valor: string; rotulo: string }[]>;
  aoBuscarProduto: (
    texto: string,
  ) => Promise<{ valor: string; rotulo: string }[]>;
  aoBuscarTransportadora: (
    texto: string,
  ) => Promise<{ valor: string; rotulo: string }[]>;
  item: ItemRascunho;
  aoItem: (item: ItemRascunho) => void;
  aoEnviarItem: () => void;
  aoRemoverItem: (id: string) => void;
  marcados: ReadonlySet<string>;
  aoMarcar: (chaves: string[], marcar: boolean) => void;
  aoConfirmar: (valor: "S" | "N") => void;
  enviando: boolean;
  produtoRef: React.RefObject<HTMLDivElement | null>;
  aviso: { tom: "erro" | "info"; texto: string };
  secao: string;
  aoSecao: (id: string) => void;
  foco: { id: string; vez: number } | null;
  anexos: boolean;
  aoAnexo: (descricao: string, nome: string) => void;
  aoAbrirArquivo: (id: string, tipo: string) => void;
  aoParcela?: (numero: string, campos: Record<string, string>) => void;
  previa?: PreviaDaCondicao;
}) {
  const [novoAnexo, setNovoAnexo] = React.useState({ descricao: "", nome: "" });
  const raiz = React.useRef<HTMLDivElement>(null);
  // Só o orçamento gravado confirma itens; a linha confirmada fica verde.
  const confirma =
    documento.tipo === "orcamento" &&
    documento.id !== "" &&
    documento.itens.length > 0 &&
    documento.somenteLeitura !== true;
  const confirmados = React.useMemo(
    () =>
      new Set(
        documento.itens
          .filter((linha) => linha.confirmado === true)
          .map((linha) => linha.id),
      ),
    [documento.itens],
  );
  React.useEffect(() => {
    if (!foco) return;
    const campo = raiz.current?.querySelector(
      "[data-fx-campo='" + CSS.escape(foco.id) + "']",
    );
    campo?.querySelector<HTMLElement>(FOCAVEL)?.focus();
  }, [foco]);
  return (
    <div
      ref={raiz}
      data-fx-documento={documento.tipo + "-" + (documento.id || "novo")}
      className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-3 tw:overflow-hidden"
    >
      {aviso.texto !== "" && (
        <Aviso tom={aviso.tom}>
          <span className="tw:whitespace-pre-line">{aviso.texto}</span>
        </Aviso>
      )}
      {anexos && (
        <section
          aria-label="Anexos"
          className="tw:flex tw:shrink-0 tw:flex-col tw:gap-2 tw:rounded-md tw:border tw:border-line tw:p-2"
        >
          {(documento.arquivos ?? []).length === 0 ? (
            <p className="tw:text-muted">Nenhum anexo.</p>
          ) : (
            <ul className="tw:flex tw:list-none tw:flex-col tw:gap-1 tw:p-0">
              {(documento.arquivos ?? []).map((arquivo) => (
                <li key={arquivo.id + arquivo.nome}>
                  <button
                    type="button"
                    className="tw:text-left"
                    onClick={() =>
                      aoAbrirArquivo(
                        arquivo.id,
                        arquivo.somenteLeitura ? "cliente" : documento.tipo,
                      )
                    }
                  >
                    {arquivo.descricao || arquivo.nome}
                    {arquivo.somenteLeitura ? " (cliente)" : ""}
                    <span className="tw:text-muted">
                      {" "}
                      · {arquivo.quem} · {arquivo.quando}
                    </span>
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
                <Entrada
                  value={novoAnexo.descricao}
                  onChange={(evento) =>
                    setNovoAnexo({
                      ...novoAnexo,
                      descricao: evento.target.value,
                    })
                  }
                />
              </Campo>
              <Campo nome="Arquivo" rotulo="Arquivo">
                <Entrada
                  value={novoAnexo.nome}
                  onChange={(evento) =>
                    setNovoAnexo({ ...novoAnexo, nome: evento.target.value })
                  }
                />
              </Campo>
              <Botao type="submit">Incluir anexo</Botao>
            </form>
          )}
        </section>
      )}
      <div className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:gap-3">
        <GrupoDeAbas
          valor={secao}
          aoMudar={aoSecao}
          className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col"
        >
          <ListaDeAbas
            rotulo="Seções do documento"
            className="tw:border-b tw:border-line"
            abas={SECOES.map((daSecao) => ({
              id: daSecao.id,
              rotulo: daSecao.rotulo,
              erros: contagemDe(daSecao.id, erros),
            }))}
          />
          <PainelDeAba
            id="itens"
            manterMontada
            className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-3 tw:overflow-hidden tw:pt-3"
          >
            <div
              className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-3"
              onKeyDown={(evento) => {
                if (!editavelItens) return;
                if (evento.key === "Insert") {
                  evento.preventDefault();
                  produtoRef.current?.querySelector("input")?.focus();
                }
                if (
                  evento.key === "Delete" &&
                  evento.target instanceof HTMLElement &&
                  evento.target.closest("table")
                ) {
                  const id = chaveDaLinha(evento.target);
                  if (id !== "") {
                    evento.preventDefault();
                    aoRemoverItem(id);
                  }
                }
              }}
            >
              {editavel ? (
                <CabecalhoEditavel
                  documento={documento}
                  campos={campos}
                  aoMudar={aoCampos}
                  aoBuscarCliente={aoBuscarCliente}
                />
              ) : (
                <Cabecalho documento={documento} />
              )}
              <Campo
                nome="Observação"
                rotulo="Observação"
                desabilitado={!editavel}
                className="tw:shrink-0"
              >
                <AreaDeTexto
                  disabled={!editavel}
                  value={campos.observacao}
                  onChange={(evento) =>
                    aoCampos({ ...campos, observacao: evento.target.value })
                  }
                />
              </Campo>
              {documento.somenteLeitura !== true && (
                <EntradaDeItem
                  editavel={editavelItens}
                  motivo={motivo}
                  item={item}
                  aoMudar={aoItem}
                  aoEnviar={aoEnviarItem}
                  produtoRef={produtoRef}
                  aoBuscarProduto={aoBuscarProduto}
                />
              )}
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
                          const achado = documento.itens.find(
                            (atual) => atual.id === linha.chave,
                          );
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
                  marcadas={confirma ? marcados : undefined}
                  aoMarcar={confirma ? aoMarcar : undefined}
                  destacadas={confirmados}
                  vazio={<Vazio titulo="Nenhum item" />}
                />
                <AjudaDosItens
                  quantidade={documento.itens.length}
                  atalhos={documento.somenteLeitura !== true}
                >
                  {confirma && (
                    <>
                      <span className="tw:text-success">
                        {confirmados.size +
                          " de " +
                          documento.itens.length +
                          " confirmados"}
                      </span>
                      <Botao
                        disabled={marcados.size === 0 || enviando}
                        motivo={
                          marcados.size === 0
                            ? "Marque os itens na grade."
                            : undefined
                        }
                        onClick={() => aoConfirmar("N")}
                      >
                        Tirar confirmação
                      </Botao>
                      <Botao
                        variante="primario"
                        disabled={marcados.size === 0 || enviando}
                        motivo={
                          marcados.size === 0
                            ? "Marque os itens na grade."
                            : undefined
                        }
                        onClick={() => aoConfirmar("S")}
                      >
                        {marcados.size === 0
                          ? "Confirmar itens"
                          : "Confirmar " + itens(marcados.size)}
                      </Botao>
                    </>
                  )}
                </AjudaDosItens>
              </div>
            </div>
          </PainelDeAba>
          <PainelDeAba
            id="frete"
            manterMontada
            className="tw:min-h-0 tw:flex-1 tw:overflow-auto tw:pt-3"
          >
            <SecaoDeFrete
              documento={documento}
              editavel={editavel}
              campos={campos}
              aoCampos={aoCampos}
              erros={erros}
              aoBuscarTransportadora={aoBuscarTransportadora}
            />
          </PainelDeAba>
          <PainelDeAba
            id="parcelas"
            manterMontada
            className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:pt-3"
          >
            <SecaoDeParcelas
              documento={documento}
              editavel={editavel}
              campos={campos}
              aoCampos={aoCampos}
              aoParcela={aoParcela}
              previa={previa}
            />
          </PainelDeAba>
        </GrupoDeAbas>
        <Resumo documento={documento} aoAbrir={aoAbrir} />
      </div>
    </div>
  );
}

function CabecalhoEditavel({
  documento,
  campos,
  aoMudar,
  aoBuscarCliente,
}: {
  documento: Documento;
  campos: Campos;
  aoMudar: (campos: Campos) => void;
  aoBuscarCliente: (
    texto: string,
  ) => Promise<{ valor: string; rotulo: string }[]>;
}) {
  const pedido = documento.tipo === "pedido";
  return (
    <div className="tw:grid tw:shrink-0 tw:grid-cols-12 tw:gap-x-3 tw:gap-y-2.5">
      {pedido ? (
        <Leitura
          rotulo="Cliente"
          valor={documento.cliente}
          span="tw:col-span-5"
        />
      ) : (
        <Campo nome="Cliente" rotulo="Cliente" className="tw:col-span-5">
          <Procura
            key={documento.id + ":" + campos.clienteId}
            aoBuscar={aoBuscarCliente}
            opcoes={
              campos.clienteId === ""
                ? []
                : [{ valor: campos.clienteId, rotulo: campos.cliente }]
            }
            defaultValue={campos.clienteId}
            placeholder="Nome do cliente"
            semResultado="Nada casou."
            aoMudar={(valor, rotulo) =>
              aoMudar({ ...campos, clienteId: valor, cliente: rotulo ?? "" })
            }
          />
        </Campo>
      )}
      <Leitura
        rotulo="CNPJ/CPF"
        valor={documento.documentoCliente}
        span="tw:col-span-3"
      />
      <Leitura
        rotulo="Lista de preço"
        valor={documento.listaPreco}
        span="tw:col-span-2"
      />
      <Leitura
        rotulo="Vendedor"
        valor={documento.vendedor}
        span="tw:col-span-2"
      />
      <Leitura
        rotulo="Emissão"
        valor={documento.emissao}
        span="tw:col-span-2"
      />
      <Campo nome="Validade" rotulo="Validade" className="tw:col-span-2">
        <Entrada
          value={campos.validade}
          className={
            emAberto(documento) && dataVencida(campos.validade)
              ? CLASSE_VENCIDA
              : undefined
          }
          title={
            emAberto(documento) && dataVencida(campos.validade)
              ? "Validade vencida."
              : undefined
          }
          onChange={(evento) =>
            aoMudar({ ...campos, validade: evento.target.value })
          }
        />
      </Campo>
      <Campo nome="Destino" rotulo="Destino" className="tw:col-span-3">
        <Escolha
          key={documento.tipo + documento.id + ":" + (documento.destino ?? "")}
          opcoes={documento.destinos ?? []}
          defaultValue={campos.destino}
          placeholder="Padrão do cliente"
          aoMudar={(valor) => aoMudar({ ...campos, destino: valor })}
        />
      </Campo>
      <Campo
        nome="Ordem de compra"
        rotulo="Ordem de compra"
        className="tw:col-span-3"
      >
        <Entrada
          value={campos.ordemCompra}
          onChange={(evento) =>
            aoMudar({ ...campos, ordemCompra: evento.target.value })
          }
        />
      </Campo>
      <Campo
        nome="Prazo de entrega"
        rotulo="Prazo de entrega"
        className="tw:col-span-2"
      >
        {/* No pedido a coluna é data (T005_Prazo_Entrega); no orçamento, texto livre. */}
        <Entrada
          value={campos.prazoEntrega}
          mascara={documento.tipo === "pedido" ? "data" : undefined}
          onChange={(evento) =>
            aoMudar({ ...campos, prazoEntrega: evento.target.value })
          }
        />
      </Campo>
    </div>
  );
}

export default function JanelaDoCrm({
  fonte,
  chave,
  aba,
  aoFechar,
}: PropsDaJanelaLivre) {
  // A pilha de documentos: a linha da lista abre o primeiro, e cada vínculo empilha outro.
  const [pilha, setPilha] = React.useState<Aberto[]>([
    { tipo: aba === "pedidos" ? "pedido" : "orcamento", id: chave },
  ]);

  // O documento que já está na pilha não abre de novo: as janelas acima dele fecham e ele volta
  // à frente. Sem isso, orçamento → pedido → orçamento → pedido empilhava janelas sem fim.
  function abrir(tipo: Tipo, id: string) {
    setPilha((atual) => {
      const aberto = atual.findIndex(
        (item) => item.tipo === tipo && item.id === id,
      );
      return aberto >= 0
        ? atual.slice(0, aberto + 1)
        : [...atual, { tipo, id }];
    });
  }

  return (
    <>
      {pilha.map((aberto, indice) => (
        <JanelaDoDocumento
          key={indice + ":" + aberto.tipo + ":" + aberto.id}
          aberto={aberto}
          fonte={fonte}
          aoFechar={
            indice === 0
              ? aoFechar
              : () => setPilha((atual) => atual.slice(0, indice))
          }
          aoAbrir={abrir}
          aoTrocar={(id) =>
            setPilha((atual) =>
              atual.map((item, i) => (i === indice ? { ...item, id } : item)),
            )
          }
        />
      ))}
    </>
  );
}

// As análises (ven/analiseorcamento e ven/analisepedido) abrem o documento nesta mesma janela,
// pela rota delas, que responde só a leitura (somenteLeitura). A aba diz o tipo da linha. Ficam
// aqui, e não num arquivo à parte, para o código do C.R.M. seguir num pedaço só.
export function JanelaDaAnaliseDeOrcamento(props: PropsDaJanelaLivre) {
  return <JanelaDoCrm {...props} aba="" />;
}

export function JanelaDaAnaliseDePedido(props: PropsDaJanelaLivre) {
  return <JanelaDoCrm {...props} aba="pedidos" />;
}
