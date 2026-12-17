// Os ícones do desktop, num lugar só: o mesmo estado tem o mesmo ícone em toda tela
// (CODING_STANDARDS.md, Frontend). A tela pede o ícone pelo nome, não pelo desenho: trocar o
// desenho de "atencao" é mexer só aqui.
//
// Botão com rótulo não leva ícone: o rótulo e o atalho já dizem o que ele faz. O ícone fica
// para o estado (aviso, confirmação), para o controle que não tem rótulo e para a barra de
// comandos do modelo F (ADR 0052), que mostra ícone e nome, como num sistema de mesa.
//
// Os desenhos são do lucide-react. O empacotador leva só os que esta tabela cita.
import { ArrowDown, SquareArrowOutUpRight, ArrowDownToLine, ArrowUp, Ban, Calendar, Check, ChevronDown, CircleAlert, CircleCheck, Copy, Download, Eye, EyeOff, FileText, Filter, ImagePlus, Info, LoaderCircle, Mail, Maximize2, MessageCircle, Pencil, Play, Plus, Printer, RotateCw, Save, Search, Trash2, TriangleAlert, Undo2, X, Columns3, Bookmark, Bold, Italic, Underline, Link, AlignLeft, AlignCenter, AlignRight, List, ListOrdered, Palette, RemoveFormatting, Redo2, type LucideIcon } from "lucide-react";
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
  visoes: Bookmark,
  exportar: Download,
  imprimir: Printer,
  abrir: SquareArrowOutUpRight,
  whatsapp: MessageCircle,
  email: Mail,
  gravar: Save,
  copiar: Copy,
  excluir: Trash2,
  cancelar: Ban,
  confirmar: Check,
  editar: Pencil,
  executar: Play,
  colunas: Columns3,
  foto: ImagePlus,
  negrito: Bold,
  italico: Italic,
  sublinhado: Underline,
  link: Link,
  "alinhar-esquerda": AlignLeft,
  "alinhar-centro": AlignCenter,
  "alinhar-direita": AlignRight,
  lista: List,
  "lista-numerada": ListOrdered,
  cor: Palette,
  "limpar-formato": RemoveFormatting,
  desfazer: Undo2,
  refazer: Redo2,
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

// O ícone do comando da tela pelo nome ou pelo rótulo (Baixar, Estornar, Cancelar…). Sem par, sem ícone.
export function iconeDoComando(nome: string, rotulo: string): NomeDoIcone | undefined {
  const texto = (nome + " " + rotulo).toLowerCase();
  if (/baix|receb|pag(ar|o)\b/.test(texto)) return "baixa";
  if (/estorn|devolv/.test(texto)) return "estorno";
  if (/cancel|negar|n[aã]o liberar/.test(texto)) return "cancelar";
  if (/exclu|remov|inativ/.test(texto)) return "excluir";
  if (/renegoc|duplic|copi/.test(texto)) return "copiar";
  if (/imprim|pdf/.test(texto)) return "imprimir";
  if (/aprov|liber|confer|separ/.test(texto)) return "confirmar";
  if (/inclu|novo|lan[cç]/.test(texto)) return "incluir";
  if (/alter|edit|defin/.test(texto)) return "editar";
  if (/arquivo|gerar|export/.test(texto)) return "documento";
  if (/^\s*fechar\b/.test(texto.trim())) return "fechar";
  if (/gravar/.test(texto)) return "gravar";
  if (/atualiz/.test(texto)) return "atualizar";
  return undefined;
}
