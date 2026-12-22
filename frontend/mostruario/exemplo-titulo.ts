// O título a receber de exemplo para a janela livre do financeiro (livres/fin/receber.tsx), no
// formato que backend/prog/fin/receber/Titulos::janela devolve: vencido, com uma baixa e o estorno.
import * as z from "zod/mini";
import type { Fonte } from "../src/desktop";

const comando = (nome: string, rotulo: string) => ({
  nome,
  rotulo,
  permitido: { permitido: true },
  campos: [],
});

export const TITULO = {
  tipo: "receber",
  id: "177891",
  duplicata: "A23363A",
  situacao: "Vencido",
  cliente: "FIXAR INDUSTRIAL DE FIXADORES LTDA",
  razao: "FIXAR INDUSTRIAL DE FIXADORES LTDA",
  cnpj: "09.597.355/0001-84",
  parcela: "1 de 1",
  emissao: "11/09/2026",
  vencimento: "12/09/2026",
  vencimentoOriginal: "",
  recebimento: "",
  atraso: "93 dias",
  portador: "DEVOLUCAO",
  conta: "VENDA DE MERCADORIA/PRODUTO",
  vendedor: "DIONATAN",
  nossoNumero: "",
  nota: "A23363",
  pedido: "",
  empresa: "",
  observacao: "",
  valores: {
    duplicata: "24,00",
    juros: "0,00",
    desconto: "0,00",
    taxas: "0,00",
    total: "24,00",
    recebido: "0,00",
    saldo: "24,00",
  },
  acrescimos: [],
  percentual: 0,
  contaCorrente: [
    { rotulo: "Valor da duplicata", valor: "24,00", tom: "" },
    { rotulo: "+ Juros e acréscimos", valor: "0,00", tom: "apagado" },
    { rotulo: "− Descontos", valor: "0,00", tom: "apagado" },
    { rotulo: "− Taxas do portador", valor: "0,00", tom: "apagado" },
    { rotulo: "= Total", valor: "24,00", tom: "total" },
    { rotulo: "− Recebido em 1 vez", valor: "10,00", tom: "entrada" },
    { rotulo: "+ Estornado", valor: "10,00", tom: "estorno" },
    { rotulo: "= Saldo", valor: "24,00", tom: "saldo" },
  ],
  eventos: [
    {
      quando: "2026-12-14",
      quem: "IND - CAIXINHA",
      texto: "Estorno de 10,00 · DEVOLUCAO · Teste da tela nova",
      sinal: "estorno",
    },
    {
      quando: "2026-12-14",
      quem: "IND - CAIXINHA",
      texto: "Recebido 10,00 · DEVOLUCAO",
      sinal: "baixa",
    },
    {
      quando: "2026-09-12",
      quem: "",
      texto: "Venceu sem quitar",
      sinal: "alerta",
    },
    {
      quando: "2026-09-11",
      quem: "",
      texto: "Título gerado pela NF A23363",
      sinal: "inicio",
    },
  ],
  resumo: {
    abertos: "3 títulos",
    aberto: "1.120,00",
    vencidos: "1 título",
    vencido: "24,00",
    limite: "5.000,00",
    livre: "3.880,00",
    livreNegativo: false,
  },
  cobranca: [
    ["17/12/2026 09:10", "ANA", "20/12/2026 14:30", "Prometeu pagar sexta pelo boleto"],
    ["10/12/2026 16:02", "ANA", "", "Sem resposta no telefone"],
  ],
  comandos: [
    comando("baixarTitulo", "Baixar"),
    comando("alterarTitulo", "Alterar"),
  ],
};

export function titulo(): Fonte {
  return {
    id: "exemplo/titulo",
    lista: () => Promise.reject(new Error("Sem lista.")),
    formulario: () => Promise.reject(new Error("Sem formulário.")),
    gravar: () => Promise.reject(new Error("Não grava.")),
    async consultar<T>(
      _nome: string,
      _dados: Record<string, string>,
      esquema: z.ZodMiniType<T>,
    ): Promise<T> {
      return esquema.parse(TITULO);
    },
  };
}
