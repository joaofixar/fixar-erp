// O inspetor e o painel inferior da bancada ligados à linha focada da lista (ADR 0049). Andar na
// grade troca o registro: as células da linha aparecem na hora (a lista já as tem), e o que só o
// servidor sabe (o cabeçalho da tela e as listas filhas com a quantidade) chega 150 ms depois de
// parar, pela rota inspetor/{chave}/. A próxima linha já vem pedida de antemão. O painel inferior
// só é pedido quando o registro tem listas filhas, e mostra cada uma numa aba.
import { useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import { createPortal } from "react-dom";
import { Abas } from "../componentes/Abas";
import { Botao } from "../componentes/Botao";
import { GUARDADO, type Fonte, type Inspetor, type Lista, type SecaoDoInspetor as Secao } from "./contrato";
import type { Hospede } from "./hospede";
import { ListaFilha } from "./ListaFilha";

const ESPERA = 150;

type Props = {
  fonte: Fonte;
  hospede?: Hospede;
  lista: Lista;
  aba: string;
  // A chave da linha focada; vazia, nenhuma.
  chave: string;
  // As chaves na ordem da página: a seguinte à focada é pedida de antemão.
  ordem: string[];
  aoAbrir: (chave: string) => void;
  // A lista editando no inspetor (ADR 0050): o formulário toma o lugar do resumo da linha.
  editando?: boolean;
};

/** O nó da região, pedido uma vez ao hóspede. Sem bancada (o mostruário), null. */
export function useRegiao(hospede: Hospede | undefined, qual: "inspetor" | "painel", pedir: boolean): HTMLElement | null {
  const [no, setNo] = React.useState<HTMLElement | null>(null);
  React.useEffect(() => {
    if (!pedir || no || !hospede?.regiao) return;
    setNo(hospede.regiao(qual));
  }, [pedir, no, hospede, qual]);
  return no;
}

/** A chave depois de a pessoa parar de andar na grade. */
function useParada(chave: string): string {
  const [parada, setParada] = React.useState(chave);
  React.useEffect(() => {
    if (chave === parada) return;
    const espera = window.setTimeout(() => setParada(chave), ESPERA);
    return () => window.clearTimeout(espera);
  }, [chave, parada]);
  return parada;
}

export function RegioesDaLinha({ fonte, hospede, lista, aba, chave, ordem, aoAbrir, editando = false }: Props) {
  const guardado = useQueryClient();
  const parada = useParada(chave);
  const inspetor = useQuery({
    queryKey: GUARDADO.inspetor(fonte, aba, parada),
    queryFn: () => fonte.inspetor!(parada, aba),
    enabled: parada !== "" && !!fonte.inspetor,
    staleTime: 30_000,
  });
  // A seguinte já vem pedida: descer a grade mostra o registro sem esperar a rede.
  React.useEffect(() => {
    if (!parada || !fonte.inspetor) return;
    const seguinte = ordem[ordem.indexOf(parada) + 1];
    if (seguinte) void guardado.prefetchQuery({ queryKey: GUARDADO.inspetor(fonte, aba, seguinte), queryFn: () => fonte.inspetor!(seguinte, aba), staleTime: 30_000 });
  }, [parada, ordem, fonte, aba, guardado]);

  const dados = inspetor.data?.chave === parada ? inspetor.data : undefined;
  const filhas = dados?.filhas ?? [];
  const noDoInspetor = useRegiao(hospede, "inspetor", true);
  const tabelas = dados?.tabelas ?? [];
  const noDoPainel = useRegiao(hospede, "painel", filhas.length > 0 || tabelas.length > 0);
  const [abaDoPainel, setAbaDoPainel] = React.useState("");
  const aoMudarPai = React.useRef(() => {
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
  });

  const linha = lista.linhas.find((item) => item.chave === chave);
  const titulo = dados?.cabecalho?.titulo || linha?.titulo || linha?.celulas[0] || "";
  const campos = linha
    ? lista.colunas.flatMap((coluna, indice) => {
        const valor = (linha.celulas[indice] ?? "").trim();
        return valor ? [{ rotulo: coluna.rotulo, valor }] : [];
      })
    : [];

  const corpoDoInspetor = !linha ? (
    <p data-fx-inspetor-vazio="" className="tw:m-0 tw:px-2.5 tw:py-3 tw:text-muted">
      Ande na lista para ver o registro aqui.
    </p>
  ) : (
    <div data-fx-inspetor-de={chave} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-auto">
      <div className="tw:flex tw:flex-col tw:gap-0.5 tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2">
        <p className="tw:m-0 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">{lista.titulo + " · " + chave}</p>
        <p data-fx-inspetor-titulo="" className="tw:m-0 tw:font-semibold tw:text-ink">{titulo}</p>
        {dados?.cabecalho?.selos.length ? (
          <p className="tw:m-0 tw:flex tw:flex-wrap tw:gap-1">
            {dados.cabecalho.selos.map((selo) => (
              <span key={selo} className="tw:rounded-sm tw:bg-accent-soft tw:px-1.5 tw:text-cromado-rotulo tw:text-accent">{selo}</span>
            ))}
          </p>
        ) : null}
      </div>
      {dados?.secoes?.length ? (
        dados.secoes.map((secao) => <SecaoDoInspetor key={secao.titulo} secao={secao} />)
      ) : (
        <dl data-fx-inspetor-campos="" className="tw:m-0 tw:grid tw:grid-cols-[auto_minmax(0,1fr)] tw:gap-x-3 tw:gap-y-0.5 tw:px-2.5 tw:py-2">
          {juntarCampos(campos, dados?.cabecalho?.resumo ?? []).map((campo, indice) => (
            <React.Fragment key={indice + campo.rotulo}>
              <dt className="tw:truncate tw:text-muted" title={campo.rotulo}>{campo.rotulo}</dt>
              <dd className="tw:m-0 tw:truncate tw:text-right tw:tabular-nums tw:text-ink" title={campo.valor}>{campo.valor}</dd>
            </React.Fragment>
          ))}
        </dl>
      )}
      {filhas.length ? (
        <div className="tw:border-0 tw:border-t tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2">
          <p className="tw:m-0 tw:mb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">Ligados</p>
          <ul className="tw:m-0 tw:flex tw:list-none tw:flex-col tw:gap-0.5 tw:p-0">
            {filhas.map((filha) => (
              <li key={filha.id} className="tw:flex tw:items-center tw:justify-between tw:gap-2">
                <span className="tw:truncate">{filha.rotulo}</span>
                <span data-fx-inspetor-total={filha.id} className="tw:tabular-nums tw:text-muted">{filha.total ?? ""}</span>
              </li>
            ))}
          </ul>
        </div>
      ) : null}
      {inspetor.isError ? <p className="tw:m-0 tw:px-2.5 tw:py-2 tw:text-danger">Não foi possível ler o registro.</p> : null}
      <div className="tw:mt-auto tw:flex tw:gap-1.5 tw:border-0 tw:border-t tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2">
        <Botao variante="primario" onClick={() => aoAbrir(linha.abre ?? linha.chave)}>
          Abrir <kbd data-fx-tecla="">Enter</kbd>
        </Botao>
      </div>
    </div>
  );

  const abasDoPainel = [
    ...tabelas.map((tabela) => ({
      id: "t:" + tabela.id,
      rotulo: tabela.titulo + " (" + tabela.linhas.length + ")",
      conteudo: <TabelaDoPainel tabela={tabela} />,
    })),
    ...filhas.map((filha) => ({
      id: filha.id,
      rotulo: filha.rotulo + (filha.total !== undefined ? " (" + filha.total + ")" : ""),
      conteudo: <ListaFilha key={filha.rota} fonte={fonte} filha={filha} aoMudarPai={aoMudarPai} />,
    })),
  ];
  const abaVisivel = abasDoPainel.some((item) => item.id === abaDoPainel) ? abaDoPainel : (abasDoPainel[0]?.id ?? "");
  const corpoDoPainel = dados && abasDoPainel.length ? (
    <div data-fx-painel-de={dados.chave} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
      <Abas
        plana
        maiusculas
        rotulo="Ligados ao registro"
        valor={abaVisivel}
        aoMudar={setAbaDoPainel}
        // Só a lista filha da aba visível monta (cada uma consulta o servidor); as tabelas já vieram.
        abas={abasDoPainel.map((item) => (item.id === abaVisivel || item.id.startsWith("t:") ? item : { ...item, conteudo: null }))}
      />
    </div>
  ) : (
    <p className="tw:m-0 tw:px-2.5 tw:py-3 tw:text-muted">{parada && inspetor.isFetching ? "Carregando…" : "Este registro não tem listas ligadas."}</p>
  );

  return (
    <>
      {noDoInspetor && !editando ? createPortal(corpoDoInspetor, noDoInspetor) : null}
      {noDoPainel ? createPortal(corpoDoPainel, noDoPainel) : null}
    </>
  );
}

// A linha vem primeiro; o resumo do cabeçalho só acrescenta o rótulo que ela não tem, e o vazio sai.
function juntarCampos(daLinha: { rotulo: string; valor: string }[], doResumo: { rotulo: string; valor: string }[]) {
  const vistos = new Set(daLinha.map((campo) => campo.rotulo.toLowerCase()));
  return [...daLinha, ...doResumo.filter((campo) => campo.valor.trim() !== "" && !vistos.has(campo.rotulo.toLowerCase()))];
}

const TOM_DO_VALOR: Record<string, string> = {
  sucesso: "tw:text-success",
  perigo: "tw:text-danger",
  atencao: "tw:text-atencao",
  info: "tw:text-accent",
  neutro: "tw:text-muted",
};

/** Uma seção do inspetor (SALDO, CLIENTE): rótulo à esquerda, valor à direita, total em destaque. */
function SecaoDoInspetor({ secao }: { secao: Secao }) {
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

/** Uma tabela do painel (MOVIMENTOS): grade plana, só leitura, número à direita. */
function TabelaDoPainel({ tabela }: { tabela: Tabela }) {
  if (tabela.linhas.length === 0) return <p className="tw:m-0 tw:px-2.5 tw:py-3 tw:text-muted">Nada registrado.</p>;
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
        {tabela.linhas.map((linha, indice) => (
          <tr key={indice} className="tw:hover:bg-hover">
            {tabela.colunas.map((coluna, posicao) => (
              <td
                key={coluna.rotulo}
                className={"tw:border-0 tw:border-r tw:border-b tw:border-solid tw:border-grid-line tw:p-(--fx-celula) tw:last:border-r-0 " + (coluna.numero ? "tw:text-right tw:tabular-nums tw:whitespace-nowrap" : "")}
              >
                {linha[posicao] ?? ""}
              </td>
            ))}
          </tr>
        ))}
      </tbody>
    </table>
  );
}
