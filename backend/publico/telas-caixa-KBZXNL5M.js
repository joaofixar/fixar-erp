/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Carregando,
  Grade,
  Vazio
} from "./telas-chunk-C6UV2J2X.js";
import "./telas-chunk-NBT6AEI6.js";
import "./telas-chunk-HZ2HN2F5.js";
import {
  JanelaDoComando
} from "./telas-chunk-MMLLMOMH.js";
import "./telas-chunk-7ZI7OOIV.js";
import {
  Janela
} from "./telas-chunk-CURAPLX7.js";
import "./telas-chunk-XOLG7Q67.js";
import {
  Data
} from "./telas-chunk-CKQOI4YL.js";
import "./telas-chunk-SUYI5HWS.js";
import {
  Aviso,
  Botao,
  Comando,
  GUARDADO,
  array,
  boolean,
  cx,
  mensagemDe,
  object,
  require_jsx_runtime,
  require_react,
  string,
  useQuery,
  useQueryClient
} from "./telas-chunk-J3WANOBY.js";
import "./telas-chunk-7CXIVOQO.js";
import "./telas-chunk-PTGA4RXY.js";
import "./telas-chunk-I6QYNWBF.js";
import "./telas-chunk-BXD244GH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/fin/caixa.tsx
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var Conta = object({
  id: string(),
  nome: string(),
  agencia: string(),
  numero: string(),
  saldo: string(),
  saldoDivergente: string(),
  de: string(),
  ate: string(),
  saldoAnterior: string(),
  entradas: string(),
  saidas: string(),
  saldoFinal: string(),
  cortado: boolean(),
  extrato: array(
    object({
      id: string(),
      data: string(),
      descricao: string(),
      complemento: string(),
      conta: string(),
      pessoa: string(),
      portador: string(),
      origem: string(),
      observacao: string(),
      conciliado: boolean(),
      valor: string(),
      saldo: string()
    })
  ),
  comandos: array(Comando)
});
var COLUNAS = [
  { id: "data", rotulo: "Data", estreita: true },
  { id: "descricao", rotulo: "Referente" },
  { id: "conta", rotulo: "Conta do plano" },
  { id: "pessoa", rotulo: "Cliente/fornecedor" },
  { id: "origem", rotulo: "Origem", estreita: true },
  { id: "valor", rotulo: "Valor", alinhar: "direita", estreita: true },
  { id: "saldo", rotulo: "Saldo", alinhar: "direita", estreita: true }
];
function Numero({
  rotulo,
  valor,
  tom
}) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-col tw:gap-0.5", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted", children: rotulo }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      "span",
      {
        className: cx(
          "tw:font-semibold tw:tabular-nums",
          tom === "entrada" && "tw:text-success",
          tom === "saida" && "tw:text-danger"
        ),
        children: valor
      }
    )
  ] });
}
function JanelaDaConta({
  fonte,
  chave,
  aoFechar
}) {
  const [periodo, setPeriodo] = React.useState({ de: "", ate: "" });
  const consulta = useQuery({
    queryKey: [fonte.id, "conta", chave, periodo.de, periodo.ate],
    queryFn: () => {
      if (!fonte.consultar)
        throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar(
        "conta",
        { id: chave, de: periodo.de, ate: periodo.ate },
        Conta
      );
    },
    placeholderData: (anterior) => anterior
  });
  const guardado = useQueryClient();
  const [comando, setComando] = React.useState(null);
  const conta = consulta.data;
  function concluido() {
    setComando(null);
    void consulta.refetch();
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
  }
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    Janela,
    {
      aberta: true,
      titulo: conta ? conta.nome : "Conta",
      largura: 1e3,
      alta: true,
      aoFechar,
      rodape: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        (conta?.comandos ?? []).map((item) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            variante: item.nome === "lancar" ? "primario" : "padrao",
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
        consulta.isPending ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Carregando, { area: true }) : consulta.isError ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: mensagemDe(consulta.error) }) : conta ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-3", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-wrap tw:items-end tw:gap-6", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Numero, { rotulo: "Saldo da conta", valor: conta.saldo }),
            conta.agencia || conta.numero ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:text-muted", children: [
              conta.agencia && "Agência " + conta.agencia,
              conta.numero && "Conta " + conta.numero
            ].filter(Boolean).join(" · ") }) : null,
            /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:ms-auto tw:flex tw:items-end tw:gap-2", children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("label", { className: "tw:flex tw:flex-col tw:gap-0.5", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-muted", children: "De" }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  Data,
                  {
                    valor: conta.de,
                    aoMudar: (de) => de && setPeriodo((p) => ({ ...p, de }))
                  },
                  "de" + conta.de
                )
              ] }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("label", { className: "tw:flex tw:flex-col tw:gap-0.5", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-muted", children: "Até" }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  Data,
                  {
                    valor: conta.ate,
                    aoMudar: (ate) => ate && setPeriodo((p) => ({ ...p, ate }))
                  },
                  "ate" + conta.ate
                )
              ] })
            ] })
          ] }),
          conta.saldoDivergente ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "atencao", children: "A soma dos lançamentos dá " + conta.saldoDivergente + ", diferente do saldo guardado. Use Atualizar saldo para acertar." }) : null,
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:grid-cols-4 tw:gap-4 tw:rounded-md tw:border tw:border-line tw:p-3", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Numero, { rotulo: "Saldo anterior", valor: conta.saldoAnterior }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Numero, { rotulo: "Entradas", valor: conta.entradas, tom: "entrada" }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Numero, { rotulo: "Saídas", valor: conta.saidas, tom: "saida" }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Numero, { rotulo: "Saldo no fim do período", valor: conta.saldoFinal })
          ] }),
          conta.cortado ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "info", children: "O período tem lançamentos demais; a lista mostra os mil primeiros. Diminua o período." }) : null,
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            "div",
            {
              className: cx(
                "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col",
                consulta.isFetching && "tw:opacity-60"
              ),
              children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                Grade,
                {
                  rotulo: "Extrato da conta",
                  colunas: COLUNAS,
                  linhas: conta.extrato.map((l) => ({
                    chave: l.id,
                    celulas: [
                      l.data,
                      l.complemento ? l.descricao + " · " + l.complemento : l.descricao,
                      l.conta,
                      l.pessoa,
                      l.origem,
                      l.valor,
                      l.saldo
                    ]
                  })),
                  total: conta.extrato.length,
                  vazio: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Vazio, { titulo: "Nenhum lançamento no período." })
                }
              )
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
        )
      ]
    }
  );
}
export {
  JanelaDaConta as default
};
