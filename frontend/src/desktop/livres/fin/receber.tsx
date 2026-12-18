// O título a receber na janela livre (docs/adr/0019): o que o fin001 espalhava em dez abas
// (Cadastro, Acréscimo/Desconto, Banco, Boletos...) numa janela só. No topo, de quem é, a
// situação, os valores em cartões e quanto já entrou. Na aba Resumo, a conta corrente do
// título (do valor ao saldo), o que a pessoa deve no total e a linha do tempo; Cliente e
// Detalhes trazem o resto do cadastro. Desenho escolhido pelo Jhon em 15/12/2026 (variante A+B).
// Baixar e Estornar vêm do servidor com os campos (Comandos.php) e abrem na janela do comando.
// A mesma janela serve o Contas a Pagar (backend/prog/fin/pagar): o servidor manda o tipo e
// os rótulos trocam (fornecedor, pago, centro de custo, código de barras).
import { useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Carregando } from "../../componentes/Carregando";
import {
  EtiquetaDeStatus,
  Grade,
  type ColunaDaGrade,
  type TomDaEtiqueta,
} from "../../componentes/Grade";
import { Janela } from "../../componentes/Janela";
import { Abas } from "../../componentes/Abas";
import { LinhaDoTempo } from "../../componentes/LinhaDoTempo";
import { Vazio } from "../../componentes/Vazio";
import { cx } from "../../classes";
import { JanelaDoComando } from "../../tela/JanelaDoComando";
import { Comando, GUARDADO, mensagemDe } from "../../tela/contrato";
import type { PropsDaJanelaLivre } from "../registro";

// O pedido de origem abre na janela do C.R.M., só para leitura; o código dela só chega se abrir.
const JanelaDoPedido = React.lazy(() =>
  import("../ven/crm").then((m) => ({ default: m.JanelaDaAnaliseDePedido })),
);

const Titulo = z.object({
  tipo: z.enum(["receber", "pagar"]),
  id: z.string(),
  duplicata: z.string(),
  situacao: z.string(),
  cliente: z.string(),
  razao: z.string(),
  cnpj: z.string(),
  parcela: z.string(),
  emissao: z.string(),
  vencimento: z.string(),
  vencimentoOriginal: z.string(),
  recebimento: z.string(),
  atraso: z.string(),
  portador: z.string(),
  conta: z.string(),
  vendedor: z.string(),
  nossoNumero: z.string(),
  nota: z.string(),
  pedido: z.string(),
  empresa: z.string(),
  observacao: z.string(),
  valores: z.object({
    duplicata: z.string(),
    juros: z.string(),
    desconto: z.string(),
    taxas: z.string(),
    total: z.string(),
    recebido: z.string(),
    saldo: z.string(),
  }),
  acrescimos: z.array(
    z.object({
      id: z.string(),
      data: z.string(),
      historico: z.string(),
      tipo: z.string(),
      valor: z.string(),
    }),
  ),
  percentual: z.number(),
  contaCorrente: z.array(
    z.object({ rotulo: z.string(), valor: z.string(), tom: z.string() }),
  ),
  eventos: z.array(
    z.object({
      quando: z.string(),
      quem: z.string(),
      texto: z.string(),
      sinal: z.enum(["baixa", "estorno", "alerta", "inicio"]),
    }),
  ),
  resumo: z.nullable(
    z.object({
      abertos: z.string(),
      aberto: z.string(),
      vencidos: z.string(),
      vencido: z.string(),
      limite: z.string(),
      livre: z.string(),
      livreNegativo: z.boolean(),
    }),
  ),
  comandos: z.array(Comando),
  // Só o receber: a agenda de cobrança (D085), do mais novo. Data, usuário, retornar e mensagem.
  cobranca: z.optional(z.array(z.array(z.string()))),
});
type Titulo = z.infer<typeof Titulo>;

// O mesmo tom da etiqueta na lista (backend/prog/fin/receber/Grade.php, TONS).
const TONS: Record<string, TomDaEtiqueta> = {
  "A vencer": "info",
  Parcial: "atencao",
  Vencido: "perigo",
  Cobrança: "atencao",
  Perdido: "perigo",
  Recebido: "sucesso",
  Reparcelado: "apagado",
  "Vence hoje": "atencao",
  Pago: "sucesso",
};

