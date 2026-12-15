// O trilho de ícones à esquerda: Início, mostrar ou esconder a árvore (Ctrl B), a pesquisa e os
// módulos do menu. Com a árvore aberta, o módulo abre o grupo dele na árvore; com ela
// recolhida, abre os itens num menu ao lado.
import { FolderTree, House, Search } from "lucide-react";
import { abrirPaleta, alternarGrupo, alternarGrupoNoPop, alternarRecolhida, estado, irParaInicio } from "../estado";
import { chaveDoGrupo, gruposDoMenu, raizDaEntrada } from "../menu";
import { BotaoDeIcone, IconeDoGrupo } from "./comum";

const ICONE_DO_TRILHO =
  "tw:relative tw:grid tw:h-[34px] tw:w-9 tw:shrink-0 tw:place-items-center tw:text-side-muted tw:outline-none tw:hover:text-white tw:focus-visible:shadow-foco";
// A marca do escolhido é uma linha de 2 px na borda esquerda, como no modelo F.
const ESCOLHIDO = " tw:text-white tw:shadow-[inset_2px_0_0_var(--tw-color-accent)]";

function abrirModulo(chave: string): void {
  if (estado.recolhida) {
    alternarGrupoNoPop(chave);
    return;
  }
  if (!estado.gruposAbertos.includes(chave)) alternarGrupo(chave);
  document.querySelector('#fx-menu [data-fx-grupo="' + chave + '"]')?.scrollIntoView({ block: "nearest" });
}

export function Trilho() {
  const noInicio = estado.visivel == null;
  const modulos = gruposDoMenu().filter((grupo) => chaveDoGrupo(grupo.nome) !== "apps");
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
      {modulos.map((grupo) => {
        const chave = chaveDoGrupo(grupo.nome);
        const temAtivo = estado.visivel != null && grupo.entradas.some((entrada) => raizDaEntrada(entrada) === estado.visivel);
        const aberto = estado.pop === "grupo" && estado.grupoDoPop === chave;
        return (
          <BotaoDeIcone
            key={grupo.nome}
            rotulo={grupo.nome}
            lado="right"
            data-fx-modulo={chave}
            data-fx-ativo={temAtivo ? "" : undefined}
            aria-haspopup={estado.recolhida ? "menu" : undefined}
            aria-expanded={estado.recolhida ? aberto : undefined}
            className={ICONE_DO_TRILHO + (temAtivo || aberto ? " tw:text-white" : "")}
            onClick={() => abrirModulo(chave)}
          >
            <IconeDoGrupo chave={chave} tamanho={16} />
          </BotaoDeIcone>
        );
      })}
    </nav>
  );
}
