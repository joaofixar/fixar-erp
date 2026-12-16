// Pergunta antes do que não se desfaz: o AlertDialog do UI SDK, com o foco em Voltar, a
// resposta que não perde nada. Esc também é Voltar.
import { AlertDialog, AlertDialogBackdrop, AlertDialogClose, AlertDialogContent, AlertDialogDescription, AlertDialogTitle } from "@ui-sdk/react/alert-dialog";
import { classesDoBotao } from "../../desktop/componentes/Botao";
import { estado, fecharPergunta } from "../estado";

export function Pergunta() {
  const pergunta = estado.pergunta;
  return (
    <AlertDialog
      open={pergunta != null}
      onOpenChange={(aberta) => {
        if (!aberta) fecharPergunta();
      }}
    >
      <AlertDialogBackdrop className="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/40" />
      <AlertDialogContent
        id="fx-pergunta"
        initialFocus="[data-fx-pergunta-voltar]"
        className="tw:fixed tw:top-1/2 tw:left-1/2 tw:z-200001 tw:m-0 tw:flex tw:w-[min(440px,calc(100%-32px))] tw:-translate-x-1/2 tw:-translate-y-1/2 tw:flex-col tw:gap-3 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-4 tw:font-sans tw:text-cromado tw:text-ink tw:shadow-flutuante tw:outline-none"
      >
        <AlertDialogTitle className="tw:m-0 tw:text-cromado-titulo tw:font-semibold">{pergunta?.titulo}</AlertDialogTitle>
        <AlertDialogDescription render={<div />} className="tw:flex tw:flex-col tw:gap-2">
          <p className="tw:m-0 tw:text-muted">{pergunta?.texto}</p>
          <ul className="tw:m-0 tw:max-h-40 tw:list-none tw:overflow-auto tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-header tw:p-0">
            {pergunta?.itens.map((item, posicao) => (
              <li key={posicao} className="tw:truncate tw:border-0 tw:border-b tw:border-solid tw:border-grid-line tw:px-2.5 tw:py-1.5 tw:font-medium tw:last:border-b-0">
                {item}
              </li>
            ))}
          </ul>
        </AlertDialogDescription>
        <div className="tw:flex tw:justify-end tw:gap-1.5">
          <AlertDialogClose data-fx-pergunta-voltar="" className={classesDoBotao("padrao")}>
            Voltar
          </AlertDialogClose>
          <AlertDialogClose
            data-fx-pergunta-confirmar=""
            value="confirmar"
            className={classesDoBotao("perigo")}
            onClick={() => {
              const seguir = pergunta?.aoConfirmar;
              fecharPergunta();
              seguir?.();
            }}
          >
            {pergunta?.confirmar}
          </AlertDialogClose>
        </div>
      </AlertDialogContent>
    </AlertDialog>
  );
}
