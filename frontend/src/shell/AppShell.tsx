// O chrome do desktop logado (ADR 0034): a sidebar com o menu, o topo, a faixa de abas e a
// área onde a tela abre, mais os flutuantes (empresa, troca de usuário, conta, Apps, grupo
// da sidebar recolhida), a paleta do Ctrl+K, a pergunta antes de descartar alterações e a
// janela do usuário (ADR 0033).
//
// Tudo sai dos componentes do UI SDK (ADR 0019), pintados pelos tokens: Button, Tooltip,
// Menu, Dialog com Command, AlertDialog, Avatar, Collapsible e ScrollArea. Abrir, fechar,
// foco, teclado e clique fora são deles.
//
// O estado vem de estado.ts. O AppShell não fala com o Hardness: o que vem dele (quem está
// logado, o sino, a troca, a ação de uma entrada antiga do menu) chega pelos ganchos que
// legado.ts preenche.
import { AlertDialog, AlertDialogBackdrop, AlertDialogClose, AlertDialogContent, AlertDialogDescription, AlertDialogTitle } from "@ui-sdk/react/alert-dialog";
import { Avatar, AvatarFallback, AvatarImage } from "@ui-sdk/react/avatar";
import { Button } from "@ui-sdk/react/button";
import { Collapsible, CollapsiblePanel, CollapsibleTrigger } from "@ui-sdk/react/collapsible";
import { Command, CommandEmpty, CommandGroup, CommandGroupLabel, CommandInput, CommandItem, CommandItemIcon, CommandList } from "@ui-sdk/react/command";
import { Dialog, DialogBackdrop, DialogContent, DialogTitle } from "@ui-sdk/react/dialog";
import {
  Menu,
  MenuContent,
  MenuGroup,
  MenuGroupLabel,
  MenuItem,
  MenuItemIcon,
  MenuItemIndicator,
  MenuRadioGroup,
  MenuRadioItem,
  MenuSeparator,
} from "@ui-sdk/react/menu";
import { ScrollArea, ScrollAreaContent, ScrollAreaScrollbar, ScrollAreaThumb, ScrollAreaViewport } from "@ui-sdk/react/scroll-area";
import { SegmentedControl, SegmentedControlIndicator, SegmentedControlItem } from "@ui-sdk/react/segmented-control";
import { Tooltip, TooltipContent, TooltipTrigger } from "@ui-sdk/react/tooltip";
import {
  ArrowRightLeft,
  Bell,
  Building,
  Calculator,
  ChartColumn,
  Check,
  ChevronRight,
  ChevronsUpDown,
  ExternalLink,
  Folder,
  Globe,
  House,
  LayoutGrid,
  LogOut,
  Monitor,
  Moon,
  Palette,
  Rows3,
  Sun,
  UserRound,
  Package,
  PanelLeft,
  ReceiptText,
  RotateCw,
  Search,
  Settings,
  ShoppingCart,
  Users,
  Wallet,
  X,
  type LucideIcon,
} from "lucide-react";
import { useEffect, useLayoutEffect, useRef, useState, type ComponentProps, type DragEvent, type ReactElement, type ReactNode } from "react";
import { createPortal, flushSync } from "react-dom";
import { classesDoBotao, DICA } from "../desktop/componentes/Botao";
import { AvisoDeConexao } from "./carga";
import {
  alternarGrupo,
  alternarGrupoNoPop,
  alternarPaleta,
  alternarPop,
  alternarRecolhida,
  alternarSino,
  abrirJanelaDoUsuario,
  abrirPaleta,
  escolherTema,
  estado,
  fecharPaleta,
  fecharPergunta,
  fecharPops,
  ganchos,
  irParaInicio,
  mostrarAba,
  mudou,
  ouvir,
  soltarAba,
  type Conta,
  type Pop,
  type Tema,
} from "./estado";
import {
  carregarMenu,
  chaveDoGrupo,
  dobrar,
  entradaDaLoja,
  entradaDaRaiz,
  grupoApps,
  grupoDaChave,
  gruposDoMenu,
  raizDaEntrada,
  secaoDoGrupo,
  SECOES,
  type Entrada,
  type Grupo,
} from "./menu";
import { abrirTelaDoMenu, fecharTela } from "./telas";
import { avatarCarregou, avatarNaoCarregou, fecharJanelaDoUsuario, montarJanelaDoUsuario } from "./usuario";

const ICONE_DO_GRUPO: Record<string, LucideIcon> = {
  cadastros: Users,
  vendas: ShoppingCart,
  estoque: Package,
  financeiro: Wallet,
  fiscal: ReceiptText,
  comex: Globe,
  contabil: Calculator,
  gerencial: ChartColumn,
  apps: LayoutGrid,
  outros: Folder,
  configuracao: Settings,
};

function IconeDoGrupo({ chave, tamanho, className }: { chave: string; tamanho: number; className?: string }) {
  const Desenho = ICONE_DO_GRUPO[chave] ?? Folder;
  return <Desenho size={tamanho} aria-hidden="true" className={className} />;
}

const BOTAO_DE_ICONE =
  "tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:shadow-foco";
const INICIAL =
  "tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded-full tw:bg-accent tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:text-on-accent";

/** Botão só com ícone: o rótulo vai para o leitor de tela e para a dica. */
function BotaoDeIcone({ rotulo, className, children, ...resto }: ComponentProps<typeof Button> & { rotulo: string }) {
  return (
    <Tooltip>
      <TooltipTrigger
        render={
          <Button {...resto} aria-label={rotulo} className={className ?? BOTAO_DE_ICONE}>
            {children}
          </Button>
        }
      />
      <TooltipContent side="bottom" sideOffset={4} className={DICA}>
        {rotulo}
      </TooltipContent>
    </Tooltip>
  );
}

/** Abre o destino da entrada: tela nova vira aba; tela do legado roda a ação dele. */
function escolher(entrada: Entrada, evento?: { ctrlKey?: boolean }): void {
  fecharPops();
  fecharPaleta();
  if (entrada.tela) abrirTelaDoMenu(entrada.tela, entrada.nome);
  else if (entrada.acao) ganchos.executar(entrada.acao, { ctrlKey: evento?.ctrlKey ?? false });
}

function ehAVisivel(entrada: Entrada): boolean {
  return estado.visivel != null && raizDaEntrada(entrada) === estado.visivel;
}

function abreFora(entrada: Entrada): boolean {
  return entrada.acao?.includes("window.open(") ?? false;
}

/** Os atributos que dizem o destino da entrada, lidos pelos testes e pelo percurso. */
function destino(entrada: Entrada) {
  return {
    "data-fx-item": "",
    "data-fx-tela": entrada.tela,
    "data-fx-titulo": entrada.tela ? entrada.nome : undefined,
    "data-fx-acao": entrada.tela ? undefined : entrada.acao,
  };
}

