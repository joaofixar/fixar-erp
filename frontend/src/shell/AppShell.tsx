// O chrome do desktop logado (ADR 0034): a sidebar com o menu, o topo, a faixa de abas e a
// área onde a tela abre, mais os flutuantes (empresa, troca de usuário, conta, Apps, grupo
// da sidebar recolhida), a paleta do Ctrl+K e a pergunta antes de descartar alterações.
//
// Tudo é pintado a partir de estado.ts. O AppShell não fala com o Hardness: o que vem dele
// (quem está logado, o sino, a troca, a ação de uma entrada antiga do menu) chega pelos
// ganchos que legado.ts preenche.
import { Collapsible, CollapsiblePanel, CollapsibleTrigger } from "@ui-sdk/react/collapsible";
import { ScrollArea, ScrollAreaContent, ScrollAreaScrollbar, ScrollAreaThumb, ScrollAreaViewport } from "@ui-sdk/react/scroll-area";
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
  Package,
  PanelLeft,
  ReceiptText,
  Search,
  Settings,
  ShoppingCart,
  Users,
  Wallet,
  X,
  type LucideIcon,
} from "lucide-react";
import { useEffect, useLayoutEffect, useRef, useState, type DragEvent, type MouseEvent as EventoDoMouse, type ReactNode } from "react";
import { createPortal, flushSync } from "react-dom";
import {
  alternarGrupo,
  alternarGrupoNoPop,
  alternarPaleta,
  alternarPop,
  alternarRecolhida,
  alternarSino,
  abrirPaleta,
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
} from "./estado";
import {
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

const POP =
  "tw:fixed tw:z-200002 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante";
const ROTULO_DO_POP =
  "tw:px-2 tw:pb-1 tw:pt-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted";
const INICIAL =
  "tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded-full tw:bg-accent tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:text-on-accent";
const BOTAO_DO_TOPO =
  "tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-hover tw:hover:text-ink";

/** Abre o destino da entrada: tela nova vira aba; tela do legado roda a ação dele. */
function escolher(entrada: Entrada, evento?: { ctrlKey: boolean }): void {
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

// ---------------------------------------------------------------------------------------
// Sidebar: Início e os grupos do menu, em seções. Recolhida, o clique no grupo abre o pop.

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

/** O item do menu: na sidebar (escura) ou num pop (claro). */
function Item({ entrada, noPop = false }: { entrada: Entrada; noPop?: boolean }) {
  const ativo = ehAVisivel(entrada);
  const classe = noPop
    ? "tw:flex tw:h-8 tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-left " +
      (ativo ? "tw:bg-accent-soft tw:font-medium tw:text-accent" : "tw:text-ink tw:hover:bg-black/5")
    : "tw:flex tw:h-7 tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-left " +
      (ativo ? "tw:bg-white/10 tw:font-medium tw:text-white" : "tw:text-side-muted tw:hover:bg-white/5 tw:hover:text-side-ink");
  return (
    <button
      type="button"
      data-fx-item=""
      data-fx-tela={entrada.tela}
      data-fx-titulo={entrada.tela ? entrada.nome : undefined}
      data-fx-acao={entrada.tela ? undefined : entrada.acao}
      role={noPop ? "menuitem" : undefined}
      aria-current={ativo ? "page" : undefined}
      className={classe}
      onClick={(evento) => {
        evento.preventDefault();
        escolher(entrada, evento);
      }}
    >
      <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{entrada.nome}</span>
      {entrada.atalho ? <kbd data-fx-tecla="">{entrada.atalho}</kbd> : null}
      {abreFora(entrada) ? <ExternalLink size={12} aria-hidden="true" className="tw:shrink-0 tw:opacity-60" /> : null}
    </button>
  );
}

const GATILHO =
  "tw:mx-2 tw:flex tw:h-8 tw:w-[calc(100%-1rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:text-left";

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
            <ScrollAreaContent>
              <div className="tw:pt-3">
                <button
                  type="button"
                  data-fx-inicio=""
                  title="Início"
                  aria-current={noInicio ? "page" : undefined}
                  className={GATILHO + (noInicio ? " tw:bg-white/10 tw:font-medium tw:text-white" : " tw:text-side-ink tw:hover:bg-white/10")}
                  onClick={(evento) => {
                    evento.preventDefault();
                    irParaInicio();
                  }}
                >
                  <House size={16} aria-hidden="true" className="tw:shrink-0 tw:opacity-90" />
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
    </aside>
  );
}

