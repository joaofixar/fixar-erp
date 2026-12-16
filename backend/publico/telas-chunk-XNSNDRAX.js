/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  require_jsx_runtime,
  require_react
} from "./telas-chunk-XCL4Y7CZ.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/tela/regiao.tsx
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
function useRegiao(hospede, qual, pedir) {
  const [no, setNo] = React.useState(null);
  React.useEffect(() => {
    if (!pedir || no || !hospede?.regiao) return;
    setNo(hospede.regiao(qual));
  }, [pedir, no, hospede, qual]);
  return no;
}
var TOM_DO_VALOR = {
  sucesso: "tw:text-success",
  perigo: "tw:text-danger",
  atencao: "tw:text-atencao",
  info: "tw:text-accent",
  neutro: "tw:text-muted"
};
function SecaoDoInspetor({ secao }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("section", { "data-fx-inspetor-secao": secao.titulo, className: "tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h3", { className: "tw:m-0 tw:mb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: secao.titulo }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dl", { "data-fx-inspetor-campos": "", className: "tw:m-0 tw:grid tw:grid-cols-[auto_minmax(0,1fr)] tw:gap-x-3 tw:gap-y-0.5", children: secao.linhas.map((linha, indice) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(React.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("dt", { className: linha.destaque ? "tw:mt-1 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:pt-1 tw:font-semibold " + (TOM_DO_VALOR[linha.tom ?? ""] ?? "tw:text-ink") : "tw:truncate tw:text-muted", children: linha.rotulo }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        "dd",
        {
          className: "tw:m-0 tw:truncate tw:text-right tw:tabular-nums " + (linha.destaque ? "tw:mt-1 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:pt-1 tw:text-cromado-titulo tw:font-semibold " : "") + (TOM_DO_VALOR[linha.tom ?? ""] ?? "tw:text-ink"),
          title: linha.valor,
          children: linha.valor
        }
      )
    ] }, indice + linha.rotulo)) })
  ] });
}

export {
  useRegiao,
  SecaoDoInspetor
};
