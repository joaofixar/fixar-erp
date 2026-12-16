// A barra de status, no pé da bancada: em que base se está, quem, em que empresa; à direita, o
// que a tela da aba visível escreveu (a soma da seleção, por exemplo), os botões do inspetor e
// do painel quando a tela os tem, os alertas e a data.
import { Button } from "@ui-sdk/react/button";
import { PanelBottom, PanelRight } from "lucide-react";
import { alternarRegiao, alternarSino, estado, ganchos, regiaoDaAba, type Regiao } from "../estado";
import { caixa } from "../notificacoes";
import { loginDaSessao } from "./Topo";

/** O nome da base pelo endereço: a produção da Fixar, a Base local ou o próprio endereço. */
export function nomeDaBase(endereco: string): { nome: string; producao: boolean } {
  if (/(^|\.)erp\.fixarindustrial\.com\.br$/.test(endereco)) return { nome: "Produção", producao: true };
  if (endereco === "localhost" || endereco === "127.0.0.1" || endereco.endsWith(".localhost")) return { nome: "Base local", producao: false };
  return { nome: endereco, producao: false };
}

// Só a data: a hora já está no relógio do sistema operacional, e um relógio aqui seria um
// timer vivo na página inteira. A data se refaz a cada pintura da barra.
const DIA = new Intl.DateTimeFormat("pt-BR", { weekday: "short", day: "2-digit", month: "2-digit", year: "numeric" });

const PEDACO = "tw:flex tw:h-full tw:shrink-0 tw:items-center tw:gap-1 tw:px-2.5";
const BOTAO_DA_BARRA =
  PEDACO + " tw:outline-none tw:hover:bg-white/15 tw:focus-visible:bg-white/20 tw:aria-pressed:bg-white/15";

function AlternarRegiao({ regiao }: { regiao: Regiao }) {
  if (!regiaoDaAba(regiao)) return null;
  const nome = regiao === "inspetor" ? "Inspetor" : "Painel";
  const tecla = regiao === "inspetor" ? "Ctrl I" : "Ctrl J";
  const Icone = regiao === "inspetor" ? PanelRight : PanelBottom;
  return (
    <Button
      data-fx-alternar={regiao}
      aria-pressed={estado.abertas[regiao]}
      aria-keyshortcuts={regiao === "inspetor" ? "Control+I" : "Control+J"}
      title={(estado.abertas[regiao] ? "Esconder " : "Mostrar ") + nome.toLowerCase() + " (" + tecla + ")"}
      className={BOTAO_DA_BARRA + " tw:border-0 tw:border-l tw:border-solid tw:border-white/20"}
      onClick={() => alternarRegiao(regiao)}
    >
      <Icone size={12} aria-hidden="true" />
      <span>{nome}</span>
    </Button>
  );
}

export function Status() {
  const agora = new Date();
  const conta = ganchos.conta();
  const base = nomeDaBase(window.location.hostname);
  const naoLidas = caixa.naoLidas;
  const daTela = estado.visivel != null ? (estado.status[estado.visivel] ?? "") : "";
  const quem = [loginDaSessao(), conta.perfil].filter(Boolean).join(" · ");
  return (
    <footer
      id="fx-status"
      aria-label="Barra de status"
      className="tw:col-span-full tw:flex tw:h-[22px] tw:min-w-0 tw:items-stretch tw:bg-accent tw:text-[11px] tw:leading-none tw:text-on-accent"
    >
      <span data-fx-base={base.producao ? "producao" : "outra"} className={PEDACO + " tw:border-0 tw:border-r tw:border-solid tw:border-white/20"}>
        <span aria-hidden="true" className={"tw:size-1.5 tw:rounded-full " + (base.producao ? "tw:bg-white" : "tw:bg-white/60")} />
        {base.nome}
      </span>
      {quem ? <span className={PEDACO + " tw:border-0 tw:border-r tw:border-solid tw:border-white/20"}>{quem}</span> : null}
      {conta.empresa ? <span className={PEDACO + " tw:min-w-0 tw:shrink tw:truncate"}>{conta.empresa}</span> : null}
      <span className="tw:min-w-0 tw:flex-1" />
      {daTela ? (
        <output data-fx-status-tela="" className={PEDACO + " tw:min-w-0 tw:shrink tw:truncate tw:font-medium"}>
          {daTela}
        </output>
      ) : null}
      <AlternarRegiao regiao="inspetor" />
      <AlternarRegiao regiao="painel" />
      {naoLidas > 0 ? (
        <Button data-fx-alertas="" className={BOTAO_DA_BARRA + " tw:border-0 tw:border-l tw:border-solid tw:border-white/20"} onClick={alternarSino}>
          {naoLidas === 1 ? "1 não lida" : naoLidas + " não lidas"}
        </Button>
      ) : null}
      <time dateTime={agora.toISOString().slice(0, 10)} className={PEDACO + " tw:border-0 tw:border-l tw:border-solid tw:border-white/20 tw:capitalize"}>
        {DIA.format(agora).replace(",", "").replace(".", "")}
      </time>
    </footer>
  );
}