// ---------------------------------------------------------------------------------------
// Topo: recolher, a empresa em uso, a pesquisa, Apps, o sino e a conta.

function aoClicar(acao: () => void) {
  return (evento: EventoDoMouse) => {
    evento.preventDefault();
    acao();
  };
}

/** Rótulo quando há uma empresa só; com mais de uma, o nome abre a lista da troca. */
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
        <button
          type="button"
          data-fx-empresa=""
          className="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:text-ink tw:hover:bg-black/5"
          title={conta.empresa}
          aria-label={"Empresa: " + conta.empresa + ". Trocar de empresa"}
          aria-haspopup="listbox"
          aria-expanded={estado.pop === "empresa"}
          onClick={aoClicar(() => alternarPop("empresa"))}
        >
          {miolo}
          <ChevronsUpDown size={14} aria-hidden="true" className="tw:shrink-0 tw:text-muted" />
        </button>
      )}
    </div>
  );
}

function Conta() {
  const { login, usuarios } = ganchos.conta();
  return (
    <div id="fx-avatar" className="tw:relative tw:flex tw:shrink-0 tw:items-center">
      <div className="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:rounded-md tw:pr-0.5 tw:hover:bg-hover">
        <button
          type="button"
          data-fx-avatar=""
          aria-label={"Usuário " + login}
          aria-haspopup="menu"
          aria-expanded={estado.pop === "avatar"}
          className="tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:gap-2 tw:rounded-md tw:px-1 tw:text-ink"
          onClick={aoClicar(() => alternarPop("avatar"))}
        >
          <span aria-hidden="true" className={INICIAL}>{login.charAt(0).toUpperCase()}</span>
          <span className="tw:max-w-32 tw:truncate tw:font-medium">{login}</span>
        </button>
        {usuarios.length > 1 ? (
          <button
            type="button"
            data-fx-trocar=""
            aria-label="Trocar de usuário"
            title="Trocar de usuário"
            aria-haspopup="menu"
            aria-expanded={estado.pop === "troca"}
            className="tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-hover tw:hover:text-ink"
            onClick={aoClicar(() => alternarPop("troca"))}
          >
            <ArrowRightLeft size={15} aria-hidden="true" />
          </button>
        ) : null}
      </div>
    </div>
  );
}

function Topo() {
  const numero = ganchos.contagem();
  const recolher = estado.recolhida ? "Expandir o menu" : "Recolher o menu";
  return (
    <header className="tw:flex tw:h-13 tw:min-w-0 tw:items-center tw:gap-2 tw:border-b tw:border-line tw:bg-paper tw:pl-2 tw:pr-3">
      <button
        type="button"
        data-fx-recolher=""
        aria-label={recolher}
        title={recolher}
        aria-pressed={estado.recolhida}
        className={BOTAO_DO_TOPO}
        onClick={aoClicar(alternarRecolhida)}
      >
        <PanelLeft size={18} aria-hidden="true" />
      </button>
      <span aria-hidden="true" className="tw:h-4 tw:w-px tw:shrink-0 tw:bg-line" />
      <Empresa />
      <button
        type="button"
        data-fx-pesquisar=""
        aria-label="Pesquisar o menu"
        className="tw:flex tw:h-8 tw:w-56 tw:shrink-0 tw:items-center tw:gap-2 tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-header tw:px-2.5 tw:text-muted tw:hover:border-scroll-handle tw:hover:text-ink"
        onClick={() => {
          // Com a paleta aberta, a lupa devolve o foco ao campo.
          if (estado.paleta.aberta) document.getElementById("fx-paleta-filtro")?.focus();
          else abrirPaleta();
        }}
      >
        <Search size={15} aria-hidden="true" className="tw:shrink-0" />
        <span className="tw:flex-1 tw:text-left">Pesquisar…</span>
        <kbd data-fx-tecla="">Ctrl K</kbd>
      </button>
      <button
        type="button"
        data-fx-apps=""
        hidden={grupoApps() == null}
        aria-label="Apps"
        title="Apps"
        aria-haspopup="menu"
        aria-expanded={estado.pop === "apps"}
        className={BOTAO_DO_TOPO}
        onClick={aoClicar(() => alternarPop("apps"))}
      >
        <LayoutGrid size={18} aria-hidden="true" />
      </button>
      <button
        type="button"
        data-fx-sino=""
        aria-label="Alertas"
        aria-haspopup="dialog"
        aria-expanded={estado.pop === "sino"}
        className={BOTAO_DO_TOPO + " tw:relative"}
        onClick={aoClicar(alternarSino)}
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
      </button>
      <Conta />
    </header>
  );
}

