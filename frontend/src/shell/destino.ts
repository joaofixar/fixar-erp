// O que o clique num item do menu faz. Tela nova vira aba do shell. Ação do legado
// continua a chamada que o Hardness já conhece (abrirJanela, window.open).
import { acaoNoShell, tituloDaEntrada } from "./menu";
import { abrirTelaDoMenu } from "./telas";

export function executarAcao(acao: string, evento?: { ctrlKey: boolean }): void {
  const rodar = new Function("event", acaoNoShell(acao)) as (evento: { ctrlKey: boolean }) => void;
  rodar({ ctrlKey: evento?.ctrlKey ?? false });
}

/** Abre o destino gravado no botão. O título da tela nova é o que a pessoa lê. */
export function escolherItem(item: Element, evento?: { ctrlKey: boolean }): void {
  const tela = item.getAttribute("data-fx-tela");
  if (tela) {
    const titulo = item.getAttribute("data-fx-titulo") || tituloDaEntrada(item.textContent ?? "");
    abrirTelaDoMenu(tela, titulo);
    return;
  }
  const acao = item.getAttribute("data-fx-acao");
  if (acao) executarAcao(acao, evento);
}
