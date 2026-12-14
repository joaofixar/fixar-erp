// A linha do tempo do desktop, em volta da timeline do ui-sdk. O mais recente vem primeiro,
// na ordem em que a lista chega. O ponto de cada evento é o avatar de quem fez (ADR 0032): a foto,
// ou a inicial do nome enquanto ela não carrega ou quando não há foto. Um traço liga um ponto ao
// próximo.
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

export type EventoDaLinha = { quando: string; quem: string; texto: string; avatar?: string };

const DATA_DO_BANCO = /^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/;

/** "2026-12-05 09:00:00" vira "05/12/2026 09:00"; o que já vem formatado passa como está. */
function quandoLegivel(quando: string): string {
  const partes = DATA_DO_BANCO.exec(quando);
  if (!partes) return quando;
  const [, ano, mes, dia, hora, minuto] = partes;
  return `${dia}/${mes}/${ano}` + (hora ? ` ${hora}:${minuto}` : "");
}

export function LinhaDoTempo({ eventos, rotulo = "Histórico" }: { eventos: EventoDaLinha[]; rotulo?: string }) {
  return (
    <Timeline aria-label={rotulo} className="tw:flex tw:flex-col">
      {eventos.map((evento, indice) => {
        const ultimo = indice === eventos.length - 1;
        return (
          <TimelineItem
            key={indice + evento.quando + evento.quem + evento.texto}
            className={
              "tw:relative tw:grid tw:grid-cols-[1.5rem_1fr] tw:gap-x-2 tw:rounded-md tw:outline-none tw:focus-visible:ring-2 tw:focus-visible:ring-accent" +
              (ultimo ? "" : " tw:pb-3")
            }
          >
            <TimelineMarker className="tw:relative tw:z-10 tw:row-span-2 tw:pt-px">
              <Avatar className="tw:grid tw:size-6 tw:place-items-center tw:overflow-hidden tw:rounded-full tw:bg-accent-soft tw:font-semibold tw:text-cromado-rotulo tw:uppercase tw:text-accent tw:ring-2 tw:ring-header">
                {evento.avatar ? <AvatarImage src={evento.avatar} alt="" className="tw:size-full tw:object-cover" /> : null}
                <AvatarFallback>{(evento.quem.trim().charAt(0) || "?").toUpperCase()}</AvatarFallback>
              </Avatar>
            </TimelineMarker>
            {!ultimo && <TimelineConnector className="tw:absolute tw:top-7 tw:bottom-1 tw:left-3 tw:w-px tw:-translate-x-1/2 tw:bg-line" />}
            <TimelineTitle className="tw:col-start-2 tw:leading-snug">{evento.texto}</TimelineTitle>
            <div className="tw:col-start-2 tw:flex tw:flex-wrap tw:items-baseline tw:gap-x-1.5 tw:text-cromado-rotulo tw:text-muted">
              <TimelineDescription className="tw:font-medium">{evento.quem || "—"}</TimelineDescription>
              <TimelineTime dateTime={evento.quando}>{quandoLegivel(evento.quando)}</TimelineTime>
            </div>
          </TimelineItem>
        );
      })}
    </Timeline>
  );
}