// ---------------------------------------------------------------------------------------
// Faixa de abas. Fica fora do #desktop e não usa a classe .tabs: o C.R.M. chama $('.tabs')
// na página inteira. O nome é o da tela, mesmo quando o miolo mostra outra coisa.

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
            <button
              type="button"
              data-fx-fechar={aba.raiz}
              aria-label={"Fechar " + aba.titulo}
              className={
                "tw:grid tw:size-5 tw:shrink-0 tw:place-items-center tw:rounded tw:text-muted tw:hover:bg-hover tw:hover:text-ink" +
                (ativa ? "" : " tw:opacity-0 tw:group-hover:opacity-100 tw:focus-visible:opacity-100")
              }
              onClick={(evento) => {
                evento.preventDefault();
                evento.stopPropagation();
                fecharTela(aba.raiz);
              }}
            >
              <X size={12} aria-hidden="true" />
            </button>
          </div>
        );
      })}
    </div>
  );
}

// ---------------------------------------------------------------------------------------
// Flutuantes. Nascem no body: o #desktop é uma camada por cima da área, e um menu dentro
// do shell ficaria atrás da janela aberta.

type Lado = "esquerda" | "direita" | "lateral";

function Pop({ ancora, lado, largura, rotulo, papel = "menu", rolar = false, children }: {
  ancora: string;
  lado: Lado;
  largura: string;
  rotulo: string;
  papel?: string;
  rolar?: boolean;
  children: ReactNode;
}) {
  const ref = useRef<HTMLDivElement>(null);
  useLayoutEffect(() => {
    const pop = ref.current;
    const alvo = document.querySelector(ancora);
    if (!pop || !alvo) return;
    const rect = alvo.getBoundingClientRect();
    if (lado === "lateral") {
      const topo = Math.max(8, Math.min(rect.top, window.innerHeight - pop.offsetHeight - 8));
      pop.style.top = topo + "px";
      pop.style.left = rect.right + 8 + "px";
      return;
    }
    pop.style.top = rect.bottom + 4 + "px";
    const esquerda = lado === "direita" ? rect.right - pop.offsetWidth : rect.left;
    pop.style.left = Math.max(8, esquerda) + "px";
  });
  return createPortal(
    <div
      ref={ref}
      data-fx-pop=""
      role={papel}
      aria-label={rotulo}
      className={POP + " " + largura + (rolar ? " tw:max-h-[70vh] tw:overflow-auto" : "")}
    >
      {children}
    </div>,
    document.body,
  );
}

function Opcao({ marcada, papel, dados, aoEscolher, children }: {
  marcada: boolean;
  papel: string;
  dados: Record<string, string>;
  aoEscolher: () => void;
  children: ReactNode;
}) {
  return (
    <button
      type="button"
      role={papel}
      {...dados}
      aria-selected={papel === "option" ? marcada : undefined}
      className={"tw:flex tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink tw:hover:bg-black/5" + (marcada ? " tw:font-medium" : "")}
      onClick={aoClicar(aoEscolher)}
    >
      {children}
      {marcada ? <Check size={15} aria-hidden="true" className="tw:shrink-0 tw:text-accent" /> : null}
    </button>
  );
}

const PASSOS = [
  { passo: "12", nome: "Pequeno" },
  { passo: "13", nome: "Médio" },
  { passo: "14", nome: "Grande" },
] as const;

