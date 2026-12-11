// A faixa de abas do shell. O nome é o da tela, mesmo quando o miolo mostra outra coisa.
// Arrastar e fechar ficam no ouvinte da faixa (shell.ts): o clique sobe até ela.
import { estado } from "./estado";
import { Marca } from "./marca";
import { entradaDaRaiz, iconeDoGrupo } from "./menu";

export function Faixa() {
  return (
    <>
      {estado.abas.map((aba) => {
        const ativa = aba.raiz === estado.visivel;
        const entrada = entradaDaRaiz(aba.raiz);
        const classe = ativa
          ? "tw:group tw:flex tw:h-(--fx-aba) tw:max-w-56 tw:shrink-0 tw:cursor-default tw:select-none tw:items-center tw:gap-1.5 tw:rounded-md tw:bg-paper tw:pl-2.5 tw:pr-1 tw:text-ink tw:shadow-superficie"
          : "tw:group tw:flex tw:h-(--fx-aba) tw:max-w-56 tw:shrink-0 tw:cursor-default tw:select-none tw:items-center tw:gap-1.5 tw:rounded-md tw:pl-2.5 tw:pr-1 tw:text-muted tw:hover:bg-hover tw:hover:text-ink";
        return (
          <div
            key={aba.raiz}
            role="tab"
            draggable="true"
            data-fx-aba={aba.raiz}
            aria-selected={ativa}
            title={aba.titulo}
            className={classe}
          >
            {entrada ? (
              <Marca nome={iconeDoGrupo(entrada.chave)} tamanho={14} className={ativa ? "tw:shrink-0 tw:text-accent" : "tw:shrink-0"} />
            ) : null}
            <span className={ativa ? "tw:min-w-0 tw:flex-1 tw:truncate tw:text-left tw:font-medium" : "tw:min-w-0 tw:flex-1 tw:truncate tw:text-left"}>{aba.titulo}</span>
            <button
              type="button"
              data-fx-fechar={aba.raiz}
              aria-label={"Fechar " + aba.titulo}
              className={
                ativa
                  ? "tw:grid tw:size-5 tw:shrink-0 tw:place-items-center tw:rounded tw:text-muted tw:hover:bg-hover tw:hover:text-ink"
                  : "tw:grid tw:size-5 tw:shrink-0 tw:place-items-center tw:rounded tw:text-muted tw:opacity-0 tw:hover:bg-hover tw:hover:text-ink tw:group-hover:opacity-100 tw:focus-visible:opacity-100"
              }
            >
              <Marca nome="fechar" tamanho={12} />
            </button>
          </div>
        );
      })}
    </>
  );
}
