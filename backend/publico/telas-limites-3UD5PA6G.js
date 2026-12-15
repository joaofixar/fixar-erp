/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  JanelaDoComando
} from "./telas-chunk-PTTPQXI4.js";
import "./telas-chunk-3RO35EEA.js";
import "./telas-chunk-FOUTVM36.js";
import "./telas-chunk-RQGEH2NM.js";
import {
  Carregando,
  EtiquetaDeStatus,
  Grade,
  Vazio
} from "./telas-chunk-KL2HTVCS.js";
import "./telas-chunk-NBT6AEI6.js";
import "./telas-chunk-HZ2HN2F5.js";
import {
  Janela
} from "./telas-chunk-Z5ELJJZB.js";
import "./telas-chunk-XOLG7Q67.js";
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
} from "./telas-chunk-K35AFXRW.js";
import "./telas-chunk-7CXIVOQO.js";
import "./telas-chunk-PTGA4RXY.js";
import "./telas-chunk-I6QYNWBF.js";
import "./telas-chunk-BXD244GH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/fin/limites.tsx
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var Cliente = object({
  id: string(),
  nome: string(),
  fantasia: string(),
  cnpj: string(),
  liberado: boolean(),
  limite: string(),
  aberto: string(),
  vencido: string(),
  saldo: string(),
  saldoNegativo: boolean(),
  observacaoComercial: string(),
  observacaoAdministracao: string(),
  titulos: array(
    object({
      id: string(),
      duplicata: string(),
      vencimento: string(),
      vencido: boolean(),
      saldo: string()
    })
  ),
  comandos: array(Comando)
});
var COLUNAS = [
  { id: "duplicata", rotulo: "Duplicata" },
  { id: "vencimento", rotulo: "Vencimento", estreita: true, vence: true },
  { id: "saldo", rotulo: "Saldo", alinhar: "direita", estreita: true }
];
function Numero({
  rotulo,
  valor,
  perigo = false
}) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-col tw:gap-0.5", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted", children: rotulo }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      "span",
      {
        className: cx(
          "tw:font-semibold tw:tabular-nums",
          perigo && "tw:text-danger"
        ),
        children: valor
      }
    )
  ] });
}
function Observacao({ titulo, texto }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("section", { "aria-label": titulo, className: "tw:flex tw:flex-col tw:gap-1", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h3", { className: "tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: titulo }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: cx("tw:whitespace-pre-line", !texto && "tw:text-muted"), children: texto || "—" })
  ] });
}
function JanelaDoLimite({
  fonte,
  chave,
  aoFechar
}) {
  const consulta = useQuery({
    queryKey: [fonte.id, "cliente", chave],
    queryFn: () => {
      if (!fonte.consultar)
        throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar("cliente", { id: chave }, Cliente);
    }
  });
  const guardado = useQueryClient();
  const [comando, setComando] = React.useState(null);
  const cliente = consulta.data;
  function concluido() {
    setComando(null);
    void consulta.refetch();
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
  }
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    Janela,
    {
      aberta: true,
      titulo: cliente ? cliente.nome : "Limite de crédito",
      largura: 760,
      alta: true,
      aoFechar,
      rodape: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        (cliente?.comandos ?? []).map((item) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            variante: "primario",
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
        consulta.isPending ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Carregando, { area: true }) : consulta.isError ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: mensagemDe(consulta.error) }) : cliente ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-3", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:items-center tw:gap-2", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(EtiquetaDeStatus, { tom: cliente.liberado ? "sucesso" : "perigo", children: cliente.liberado ? "Crédito liberado" : "Crédito bloqueado" }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-muted", children: [
              cliente.fantasia !== cliente.nome ? cliente.fantasia : "",
              cliente.cnpj
            ].filter(Boolean).join(" · ") })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:grid-cols-4 tw:gap-4 tw:rounded-md tw:border tw:border-line tw:p-3", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Numero, { rotulo: "Limite", valor: cliente.limite }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Numero, { rotulo: "Em aberto", valor: cliente.aberto }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              Numero,
              {
                rotulo: "Vencido",
                valor: cliente.vencido,
                perigo: cliente.vencido !== "0,00"
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              Numero,
              {
                rotulo: "Saldo do limite",
                valor: cliente.saldo,
                perigo: cliente.saldoNegativo
              }
            )
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:min-h-0 tw:flex-1 tw:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] tw:gap-4", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-h-0 tw:flex-col tw:gap-1.5", children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h3", { className: "tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: "Títulos em aberto (" + cliente.titulos.length + ")" }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                Grade,
                {
                  rotulo: "Títulos em aberto",
                  colunas: COLUNAS,
                  linhas: cliente.titulos.map((t) => ({
                    chave: t.id,
                    celulas: [t.duplicata, t.vencimento, t.saldo]
                  })),
                  total: cliente.titulos.length,
                  vazio: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Vazio, { titulo: "Nenhum título em aberto." })
                }
              )
            ] }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-col tw:gap-4 tw:overflow-auto", children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                Observacao,
                {
                  titulo: "Observação financeira (comercial)",
                  texto: cliente.observacaoComercial
                }
              ),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                Observacao,
                {
                  titulo: "Observação financeira (administração)",
                  texto: cliente.observacaoAdministracao
                }
              )
            ] })
          ] })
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
  JanelaDoLimite as default
};