function PopConta() {
  const conta = ganchos.conta();
  return (
    <Pop ancora="#fx-avatar" lado="direita" largura="tw:w-64" rotulo="Usuário">
      <div className="tw:flex tw:items-center tw:gap-2.5 tw:px-2 tw:py-1.5">
        <span aria-hidden="true" className={INICIAL}>{conta.login.charAt(0).toUpperCase()}</span>
        <div className="tw:min-w-0">
          <p className="tw:m-0 tw:truncate tw:font-semibold tw:text-ink">{conta.login}</p>
          <p className="tw:m-0 tw:truncate tw:text-cromado-rotulo tw:text-muted">{conta.perfil}</p>
        </div>
      </div>
      <div role="separator" className="tw:mx-1 tw:my-1.5 tw:h-px tw:bg-line" />
      <div className={ROTULO_DO_POP}>Densidade</div>
      <div role="group" aria-label="Densidade" className="tw:mx-2 tw:mb-1 tw:grid tw:grid-cols-3 tw:gap-0.5 tw:rounded-md tw:bg-header tw:p-0.5">
        {PASSOS.map((item) => {
          const marcada = item.passo === conta.passo;
          return (
            <button
              key={item.passo}
              type="button"
              role="menuitemradio"
              data-fx-passo={item.passo}
              aria-checked={marcada}
              className={
                "tw:rounded tw:py-1 tw:text-center tw:text-cromado-rotulo " +
                (marcada ? "tw:bg-paper tw:font-medium tw:text-ink tw:shadow-superficie" : "tw:text-muted tw:hover:text-ink")
              }
              onClick={aoClicar(() => {
                if (!marcada) ganchos.densidade(item.passo);
                fecharPops();
              })}
            >
              {item.nome}
            </button>
          );
        })}
      </div>
      <div role="separator" className="tw:mx-1 tw:my-1.5 tw:h-px tw:bg-line" />
      <button
        type="button"
        data-fx-sair=""
        role="menuitem"
        className="tw:flex tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink tw:hover:bg-hover"
        onClick={aoClicar(() => {
          window.location.href = "/logout";
        })}
      >
        <LogOut size={15} aria-hidden="true" className="tw:text-muted" />
        <span>Sair</span>
      </button>
    </Pop>
  );
}

function PopEmpresa() {
  const conta = ganchos.conta();
  return (
    <Pop ancora="[data-fx-empresa]" lado="esquerda" largura="tw:w-72" rotulo="Empresas" papel="listbox">
      <div className={ROTULO_DO_POP}>Empresas</div>
      {conta.empresas.map((empresa) => (
        <Opcao
          key={empresa.id}
          papel="option"
          marcada={String(empresa.id) === conta.empresaAtual}
          dados={{ "data-fx-empresa-item": empresa.id }}
          aoEscolher={() => ganchos.trocarEmpresa(empresa.id)}
        >
          <span className="tw:min-w-0 tw:flex-1 tw:truncate">{empresa.nome}</span>
        </Opcao>
      ))}
    </Pop>
  );
}

function PopTroca() {
  const conta = ganchos.conta();
  return (
    <Pop ancora="[data-fx-trocar]" lado="direita" largura="tw:w-64" rotulo="Trocar de usuário">
      {conta.usuarios.map((usuario) => (
        <Opcao
          key={usuario.id}
          papel="menuitem"
          marcada={String(usuario.id) === conta.usuarioAtual}
          dados={{ "data-fx-usuario-item": usuario.id }}
          aoEscolher={() => ganchos.trocarUsuario(usuario.id)}
        >
          <span aria-hidden="true" className={INICIAL}>{usuario.login.charAt(0)}</span>
          <span className="tw:min-w-0 tw:flex-1 tw:truncate">{usuario.login}</span>
        </Opcao>
      ))}
    </Pop>
  );
}

/** Os itens do grupo, para a sidebar recolhida. */
function PopGrupo() {
  const grupo = grupoDaChave(estado.grupoDoPop);
  if (!grupo) return null;
  return (
    <Pop ancora={'[data-fx-grupo-titulo="' + estado.grupoDoPop + '"]'} lado="lateral" largura="tw:w-60" rotulo={grupo.nome} rolar>
      <div className={ROTULO_DO_POP}>{grupo.nome}</div>
      {grupo.entradas.map((entrada) => (
        <Item key={entrada.tela ?? entrada.acao ?? entrada.nome} entrada={entrada} noPop />
      ))}
    </Pop>
  );
}

// O grupo Apps abre pelo botão ao lado do sino, com a Loja de apps no pé quando o menu tem a
// loja. Cada item abre o endereço de hoje numa aba nova do navegador.
function PopApps() {
  const grupo = grupoApps();
  if (!grupo) return null;
  const loja = entradaDaLoja();
  return (
    <Pop ancora="[data-fx-apps]" lado="direita" largura="tw:w-64" rotulo="Apps" rolar>
      <div className={ROTULO_DO_POP}>Apps</div>
      {grupo.entradas.map((entrada) => (
        <Item key={entrada.tela ?? entrada.acao ?? entrada.nome} entrada={entrada} noPop />
      ))}
      {loja ? (
        <>
          <div className="tw:mx-1 tw:my-1 tw:h-px tw:bg-line" />
          <Item entrada={loja} noPop />
        </>
      ) : null}
    </Pop>
  );
}

