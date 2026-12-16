// A faixa de abas da bancada. Fica fora do #desktop e não usa a classe .tabs: o C.R.M. chama
// $('.tabs') na página inteira. As abas se arrastam para mudar de ordem e se fecham no x (ou
// no clique do meio); o Tabs do UI SDK não arrasta, por isso a aba é um elemento role="tab" e
// o x é um Button.
import { Button } from "@ui-sdk/react/button";
import { X } from "lucide-react";
import { useEffect, useLayoutEffect, useRef, type DragEvent } from "react";
import { estado, mostrarAba, soltarAba } from "../estado";
import { entradaDaRaiz } from "../menu";
import { fecharTela } from "../telas";

export function Abas() {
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
    <div
      ref={ref}
      id="fx-faixa"
      role="tablist"
      aria-label="Telas abertas"
      className="tw:flex tw:h-[30px] tw:min-w-0 tw:shrink-0 tw:items-stretch tw:overflow-x-auto tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:bg-faixa"
    >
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
              "tw:group tw:flex tw:max-w-60 tw:shrink-0 tw:cursor-default tw:select-none tw:items-center tw:gap-1.5 tw:border-0 tw:border-r tw:border-solid tw:border-divisa tw:pl-2.5 tw:pr-1 " +
              (ativa
                ? "tw:bg-paper tw:text-ink tw:shadow-[inset_0_2px_0_var(--tw-color-accent)]"
                : "tw:text-muted tw:hover:bg-hover tw:hover:text-ink")
            }
            onClick={() => mostrarAba(aba.raiz)}
            onAuxClick={(evento) => {
              if (evento.button !== 1) return;
              evento.preventDefault();
              fecharTela(aba.raiz);
            }}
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
            {entrada?.codigo ? (
              <code data-fx-codigo="" aria-hidden="true" className={"tw:shrink-0 tw:font-mono tw:text-cromado-rotulo " + (ativa ? "tw:font-semibold tw:text-accent" : "tw:text-muted")}>
                {entrada.codigo}
              </code>
            ) : null}
            <span className={"tw:min-w-0 tw:flex-1 tw:truncate tw:text-left" + (ativa ? " tw:font-medium" : "")}>{aba.titulo}</span>
            <Button
              data-fx-fechar={aba.raiz}
              aria-label={"Fechar " + aba.titulo}
              className={
                "tw:grid tw:size-[18px] tw:shrink-0 tw:place-items-center tw:rounded-sm tw:text-muted tw:outline-none tw:hover:bg-line tw:hover:text-ink tw:focus-visible:shadow-foco" +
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
