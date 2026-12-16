// As peças leves das regiões da bancada (inspetor e painel, ADR 0049/0052): o nó da região e a
// seção do inspetor. Ficam à parte de RegioesDaLinha para a janela livre (o documento do C.R.M.)
// usar sem puxar a lista para o pedaço dela.
import * as React from "react";
import type { SecaoDoInspetor as Secao } from "./contrato";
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

