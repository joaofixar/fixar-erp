// O trilho de ícones à esquerda: Início, mostrar ou esconder a árvore (Ctrl B), a pesquisa e,
// abaixo do traço, as áreas que não são telas do menu (por ora, as notificações). Os módulos
// ficam só na árvore: repetir no trilho era o mesmo caminho duas vezes.
import { Bell, FolderTree, House, Search } from "lucide-react";
import { abrirPaleta, alternarRecolhida, alternarSino, estado, irParaInicio } from "../estado";
import { caixa } from "../notificacoes";
import { BotaoDeIcone } from "./comum";

const ICONE_DO_TRILHO =
  "tw:relative tw:grid tw:h-[34px] tw:w-9 tw:shrink-0 tw:place-items-center tw:text-side-muted tw:outline-none tw:hover:text-white tw:focus-visible:shadow-foco";
// A marca do escolhido é uma linha de 2 px na borda esquerda, como no modelo F.
const ESCOLHIDO = " tw:text-white tw:shadow-[inset_2px_0_0_var(--tw-color-accent)]";

/** O sino: as notificações (ADR 0060) abrem ao lado do trilho, com o número das não lidas. */
function Notificacoes() {
  const numero = caixa.naoLidas > 99 ? "99+" : caixa.naoLidas > 0 ? String(caixa.naoLidas) : "";
  return (
    <BotaoDeIcone
      rotulo={numero ? "Notificações, " + (caixa.naoLidas === 1 ? "1 não lida" : numero + " não lidas") : "Notificações"}
      dica="Notificações"
      lado="right"
      data-fx-sino=""
      aria-haspopup="dialog"
      aria-expanded={estado.pop === "sino"}
      className={ICONE_DO_TRILHO + (estado.pop === "sino" ? ESCOLHIDO : "")}
      onClick={alternarSino}
    >
      <Bell size={17} aria-hidden="true" />
      <span
        data-fx-sino-contagem=""
        hidden={numero === ""}
        aria-hidden="true"
        className="tw:pointer-events-none tw:absolute tw:top-1 tw:right-0.5 tw:min-w-3.5 tw:rounded-full tw:bg-danger tw:px-0.5 tw:text-center tw:text-[10px] tw:font-semibold tw:leading-3.5 tw:text-white"
      >
        {numero}
      </span>
    </BotaoDeIcone>
  );
}

export function Trilho() {
  const noInicio = estado.visivel == null;
  return (
    <nav aria-label="Áreas" className="tw:flex tw:min-h-0 tw:w-9 tw:flex-col tw:overflow-y-auto tw:overflow-x-hidden tw:bg-side-2 tw:[scrollbar-width:none]">
      <BotaoDeIcone
        rotulo="Início"
        lado="right"
        data-fx-inicio=""
        aria-current={noInicio ? "page" : undefined}
        className={ICONE_DO_TRILHO + (noInicio ? ESCOLHIDO : "")}
        onClick={irParaInicio}
      >
        <House size={17} aria-hidden="true" />
      </BotaoDeIcone>
      <BotaoDeIcone
        rotulo={estado.recolhida ? "Mostrar as telas" : "Esconder as telas"}
        dica={(estado.recolhida ? "Mostrar as telas" : "Esconder as telas") + " (Ctrl B)"}
        lado="right"
        data-fx-recolher=""
        aria-keyshortcuts="Control+B"
        aria-pressed={!estado.recolhida}
        className={ICONE_DO_TRILHO + (estado.recolhida ? "" : ESCOLHIDO)}
        onClick={alternarRecolhida}
      >
        <FolderTree size={17} aria-hidden="true" />
      </BotaoDeIcone>
      <BotaoDeIcone
        rotulo="Pesquisar"
        dica="Pesquisar (Ctrl K)"
        lado="right"
        aria-keyshortcuts="Control+K"
        className={ICONE_DO_TRILHO + (estado.paleta.aberta ? ESCOLHIDO : "")}
        onClick={abrirPaleta}
      >
        <Search size={17} aria-hidden="true" />
      </BotaoDeIcone>
      <span aria-hidden="true" className="tw:mx-2 tw:my-1 tw:h-px tw:shrink-0 tw:bg-side-line" />
      <Notificacoes />
    </nav>
  );
}
