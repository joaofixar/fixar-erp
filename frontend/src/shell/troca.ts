// Trocar de empresa ou de usuário chama a troca do Hardness (changeEmpresaAtual e
// changeUsuarioAtual, em sistema.js) e, no retorno, esvazia a faixa e as janelas, repinta
// o menu e a área. A troca fecha todas as abas: se alguma tela tem alteração não gravada,
// o shell pergunta antes e diz quais são.
import { desenharFaixa } from "./abas";
import { estado } from "./estado";
import { fecharPops, redesenharAcesso } from "./flutuantes";
import { fecharJanelasSoltas, medirArea } from "./janelas";
import { perguntar } from "./pergunta";
import { atualizarMenu } from "./sidebar";
import { abasAlteradas } from "./telas";
import { decodificar } from "./texto";

type Troca = "changeEmpresaAtual" | "changeUsuarioAtual";

// A resposta da troca é a página nova. Dela saem o nome completo e o abreviado da empresa.
function atualizarNomes(html: string): void {
  if (!html) return;
  const metaNova = html.match(/name="fx-empresa-nome"\s+content="([^"]*)"/);
  if (metaNova) {
    const meta = document.querySelector('meta[name="fx-empresa-nome"]');
    if (meta) meta.setAttribute("content", decodificar(metaNova[1] ?? ""));
  }
  const curto = html.match(/nomeEmpresaAbreviado'\s*:\s*'([^']*)'/);
  if (curto && window.g) window.g.nomeEmpresaAbreviado = decodificar(curto[1] ?? "");
}

function depoisDaTroca(html: string): void {
  atualizarNomes(html);
  estado.abas = [];
  estado.visivel = null;
  fecharJanelasSoltas();
  desenharFaixa();
  atualizarMenu();
  estado.pop = null;
  redesenharAcesso();
  medirArea();
}

// A troca do Hardness faz um pedido e trata a resposta sozinha. O shell entra no sucesso
// desse pedido, e só dele: o $.ajax volta ao original na primeira chamada.
export function trocar(selectId: string, nomeDaTroca: Troca, id: string | null): void {
  const select = document.getElementById(selectId) as HTMLSelectElement | null;
  const troca = window[nomeDaTroca];
  const jq = window.jQuery;
  if (!select || typeof troca !== "function" || !jq) {
    fecharPops();
    return;
  }
  if (String(select.value) === String(id)) {
    fecharPops();
    return;
  }
  const alteradas = abasAlteradas();
  if (!alteradas.length) {
    executar(select, nomeDaTroca, id);
    return;
  }
  fecharPops();
  const deEmpresa = nomeDaTroca === "changeEmpresaAtual";
  perguntar({
    titulo: "Há alterações não gravadas",
    texto:
      "Trocar de " +
      (deEmpresa ? "empresa" : "usuário") +
      " fecha todas as abas. O que não foi gravado " +
      (alteradas.length === 1 ? "nesta aba" : "nestas abas") +
      " se perde:",
    itens: alteradas.map((aba) => aba.titulo),
    confirmar: "Descartar e trocar",
    aoConfirmar: () => executar(select, nomeDaTroca, id),
  });
}

function executar(select: HTMLSelectElement, nomeDaTroca: Troca, id: string | null): void {
  const troca = window[nomeDaTroca];
  const jq = window.jQuery;
  if (typeof troca !== "function" || !jq) return;
  select.value = String(id);
  const ajax = jq.ajax;
  jq.ajax = function (this: unknown, ...argumentos: unknown[]) {
    const opcoes = argumentos[0] as JQuery.AjaxSettings | undefined;
    if (opcoes && typeof opcoes.success === "function") {
      const sucesso = opcoes.success as (this: unknown, ...resposta: unknown[]) => unknown;
      opcoes.success = function (this: unknown, ...resposta: unknown[]) {
        const resultado = sucesso.apply(this, resposta);
        depoisDaTroca(typeof resposta[0] === "string" ? resposta[0] : "");
        return resultado;
      };
    }
    jq.ajax = ajax;
    return (ajax as (...a: unknown[]) => unknown).apply(this, argumentos);
  } as typeof jq.ajax;
  try {
    troca(select);
  } finally {
    jq.ajax = ajax;
  }
}
