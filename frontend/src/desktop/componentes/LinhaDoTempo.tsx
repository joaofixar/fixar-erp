// A linha do tempo do desktop, em volta da timeline do ui-sdk. O mais recente vem primeiro,
// na ordem em que a lista chega.
import { Timeline, TimelineDescription, TimelineItem, TimelineTime, TimelineTitle } from "@ui-sdk/react/timeline";

export type EventoDaLinha = { quando: string; quem: string; texto: string };

export function LinhaDoTempo({ eventos }: { eventos: EventoDaLinha[] }) {
  return (
    <Timeline className="tw:flex tw:flex-col tw:gap-2">
      {eventos.map((evento) => (
        <TimelineItem key={evento.quando + evento.quem + evento.texto} className="tw:flex tw:flex-col tw:gap-0.5">
          <TimelineTime className="tw:text-cromado-rotulo tw:text-muted">{evento.quando}</TimelineTime>
          <TimelineTitle>{evento.texto}</TimelineTitle>
          <TimelineDescription className="tw:text-muted">{evento.quem}</TimelineDescription>
        </TimelineItem>
      ))}
    </Timeline>
  );
}
