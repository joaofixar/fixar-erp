// O limite de crédito do cliente na janela livre (docs/adr/0019): a aba Clientes do fin007
// era uma grade editável com o limite numa célula. Aqui a janela mostra o limite contra o que
// está em aberto (saldo do limite em vermelho quando estoura), os títulos abertos e as
// observações; Alterar limite vem do servidor (backend/prog/fin/limites/Limites.php).
import { useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Carregando } from "../../componentes/Carregando";
import {
  EtiquetaDeStatus,
  Grade,
  type ColunaDaGrade,
} from "../../componentes/Grade";
import { Janela } from "../../componentes/Janela";
import { Vazio } from "../../componentes/Vazio";
import { cx } from "../../classes";
import { JanelaDoComando } from "../../tela/JanelaDoComando";
import { Comando, GUARDADO, mensagemDe } from "../../tela/contrato";
import type { PropsDaJanelaLivre } from "../registro";

const Cliente = z.object({
  id: z.string(),
  nome: z.string(),
  fantasia: z.string(),
  cnpj: z.string(),
  liberado: z.boolean(),
  limite: z.string(),
  aberto: z.string(),
  vencido: z.string(),
  saldo: z.string(),
  saldoNegativo: z.boolean(),
  observacaoComercial: z.string(),
  observacaoAdministracao: z.string(),
  titulos: z.array(
    z.object({
      id: z.string(),
      duplicata: z.string(),
      vencimento: z.string(),
      vencido: z.boolean(),
      saldo: z.string(),
    }),
  ),
  comandos: z.array(Comando),
});

const COLUNAS: ColunaDaGrade[] = [
  { id: "duplicata", rotulo: "Duplicata" },
  { id: "vencimento", rotulo: "Vencimento", estreita: true, vence: true },
  { id: "saldo", rotulo: "Saldo", alinhar: "direita", estreita: true },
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

function Observacao({ titulo, texto }: { titulo: string; texto: string }) {
  return (
    <section aria-label={titulo} className="tw:flex tw:flex-col tw:gap-1">
      <h3 className="tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
        {titulo}
      </h3>
      <p className={cx("tw:whitespace-pre-line", !texto && "tw:text-muted")}>
        {texto || "—"}
      </p>
    </section>
  );
}

export default function JanelaDoLimite({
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
      titulo={cliente ? cliente.nome : "Limite de crédito"}
      largura={760}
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
          <div className="tw:flex tw:items-center tw:gap-2">
            <EtiquetaDeStatus tom={cliente.liberado ? "sucesso" : "perigo"}>
              {cliente.liberado ? "Crédito liberado" : "Crédito bloqueado"}
            </EtiquetaDeStatus>
            <span className="tw:text-muted">
              {[
                cliente.fantasia !== cliente.nome ? cliente.fantasia : "",
                cliente.cnpj,
              ]
                .filter(Boolean)
                .join(" · ")}
            </span>
          </div>
          <div className="tw:grid tw:grid-cols-4 tw:gap-4 tw:rounded-md tw:border tw:border-line tw:p-3">
            <Numero rotulo="Limite" valor={cliente.limite} />
            <Numero rotulo="Em aberto" valor={cliente.aberto} />
            <Numero
              rotulo="Vencido"
              valor={cliente.vencido}
              perigo={cliente.vencido !== "0,00"}
            />
            <Numero
              rotulo="Saldo do limite"
              valor={cliente.saldo}
              perigo={cliente.saldoNegativo}
            />
          </div>
          <div className="tw:grid tw:min-h-0 tw:flex-1 tw:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] tw:gap-4">
            <div className="tw:flex tw:min-h-0 tw:flex-col tw:gap-1.5">
              <h3 className="tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
                {"Títulos em aberto (" + cliente.titulos.length + ")"}
              </h3>
              <Grade
                rotulo="Títulos em aberto"
                colunas={COLUNAS}
                linhas={cliente.titulos.map((t) => ({
                  chave: t.id,
                  celulas: [t.duplicata, t.vencimento, t.saldo],
                }))}
                total={cliente.titulos.length}
                vazio={<Vazio titulo="Nenhum título em aberto." />}
              />
            </div>
            <div className="tw:flex tw:flex-col tw:gap-4 tw:overflow-auto">
              <Observacao
                titulo="Observação financeira (comercial)"
                texto={cliente.observacaoComercial}
              />
              <Observacao
                titulo="Observação financeira (administração)"
                texto={cliente.observacaoAdministracao}
              />
            </div>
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
