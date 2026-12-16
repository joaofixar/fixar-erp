// A janela de inclusão e edição. Abre dentro da tela (DialogContent inline): o véu cobre só
// a tela, o Tab não sai da janela, Esc fecha e o foco volta para onde estava.
//
// Com alteração não gravada (suja), Esc e Cancelar não fecham: a janela pergunta antes.
// O rodapé recebe os botões da janela; enquanto ela pergunta, o rodapé é a pergunta.
//
// Na bancada, o documento da janela livre abre numa aba (ADR 0051): dentro de JanelaNaAba, a
// janela de fora vira a própria aba (título, miolo e rodapé ocupando a área, sem véu). As janelas
// que ela abre por cima (o histórico, a lupa) seguem modais, presas à aba.
import { Dialog, DialogBackdrop, DialogContent, DialogTitle } from "@ui-sdk/react/dialog";
import * as React from "react";
import { LugarDosAtalhosProvider, useEscopoDaTela, useLugarDosAtalhos } from "../atalhos";
import type { Hospede } from "../tela/hospede";
import { Botao, NaBarraDeComandos } from "./Botao";

type Props = {
  aberta: boolean;
  titulo: string;
  largura?: number;
  // A janela ocupa a altura da tela, e o miolo rola no que a tela puser em flex-1.
  alta?: boolean;
  // Por cima de outra janela já aberta (a lupa sobre a ficha). O véu cobre a de baixo.
  acima?: boolean;
  suja?: boolean;
  aoFechar: () => void;
  rodape?: React.ReactNode;
  // Na aba da bancada (modelo F, ADR 0054): a barra de comandos no topo, no lugar do rodapé, e os
  // selos ao lado do título. A janela modal ignora os dois.
  comandos?: React.ReactNode;
  selos?: React.ReactNode;
  children: React.ReactNode;
};

type Pedidos = {
  // Fecha a janela, perguntando antes se há alteração não gravada.
  pedirFechamento: () => void;
};

const PedidosDaJanela = React.createContext<Pedidos>({ pedirFechamento: () => {} });

export function useJanela(): Pedidos {
  return React.useContext(PedidosDaJanela);
}

// O hóspede da aba em que a janela de fora se desenha. Nulo: janela modal, como sempre.
const JanelaNaAba = React.createContext<{ hospede: Hospede; chave: string } | null>(null);

export const JanelaNaAbaProvider = JanelaNaAba.Provider;

/** A aba em que a próxima Janela se desenha, para quem a abre saber se está na bancada. */
export function useJanelaNaAba(): { hospede: Hospede; chave: string } | null {
  return React.useContext(JanelaNaAba);
}

export function Janela(props: Props) {
  const naAba = React.useContext(JanelaNaAba);
  if (naAba && !props.acima) return <JanelaComoAba {...props} hospede={naAba.hospede} chave={naAba.chave} />;
  return <JanelaModal {...props} />;
}

function Rodape({ perguntando, continuar, aoFechar, rodape }: { perguntando: boolean; continuar: () => void; aoFechar: () => void; rodape: React.ReactNode }) {
  if (perguntando)
    return (
      // As chaves separam os dois rodapés: sem elas o React reaproveita o botão
      // apertado, que viraria o Gravar ainda dentro do mesmo clique.
      <div
        key="pergunta"
        role="alert"
        className="tw:flex tw:shrink-0 tw:items-center tw:justify-end tw:gap-2 tw:border-t tw:border-line tw:bg-header tw:px-3 tw:py-2"
      >
        <span className="tw:mr-auto tw:font-medium tw:text-atencao">Há alterações não gravadas.</span>
        <Botao autoFocus onClick={continuar}>
          Continuar editando
        </Botao>
        <Botao variante="perigo" onClick={aoFechar}>
          Descartar
        </Botao>
      </div>
    );
  if (!rodape) return null;
  return (
    <div key="rodape" className="tw:flex tw:shrink-0 tw:items-center tw:justify-end tw:gap-2 tw:border-t tw:border-line tw:bg-header tw:px-3 tw:py-2">
      {rodape}
    </div>
  );
}

