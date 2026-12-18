// A grade de dados do desktop. Cabeça fixa, linha na altura do passo de densidade, número
// à direita com as casas alinhadas. O teclado é o do grade-primitivo. Com aoMarcar, a
// primeira coluna marca linhas: Espaço na célula ou clique na caixa. Com aoSoltar, o
// rótulo arrasta: o ponteiro anda, a marca aparece no intervalo e soltar reordena.
// A coluna congelada é desenhada na esquerda e não rola; a de marcar fica à esquerda dela.
// A coluna com editor edita a célula no lugar: Esc e Tab saem, e o foco volta para a célula.
// A coluna com marcacao desenha a célula S/N como caixa: clique ou Espaço nela chamam aoMarcar.
import { Button } from "@ui-sdk/react/button";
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
// Uma coluna do painel, na ordem do arranjo. A que a tela declara oculta não chega aqui.
type ColunaDoPainel = { id: string; rotulo: string; visivel: boolean };

export type AcoesDaColuna = {
  ordenavel: boolean;
  ordenada?: "asc" | "desc";
  aoOrdenar: () => void;
  // false: esta é a última visível. Esconder fica indisponível e diz o motivo.
  podeEsconder: boolean;
  aoEsconder: () => void;
  colunas: ColunaDoPainel[];
  aoAlternar: (id: string, visivel: boolean) => void;
  podeMoverEsquerda: boolean;
  podeMoverDireita: boolean;
  aoMover: (direcao: "esquerda" | "direita") => void;
  aoCongelar: () => void;
  aoDescongelar: () => void;
  aoRestaurar: () => void;
  // As linhas em grupos pelo valor desta coluna. Sem isto, a coluna não agrupa e diz o motivo.
  aoAgrupar?: () => void;
  agrupada?: boolean;
  // Pixels, ou null para devolver o tamanho da tela. Quem grava é a lista.
  aoAjustarLargura: (pixels: number | null) => void;
};

export type ColunaDaGrade = {
  id: string;
  rotulo: string;
  alinhar?: Alinhamento;
  // Coluna estreita, do tamanho do conteúdo: id, código, situação.
  estreita?: boolean;
  // Largura que a pessoa ajustou, em pixels. Sem ela, a coluna segue o tamanho da tela.
  largura?: number;
  // Desenhada na esquerda, parada na rolagem horizontal. A ordem gravada não muda.
  congelada?: boolean;
  // A soma da coluna, no rodapé. Acompanha a coluna quando ela move ou some.
  total?: string;
  acoes?: AcoesDaColuna;
  // O controle que edita a célula da linha. Quem o desenha grava e chama sair.
  editor?: (linha: LinhaDaGrade, sair: () => void) => React.ReactNode;
  // A célula vira etiqueta com o tom do texto (o status). Texto sem tom fica como está.
  tons?: Readonly<Record<string, TomDaEtiqueta>>;
  // Coluna de valor: zero e negativo saem em cinza, para o que tem valor saltar aos olhos.
  apagarZero?: boolean;
  // Coluna de data (dd/mm/aaaa) que vence: a data que já passou sai em vermelho.
  vence?: boolean;
  // Os números no começo de cada item da célula ("12 - Imprimir - 50.00, 13 - …") viram link
  // que abre aquele registro. O clique no link não abre a linha.
  aoAbrirNumero?: (numero: string) => void;
  // A célula é uma caixa: "S" marcada. pendentes: as linhas gravando, com o valor pedido.
  marcacao?: {
    aoMarcar: (chave: string, marcar: boolean) => void;
    pendentes: ReadonlyMap<string, boolean>;
  };
  // A caixa da linha de filtro, embaixo do título (ADR 0059). aplicado: o título ganha o ponto.
  filtro?: { caixa: React.ReactNode; aplicado: boolean };
};

// apagada: a linha esmaecida (o registro cancelado).
export type LinhaDaGrade = {
  chave: string;
  celulas: string[];
  apagada?: boolean;
};

export type TomDaEtiqueta =
  | "sucesso"
  | "perigo"
  | "atencao"
  | "info"
  | "neutro"
  | "apagado"
  // O que está acontecendo agora (a nota indo para a Sefaz): a bolinha gira e a lista se
  // atualiza sozinha enquanto houver um.
  | "andamento";

// A etiqueta de status da grade: fundo suave do tom e a bolinha cheia, sobre os tokens.
const TONS_DA_ETIQUETA: Record<
  TomDaEtiqueta,
  { fundo: string; ponto: string }
> = {
  sucesso: {
    fundo: "tw:bg-success-soft tw:text-success",
    ponto: "tw:bg-success",
  },
  perigo: { fundo: "tw:bg-danger-soft tw:text-danger", ponto: "tw:bg-danger" },
  atencao: {
    fundo: "tw:bg-atencao/12 tw:text-atencao",
    ponto: "tw:bg-atencao",
  },
  info: { fundo: "tw:bg-accent-soft tw:text-accent", ponto: "tw:bg-accent" },
  neutro: { fundo: "tw:bg-hover tw:text-ink", ponto: "tw:bg-muted" },
  apagado: {
    fundo: "tw:bg-hover tw:text-muted tw:line-through",
    ponto: "tw:bg-line-strong",
  },
  andamento: {
    fundo: "tw:bg-accent-soft tw:text-accent",
    ponto: "tw:bg-accent",
  },
};

/** A classe da bolinha do tom (a mesma da etiqueta), para quem desenha o tom fora da grade. */
export function pontoDoTom(tom: TomDaEtiqueta): string {
  return TONS_DA_ETIQUETA[tom].ponto;
}

export function tomDoTexto(
  tons: Readonly<Record<string, TomDaEtiqueta>> | undefined,
  texto: string,
): TomDaEtiqueta | null {
  if (!tons) return null;
  const chave = texto.trim().toLocaleLowerCase("pt-BR");
  // "Negado - sem margem": o status vem antes do traço, com o detalhe depois.
  return tons[chave] ?? tons[chave.split(" - ")[0] ?? ""] ?? null;
}

// O número como a grade mostra (1.234,56, -5, 0,00). null: não é número.
function numeroDaCelula(texto: string): number | null {
  const limpo = texto.trim().replace(/\./g, "").replace(",", ".");
  if (!/^-?\d+(\.\d+)?$/.test(limpo)) return null;
  return Number(limpo);
}

