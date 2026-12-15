/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  LinhaDoTempo
} from "./telas-chunk-QITXFDFD.js";
import {
  Carregando,
  EtiquetaDeStatus,
  Grade,
  Vazio
} from "./telas-chunk-Z2J7PJK4.js";
import "./telas-chunk-NBT6AEI6.js";
import "./telas-chunk-HZ2HN2F5.js";
import "./telas-chunk-2K2BP4CR.js";
import {
  JanelaDoComando
} from "./telas-chunk-6HR6MNYB.js";
import "./telas-chunk-YWVCY2PG.js";
import {
  Janela
} from "./telas-chunk-WV3ED4CB.js";
import "./telas-chunk-XOLG7Q67.js";
import "./telas-chunk-NZRZPLW3.js";
import "./telas-chunk-TNCS4PP3.js";
import {
  Aviso,
  Botao,
  Comando,
  GUARDADO,
  _enum,
  array,
  cx,
  mensagemDe,
  object,
  require_jsx_runtime,
  require_react,
  string,
  useQuery,
  useQueryClient
} from "./telas-chunk-4NZX4F62.js";
import "./telas-chunk-7CXIVOQO.js";
import "./telas-chunk-PTGA4RXY.js";
import "./telas-chunk-I6QYNWBF.js";
import "./telas-chunk-BXD244GH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/fin/receber.tsx
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var JanelaDoPedido = React.lazy(
  () => import("./telas-crm-E5IE2C2J.js").then((m) => ({ default: m.JanelaDaAnaliseDePedido }))
);
var Titulo = object({
  tipo: _enum(["receber", "pagar"]),
  id: string(),
  duplicata: string(),
  situacao: string(),
  cliente: string(),
  razao: string(),
  cnpj: string(),
  parcela: string(),
  emissao: string(),
  vencimento: string(),
  vencimentoOriginal: string(),
  recebimento: string(),
  atraso: string(),
  portador: string(),
  conta: string(),
  vendedor: string(),
  nossoNumero: string(),
  nota: string(),
  pedido: string(),
  empresa: string(),
  observacao: string(),
  valores: object({
    duplicata: string(),
    juros: string(),
    desconto: string(),
    taxas: string(),
    total: string(),
    recebido: string(),
    saldo: string()
  }),
  acrescimos: array(
    object({
      id: string(),
      data: string(),
      historico: string(),
      tipo: string(),
      valor: string()
    })
  ),
  lancamentos: array(
    object({ quando: string(), quem: string(), texto: string() })
  ),
  comandos: array(Comando)
});
var TONS = {
  "A vencer": "info",
  Parcial: "atencao",
  Vencido: "perigo",
  Cobrança: "atencao",
  Perdido: "perigo",
  Recebido: "sucesso",
  Reparcelado: "apagado",
  "Vence hoje": "atencao",
  Pago: "sucesso"
};
var ROTULOS = {
  receber: {
    pessoa: "Cliente",
    baixa: "Recebimento",
    recebido: "Recebido",
    gente: "Vendedor",
    codigo: "Nosso número",
    nenhum: "Nenhum recebimento lançado.",
    nome: "Título a receber"
  },
  pagar: {
    pessoa: "Fornecedor",
    baixa: "Pagamento",
    recebido: "Pago",
    gente: "Centro de custo",
    codigo: "Código de barras",
    nenhum: "Nenhum pagamento lançado.",
    nome: "Título a pagar"
  }
};
var COLUNAS_DOS_ACRESCIMOS = [
  { id: "data", rotulo: "Data", estreita: true },
  { id: "historico", rotulo: "Histórico" },
  { id: "tipo", rotulo: "Tipo", estreita: true },
  { id: "valor", rotulo: "Valor", alinhar: "direita", estreita: true }
];
function Secao({
  titulo,
  children,
  className
}) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "section",
    {
      "aria-label": titulo,
      className: cx("tw:flex tw:flex-col tw:gap-1.5", className),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h3", { className: "tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: titulo }),
        children
      ]
    }
  );
}
function Linha({
  rotulo,
  valor,
  forte = false,
  numero = false
}) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "div",
    {
      className: cx(
        "tw:flex tw:items-baseline tw:justify-between tw:gap-3",
        forte && "tw:font-semibold"
      ),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dt", { className: cx(!forte && "tw:text-muted"), children: rotulo }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dd", { className: cx("tw:text-right", numero && "tw:tabular-nums"), children: valor === "" ? "—" : valor })
      ]
    }
  );
}
function Corpo({
  titulo,
  aoAbrirPedido
}) {
  const v = titulo.valores;
  const r = ROTULOS[titulo.tipo];
  const vencimento = titulo.vencimentoOriginal ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
    titulo.vencimento,
    " ",
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { className: "tw:text-muted", children: [
      "(era ",
      titulo.vencimentoOriginal,
      ")"
    ] })
  ] }) : titulo.vencimento;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:min-h-0 tw:flex-1 tw:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] tw:gap-4", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-col tw:gap-4 tw:overflow-auto", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(Secao, { titulo: r.pessoa, children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:font-semibold", children: titulo.cliente }),
        titulo.razao && titulo.razao !== titulo.cliente ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: titulo.razao }) : null,
        titulo.cnpj ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:tabular-nums tw:text-muted", children: titulo.cnpj }) : null,
        titulo.empresa ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: "Empresa " + titulo.empresa }) : null
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Título", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("dl", { className: "tw:flex tw:flex-col tw:gap-1", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Parcela", valor: titulo.parcela }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Emissão", valor: titulo.emissao, numero: true }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Vencimento", valor: vencimento, numero: true }),
        titulo.atraso ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Linha,
          {
            rotulo: "Atraso",
            valor: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-danger", children: titulo.atraso })
          }
        ) : null,
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: r.baixa, valor: titulo.recebimento, numero: true }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Portador", valor: titulo.portador }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Conta", valor: titulo.conta }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: r.gente, valor: titulo.vendedor }),
        titulo.nossoNumero ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: r.codigo, valor: titulo.nossoNumero }) : null
      ] }) }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Origem", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("dl", { className: "tw:flex tw:flex-col tw:gap-1", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Nota fiscal", valor: titulo.nota }),
        titulo.tipo === "receber" ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Linha,
          {
            rotulo: "Pedido",
            valor: titulo.pedido ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "discreto", onClick: aoAbrirPedido, children: "Pedido " + titulo.pedido }) : ""
          }
        ) : null
      ] }) }),
      titulo.observacao ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Observação", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:whitespace-pre-line", children: titulo.observacao }) }) : null
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-col tw:gap-4", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Valores", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("dl", { className: "tw:flex tw:flex-col tw:gap-1", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Valor", valor: v.duplicata, numero: true }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Juros e acréscimos", valor: v.juros, numero: true }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Descontos", valor: v.desconto, numero: true }),
        titulo.tipo === "receber" ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Taxas", valor: v.taxas, numero: true }) : null,
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:my-0.5 tw:border-t tw:border-line" }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Total", valor: v.total, numero: true, forte: true }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: r.recebido, valor: v.recebido, numero: true }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Saldo", valor: v.saldo, numero: true, forte: true })
      ] }) }),
      titulo.acrescimos.length > 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        Secao,
        {
          titulo: "Acréscimos e descontos (" + titulo.acrescimos.length + ")",
          children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:max-h-40 tw:flex-col", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Grade,
            {
              rotulo: "Acréscimos e descontos",
              colunas: COLUNAS_DOS_ACRESCIMOS,
              linhas: titulo.acrescimos.map((a) => ({
                chave: a.id,
                celulas: [a.data, a.historico, a.tipo, a.valor]
              })),
              total: titulo.acrescimos.length,
              vazio: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Vazio, { titulo: "Nenhum acréscimo ou desconto." })
            }
          ) })
        }
      ) : null,
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Lançamentos", className: "tw:min-h-0 tw:flex-1", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:min-h-0 tw:flex-1 tw:overflow-auto", children: titulo.lancamentos.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: r.nenhum }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        LinhaDoTempo,
        {
          eventos: titulo.lancamentos,
          rotulo: "Lançamentos do título"
        }
      ) }) })
    ] })
  ] });
}
function JanelaDoTitulo({
  fonte,
  chave,
  aoFechar
}) {
  const consulta = useQuery({
    queryKey: [fonte.id, "titulo", chave],
    queryFn: () => {
      if (!fonte.consultar)
        throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar("titulo", { id: chave }, Titulo);
    }
  });
  const guardado = useQueryClient();
  const [pedidoAberto, setPedidoAberto] = React.useState(false);
  const [comando, setComando] = React.useState(null);
  const titulo = consulta.data;
  function concluido() {
    setComando(null);
    void consulta.refetch();
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
  }
  const nome = titulo ? "Título " + (titulo.duplicata || titulo.id) : fonte.id.includes("pagar") ? ROTULOS.pagar.nome : ROTULOS.receber.nome;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    Janela,
    {
      aberta: true,
      titulo: titulo ? nome + " · " + titulo.cliente : nome,
      largura: 860,
      alta: true,
      aoFechar,
      rodape: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        (titulo?.comandos ?? []).map((item) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            variante: item.perigo ? "perigo" : item.nome === "baixarTitulo" ? "primario" : "padrao",
            disabled: !item.permitido.permitido,
            motivo: item.permitido.permitido ? void 0 : item.permitido.motivo,
            onClick: () => setComando(item),
            children: item.rotulo
          },
          item.nome
        )),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { className: "tw:ms-auto", autoFocus: true, onClick: aoFechar, children: "Fechar" })
      ] }),
      children: [
        consulta.isPending ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Carregando, { area: true }) : consulta.isError ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: mensagemDe(consulta.error) }) : titulo ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-3", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:items-center tw:gap-2", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(EtiquetaDeStatus, { tom: TONS[titulo.situacao] ?? "neutro", children: titulo.situacao }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-muted", children: "Saldo" }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:font-semibold tw:tabular-nums", children: titulo.valores.saldo })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Corpo, { titulo, aoAbrirPedido: () => setPedidoAberto(true) })
        ] }) : null,
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          JanelaDoComando,
          {
            fonte,
            chave,
            comando,
            abaDoArquivo: null,
            aoFechar: () => setComando(null),
            aoConcluir: concluido
          }
        ),
        pedidoAberto && titulo?.pedido ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(React.Suspense, { fallback: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Carregando, {}), children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          JanelaDoPedido,
          {
            fonte,
            chave: titulo.pedido,
            aba: "pedidos",
            aoFechar: () => setPedidoAberto(false)
          }
        ) }) : null
      ]
    }
  );
}
export {
  JanelaDoTitulo as default
};
