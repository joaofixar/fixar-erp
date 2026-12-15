// Os ícones do desktop, num lugar só: o mesmo estado tem o mesmo ícone em toda tela
// (CODING_STANDARDS.md, Frontend). A tela pede o ícone pelo nome, não pelo desenho: trocar o
// desenho de "atencao" é mexer só aqui.
//
// Botão com rótulo não leva ícone: o rótulo e o atalho já dizem o que ele faz. O ícone fica
// para o estado (aviso, confirmação), para o controle que não tem rótulo e para a barra de
// comandos do modelo F (ADR 0052), que mostra ícone e nome, como num sistema de mesa.
//
// Os desenhos são do lucide-react. O empacotador leva só os que esta tabela cita.
import { ArrowDown, ArrowDownToLine, ArrowUp, Ban, Calendar, Check, ChevronDown, CircleAlert, CircleCheck, Copy, Download, Eye, EyeOff, FileText, Filter, Info, LoaderCircle, Maximize2, Pencil, Play, Plus, Printer, RotateCw, Save, Search, Trash2, TriangleAlert, Undo2, X, type LucideIcon } from "lucide-react";
import { cx } from "./classes";

export const ICONES = {
  seta: ChevronDown,
  crescente: ArrowUp,
  decrescente: ArrowDown,
  calendario: Calendar,
  lupa: Search,
  erro: CircleAlert,
  atencao: TriangleAlert,
  sucesso: CircleCheck,
  info: Info,
  olho: Eye,
  "olho-fechado": EyeOff,
  fechar: X,
  expandir: Maximize2,
  carregando: LoaderCircle,
  baixa: ArrowDownToLine,
  estorno: Undo2,
  documento: FileText,
  incluir: Plus,
  atualizar: RotateCw,
  filtro: Filter,
  exportar: Download,
  imprimir: Printer,
  gravar: Save,
  copiar: Copy,
  excluir: Trash2,
  cancelar: Ban,
  confirmar: Check,
  editar: Pencil,
  executar: Play,
} as const satisfies Record<string, LucideIcon>;

export type NomeDoIcone = keyof typeof ICONES;

type Props = {
  nome: NomeDoIcone;
  // Sem rótulo o ícone é enfeite do texto ao lado e some para o leitor de tela.
  rotulo?: string;
  className?: string;
};

// O tamanho acompanha o texto em volta (--spacing-icone): o ícone cresce com o passo de
// densidade. O traço vai por classe, e não só pelos atributos do svg: dentro de uma janela
// do desktop a regra de isolamento (desktop.css) desfaz o que não vem das camadas.
const DESENHO =
  "tw:size-icone tw:shrink-0 tw:fill-none tw:stroke-current tw:stroke-2 tw:[stroke-linecap:round] tw:[stroke-linejoin:round]";

export function Icone({ nome, rotulo, className }: Props) {
  const Desenho = ICONES[nome];
  return (
    <Desenho
      aria-hidden={rotulo ? undefined : true}
      aria-label={rotulo}
      role={rotulo ? "img" : undefined}
      className={cx(DESENHO, className)}
    />
  );
}
