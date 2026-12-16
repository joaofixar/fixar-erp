// As peças leves das regiões da bancada (inspetor e painel, ADR 0049/0052): o nó da região e a
// seção do inspetor. Ficam à parte de RegioesDaLinha para a janela livre (o documento do C.R.M.)
// usar sem puxar a lista para o pedaço dela.
import { Dialog, DialogBackdrop, DialogContent, DialogTitle } from "@ui-sdk/react/dialog";
import * as React from "react";
import { cx } from "../classes";
import { Botao } from "../componentes/Botao";
import { Icone } from "../icones";
import type { Inspetor, SecaoDoInspetor as Secao } from "./contrato";
import type { Hospede } from "./hospede";

/** O nó da região, pedido uma vez ao hóspede. Sem bancada (o mostruário), null. */
export function useRegiao(hospede: Hospede | undefined, qual: "inspetor" | "painel", pedir: boolean): HTMLElement | null {
  const [no, setNo] = React.useState<HTMLElement | null>(null);
  React.useEffect(() => {
    if (!pedir || no || !hospede?.regiao) return;
    setNo(hospede.regiao(qual));
  }, [pedir, no, hospede, qual]);
  return no;
}

const TOM_DO_VALOR: Record<string, string> = {
  sucesso: "tw:text-success",
  perigo: "tw:text-danger",
  atencao: "tw:text-atencao",
  info: "tw:text-accent",
  neutro: "tw:text-muted",
};

/** Uma seção do inspetor (SALDO, CLIENTE): rótulo à esquerda, valor à direita, total em destaque. */
export function SecaoDoInspetor({ secao }: { secao: Secao }) {
  return (
    <section data-fx-inspetor-secao={secao.titulo} className="tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2">
      <h3 className="tw:m-0 tw:mb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">{secao.titulo}</h3>
      <dl data-fx-inspetor-campos="" className="tw:m-0 tw:grid tw:grid-cols-[auto_minmax(0,1fr)] tw:gap-x-3 tw:gap-y-0.5">
        {secao.linhas.map((linha, indice) => (
          <React.Fragment key={indice + linha.rotulo}>
            <dt className={linha.destaque ? "tw:mt-1 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:pt-1 tw:font-semibold " + (TOM_DO_VALOR[linha.tom ?? ""] ?? "tw:text-ink") : "tw:truncate tw:text-muted"}>{linha.rotulo}</dt>
            <dd
              className={
                "tw:m-0 tw:truncate tw:text-right tw:tabular-nums " +
                (linha.destaque ? "tw:mt-1 tw:border-0 tw:border-t tw:border-solid tw:border-line tw:pt-1 tw:text-cromado-titulo tw:font-semibold " : "") +
                (TOM_DO_VALOR[linha.tom ?? ""] ?? "tw:text-ink")
              }
              title={linha.valor}
            >
              {linha.valor}
            </dd>
          </React.Fragment>
        ))}
      </dl>
    </section>
  );
}


type Tabela = NonNullable<Inspetor["tabelas"]>[number];

const TOM_DA_LINHA: Record<string, string> = {
  sucesso: "tw:text-success",
  perigo: "tw:text-danger",
  atencao: "tw:text-atencao",
  info: "tw:text-accent",
  neutro: "tw:text-muted",
};

/** Uma tabela do painel (MOVIMENTOS, MOVIMENTAÇÕES): grade plana, só leitura, número à direita. */
export function TabelaDoPainel({ tabela }: { tabela: Tabela }) {
  if (tabela.linhas.length === 0) return <p className="tw:m-0 tw:px-2.5 tw:py-3 tw:text-muted">Nada registrado.</p>;
  const tons = tabela.tons;
  return (
    <table data-fx-tabela-do-painel={tabela.id} className="tw:w-full tw:border-collapse tw:text-passo">
      <thead>
        <tr>
          {tabela.colunas.map((coluna) => (
            <th
              key={coluna.rotulo}
              className={"tw:sticky tw:top-0 tw:border-0 tw:border-r tw:border-b tw:border-solid tw:border-line tw:bg-header tw:p-(--fx-cabeca) tw:font-semibold tw:whitespace-nowrap tw:last:border-r-0 " + (coluna.numero ? "tw:text-right" : "tw:text-left")}
            >
              {coluna.rotulo}
            </th>
          ))}
        </tr>
      </thead>
      <tbody>
        {tabela.linhas.map((linha, indice) => {
          // O tom da linha pinta a coluna que o decide e as quantidades (a operação do histórico).
          const tom = tons ? TOM_DA_LINHA[tons.valores[linha[tons.coluna] ?? ""] ?? ""] : undefined;
          return (
            <tr key={indice} className="tw:hover:bg-hover">
              {tabela.colunas.map((coluna, posicao) => (
                <td
                  key={coluna.rotulo}
                  className={
                    "tw:border-0 tw:border-r tw:border-b tw:border-solid tw:border-grid-line tw:p-(--fx-celula) tw:last:border-r-0 " +
                    (coluna.numero ? "tw:text-right tw:tabular-nums tw:whitespace-nowrap " : "") +
                    (tom && tons && (posicao === tons.coluna || posicao === tons.coluna + 1) ? tom + (posicao === tons.coluna ? " tw:font-semibold" : "") : "")
                  }
                >
                  {linha[posicao] ?? ""}
                </td>
              ))}
            </tr>
          );
        })}
      </tbody>
    </table>
  );
}

