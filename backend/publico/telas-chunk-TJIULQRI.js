/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Dialog,
  DialogBackdrop,
  DialogContent,
  DialogTitle
} from "./telas-chunk-UDSTEYK6.js";
import {
  Botao,
  Icone,
  cx,
  require_jsx_runtime,
  require_react
} from "./telas-chunk-SLFZLBCP.js";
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
var TIPOS_DA_FOTO = ["image/jpeg", "image/png", "image/webp"];
var TAMANHO_DA_ESCOLHA = 20 * 1024 * 1024;
var LADO_DA_FOTO = 1600;
var FOTO_FORA_DO_FORMATO = "Escolha uma imagem JPG, PNG ou WebP de até 20 MB.";
var FOTO_ILEGIVEL = "Não foi possível ler esta imagem. Escolha outra.";
var SEM_WEBP = "Este navegador não gerou o WebP.";
async function fotoEmWebp(arquivo) {
  if (!TIPOS_DA_FOTO.includes(arquivo.type) || arquivo.size > TAMANHO_DA_ESCOLHA) throw new Error(FOTO_FORA_DO_FORMATO);
  let imagem;
  try {
    imagem = await createImageBitmap(arquivo);
  } catch {
    throw new Error(FOTO_ILEGIVEL);
  }
  const fator = Math.min(1, LADO_DA_FOTO / Math.max(imagem.width, imagem.height));
  const quadro = document.createElement("canvas");
  quadro.width = Math.max(1, Math.round(imagem.width * fator));
  quadro.height = Math.max(1, Math.round(imagem.height * fator));
  const contexto = quadro.getContext("2d");
  if (!contexto) throw new Error(SEM_WEBP);
  contexto.imageSmoothingQuality = "high";
  contexto.drawImage(imagem, 0, 0, quadro.width, quadro.height);
  imagem.close();
  const blob = await new Promise((pronto) => quadro.toBlob(pronto, "image/webp", 0.85));
  if (!blob || blob.type !== "image/webp") throw new Error(SEM_WEBP);
  const nome = arquivo.name.replace(/\.[^.]*$/, "") || "foto";
  return new File([blob], nome + ".webp", { type: "image/webp" });
}
function arquivoDoArrasto(evento) {
  return Array.from(evento.dataTransfer.files).find((arquivo) => arquivo.type.startsWith("image/")) ?? null;
}
function FotosDoRegistro({ imagens, titulo, compacta = false, envio }) {
  const [atual, setAtual] = React.useState(0);
  const [ampliada, setAmpliada] = React.useState(false);
  const [falhas, setFalhas] = React.useState({});
  const [ocupado, setOcupado] = React.useState("");
  const [erro, setErro] = React.useState("");
  const [sobre, setSobre] = React.useState(false);
  const [confirmarRemocao, setConfirmarRemocao] = React.useState(false);
  const escolha = React.useRef(null);
  const quantas = React.useRef(imagens.length);
  const podeEnviar = !!envio?.permitido;
  React.useEffect(() => {
    if (imagens.length > quantas.current) setAtual(imagens.length - 1);
    quantas.current = imagens.length;
  }, [imagens.length]);
  async function enviar(arquivo) {
    if (!arquivo || !envio || !podeEnviar || ocupado) return;
    setErro("");
    setOcupado("enviando");
    try {
      const recusa = await envio.enviar(arquivo);
      if (recusa) setErro(recusa);
    } catch (falha) {
      setErro(falha instanceof Error ? falha.message : String(falha));
    } finally {
      setOcupado("");
      if (escolha.current) escolha.current.value = "";
    }
  }
  async function remover(id) {
    if (!envio || ocupado) return;
    setErro("");
    setOcupado("removendo");
    try {
      const recusa = await envio.remover(id);
      if (recusa) setErro(recusa);
      else {
        setAmpliada(false);
        setAtual(0);
      }
    } catch (falha) {
      setErro(falha instanceof Error ? falha.message : String(falha));
    } finally {
      setOcupado("");
      setConfirmarRemocao(false);
    }
  }
  const arrasto = podeEnviar ? {
    onDragOver: (evento) => {
      if (!Array.from(evento.dataTransfer.types).includes("Files")) return;
      evento.preventDefault();
      evento.dataTransfer.dropEffect = "copy";
      setSobre(true);
    },
    onDragLeave: (evento) => {
      if (!evento.currentTarget.contains(evento.relatedTarget)) setSobre(false);
    },
    onDrop: (evento) => {
      evento.preventDefault();
      setSobre(false);
      const arquivo = arquivoDoArrasto(evento);
      if (arquivo) void enviar(arquivo);
      else setErro(FOTO_FORA_DO_FORMATO);
    }
  } : {};
  const entrada = podeEnviar ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    "input",
    {
      ref: escolha,
      type: "file",
      accept: TIPOS_DA_FOTO.join(","),
      hidden: true,
      "data-fx-escolher-foto": "",
      onChange: (evento) => void enviar(evento.target.files?.[0])
    }
  ) : null;
  const aviso = erro ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { role: "alert", className: "tw:m-0 tw:px-2 tw:pb-2 tw:text-danger", children: erro }) : null;
  const indice = Math.min(atual, imagens.length - 1);
  const imagem = imagens[indice];
  if (!imagem) {
    if (!envio) return null;
    return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("section", { "data-fx-fotos": "", "aria-label": "Fotos", className: "tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:bg-paper tw:p-2", ...arrasto, children: [
      entrada,
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
        "button",
        {
          type: "button",
          "data-fx-sem-foto": "",
          disabled: !podeEnviar || !!ocupado,
          title: podeEnviar ? "Adicionar foto" : envio.motivo,
          onClick: () => escolha.current?.click(),
          className: cx(
            // Sem foto, uma faixa baixa: os quadros (estoque, custos, preço) ficam à vista.
            "tw:flex tw:h-16 tw:w-full tw:items-center tw:gap-3 tw:rounded-md tw:border tw:border-dashed tw:px-3 tw:text-left tw:outline-none tw:focus-visible:shadow-foco",
            sobre ? "tw:border-accent tw:bg-accent-soft tw:text-accent" : "tw:border-line tw:bg-header tw:text-muted",
            podeEnviar && !ocupado ? "tw:cursor-pointer tw:hover:border-accent tw:hover:text-accent" : "tw:cursor-default"
          ),
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:flex tw:size-9 tw:shrink-0 tw:items-center tw:justify-center tw:rounded-full tw:border tw:border-solid tw:border-line tw:bg-paper tw:[&>svg]:size-5", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Icone, { nome: ocupado ? "carregando" : "foto", className: ocupado ? "tw:animate-spin" : void 0 }) }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:flex tw:min-w-0 tw:flex-col", children: ocupado ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:font-semibold", children: "Enviando foto…" }) : podeEnviar ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:font-semibold tw:text-ink", children: "Adicionar foto" }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:text-cromado-rotulo", children: "Arraste ou clique · JPG, PNG ou WebP" })
            ] }) : /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:font-semibold", children: "Sem foto" }),
              envio.motivo ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:truncate tw:text-cromado-rotulo", children: envio.motivo }) : null
            ] }) })
          ]
        }
      ),
      erro ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { role: "alert", className: "tw:m-0 tw:pt-2 tw:text-danger", children: erro }) : null
    ] });
  }
  const passar = (passo) => setAtual((indice + passo + imagens.length) % imagens.length);
  const nome = imagem.titulo || titulo;
  const miniaturas = !compacta && (imagens.length > 1 || podeEnviar);
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "section",
    {
      "data-fx-fotos": "",
      "aria-label": "Fotos",
      className: cx("tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:bg-paper", sobre && "tw:bg-accent-soft tw:shadow-[inset_0_0_0_2px_var(--color-accent)]"),
      ...arrasto,
      children: [
        entrada,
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
        miniaturas ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { role: "group", "aria-label": "Outras fotos", className: "tw:flex tw:gap-1 tw:overflow-x-auto tw:px-2 tw:pb-2", children: [
          imagens.map((outra, posicao) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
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
          )),
          podeEnviar ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            "button",
            {
              type: "button",
              "data-fx-adicionar-foto": "",
              "aria-label": "Adicionar foto",
              title: "Adicionar foto (ou arraste a imagem sobre a foto)",
              disabled: !!ocupado,
              onClick: () => escolha.current?.click(),
              className: "tw:flex tw:size-10 tw:shrink-0 tw:cursor-pointer tw:items-center tw:justify-center tw:rounded-sm tw:border tw:border-dashed tw:border-line tw:bg-header tw:p-0 tw:text-muted tw:outline-none tw:hover:border-accent tw:hover:text-accent tw:focus-visible:shadow-foco",
              children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Icone, { nome: ocupado === "enviando" ? "carregando" : "incluir", className: ocupado === "enviando" ? "tw:animate-spin" : void 0 })
            }
          ) : null
        ] }) : null,
        aviso,
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
          Dialog,
          {
            open: ampliada,
            onOpenChange: (aberta) => {
              setAmpliada(aberta);
              setConfirmarRemocao(false);
            },
            children: [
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
                      podeEnviar && imagem.id ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                        Botao,
                        {
                          variante: "comandoPerigo",
                          icone: "excluir",
                          disabled: !!ocupado,
                          onClick: () => confirmarRemocao ? void remover(imagem.id) : setConfirmarRemocao(true),
                          children: ocupado === "removendo" ? "Removendo…" : confirmarRemocao ? "Confirmar remoção" : "Remover foto"
                        }
                      ) : null,
                      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "comando", icone: "fechar", onClick: () => setAmpliada(false), children: "Fechar" })
                    ] }),
                    erro ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { role: "alert", className: "tw:m-0 tw:bg-danger-soft tw:px-3 tw:py-1 tw:text-danger", children: erro }) : null,
                    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:min-h-0 tw:flex-1 tw:items-center tw:justify-center tw:bg-paper tw:p-4", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("img", { src: imagem.url, alt: nome, className: "tw:max-h-full tw:max-w-full tw:object-contain" }) })
                  ]
                }
              )
            ]
          }
        )
      ]
    }
  );
}

export {
  useRegiao,
  SecaoDoInspetor,
  TabelaDoPainel,
  fotoEmWebp,
  FotosDoRegistro
};
