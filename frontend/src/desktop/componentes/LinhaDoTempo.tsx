// A linha do tempo do desktop, em volta da timeline do ui-sdk. O mais recente vem primeiro,
// na ordem em que a lista chega. O ponto de cada evento é o avatar de quem fez (ADR 0032): a foto,
// ou a inicial do nome enquanto ela não carrega ou quando não há foto. Um traço liga um ponto ao
// próximo. Parar o ponteiro na foto mostra a foto grande; `grande` é a versão da janela que
// mostra o histórico inteiro. O item não marca o foco (o Tab passa por ele sem anel) e a lista
// isola o z-index do ponto, que senão aparece por cima da janela do histórico inteiro.
import { Avatar, AvatarFallback, AvatarImage } from "@ui-sdk/react/avatar";
import {
  Timeline,
  TimelineConnector,
  TimelineDescription,
  TimelineItem,
  TimelineMarker,
  TimelineTime,
  TimelineTitle,
} from "@ui-sdk/react/timeline";
import { Tooltip, TooltipContent, TooltipTrigger } from "@ui-sdk/react/tooltip";
import { Icone, type NomeDoIcone } from "../icones";

// sinal: o evento é de um tipo (baixa, estorno...) e não de uma pessoa; o ponto mostra o ícone
// do tipo na cor dele, no lugar do avatar.
export type SinalDoEvento = "baixa" | "estorno" | "alerta" | "inicio";
export type EventoDaLinha = { quando: string; quem: string; texto: string; avatar?: string; sinal?: SinalDoEvento };

const SINAIS: Record<SinalDoEvento, { icone: NomeDoIcone; cor: string }> = {
  baixa: { icone: "baixa", cor: "tw:bg-success-soft tw:text-success" },
  estorno: { icone: "estorno", cor: "tw:bg-accent-soft tw:text-atencao" },
  alerta: { icone: "erro", cor: "tw:bg-danger-soft tw:text-danger" },
  inicio: { icone: "documento", cor: "tw:bg-accent-soft tw:text-accent" },
};

const DATA_DO_BANCO = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/;

/** "2026-12-05 09:00:00" vira "05/12/2026 09:00"; o que já vem formatado passa como está. */
function quandoLegivel(quando: string): string {
  const partes = DATA_DO_BANCO.exec(quando);
  if (!partes) return quando;
  const [, ano, mes, dia, hora, minuto] = partes;
  return `${dia}/${mes}/${ano}` + (hora ? ` ${hora}:${minuto}` : "");
}

function PontoDoEvento({ evento, grande }: { evento: EventoDaLinha; grande: boolean }) {
  if (evento.sinal) {
    const sinal = SINAIS[evento.sinal];
    return (
      <span className={"tw:grid tw:place-items-center tw:rounded-full tw:ring-2 tw:ring-header " + sinal.cor + (grande ? " tw:size-9" : " tw:size-6")}>
        <Icone nome={sinal.icone} className="tw:size-3.5" />
      </span>
    );
  }
  const ponto = (
    <Avatar
      className={
        "tw:grid tw:place-items-center tw:overflow-hidden tw:rounded-full tw:bg-accent-soft tw:font-semibold tw:uppercase tw:text-accent tw:ring-2 tw:ring-header " +
        (grande ? "tw:size-9 tw:text-cromado-titulo" : "tw:size-6 tw:text-cromado-rotulo")
      }
    >
      {evento.avatar ? <AvatarImage src={evento.avatar} alt="" className="tw:size-full tw:object-cover" /> : null}
      <AvatarFallback>{(evento.quem.trim().charAt(0) || "?").toUpperCase()}</AvatarFallback>
    </Avatar>
  );
  if (!evento.avatar) return ponto;
  return (
    <Tooltip>
      <TooltipTrigger render={<span className="tw:block tw:cursor-zoom-in" />}>{ponto}</TooltipTrigger>
      <TooltipContent side="left" sideOffset={8} className="tw:z-50 tw:flex tw:flex-col tw:items-center tw:gap-1.5 tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:p-2 tw:shadow-flutuante">
        <img src={evento.avatar} alt="" className="tw:size-32 tw:rounded-md tw:object-cover" />
        <span className="tw:text-cromado-rotulo tw:font-medium tw:text-ink">{evento.quem}</span>
      </TooltipContent>
    </Tooltip>
  );
}

export function LinhaDoTempo({ eventos, rotulo = "Histórico", grande = false }: { eventos: EventoDaLinha[]; rotulo?: string; grande?: boolean }) {
  return (
    <Timeline aria-label={rotulo} className="tw:isolate tw:flex tw:flex-col">
      {eventos.map((evento, indice) => {
        const ultimo = indice === eventos.length - 1;
        return (
          <TimelineItem
            key={indice + evento.quando + evento.quem + evento.texto}
            className={
              (grande ? "tw:relative tw:grid tw:grid-cols-[2.25rem_1fr] tw:gap-x-3 tw:rounded-md" : "tw:relative tw:grid tw:grid-cols-[1.5rem_1fr] tw:gap-x-2 tw:rounded-md")+" tw:outline-none" +
              (ultimo ? "" : grande ? " tw:pb-4" : " tw:pb-3")
            }
          >
            <TimelineMarker className="tw:relative tw:z-10 tw:row-span-2 tw:pt-px">
              <PontoDoEvento evento={evento} grande={grande} />
            </TimelineMarker>
            {!ultimo && <TimelineConnector className={"tw:absolute tw:bottom-1 tw:w-px tw:-translate-x-1/2 tw:bg-line " + (grande ? "tw:top-10 tw:left-[1.125rem]" : "tw:top-7 tw:left-3")} />}
            <TimelineTitle className="tw:col-start-2 tw:leading-snug">{evento.texto}</TimelineTitle>
            <div className="tw:col-start-2 tw:flex tw:flex-wrap tw:items-baseline tw:gap-x-1.5 tw:text-cromado-rotulo tw:text-muted">
              {evento.quem || !evento.sinal ? <TimelineDescription className="tw:font-medium">{evento.quem || "—"}</TimelineDescription> : null}
              <TimelineTime dateTime={evento.quando}>{quandoLegivel(evento.quando)}</TimelineTime>
            </div>
          </TimelineItem>
        );
      })}
    </Timeline>
  );
}