type Imagem = NonNullable<Inspetor["imagens"]>[number];

/**
 * As fotos do registro no topo do inspetor (o produto: parafusos e fixadores se reconhecem de
 * olho). A primeira aparece grande; com mais de uma, as miniaturas trocam. Clicar amplia numa
 * janela por cima, com as setas para passar.
 */
export function FotosDoRegistro({ imagens, titulo, compacta = false }: { imagens: Imagem[]; titulo: string; compacta?: boolean }) {
  const [atual, setAtual] = React.useState(0);
  const [ampliada, setAmpliada] = React.useState(false);
  const [falhas, setFalhas] = React.useState<Record<string, boolean>>({});
  const indice = Math.min(atual, imagens.length - 1);
  const imagem = imagens[indice];
  if (!imagem) return null;
  const passar = (passo: number) => setAtual((indice + passo + imagens.length) % imagens.length);
  const nome = imagem.titulo || titulo;
  return (
    <section data-fx-fotos="" aria-label="Fotos" className="tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:bg-paper">
      <button
        type="button"
        onClick={() => setAmpliada(true)}
        title="Ampliar a foto"
        className={cx(
          "tw:group tw:relative tw:flex tw:w-full tw:cursor-zoom-in tw:items-center tw:justify-center tw:border-0 tw:bg-paper tw:p-2 tw:outline-none tw:focus-visible:shadow-foco",
          compacta ? "tw:h-36" : "tw:aspect-[4/3]",
        )}
      >
        {falhas[imagem.url] ? (
          <span className="tw:text-muted">Foto indisponível</span>
        ) : (
          <img
            src={imagem.url}
            alt={nome}
            loading="lazy"
            onError={() => setFalhas((antes) => ({ ...antes, [imagem.url]: true }))}
            className="tw:max-h-full tw:max-w-full tw:object-contain"
          />
        )}
        <span className="tw:absolute tw:right-2 tw:bottom-1.5 tw:flex tw:items-center tw:gap-1 tw:rounded-sm tw:bg-paper/85 tw:px-1 tw:text-cromado-rotulo tw:text-muted tw:opacity-0 tw:group-hover:opacity-100 tw:group-focus-visible:opacity-100">
          <Icone nome="expandir" />
          {imagens.length > 1 ? indice + 1 + "/" + imagens.length + " · " : ""}ampliar
        </span>
      </button>
      {imagens.length > 1 && !compacta ? (
        <div role="group" aria-label="Outras fotos" className="tw:flex tw:gap-1 tw:overflow-x-auto tw:px-2 tw:pb-2">
          {imagens.map((outra, posicao) => (
            <button
              key={outra.url}
              type="button"
              aria-label={"Foto " + (posicao + 1)}
              aria-pressed={posicao === indice}
              onClick={() => setAtual(posicao)}
              className={cx(
                "tw:flex tw:size-10 tw:shrink-0 tw:items-center tw:justify-center tw:overflow-hidden tw:rounded-sm tw:border tw:border-solid tw:bg-paper tw:p-0.5 tw:outline-none tw:focus-visible:shadow-foco",
                posicao === indice ? "tw:border-accent" : "tw:border-line",
              )}
            >
              <img src={outra.url} alt="" loading="lazy" className="tw:max-h-full tw:max-w-full tw:object-contain" />
            </button>
          ))}
        </div>
      ) : null}
      <Dialog open={ampliada} onOpenChange={setAmpliada}>
        <DialogBackdrop className="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/60" />
        <DialogContent
          className="tw:fixed tw:inset-8 tw:z-200001 tw:m-0 tw:flex tw:flex-col tw:overflow-hidden tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-0 tw:text-ink tw:shadow-flutuante tw:outline-none"
          onKeyDown={(evento) => {
            if (imagens.length < 2) return;
            if (evento.key === "ArrowRight") passar(1);
            if (evento.key === "ArrowLeft") passar(-1);
          }}
        >
          <div className="tw:flex tw:shrink-0 tw:items-center tw:gap-2 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-header tw:px-3 tw:py-1.5">
            <DialogTitle className="tw:m-0 tw:min-w-0 tw:flex-1 tw:truncate tw:text-cromado-titulo tw:font-semibold">{titulo}</DialogTitle>
            {imagens.length > 1 ? <span className="tw:tabular-nums tw:text-muted">{indice + 1 + " de " + imagens.length}</span> : null}
            {imagens.length > 1 ? (
              <>
                <Botao variante="comando" onClick={() => passar(-1)}>Anterior</Botao>
                <Botao variante="comando" onClick={() => passar(1)}>Próxima</Botao>
              </>
            ) : null}
            <Botao variante="comando" icone="fechar" onClick={() => setAmpliada(false)}>Fechar</Botao>
          </div>
          <div className="tw:flex tw:min-h-0 tw:flex-1 tw:items-center tw:justify-center tw:bg-paper tw:p-4">
            <img src={imagem.url} alt={nome} className="tw:max-h-full tw:max-w-full tw:object-contain" />
          </div>
        </DialogContent>
      </Dialog>
    </section>
  );
}
