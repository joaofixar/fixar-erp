// Acessos de um perfil: a coluna Liberado é de marcação e grava ao marcar (Fonte.marcar).
// A opção Usuários/Perfis recusa, para ver a caixa voltar com o motivo.
import type { Fonte, Lista } from "../src/desktop";
import { arquivoDeExemplo } from "./arquivo-de-exemplo";

const espera = (ms: number) => new Promise((resolver) => window.setTimeout(resolver, ms));

const OPCOES = [
  "Cadastro > Clientes", "Cadastro > Fornecedores", "Cadastro > Produtos", "Cadastro > Transportadoras",
  "Comercial > Orçamentos", "Comercial > Pedidos", "Financeiro > Contas a pagar", "Financeiro > Contas a receber",
  "Fiscal > Notas fiscais", "Configuração > Usuários/Perfis", "Configuração > Usuário",
];
const RECUSADA = "Configuração > Usuários/Perfis";

export function acessos(): Fonte {
  const liberado = new Map(OPCOES.map((_opcao, indice) => [String(indice + 1), indice % 3 === 0 ? "S" : "N"]));

  return {
    id: "exemplo/acessos",
    async lista(): Promise<Lista> {
      await espera(150);
      return {
        titulo: "Acessos: Menu",
        colunas: [
          { id: "id", rotulo: "Id", tipo: "numero", estreita: true },
          { id: "opcao", rotulo: "Opção do menu", tipo: "texto" },
          { id: "liberado", rotulo: "Liberado", tipo: "texto", estreita: true, marcacao: true },
        ],
        filtros: [],
        linhas: OPCOES.map((opcao, indice) => {
          const chave = String(indice + 1);
          return { chave, celulas: [chave, opcao, liberado.get(chave) ?? "N"] };
        }),
        total: OPCOES.length,
        pagina: 1,
        porPagina: 50,
        incluir: { permitido: false, motivo: "Os acessos vêm do menu." },
        janela: { incluir: "Incluir acesso", editar: "Acesso", largura: 420 },
      };
    },
    exportar(formato) {
      return arquivoDeExemplo(
        formato,
        "Acessos: Menu",
        ["Id", "Opção do menu", "Liberado"],
        OPCOES.map((opcao, indice) => {
          const chave = String(indice + 1);
          return [chave, opcao, liberado.get(chave) ?? "N"];
        }),
      );
    },
    async marcar(chave, valor) {
      await espera(600);
      if (OPCOES[Number(chave) - 1] === RECUSADA) {
        return { ok: false, erro: "O perfil não pode perder o acesso à tela em que está sendo editado." };
      }
      liberado.set(chave, valor);
      return { ok: true, chave, celula: valor };
    },
    formulario: async () => {
      throw new Error("Os acessos se marcam na própria lista.");
    },
    gravar: async () => ({ ok: false, geral: "Os acessos se marcam na própria lista." }),
  };
}