// A data dd/mm/aaaa (ou aaaa-mm-dd) já passou: antes de hoje, pelo relógio de quem olha.
export function dataVencida(texto: string, hoje = new Date()): boolean {
  const br = /^(\d{2})\/(\d{2})\/(\d{4})/.exec(texto.trim());
  const iso = /^(\d{4})-(\d{2})-(\d{2})/.exec(texto.trim());
  const [ano, mes, dia] = br
    ? [br[3], br[2], br[1]]
    : iso
      ? [iso[1], iso[2], iso[3]]
      : [];
  if (!ano || !mes || !dia) return false;
  const data = new Date(Number(ano), Number(mes) - 1, Number(dia));
  const inicioDeHoje = new Date(
    hoje.getFullYear(),
    hoje.getMonth(),
    hoje.getDate(),
  );
  return data.getTime() < inicioDeHoje.getTime();
}

// Os itens da célula com o número de cada um em link (a coluna Pedidos do orçamento).
function ComNumerosEmLink({
  texto,
  aoAbrir,
}: {
  texto: string;
  aoAbrir: (numero: string) => void;
}) {
  const itens = texto.split(", ");
  return (
    <>
      {itens.map((item, indice) => {
        const achado = /^(\d+)(.*)$/s.exec(item);
        return (
          <React.Fragment key={indice}>
            {indice > 0 && ", "}
            {achado?.[1] ? (
              <>
                <Button
                  data-fx-abre={achado[1]}
                  className="tw:cursor-pointer tw:font-medium tw:text-accent tw:underline-offset-2 tw:hover:underline"
                  onClick={(evento) => {
                    evento.stopPropagation();
                    aoAbrir(achado[1] ?? "");
                  }}
                  onKeyDown={(evento) => evento.stopPropagation()}
                >
                  {achado[1]}
                </Button>
                {achado[2]}
              </>
            ) : (
              item
            )}
          </React.Fragment>
        );
      })}
    </>
  );
}

export function EtiquetaDeStatus({
  tom,
  children,
}: {
  tom: TomDaEtiqueta;
  children: React.ReactNode;
}) {
  const cores = TONS_DA_ETIQUETA[tom];
  return (
    <span
      className={cx(
        "tw:inline-flex tw:items-center tw:gap-1.5 tw:rounded-full tw:px-2 tw:py-px tw:font-medium tw:whitespace-nowrap",
        cores.fundo,
      )}
    >
      {tom === "andamento" ? (
        <Icone
          nome="carregando"
          className="tw:animate-spin tw:motion-reduce:animate-none"
        />
      ) : (
        <span
          aria-hidden
          className={cx("tw:size-1.5 tw:shrink-0 tw:rounded-full", cores.ponto)}
        />
      )}
      {children}
    </span>
  );
}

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
  // As linhas pintadas num verde suave (o item confirmado do orçamento). O rótulo diz o porquê.
  destacadas?: ReadonlySet<string>;
  // O que aparece no lugar das linhas quando não há nenhuma.
  vazio?: React.ReactNode;
  controle?: React.Ref<ControleDaGrade>;
  // Soltar o título no índice visível. Sem isto, o rótulo não arrasta.
  aoSoltar?: (id: string, indice: number) => void;
  // O foco entrou numa célula desta linha (a bancada liga o inspetor a ela, ADR 0049).
  aoFocarLinha?: (linha: LinhaDaGrade) => void;
  // A linha que o inspetor mostra: fica marcada mesmo com o foco fora da grade.
  focada?: string;
  // A linha de filtro embaixo dos títulos (ADR 0059): cada coluna desenha a caixa dela.
  linhaDeFiltro?: boolean;
  // O id da coluna que agrupa. As linhas chegam ordenadas por ela: um grupo é cada sequência
  // de valor igual, com uma linha de título que conta as linhas e soma as colunas de total.
  agrupar?: string;
};

const ALINHAR: Record<Alinhamento, string> = {
  esquerda: "tw:text-left",
  centro: "tw:text-center",
  direita: "tw:text-right tw:tabular-nums",
};

// A caixa de marcar não é parada do Tab: na grade quem marca é o Espaço na célula.
function Caixa({
  marcada,
  parcial = false,
  ocupada = false,
  rotulo,
  aoMudar,
}: {
  marcada: boolean;
  parcial?: boolean;
  ocupada?: boolean;
  rotulo: string;
  aoMudar: () => void;
}) {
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
      disabled={ocupada}
      aria-busy={ocupada || undefined}
      onChange={aoMudar}
      className="tw:block tw:size-3.5 tw:cursor-pointer tw:accent-accent"
    />
  );
}

const PASSO_DO_ARRASTE = 4;
// O passo de Estreitar e Alargar. Fixo, em pixels, independente da densidade.
const PASSO_DA_LARGURA = 16;
const MOTIVO_ULTIMA = "A grade precisa de ao menos uma coluna visível.";
const MOTIVO_MINIMO = "A coluna já está no tamanho do rótulo e dos ícones.";

type MarcaDaQueda = { left: number; top: number; height: number };

// O índice visível em que a coluna cai, e a marca no intervalo. Meio da coluna: passou, conta.
// O intervalo da própria coluna não move. A coluna de marcar não entra nesta conta.
function quedaNoPonto(
  rolagem: HTMLElement,
  id: string,
  x: number,
): { indice: number; marca: MarcaDaQueda } | null {
  const caixas = [
    ...rolagem.querySelectorAll<HTMLElement>("[data-fx-coluna]"),
  ].flatMap((th) => {
    if (th.hasAttribute("data-fx-congelada")) return [];
    const coluna = th.dataset.fxColuna;
    return coluna ? [{ id: coluna, caixa: th.getBoundingClientRect() }] : [];
  });
  const origem = caixas.findIndex((item) => item.id === id);
  const primeira = caixas[0];
  if (origem < 0 || !primeira) return null;
  let bruto = 0;
  for (const item of caixas) {
    if (x > item.caixa.left + item.caixa.width / 2) bruto += 1;
    else break;
  }
  const indice = bruto > origem ? bruto - 1 : bruto;
  if (indice === origem) return null;
  const referencia =
    bruto < caixas.length
      ? caixas[bruto]?.caixa.left
      : caixas[caixas.length - 1]?.caixa.right;
  if (referencia === undefined) return null;
  const topo = primeira.caixa.top;
  return {
    indice,
    marca: {
      left: referencia,
      top: topo,
      height: Math.max(
        rolagem.getBoundingClientRect().bottom - topo,
        primeira.caixa.height,
      ),
    },
  };
}
const MOTIVO_ESQUERDA = "Esta é a primeira coluna.";
const MOTIVO_DIREITA = "Esta é a última coluna.";
const MOTIVO_CONGELADA = "A coluna congelada está à esquerda.";
const MOTIVO_AGRUPAR = "Agrupa só a coluna que ordena.";

function estiloDaLargura(
  px: number | undefined,
): React.CSSProperties | undefined {
  if (!px) return undefined;
  return { width: px, minWidth: px, maxWidth: px };
}

