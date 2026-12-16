// O filtro das listas na proposta C (ADR 0057): a busca rápida na barra (F3), a linha de caixas
// embaixo dos títulos da grade (Ctrl+F3), "Mais filtros" para o que não é coluna à vista e os
// chips do que está aplicado. As caixas aceitam fórmulas (formulas.ts); Enter aplica.
import { Button } from "@ui-sdk/react/button";
import { Input } from "@ui-sdk/react/input";
import { Popover, PopoverContent, PopoverTrigger } from "@ui-sdk/react/popover";
import * as React from "react";
import { cx } from "../classes";
import { classesDoBotao } from "../componentes/Botao";
import { Escolha } from "../componentes/Escolha";
import { Icone } from "../icones";
import { CampoDeBusca } from "./CampoDeBusca";
import type { CampoDoFiltro, Fonte, ValoresDoFiltro } from "./contrato";
import { descrever, dicaDaFormula, validar } from "./formulas";

// A chave da busca rápida no pedido (Grade\Filtro::BUSCA).
export const BUSCA = "fx_busca";

const CAIXA =
  "tw:h-[22px] tw:w-full tw:min-w-0 tw:rounded-sm tw:border tw:border-solid tw:border-line tw:bg-paper tw:px-1.5 tw:font-mono tw:text-passo tw:text-ink tw:outline-none " +
  "tw:placeholder:text-muted/70 tw:focus-visible:border-accent tw:focus-visible:shadow-foco";
const CAIXA_APLICADA = "tw:border-accent! tw:bg-accent-soft! tw:font-semibold";
const CAIXA_ERRADA = "tw:border-danger! tw:bg-danger-soft! tw:text-danger!";

// O título do registro escolhido na lupa, pela chave: o chip mostra "Fornecedor: ALFA", não "1".
const TITULOS_DA_LUPA = new Map<string, string>();

/** O texto do valor escolhido (escolha, lupa) para o chip. */
function rotuloDe(campo: CampoDoFiltro) {
  return (valor: string) => campo.opcoes?.find((opcao) => opcao.valor === valor)?.rotulo ?? TITULOS_DA_LUPA.get(campo.id + "\0" + valor) ?? valor;
}

/**
 * Uma caixa de filtro: a da linha embaixo do título ou a do Mais filtros. Texto, número e data
 * são caixas com fórmula; escolha aplica ao escolher.
 */
export function CaixaDoFiltro({
  campo,
  valor,
  aplicado,
  fonte,
  aoMudar,
  aoAplicar,
  rotulo,
}: {
  campo: CampoDoFiltro;
  valor: string;
  aplicado: string;
  fonte: Fonte;
  aoMudar: (valor: string) => void;
  // valor: a escolha aplica o próprio valor, sem esperar o estado.
  aoAplicar: (valor?: string) => void;
  rotulo?: boolean;
}) {
  const nome = (rotulo ? "" : "Filtrar ") + campo.rotulo;
  if (campo.tipo === "busca") {
    return (
      <CampoDeBusca
        nome={campo.id}
        valor={aplicado}
        texto={TITULOS_DA_LUPA.get(campo.id + "\0" + aplicado)}
        rota={campo.busca?.rota ?? ""}
        rotulo={campo.rotulo}
        fonte={fonte}
        aoMudar={(escolhido, titulo) => {
          if (titulo) TITULOS_DA_LUPA.set(campo.id + "\0" + escolhido, titulo);
          aoMudar(escolhido);
          aoAplicar(escolhido);
        }}
      />
    );
  }
  if (campo.tipo === "escolha") {
    const opcoes = campo.opcoes ?? [];
    // A primeira opção vazia ("TODOS") tira o filtro.
    const comTodos = opcoes.some((opcao) => opcao.valor === "") ? opcoes : [{ valor: "", rotulo: "Todos" }, ...opcoes];
    return (
      <Escolha
        key={aplicado}
        opcoes={comTodos}
        defaultValue={aplicado}
        aoMudar={(escolhido) => {
          aoMudar(escolhido);
          aoAplicar(escolhido);
        }}
        className={cx("tw:h-[22px]! tw:px-1.5 tw:text-cromado-rotulo", aplicado !== "" && CAIXA_APLICADA)}
      />
    );
  }
  const erro = validar(campo.tipo, valor);
  return (
    <Input
      aria-label={nome}
      data-fx-caixa-de-filtro={campo.id}
      autoComplete="off"
      spellCheck={false}
      value={valor}
      placeholder={campo.tipo === "data" ? "dd/mm" : campo.tipo === "numero" ? ">0" : ""}
      title={erro || campo.rotulo + ": " + dicaDaFormula(campo.tipo)}
      aria-invalid={erro ? true : undefined}
      onChange={(evento) => aoMudar(evento.currentTarget.value)}
      onKeyDown={(evento) => {
        if (evento.key === "Enter") {
          evento.preventDefault();
          aoAplicar();
        } else if (evento.key === "Escape" && valor !== aplicado) {
          evento.preventDefault();
          evento.stopPropagation();
          aoMudar(aplicado);
        }
      }}
      className={cx(
        CAIXA,
        campo.tipo === "numero" && "tw:text-right",
        erro ? CAIXA_ERRADA : aplicado !== "" && valor === aplicado && CAIXA_APLICADA,
      )}
    />
  );
}

