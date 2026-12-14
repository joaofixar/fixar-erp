/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Procura
} from "./telas-chunk-LUWVTBFQ.js";
import {
  Janela,
  useJanela
} from "./telas-chunk-QLBFZOED.js";
import {
  Data
} from "./telas-chunk-CFAQW4DP.js";
import {
  Escolha
} from "./telas-chunk-YNDGH46L.js";
import {
  AreaDeTexto,
  Campo,
  Entrada,
  mascaraDeValor
} from "./telas-chunk-DDEUZUSL.js";
import {
  Aviso,
  Botao,
  CONTROLE,
  Calculo,
  CelulaGravada,
  Conferencia,
  Formulario,
  GUARDADO,
  Gravacao,
  GravacaoDoArranjo,
  Icone,
  Lista,
  Opcoes,
  cx,
  keepPreviousData,
  mensagemDe,
  require_jsx_runtime,
  require_react,
  require_react_dom,
  useMutation,
  useQuery,
  useQueryClient
} from "./telas-chunk-GSELL4XN.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/componentes/Esqueleto.tsx
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
function Barra({ className }) {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { "aria-hidden": "true", className: cx("tw:block tw:h-3 tw:rounded-sm tw:bg-line tw:motion-safe:animate-pulse", className) });
}
function Aviso2() {
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:sr-only", children: "Carregando…" });
}
var LARGURAS = ["tw:w-11/12", "tw:w-3/4", "tw:w-5/6", "tw:w-2/3", "tw:w-4/5"];
function EsqueletoDaLista({ linhas = 10, colunas = 5 }) {
  const cols = Array.from({ length: colunas }, (_, i) => i);
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { role: "status", className: "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-2 tw:overflow-hidden tw:animate-surgir", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso2, {}),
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
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso2, {}),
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

// src/desktop/tela/CampoDeBusca.tsx
var import_react_dom = __toESM(require_react_dom(), 1);
var React = __toESM(require_react(), 1);
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
var listaDaBusca = null;
function registrarListaDaBusca(montar) {
  listaDaBusca = montar;
}
function telaDaBusca(no) {
  const telas = [];
  let atual = no;
  while (atual) {
    if (atual.hasAttribute("data-fx-react")) telas.push(atual);
    atual = atual.parentElement;
  }
  return telas.find((tela) => !tela.closest("[role='dialog']")) ?? telas[telas.length - 1] ?? null;
}
function CampoDeBusca({ nome, valor, texto, rota, rotulo, somenteLeitura, fonte, aoMudar }) {
  const caixa = React.useRef(null);
  const [destino, setDestino] = React.useState(null);
  const [aberta, setAberta] = React.useState(false);
  const [escolha, setEscolha] = React.useState(null);
  const chave = escolha?.valor ?? valor;
  const exibicao = escolha ? escolha.texto || escolha.valor : texto || valor;
  const podeAbrir = !somenteLeitura && rota !== "";
  const motivo = somenteLeitura ? "Campo somente leitura." : rota === "" ? "Não há lista para esta busca." : void 0;
  React.useLayoutEffect(() => {
    const tela = telaDaBusca(caixa.current);
    if (!tela) return;
    const no = document.createElement("div");
    no.style.display = "contents";
    tela.appendChild(no);
    setDestino(no);
    return () => {
      no.remove();
    };
  }, []);
  React.useLayoutEffect(() => {
    if (destino && !destino.isConnected) telaDaBusca(caixa.current)?.appendChild(destino);
  }, [destino, aberta]);
  function escolher(linha) {
    setEscolha({ valor: linha.chave, texto: linha.titulo });
    setAberta(false);
    aoMudar(linha.chave);
  }
  function esvaziar() {
    setEscolha({ valor: "", texto: "" });
    aoMudar("");
  }
  let lista = null;
  let recusa = "";
  if (aberta) {
    if (!fonte?.daRota || !listaDaBusca) recusa = "Não há lista para esta busca.";
    else {
      try {
        lista = fonte.daRota(rota);
      } catch (erro) {
        recusa = mensagemDe(erro);
      }
    }
  }
  const janela = /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
    Janela,
    {
      aberta,
      acima: true,
      alta: !recusa,
      titulo: rotulo,
      largura: recusa ? 420 : 720,
      aoFechar: () => setAberta(false),
      rodape: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { onClick: () => setAberta(false), children: "Fechar" }),
      children: recusa ? /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Aviso, { tom: "erro", children: recusa }) : lista && listaDaBusca && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "tw:flex tw:h-full tw:min-h-0 tw:flex-1 tw:flex-col", children: listaDaBusca({ fonte: lista, aoEscolher: escolher }) })
    }
  );
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { ref: caixa, "data-fx-lupa": "", className: "tw:relative tw:flex tw:min-w-0 tw:items-center tw:gap-1", children: [
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      "input",
      {
        "data-fx-busca-titulo": "",
        readOnly: true,
        value: exibicao,
        "aria-label": rotulo,
        title: exibicao || void 0,
        className: cx(CONTROLE, "tw:min-w-0 tw:flex-1", somenteLeitura && "tw:bg-readonly tw:text-muted")
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("input", { "data-fx-busca-chave": "", type: "hidden", name: nome, value: chave, readOnly: true }),
    /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Botao,
      {
        type: "button",
        variante: "discreto",
        disabled: !podeAbrir,
        motivo,
        "aria-label": "Escolher " + rotulo,
        onClick: () => setAberta(true),
        children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Icone, { nome: "lupa" })
      }
    ),
    !somenteLeitura && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(Botao, { type: "button", variante: "discreto", disabled: !chave, motivo: "Nenhum registro escolhido.", onClick: esvaziar, children: "Limpar" }),
    destino && (0, import_react_dom.createPortal)(janela, destino)
  ] });
}

