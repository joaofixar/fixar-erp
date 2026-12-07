// A grade de dados do desktop. Cabeça fixa, linha na altura do passo de densidade, número
// à direita com as casas alinhadas. O teclado é o do grade-primitivo. Com aoMarcar, a
// primeira coluna marca linhas: Espaço na célula ou clique na caixa.
import { createParts } from "@ui-sdk/react/primitive";
import * as React from "react";
import { createPortal } from "react-dom";
import { cx } from "../classes";
import { Icone } from "../icones";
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

// O que sai do título, na lista do servidor. A grade desenhada na mão não traz isto.
export type AcoesDaColuna = {
  ordenavel: boolean;
  ordenada?: "asc" | "desc";
  aoOrdenar: () => void;
  // false: esta é a última visível, e esconder não aparece.
  podeEsconder: boolean;
  aoEsconder: () => void;
  escondidas: { id: string; rotulo: string }[];
  aoMostrar: (id: string) => void;
  podeMoverEsquerda: boolean;
  podeMoverDireita: boolean;
  aoMover: (direcao: "esquerda" | "direita") => void;
  aoRestaurar: () => void;
};

export type ColunaDaGrade = {
  id: string;
  rotulo: string;
  alinhar?: Alinhamento;
  // Coluna estreita, do tamanho do conteúdo: id, código, situação.
  estreita?: boolean;
  // A soma da coluna, no rodapé. Acompanha a coluna quando ela move ou some.
  total?: string;
  acoes?: AcoesDaColuna;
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
  // As chaves marcadas, e quem as muda: marcar=true marca, false desmarca.
  marcadas?: ReadonlySet<string>;
  aoMarcar?: (chaves: string[], marcar: boolean) => void;
  // O que aparece no lugar das linhas quando não há nenhuma.
  vazio?: React.ReactNode;
  controle?: React.Ref<ControleDaGrade>;
};

const ALINHAR: Record<Alinhamento, string> = {
  esquerda: "tw:text-left",
  centro: "tw:text-center",
  direita: "tw:text-right tw:tabular-nums",
};

// A caixa de marcar não é parada do Tab: na grade quem marca é o Espaço na célula.
function Caixa({ marcada, parcial = false, rotulo, aoMudar }: { marcada: boolean; parcial?: boolean; rotulo: string; aoMudar: () => void }) {
  const caixa = React.useRef<HTMLInputElement>(null);
  React.useEffect(() => {
    if (caixa.current) caixa.current.indeterminate = parcial;
  }, [parcial]);
  return (
    <input
      ref={caixa}
      type="checkbox"
      tabIndex={-1}
      aria-label={rotulo}
      checked={marcada}
      onChange={aoMudar}
      className="tw:block tw:size-3.5 tw:cursor-pointer tw:accent-accent"
    />
  );
}

function ItemDoMenu({ rotulo, motivo, aoAtivar }: { rotulo: string; motivo?: string; aoAtivar: () => void }) {
  return (
    <button
      type="button"
      role="menuitem"
      aria-disabled={motivo ? true : undefined}
      aria-label={motivo ? rotulo + ". " + motivo : undefined}
      title={motivo}
      onClick={() => {
        if (!motivo) aoAtivar();
      }}
      className="tw:block tw:w-full tw:rounded-sm tw:px-2 tw:py-1 tw:text-left tw:text-passo tw:whitespace-nowrap tw:text-ink tw:outline-none tw:hover:bg-hover tw:focus-visible:bg-hover tw:aria-disabled:opacity-55"
    >
      <span className="tw:block">{rotulo}</span>
      {motivo && <span className="tw:block tw:text-cromado-rotulo tw:text-muted">{motivo}</span>}
    </button>
  );
}

