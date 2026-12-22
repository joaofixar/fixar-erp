// O crédito troca do cliente na janela livre (docs/adr/0019): no legado, a janela do fin001
// listava os títulos a receber e a pagar de portador de crédito antecipado. Aqui a janela mostra
// o gerado, o utilizado e o saldo, o saldo gravado no cliente (que o Recalcular refaz) e os
// lançamentos, e os títulos em aberto que o Abater saldo baixa; os comandos vêm do servidor
// (backend/prog/fin/creditostroca/Creditos.php e Abatimento.php).
import { useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { Abas } from "../../componentes/Abas";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Carregando } from "../../componentes/Carregando";
import { Grade, type ColunaDaGrade } from "../../componentes/Grade";
import { Janela } from "../../componentes/Janela";
import { Vazio } from "../../componentes/Vazio";
import { cx } from "../../classes";
import { JanelaDoComando } from "../../tela/JanelaDoComando";
import { Comando, GUARDADO, mensagemDe } from "../../tela/contrato";
import type { PropsDaJanelaLivre } from "../registro";

const Lancamento = z.object({
  id: z.string(),
  origem: z.string(),
  movimento: z.string(),
  duplicata: z.string(),
  parcela: z.string(),
  emissao: z.string(),
  vencimento: z.string(),
  baixa: z.string(),
  total: z.string(),
  saldo: z.string(),
  saldoCredito: z.string(),
  portador: z.string(),
  empresa: z.string(),
  observacao: z.string(),
});

const Titulo = z.object({
  id: z.string(),
  duplicata: z.string(),
  documento: z.string(),
  emissao: z.string(),
  vencimento: z.string(),
  portador: z.string(),
  tipo: z.string(),
  total: z.string(),
  recebido: z.string(),
  saldo: z.string(),
});

const COLUNAS_DOS_TITULOS: ColunaDaGrade[] = [
  { id: "duplicata", rotulo: "Duplicata" },
  { id: "documento", rotulo: "Documento", estreita: true },
  { id: "emissao", rotulo: "Emissão", estreita: true },
  { id: "vencimento", rotulo: "Vencimento", estreita: true, vence: true },
  { id: "portador", rotulo: "Portador" },
  { id: "tipo", rotulo: "Tipo", estreita: true },
  { id: "total", rotulo: "Total", alinhar: "direita", estreita: true },
  { id: "recebido", rotulo: "Recebido", alinhar: "direita", estreita: true },
  { id: "saldo", rotulo: "Saldo", alinhar: "direita", estreita: true },
];

const Cliente = z.object({
  id: z.string(),
  nome: z.string(),
  fantasia: z.string(),
  documento: z.string(),
  gerado: z.string(),
  utilizado: z.string(),
  saldo: z.string(),
  saldoNegativo: z.boolean(),
  gravado: z.string(),
  lancamentos: z.array(Lancamento),
  titulos: z.array(Titulo),
  comandos: z.array(Comando),
});

const COLUNAS: ColunaDaGrade[] = [
  {
    id: "movimento",
    rotulo: "Movimento",
    estreita: true,
    tons: { Gerado: "sucesso", Utilizado: "info" },
  },
  { id: "origem", rotulo: "Título", estreita: true },
  { id: "duplicata", rotulo: "Duplicata" },
  { id: "parcela", rotulo: "Parc.", estreita: true },
  { id: "emissao", rotulo: "Emissão", estreita: true },
  { id: "vencimento", rotulo: "Vencimento", estreita: true },
  { id: "baixa", rotulo: "Baixa", estreita: true },
  { id: "total", rotulo: "Valor", alinhar: "direita", estreita: true },
  { id: "saldo", rotulo: "Saldo", alinhar: "direita", estreita: true },
  {
    id: "saldoCredito",
    rotulo: "Saldo crédito",
    alinhar: "direita",
    estreita: true,
  },
  { id: "portador", rotulo: "Portador" },
  { id: "empresa", rotulo: "Empresa", estreita: true },
  { id: "observacao", rotulo: "Observação" },
];

