// A continuação de um comando no navegador (docs/adr/0037): o servidor confere, responde ok com
// continuar {nome, chaves}, e a janela do comando roda isto antes de fechar. É o lugar das pontes
// com rotas do legado que só a sessão do navegador alcança. avisar: o andamento, para a janela.
// Fica fora do registro.ts: a janela do comando vai num pedaço dividido, e o registro ficaria nele.
export type Continuacao = (chaves: string[], avisar: (texto: string) => void) => Promise<{ ok: boolean; texto: string }>;

export type CargaDaContinuacao = () => Promise<{ default: Continuacao }>;

// Vazio desde a NF-e gerada no framework (ADR 0044): nenhuma ponte com o legado sobrou.
export const CONTINUACOES: Record<string, CargaDaContinuacao> = {};