/** As fórmulas, numa tabela curta: o "?" da busca rápida. */
function AjudaDasFormulas() {
  const linhas: Array<[string, string]> = [
    ["abc", "contém (espaço = qualquer coisa)"],
    ["abc%", "começa com"],
    ["%abc", "termina com"],
    ["=abc", "igual"],
    ["!abc", "não contém"],
    ["=", "vazio"],
    ["!", "preenchido"],
    [">0  <=5", "maior, menor ou igual"],
    ["10..20", "entre"],
    ["a;b", "um ou outro"],
    ["hoje  -7", "data: hoje, últimos 7 dias"],
    ["mês  mês-1", "data: este mês, o anterior"],
    ["01/12..15/12", "data: período"],
  ];
  return (
    <Popover>
      <PopoverTrigger
        aria-label="Fórmulas do filtro"
        title="Fórmulas do filtro"
        className="tw:grid tw:size-4 tw:shrink-0 tw:place-items-center tw:rounded-full tw:border tw:border-solid tw:border-line tw:text-[10px] tw:leading-none tw:text-muted tw:outline-none tw:hover:text-ink tw:focus-visible:shadow-foco"
      >
        ?
      </PopoverTrigger>
      <PopoverContent
        data-fx-react=""
        side="bottom"
        align="end"
        sideOffset={6}
        className="tw:z-100000 tw:w-72 tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-2 tw:text-cromado-rotulo tw:text-ink tw:shadow-flutuante tw:outline-none"
      >
        <div className="tw:mb-1 tw:font-semibold">Fórmulas nas caixas de filtro</div>
        <dl className="tw:m-0 tw:grid tw:grid-cols-[6.5rem_1fr] tw:gap-x-2">
          {linhas.map(([formula, sentido]) => (
            <React.Fragment key={formula}>
              <dt className="tw:border-0 tw:border-b tw:border-dashed tw:border-line tw:py-0.5 tw:font-mono tw:text-accent">{formula}</dt>
              <dd className="tw:m-0 tw:border-0 tw:border-b tw:border-dashed tw:border-line tw:py-0.5 tw:text-muted">{sentido}</dd>
            </React.Fragment>
          ))}
        </dl>
      </PopoverContent>
    </Popover>
  );
}

