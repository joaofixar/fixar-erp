// Escolha de um valor numa lista longa: a pessoa digita um pedaço e a lista encolhe.
// Para cidade, país e o que mais passar de uma tela de opções. Lista curta usa a Escolha.
// O que vai no envio é o valor da opção, não o texto digitado.
import {
  Combobox,
  ComboboxContent,
  ComboboxEmpty,
  ComboboxInput,
  ComboboxItem,
  ComboboxList,
  ComboboxTrigger,
} from "@ui-sdk/react/combobox";
import { useAsyncOptions } from "@ui-sdk/react/async-options";
import * as React from "react";
import { CONTROLE, cx } from "../classes";
import { Icone } from "../icones";
import { SEM_OPCOES, type Opcao } from "./Escolha";

type Props = {
  opcoes: Opcao[];
  defaultValue?: string;
  aoMudar?: (valor: string, rotulo?: string) => void;
  name?: string;
  placeholder?: string;
  required?: boolean;
  readOnly?: boolean;
  disabled?: boolean;
  // O que a lista diz quando nada casa com o que foi digitado.
  semResultado?: string;
  className?: string;
  // Quando a lista mora no servidor: o texto digitado volta no máximo as opções da busca.
  // O valor escolhido continua sendo o da opção, e o rótulo fica no campo.
  aoBuscar?: (texto: string) => Promise<Opcao[]>;
};

// Quem digita "sao" acha "SÃO PAULO": a comparação ignora acento e caixa.
function semAcento(texto: string): string {
  return texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
}

function casa(item: { label?: string }, procurado: string): boolean {
  return semAcento(item.label ?? "").includes(semAcento(procurado));
}

export function Procura({ aoBuscar, ...props }: Props) {
  if (aoBuscar) return <ProcuraNaBase {...props} aoBuscar={aoBuscar} />;
  return <ProcuraLocal {...props} />;
}

function ProcuraLocal({ opcoes, defaultValue, aoMudar, placeholder, semResultado, className, ...resto }: Props) {
  // A opção vazia que o servidor manda é o "nenhum": aqui, apagar o texto já é isso.
  // Rótulo vazio (o "..." do legado) não vira uma linha em branco.
  const escolhiveis = opcoes.filter((opcao) => opcao.valor !== "" && opcao.rotulo.trim() !== "");
  return (
    <Combobox
      {...resto}
      defaultValue={defaultValue || null}
      onValueChange={(valor) => {
        const id = typeof valor === "string" ? valor : "";
        aoMudar?.(id, opcoes.find((opcao) => opcao.valor === id)?.rotulo ?? "");
      }}
      filter={casa}
      itemToLabel={(valor: string) => opcoes.find((opcao) => opcao.valor === valor)?.rotulo ?? ""}
      autoHighlight
    >
      <div className="tw:relative tw:flex tw:min-w-0">
        <ComboboxInput
          autoComplete="off"
          placeholder={placeholder}
          className={cx(CONTROLE, "tw:pr-7 tw:data-open:border-accent", className)}
        />
        <ComboboxTrigger
          tabIndex={-1}
          aria-label="Mostrar as opções"
          className="tw:absolute tw:inset-y-0 tw:right-0 tw:grid tw:w-7 tw:place-items-center tw:text-muted tw:outline-none tw:data-disabled:opacity-55"
        >
          <Icone nome="seta" />
        </ComboboxTrigger>
      </div>
      <ComboboxContent
        sideOffset={2}
        className="tw:max-h-[min(var(--available-height),20rem)] tw:min-w-(--anchor-width) tw:overflow-auto tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-passo tw:text-ink tw:shadow-flutuante"
      >
        <ComboboxEmpty className="tw:px-2 tw:py-1 tw:text-muted">
          {escolhiveis.length === 0 ? (placeholder ?? SEM_OPCOES) : (semResultado ?? "Nenhuma opção com este texto.")}
        </ComboboxEmpty>
        <ComboboxList>
          {escolhiveis.map((opcao) => (
            <ComboboxItem
              key={opcao.valor}
              value={opcao.valor}
              label={opcao.rotulo}
              className="tw:flex tw:h-campo tw:items-center tw:rounded-sm tw:px-2 tw:outline-none tw:data-highlighted:bg-accent-soft tw:data-selected:font-semibold"
            >
              {opcao.rotulo}
            </ComboboxItem>
          ))}
        </ComboboxList>
      </ComboboxContent>
    </Combobox>
  );
}