// ---------------------------------------------------------------------------------------
// Sidebar: Início e os grupos do menu, em seções. Recolhida, o clique no grupo abre o menu
// do grupo ao lado.

function secoes(): { nome: string; grupos: Grupo[] }[] {
  const lista: { nome: string; grupos: Grupo[] }[] = [];
  let atual: { nome: string; grupos: Grupo[] } | null = null;
  for (const grupo of gruposDoMenu()) {
    const chave = chaveDoGrupo(grupo.nome);
    if (chave === "apps") continue;
    const nome: string = secaoDoGrupo(chave) || atual?.nome || SECOES[0]?.nome || "Operação";
    if (!atual || nome !== atual.nome) {
      atual = { nome, grupos: [] };
      lista.push(atual);
    }
    atual.grupos.push(grupo);
  }
  return lista;
}

const LINHA_DA_SIDEBAR =
  "tw:flex tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-left tw:outline-none tw:focus-visible:shadow-foco";

function ItemDaSidebar({ entrada }: { entrada: Entrada }) {
  const ativo = ehAVisivel(entrada);
  return (
    <Button
      {...destino(entrada)}
      aria-current={ativo ? "page" : undefined}
      className={
        LINHA_DA_SIDEBAR +
        " tw:h-7 " +
        (ativo ? "tw:bg-white/10 tw:font-medium tw:text-white" : "tw:text-side-muted tw:hover:bg-white/5 tw:hover:text-side-ink")
      }
      onClick={(evento) => escolher(entrada, evento)}
    >
      <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{entrada.nome}</span>
      {entrada.atalho ? <kbd data-fx-tecla="">{entrada.atalho}</kbd> : null}
      {abreFora(entrada) ? <ExternalLink size={12} aria-hidden="true" className="tw:shrink-0 tw:opacity-60" /> : null}
    </Button>
  );
}

const GATILHO = "tw:h-8 tw:gap-2.5 " + LINHA_DA_SIDEBAR;

function GrupoDoMenu({ grupo }: { grupo: Grupo }) {
  const chave = chaveDoGrupo(grupo.nome);
  const aberto = estado.gruposAbertos.includes(chave);
  const temAtivo = grupo.entradas.some(ehAVisivel);
  return (
    <div data-fx-grupo={chave}>
      <Collapsible
        open={!estado.recolhida && aberto}
        onOpenChange={(proximo) => {
          if (estado.recolhida) alternarGrupoNoPop(chave);
          else if (proximo !== aberto) alternarGrupo(chave);
        }}
      >
        <CollapsibleTrigger
          type="button"
          data-fx-grupo-titulo={chave}
          data-fx-ativo={temAtivo ? "" : undefined}
          aria-expanded={!estado.recolhida && aberto}
          title={grupo.nome}
          className={GATILHO + " tw:hover:bg-white/10" + (temAtivo ? " tw:text-white" : " tw:text-side-ink")}
        >
          <IconeDoGrupo chave={chave} tamanho={16} className="tw:shrink-0 tw:opacity-90" />
          <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{grupo.nome}</span>
          <span data-fx-rotulo="" data-fx-seta="" className="tw:grid tw:text-side-muted">
            <ChevronRight size={14} aria-hidden="true" />
          </span>
        </CollapsibleTrigger>
        <CollapsiblePanel
          keepMounted
          hidden={estado.recolhida || !aberto}
          data-fx-itens=""
          role="group"
          aria-label={grupo.nome}
          className="tw:mb-1 tw:ml-[0.95rem] tw:mt-0.5 tw:border-l tw:border-white/10 tw:pl-2"
        >
          {grupo.entradas.map((entrada) => (
            <ItemDaSidebar key={entrada.tela ?? entrada.acao ?? entrada.nome} entrada={entrada} />
          ))}
        </CollapsiblePanel>
      </Collapsible>
    </div>
  );
}

/** O menu ainda não respondeu: a forma das seções no lugar delas. */
function MenuCarregando() {
  const barra = "tw:block tw:h-2.5 tw:rounded-sm tw:bg-white/10 tw:motion-safe:animate-pulse";
  return (
    <div role="status" data-fx-menu-carregando="" className="tw:flex tw:flex-col tw:gap-3 tw:px-2 tw:pt-4 tw:animate-surgir">
      <span className="tw:sr-only">Carregando o menu…</span>
      {[0, 1, 2].map((secao) => (
        <div key={secao} aria-hidden="true" className="tw:flex tw:flex-col tw:gap-2.5">
          <span className={barra + " tw:h-2 tw:w-16 tw:opacity-60"} />
          <span className={barra + " tw:w-32"} />
          <span className={barra + " tw:w-24"} />
          <span className={barra + " tw:w-28"} />
        </div>
      ))}
    </div>
  );
}

/** A rota do menu não respondeu. A conexão que volta pede de novo sozinha (shell.ts). */
function MenuFalhou() {
  return (
    <div role="alert" data-fx-menu-falhou="" className="tw:flex tw:flex-col tw:items-start tw:gap-2 tw:px-2 tw:pt-4 tw:text-side-muted">
      <p className="tw:m-0">Não foi possível carregar o menu.</p>
      <Button className={GATILHO + " tw:text-side-ink tw:hover:bg-white/10"} onClick={() => void carregarMenu()}>
        <RotateCw size={14} aria-hidden="true" className="tw:shrink-0" />
        <span data-fx-rotulo="">Tentar de novo</span>
      </Button>
    </div>
  );
}