/** A busca rápida da barra: cada palavra precisa aparecer em alguma das colunas rápidas. */
export function BuscaRapida({
  entrada,
  campos,
  valor,
  aplicado,
  aoMudar,
  aoAplicar,
}: {
  entrada: React.Ref<HTMLInputElement>;
  campos: CampoDoFiltro[];
  valor: string;
  aplicado: string;
  aoMudar: (valor: string) => void;
  aoAplicar: (valor?: string) => void;
}) {
  const onde = campos.filter((campo) => campo.rapida).map((campo) => campo.rotulo);
  const dica = onde.length ? "Procura em " + onde.join(", ") + " (F3)" : "Procurar (F3)";
  return (
    <div
      data-fx-busca-rapida=""
      className={cx(
        "tw:flex tw:h-campo tw:w-72 tw:shrink tw:items-center tw:gap-1.5 tw:rounded-sm tw:border tw:border-solid tw:border-line-strong tw:bg-paper tw:px-2 tw:focus-within:border-accent tw:focus-within:shadow-foco",
        aplicado !== "" && "tw:border-accent! tw:bg-accent-soft",
      )}
    >
      <Icone nome="lupa" className="tw:shrink-0 tw:text-muted" />
      <Input
        ref={entrada}
        type="search"
        aria-label="Busca rápida"
        aria-keyshortcuts="F3"
        title={dica}
        placeholder={onde.length ? "Procurar em " + onde.join(", ").toLowerCase() + "…" : "Procurar…"}
        autoComplete="off"
        spellCheck={false}
        value={valor}
        onChange={(evento) => aoMudar(evento.currentTarget.value)}
        onKeyDown={(evento) => {
          if (evento.key === "Enter") {
            evento.preventDefault();
            aoAplicar();
          } else if (evento.key === "Escape" && valor !== "") {
            evento.preventDefault();
            evento.stopPropagation();
            aoMudar("");
            if (aplicado !== "") aoAplicar("");
          }
        }}
        className="tw:h-full tw:min-w-0 tw:flex-1 tw:border-0 tw:bg-transparent tw:p-0 tw:text-passo tw:text-ink tw:outline-none tw:placeholder:text-muted tw:[&::-webkit-search-cancel-button]:hidden"
      />
      <AjudaDasFormulas />
    </div>
  );
}

function janelaPorCima(): boolean {
  return [...document.querySelectorAll("[role='dialog']")].some((janela) => !janela.closest("[data-fx-painel-mais-filtros]"));
}

/** Os filtros sem coluna à vista, num painel ao lado do comando. */
export function MaisFiltros({
  campos,
  rascunho,
  filtro,
  fonte,
  aberto,
  aoAbrir,
  aoMudar,
  aoAplicar,
}: {
  campos: CampoDoFiltro[];
  rascunho: ValoresDoFiltro;
  filtro: ValoresDoFiltro;
  fonte: Fonte;
  aberto: boolean;
  aoAbrir: (aberto: boolean) => void;
  aoMudar: (id: string, valor: string) => void;
  aoAplicar: (id?: string, valor?: string) => void;
}) {
  const aplicados = campos.filter((campo) => (filtro[campo.id] ?? "") !== "").length;
  // A janela da lupa (escolher o fornecedor) abre na tela, abaixo do painel: o painel some
  // enquanto ela está aberta e volta quando ela fecha. O foco e o clique nela não fecham o painel.
  const [escondido, setEscondido] = React.useState(false);
  React.useEffect(() => {
    if (!escondido) return;
    const observador = new MutationObserver(() => {
      if (!janelaPorCima()) setEscondido(false);
    });
    observador.observe(document.body, { childList: true, subtree: true });
    return () => observador.disconnect();
  }, [escondido]);
  return (
    <Popover
      open={aberto}
      onOpenChange={(abrir, detalhes) => {
        // A janela da lupa (escolher o fornecedor) abre por cima: o foco e o clique nela não fecham o painel.
        if (!abrir && janelaPorCima() && (detalhes.reason === "focus-out" || detalhes.reason === "outside-press")) {
          setEscondido(true);
          return;
        }
        aoAbrir(abrir);
      }}
    >
      <PopoverTrigger data-fx-mais-filtros="" title="Filtros que não estão nas colunas à vista" className={classesDoBotao("comando")}>
        <Icone nome="filtro" />
        {aplicados ? "Mais filtros (" + aplicados + ")" : "Mais filtros"}
      </PopoverTrigger>
      <PopoverContent
        data-fx-react=""
        data-fx-painel-mais-filtros=""
        aria-label="Mais filtros"
        side="bottom"
        align="start"
        sideOffset={2}
        className={cx(escondido && "tw:invisible", "tw:z-100000 tw:max-h-(--available-height) tw:w-[min(36rem,calc(100vw-2rem))] tw:overflow-auto tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-2 tw:text-passo tw:text-ink tw:shadow-flutuante tw:outline-none")}
      >
        <div className="tw:grid tw:grid-cols-1 tw:gap-x-4 tw:gap-y-1 tw:sm:grid-cols-2">
          {campos.map((campo) => (
            <label key={campo.id} className="tw:grid tw:grid-cols-[7rem_1fr] tw:items-center tw:gap-1.5">
              <span className={cx("tw:truncate tw:text-cromado-rotulo", (filtro[campo.id] ?? "") !== "" ? "tw:font-semibold tw:text-accent" : "tw:text-muted")}>
                {campo.rotulo}
              </span>
              <CaixaDoFiltro
                campo={campo}
                rotulo
                valor={rascunho[campo.id] ?? ""}
                aplicado={filtro[campo.id] ?? ""}
                fonte={fonte}
                aoMudar={(valor) => aoMudar(campo.id, valor)}
                aoAplicar={(valor) => aoAplicar(campo.id, valor)}
              />
            </label>
          ))}
        </div>
        <div className="tw:mt-2 tw:flex tw:items-center tw:justify-between tw:gap-2 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:pt-1.5">
          <span className="tw:text-cromado-rotulo tw:text-muted">Enter aplica. Fórmulas no ? da busca.</span>
          <Button className={classesDoBotao("comandoPrimario")} onClick={() => aoAplicar()}>
            Aplicar
          </Button>
        </div>
      </PopoverContent>
    </Popover>
  );
}

