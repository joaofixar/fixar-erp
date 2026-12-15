// A conta do Caixa e Bancos na janela livre (docs/adr/0019): o fin003 mostrava a conta numa
// grade e os lançamentos noutra, sem saldo do período. Aqui a janela da conta traz o saldo,
// o resumo do período (saldo anterior, entradas, saídas, saldo final) e o extrato com o saldo
// depois de cada lançamento. Lançar, Transferir e Atualizar saldo vêm do servidor
// (backend/prog/fin/caixa/Comandos.php) e abrem na janela do comando.
import { useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Carregando } from "../../componentes/Carregando";
import { Data } from "../../componentes/Data";
import { Grade, type ColunaDaGrade } from "../../componentes/Grade";
import { Janela } from "../../componentes/Janela";
import { Vazio } from "../../componentes/Vazio";
import { cx } from "../../classes";
import { JanelaDoComando } from "../../tela/JanelaDoComando";
import { Comando, GUARDADO, mensagemDe } from "../../tela/contrato";
import type { PropsDaJanelaLivre } from "../registro";

const Conta = z.object({
  id: z.string(),
  nome: z.string(),
  agencia: z.string(),
  numero: z.string(),
  saldo: z.string(),
  saldoDivergente: z.string(),
  de: z.string(),
  ate: z.string(),
  saldoAnterior: z.string(),
  entradas: z.string(),
  saidas: z.string(),
  saldoFinal: z.string(),
  cortado: z.boolean(),
  extrato: z.array(
    z.object({
      id: z.string(),
      data: z.string(),
      descricao: z.string(),
      complemento: z.string(),
      conta: z.string(),
      pessoa: z.string(),
      portador: z.string(),
      origem: z.string(),
      observacao: z.string(),
      conciliado: z.boolean(),
      valor: z.string(),
      saldo: z.string(),
    }),
  ),
  comandos: z.array(Comando),
});

const COLUNAS: ColunaDaGrade[] = [
  { id: "data", rotulo: "Data", estreita: true },
  { id: "descricao", rotulo: "Referente" },
  { id: "conta", rotulo: "Conta do plano" },
  { id: "pessoa", rotulo: "Cliente/fornecedor" },
  { id: "origem", rotulo: "Origem", estreita: true },
  { id: "valor", rotulo: "Valor", alinhar: "direita", estreita: true },
  { id: "saldo", rotulo: "Saldo", alinhar: "direita", estreita: true },
];

function Numero({
  rotulo,
  valor,
  tom,
}: {
  rotulo: string;
  valor: string;
  tom?: "entrada" | "saida";
}) {
  return (
    <div className="tw:flex tw:flex-col tw:gap-0.5">
      <span className="tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">
        {rotulo}
      </span>
      <span
        className={cx(
          "tw:font-semibold tw:tabular-nums",
          tom === "entrada" && "tw:text-success",
          tom === "saida" && "tw:text-danger",
        )}
      >
        {valor}
      </span>
    </div>
  );
}

