// Auditoria: quem mudou o quê na base (T162). Tela livre que toma o lugar da etc007 do legado:
// a lista da geral (grid.php:118-182) com os filtros dela, e o detalhe da linha escolhida
// (outro.php:8-141) ao lado, com os campos de / para. O servidor é backend/prog/etc/auditoria.
import { keepPreviousData, useQuery } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Campo, Entrada } from "../../componentes/Campo";
import { Data } from "../../componentes/Data";
import { Escolha } from "../../componentes/Escolha";
import { Grade, type ColunaDaGrade } from "../../componentes/Grade";
import { Paginacao } from "../../componentes/Paginacao";
import { Vazio } from "../../componentes/Vazio";
import { mensagemDe } from "../../tela/contrato";
import type { PropsDaTelaLivre } from "../registro";

const Linha = z.object({
  id: z.string(),
  acao: z.string(),
  quem: z.string(),
  login: z.string(),
  tabela: z.string(),
  registro: z.string(),
  quando: z.string(),
  ip: z.string(),
  detalhe: z.boolean(),
});

const Registros = z.object({ linhas: z.array(Linha), total: z.number(), pagina: z.number(), porPagina: z.number() });

const Detalhe = z.object({
  id: z.string(),
  acao: z.string(),
  quem: z.string(),
  login: z.string(),
  tabela: z.string(),
  registro: z.string(),
  quando: z.string(),
  ip: z.string(),
  // de só na alteração; na inclusão e na exclusão do legado há um valor só.
  campos: z.array(z.object({ campo: z.string(), de: z.optional(z.string()), para: z.string(), longo: z.boolean() })),
});
type Detalhe = z.infer<typeof Detalhe>;

const COLUNAS: ColunaDaGrade[] = [
  { id: "quando", rotulo: "Data/hora", estreita: true },
  { id: "acao", rotulo: "Ação", estreita: true },
  { id: "quem", rotulo: "Quem" },
  { id: "tabela", rotulo: "Tabela", estreita: true },
  { id: "registro", rotulo: "Registro", alinhar: "direita", estreita: true },
  { id: "ip", rotulo: "IP", estreita: true },
];

const ACOES = [
  { valor: "I", rotulo: "Inclusão" },
  { valor: "U", rotulo: "Alteração" },
  { valor: "D", rotulo: "Exclusão" },
];

const FILTROS = [
  { id: "tabela", rotulo: "Tabela", largura: "tw:w-28" },
  { id: "registro", rotulo: "Registro", largura: "tw:w-28", numero: true },
  { id: "quem", rotulo: "Login ou nome", largura: "tw:w-52" },
];

function Valor({ texto, longo }: { texto: string; longo: boolean }) {
  // Valor longo fica fechado, como no legado (outro.php:92), mas a pessoa pode abrir.
  if (longo) {
    return (
      <details>
        <summary className="tw:cursor-pointer tw:text-muted">{texto.length + " caracteres"}</summary>
        <span className="tw:break-all">{texto}</span>
      </details>
    );
  }
  return <span className="tw:break-all">{texto}</span>;
}

