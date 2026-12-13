/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  ControleDoCampo,
  JanelaDoComando,
  SessaoTerminada,
  dicaDoCampo,
  reservarAbaDoComando,
  useEdicao
} from "./telas-chunk-KXVIDX2A.js";
import "./telas-chunk-FU5BDN5W.js";
import {
  Janela
} from "./telas-chunk-GUM4DMY4.js";
import "./telas-chunk-XOLG7Q67.js";
import {
  ATALHOS,
  Aviso,
  Botao,
  Campo,
  Icone,
  LugarDosAtalhosProvider,
  changeFrom,
  createParts,
  css,
  cx,
  definePrimitive,
  mensagemDe,
  nullable,
  object,
  optional,
  require_jsx_runtime,
  require_react,
  resolveSource,
  string,
  useEscopoDaTela
} from "./telas-chunk-V7XPAD6M.js";
import "./telas-chunk-7CXIVOQO.js";
import "./telas-chunk-PTGA4RXY.js";
import "./telas-chunk-I6QYNWBF.js";
import {
  on
} from "./telas-chunk-BXD244GH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/cad/usuario.tsx
var React2 = __toESM(require_react(), 1);

// node_modules/@ui-sdk/core/dist/components/avatar/image-status.js
function imageStatus(img, hasSource2) {
  if (!hasSource2) {
    return "error";
  }
  if (!img.complete) {
    return "loading";
  }
  return img.naturalWidth > 0 ? "loaded" : "error";
}

// node_modules/@ui-sdk/core/dist/components/avatar/avatar.js
var hiddenImageStyle = css({
  position: "absolute",
  width: "1px",
  height: "1px",
  opacity: 0,
  "pointer-events": "none"
});
function statusAttrs(state) {
  return { "data-loading-status": state.loadingStatus };
}
function hasSource(img) {
  return !!(img.getAttribute("src") || img.getAttribute("srcset"));
}
var avatarPrimitive = /* @__PURE__ */ definePrimitive({
  name: "avatar",
  options: {
    onLoadingStatusChange: "callback",
    // Internal: passed by renderers.
    fallbackDelay: "number"
  },
  state: (_options) => ({
    loadingStatus: "idle",
    delayElapsed: false
  }),
  controlled: [],
  api: (context) => {
    const { store, props, element, options } = context;
    const change = changeFrom(
      context,
      (reason) => resolveSource(reason)
    );
    const report = (status, reason, event) => change("loadingStatus", status, { reason, event });
    const startLoading = () => {
      if (store.get().loadingStatus !== "loaded") {
        report("loading", "src-change");
      }
    };
    return {
      internal: {
        // Follows an <img>: its status now, then its load and error events,
        // and a new source starting over.
        watchImage(img) {
          const check = () => {
            const status = imageStatus(img, hasSource(img));
            if (status === "loading") {
              startLoading();
            } else {
              report(status, status === "loaded" ? "image-load" : "image-error");
            }
          };
          check();
          const observer = new MutationObserver(check);
          observer.observe(img, {
            attributeFilter: ["src", "srcset", "sizes", "crossorigin"]
          });
          const cleanups = [
            on(img, "load", (event) => report("loaded", "image-load", event)),
            on(img, "error", (event) => report("error", "image-error", event)),
            () => observer.disconnect()
          ];
          return () => {
            cleanups.forEach((cleanup) => cleanup());
            queueMicrotask(() => {
              if (!element("image")) {
                report("idle", "src-change");
              }
            });
          };
        },
        // An image removed from the page, like a web component's <img>,
        // which nothing unbinds, takes its status with it.
        watchImageRemoval(root) {
          const observer = new MutationObserver(() => {
            if (store.get().loadingStatus !== "idle" && !element("image")) {
              report("idle", "src-change");
            }
          });
          observer.observe(root, { childList: true, subtree: true });
          return () => observer.disconnect();
        },
        // Starts the fallback's delay once the avatar is on the page. The
        // fallback may not be rendered yet, so its props are read a microtask later.
        startDelay() {
          let timer;
          let active = true;
          queueMicrotask(() => {
            if (!active) {
              return;
            }
            const delay = props("fallback")?.delay ?? options().fallbackDelay ?? 0;
            if (delay > 0) {
              timer = setTimeout(() => store.set({ delayElapsed: true }), delay);
            }
          });
          return () => {
            active = false;
            clearTimeout(timer);
          };
        }
      }
    };
  },
  slots: (slot) => ({
    root: slot({
      state: (state) => ({ loadingStatus: state.loadingStatus }),
      attrs: statusAttrs,
      bind: (el, { api }) => {
        const cleanups = [
          api.internal.startDelay(),
          api.internal.watchImageRemoval(el)
        ];
        return () => cleanups.forEach((cleanup) => cleanup());
      }
    }),
    // A real <img>, out of sight until it loads. Its alt text names the avatar then.
    image: slot({
      state: (state) => ({ loadingStatus: state.loadingStatus }),
      attrs: (state) => ({
        ...statusAttrs(state),
        "aria-hidden": state.loadingStatus === "loaded" ? void 0 : "true",
        style: state.loadingStatus === "loaded" ? void 0 : hiddenImageStyle
      }),
      bind: (el, { api }) => api.internal.watchImage(el)
    }),
    // Shown while there's no loaded image, after its delay.
    fallback: slot({
      props: { delay: "number" },
      present: (state, { props }) => state.loadingStatus !== "loaded" && (!(props.delay && props.delay > 0) || state.delayElapsed),
      state: (state) => ({ loadingStatus: state.loadingStatus }),
      attrs: statusAttrs
    })
  })
});
var avatar = avatarPrimitive;