/**
 * O filtro aplicado: um chip por caixa, com a fórmula em português ("Descrição: começa com PAR").
 * O clique leva à caixa; o x tira só aquele; Limpar tira todos.
 */
export function FiltrosAplicados({
  campos,
  filtro,
  aoAbrir,
  aoTirar,
  aoLimpar,
}: {
  campos: CampoDoFiltro[];
  filtro: ValoresDoFiltro;
  aoAbrir: (id: string) => void;
  aoTirar: (id: string) => void;
  aoLimpar: () => void;
}) {
  const chips: Array<{ id: string; rotulo: string; valor: string }> = [];
  if ((filtro[BUSCA] ?? "") !== "") chips.push({ id: BUSCA, rotulo: "Busca", valor: filtro[BUSCA] ?? "" });
  for (const campo of campos) {
    const bruto = filtro[campo.id] ?? "";
    if (bruto === "") continue;
    chips.push({ id: campo.id, rotulo: campo.rotulo, valor: descrever(campo.tipo, bruto, rotuloDe(campo)) });
  }
  if (!chips.length) return null;
  return (
    <div role="group" aria-label="Filtro aplicado" data-fx-filtro-aplicado="" className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-1 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-paper tw:px-2 tw:py-1">
      {chips.map((chip) => (
        <span key={chip.id} className="tw:inline-flex tw:h-[22px] tw:items-center tw:rounded-sm tw:border tw:border-solid tw:border-line tw:bg-accent-soft tw:text-ink">
          <Button className="tw:h-full tw:rounded-l-sm tw:pl-1.5 tw:pr-1 tw:outline-none tw:hover:bg-hover tw:focus-visible:shadow-foco" title="Mudar o filtro" onClick={() => aoAbrir(chip.id)}>
            <span className="tw:text-muted">{chip.rotulo}:</span> <span className="tw:font-medium">{chip.valor}</span>
          </Button>
          <Button
            aria-label={"Tirar o filtro " + chip.rotulo}
            className="tw:grid tw:h-full tw:place-items-center tw:rounded-r-sm tw:px-1 tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:shadow-foco"
            onClick={() => aoTirar(chip.id)}
          >
            <Icone nome="fechar" />
          </Button>
        </span>
      ))}
      <Button className="tw:h-[22px] tw:rounded-sm tw:px-1.5 tw:text-accent tw:outline-none tw:hover:bg-hover tw:focus-visible:shadow-foco" onClick={aoLimpar}>
        Limpar
      </Button>
    </div>
  );
}

// As visões salvas (ADR 0057): um filtro com nome, por login e por lista, neste navegador.
export type Visao = { nome: string; filtro: ValoresDoFiltro };

function chaveDasVisoes(lista: string): string {
  const login = document.documentElement.getAttribute("data-fx-login") ?? "";
  return "fx-visoes:" + login + ":" + lista;
}

export function lerVisoes(lista: string): Visao[] {
  try {
    const valor: unknown = JSON.parse(window.localStorage.getItem(chaveDasVisoes(lista)) || "[]");
    if (!Array.isArray(valor)) return [];
    return valor.filter(
      (item): item is Visao =>
        typeof item === "object" && item !== null && typeof (item as Visao).nome === "string" && typeof (item as Visao).filtro === "object" && (item as Visao).filtro !== null,
    );
  } catch {
    return [];
  }
}

