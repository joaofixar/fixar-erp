// Os flutuantes da bancada: o Menu do UI SDK, aberto pelo estado. Cada um se pendura no
// controle que o abre (topo ou trilho); o Menu cuida do foco, das setas, do Esc e do clique
// fora, e avisa ao fechar.
import { Menu, MenuContent, MenuGroup, MenuGroupLabel, MenuItem, MenuItemIcon, MenuItemIndicator, MenuRadioGroup, MenuRadioItem, MenuSeparator } from "@ui-sdk/react/menu";
import { SegmentedControl, SegmentedControlIndicator, SegmentedControlItem } from "@ui-sdk/react/segmented-control";
import { Check, Droplet, ExternalLink, LogOut, Monitor, Moon, Palette, Rows3, Sun, UserRound, type LucideIcon } from "lucide-react";
import { useEffect, type ReactNode } from "react";
import { abrirJanelaDoUsuario, ACENTOS, escolherAcento, escolherTema, estado, fecharPops, ganchos, type Acento, type Conta, type Pop, type Tema } from "../estado";
import { entradaDaLoja, grupoApps, grupoDaChave, type Entrada } from "../menu";
import { abreFora, CONTEUDO_DO_MENU, destino, ehAVisivel, escolher, ITEM_DO_MENU, ROTULO_DO_MENU, SEPARADOR } from "./comum";
import { AvatarDaConta, loginDaSessao } from "./Topo";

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

/** A entrada do menu dentro de um flutuante (Apps, módulo do trilho com a árvore recolhida). */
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

type Opcao = { valor: string; nome: string; icone?: LucideIcon; cor?: string };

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

// A cor de cada destaque na amostra do switch. É a do tema claro: a amostra só diz qual é qual.
const NOMES_DOS_ACENTOS: Record<Acento, { nome: string; cor: string }> = {
  azul: { nome: "Azul", cor: "#2f5d9e" },
  rosa: { nome: "Rosa", cor: "#b4326e" },
  violeta: { nome: "Violeta", cor: "#6247aa" },
  petroleo: { nome: "Petróleo", cor: "#1f6b75" },
  grafite: { nome: "Grafite", cor: "#3d4a5c" },
};

const DESTAQUES: Opcao[] = ACENTOS.map((acento) => ({ valor: acento, ...NOMES_DOS_ACENTOS[acento] }));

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
              {Desenho ? (
                <Desenho size={14} aria-hidden="true" />
              ) : opcao.cor ? (
                <span aria-hidden="true" className="tw:size-3 tw:rounded-full" style={{ background: opcao.cor }} />
              ) : (
                opcao.nome
              )}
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

export function Flutuantes() {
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
        <Preferencia
          rotulo="Destaque"
          icone={Droplet}
          valor={estado.acento}
          opcoes={DESTAQUES}
          dataDaOpcao="data-fx-acento-opcao"
          aoEscolher={(acento) => escolherAcento(acento as Acento)}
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
        ancora={'[data-fx-modulo="' + (estado.grupoDoPop ?? "") + '"]'}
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
