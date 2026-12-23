// As telas livres do desktop (docs/adr/0019): a rota da tela no servidor, que vem no nó
// [data-fx-tela], e o arquivo dela em src/desktop/livres/{modulo}/{tela}.tsx. Cada uma é um
// import() próprio: o código dela só chega quando a tela abre (o pedaço telas-*.js).
import type * as React from "react";
import type { Fonte } from "../tela/contrato";
import type { Hospede } from "../tela/hospede";

// chave: o registro em que a tela abre, quando ela é de um registro só (a janela do usuário).
// tomarFoco: falso quando a tela divide a página com outras (o mostruário).
export type PropsDaTelaLivre = {
  fonte: Fonte;
  hospede?: Hospede;
  chave?: string;
  tomarFoco?: boolean;
};

export type CargaDaTelaLivre = () => Promise<{
  default: React.ComponentType<PropsDaTelaLivre>;
}>;

export const TELAS_LIVRES: Record<string, CargaDaTelaLivre> = {
  "/fx/etc/auditoria/": () => import("./etc/auditoria"),
  "/fx/cad/usuario/": () => import("./cad/usuario"),
  "/fx/fis/simulador/": () => import("./fis/simulador"),
  "/fx/est/conferenciacega/": () => import("./est/conferenciacega"),
  "/fx/ven/pdv/": () => import("./ven/pdv"),
  "/fx/crm/crm/": () => import("./crm/crm"),
  // Serasa - Relato: os arquivos do Relato para subir no portal do Serasa.
  "/fx/fin/serasa/": () => import("./fin/serasa"),
};

// A janela livre: a tela é a lista padrão (edicao 'livre' no contrato), e só o corpo da
// janela de edição é um desenho próprio. O desenho monta a própria Janela — título, largura
// e rodapé são dele — e fala pela Fonte (consulta/comando).
export type PropsDaJanelaLivre = {
  fonte: Fonte;
  // A chave da linha aberta; vazia na inclusão.
  chave: string;
  // A aba da lista de onde a linha veio; vazia, a principal.
  aba: string;
  aoFechar: () => void;
};

export type CargaDaJanelaLivre = () => Promise<{
  default: React.ComponentType<PropsDaJanelaLivre>;
}>;

export const JANELAS_LIVRES: Record<string, CargaDaJanelaLivre> = {
  "/fx/ven/crm/": () => import("./ven/crm"),
  // Os pedidos têm opção própria no menu; o documento abre na mesma janela do C.R.M.
  "/fx/ven/pedidos/": () =>
    import("./ven/crm").then((m) => ({ default: m.JanelaDaAnaliseDePedido })),
  // As abas da bancada antiga reusam o mesmo documento, com a C029 da aba (130 e 131).
  "/fx/crm/orcamentos/": () => import("./ven/crm"),
  "/fx/crm/pedidos/": () =>
    import("./ven/crm").then((m) => ({ default: m.JanelaDaAnaliseDePedido })),
  "/fx/ven/condicoes/": () => import("./ven/condicoes"),
  // As análises abrem o documento na janela do C.R.M., só para leitura (o servidor tira os botões).
  "/fx/ven/analiseorcamento/": () =>
    import("./ven/crm").then((m) => ({
      default: m.JanelaDaAnaliseDeOrcamento,
    })),
  "/fx/ven/analisepedido/": () =>
    import("./ven/crm").then((m) => ({ default: m.JanelaDaAnaliseDePedido })),
  // O título a receber; o pedido de origem abre dentro dela na janela do C.R.M., só para leitura.
  "/fx/fin/receber/": () => import("./fin/receber"),
  "/fx/fin/pagar/": () => import("./fin/receber"),
  // A conta do Caixa e Bancos: saldo, resumo do período e o extrato.
  "/fx/fin/caixa/": () => import("./fin/caixa"),
  // A análise de crédito (fin/analisecredito): o pedido da fila, ou o cliente da aba Notas.
  "/fx/fin/analisecredito/": () => import("./fin/analisecredito"),
  // O limite de crédito do cliente (a aba Clientes da Análise de Crédito do legado).
  "/fx/fin/limites/": () => import("./fin/limites"),
  // Créditos Troca (fin/creditostroca): o saldo e os lançamentos do cliente.
  "/fx/fin/creditostroca/": () => import("./fin/creditostroca"),
  // O perfil de acesso: clientes que vê, módulos e permissões, gravados por diferença.
  "/fx/cad/perfis/": () => import("./cad/perfil"),
  // A equipe de vendas: responsáveis e vendedores numa grade.
  "/fx/cad/equipes/": () => import("./cad/equipe"),
};
