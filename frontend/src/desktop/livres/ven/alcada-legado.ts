// A conferência da alçada do orçamento, pela rota do Hardness, enquanto o VEN001::verificaAlcadaNovo
// (desconto, prazo médio, alçada por produto, clube de benefícios) não migra. A rota grava o
// resultado na T003 (Flag_Status_Liberacao 0 dentro ou 4 fora, Flag_Alcada e o motivo), como o
// legado faz ao gerar o pedido; a janela chama ao abrir o orçamento Pendente e a cada mudança.
import { chamarLegado, textoDoLegado } from "../jsonp-legado";

export type AlcadaAoVivo = { tipo: "dentro" } | { tipo: "fora"; motivo: string } | { tipo: "nada" };

const PERGUNTA = /^A libera[çc][ãa]o deste or[çc]amento exige maior al[çc]ada, pedir libera[çc][ãa]o\?\s*/i;

// ven001/form_func-ajax.php:1870-1933, com gerarPedido para não pular a conferência
// (C031 verificaAlcadaOrcamentoEmailImpressao). true: dentro; false: fora, com o motivo.
// 'erro' (frete, horário limite) e 'analise' não dizem nada sobre a alçada aqui.
export async function conferirAlcadaDoOrcamento(id: string): Promise<AlcadaAoVivo> {
  const r = await chamarLegado<{ code?: unknown; data?: unknown }>(
    "/ven/ven001/form_func-ajax/",
    "verificaAlcadaNovo",
    { T003_Id: id, gerarPedido: "1" },
    "conferir a alçada",
  );
  if (r.code === true) return { tipo: "dentro" };
  if (r.code === false) return { tipo: "fora", motivo: soOMotivo(textoDoLegado(r.data).replace(PERGUNTA, "")) };
  return { tipo: "nada" };
}

/**
 * Só o motivo (decisão do Jhon, 14/12): o legado manda também o perfil e as REGRAS, as faixas de
 * quem configura, muitas vazias. Fica do "Motivo" até antes das REGRAS. O mesmo de Documentos::motivo.
 */
export function soOMotivo(texto: string): string {
  const linhas = texto.split("\n").map((linha) => linha.trim()).filter((linha) => linha !== "");
  let saida: string[] = [];
  let achouMotivo = false;
  for (const linha of linhas) {
    if (/^REGRAS\b/i.test(linha)) break;
    if (!achouMotivo && /^Motivo\b/i.test(linha)) {
      achouMotivo = true;
      saida = [];
    }
    saida.push(linha);
  }
  return saida.join("\n").trim();
}
