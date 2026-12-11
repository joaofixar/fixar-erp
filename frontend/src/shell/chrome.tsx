// O chrome do desktop logado: sidebar, topo, faixa e área. O shell é o dono.
// O sino, a troca de empresa e o Apps continuam os controles de hoje; o flutuante
// do usuário e o menu saem dos componentes, pintados pelos tokens.
import { memo, useLayoutEffect, useState } from "react";
import { flushSync } from "react-dom";
import { loginDoAcesso, usuariosDoAcesso } from "./acesso";
import { contagemDoSino } from "./alertas";
import { enquadrarAbaVisivel } from "./abas";
import { estado, ouvir } from "./estado";
import { Faixa } from "./faixa";
import { grupoApps } from "./menu";
import { Lateral } from "./lateral";
import { Marca } from "./marca";

function useShell(): number {
  const [revisao, setRevisao] = useState(0);
  useLayoutEffect(() => {
    return ouvir(() => {
      flushSync(() => setRevisao(estado.revisao));
    });
  }, []);
  return revisao;
}

// Sem props: o React não reescreve o miolo que pintarEmpresa coloca aqui.
const Empresa = memo(function Empresa() {
  return <div id="fx-empresa" className="tw:flex tw:min-w-0 tw:flex-1 tw:items-center" />;
});

function Avatar() {
  const login = loginDoAcesso();
  const letra = login ? login.charAt(0).toUpperCase() : "";
  const troca = usuariosDoAcesso().length > 1;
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
        >
          <span aria-hidden="true" className="tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded-full tw:bg-accent tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:text-on-accent">
            {letra}
          </span>
          <span className="tw:max-w-32 tw:truncate tw:font-medium">{login}</span>
        </button>
        {troca ? (
          <button
            type="button"
            data-fx-trocar=""
            aria-label="Trocar de usuário"
            title="Trocar de usuário"
            aria-haspopup="menu"
            aria-expanded={estado.pop === "troca"}
            className="tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-hover tw:hover:text-ink"
          >
            <Marca nome="trocar" tamanho={15} />
          </button>
        ) : null}
      </div>
    </div>
  );
}

export function Chrome() {
  const revisao = useShell();
  useLayoutEffect(() => {
    enquadrarAbaVisivel();
  }, [revisao]);
  const numero = contagemDoSino();
  const recolher = estado.recolhida ? "Expandir o menu" : "Recolher o menu";
  return (
    <>
      <aside className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-col tw:overflow-hidden tw:bg-side tw:text-side-ink">
        <div data-fx-marca="" className="tw:relative tw:flex tw:h-13 tw:shrink-0 tw:items-center tw:gap-2.5 tw:border-b tw:border-white/10 tw:px-3">
          <img data-fx-logo="" src="/fx/fixar-branca.png" alt="Fixar Industrial" width="48" height="24" className="tw:block tw:h-6 tw:w-12 tw:shrink-0" />
          <p data-fx-rotulo="" className="tw:m-0 tw:min-w-0 tw:flex-1 tw:truncate tw:text-cromado-titulo tw:font-semibold tw:text-white">FX ERP</p>
        </div>
        <Lateral />
      </aside>
      <div className="tw:grid tw:min-h-0 tw:min-w-0 tw:grid-rows-[auto_auto_minmax(0,1fr)]">
        <header className="tw:flex tw:h-13 tw:min-w-0 tw:items-center tw:gap-2 tw:border-b tw:border-line tw:bg-paper tw:pl-2 tw:pr-3">
          <button
            type="button"
            data-fx-recolher=""
            aria-label={recolher}
            title={recolher}
            aria-pressed={estado.recolhida}
            className="tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-hover tw:hover:text-ink"
          >
            <Marca nome="painel" tamanho={18} />
          </button>
          <span aria-hidden="true" className="tw:h-4 tw:w-px tw:shrink-0 tw:bg-line" />
          <Empresa />
          <button
            type="button"
            data-fx-pesquisar=""
            aria-label="Pesquisar o menu"
            className="tw:flex tw:h-8 tw:w-56 tw:shrink-0 tw:items-center tw:gap-2 tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-header tw:px-2.5 tw:text-muted tw:hover:border-scroll-handle tw:hover:text-ink"
          >
            <Marca nome="lupa" tamanho={15} className="tw:shrink-0" />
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
            className="tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-hover tw:hover:text-ink"
          >
            <Marca nome="grade" tamanho={18} />
          </button>
          <button
            type="button"
            data-fx-sino=""
            aria-label="Alertas"
            aria-haspopup="dialog"
            aria-expanded={estado.pop === "sino"}
            className="tw:relative tw:grid tw:size-8 tw:shrink-0 tw:place-items-center tw:rounded-md tw:text-muted tw:hover:bg-hover tw:hover:text-ink"
          >
            <Marca nome="sino" tamanho={18} />
            <span
              data-fx-sino-contagem=""
              hidden={numero === ""}
              aria-hidden="true"
              className="tw:pointer-events-none tw:absolute tw:top-0.5 tw:right-0.5 tw:min-w-3.5 tw:rounded-full tw:bg-accent tw:px-0.5 tw:text-center tw:text-cromado-rotulo tw:font-semibold tw:text-on-accent"
            >
              {numero}
            </span>
          </button>
          <Avatar />
        </header>
        <div id="fx-faixa" role="tablist" aria-label="Telas abertas" className="tw:flex tw:h-10 tw:min-w-0 tw:items-center tw:gap-1 tw:overflow-x-auto tw:bg-canvas tw:px-2">
          <Faixa />
        </div>
        <div id="fx-area" className="tw:relative tw:min-h-0 tw:min-w-0 tw:overflow-hidden" />
      </div>
    </>
  );
}