// O título é um controle: ativar ordena, e do mesmo título saem esconder, mostrar, mover e restaurar.
function TituloDaColuna({ coluna }: { coluna: ColunaDaGrade }) {
  const acoes = coluna.acoes;
  const menu = React.useRef<HTMLButtonElement>(null);
  const painel = React.useRef<HTMLDivElement>(null);
  const [aberto, setAberto] = React.useState(false);
  const [lugar, setLugar] = React.useState({ top: 0, left: 0 });

  function abrirMenu() {
    const caixa = menu.current?.getBoundingClientRect();
    if (!caixa) return;
    setLugar({ top: caixa.bottom + 4, left: caixa.left });
    setAberto(true);
  }

  function fechar(devolverFoco = true) {
    setAberto(false);
    if (devolverFoco) menu.current?.focus();
  }

  // O menu abre ao lado do botão e, se não couber, encosta na borda da janela.
  React.useLayoutEffect(() => {
    if (!aberto || !painel.current) return;
    const caixa = painel.current.getBoundingClientRect();
    const margem = 8;
    if (caixa.left < margem - 1) setLugar((antes) => ({ ...antes, left: antes.left + margem - caixa.left }));
    else if (caixa.right > window.innerWidth - margem + 1) {
      setLugar((antes) => ({ ...antes, left: antes.left - (caixa.right - (window.innerWidth - margem)) }));
    }
  }, [aberto, lugar.left, lugar.top]);

  React.useEffect(() => {
    if (!aberto) return;
    painel.current?.querySelector<HTMLButtonElement>("[role='menuitem']")?.focus();
    function teclado(evento: KeyboardEvent) {
      if (!painel.current) return;
      const botoes = [...painel.current.querySelectorAll<HTMLButtonElement>("[role='menuitem']")];
      const indice = botoes.indexOf(document.activeElement as HTMLButtonElement);
      if (evento.key === "Escape") {
        evento.preventDefault();
        evento.stopPropagation();
        fechar();
        return;
      }
      if (evento.key !== "ArrowDown" && evento.key !== "ArrowUp" && evento.key !== "Home" && evento.key !== "End") return;
      evento.preventDefault();
      evento.stopPropagation();
      if (evento.key === "Home") botoes[0]?.focus();
      else if (evento.key === "End") botoes[botoes.length - 1]?.focus();
      else {
        const passo = evento.key === "ArrowDown" ? 1 : -1;
        botoes[(indice + passo + botoes.length) % botoes.length]?.focus();
      }
    }
    function fora(evento: MouseEvent) {
      const alvo = evento.target as Node;
      if (!painel.current?.contains(alvo) && !menu.current?.contains(alvo)) fechar(false);
    }
    document.addEventListener("keydown", teclado, true);
    document.addEventListener("mousedown", fora);
    return () => {
      document.removeEventListener("keydown", teclado, true);
      document.removeEventListener("mousedown", fora);
    };
  }, [aberto]);

  if (!acoes) return coluna.rotulo;

  const itens: { rotulo: string; motivo?: string; aoAtivar: () => void }[] = [];
  itens.push(
    acoes.podeEsconder
      ? { rotulo: "Esconder", aoAtivar: acoes.aoEsconder }
      : { rotulo: "Esconder", motivo: "A grade precisa de ao menos uma coluna visível.", aoAtivar: () => {} },
  );
  if (acoes.escondidas.length === 0) {
    itens.push({ rotulo: "Mostrar coluna", motivo: "Nenhuma coluna escondida.", aoAtivar: () => {} });
  } else {
    for (const escondida of acoes.escondidas) {
      itens.push({ rotulo: "Mostrar " + escondida.rotulo, aoAtivar: () => acoes.aoMostrar(escondida.id) });
    }
  }
  itens.push(
    acoes.podeMoverEsquerda
      ? { rotulo: "Mover para a esquerda", aoAtivar: () => acoes.aoMover("esquerda") }
      : { rotulo: "Mover para a esquerda", motivo: "Esta é a primeira coluna.", aoAtivar: () => {} },
  );
  itens.push(
    acoes.podeMoverDireita
      ? { rotulo: "Mover para a direita", aoAtivar: () => acoes.aoMover("direita") }
      : { rotulo: "Mover para a direita", motivo: "Esta é a última coluna.", aoAtivar: () => {} },
  );
  itens.push({ rotulo: "Restaurar", aoAtivar: acoes.aoRestaurar });

  return (
    <div className={cx("tw:relative tw:flex tw:items-center tw:gap-0.5", coluna.alinhar === "direita" && "tw:justify-end")}>
      <button
        type="button"
        onClick={() => {
          if (acoes.ordenavel) acoes.aoOrdenar();
        }}
        onKeyDown={(evento) => {
          if (evento.key === "ArrowDown") {
            evento.preventDefault();
            abrirMenu();
          }
        }}
        className="tw:rounded-sm tw:font-semibold tw:outline-none tw:focus-visible:shadow-foco"
      >
        {coluna.rotulo}
        {acoes.ordenada === "asc" && <span aria-hidden="true"> ↑</span>}
        {acoes.ordenada === "desc" && <span aria-hidden="true"> ↓</span>}
      </button>
      <button
        ref={menu}
        type="button"
        tabIndex={-1}
        aria-label="Ações"
        aria-haspopup="menu"
        aria-expanded={aberto}
        onClick={() => (aberto ? fechar(false) : abrirMenu())}
        className="tw:grid tw:place-items-center tw:rounded-sm tw:p-0.5 tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:shadow-foco"
      >
        <Icone nome="seta" />
      </button>
      {aberto &&
        createPortal(
          <div
            ref={painel}
            role="menu"
            aria-label={"Ações da coluna " + coluna.rotulo}
            style={{ top: lugar.top, left: lugar.left }}
            className="tw:fixed tw:z-30 tw:w-max tw:min-w-44 tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-left tw:font-normal tw:shadow-flutuante"
          >
            {itens.map((item) => (
              <ItemDoMenu
                key={item.rotulo}
                rotulo={item.rotulo}
                motivo={item.motivo}
                aoAtivar={() => {
                  item.aoAtivar();
                  fechar();
                }}
              />
            ))}
          </div>,
          document.body,
        )}
    </div>
  );
}

