// Escolha de um valor numa lista. Dentro de um Campo, o rótulo e o erro são os do campo.
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@ui-sdk/react/select";
import { CONTROLE, cx } from "../classes";

export type Opcao = { valor: string; rotulo: string };

type Props = {
  opcoes: Opcao[];
  defaultValue?: string;
  aoMudar?: (valor: string) => void;
  name?: string;
  placeholder?: string;
  required?: boolean;
  readOnly?: boolean;
  disabled?: boolean;
  className?: string;
};

// Opção sem texto (o "nenhum" que o servidor manda) ainda precisa de altura na lista.
const texto = (opcao: Opcao) => opcao.rotulo || "\u00a0";

function Seta() {
  return (
    <svg
      aria-hidden="true"
      viewBox="0 0 24 24"
      className="tw:size-3.5 tw:shrink-0 tw:fill-none tw:stroke-current tw:stroke-2 tw:text-muted"
    >
      <path d="m6 9 6 6 6-6" />
    </svg>
  );
}

export function Escolha({ opcoes, defaultValue, aoMudar, className, ...resto }: Props) {
  return (
    <Select
      {...resto}
      items={opcoes.map((opcao) => ({ value: opcao.valor, label: texto(opcao) }))}
      defaultValue={defaultValue}
      onValueChange={(valor) => aoMudar?.(typeof valor === "string" ? valor : "")}
    >
      <SelectTrigger
        className={cx(
          CONTROLE,
          "tw:inline-flex tw:items-center tw:justify-between tw:gap-1.5 tw:text-left tw:data-open:border-accent",
          className,
        )}
      >
        <SelectValue className="tw:min-w-0 tw:truncate" />
        <Seta />
      </SelectTrigger>
      <SelectContent
        sideOffset={2}
        className="tw:max-h-(--available-height) tw:min-w-(--anchor-width) tw:overflow-auto tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-passo tw:text-ink tw:shadow-flutuante"
      >
        {opcoes.map((opcao) => (
          <SelectItem
            key={opcao.valor}
            value={opcao.valor}
            className="tw:flex tw:h-campo tw:items-center tw:rounded-sm tw:px-2 tw:outline-none tw:data-highlighted:bg-accent-soft tw:data-selected:font-semibold"
          >
            {texto(opcao)}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  );
}