function Numero({
  rotulo,
  valor,
  perigo = false,
}: {
  rotulo: string;
  valor: string;
  perigo?: boolean;
}) {
  return (
    <div className="tw:flex tw:flex-col tw:gap-0.5">
      <span className="tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">
        {rotulo}
      </span>
      <span
        className={cx(
          "tw:font-semibold tw:tabular-nums",
          perigo && "tw:text-danger",
        )}
      >
        {valor}
      </span>
    </div>
  );
}

export default function JanelaDoCreditoTroca({
  fonte,
  chave,
  aoFechar,
}: PropsDaJanelaLivre) {
  const consulta = useQuery({
    queryKey: [fonte.id, "cliente", chave],
    queryFn: () => {
      if (!fonte.consultar)
        throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar("cliente", { id: chave }, Cliente);
    },
  });
  const guardado = useQueryClient();
  const [comando, setComando] = React.useState<Comando | null>(null);
  const cliente = consulta.data;
  function concluido() {
    setComando(null);
    void consulta.refetch();
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
  }
  return (
    <Janela
      aberta
      titulo={cliente ? "Crédito troca · " + cliente.nome : "Crédito troca"}
      largura={1100}
      alta
      aoFechar={aoFechar}
      rodape={
        <>
          {(cliente?.comandos ?? []).map((item) => (
            <Botao
              key={item.nome}
              variante="primario"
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
      ) : cliente ? (
        <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-3">
          <span className="tw:text-muted">
            {[
              cliente.id,
              cliente.fantasia !== cliente.nome ? cliente.fantasia : "",
              cliente.documento,
            ]
              .filter(Boolean)
              .join(" · ")}
          </span>
          <div className="tw:grid tw:grid-cols-4 tw:gap-4 tw:border-0 tw:border-y tw:border-solid tw:border-line tw:py-2">
            <Numero rotulo="Crédito gerado" valor={cliente.gerado} />
            <Numero rotulo="Utilizado" valor={cliente.utilizado} />
            <Numero
              rotulo="Saldo em aberto"
              valor={cliente.saldo}
              perigo={cliente.saldoNegativo}
            />
            <Numero
              rotulo="Saldo gravado (Recalcular refaz)"
              valor={cliente.gravado}
            />
          </div>
          <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
            <Abas
              rotulo="Partes do crédito troca"
              abas={[
                {
                  id: "lancamentos",
                  rotulo: "Lançamentos (" + cliente.lancamentos.length + ")",
                  conteudo: (
                    <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
                      <Grade
                        rotulo="Lançamentos"
                        colunas={COLUNAS}
                        linhas={cliente.lancamentos.map((l) => ({
                          chave: l.id,
                          celulas: [
                            l.movimento,
                            l.origem,
                            l.duplicata,
                            l.parcela,
                            l.emissao,
                            l.vencimento,
                            l.baixa,
                            l.total,
                            l.saldo,
                            l.saldoCredito,
                            l.portador,
                            l.empresa,
                            l.observacao,
                          ],
                        }))}
                        total={cliente.lancamentos.length}
                        vazio={
                          <Vazio titulo="Nenhum lançamento de crédito troca." />
                        }
                      />
                    </div>
                  ),
                },
                {
                  id: "titulos",
                  rotulo: "Títulos em aberto (" + cliente.titulos.length + ")",
                  conteudo: (
                    <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
                      <Grade
                        rotulo="Títulos em aberto"
                        colunas={COLUNAS_DOS_TITULOS}
                        linhas={cliente.titulos.map((t) => ({
                          chave: t.id,
                          celulas: [
                            t.duplicata,
                            t.documento,
                            t.emissao,
                            t.vencimento,
                            t.portador,
                            t.tipo,
                            t.total,
                            t.recebido,
                            t.saldo,
                          ],
                        }))}
                        total={cliente.titulos.length}
                        vazio={
                          <Vazio titulo="Nenhum título a receber em aberto (sem remessa bancária)." />
                        }
                      />
                    </div>
                  ),
                },
              ]}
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
