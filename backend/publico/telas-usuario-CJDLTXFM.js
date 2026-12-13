/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  ControleDoCampo,
  JanelaDoComando,
  SessaoTerminada,
  dicaDoCampo,
  reservarAbaDoComando,
  useEdicao
} from "./telas-chunk-JDSJLI4U.js";
import "./telas-chunk-Z4L4KPKJ.js";
import "./telas-chunk-OJIHXS7T.js";
import "./telas-chunk-XOLG7Q67.js";
import {
  ATALHOS,
  Aviso,
  Botao,
  Campo,
  Icone,
  LugarDosAtalhosProvider,
  cx,
  mensagemDe,
  require_jsx_runtime,
  require_react,
  useEscopoDaTela
} from "./telas-chunk-5KYNBGUI.js";
import "./telas-chunk-7CXIVOQO.js";
import "./telas-chunk-PTGA4RXY.js";
import "./telas-chunk-I6QYNWBF.js";
import "./telas-chunk-BXD244GH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/cad/usuario.tsx
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var LOGIN = "C007_Login";
var DDD = "C007_DDD_Telefone";
var TELEFONE = "C007_Telefone";
var CADASTRO = [
  { id: "C007_Nome", colunas: "tw:col-span-4" },
  { id: TELEFONE, colunas: "tw:col-span-2" },
  { id: "C007_Cpf", colunas: "tw:col-span-3" },
  { id: "C007_Cnpj", colunas: "tw:col-span-3" },
  { id: "C007_Endereco", colunas: "tw:col-span-3" },
  { id: "C007_Numero", colunas: "tw:col-span-1" },
  { id: "C007_Complemento", colunas: "tw:col-span-2" }
];
var CAIXA = [
  { id: "C007_Email", colunas: "tw:col-span-3" },
  { id: "C007_Email_SMTP_Senha", colunas: "tw:col-span-3" },
  { id: "C007_Email_Assinatura", colunas: "tw:col-span-6" }
];
var POSICIONADOS = /* @__PURE__ */ new Set([LOGIN, DDD, ...CADASTRO.map((item) => item.id), ...CAIXA.map((item) => item.id)]);
function Secao({ titulo, children }) {
  const id = React.useId();
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("section", { "aria-labelledby": id, className: "tw:flex tw:flex-col tw:gap-2", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h2", { id, className: "tw:m-0 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted", children: titulo }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:grid tw:grid-cols-6 tw:items-start tw:gap-x-3 tw:gap-y-2", children })
  ] });
}
function Corpo({ dados, erros, aoMudar }) {
  const porId = new Map(dados.campos.map((campo2) => [campo2.id, campo2]));
  const alteracao = dados.chave !== "";
  function campo(id, colunas) {
    const doCampo = porId.get(id);
    if (!doCampo || doCampo.tipo === "oculto") return null;
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { "data-fx-campo": id, className: cx("tw:min-w-0", colunas), children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Campo,
      {
        nome: id,
        rotulo: doCampo.rotulo,
        obrigatorio: doCampo.obrigatorio,
        erro: erros[id],
        descricao: dicaDoCampo(doCampo, alteracao),
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ControleDoCampo, { campo: doCampo, exigir: false, aoMudar: () => aoMudar(id) })
      }
    ) }, id);
  }
  function telefone(colunas) {
    const ddd = porId.get(DDD);
    const numero = porId.get(TELEFONE);
    if (!numero) return null;
    const erro = [ddd && erros[DDD], erros[TELEFONE]].filter(Boolean).join(" ");
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: cx("tw:min-w-0", colunas), children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Campo, { nome: TELEFONE, rotulo: ddd?.rotulo || numero.rotulo || "Telefone", erro: erro || void 0, children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:gap-1.5", children: [
      ddd && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { "data-fx-campo": DDD, className: "tw:w-14 tw:shrink-0", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ControleDoCampo, { campo: ddd, exigir: false, placeholder: "DDD", aoMudar: () => aoMudar(DDD) }) }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { "data-fx-campo": TELEFONE, className: "tw:min-w-0 tw:flex-1", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ControleDoCampo, { campo: numero, exigir: false, aoMudar: () => aoMudar(TELEFONE) }) })
    ] }) }) }, TELEFONE);
  }
  const outros = dados.campos.filter((doCampo) => !POSICIONADOS.has(doCampo.id) && doCampo.tipo !== "oculto");
  const ocultos = dados.campos.filter((doCampo) => doCampo.tipo === "oculto");
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
    ocultos.map((doCampo) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)("input", { type: "hidden", name: doCampo.id, defaultValue: doCampo.valor }, doCampo.id)),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(Secao, { titulo: "Cadastro", children: [
      CADASTRO.map((item) => item.id === TELEFONE ? telefone(item.colunas) : campo(item.id, item.colunas)),
      outros.map((doCampo) => campo(doCampo.id, "tw:col-span-3"))
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Secao, { titulo: "Caixa de e-mail", children: CAIXA.map((item) => campo(item.id, item.colunas)) })
  ] });
}
function ordemDosCampos(dados) {
  if (!dados) return [];
  const fixos = CADASTRO.flatMap((item) => item.id === TELEFONE ? [DDD, TELEFONE] : [item.id]);
  const outros = dados.campos.map((doCampo) => doCampo.id).filter((id) => !POSICIONADOS.has(id));
  return [...fixos, ...outros, ...CAIXA.map((item) => item.id)];
}
function Inicial({ login }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    "span",
    {
      "aria-hidden": "true",
      className: "tw:grid tw:size-12 tw:shrink-0 tw:place-items-center tw:rounded-full tw:bg-accent tw:text-ficha-titulo tw:font-semibold tw:uppercase tw:text-on-accent",
      children: login.charAt(0)
    }
  );
}
function valorDe(dados, id) {
  return dados.campos.find((doCampo) => doCampo.id === id)?.valor ?? "";
}
function JanelaDoUsuario({ fonte, hospede, chave = "", tomarFoco = true }) {
  const raiz = React.useRef(null);
  const { lugar, aoFocar, aoDesfocar } = useEscopoDaTela(raiz);
  const dadosAtuais = React.useRef(void 0);
  const edicao = useEdicao({ fonte, chave, hospede, tomarFoco, ordem: () => ordemDosCampos(dadosAtuais.current) });
  const { formulario, idDoFormulario, consulta, dados, lidoEm, erros, geral, situacao, suja, perguntando } = edicao;
  dadosAtuais.current = dados;
  const [comandoAberto, setComandoAberto] = React.useState(null);
  const [abaDoArquivo, setAbaDoArquivo] = React.useState(null);
  const fechar = /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    "button",
    {
      type: "button",
      "data-fx-janela-fechar": "",
      "aria-label": "Fechar",
      title: "Fechar",
      onClick: edicao.pedirFechamento,
      className: "tw:grid tw:size-8 tw:shrink-0 tw:cursor-pointer tw:place-items-center tw:self-start tw:rounded-md tw:border-0 tw:bg-transparent tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:shadow-foco",
      children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Icone, { nome: "fechar" })
    }
  );
  if (!dados) {
    const falha = consulta.error;
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { "data-fx-react": "", "aria-busy": consulta.isFetching, className: "tw:flex tw:flex-col tw:gap-2 tw:bg-paper tw:p-4", children: falha ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: mensagemDe(falha) }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:gap-1.5", children: [
        falha instanceof SessaoTerminada ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "primario", onClick: () => window.location.assign("/login"), children: "Entrar de novo" }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { onClick: () => void consulta.refetch(), children: "Tentar de novo" }),
        hospede && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { onClick: () => hospede.fechar(), children: "Fechar" })
      ] })
    ] }) : /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "tw:m-0 tw:text-muted", children: "Carregando…" }) });
  }
  const login = valorDe(dados, LOGIN);
  const podeGravar = dados.gravar.permitido;
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LugarDosAtalhosProvider, { value: lugar, children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
    "div",
    {
      ref: raiz,
      "data-fx-react": "",
      "data-fx-usuario-aberto": dados.chave,
      onFocus: aoFocar,
      onBlur: aoDesfocar,
      className: "tw:relative tw:flex tw:max-h-full tw:min-h-0 tw:flex-col tw:bg-paper tw:text-ink",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("header", { className: "tw:flex tw:shrink-0 tw:items-center tw:gap-3 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-4 tw:py-3", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Inicial, { login }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:min-w-0 tw:flex-1", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h1", { className: "tw:m-0 tw:truncate tw:text-ficha-titulo tw:font-semibold", children: edicao.titulo || login }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("p", { className: "tw:m-0 tw:truncate tw:text-muted", children: [
              "Login ",
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:font-medium tw:text-ink", children: login })
            ] })
          ] }),
          fechar
        ] }),
        geral && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:shrink-0 tw:px-4 tw:pt-3", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: geral }) }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          "form",
          {
            ref: formulario,
            id: idDoFormulario,
            onSubmit: edicao.gravar,
            noValidate: true,
            "aria-label": "Cadastro do usuário",
            "aria-busy": consulta.isFetching || void 0,
            className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-5 tw:overflow-auto tw:px-4 tw:py-4",
            children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Corpo, { dados, erros, aoMudar: edicao.mudou }, lidoEm)
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("footer", { className: "tw:flex tw:shrink-0 tw:items-center tw:gap-1.5 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:bg-header tw:px-4 tw:py-2.5", children: perguntando ? (
          // As chaves separam os dois rodapés: sem elas o React reaproveita o botão apertado.
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { role: "alert", className: "tw:flex tw:flex-1 tw:items-center tw:justify-end tw:gap-1.5", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:mr-auto tw:font-medium tw:text-atencao", children: "Há alterações não gravadas." }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { autoFocus: true, onClick: edicao.continuar, children: "Continuar editando" }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "perigo", onClick: () => hospede?.fechar(), children: "Descartar e fechar" })
          ] }, "pergunta")
        ) : /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { role: "group", "aria-label": "Ações", className: "tw:flex tw:flex-1 tw:items-center tw:gap-1.5", children: [
          dados.comandos?.map((comando) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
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
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:flex-1" }),
          situacao && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("span", { role: "status", className: "tw:mr-1 tw:flex tw:items-center tw:gap-1 tw:text-success", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Icone, { nome: "sucesso" }),
            situacao
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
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
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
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
