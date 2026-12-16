// A árvore de telas: os módulos do menu do perfil, cada um com as telas dele, numa coluna clara
// ao lado do trilho, cada tela com o código de transação na frente (ADR 0048). Em cima, as
// fixadas (o alfinete da linha) e as recentes. A tela da aba visível fica marcada. Recolhe com
// Ctrl B ou pelo trilho; a largura se arrasta na divisa e fica neste navegador.
import { Button } from "@ui-sdk/react/button";
import { Collapsible, CollapsiblePanel, CollapsibleTrigger } from "@ui-sdk/react/collapsible";
import { ScrollArea, ScrollAreaContent, ScrollAreaScrollbar, ScrollAreaThumb, ScrollAreaViewport } from "@ui-sdk/react/scroll-area";
import { ChevronRight, ExternalLink, Pin, PinOff, RotateCw, Star, StarOff } from "lucide-react";
import { alternarGrupo, estado } from "../estado";
import { carregarMenu, chaveDoGrupo, entradaDaTela, gruposDoMenu, raizDaEntrada, type Entrada, type Grupo } from "../menu";
import { alternarFavorito, alternarFixada, ehFavorito, estaFixada, favoritos, fixadas, recentes, registrosRecentes, type Registro } from "../preferidas";
import { abrirRegistroDaTela } from "../telas";
import { abreFora, CodigoDaEntrada, destino, ehAVisivel, escolher, ROTULO_DA_REGIAO } from "./comum";

const LINHA =
  "tw:flex tw:h-[22px] tw:w-full tw:items-center tw:gap-1.5 tw:pr-2 tw:text-left tw:outline-none tw:focus-visible:shadow-foco";

function ItemDaArvore({ entrada, recuo = "tw:pl-[22px]" }: { entrada: Entrada; recuo?: string }) {
  const ativo = ehAVisivel(entrada);
  const fixada = estaFixada(entrada);
  // O alfinete aparece ao passar o mouse ou com o foco na linha; na tela fixada fica sempre.
  return (
    <div data-fx-linha-da-arvore="" className="tw:group tw:relative">
      <Button
        {...destino(entrada)}
        aria-current={ativo ? "page" : undefined}
        className={LINHA + " tw:pr-8 " + recuo + " " + (ativo ? "tw:bg-selecao tw:font-semibold tw:text-ink" : "tw:text-ink tw:hover:bg-hover")}
        onClick={(evento) => escolher(entrada, evento)}
      >
        <CodigoDaEntrada codigo={entrada.codigo} />
        <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{entrada.nome}</span>
        {entrada.atalho ? <kbd data-fx-tecla="">{entrada.atalho}</kbd> : null}
        {abreFora(entrada) ? <ExternalLink size={11} aria-hidden="true" className="tw:shrink-0 tw:text-muted" /> : null}
      </Button>
      <Button
        data-fx-fixar={raizDaEntrada(entrada)}
        aria-pressed={fixada}
        aria-label={(fixada ? "Desafixar " : "Fixar ") + entrada.nome}
        title={fixada ? "Desafixar" : "Fixar no topo"}
        className={
          "tw:absolute tw:right-2.5 tw:top-0.5 tw:grid tw:size-[18px] tw:place-items-center tw:rounded-sm tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:opacity-100 tw:focus-visible:shadow-foco tw:group-hover:opacity-100 tw:group-focus-within:opacity-100 " +
          (fixada ? "tw:opacity-100 tw:text-accent" : "tw:opacity-0")
        }
        onClick={() => alternarFixada(entrada)}
      >
        {fixada ? <PinOff size={11} aria-hidden="true" /> : <Pin size={11} aria-hidden="true" />}
      </Button>
    </div>
  );
}

