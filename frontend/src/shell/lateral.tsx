// A sidebar: Início e os grupos do menu, em seções. O Collapsible e o ScrollArea do UI SDK
// cuidam de abrir o grupo e de rolar. Recolhida, o clique no grupo abre o pop ao lado.
import { Collapsible, CollapsiblePanel, CollapsibleTrigger } from "@ui-sdk/react/collapsible";
import { ScrollArea, ScrollAreaContent, ScrollAreaScrollbar, ScrollAreaThumb, ScrollAreaViewport } from "@ui-sdk/react/scroll-area";
import { estado } from "./estado";
import { Marca } from "./marca";
import { chaveDoGrupo, gruposDoMenu, iconeDoGrupo, raizDaEntrada, secaoDoGrupo, SECOES, type Entrada, type Grupo } from "./menu";
import { alternarGrupo } from "./sidebar";
import { alternarGrupoNoPop } from "./flutuantes";

const GATILHO =
  "tw:mx-2 tw:flex tw:h-8 tw:w-[calc(100%-1rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:text-left tw:hover:bg-white/10";

function secoes(): { nome: string; grupos: Grupo[] }[] {
  const lista: { nome: string; grupos: Grupo[] }[] = [];
  let atual: { nome: string; grupos: Grupo[] } | null = null;
  let nomeAtual: string | null = null;
  for (const grupo of gruposDoMenu()) {
    const chave = chaveDoGrupo(grupo.nome);
    if (chave === "apps") continue;
    const nome: string = secaoDoGrupo(chave) || nomeAtual || SECOES[0]?.nome || "Operação";
    if (nome !== nomeAtual || !atual) {
      atual = { nome, grupos: [] };
      lista.push(atual);
    }
    nomeAtual = nome;
    atual.grupos.push(grupo);
  }
  return lista;
}

function visivel(entrada: Entrada): boolean {
  return estado.visivel != null && raizDaEntrada(entrada) === estado.visivel;
}

function Item({ entrada }: { entrada: Entrada }) {
  const ativo = visivel(entrada);
  const fora = entrada.acao?.includes("window.open(") ?? false;
  const classe = ativo
    ? "tw:flex tw:h-7 tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-left tw:bg-white/10 tw:font-medium tw:text-white"
    : "tw:flex tw:h-7 tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-left tw:text-side-muted tw:hover:bg-white/5 tw:hover:text-side-ink";
  return (
    <button
      type="button"
      data-fx-item=""
      data-fx-tela={entrada.tela}
      data-fx-titulo={entrada.tela ? entrada.nome : undefined}
      data-fx-acao={entrada.acao}
      aria-current={ativo ? "page" : undefined}
      className={classe}
    >
      <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{entrada.nome}</span>
      {entrada.atalho ? <kbd data-fx-tecla="">{entrada.atalho}</kbd> : null}
      {fora ? <Marca nome="fora" tamanho={12} className="tw:shrink-0 tw:opacity-60" /> : null}
    </button>
  );
}

function GrupoDoMenu({ grupo }: { grupo: Grupo }) {
  const chave = chaveDoGrupo(grupo.nome);
  const aberto = estado.gruposAbertos.includes(chave);
  const temAtivo = grupo.entradas.some(visivel);
  return (
    <div data-fx-grupo={chave}>
      <Collapsible
        open={!estado.recolhida && aberto}
        onOpenChange={(proximo) => {
          if (estado.recolhida) {
            alternarGrupoNoPop(chave);
            return;
          }
          if (proximo !== aberto) alternarGrupo(chave);
        }}
      >
        <CollapsibleTrigger
          type="button"
          data-fx-grupo-titulo={chave}
          data-fx-ativo={temAtivo ? "" : undefined}
          aria-expanded={!estado.recolhida && aberto}
          title={grupo.nome}
          className={GATILHO + (temAtivo ? " tw:text-white" : " tw:text-side-ink")}
        >
          <Marca nome={iconeDoGrupo(chave)} tamanho={16} className="tw:shrink-0 tw:opacity-90" />
          <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{grupo.nome}</span>
          <span data-fx-rotulo="" data-fx-seta="" className="tw:grid tw:text-side-muted">
            <Marca nome="seta" tamanho={14} />
          </span>
        </CollapsibleTrigger>
        <CollapsiblePanel
          keepMounted
          hidden={estado.recolhida || !aberto}
          data-fx-itens=""
          role="group"
          aria-label={grupo.nome}
          className="tw:mb-1 tw:ml-[1.45rem] tw:mr-2 tw:mt-0.5 tw:border-l tw:border-white/10 tw:pl-2"
        >
          {grupo.entradas.map((entrada) => (
            <Item key={entrada.tela ?? entrada.acao ?? entrada.nome} entrada={entrada} />
          ))}
        </CollapsiblePanel>
      </Collapsible>
    </div>
  );
}

export function Lateral() {
  const noInicio = estado.visivel == null;
  return (
    <nav
      id="fx-menu"
      aria-label="Menu"
      data-fx-menu={estado.menuPronto ? "pronto" : "carregando"}
      className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-hidden"
    >
      <ScrollArea className="tw:min-h-0 tw:flex-1">
        <ScrollAreaViewport className="tw:h-full tw:max-h-full tw:overflow-y-auto tw:pb-4">
          <ScrollAreaContent>
            <div className="tw:pt-3">
              <button
                type="button"
                data-fx-inicio=""
                title="Início"
                aria-current={noInicio ? "page" : undefined}
                className={
                  noInicio
                    ? "tw:mx-2 tw:flex tw:h-8 tw:w-[calc(100%-1rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:text-left tw:bg-white/10 tw:font-medium tw:text-white"
                    : "tw:mx-2 tw:flex tw:h-8 tw:w-[calc(100%-1rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:text-left tw:text-side-ink tw:hover:bg-white/10"
                }
              >
                <Marca nome="casa" tamanho={16} className="tw:shrink-0 tw:opacity-90" />
                <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">Início</span>
              </button>
            </div>
            {secoes().map((secao) => (
              <div key={secao.nome} data-fx-secao="" className="tw:pt-3">
                <p data-fx-secao-titulo="" className="tw:m-0 tw:truncate tw:px-4 tw:pb-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-side-muted">
                  {secao.nome}
                </p>
                {secao.grupos.map((grupo) => (
                  <GrupoDoMenu key={grupo.nome} grupo={grupo} />
                ))}
              </div>
            ))}
          </ScrollAreaContent>
        </ScrollAreaViewport>
        <ScrollAreaScrollbar orientation="vertical" className="tw:w-2">
          <ScrollAreaThumb className="tw:rounded-full tw:bg-white/15" />
        </ScrollAreaScrollbar>
      </ScrollArea>
    </nav>
  );
}