// Os rótulos que mudam entre receber e pagar.
const ROTULOS = {
  receber: {
    pessoa: "Cliente",
    baixa: "Recebimento",
    recebido: "Recebido",
    gente: "Vendedor",
    codigo: "Nosso número",
    nenhum: "Nenhum recebimento lançado.",
    nome: "Título a receber",
    sobrenome: "A receber",
    resumo: "Este cliente no financeiro",
  },
  pagar: {
    pessoa: "Fornecedor",
    baixa: "Pagamento",
    recebido: "Pago",
    gente: "Centro de custo",
    codigo: "Código de barras",
    nenhum: "Nenhum pagamento lançado.",
    nome: "Título a pagar",
    sobrenome: "A pagar",
    resumo: "Este fornecedor no financeiro",
  },
} as const;

const COLUNAS_DA_COBRANCA: ColunaDaGrade[] = [
  { id: "data", rotulo: "Data", estreita: true },
  { id: "usuario", rotulo: "Usuário", estreita: true },
  { id: "retornar", rotulo: "Retornar", estreita: true },
  { id: "mensagem", rotulo: "Mensagem" },
];

const COLUNAS_DOS_ACRESCIMOS: ColunaDaGrade[] = [
  { id: "data", rotulo: "Data", estreita: true },
  { id: "historico", rotulo: "Histórico" },
  { id: "tipo", rotulo: "Tipo", estreita: true },
  { id: "valor", rotulo: "Valor", alinhar: "direita", estreita: true },
];

function Secao({
  titulo,
  children,
  className,
}: {
  titulo: string;
  children: React.ReactNode;
  className?: string;
}) {
  return (
    <section
      aria-label={titulo}
      className={cx("tw:flex tw:flex-col tw:gap-1.5", className)}
    >
      <h3 className="tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
        {titulo}
      </h3>
      {children}
    </section>
  );
}

// Rótulo à esquerda, valor à direita; o vazio vira travessão para a linha não sumir.
function Linha({
  rotulo,
  valor,
  forte = false,
  numero = false,
}: {
  rotulo: string;
  valor: React.ReactNode;
  forte?: boolean;
  numero?: boolean;
}) {
  return (
    <div
      className={cx(
        "tw:flex tw:items-baseline tw:justify-between tw:gap-3",
        forte && "tw:font-semibold",
      )}
    >
      <dt className={cx(!forte && "tw:text-muted")}>{rotulo}</dt>
      <dd className={cx("tw:text-right", numero && "tw:tabular-nums")}>
        {valor === "" ? "—" : valor}
      </dd>
    </div>
  );
}

// O cartão de um valor no topo; o saldo leva o destaque.
function Cartao({
  rotulo,
  valor,
  tom,
}: {
  rotulo: string;
  valor: string;
  tom?: "entrada" | "saldo";
}) {
  return (
    <div
      className={cx(
        "tw:flex tw:flex-col tw:gap-0.5 tw:rounded-lg tw:border tw:px-3 tw:py-2",
        tom === "saldo"
          ? "tw:border-accent tw:bg-accent-soft"
          : "tw:border-line",
      )}
    >
      <span className="tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">
        {rotulo}
      </span>
      <span
        className={cx(
          "tw:text-ficha-titulo tw:font-semibold tw:tabular-nums",
          tom === "entrada" && "tw:text-success",
          tom === "saldo" && "tw:font-bold",
        )}
      >
        {valor}
      </span>
    </div>
  );
}