// src/desktop/tela/ControleDoCampo.tsx
var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
var MASCARA_DO_TIPO = {
  cep: "cep",
  cnpj: "cnpj",
  cpf: "cpf",
  telefone: "telefone",
  dataHora: "dataHora",
  tempo: "tempo",
  inteiro: "inteiro"
};
var LISTA_LONGA = 30;
function dicaDoCampo(campo, alteracao) {
  if (!campo.segredo || !alteracao || campo.obrigatorio) return campo.descricao;
  return [campo.descricao, "Em branco, mantém o gravado."].filter(Boolean).join(" ");
}
function ControleDoCampo({ campo, opcoes = campo.opcoes ?? [], exigir = true, placeholder, fonte, aoMudar, aoSair }) {
  const obrigatorio = exigir && campo.obrigatorio;
  if (campo.tipo === "busca" && (campo.busca || fonte)) {
    return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
      CampoDeBusca,
      {
        nome: campo.id,
        valor: campo.valor,
        texto: campo.texto,
        rota: campo.busca?.rota ?? "",
        rotulo: campo.rotulo,
        somenteLeitura: campo.somenteLeitura,
        fonte,
        aoMudar
      }
    );
  }
  if (campo.tipo === "escolha") {
    const Lista2 = campo.dependeDe || opcoes.length > LISTA_LONGA ? Procura : Escolha;
    return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
      Lista2,
      {
        opcoes,
        defaultValue: campo.valor,
        required: obrigatorio,
        readOnly: campo.somenteLeitura,
        placeholder,
        aoMudar
      }
    );
  }
  if (campo.tipo === "data") {
    return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
      Data,
      {
        valor: campo.valor,
        required: obrigatorio,
        readOnly: campo.somenteLeitura,
        aoMudar,
        aoSair
      }
    );
  }
  if (campo.tipo === "area") {
    return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
      AreaDeTexto,
      {
        defaultValue: campo.valor,
        required: obrigatorio,
        readOnly: campo.somenteLeitura,
        maxLength: campo.maximo,
        className: campo.maiusculas ? "tw:uppercase" : void 0,
        onValueChange: (valor) => aoMudar(valor)
      }
    );
  }
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
    Entrada,
    {
      type: campo.segredo ? "password" : void 0,
      autoComplete: campo.segredo ? "new-password" : "off",
      defaultValue: campo.valor,
      numero: campo.tipo === "numero" || campo.tipo === "valor",
      mascara: MASCARA_DO_TIPO[campo.tipo],
      formato: campo.tipo === "valor" ? mascaraDeValor(campo.casas ?? 2) : void 0,
      placeholder: placeholder ?? (campo.tipo === "valor" ? "0," + "0".repeat(campo.casas ?? 2) : void 0),
      required: obrigatorio,
      readOnly: campo.somenteLeitura,
      maxLength: campo.maximo,
      className: campo.maiusculas ? "tw:uppercase" : void 0,
      onValueChange: (valor) => aoMudar(valor),
      onBlur: aoSair && ((evento) => aoSair(evento.currentTarget.value))
    }
  );
}

