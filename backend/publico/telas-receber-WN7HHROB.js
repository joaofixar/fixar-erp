/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  JanelaDoComando
} from "./telas-chunk-LCC6L5DJ.js";
import "./telas-chunk-AVEQQQZU.js";
import {
  LinhaDoTempo
} from "./telas-chunk-YDIZGGKX.js";
import {
  Abas
} from "./telas-chunk-XKTQ5HWV.js";
import "./telas-chunk-WD44ZWVC.js";
import "./telas-chunk-DADDC5T5.js";
import "./telas-chunk-6QXBBT26.js";
import {
  Carregando,
  EtiquetaDeStatus,
  Grade,
  Vazio
} from "./telas-chunk-3VX37BGF.js";
import "./telas-chunk-NBT6AEI6.js";
import "./telas-chunk-HZ2HN2F5.js";
import {
  Janela
} from "./telas-chunk-UL6TBID5.js";
import "./telas-chunk-XOLG7Q67.js";
import {
  Aviso,
  Botao,
  Comando,
  GUARDADO,
  _enum,
  array,
  boolean,
  cx,
  mensagemDe,
  nullable,
  number,
  object,
  require_jsx_runtime,
  require_react,
  string,
  useQuery,
  useQueryClient
} from "./telas-chunk-XCL4Y7CZ.js";
import "./telas-chunk-7CXIVOQO.js";
import "./telas-chunk-PTGA4RXY.js";
import "./telas-chunk-6KNMIWXB.js";
import "./telas-chunk-ANJ5UC2X.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/fin/receber.tsx
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var JanelaDoPedido = React.lazy(
  () => import("./telas-crm-X73YHICU.js").then((m) => ({ default: m.JanelaDaAnaliseDePedido }))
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
  percentual: number(),
  contaCorrente: array(
    object({ rotulo: string(), valor: string(), tom: string() })
  ),
  eventos: array(
    object({
      quando: string(),
      quem: string(),
      texto: string(),
      sinal: _enum(["baixa", "estorno", "alerta", "inicio"])
    })
  ),
  resumo: nullable(
    object({
      abertos: string(),
      aberto: string(),
      vencidos: string(),
      vencido: string(),
      limite: string(),
      livre: string(),
      livreNegativo: boolean()
    })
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
    nome: "Título a receber",
    sobrenome: "A receber",
    resumo: "Este cliente no financeiro"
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
    resumo: "Este fornecedor no financeiro"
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
function Cartao({
  rotulo,
  valor,
  tom
}) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "div",
    {
      className: cx(
        "tw:flex tw:flex-col tw:gap-0.5 tw:rounded-lg tw:border tw:px-3 tw:py-2",
        tom === "saldo" ? "tw:border-accent tw:bg-accent-soft" : "tw:border-line"
      ),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted", children: rotulo }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          "span",
          {
            className: cx(
              "tw:text-ficha-titulo tw:font-semibold tw:tabular-nums",
              tom === "entrada" && "tw:text-success",
              tom === "saldo" && "tw:font-bold"
            ),
            children: valor
          }
        )
      ]
    }
  );
}
function Topo({ titulo }) {
  const v = titulo.valores;
  const r = ROTULOS[titulo.tipo];
  const descontos = titulo.tipo === "receber" && v.taxas !== "0,00" ? "Descontos e taxas" : "Descontos";
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:shrink-0 tw:flex-col tw:gap-3", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-col tw:gap-1", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted", children: [
        r.sobrenome,
        "Título " + titulo.id,
        titulo.duplicata,
        titulo.nota ? "NF " + titulo.nota : ""
      ].filter(Boolean).join(" · ") }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-ficha-titulo tw:font-semibold", children: titulo.cliente }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-wrap tw:items-center tw:gap-2", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(EtiquetaDeStatus, { tom: TONS[titulo.situacao] ?? "neutro", children: titulo.atraso ? titulo.situacao + " há " + titulo.atraso : titulo.situacao }),
        titulo.parcela ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(EtiquetaDeStatus, { tom: "neutro", children: "Parcela " + titulo.parcela }) : null,
        titulo.portador ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-muted", children: "Portador " + titulo.portador }) : null
      ] })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:grid-cols-5 tw:gap-3", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Cartao, { rotulo: "Valor", valor: v.duplicata }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Cartao, { rotulo: "Juros e acréscimos", valor: v.juros }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Cartao, { rotulo: descontos, valor: v.desconto }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Cartao, { rotulo: r.recebido, valor: v.recebido, tom: "entrada" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Cartao, { rotulo: "Saldo", valor: v.saldo, tom: "saldo" })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:items-center tw:gap-3 tw:text-cromado-rotulo tw:text-muted", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        "div",
        {
          role: "progressbar",
          "aria-label": r.recebido + " do total",
          "aria-valuenow": titulo.percentual,
          "aria-valuemin": 0,
          "aria-valuemax": 100,
          className: "tw:h-1.5 tw:flex-1 tw:overflow-hidden tw:rounded-full tw:bg-line",
          children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            "div",
            {
              className: "tw:h-full tw:bg-success",
              style: { width: titulo.percentual + "%" }
            }
          )
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:tabular-nums", children: titulo.percentual + "% " + r.recebido.toLowerCase() + " · emissão " + (titulo.emissao || "—") + " · vencimento " + (titulo.vencimento || "—") })
    ] })
  ] });
}
var TOM_DA_CONTA = {
  apagado: "tw:text-muted",
  total: "tw:border-t tw:border-line-strong tw:font-semibold",
  entrada: "tw:text-success",
  estorno: "tw:text-atencao",
  saldo: "tw:border-t tw:border-line-strong tw:bg-accent-soft tw:font-bold"
};
function ContaCorrente({ titulo }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Conta corrente do título", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dl", { className: "tw:overflow-hidden tw:rounded-lg tw:border tw:border-line", children: titulo.contaCorrente.map((linha, indice) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "div",
    {
      className: cx(
        "tw:flex tw:items-baseline tw:justify-between tw:gap-3 tw:px-3 tw:py-1.5",
        indice > 0 && "tw:border-t tw:border-grid-line",
        TOM_DA_CONTA[linha.tom]
      ),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dt", { children: linha.rotulo }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dd", { className: "tw:tabular-nums", children: linha.valor })
      ]
    },
    linha.rotulo
  )) }) });
}
function Resumo({ titulo }) {
  const resumo = titulo.resumo;
  const r = ROTULOS[titulo.tipo];
  if (!resumo) return null;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: r.resumo, children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "div",
    {
      className: cx(
        "tw:grid tw:gap-3 tw:rounded-lg tw:border tw:border-line tw:p-3",
        resumo.limite ? "tw:grid-cols-3" : "tw:grid-cols-2"
      ),
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-cromado-rotulo tw:text-muted", children: "Em aberto · " + resumo.abertos }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:font-semibold tw:tabular-nums", children: resumo.aberto })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-cromado-rotulo tw:text-muted", children: "Vencido · " + resumo.vencidos }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            "p",
            {
              className: cx(
                "tw:font-semibold tw:tabular-nums",
                resumo.vencido !== "0,00" && "tw:text-danger"
              ),
              children: resumo.vencido
            }
          )
        ] }),
        resumo.limite ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-cromado-rotulo tw:text-muted", children: "Limite livre de " + resumo.limite }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            "p",
            {
              className: cx(
                "tw:font-semibold tw:tabular-nums",
                resumo.livreNegativo && "tw:text-danger"
              ),
              children: resumo.livre
            }
          )
        ] }) : null
      ]
    }
  ) });
}
function Corpo({
  titulo,
  baixar,
  aoBaixar,
  aoAbrirPedido
}) {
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
  const resumo = /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:min-h-full tw:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] tw:gap-4", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-col tw:gap-4", children: [
      titulo.atraso && titulo.situacao !== "Reparcelado" ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { className: "tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-2", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { children: "Vencido há " + titulo.atraso + ", desde " + titulo.vencimento + "." }),
        baixar && baixar.permitido.permitido ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { onClick: aoBaixar, children: baixar.rotulo }) : null
      ] }) }) : null,
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ContaCorrente, { titulo }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Resumo, { titulo })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Linha do tempo", children: titulo.eventos.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: r.nenhum }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      LinhaDoTempo,
      {
        eventos: titulo.eventos,
        rotulo: "Linha do tempo do título"
      }
    ) })
  ] });
  const pessoa = /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-col tw:gap-4", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(Secao, { titulo: r.pessoa, children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:font-semibold", children: titulo.cliente }),
      titulo.razao && titulo.razao !== titulo.cliente ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: titulo.razao }) : null,
      titulo.cnpj ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:tabular-nums tw:text-muted", children: titulo.cnpj }) : null,
      titulo.empresa ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: "Empresa " + titulo.empresa }) : null,
      titulo.vendedor ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: r.gente + " " + titulo.vendedor }) : null
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Resumo, { titulo })
  ] });
  const detalhes = /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] tw:gap-4", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-col tw:gap-4", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Título", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("dl", { className: "tw:flex tw:flex-col tw:gap-1", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Parcela", valor: titulo.parcela }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Emissão", valor: titulo.emissao, numero: true }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Linha, { rotulo: "Vencimento", valor: vencimento, numero: true }),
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
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Secao,
      {
        titulo: "Acréscimos e descontos (" + titulo.acrescimos.length + ")",
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:max-h-72 tw:flex-col", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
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
    )
  ] });
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    Abas,
    {
      rotulo: "Partes do título",
      abas: [
        { id: "resumo", rotulo: "Resumo", conteudo: resumo },
        { id: "pessoa", rotulo: r.pessoa, conteudo: pessoa },
        { id: "detalhes", rotulo: "Detalhes", conteudo: detalhes }
      ]
    }
  );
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
      largura: 1e3,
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
        consulta.isPending ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Carregando, { area: true }) : consulta.isError ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: mensagemDe(consulta.error) }) : titulo ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-4", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Topo, { titulo }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Corpo,
            {
              titulo,
              baixar: titulo.comandos.find((c) => c.nome === "baixarTitulo") ?? null,
              aoBaixar: () => setComando(
                titulo.comandos.find((c) => c.nome === "baixarTitulo") ?? null
              ),
              aoAbrirPedido: () => setPedidoAberto(true)
            }
          )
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
