// A lupa: o mesmo controle no filtro, na ficha, na janela do registro e na janela do comando.
// O que se grava é a chave. O que se lê é o título (o texto do formulário, senão o da última
// escolha desta abertura, senão o id). A janela sai do formulário: um form dentro do outro
// não envia, e a janela já aberta corta o que fica dentro dela.
import { createPortal } from "react-dom";
import * as React from "react";
import { CONTROLE, cx } from "../classes";
import { Aviso } from "../componentes/Aviso";
import { Botao } from "../componentes/Botao";
import { Janela } from "../componentes/Janela";
import { Icone } from "../icones";
import { mensagemDe, type Fonte } from "./contrato";

type ListaDaBusca = (props: { fonte: Fonte; aoEscolher: (linha: { chave: string; titulo: string }) => void }) => React.ReactNode;

// A lista mora em TelaDeLista, que também usa este campo no filtro. O registro evita o ciclo.
let listaDaBusca: ListaDaBusca | null = null;

export function registrarListaDaBusca(montar: ListaDaBusca) {
  listaDaBusca = montar;
}

// A tela em que a janela cabe. A lista da própria lupa também é uma tela: a janela de uma
// busca dentro dela sobe até a tela de fora, senão a de baixo a corta.
function telaDaBusca(no: HTMLElement | null): HTMLElement | null {
  const telas: HTMLElement[] = [];
  let atual = no;
  while (atual) {
    if (atual.hasAttribute("data-fx-react")) telas.push(atual);
    atual = atual.parentElement;
  }
  return telas.find((tela) => !tela.closest("[role='dialog']")) ?? telas[telas.length - 1] ?? null;
}

type Props = {
  nome: string;
  valor: string;
  texto?: string;
  rota: string;
  rotulo: string;
  somenteLeitura?: boolean;
  fonte?: Fonte;
  // texto: o título do registro escolhido (o chip do filtro mostra ele, e não a chave).
  aoMudar: (valor: string, texto?: string) => void;
};

export function CampoDeBusca({ nome, valor, texto, rota, rotulo, somenteLeitura, fonte, aoMudar }: Props) {
  const caixa = React.useRef<HTMLDivElement>(null);
  const [destino, setDestino] = React.useState<HTMLElement | null>(null);
  const [aberta, setAberta] = React.useState(false);
  // A escolha desta abertura. O texto que o formulário mandou fica até a pessoa escolher.
  const [escolha, setEscolha] = React.useState<{ valor: string; texto: string } | null>(null);
  const chave = escolha?.valor ?? valor;
  const exibicao = escolha ? escolha.texto || escolha.valor : texto || valor;
  const podeAbrir = !somenteLeitura && rota !== "";
  const motivo = somenteLeitura ? "Campo somente leitura." : rota === "" ? "Não há lista para esta busca." : undefined;

  // O nó é nosso: a janela entra nele, fora do formulário e fora da janela que a cortaria.
  // O React não o desenha, então uma atualização da tela não leva a janela junto.
  React.useLayoutEffect(() => {
    const tela = telaDaBusca(caixa.current);
    if (!tela) return;
    const no = document.createElement("div");
    // Sem caixa: um div a mais no flex da tela abriria um vão. A janela absoluta
    // continua presa na tela, que é quem tem posição.
    no.style.display = "contents";
    tela.appendChild(no);
    setDestino(no);
    return () => {
      no.remove();
    };
  }, []);

  React.useLayoutEffect(() => {
    if (destino && !destino.isConnected) telaDaBusca(caixa.current)?.appendChild(destino);
  }, [destino, aberta]);

  function escolher(linha: { chave: string; titulo: string }) {
    setEscolha({ valor: linha.chave, texto: linha.titulo });
    setAberta(false);
    aoMudar(linha.chave, linha.titulo);
  }

  function esvaziar() {
    setEscolha({ valor: "", texto: "" });
    aoMudar("");
  }

  let lista: Fonte | null = null;
  let recusa = "";
  if (aberta) {
    if (!fonte?.daRota || !listaDaBusca) recusa = "Não há lista para esta busca.";
    else {
      try {
        lista = fonte.daRota(rota);
      } catch (erro) {
        recusa = mensagemDe(erro);
      }
    }
  }

  const janela = (
    <Janela
      aberta={aberta}
      acima
      alta={!recusa}
      titulo={rotulo}
      largura={recusa ? 420 : 720}
      aoFechar={() => setAberta(false)}
      rodape={<Botao onClick={() => setAberta(false)}>Fechar</Botao>}
    >
      {recusa ? (
        <Aviso tom="erro">{recusa}</Aviso>
      ) : (
        lista &&
        listaDaBusca && (
          <div className="tw:flex tw:h-full tw:min-h-0 tw:flex-1 tw:flex-col">
            {listaDaBusca({ fonte: lista, aoEscolher: escolher })}
          </div>
        )
      )}
    </Janela>
  );

  return (
    <div ref={caixa} data-fx-lupa="" className="tw:relative tw:flex tw:min-w-0 tw:items-center tw:gap-1">
      <input
        data-fx-busca-titulo=""
        readOnly
        value={exibicao}
        aria-label={rotulo}
        title={exibicao || undefined}
        className={cx(CONTROLE, "tw:min-w-0 tw:flex-1", somenteLeitura && "tw:bg-readonly tw:text-muted")}
      />
      <input data-fx-busca-chave="" type="hidden" name={nome} value={chave} readOnly />
      <Botao
        type="button"
        variante="discreto"
        disabled={!podeAbrir}
        motivo={motivo}
        aria-label={"Escolher " + rotulo}
        onClick={() => setAberta(true)}
      >
        <Icone nome="lupa" />
      </Botao>
      {!somenteLeitura && (
        <Botao type="button" variante="discreto" disabled={!chave} motivo="Nenhum registro escolhido." onClick={esvaziar}>
          Limpar
        </Botao>
      )}
      {destino && createPortal(janela, destino)}
    </div>
  );
}
