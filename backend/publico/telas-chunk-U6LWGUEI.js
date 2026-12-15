/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Calculo,
  CelulaGravada,
  Conferencia,
  Formulario,
  GUARDADO,
  Gravacao,
  GravacaoDoArranjo,
  Inspetor,
  Lista,
  Opcoes,
  cx,
  keepPreviousData,
  mensagemDe,
  require_jsx_runtime,
  require_react,
  useMutation,
  useQuery,
  useQueryClient
} from "./telas-chunk-BUBGMSIA.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/componentes/Esqueleto.tsx
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
function Barra({ className }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { "aria-hidden": "true", className: cx("tw:block tw:h-3 tw:rounded-sm tw:bg-line tw:motion-safe:animate-pulse", className) });
}
function Aviso() {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:sr-only", children: "Carregando…" });
}
var LARGURAS = ["tw:w-11/12", "tw:w-3/4", "tw:w-5/6", "tw:w-2/3", "tw:w-4/5"];
function EsqueletoDaLista({ linhas = 10, colunas = 5 }) {
  const cols = Array.from({ length: colunas }, (_, i) => i);
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { role: "status", className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-2 tw:overflow-hidden tw:animate-surgir", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, {}),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:items-center tw:gap-2", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Barra, { className: "tw:h-campo tw:w-64 tw:rounded-campo" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Barra, { className: "tw:h-campo tw:w-24 tw:rounded-campo" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:flex-1" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Barra, { className: "tw:h-campo tw:w-20 tw:rounded-campo" })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:overflow-hidden tw:rounded-lg tw:border tw:border-line tw:bg-paper", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:gap-4 tw:border-b tw:border-line tw:bg-header tw:px-3 tw:py-2.5", children: cols.map((c) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Barra, { className: "tw:h-2.5 tw:flex-1 tw:opacity-80" }, c)) }),
      Array.from({ length: linhas }, (_, l) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:gap-4 tw:border-b tw:border-grid-line tw:px-3 tw:py-2.5 tw:last:border-b-0", children: cols.map((c) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex-1", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Barra, { className: LARGURAS[(l + c) % LARGURAS.length] }) }, c)) }, l))
    ] })
  ] });
}
function EsqueletoDaFicha({ campos = 8 }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { role: "status", className: "tw:mx-auto tw:flex tw:w-full tw:max-w-ficha tw:flex-col tw:gap-4 tw:animate-surgir", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, {}),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Barra, { className: "tw:h-5 tw:w-56" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:gap-3 tw:border-b tw:border-line tw:pb-2", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Barra, { className: "tw:w-16" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Barra, { className: "tw:w-20" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Barra, { className: "tw:w-14" })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:grid tw:grid-cols-2 tw:gap-x-4 tw:gap-y-3", children: Array.from({ length: campos }, (_, i) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-col tw:gap-1.5", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Barra, { className: "tw:h-2.5 tw:w-24" }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Barra, { className: "tw:h-campo tw:w-full tw:rounded-campo" })
    ] }, i)) })
  ] });
}

