// A janela livre (docs/adr/0019): a lista padrão abre o registro num desenho próprio, não no
// formulário. Acha o desenho pela rota no registro, como o TelaLivre, e o carrega na primeira
// vez que uma linha abre. O desenho monta a própria Janela; enquanto o pedaço não chega, ou
// quando falta ou falha, quem aparece é uma janela avisando: nunca fica em branco.
import * as React from "react";
import { Aviso } from "../componentes/Aviso";
import { Carregando } from "../componentes/Carregando";
import { Botao } from "../componentes/Botao";
import { Janela, JanelaNaAbaProvider } from "../componentes/Janela";
import type { Hospede } from "./hospede";
import { JANELAS_LIVRES, type CargaDaJanelaLivre, type PropsDaJanelaLivre } from "../livres/registro";
import type { Fonte } from "./contrato";
import { FALHA_DE_CARGA, SEM_DESENHO } from "./TelaLivre";

type Props = {
  rota: string;
  fonte: Fonte;
  chave: string;
  aba: string;
  // O título da lista para as janelas de espera e de aviso; o desenho põe o dele.
  titulo: string;
  aoFechar: () => void;
  // O registro das janelas; o mostruário passa o dele.
  janelas?: Record<string, CargaDaJanelaLivre>;
};

// Uma carga por rota: abrir outra linha não pede o pedaço outra vez.
const carregadas = new Map<CargaDaJanelaLivre, React.LazyExoticComponent<React.ComponentType<PropsDaJanelaLivre>>>();

function JanelaDeAviso({ titulo, texto, aoFechar }: { titulo: string; texto: string; aoFechar: () => void }) {
  return (
    <Janela aberta titulo={titulo} aoFechar={aoFechar} rodape={<Botao onClick={aoFechar}>Fechar</Botao>}>
      <Aviso tom="erro">{texto}</Aviso>
    </Janela>
  );
}

class Barreira extends React.Component<{ falha: React.ReactNode; children: React.ReactNode }, { falhou: boolean }> {
  override state = { falhou: false };

  static getDerivedStateFromError() {
    return { falhou: true };
  }

  override render() {
    return this.state.falhou ? this.props.falha : this.props.children;
  }
}

export function JanelaLivre({ rota, fonte, chave, aba, titulo, aoFechar, janelas = JANELAS_LIVRES }: Props) {
  const carga = janelas[rota];
  if (!carga) return <JanelaDeAviso titulo={titulo} texto={SEM_DESENHO} aoFechar={aoFechar} />;
  let Desenho = carregadas.get(carga);
  if (!Desenho) {
    Desenho = React.lazy(carga);
    carregadas.set(carga, Desenho);
  }
  return (
    <Barreira falha={<JanelaDeAviso titulo={titulo} texto={FALHA_DE_CARGA} aoFechar={aoFechar} />}>
      <React.Suspense
        fallback={
          <Janela aberta titulo={titulo} aoFechar={aoFechar}>
            <Carregando />
          </Janela>
        }
      >
        <Desenho fonte={fonte} chave={chave} aba={aba} aoFechar={aoFechar} />
      </React.Suspense>
    </Barreira>
  );
}

/**
 * O documento da janela livre numa aba da bancada (ADR 0051): o mesmo desenho, com a janela de
 * fora feita aba. Fechar (ou gravar e fechar) fecha a aba e volta para a lista.
 */
export function DocumentoNaAba({ rota, fonte, hospede, chave, aba }: { rota: string; fonte: Fonte; hospede: Hospede; chave: string; aba: string }) {
  return (
    <JanelaNaAbaProvider value={{ hospede, chave }}>
      <JanelaLivre rota={rota} fonte={fonte} chave={chave} aba={aba} titulo={chave || "Novo"} aoFechar={() => hospede.fechar()} />
    </JanelaNaAbaProvider>
  );
}