function estiloDaColuna(
  px: number | undefined,
  esquerda: number | undefined,
): React.CSSProperties | undefined {
  const largura = estiloDaLargura(px);
  if (esquerda === undefined) return largura;
  return { ...largura, left: esquerda };
}

// O mínimo é a caixa que cabe o rótulo inteiro e os ícones, com o respiro da célula.
function minimoDoCabecalho(th: HTMLElement): number {
  const rotulo = th.querySelector<HTMLElement>("[data-fx-rotulo]");
  const icones = th.querySelector<HTMLElement>("[data-fx-icones]");
  if (!rotulo || !icones) return 1;
  const faixa = document.createRange();
  faixa.selectNodeContents(rotulo);
  const texto = faixa.getBoundingClientRect().width;
  const estilo = getComputedStyle(th);
  const padding =
    parseFloat(estilo.paddingLeft) + parseFloat(estilo.paddingRight);
  const borda =
    parseFloat(estilo.borderLeftWidth) + parseFloat(estilo.borderRightWidth);
  const miolo = rotulo.parentElement;
  const intervalo = miolo ? parseFloat(getComputedStyle(miolo).columnGap) : 0;
  return Math.ceil(
    texto +
      icones.getBoundingClientRect().width +
      padding +
      borda +
      (Number.isNaN(intervalo) ? 0 : intervalo),
  );
}

// A borda direita. Arrastar muda a largura na hora; soltar grava. O duplo clique devolve
// o tamanho da tela. O clique parado não mexe.
function BordaDaColuna({
  aoMudar,
  aoSoltar,
}: {
  aoMudar: (px: number) => void;
  aoSoltar: (px: number | null) => void;
}) {
  const arrastou = React.useRef(false);
  const inicio = React.useRef<{ x: number; esquerda: number } | null>(null);
  const largura = React.useRef(0);
  return (
    <div
      role="separator"
      aria-orientation="vertical"
      aria-label="Largura"
      onPointerDown={(evento) => {
        if (evento.button !== 0) return;
        const th = evento.currentTarget.closest("th");
        if (!th) return;
        evento.preventDefault();
        evento.stopPropagation();
        const caixa = th.getBoundingClientRect();
        inicio.current = { x: evento.clientX, esquerda: caixa.left };
        largura.current = Math.round(caixa.width);
        arrastou.current = false;
        evento.currentTarget.setPointerCapture(evento.pointerId);
      }}
      onPointerMove={(evento) => {
        const ponto = inicio.current;
        if (!ponto) return;
        if (
          !arrastou.current &&
          Math.abs(evento.clientX - ponto.x) < PASSO_DO_ARRASTE
        )
          return;
        arrastou.current = true;
        const th = evento.currentTarget.closest("th");
        const minimo = th ? minimoDoCabecalho(th) : 1;
        const proxima = Math.max(
          minimo,
          Math.round(evento.clientX - ponto.esquerda),
        );
        largura.current = proxima;
        aoMudar(proxima);
      }}
      onPointerUp={() => {
        const foi = arrastou.current;
        const px = largura.current;
        inicio.current = null;
        arrastou.current = false;
        if (foi) aoSoltar(px);
      }}
      onDoubleClick={(evento) => {
        evento.preventDefault();
        evento.stopPropagation();
        inicio.current = null;
        arrastou.current = false;
        aoSoltar(null);
      }}
      className="tw:absolute tw:inset-y-0 tw:right-0 tw:z-2 tw:w-2 tw:cursor-col-resize tw:touch-none"
    >
      <span
        aria-hidden="true"
        className="tw:absolute tw:inset-y-0 tw:right-0 tw:w-px tw:bg-line"
      />
    </div>
  );
}

// O item tem a altura do campo, como a opção da Escolha. O realce é o do desktop.
function ItemDoMenu({
  rotulo,
  motivo,
  aoAtivar,
}: {
  rotulo: string;
  motivo?: string;
  aoAtivar: () => void;
}) {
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
      className={cx(
        "tw:flex tw:w-full tw:flex-col tw:justify-center tw:rounded-sm tw:px-2 tw:text-left tw:whitespace-nowrap tw:text-ink tw:outline-none",
        "tw:hover:bg-accent-soft tw:focus-visible:bg-accent-soft",
        // Indisponível: o rótulo apagado e o motivo legível, sem realce ao passar.
        "tw:aria-disabled:text-muted tw:aria-disabled:hover:bg-transparent",
        motivo ? "tw:min-h-campo tw:py-1" : "tw:h-campo",
      )}
    >
      <span className="tw:block">{rotulo}</span>
      {motivo && (
        <span className="tw:block tw:text-cromado-rotulo tw:text-muted">
          {motivo}
        </span>
      )}
    </button>
  );
}

function CaixaDaColuna({
  coluna,
  ultima,
  aoAlternar,
}: {
  coluna: ColunaDoPainel;
  ultima: boolean;
  aoAlternar: (id: string, visivel: boolean) => void;
}) {
  const motivo = ultima ? MOTIVO_ULTIMA : undefined;
  return (
    <label className="tw:flex tw:min-h-campo tw:cursor-pointer tw:items-center tw:gap-2 tw:rounded-sm tw:px-2 tw:text-ink tw:hover:bg-accent-soft">
      <input
        type="checkbox"
        checked={coluna.visivel}
        aria-disabled={motivo ? true : undefined}
        aria-label={motivo ? coluna.rotulo + ". " + motivo : coluna.rotulo}
        title={motivo}
        onClick={(evento) => {
          if (motivo) evento.preventDefault();
        }}
        onKeyDown={(evento) => {
          if (motivo && (evento.key === " " || evento.key === "Enter"))
            evento.preventDefault();
        }}
        onChange={() => {
          if (!motivo) aoAlternar(coluna.id, !coluna.visivel);
        }}
        className="tw:size-3.5 tw:accent-accent"
      />
      <span>
        <span className="tw:block">{coluna.rotulo}</span>
        {motivo && (
          <span className="tw:block tw:text-cromado-rotulo tw:text-muted">
            {motivo}
          </span>
        )}
      </span>
    </label>
  );
}

type ArrasteDoTitulo = {
  aoMover: (id: string, x: number) => void;
  aoSoltar: (id: string) => void;
  aoCancelar: () => void;
};

