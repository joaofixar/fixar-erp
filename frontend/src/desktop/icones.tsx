// Os ícones do desktop, num lugar só: a mesma função tem o mesmo ícone em toda tela
// (CODING_STANDARDS.md, Frontend), como o atalho em atalhos.ts. A tela pede o ícone pelo
// nome da função, não pelo desenho: trocar o desenho de "incluir" é mexer só aqui.
//
// Os desenhos são do lucide-react. O empacotador leva só os que esta tabela cita.
import {
  ArrowLeft,
  ChevronDown,
  CircleAlert,
  CircleCheck,
  FilterX,
  Info,
  ListFilter,
  Plus,
  RefreshCw,
  RotateCcw,
  Save,
  SquareArrowOutUpRight,
  TriangleAlert,
  UserPlus,
  X,
  type LucideIcon,
} from "lucide-react";
import { cx } from "./classes";

export const ICONES = {
  incluir: Plus,
  atualizar: RefreshCw,
  filtrar: ListFilter,
  limpar: FilterX,
  gravar: Save,
  cancelar: X,
  fechar: X,
  voltar: ArrowLeft,
  // Abre o registro em outra aba do desktop.
  abrir: SquareArrowOutUpRight,
  // Dá mais um papel ao mesmo cadastro (cliente que passa a ser também fornecedor).
  tornar: UserPlus,
  reativar: RotateCcw,
  seta: ChevronDown,
  erro: CircleAlert,
  atencao: TriangleAlert,
  sucesso: CircleCheck,
  info: Info,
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