// O cabeçalho da janela: de quem é, a situação e os valores, com a barra do que já entrou.
function Topo({ titulo }: { titulo: Titulo }) {
  const v = titulo.valores;
  const r = ROTULOS[titulo.tipo];
  const descontos =
    titulo.tipo === "receber" && v.taxas !== "0,00"
      ? "Descontos e taxas"
      : "Descontos";
  return (
    <div className="tw:flex tw:shrink-0 tw:flex-col tw:gap-3">
      <div className="tw:flex tw:flex-col tw:gap-1">
        <p className="tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">
          {[
            r.sobrenome,
            "Título " + titulo.id,
            titulo.duplicata,
            titulo.nota ? "NF " + titulo.nota : "",
          ]
            .filter(Boolean)
            .join(" · ")}
        </p>
        <p className="tw:text-ficha-titulo tw:font-semibold">
          {titulo.cliente}
        </p>
        <div className="tw:flex tw:flex-wrap tw:items-center tw:gap-2">
          <EtiquetaDeStatus tom={TONS[titulo.situacao] ?? "neutro"}>
            {titulo.atraso
              ? titulo.situacao + " há " + titulo.atraso
              : titulo.situacao}
          </EtiquetaDeStatus>
          {titulo.parcela ? (
            <EtiquetaDeStatus tom="neutro">
              {"Parcela " + titulo.parcela}
            </EtiquetaDeStatus>
          ) : null}
          {titulo.portador ? (
            <span className="tw:text-muted">
              {"Portador " + titulo.portador}
            </span>
          ) : null}
        </div>
      </div>
      <div className="tw:grid tw:grid-cols-5 tw:gap-3">
        <Cartao rotulo="Valor" valor={v.duplicata} />
        <Cartao rotulo="Juros e acréscimos" valor={v.juros} />
        <Cartao rotulo={descontos} valor={v.desconto} />
        <Cartao rotulo={r.recebido} valor={v.recebido} tom="entrada" />
        <Cartao rotulo="Saldo" valor={v.saldo} tom="saldo" />
      </div>
      <div className="tw:flex tw:items-center tw:gap-3 tw:text-cromado-rotulo tw:text-muted">
        <div
          role="progressbar"
          aria-label={r.recebido + " do total"}
          aria-valuenow={titulo.percentual}
          aria-valuemin={0}
          aria-valuemax={100}
          className="tw:h-1.5 tw:flex-1 tw:overflow-hidden tw:rounded-full tw:bg-line"
        >
          <div
            className="tw:h-full tw:bg-success"
            style={{ width: titulo.percentual + "%" }}
          />
        </div>
        <span className="tw:tabular-nums">
          {titulo.percentual +
            "% " +
            r.recebido.toLowerCase() +
            " · emissão " +
            (titulo.emissao || "—") +
            " · vencimento " +
            (titulo.vencimento || "—")}
        </span>
      </div>
    </div>
  );
}

const TOM_DA_CONTA: Record<string, string> = {
  apagado: "tw:text-muted",
  total: "tw:border-t tw:border-line-strong tw:font-semibold",
  entrada: "tw:text-success",
  estorno: "tw:text-atencao",
  saldo: "tw:border-t tw:border-line-strong tw:bg-accent-soft tw:font-bold",
};

// Do valor ao saldo, linha a linha: explica o saldo sem conta de cabeça.
function ContaCorrente({ titulo }: { titulo: Titulo }) {
  return (
    <Secao titulo="Conta corrente do título">
      <dl className="tw:overflow-hidden tw:rounded-lg tw:border tw:border-line">
        {titulo.contaCorrente.map((linha, indice) => (
          <div
            key={linha.rotulo}
            className={cx(
              "tw:flex tw:items-baseline tw:justify-between tw:gap-3 tw:px-3 tw:py-1.5",
              indice > 0 && "tw:border-t tw:border-grid-line",
              TOM_DA_CONTA[linha.tom],
            )}
          >
            <dt>{linha.rotulo}</dt>
            <dd className="tw:tabular-nums">{linha.valor}</dd>
          </div>
        ))}
      </dl>
    </Secao>
  );
}

function Resumo({ titulo }: { titulo: Titulo }) {
  const resumo = titulo.resumo;
  const r = ROTULOS[titulo.tipo];
  if (!resumo) return null;
  return (
    <Secao titulo={r.resumo}>
      <div
        className={cx(
          "tw:grid tw:gap-3 tw:rounded-lg tw:border tw:border-line tw:p-3",
          resumo.limite ? "tw:grid-cols-3" : "tw:grid-cols-2",
        )}
      >
        <div>
          <p className="tw:text-cromado-rotulo tw:text-muted">
            {"Em aberto · " + resumo.abertos}
          </p>
          <p className="tw:font-semibold tw:tabular-nums">{resumo.aberto}</p>
        </div>
        <div>
          <p className="tw:text-cromado-rotulo tw:text-muted">
            {"Vencido · " + resumo.vencidos}
          </p>
          <p
            className={cx(
              "tw:font-semibold tw:tabular-nums",
              resumo.vencido !== "0,00" && "tw:text-danger",
            )}
          >
            {resumo.vencido}
          </p>
        </div>
        {resumo.limite ? (
          <div>
            <p className="tw:text-cromado-rotulo tw:text-muted">
              {"Limite livre de " + resumo.limite}
            </p>
            <p
              className={cx(
                "tw:font-semibold tw:tabular-nums",
                resumo.livreNegativo && "tw:text-danger",
              )}
            >
              {resumo.livre}
            </p>
          </div>
        ) : null}
      </div>
    </Secao>
  );
}