// O título é um controle: ativar ordena. O menu cola na borda direita; a ordenação, quando
// existe, fica imediatamente à esquerda dele. Colunas abre o painel de caixas.
// O arraste começa quando o ponteiro anda a partir do rótulo. O clique parado ordena.
// O botão do menu não arrasta.
function TituloDaColuna({
  coluna,
  arraste,
}: {
  coluna: ColunaDaGrade;
  arraste?: ArrasteDoTitulo;
}) {
  const acoes = coluna.acoes;
  const raiz = React.useRef<HTMLDivElement>(null);
  const menu = React.useRef<HTMLButtonElement>(null);
  const painel = React.useRef<HTMLDivElement>(null);
  const inicio = React.useRef<{ x: number; y: number } | null>(null);
  const arrastou = React.useRef(false);
  const [modo, setModo] = React.useState<"menu" | "colunas" | null>(null);
  const [noMinimo, setNoMinimo] = React.useState(false);
  const [lugar, setLugar] = React.useState({ top: 0, left: 0 });

  function cabecalho(): HTMLElement | null {
    return raiz.current?.closest("th") ?? null;
  }

  function ajustar(delta: number) {
    const th = cabecalho();
    if (!th || !acoes) return;
    const desenhada = Math.round(th.getBoundingClientRect().width);
    const minimo = minimoDoCabecalho(th);
    const proxima =
      delta < 0 ? Math.max(minimo, desenhada + delta) : desenhada + delta;
    if (proxima === desenhada) return;
    acoes.aoAjustarLargura(proxima);
  }

  function abrirMenu() {
    const caixa = menu.current?.getBoundingClientRect();
    const th = cabecalho();
    if (!caixa || !th) return;
    const desenhada = Math.round(th.getBoundingClientRect().width);
    setNoMinimo(desenhada <= minimoDoCabecalho(th));
    setLugar({ top: caixa.bottom + 4, left: caixa.left });
    setModo("menu");
  }

  function fechar(devolverFoco = true) {
    setModo(null);
    if (devolverFoco) menu.current?.focus();
  }

  // O popup abre ao lado do botão e, se não couber, encosta na borda da janela.
  React.useLayoutEffect(() => {
    if (!modo || !painel.current) return;
    const caixa = painel.current.getBoundingClientRect();
    const margem = 8;
    if (caixa.left < margem - 1)
      setLugar((antes) => ({
        ...antes,
        left: antes.left + margem - caixa.left,
      }));
    else if (caixa.right > window.innerWidth - margem + 1) {
      setLugar((antes) => ({
        ...antes,
        left: antes.left - (caixa.right - (window.innerWidth - margem)),
      }));
    }
  }, [modo, lugar.left, lugar.top]);

  React.useEffect(() => {
    if (!modo) return;
    const seletor =
      modo === "menu" ? "[role='menuitem']" : "input[type='checkbox']";
    painel.current?.querySelector<HTMLElement>(seletor)?.focus();
    function teclado(evento: KeyboardEvent) {
      if (!painel.current) return;
      if (evento.key === "Escape") {
        evento.preventDefault();
        evento.stopPropagation();
        fechar();
        return;
      }
      if (
        evento.key !== "ArrowDown" &&
        evento.key !== "ArrowUp" &&
        evento.key !== "Home" &&
        evento.key !== "End"
      )
        return;
      evento.preventDefault();
      evento.stopPropagation();
      const itens = [...painel.current.querySelectorAll<HTMLElement>(seletor)];
      const indice = itens.indexOf(document.activeElement as HTMLElement);
      if (evento.key === "Home") itens[0]?.focus();
      else if (evento.key === "End") itens[itens.length - 1]?.focus();
      else {
        const passo = evento.key === "ArrowDown" ? 1 : -1;
        itens[(indice + passo + itens.length) % itens.length]?.focus();
      }
    }
    function fora(evento: MouseEvent) {
      const alvo = evento.target as Node;
      if (!painel.current?.contains(alvo) && !menu.current?.contains(alvo))
        fechar(false);
    }
    document.addEventListener("keydown", teclado, true);
    document.addEventListener("mousedown", fora);
    return () => {
      document.removeEventListener("keydown", teclado, true);
      document.removeEventListener("mousedown", fora);
    };
  }, [modo]);

  if (!acoes) return coluna.rotulo;

  const alinhamento = coluna.alinhar ?? "esquerda";
  const visiveis = acoes.colunas.filter((item) => item.visivel).length;
  const itens: {
    rotulo: string;
    motivo?: string;
    fecha?: boolean;
    aoAtivar: () => void;
  }[] = [];
  itens.push(
    acoes.podeEsconder
      ? { rotulo: "Esconder", aoAtivar: acoes.aoEsconder }
      : { rotulo: "Esconder", motivo: MOTIVO_ULTIMA, aoAtivar: () => {} },
  );
  itens.push(
    noMinimo
      ? { rotulo: "Estreitar", motivo: MOTIVO_MINIMO, aoAtivar: () => {} }
      : { rotulo: "Estreitar", aoAtivar: () => ajustar(-PASSO_DA_LARGURA) },
  );
  itens.push({ rotulo: "Alargar", aoAtivar: () => ajustar(PASSO_DA_LARGURA) });
  itens.push(
    coluna.congelada
      ? { rotulo: "Descongelar", aoAtivar: acoes.aoDescongelar }
      : { rotulo: "Congelar", aoAtivar: acoes.aoCongelar },
  );
  itens.push(
    acoes.podeMoverEsquerda && !coluna.congelada
      ? {
          rotulo: "Mover para a esquerda",
          aoAtivar: () => acoes.aoMover("esquerda"),
        }
      : {
          rotulo: "Mover para a esquerda",
          motivo: coluna.congelada ? MOTIVO_CONGELADA : MOTIVO_ESQUERDA,
          aoAtivar: () => {},
        },
  );
  itens.push(
    acoes.podeMoverDireita && !coluna.congelada
      ? {
          rotulo: "Mover para a direita",
          aoAtivar: () => acoes.aoMover("direita"),
        }
      : {
          rotulo: "Mover para a direita",
          motivo: coluna.congelada ? MOTIVO_CONGELADA : MOTIVO_DIREITA,
          aoAtivar: () => {},
        },
  );
  // Abre o terceiro grupo (índice 6), junto de Colunas e Restaurar: muda a grade toda.
  itens.push(
    acoes.agrupada
      ? { rotulo: "Desagrupar", aoAtivar: () => acoes.aoAgrupar?.() }
      : acoes.aoAgrupar
        ? { rotulo: "Agrupar", aoAtivar: acoes.aoAgrupar }
        : { rotulo: "Agrupar", motivo: MOTIVO_AGRUPAR, aoAtivar: () => {} },
  );
  itens.push({
    rotulo: "Colunas",
    fecha: false,
    aoAtivar: () => setModo("colunas"),
  });
  itens.push({ rotulo: "Restaurar", aoAtivar: acoes.aoRestaurar });

  return (
    <div
      ref={raiz}
      className="tw:flex tw:w-full tw:min-w-0 tw:items-center tw:gap-1"
    >
      <button
        type="button"
        data-fx-rotulo=""
        onClick={() => {
          if (arrastou.current) {
            arrastou.current = false;
            return;
          }
          if (acoes.ordenavel) acoes.aoOrdenar();
        }}
        onPointerDown={(evento) => {
          if (evento.button !== 0) return;
          inicio.current = { x: evento.clientX, y: evento.clientY };
          arrastou.current = false;
          evento.currentTarget.setPointerCapture(evento.pointerId);
        }}
        onPointerMove={(evento) => {
          const ponto = inicio.current;
          if (!ponto) return;
          if (
            !arrastou.current &&
            Math.hypot(evento.clientX - ponto.x, evento.clientY - ponto.y) <
              PASSO_DO_ARRASTE
          )
            return;
          arrastou.current = true;
          arraste?.aoMover(coluna.id, evento.clientX);
        }}
        onPointerUp={(evento) => {
          if (!inicio.current) return;
          inicio.current = null;
          if (arrastou.current) arraste?.aoSoltar(coluna.id);
          if (evento.currentTarget.hasPointerCapture(evento.pointerId))
            evento.currentTarget.releasePointerCapture(evento.pointerId);
        }}
        onPointerCancel={() => {
          const foi = arrastou.current;
          inicio.current = null;
          arrastou.current = false;
          if (foi) arraste?.aoCancelar();
        }}
        onKeyDown={(evento) => {
          if (evento.key === "ArrowDown") {
            evento.preventDefault();
            abrirMenu();
          }
        }}
        className={cx(
          "tw:min-w-0 tw:flex-1 tw:truncate tw:rounded-sm tw:font-semibold tw:outline-none tw:focus-visible:shadow-foco",
          alinhamento === "direita" && "tw:text-right",
          alinhamento === "centro" && "tw:text-center",
          alinhamento === "esquerda" && "tw:text-left",
        )}
      >
        {coluna.rotulo}
      </button>
      <span
        data-fx-icones=""
        className="tw:flex tw:shrink-0 tw:items-center tw:gap-0.5"
      >
        {acoes.ordenada === "asc" && (
          <Icone
            nome="crescente"
            rotulo="Ordem crescente"
            className="tw:text-muted"
          />
        )}
        {acoes.ordenada === "desc" && (
          <Icone
            nome="decrescente"
            rotulo="Ordem decrescente"
            className="tw:text-muted"
          />
        )}
        <button
          ref={menu}
          type="button"
          tabIndex={-1}
          aria-label="Ações"
          aria-haspopup="menu"
          aria-expanded={modo !== null}
          onClick={() => (modo ? fechar(false) : abrirMenu())}
          className="tw:grid tw:place-items-center tw:rounded-sm tw:p-0.5 tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:shadow-foco"
        >
          <Icone nome="seta" />
        </button>
      </span>
      {modo &&
        // A janela do shell começa em z-index 9999. O menu nasce no body, por cima dela.
        createPortal(
          <div
            ref={painel}
            // No body o menu fica fora da raiz do desktop: sem isto, o botão pega o estilo da
            // página do Hardness (borda, fundo cinza) em vez do reset dos tokens (desktop.css).
            data-fx-react=""
            role={modo === "menu" ? "menu" : "group"}
            aria-label={
              modo === "menu" ? "Ações da coluna " + coluna.rotulo : "Colunas"
            }
            style={{ top: lugar.top, left: lugar.left }}
            className="tw:fixed tw:z-100000 tw:max-h-[70vh] tw:w-max tw:min-w-44 tw:overflow-auto tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-left tw:text-passo tw:font-normal tw:text-ink tw:shadow-flutuante"
          >
            {modo === "menu"
              ? itens.map((item, indice) => (
                  <React.Fragment key={item.rotulo}>
                    {/* Três grupos: largura (Esconder, Estreitar, Alargar), lugar (Congelar e
                        mover) e a grade toda (Colunas, Restaurar). */}
                    {(indice === 3 || indice === 6) && (
                      <div
                        role="separator"
                        className="tw:mx-1 tw:my-1 tw:h-px tw:bg-line"
                      />
                    )}
                    <ItemDoMenu
                      rotulo={item.rotulo}
                      motivo={item.motivo}
                      aoAtivar={() => {
                        item.aoAtivar();
                        if (item.fecha !== false) fechar();
                      }}
                    />
                  </React.Fragment>
                ))
              : acoes.colunas.map((item) => (
                  <CaixaDaColuna
                    key={item.id}
                    coluna={item}
                    ultima={item.visivel && visiveis <= 1}
                    aoAlternar={acoes.aoAlternar}
                  />
                ))}
          </div>,
          document.body,
        )}
    </div>
  );
}

