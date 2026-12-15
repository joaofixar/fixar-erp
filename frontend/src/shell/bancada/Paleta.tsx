// A paleta: um Dialog com o Command do UI SDK, que pesquisa o menu do perfil (Apps e a loja
// também). O filtro é o do shell: sem acento, no nome da entrada ou do grupo. Abre pelo campo
// de ir para do topo, pelo trilho, por F6 e por Ctrl K.
import { Command, CommandEmpty, CommandGroup, CommandGroupLabel, CommandInput, CommandItem, CommandItemIcon, CommandList } from "@ui-sdk/react/command";
import { Dialog, DialogBackdrop, DialogContent, DialogTitle } from "@ui-sdk/react/dialog";
import { Search } from "lucide-react";
import { estado, fecharPaleta, mudou } from "../estado";
import { chaveDoGrupo, dobrar, gruposDoMenu, type Entrada } from "../menu";
import { destino, escolher, IconeDoGrupo, useMedidaDaJanela } from "./comum";

function itensDaPaleta(): { grupo: string; entradas: Entrada[] }[] {
  const chave = dobrar(estado.paleta.filtro.trim());
  const lista: { grupo: string; entradas: Entrada[] }[] = [];
  for (const grupo of gruposDoMenu()) {
    const doGrupo = !chave || dobrar(grupo.nome).includes(chave);
    const entradas = grupo.entradas.filter((entrada) => doGrupo || dobrar(entrada.nome).includes(chave));
    if (entradas.length) lista.push({ grupo: grupo.nome, entradas });
  }
  return lista;
}

const RODAPE_DA_PALETA = (
  <div aria-hidden="true" className="tw:flex tw:items-center tw:gap-4 tw:border-t tw:border-line tw:bg-header tw:px-3.5 tw:py-2 tw:text-cromado-rotulo tw:text-muted">
    <span><kbd data-fx-tecla="">↑</kbd> <kbd data-fx-tecla="">↓</kbd> navegar</span>
    <span><kbd data-fx-tecla="">Enter</kbd> abrir</span>
    <span><kbd data-fx-tecla="">Esc</kbd> fechar</span>
  </div>
);

export function Paleta() {
  useMedidaDaJanela();
  const grupos = itensDaPaleta();
  const entradas = new Map<string, Entrada>();
  let indice = 0;

  // A paleta fica no meio da área, não da janela do navegador.
  const area = estado.paleta.aberta ? document.getElementById("fx-area")?.getBoundingClientRect() : undefined;
  const posicao = area
    ? { left: area.left + area.width / 2 + "px", top: area.top + area.height / 2 + "px", transform: "translate(-50%, -50%)" }
    : undefined;

  return (
    <Dialog
      open={estado.paleta.aberta}
      onOpenChange={(aberta) => {
        if (!aberta) fecharPaleta();
      }}
    >
      <DialogBackdrop className="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/40" />
      <DialogContent
        initialFocus="#fx-paleta-filtro"
        style={posicao}
        className="tw:fixed tw:z-200001 tw:m-0 tw:flex tw:w-[min(560px,calc(100%-32px))] tw:max-h-[min(540px,68vh)] tw:flex-col tw:overflow-hidden tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-0 tw:text-cromado tw:text-ink tw:shadow-flutuante tw:outline-none"
        // Esc fecha a paleta mesmo com texto no filtro (o Command só limparia o texto).
        onKeyDownCapture={(evento) => {
          if (evento.key !== "Escape") return;
          evento.preventDefault();
          evento.stopPropagation();
          fecharPaleta();
        }}
      >
        <DialogTitle className="tw:sr-only">Pesquisar o menu</DialogTitle>
        <div id="fx-paleta" className="tw:contents">
          <Command
            filter={false}
            query={estado.paleta.filtro}
            onQueryChange={(texto) => {
              estado.paleta.filtro = texto;
              mudou();
            }}
            onAction={(valor) => {
              const entrada = entradas.get(valor);
              if (entrada) escolher(entrada);
            }}
            className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col"
          >
            <div className="tw:flex tw:items-center tw:gap-2.5 tw:border-b tw:border-line tw:px-3.5 tw:text-muted">
              <Search size={16} aria-hidden="true" className="tw:shrink-0" />
              <CommandInput
                id="fx-paleta-filtro"
                placeholder="Filtrar o menu"
                aria-label="Filtrar o menu"
                className="tw:w-full tw:bg-paper tw:py-3.5 tw:text-cromado-titulo tw:text-ink tw:outline-none"
              />
            </div>
            <CommandEmpty className="tw:m-0 tw:px-3.5 tw:py-4 tw:text-muted">Não há item</CommandEmpty>
            <CommandList id="fx-paleta-lista" className="tw:min-h-0 tw:flex-1 tw:overflow-auto tw:py-1.5">
              {grupos.map(({ grupo, entradas: doGrupo }) => (
                <CommandGroup key={grupo}>
                  <CommandGroupLabel className="tw:m-0 tw:px-3.5 tw:pb-0.5 tw:pt-2.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
                    {grupo}
                  </CommandGroupLabel>
                  {doGrupo.map((entrada) => {
                    const valor = String(indice++);
                    entradas.set(valor, entrada);
                    return (
                      <CommandItem
                        key={valor}
                        value={valor}
                        label={entrada.nome}
                        {...destino(entrada)}
                        data-fx-paleta-item={valor}
                        className="tw:group tw:mx-1.5 tw:flex tw:w-[calc(100%-0.75rem)] tw:items-center tw:gap-2.5 tw:rounded-md tw:px-2 tw:py-1.5 tw:text-left tw:text-ink tw:data-highlighted:bg-accent-soft tw:data-highlighted:text-accent"
                      >
                        <CommandItemIcon>
                          <IconeDoGrupo chave={chaveDoGrupo(grupo)} tamanho={15} className="tw:shrink-0 tw:text-muted tw:group-data-highlighted:text-accent" />
                        </CommandItemIcon>
                        <span data-fx-rotulo="" className="tw:min-w-0 tw:flex-1 tw:truncate">{entrada.nome}</span>
                        {entrada.atalho ? <kbd data-fx-tecla="">{entrada.atalho}</kbd> : null}
                      </CommandItem>
                    );
                  })}
                </CommandGroup>
              ))}
            </CommandList>
          </Command>
          {RODAPE_DA_PALETA}
        </div>
      </DialogContent>
    </Dialog>
  );
}