function Sidebar() {
  const noInicio = estado.visivel == null;
  return (
    <aside className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-col tw:overflow-hidden tw:bg-side tw:text-side-ink">
      <div data-fx-marca="" className="tw:relative tw:flex tw:h-13 tw:shrink-0 tw:items-center tw:gap-2.5 tw:border-b tw:border-white/10 tw:px-3">
        <img data-fx-logo="" src="/fx/fixar-branca.png" alt="Fixar Industrial" width="48" height="24" className="tw:block tw:h-6 tw:w-12 tw:shrink-0" />
        <p data-fx-rotulo="" className="tw:m-0 tw:min-w-0 tw:flex-1 tw:truncate tw:text-cromado-titulo tw:font-semibold tw:text-white">FX ERP</p>
      </div>
      <nav
        id="fx-menu"
        aria-label="Menu"
        data-fx-menu={estado.menuPronto ? "pronto" : "carregando"}
        className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-hidden"
      >
        <ScrollArea className="tw:min-h-0 tw:flex-1">
          <ScrollAreaViewport className="tw:h-full tw:max-h-full tw:overflow-y-auto tw:pb-4">
            <ScrollAreaContent data-fx-menu-conteudo="" className="tw:pl-2 tw:pr-3">
              <div className="tw:pt-3">
                <Button
                  data-fx-inicio=""
                  title="Início"
                  aria-current={noInicio ? "page" : undefined}
                  className={GATILHO + (noInicio ? " tw:bg-white/10 tw:font-medium tw:text-white" : " tw:text-side-ink tw:hover:bg-white/10")}
                  onClick={irParaInicio}
                >
                  <House size={16} aria-hidden="true" className="tw:shrink-0 tw:opacity-90" />
                  <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">Início</span>
                </Button>
              </div>
              {!estado.menuPronto && <MenuCarregando />}
              {estado.menuFalhou && <MenuFalhou />}
              {secoes().map((secao) => (
                <div key={secao.nome} data-fx-secao="" className="tw:pt-3">
                  <p data-fx-secao-titulo="" className="tw:m-0 tw:truncate tw:px-2 tw:pb-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-side-muted">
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
    </aside>
  );
}

// ---------------------------------------------------------------------------------------
// Topo: recolher, a empresa em uso, a pesquisa, Apps, o sino e a conta. Cada controle que
// abre um menu é a âncora dele (ver Flutuantes).

/**
 * A imagem de quem está na sessão (ADR 0032), ou a inicial do login. Sem `imagem`, só a inicial:
 * é o caso dos outros usuários da troca. A imagem que não carrega pede outro endereço à sessão.
 */
function AvatarDaConta({ login, imagem = "", grande = false }: { login: string; imagem?: string; grande?: boolean }) {
  return (
    <Avatar
      aria-hidden="true"
      className={INICIAL + " tw:overflow-hidden" + (grande ? " tw:size-10 tw:text-cromado-titulo" : "")}
      onLoadingStatusChange={(situacao) => {
        if (situacao === "loaded") avatarCarregou();
        if (situacao === "error") avatarNaoCarregou(imagem);
      }}
    >
      {imagem ? <AvatarImage src={imagem} alt="" data-fx-avatar-imagem="" className="tw:size-full tw:object-cover" /> : null}
      <AvatarFallback>{login.charAt(0).toUpperCase()}</AvatarFallback>
    </Avatar>
  );
}

/** Rótulo quando há uma empresa só; com mais de uma, o nome abre o menu da troca. */
function Empresa() {
  const conta = ganchos.conta();
  const miolo = (
    <>
      <Building size={16} aria-hidden="true" className="tw:shrink-0 tw:text-muted" />
      <span className="tw:min-w-0 tw:truncate tw:font-medium">{conta.empresa}</span>
    </>
  );
  return (
    <div id="fx-empresa" className="tw:flex tw:min-w-0 tw:flex-1 tw:items-center">
      {conta.empresas.length < 2 ? (
        <p className="tw:m-0 tw:flex tw:min-w-0 tw:items-center tw:gap-2 tw:px-2 tw:text-ink" title={conta.empresa}>
          {miolo}
        </p>
      ) : (
        <Button
          data-fx-empresa=""
          className="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-ink tw:outline-none tw:hover:bg-hover tw:focus-visible:shadow-foco"
          title={conta.empresa}
          aria-label={"Empresa: " + conta.empresa + ". Trocar de empresa"}
          aria-haspopup="menu"
          aria-expanded={estado.pop === "empresa"}
          onClick={() => alternarPop("empresa")}
        >
          {miolo}
          <ChevronsUpDown size={14} aria-hidden="true" className="tw:shrink-0 tw:text-muted" />
        </Button>
      )}
    </div>
  );
}

/**
 * O login do topo: o que a sessão diz, que acompanha a gravação na janela do usuário; antes da
 * resposta, o que o legado escreveu na página ao carregar.
 */
function loginDaSessao(): string {
  return estado.usuario.login || ganchos.conta().login;
}

function Conta() {
  const { usuarios } = ganchos.conta();
  const login = loginDaSessao();
  return (
    <div id="fx-avatar" className="tw:relative tw:flex tw:shrink-0 tw:items-center">
      <div className="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:rounded-md tw:pr-0.5 tw:hover:bg-hover">
        <Button
          data-fx-avatar=""
          aria-label={"Usuário " + login}
          aria-haspopup="menu"
          aria-expanded={estado.pop === "avatar"}
          className="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:gap-2 tw:rounded-md tw:px-1 tw:text-ink tw:outline-none tw:focus-visible:shadow-foco"
          onClick={() => alternarPop("avatar")}
        >
          <AvatarDaConta login={login} imagem={estado.usuario.avatar} />
          <span className="tw:max-w-32 tw:truncate tw:font-medium">{login}</span>
        </Button>
        {usuarios.length > 1 ? (
          <BotaoDeIcone
            rotulo="Trocar de usuário"
            data-fx-trocar=""
            aria-haspopup="menu"
            aria-expanded={estado.pop === "troca"}
            className="tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:shadow-foco"
            onClick={() => alternarPop("troca")}
          >
            <ArrowRightLeft size={15} aria-hidden="true" />
          </BotaoDeIcone>
        ) : null}
      </div>
    </div>
  );
}

function Topo() {
  const numero = ganchos.contagem();
  return (
    <header className="tw:flex tw:h-13 tw:min-w-0 tw:items-center tw:gap-2 tw:border-b tw:border-line tw:bg-paper tw:pl-2 tw:pr-3">
      <BotaoDeIcone
        rotulo={estado.recolhida ? "Expandir o menu" : "Recolher o menu"}
        data-fx-recolher=""
        aria-pressed={estado.recolhida}
        onClick={alternarRecolhida}
      >
        <PanelLeft size={18} aria-hidden="true" />
      </BotaoDeIcone>
      <span aria-hidden="true" className="tw:h-4 tw:w-px tw:shrink-0 tw:bg-line" />
      <Empresa />
      <Button
        data-fx-pesquisar=""
        aria-label="Pesquisar o menu"
        className="tw:flex tw:h-8 tw:w-56 tw:shrink-0 tw:items-center tw:gap-2 tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-header tw:px-2.5 tw:text-muted tw:outline-none tw:hover:border-scroll-handle tw:hover:text-ink tw:focus-visible:shadow-foco"
        onClick={abrirPaleta}
      >
        <Search size={15} aria-hidden="true" className="tw:shrink-0" />
        <span className="tw:flex-1 tw:text-left">Pesquisar…</span>
        <kbd data-fx-tecla="">Ctrl K</kbd>
      </Button>
      <BotaoDeIcone
        rotulo="Apps"
        data-fx-apps=""
        hidden={grupoApps() == null}
        aria-haspopup="menu"
        aria-expanded={estado.pop === "apps"}
        onClick={() => alternarPop("apps")}
      >
        <LayoutGrid size={18} aria-hidden="true" />
      </BotaoDeIcone>
      <BotaoDeIcone
        rotulo="Alertas"
        data-fx-sino=""
        aria-haspopup="dialog"
        aria-expanded={estado.pop === "sino"}
        className={BOTAO_DE_ICONE + " tw:relative"}
        onClick={alternarSino}
      >
        <Bell size={18} aria-hidden="true" />
        <span
          data-fx-sino-contagem=""
          hidden={numero === ""}
          aria-hidden="true"
          className="tw:pointer-events-none tw:absolute tw:top-0.5 tw:right-0.5 tw:min-w-3.5 tw:rounded-full tw:bg-accent tw:px-0.5 tw:text-center tw:text-cromado-rotulo tw:font-semibold tw:text-on-accent"
        >
          {numero}
        </span>
      </BotaoDeIcone>
      <Conta />
    </header>
  );
}

// ---------------------------------------------------------------------------------------
// Faixa de abas. Fica fora do #desktop e não usa a classe .tabs: o C.R.M. chama $('.tabs')
// na página inteira. As abas se arrastam para mudar de ordem e se fecham no x; o Tabs do
// UI SDK não arrasta, por isso a aba é um elemento role="tab" e o x é um Button.

function Faixa() {
  const ref = useRef<HTMLDivElement>(null);

  // A roda do mouse rola a faixa de lado quando as abas não cabem.
  useEffect(() => {
    const faixa = ref.current;
    if (!faixa) return;
    const rolar = (evento: WheelEvent) => {
      if (evento.deltaX || !evento.deltaY || faixa.scrollWidth <= faixa.clientWidth) return;
      evento.preventDefault();
      faixa.scrollLeft += evento.deltaY;
    };
    faixa.addEventListener("wheel", rolar, { passive: false });
    return () => faixa.removeEventListener("wheel", rolar);
  }, []);

  // Depois de pintar, rola a faixa até a aba visível caber nela.
  useLayoutEffect(() => {
    const faixa = ref.current;
    if (!faixa || estado.visivel == null) return;
    const aba = Array.from(faixa.children).find((filho) => filho.getAttribute("data-fx-aba") === estado.visivel);
    if (!aba) return;
    const fora = faixa.getBoundingClientRect();
    const dentro = aba.getBoundingClientRect();
    if (dentro.left < fora.left) faixa.scrollLeft -= fora.left - dentro.left;
    else if (dentro.right > fora.right) faixa.scrollLeft += dentro.right - fora.right;
  });

  function aoArrastar(evento: DragEvent, raiz: string) {
    if ((evento.target as Element).closest("[data-fx-fechar]")) {
      evento.preventDefault();
      return;
    }
    estado.arrastando = raiz;
    evento.dataTransfer.effectAllowed = "move";
    evento.dataTransfer.setData("text/plain", raiz);
  }

  return (
    <div ref={ref} id="fx-faixa" role="tablist" aria-label="Telas abertas" className="tw:flex tw:h-10 tw:min-w-0 tw:items-center tw:gap-1 tw:overflow-x-auto tw:bg-canvas tw:px-2">
      {estado.abas.map((aba) => {
        const ativa = aba.raiz === estado.visivel;
        const entrada = entradaDaRaiz(aba.raiz);
        return (
          <div
            key={aba.raiz}
            role="tab"
            draggable="true"
            data-fx-aba={aba.raiz}
            aria-selected={ativa}
            title={aba.titulo}
            className={
              "tw:group tw:flex tw:h-(--fx-aba) tw:max-w-56 tw:shrink-0 tw:cursor-default tw:select-none tw:items-center tw:gap-1.5 tw:rounded-md tw:pl-2.5 tw:pr-1 " +
              (ativa ? "tw:bg-paper tw:text-ink tw:shadow-superficie" : "tw:text-muted tw:hover:bg-hover tw:hover:text-ink")
            }
            onClick={() => mostrarAba(aba.raiz)}
            onDragStart={(evento) => aoArrastar(evento, aba.raiz)}
            onDragOver={(evento) => {
              if (!estado.arrastando) return;
              evento.preventDefault();
              evento.dataTransfer.dropEffect = "move";
            }}
            onDrop={(evento) => {
              if (!estado.arrastando) return;
              evento.preventDefault();
              soltarAba(aba.raiz);
            }}
            onDragEnd={() => {
              estado.arrastando = null;
            }}
          >
            {entrada ? <IconeDoGrupo chave={entrada.chave} tamanho={14} className={ativa ? "tw:shrink-0 tw:text-accent" : "tw:shrink-0"} /> : null}
            <span className={"tw:min-w-0 tw:flex-1 tw:truncate tw:text-left" + (ativa ? " tw:font-medium" : "")}>{aba.titulo}</span>
            <Button
              data-fx-fechar={aba.raiz}
              aria-label={"Fechar " + aba.titulo}
              className={
                "tw:grid tw:size-5 tw:shrink-0 tw:place-items-center tw:rounded tw:text-muted tw:outline-none tw:hover:bg-hover tw:hover:text-ink tw:focus-visible:shadow-foco" +
                (ativa ? "" : " tw:opacity-0 tw:group-hover:opacity-100 tw:focus-visible:opacity-100")
              }
              onClick={(evento) => {
                evento.stopPropagation();
                fecharTela(aba.raiz);
              }}
            >
              <X size={12} aria-hidden="true" />
            </Button>
          </div>
        );
      })}
    </div>
  );
}

// ---------------------------------------------------------------------------------------
// Flutuantes: o Menu do UI SDK, aberto pelo estado. Cada um se pendura no controle que o
// abre; o Menu cuida do foco, das setas, do Esc e do clique fora, e avisa ao fechar.

const CONTEUDO_DO_MENU =
  "tw:z-200002 tw:max-h-(--available-height) tw:overflow-auto tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante tw:outline-none";
const ROTULO_DO_MENU =
  "tw:px-2 tw:pb-1 tw:pt-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted";
const ITEM_DO_MENU =
  "tw:flex tw:w-full tw:cursor-default tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink tw:outline-none tw:data-highlighted:bg-hover tw:data-checked:font-medium";
const SEPARADOR = "tw:mx-1 tw:my-1.5 tw:h-px tw:bg-line";

function Flutuante({ pop, ancora, rotulo, largura, side = "bottom", align = "end", children }: {
  pop: Pop;
  ancora: string;
  rotulo: string;
  largura: string;
  side?: "bottom" | "right";
  align?: "start" | "end";
  children: ReactNode;
}) {
  const aberto = estado.pop === pop;
  // O botão que abre não é um MenuTrigger (o menu é controlado pelo estado), então o menu
  // não puxa o foco sozinho. O foco entra no conteúdo para as setas, o Enter e o Tab
  // andarem pelos itens, como num menu aberto pelo gatilho.
  useEffect(() => {
    if (!aberto) return;
    const quadro = window.requestAnimationFrame(() => {
      const conteudo = document.querySelector<HTMLElement>('[data-fx-pop][aria-label="' + rotulo + '"]');
      if (conteudo && !conteudo.contains(document.activeElement)) conteudo.focus({ preventScroll: true });
    });
    return () => window.cancelAnimationFrame(quadro);
  }, [aberto, rotulo]);
  return (
    <Menu
      open={aberto}
      onOpenChange={(aberto) => {
        if (!aberto && estado.pop === pop) fecharPops();
      }}
    >
      <MenuContent
        data-fx-pop=""
        aria-label={rotulo}
        anchor={ancora}
        // O foco volta ao controle que abriu, a não ser que a escolha tenha aberto a pergunta.
        finalFocus={estado.pergunta ? "none" : ancora} side={side} align={align} sideOffset={side === "right" ? 8 : 4} className={CONTEUDO_DO_MENU + " " + largura}>
        {children}
      </MenuContent>
    </Menu>
  );
}

/** A entrada do menu dentro de um flutuante (Apps, grupo da sidebar recolhida). */
function ItemDoMenu({ entrada }: { entrada: Entrada }) {
  const ativo = ehAVisivel(entrada);
  return (
    <MenuItem
      {...destino(entrada)}
      aria-current={ativo ? "page" : undefined}
      className={ITEM_DO_MENU + (ativo ? " tw:bg-accent-soft tw:font-medium tw:text-accent" : "")}
      onSelect={(evento) => escolher(entrada, evento as unknown as MouseEvent)}
    >
      <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{entrada.nome}</span>
      {entrada.atalho ? <kbd data-fx-tecla="">{entrada.atalho}</kbd> : null}
      {abreFora(entrada) ? (
        <MenuItemIcon>
          <ExternalLink size={12} aria-hidden="true" className="tw:shrink-0 tw:opacity-60" />
        </MenuItemIcon>
      ) : null}
    </MenuItem>
  );
}

type Opcao = { valor: string; nome: string; icone?: LucideIcon };

const PASSOS: Opcao[] = [
  { valor: "12", nome: "Pequeno" },
  { valor: "13", nome: "Médio" },
  { valor: "14", nome: "Grande" },
];

const TEMAS: Opcao[] = [
  { valor: "claro", nome: "Claro", icone: Sun },
  { valor: "escuro", nome: "Escuro", icone: Moon },
  { valor: "sistema", nome: "Do sistema", icone: Monitor },
];

const SEGMENTO =
  "tw:relative tw:z-10 tw:flex tw:h-6 tw:min-w-6 tw:cursor-default tw:items-center tw:justify-center tw:rounded-md tw:px-1.5 tw:text-cromado-rotulo tw:text-muted tw:outline-none tw:data-checked:font-medium tw:data-checked:text-ink tw:hover:text-ink";

/**
 * Uma linha do menu com um switch à direita (tema, densidade). A linha é um item do menu:
 * as setas para cima e para baixo chegam nela, e com ela realçada as setas para os lados
 * trocam a opção. O clique vai direto no segmento.
 */
function Preferencia({ rotulo, icone: Icone, valor, opcoes, dataDaOpcao, aoEscolher }: {
  rotulo: string;
  icone: LucideIcon;
  valor: string;
  opcoes: Opcao[];
  dataDaOpcao: string;
  aoEscolher: (valor: string) => void;
}) {
  const atual = opcoes.find((opcao) => opcao.valor === valor) ?? opcoes[0]!;
  const andar = (passo: number) => {
    const indice = opcoes.findIndex((opcao) => opcao.valor === atual.valor);
    const proxima = opcoes[indice + passo];
    if (proxima) aoEscolher(proxima.valor);
  };
  return (
    <MenuItem
      closeOnSelect={false}
      aria-label={rotulo + ": " + atual.nome}
      data-fx-preferencia={rotulo.toLowerCase()}
      className={ITEM_DO_MENU + " tw:py-1"}
      onSelect={(evento) => evento.preventDefault()}
      onKeyDown={(evento) => {
        if (evento.key !== "ArrowLeft" && evento.key !== "ArrowRight") return;
        evento.preventDefault();
        evento.stopPropagation();
        andar(evento.key === "ArrowRight" ? 1 : -1);
      }}
    >
      <MenuItemIcon>
        <Icone size={16} aria-hidden="true" className="tw:text-muted" />
      </MenuItemIcon>
      <span className="tw:flex-1">{rotulo}</span>
      <SegmentedControl
        aria-hidden="true"
        value={atual.valor}
        onValueChange={(proximo) => {
          if (proximo) aoEscolher(proximo);
        }}
        className="tw:relative tw:isolate tw:inline-flex tw:items-center tw:gap-0.5 tw:rounded-lg tw:border tw:border-solid tw:border-line tw:bg-canvas tw:p-0.5"
        onPointerDown={(evento) => evento.stopPropagation()}
      >
        <SegmentedControlIndicator className="tw:absolute tw:top-(--segmented-control-indicator-top) tw:left-(--segmented-control-indicator-left) tw:h-(--segmented-control-indicator-height) tw:w-(--segmented-control-indicator-width) tw:rounded-md tw:bg-paper tw:shadow-superficie tw:transition-all tw:duration-200 tw:not-data-visible:hidden tw:data-[activation-direction=none]:transition-none" />
        {opcoes.map((opcao) => {
          const Desenho = opcao.icone;
          return (
            <SegmentedControlItem
              key={opcao.valor}
              value={opcao.valor}
              tabIndex={-1}
              title={opcao.nome}
              {...{ [dataDaOpcao]: opcao.valor }}
              className={SEGMENTO}
            >
              {Desenho ? <Desenho size={14} aria-hidden="true" /> : opcao.nome}
            </SegmentedControlItem>
          );
        })}
      </SegmentedControl>
    </MenuItem>
  );
}

function Marcado() {
  return (
    <MenuItemIndicator className="tw:ml-auto tw:shrink-0 tw:text-accent">
      <Check size={15} aria-hidden="true" />
    </MenuItemIndicator>
  );
}

function Flutuantes() {
  const conta = ganchos.conta();
  const apps = grupoApps();
  const loja = entradaDaLoja();
  const grupo = grupoDaChave(estado.grupoDoPop);
  return (
    <>
      <Flutuante pop="empresa" ancora="[data-fx-empresa]" rotulo="Empresas" largura="tw:w-72" align="start">
        <MenuRadioGroup value={conta.empresaAtual} onValueChange={(id) => ganchos.trocarEmpresa(id)}>
          <MenuGroupLabel className={ROTULO_DO_MENU}>Empresas</MenuGroupLabel>
          {conta.empresas.map((empresa) => (
            <MenuRadioItem key={empresa.id} value={String(empresa.id)} closeOnSelect data-fx-empresa-item={empresa.id} className={ITEM_DO_MENU}>
              <span className="tw:min-w-0 tw:flex-1 tw:truncate">{empresa.nome}</span>
              <Marcado />
            </MenuRadioItem>
          ))}
        </MenuRadioGroup>
      </Flutuante>

      <Flutuante pop="troca" ancora="[data-fx-trocar]" rotulo="Trocar de usuário" largura="tw:w-64">
        <MenuRadioGroup value={conta.usuarioAtual} onValueChange={(id) => ganchos.trocarUsuario(id)}>
          {conta.usuarios.map((usuario) => (
            <MenuRadioItem key={usuario.id} value={String(usuario.id)} closeOnSelect data-fx-usuario-item={usuario.id} className={ITEM_DO_MENU}>
              <AvatarDaConta login={usuario.login} />
              <span className="tw:min-w-0 tw:flex-1 tw:truncate">{usuario.login}</span>
              <Marcado />
            </MenuRadioItem>
          ))}
        </MenuRadioGroup>
      </Flutuante>

      <Flutuante pop="avatar" ancora="#fx-avatar" rotulo="Usuário" largura="tw:w-72">
        <div className="tw:flex tw:items-center tw:gap-3 tw:px-2 tw:pt-1.5 tw:pb-2">
          <AvatarDaConta login={loginDaSessao()} imagem={estado.usuario.avatar} grande />
          <div className="tw:min-w-0">
            {/* O nome de quem está na sessão; sem nome gravado, o login. O perfil é o desta empresa. */}
            <p className="tw:m-0 tw:truncate tw:text-cromado-titulo tw:font-semibold tw:text-ink">{estado.usuario.nome || loginDaSessao()}</p>
            <p className="tw:m-0 tw:truncate tw:text-muted">{conta.perfil}</p>
          </div>
        </div>
        <MenuSeparator className={SEPARADOR} />
        {/* O próprio cadastro, sem permissão: abre a janela do usuário (ADR 0033). A conta que a
            rota não reconhece (a 63) não tem o item. */}
        {estado.usuario.semCadastro ? null : (
          <>
            <MenuItem data-fx-meu-usuario="" className={ITEM_DO_MENU} onSelect={abrirJanelaDoUsuario}>
              <MenuItemIcon>
                <UserRound size={16} aria-hidden="true" className="tw:text-muted" />
              </MenuItemIcon>
              <span>Usuário</span>
            </MenuItem>
            <MenuSeparator className={SEPARADOR} />
          </>
        )}
        <Preferencia
          rotulo="Tema"
          icone={Palette}
          valor={estado.tema}
          opcoes={TEMAS}
          dataDaOpcao="data-fx-tema-opcao"
          aoEscolher={(tema) => escolherTema(tema as Tema)}
        />
        {/* Escolher o passo grava o campo da tela de configuração e a página abre de novo nele. */}
        <Preferencia
          rotulo="Densidade"
          icone={Rows3}
          valor={conta.passo}
          opcoes={PASSOS}
          dataDaOpcao="data-fx-passo"
          aoEscolher={(passo) => ganchos.densidade(passo as Conta["passo"])}
        />
        <MenuSeparator className={SEPARADOR} />
        <MenuItem
          data-fx-sair=""
          className={ITEM_DO_MENU}
          onSelect={() => {
            window.location.href = "/logout";
          }}
        >
          <MenuItemIcon>
            <LogOut size={16} aria-hidden="true" className="tw:text-muted" />
          </MenuItemIcon>
          <span>Sair</span>
        </MenuItem>
      </Flutuante>

      {/* O grupo Apps abre pelo botão ao lado do sino, com a Loja de apps no pé. Cada item
          abre o endereço de hoje numa aba nova do navegador. */}
      <Flutuante pop="apps" ancora="[data-fx-apps]" rotulo="Apps" largura="tw:w-64">
        <MenuGroup>
          <MenuGroupLabel className={ROTULO_DO_MENU}>Apps</MenuGroupLabel>
          {apps?.entradas.map((entrada) => <ItemDoMenu key={entrada.tela ?? entrada.acao ?? entrada.nome} entrada={entrada} />)}
        </MenuGroup>
        {apps && loja ? (
          <>
            <MenuSeparator className={SEPARADOR} />
            <ItemDoMenu entrada={loja} />
          </>
        ) : null}
      </Flutuante>

      <Flutuante
        pop="grupo"
        ancora={'[data-fx-grupo-titulo="' + (estado.grupoDoPop ?? "") + '"]'}
        rotulo={grupo?.nome ?? ""}
        largura="tw:w-60"
        side="right"
        align="start"
      >
        <MenuGroup>
          <MenuGroupLabel className={ROTULO_DO_MENU}>{grupo?.nome}</MenuGroupLabel>
          {grupo?.entradas.map((entrada) => <ItemDoMenu key={entrada.tela ?? entrada.acao ?? entrada.nome} entrada={entrada} />)}
        </MenuGroup>
      </Flutuante>
    </>
  );
}

// ---------------------------------------------------------------------------------------
// Paleta: um Dialog com o Command do UI SDK, que pesquisa o menu do perfil (Apps e a loja
// também). O filtro é o do shell: sem acento, no nome da entrada ou do grupo.

function itensDaPaleta(): { grupo: string; entradas: Entrada[] }[] {
  const chave = dobrar(estado.paleta.filtro.trim());
  const lista: { grupo: string; entradas: Entrada[] }[] = [];
  for (const grupo of gruposDoMenu()) {
    const doGrupo = !chave || dobrar(grupo.nome).includes(chave);
    const entradas = grupo.entradas.filter((entrada) => doGrupo || dobrar(entrada.nome).includes(chave));
    if (entradas.length) lista.push({ grupo: grupo.nome, entradas });
  }
  return lista;
}

const RODAPE_DA_PALETA = (
  <div aria-hidden="true" className="tw:flex tw:items-center tw:gap-4 tw:border-t tw:border-line tw:bg-header tw:px-3.5 tw:py-2 tw:text-cromado-rotulo tw:text-muted">
    <span><kbd data-fx-tecla="">↑</kbd> <kbd data-fx-tecla="">↓</kbd> navegar</span>
    <span><kbd data-fx-tecla="">Enter</kbd> abrir</span>
    <span><kbd data-fx-tecla="">Esc</kbd> fechar</span>
  </div>
);

function Paleta() {
  const [, setMedida] = useState(0);
  useEffect(() => {
    const medir = () => setMedida((n) => n + 1);
    window.addEventListener("resize", medir);
    return () => window.removeEventListener("resize", medir);
  }, []);
  const grupos = itensDaPaleta();
  const entradas = new Map<string, Entrada>();
  let indice = 0;

  // A paleta fica no meio da área, não da janela do navegador.
  const area = estado.paleta.aberta ? document.getElementById("fx-area")?.getBoundingClientRect() : undefined;
  const posicao = area
    ? { left: area.left + area.width / 2 + "px", top: area.top + area.height / 2 + "px", transform: "translate(-50%, -50%)" }
    : undefined;

  return (
    <Dialog
      open={estado.paleta.aberta}
      onOpenChange={(aberta) => {
        if (!aberta) fecharPaleta();
      }}
    >
      <DialogBackdrop className="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/40" />
      <DialogContent
        initialFocus="#fx-paleta-filtro"
        style={posicao}
        className="tw:fixed tw:z-200001 tw:m-0 tw:flex tw:w-[min(560px,calc(100%-32px))] tw:max-h-[min(540px,68vh)] tw:flex-col tw:overflow-hidden tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-0 tw:text-cromado tw:text-ink tw:shadow-flutuante tw:outline-none"
        // Esc fecha a paleta mesmo com texto no filtro (o Command só limparia o texto).
        onKeyDownCapture={(evento) => {
          if (evento.key !== "Escape") return;
          evento.preventDefault();
          evento.stopPropagation();
          fecharPaleta();
        }}
      >
        <DialogTitle className="tw:sr-only">Pesquisar o menu</DialogTitle>
        <div id="fx-paleta" className="tw:contents">
          <Command
            filter={false}
            query={estado.paleta.filtro}
            onQueryChange={(texto) => {
              estado.paleta.filtro = texto;
              mudou();
            }}
            onAction={(valor) => {
              const entrada = entradas.get(valor);
              if (entrada) escolher(entrada);
            }}
            className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col"
          >
            <div className="tw:flex tw:items-center tw:gap-2.5 tw:border-b tw:border-line tw:px-3.5 tw:text-muted">
              <Search size={16} aria-hidden="true" className="tw:shrink-0" />
              <CommandInput
                id="fx-paleta-filtro"
                placeholder="Filtrar o menu"
                aria-label="Filtrar o menu"
                className="tw:w-full tw:bg-paper tw:py-3.5 tw:text-cromado-titulo tw:text-ink tw:outline-none"
              />
            </div>
            <CommandEmpty className="tw:m-0 tw:px-3.5 tw:py-4 tw:text-muted">Não há item</CommandEmpty>
            <CommandList id="fx-paleta-lista" className="tw:min-h-0 tw:flex-1 tw:overflow-auto tw:py-1.5">
              {grupos.map(({ grupo, entradas: doGrupo }) => (
                <CommandGroup key={grupo}>
                  <CommandGroupLabel className="tw:m-0 tw:px-3.5 tw:pb-0.5 tw:pt-2.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
                    {grupo}
                  </CommandGroupLabel>
                  {doGrupo.map((entrada) => {
                    const valor = String(indice++);
                    entradas.set(valor, entrada);
                    return (
                      <CommandItem
                        key={valor}
                        value={valor}
                        label={entrada.nome}
                        {...destino(entrada)}
                        data-fx-paleta-item={valor}
                        className="tw:group tw:mx-1.5 tw:flex tw:w-[calc(100%-0.75rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink tw:data-highlighted:bg-accent-soft tw:data-highlighted:text-accent"
                      >
                        <CommandItemIcon>
                          <IconeDoGrupo chave={chaveDoGrupo(grupo)} tamanho={15} className="tw:shrink-0 tw:text-muted tw:group-data-highlighted:text-accent" />
                        </CommandItemIcon>
                        <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{entrada.nome}</span>
                        {entrada.atalho ? <kbd data-fx-tecla="">{entrada.atalho}</kbd> : null}
                      </CommandItem>
                    );
                  })}
                </CommandGroup>
              ))}
            </CommandList>
          </Command>
          {RODAPE_DA_PALETA}
        </div>
      </DialogContent>
    </Dialog>
  );
}

// ---------------------------------------------------------------------------------------
// Pergunta antes do que não se desfaz: o AlertDialog do UI SDK, com o foco em Voltar, a
// resposta que não perde nada. Esc também é Voltar.

function Pergunta() {
  const pergunta = estado.pergunta;
  return (
    <AlertDialog
      open={pergunta != null}
      onOpenChange={(aberta) => {
        if (!aberta) fecharPergunta();
      }}
    >
      <AlertDialogBackdrop className="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/40" />
      <AlertDialogContent
        id="fx-pergunta"
        initialFocus="[data-fx-pergunta-voltar]"
        className="tw:fixed tw:top-1/2 tw:left-1/2 tw:z-200001 tw:m-0 tw:flex tw:w-[min(440px,calc(100%-32px))] tw:-translate-x-1/2 tw:-translate-y-1/2 tw:flex-col tw:gap-3 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-4 tw:font-sans tw:text-cromado tw:text-ink tw:shadow-flutuante tw:outline-none"
      >
        <AlertDialogTitle className="tw:m-0 tw:text-cromado-titulo tw:font-semibold">{pergunta?.titulo}</AlertDialogTitle>
        <AlertDialogDescription render={<div />} className="tw:flex tw:flex-col tw:gap-2">
          <p className="tw:m-0 tw:text-muted">{pergunta?.texto}</p>
          <ul className="tw:m-0 tw:max-h-40 tw:list-none tw:overflow-auto tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-header tw:p-0">
            {pergunta?.itens.map((item, posicao) => (
              <li key={posicao} className="tw:truncate tw:border-0 tw:border-b tw:border-solid tw:border-grid-line tw:px-2.5 tw:py-1.5 tw:font-medium tw:last:border-b-0">
                {item}
              </li>
            ))}
          </ul>
        </AlertDialogDescription>
        <div className="tw:flex tw:justify-end tw:gap-1.5">
          <AlertDialogClose data-fx-pergunta-voltar="" className={classesDoBotao("padrao")}>
            Voltar
          </AlertDialogClose>
          <AlertDialogClose
            data-fx-pergunta-confirmar=""
            value="confirmar"
            className={classesDoBotao("perigo")}
            onClick={() => {
              const seguir = pergunta?.aoConfirmar;
              fecharPergunta();
              seguir?.();
            }}
          >
            {pergunta?.confirmar}
          </AlertDialogClose>
        </div>
      </AlertDialogContent>
    </AlertDialog>
  );
}

// ---------------------------------------------------------------------------------------
// A janela do usuário: o cadastro de quem está na sessão, solto da aba (ADR 0033). Fica no
// body, fora do #fx-shell, para passar por cima do #desktop, onde o diálogo do legado abre
// numa camada acima do chrome. Não tem véu: a aba de trás continua alcançável, e a janela
// fica até a pessoa fechar. O shell dá só a moldura: o desenho de dentro (livres/cad/usuario,
// montado por usuario.ts) traz o cabeçalho, o fechar e as ações. Esc pede o fechamento a ele,
// que pergunta antes se há alteração não gravada. A altura acompanha o conteúdo.

const EDITAVEL_DA_JANELA = "input:not([type='hidden']):not([readonly]):not([disabled]), textarea:not([readonly])";

function JanelaDoUsuario() {
  const { janelaAberta: aberta, pedidosDeAbrir } = estado.usuario;
  const quadro = useRef<HTMLElement>(null);
  const corpo = useRef<HTMLDivElement>(null);
  // Onde o foco estava quando a janela foi pedida, para voltar ao fechar.
  const voltarPara = useRef<HTMLElement | null>(null);
  const [, setMedida] = useState(0);
  useEffect(() => {
    const medir = () => setMedida((n) => n + 1);
    window.addEventListener("resize", medir);
    return () => window.removeEventListener("resize", medir);
  }, []);

  useEffect(() => {
    if (!aberta || !corpo.current) return;
    return montarJanelaDoUsuario(corpo.current);
  }, [aberta]);

  // Abrir de novo traz a janela: o foco volta para o primeiro campo dela. Na primeira vez a
  // ficha põe o foco sozinha, quando chega.
  useEffect(() => {
    const janela = quadro.current;
    if (!aberta || !janela || janela.contains(document.activeElement)) return;
    if (document.activeElement instanceof HTMLElement) voltarPara.current = document.activeElement;
    (janela.querySelector<HTMLElement>(EDITAVEL_DA_JANELA) ?? janela).focus({ preventScroll: true });
  }, [aberta, pedidosDeAbrir]);

  // Ao fechar, o foco volta para onde estava. Se era o item do flutuante, que já saiu, vai para
  // o botão do topo que o abriu.
  useEffect(() => {
    if (aberta) return;
    const antes = voltarPara.current;
    voltarPara.current = null;
    if (!antes) return;
    const alvo = antes.isConnected ? antes : document.querySelector<HTMLElement>("[data-fx-avatar]");
    alvo?.focus({ preventScroll: true });
  }, [aberta]);

  if (!aberta) return null;
  // A janela fica sobre a área das abas, não sobre a sidebar nem o topo.
  const area = document.getElementById("fx-area")?.getBoundingClientRect();
  const posicao = area
    ? {
        top: area.top + 12 + "px",
        left: area.left + area.width / 2 + "px",
        width: Math.max(320, Math.min(760, area.width - 24)) + "px",
        maxHeight: Math.max(240, area.height - 24) + "px",
        transform: "translateX(-50%)",
      }
    : undefined;

  return createPortal(
    <section
      ref={quadro}
      role="dialog"
      aria-modal="false"
      aria-label="Usuário"
      data-fx-janela-usuario=""
      // As teclas que nascem aqui não chegam aos atalhos do Hardness (legado.ts, cercar).
      data-fx-react=""
      tabIndex={-1}
      style={posicao}
      className="tw:fixed tw:z-1000 tw:flex tw:flex-col tw:overflow-hidden tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:font-sans tw:text-cromado tw:text-ink tw:shadow-flutuante tw:outline-none"
      onKeyDown={(evento) => {
        if (evento.key !== "Escape" || evento.defaultPrevented) return;
        // O Esc de uma janela de dentro da ficha (Alterar senha) é dela.
        const alvo = evento.target as Element;
        if (alvo.closest?.("[role='dialog'], [role='alertdialog']") !== quadro.current) return;
        evento.preventDefault();
        evento.stopPropagation();
        fecharJanelaDoUsuario();
      }}
    >
      {/* O React do shell não preenche este nó: o desenho é montado nele pelo pacote das telas. */}
      <div ref={corpo} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:bg-paper" />
    </section>,
    document.body,
  );
}

// ---------------------------------------------------------------------------------------
// Teclado do shell, na captura: Ctrl+K alterna a paleta. O resto é dos componentes; só o
// sino, que é o painel do Hardness, fecha aqui no Esc e no clique fora.

function aoTecla(evento: KeyboardEvent): void {
  if (estado.pergunta) return;
  if (evento.ctrlKey && !evento.metaKey && !evento.altKey && !evento.shiftKey && evento.key?.toLowerCase() === "k") {
    evento.preventDefault();
    evento.stopPropagation();
    alternarPaleta();
    return;
  }
  if (estado.pop === "sino" && evento.key === "Escape") {
    evento.preventDefault();
    evento.stopPropagation();
    fecharPops();
  }
}

function aoClicarFora(evento: MouseEvent): void {
  if (estado.pop !== "sino" || (evento.target as Element).closest?.("[data-fx-sino], #messageAlert, .ui-datepicker")) return;
  fecharPops();
}

// ---------------------------------------------------------------------------------------

function useEstado(): number {
  const [revisao, setRevisao] = useState(estado.revisao);
  useLayoutEffect(() => ouvir(() => flushSync(() => setRevisao(estado.revisao))), []);
  return revisao;
}

export function AppShell({ raiz }: { raiz: HTMLElement }): ReactElement {
  useEstado();
  useLayoutEffect(() => {
    raiz.toggleAttribute("data-fx-recolhida", estado.recolhida);
  });
  useEffect(() => {
    document.addEventListener("keydown", aoTecla, true);
    document.addEventListener("click", aoClicarFora);
    return () => {
      document.removeEventListener("keydown", aoTecla, true);
      document.removeEventListener("click", aoClicarFora);
    };
  }, []);
  return (
    <>
      <Sidebar />
      <div className="tw:grid tw:min-h-0 tw:min-w-0 tw:grid-rows-[auto_auto_auto_minmax(0,1fr)]">
        <Topo />
        <AvisoDeConexao />
        <Faixa />
        <div id="fx-area" className="tw:relative tw:min-h-0 tw:min-w-0 tw:overflow-hidden" />
      </div>
      <Flutuantes />
      <Paleta />
      <Pergunta />
      <JanelaDoUsuario />
    </>
  );
}