// node_modules/@ui-sdk/react/dist/avatar.js
var parts = createParts(avatar, {
  root: "span",
  image: "img",
  fallback: "span"
});
var Avatar = parts.Root;
var AvatarImage = parts.Image;
var AvatarFallback = parts.Fallback;

// src/desktop/livres/cad/avatar.tsx
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var TIPOS_DO_AVATAR = ["image/jpeg", "image/png", "image/webp"];
var TAMANHO_MAXIMO_DO_AVATAR = 2 * 1024 * 1024;
var FORA_DO_FORMATO = "Escolha uma imagem JPEG, PNG ou WebP de até 2 MB.";
var NAO_GRAVOU = "O avatar não foi gravado. A imagem anterior continua.";
var NAO_REMOVEU = "O avatar não foi removido. Tente de novo.";
var ILEGIVEL = "Não foi possível ler esta imagem. Escolha outra.";
var SEM_WEBP = "Este navegador não gerou o WebP.";
var SEM_AVATAR = "Não há avatar gravado.";
var LADO = 256;
var VISOR = 240;
var LARGURA_DO_RECORTE = VISOR + 48;
var ZOOM_MAXIMO = 4;
var PASSO_DA_SETA = 8;
var PASSO_DO_ZOOM = 0.1;
var Sessao = object({ avatar: optional(nullable(string())) });
var limite = (valor, minimo, maximo) => Math.min(maximo, Math.max(minimo, valor));
function escala(imagem, zoom) {
  return VISOR / Math.min(imagem.largura, imagem.altura) * zoom;
}
function limitar(imagem, enquadro) {
  const zoom = limite(enquadro.zoom, 1, ZOOM_MAXIMO);
  const fator = escala(imagem, zoom);
  return {
    zoom,
    x: limite(enquadro.x, VISOR - imagem.largura * fator, 0),
    y: limite(enquadro.y, VISOR - imagem.altura * fator, 0)
  };
}
function centrado(imagem) {
  const fator = escala(imagem, 1);
  return limitar(imagem, { zoom: 1, x: (VISOR - imagem.largura * fator) / 2, y: (VISOR - imagem.altura * fator) / 2 });
}
function aproximar(imagem, enquadro, zoom) {
  const antes = escala(imagem, enquadro.zoom);
  const depois = escala(imagem, limite(zoom, 1, ZOOM_MAXIMO));
  const centroX = (VISOR / 2 - enquadro.x) / antes;
  const centroY = (VISOR / 2 - enquadro.y) / antes;
  return limitar(imagem, { zoom, x: VISOR / 2 - centroX * depois, y: VISOR / 2 - centroY * depois });
}
function desenhar(elemento, imagem, enquadro) {
  const fator = escala(imagem, enquadro.zoom);
  const quadro = document.createElement("canvas");
  quadro.width = LADO;
  quadro.height = LADO;
  const contexto = quadro.getContext("2d");
  if (!contexto) return Promise.reject(new Error(SEM_WEBP));
  contexto.imageSmoothingQuality = "high";
  contexto.drawImage(elemento, -enquadro.x / fator, -enquadro.y / fator, VISOR / fator, VISOR / fator, 0, 0, LADO, LADO);
  return new Promise((pronto, falha) => {
    quadro.toBlob(
      (blob) => {
        if (!blob || blob.type !== "image/webp") falha(new Error(SEM_WEBP));
        else pronto(new File([blob], "avatar.webp", { type: "image/webp" }));
      },
      "image/webp",
      0.9
    );
  });
}
function Recorte({ arquivo, aoCancelar, aoConfirmar }) {
  const [endereco, setEndereco] = React.useState("");
  const [medida, setMedida] = React.useState(null);
  const [enquadro, setEnquadro] = React.useState({ zoom: 1, x: 0, y: 0 });
  const [erro, setErro] = React.useState("");
  const [enviando, setEnviando] = React.useState(false);
  const elemento = React.useRef(null);
  const arrasto = React.useRef(null);
  const dica = React.useId();
  React.useEffect(() => {
    setMedida(null);
    setErro("");
    setEnviando(false);
    if (!arquivo) return;
    const url = URL.createObjectURL(arquivo);
    setEndereco(url);
    return () => URL.revokeObjectURL(url);
  }, [arquivo]);
  function carregou() {
    const img = elemento.current;
    if (!img || !img.naturalWidth || !img.naturalHeight) return;
    const lida = { largura: img.naturalWidth, altura: img.naturalHeight };
    setMedida(lida);
    setEnquadro(centrado(lida));
  }
  const mover = (dx, dy) => medida && setEnquadro((atual) => limitar(medida, { ...atual, x: atual.x + dx, y: atual.y + dy }));
  const zoom = (valor) => medida && setEnquadro((atual) => aproximar(medida, atual, valor));
  function tecla(evento) {
    const passo = evento.shiftKey ? PASSO_DA_SETA * 4 : PASSO_DA_SETA;
    const acoes = {
      // A seta leva o quadrado para aquele lado: a imagem anda ao contrário.
      ArrowLeft: () => mover(passo, 0),
      ArrowRight: () => mover(-passo, 0),
      ArrowUp: () => mover(0, passo),
      ArrowDown: () => mover(0, -passo),
      "+": () => zoom(enquadro.zoom + PASSO_DO_ZOOM),
      "=": () => zoom(enquadro.zoom + PASSO_DO_ZOOM),
      "-": () => zoom(enquadro.zoom - PASSO_DO_ZOOM)
    };
    const acao = acoes[evento.key];
    if (!acao) return;
    evento.preventDefault();
    acao();
  }
  async function confirmar() {
    const img = elemento.current;
    if (!img || !medida || enviando) return;
    setEnviando(true);
    setErro("");
    try {
      const recusa = await aoConfirmar(await desenhar(img, medida, enquadro));
      if (recusa) setErro(recusa);
    } catch (falha) {
      setErro(NAO_GRAVOU + " " + mensagemDe(falha));
    } finally {
      setEnviando(false);
    }
  }
  const fator = medida ? escala(medida, enquadro.zoom) : 1;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    Janela,
    {
      aberta: arquivo !== null,
      titulo: "Recortar avatar",
      largura: LARGURA_DO_RECORTE,
      aoFechar: aoCancelar,
      rodape: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { onClick: aoCancelar, children: "Cancelar" }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "primario", disabled: !medida || enviando, "aria-busy": enviando || void 0, onClick: () => void confirmar(), children: "Confirmar" })
      ] }),
      children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-col tw:items-center tw:gap-2", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
          "div",
          {
            tabIndex: 0,
            role: "group",
            "aria-label": "Enquadramento",
            "aria-describedby": dica,
            "data-fx-recorte": "",
            onKeyDown: tecla,
            onWheel: (evento) => zoom(enquadro.zoom + (evento.deltaY < 0 ? PASSO_DO_ZOOM : -PASSO_DO_ZOOM)),
            onPointerDown: (evento) => {
              evento.currentTarget.setPointerCapture(evento.pointerId);
              arrasto.current = { x: evento.clientX, y: evento.clientY, enquadro };
            },
            onPointerMove: (evento) => {
              const inicio = arrasto.current;
              if (!inicio || !medida) return;
              setEnquadro(limitar(medida, { ...inicio.enquadro, x: inicio.enquadro.x + evento.clientX - inicio.x, y: inicio.enquadro.y + evento.clientY - inicio.y }));
            },
            onPointerUp: () => arrasto.current = null,
            onPointerCancel: () => arrasto.current = null,
            style: { width: VISOR, height: VISOR },
            className: "tw:relative tw:shrink-0 tw:cursor-move tw:touch-none tw:overflow-hidden tw:rounded-md tw:border tw:border-line-strong tw:bg-canvas tw:outline-none tw:focus-visible:shadow-foco",
            children: [
              endereco && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                "img",
                {
                  ref: elemento,
                  src: endereco,
                  alt: "",
                  draggable: false,
                  onLoad: carregou,
                  onError: () => setErro(ILEGIVEL),
                  style: medida ? { width: medida.largura * fator, height: medida.altura * fator, transform: `translate(${enquadro.x}px, ${enquadro.y}px)` } : { visibility: "hidden" },
                  className: "tw:absolute tw:top-0 tw:left-0 tw:max-w-none tw:origin-top-left tw:select-none"
                }
              ),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { "aria-hidden": "true", className: "tw:pointer-events-none tw:absolute tw:inset-0 tw:rounded-full tw:border tw:border-dashed tw:border-paper" })
            ]
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("label", { className: "tw:flex tw:w-full tw:items-center tw:gap-2 tw:text-muted", children: [
          "Zoom",
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            "input",
            {
              type: "range",
              min: 1,
              max: ZOOM_MAXIMO,
              step: 0.01,
              value: enquadro.zoom,
              disabled: !medida,
              onChange: (evento) => zoom(Number(evento.currentTarget.value)),
              className: "tw:min-w-0 tw:flex-1 tw:accent-accent"
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { id: dica, className: "tw:m-0 tw:text-center tw:text-muted", children: "Arraste ou use as setas; + e − aproximam." }),
        erro && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:w-full", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: erro }) })
      ] })
    }
  );
}
function AvatarDoUsuario({ fonte, chave, login, comandos, hospede, children }) {
  const [endereco, setEndereco] = React.useState("");
  const [escolhido, setEscolhido] = React.useState(null);
  const [aviso, setAviso] = React.useState(null);
  const [removendo, setRemovendo] = React.useState(false);
  const seletor = React.useRef(null);
  const acoes = React.useRef(null);
  const podePedirDeNovo = React.useRef(true);
  const vivo = React.useRef(true);
  const nomes = new Set(comandos?.map((comando) => comando.nome));
  const podeTrocar = nomes.has("avatar");
  const removivel = nomes.has("semAvatar");
  const lerSessao = React.useCallback(async () => {
    if (!fonte.consultar) return;
    try {
      const sessao = await fonte.consultar("sessao", {}, Sessao);
      if (vivo.current) setEndereco(sessao.avatar ?? "");
    } catch {
    }
  }, [fonte]);
  React.useEffect(() => {
    vivo.current = true;
    void lerSessao();
    return () => {
      vivo.current = false;
    };
  }, [lerSessao]);
  function mudou(texto) {
    setAviso({ tom: "sucesso", texto });
    void lerSessao();
    hospede?.avatarMudou?.();
  }
  function escolher(evento) {
    const arquivo = evento.currentTarget.files?.[0];
    evento.currentTarget.value = "";
    if (!arquivo) return;
    if (!TIPOS_DO_AVATAR.includes(arquivo.type) || arquivo.size > TAMANHO_MAXIMO_DO_AVATAR) {
      setAviso({ tom: "erro", texto: FORA_DO_FORMATO });
      return;
    }
    setAviso(null);
    setEscolhido(arquivo);
  }
  async function enviar(imagem) {
    if (!fonte.comando) return NAO_GRAVOU;
    const resultado = await fonte.comando("avatar", chave, { imagem });
    if (!resultado.ok) return resultado.geral || resultado.erros?.["imagem"] || NAO_GRAVOU;
    setEscolhido(null);
    mudou("Avatar gravado.");
    return void 0;
  }
  async function remover() {
    if (!fonte.comando || removendo) return;
    setRemovendo(true);
    setAviso(null);
    try {
      const resultado = await fonte.comando("semAvatar", chave);
      if (resultado.ok) {
        acoes.current?.querySelector("[data-fx-trocar-avatar]")?.focus();
        mudou("Avatar removido.");
      } else setAviso({ tom: "erro", texto: resultado.geral || NAO_REMOVEU });
    } catch (falha) {
      setAviso({ tom: "erro", texto: NAO_REMOVEU + " " + mensagemDe(falha) });
    } finally {
      setRemovendo(false);
    }
  }
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:min-w-0 tw:flex-1 tw:items-center tw:gap-3", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
      Avatar,
      {
        "aria-hidden": "true",
        "data-fx-avatar-da-janela": "",
        onLoadingStatusChange: (situacao) => {
          if (situacao === "loaded") podePedirDeNovo.current = true;
          if (situacao !== "error" || !endereco || !podePedirDeNovo.current) return;
          podePedirDeNovo.current = false;
          void lerSessao();
        },
        className: "tw:grid tw:size-14 tw:shrink-0 tw:place-items-center tw:overflow-hidden tw:rounded-full tw:bg-accent tw:text-ficha-titulo tw:font-semibold tw:uppercase tw:text-on-accent",
        children: [
          endereco && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(AvatarImage, { src: endereco, alt: "", className: "tw:size-full tw:object-cover" }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(AvatarFallback, { children: login.charAt(0) })
        ]
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:min-w-0 tw:flex-1", children: [
      children,
      podeTrocar && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { ref: acoes, className: "tw:-ml-2.5 tw:flex tw:flex-wrap tw:items-center", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("input", { ref: seletor, type: "file", accept: TIPOS_DO_AVATAR.join(","), hidden: true, tabIndex: -1, "data-fx-avatar-arquivo": "", onChange: escolher }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "discreto", "data-fx-trocar-avatar": "", onClick: () => seletor.current?.click(), children: "Trocar avatar" }),
        removivel && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            variante: "discreto",
            disabled: !endereco || removendo,
            motivo: endereco ? void 0 : SEM_AVATAR,
            "aria-busy": removendo || void 0,
            onClick: () => void remover(),
            children: "Remover avatar"
          }
        )
      ] }),
      aviso && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: aviso.tom, children: aviso.texto })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Recorte, { arquivo: escolhido, aoCancelar: () => setEscolhido(null), aoConfirmar: enviar })
  ] });
}