function Flutuante() {
  switch (estado.pop) {
    case "empresa":
      return <PopEmpresa />;
    case "troca":
      return <PopTroca />;
    case "avatar":
      return <PopConta />;
    case "grupo":
      return <PopGrupo />;
    case "apps":
      return <PopApps />;
    default:
      // O sino usa o painel do Hardness, não um pop do shell.
      return null;
  }
}

// ---------------------------------------------------------------------------------------
// Paleta: pesquisa o menu do perfil, inclusive Apps e a loja. Esc ou um clique fora fecha.

function itensDaPaleta(): { grupo: string; entrada: Entrada }[] {
  const chave = dobrar(estado.paleta.filtro.trim());
  const lista: { grupo: string; entrada: Entrada }[] = [];
  for (const grupo of gruposDoMenu()) {
    for (const entrada of grupo.entradas) {
      if (!chave || dobrar(entrada.nome).includes(chave) || dobrar(grupo.nome).includes(chave)) {
        lista.push({ grupo: grupo.nome, entrada });
      }
    }
  }
  return lista;
}

function moverDestaque(passo: number): void {
  const total = itensDaPaleta().length;
  const atual = estado.paleta.destaque;
  if (!total || atual < 0) return;
  const proximo = Math.min(total - 1, Math.max(0, atual + passo));
  if (proximo === atual) return;
  estado.paleta.destaque = proximo;
  mudou();
}

