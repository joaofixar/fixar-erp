/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Dialog,
  DialogBackdrop,
  DialogContent,
  DialogTitle
} from "./telas-chunk-IETYUHBB.js";
import {
  Botao,
  Icone,
  cx,
  require_jsx_runtime,
  require_react
} from "./telas-chunk-LFBKMPUD.js";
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
var TOM_DA_LINHA = {
  sucesso: "tw:text-success",
  perigo: "tw:text-danger",
  atencao: "tw:text-atencao",
  info: "tw:text-accent",
  neutro: "tw:text-muted"
};
function TabelaDoPainel({ tabela }) {
  if (tabela.linhas.length === 0) return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:m-0 tw:px-2.5 tw:py-3 tw:text-muted", children: "Nada registrado." });
  const tons = tabela.tons;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("table", { "data-fx-tabela-do-painel": tabela.id, className: "tw:w-full tw:border-collapse tw:text-passo", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("thead", { children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("tr", { children: tabela.colunas.map((coluna) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      "th",
      {
        className: "tw:sticky tw:top-0 tw:border-0 tw:border-r tw:border-b tw:border-solid tw:border-line tw:bg-header tw:p-(--fx-cabeca) tw:font-semibold tw:whitespace-nowrap tw:last:border-r-0 " + (coluna.numero ? "tw:text-right" : "tw:text-left"),
        children: coluna.rotulo
      },
      coluna.rotulo
    )) }) }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("tbody", { children: tabela.linhas.map((linha, indice) => {
      const tom = tons ? TOM_DA_LINHA[tons.valores[linha[tons.coluna] ?? ""] ?? ""] : void 0;
      return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("tr", { className: "tw:hover:bg-hover", children: tabela.colunas.map((coluna, posicao) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        "td",
        {
          className: "tw:border-0 tw:border-r tw:border-b tw:border-solid tw:border-grid-line tw:p-(--fx-celula) tw:last:border-r-0 " + (coluna.numero ? "tw:text-right tw:tabular-nums tw:whitespace-nowrap " : "") + (tom && tons && (posicao === tons.coluna || posicao === tons.coluna + 1) ? tom + (posicao === tons.coluna ? " tw:font-semibold" : "") : ""),
          children: linha[posicao] ?? ""
        },
        coluna.rotulo
      )) }, indice);
    }) })
  ] });
}
function FotosDoRegistro({ imagens, titulo, compacta = false }) {
  const [atual, setAtual] = React.useState(0);
  const [ampliada, setAmpliada] = React.useState(false);
  const [falhas, setFalhas] = React.useState({});
  const indice = Math.min(atual, imagens.length - 1);
  const imagem = imagens[indice];
  if (!imagem) return null;
  const passar = (passo) => setAtual((indice + passo + imagens.length) % imagens.length);
  const nome = imagem.titulo || titulo;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("section", { "data-fx-fotos": "", "aria-label": "Fotos", className: "tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:bg-paper", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
      "button",
      {
        type: "button",
        onClick: () => setAmpliada(true),
        title: "Ampliar a foto",
        className: cx(
          "tw:group tw:relative tw:flex tw:w-full tw:cursor-zoom-in tw:items-center tw:justify-center tw:border-0 tw:bg-paper tw:p-2 tw:outline-none tw:focus-visible:shadow-foco",
          compacta ? "tw:h-36" : "tw:aspect-[4/3]"
        ),
        children: [
          falhas[imagem.url] ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-muted", children: "Foto indisponível" }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            "img",
            {
              src: imagem.url,
              alt: nome,
              loading: "lazy",
              onError: () => setFalhas((antes) => ({ ...antes, [imagem.url]: true })),
              className: "tw:max-h-full tw:max-w-full tw:object-contain"
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { className: "tw:absolute tw:right-2 tw:bottom-1.5 tw:flex tw:items-center tw:gap-1 tw:rounded-sm tw:bg-paper/85 tw:px-1 tw:text-cromado-rotulo tw:text-muted tw:opacity-0 tw:group-hover:opacity-100 tw:group-focus-visible:opacity-100", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Icone, { nome: "expandir" }),
            imagens.length > 1 ? indice + 1 + "/" + imagens.length + " · " : "",
            "ampliar"
          ] })
        ]
      }
    ),
    imagens.length > 1 && !compacta ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { role: "group", "aria-label": "Outras fotos", className: "tw:flex tw:gap-1 tw:overflow-x-auto tw:px-2 tw:pb-2", children: imagens.map((outra, posicao) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      "button",
      {
        type: "button",
        "aria-label": "Foto " + (posicao + 1),
        "aria-pressed": posicao === indice,
        onClick: () => setAtual(posicao),
        className: cx(
          "tw:flex tw:size-10 tw:shrink-0 tw:items-center tw:justify-center tw:overflow-hidden tw:rounded-sm tw:border tw:border-solid tw:bg-paper tw:p-0.5 tw:outline-none tw:focus-visible:shadow-foco",
          posicao === indice ? "tw:border-accent" : "tw:border-line"
        ),
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("img", { src: outra.url, alt: "", loading: "lazy", className: "tw:max-h-full tw:max-w-full tw:object-contain" })
      },
      outra.url
    )) }) : null,
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(Dialog, { open: ampliada, onOpenChange: setAmpliada, children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(DialogBackdrop, { className: "tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/60" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
        DialogContent,
        {
          className: "tw:fixed tw:inset-8 tw:z-200001 tw:m-0 tw:flex tw:flex-col tw:overflow-hidden tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-0 tw:text-ink tw:shadow-flutuante tw:outline-none",
          onKeyDown: (evento) => {
            if (imagens.length < 2) return;
            if (evento.key === "ArrowRight") passar(1);
            if (evento.key === "ArrowLeft") passar(-1);
          },
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:shrink-0 tw:items-center tw:gap-2 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-header tw:px-3 tw:py-1.5", children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(DialogTitle, { className: "tw:m-0 tw:min-w-0 tw:flex-1 tw:truncate tw:text-cromado-titulo tw:font-semibold", children: titulo }),
              imagens.length > 1 ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:tabular-nums tw:text-muted", children: indice + 1 + " de " + imagens.length }) : null,
              imagens.length > 1 ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "comando", onClick: () => passar(-1), children: "Anterior" }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "comando", onClick: () => passar(1), children: "Próxima" })
              ] }) : null,
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "comando", icone: "fechar", onClick: () => setAmpliada(false), children: "Fechar" })
            ] }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:items-center tw:justify-center tw:bg-paper tw:p-4", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("img", { src: imagem.url, alt: nome, className: "tw:max-h-full tw:max-w-full tw:object-contain" }) })
          ]
        }
      )
    ] })
  ] });
}

export {
  useRegiao,
  SecaoDoInspetor,
  TabelaDoPainel,
  FotosDoRegistro
};
