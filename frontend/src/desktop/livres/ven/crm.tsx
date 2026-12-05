// A janela livre do C.R.M. (docs/adr/0019): a lista é a padrão (backend/prog/ven/crm), e só o
// corpo da janela do orçamento e do pedido é desenho próprio, no traço da variante B do
// protótipo de referência (novo-erp/resources/js/prototype/documento, "Painel lateral"): o
// cabeçalho em cima, os itens no centro e o painel à direita com os badges de situação e de
// aprovação, a alçada, os totais, as parcelas gravadas, os documentos ligados e o histórico.
// O vínculo empilha outra janela. A linha de entrada, os anexos e os botões Gravar e Gerar
// Pedido ficam visíveis e desabilitados: gravar, incluir item, abrir anexo e gerar pedido
// ficam para depois (.scratch/crm/).
import { useQuery } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Campo, Entrada } from "../../componentes/Campo";
import { Escolha } from "../../componentes/Escolha";
import { Grade, type ColunaDaGrade } from "../../componentes/Grade";
import { Janela } from "../../componentes/Janela";
import { Tecla } from "../../componentes/Tecla";
import { Vazio } from "../../componentes/Vazio";
import { mensagemDe, type Fonte } from "../../tela/contrato";
import type { PropsDaJanelaLivre } from "../registro";

const Vinculo = z.object({ tipo: z.enum(["orcamento", "pedido"]), id: z.string(), rotulo: z.string() });

const Documento = z.object({
  tipo: z.enum(["orcamento", "pedido"]),
  id: z.string(),
  titulo: z.string(),
  emissao: z.string(),
  cliente: z.string(),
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

// A linha de inserir produto da variante B, visível e sem gravar nesta leva.
function EntradaDeItem() {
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
        <Botao disabled motivo={AINDA_NAO_GRAVA}>
          Incluir
        </Botao>
      </div>
    </div>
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
function Painel({ documento, aoAbrir }: { documento: Documento; aoAbrir: (tipo: Tipo, id: string) => void }) {
  const dentro = documento.aprovacao === "Não exige";
  const nota = documento.alcada !== "";
  const eventos = [...documento.historico].reverse();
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
                  <td className="tw:text-right tw:tabular-nums">{parcela.prazo}</td>
                  <td className="tw:text-right tw:tabular-nums">{parcela.vencimento}</td>
                  <td className="tw:text-right tw:tabular-nums">{parcela.valor}</td>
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

function JanelaDoDocumento({
  aberto,
  fonte,
  aoFechar,
  aoAbrir,
}: {
  aberto: Aberto;
  fonte: Fonte;
  aoFechar: () => void;
  aoAbrir: (tipo: Tipo, id: string) => void;
}) {
  const consultar = fonte.consultar;
  const documento = useQuery({
    queryKey: [fonte.id, "documento", aberto.tipo, aberto.id],
    queryFn: () => {
      if (!consultar) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("documento", { tipo: aberto.tipo, id: aberto.id }, Documento);
    },
  });
  const dados = documento.data;
  const titulo = dados?.titulo ?? (aberto.tipo === "pedido" ? "Pedido " : "Orçamento ") + aberto.id;
  return (
    <Janela
      aberta
      titulo={titulo}
      largura={1200}
      aoFechar={aoFechar}
      rodape={
        <>
          <Botao className="tw:mr-auto" disabled motivo={AINDA_NAO_GRAVA}>
            {"Anexos " + (dados?.anexos ?? 0)}
          </Botao>
          <Botao disabled motivo={AINDA_NAO_GRAVA}>
            Gerar Pedido
          </Botao>
          <Botao onClick={aoFechar}>Fechar</Botao>
          <Botao variante="primario" disabled motivo={AINDA_NAO_GRAVA}>
            Gravar
          </Botao>
        </>
      }
    >
      {documento.error ? (
        <Aviso tom="erro">{mensagemDe(documento.error)}</Aviso>
      ) : dados ? (
        <Corpo documento={dados} aoAbrir={aoAbrir} />
      ) : (
        <p role="status" className="tw:text-muted">
          Carregando…
        </p>
      )}
    </Janela>
  );
}

function Corpo({ documento, aoAbrir }: { documento: Documento; aoAbrir: (tipo: Tipo, id: string) => void }) {
  return (
    <div data-fx-documento={documento.tipo + "-" + documento.id} className="tw:flex tw:min-w-0 tw:gap-3">
      <div className="tw:flex tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-3">
        <Cabecalho documento={documento} />
        <EntradaDeItem />
        <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-1">
          <Grade
            rotulo="Itens"
            colunas={colunasDoItem(documento)}
            linhas={documento.itens.map((item) => ({
              chave: item.id,
              celulas: celulasDoItem(documento, item),
            }))}
            total={documento.itens.length}
            vazio={<Vazio titulo="Nenhum item" />}
          />
          <AjudaDosItens quantidade={documento.itens.length} />
        </div>
      </div>
      <Painel documento={documento} aoAbrir={aoAbrir} />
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
        />
      ))}
    </>
  );
}
