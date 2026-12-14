// A janela de inclusão e edição. Abre dentro da tela (DialogContent inline): o véu cobre só
// a tela, o Tab não sai da janela, Esc fecha e o foco volta para onde estava.
//
// Com alteração não gravada (suja), Esc e Cancelar não fecham: a janela pergunta antes.
// O rodapé recebe os botões da janela; enquanto ela pergunta, o rodapé é a pergunta.
import { Dialog, DialogBackdrop, DialogContent, DialogTitle } from "@ui-sdk/react/dialog";
import * as React from "react";
import { LugarDosAtalhosProvider, useLugarDosAtalhos } from "../atalhos";
import { Botao } from "./Botao";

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

export function Janela({ aberta, titulo, largura = 480, alta = false, acima = false, suja = false, aoFechar, rodape, children }: Props) {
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
            {perguntando ? (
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
            ) : (
              rodape && (
                <div
                  key="rodape"
                  className="tw:flex tw:shrink-0 tw:items-center tw:justify-end tw:gap-2 tw:border-t tw:border-line tw:bg-header tw:px-3 tw:py-2"
                >
                  {rodape}
                </div>
              )
            )}
          </PedidosDaJanela.Provider>
        </LugarDosAtalhosProvider>
      </DialogContent>
    </Dialog>
  );
}