// Toma o foco ao abrir e guarda as teclas e o ponteiro para si: a grade não anda nem abre a
// linha enquanto a célula edita. O portal da escolha também passa por aqui (árvore do React).
function EditorDaCelula({
  sair,
  children,
}: {
  sair: () => void;
  children: (sair: () => void) => React.ReactNode;
}) {
  const caixa = React.useRef<HTMLDivElement>(null);
  React.useEffect(() => {
    caixa.current
      ?.querySelector<HTMLElement>(
        "input, textarea, [data-slot='select-trigger']",
      )
      ?.focus();
  }, []);
  const parar = (evento: React.SyntheticEvent) => evento.stopPropagation();
  return (
    <div
      ref={caixa}
      onPointerDown={parar}
      onClick={parar}
      onDoubleClick={parar}
      onKeyDown={(evento) => {
        evento.stopPropagation();
        if (evento.key === "Escape" || evento.key === "Tab") {
          evento.preventDefault();
          sair();
        }
      }}
    >
      {children(sair)}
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
  destacadas,
  vazio,
  controle,
  aoSoltar,
  aoFocarLinha,
  focada,
  linhaDeFiltro = false,
  agrupar,
}: Props) {
  const prefixo = React.useId();
  const rolagem = React.useRef<HTMLDivElement>(null);
  const queda = React.useRef<{ id: string; indice: number } | null>(null);
  const [risca, setRisca] = React.useState<MarcaDaQueda | null>(null);
  const [aoVivo, setAoVivo] = React.useState<{
    id: string;
    largura: number;
  } | null>(null);
  const [editando, setEditando] = React.useState<{
    chave: string;
    coluna: string;
  } | null>(null);
  function larguraDe(coluna: ColunaDaGrade): number | undefined {
    if (aoVivo?.id === coluna.id) return aoVivo.largura;
    return coluna.largura;
  }
  const arraste = React.useMemo<ArrasteDoTitulo | undefined>(() => {
    if (!aoSoltar) return undefined;
    return {
      aoMover(id, x) {
        const achada = rolagem.current
          ? quedaNoPonto(rolagem.current, id, x)
          : null;
        queda.current = achada ? { id, indice: achada.indice } : null;
        setRisca(achada?.marca ?? null);
      },
      aoSoltar(id) {
        const destino = queda.current;
        queda.current = null;
        setRisca(null);
        if (destino && destino.id === id) aoSoltar(id, destino.indice);
      },
      aoCancelar() {
        queda.current = null;
        setRisca(null);
      },
    };
  }, [aoSoltar]);
  // A linha de filtro também fica presa no alto, logo abaixo dos títulos.
  const linhaDosTitulos = React.useRef<HTMLTableRowElement>(null);
  const [alturaDosTitulos, setAlturaDosTitulos] = React.useState(0);
  React.useLayoutEffect(() => {
    const linha = linhaDosTitulos.current;
    if (!linhaDeFiltro || !linha) return;
    const medir = () => setAlturaDosTitulos(linha.getBoundingClientRect().height);
    medir();
    const observador = new ResizeObserver(medir);
    observador.observe(linha);
    return () => observador.disconnect();
  }, [linhaDeFiltro]);
  const temLargura = colunas.some((coluna) => larguraDe(coluna) !== undefined);
  const temCongelada = colunas.some((coluna) => coluna.congelada);
  const [marcaPx, setMarcaPx] = React.useState(0);
  React.useLayoutEffect(() => {
    if (!temCongelada) {
      setMarcaPx((atual) => (atual === 0 ? atual : 0));
      return;
    }
    const th = rolagem.current?.querySelector<HTMLElement>("[data-fx-marca]");
    const px = th ? Math.round(th.getBoundingClientRect().width) : 0;
    setMarcaPx((atual) => (atual === px ? atual : px));
  });
  // Sem coluna sobrando para absorver o espaço, a tabela acompanha as larguras.
  // Com sobra, ela continua na largura da grade e a coluna ajustada não estica.
  const sobra = colunas.some(
    (coluna) => larguraDe(coluna) === undefined && !coluna.estreita,
  );
  const marca = aoMarcar !== undefined;
  const temTotal = colunas.some((coluna) => coluna.total !== undefined);
  const quantas = marca
    ? linhas.filter((linha) => marcadas?.has(linha.chave)).length
    : 0;
  const todas = linhas.length > 0 && quantas === linhas.length;
  const grupos = React.useMemo(() => gruposDasLinhas(linhas, colunas, agrupar), [linhas, colunas, agrupar]);
  // A chave repetida (um JOIN que duplica a linha no servidor) deixava no DOM uma linha órfã,
  // que o React não removia e que não abria. A repetida ganha um sufixo.
  const chaves = React.useMemo(() => {
    const vistas = new Map<string, number>();
    return linhas.map((linha) => {
      const vezes = vistas.get(linha.chave) ?? 0;
      vistas.set(linha.chave, vezes + 1);
      return vezes === 0 ? linha.chave : linha.chave + "#" + vezes;
    });
  }, [linhas]);

  React.useImperativeHandle(controle, () => ({
    focar() {
      const celulas = rolagem.current?.querySelectorAll<HTMLElement>(
        '[data-slot="grade-celula"]',
      );
      if (!celulas?.length) return;
      const ativa = Array.from(celulas).find((celula) => celula.tabIndex === 0);
      (ativa ?? celulas[0])?.focus();
    },
  }));

  return (
    <div
      ref={rolagem}
      aria-busy={ocupada || undefined}
      // Grade plana do modelo F (ADR 0052): de ponta a ponta, sem cartão, com linhas verticais.
      className="tw:min-h-0 tw:min-w-0 tw:flex-1 tw:overflow-auto tw:border-0 tw:border-y tw:border-solid tw:border-line tw:bg-paper"
    >
      <Raiz
        linhas={linhas.length}
        colunas={colunas.length}
        porPagina={salto}
        focaNoClique={aoFocarLinha !== undefined}
        onAbrir={(indice) => {
          const linha = linhas[indice];
          if (linha) aoAbrir?.(linha);
        }}
        onMarcarCelula={(indice, posicao) => {
          const coluna = colunas[posicao];
          const linha = linhas[indice];
          if (!coluna?.marcacao || !linha) return false;
          if (!coluna.marcacao.pendentes.has(linha.chave))
            coluna.marcacao.aoMarcar(
              linha.chave,
              linha.celulas[posicao] !== "S",
            );
          return true;
        }}
        onMarcar={
          marca
            ? (indice: number) => {
                const linha = linhas[indice];
                if (linha) aoMarcar([linha.chave], !marcadas?.has(linha.chave));
              }
            : undefined
        }
        editavel={(posicao: number) => colunas[posicao]?.editor !== undefined}
        onEditar={(indice: number, posicao: number) => {
          const linha = linhas[indice];
          const coluna = colunas[posicao];
          if (linha && coluna)
            setEditando({ chave: linha.chave, coluna: coluna.id });
        }}
        aria-label={rotulo}
        aria-multiselectable={marca || undefined}
        aria-rowcount={total === undefined ? undefined : total + 1}
        className={cx(
          temLargura && !sobra ? "tw:w-max" : "tw:w-full",
          "tw:text-passo",
          ocupada && "tw:opacity-60",
        )}
      >
        <thead>
          <Linha ref={linhaDosTitulos} id={prefixo + "titulos"} aria-rowindex={1}>
            {marca && (
              <th
                data-fx-marca={temCongelada ? "" : undefined}
                className={cx(
                  "tw:sticky tw:top-0 tw:w-px tw:border-b tw:border-r tw:border-line tw:bg-header tw:p-(--fx-cabeca)",
                  temCongelada ? "tw:left-0 tw:z-4" : "tw:z-1",
                )}
              >
                <Caixa
                  marcada={todas}
                  parcial={quantas > 0 && !todas}
                  rotulo="Marcar as linhas da página"
                  aoMudar={() =>
                    aoMarcar(
                      linhas.map((linha) => linha.chave),
                      !todas,
                    )
                  }
                />
              </th>
            )}
            {colunas.map((coluna) => {
              const px = larguraDe(coluna);
              return (
                <Titulo
                  key={coluna.id}
                  id={prefixo + "t:" + coluna.id}
                  data-fx-coluna={coluna.id}
                  data-fx-congelada={coluna.congelada ? "" : undefined}
                  aria-sort={
                    coluna.acoes?.ordenada === "asc"
                      ? "ascending"
                      : coluna.acoes?.ordenada === "desc"
                        ? "descending"
                        : coluna.acoes?.ordenavel
                          ? "none"
                          : undefined
                  }
                  style={estiloDaColuna(
                    px,
                    coluna.congelada ? marcaPx : undefined,
                  )}
                  className={cx(
                    "tw:sticky tw:top-0 tw:border-b tw:border-r tw:border-line tw:last:border-r-0 tw:bg-header tw:p-(--fx-cabeca) tw:font-semibold tw:whitespace-nowrap tw:text-ink",
                    temCongelada
                      ? coluna.congelada
                        ? "tw:z-3 tw:border-r tw:border-line"
                        : "tw:z-2"
                      : "tw:z-1",
                    ALINHAR[coluna.alinhar ?? "esquerda"],
                    coluna.acoes && "tw:relative",
                    coluna.filtro?.aplicado && "tw:text-accent!",
                    coluna.estreita && px === undefined && "tw:w-px",
                    temLargura &&
                      px === undefined &&
                      !coluna.estreita &&
                      "tw:w-full",
                  )}
                >
                  {coluna.filtro?.aplicado && (
                    <span aria-hidden data-fx-filtrada="" className="tw:pointer-events-none tw:absolute tw:top-1 tw:right-1 tw:size-1.5 tw:rounded-full tw:bg-accent" />
                  )}
                  <TituloDaColuna
                    coluna={coluna}
                    arraste={
                      coluna.acoes && !coluna.congelada ? arraste : undefined
                    }
                  />
                  {coluna.acoes && (
                    <BordaDaColuna
                      aoMudar={(largura) =>
                        setAoVivo({ id: coluna.id, largura })
                      }
                      aoSoltar={(largura) => {
                        setAoVivo(null);
                        coluna.acoes?.aoAjustarLargura(largura);
                      }}
                    />
                  )}
                </Titulo>
              );
            })}
          </Linha>
          {linhaDeFiltro && (
            // Fora do percurso das setas: as caixas são do filtro, não células da grade.
            <tr data-fx-linha-de-filtro="" aria-label="Filtro por coluna">
              {marca && (
                <td
                  style={{ top: alturaDosTitulos }}
                  className={cx("tw:sticky tw:border-b tw:border-r tw:border-line tw:bg-paper", temCongelada ? "tw:left-0 tw:z-4" : "tw:z-1")}
                />
              )}
              {colunas.map((coluna) => (
                <td
                  key={coluna.id}
                  data-fx-filtro-da-coluna={coluna.id}
                  style={{ ...estiloDaColuna(larguraDe(coluna), coluna.congelada ? marcaPx : undefined), top: alturaDosTitulos }}
                  className={cx(
                    "tw:sticky tw:border-b tw:border-r tw:border-line tw:last:border-r-0 tw:bg-paper tw:p-0.5",
                    temCongelada ? (coluna.congelada ? "tw:z-3" : "tw:z-2") : "tw:z-1",
                  )}
                  onKeyDown={(evento) => evento.stopPropagation()}
                  onPointerDown={(evento) => evento.stopPropagation()}
                >
                  {coluna.filtro?.caixa}
                </td>
              ))}
            </tr>
          )}
        </thead>
        <tbody
          onFocus={
            aoFocarLinha
              ? (evento) => {
                  const indice = Number((evento.target as HTMLElement).closest("[data-fx-linha]")?.getAttribute("data-fx-linha"));
                  const linha = Number.isInteger(indice) ? linhas[indice] : undefined;
                  if (linha) aoFocarLinha(linha);
                }
              : undefined
          }
        >
          {linhas.map((linha, indice) => (
            <React.Fragment key={chaves[indice]}>
              {grupos.get(indice) && (
                <LinhaDoGrupo grupo={grupos.get(indice)!} colunas={colunas} marca={marca} />
              )}
              <Linha
                id={prefixo + "l:" + chaves[indice]}
                aria-rowindex={primeira + indice + 2}
                aria-selected={
                  marca ? marcadas?.has(linha.chave) === true : undefined
                }
                data-fx-destaque={destacadas?.has(linha.chave) ? "" : undefined}
                data-fx-apagada={linha.apagada ? "" : undefined}
                data-fx-linha={indice}
                data-fx-focada={focada !== undefined && focada === linha.chave ? "" : undefined}
                className={cx(
                  "tw:group tw:aria-selected:bg-accent-soft",
                  focada !== undefined && focada === linha.chave && "tw:bg-selecao",
                  destacadas?.has(linha.chave) && "tw:bg-success/15",
                  linha.apagada && "tw:text-muted",
                  // A linha que abre ao clicar mostra a mão, inclusive sobre o texto.
                  aoAbrir && "tw:cursor-pointer",
                )}
              >
                {marca && (
                  <td
                    className={cx(
                      "tw:w-px tw:border-b tw:border-r tw:border-grid-line tw:p-(--fx-celula) tw:group-hover:bg-hover",
                      temCongelada &&
                        "tw:sticky tw:left-0 tw:z-1 tw:bg-paper tw:group-aria-selected:bg-accent-soft",
                    )}
                  >
                    <Caixa
                      marcada={marcadas?.has(linha.chave) === true}
                      rotulo={
                        "Marcar a linha " + (linha.celulas[0] ?? linha.chave)
                      }
                      aoMudar={() =>
                        aoMarcar([linha.chave], !marcadas?.has(linha.chave))
                      }
                    />
                  </td>
                )}
                {colunas.map((coluna, posicao) => {
                  const px = larguraDe(coluna);
                  const id = prefixo + "c:" + linha.chave + ":" + posicao;
                  const emEdicao =
                    coluna.editor &&
                    editando?.chave === linha.chave &&
                    editando.coluna === coluna.id;
                  return (
                    <Celula
                      key={coluna.id}
                      id={id}
                      row={indice}
                      col={posicao}
                      title={emEdicao || coluna.marcacao ? undefined : linha.celulas[posicao] || undefined}
                      style={estiloDaColuna(
                        px,
                        coluna.congelada ? marcaPx : undefined,
                      )}
                      className={cx(
                        "tw:border-b tw:border-r tw:border-grid-line tw:last:border-r-0 tw:p-(--fx-celula) tw:outline-none tw:group-hover:bg-hover",
                        "tw:focus-visible:bg-selected-cell tw:focus-visible:shadow-celula",
                        ALINHAR[coluna.alinhar ?? "esquerda"],
                        coluna.apagarZero &&
                          (numeroDaCelula(linha.celulas[posicao] ?? "") ?? 1) <=
                            0 &&
                          "tw:text-muted",
                        coluna.vence &&
                          dataVencida(linha.celulas[posicao] ?? "") &&
                          "tw:font-medium tw:text-danger",
                        // Uma linha só por registro (altura fixa): a página que cabe na tela é
                        // exata e não oscila. O texto longo corta com reticências e aparece
                        // inteiro na dica e no inspetor.
                        "tw:max-w-96 tw:overflow-hidden tw:text-ellipsis tw:whitespace-nowrap",
                        temLargura &&
                          px === undefined &&
                          !coluna.estreita &&
                          "tw:w-full",
                        px !== undefined && "tw:overflow-hidden",
                        coluna.congelada &&
                          "tw:sticky tw:z-1 tw:border-r tw:border-line tw:bg-paper tw:group-aria-selected:bg-accent-soft",
                      )}
                    >
                      {emEdicao ? (
                        <EditorDaCelula
                          sair={() => {
                            setEditando(null);
                            document.getElementById(id)?.focus();
                          }}
                        >
                          {(sair) => coluna.editor?.(linha, sair)}
                        </EditorDaCelula>
                      ) : coluna.marcacao ? (
                        // Quem marca é a célula (clique ou Espaço, no grade-primitivo): a caixa só mostra.
                        <span className="tw:pointer-events-none tw:inline-block tw:align-middle">
                          <Caixa
                            marcada={
                              coluna.marcacao.pendentes.get(linha.chave) ??
                              linha.celulas[posicao] === "S"
                            }
                            ocupada={coluna.marcacao.pendentes.has(linha.chave)}
                            rotulo={
                              coluna.rotulo +
                              ": " +
                              (linha.celulas[0] ?? linha.chave)
                            }
                            aoMudar={() => undefined}
                          />
                        </span>
                      ) : coluna.tons &&
                        tomDoTexto(coluna.tons, linha.celulas[posicao] ?? "") ? (
                        <EtiquetaDeStatus
                          tom={
                            tomDoTexto(
                              coluna.tons,
                              linha.celulas[posicao] ?? "",
                            ) ?? "neutro"
                          }
                        >
                          {linha.celulas[posicao]}
                        </EtiquetaDeStatus>
                      ) : coluna.aoAbrirNumero &&
                        (linha.celulas[posicao] ?? "") !== "" ? (
                        <ComNumerosEmLink
                          texto={linha.celulas[posicao] ?? ""}
                          aoAbrir={coluna.aoAbrirNumero}
                        />
                      ) : (
                        (linha.celulas[posicao] ?? "")
                      )}
                    </Celula>
                  );
                })}
              </Linha>
            </React.Fragment>
          ))}
        </tbody>
        {temTotal && (
          <tfoot>
            <tr>
              {marca && (
                <td
                  className={cx(
                    "tw:sticky tw:bottom-0 tw:border-t tw:border-line tw:bg-header tw:p-(--fx-celula)",
                    temCongelada && "tw:left-0 tw:z-4",
                  )}
                />
              )}
              {colunas.map((coluna) => {
                const px = larguraDe(coluna);
                return (
                  <td
                    key={coluna.id}
                    style={estiloDaColuna(
                      px,
                      coluna.congelada ? marcaPx : undefined,
                    )}
                    className={cx(
                      "tw:sticky tw:bottom-0 tw:border-t tw:border-line tw:bg-header tw:p-(--fx-celula) tw:font-semibold tw:whitespace-nowrap",
                      ALINHAR[coluna.alinhar ?? "esquerda"],
                      coluna.congelada && "tw:z-3 tw:border-r tw:border-line",
                    )}
                  >
                    {coluna.total ?? ""}
                  </td>
                );
              })}
            </tr>
          </tfoot>
        )}
      </Raiz>
      {risca &&
        createPortal(
          <div
            role="separator"
            aria-orientation="vertical"
            aria-label="A coluna cai aqui"
            style={{ left: risca.left, top: risca.top, height: risca.height }}
            className="tw:pointer-events-none tw:fixed tw:z-20 tw:w-0.5 tw:-translate-x-1/2 tw:bg-accent"
          />,
          document.body,
        )}
      {linhas.length === 0 && !ocupada && vazio}
    </div>
  );
}

