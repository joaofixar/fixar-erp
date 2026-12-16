// Peças que mais de uma região da bancada usa: o ícone do módulo, o botão só de ícone, o
// destino de uma entrada do menu e as classes dos flutuantes.
import { Button } from "@ui-sdk/react/button";
import { Tooltip, TooltipContent, TooltipTrigger } from "@ui-sdk/react/tooltip";
import {
  Calculator,
  ChartColumn,
  Folder,
  Globe,
  LayoutGrid,
  Package,
  ReceiptText,
  Settings,
  ShoppingCart,
  Users,
  Wallet,
  type LucideIcon,
} from "lucide-react";
import { useEffect, useLayoutEffect, useState, type ComponentProps } from "react";
import { flushSync } from "react-dom";
import { DICA } from "../../desktop/componentes/Botao";
import { estado, fecharPaleta, fecharPops, ganchos, ouvir } from "../estado";
import { raizDaEntrada, type Entrada } from "../menu";
import { registrarRecente } from "../preferidas";
import { abrirTelaDoMenu } from "../telas";

const ICONE_DO_GRUPO: Record<string, LucideIcon> = {
  cadastros: Users,
  vendas: ShoppingCart,
  estoque: Package,
  financeiro: Wallet,
  fiscal: ReceiptText,
  comex: Globe,
  contabil: Calculator,
  gerencial: ChartColumn,
  apps: LayoutGrid,
  outros: Folder,
  configuracao: Settings,
};

export function IconeDoGrupo({ chave, tamanho, className }: { chave: string; tamanho: number; className?: string }) {
  const Desenho = ICONE_DO_GRUPO[chave] ?? Folder;
  return <Desenho size={tamanho} aria-hidden="true" className={className} />;
}

/** Botão só com ícone: o rótulo vai para o leitor de tela e para a dica. */
export function BotaoDeIcone({
  rotulo,
  dica = rotulo,
  lado = "bottom",
  className,
  children,
  ...resto
}: ComponentProps<typeof Button> & { rotulo: string; dica?: string; lado?: "bottom" | "right" }) {
  return (
    <Tooltip>
      <TooltipTrigger
        render={
          <Button {...resto} aria-label={rotulo} className={className}>
            {children}
          </Button>
        }
      />
      <TooltipContent side={lado} sideOffset={4} className={DICA}>
        {dica}
      </TooltipContent>
    </Tooltip>
  );
}

/** Abre o destino da entrada: tela nova vira aba; tela do legado roda a ação dele. */
export function escolher(entrada: Entrada, evento?: { ctrlKey?: boolean }): void {
  fecharPops();
  fecharPaleta();
  registrarRecente(entrada);
  if (entrada.tela) abrirTelaDoMenu(entrada.tela, entrada.nome);
  else if (entrada.acao) ganchos.executar(entrada.acao, { ctrlKey: evento?.ctrlKey ?? false });
}

export function ehAVisivel(entrada: Entrada): boolean {
  return estado.visivel != null && raizDaEntrada(entrada) === estado.visivel;
}

export function abreFora(entrada: Entrada): boolean {
  return entrada.acao?.includes("window.open(") ?? false;
}

/** O código de transação da entrada (ADR 0048), em monoespaçada, na frente do nome. */
export function CodigoDaEntrada({ codigo }: { codigo?: string }) {
  return (
    <span data-fx-codigo="" aria-hidden="true" className="tw:w-[3.4ch] tw:shrink-0 tw:font-mono tw:text-cromado-rotulo tw:text-muted">
      {codigo ?? ""}
    </span>
  );
}

/** Os atributos que dizem o destino da entrada, lidos pelos testes e pelo percurso. */
export function destino(entrada: Entrada) {
  return {
    "data-fx-item": "",
    "data-fx-tela": entrada.tela,
    "data-fx-titulo": entrada.tela ? entrada.nome : undefined,
    "data-fx-acao": entrada.tela ? undefined : entrada.acao,
  };
}

/** Pinta de novo a cada mudança do estado do shell. O aviso é síncrono (os testes leem o DOM no clique). */
export function useEstado(): number {
  const [revisao, setRevisao] = useState(estado.revisao);
  useLayoutEffect(() => ouvir(() => flushSync(() => setRevisao(estado.revisao))), []);
  return revisao;
}

/** Pinta de novo quando a janela do navegador muda de tamanho (quem se posiciona pela área). */
export function useMedidaDaJanela(): void {
  const [, setMedida] = useState(0);
  useEffect(() => {
    const medir = () => setMedida((n) => n + 1);
    window.addEventListener("resize", medir);
    return () => window.removeEventListener("resize", medir);
  }, []);
}

// Os flutuantes (Menu do UI SDK) e a paleta: superfície de papel sobre qualquer região.
export const CONTEUDO_DO_MENU =
  "tw:z-200002 tw:max-h-(--available-height) tw:overflow-auto tw:rounded-lg tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1 tw:text-cromado tw:text-ink tw:shadow-flutuante tw:outline-none";
export const ROTULO_DO_MENU =
  "tw:px-2 tw:pb-1 tw:pt-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted";
export const ITEM_DO_MENU =
  "tw:flex tw:w-full tw:cursor-default tw:items-center tw:gap-2 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink tw:outline-none tw:data-highlighted:bg-hover tw:data-checked:font-medium";
export const SEPARADOR = "tw:mx-1 tw:my-1 tw:h-px tw:bg-line";

/** O rótulo das regiões (TELAS, INSPETOR): caixa alta pequena, como no modelo F. */
export const ROTULO_DA_REGIAO =
  "tw:m-0 tw:flex tw:h-[26px] tw:shrink-0 tw:items-center tw:gap-2 tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted";
