// Topo da bancada: a marca, o campo de ir para (F6 ou Ctrl K), o caminho da aba visível, a
// empresa em uso, Apps, o sino e a conta. Cada controle que abre um menu é a âncora dele
// (Flutuantes.tsx).
import { Avatar, AvatarFallback, AvatarImage } from "@ui-sdk/react/avatar";
import { Button } from "@ui-sdk/react/button";
import { ArrowRightLeft, Bell, ChevronRight, ChevronsUpDown, LayoutGrid, SquareTerminal } from "lucide-react";
import { abrirPaleta, alternarPop, alternarSino, estado, ganchos } from "../estado";
import { entradaDaRaiz, grupoApps } from "../menu";
import { avatarCarregou, avatarNaoCarregou } from "../usuario";
import { BotaoDeIcone } from "./comum";

const BOTAO_DO_TOPO =
  "tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded tw:text-side-muted tw:outline-none tw:hover:bg-white/10 tw:hover:text-white tw:focus-visible:shadow-foco";
const INICIAL =
  "tw:grid tw:size-6 tw:shrink-0 tw:place-items-center tw:rounded-full tw:bg-accent tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:text-on-accent";

/**
 * A imagem de quem está na sessão (ADR 0032), ou a inicial do login. Sem `imagem`, só a inicial:
 * é o caso dos outros usuários da troca. A imagem que não carrega pede outro endereço à sessão.
 */