function Paleta() {
  const campo = useRef<HTMLInputElement>(null);
  const lista = useRef<HTMLDivElement>(null);
  const [, setMedida] = useState(0);
  const achados = itensDaPaleta();
  if (!achados.length) estado.paleta.destaque = -1;
  else if (estado.paleta.destaque < 0 || estado.paleta.destaque >= achados.length) estado.paleta.destaque = 0;

  useEffect(() => {
    const entrada = campo.current;
    // Ouvinte direto no campo: o evento de input que não sobe também filtra.
    const filtrar = () => {
      estado.paleta.filtro = entrada?.value ?? "";
      estado.paleta.destaque = 0;
      mudou();
    };
    entrada?.addEventListener("input", filtrar);
    entrada?.focus();
    const medir = () => setMedida((n) => n + 1);
    window.addEventListener("resize", medir);
    return () => {
      entrada?.removeEventListener("input", filtrar);
      window.removeEventListener("resize", medir);
    };
  }, []);
  useLayoutEffect(() => {
    lista.current?.querySelector('[aria-selected="true"]')?.scrollIntoView?.({ block: "nearest" });
  });

  // A paleta fica no meio da área, não da janela do navegador.
  const area = document.getElementById("fx-area")?.getBoundingClientRect();
  const posicao = area
    ? { left: area.left + area.width / 2 + "px", top: area.top + area.height / 2 + "px", transform: "translate(-50%, -50%)" }
    : undefined;

  let grupoAnterior = "";
  return createPortal(
    <div id="fx-paleta">
      <div data-fx-paleta-fundo="" className="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/40" onClick={fecharPaleta} />
      <div
        data-fx-paleta-caixa=""
        role="dialog"
        aria-modal="true"
        aria-label="Pesquisar o menu"
        style={posicao}
        className="tw:fixed tw:z-200001 tw:flex tw:w-[min(560px,calc(100%-32px))] tw:max-h-[min(540px,68vh)] tw:flex-col tw:overflow-hidden tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:text-cromado tw:text-ink tw:shadow-flutuante"
      >
        <div className="tw:flex tw:items-center tw:gap-2.5 tw:border-b tw:border-line tw:px-3.5 tw:text-muted">
          <Search size={16} aria-hidden="true" className="tw:shrink-0" />
          <input
            ref={campo}
            id="fx-paleta-filtro"
            type="text"
            autoComplete="off"
            spellCheck={false}
            placeholder="Filtrar o menu"
            aria-label="Filtrar o menu"
            className="tw:w-full tw:bg-paper tw:py-3.5 tw:text-cromado-titulo tw:text-ink tw:outline-none"
          />
        </div>
        <div ref={lista} id="fx-paleta-lista" role="listbox" className="tw:min-h-0 tw:flex-1 tw:overflow-auto tw:py-1.5">
          {!achados.length ? <p className="tw:m-0 tw:px-3.5 tw:py-4 tw:text-muted">Não há item</p> : null}
          {achados.map(({ grupo, entrada }, indice) => {
            const ativo = indice === estado.paleta.destaque;
            const titulo = grupo !== grupoAnterior;
            grupoAnterior = grupo;
            return (
              <div key={grupo + "\u0000" + indice} className="tw:contents">
                {titulo ? (
                  <p className="tw:m-0 tw:px-3.5 tw:pb-0.5 tw:pt-2.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">{grupo}</p>
                ) : null}
                <button
                  type="button"
                  role="option"
                  data-fx-item=""
                  data-fx-paleta-item={indice}
                  data-fx-tela={entrada.tela}
                  data-fx-titulo={entrada.tela ? entrada.nome : undefined}
                  data-fx-acao={entrada.tela ? undefined : entrada.acao}
                  aria-selected={ativo}
                  className={
                    "tw:mx-1.5 tw:flex tw:w-[calc(100%-0.75rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left" +
                    (ativo ? " tw:bg-accent-soft tw:text-accent" : " tw:text-ink")
                  }
                  onClick={(evento) => {
                    evento.preventDefault();
                    escolher(entrada, evento);
                  }}
                >
                  <IconeDoGrupo chave={chaveDoGrupo(grupo)} tamanho={15} className={ativo ? "tw:shrink-0" : "tw:shrink-0 tw:text-muted"} />
                  <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{entrada.nome}</span>
                  {entrada.atalho ? <kbd data-fx-tecla="">{entrada.atalho}</kbd> : null}
                </button>
              </div>
            );
          })}
        </div>
        <div aria-hidden="true" className="tw:flex tw:items-center tw:gap-4 tw:border-t tw:border-line tw:bg-header tw:px-3.5 tw:py-2 tw:text-cromado-rotulo tw:text-muted">
          <span><kbd data-fx-tecla="">↑</kbd> <kbd data-fx-tecla="">↓</kbd> navegar</span>
          <span><kbd data-fx-tecla="">Enter</kbd> abrir</span>
          <span><kbd data-fx-tecla="">Esc</kbd> fechar</span>
        </div>
      </div>
    </div>,
    document.body,
  );
}

// ---------------------------------------------------------------------------------------
// Pergunta: o foco começa em Voltar, a resposta que não perde nada; Esc e o clique fora
// também são Voltar.

const BOTAO_DA_PERGUNTA =
  "tw:h-8 tw:rounded-md tw:border tw:border-solid tw:bg-paper tw:px-3 tw:font-medium tw:outline-none tw:focus-visible:shadow-foco";

function Pergunta() {
  const pergunta = estado.pergunta;
  const voltar = useRef<HTMLButtonElement>(null);
  useLayoutEffect(() => {
    const antes = document.activeElement;
    voltar.current?.focus();
    return () => {
      if (antes instanceof HTMLElement && antes.isConnected) antes.focus();
    };
  }, []);
  if (!pergunta) return null;
  return createPortal(
    <div id="fx-pergunta">
      <div data-fx-pergunta-fundo="" className="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/40" onClick={fecharPergunta} />
      <div
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="fx-pergunta-titulo"
        aria-describedby="fx-pergunta-texto"
        className="tw:fixed tw:top-1/2 tw:left-1/2 tw:z-200001 tw:flex tw:w-[min(440px,calc(100%-32px))] tw:-translate-x-1/2 tw:-translate-y-1/2 tw:flex-col tw:gap-3 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-4 tw:font-sans tw:text-cromado tw:text-ink tw:shadow-flutuante"
      >
        <h2 id="fx-pergunta-titulo" className="tw:m-0 tw:text-cromado-titulo tw:font-semibold">{pergunta.titulo}</h2>
        <div id="fx-pergunta-texto" className="tw:flex tw:flex-col tw:gap-2">
          <p className="tw:m-0 tw:text-muted">{pergunta.texto}</p>
          <ul className="tw:m-0 tw:max-h-40 tw:list-none tw:overflow-auto tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-header tw:p-0">
            {pergunta.itens.map((item, indice) => (
              <li key={indice} className="tw:truncate tw:border-0 tw:border-b tw:border-solid tw:border-grid-line tw:px-2.5 tw:py-1.5 tw:font-medium tw:last:border-b-0">
                {item}
              </li>
            ))}
          </ul>
        </div>
        <div className="tw:flex tw:justify-end tw:gap-1.5">
          <button ref={voltar} type="button" data-fx-pergunta-voltar="" className={BOTAO_DA_PERGUNTA + " tw:border-line-strong tw:text-ink tw:hover:bg-hover"} onClick={fecharPergunta}>
            Voltar
          </button>
          <button
            type="button"
            data-fx-pergunta-confirmar=""
            className={BOTAO_DA_PERGUNTA + " tw:border-danger-line tw:text-danger tw:hover:bg-danger-soft"}
            onClick={() => {
              const seguir = pergunta.aoConfirmar;
              fecharPergunta();
              seguir();
            }}
          >
            {pergunta.confirmar}
          </button>
        </div>
      </div>
    </div>,
    document.body,
  );
}

