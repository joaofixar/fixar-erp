/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Paginacao
} from "./telas-chunk-3KUFFART.js";
import {
  Data
} from "./telas-chunk-GLWMIYM7.js";
import {
  Grade,
  Vazio
} from "./telas-chunk-F4OFO5OK.js";
import "./telas-chunk-NBT6AEI6.js";
import "./telas-chunk-HZ2HN2F5.js";
import {
  Escolha
} from "./telas-chunk-JWEBDW33.js";
import {
  Aviso,
  Botao,
  Campo,
  Entrada,
  array,
  boolean,
  keepPreviousData,
  mensagemDe,
  number,
  object,
  optional,
  require_jsx_runtime,
  require_react,
  string,
  useQuery
} from "./telas-chunk-YTG2ICM6.js";
import "./telas-chunk-7CXIVOQO.js";
import "./telas-chunk-PTGA4RXY.js";
import "./telas-chunk-I6QYNWBF.js";
import "./telas-chunk-BXD244GH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/etc/auditoria.tsx
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var Linha = object({
  id: string(),
  acao: string(),
  quem: string(),
  login: string(),
  tabela: string(),
  registro: string(),
  quando: string(),
  ip: string(),
  detalhe: boolean()
});
var Registros = object({ linhas: array(Linha), total: number(), pagina: number(), porPagina: number() });
var Detalhe = object({
  id: string(),
  acao: string(),
  quem: string(),
  login: string(),
  tabela: string(),
  registro: string(),
  quando: string(),
  ip: string(),
  // de só na alteração; na inclusão e na exclusão do legado há um valor só.
  campos: array(object({ campo: string(), de: optional(string()), para: string(), longo: boolean() }))
});
var COLUNAS = [
  { id: "quando", rotulo: "Data/hora", estreita: true },
  { id: "acao", rotulo: "Ação", estreita: true },
  { id: "quem", rotulo: "Quem" },
  { id: "tabela", rotulo: "Tabela", estreita: true },
  { id: "registro", rotulo: "Registro", alinhar: "direita", estreita: true },
  { id: "ip", rotulo: "IP", estreita: true }
];
var ACOES = [
  { valor: "I", rotulo: "Inclusão" },
  { valor: "U", rotulo: "Alteração" },
  { valor: "D", rotulo: "Exclusão" }
];
var FILTROS = [
  { id: "tabela", rotulo: "Tabela", largura: "tw:w-28" },
  { id: "registro", rotulo: "Registro", largura: "tw:w-28", numero: true },
  { id: "quem", rotulo: "Login ou nome", largura: "tw:w-52" }
];
function Valor({ texto, longo }) {
  if (longo) {
    return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("details", { children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("summary", { className: "tw:cursor-pointer tw:text-muted", children: texto.length + " caracteres" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:break-all", children: texto })
    ] });
  }
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:break-all", children: texto });
}
function PainelDoDetalhe({ detalhe }) {
  const comDe = detalhe.campos.some((campo) => campo.de !== void 0);
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { "data-fx-detalhe": detalhe.id, className: "tw:flex tw:flex-col tw:gap-2", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h2", { className: "tw:font-semibold", children: detalhe.acao + " em " + detalhe.tabela + " " + detalhe.registro }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("dl", { className: "tw:grid tw:grid-cols-[auto_1fr] tw:gap-x-3 tw:gap-y-0.5", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dt", { className: "tw:text-muted", children: "Quem" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dd", { children: detalhe.quem ? detalhe.quem + " (" + detalhe.login + ")" : "—" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dt", { className: "tw:text-muted", children: "Quando" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dd", { className: "tw:tabular-nums", children: detalhe.quando }),
      detalhe.ip && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dt", { className: "tw:text-muted", children: "IP" }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dd", { className: "tw:tabular-nums", children: detalhe.ip })
      ] })
    ] }),
    detalhe.campos.length === 0 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: "Sem campos registrados." }) : /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("table", { className: "tw:w-full tw:border-collapse", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("thead", { children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("tr", { className: "tw:border-b tw:border-line tw:text-left", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("th", { className: "tw:py-1 tw:pr-2 tw:font-medium", children: "Campo" }),
        comDe && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("th", { className: "tw:py-1 tw:pr-2 tw:font-medium", children: "De" }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("th", { className: "tw:py-1 tw:font-medium", children: comDe ? "Para" : "Valor" })
      ] }) }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("tbody", { children: detalhe.campos.map((campo) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("tr", { className: "tw:border-b tw:border-line tw:align-top", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("th", { scope: "row", className: "tw:py-1 tw:pr-2 tw:text-left tw:font-normal", children: campo.campo }),
        comDe && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("td", { className: "tw:py-1 tw:pr-2", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Valor, { texto: campo.de ?? "", longo: campo.longo }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("td", { className: "tw:py-1", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Valor, { texto: campo.para, longo: campo.longo }) })
      ] }, campo.campo)) })
    ] })
  ] });
}
function Auditoria({ fonte }) {
  const [filtro, setFiltro] = React.useState({});
  const [pagina, setPagina] = React.useState(1);
  const [limpezas, setLimpezas] = React.useState(0);
  const [escolhida, setEscolhida] = React.useState(null);
  const consultar = fonte.consultar;
  const registros = useQuery({
    queryKey: [fonte.id, "registros", filtro, pagina],
    queryFn: () => {
      if (!consultar) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("registros", { ...filtro, pagina: String(pagina) }, Registros);
    },
    placeholderData: keepPreviousData
  });
  const detalhe = useQuery({
    queryKey: [fonte.id, "registro", escolhida],
    queryFn: () => {
      if (!consultar || escolhida === null) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("registro", { id: escolhida }, Detalhe);
    },
    enabled: escolhida !== null
  });
  function filtrar(evento) {
    evento.preventDefault();
    const valores = {};
    for (const [nome, valor] of new FormData(evento.currentTarget)) {
      if (typeof valor === "string" && valor.trim() !== "") valores[nome] = valor.trim();
    }
    setFiltro(valores);
    setPagina(1);
    setEscolhida(null);
  }
  function limpar() {
    setFiltro({});
    setPagina(1);
    setEscolhida(null);
    setLimpezas((quantas) => quantas + 1);
  }
  const lista = registros.data;
  const filtrado = Object.keys(filtro).length > 0;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { "data-fx-react": "", "data-fx-auditoria": "", className: "tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:gap-2 tw:bg-paper tw:p-3", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
      "form",
      {
        onSubmit: filtrar,
        "aria-label": "Filtro",
        className: "tw:flex tw:shrink-0 tw:flex-wrap tw:items-end tw:gap-x-3 tw:gap-y-2 tw:rounded-lg tw:border tw:border-line tw:bg-header tw:px-2.5 tw:py-2",
        children: [
          FILTROS.map((campo) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: campo.id, rotulo: campo.rotulo, className: campo.largura, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Entrada, { name: campo.id, defaultValue: filtro[campo.id] ?? "", numero: campo.numero }) }, campo.id)),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "acao", rotulo: "Ação", className: "tw:w-36", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Escolha, { name: "acao", opcoes: ACOES, defaultValue: filtro["acao"] ?? "", placeholder: "Todas" }) }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "de", rotulo: "De", className: "tw:w-36", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Data, { valor: filtro["de"] ?? "", aoMudar: () => void 0 }) }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: "ate", rotulo: "Até", className: "tw:w-36", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Data, { valor: filtro["ate"] ?? "", aoMudar: () => void 0 }) }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:ml-auto tw:flex tw:items-center tw:gap-1.5", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { type: "submit", children: "Filtrar" }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { onClick: limpar, disabled: !filtrado, motivo: "Nenhum filtro aplicado.", children: "Limpar" })
          ] })
        ]
      },
      limpezas
    ),
    registros.error && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: mensagemDe(registros.error) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:gap-3", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-2", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Grade,
          {
            rotulo: "Registros de auditoria",
            colunas: COLUNAS,
            linhas: (lista?.linhas ?? []).map((linha) => ({
              chave: linha.id,
              celulas: [linha.quando, linha.acao, linha.quem || linha.login, linha.tabela, linha.registro, linha.ip]
            })),
            total: lista?.total,
            primeira: lista ? (lista.pagina - 1) * lista.porPagina : 0,
            ocupada: registros.isFetching,
            aoAbrir: (linha) => setEscolhida(linha.chave),
            vazio: registros.isPending ? null : filtrado ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Vazio, { titulo: "Nenhum registro com este filtro", texto: "Mude o filtro ou limpe para ver todos.", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { onClick: limpar, children: "Limpar filtro" }) }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Vazio, { titulo: "Nenhum registro de auditoria" })
          }
        ),
        lista && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-(--fx-campo) tw:shrink-0 tw:items-center tw:justify-between tw:gap-3", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { role: "status", className: "tw:tabular-nums tw:text-muted", children: lista.total === 1 ? "1 registro" : lista.total.toLocaleString("pt-BR") + " registros" }),
          lista.total > lista.porPagina && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Paginacao, { total: lista.total, porPagina: lista.porPagina, pagina, aoMudar: setPagina })
        ] })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        "section",
        {
          "aria-label": "Detalhe do registro",
          className: "tw:w-96 tw:shrink-0 tw:overflow-auto tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:p-3",
          children: escolhida === null ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: "Abra uma linha (Enter ou clique) para ver o que mudou." }) : detalhe.error ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: mensagemDe(detalhe.error) }) : detalhe.data ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(PainelDoDetalhe, { detalhe: detalhe.data }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { role: "status", className: "tw:text-muted", children: "Carregando…" })
        }
      )
    ] })
  ] });
}
export {
  Auditoria as default
};