function JanelaComoAba({ aberta, titulo, alta = false, suja = false, aoFechar, rodape, comandos, selos, children, hospede, chave }: Props & { hospede: Hospede; chave: string }) {
  const raiz = React.useRef<HTMLDivElement>(null);
  const corpo = React.useRef<HTMLDivElement>(null);
  const { lugar, aoFocar, aoDesfocar } = useEscopoDaTela(raiz);
  const [perguntando, setPerguntando] = React.useState(false);
  React.useEffect(() => {
    if (!suja) setPerguntando(false);
    hospede.marcarAlterada(suja);
  }, [suja, hospede]);
  // A aba leva o título do documento ("Pedido Nº 595236"), que chega com ele.
  React.useEffect(() => {
    if (aberta && titulo) hospede.identificar(chave, titulo);
  }, [aberta, titulo, chave, hospede]);
  // A aba nova recebe o foco (Esc e Ctrl+S valem já), sem tirar de quem o desenho já focou.
  React.useEffect(() => {
    if (aberta && !raiz.current?.contains(document.activeElement)) raiz.current?.focus();
  }, [aberta]);
  // Fechar a aba pelo x, com alteração pendente, pergunta aqui no rodapé.
  React.useEffect(
    () =>
      hospede.aoPedirFechamento(() => {
        if (!suja) return false;
        setPerguntando(true);
        return true;
      }),
    [hospede, suja],
  );
  const pedidos = React.useMemo<Pedidos>(() => ({ pedirFechamento: () => (suja ? setPerguntando(true) : aoFechar()) }), [suja, aoFechar]);
  if (!aberta) return null;
  return (
    <div
      ref={raiz}
      data-fx-react=""
      data-fx-janela-em-aba=""
      tabIndex={-1}
      role="region"
      aria-label={titulo}
      onFocus={aoFocar}
      onBlur={aoDesfocar}
      onKeyDown={(evento) => {
        if (evento.key !== "Escape" || evento.defaultPrevented) return;
        if (evento.target instanceof Element && evento.target.closest("[role='dialog']")) return;
        evento.preventDefault();
        pedidos.pedirFechamento();
      }}
      className="tw:relative tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper tw:text-ink tw:outline-none"
    >
      <LugarDosAtalhosProvider value={lugar}>
        <PedidosDaJanela.Provider value={pedidos}>
          <JanelaNaAba.Provider value={null}>
            {/* Sem barra própria, os botões do rodapé sobem para a barra do topo (modelo F, ADR 0054). */}
            {(comandos ?? rodape) && (
              <div className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-0.5 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-header tw:px-1.5 tw:py-1" role="toolbar" aria-label={"Comandos de " + titulo}>
                <NaBarraDeComandos value>{comandos ?? rodape}</NaBarraDeComandos>
              </div>
            )}
            <div className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-2 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-3 tw:py-1.5">
              <h2 className="tw:m-0 tw:text-cromado-titulo tw:font-semibold">{titulo}</h2>
              {selos}
            </div>
            <div
              ref={corpo}
              className={cxCorpo(alta, comandos !== undefined)}
            >
              {children}
            </div>
            <Rodape
              perguntando={perguntando}
              continuar={() => {
                setPerguntando(false);
                corpo.current?.querySelector<HTMLElement>("input:not([type='hidden']), textarea, [data-slot='select-trigger']")?.focus();
              }}
              aoFechar={aoFechar}
              rodape={comandos ? rodape : null}
            />
          </JanelaNaAba.Provider>
        </PedidosDaJanela.Provider>
      </LugarDosAtalhosProvider>
    </div>
  );
}

// Com a barra de comandos (modelo F) o miolo vai de ponta a ponta: as seções desenham a própria folga.
function cxCorpo(alta: boolean, plano: boolean): string {
  const folga = plano ? "" : " tw:p-3";
  return alta ? "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-hidden" + folga : "tw:min-h-0 tw:flex-1 tw:overflow-auto" + folga;
}

