// A janela do usuário: o cadastro de quem está na sessão, solto da aba (ADR 0033). Fica no
// body, fora do #fx-shell, para passar por cima do #desktop, onde o diálogo do legado abre
// numa camada acima do chrome. Não tem véu: a aba de trás continua alcançável, e a janela
// fica até a pessoa fechar. O shell dá só a moldura: o desenho de dentro (livres/cad/usuario,
// montado por usuario.ts) traz o cabeçalho, o fechar e as ações. Esc pede o fechamento a ele,
// que pergunta antes se há alteração não gravada. A altura acompanha o conteúdo.
import { useEffect, useRef } from "react";
import { createPortal } from "react-dom";
import { estado } from "../estado";
import { fecharJanelaDoUsuario, montarJanelaDoUsuario } from "../usuario";
import { useMedidaDaJanela } from "./comum";


const EDITAVEL_DA_JANELA = "input:not([type='hidden']):not([readonly]):not([disabled]), textarea:not([readonly])";

export function JanelaDoUsuario() {
  const { janelaAberta: aberta, pedidosDeAbrir } = estado.usuario;
  const quadro = useRef<HTMLElement>(null);
  const corpo = useRef<HTMLDivElement>(null);
  // Onde o foco estava quando a janela foi pedida, para voltar ao fechar.
  const voltarPara = useRef<HTMLElement | null>(null);
  useMedidaDaJanela();

  useEffect(() => {
    if (!aberta || !corpo.current) return;
    return montarJanelaDoUsuario(corpo.current);
  }, [aberta]);

  // Abrir de novo traz a janela: o foco volta para o primeiro campo dela. Na primeira vez a
  // ficha põe o foco sozinha, quando chega.
  useEffect(() => {
    const janela = quadro.current;
    if (!aberta || !janela || janela.contains(document.activeElement)) return;
    if (document.activeElement instanceof HTMLElement) voltarPara.current = document.activeElement;
    (janela.querySelector<HTMLElement>(EDITAVEL_DA_JANELA) ?? janela).focus({ preventScroll: true });
  }, [aberta, pedidosDeAbrir]);

  // Ao fechar, o foco volta para onde estava. Se era o item do flutuante, que já saiu, vai para
  // o botão do topo que o abriu.
  useEffect(() => {
    if (aberta) return;
    const antes = voltarPara.current;
    voltarPara.current = null;
    if (!antes) return;
    const alvo = antes.isConnected ? antes : document.querySelector<HTMLElement>("[data-fx-avatar]");
    alvo?.focus({ preventScroll: true });
  }, [aberta]);

  if (!aberta) return null;
  // A janela fica sobre a área das abas, não sobre a árvore nem o topo.
  const area = document.getElementById("fx-area")?.getBoundingClientRect();
  const posicao = area
    ? {
        top: area.top + 12 + "px",
        left: area.left + area.width / 2 + "px",
        width: Math.max(320, Math.min(760, area.width - 24)) + "px",
        maxHeight: Math.max(240, area.height - 24) + "px",
        transform: "translateX(-50%)",
      }
    : undefined;

  return createPortal(
    <section
      ref={quadro}
      role="dialog"
      aria-modal="false"
      aria-label="Usuário"
      data-fx-janela-usuario=""
      // As teclas que nascem aqui não chegam aos atalhos do Hardness (legado.ts, cercar).
      data-fx-react=""
      tabIndex={-1}
      style={posicao}
      className="tw:fixed tw:z-1000 tw:flex tw:flex-col tw:overflow-hidden tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:font-sans tw:text-cromado tw:text-ink tw:shadow-flutuante tw:outline-none"
      onKeyDown={(evento) => {
        if (evento.key !== "Escape" || evento.defaultPrevented) return;
        // O Esc de uma janela de dentro da ficha (Alterar senha) é dela.
        const alvo = evento.target as Element;
        if (alvo.closest?.("[role='dialog'], [role='alertdialog']") !== quadro.current) return;
        evento.preventDefault();
        evento.stopPropagation();
        fecharJanelaDoUsuario();
      }}
    >
      {/* O React do shell não preenche este nó: o desenho é montado nele pelo pacote das telas. */}
      <div ref={corpo} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:bg-paper" />
    </section>,
    document.body,
  );
}