export function Grade({
  rotulo,
  colunas,
  linhas,
  total,
  primeira = 0,
  salto = 10,
  ocupada,
  aoAbrir,
  marcadas,
  aoMarcar,
  vazio,
  controle,
}: Props) {
  const prefixo = React.useId();
  const rolagem = React.useRef<HTMLDivElement>(null);
  const marca = aoMarcar !== undefined;
  const temTotal = colunas.some((coluna) => coluna.total !== undefined);
  const quantas = marca ? linhas.filter((linha) => marcadas?.has(linha.chave)).length : 0;
  const todas = linhas.length > 0 && quantas === linhas.length;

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
        onMarcar={
          marca
            ? (indice: number) => {
                const linha = linhas[indice];
                if (linha) aoMarcar([linha.chave], !marcadas?.has(linha.chave));
              }
            : undefined
        }
        aria-label={rotulo}
        aria-multiselectable={marca || undefined}
        aria-rowcount={total === undefined ? undefined : total + 1}
        className={cx("tw:w-full tw:text-passo", ocupada && "tw:opacity-60")}
      >
        <thead>
          <Linha id={prefixo + "titulos"} aria-rowindex={1}>
            {marca && (
              <th className="tw:sticky tw:top-0 tw:z-1 tw:w-px tw:border-b tw:border-line tw:bg-header tw:p-(--fx-cabeca)">
                <Caixa
                  marcada={todas}
                  parcial={quantas > 0 && !todas}
                  rotulo="Marcar as linhas da página"
                  aoMudar={() => aoMarcar(linhas.map((linha) => linha.chave), !todas)}
                />
              </th>
            )}
            {colunas.map((coluna) => (
              <Titulo
                key={coluna.id}
                id={prefixo + "t:" + coluna.id}
                aria-sort={
                  coluna.acoes?.ordenada === "asc"
                    ? "ascending"
                    : coluna.acoes?.ordenada === "desc"
                      ? "descending"
                      : coluna.acoes?.ordenavel
                        ? "none"
                        : undefined
                }
                className={cx(
                  "tw:sticky tw:top-0 tw:z-1 tw:border-b tw:border-line tw:bg-header tw:p-(--fx-cabeca) tw:font-semibold tw:whitespace-nowrap tw:text-muted",
                  ALINHAR[coluna.alinhar ?? "esquerda"],
                  coluna.estreita && "tw:w-px",
                )}
              >
                <TituloDaColuna coluna={coluna} />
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
              aria-selected={marca ? marcadas?.has(linha.chave) === true : undefined}
              className="tw:group tw:aria-selected:bg-accent-soft"
            >
              {marca && (
                <td className="tw:w-px tw:border-b tw:border-grid-line tw:p-(--fx-celula) tw:group-hover:bg-hover">
                  <Caixa
                    marcada={marcadas?.has(linha.chave) === true}
                    rotulo={"Marcar a linha " + (linha.celulas[0] ?? linha.chave)}
                    aoMudar={() => aoMarcar([linha.chave], !marcadas?.has(linha.chave))}
                  />
                </td>
              )}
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
        {temTotal && (
          <tfoot>
            <tr>
              {marca && <td className="tw:sticky tw:bottom-0 tw:border-t tw:border-line tw:bg-header tw:p-(--fx-celula)" />}
              {colunas.map((coluna) => (
                <td
                  key={coluna.id}
                  className={cx(
                    "tw:sticky tw:bottom-0 tw:border-t tw:border-line tw:bg-header tw:p-(--fx-celula) tw:font-medium tw:whitespace-nowrap",
                    ALINHAR[coluna.alinhar ?? "esquerda"],
                  )}
                >
                  {coluna.total ?? ""}
                </td>
              ))}
            </tr>
          </tfoot>
        )}
      </Raiz>
      {linhas.length === 0 && !ocupada && vazio}
    </div>
  );
}
