/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Procura
} from "./telas-chunk-G5XXF5QP.js";
import {
  Janela,
  useJanela
} from "./telas-chunk-4X4KKD2Y.js";
import {
  Data
} from "./telas-chunk-LM65ZNVD.js";
import {
  Escolha
} from "./telas-chunk-CM6L35FJ.js";
import {
  AreaDeTexto,
  Aviso,
  Botao,
  CONTROLE,
  Campo,
  Entrada,
  Icone,
  cx,
  mascaraDeValor,
  mensagemDe,
  require_jsx_runtime,
  require_react,
  require_react_dom
} from "./telas-chunk-MOMBW65V.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/tela/CampoDeBusca.tsx
var import_react_dom = __toESM(require_react_dom(), 1);
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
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
  const janela = /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    Janela,
    {
      aberta,
      acima: true,
      alta: !recusa,
      titulo: rotulo,
      largura: recusa ? 420 : 720,
      aoFechar: () => setAberta(false),
      rodape: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { onClick: () => setAberta(false), children: "Fechar" }),
      children: recusa ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: recusa }) : lista && listaDaBusca && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:h-full tw:min-h-0 tw:flex-1 tw:flex-col", children: listaDaBusca({ fonte: lista, aoEscolher: escolher }) })
    }
  );
  return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { ref: caixa, "data-fx-lupa": "", className: "tw:relative tw:flex tw:min-w-0 tw:items-center tw:gap-1", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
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
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("input", { "data-fx-busca-chave": "", type: "hidden", name: nome, value: chave, readOnly: true }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      Botao,
      {
        type: "button",
        variante: "discreto",
        disabled: !podeAbrir,
        motivo,
        "aria-label": "Escolher " + rotulo,
        onClick: () => setAberta(true),
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Icone, { nome: "lupa" })
      }
    ),
    !somenteLeitura && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { type: "button", variante: "discreto", disabled: !chave, motivo: "Nenhum registro escolhido.", onClick: esvaziar, children: "Limpar" }),
    destino && (0, import_react_dom.createPortal)(janela, destino)
  ] });
}

// src/desktop/tela/ControleDoCampo.tsx
var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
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
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
    const Lista = campo.dependeDe || opcoes.length > LISTA_LONGA ? Procura : Escolha;
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Lista,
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
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
  return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
  "gerar-nfe-legado": () => import("./telas-gerar-nfe-legado-37DKRKN3.js"),
  "aprovar-orcamento-legado": () => import("./telas-aprovar-legado-RGE3KRIK.js").then((m) => ({ default: m.aprovarOrcamentos })),
  "aprovar-pedido-legado": () => import("./telas-aprovar-legado-RGE3KRIK.js").then((m) => ({ default: m.aprovarPedidos }))
};

// src/desktop/tela/JanelaDoComando.tsx
var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
function prepararAba(aba) {
  try {
    aba.document.title = "Aguarde…";
    aba.document.body.textContent = "Aguarde…";
  } catch {
  }
}
function reservarAbaDoComando(comando) {
  if (!comando.arquivo || comando.campos?.length) return null;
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
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Botao, { onClick: janela.pedirFechamento, disabled, children: rotulo });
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
    const nova = doClique ?? (doGesto && comando?.arquivo ? window.open("about:blank", "_blank") : null);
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
  return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
    Janela,
    {
      aberta: comando !== null,
      titulo: comando?.rotulo ?? "",
      aoFechar: fechar,
      rodape: /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(import_jsx_runtime3.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Cancelar, { rotulo: desfecho ? "Fechar" : "Cancelar", disabled: andamento !== "" }),
        entrega || desfecho ? null : pergunta ? /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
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
          comando?.campos?.length ? /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Botao, { type: "submit", form: idDoFormulario, variante: "primario", disabled: enviando, "aria-busy": enviando || void 0, children: "Continuar" }) : null
        )
      ] }),
      children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("form", { id: idDoFormulario, onSubmit: submeter, className: "tw:flex tw:flex-col tw:gap-3", children: desfecho ? /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Aviso, { tom: desfecho.ok ? "info" : "erro", children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("span", { className: "tw:whitespace-pre-line", children: desfecho.texto }) }) : andamento ? /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("p", { className: "tw:text-muted", "aria-live": "polite", children: andamento }) : entrega ? /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(Aviso, { tom: "info", children: [
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("span", { className: "tw:mb-2 tw:block", children: "O navegador bloqueou a aba." }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Botao, { type: "button", variante: "primario", autoFocus: true, onClick: abrirPeloNome, children: entrega.nome })
      ] }) : /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(import_jsx_runtime3.Fragment, { children: [
        geral && /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Aviso, { tom: "erro", children: geral }),
        pergunta ? /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Aviso, { tom: "atencao", children: pergunta }) : comando?.campos?.map((campo) => /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(Campo, { nome: campo.id, rotulo: campo.rotulo, erro: erros[campo.id], descricao: dicaDoCampo(campo, chave !== ""), children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
          ControleDoCampo,
          {
            campo,
            fonte,
            aoMudar: () => setErros(({ [campo.id]: _corrigido, ...outros }) => outros)
          }
        ) }, campo.id)),
        enviando && !comando?.campos?.length && !pergunta && /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("p", { className: "tw:text-muted", children: "Conferindo…" })
      ] }) })
    }
  );
}

export {
  registrarListaDaBusca,
  CampoDeBusca,
  dicaDoCampo,
  ControleDoCampo,
  reservarAbaDoComando,
  JanelaDoComando
};
