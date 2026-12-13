// A tela livre: o desenho próprio de uma tela que não é lista com ficha (docs/adr/0019). Acha o
// componente pela rota no registro e o carrega na primeira vez que a tela abre. Tela sem
// componente, ou que não carregou, diz o que houve: nunca fica em branco.
import * as React from "react";
import { Aviso } from "../componentes/Aviso";
import { TELAS_LIVRES, type CargaDaTelaLivre, type PropsDaTelaLivre } from "../livres/registro";
import type { Fonte } from "./contrato";
import type { Hospede } from "./hospede";

export const SEM_DESENHO = "Esta tela ainda não tem desenho no desktop novo.";
export const FALHA_DE_CARGA = "Não foi possível carregar a tela. Atualize a página (F5) e abra de novo.";

type Props = {
  rota: string;
  fonte: Fonte;
  hospede?: Hospede;
  // O registro, quando a tela é de um registro só (data-fx-ficha no nó).
  chave?: string;
  tomarFoco?: boolean;
  // O registro das telas; o mostruário passa o dele.
  telas?: Record<string, CargaDaTelaLivre>;
};

// Uma carga por rota: abrir a mesma tela de novo não pede o pedaço outra vez.
const carregadas = new Map<CargaDaTelaLivre, React.LazyExoticComponent<React.ComponentType<PropsDaTelaLivre>>>();

function Falha({ texto }: { texto: string }) {
  return (
    <div data-fx-react="" className="tw:h-full tw:bg-paper tw:p-3">
      <Aviso tom="erro">{texto}</Aviso>
    </div>
  );
}

class Barreira extends React.Component<{ children: React.ReactNode }, { falhou: boolean }> {
  override state = { falhou: false };

  static getDerivedStateFromError() {
    return { falhou: true };
  }

  override render() {
    return this.state.falhou ? <Falha texto={FALHA_DE_CARGA} /> : this.props.children;
  }
}

export function TelaLivre({ rota, fonte, hospede, chave, tomarFoco, telas = TELAS_LIVRES }: Props) {
  const carga = telas[rota];
  if (!carga) return <Falha texto={SEM_DESENHO} />;
  let Desenho = carregadas.get(carga);
  if (!Desenho) {
    Desenho = React.lazy(carga);
    carregadas.set(carga, Desenho);
  }
  return (
    <Barreira>
      <React.Suspense
        fallback={
          <p role="status" className="tw:p-3 tw:text-muted">
            Carregando…
          </p>
        }
      >
        <Desenho fonte={fonte} hospede={hospede} chave={chave} tomarFoco={tomarFoco} />
      </React.Suspense>
    </Barreira>
  );
}
