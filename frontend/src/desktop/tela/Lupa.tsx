// A lupa: o campo guarda a chave de um registro de outra tela e mostra o título.
// A lista dessa tela abre numa janela, sobre o que está aberto. Escolher a linha fecha
// a janela. Sem rota, não há lista para abrir (a tela de destino não existe).
import * as React from "react";
import { createPortal } from "react-dom";
import { CONTROLE } from "../classes";
import { Botao } from "../componentes/Botao";
import { Janela } from "../componentes/Janela";
import { Icone } from "../icones";
import type { Fonte } from "./contrato";
import { fonteHttp } from "./http";

type ListaDaEscolha = React.ComponentType<{
  fonte: Fonte;
  tomarFoco?: boolean;
  escolha?: (registro: { chave: string; titulo: string }) => void;
}>;

type Props = {
  nome: string;
  rotulo: string;
  valor: string;
  texto: string;
  rota: string;
  // Fonte já em memória. Sem ela, a rota vai ao servidor.
  fonte?: Fonte;
  somenteLeitura?: boolean;
  aoMudar?: (valor: string) => void;
};

export function Lupa({ nome, rotulo, valor, texto, rota, fonte: fontePronta, somenteLeitura, aoMudar }: Props) {
  const [chave, setChave] = React.useState(valor);
  const [titulo, setTitulo] = React.useState(texto);
  const [aberta, setAberta] = React.useState(false);
  const pelaRede = React.useMemo(() => (rota ? fonteHttp(rota) : null), [rota]);
  const fonte = fontePronta ?? pelaRede;
  // A lista importa a lupa no filtro: o pedaço chega quando a janela abre, sem ciclo na carga.
  const [Lista, setLista] = React.useState<ListaDaEscolha | null>(null);
  React.useEffect(() => {
    if (!aberta || Lista) return;
    void import("./TelaDeLista").then((mod) => setLista(() => mod.TelaDeLista));
  }, [aberta, Lista]);

  function escolher(registro: { chave: string; titulo: string }) {
    const textoEscolhido = registro.titulo || registro.chave;
    setChave(registro.chave);
    setTitulo(textoEscolhido);
    setAberta(false);
    aoMudar?.(registro.chave);
  }

  function esvaziar() {
    setChave("");
    setTitulo("");
    aoMudar?.("");
  }

  return (
    <div data-fx-lupa="" className="tw:flex tw:min-w-0 tw:items-center tw:gap-1">
      <input
        data-fx-busca-titulo=""
        readOnly
        value={titulo}
        aria-label={rotulo}
        className={CONTROLE + " tw:min-w-0 tw:flex-1 tw:data-readonly:bg-readonly"}
        data-readonly=""
      />
      <input data-fx-busca-chave="" type="hidden" name={nome} value={chave} readOnly />
      {!somenteLeitura && (
        <>
          <Botao
            type="button"
            variante="discreto"
            aria-label={"Escolher " + rotulo}
            disabled={!rota}
            motivo="Não há lista para escolher."
            onClick={() => setAberta(true)}
          >
            <Icone nome="lupa" />
          </Botao>
          <Botao type="button" variante="discreto" disabled={!chave} motivo="Nenhum registro escolhido." onClick={esvaziar}>
            Limpar
          </Botao>
        </>
      )}
      {fonte &&
        aberta &&
        createPortal(
          // Fora do formulário e da janela de edição: os dois cortam o que nasce dentro deles.
          // A faixa do shell fica em 9999; a paleta, em 200000.
          <div className="tw:fixed tw:inset-0 tw:z-[100000]">
            <Janela aberta titulo={rotulo} largura={880} alta aoFechar={() => setAberta(false)}>
              <div className="tw:-m-3 tw:h-[calc(100%+1.5rem)] tw:min-h-0">
                {Lista ? (
                  <Lista fonte={fonte} tomarFoco escolha={escolher} />
                ) : (
                  <p role="status" className="tw:p-3 tw:text-muted">
                    Carregando…
                  </p>
                )}
              </div>
            </Janela>
          </div>,
          document.body,
        )}
    </div>
  );
}
