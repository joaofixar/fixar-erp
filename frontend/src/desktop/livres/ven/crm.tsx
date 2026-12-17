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
import { Escolha, type Opcao } from "../../componentes/Escolha";
import {
  dataVencida,
  Grade,
  type ColunaDaGrade,
} from "../../componentes/Grade";
import { Janela, useJanelaNaAba } from "../../componentes/Janela";
import { ItemDaBarra, MenuDaBarra } from "../../componentes/MenuDaBarra";
import type { Hospede } from "../../tela/hospede";
import { SecaoDoInspetor, useRegiao } from "../../tela/regiao";
import { createPortal } from "react-dom";
import { Abas } from "../../componentes/Abas";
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
import { JanelaDeEmail } from "../etc/email";
import type { PropsDaJanelaLivre } from "../registro";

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
  contatoId: z.optional(z.string()),
  contato: z.optional(z.string()),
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
    // O que o recálculo gravou: IPI e ST somam no total; ICMS, PIS e COFINS já estão no preço.
    tributos: z.optional(
      z.object({ ipi: z.string(), st: z.string(), icms: z.string(), pis: z.string(), cofins: z.string(), total: z.string(), percentual: z.string() }),
    ),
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
      embalagem: z.optional(z.string()),
      codigoCliente: z.optional(z.string()),
      ocCliente: z.optional(z.string()),
      itemOc: z.optional(z.string()),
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
const AINDA_NAO_GRAVA =
  "A inclusão e a edição ainda não estão no desktop novo.";

// O que a célula da grade de itens edita no lugar (feedback do vendedor, 17/12/2026).
type CampoDaCelula = "quantidade" | "desconto" | "precoVenda" | "codigoCliente" | "ocCliente" | "itemOc";
type AoCelula = (item: string, campo: CampoDaCelula, texto: string) => void;