/** Fixadas e recentes: só aparecem com alguma tela. */
function Atalhos({ rotulo, nome, entradas }: { rotulo: string; nome: string; entradas: Entrada[] }) {
  if (!entradas.length) return null;
  return (
    <div data-fx-atalhos={nome} role="group" aria-label={rotulo} className="tw:mb-1 tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:pb-1">
      <p className="tw:m-0 tw:flex tw:h-[20px] tw:items-center tw:px-2.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">{rotulo}</p>
      {entradas.map((entrada) => (
        <ItemDaArvore key={raizDaEntrada(entrada) || entrada.nome} entrada={entrada} recuo="tw:pl-2.5" />
      ))}
    </div>
  );
}

/** Um registro (documento ou ficha) na árvore: o código da tela, o título e a estrela. */
function ItemDeRegistro({ registro }: { registro: Registro }) {
  const entrada = entradaDaTela(registro.rota);
  const favorito = ehFavorito(registro);
  const codigo = registro.aba === "pedidos" && entrada?.codigo === "VEN" ? "PED" : entrada?.codigo;
  return (
    <div data-fx-linha-da-arvore="" className="tw:group tw:relative">
      <Button
        data-fx-registro={registro.rota + "?" + registro.aba + ":" + registro.chave}
        title={registro.titulo}
        className={LINHA + " tw:pr-8 tw:pl-2.5 tw:text-ink tw:hover:bg-hover"}
        onClick={() => abrirRegistroDaTela(registro.rota, entrada?.nome ?? registro.titulo, registro.chave, registro.aba)}
      >
        <CodigoDaEntrada codigo={codigo} />
        <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{registro.titulo}</span>
      </Button>
      <Button
        aria-pressed={favorito}
        aria-label={(favorito ? "Tirar dos favoritos " : "Pôr nos favoritos ") + registro.titulo}
        title={favorito ? "Tirar dos favoritos" : "Pôr nos favoritos"}
        className={
          "tw:absolute tw:right-2.5 tw:top-0.5 tw:grid tw:size-[18px] tw:place-items-center tw:rounded-sm tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:opacity-100 tw:focus-visible:shadow-foco tw:group-hover:opacity-100 tw:group-focus-within:opacity-100 " +
          (favorito ? "tw:opacity-100 tw:text-atencao" : "tw:opacity-0")
        }
        onClick={() => alternarFavorito(registro)}
      >
        {favorito ? <StarOff size={11} aria-hidden="true" /> : <Star size={11} aria-hidden="true" />}
      </Button>
    </div>
  );
}

function Registros({ rotulo, nome, registros }: { rotulo: string; nome: string; registros: Registro[] }) {
  if (!registros.length) return null;
  return (
    <div data-fx-atalhos={nome} role="group" aria-label={rotulo} className="tw:mb-1 tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:pb-1">
      <p className="tw:m-0 tw:flex tw:h-[20px] tw:items-center tw:px-2.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">{rotulo}</p>
      {registros.map((registro) => (
        <ItemDeRegistro key={registro.rota + "?" + registro.aba + ":" + registro.chave} registro={registro} />
      ))}
    </div>
  );
}

function GrupoDaArvore({ grupo }: { grupo: Grupo }) {
  const chave = chaveDoGrupo(grupo.nome);
  const aberto = estado.gruposAbertos.includes(chave);
  const temAtivo = grupo.entradas.some(ehAVisivel);
  return (
    <div data-fx-grupo={chave}>
      <Collapsible
        open={aberto}
        onOpenChange={(proximo) => {
          if (proximo !== aberto) alternarGrupo(chave);
        }}
      >
        <CollapsibleTrigger
          type="button"
          data-fx-grupo-titulo={chave}
          data-fx-ativo={temAtivo ? "" : undefined}
          aria-expanded={aberto}
          title={grupo.nome}
          className={LINHA + " tw:pl-1.5 tw:font-semibold tw:text-ink tw:hover:bg-hover"}
        >
          <span data-fx-seta="" className="tw:grid tw:shrink-0 tw:text-muted">
            <ChevronRight size={13} aria-hidden="true" />
          </span>
          <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{grupo.nome}</span>
          {!aberto && temAtivo ? <span aria-hidden="true" className="tw:size-1.5 tw:shrink-0 tw:rounded-full tw:bg-accent" /> : null}
        </CollapsibleTrigger>
        <CollapsiblePanel keepMounted hidden={!aberto} data-fx-itens="" role="group" aria-label={grupo.nome}>
          {grupo.entradas.map((entrada) => (
            <ItemDaArvore key={entrada.tela ?? entrada.acao ?? entrada.nome} entrada={entrada} />
          ))}
        </CollapsiblePanel>
      </Collapsible>
    </div>
  );
}