// src/desktop/livres/cad/usuario.tsx
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
var LOGIN = "C007_Login";
var DDD = "C007_DDD_Telefone";
var TELEFONE = "C007_Telefone";
var CADASTRO = [
  { id: "C007_Nome", colunas: "tw:col-span-4" },
  { id: "C007_Cpf", colunas: "tw:col-span-2" },
  { id: TELEFONE, colunas: "tw:col-span-2" },
  { id: "C007_Endereco", colunas: "tw:col-span-2" },
  { id: "C007_Numero", colunas: "tw:col-span-1" },
  { id: "C007_Complemento", colunas: "tw:col-span-1" }
];
var CAIXA = [
  { id: "C007_Email", colunas: "tw:col-span-3" },
  { id: "C007_Email_SMTP_Senha", colunas: "tw:col-span-3" },
  { id: "C007_Email_Assinatura", colunas: "tw:col-span-6" }
];
var DO_AVATAR = /* @__PURE__ */ new Set(["avatar", "semAvatar"]);
var POSICIONADOS = /* @__PURE__ */ new Set([LOGIN, DDD, ...CADASTRO.map((item) => item.id), ...CAIXA.map((item) => item.id)]);
function Secao({ titulo, children }) {
  const id = React2.useId();
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("section", { "aria-labelledby": id, className: "tw:flex tw:flex-col tw:gap-2", children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("h2", { id, className: "tw:m-0 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: titulo }),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "tw:grid tw:grid-cols-6 tw:items-start tw:gap-x-3 tw:gap-y-2", children })
  ] });
}
function Corpo({ dados, erros, aoMudar }) {
  const porId = new Map(dados.campos.map((campo2) => [campo2.id, campo2]));
  const alteracao = dados.chave !== "";
  function campo(id, colunas) {
    const doCampo = porId.get(id);
    if (!doCampo || doCampo.tipo === "oculto") return null;
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { "data-fx-campo": id, className: cx("tw:min-w-0", colunas), children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Campo,
      {
        nome: id,
        rotulo: doCampo.rotulo,
        obrigatorio: doCampo.obrigatorio,
        erro: erros[id],
        descricao: dicaDoCampo(doCampo, alteracao),
        children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ControleDoCampo, { campo: doCampo, exigir: false, aoMudar: () => aoMudar(id) })
      }
    ) }, id);
  }
  function telefone(colunas) {
    const ddd = porId.get(DDD);
    const numero = porId.get(TELEFONE);
    if (!numero) return null;
    const erro = [ddd && erros[DDD], erros[TELEFONE]].filter(Boolean).join(" ");
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: cx("tw:min-w-0", colunas), children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Campo, { nome: TELEFONE, rotulo: ddd?.rotulo || numero.rotulo || "Telefone", erro: erro || void 0, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:flex tw:gap-1.5", children: [
      ddd && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { "data-fx-campo": DDD, className: "tw:w-14 tw:shrink-0", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ControleDoCampo, { campo: ddd, exigir: false, placeholder: "DDD", aoMudar: () => aoMudar(DDD) }) }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { "data-fx-campo": TELEFONE, className: "tw:min-w-0 tw:flex-1", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ControleDoCampo, { campo: numero, exigir: false, aoMudar: () => aoMudar(TELEFONE) }) })
    ] }) }) }, TELEFONE);
  }
  const outros = dados.campos.filter((doCampo) => !POSICIONADOS.has(doCampo.id) && doCampo.tipo !== "oculto");
  const ocultos = dados.campos.filter((doCampo) => doCampo.tipo === "oculto");
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
    ocultos.map((doCampo) => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("input", { type: "hidden", name: doCampo.id, defaultValue: doCampo.valor }, doCampo.id)),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(Secao, { titulo: "Cadastro", children: [
      CADASTRO.map((item) => item.id === TELEFONE ? telefone(item.colunas) : campo(item.id, item.colunas)),
      outros.map((doCampo) => campo(doCampo.id, "tw:col-span-3"))
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Secao, { titulo: "Caixa de e-mail", children: CAIXA.map((item) => campo(item.id, item.colunas)) })
  ] });
}
function ordemDosCampos(dados) {
  if (!dados) return [];
  const fixos = CADASTRO.flatMap((item) => item.id === TELEFONE ? [DDD, TELEFONE] : [item.id]);
  const outros = dados.campos.map((doCampo) => doCampo.id).filter((id) => !POSICIONADOS.has(id));
  return [...fixos, ...outros, ...CAIXA.map((item) => item.id)];
}
function valorDe(dados, id) {
  return dados.campos.find((doCampo) => doCampo.id === id)?.valor ?? "";
}
function JanelaDoUsuario({ fonte, hospede, chave = "", tomarFoco = true }) {
  const raiz = React2.useRef(null);
  const { lugar, aoFocar, aoDesfocar } = useEscopoDaTela(raiz);
  const dadosAtuais = React2.useRef(void 0);
  const edicao = useEdicao({ fonte, chave, hospede, tomarFoco, ordem: () => ordemDosCampos(dadosAtuais.current) });
  const { formulario, idDoFormulario, consulta, dados, lidoEm, erros, geral, situacao, suja, perguntando } = edicao;
  dadosAtuais.current = dados;
  const [comandoAberto, setComandoAberto] = React2.useState(null);
  const [abaDoArquivo, setAbaDoArquivo] = React2.useState(null);
  const fechar = /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
    "button",
    {
      type: "button",
      "data-fx-janela-fechar": "",
      "aria-label": "Fechar",
      title: "Fechar",
      onClick: edicao.pedirFechamento,
      className: "tw:grid tw:size-8 tw:shrink-0 tw:cursor-pointer tw:place-items-center tw:self-start tw:rounded-md tw:border-0 tw:bg-transparent tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:shadow-foco",
      children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Icone, { nome: "fechar" })
    }
  );
  if (!dados) {
    const falha = consulta.error;
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { "data-fx-react": "", "aria-busy": consulta.isFetching, className: "tw:flex tw:flex-col tw:gap-2 tw:bg-paper tw:p-4", children: falha ? /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Aviso, { tom: "erro", children: mensagemDe(falha) }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "tw:flex tw:gap-1.5", children: [
        falha instanceof SessaoTerminada ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { variante: "primario", onClick: () => window.location.assign("/login"), children: "Entrar de novo" }) : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { onClick: () => void consulta.refetch(), children: "Tentar de novo" }),
        hospede && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { onClick: () => hospede.fechar(), children: "Fechar" })
      ] })
    ] }) : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("p", { className: "tw:m-0 tw:text-muted", children: "Carregando…" }) });
  }
  const login = valorDe(dados, LOGIN);
  const podeGravar = dados.gravar.permitido;
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(LugarDosAtalhosProvider, { value: lugar, children: /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
    "div",
    {
      ref: raiz,
      "data-fx-react": "",
      "data-fx-usuario-aberto": dados.chave,
      onFocus: aoFocar,
      onBlur: aoDesfocar,
      className: "tw:relative tw:flex tw:max-h-full tw:min-h-0 tw:flex-col tw:bg-paper tw:text-ink",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("header", { className: "tw:flex tw:shrink-0 tw:items-center tw:gap-3 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-4 tw:py-3", children: [
          /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(AvatarDoUsuario, { fonte, chave: dados.chave, login, comandos: dados.comandos, hospede, children: [
            /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("h1", { className: "tw:m-0 tw:truncate tw:text-ficha-titulo tw:font-semibold", children: edicao.titulo || login }),
            /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("p", { className: "tw:m-0 tw:truncate tw:text-muted", children: [
              "Login ",
              /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:font-medium tw:text-ink", children: login })
            ] })
          ] }),
          fechar
        ] }),
        geral && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "tw:shrink-0 tw:px-4 tw:pt-3", children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Aviso, { tom: "erro", children: geral }) }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          "form",
          {
            ref: formulario,
            id: idDoFormulario,
            onSubmit: edicao.gravar,
            noValidate: true,
            "aria-label": "Cadastro do usuário",
            "aria-busy": consulta.isFetching || void 0,
            className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-5 tw:overflow-auto tw:px-4 tw:py-4",
            children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Corpo, { dados, erros, aoMudar: edicao.mudou }, lidoEm)
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("footer", { className: "tw:flex tw:shrink-0 tw:items-center tw:gap-1.5 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:bg-header tw:px-4 tw:py-2.5", children: perguntando ? (
          // As chaves separam os dois rodapés: sem elas o React reaproveita o botão apertado.
          /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { role: "alert", className: "tw:flex tw:flex-1 tw:items-center tw:justify-end tw:gap-1.5", children: [
            /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:mr-auto tw:font-medium tw:text-atencao", children: "Há alterações não gravadas." }),
            /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { autoFocus: true, onClick: edicao.continuar, children: "Continuar editando" }),
            /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { variante: "perigo", onClick: () => hospede?.fechar(), children: "Descartar e fechar" })
          ] }, "pergunta")
        ) : /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { role: "group", "aria-label": "Ações", className: "tw:flex tw:flex-1 tw:items-center tw:gap-1.5", children: [
          dados.comandos?.filter((comando) => !DO_AVATAR.has(comando.nome)).map((comando) => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
            Botao,
            {
              variante: comando.perigo ? "perigo" : "padrao",
              disabled: !comando.permitido.permitido || suja,
              motivo: suja ? "Grave ou descarte as alterações antes." : comando.permitido.motivo,
              onClick: () => {
                setAbaDoArquivo(reservarAbaDoComando(comando));
                setComandoAberto(comando);
              },
              children: comando.rotulo
            },
            comando.nome
          )),
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "tw:flex-1" }),
          situacao && /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("span", { role: "status", className: "tw:mr-1 tw:flex tw:items-center tw:gap-1 tw:text-success", children: [
            /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Icone, { nome: "sucesso" }),
            situacao
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
            Botao,
            {
              type: "submit",
              form: idDoFormulario,
              variante: "primario",
              atalho: ATALHOS.gravar,
              disabled: edicao.gravando || !podeGravar,
              motivo: podeGravar ? void 0 : dados.gravar.motivo,
              "aria-busy": edicao.gravando || void 0,
              children: "Gravar"
            }
          )
        ] }, "acoes") }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          JanelaDoComando,
          {
            fonte,
            chave: dados.chave,
            abaDoArquivo,
            comando: comandoAberto,
            aoFechar: () => {
              setAbaDoArquivo(null);
              setComandoAberto(null);
            },
            aoConcluir: (outra) => {
              setAbaDoArquivo(null);
              setComandoAberto(null);
              edicao.trocarDeRegistro(outra);
            }
          }
        )
      ]
    }
  ) });
}
export {
  JanelaDoUsuario as default
};
