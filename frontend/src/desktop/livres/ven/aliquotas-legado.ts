// Ponte com o Atualizar Alíquotas do Hardness, enquanto o cálculo de impostos não migra.
// O legado recalcula ICMS, IPI, ST, PIS/COFINS, FCP, partilha, CST e IBPT de cada item
// (VEN001::atualizarAliquotas e VEN002::atualizarAliquotas, por retornaAliquotas). A tela nova
// chama a mesma rota do botão Atualizar do ven001/ven002 (content.php) depois de incluir,
// alterar ou remover um item, porque são os itens que mudam os valores do documento.
//
// A rota trabalha em etapas: a primeira chamada (inicio=1) guarda os itens num cache do usuário
// e as seguintes (inicio=0) continuam de onde pararam, até concluido=1.
import { chamarLegado, textoDoLegado } from "../jsonp-legado";

type Resposta = {
  code?: unknown;
  data?: unknown;
  concluido?: unknown;
  erro?: unknown;
  erros?: unknown;
};

const ROTAS = {
  orcamento: { caminho: "/ven/ven001/form_func-ajax/", chave: "T003_Id" },
  pedido: { caminho: "/ven/ven002/form_func-ajax/", chave: "T005_Id" },
} as const;

// Sem fim garantido no legado (o cache pode sumir): para depois de tantas voltas.
const VOLTAS = 200;

// Devolve null quando deu certo, ou o motivo da falha para mostrar ao usuário.
export async function atualizarAliquotas(
  tipo: "orcamento" | "pedido",
  id: string,
): Promise<string | null> {
  const rota = ROTAS[tipo];
  for (let volta = 0; volta < VOLTAS; volta++) {
    const r = await chamarLegado<Resposta>(
      rota.caminho,
      "atualizarAliquota",
      {
        [rota.chave]: id,
        inicio: volta === 0 ? "1" : "0",
        // O legado faz get_object_vars(json_decode(opcoes)): sem objeto, o PHP 8 para com erro.
        opcoes: "{}",
        extra: "",
      },
      "atualizar as alíquotas",
    );
    if (r.code === false) {
      return (
        textoDoLegado(r.data) ||
        textoDoLegado(r.erros) ||
        "Não foi possível atualizar as alíquotas."
      );
    }
    if (Number(r.concluido) === 1) {
      return Number(r.erro) > 0
        ? textoDoLegado(r.erros) || "Alguns itens ficaram sem alíquotas."
        : null;
    }
  }
  return "A atualização das alíquotas não terminou.";
}