// ---------------------------------------------------------------------------------------
// Teclado do shell, na captura: Ctrl+K alterna a paleta, Esc fecha o flutuante, as setas e
// o Enter andam na paleta. Com a pergunta aberta o teclado é dela.

function consumir(evento: KeyboardEvent): void {
  evento.preventDefault();
  evento.stopPropagation();
}

function aoTecla(evento: KeyboardEvent): void {
  if (estado.pergunta) {
    if (evento.key === "Escape") {
      consumir(evento);
      fecharPergunta();
    } else if (evento.key === "Tab") {
      // O Tab anda só entre as respostas: o que está atrás não recebe o foco.
      consumir(evento);
      const botoes = Array.from(document.querySelectorAll<HTMLElement>("#fx-pergunta button"));
      const atual = botoes.indexOf(document.activeElement as HTMLElement);
      botoes[(atual + (evento.shiftKey ? -1 : 1) + botoes.length) % botoes.length]?.focus();
    } else {
      evento.stopPropagation();
    }
    return;
  }
  if (evento.ctrlKey && !evento.metaKey && !evento.altKey && !evento.shiftKey && evento.key?.toLowerCase() === "k") {
    consumir(evento);
    alternarPaleta();
    return;
  }
  if (estado.pop && evento.key === "Escape") {
    consumir(evento);
    fecharPops();
    return;
  }
  if (!estado.paleta.aberta) return;
  if (evento.key === "Escape") {
    consumir(evento);
    fecharPaleta();
  } else if (evento.key === "ArrowDown" || evento.key === "ArrowUp") {
    consumir(evento);
    moverDestaque(evento.key === "ArrowDown" ? 1 : -1);
  } else if (evento.key === "Enter") {
    consumir(evento);
    document.querySelector<HTMLElement>('#fx-paleta-lista [aria-selected="true"]')?.click();
  }
}

// Clique fora de um flutuante, ou do controle que o abre, fecha.
const DENTRO_DO_POP =
  "[data-fx-pop], [data-fx-empresa], [data-fx-avatar], [data-fx-trocar], [data-fx-sino], [data-fx-apps], [data-fx-grupo-titulo], #messageAlert, .ui-datepicker";

function aoClicarFora(evento: MouseEvent): void {
  if (!estado.pop || (evento.target as Element).closest?.(DENTRO_DO_POP)) return;
  fecharPops();
}

// ---------------------------------------------------------------------------------------

function useEstado(): number {
  const [revisao, setRevisao] = useState(estado.revisao);
  useLayoutEffect(() => ouvir(() => flushSync(() => setRevisao(estado.revisao))), []);
  return revisao;
}

export function AppShell({ raiz }: { raiz: HTMLElement }) {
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
      <div className="tw:grid tw:min-h-0 tw:min-w-0 tw:grid-rows-[auto_auto_minmax(0,1fr)]">
        <Topo />
        <Faixa />
        <div id="fx-area" className="tw:relative tw:min-h-0 tw:min-w-0 tw:overflow-hidden" />
      </div>
      <Flutuante />
      {estado.paleta.aberta ? <Paleta /> : null}
      {estado.pergunta ? <Pergunta /> : null}
    </>
  );
}