export function AvatarDaConta({ login, imagem = "", grande = false }: { login: string; imagem?: string; grande?: boolean }) {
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

/**
 * O login do topo: o que a sessão diz, que acompanha a gravação na janela do usuário; antes da
 * resposta, o que o legado escreveu na página ao carregar.
 */
export function loginDaSessao(): string {
  return estado.usuario.login || ganchos.conta().login;
}

/**
 * O campo de ir para: abre a paleta, que aceita o código de transação (VEN) e o código com o
 * número do registro (VEN 174688, ADR 0048), além do nome da tela.
 */
function IrPara() {
  return (
    <Button
      data-fx-pesquisar=""
      aria-label="Ir para uma tela"
      aria-keyshortcuts="F6 Control+K"
      className="tw:flex tw:h-[22px] tw:w-56 tw:shrink-0 tw:items-center tw:gap-1.5 tw:rounded tw:border tw:border-solid tw:border-side-line tw:bg-side-2 tw:px-1.5 tw:text-side-muted tw:outline-none tw:hover:border-side-muted tw:hover:text-side-ink tw:focus-visible:shadow-foco"
      onClick={abrirPaleta}
    >
      <SquareTerminal size={13} aria-hidden="true" className="tw:shrink-0 tw:text-accent-soft" />
      <span className="tw:flex-1 tw:truncate tw:text-left">Ir para: código ou tela</span>
      <kbd data-fx-tecla="">F6</kbd>
    </Button>
  );
}

/** Onde está a aba visível: o módulo e a tela. No Início, nada. */
function Caminho() {
  const entrada = entradaDaRaiz(estado.visivel);
  const aba = estado.abas.find((item) => item.raiz === estado.visivel);
  if (!aba) return <span className="tw:min-w-0 tw:flex-1" />;
  return (
    <p id="fx-caminho" className="tw:m-0 tw:flex tw:min-w-0 tw:flex-1 tw:items-center tw:gap-1 tw:truncate tw:text-side-muted">
      {entrada ? (
        <>
          <span className="tw:shrink-0">{entrada.grupo}</span>
          <ChevronRight size={12} aria-hidden="true" className="tw:shrink-0 tw:opacity-60" />
        </>
      ) : null}
      {entrada?.codigo ? <code data-fx-codigo="" className="tw:shrink-0 tw:font-mono tw:text-side-ink">{entrada.codigo}</code> : null}
      <span className="tw:min-w-0 tw:truncate">{aba.titulo}</span>
    </p>
  );
}

/** Rótulo quando há uma empresa só; com mais de uma, o nome abre o menu da troca. */
function Empresa() {
  const conta = ganchos.conta();
  return (
    <div id="fx-empresa" className="tw:flex tw:min-w-0 tw:shrink tw:items-center">
      {conta.empresas.length < 2 ? (
        <p className="tw:m-0 tw:min-w-0 tw:truncate tw:px-1.5 tw:text-side-ink" title={conta.empresa}>
          {conta.empresa}
        </p>
      ) : (
        <Button
          data-fx-empresa=""
          className="tw:flex tw:h-[22px] tw:min-w-0 tw:items-center tw:gap-1 tw:rounded tw:px-1.5 tw:text-side-ink tw:outline-none tw:hover:bg-white/10 tw:hover:text-white tw:focus-visible:shadow-foco"
          title={conta.empresa}
          aria-label={"Empresa: " + conta.empresa + ". Trocar de empresa"}
          aria-haspopup="menu"
          aria-expanded={estado.pop === "empresa"}
          onClick={() => alternarPop("empresa")}
        >
          <span className="tw:min-w-0 tw:truncate">{conta.empresa}</span>
          <ChevronsUpDown size={12} aria-hidden="true" className="tw:shrink-0 tw:opacity-70" />
        </Button>
      )}
    </div>
  );
}

function Conta() {
  const { usuarios } = ganchos.conta();
  const login = loginDaSessao();
  return (
    <div id="fx-avatar" className="tw:relative tw:flex tw:shrink-0 tw:items-center tw:gap-0.5">
      <Button
        data-fx-avatar=""
        aria-label={"Usuário " + login}
        aria-haspopup="menu"
        aria-expanded={estado.pop === "avatar"}
        className="tw:flex tw:h-[26px] tw:min-w-0 tw:items-center tw:gap-1.5 tw:rounded tw:pl-0.5 tw:pr-1.5 tw:text-side-ink tw:outline-none tw:hover:bg-white/10 tw:hover:text-white tw:focus-visible:shadow-foco"
        onClick={() => alternarPop("avatar")}
      >
        <AvatarDaConta login={login} imagem={estado.usuario.avatar} />
        <span className="tw:max-w-32 tw:truncate">{login}</span>
      </Button>
      {usuarios.length > 1 ? (
        <BotaoDeIcone
          rotulo="Trocar de usuário"
          data-fx-trocar=""
          aria-haspopup="menu"
          aria-expanded={estado.pop === "troca"}
          className={BOTAO_DO_TOPO}
          onClick={() => alternarPop("troca")}
        >
          <ArrowRightLeft size={14} aria-hidden="true" />
        </BotaoDeIcone>
      ) : null}
    </div>
  );
}

export function Topo() {
  const numero = ganchos.contagem();
  return (
    <header className="tw:col-span-full tw:flex tw:h-8 tw:min-w-0 tw:items-center tw:gap-2.5 tw:bg-side tw:pl-2 tw:pr-1.5 tw:text-side-ink">
      <div data-fx-marca="" className="tw:flex tw:shrink-0 tw:items-center tw:gap-1.5">
        <img data-fx-logo="" src="/fx/fixar-branca.png" alt="Fixar Industrial" width="40" height="20" className="tw:block tw:h-5 tw:w-10 tw:shrink-0" />
        <p data-fx-rotulo="" className="tw:m-0 tw:font-bold tw:text-white">FX ERP</p>
      </div>
      <IrPara />
      <Caminho />
      <Empresa />
      <BotaoDeIcone
        rotulo="Apps"
        data-fx-apps=""
        hidden={grupoApps() == null}
        aria-haspopup="menu"
        aria-expanded={estado.pop === "apps"}
        className={BOTAO_DO_TOPO}
        onClick={() => alternarPop("apps")}
      >
        <LayoutGrid size={15} aria-hidden="true" />
      </BotaoDeIcone>
      <BotaoDeIcone
        rotulo="Alertas"
        data-fx-sino=""
        aria-haspopup="dialog"
        aria-expanded={estado.pop === "sino"}
        className={BOTAO_DO_TOPO + " tw:relative"}
        onClick={alternarSino}
      >
        <Bell size={15} aria-hidden="true" />
        <span
          data-fx-sino-contagem=""
          hidden={numero === ""}
          aria-hidden="true"
          className="tw:pointer-events-none tw:absolute tw:top-0 tw:right-0 tw:min-w-3.5 tw:rounded-full tw:bg-danger tw:px-0.5 tw:text-center tw:text-[10px] tw:font-semibold tw:leading-3.5 tw:text-white"
        >
          {numero}
        </span>
      </BotaoDeIcone>
      <Conta />
    </header>
  );
}