function gravarVisoes(lista: string, visoes: Visao[]): void {
  try {
    window.localStorage.setItem(chaveDasVisoes(lista), JSON.stringify(visoes));
  } catch {
    // Sem armazenamento, a visão vale só até fechar.
  }
}

/** O menu Visões: aplicar uma visão, salvar o filtro de agora com um nome, apagar. */
export function VisoesDaLista({
  lista,
  filtro,
  aoAplicar,
}: {
  // fonte.id + aba: cada lista tem as suas.
  lista: string;
  filtro: ValoresDoFiltro;
  aoAplicar: (filtro: ValoresDoFiltro) => void;
}) {
  const [aberto, setAberto] = React.useState(false);
  const [visoes, setVisoes] = React.useState<Visao[]>(() => lerVisoes(lista));
  const [nome, setNome] = React.useState("");
  const filtrado = Object.keys(filtro).length > 0;
  const atual = visoes.find((visao) => JSON.stringify(visao.filtro) === JSON.stringify(filtro));
  function mudar(novas: Visao[]) {
    setVisoes(novas);
    gravarVisoes(lista, novas);
  }
  function salvar() {
    const limpo = nome.trim();
    if (!limpo || !filtrado) return;
    mudar([...visoes.filter((visao) => visao.nome.toLowerCase() !== limpo.toLowerCase()), { nome: limpo, filtro }]);
    setNome("");
  }
  return (
    <Popover
      open={aberto}
      onOpenChange={(abrir) => {
        if (abrir) setVisoes(lerVisoes(lista));
        setAberto(abrir);
      }}
    >
      <PopoverTrigger data-fx-visoes="" title="Filtros salvos com nome" className={classesDoBotao("comando")}>
        <Icone nome="visoes" />
        {atual ? atual.nome : "Visões"}
      </PopoverTrigger>
      <PopoverContent
        data-fx-react=""
        aria-label="Visões"
        side="bottom"
        align="start"
        sideOffset={2}
        className="tw:z-100000 tw:w-72 tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1 tw:text-passo tw:text-ink tw:shadow-flutuante tw:outline-none"
      >
        {visoes.length === 0 ? (
          <div className="tw:px-2 tw:py-1 tw:text-cromado-rotulo tw:text-muted">Nenhuma visão salva. Filtre a lista e dê um nome abaixo.</div>
        ) : (
          <ul className="tw:m-0 tw:list-none tw:p-0">
            {visoes.map((visao) => (
              <li key={visao.nome} className="tw:flex tw:items-center tw:rounded-sm tw:hover:bg-hover">
                <Button
                  className={cx("tw:h-campo tw:min-w-0 tw:flex-1 tw:truncate tw:rounded-sm tw:px-2 tw:text-left tw:outline-none tw:focus-visible:shadow-foco", visao === atual && "tw:font-semibold tw:text-accent")}
                  onClick={() => {
                    setAberto(false);
                    aoAplicar(visao.filtro);
                  }}
                >
                  {visao.nome}
                </Button>
                <Button
                  aria-label={"Apagar a visão " + visao.nome}
                  title="Apagar a visão"
                  className="tw:grid tw:h-campo tw:place-items-center tw:rounded-sm tw:px-1.5 tw:text-muted tw:outline-none tw:hover:text-danger tw:focus-visible:shadow-foco"
                  onClick={() => mudar(visoes.filter((outra) => outra !== visao))}
                >
                  <Icone nome="excluir" />
                </Button>
              </li>
            ))}
          </ul>
        )}
        <div className="tw:mt-1 tw:flex tw:items-center tw:gap-1 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:px-1 tw:pt-1.5 tw:pb-0.5">
          <Input
            aria-label="Nome da visão"
            placeholder={filtrado ? "Nome para o filtro de agora" : "Filtre a lista para salvar"}
            disabled={!filtrado}
            value={nome}
            onChange={(evento) => setNome(evento.currentTarget.value)}
            onKeyDown={(evento) => {
              if (evento.key === "Enter") {
                evento.preventDefault();
                salvar();
              }
            }}
            className={cx(CAIXA, "tw:h-campo tw:font-sans")}
          />
          <Button className={classesDoBotao("comandoPrimario")} disabled={!filtrado || nome.trim() === ""} onClick={salvar}>
            Salvar
          </Button>
        </div>
      </PopoverContent>
    </Popover>
  );
}
