// A divisa entre duas regiões da bancada: arrastar muda a largura da árvore ou do inspetor, ou
// a altura do painel inferior.
//
// Não é o Resizable do UI SDK: ele guarda o tamanho em porcentagem e reparte a diferença
// quando a janela do navegador muda. Na bancada a árvore, o inspetor e o painel ficam com a
// medida em pixels que a pessoa escolheu, e só o centro estica. A divisa é um separator do
// ARIA: alcança-se com Tab, as setas andam 16 px, Home e End vão aos limites e o duplo clique
// volta à medida padrão.
import { useRef, type KeyboardEvent, type PointerEvent } from "react";
import { estado, MEDIDAS, medir, type Medida } from "../estado";

const PASSO = 16;

export function Divisa({ qual, rotulo }: { qual: Medida; rotulo: string }) {
  // A árvore cresce para a direita; o inspetor, para a esquerda; o painel, para cima.
  const vertical = qual !== "painel";
  const sinal = qual === "arvore" ? 1 : -1;
  const { minimo, maximo, padrao } = MEDIDAS[qual];
  const inicio = useRef<{ ponto: number; medida: number } | null>(null);

  function aoApertar(evento: PointerEvent<HTMLDivElement>) {
    if (evento.button !== 0) return;
    evento.preventDefault();
    evento.currentTarget.setPointerCapture?.(evento.pointerId);
    inicio.current = { ponto: vertical ? evento.clientX : evento.clientY, medida: estado.medidas[qual] };
    document.documentElement.setAttribute("data-fx-arrastando", vertical ? "coluna" : "linha");
  }

  function aoMover(evento: PointerEvent<HTMLDivElement>) {
    const de = inicio.current;
    if (!de) return;
    const ponto = vertical ? evento.clientX : evento.clientY;
    medir(qual, de.medida + (ponto - de.ponto) * sinal);
  }

  function aoSoltar(evento: PointerEvent<HTMLDivElement>) {
    if (!inicio.current) return;
    inicio.current = null;
    evento.currentTarget.releasePointerCapture?.(evento.pointerId);
    document.documentElement.removeAttribute("data-fx-arrastando");
    medir(qual, estado.medidas[qual], true);
  }

  function aoTecla(evento: KeyboardEvent<HTMLDivElement>) {
    const atual = estado.medidas[qual];
    const crescer = vertical ? (sinal > 0 ? "ArrowRight" : "ArrowLeft") : "ArrowUp";
    const diminuir = vertical ? (sinal > 0 ? "ArrowLeft" : "ArrowRight") : "ArrowDown";
    let proxima: number | null = null;
    if (evento.key === crescer) proxima = atual + PASSO;
    else if (evento.key === diminuir) proxima = atual - PASSO;
    else if (evento.key === "Home") proxima = minimo;
    else if (evento.key === "End") proxima = maximo;
    if (proxima == null) return;
    evento.preventDefault();
    medir(qual, proxima, true);
  }

  return (
    <div
      role="separator"
      tabIndex={0}
      aria-label={rotulo}
      aria-orientation={vertical ? "vertical" : "horizontal"}
      aria-valuemin={minimo}
      aria-valuemax={maximo}
      aria-valuenow={estado.medidas[qual]}
      data-fx-divisa={qual}
      title={rotulo + " (duplo clique volta ao padrão)"}
      className={
        "tw:group tw:relative tw:z-10 tw:shrink-0 tw:bg-divisa tw:outline-none tw:focus-visible:bg-accent " +
        (vertical ? "tw:w-px tw:cursor-col-resize" : "tw:h-px tw:cursor-row-resize")
      }
      onPointerDown={aoApertar}
      onPointerMove={aoMover}
      onPointerUp={aoSoltar}
      onPointerCancel={aoSoltar}
      onDoubleClick={() => medir(qual, padrao, true)}
      onKeyDown={aoTecla}
    >
      {/* A área de pegar é maior que a linha de 1 px. */}
      <span
        aria-hidden="true"
        className={
          "tw:absolute tw:bg-accent tw:opacity-0 tw:transition-opacity tw:delay-150 tw:group-hover:opacity-100 " +
          (vertical ? "tw:inset-y-0 tw:-left-[2px] tw:w-[5px]" : "tw:inset-x-0 tw:-top-[2px] tw:h-[5px]")
        }
      />
    </div>
  );
}