// src/desktop/tela/http.ts
var SessaoTerminada = class extends Error {
};
var SEM_RESPOSTA = "Sem resposta do servidor. Confira a conexão e tente de novo.";
var FORA_DO_ACORDO = "A resposta do servidor não veio no formato esperado";
function mensagemDoServidor(dados, status) {
  if (typeof dados === "object" && dados !== null && "erro" in dados && typeof dados.erro === "string") {
    return dados.erro;
  }
  return "O servidor respondeu " + status + ".";
}
async function pedir(esquema, url, corpo) {
  let resposta;
  try {
    resposta = await fetch(url, {
      method: corpo ? "POST" : "GET",
      body: corpo,
      credentials: "same-origin",
      headers: { Accept: "application/json" }
    });
  } catch (erro) {
    if (erro?.name === "TypeError") window.dispatchEvent(new Event("fx:sem-resposta"));
    throw new Error(SEM_RESPOSTA);
  }
  let dados = null;
  try {
    dados = await resposta.json();
  } catch {
    if (resposta.ok) throw new Error(FORA_DO_ACORDO + ".");
  }
  if (resposta.status === 401) throw new SessaoTerminada(mensagemDoServidor(dados, 401));
  if (!resposta.ok) throw new Error(mensagemDoServidor(dados, resposta.status));
  const lido = esquema.safeParse(dados);
  if (!lido.success) {
    const onde = lido.error.issues[0]?.path.join(".") ?? "";
    throw new Error(FORA_DO_ACORDO + (onde ? " (" + onde + ")." : "."));
  }
  return lido.data;
}
function consulta(valores) {
  const texto = new URLSearchParams(valores).toString();
  return texto ? "?" + texto : "";
}
function urlDaExportacao(rota, formato, filtro, aba, ordem) {
  return rota + (aba ? "lista/" + encodeURIComponent(aba) + "/" : "") + formato + "/" + consulta({ ...filtro, ...ordem !== void 0 ? { ordem } : {} });
}
function emTexto(dados) {
  const corpo = new URLSearchParams();
  for (const [nome, valor] of dados) {
    if (typeof valor === "string") corpo.append(nome, valor);
  }
  return corpo;
}
function fonteHttp(rota) {
  return {
    id: rota,
    ajustaTamanho: true,
    // ordem ausente: vale a gravada. ordem vazia: esta leitura pede a ordem da tela.
    lista: (filtro, pagina, aba = "", ordem, tamanho) => pedir(
      Lista,
      rota + (aba ? "lista/" + encodeURIComponent(aba) + "/" : "") + consulta({
        ...filtro,
        pagina: String(pagina),
        ...tamanho !== void 0 ? { tamanho: String(tamanho) } : {},
        ...ordem !== void 0 ? { ordem } : {}
      })
    ),
    exportar: (formato, filtro, aba = "", ordem) => urlDaExportacao(rota, formato, filtro, aba, ordem),
    gravarArranjo(aba, arranjo) {
      const corpo = new URLSearchParams();
      if ("restaurar" in arranjo) {
        corpo.set("restaurar", "1");
      } else {
        if (arranjo.ordem) corpo.set("ordem", arranjo.ordem);
        for (const id of arranjo.colunas) corpo.append("colunas[]", id);
        for (const id of arranjo.escondidas) corpo.append("escondidas[]", id);
        for (const [id, px] of Object.entries(arranjo.larguras ?? {})) corpo.append(`larguras[${id}]`, String(px));
        if (arranjo.congelada) corpo.set("congelada", arranjo.congelada);
      }
      return pedir(GravacaoDoArranjo, rota + (aba ? "lista/" + encodeURIComponent(aba) + "/" : ""), corpo);
    },
    formulario: (chave) => pedir(Formulario, rota + "form/" + consulta(chave ? { acaoId: chave } : {})),
    inspetor: (chave, aba) => pedir(Inspetor, rota + "inspetor/" + encodeURIComponent(chave) + "/" + consulta(aba ? { aba } : {})),
    gravar(chave, dados) {
      const corpo = emTexto(dados);
      if (chave) corpo.set("acaoId", chave);
      return pedir(Gravacao, rota + "form/", corpo);
    },
    opcoes: async (campo, valor) => (await pedir(Opcoes, rota + "form/opcoes/" + consulta({ campo, valor }))).opcoes,
    consultar: (nome, dados, esquema) => pedir(esquema, rota + "consulta/" + encodeURIComponent(nome) + "/" + consulta(dados)),
    conferir: (nome, dados) => pedir(Conferencia, rota + "consulta/" + encodeURIComponent(nome) + "/" + consulta(dados)),
    calcular(campo, valores, chave) {
      const corpo = new URLSearchParams({ ...valores, campo });
      if (chave) corpo.set("acaoId", chave);
      return pedir(Calculo, rota + "form/calcular/", corpo);
    },
    comando(nome, chave, dados = {}, chaves = []) {
      const comArquivo = Object.values(dados).some((valor) => valor instanceof File);
      const corpo = comArquivo ? new FormData() : new URLSearchParams();
      for (const [campo, valor] of Object.entries(dados)) {
        if (valor instanceof File) corpo.append(campo, valor, valor.name);
        else corpo.append(campo, valor);
      }
      corpo.set("chave", chave);
      for (const marcada of chaves) corpo.append("chaves[]", marcada);
      return pedir(Gravacao, rota + "comando/" + encodeURIComponent(nome) + "/", corpo);
    },
    daRota: fonteHttp,
    celula: (chave, campo, valor, aba = "") => pedir(
      CelulaGravada,
      rota + (aba ? "lista/" + encodeURIComponent(aba) + "/" : "") + "celula/",
      new URLSearchParams({ chave, campo, valor })
    ),
    marcar: (chave, valor) => pedir(CelulaGravada, rota + "marcar/", new URLSearchParams({ chave, valor }))
  };
}