type Grupo = { valor: string; linhas: number; somas: (string | undefined)[] };

// O número da célula no formato da tela, com as casas que a coluna usa.
function somar(textos: string[]): string {
  const casas = Math.max(0, ...textos.map((texto) => texto.trim().split(",")[1]?.length ?? 0));
  const soma = textos.reduce((total, texto) => total + (numeroDaCelula(texto) ?? 0), 0);
  return soma.toLocaleString("pt-BR", { minimumFractionDigits: casas, maximumFractionDigits: casas });
}

// O índice da primeira linha de cada grupo → o grupo. Vazio sem coluna que agrupa.
// shortcut: soma e conta só a página à vista; o grupo que segue na outra página recomeça lá. Pedir
// os totais do grupo ao servidor se a cobrança precisar do total do cliente inteiro.
export function gruposDasLinhas(linhas: LinhaDaGrade[], colunas: ColunaDaGrade[], agrupar?: string): Map<number, Grupo> {
  const grupos = new Map<number, Grupo>();
  const posicao = agrupar === undefined ? -1 : colunas.findIndex((coluna) => coluna.id === agrupar);
  if (posicao < 0) return grupos;
  let inicio = 0;
  linhas.forEach((linha, indice) => {
    const valor = linha.celulas[posicao] ?? "";
    const proxima = linhas[indice + 1];
    if (proxima && (proxima.celulas[posicao] ?? "") === valor) return;
    const doGrupo = linhas.slice(inicio, indice + 1);
    grupos.set(inicio, {
      valor,
      linhas: doGrupo.length,
      somas: colunas.map((coluna, c) => (coluna.total === undefined ? undefined : somar(doGrupo.map((l) => l.celulas[c] ?? "")))),
    });
    inicio = indice + 1;
  });
  return grupos;
}

// O título do grupo: o valor e quantas linhas até a primeira coluna de total, e a soma de cada uma.
function LinhaDoGrupo({ grupo, colunas, marca }: { grupo: Grupo; colunas: ColunaDaGrade[]; marca: boolean }) {
  const primeiraSoma = grupo.somas.findIndex((soma) => soma !== undefined);
  const vao = primeiraSoma < 0 ? colunas.length : Math.max(1, primeiraSoma);
  const celula = "tw:border-b tw:border-r tw:border-grid-line tw:last:border-r-0 tw:bg-header tw:p-(--fx-celula) tw:font-semibold tw:whitespace-nowrap";
  return (
    <tr data-fx-grupo="">
      {marca && <td className={celula} />}
      <th scope="rowgroup" colSpan={vao} className={cx(celula, "tw:text-left")}>
        {(grupo.valor || "(vazio)") + " · " + grupo.linhas + (grupo.linhas === 1 ? " linha" : " linhas")}
      </th>
      {colunas.slice(vao).map((coluna, i) => (
        <td key={coluna.id} className={cx(celula, ALINHAR[coluna.alinhar ?? "esquerda"])}>
          {grupo.somas[vao + i] ?? ""}
        </td>
      ))}
    </tr>
  );
}
