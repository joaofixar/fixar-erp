// O botão do desktop. Uma tela tem um botão primário, a ação principal dela.
//
//   atalho  as teclas da ação (de ATALHOS). Aparecem ao lado do rótulo, e apertá-las é
//           apertar o botão.
//   motivo  por que a ação está indisponível. O botão continua visível e alcançável pelo
//           teclado, e a dica diz o motivo.
import { Button } from "@ui-sdk/react/button";
import { useShortcutHint } from "@ui-sdk/react/shortcuts";
import { Tooltip, TooltipContent, TooltipTrigger } from "@ui-sdk/react/tooltip";
import * as React from "react";
import { useAtalho } from "../atalhos";
import { cx } from "../classes";
import { Icone, iconeDoComando, type NomeDoIcone } from "../icones";
import { Tecla } from "./Tecla";

// comando e comandoPrimario: o botão da barra de comandos do modelo F (ADR 0052), plano, com
// ícone e nome, mais baixo que o do formulário.
export type VarianteDoBotao = "primario" | "padrao" | "perigo" | "discreto" | "comando" | "comandoPrimario" | "comandoPerigo";

const BASE =
  "tw:inline-flex tw:h-campo tw:shrink-0 tw:items-center tw:justify-center tw:gap-1.5 tw:rounded-md tw:border tw:px-2.5 " +
  "tw:text-passo tw:font-medium tw:whitespace-nowrap tw:outline-none tw:select-none " +
  "tw:focus-visible:shadow-foco tw:data-disabled:opacity-55 tw:data-pending:opacity-70";

const VARIANTES: Record<VarianteDoBotao, string> = {
  primario:
    "tw:border-accent tw:bg-accent tw:text-on-accent tw:hover:bg-accent-strong tw:focus-visible:border-accent-strong",
  padrao: "tw:border-line-strong tw:bg-paper tw:text-ink tw:hover:bg-hover tw:focus-visible:border-accent",
  perigo:
    "tw:border-danger-line tw:bg-paper tw:text-danger tw:hover:bg-danger-soft tw:focus-visible:border-danger",
  discreto: "tw:border-transparent tw:text-ink tw:hover:bg-hover tw:focus-visible:border-accent",
  comando: "tw:h-7 tw:rounded-sm tw:border-transparent tw:px-2 tw:text-ink tw:hover:bg-hover tw:focus-visible:border-accent",
  comandoPrimario:
    "tw:h-7 tw:rounded-sm tw:border-accent tw:bg-accent tw:px-2 tw:text-on-accent tw:hover:bg-accent-strong tw:focus-visible:border-accent-strong",
  comandoPerigo: "tw:h-7 tw:rounded-sm tw:border-transparent tw:px-2 tw:text-danger tw:hover:bg-danger-soft tw:focus-visible:border-danger",
};

// Dentro da barra de comandos (a aba da bancada, ADR 0054), o botão vira comando: plano, com o
// ícone pelo rótulo. Quem já pede a variante de comando fica como pediu.
const NaBarra = React.createContext(false);
export const NaBarraDeComandos = NaBarra.Provider;

const NA_BARRA: Partial<Record<VarianteDoBotao, VarianteDoBotao>> = {
  primario: "comandoPrimario",
  padrao: "comando",
  discreto: "comando",
  perigo: "comandoPerigo",
};

/** As classes do botão, para a parte de um componente que já é o botão (o Close de um diálogo). */
export function classesDoBotao(variante: VarianteDoBotao = "padrao"): string {
  return cx(BASE, VARIANTES[variante]);
}

export const DICA =
  "tw:max-w-64 tw:rounded-md tw:bg-side tw:px-2 tw:py-1 tw:text-cromado-rotulo tw:text-side-ink tw:shadow-flutuante";

type Props = Omit<React.ComponentProps<typeof Button>, "className" | "children"> & {
  variante?: VarianteDoBotao;
  // O ícone na frente do nome (a barra de comandos, ADR 0052).
  icone?: NomeDoIcone;
  atalho?: string;
  // As ferramentas da lista (Filtro, Atualizar) não escrevem a tecla: ela fica na dica.
  teclaOculta?: boolean;
  motivo?: string;
  className?: string;
  children: React.ReactNode;
};

export function Botao({ variante: pedida = "padrao", icone: proprio, atalho, teclaOculta, motivo, className, children, disabled, ...resto }: Props) {
  const naBarra = React.useContext(NaBarra);
  const variante = naBarra ? (NA_BARRA[pedida] ?? pedida) : pedida;
  const icone = proprio ?? (naBarra && typeof children === "string" ? iconeDoComando("", children) : undefined);
  const botao = React.useRef<HTMLButtonElement>(null);
  const dica = useShortcutHint(atalho ?? "");
  useAtalho(atalho, () => botao.current?.click(), typeof children === "string" ? children : undefined);

  const pronto = (
    <Button
      {...resto}
      ref={botao}
      disabled={disabled}
      // Desabilitado, o botão continua na ordem do Tab: quem navega pelo teclado o acha.
      focusableWhenDisabled
      aria-keyshortcuts={atalho ? dica.ariaKeyshortcuts : undefined}
      data-variante={variante}
      title={teclaOculta && atalho ? (typeof children === "string" ? children : (resto["aria-label"] ?? "")) + " (" + dica.text + ")" : resto.title}
      // Na barra, a ação principal vem primeiro, como no modelo F, onde quer que a tela a ponha.
      className={cx(BASE, VARIANTES[variante], naBarra && variante === "comandoPrimario" && "tw:order-first", className)}
    >
      {icone && <Icone nome={icone} />}
      {children}
      {atalho && !teclaOculta && <Tecla atalho={atalho} sobreAcento={variante === "primario" || variante === "comandoPrimario"} />}
    </Button>
  );

  if (!disabled || !motivo) return pronto;
  return (
    <Tooltip>
      <TooltipTrigger render={pronto} />
      <TooltipContent side="bottom" align="start" sideOffset={4} className={DICA}>
        {motivo}
      </TooltipContent>
    </Tooltip>
  );
}
