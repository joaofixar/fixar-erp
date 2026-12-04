// O que o shell lembra enquanto a página está aberta. A lista de abas vive só nesta página:
// recarregar ou entrar de novo abre vazia. Os grupos abertos e a sidebar recolhida ficam
// no localStorage.
import { lerGruposAbertos, lerPreferencia } from "./preferencias";

export interface Aba {
  /** A raiz das janelas da aba (janelaIdRoot no Hardness). */
  raiz: string;
  titulo: string;
}

/** Os flutuantes do topo e da sidebar. Só um fica aberto. */
export type Pop = "empresa" | "grupo" | "avatar" | "troca" | "apps" | "sino";

export const estado = {
  abas: [] as Aba[],
  /** Raiz da aba à mostra. null é o Início, com a área de trabalho. */
  visivel: null as string | null,
  pop: null as Pop | null,
  /** Chave do grupo que o pop "grupo" lista, com a sidebar recolhida. */
  grupoDoPop: null as string | null,
  recolhida: lerPreferencia("fx-sidebar") === "recolhida",
  gruposAbertos: lerGruposAbertos(),
  /** Raiz da aba que está sendo arrastada na faixa. */
  arrastando: null as string | null,
};

// A raiz que o Hardness guarda na janela pode não ser texto; só a igual, sem conversão, é aba.
export function indiceDaAba(raiz: unknown): number {
  return estado.abas.findIndex((aba) => aba.raiz === raiz);
}