// Marca, OC, OP e Estoque são as da grade de itens (ven001/grid.php:351, 358 e 382; ven002/grid.php:316, 323, 324 e 329).
// A OP só existe na grade do pedido. Com preço bruto, os rótulos de preço são os da grade (ven001/grid.php:408-411).
// A coluna OC do legado é a quantidade em compra; a ordem de compra do cliente fica em "OC cliente"
// e "It. OC" (Num. OC e Item OC do item). Cód. cli. é o "Código cliente" (T004/T006_Codigo_Substituto).
// Com aoCelula, Qtde, Desc. %, Preço venda, Cód. cli. e a OC do cliente editam na célula (Enter ou F2).
function colunasDoItem(documento: Documento, aoCelula?: AoCelula, soCodigo = false): ColunaDaGrade[] {
  const direita = { alinhar: "direita" as const, estreita: true };
  const editor = (campo: CampoDaCelula, rotulo: string, numero: boolean): ColunaDaGrade["editor"] =>
    aoCelula && (!soCodigo || campo === "codigoCliente" || campo === "ocCliente" || campo === "itemOc")
      ? (linha, sair) => {
          const atual = documento.itens.find((item) => item.id === linha.chave);
          return (
            <EditorDaParcela
              valor={(campo === "precoVenda" ? atual?.precoVenda : atual?.[campo]) ?? ""}
              numero={numero}
              rotulo={rotulo + " do item " + (atual?.item ?? "")}
              aoGravar={(texto) => aoCelula(linha.chave, campo, texto)}
              sair={sair}
            />
          );
        }
      : undefined;
  const precos: ColunaDaGrade[] = documento.precoBruto
    ? [
        { id: "precoTabela", rotulo: "Tabela", ...direita },
        { id: "desconto", rotulo: "% Desc", ...direita, editor: soCodigo ? undefined : editor("desconto", "Desconto", true) },
        { id: "precoVenda", rotulo: "Preço", ...direita, editor: soCodigo ? undefined : editor("precoVenda", "Preço", true) },
        { id: "total", rotulo: "Total", ...direita },
      ]
    : [
        { id: "precoTabela", rotulo: "Preço tabela", ...direita },
        { id: "desconto", rotulo: "Desc. %", ...direita, editor: soCodigo ? undefined : editor("desconto", "Desconto", true) },
        { id: "precoVenda", rotulo: "Preço venda", ...direita, editor: soCodigo ? undefined : editor("precoVenda", "Preço", true) },
        { id: "total", rotulo: "Total", ...direita },
      ];
  const meio: ColunaDaGrade[] = [
    { id: "marca", rotulo: "Marca", estreita: true },
    { id: "oc", rotulo: "Em compra", ...direita },
    ...(documento.tipo === "pedido"
      ? [{ id: "op", rotulo: "OP", ...direita }]
      : []),
    { id: "estoque", rotulo: "Estoque", ...direita },
  ];
  return [
    { id: "item", rotulo: "It", estreita: true },
    { id: "codigo", rotulo: "Código", estreita: true },
    { id: "codigoCliente", rotulo: "Cód. cli.", estreita: true, editor: editor("codigoCliente", "Código do cliente", false) },
    { id: "produto", rotulo: "Produto" },
    { id: "cfop", rotulo: "CFOP", estreita: true },
    { id: "ocCliente", rotulo: "OC cliente", estreita: true, editor: editor("ocCliente", "OC do cliente", false) },
    { id: "itemOc", rotulo: "It. OC", ...direita, editor: editor("itemOc", "Item da OC", true) },
    ...meio,
    { id: "unidade", rotulo: "Un", estreita: true },
    { id: "embalagem", rotulo: "Emb.", ...direita },
    { id: "quantidade", rotulo: "Qtde", ...direita, editor: soCodigo ? undefined : editor("quantidade", "Quantidade", true) },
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
    item.codigoCliente ?? "",
    item.produto,
    item.cfop ?? "",
    item.ocCliente ?? "",
    item.itemOc ?? "",
    ...meio,
    item.unidade,
    item.embalagem ?? "",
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

// As colunas da busca do item, na ordem dos extras de buscarProdutos.
const CABECALHO_DA_BUSCA = ["Un", "Emb.", "Estoque livre", "Preço"];

const ProdutosAchados = z.object({
  opcoes: z.array(
    z.object({
      valor: z.string(),
      rotulo: z.string(),
      unidade: z.optional(z.string()),
      preco: z.optional(z.string()),
      estoque: z.optional(z.string()),
      embalagem: z.optional(z.string()),
      semEstoque: z.optional(z.boolean()),
    }),
  ),
});

const ITEM_VAZIO: ItemRascunho = {
  id: "",
  produto: "",
  texto: "",
  quantidade: "",
  desconto: "",
  preco: "",
};

// "1.234,56" → 1234.56; o que não é número volta null.
function numeroDaTela(texto: string): number | null {
  const limpo = texto.trim().replace(/\./g, "").replace(",", ".");
  if (limpo === "") return null;
  const valor = Number(limpo);
  return Number.isFinite(valor) ? valor : null;
}

function numeroNaTela(valor: number): string {
  return valor.toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2, useGrouping: false });
}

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
              cabecalho={CABECALHO_DA_BUSCA}
              aoMudar={(valor, rotulo, opcao) => {
                if (valor === "" || valor === "atual") {
                  aoMudar({
                    ...item,
                    produto: "",
                    texto: valor === "atual" ? item.texto : "",
                  });
                  return;
                }
                aoMudar({ ...item, produto: valor, texto: rotulo ?? "", preco: opcao?.dados?.preco || item.preco });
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
  // O contato do cabeçalho (T003/T005_D013_Id). Só vai no gravar quando a pessoa escolheu: sem
  // escolha o servidor mantém, ou põe o primeiro do cliente no documento novo e na troca de cliente.
  contatoId: string;
  contato: string;
  contatoMudou: boolean;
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
    contatoId: documento.contatoId ?? "",
    contato: documento.contato ?? "",
    contatoMudou: false,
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
  bancada,
}: {
  aberto: Aberto;
  fonte: Fonte;
  aoFechar: () => void;
  aoAbrir: (tipo: Tipo, id: string) => void;
  aoTrocar: (id: string) => void;
  // A aba da bancada em que o documento se desenha no modelo F (ADR 0054): comandos no topo,
  // inspetor e painel da bancada. Sem ela, a janela modal de sempre.
  bancada?: Hospede;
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
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [secao, setSecao] = React.useState<string>("itens");
  const [foco, setFoco] = React.useState<{ id: string; vez: number } | null>(
    null,
  );
  const [anexos, setAnexos] = React.useState(false);
  // A janela Enviar por e-mail (o módulo de e-mail, docs/adr/0062), sobre o documento gravado.
  const [email, setEmail] = React.useState(false);
  // O item com o foco na grade: o inspetor mostra, e o Excluir item da barra remove.
  const [itemFocado, setItemFocado] = React.useState("");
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
      // Item novo, alterado ou removido muda os impostos; o gravar do cabeçalho também (cliente,
      // destino, frete). O servidor recalcula os impostos dos itens, os totais e as parcelas.
      if (
        (nome === "gravar" ||
          (nome === "item" && dadosPost.acao !== "confirmar")) &&
        chave !== "" &&
        (dadosPost.tipo === "orcamento" || dadosPost.tipo === "pedido")
      ) {
        const recalculo = await fonte
          .comando("recalcular", chave, { tipo: dadosPost.tipo })
          .catch(
            (erro: unknown): Gravacao => ({
              ok: false,
              geral: mensagemDe(erro),
            }),
          );
        if (!recalculo.ok)
          setAviso({
            tom: "erro",
            texto: (texto ? texto + "\n\n" : "") + textoDo(recalculo),
          });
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
    if (campos.contatoMudou) post.contato = campos.contatoId;
    const chaveNova = await comando("gravar", post);
    if (chaveNova === null) return;
    if (dados.id === "" && chaveNova !== "") aoTrocar(chaveNova);
  }

  // O servidor confere a alçada de novo contra o que foi aprovado (GerarPedido::gerar) e recusa
  // com o motivo quando o orçamento saiu dela.
  async function gerarPedido() {
    if (!dados || dados.tipo !== "orcamento") return;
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

  // O caminho do botão Faturar do ven002 (content.php:606-750), no servidor (Liberacao.php):
  // confere, pergunta, e libera direto para a Separação ou manda para a análise de crédito. Fora
  // da alçada, oferece pedir aprovação.
  async function liberar(confirmado = false) {
    if (!dados || dados.tipo !== "pedido" || !fonte.comando) return;
    const id = dados.id;
    const comandar = fonte.comando.bind(fonte);
    setAviso({ tom: "erro", texto: "" });
    const resposta = await passo(() =>
      comandar("liberar", id, confirmado ? { confirmado: "S" } : {}),
    );
    if (!resposta) return;
    if (resposta.ok) {
      const renovado = await documento.refetch();
      void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
      setAviso({
        tom: "info",
        texto:
          renovado.data?.status === "Financeiro"
            ? "O cliente tem restrições de crédito: o pedido foi para a análise de crédito."
            : "Pedido liberado e enviado para a separação.",
      });
      return;
    }
    if (resposta.confirmar) {
      setPergunta({
        texto: resposta.confirmar,
        sim: "Liberar",
        aoSim: () => void liberar(true),
      });
      return;
    }
    const alcada = resposta.erros?.alcada;
    if (alcada) {
      await atualizar();
      setPergunta({
        texto: alcada + "\n\nPedir aprovação?",
        sim: "Pedir aprovação",
        aoSim: () => void pedirAprovacao(id),
      });
      return;
    }
    setAviso({ tom: "erro", texto: textoDo(resposta) });
    await atualizar();
  }

  async function pedirAprovacao(id: string) {
    if (!fonte.comando) return;
    const comandar = fonte.comando.bind(fonte);
    const resposta = await passo(() => comandar("pedirAnalise", id, {}));
    if (!resposta) return;
    setAviso(
      resposta.ok
        ? { tom: "info", texto: "Pedido enviado para a análise comercial." }
        : { tom: "erro", texto: textoDo(resposta) },
    );
    await atualizar();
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

  // A edição na célula da grade de itens. Qtde, desconto e preço passam pelo mesmo "item"
  // (alterar) do formulário, e o servidor recalcula impostos, totais e parcelas; o código e a OC
  // do cliente têm comando próprio e não mexem em valor.
  async function editarCelula(id: string, campo: CampoDaCelula, texto: string) {
    if (!dados) return;
    if (campo === "codigoCliente") {
      await comando("codigoCliente", { tipo: dados.tipo, item: id, codigo: texto });
      return;
    }
    if (campo === "ocCliente" || campo === "itemOc") {
      await comando("ocDoItem", { tipo: dados.tipo, item: id, [campo === "ocCliente" ? "oc" : "itemOc"]: texto });
      return;
    }
    const atual = dados.itens.find((linha) => linha.id === id);
    if (!atual || !editavelItens) return;
    let preco = atual.precoVenda;
    let desconto = atual.desconto;
    if (campo === "precoVenda") preco = texto;
    if (campo === "desconto") {
      // O desconto parte do preço de tabela: o preço de venda acompanha.
      desconto = texto;
      const tabela = numeroDaTela(atual.precoTabela);
      const percentual = numeroDaTela(texto);
      if (tabela !== null && percentual !== null && percentual >= 0 && percentual < 100)
        preco = numeroNaTela(Math.round(tabela * (1 - percentual / 100) * 100) / 100);
    }
    await comando("item", {
      tipo: dados.tipo,
      acao: "alterar",
      item: id,
      produto: "",
      quantidade: campo === "quantidade" ? texto : atual.quantidade,
      desconto,
      preco,
      descricao: atual.produto,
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

  // A busca do item traz embalagem, estoque livre e o Preço 1 (decisão do Jhon, 17/12/2026); o preço
  // vai para o item ao escolher, e o vendedor ainda pode mudar.
  async function buscarProdutos(texto: string): Promise<Opcao[]> {
    if (!consultar || texto.trim() === "") return [];
    try {
      const resposta = await consultar("produtos", { q: texto }, ProdutosAchados);
      return resposta.opcoes.map((achado) => ({
        valor: achado.valor,
        rotulo: achado.rotulo,
        extras: [
          { texto: achado.unidade ?? "" },
          { texto: achado.embalagem ?? "" },
          { texto: achado.estoque ?? "", perigo: achado.semEstoque === true },
          { texto: achado.preco ?? "" },
        ],
        dados: { preco: achado.preco ?? "" },
      }));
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
  const somenteLeitura = dados?.somenteLeitura === true;
  // O próximo passo do documento: o botão do fim do FLUXO no inspetor e o F9 da barra.
  const proximo =
    aberto.tipo === "orcamento" && !somenteLeitura
      ? {
          rotulo: enviando ? "Gerando o pedido…" : "Gerar pedido",
          permitido: dados?.gerar?.permitido === true && !enviando,
          motivo: enviando ? "Gerando o pedido…" : (dados?.gerar?.motivo ?? AINDA_NAO_GRAVA),
          fazer: () => void gerarPedido(),
        }
      : dados?.liberar
        ? {
            rotulo: "Liberar para expedição",
            permitido: dados.liberar.permitido && !enviando && !suja,
            motivo: enviando ? "Liberando…" : suja ? "Grave as alterações antes de liberar." : dados.liberar.motivo,
            fazer: () => void liberar(),
          }
        : undefined;
  // Imprimir (ADR 0063): o servidor confere o documento e devolve o link assinado do PDF, que vale 30
  // dias. Baixar abre o link; WhatsApp abre a conversa com o celular do contato e o link no texto.
  // A aba nasce no clique: aberta depois da resposta, o navegador a bloquearia.
  async function imprimir(modo: "baixar" | "whatsapp") {
    if (!consultar || aberto.id === "") return;
    const aba = window.open("about:blank", "_blank");
    try {
      const link = await consultar(
        "pdf",
        { tipo: aberto.tipo, id: aberto.id },
        z.object({ caminho: z.string(), nome: z.string(), telefone: z.string(), texto: z.string() }),
      );
      const url = window.location.origin + link.caminho;
      const destino =
        modo === "baixar"
          ? url
          : "https://wa.me/" + link.telefone + "?text=" + encodeURIComponent(link.texto + " " + url);
      if (aba) aba.location.href = destino;
      else window.location.assign(destino);
      if (modo === "whatsapp" && link.telefone === "") {
        setAviso({ tom: "info", texto: "O cliente não tem celular no cadastro: escolha o contato no WhatsApp." });
      }
    } catch (erro) {
      aba?.close();
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    }
  }
  const comandosDaBarra = bancada ? (
    <>
      {!somenteLeitura && (
        <Botao
          variante="comandoPrimario"
          icone="gravar"
          atalho={ATALHOS.gravar}
          disabled={!editavel || enviando}
          motivo={enviando ? "Gravando…" : editavel ? undefined : motivoGravar}
          onClick={() => void gravar()}
        >
          {enviando ? "Gravando…" : "Gravar"}
        </Botao>
      )}
      {dados?.aprovar && (
        <Botao
          variante="comando"
          icone="confirmar"
          disabled={!dados.aprovar.permitido || enviando}
          motivo={enviando ? "Enviando…" : dados.aprovar.motivo}
          onClick={() => void comando("aprovar", { tipo: "orcamento" })}
        >
          Pedir aprovação
        </Botao>
      )}
      {proximo && (
        <Botao
          variante="comando"
          icone="executar"
          atalho={ATALHOS.proximoPasso}
          disabled={!proximo.permitido}
          motivo={proximo.permitido ? undefined : proximo.motivo}
          onClick={proximo.fazer}
        >
          {proximo.rotulo}
        </Botao>
      )}
      {dados?.separar && (
        <Botao
          variante="comando"
          icone="executar"
          disabled={!dados.separar.permitido || enviando || suja}
          motivo={suja ? "Grave as alterações antes." : dados.separar.motivo}
          onClick={() => void separar()}
        >
          Enviar para separação
        </Botao>
      )}
      {aberto.id !== "" && (
        <MenuDaBarra rotulo="Imprimir" icone="imprimir" dica="PDF do documento no visual do FX" data-fx-comando-imprimir="">
          <ItemDaBarra icone="exportar" aoEscolher={() => void imprimir("baixar")}>
            Baixar PDF
          </ItemDaBarra>
          <ItemDaBarra icone="whatsapp" aoEscolher={() => void imprimir("whatsapp")}>
            Enviar pelo WhatsApp
          </ItemDaBarra>
          <ItemDaBarra
            icone="email"
            atalho={ATALHOS.email}
            disabled={!dados || suja}
            motivo={suja ? "Grave as alterações antes de enviar." : undefined}
            aoEscolher={() => setEmail(true)}
          >
            Enviar por e-mail
          </ItemDaBarra>
        </MenuDaBarra>
      )}
      {!somenteLeitura && (
        <>
          <span aria-hidden className="tw:mx-1 tw:h-4 tw:w-px tw:bg-line" />
          <Botao
            variante="comando"
            icone="incluir"
            disabled={!editavelItens}
            motivo={editavelItens ? undefined : motivoItens}
            onClick={() => produtoRef.current?.querySelector("input")?.focus()}
          >
            Item <kbd data-fx-tecla="">Ins</kbd>
          </Botao>
          <Botao
            variante="comando"
            icone="excluir"
            disabled={!editavelItens || itemFocado === ""}
            motivo={!editavelItens ? motivoItens : itemFocado === "" ? "Escolha o item na grade." : undefined}
            onClick={() => void removerItem(itemFocado)}
          >
            Excluir item <kbd data-fx-tecla="">Del</kbd>
          </Botao>
        </>
      )}
      <span className="tw:ml-auto" />
      <Botao variante="comando" icone="atualizar" onClick={() => void atualizar()}>
        Atualizar
      </Botao>
      <Botao variante="comando" icone="fechar" onClick={aoFechar}>
        Fechar
      </Botao>
    </>
  ) : undefined;
  const selos =
    bancada && dados ? (
      <>
        <Etiqueta cor={corDoStatus(dados)}>{dados.status || "—"}</Etiqueta>
        {dados.aprovacao !== "" && <Etiqueta cor={corDaAprovacao(dados.aprovacao)}>{"Alçada: " + dados.aprovacao.toLowerCase()}</Etiqueta>}
        <span className="tw:text-muted">{"Emissão " + dados.emissao}</span>
      </>
    ) : undefined;
  return (
    <Janela
      aberta
      titulo={titulo}
      largura={1200}
      alta
      suja={suja}
      aoFechar={aoFechar}
      comandos={comandosDaBarra}
      selos={selos}
      rodape={
        bancada && !pergunta ? undefined : pergunta ? (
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
                disabled={dados?.gerar?.permitido !== true || enviando}
                motivo={
                  enviando
                    ? "Gerando o pedido…"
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
          fonte={fonte}
          documento={dados}
          aoAbrir={aoAbrir}
          editavel={editavel}
          editavelItens={editavelItens}
          motivo={motivoItens}
          campos={campos}
          aoCampos={mudarCampos}
          erros={erros}
          aoBuscarCliente={(texto) => buscar("clientes", texto)}
          aoBuscarProduto={buscarProdutos}
          aoBuscarTransportadora={(texto) => buscar("transportadoras", texto)}
          item={item}
          aoItem={setItem}
          aoEnviarItem={() => void enviarItem()}
          aoRemoverItem={(id) => void removerItem(id)}
          aoCelula={
            fonte.comando && dados.somenteLeitura !== true
              ? (id, campo, texto) => void editarCelula(id, campo, texto)
              : undefined
          }
          soCodigo={!editavelItens}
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
          bancada={bancada}
          itemFocado={itemFocado}
          aoFocarItem={setItemFocado}
          proximo={proximo}
        />
      ) : (
        <Carregando />
      )}
      {email && aberto.id !== "" && (
        <JanelaDeEmail
          modelo={aberto.tipo === "pedido" ? "pedido" : "orcamento"}
          id={aberto.id}
          aoFechar={() => setEmail(false)}
          aoEnviar={(texto) => {
            setAviso({ tom: "info", texto });
            void atualizar();
          }}
        />
      )}
    </Janela>
  );
}

function Corpo({
  fonte,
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
  aoCelula,
  soCodigo,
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
  bancada,
  itemFocado = "",
  aoFocarItem,
  proximo,
}: {
  fonte?: Fonte;
  bancada?: Hospede;
  itemFocado?: string;
  aoFocarItem?: (id: string) => void;
  proximo?: ProximoPasso;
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
  aoCelula?: AoCelula;
  soCodigo?: boolean;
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
  if (bancada)
    return (
      <CorpoNaBancada
        fonte={fonte}
        hospede={bancada}
        documento={documento}
        aoAbrir={aoAbrir}
        editavel={editavel}
        editavelItens={editavelItens}
        motivo={motivo}
        campos={campos}
        aoCampos={aoCampos}
        erros={erros}
        aoBuscarCliente={aoBuscarCliente}
        aoBuscarProduto={aoBuscarProduto}
        aoBuscarTransportadora={aoBuscarTransportadora}
        item={item}
        aoItem={aoItem}
        aoEnviarItem={aoEnviarItem}
        aoRemoverItem={aoRemoverItem}
        aoCelula={aoCelula}
        soCodigo={soCodigo}
        marcados={marcados}
        aoMarcar={aoMarcar}
        aoConfirmar={aoConfirmar}
        enviando={enviando}
        produtoRef={produtoRef}
        aviso={aviso}
        secao={secao}
        aoSecao={aoSecao}
        foco={foco}
        aoAnexo={aoAnexo}
        aoAbrirArquivo={aoAbrirArquivo}
        aoParcela={aoParcela}
        previa={previa}
        itemFocado={itemFocado}
        aoFocarItem={aoFocarItem ?? (() => {})}
        proximo={proximo}
        confirma={confirma}
        confirmados={confirmados}
      />
    );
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
                  colunas={colunasDoItem(documento, aoCelula, soCodigo)}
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

// ——— O documento no modelo F (ADR 0054) ———————————————————————————————————————————————
// Na aba da bancada o documento segue o mockup do modelo F: a barra de comandos no topo (na
// Janela), o cabeçalho em três colunas com o rótulo ao lado, a grade de itens ocupando o centro
// com a linha de inclusão embaixo, e o resto nas regiões da bancada: TOTAIS, ITEM, ALÇADA e
// FLUXO no inspetor; PARCELAS, FRETE E VOLUMES, OBSERVAÇÃO, HISTÓRICO e ANEXOS no painel.

type ProximoPasso = { rotulo: string; permitido: boolean; motivo?: string | undefined; fazer: () => void };

const TOM_DA_APROVACAO: Record<string, "sucesso" | "perigo" | "atencao" | undefined> = {
  Aprovada: "sucesso",
  "Não exige": "sucesso",
  Negada: "perigo",
  "Exige aprovação": "atencao",
  Aguardando: "atencao",
};

function CorpoNaBancada({
  hospede,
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
  aoCelula,
  soCodigo,
  marcados,
  aoMarcar,
  aoConfirmar,
  enviando,
  produtoRef,
  aviso,
  secao,
  aoSecao,
  foco,
  aoAnexo,
  aoAbrirArquivo,
  aoParcela,
  previa,
  itemFocado,
  aoFocarItem,
  proximo,
  confirma,
  confirmados,
  fonte,
}: {
  fonte?: Fonte;
  hospede: Hospede;
  documento: Documento;
  aoAbrir: (tipo: Tipo, id: string) => void;
  editavel: boolean;
  editavelItens: boolean;
  motivo: string;
  campos: Campos;
  aoCampos: (campos: Campos) => void;
  erros: Record<string, string>;
  aoBuscarCliente: (texto: string) => Promise<{ valor: string; rotulo: string }[]>;
  aoBuscarProduto: (texto: string) => Promise<{ valor: string; rotulo: string }[]>;
  aoBuscarTransportadora: (texto: string) => Promise<{ valor: string; rotulo: string }[]>;
  item: ItemRascunho;
  aoItem: (item: ItemRascunho) => void;
  aoEnviarItem: () => void;
  aoRemoverItem: (id: string) => void;
  aoCelula?: AoCelula;
  soCodigo?: boolean;
  marcados: ReadonlySet<string>;
  aoMarcar: (chaves: string[], marcar: boolean) => void;
  aoConfirmar: (valor: "S" | "N") => void;
  enviando: boolean;
  produtoRef: React.RefObject<HTMLDivElement | null>;
  aviso: { tom: "erro" | "info"; texto: string };
  secao: string;
  aoSecao: (id: string) => void;
  foco: { id: string; vez: number } | null;
  aoAnexo: (descricao: string, nome: string) => void;
  aoAbrirArquivo: (id: string, tipo: string) => void;
  aoParcela?: (numero: string, campos: Record<string, string>) => void;
  previa?: PreviaDaCondicao;
  itemFocado: string;
  aoFocarItem: (id: string) => void;
  proximo?: ProximoPasso | undefined;
  confirma: boolean;
  confirmados: ReadonlySet<string>;
}) {
  const noDoInspetor = useRegiao(hospede, "inspetor", true);
  const noDoPainel = useRegiao(hospede, "painel", true);
  // O modelo mostra o documento com inspetor e painel abertos.
  React.useEffect(() => {
    hospede.mostrarRegiao?.("inspetor");
    hospede.mostrarRegiao?.("painel");
  }, [hospede]);
  // O erro de um campo do painel (o frete) abre a aba dele e põe o foco no campo.
  React.useEffect(() => {
    if (!foco) return;
    hospede.mostrarRegiao?.("painel");
    const campo = noDoPainel?.querySelector("[data-fx-campo='" + CSS.escape(foco.id) + "']");
    campo?.querySelector<HTMLElement>(FOCAVEL)?.focus();
  }, [foco, hospede, noDoPainel]);
  const focado = documento.itens.find((linha) => linha.id === itemFocado);
  const colunas = colunasDoItem(documento, aoCelula, soCodigo).map((coluna) => (coluna.id === "total" ? { ...coluna, total: documento.totais.produtos } : coluna));
  return (
    <div data-fx-documento={documento.tipo + "-" + (documento.id || "novo")} data-fx-modelo="f" className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col">
      {aviso.texto !== "" && (
        <div className="tw:shrink-0 tw:px-3 tw:pt-2">
          <Aviso tom={aviso.tom}>
            <span className="tw:whitespace-pre-line">{aviso.texto}</span>
          </Aviso>
        </div>
      )}
      <CabecalhoNaBancada
        documento={documento}
        editavel={editavel}
        campos={campos}
        aoMudar={aoCampos}
        aoBuscarCliente={aoBuscarCliente}
        fonte={fonte}
        aoAbrirCliente={(id, nome) => hospede.abrirFicha(id, nome, "/fx/cad/clientes/")}
      />
      <div
        className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col"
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
        <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
          <Grade
            rotulo="Itens"
            colunas={colunas}
            linhas={documento.itens.map((linha) => ({ chave: linha.id, celulas: celulasDoItem(documento, linha) }))}
            total={documento.itens.length}
            focada={itemFocado}
            aoFocarLinha={(linha) => aoFocarItem(linha.chave)}
            aoAbrir={
              editavelItens
                ? (linha) => {
                    const achado = documento.itens.find((atual) => atual.id === linha.chave);
                    if (!achado) return;
                    aoItem({ id: achado.id, produto: "", texto: achado.produto, quantidade: achado.quantidade, desconto: achado.desconto, preco: achado.precoVenda });
                    produtoRef.current?.querySelector("input")?.focus();
                  }
                : undefined
            }
            marcadas={confirma ? marcados : undefined}
            aoMarcar={confirma ? aoMarcar : undefined}
            destacadas={confirmados}
            vazio={<Vazio titulo="Nenhum item" />}
          />
        </div>
        {documento.somenteLeitura !== true && (
          <EntradaNaLinha editavel={editavelItens} motivo={motivo} item={item} aoMudar={aoItem} aoEnviar={aoEnviarItem} produtoRef={produtoRef} aoBuscarProduto={aoBuscarProduto} />
        )}
        <div className="tw:flex tw:shrink-0 tw:items-center tw:gap-3 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:bg-header tw:px-3 tw:py-1 tw:text-muted">
          {documento.somenteLeitura !== true && (
            <span>
              <kbd data-fx-tecla="">Ins</kbd> inclui · <kbd data-fx-tecla="">Enter</kbd> altera (na Qtde, Desc., Preço, Cód. cli. e OC edita a célula) · <kbd data-fx-tecla="">Del</kbd> remove
            </span>
          )}
          {confirma && (
            <>
              <span className="tw:text-success">{confirmados.size + " de " + documento.itens.length + " confirmados"}</span>
              <Botao variante="comando" icone="cancelar" disabled={marcados.size === 0 || enviando} motivo={marcados.size === 0 ? "Marque os itens na grade." : undefined} onClick={() => aoConfirmar("N")}>
                Tirar confirmação
              </Botao>
              <Botao variante="comando" icone="confirmar" disabled={marcados.size === 0 || enviando} motivo={marcados.size === 0 ? "Marque os itens na grade." : undefined} onClick={() => aoConfirmar("S")}>
                {marcados.size === 0 ? "Confirmar itens" : "Confirmar " + itens(marcados.size)}
              </Botao>
            </>
          )}
          <span className="tw:ml-auto tw:tabular-nums">{itens(documento.itens.length)}</span>
        </div>
      </div>
      {noDoInspetor ? createPortal(<InspetorDoDocumento documento={documento} focado={focado} aoAbrir={aoAbrir} proximo={proximo} />, noDoInspetor) : null}
      {noDoPainel
        ? createPortal(
            <PainelDoDocumento
              documento={documento}
              editavel={editavel}
              campos={campos}
              aoCampos={aoCampos}
              erros={erros}
              aoBuscarTransportadora={aoBuscarTransportadora}
              aoParcela={aoParcela}
              previa={previa}
              secao={secao}
              aoSecao={aoSecao}
              aoAnexo={aoAnexo}
              aoAbrirArquivo={aoAbrirArquivo}
            />,
            noDoPainel,
          )
        : null}
    </div>
  );
}

// Um campo do cabeçalho em leitura, com o rótulo ao lado.
function LeituraAoLado({ rotulo, valor, vencida }: { rotulo: string; valor: string; vencida?: boolean }) {
  return (
    <Campo nome={rotulo} rotulo={rotulo} aoLado>
      <Entrada readOnly value={valor} className={vencida ? CLASSE_VENCIDA : undefined} title={vencida ? rotulo + " vencida." : undefined} />
    </Campo>
  );
}

const ContatosDoCliente = z.object({
  contatos: z.array(
    z.object({ id: z.string(), nome: z.string(), funcao: z.string(), telefone: z.string(), celular: z.string(), email: z.string() }),
  ),
  podeEditar: z.optional(z.boolean()),
});
type ContatoDoCliente = z.infer<typeof ContatosDoCliente>["contatos"][number];

function rotuloDoContato(contato: ContatoDoCliente): string {
  const fone = contato.celular || contato.telefone;
  return contato.nome + (fone ? " · " + fone : "");
}

// O contato do documento: a escolha entre os contatos do cliente, o lápis que edita o escolhido e o +
// que inclui um novo, numa janela pequena, sem sair do documento (feedback do vendedor, 17/12/2026).
function ContatoDoCabecalho({
  fonte,
  editavel,
  campos,
  aoMudar,
}: {
  fonte?: Fonte;
  editavel: boolean;
  campos: Campos;
  aoMudar: (campos: Campos) => void;
}) {
  const consultar = fonte?.consultar;
  const lista = useQuery({
    queryKey: [fonte?.id ?? "", "contatos", campos.clienteId],
    enabled: !!consultar && campos.clienteId !== "",
    queryFn: () => consultar!("contatos", { cliente: campos.clienteId }, ContatosDoCliente),
  });
  const [editando, setEditando] = React.useState<ContatoDoCliente | null>(null);
  const contatos = lista.data?.contatos ?? [];
  const podeEditar = editavel && lista.data?.podeEditar !== false && !!fonte?.comando && campos.clienteId !== "";
  const opcoes = contatos.map((contato) => ({ valor: contato.id, rotulo: rotuloDoContato(contato) }));
  if (campos.contatoId !== "" && !opcoes.some((opcao) => opcao.valor === campos.contatoId))
    opcoes.unshift({ valor: campos.contatoId, rotulo: campos.contato });
  const escolhido = contatos.find((contato) => contato.id === campos.contatoId);
  const vazio: ContatoDoCliente = { id: "", nome: "", funcao: "", telefone: "", celular: "", email: "" };
  return (
    <div className="tw:flex tw:min-w-0 tw:items-end tw:gap-1">
      <div className="tw:min-w-0 tw:flex-1">
        {editavel ? (
          <Campo nome="Contato" rotulo="Contato" aoLado>
            <Escolha
              key={campos.clienteId + ":" + campos.contatoId + ":" + contatos.length}
              opcoes={opcoes}
              defaultValue={campos.contatoId}
              placeholder={campos.clienteId === "" ? "Escolha o cliente antes" : contatos.length === 0 && !lista.isLoading ? "Cliente sem contato" : "Primeiro do cliente"}
              aoMudar={(valor) =>
                aoMudar({ ...campos, contatoId: valor, contato: contatos.find((contato) => contato.id === valor)?.nome ?? "", contatoMudou: true })
              }
            />
          </Campo>
        ) : (
          <LeituraAoLado rotulo="Contato" valor={escolhido ? rotuloDoContato(escolhido) : campos.contato} />
        )}
      </div>
      {podeEditar && escolhido ? (
        <Botao variante="discreto" className="tw:h-campo tw:px-1.5" aria-label="Editar o contato" title="Editar o contato" onClick={() => setEditando(escolhido)}>
          <Icone nome="editar" />
        </Botao>
      ) : null}
      {podeEditar ? (
        <Botao variante="discreto" className="tw:h-campo tw:px-1.5" aria-label="Novo contato" title="Novo contato do cliente" onClick={() => setEditando(vazio)}>
          <Icone nome="incluir" />
        </Botao>
      ) : null}
      {editando && fonte ? (
        <JanelaDoContato
          fonte={fonte}
          cliente={campos.clienteId}
          contato={editando}
          aoFechar={() => setEditando(null)}
          aoGravar={(id, nome) => {
            setEditando(null);
            void lista.refetch();
            aoMudar({ ...campos, contatoId: id, contato: nome, contatoMudou: true });
          }}
        />
      ) : null}
    </div>
  );
}

function JanelaDoContato({
  fonte,
  cliente,
  contato,
  aoFechar,
  aoGravar,
}: {
  fonte: Fonte;
  cliente: string;
  contato: ContatoDoCliente;
  aoFechar: () => void;
  aoGravar: (id: string, nome: string) => void;
}) {
  const [valores, setValores] = React.useState(contato);
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [geral, setGeral] = React.useState("");
  const [enviando, setEnviando] = React.useState(false);
  const suja = JSON.stringify(valores) !== JSON.stringify(contato);
  async function gravar() {
    if (!fonte.comando) return;
    setEnviando(true);
    try {
      const resultado = await fonte.comando("contato", "", {
        cliente,
        id: valores.id,
        nome: valores.nome,
        funcao: valores.funcao,
        telefone: valores.telefone,
        celular: valores.celular,
        email: valores.email,
      });
      if (!resultado.ok) {
        setErros(resultado.erros ?? {});
        setGeral(resultado.geral ?? "");
        return;
      }
      aoGravar(resultado.chave ?? valores.id, valores.nome.trim());
    } catch (erro) {
      setGeral(mensagemDe(erro));
    } finally {
      setEnviando(false);
    }
  }
  const campo = (nome: keyof ContatoDoCliente, rotulo: string, placeholder?: string) => (
    <Campo nome={nome} rotulo={rotulo} aoLado erro={erros[nome]}>
      <Entrada
        value={valores[nome]}
        placeholder={placeholder}
        autoFocus={nome === "nome"}
        onChange={(evento) => setValores({ ...valores, [nome]: evento.target.value })}
      />
    </Campo>
  );
  return (
    <Janela
      aberta
      acima
      suja={suja}
      titulo={contato.id === "" ? "Novo contato" : "Contato " + contato.nome}
      largura={440}
      aoFechar={aoFechar}
      rodape={
        <>
          <Botao onClick={aoFechar}>Cancelar</Botao>
          <Botao variante="primario" disabled={enviando} onClick={() => void gravar()}>
            {enviando ? "Gravando…" : "Gravar"}
          </Botao>
        </>
      }
    >
      <form
        className="tw:flex tw:flex-col tw:gap-1"
        onSubmit={(evento) => {
          evento.preventDefault();
          void gravar();
        }}
      >
        {geral ? <Aviso tom="erro">{geral}</Aviso> : null}
        {campo("nome", "Nome")}
        {campo("funcao", "Função")}
        {campo("celular", "Celular", "(41) 99999-0000")}
        {campo("telefone", "Telefone", "(41) 3122-0000")}
        {campo("email", "E-mail")}
        <button type="submit" hidden />
      </form>
    </Janela>
  );
}

// O cabeçalho em três colunas do mockup: quem compra, como paga, quem vende e quando entrega.
function CabecalhoNaBancada({
  documento,
  editavel,
  campos,
  aoMudar,
  aoBuscarCliente,
  fonte,
  aoAbrirCliente,
}: {
  documento: Documento;
  editavel: boolean;
  campos: Campos;
  aoMudar: (campos: Campos) => void;
  aoBuscarCliente: (texto: string) => Promise<{ valor: string; rotulo: string }[]>;
  fonte?: Fonte;
  aoAbrirCliente?: (id: string, nome: string) => void;
}) {
  const clienteEditavel = editavel && documento.tipo === "orcamento";
  const vencida = emAberto(documento) && dataVencida(campos.validade);
  return (
    <div className="tw:grid tw:shrink-0 tw:grid-cols-3 tw:gap-x-6 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-3 tw:py-2">
      <div className="tw:flex tw:min-w-0 tw:flex-col tw:gap-1">
        <div className="tw:flex tw:min-w-0 tw:items-end tw:gap-1">
          <div className="tw:min-w-0 tw:flex-1">
            {clienteEditavel ? (
              <Campo nome="Cliente" rotulo="Cliente" aoLado>
                <Procura
                  key={documento.id + ":" + campos.clienteId}
                  aoBuscar={aoBuscarCliente}
                  opcoes={campos.clienteId === "" ? [] : [{ valor: campos.clienteId, rotulo: campos.cliente }]}
                  defaultValue={campos.clienteId}
                  placeholder="Nome do cliente"
                  semResultado="Nada casou."
                  aoMudar={(valor, rotulo) =>
                    aoMudar({ ...campos, clienteId: valor, cliente: rotulo ?? "", contatoId: "", contato: "", contatoMudou: false })
                  }
                />
              </Campo>
            ) : (
              <LeituraAoLado rotulo="Cliente" valor={documento.cliente} />
            )}
          </div>
          {aoAbrirCliente && campos.clienteId !== "" ? (
            <Botao
              variante="discreto"
              className="tw:h-campo tw:px-1.5"
              aria-label="Abrir a ficha do cliente"
              title="Abrir a ficha do cliente em outra aba"
              onClick={() => aoAbrirCliente(campos.clienteId, campos.cliente || documento.cliente)}
            >
              <Icone nome="abrir" />
            </Botao>
          ) : null}
        </div>
        <ContatoDoCabecalho fonte={fonte} editavel={editavel} campos={campos} aoMudar={aoMudar} />
        <LeituraAoLado rotulo="CNPJ/CPF" valor={documento.documentoCliente} />
        {editavel ? (
          <Campo nome="Ordem de compra" rotulo="OC do cliente" aoLado>
            <Entrada value={campos.ordemCompra} onChange={(evento) => aoMudar({ ...campos, ordemCompra: evento.target.value })} />
          </Campo>
        ) : (
          <LeituraAoLado rotulo="OC do cliente" valor={documento.ordemCompra} />
        )}
      </div>
      <div className="tw:flex tw:min-w-0 tw:flex-col tw:gap-1">
        {documento.condicoes.length === 0 ? (
          <LeituraAoLado rotulo="Condição" valor={campos.condicao || "Sem condição para o valor"} />
        ) : (
          <Campo nome="Condição de pagamento" rotulo="Condição" aoLado desabilitado={!editavel}>
            <Escolha
              key={campos.condicaoInicial}
              disabled={!editavel}
              opcoes={documento.condicoes.map((condicao) => ({ valor: condicao, rotulo: condicao }))}
              defaultValue={campos.condicao}
              placeholder="Escolha a condição"
              aoMudar={(valor) => aoMudar({ ...campos, condicao: valor })}
            />
          </Campo>
        )}
        <LeituraAoLado rotulo="Lista de preço" valor={documento.listaPreco} />
        {editavel ? (
          <Campo nome="Destino" rotulo="Destino" aoLado>
            <Escolha
              key={documento.tipo + documento.id + ":" + (documento.destino ?? "")}
              opcoes={documento.destinos ?? []}
              defaultValue={campos.destino}
              placeholder="Padrão do cliente"
              aoMudar={(valor) => aoMudar({ ...campos, destino: valor })}
            />
          </Campo>
        ) : (
          <LeituraAoLado rotulo="Destino" valor={(documento.destinos ?? []).find((opcao) => opcao.valor === documento.destino)?.rotulo ?? "Padrão do cliente"} />
        )}
      </div>
      <div className="tw:flex tw:min-w-0 tw:flex-col tw:gap-1">
        <LeituraAoLado rotulo="Vendedor" valor={documento.vendedor} />
        {editavel ? (
          <Campo nome="Validade" rotulo="Validade" aoLado>
            <Entrada
              value={campos.validade}
              className={vencida ? CLASSE_VENCIDA : undefined}
              title={vencida ? "Validade vencida." : undefined}
              onChange={(evento) => aoMudar({ ...campos, validade: evento.target.value })}
            />
          </Campo>
        ) : (
          <LeituraAoLado rotulo="Validade" valor={documento.validade} vencida={vencida} />
        )}
        {editavel ? (
          <Campo nome="Prazo de entrega" rotulo="Entrega" aoLado>
            {/* No pedido a coluna é data (T005_Prazo_Entrega); no orçamento, texto livre. */}
            <Entrada value={campos.prazoEntrega} mascara={documento.tipo === "pedido" ? "data" : undefined} onChange={(evento) => aoMudar({ ...campos, prazoEntrega: evento.target.value })} />
          </Campo>
        ) : (
          <LeituraAoLado rotulo="Entrega" valor={documento.prazoEntrega} />
        )}
      </div>
    </div>
  );
}

// A linha de incluir item, embaixo da grade: os campos sem rótulo à vista, na largura das colunas.
function EntradaNaLinha({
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
  aoBuscarProduto: (texto: string) => Promise<{ valor: string; rotulo: string }[]>;
}) {
  const semRotulo = "tw:[&_label]:sr-only";
  return (
    <form
      data-fx-entrada-de-item=""
      aria-label={item.id ? "Alterar item" : "Incluir item"}
      className="tw:grid tw:shrink-0 tw:grid-cols-[minmax(0,1fr)_96px_80px_112px_112px_auto] tw:items-center tw:gap-1.5 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:bg-paper tw:px-2 tw:py-1"
      onSubmit={(evento) => {
        evento.preventDefault();
        if (editavel) aoEnviar();
      }}
    >
      <div ref={produtoRef}>
        <Campo nome="Produto" rotulo="Produto" desabilitado={!editavel} className={semRotulo}>
          {editavel ? (
            <Procura
              key={item.id + ":" + (item.produto || item.texto)}
              aoBuscar={aoBuscarProduto}
              opcoes={item.texto === "" ? [] : [{ valor: item.produto || "atual", rotulo: item.texto }]}
              defaultValue={item.produto || (item.texto === "" ? "" : "atual")}
              placeholder="Ins inclui · produto por código ou descrição"
              semResultado="Nada casou."
              cabecalho={CABECALHO_DA_BUSCA}
              aoMudar={(valor, rotulo, opcao) => {
                if (valor === "" || valor === "atual") {
                  aoMudar({ ...item, produto: "", texto: valor === "atual" ? item.texto : "" });
                  return;
                }
                aoMudar({ ...item, produto: valor, texto: rotulo ?? "", preco: opcao?.dados?.preco || item.preco });
              }}
            />
          ) : (
            <Entrada disabled placeholder="Produto" />
          )}
        </Campo>
      </div>
      <Campo nome="Quantidade" rotulo="Quantidade" desabilitado={!editavel} className={semRotulo}>
        <Entrada disabled={!editavel} placeholder="Qtde" value={item.quantidade} onChange={(evento) => aoMudar({ ...item, quantidade: evento.target.value })} />
      </Campo>
      <Campo nome="Desc" rotulo="Desc. %" desabilitado={!editavel} className={semRotulo}>
        <Entrada disabled={!editavel} placeholder="Desc. %" value={item.desconto} onChange={(evento) => aoMudar({ ...item, desconto: evento.target.value })} />
      </Campo>
      <Campo nome="Preço venda" rotulo="Preço venda" desabilitado={!editavel} className={semRotulo}>
        <Entrada disabled={!editavel} placeholder="Preço" value={item.preco} onChange={(evento) => aoMudar({ ...item, preco: evento.target.value })} />
      </Campo>
      <Campo nome="Total do item" rotulo="Total" desabilitado className={semRotulo}>
        <Entrada readOnly value={totalDoItem(item.quantidade, item.preco)} />
      </Campo>
      <Botao type="submit" variante="comando" icone={item.id ? "editar" : "incluir"} disabled={!editavel} motivo={editavel ? undefined : motivo}>
        {item.id ? "Alterar" : "Incluir"}
      </Botao>
    </form>
  );
}

function InspetorDoDocumento({
  documento,
  focado,
  aoAbrir,
  proximo,
}: {
  documento: Documento;
  focado: Documento["itens"][number] | undefined;
  aoAbrir: (tipo: Tipo, id: string) => void;
  proximo?: ProximoPasso | undefined;
}) {
  const t = documento.totais;
  const desconto = t.descontoPercentual ? t.desconto + " (" + t.descontoPercentual + "%)" : t.desconto;
  const tomDaAprovacao = TOM_DA_APROVACAO[documento.aprovacao];
  return (
    <div data-fx-inspetor-de={documento.tipo + "-" + documento.id} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-auto">
      <div className="tw:shrink-0 tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2">
        <p className="tw:m-0 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">{(documento.tipo === "pedido" ? "Pedido" : "Orçamento") + " · " + (documento.id || "novo")}</p>
        <p className="tw:m-0 tw:truncate tw:font-semibold" title={documento.cliente}>
          {documento.cliente || "—"}
        </p>
      </div>
      <SecaoDoInspetor
        secao={{
          titulo: "Totais",
          linhas: [
            { rotulo: "Tabela", valor: t.tabela || "—" },
            { rotulo: "Desconto", valor: desconto || "—" },
            { rotulo: "Produtos", valor: t.produtos || "—" },
            { rotulo: "Frete", valor: t.frete || "—" },
            { rotulo: "Total", valor: t.total || "—", destaque: true },
          ],
        }}
      />
      {t.tributos ? (
        <SecaoDoInspetor
          secao={{
            titulo: "Tributos",
            linhas: [
              { rotulo: "IPI (soma no total)", valor: t.tributos.ipi },
              { rotulo: "ICMS ST (soma no total)", valor: t.tributos.st },
              { rotulo: "ICMS (no preço)", valor: t.tributos.icms },
              { rotulo: "PIS (no preço)", valor: t.tributos.pis },
              { rotulo: "COFINS (no preço)", valor: t.tributos.cofins },
              { rotulo: "Total de tributos", valor: t.tributos.total + (t.tributos.percentual ? " · " + t.tributos.percentual + "%" : ""), destaque: true },
            ],
          }}
        />
      ) : null}
      {focado ? (
        <SecaoDoInspetor
          secao={{
            titulo: "Item " + focado.item,
            linhas: [
              { rotulo: "Código", valor: focado.codigo },
              ...(focado.codigoCliente ? [{ rotulo: "Cód. cliente", valor: focado.codigoCliente }] : []),
              { rotulo: "Produto", valor: focado.produto },
              ...(focado.cfop ? [{ rotulo: "CFOP", valor: focado.cfop }] : []),
              ...(focado.ocCliente ? [{ rotulo: "OC cliente", valor: focado.ocCliente + (focado.itemOc ? " / item " + focado.itemOc : "") }] : []),
              ...(focado.marca ? [{ rotulo: "Marca", valor: focado.marca }] : []),
              { rotulo: "Quantidade", valor: focado.quantidade + (focado.unidade ? " " + focado.unidade : "") },
              ...(focado.embalagem ? [{ rotulo: "Embalagem", valor: focado.embalagem + (focado.unidade ? " " + focado.unidade : "") }] : []),
              { rotulo: "Preço tabela", valor: focado.precoTabela },
              { rotulo: "Desconto", valor: focado.desconto ? focado.desconto + "%" : "—" },
              { rotulo: "Preço venda", valor: focado.precoVenda },
              { rotulo: "Estoque livre", valor: focado.estoque || "—", ...(Number(focado.estoque.replace(/\./g, "").replace(",", ".")) <= 0 ? { tom: "perigo" as const } : {}) },
              ...(focado.oc && focado.oc !== "0" ? [{ rotulo: "Em compra", valor: focado.oc }] : []),
              { rotulo: "Total", valor: focado.total, destaque: true },
            ],
          }}
        />
      ) : (
        <section className="tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2">
          <h3 className="tw:m-0 tw:mb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">Item</h3>
          <p className="tw:m-0 tw:text-muted">{documento.itens.length ? "Escolha um item na grade." : "Nenhum item ainda."}</p>
        </section>
      )}
      <section data-fx-inspetor-secao="Alçada" className="tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2">
        <h3 className="tw:m-0 tw:mb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">Alçada</h3>
        <dl className="tw:m-0 tw:grid tw:grid-cols-[auto_minmax(0,1fr)] tw:gap-x-3 tw:gap-y-0.5">
          <dt className="tw:text-muted">Aprovação</dt>
          <dd className={cx("tw:m-0 tw:text-right", tomDaAprovacao === "sucesso" ? "tw:text-success" : tomDaAprovacao === "perigo" ? "tw:text-danger" : tomDaAprovacao === "atencao" ? "tw:text-atencao" : "tw:text-ink")}>
            {documento.aprovacao || "—"}
          </dd>
        </dl>
        {documento.alcada !== "" && <p className={cx("tw:m-0 tw:mt-1 tw:whitespace-pre-line", documento.aprovacao === "" ? "tw:text-danger" : corDaAprovacao(documento.aprovacao))}>{documento.alcada}</p>}
      </section>
      <section data-fx-inspetor-secao="Fluxo" className="tw:px-2.5 tw:py-2">
        <h3 className="tw:m-0 tw:mb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">Fluxo</h3>
        <ol className="tw:m-0 tw:flex tw:list-none tw:flex-col tw:gap-1 tw:p-0">
          <li className="tw:flex tw:items-center tw:justify-between tw:gap-2">
            <span className="tw:text-muted">{documento.tipo === "pedido" ? "Pedido" : "Orçamento"}</span>
            <span className={corDoStatus(documento) + " tw:font-medium"}>{documento.status || "—"}</span>
          </li>
          {documento.vinculos.map((vinculo) => (
            <li key={vinculo.tipo + vinculo.id} className="tw:flex tw:items-center tw:justify-between tw:gap-2">
              <span className="tw:text-muted">{vinculo.tipo === "pedido" ? "Pedido" : "Orçamento"}</span>
              <Botao variante="discreto" className="tw:h-6 tw:px-1" onClick={() => aoAbrir(vinculo.tipo, vinculo.id)}>
                {vinculo.rotulo}
              </Botao>
            </li>
          ))}
          {documento.vinculos.length === 0 && (
            <li className="tw:text-muted">{documento.tipo === "orcamento" ? "Nenhum pedido gerado." : "Sem orçamento de origem."}</li>
          )}
        </ol>
        {proximo && (
          <Botao variante="primario" className="tw:mt-2 tw:w-full" disabled={!proximo.permitido} motivo={proximo.permitido ? undefined : proximo.motivo} onClick={proximo.fazer}>
            {proximo.rotulo} <kbd data-fx-tecla="">F9</kbd>
          </Botao>
        )}
      </section>
    </div>
  );
}

function PainelDoDocumento({
  documento,
  editavel,
  campos,
  aoCampos,
  erros,
  aoBuscarTransportadora,
  aoParcela,
  previa,
  secao,
  aoSecao,
  aoAnexo,
  aoAbrirArquivo,
}: {
  documento: Documento;
  editavel: boolean;
  campos: Campos;
  aoCampos: (campos: Campos) => void;
  erros: Record<string, string>;
  aoBuscarTransportadora: (texto: string) => Promise<{ valor: string; rotulo: string }[]>;
  aoParcela?: (numero: string, campos: Record<string, string>) => void;
  previa?: PreviaDaCondicao;
  secao: string;
  aoSecao: (id: string) => void;
  aoAnexo: (descricao: string, nome: string) => void;
  aoAbrirArquivo: (id: string, tipo: string) => void;
}) {
  const [novoAnexo, setNovoAnexo] = React.useState({ descricao: "", nome: "" });
  const arquivos = documento.arquivos ?? [];
  const portadores = comAtual(documento.portadores ?? [], campos.portadorId, documento.portador ?? "");
  const folga = "tw:px-3 tw:py-2";
  const abas = [
    {
      id: "parcelas",
      rotulo: "Parcelas (" + documento.parcelas.length + ")",
      conteudo: (
        <div className={"tw:flex tw:min-h-0 tw:flex-col tw:gap-2 " + folga}>
          <div className="tw:grid tw:max-w-xl tw:grid-cols-1 tw:gap-1">
            <Campo
              nome="Portador"
              rotulo="Portador"
              aoLado
              desabilitado={!editavel || documento.portadorSomenteLeitura === true}
              descricao={documento.portadorSomenteLeitura ? "O portador do cliente não se troca nesta alçada." : undefined}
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
          <GradeDeParcelas documento={documento} aoParcela={aoParcela} previa={previa} />
        </div>
      ),
    },
    {
      id: "frete",
      rotulo: "Frete e volumes" + (contagemDe("frete", erros) ? " (" + contagemDe("frete", erros) + " erro)" : ""),
      conteudo: (
        <div className={folga}>
          <SecaoDeFrete documento={documento} editavel={editavel} campos={campos} aoCampos={aoCampos} erros={erros} aoBuscarTransportadora={aoBuscarTransportadora} />
        </div>
      ),
    },
    {
      id: "observacao",
      rotulo: "Observação",
      conteudo: (
        <div className={folga}>
          <Campo nome="Observação" rotulo="Observação" desabilitado={!editavel}>
            <AreaDeTexto disabled={!editavel} value={campos.observacao} onChange={(evento) => aoCampos({ ...campos, observacao: evento.target.value })} />
          </Campo>
        </div>
      ),
    },
    {
      id: "historico",
      rotulo: "Histórico (" + documento.historico.length + ")",
      conteudo: <div className={folga}>{documento.historico.length === 0 ? <p className="tw:m-0 tw:text-muted">Nada registrado ainda.</p> : <LinhaDoTempo eventos={documento.historico} />}</div>,
    },
    {
      id: "anexos",
      rotulo: "Anexos (" + documento.anexos + ")",
      conteudo: (
        <div className={"tw:flex tw:flex-col tw:gap-2 " + folga}>
          {documento.arquivos === undefined ? (
            <p className="tw:m-0 tw:text-muted">{AINDA_NAO_GRAVA}</p>
          ) : arquivos.length === 0 ? (
            <p className="tw:m-0 tw:text-muted">Nenhum anexo.</p>
          ) : (
            <ul className="tw:m-0 tw:flex tw:list-none tw:flex-col tw:gap-1 tw:p-0">
              {arquivos.map((arquivo) => (
                <li key={arquivo.id + arquivo.nome}>
                  <Botao variante="discreto" className="tw:h-6 tw:px-1" onClick={() => aoAbrirArquivo(arquivo.id, arquivo.somenteLeitura ? "cliente" : documento.tipo)}>
                    {(arquivo.descricao || arquivo.nome) + (arquivo.somenteLeitura ? " (cliente)" : "")}
                  </Botao>
                  <span className="tw:text-muted">
                    {" "}
                    · {arquivo.quem} · {arquivo.quando}
                  </span>
                </li>
              ))}
            </ul>
          )}
          {editavel && documento.arquivos !== undefined && (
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
              <Botao type="submit" variante="comando" icone="incluir">
                Incluir anexo
              </Botao>
            </form>
          )}
        </div>
      ),
    },
  ];
  // A seção Itens não existe no painel: aberta nela, o painel mostra as parcelas.
  const valor = abas.some((aba) => aba.id === secao) ? secao : "parcelas";
  return (
    <div data-fx-painel-de={documento.tipo + "-" + documento.id} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
      <Abas plana maiusculas manterMontadas rotulo="Partes do documento" valor={valor} aoMudar={aoSecao} abas={abas} />
    </div>
  );
}

export default function JanelaDoCrm({
  fonte,
  chave,
  aba,
  aoFechar,
}: PropsDaJanelaLivre) {
  const naAba = useJanelaNaAba();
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
          // Só o documento de cima desenha no inspetor e no painel da aba.
          bancada={naAba && indice === pilha.length - 1 ? naAba.hospede : undefined}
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
