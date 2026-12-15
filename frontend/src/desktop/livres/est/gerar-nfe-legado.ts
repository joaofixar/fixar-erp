// Ponte com o faturamento em lote do Gerar Notas Fiscais do Hardness (ven012), enquanto o
// VEN012::gerarNotaFiscal não migra. O Gerar NF-e da Expedição nova segue, pedido a pedido, o
// mesmo caminho do botão de lote (src/hardness3/prog/ven/ven012/grid.php:316-420): prepara,
// valida o formulário, totaliza o pedido, gera a nota, totaliza a nota e tira a marca. A nota
// gerada vai para a Sefaz pelo comando transmitirNfe da Expedição (global.Q001, docs/adr/0040)
// e o pedido aparece na aba Notas até a autorização.
// O servidor da Expedição já conferiu a etapa e marcou os pedidos (T005_Flag_Marcado).
import type { Continuacao } from "../continuacoes";
import { chamarLegado, textoDoLegado } from "../jsonp-legado";

type Resposta = {
  code?: unknown;
  data?: unknown;
  concluido?: unknown;
  erro?: unknown;
  recuperado?: unknown;
  form?: Record<string, unknown>;
};

const DO_FORMULARIO = "/ven/ven012/form_func-ajax/";
const DA_LISTA = "/ven/ven012/grid_func-ajax/";

function chamar(
  caminho: string,
  acao: string,
  parametros: Record<string, string>,
): Promise<Resposta> {
  return chamarLegado<Resposta>(
    caminho,
    acao,
    parametros,
    "gerar a nota fiscal",
  );
}

// As etapas que repetem até o legado dizer concluido (o cache de progresso dele): inicio=1 na
// primeira chamada, 0 nas demais.
async function totalizar(acao: string, pedido: string): Promise<Resposta> {
  let inicio = "1";
  for (let volta = 0; volta < 500; volta++) {
    // O legado faz get_object_vars(json_decode(opcoes)) (form_func-ajax.php:409 e 1051): sem
    // objeto, o PHP 8 para com erro 500 (o lote do próprio Hardness não manda e cai igual).
    const r = await chamar(DO_FORMULARIO, acao, {
      T005_Id: pedido,
      inicio,
      opcoes: "{}",
    });
    if (r.code === false || String(r.concluido ?? "1") !== "0") return r;
    inicio = "0";
  }
  return { code: false, data: "A totalização não terminou." };
}

// null: a nota foi gerada (ou já existia). Texto: por que não.
async function gerarUma(pedido: string): Promise<string | null> {
  const preparo = await chamar(DA_LISTA, "ven012PrepararFaturamentoLote", {
    T005_Id: pedido,
  });
  if (preparo.code === false)
    return (
      textoDoLegado(preparo.data) ||
      "Não foi possível preparar o pedido para faturamento."
    );
  if (typeof preparo.erro === "string" && preparo.erro !== "")
    return textoDoLegado(preparo.erro);
  if (preparo.recuperado) return null;

  const formulario: Record<string, string> = {};
  for (const [campo, valor] of Object.entries(preparo.form ?? {})) {
    formulario["ven012FormPedido[" + campo + "]"] =
      valor === null || valor === undefined ? "" : String(valor);
  }
  const validacao = await chamar(
    DO_FORMULARIO,
    "gerarNFValidacaoFormulario",
    formulario,
  );
  if (validacao.code !== true)
    return textoDoLegado(validacao.data) || "Erro nas validações do pedido.";

  const doPedido = await totalizar("gerarNFTotalizarPedido", pedido);
  if (doPedido.code === false)
    return (
      textoDoLegado(doPedido.data) || "Erro ao totalizar os produtos do pedido."
    );

  const nota = await chamar(DO_FORMULARIO, "gerarNotaFiscal", formulario);
  if (nota.code !== true) {
    const motivo = Array.isArray(nota.data)
      ? nota.data.map(textoDoLegado).join("\n")
      : textoDoLegado(nota.data);
    return motivo || "Não foi possível gerar a nota fiscal.";
  }

  const daNota = await totalizar("gerarNFTotalizar", pedido);
  if (daNota.code === false)
    return (
      textoDoLegado(daNota.data) || "Erro ao totalizar os produtos da nota."
    );
  return null;
}

// Põe as notas geradas na fila da Sefaz. null: foram; texto: por que não.
async function transmitir(pedidos: string[]): Promise<string | null> {
  const corpo = new URLSearchParams();
  for (const pedido of pedidos) corpo.append("chaves[]", pedido);
  try {
    const resposta = await fetch("/fx/est/expedicao/comando/transmitirNfe/", {
      method: "POST",
      body: corpo,
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
    const dados = (await resposta.json()) as { ok?: unknown; geral?: unknown };
    if (resposta.ok && dados.ok === true) return null;
    return typeof dados.geral === "string" && dados.geral !== ""
      ? dados.geral
      : "Não foi possível mandar a nota para a Sefaz.";
  } catch {
    return "Não foi possível mandar a nota para a Sefaz.";
  }
}

const gerarNfe: Continuacao = async (chaves, avisar) => {
  const feitos: string[] = [];
  const falhas: string[] = [];
  for (const [indice, pedido] of chaves.entries()) {
    avisar(
      "Gerando a nota do pedido " +
        pedido +
        " (" +
        (indice + 1) +
        " de " +
        chaves.length +
        ")…",
    );
    let motivo: string | null;
    try {
      motivo = await gerarUma(pedido);
    } catch (erro) {
      // Comunicação cortada no meio: o lote do legado para aqui, para não gerar a nota duas vezes.
      falhas.push(
        "Pedido " +
          pedido +
          ": " +
          (erro instanceof Error ? erro.message : String(erro)) +
          " O pedido não foi processado de novo por segurança.",
      );
      break;
    }
    // ven012FinalizarFaturamentoLote: tira a marca, deu certo ou não.
    try {
      await chamar(DA_LISTA, "ven012FinalizarFaturamentoLote", {
        T005_Id: pedido,
      });
    } catch {
      // A marca fica; o lote do legado também segue.
    }
    if (motivo === null) feitos.push(pedido);
    else falhas.push("Pedido " + pedido + ": " + motivo);
  }
  const linhas: string[] = [];
  if (feitos.length) {
    avisar("Mandando para a Sefaz…");
    const recusa = await transmitir(feitos);
    const notas =
      (feitos.length === 1
        ? "Nota gerada para o pedido "
        : "Notas geradas para os pedidos ") + feitos.join(", ");
    if (recusa === null) {
      linhas.push(
        notas + " e enviada para a Sefaz. Acompanhe o retorno na aba Notas.",
      );
    } else {
      linhas.push(notas + ", mas não foi para a Sefaz: " + recusa);
      falhas.push("Use Transmitir na aba Notas para mandar de novo.");
    }
  }
  linhas.push(...falhas);
  return { ok: falhas.length === 0, texto: linhas.join("\n\n") };
};

export default gerarNfe;
