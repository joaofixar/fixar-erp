// A forma da tela antes de os dados chegarem: barras cinzas onde vão o filtro, a grade e os
// campos. Quem olha já sabe o que vem e onde, e a tela não pula quando o conteúdo entra.
// A cor é a da linha (--color-line), então serve no claro e no escuro. O texto "Carregando…"
// fica para o leitor de tela.
import { cx } from "../classes";

function Barra({ className }: { className?: string }) {
  return <span aria-hidden="true" className={cx("tw:block tw:h-3 tw:rounded-sm tw:bg-line tw:motion-safe:animate-pulse", className)} />;
}

function Aviso() {
  return <span className="tw:sr-only">Carregando…</span>;
}

// Larguras que variam de linha em linha, para não parecer uma régua.
const LARGURAS = ["tw:w-11/12", "tw:w-3/4", "tw:w-5/6", "tw:w-2/3", "tw:w-4/5"];

/** A lista: a barra do filtro, o cabeçalho da grade e as linhas. */
export function EsqueletoDaLista({ linhas = 10, colunas = 5 }: { linhas?: number; colunas?: number }) {
  const cols = Array.from({ length: colunas }, (_, i) => i);
  return (
    <div role="status" className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-2 tw:overflow-hidden tw:animate-surgir">
      <Aviso />
      <div className="tw:flex tw:items-center tw:gap-2">
        <Barra className="tw:h-campo tw:w-64 tw:rounded-campo" />
        <Barra className="tw:h-campo tw:w-24 tw:rounded-campo" />
        <span className="tw:flex-1" />
        <Barra className="tw:h-campo tw:w-20 tw:rounded-campo" />
      </div>
      <div className="tw:overflow-hidden tw:rounded-lg tw:border tw:border-line tw:bg-paper">
        <div className="tw:flex tw:gap-4 tw:border-b tw:border-line tw:bg-header tw:px-3 tw:py-2.5">
          {cols.map((c) => (
            <Barra key={c} className="tw:h-2.5 tw:flex-1 tw:opacity-80" />
          ))}
        </div>
        {Array.from({ length: linhas }, (_, l) => (
          <div key={l} className="tw:flex tw:gap-4 tw:border-b tw:border-grid-line tw:px-3 tw:py-2.5 tw:last:border-b-0">
            {cols.map((c) => (
              <div key={c} className="tw:flex-1">
                <Barra className={LARGURAS[(l + c) % LARGURAS.length]} />
              </div>
            ))}
          </div>
        ))}
      </div>
    </div>
  );
}

/** A ficha: o título, a faixa das abas e os campos em duas colunas. */
export function EsqueletoDaFicha({ campos = 8 }: { campos?: number }) {
  return (
    <div role="status" className="tw:mx-auto tw:flex tw:w-full tw:max-w-ficha tw:flex-col tw:gap-4 tw:animate-surgir">
      <Aviso />
      <Barra className="tw:h-5 tw:w-56" />
      <div className="tw:flex tw:gap-3 tw:border-b tw:border-line tw:pb-2">
        <Barra className="tw:w-16" />
        <Barra className="tw:w-20" />
        <Barra className="tw:w-14" />
      </div>
      <div className="tw:grid tw:grid-cols-2 tw:gap-x-4 tw:gap-y-3">
        {Array.from({ length: campos }, (_, i) => (
          <div key={i} className="tw:flex tw:flex-col tw:gap-1.5">
            <Barra className="tw:h-2.5 tw:w-24" />
            <Barra className="tw:h-campo tw:w-full tw:rounded-campo" />
          </div>
        ))}
      </div>
    </div>
  );
}
