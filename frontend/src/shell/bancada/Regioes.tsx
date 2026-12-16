// O miolo da bancada: a faixa de abas, o centro (#fx-area), o inspetor à direita e o painel
// inferior. O centro é onde a tela abre; o inspetor e o painel só aparecem para a aba cuja tela
// os pediu (DesktopDasTelas.regiao) e que a pessoa não fechou (Ctrl I, Ctrl J). A aba do
// Hardness nunca os pede e fica com a área toda, como antes.
//
// Cada região guarda um nó por aba ([data-fx-regiao-de]); só o da aba visível fica à mostra.
// O React do shell não preenche esses nós: quem desenha neles é o pacote das telas.
import { useEffect, useLayoutEffect, useRef } from "react";
import { X } from "lucide-react";
import { alternarRegiao, estado, regiaoVisivel, type Regiao } from "../estado";
import { Abas } from "./Abas";
import { BotaoDeIcone, ROTULO_DA_REGIAO } from "./comum";
import { Divisa } from "./Divisa";

/** Mostra, dentro do lugar da região, só o nó da aba visível. */
function useNoDaAbaVisivel(lugar: React.RefObject<HTMLElement | null>): void {
  useLayoutEffect(() => {
    if (!lugar.current) return;
    for (const filho of lugar.current.children) {
      if (!(filho instanceof HTMLElement)) continue;
      const escondido = filho.getAttribute("data-fx-regiao-de") !== estado.visivel;
      filho.hidden = escondido;
      // O nó tem tw:flex, que vence o [hidden] da folha de estilo: o display decide.
      filho.style.display = escondido ? "none" : "";
    }
  });
}

/**
 * O Hardness posiciona as janelas pela medida do #fx-area (legado.ts, medirArea), que ele relê
 * no resize da página. A área muda também quando a árvore, o inspetor ou o painel abrem,
 * fecham ou se arrastam: a bancada avisa, uma vez por quadro.
 */
function useAvisarMedidaDaArea(area: React.RefObject<HTMLElement | null>): void {
  useEffect(() => {
    const no = area.current;
    if (!no || typeof ResizeObserver !== "function") return;
    let quadro = 0;
    let primeira = true;
    const observador = new ResizeObserver(() => {
      // A primeira leitura é a da montagem: o legado já mede ao ligar.
      if (primeira) {
        primeira = false;
        return;
      }
      if (quadro) return;
      quadro = window.requestAnimationFrame(() => {
        quadro = 0;
        window.dispatchEvent(new Event("resize"));
      });
    });
    observador.observe(no);
    return () => {
      observador.disconnect();
      if (quadro) window.cancelAnimationFrame(quadro);
    };
  }, [area]);
}

function Lugar({ regiao, rotulo }: { regiao: Regiao; rotulo: string }) {
  const lugar = useRef<HTMLDivElement>(null);
  useNoDaAbaVisivel(lugar);
  return <div ref={lugar} data-fx-regiao={regiao} aria-label={rotulo} className="tw:relative tw:min-h-0 tw:flex-1 tw:overflow-hidden" />;
}

function Inspetor() {
  const visivel = regiaoVisivel("inspetor");
  return (
    <>
      {visivel ? <Divisa qual="inspetor" rotulo="Largura do inspetor" /> : null}
      <aside
        id="fx-inspetor"
        aria-label="Inspetor"
        hidden={!visivel}
        style={{ width: estado.medidas.inspetor }}
        className="tw:flex tw:min-h-0 tw:shrink-0 tw:flex-col tw:bg-painel"
      >
        <div className={ROTULO_DA_REGIAO + " tw:pr-1"}>
          <span className="tw:flex-1">Inspetor</span>
          <BotaoDeIcone
            rotulo="Fechar o inspetor"
            dica="Fechar o inspetor (Ctrl I)"
            aria-keyshortcuts="Control+I"
            className="tw:grid tw:size-5 tw:place-items-center tw:rounded-sm tw:text-muted tw:outline-none tw:hover:bg-line tw:hover:text-ink tw:focus-visible:shadow-foco"
            onClick={() => alternarRegiao("inspetor")}
          >
            <X size={12} aria-hidden="true" />
          </BotaoDeIcone>
        </div>
        <Lugar regiao="inspetor" rotulo="Inspetor" />
      </aside>
    </>
  );
}

function PainelInferior() {
  const visivel = regiaoVisivel("painel");
  return (
    <>
      {visivel ? <Divisa qual="painel" rotulo="Altura do painel inferior" /> : null}
      <section
        id="fx-painel-inferior"
        aria-label="Painel inferior"
        hidden={!visivel}
        style={{ height: estado.medidas.painel }}
        className="tw:flex tw:min-h-0 tw:shrink-0 tw:flex-col tw:bg-paper"
      >
        <Lugar regiao="painel" rotulo="Painel inferior" />
      </section>
    </>
  );
}

export function Regioes() {
  const area = useRef<HTMLDivElement>(null);
  useAvisarMedidaDaArea(area);
  return (
    <div className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col">
      <Abas />
      <div className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1">
        <div ref={area} id="fx-area" className="tw:relative tw:min-h-0 tw:min-w-0 tw:flex-1 tw:overflow-hidden" />
        <Inspetor />
      </div>
      <PainelInferior />
    </div>
  );
}
