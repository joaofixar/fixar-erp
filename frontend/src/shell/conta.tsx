// O flutuante do usuário: a identidade nesta empresa, a densidade e sair.
// Nasce num [data-fx-pop] que o clique abre na hora, com o Avatar e o Separator do UI SDK.
import { createRoot, type Root } from "react-dom/client";
import { flushSync } from "react-dom";
import { Avatar, AvatarFallback } from "@ui-sdk/react/avatar";
import { Separator } from "@ui-sdk/react/separator";
import { loginDoAcesso, passoAtual, perfilDoAcesso } from "./acesso";
import { Marca } from "./marca";

const PASSOS = [
  { passo: "12", nome: "Pequeno" },
  { passo: "13", nome: "Médio" },
  { passo: "14", nome: "Grande" },
] as const;

const POP =
  "tw:fixed tw:z-200002 tw:w-64 tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1.5 tw:text-cromado tw:text-ink tw:shadow-flutuante";

const ROTULO =
  "tw:px-2 tw:pb-1 tw:pt-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted";

function Conta() {
  const login = loginDoAcesso();
  const perfil = perfilDoAcesso();
  const atual = passoAtual();
  const letra = login ? login.charAt(0).toUpperCase() : "";
  return (
    <>
      <div className="tw:flex tw:items-center tw:gap-2.5 tw:px-2 tw:py-1.5">
        <Avatar className="tw:grid tw:size-7 tw:shrink-0 tw:place-items-center tw:rounded-full tw:bg-accent tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:text-on-accent">
          <AvatarFallback aria-hidden="true">{letra}</AvatarFallback>
        </Avatar>
        <div className="tw:min-w-0">
          <p className="tw:m-0 tw:truncate tw:font-semibold tw:text-ink">{login}</p>
          <p className="tw:m-0 tw:truncate tw:text-cromado-rotulo tw:text-muted">{perfil}</p>
        </div>
      </div>
      <Separator className="tw:mx-1 tw:my-1.5 tw:h-px tw:bg-line" />
      <div className={ROTULO}>Densidade</div>
      <div role="group" aria-label="Densidade" className="tw:mx-2 tw:mb-1 tw:grid tw:grid-cols-3 tw:gap-0.5 tw:rounded-md tw:bg-header tw:p-0.5">
        {PASSOS.map((item) => {
          const marcada = item.passo === atual;
          return (
            <button
              key={item.passo}
              type="button"
              role="menuitemradio"
              data-fx-passo={item.passo}
              aria-checked={marcada}
              className={
                marcada
                  ? "tw:rounded tw:py-1 tw:text-center tw:text-cromado-rotulo tw:bg-paper tw:font-medium tw:text-ink tw:shadow-superficie"
                  : "tw:rounded tw:py-1 tw:text-center tw:text-cromado-rotulo tw:text-muted tw:hover:text-ink"
              }
            >
              {item.nome}
            </button>
          );
        })}
      </div>
      <Separator className="tw:mx-1 tw:my-1.5 tw:h-px tw:bg-line" />
      <button
        type="button"
        data-fx-sair=""
        role="menuitem"
        className="tw:flex tw:w-full tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink tw:hover:bg-hover"
      >
        <Marca nome="sair" tamanho={15} className="tw:text-muted" />
        <span>Sair</span>
      </button>
    </>
  );
}

let raiz: Root | null = null;

/** Abre o flutuante pendurado no avatar. O nó já está na página quando a função volta. */
export function montarConta(ancora: Element | null): void {
  if (!ancora) return;
  const pop = document.createElement("div");
  pop.setAttribute("data-fx-pop", "");
  pop.setAttribute("role", "menu");
  pop.setAttribute("aria-label", "Usuário");
  pop.className = POP;
  document.body.appendChild(pop);
  raiz = createRoot(pop);
  flushSync(() => {
    raiz?.render(<Conta />);
  });
  const rect = ancora.getBoundingClientRect();
  pop.style.top = rect.bottom + 4 + "px";
  let esquerda = rect.right - pop.offsetWidth;
  if (esquerda < 8) esquerda = 8;
  pop.style.left = esquerda + "px";
}

export function soltarConta(): void {
  raiz?.unmount();
  raiz = null;
}
