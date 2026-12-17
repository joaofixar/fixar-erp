// O Ir para da bancada (ADR 0048): o código de transação abre a tela, e o código com o número
// abre o registro (VEN 174688, PED 595236, REC A23363A). Quem decide é a rota /fx/ir, que só vê
// o menu do perfil e só abre o registro que a lista da tela mostraria.
import { estado, fecharPaleta, ganchos, mudou } from "./estado";
import { entradaDaTela, entradaDoCodigo } from "./menu";
import { registrarRecente } from "./preferidas";
import { abrirRegistroDaTela, abrirTelaDoMenu } from "./telas";

export type Candidato = { codigo: string; nome: string; grupo: string };

type RespostaDoIr = {
  codigo?: string;
  nome?: string;
  tela?: string;
  aba?: string;
  chave?: string;
  acao?: string;
  aviso?: string;
  erro?: string;
  candidatos?: Candidato[];
};

const PEDIDO = /^([A-Za-z][A-Za-z0-9_]{1,19})(?:\s+(\S+))?$/;
const FALHA = "Não foi possível ir para o código. Confira a conexão e tente de novo.";

/** O texto é um código, com ou sem número: a paleta oferece o Ir para. */
export function pedidoDoIr(texto: string): { codigo: string; numero: string } | null {
  const partes = PEDIDO.exec(texto.trim().replace(/\s+/g, " "));
  if (!partes) return null;
  const codigo = (partes[1] ?? "").toUpperCase();
  const numero = partes[2] ?? "";
  // Sem número, só o código conhecido do menu ou o do legado (letras e números, FIN001).
  if (!numero && !entradaDoCodigo(codigo) && !/\d/.test(codigo)) return null;
  return { codigo, numero };
}

/**
 * Vai para o código digitado. O código do menu sem número abre na hora; o resto pergunta à rota.
 * O que não deu certo fica na paleta, que segue aberta com o texto.
 */
export async function irPara(texto: string): Promise<void> {
  const pedido = pedidoDoIr(texto);
  if (!pedido) return;
  const local = pedido.numero ? null : entradaDoCodigo(pedido.codigo);
  if (local?.tela) {
    fecharPaleta();
    registrarRecente(local);
    abrirTelaDoMenu(local.tela, local.nome);
    return;
  }
  estado.paleta.indo = true;
  estado.paleta.aviso = "";
  mudou();
  const resposta = await perguntarAoIr(pedido.codigo + (pedido.numero ? " " + pedido.numero : ""));
  estado.paleta.indo = false;
  executar(resposta ?? { erro: FALHA });
}

async function perguntarAoIr(texto: string): Promise<RespostaDoIr | null> {
  let resposta: RespostaDoIr | null = null;
  try {
    const http = await fetch("/fx/ir/?q=" + encodeURIComponent(texto), {
      credentials: "same-origin",
      headers: { Accept: "application/json" },
    });
    if (http.status === 401) window.dispatchEvent(new Event("fx:sessao-terminada"));
    resposta = (await http.json().catch(() => null)) as RespostaDoIr | null;
    if (!http.ok && !resposta?.erro) resposta = { erro: FALHA };
  } catch (erro) {
    if ((erro as { name?: unknown } | null)?.name === "TypeError") window.dispatchEvent(new Event("fx:sem-resposta"));
  }
  return resposta;
}

/**
 * Abre o registro pelo código, sem a paleta (a notificação: "PED 595240"). Devolve o motivo
 * quando não abriu, ou "".
 */
export async function abrirCodigo(texto: string): Promise<string> {
  const pedido = pedidoDoIr(texto);
  if (!pedido) return FALHA;
  const resposta = await perguntarAoIr(pedido.codigo + (pedido.numero ? " " + pedido.numero : ""));
  if (resposta?.tela && resposta.nome) {
    if (resposta.chave) abrirRegistroDaTela(resposta.tela, resposta.nome, resposta.chave, resposta.aba ?? "");
    else abrirTelaDoMenu(resposta.tela, resposta.nome);
    return "";
  }
  if (resposta?.acao) {
    ganchos.executar(resposta.acao, { ctrlKey: false });
    return "";
  }
  return resposta?.erro ?? FALHA;
}

function executar(resposta: RespostaDoIr): void {
  if (resposta.tela && resposta.nome) {
    fecharPaleta();
    const entrada = entradaDaTela(resposta.tela);
    if (entrada) registrarRecente(entrada);
    if (resposta.chave) abrirRegistroDaTela(resposta.tela, resposta.nome, resposta.chave, resposta.aba ?? "");
    else abrirTelaDoMenu(resposta.tela, resposta.nome);
    return;
  }
  if (resposta.acao) {
    fecharPaleta();
    const entrada = resposta.codigo ? entradaDoCodigo(resposta.codigo) : null;
    if (entrada) registrarRecente(entrada);
    ganchos.executar(resposta.acao, { ctrlKey: false });
    return;
  }
  // Os candidatos já aparecem na lista da paleta, que filtra pelo código e pelo nome.
  estado.paleta.aviso = resposta.erro ?? (resposta.candidatos?.length ? "Escolha uma das telas abaixo." : FALHA);
  mudou();
}
