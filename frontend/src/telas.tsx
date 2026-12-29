// O pacote das telas em React do desktop. Sai em backend/publico/telas.js e só é carregado
// quando a primeira tela nova aparece: o shell acha o nó [data-fx-tela] que o servidor
// devolveu e pede a montagem (shell/telas.ts, docs/adr/0020).
//
// Um QueryClient só para todas as abas: a ficha que grava invalida a lista da mesma fonte,
// esteja ela na aba que estiver.
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { createRoot, type Root } from "react-dom/client";
import { Ficha } from "./desktop/tela/Ficha";
import type { DesktopDasTelas, Hospede, TelasDoDesktop } from "./desktop/tela/hospede";
import { fonteHttp } from "./desktop/tela/http";
import { TelaLivre } from "./desktop/tela/TelaLivre";
import { DocumentoNaAba } from "./desktop/tela/JanelaLivre";
import { TelaDeLista } from "./desktop/tela/TelaDeLista";

const guardado = new QueryClient({
  defaultOptions: {
    // O erro aparece na hora, com o Tentar de novo. Voltar à janela do navegador não
    // consulta sozinho: quem atualiza é a pessoa (Alt+F5) ou uma gravação.
    queries: { retry: false, refetchOnWindowFocus: false },
  },
});

type Montada = {
  raiz: Root;
  aoRetomar: Set<() => void>;
  aoPedirFechamento: Set<() => boolean>;
  aoPedirRegistro: Set<() => void>;
  // O registro que o Ir para pediu e a lista ainda não pegou.
  registroPedido: { chave: string; aba: string } | null;
  alterada: boolean;
};

const montadas = new WeakMap<HTMLElement, Montada>();

function assinar<T>(ouvintes: Set<T>, ouvinte: T): () => void {
  ouvintes.add(ouvinte);
  return () => {
    ouvintes.delete(ouvinte);
  };
}

const telas: TelasDoDesktop = {
  montar(no: HTMLElement, desktop: DesktopDasTelas) {
    if (montadas.has(no)) return;
    const rota = no.getAttribute("data-fx-tela") ?? "";
    const ficha = no.getAttribute("data-fx-ficha");
    const montada: Montada = {
      raiz: createRoot(no),
      aoRetomar: new Set(),
      aoPedirFechamento: new Set(),
      aoPedirRegistro: new Set(),
      registroPedido: null,
      alterada: false,
    };
    montadas.set(no, montada);
    const fonte = fonteHttp(rota);
    const hospede: Hospede = {
      abrirFicha: (chave, titulo, rota) => desktop.abrirFicha(no, chave, titulo, rota),
      identificar: (chave, titulo) => desktop.identificar(no, chave, titulo),
      abrirDocumento: desktop.abrirDocumento ? (chave, titulo, aba) => desktop.abrirDocumento?.(no, chave, titulo, aba) : undefined,
      fechar: () => desktop.fechar(no),
      avatarMudou: () => desktop.avatarMudou?.(no),
      regiao: (qual) => desktop.regiao?.(no, qual) ?? null,
      mostrarRegiao: (qual) => desktop.mostrarRegiao?.(no, qual),
      status: (texto) => desktop.status?.(no, texto),
      aoRetomar: (ouvinte) => assinar(montada.aoRetomar, ouvinte),
      aoPedirFechamento: (ouvinte) => assinar(montada.aoPedirFechamento, ouvinte),
      aoPedirRegistro: (ouvinte) => assinar(montada.aoPedirRegistro, ouvinte),
      pegarRegistroPedido: () => {
        const pedido = montada.registroPedido;
        montada.registroPedido = null;
        return pedido;
      },
      marcarAlterada: (alterada) => {
        montada.alterada = alterada;
      },
    };
    montada.raiz.render(
      <QueryClientProvider client={guardado}>
        {ficha !== null && no.hasAttribute("data-fx-em-aba") ? (
          <DocumentoNaAba rota={rota} fonte={fonte} hospede={hospede} chave={ficha} aba={no.getAttribute("data-fx-em-aba") ?? ""} />
        ) : no.hasAttribute("data-fx-livre") ? (
          <TelaLivre rota={rota} fonte={fonte} hospede={hospede} chave={ficha ?? undefined} />
        ) : ficha === null ? (
          <TelaDeLista
            fonte={fonte}
            hospede={hospede}
            outraTela={(outra) => ({
              fonte: fonteHttp(outra),
              // A outra tela da faixa não abre documento em aba com a rota desta.
              hospede: { ...hospede, abrirFicha: (chave, titulo, rota) => desktop.abrirFicha(no, chave, titulo, rota ?? outra), abrirDocumento: undefined },
            })}
          />
        ) : (
          <Ficha fonte={fonte} chave={ficha} hospede={hospede} />
        )}
      </QueryClientProvider>,
    );
  },

  desmontar(no: HTMLElement) {
    montadas.get(no)?.raiz.unmount();
    montadas.delete(no);
  },

  retomar(no: HTMLElement) {
    for (const ouvinte of montadas.get(no)?.aoRetomar ?? []) ouvinte();
  },

  seguraFechamento(no: HTMLElement) {
    let segura = false;
    for (const ouvinte of montadas.get(no)?.aoPedirFechamento ?? []) segura = ouvinte() || segura;
    return segura;
  },

  alterada(no: HTMLElement) {
    return montadas.get(no)?.alterada ?? false;
  },

  abrirRegistro(no: HTMLElement, chave: string, aba: string) {
    const montada = montadas.get(no);
    if (!montada) return;
    montada.registroPedido = { chave, aba };
    for (const ouvinte of montada.aoPedirRegistro) ouvinte();
  },
};

window.fxTelas = telas;