function JanelaModal({ aberta, titulo, largura = 480, alta = false, acima = false, suja = false, aoFechar, rodape, children }: Props) {
  const conteudo = React.useRef<HTMLDivElement>(null);
  const [perguntando, setPerguntando] = React.useState(false);
  const daTela = useLugarDosAtalhos();
  const lugar = React.useMemo(() => ({ ...daTela, camada: conteudo }), [daTela]);

  // Janela que abre de novo, ou que deixou de estar suja, não tem o que perguntar.
  React.useEffect(() => {
    if (!aberta || !suja) setPerguntando(false);
  }, [aberta, suja]);

  // Onde o foco estava quando a pergunta apareceu, para voltar se a pessoa continuar.
  const antesDaPergunta = React.useRef<HTMLElement | null>(null);
  const corpo = React.useRef<HTMLDivElement>(null);

  const perguntar = React.useCallback(() => {
    const comFoco = document.activeElement;
    antesDaPergunta.current = comFoco instanceof HTMLElement ? comFoco : null;
    setPerguntando(true);
  }, []);

  // O botão apertado sai da janela junto com a pergunta. O foco volta para o campo em que
  // estava; se ele também saiu (era o Cancelar do rodapé), vai para o primeiro campo.
  function continuar() {
    const antes = antesDaPergunta.current;
    const alvo =
      antes && corpo.current?.contains(antes)
        ? antes
        : corpo.current?.querySelector<HTMLElement>("input:not([type='hidden']), textarea, [data-slot='select-trigger']");
    alvo?.focus();
    setPerguntando(false);
  }

  const pedidos = React.useMemo<Pedidos>(
    () => ({ pedirFechamento: () => (suja ? perguntar() : aoFechar()) }),
    [suja, aoFechar, perguntar],
  );

  return (
    <Dialog
      open={aberta}
      onOpenChange={(abrindo) => {
        if (!abrindo) aoFechar();
      }}
      modal="trap-focus"
      closeOnOutsidePress={false}
      dismissible={!suja}
      onDismissAttempt={perguntar}
    >
      <DialogBackdrop className={acima ? "tw:absolute tw:inset-0 tw:z-4 tw:bg-veu" : "tw:absolute tw:inset-0 tw:z-2 tw:bg-veu"} />
      <DialogContent
        ref={conteudo}
        inline
        style={{ width: largura }}
        className={
          // A janela alta (documento com grade) ocupa a altura da área com a mesma margem em cima e
          // embaixo: o aviso que aparece no corpo tira espaço da grade, nunca cresce a janela.
          "tw:absolute tw:left-1/2 tw:flex tw:max-w-[calc(100%-2rem)] tw:-translate-x-1/2 tw:flex-col tw:overflow-hidden tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:text-ink tw:shadow-flutuante tw:outline-none " +
          (acima ? "tw:z-5" : "tw:z-3") +
          (alta ? " tw:top-4 tw:h-[calc(100%-2rem)]" : " tw:top-12 tw:max-h-[calc(100%-4rem)]")
        }
      >
        <LugarDosAtalhosProvider value={lugar}>
          <PedidosDaJanela.Provider value={pedidos}>
            <DialogTitle className="tw:shrink-0 tw:border-b tw:border-line tw:bg-header tw:px-3 tw:py-2 tw:text-cromado-titulo tw:font-semibold">
              {titulo}
            </DialogTitle>
            <div
              ref={corpo}
              className={
                alta
                  ? "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-hidden tw:p-3"
                  : "tw:min-h-0 tw:flex-1 tw:overflow-auto tw:p-3"
              }
            >
              {children}
            </div>
            <Rodape perguntando={perguntando} continuar={continuar} aoFechar={aoFechar} rodape={rodape} />
          </PedidosDaJanela.Provider>
        </LugarDosAtalhosProvider>
      </DialogContent>
    </Dialog>
  );
}
