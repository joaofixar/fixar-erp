// O título a receber na janela livre (docs/adr/0019): o que o fin001 espalhava em dez abas
// (Cadastro, Acréscimo/Desconto, Banco, Boletos...) numa janela só. À esquerda, de quem é,
// quando vence e de onde veio; à direita, os valores e a linha do tempo dos lançamentos.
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
  lancamentos: z.array(
    z.object({ quando: z.string(), quem: z.string(), texto: z.string() }),
  ),
  comandos: z.array(Comando),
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
  },
  pagar: {
    pessoa: "Fornecedor",
    baixa: "Pagamento",
    recebido: "Pago",
    gente: "Centro de custo",
    codigo: "Código de barras",
    nenhum: "Nenhum pagamento lançado.",
    nome: "Título a pagar",
  },
} as const;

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

function Corpo({
  titulo,
  aoAbrirPedido,
}: {
  titulo: Titulo;
  aoAbrirPedido: () => void;
}) {
  const v = titulo.valores;
  const r = ROTULOS[titulo.tipo];
  const vencimento = titulo.vencimentoOriginal ? (
    <>
      {titulo.vencimento}{" "}
      <span className="tw:text-muted">(era {titulo.vencimentoOriginal})</span>
    </>
  ) : (
    titulo.vencimento
  );
  return (
    <div className="tw:grid tw:min-h-0 tw:flex-1 tw:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] tw:gap-4">
      <div className="tw:flex tw:min-h-0 tw:flex-col tw:gap-4 tw:overflow-auto">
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
        </Secao>
        <Secao titulo="Título">
          <dl className="tw:flex tw:flex-col tw:gap-1">
            <Linha rotulo="Parcela" valor={titulo.parcela} />
            <Linha rotulo="Emissão" valor={titulo.emissao} numero />
            <Linha rotulo="Vencimento" valor={vencimento} numero />
            {titulo.atraso ? (
              <Linha
                rotulo="Atraso"
                valor={<span className="tw:text-danger">{titulo.atraso}</span>}
              />
            ) : null}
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
      <div className="tw:flex tw:min-h-0 tw:flex-col tw:gap-4">
        <Secao titulo="Valores">
          <dl className="tw:flex tw:flex-col tw:gap-1">
            <Linha rotulo="Valor" valor={v.duplicata} numero />
            <Linha rotulo="Juros e acréscimos" valor={v.juros} numero />
            <Linha rotulo="Descontos" valor={v.desconto} numero />
            {titulo.tipo === "receber" ? (
              <Linha rotulo="Taxas" valor={v.taxas} numero />
            ) : null}
            <div className="tw:my-0.5 tw:border-t tw:border-line" />
            <Linha rotulo="Total" valor={v.total} numero forte />
            <Linha rotulo={r.recebido} valor={v.recebido} numero />
            <Linha rotulo="Saldo" valor={v.saldo} numero forte />
          </dl>
        </Secao>
        {titulo.acrescimos.length > 0 ? (
          <Secao
            titulo={"Acréscimos e descontos (" + titulo.acrescimos.length + ")"}
          >
            <div className="tw:flex tw:max-h-40 tw:flex-col">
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
        ) : null}
        <Secao titulo="Lançamentos" className="tw:min-h-0 tw:flex-1">
          <div className="tw:min-h-0 tw:flex-1 tw:overflow-auto">
            {titulo.lancamentos.length === 0 ? (
              <p className="tw:text-muted">{r.nenhum}</p>
            ) : (
              <LinhaDoTempo
                eventos={titulo.lancamentos}
                rotulo="Lançamentos do título"
              />
            )}
          </div>
        </Secao>
      </div>
    </div>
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
      largura={860}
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
        <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-3">
          <div className="tw:flex tw:items-center tw:gap-2">
            <EtiquetaDeStatus tom={TONS[titulo.situacao] ?? "neutro"}>
              {titulo.situacao}
            </EtiquetaDeStatus>
            <span className="tw:text-muted">Saldo</span>
            <span className="tw:font-semibold tw:tabular-nums">
              {titulo.valores.saldo}
            </span>
          </div>
          <Corpo titulo={titulo} aoAbrirPedido={() => setPedidoAberto(true)} />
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