// src/desktop/tela/JanelaDoComando.tsx
var React2 = __toESM(require_react(), 1);

// src/desktop/livres/continuacoes.ts
var CONTINUACOES = {
  "gerar-nfe-legado": () => import("./telas-gerar-nfe-legado-VUHXVJYA.js"),
  "aprovar-orcamento-legado": () => import("./telas-aprovar-legado-V4WSYZ3J.js").then((m) => ({ default: m.aprovarOrcamentos })),
  "aprovar-pedido-legado": () => import("./telas-aprovar-legado-V4WSYZ3J.js").then((m) => ({ default: m.aprovarPedidos }))
};

// src/desktop/tela/JanelaDoComando.tsx
var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);
function prepararAba(aba) {
  try {
    aba.document.title = "Aguarde…";
    aba.document.body.textContent = "Aguarde…";
  } catch {
  }
}
function reservarAbaDoComando(comando) {
  if (comando.campos?.length) return null;
  const aba = window.open("about:blank", "_blank");
  if (aba) prepararAba(aba);
  return aba;
}
function fecharSeEmBranco(aba) {
  if (!aba || aba.closed) return;
  let emBranco = false;
  try {
    const href = aba.location.href;
    emBranco = href === "about:blank" || href === "";
  } catch {
    emBranco = false;
  }
  if (!emBranco) return;
  aba.close();
  window.focus();
}
function Cancelar({ rotulo = "Cancelar", disabled = false }) {
  const janela = useJanela();
  return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Botao, { onClick: janela.pedirFechamento, disabled, children: rotulo });
}
function JanelaDoComando({ fonte, chave, chaves, aba, abaDoArquivo, comando, aoFechar, aoConcluir, continuacoes = CONTINUACOES }) {
  const idDoFormulario = React2.useId();
  const [erros, setErros] = React2.useState({});
  const [geral, setGeral] = React2.useState("");
  const [pergunta, setPergunta] = React2.useState("");
  const [enviando, setEnviando] = React2.useState(false);
  const [entrega, setEntrega] = React2.useState(null);
  const [andamento, setAndamento] = React2.useState("");
  const [desfecho, setDesfecho] = React2.useState(null);
  const enviado = React2.useRef({});
  const abaAberta = React2.useRef(null);
  const pedido = React2.useRef(0);
  function soltarAba() {
    const aberta = abaAberta.current;
    abaAberta.current = null;
    fecharSeEmBranco(aberta);
  }
  function tomarAba(abaDoClique, doGesto) {
    if (abaAberta.current && !abaAberta.current.closed) return;
    const doClique = abaDoClique && !abaDoClique.closed ? abaDoClique : null;
    const nova = doClique ?? (doGesto ? window.open("about:blank", "_blank") : null);
    if (nova && !doClique) prepararAba(nova);
    abaAberta.current = nova;
  }
  function abrirRota(rota) {
    const reservada = abaAberta.current;
    abaAberta.current = null;
    if (reservada && !reservada.closed) {
      try {
        reservada.location.href = rota;
        return true;
      } catch {
        fecharSeEmBranco(reservada);
      }
    } else {
      fecharSeEmBranco(reservada);
    }
    return window.open(rota, "_blank") !== null;
  }
  async function enviar(dados, abaDoClique, doGesto) {
    if (!comando || !fonte.comando || doGesto && enviando) {
      fecharSeEmBranco(abaDoClique);
      return;
    }
    const id = ++pedido.current;
    tomarAba(abaDoClique, doGesto);
    setEnviando(true);
    setGeral("");
    setEntrega(null);
    try {
      const resultado = await fonte.comando(comando.nome, chave, aba ? { ...dados, aba } : dados, chaves);
      if (pedido.current !== id) return;
      if (resultado.ok) {
        const arquivo = resultado.arquivo;
        if (arquivo && arquivo.rota !== "") {
          if (abrirRota(arquivo.rota)) {
            aoConcluir(resultado.chave);
            return;
          }
          setEntrega({ nome: arquivo.nome, rota: arquivo.rota, chave: resultado.chave });
          setEnviando(false);
          return;
        }
        soltarAba();
        const continuar = resultado.continuar;
        if (continuar) {
          await seguir(id, continuar.nome, continuar.chaves, resultado.chave);
          return;
        }
        aoConcluir(resultado.chave);
        return;
      }
      soltarAba();
      enviado.current = dados;
      setErros(resultado.erros ?? {});
      setGeral(resultado.geral ?? "");
      setPergunta(resultado.confirmar ?? "");
    } catch (erro) {
      if (pedido.current !== id) return;
      soltarAba();
      setGeral(mensagemDe(erro));
    }
    setEnviando(false);
  }
  async function seguir(id, nome, chavesDaContinuacao, chaveDoComando) {
    const carga = continuacoes[nome];
    let fim;
    try {
      if (!carga) throw new Error("Esta versão do sistema não sabe continuar o comando. Atualize a página.");
      const continuacao = (await carga()).default;
      const r = await continuacao(chavesDaContinuacao, (texto) => {
        if (pedido.current === id) setAndamento(texto);
      });
      fim = { ...r, chave: chaveDoComando };
    } catch (erro) {
      fim = { ok: false, texto: mensagemDe(erro), chave: chaveDoComando };
    }
    if (pedido.current !== id) return;
    setAndamento("");
    setDesfecho(fim);
    setEnviando(false);
  }
  function fechar() {
    soltarAba();
    if (desfecho) aoConcluir(desfecho.chave);
    else if (entrega) aoConcluir(entrega.chave);
    else aoFechar();
  }
  function abrirPeloNome() {
    if (!entrega) return;
    if (window.open(entrega.rota, "_blank") === null) return;
    aoConcluir(entrega.chave);
  }
  React2.useEffect(() => {
    setErros({});
    setGeral("");
    setPergunta("");
    setEnviando(false);
    setEntrega(null);
    setAndamento("");
    setDesfecho(null);
    if (comando && !comando.campos?.length) void enviar({}, abaDoArquivo, false);
    return () => {
      pedido.current += 1;
      soltarAba();
    };
  }, [comando]);
  function submeter(evento) {
    evento.preventDefault();
    const dados = {};
    for (const [nome, valor] of new FormData(evento.currentTarget)) {
      if (typeof valor === "string") dados[nome] = valor;
    }
    void enviar(dados, null, true);
  }
  return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
    Janela,
    {
      aberta: comando !== null,
      titulo: comando?.rotulo ?? "",
      aoFechar: fechar,
      rodape: /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)(import_jsx_runtime4.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Cancelar, { rotulo: desfecho ? "Fechar" : "Cancelar", disabled: andamento !== "" }),
        entrega || desfecho ? null : pergunta ? /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
          Botao,
          {
            autoFocus: true,
            variante: "perigo",
            disabled: enviando,
            "aria-busy": enviando || void 0,
            onClick: () => void enviar({ ...enviado.current, confirmado: "S" }, null, true),
            children: "Confirmar"
          }
        ) : (
          // Sem campos não há o que continuar: o envio já saiu ao abrir.
          comando?.campos?.length ? /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Botao, { type: "submit", form: idDoFormulario, variante: "primario", disabled: enviando, "aria-busy": enviando || void 0, children: "Continuar" }) : null
        )
      ] }),
      children: /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("form", { id: idDoFormulario, onSubmit: submeter, className: "tw:flex tw:flex-col tw:gap-3", children: desfecho ? /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Aviso, { tom: desfecho.ok ? "info" : "erro", children: /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("span", { className: "tw:whitespace-pre-line", children: desfecho.texto }) }) : andamento ? /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("p", { className: "tw:text-muted", "aria-live": "polite", children: andamento }) : entrega ? /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)(Aviso, { tom: "info", children: [
        /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("span", { className: "tw:mb-2 tw:block", children: "O navegador bloqueou a aba." }),
        /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Botao, { type: "button", variante: "primario", autoFocus: true, onClick: abrirPeloNome, children: entrega.nome })
      ] }) : /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)(import_jsx_runtime4.Fragment, { children: [
        geral && /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Aviso, { tom: "erro", children: geral }),
        pergunta ? /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Aviso, { tom: "atencao", children: pergunta }) : comando?.campos?.map((campo) => /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Campo, { nome: campo.id, rotulo: campo.rotulo, erro: erros[campo.id], descricao: dicaDoCampo(campo, chave !== ""), children: /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
          ControleDoCampo,
          {
            campo,
            fonte,
            aoMudar: () => setErros(({ [campo.id]: _corrigido, ...outros }) => outros)
          }
        ) }, campo.id)),
        enviando && !comando?.campos?.length && !pergunta && /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("p", { className: "tw:text-muted", children: "Conferindo…" })
      ] }) })
    }
  );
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
var React3 = __toESM(require_react(), 1);
var EDITAVEL = "input:not([type='hidden']):not([readonly]):not([disabled]), textarea:not([readonly]), [data-slot='select-trigger']:not([data-readonly]), [data-fx-lupa]";
function hora() {
  return (/* @__PURE__ */ new Date()).toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" });
}
function useEdicao({ fonte, chave: chaveInicial, hospede, tomarFoco = true, ordem, aoPrimeiroErro }) {
  const formulario = React3.useRef(null);
  const idDoFormulario = React3.useId();
  const guardado = useQueryClient();
  const [chave, setChave] = React3.useState(chaveInicial);
  const [erros, setErros] = React3.useState({});
  const [geral, setGeral] = React3.useState("");
  const [situacao, setSituacao] = React3.useState("");
  const [suja, setSuja] = React3.useState(false);
  const [perguntando, setPerguntando] = React3.useState(false);
  const focoPendente = React3.useRef(tomarFoco ? "" : null);
  const [focos, setFocos] = React3.useState(0);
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
  const ultimaLeitura = React3.useRef(0);
  if (!consulta2.isPlaceholderData) ultimaLeitura.current = consulta2.dataUpdatedAt;
  const lidoEm = ultimaLeitura.current;
  const titulo = dados?.cabecalho?.titulo ?? "";
  const chaveLida = dados?.chave ?? "";
  React3.useEffect(() => {
    if (chaveLida && titulo) hospede?.identificar(chaveLida, titulo);
  }, [hospede, chaveLida, titulo]);
  React3.useEffect(() => {
    const pendente = focoPendente.current;
    if (pendente === null || !formulario.current) return;
    focoPendente.current = null;
    const dialogo = document.activeElement?.closest("[role='dialog'], [role='alertdialog']");
    if (dialogo && !dialogo.contains(formulario.current)) return;
    const campo = pendente ? formulario.current.querySelector("[data-fx-campo='" + CSS.escape(pendente) + "']") : null;
    (campo ?? formulario.current).querySelector(EDITAVEL)?.focus();
  }, [lidoEm, focos]);
  React3.useEffect(
    () => hospede?.aoPedirFechamento(() => {
      if (!suja) return false;
      setPerguntando(true);
      return true;
    }),
    [hospede, suja]
  );
  React3.useEffect(() => hospede?.marcarAlterada(suja), [hospede, suja]);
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
  registrarListaDaBusca,
  CampoDeBusca,
  dicaDoCampo,
  ControleDoCampo,
  reservarAbaDoComando,
  JanelaDoComando,
  SessaoTerminada,
  fonteHttp,
  EDITAVEL,
  useEdicao
};