export default function JanelaDaConta({
  fonte,
  chave,
  aoFechar,
}: PropsDaJanelaLivre) {
  const [periodo, setPeriodo] = React.useState({ de: "", ate: "" });
  const consulta = useQuery({
    queryKey: [fonte.id, "conta", chave, periodo.de, periodo.ate],
    queryFn: () => {
      if (!fonte.consultar)
        throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar(
        "conta",
        { id: chave, de: periodo.de, ate: periodo.ate },
        Conta,
      );
    },
    placeholderData: (anterior) => anterior,
  });
  const guardado = useQueryClient();
  const [comando, setComando] = React.useState<Comando | null>(null);
  const conta = consulta.data;
  function concluido() {
    setComando(null);
    void consulta.refetch();
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
  }
  return (
    <Janela
      aberta
      titulo={conta ? conta.nome : "Conta"}
      largura={1000}
      alta
      aoFechar={aoFechar}
      rodape={
        <>
          {(conta?.comandos ?? []).map((item) => (
            <Botao
              key={item.nome}
              variante={item.nome === "lancar" ? "primario" : "padrao"}
              disabled={!item.permitido.permitido}
              motivo={
                item.permitido.permitido ? undefined : item.permitido.motivo
              }
              onClick={() => setComando(item)}
            >
              {item.rotulo}
            </Botao>
          ))}
          <Botao className="tw:ms-auto" autoFocus onClick={aoFechar}>
            Fechar
          </Botao>
        </>
      }
    >
      {consulta.isPending ? (
        <Carregando area />
      ) : consulta.isError ? (
        <Aviso tom="erro">{mensagemDe(consulta.error)}</Aviso>
      ) : conta ? (
        <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-3">
          <div className="tw:flex tw:flex-wrap tw:items-end tw:gap-6">
            <Numero rotulo="Saldo da conta" valor={conta.saldo} />
            {conta.agencia || conta.numero ? (
              <p className="tw:text-muted">
                {[
                  conta.agencia && "Agência " + conta.agencia,
                  conta.numero && "Conta " + conta.numero,
                ]
                  .filter(Boolean)
                  .join(" · ")}
              </p>
            ) : null}
            <div className="tw:ms-auto tw:flex tw:items-end tw:gap-2">
              <label className="tw:flex tw:flex-col tw:gap-0.5">
                <span className="tw:text-muted">De</span>
                <Data
                  key={"de" + conta.de}
                  valor={conta.de}
                  aoMudar={(de) => de && setPeriodo((p) => ({ ...p, de }))}
                />
              </label>
              <label className="tw:flex tw:flex-col tw:gap-0.5">
                <span className="tw:text-muted">Até</span>
                <Data
                  key={"ate" + conta.ate}
                  valor={conta.ate}
                  aoMudar={(ate) => ate && setPeriodo((p) => ({ ...p, ate }))}
                />
              </label>
            </div>
          </div>
          {conta.saldoDivergente ? (
            <Aviso tom="atencao">
              {"A soma dos lançamentos dá " +
                conta.saldoDivergente +
                ", diferente do saldo guardado. Use Atualizar saldo para acertar."}
            </Aviso>
          ) : null}
          <div className="tw:grid tw:grid-cols-4 tw:gap-4 tw:rounded-md tw:border tw:border-line tw:p-3">
            <Numero rotulo="Saldo anterior" valor={conta.saldoAnterior} />
            <Numero rotulo="Entradas" valor={conta.entradas} tom="entrada" />
            <Numero rotulo="Saídas" valor={conta.saidas} tom="saida" />
            <Numero rotulo="Saldo no fim do período" valor={conta.saldoFinal} />
          </div>
          {conta.cortado ? (
            <Aviso tom="info">
              O período tem lançamentos demais; a lista mostra os mil primeiros.
              Diminua o período.
            </Aviso>
          ) : null}
          <div
            className={cx(
              "tw:flex tw:min-h-0 tw:flex-1 tw:flex-col",
              consulta.isFetching && "tw:opacity-60",
            )}
          >
            <Grade
              rotulo="Extrato da conta"
              colunas={COLUNAS}
              linhas={conta.extrato.map((l) => ({
                chave: l.id,
                celulas: [
                  l.data,
                  l.complemento
                    ? l.descricao + " · " + l.complemento
                    : l.descricao,
                  l.conta,
                  l.pessoa,
                  l.origem,
                  l.valor,
                  l.saldo,
                ],
              }))}
              total={conta.extrato.length}
              vazio={<Vazio titulo="Nenhum lançamento no período." />}
            />
          </div>
        </div>
      ) : null}
      <JanelaDoComando
        fonte={fonte}
        chave={chave}
        comando={comando}
        abaDoArquivo={null}
        aoFechar={() => setComando(null)}
        aoConcluir={concluido}
      />
    </Janela>
  );
}
