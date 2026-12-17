// O perfil e a equipe de vendas de exemplo, nas janelas da bancada (livres/cad/perfil.tsx e
// equipe.tsx): a resposta das consultas perfil e equipe, com a gravação na memória.
import type { Fonte } from "../src/desktop";

const espera = (ms: number) => new Promise((pronto) => setTimeout(pronto, ms));

const MODULOS: [string, [string, string, string, boolean][]][] = [
  ["Cadastros", [["1", "Clientes", "Menu", true], ["2", "Incluir cliente", "Ação", true], ["3", "Produtos", "Menu", false], ["4", "Fornecedores", "Menu", false], ["5", "Transportadoras", "Menu", false]]],
  ["Vendas", [["14", "Orçamentos e pedidos", "Menu", true], ["16", "Gerar pedido", "Ação", true], ["17", "Gerar NF-e", "Ação", false], ["18", "Análise de orçamento", "Menu", false], ["20", "Liberar para expedição", "Ação", true], ["99", "Análise de pedido", "Menu", false], ["103", "Condições de pagamento", "Menu", true]]],
  ["Financeiro", [["35", "Contas a receber", "Menu", false], ["36", "Contas a pagar", "Menu", false], ["37", "Caixa e bancos", "Menu", false], ["39", "Análise de crédito", "Menu", false], ["190", "Incluir título a receber", "Ação", false]]],
  ["Estoque", [["110", "Expedição", "Menu", false], ["111", "Excluir título pago", "Ação", false]]],
  ["Configuração", [["84", "Usuários/Perfis", "Menu", false], ["86", "Usuário", "Menu", true]]],
];

export function perfil(): Fonte {
  const liberadas = new Map(MODULOS.flatMap(([, ps]) => ps.map(([id, , , l]) => [id, l] as const)));
  let nome = "TELEVENDAS";
  let visibilidade = "meus";
  return {
    id: "exemplo/perfil",
    lista: () => Promise.reject(new Error("Sem lista no exemplo.")),
    formulario: () => Promise.reject(new Error("A janela fala por consulta e comando.")),
    gravar: () => Promise.reject(new Error("A janela fala por consulta e comando.")),
    async consultar(_nome, _dados, esquema) {
      await espera(60);
      return esquema.parse({
        id: "59",
        nome,
        virada: true,
        aviso: "",
        visibilidade,
        semLimite: false,
        opcoesDeVisibilidade: [
          { valor: "todos", rotulo: "Todos os clientes" },
          { valor: "equipe", rotulo: "Da equipe" },
          { valor: "meus", rotulo: "Só os meus" },
        ],
        modulos: MODULOS.map(([m, ps]) => ({ nome: m, permissoes: ps.map(([id, rotulo, tipo]) => ({ id, rotulo, tipo, liberada: liberadas.get(id) ?? false })) })),
        perfis: [{ valor: "57", rotulo: "ADMINISTRADOR" }, { valor: "60", rotulo: "FINANCEIRO" }],
        secoes: [
          { titulo: "Perfil", linhas: [{ rotulo: "Usuários ativos", valor: "4" }, { rotulo: "Menus", valor: "5" }, { rotulo: "Ações", valor: "3" }] },
          { titulo: "Vendas", linhas: [{ rotulo: "Clientes que vê", valor: "Só os dele" }, { rotulo: "Aprova qualquer alçada", valor: "Não" }] },
        ],
        tabelas: [
          { id: "usuarios", titulo: "Usuários (4)", colunas: [{ rotulo: "Id", numero: true }, { rotulo: "Nome" }, { rotulo: "Empresa" }, { rotulo: "Tipo" }], linhas: [["236", "ANA SILVA", "MATRIZ", "Vendedor"], ["240", "CARLA SOUZA", "MATRIZ", "Vendedor"], ["241", "PEDRO LIMA", "MATRIZ", "Vendedor"], ["245", "RITA ALVES", "FILIAL SP", "Vendedor"]] },
          { id: "historico", titulo: "Histórico", colunas: [{ rotulo: "Quando" }, { rotulo: "Quem" }, { rotulo: "O quê" }, { rotulo: "Detalhe" }], linhas: [["16/12/2026 14:02", "jhon", "Gravou o perfil", "liberou Liberar para expedição"]] },
        ],
      });
    },
    async comando(_nome, _chave, dados) {
      await espera(200);
      const d = dados as Record<string, string>;
      nome = (d.nome ?? nome).toUpperCase();
      visibilidade = d.visibilidade ?? visibilidade;
      for (const id of (d.liberar ?? "").split(",").filter(Boolean)) liberadas.set(id, true);
      for (const id of (d.bloquear ?? "").split(",").filter(Boolean)) liberadas.set(id, false);
      return { ok: true, chave: "59" };
    },
  };
}

export function equipe(): Fonte {
  return {
    id: "exemplo/equipe",
    lista: () => Promise.reject(new Error("Sem lista no exemplo.")),
    formulario: () => Promise.reject(new Error("A janela fala por consulta e comando.")),
    gravar: () => Promise.reject(new Error("A janela fala por consulta e comando.")),
    async consultar(_nome, _dados, esquema) {
      await espera(60);
      const membros = [
        ["236", "ANA SILVA", "ana", "responsavel", 0, 3],
        ["250", "BRUNO COSTA", "bruno", "responsavel", 12, 5],
        ["240", "CARLA SOUZA", "carla", "vendedor", 412, 38],
        ["241", "PEDRO LIMA", "pedro", "vendedor", 380, 29],
        ["245", "RITA ALVES", "rita", "vendedor", 297, 21],
        ["246", "SANDRA DIAS", "sandra", "vendedor", 0, 0],
      ] as const;
      return esquema.parse({
        id: "3",
        nome: "Televendas",
        ativo: true,
        virada: true,
        aviso: "",
        membros: membros.map(([usuario, nome, login, papel, clientes, orcamentos]) => ({ usuario, nome, login, papel, ativo: true, clientes, orcamentos })),
        usuarios: [{ valor: "260", rotulo: "MARCOS REIS · marcos" }, { valor: "261", rotulo: "JULIA NUNES · julia" }],
        secoes: [{ titulo: "Equipe", linhas: [
          { rotulo: "Responsáveis", valor: "2" },
          { rotulo: "Vendedores", valor: "4" },
          { rotulo: "Clientes", valor: "1101" },
          { rotulo: "Orçamentos no mês", valor: "96" },
          { rotulo: "Situação", valor: "Ativa", tom: "sucesso" },
        ] }],
        tabelas: [{ id: "historico", titulo: "Histórico", colunas: [{ rotulo: "Quando" }, { rotulo: "Quem" }, { rotulo: "O quê" }, { rotulo: "Detalhe" }], linhas: [["16/12/2026 15:10", "jhon", "Gravou a equipe", "Televendas, ativa: 2 responsáveis, 4 vendedores"]] }],
      });
    },
    async comando() {
      await espera(200);
      return { ok: true, chave: "3" };
    },
  };
}
