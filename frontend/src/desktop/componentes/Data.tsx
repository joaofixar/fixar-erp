// A data é um calendário: a pessoa escolhe o dia ou digita. O que vai no envio é o dia em
// ISO (aaaa-mm-dd), no input escondido do picker. O input à vista não tem nome, para o
// formulário não mandar o texto digitado junto e o servidor receber uma lista.
import {
  CalendarDay,
  CalendarGrid,
  CalendarHeading,
  CalendarNext,
  CalendarPrevious,
  CalendarWeekday,
  CalendarWeekdays,
  CalendarWeeks,
} from "@ui-sdk/react/calendar";
import { DatePicker, DatePickerContent, DatePickerInput, DatePickerTrigger } from "@ui-sdk/react/date-picker";
import { CONTROLE, cx } from "../classes";
import { Icone } from "../icones";

const GATILHO =
  "tw:absolute tw:inset-y-0 tw:right-0 tw:grid tw:w-7 tw:place-items-center tw:border-0 tw:bg-transparent tw:p-0 tw:text-muted tw:outline-none tw:focus-visible:shadow-foco tw:data-disabled:opacity-55";

const PASSO =
  "tw:grid tw:size-7 tw:place-items-center tw:rounded-sm tw:border-0 tw:bg-transparent tw:p-0 tw:text-ink tw:outline-none tw:hover:bg-accent-soft tw:focus-visible:shadow-foco tw:data-disabled:opacity-40";

const DIA =
  "tw:size-7 tw:rounded-sm tw:border-0 tw:bg-transparent tw:p-0 tw:text-center tw:align-middle tw:text-passo tw:text-ink tw:tabular-nums tw:outline-none tw:hover:bg-accent-soft " +
  "tw:data-selected:bg-accent tw:data-selected:text-on-accent tw:data-selected:hover:bg-accent " +
  "tw:data-range-start:bg-accent tw:data-range-end:bg-accent tw:data-range-start:text-on-accent tw:data-range-end:text-on-accent " +
  "tw:data-range-middle:bg-accent-soft tw:data-range-middle:text-ink tw:data-range-middle:data-selected:bg-accent-soft tw:data-range-middle:data-selected:text-ink " +
  "tw:data-today:font-semibold tw:data-outside:text-muted tw:data-disabled:opacity-40 tw:focus-visible:shadow-foco";

// O servidor manda d/m/aaaa, ou aaaa-mm-dd. O picker só aceita o segundo. Vazio e 00/00/0000
// ficam sem dia.
function isoDe(valor: string): string | null {
  const texto = valor.trim();
  const iso = /^(\d{4})-(\d{2})-(\d{2})/.exec(texto);
  const br = /^(\d{2})\/(\d{2})\/(\d{4})/.exec(texto);
  const dia = iso?.[3] ?? br?.[1];
  const mes = iso?.[2] ?? br?.[2];
  const ano = iso?.[1] ?? br?.[3];
  if (!dia || !mes || !ano || dia === "00" || mes === "00" || ano === "0000") return null;
  return `${ano}-${mes}-${dia}`;
}

function Gatilho({ rotulo }: { rotulo: string }) {
  return (
    <DatePickerTrigger aria-label={rotulo} className={GATILHO}>
      <Icone nome="calendario" />
    </DatePickerTrigger>
  );
}

function Calendario() {
  return (
    <DatePickerContent
      sideOffset={2}
      className="tw:z-30 tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-2 tw:text-passo tw:text-ink tw:shadow-flutuante tw:outline-none"
    >
      <div className="tw:mb-1 tw:flex tw:items-center tw:gap-1">
        <CalendarPrevious aria-label="Mês anterior" className={PASSO}>
          <Icone nome="seta" className="tw:rotate-90" />
        </CalendarPrevious>
        <CalendarHeading className="tw:min-w-0 tw:flex-1 tw:text-center tw:text-passo tw:font-medium tw:text-ink" />
        <CalendarNext aria-label="Próximo mês" className={PASSO}>
          <Icone nome="seta" className="tw:-rotate-90" />
        </CalendarNext>
      </div>
      <CalendarGrid className="tw:w-full tw:border-collapse">
        <CalendarWeekdays>
          {(indice) => (
            <CalendarWeekday
              index={indice}
              className="tw:pb-1 tw:text-center tw:text-cromado-rotulo tw:font-medium tw:text-muted"
            />
          )}
        </CalendarWeekdays>
        <CalendarWeeks>
          {(celula) => <CalendarDay value={celula.date} className={DIA} />}
        </CalendarWeeks>
      </CalendarGrid>
    </DatePickerContent>
  );
}

type Props = {
  valor: string;
  aoMudar: (valor: string) => void;
  aoSair?: (valor: string) => void;
  required?: boolean;
  readOnly?: boolean;
};

export function Data({ valor, aoMudar, aoSair, required, readOnly }: Props) {
  return (
    <DatePicker
      locale="pt-BR"
      weekStartsOn={0}
      defaultValue={isoDe(valor)}
      readOnly={readOnly}
      required={required}
      closeOnSelect
      onValueChange={(proxima) => aoMudar(typeof proxima === "string" ? proxima : "")}
    >
      <div className="tw:relative tw:flex tw:min-w-0">
        <DatePickerInput
          name=""
          className={cx(CONTROLE, !readOnly && "tw:pr-7")}
          onBlur={aoSair ? (evento) => aoSair(evento.currentTarget.value) : undefined}
        />
        {!readOnly && <Gatilho rotulo="Escolher a data" />}
      </div>
      <Calendario />
    </DatePicker>
  );
}

// O filtro de data é um intervalo: o servidor espera campo[0] e campo[1].
export function Intervalo({ nome }: { nome: string }) {
  return (
    <DatePicker
      mode="range"
      locale="pt-BR"
      weekStartsOn={0}
      startName={`${nome}[0]`}
      endName={`${nome}[1]`}
    >
      <div className="tw:flex tw:items-center tw:gap-1">
        <div className="tw:w-28">
          <DatePickerInput name="" aria-label="De" className={CONTROLE} />
        </div>
        <span aria-hidden="true" className="tw:text-muted">
          –
        </span>
        <div className="tw:relative tw:w-28">
          <DatePickerInput end name="" aria-label="Até" className={cx(CONTROLE, "tw:pr-7")} />
          <Gatilho rotulo="Escolher o período" />
        </div>
      </div>
      <Calendario />
    </DatePicker>
  );
}
