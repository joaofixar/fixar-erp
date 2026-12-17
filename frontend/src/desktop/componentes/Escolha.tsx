// Escolha de um valor numa lista. Dentro de um Campo, o rótulo e o erro são os do campo.
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@ui-sdk/react/select";
import { CONTROLE, cx } from "../classes";
import { Icone } from "../icones";

export type Opcao = {
  valor: string;
  rotulo: string;
  // Colunas à direita na lista da Procura (estoque, preço), na ordem do cabecalho dela.
  extras?: { texto: string; perigo?: boolean }[];
  // O que a tela quer de volta ao escolher (o preço do produto), além do valor.
  dados?: Record<string, string>;
};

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

export const SEM_OPCOES = "Nenhuma opção disponível.";

// O "..." do legado chega sem texto. Uma faixa em branco não diz nada: opção sem rótulo
// não entra na lista. Sem nenhuma opção com texto, a lista diz isso.
function comRotulo(opcao: Opcao): boolean {
  return opcao.rotulo.trim() !== "";
}

export function Escolha({ opcoes, defaultValue, aoMudar, placeholder, className, ...resto }: Props) {
  const mostradas = opcoes.filter(comRotulo);
  const valorInicial = mostradas.some((opcao) => opcao.valor === defaultValue) ? defaultValue : undefined;
  return (
    <Select
      {...resto}
      items={mostradas.map((opcao) => ({ value: opcao.valor, label: opcao.rotulo }))}
      defaultValue={valorInicial}
      onValueChange={(valor) => aoMudar?.(typeof valor === "string" ? valor : "")}
    >
      <SelectTrigger
        className={cx(
          CONTROLE,
          "tw:inline-flex tw:items-center tw:justify-between tw:gap-1.5 tw:text-left tw:data-open:border-accent",
          className,
        )}
      >
        <SelectValue className="tw:min-w-0 tw:truncate" placeholder={placeholder} />
        <Icone nome="seta" className="tw:text-muted" />
      </SelectTrigger>
      <SelectContent
        sideOffset={2}
        className="tw:max-h-(--available-height) tw:min-w-(--anchor-width) tw:overflow-auto tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-passo tw:text-ink tw:shadow-flutuante"
      >
        {mostradas.length === 0 ? (
          <div className="tw:px-2 tw:py-1 tw:text-muted">{placeholder ?? SEM_OPCOES}</div>
        ) : (
          mostradas.map((opcao) => (
            <SelectItem
              key={opcao.valor === "" ? "vazio" : opcao.valor}
              value={opcao.valor}
              className="tw:flex tw:h-campo tw:items-center tw:rounded-sm tw:px-2 tw:outline-none tw:data-highlighted:bg-accent-soft tw:data-selected:font-semibold"
            >
              {opcao.rotulo}
            </SelectItem>
          ))
        )}
      </SelectContent>
    </Select>
  );
}
