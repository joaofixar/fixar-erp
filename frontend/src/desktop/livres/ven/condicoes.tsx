// A faixa de condição de pagamento na janela livre (docs/adr/0019, 0021): os valores da faixa e
// as condições numa grade, uma por linha, no lugar do texto livre separado por " - ". Incluir
// aceita "28/35/42", "28 35 42" ou "28,35,42"; Enter na célula Prazos altera a condição; as
// marcadas saem com Remover. O servidor grava o mesmo texto de antes em fx_faixa_pagamento.
import { useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { Aviso } from "../../componentes/Aviso";
import { Carregando } from "../../componentes/Carregando";
import { Botao } from "../../componentes/Botao";
import { Campo, Entrada } from "../../componentes/Campo";
import { Grade, type ColunaDaGrade } from "../../componentes/Grade";
import { Janela } from "../../componentes/Janela";
import { Vazio } from "../../componentes/Vazio";
import { mascaraDeValor } from "../../mascaras";
import { GUARDADO, mensagemDe } from "../../tela/contrato";
import type { PropsDaJanelaLivre } from "../registro";

const Faixa = z.object({
  id: z.string(),
  minimo: z.string(),
  maximo: z.string(),
  condicoes: z.array(z.string()),
  // O vendedor (C007_Flag_Vendedor V) consulta a faixa e não altera; o servidor também recusa.
  somenteLeitura: z.optional(z.boolean()),
});

const VALOR = mascaraDeValor(2);

/** "28 35 42", "28,35,42" e "28/35/42" viram "28/35/42". Vazio ou fora do formato: null. */
export function condicaoNormalizada(texto: string): string | null {
  const partes = texto
    .trim()
    .split(/[\s,;/]+/)
    .filter(Boolean);
  if (partes.length === 0 || partes.some((parte) => !/^\d+$/.test(parte)))
    return null;
  const prazos = partes.map(Number);
  if (
    prazos.some(
      (prazo, indice) => indice > 0 && prazo <= (prazos[indice - 1] ?? 0),
    )
  )
    return null;
  return prazos.join("/");
}

const FORMATO = "Prazos em dias, crescentes: 28 ou 28/35/42.";

function prazoMedio(condicao: string): string {
  const prazos = condicao.split("/").map(Number);
  return String(
    Math.round(prazos.reduce((soma, prazo) => soma + prazo, 0) / prazos.length),
  );
}

const COLUNAS: ColunaDaGrade[] = [
  { id: "ordem", rotulo: "#", alinhar: "direita", estreita: true },
  { id: "prazos", rotulo: "Prazos (dias)" },
  { id: "parcelas", rotulo: "Parcelas", alinhar: "direita", estreita: true },
  { id: "medio", rotulo: "Prazo médio", alinhar: "direita", estreita: true },
];

function EditorDaCondicao({
  valor,
  aoGravar,
  sair,
}: {
  valor: string;
  aoGravar: (texto: string) => void;
  sair: () => void;
}) {
  const feito = React.useRef(false);
  const gravar = (texto: string) => {
    if (feito.current) return;
    feito.current = true;
    if (texto.trim() !== valor) aoGravar(texto);
    sair();
  };
  return (
    <Entrada
      defaultValue={valor}
      aria-label="Prazos da condição"
      onKeyDown={(evento) => {
        if (evento.key === "Enter" || evento.key === "Tab") {
          if (evento.key === "Enter") evento.preventDefault();
          gravar(evento.currentTarget.value);
        }
        if (evento.key === "Escape") feito.current = true;
      }}
      onBlur={(evento) => gravar(evento.target.value)}
    />
  );
}

export default function JanelaDaFaixa({
  fonte,
  chave,
  aoFechar,
}: PropsDaJanelaLivre) {
  const guardado = useQueryClient();
  const faixa = useQuery({
    queryKey: [fonte.id, "faixa", chave],
    queryFn: () => {
      if (!fonte.consultar)
        throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar("faixa", { id: chave }, Faixa);
    },
  });
  const dados = faixa.data;
  const leitura = dados?.somenteLeitura === true;
  const [valores, setValores] = React.useState({ minimo: "", maximo: "" });
  const [condicoes, setCondicoes] = React.useState<string[]>([]);
  const [carregada, setCarregada] = React.useState("");
  if (dados && carregada !== dados.id + ":" + faixa.dataUpdatedAt) {
    setCarregada(dados.id + ":" + faixa.dataUpdatedAt);
    setValores({ minimo: dados.minimo, maximo: dados.maximo });
    setCondicoes(dados.condicoes);
  }
  const [nova, setNova] = React.useState("");
  const [marcadas, setMarcadas] = React.useState<ReadonlySet<string>>(
    new Set(),
  );
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [geral, setGeral] = React.useState("");
  const [enviando, setEnviando] = React.useState(false);
  const [perguntaExcluir, setPerguntaExcluir] = React.useState(false);

  const suja =
    dados !== undefined &&
    (valores.minimo !== dados.minimo ||
      valores.maximo !== dados.maximo ||
      condicoes.join("\n") !== dados.condicoes.join("\n"));

  function incluir() {
    const condicao = condicaoNormalizada(nova);
    if (condicao === null) {
      setErros((atual) => ({
        ...atual,
        nova: nova.trim() === "" ? "Digite os prazos da condição." : FORMATO,
      }));
      return;
    }
    if (condicoes.includes(condicao)) {
      setErros((atual) => ({
        ...atual,
        nova: "A condição " + condicao + " já está na faixa.",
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

  function trocar(indice: number, texto: string) {
    const condicao = condicaoNormalizada(texto);
    if (condicao === null) {
      setErros((atual) => ({ ...atual, condicoes: FORMATO }));
      return;
    }
    if (condicoes.some((atual, i) => i !== indice && atual === condicao)) {
      setErros((atual) => ({
        ...atual,
        condicoes: "A condição " + condicao + " já está na faixa.",
      }));
      return;
    }
    setCondicoes((atual) =>
      atual.map((item, i) => (i === indice ? condicao : item)),
    );
    setErros(({ condicoes: _condicoes, ...resto }) => resto);
  }

  function mover(passo: -1 | 1) {
    const indices = condicoes
      .map((_, i) => i)
      .filter((i) => marcadas.has(String(i)));
    if (indices.length !== 1) return;
    const de = indices[0] ?? 0;
    const para = de + passo;
    if (para < 0 || para >= condicoes.length) return;
    const lista = [...condicoes];
    [lista[de], lista[para]] = [lista[para] ?? "", lista[de] ?? ""];
    setCondicoes(lista);
    setMarcadas(new Set([String(para)]));
  }

  async function enviar(nome: "gravar" | "excluir") {
    if (!fonte.comando) {
      setGeral("A tela não sabe gravar.");
      return;
    }
    setEnviando(true);
    try {
      const resultado = await fonte.comando(
        nome,
        chave,
        nome === "gravar"
          ? {
              minimo: valores.minimo,
              maximo: valores.maximo,
              condicoes: condicoes.join("\n"),
            }
          : {},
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
  const colunas = COLUNAS.map((coluna) =>
    coluna.id === "prazos" && !leitura
      ? {
          ...coluna,
          editor: ((linha, sair) => (
            <EditorDaCondicao
              valor={condicoes[Number(linha.chave)] ?? ""}
              aoGravar={(texto) => trocar(Number(linha.chave), texto)}
              sair={sair}
            />
          )) satisfies ColunaDaGrade["editor"],
        }
      : coluna,
  );

  return (
    <Janela
      aberta
      titulo={chave === "" ? "Nova faixa de pagamento" : "Faixa de pagamento"}
      largura={560}
      suja={suja}
      aoFechar={aoFechar}
      rodape={
        perguntaExcluir ? (
          <>
            <span className="tw:mr-auto tw:font-medium tw:text-atencao">
              Excluir esta faixa e as condições dela?
            </span>
            <Botao onClick={() => setPerguntaExcluir(false)}>Não</Botao>
            <Botao
              variante="perigo"
              autoFocus
              onClick={() => {
                setPerguntaExcluir(false);
                void enviar("excluir");
              }}
            >
              Excluir
            </Botao>
          </>
        ) : leitura ? (
          <Botao variante="primario" onClick={aoFechar}>
            Fechar
          </Botao>
        ) : (
          <>
            {chave !== "" && (
              <Botao
                className="tw:mr-auto"
                disabled={enviando}
                onClick={() => setPerguntaExcluir(true)}
              >
                Excluir faixa
              </Botao>
            )}
            <Botao onClick={aoFechar}>Fechar</Botao>
            <Botao
              variante="primario"
              disabled={!dados || enviando}
              onClick={() => void enviar("gravar")}
            >
              {enviando ? "Gravando…" : "Gravar"}
            </Botao>
          </>
        )
      }
    >
      {faixa.isError ? (
        <Aviso tom="erro">{mensagemDe(faixa.error)}</Aviso>
      ) : !dados ? (
        <Carregando />
      ) : (
        <div key={carregada} className="tw:flex tw:flex-col tw:gap-3">
          {geral !== "" && <Aviso tom="erro">{geral}</Aviso>}
          {leitura && (
            <Aviso>
              O vendedor consulta as faixas de pagamento, mas não altera.
            </Aviso>
          )}
          <div className="tw:grid tw:grid-cols-2 tw:gap-3">
            <Campo
              nome="minimo"
              rotulo="Valor mínimo"
              obrigatorio
              erro={erros["minimo"]}
            >
              <Entrada
                numero
                formato={VALOR}
                disabled={leitura}
                defaultValue={dados.minimo}
                placeholder="0,00"
                onChange={(evento) =>
                  setValores((atual) => ({
                    ...atual,
                    minimo: evento.target.value,
                  }))
                }
              />
            </Campo>
            <Campo
              nome="maximo"
              rotulo="Valor máximo"
              obrigatorio
              erro={erros["maximo"]}
            >
              <Entrada
                numero
                formato={VALOR}
                disabled={leitura}
                defaultValue={dados.maximo}
                placeholder="0,00"
                onChange={(evento) =>
                  setValores((atual) => ({
                    ...atual,
                    maximo: evento.target.value,
                  }))
                }
              />
            </Campo>
          </div>
          {!leitura && (
            <div className="tw:flex tw:items-end tw:gap-2">
              <Campo
                nome="nova"
                rotulo="Nova condição"
                erro={erros["nova"]}
                className="tw:flex-1"
              >
                <Entrada
                  placeholder="Prazos em dias: 28/35/42 ou 28 35 42"
                  onChange={(evento) => setNova(evento.target.value)}
                  onKeyDown={(evento) => {
                    if (evento.key === "Enter") {
                      evento.preventDefault();
                      incluir();
                    }
                  }}
                  id="fx-condicao-nova"
                />
              </Campo>
              <Botao
                className={erros["nova"] ? "tw:mb-5" : undefined}
                onClick={incluir}
              >
                Incluir
              </Botao>
            </div>
          )}
          <Campo
            nome="condicoes"
            rotulo={"Condições (" + condicoes.length + ")"}
            erro={erros["condicoes"]}
          >
            <div className="tw:flex tw:h-60 tw:flex-col">
              <Grade
                rotulo="Condições da faixa"
                colunas={colunas}
                linhas={condicoes.map((condicao, indice) => ({
                  chave: String(indice),
                  celulas: [
                    String(indice + 1),
                    condicao,
                    String(condicao.split("/").length),
                    prazoMedio(condicao) + " dias",
                  ],
                }))}
                total={condicoes.length}
                marcadas={leitura ? undefined : marcadas}
                aoMarcar={
                  leitura
                    ? undefined
                    : (chaves, marcar) =>
                        setMarcadas((atual) => {
                          const proxima = new Set(atual);
                          for (const item of chaves) {
                            if (marcar) proxima.add(item);
                            else proxima.delete(item);
                          }
                          return proxima;
                        })
                }
                vazio={
                  <Vazio
                    titulo="Nenhuma condição."
                    texto={
                      leitura
                        ? ""
                        : "Digite os prazos acima e clique em Incluir."
                    }
                  />
                }
              />
            </div>
          </Campo>
          {!leitura && (
            <div className="tw:flex tw:flex-wrap tw:items-center tw:gap-2">
              <Botao
                disabled={!umaMarcada || posicaoMarcada <= 0}
                motivo="Marque uma condição para subir."
                onClick={() => mover(-1)}
              >
                Subir
              </Botao>
              <Botao
                disabled={!umaMarcada || posicaoMarcada >= condicoes.length - 1}
                motivo="Marque uma condição para descer."
                onClick={() => mover(1)}
              >
                Descer
              </Botao>
              <Botao
                disabled={marcadas.size === 0}
                motivo="Marque as condições para remover."
                onClick={() => {
                  setCondicoes((atual) =>
                    atual.filter((_, i) => !marcadas.has(String(i))),
                  );
                  setMarcadas(new Set());
                }}
              >
                {marcadas.size > 1
                  ? "Remover " + marcadas.size + " condições"
                  : "Remover"}
              </Botao>
              <span className="tw:ms-auto tw:text-cromado-rotulo tw:text-muted">
                A ordem é a da lista no orçamento.
              </span>
            </div>
          )}
        </div>
      )}
    </Janela>
  );
}