const NADA_CASOU = "Nada casou.";

// A lista é a resposta da busca, não o cadastro inteiro. O rótulo da opção já escolhida
// continua no campo mesmo quando ela não está nas vinte da última consulta.
function ProcuraNaBase({ opcoes, defaultValue, aoMudar, aoBuscar, placeholder, semResultado, className, ...resto }: Props & { aoBuscar: (texto: string) => Promise<Opcao[]> }) {
  const consultaAnterior = React.useRef("");
  const busca = useAsyncOptions(async (texto: string) => {
    if (texto.trim() === "") return [];
    const achadas = await aoBuscar(texto);
    return achadas
      .filter((opcao) => opcao.valor !== "" && opcao.rotulo.trim() !== "")
      .map((opcao) => ({ value: opcao.valor, label: opcao.rotulo }));
  });
  const rotuloDe = (valor: string) =>
    busca.items.find((item) => item.value === valor)?.label ?? opcoes.find((opcao) => opcao.valor === valor)?.rotulo ?? "";

  return (
    <Combobox
      {...resto}
      items={busca.items}
      defaultValue={defaultValue || null}
      onValueChange={(valor) => {
        const id = typeof valor === "string" ? valor : "";
        aoMudar?.(id, rotuloDe(id));
      }}
      filter={false}
      onQueryChange={(consulta, detalhes) => {
        if (detalhes?.composing) return;
        busca.setQuery(consulta, detalhes);
        if (consulta === "" && consultaAnterior.current !== "") aoMudar?.("");
        consultaAnterior.current = consulta;
      }}
      itemToLabel={rotuloDe}
      autoHighlight
    >
      <div className="tw:relative tw:flex tw:min-w-0">
        <ComboboxInput
          autoComplete="off"
          placeholder={placeholder}
          className={cx(CONTROLE, "tw:pr-7 tw:data-open:border-accent", className)}
        />
        <ComboboxTrigger
          tabIndex={-1}
          aria-label="Mostrar as opções"
          className="tw:absolute tw:inset-y-0 tw:right-0 tw:grid tw:w-7 tw:place-items-center tw:text-muted tw:outline-none tw:data-disabled:opacity-55"
        >
          <Icone nome="seta" />
        </ComboboxTrigger>
      </div>
      <ComboboxContent
        sideOffset={2}
        className="tw:max-h-[min(var(--available-height),20rem)] tw:min-w-(--anchor-width) tw:overflow-auto tw:rounded-md tw:border tw:border-line tw:bg-paper tw:p-1 tw:text-passo tw:text-ink tw:shadow-flutuante"
      >
        <ComboboxEmpty className="tw:px-2 tw:py-1 tw:text-muted">
          {busca.query.trim() === "" ? (placeholder ?? SEM_OPCOES) : (semResultado ?? NADA_CASOU)}
        </ComboboxEmpty>
        <ComboboxList>
          {busca.items.map((item) => (
            <ComboboxItem
              key={item.value}
              value={item.value}
              label={item.label}
              className="tw:flex tw:h-campo tw:items-center tw:rounded-sm tw:px-2 tw:outline-none tw:data-highlighted:bg-accent-soft tw:data-selected:font-semibold"
            >
              {item.label}
            </ComboboxItem>
          ))}
        </ComboboxList>
      </ComboboxContent>
    </Combobox>
  );
}