/** O menu ainda não respondeu: a forma dos grupos no lugar deles. */
function MenuCarregando() {
  const barra = "tw:block tw:h-2.5 tw:rounded-sm tw:bg-line tw:motion-safe:animate-pulse";
  return (
    <div role="status" data-fx-menu-carregando="" className="tw:flex tw:flex-col tw:gap-3 tw:px-2.5 tw:pt-3 tw:animate-surgir">
      <span className="tw:sr-only">Carregando o menu…</span>
      {[0, 1, 2].map((grupo) => (
        <div key={grupo} aria-hidden="true" className="tw:flex tw:flex-col tw:gap-2">
          <span className={barra + " tw:w-24"} />
          <span className={barra + " tw:ml-4 tw:w-32"} />
          <span className={barra + " tw:ml-4 tw:w-28"} />
        </div>
      ))}
    </div>
  );
}

/** A rota do menu não respondeu. A conexão que volta pede de novo sozinha (shell.ts). */
function MenuFalhou() {
  return (
    <div role="alert" data-fx-menu-falhou="" className="tw:flex tw:flex-col tw:items-start tw:gap-1.5 tw:px-2.5 tw:pt-3 tw:text-muted">
      <p className="tw:m-0">Não foi possível carregar o menu.</p>
      <Button className={LINHA + " tw:w-auto tw:rounded tw:px-1.5 tw:text-accent tw:hover:bg-hover"} onClick={() => void carregarMenu()}>
        <RotateCw size={13} aria-hidden="true" className="tw:shrink-0" />
        <span data-fx-rotulo="">Tentar de novo</span>
      </Button>
    </div>
  );
}

export function Arvore() {
  return (
    <aside
      aria-label="Telas"
      hidden={estado.recolhida}
      style={{ width: estado.medidas.arvore }}
      className="tw:flex tw:min-h-0 tw:shrink-0 tw:flex-col tw:overflow-hidden tw:bg-painel tw:text-ink"
    >
      <p className={ROTULO_DA_REGIAO}>Telas</p>
      <nav
        id="fx-menu"
        aria-label="Menu"
        data-fx-menu={estado.menuPronto ? "pronto" : "carregando"}
        className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-hidden"
      >
        <ScrollArea className="tw:min-h-0 tw:flex-1">
          <ScrollAreaViewport className="tw:h-full tw:max-h-full tw:overflow-y-auto tw:py-1">
            <ScrollAreaContent data-fx-menu-conteudo="">
              {!estado.menuPronto && <MenuCarregando />}
              {estado.menuFalhou && <MenuFalhou />}
              {estado.menuPronto && <Registros rotulo="Favoritos" nome="favoritos" registros={favoritos()} />}
              {estado.menuPronto && <Atalhos rotulo="Fixadas" nome="fixadas" entradas={fixadas()} />}
              {estado.menuPronto && <Atalhos rotulo="Recentes" nome="recentes" entradas={recentes()} />}
              {estado.menuPronto && <Registros rotulo="Registros recentes" nome="registros" registros={registrosRecentes()} />}
              {gruposDoMenu()
                .filter((grupo) => chaveDoGrupo(grupo.nome) !== "apps")
                .map((grupo) => (
                  <GrupoDaArvore key={grupo.nome} grupo={grupo} />
                ))}
            </ScrollAreaContent>
          </ScrollAreaViewport>
          <ScrollAreaScrollbar orientation="vertical" className="tw:w-2">
            <ScrollAreaThumb className="tw:rounded-full tw:bg-scroll-handle" />
          </ScrollAreaScrollbar>
        </ScrollArea>
      </nav>
    </aside>
  );
}
