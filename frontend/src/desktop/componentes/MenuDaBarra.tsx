// O menu de um comando da barra (Exportar, Colunas): o gatilho tem a cara do comando do modelo F
// e o conteúdo é o Menu do UI SDK. Os itens com atalho registram a tecla na tela (useAtalho):
// apertar a tecla é escolher o item, com o menu fechado.
import { Menu, MenuCheckboxItem, MenuContent, MenuItem, MenuItemIndicator, MenuTrigger } from "@ui-sdk/react/menu";
import { Check } from "lucide-react";
import * as React from "react";
import { useAtalho } from "../atalhos";
import { cx } from "../classes";
import { Icone, type NomeDoIcone } from "../icones";
import { classesDoBotao } from "./Botao";
import { Tecla } from "./Tecla";

const CONTEUDO =
  "tw:z-100000 tw:max-h-(--available-height) tw:min-w-44 tw:overflow-auto tw:rounded-md tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-1 tw:text-passo tw:text-ink tw:shadow-flutuante tw:outline-none";
const ITEM =
  "tw:flex tw:w-full tw:cursor-default tw:items-center tw:gap-2 tw:rounded-sm tw:px-2 tw:py-1 tw:text-left tw:text-ink tw:outline-none tw:data-highlighted:bg-hover tw:data-disabled:opacity-55";

export function MenuDaBarra({
  rotulo,
  icone,
  dica,
  children,
  ...resto
}: { rotulo: string; icone: NomeDoIcone; dica?: string; children: React.ReactNode } & Record<`data-${string}`, string>) {
  return (
    <Menu>
      <MenuTrigger {...resto} title={dica} className={classesDoBotao("comando")}>
        <Icone nome={icone} />
        {rotulo}
      </MenuTrigger>
      {/* No body o menu fica fora da raiz do desktop: data-fx-react traz o reset dos tokens. */}
      <MenuContent data-fx-react="" aria-label={rotulo} side="bottom" align="start" sideOffset={2} className={CONTEUDO}>
        {children}
      </MenuContent>
    </Menu>
  );
}

/** Um item que roda uma ação. Com `atalho`, a tecla roda a mesma ação na tela. */
export function ItemDaBarra({
  atalho,
  icone,
  disabled,
  motivo,
  aoEscolher,
  children,
}: {
  atalho?: string;
  icone?: NomeDoIcone;
  disabled?: boolean;
  motivo?: string;
  aoEscolher: () => void;
  children: string;
}) {
  const ultima = React.useRef(aoEscolher);
  ultima.current = aoEscolher;
  useAtalho(disabled ? null : atalho, () => ultima.current(), children);
  return (
    <MenuItem className={ITEM} disabled={disabled} title={disabled ? motivo : undefined} onSelect={() => aoEscolher()}>
      {icone ? <Icone nome={icone} /> : null}
      <span className="tw:flex-1">{children}</span>
      {atalho ? <Tecla atalho={atalho} /> : null}
    </MenuItem>
  );
}

/** Uma caixa de marcar que não fecha o menu (Colunas). */
export function CaixaDaBarra({
  marcada,
  disabled,
  motivo,
  aoMudar,
  children,
}: {
  marcada: boolean;
  disabled?: boolean;
  motivo?: string;
  aoMudar: (marcada: boolean) => void;
  children: string;
}) {
  return (
    <MenuCheckboxItem
      className={cx(ITEM, "tw:pl-1")}
      value={children}
      checked={marcada}
      disabled={disabled}
      title={motivo}
      closeOnSelect={false}
      onCheckedChange={(valor) => aoMudar(valor)}
    >
      <span className="tw:grid tw:size-4 tw:shrink-0 tw:place-items-center">
        <MenuItemIndicator>
          <Check size={13} aria-hidden="true" className="tw:text-accent" />
        </MenuItemIndicator>
      </span>
      <span className="tw:flex-1">{children}</span>
    </MenuCheckboxItem>
  );
}

/** O traço que separa as ações da tela das ferramentas da lista. */
export function SeparadorDaBarra() {
  return <span role="separator" aria-orientation="vertical" className="tw:mx-1 tw:h-4 tw:w-px tw:shrink-0 tw:bg-line" />;
}