// src/desktop/tela/useEdicao.ts
var React = __toESM(require_react(), 1);
var EDITAVEL = "input:not([type='hidden']):not([readonly]):not([disabled]), textarea:not([readonly]), [data-slot='select-trigger']:not([data-readonly]), [data-fx-lupa]";
function hora() {
  return (/* @__PURE__ */ new Date()).toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" });
}
function useEdicao({ fonte, chave: chaveInicial, hospede, tomarFoco = true, ordem, aoPrimeiroErro }) {
  const formulario = React.useRef(null);
  const idDoFormulario = React.useId();
  const guardado = useQueryClient();
  const [chave, setChave] = React.useState(chaveInicial);
  const [erros, setErros] = React.useState({});
  const [geral, setGeral] = React.useState("");
  const [situacao, setSituacao] = React.useState("");
  const [suja, setSuja] = React.useState(false);
  const [perguntando, setPerguntando] = React.useState(false);
  const focoPendente = React.useRef(tomarFoco ? "" : null);
  const [focos, setFocos] = React.useState(0);
  const consulta2 = useQuery({
    queryKey: GUARDADO.formulario(fonte, chave),
    queryFn: () => fonte.formulario(chave),
    // O registro só é lido de novo quando grava ou troca: nada some debaixo de quem edita.
    staleTime: Infinity,
    gcTime: 0,
    placeholderData: keepPreviousData
  });
  const gravacao = useMutation({ mutationFn: (envio) => fonte.gravar(chave, envio) });
  const dados = consulta2.data;
  const ultimaLeitura = React.useRef(0);
  if (!consulta2.isPlaceholderData) ultimaLeitura.current = consulta2.dataUpdatedAt;
  const lidoEm = ultimaLeitura.current;
  const titulo = dados?.cabecalho?.titulo ?? "";
  const chaveLida = dados?.chave ?? "";
  React.useEffect(() => {
    if (chaveLida && titulo) hospede?.identificar(chaveLida, titulo);
  }, [hospede, chaveLida, titulo]);
  React.useEffect(() => {
    const pendente = focoPendente.current;
    if (pendente === null || !formulario.current) return;
    focoPendente.current = null;
    const dialogo = document.activeElement?.closest("[role='dialog'], [role='alertdialog']");
    if (dialogo && !dialogo.contains(formulario.current)) return;
    const campo = pendente ? formulario.current.querySelector("[data-fx-campo='" + CSS.escape(pendente) + "']") : null;
    (campo ?? formulario.current).querySelector(EDITAVEL)?.focus();
  }, [lidoEm, focos]);
  React.useEffect(
    () => hospede?.aoPedirFechamento(() => {
      if (!suja) return false;
      setPerguntando(true);
      return true;
    }),
    [hospede, suja]
  );
  React.useEffect(() => hospede?.marcarAlterada(suja), [hospede, suja]);
  function campoComFoco() {
    const comFoco = document.activeElement;
    return comFoco instanceof Element && comFoco.closest("[data-fx-campo]")?.getAttribute("data-fx-campo") || "";
  }
  async function gravar(evento) {
    evento.preventDefault();
    if (!dados || gravacao.isPending) return;
    const comFoco = campoComFoco();
    setGeral("");
    setSituacao("");
    let resultado;
    try {
      resultado = await gravacao.mutateAsync(new FormData(evento.currentTarget));
    } catch (erro) {
      setGeral(mensagemDe(erro));
      return;
    }
    if (!resultado.ok) {
      const doCampo = resultado.erros ?? {};
      const semLugar = Object.keys(doCampo).filter(
        (id) => !formulario.current?.querySelector("[data-fx-campo='" + CSS.escape(id) + "']")
      );
      setErros(doCampo);
      setGeral([resultado.geral, ...semLugar.map((id) => doCampo[id])].filter(Boolean).join(" "));
      const primeiro = ordem().find((id) => id in doCampo && !semLugar.includes(id));
      if (primeiro) {
        aoPrimeiroErro?.(primeiro);
        focoPendente.current = primeiro;
        setFocos((quantos) => quantos + 1);
      }
      return;
    }
    setErros({});
    setSuja(false);
    setPerguntando(false);
    setSituacao("Gravado às " + hora());
    focoPendente.current = comFoco || null;
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
    if (resultado.chave !== chave) setChave(resultado.chave);
    else void consulta2.refetch();
  }
  function mudou(id) {
    setSuja(true);
    setSituacao("");
    setErros((atuais) => {
      if (!(id in atuais)) return atuais;
      const { [id]: _corrigido, ...outros } = atuais;
      return outros;
    });
  }
  function trocarDeRegistro(outra) {
    setErros({});
    setGeral("");
    setSuja(false);
    setSituacao("");
    focoPendente.current = "";
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
    setChave(outra);
  }
  function pedirFechamento() {
    if (suja) setPerguntando(true);
    else hospede?.fechar();
  }
  function continuar() {
    setPerguntando(false);
    focoPendente.current = "";
    setFocos((quantos) => quantos + 1);
  }
  return {
    formulario,
    idDoFormulario,
    consulta: consulta2,
    dados,
    lidoEm,
    titulo,
    erros,
    geral,
    situacao,
    suja,
    perguntando,
    gravando: gravacao.isPending,
    gravar,
    mudou,
    trocarDeRegistro,
    pedirFechamento,
    continuar
  };
}

export {
  EsqueletoDaLista,
  EsqueletoDaFicha,
  SessaoTerminada,
  fonteHttp,
  EDITAVEL,
  useEdicao
};
