/* Gerado de frontend/src/telas.tsx por construir.mjs. Não editar aqui:
   mudar a fonte e rodar npm run build em frontend. */
import {
  Carregando,
  Grade,
  Vazio
} from "./telas-chunk-RZWPT7SN.js";
import "./telas-chunk-NBT6AEI6.js";
import "./telas-chunk-HZ2HN2F5.js";
import {
  Janela
} from "./telas-chunk-NVW5OVQH.js";
import "./telas-chunk-XOLG7Q67.js";
import {
  Aviso,
  Botao,
  Campo,
  Entrada,
  GUARDADO,
  array,
  boolean,
  mascaraDeValor,
  mensagemDe,
  object,
  optional,
  require_jsx_runtime,
  require_react,
  string,
  useQuery,
  useQueryClient
} from "./telas-chunk-BUBGMSIA.js";
import "./telas-chunk-7CXIVOQO.js";
import "./telas-chunk-PTGA4RXY.js";
import "./telas-chunk-I6QYNWBF.js";
import "./telas-chunk-BXD244GH.js";
import {
  __toESM
} from "./telas-chunk-4KS7FWJK.js";

// src/desktop/livres/ven/condicoes.tsx
var React = __toESM(require_react(), 1);
var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
var Faixa = object({
  id: string(),
  minimo: string(),
  maximo: string(),
  condicoes: array(string()),
  // O vendedor (C007_Flag_Vendedor V) consulta a faixa e não altera; o servidor também recusa.
  somenteLeitura: optional(boolean())
});
var VALOR = mascaraDeValor(2);
function condicaoNormalizada(texto) {
  const partes = texto.trim().split(/[\s,;/]+/).filter(Boolean);
  if (partes.length === 0 || partes.some((parte) => !/^\d+$/.test(parte)))
    return null;
  const prazos = partes.map(Number);
  if (prazos.some(
    (prazo, indice) => indice > 0 && prazo <= (prazos[indice - 1] ?? 0)
  ))
    return null;
  return prazos.join("/");
}
var FORMATO = "Prazos em dias, crescentes: 28 ou 28/35/42.";
function prazoMedio(condicao) {
  const prazos = condicao.split("/").map(Number);
  return String(
    Math.round(prazos.reduce((soma, prazo) => soma + prazo, 0) / prazos.length)
  );
}
var COLUNAS = [
  { id: "ordem", rotulo: "#", alinhar: "direita", estreita: true },
  { id: "prazos", rotulo: "Prazos (dias)" },
  { id: "parcelas", rotulo: "Parcelas", alinhar: "direita", estreita: true },
  { id: "medio", rotulo: "Prazo médio", alinhar: "direita", estreita: true }
];
function EditorDaCondicao({
  valor,
  aoGravar,
  sair
}) {
  const feito = React.useRef(false);
  const gravar = (texto) => {
    if (feito.current) return;
    feito.current = true;
    if (texto.trim() !== valor) aoGravar(texto);
    sair();
  };
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    Entrada,
    {
      defaultValue: valor,
      "aria-label": "Prazos da condição",
      onKeyDown: (evento) => {
        if (evento.key === "Enter" || evento.key === "Tab") {
          if (evento.key === "Enter") evento.preventDefault();
          gravar(evento.currentTarget.value);
        }
        if (evento.key === "Escape") feito.current = true;
      },
      onBlur: (evento) => gravar(evento.target.value)
    }
  );
}
function JanelaDaFaixa({
  fonte,
  chave,
  aoFechar
}) {
  const guardado = useQueryClient();
  const faixa = useQuery({
    queryKey: [fonte.id, "faixa", chave],
    queryFn: () => {
      if (!fonte.consultar)
        throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar("faixa", { id: chave }, Faixa);
    }
  });
  const dados = faixa.data;
  const leitura = dados?.somenteLeitura === true;
  const [valores, setValores] = React.useState({ minimo: "", maximo: "" });
  const [condicoes, setCondicoes] = React.useState([]);
  const [carregada, setCarregada] = React.useState("");
  if (dados && carregada !== dados.id + ":" + faixa.dataUpdatedAt) {
    setCarregada(dados.id + ":" + faixa.dataUpdatedAt);
    setValores({ minimo: dados.minimo, maximo: dados.maximo });
    setCondicoes(dados.condicoes);
  }
  const [nova, setNova] = React.useState("");
  const [marcadas, setMarcadas] = React.useState(
    /* @__PURE__ */ new Set()
  );
  const [erros, setErros] = React.useState({});
  const [geral, setGeral] = React.useState("");
  const [enviando, setEnviando] = React.useState(false);
  const [perguntaExcluir, setPerguntaExcluir] = React.useState(false);
  const suja = dados !== void 0 && (valores.minimo !== dados.minimo || valores.maximo !== dados.maximo || condicoes.join("\n") !== dados.condicoes.join("\n"));
  function incluir() {
    const condicao = condicaoNormalizada(nova);
    if (condicao === null) {
      setErros((atual) => ({
        ...atual,
        nova: nova.trim() === "" ? "Digite os prazos da condição." : FORMATO
      }));
      return;
    }
    if (condicoes.includes(condicao)) {
      setErros((atual) => ({
        ...atual,
        nova: "A condição " + condicao + " já está na faixa."
      }));
      return;
    }
    setCondicoes((atual) => [...atual, condicao]);
    setErros(({ nova: _nova, condicoes: _condicoes, ...resto }) => resto);
    setNova("");
    const campo = document.getElementById("fx-condicao-nova");
    if (campo instanceof HTMLInputElement) {
      campo.value = "";
      campo.focus();
    }
  }
  function trocar(indice, texto) {
    const condicao = condicaoNormalizada(texto);
    if (condicao === null) {
      setErros((atual) => ({ ...atual, condicoes: FORMATO }));
      return;
    }
    if (condicoes.some((atual, i) => i !== indice && atual === condicao)) {
      setErros((atual) => ({
        ...atual,
        condicoes: "A condição " + condicao + " já está na faixa."
      }));
      return;
    }
    setCondicoes(
      (atual) => atual.map((item, i) => i === indice ? condicao : item)
    );
    setErros(({ condicoes: _condicoes, ...resto }) => resto);
  }
  function mover(passo) {
    const indices = condicoes.map((_, i) => i).filter((i) => marcadas.has(String(i)));
    if (indices.length !== 1) return;
    const de = indices[0] ?? 0;
    const para = de + passo;
    if (para < 0 || para >= condicoes.length) return;
    const lista = [...condicoes];
    [lista[de], lista[para]] = [lista[para] ?? "", lista[de] ?? ""];
    setCondicoes(lista);
    setMarcadas(/* @__PURE__ */ new Set([String(para)]));
  }
  async function enviar(nome) {
    if (!fonte.comando) {
      setGeral("A tela não sabe gravar.");
      return;
    }
    setEnviando(true);
    try {
      const resultado = await fonte.comando(
        nome,
        chave,
        nome === "gravar" ? {
          minimo: valores.minimo,
          maximo: valores.maximo,
          condicoes: condicoes.join("\n")
        } : {}
      );
      if (!resultado.ok) {
        setErros(resultado.erros ?? {});
        setGeral(resultado.geral ?? "");
        return;
      }
      void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
      aoFechar();
    } catch (erro) {
      setGeral(mensagemDe(erro));
    } finally {
      setEnviando(false);
    }
  }
  const umaMarcada = marcadas.size === 1;
  const posicaoMarcada = umaMarcada ? Number([...marcadas][0]) : -1;
  const colunas = COLUNAS.map(
    (coluna) => coluna.id === "prazos" && !leitura ? {
      ...coluna,
      editor: ((linha, sair) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        EditorDaCondicao,
        {
          valor: condicoes[Number(linha.chave)] ?? "",
          aoGravar: (texto) => trocar(Number(linha.chave), texto),
          sair
        }
      ))
    } : coluna
  );
  return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    Janela,
    {
      aberta: true,
      titulo: chave === "" ? "Nova faixa de pagamento" : "Faixa de pagamento",
      largura: 560,
      suja,
      aoFechar,
      rodape: perguntaExcluir ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:mr-auto tw:font-medium tw:text-atencao", children: "Excluir esta faixa e as condições dela?" }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { onClick: () => setPerguntaExcluir(false), children: "Não" }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            variante: "perigo",
            autoFocus: true,
            onClick: () => {
              setPerguntaExcluir(false);
              void enviar("excluir");
            },
            children: "Excluir"
          }
        )
      ] }) : leitura ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { variante: "primario", onClick: aoFechar, children: "Fechar" }) : /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        chave !== "" && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            className: "tw:mr-auto",
            disabled: enviando,
            onClick: () => setPerguntaExcluir(true),
            children: "Excluir faixa"
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Botao, { onClick: aoFechar, children: "Fechar" }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Botao,
          {
            variante: "primario",
            disabled: !dados || enviando,
            onClick: () => void enviar("gravar"),
            children: enviando ? "Gravando…" : "Gravar"
          }
        )
      ] }),
      children: faixa.isError ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: mensagemDe(faixa.error) }) : !dados ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Carregando, {}) : /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-col tw:gap-3", children: [
        geral !== "" && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { tom: "erro", children: geral }),
        leitura && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Aviso, { children: "O vendedor consulta as faixas de pagamento, mas não altera." }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:grid tw:grid-cols-2 tw:gap-3", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Campo,
            {
              nome: "minimo",
              rotulo: "Valor mínimo",
              obrigatorio: true,
              erro: erros["minimo"],
              children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                Entrada,
                {
                  numero: true,
                  formato: VALOR,
                  disabled: leitura,
                  defaultValue: dados.minimo,
                  placeholder: "0,00",
                  onChange: (evento) => setValores((atual) => ({
                    ...atual,
                    minimo: evento.target.value
                  }))
                }
              )
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Campo,
            {
              nome: "maximo",
              rotulo: "Valor máximo",
              obrigatorio: true,
              erro: erros["maximo"],
              children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                Entrada,
                {
                  numero: true,
                  formato: VALOR,
                  disabled: leitura,
                  defaultValue: dados.maximo,
                  placeholder: "0,00",
                  onChange: (evento) => setValores((atual) => ({
                    ...atual,
                    maximo: evento.target.value
                  }))
                }
              )
            }
          )
        ] }),
        !leitura && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:items-end tw:gap-2", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Campo,
            {
              nome: "nova",
              rotulo: "Nova condição",
              erro: erros["nova"],
              className: "tw:flex-1",
              children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                Entrada,
                {
                  placeholder: "Prazos em dias: 28/35/42 ou 28 35 42",
                  onChange: (evento) => setNova(evento.target.value),
                  onKeyDown: (evento) => {
                    if (evento.key === "Enter") {
                      evento.preventDefault();
                      incluir();
                    }
                  },
                  id: "fx-condicao-nova"
                }
              )
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Botao,
            {
              className: erros["nova"] ? "tw:mb-5" : void 0,
              onClick: incluir,
              children: "Incluir"
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Campo,
          {
            nome: "condicoes",
            rotulo: "Condições (" + condicoes.length + ")",
            erro: erros["condicoes"],
            children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "tw:flex tw:h-60 tw:flex-col", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              Grade,
              {
                rotulo: "Condições da faixa",
                colunas,
                linhas: condicoes.map((condicao, indice) => ({
                  chave: String(indice),
                  celulas: [
                    String(indice + 1),
                    condicao,
                    String(condicao.split("/").length),
                    prazoMedio(condicao) + " dias"
                  ]
                })),
                total: condicoes.length,
                marcadas: leitura ? void 0 : marcadas,
                aoMarcar: leitura ? void 0 : (chaves, marcar) => setMarcadas((atual) => {
                  const proxima = new Set(atual);
                  for (const item of chaves) {
                    if (marcar) proxima.add(item);
                    else proxima.delete(item);
                  }
                  return proxima;
                }),
                vazio: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  Vazio,
                  {
                    titulo: "Nenhuma condição.",
                    texto: leitura ? "" : "Digite os prazos acima e clique em Incluir."
                  }
                )
              }
            ) })
          }
        ),
        !leitura && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "tw:flex tw:flex-wrap tw:items-center tw:gap-2", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Botao,
            {
              disabled: !umaMarcada || posicaoMarcada <= 0,
              motivo: "Marque uma condição para subir.",
              onClick: () => mover(-1),
              children: "Subir"
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Botao,
            {
              disabled: !umaMarcada || posicaoMarcada >= condicoes.length - 1,
              motivo: "Marque uma condição para descer.",
              onClick: () => mover(1),
              children: "Descer"
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            Botao,
            {
              disabled: marcadas.size === 0,
              motivo: "Marque as condições para remover.",
              onClick: () => {
                setCondicoes(
                  (atual) => atual.filter((_, i) => !marcadas.has(String(i)))
                );
                setMarcadas(/* @__PURE__ */ new Set());
              },
              children: marcadas.size > 1 ? "Remover " + marcadas.size + " condições" : "Remover"
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "tw:ms-auto tw:text-cromado-rotulo tw:text-muted", children: "A ordem é a da lista no orçamento." })
        ] })
      ] }, carregada)
    }
  );
}
export {
  condicaoNormalizada,
  JanelaDaFaixa as default
};