function Corpo({
  titulo,
  baixar,
  aoBaixar,
  aoAbrirPedido,
}: {
  titulo: Titulo;
  baixar: Comando | null;
  aoBaixar: () => void;
  aoAbrirPedido: () => void;
}) {
  const r = ROTULOS[titulo.tipo];
  const vencimento = titulo.vencimentoOriginal ? (
    <>
      {titulo.vencimento}{" "}
      <span className="tw:text-muted">(era {titulo.vencimentoOriginal})</span>
    </>
  ) : (
    titulo.vencimento
  );
  const resumo = (
    <div className="tw:grid tw:min-h-full tw:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] tw:gap-4">
      <div className="tw:flex tw:flex-col tw:gap-4">
        {titulo.atraso && titulo.situacao !== "Reparcelado" ? (
          <Aviso tom="erro">
            <span className="tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2">
              <span>
                {"Vencido há " +
                  titulo.atraso +
                  ", desde " +
                  titulo.vencimento +
                  "."}
              </span>
              {baixar && baixar.permitido.permitido ? (
                <Botao onClick={aoBaixar}>{baixar.rotulo}</Botao>
              ) : null}
            </span>
          </Aviso>
        ) : null}
        <ContaCorrente titulo={titulo} />
        <Resumo titulo={titulo} />
      </div>
      <Secao titulo="Linha do tempo">
        {titulo.eventos.length === 0 ? (
          <p className="tw:text-muted">{r.nenhum}</p>
        ) : (
          <LinhaDoTempo
            eventos={titulo.eventos}
            rotulo="Linha do tempo do título"
          />
        )}
      </Secao>
    </div>
  );
  const pessoa = (
    <div className="tw:flex tw:flex-col tw:gap-4">
      <Secao titulo={r.pessoa}>
        <p className="tw:font-semibold">{titulo.cliente}</p>
        {titulo.razao && titulo.razao !== titulo.cliente ? (
          <p className="tw:text-muted">{titulo.razao}</p>
        ) : null}
        {titulo.cnpj ? (
          <p className="tw:tabular-nums tw:text-muted">{titulo.cnpj}</p>
        ) : null}
        {titulo.empresa ? (
          <p className="tw:text-muted">{"Empresa " + titulo.empresa}</p>
        ) : null}
        {titulo.vendedor ? (
          <p className="tw:text-muted">{r.gente + " " + titulo.vendedor}</p>
        ) : null}
      </Secao>
      <Resumo titulo={titulo} />
    </div>
  );
  const detalhes = (
    <div className="tw:grid tw:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] tw:gap-4">
      <div className="tw:flex tw:flex-col tw:gap-4">
        <Secao titulo="Título">
          <dl className="tw:flex tw:flex-col tw:gap-1">
            <Linha rotulo="Parcela" valor={titulo.parcela} />
            <Linha rotulo="Emissão" valor={titulo.emissao} numero />
            <Linha rotulo="Vencimento" valor={vencimento} numero />
            <Linha rotulo={r.baixa} valor={titulo.recebimento} numero />
            <Linha rotulo="Portador" valor={titulo.portador} />
            <Linha rotulo="Conta" valor={titulo.conta} />
            <Linha rotulo={r.gente} valor={titulo.vendedor} />
            {titulo.nossoNumero ? (
              <Linha rotulo={r.codigo} valor={titulo.nossoNumero} />
            ) : null}
          </dl>
        </Secao>
        <Secao titulo="Origem">
          <dl className="tw:flex tw:flex-col tw:gap-1">
            <Linha rotulo="Nota fiscal" valor={titulo.nota} />
            {titulo.tipo === "receber" ? (
              <Linha
                rotulo="Pedido"
                valor={
                  titulo.pedido ? (
                    <Botao variante="discreto" onClick={aoAbrirPedido}>
                      {"Pedido " + titulo.pedido}
                    </Botao>
                  ) : (
                    ""
                  )
                }
              />
            ) : null}
          </dl>
        </Secao>
        {titulo.observacao ? (
          <Secao titulo="Observação">
            <p className="tw:whitespace-pre-line">{titulo.observacao}</p>
          </Secao>
        ) : null}
      </div>
      <Secao
        titulo={"Acréscimos e descontos (" + titulo.acrescimos.length + ")"}
      >
        <div className="tw:flex tw:max-h-72 tw:flex-col">
          <Grade
            rotulo="Acréscimos e descontos"
            colunas={COLUNAS_DOS_ACRESCIMOS}
            linhas={titulo.acrescimos.map((a) => ({
              chave: a.id,
              celulas: [a.data, a.historico, a.tipo, a.valor],
            }))}
            total={titulo.acrescimos.length}
            vazio={<Vazio titulo="Nenhum acréscimo ou desconto." />}
          />
        </div>
      </Secao>
    </div>
  );
  return (
    <Abas
      rotulo="Partes do título"
      abas={[
        { id: "resumo", rotulo: "Resumo", conteudo: resumo },
        { id: "pessoa", rotulo: r.pessoa, conteudo: pessoa },
        { id: "detalhes", rotulo: "Detalhes", conteudo: detalhes },
        ...(titulo.cobranca
          ? [
              {
                id: "cobranca",
                rotulo: "Cobrança (" + titulo.cobranca.length + ")",
                conteudo: (
                  <div className="tw:flex tw:max-h-96 tw:flex-col">
                    <Grade
                      rotulo="Agenda de cobrança"
                      colunas={COLUNAS_DA_COBRANCA}
                      linhas={titulo.cobranca.map((celulas, indice) => ({ chave: String(indice), celulas }))}
                      total={titulo.cobranca.length}
                      vazio={<Vazio titulo="Nenhuma cobrança registrada." />}
                    />
                  </div>
                ),
              },
            ]
          : []),
      ]}
    />
  );
}

