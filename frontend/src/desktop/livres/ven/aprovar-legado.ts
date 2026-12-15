// Ponte com o Aprovar das análises do Hardness, enquanto as regras não migram (docs/adr/0038).
// A Análise de Orçamento (ven005) calcula o desconto liberado pelo clube de benefícios
// (VEN001::calculaPercentualDescontoOrcamento), e a Análise de Pedido (ven013) pode faturar o
// pedido na hora (C031 FaturarPedidoAposAnalisePedido). O servidor da tela nova já conferiu a
// alçada e a fila; aqui o navegador chama a rota do legado, documento a documento.
import type { Continuacao } from "../continuacoes";
import { chamarLegado, textoDoLegado } from "../jsonp-legado";

type Resposta = { code?: unknown; data?: unknown };

// ven005/grid_func-ajax.php:18-26: code true, ou false com o erro em data.
async function aprovarOrcamento(id: string): Promise<string | null> {
  const r = await chamarLegado<Resposta>(
    "/ven/ven005/grid_func-ajax/",
    "ven005AprovarOrcamento",
    { T003_Id: id },
    "aprovar o orçamento",
  );
  return r.code === false
    ? textoDoLegado(r.data) || "Não foi possível aprovar o orçamento."
    : null;
}

// ven013/grid_func-ajax.php:18-25 responde sempre code false, com a mensagem em data
// (VEN013.php ven013AprovarPedido): "aprovado com sucesso", às vezes seguido do faturamento.
async function aprovarPedido(
  id: string,
): Promise<{ erro: string | null; texto: string }> {
  const r = await chamarLegado<Resposta>(
    "/ven/ven013/grid_func-ajax/",
    "ven013AprovarPedido",
    { T005_Id: id },
    "aprovar o pedido",
  );
  const texto = textoDoLegado(r.data);
  return /aprovado com sucesso/i.test(texto)
    ? { erro: null, texto }
    : { erro: texto || "Não foi possível aprovar o pedido.", texto };
}

// O VEN005 grava a decisão só na T003; a tela nova põe a linha no histórico (Analise.php,
// registrarAprovacao). Falhar aqui não desfaz a aprovação: só fica sem a linha.
async function registrarAprovacao(ids: string[]): Promise<void> {
  try {
    await fetch("/fx/ven/analiseorcamento/comando/registrarAprovacao/", {
      method: "POST",
      body: new URLSearchParams({ chave: ids.join(",") }),
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
  } catch {
    // Sem a linha do histórico; a aprovação já valeu.
  }
}

function aprovador(tipo: "orcamento" | "pedido"): Continuacao {
  const rotulo = tipo === "pedido" ? "Pedido" : "Orçamento";
  return async (chaves, avisar) => {
    const feitos: string[] = [];
    const falhas: string[] = [];
    const extras: string[] = [];
    for (const [indice, id] of chaves.entries()) {
      avisar(
        "Aprovando o " +
          rotulo.toLowerCase() +
          " " +
          id +
          " (" +
          (indice + 1) +
          " de " +
          chaves.length +
          ")…",
      );
      try {
        if (tipo === "pedido") {
          const r = await aprovarPedido(id);
          if (r.erro !== null) falhas.push(rotulo + " " + id + ": " + r.erro);
          else {
            feitos.push(id);
            // O faturamento automático diz o que fez depois do "aprovado": vale mostrar.
            const resto = r.texto
              .replace(/^[\s\S]*?aprovado com sucesso!?/i, "")
              .trim();
            if (resto) extras.push(rotulo + " " + id + ": " + resto);
          }
        } else {
          const erro = await aprovarOrcamento(id);
          if (erro !== null) falhas.push(rotulo + " " + id + ": " + erro);
          else feitos.push(id);
        }
      } catch (erro) {
        falhas.push(
          rotulo +
            " " +
            id +
            ": " +
            (erro instanceof Error ? erro.message : String(erro)),
        );
        break;
      }
    }
    if (tipo === "orcamento" && feitos.length) await registrarAprovacao(feitos);
    const linhas: string[] = [];
    if (feitos.length) {
      const plural =
        tipo === "pedido" ? "Pedidos aprovados: " : "Orçamentos aprovados: ";
      linhas.push(
        feitos.length === 1
          ? rotulo + " " + feitos[0] + " aprovado."
          : plural + feitos.join(", ") + ".",
      );
    }
    linhas.push(...extras, ...falhas);
    return { ok: falhas.length === 0, texto: linhas.join("\n\n") };
  };
}

export const aprovarOrcamentos = aprovador("orcamento");
export const aprovarPedidos = aprovador("pedido");
