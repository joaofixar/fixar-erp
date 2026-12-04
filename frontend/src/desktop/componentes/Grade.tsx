// A grade de dados do desktop. Cabeça fixa, linha na altura do passo de densidade, número
// à direita com as casas alinhadas. O teclado é o do grade-primitivo.
import { createParts } from "@ui-sdk/react/primitive";
import * as React from "react";
import { cx } from "../classes";
import { grade } from "./grade-primitivo";

const {
  Root: Raiz,
  Linha,
  Titulo,
  Celula,
} = createParts(grade, {
  root: "table",
  linha: "tr",
  titulo: "th",
  celula: "td",
});

export type Alinhamento = "esquerda" | "centro" | "direita";

export type ColunaDaGrade = {
  id: string;
  rotulo: string;
  alinhar?: Alinhamento;
  // Coluna estreita, do tamanho do conteúdo: id, código, situação.
  estreita?: boolean;
};

export type LinhaDaGrade = { chave: string; celulas: string[] };

export type ControleDaGrade = {
  // Leva o foco para a célula ativa, ou para a primeira.
  focar: () => void;
};

type Props = {
  rotulo: string;
  colunas: ColunaDaGrade[];
  linhas: LinhaDaGrade[];
  // Total de registros da consulta e posição da primeira linha nela, para o leitor de tela.
  total?: number;
  primeira?: number;
  // Linhas que Page Up e Page Down andam.
  salto?: number;
  ocupada?: boolean;
  aoAbrir?: (linha: LinhaDaGrade) => void;
  // O que aparece no lugar das linhas quando não há nenhuma.
  vazio?: React.ReactNode;
  controle?: React.Ref<ControleDaGrade>;
};

const ALINHAR: Record<Alinhamento, string> = {
  esquerda: "tw:text-left",
  centro: "tw:text-center",
  direita: "tw:text-right tw:tabular-nums",
};

export function Grade({ rotulo, colunas, linhas, total, primeira = 0, salto = 10, ocupada, aoAbrir, vazio, controle }: Props) {
  const prefixo = React.useId();
  const rolagem = React.useRef<HTMLDivElement>(null);

  React.useImperativeHandle(controle, () => ({
    focar() {
      const celulas = rolagem.current?.querySelectorAll<HTMLElement>('[data-slot="grade-celula"]');
      if (!celulas?.length) return;
      const ativa = Array.from(celulas).find((celula) => celula.tabIndex === 0);
      (ativa ?? celulas[0])?.focus();
    },
  }));

  return (
    <div
      ref={rolagem}
      aria-busy={ocupada || undefined}
      className="tw:min-h-0 tw:flex-1 tw:overflow-auto tw:rounded-lg tw:border tw:border-line tw:bg-paper"
    >
      <Raiz
        linhas={linhas.length}
        colunas={colunas.length}
        porPagina={salto}
        onAbrir={(indice) => {
          const linha = linhas[indice];
          if (linha) aoAbrir?.(linha);
        }}
        aria-label={rotulo}
        aria-rowcount={total === undefined ? undefined : total + 1}
        className={cx("tw:w-full tw:text-passo", ocupada && "tw:opacity-60")}
      >
        <thead>
          <Linha id={prefixo + "titulos"} aria-rowindex={1}>
            {colunas.map((coluna) => (
              <Titulo
                key={coluna.id}
                id={prefixo + "t:" + coluna.id}
                className={cx(
                  "tw:sticky tw:top-0 tw:z-1 tw:border-b tw:border-line tw:bg-header tw:p-(--fx-cabeca) tw:font-semibold tw:whitespace-nowrap tw:text-muted",
                  ALINHAR[coluna.alinhar ?? "esquerda"],
                  coluna.estreita && "tw:w-px",
                )}
              >
                {coluna.rotulo}
              </Titulo>
            ))}
          </Linha>
        </thead>
        <tbody>
          {linhas.map((linha, indice) => (
            <Linha
              key={linha.chave}
              id={prefixo + "l:" + linha.chave}
              aria-rowindex={primeira + indice + 2}
              className="tw:group"
            >
              {colunas.map((coluna, posicao) => (
                <Celula
                  key={coluna.id}
                  id={prefixo + "c:" + linha.chave + ":" + posicao}
                  row={indice}
                  col={posicao}
                  className={cx(
                    "tw:border-b tw:border-grid-line tw:p-(--fx-celula) tw:outline-none tw:group-hover:bg-hover",
                    "tw:focus-visible:bg-selected-cell tw:focus-visible:shadow-celula",
                    ALINHAR[coluna.alinhar ?? "esquerda"],
                    coluna.estreita && "tw:whitespace-nowrap",
                  )}
                >
                  {linha.celulas[posicao] ?? ""}
                </Celula>
              ))}
            </Linha>
          ))}
        </tbody>
      </Raiz>
      {linhas.length === 0 && !ocupada && vazio}
    </div>
  );
}