function PainelDoDetalhe({ detalhe }: { detalhe: Detalhe }) {
  const comDe = detalhe.campos.some((campo) => campo.de !== undefined);
  return (
    <div data-fx-detalhe={detalhe.id} className="tw:flex tw:flex-col tw:gap-2">
      <h2 className="tw:font-semibold">{detalhe.acao + " em " + detalhe.tabela + " " + detalhe.registro}</h2>
      <dl className="tw:grid tw:grid-cols-[auto_1fr] tw:gap-x-3 tw:gap-y-0.5">
        <dt className="tw:text-muted">Quem</dt>
        <dd>{detalhe.quem ? detalhe.quem + " (" + detalhe.login + ")" : "—"}</dd>
        <dt className="tw:text-muted">Quando</dt>
        <dd className="tw:tabular-nums">{detalhe.quando}</dd>
        {detalhe.ip && (
          <>
            <dt className="tw:text-muted">IP</dt>
            <dd className="tw:tabular-nums">{detalhe.ip}</dd>
          </>
        )}
      </dl>
      {detalhe.campos.length === 0 ? (
        <p className="tw:text-muted">Sem campos registrados.</p>
      ) : (
        <table className="tw:w-full tw:border-collapse">
          <thead>
            <tr className="tw:border-b tw:border-line tw:text-left">
              <th className="tw:py-1 tw:pr-2 tw:font-medium">Campo</th>
              {comDe && <th className="tw:py-1 tw:pr-2 tw:font-medium">De</th>}
              <th className="tw:py-1 tw:font-medium">{comDe ? "Para" : "Valor"}</th>
            </tr>
          </thead>
          <tbody>
            {detalhe.campos.map((campo) => (
              <tr key={campo.campo} className="tw:border-b tw:border-line tw:align-top">
                <th scope="row" className="tw:py-1 tw:pr-2 tw:text-left tw:font-normal">
                  {campo.campo}
                </th>
                {comDe && (
                  <td className="tw:py-1 tw:pr-2">
                    <Valor texto={campo.de ?? ""} longo={campo.longo} />
                  </td>
                )}
                <td className="tw:py-1">
                  <Valor texto={campo.para} longo={campo.longo} />
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </div>
  );
}

export default function Auditoria({ fonte }: PropsDaTelaLivre) {
  const [filtro, setFiltro] = React.useState<Record<string, string>>({});
  const [pagina, setPagina] = React.useState(1);
  const [limpezas, setLimpezas] = React.useState(0);
  const [escolhida, setEscolhida] = React.useState<string | null>(null);
  const consultar = fonte.consultar;

  const registros = useQuery({
    queryKey: [fonte.id, "registros", filtro, pagina],
    queryFn: () => {
      if (!consultar) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("registros", { ...filtro, pagina: String(pagina) }, Registros);
    },
    placeholderData: keepPreviousData,
  });
  const detalhe = useQuery({
    queryKey: [fonte.id, "registro", escolhida],
    queryFn: () => {
      if (!consultar || escolhida === null) throw new Error("A tela não sabe consultar o servidor.");
      return consultar("registro", { id: escolhida }, Detalhe);
    },
    enabled: escolhida !== null,
  });

  function filtrar(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    const valores: Record<string, string> = {};
    for (const [nome, valor] of new FormData(evento.currentTarget)) {
      if (typeof valor === "string" && valor.trim() !== "") valores[nome] = valor.trim();
    }
    setFiltro(valores);
    setPagina(1);
    setEscolhida(null);
  }

  function limpar() {
    setFiltro({});
    setPagina(1);
    setEscolhida(null);
    setLimpezas((quantas) => quantas + 1);
  }

  const lista = registros.data;
  const filtrado = Object.keys(filtro).length > 0;

  return (
    <div data-fx-react="" data-fx-auditoria="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:gap-2 tw:bg-paper tw:p-3">
      <form
        key={limpezas}
        onSubmit={filtrar}
        aria-label="Filtro"
        className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-end tw:gap-x-3 tw:gap-y-2 tw:rounded-lg tw:border tw:border-line tw:bg-header tw:px-2.5 tw:py-2"
      >
        {FILTROS.map((campo) => (
          <Campo key={campo.id} nome={campo.id} rotulo={campo.rotulo} className={campo.largura}>
            <Entrada name={campo.id} defaultValue={filtro[campo.id] ?? ""} numero={campo.numero} />
          </Campo>
        ))}
        <Campo nome="acao" rotulo="Ação" className="tw:w-36">
          <Escolha name="acao" opcoes={ACOES} defaultValue={filtro["acao"] ?? ""} placeholder="Todas" />
        </Campo>
        <Campo nome="de" rotulo="De" className="tw:w-36">
          {/* O calendário grava a data no input escondido; o envio lê o formulário. */}
          <Data valor={filtro["de"] ?? ""} aoMudar={() => undefined} />
        </Campo>
        <Campo nome="ate" rotulo="Até" className="tw:w-36">
          <Data valor={filtro["ate"] ?? ""} aoMudar={() => undefined} />
        </Campo>
        <div className="tw:ml-auto tw:flex tw:items-center tw:gap-1.5">
          <Botao type="submit">Filtrar</Botao>
          <Botao onClick={limpar} disabled={!filtrado} motivo="Nenhum filtro aplicado.">
            Limpar
          </Botao>
        </div>
      </form>

      {registros.error && <Aviso tom="erro">{mensagemDe(registros.error)}</Aviso>}

      <div className="tw:flex tw:min-h-0 tw:flex-1 tw:gap-3">
        <div className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col tw:gap-2">
          <Grade
            rotulo="Registros de auditoria"
            colunas={COLUNAS}
            linhas={(lista?.linhas ?? []).map((linha) => ({
              chave: linha.id,
              celulas: [linha.quando, linha.acao, linha.quem || linha.login, linha.tabela, linha.registro, linha.ip],
            }))}
            total={lista?.total}
            primeira={lista ? (lista.pagina - 1) * lista.porPagina : 0}
            ocupada={registros.isFetching}
            aoAbrir={(linha) => setEscolhida(linha.chave)}
            vazio={
              registros.isPending ? null : filtrado ? (
                <Vazio titulo="Nenhum registro com este filtro" texto="Mude o filtro ou limpe para ver todos.">
                  <Botao onClick={limpar}>Limpar filtro</Botao>
                </Vazio>
              ) : (
                <Vazio titulo="Nenhum registro de auditoria" />
              )
            }
          />
          {lista && (
            <div className="tw:flex tw:min-h-(--fx-campo) tw:shrink-0 tw:items-center tw:justify-between tw:gap-3">
              <span role="status" className="tw:tabular-nums tw:text-muted">
                {lista.total === 1 ? "1 registro" : lista.total.toLocaleString("pt-BR") + " registros"}
              </span>
              {lista.total > lista.porPagina && (
                <Paginacao total={lista.total} porPagina={lista.porPagina} pagina={pagina} aoMudar={setPagina} />
              )}
            </div>
          )}
        </div>
        <section
          aria-label="Detalhe do registro"
          className="tw:w-96 tw:shrink-0 tw:overflow-auto tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:p-3"
        >
          {escolhida === null ? (
            <p className="tw:text-muted">Abra uma linha (Enter ou clique) para ver o que mudou.</p>
          ) : detalhe.error ? (
            <Aviso tom="erro">{mensagemDe(detalhe.error)}</Aviso>
          ) : detalhe.data ? (
            <PainelDoDetalhe detalhe={detalhe.data} />
          ) : (
            <p role="status" className="tw:text-muted">
              Carregando…
            </p>
          )}
        </section>
      </div>
    </div>
  );
}