export default function JanelaDoTitulo({
  fonte,
  chave,
  aoFechar,
}: PropsDaJanelaLivre) {
  const consulta = useQuery({
    queryKey: [fonte.id, "titulo", chave],
    queryFn: () => {
      if (!fonte.consultar)
        throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar("titulo", { id: chave }, Titulo);
    },
  });
  const guardado = useQueryClient();
  const [pedidoAberto, setPedidoAberto] = React.useState(false);
  const [comando, setComando] = React.useState<Comando | null>(null);
  const titulo = consulta.data;
  // Baixou ou estornou: a janela relê o título e a lista da tela, em qualquer fila, se refaz.
  function concluido() {
    setComando(null);
    void consulta.refetch();
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
  }
  const nome = titulo
    ? "Título " + (titulo.duplicata || titulo.id)
    : fonte.id.includes("pagar")
      ? ROTULOS.pagar.nome
      : ROTULOS.receber.nome;
  return (
    <Janela
      aberta
      titulo={titulo ? nome + " · " + titulo.cliente : nome}
      largura={1000}
      alta
      aoFechar={aoFechar}
      rodape={
        <>
          {(titulo?.comandos ?? []).map((item) => (
            <Botao
              key={item.nome}
              variante={
                item.perigo
                  ? "perigo"
                  : item.nome === "baixarTitulo"
                    ? "primario"
                    : "padrao"
              }
              disabled={!item.permitido.permitido}
              motivo={
                item.permitido.permitido ? undefined : item.permitido.motivo
              }
              onClick={() => setComando(item)}
            >
              {item.rotulo}
            </Botao>
          ))}
          <Botao className="tw:ms-auto" autoFocus onClick={aoFechar}>
            Fechar
          </Botao>
        </>
      }
    >
      {consulta.isPending ? (
        <Carregando area />
      ) : consulta.isError ? (
        <Aviso tom="erro">{mensagemDe(consulta.error)}</Aviso>
      ) : titulo ? (
        <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-4">
          <Topo titulo={titulo} />
          <Corpo
            titulo={titulo}
            baixar={
              titulo.comandos.find((c) => c.nome === "baixarTitulo") ?? null
            }
            aoBaixar={() =>
              setComando(
                titulo.comandos.find((c) => c.nome === "baixarTitulo") ?? null,
              )
            }
            aoAbrirPedido={() => setPedidoAberto(true)}
          />
        </div>
      ) : null}
      <JanelaDoComando
        fonte={fonte}
        chave={chave}
        comando={comando}
        abaDoArquivo={null}
        aoFechar={() => setComando(null)}
        aoConcluir={concluido}
      />
      {pedidoAberto && titulo?.pedido ? (
        <React.Suspense fallback={<Carregando />}>
          <JanelaDoPedido
            fonte={fonte}
            chave={titulo.pedido}
            aba="pedidos"
            aoFechar={() => setPedidoAberto(false)}
          />
        </React.Suspense>
      ) : null}
    </Janela>
  );
}
