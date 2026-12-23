// Conferência cega da expedição. A quantidade esperada fica no servidor: a lista mostra só o
// que foi lido. O servidor é backend/prog/est/conferenciacega.
import * as React from "react";
import * as z from "zod/mini";
import { Aviso, type TomDoAviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Campo, Entrada } from "../../componentes/Campo";
import { Vazio } from "../../componentes/Vazio";
import { mensagemDe } from "../../tela/contrato";
import type { PropsDaTelaLivre } from "../registro";

const Abriu = z.object({
  ok: z.boolean(),
  geral: z.optional(z.string()),
});

const Leu = z.object({
  ok: z.boolean(),
  geral: z.optional(z.string()),
  codigo: z.optional(z.string()),
  descricao: z.optional(z.string()),
  quantidade: z.optional(z.number()),
});

type Leitura = { codigo: string; descricao: string; quantidade: number };

export default function ConferenciaCega({ fonte, hospede }: PropsDaTelaLivre) {
  const consultar = fonte.consultar;
  const comando = fonte.comando;
  const [pedido, setPedido] = React.useState<string | null>(null);
  const [linhas, setLinhas] = React.useState<Leitura[]>([]);
  const [aviso, setAviso] = React.useState<{ tom: TomDoAviso; texto: string } | null>(null);
  const [erroCampo, setErroCampo] = React.useState<string | undefined>();
  const [acao, setAcao] = React.useState<"ler" | "concluir" | "cancelar" | null>(null);
  const ocupado = acao !== null;
  function lidas(): string {
    return JSON.stringify(Object.fromEntries(linhas.map((linha) => [linha.codigo, linha.quantidade])));
  }

  async function ler(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    if (ocupado) return;
    const form = evento.currentTarget;
    const codigo = new FormData(form).get("leitura");
    if (typeof codigo !== "string" || codigo.trim() === "" || !consultar) return;
    setAcao("ler");
    try {
      if (pedido === null) {
        const abriu = await consultar("pedido", { pedido: codigo.trim() }, Abriu);
        if (!abriu.ok) {
          setErroCampo(abriu.geral ?? "ID não encontrado no sistema.");
          return;
        }
        setPedido(codigo.trim());
        setLinhas([]);
        setAviso(null);
        setErroCampo(undefined);
      } else {
        const leu = await consultar("ler", { pedido, codigo: codigo.trim(), lidas: lidas() }, Leu);
        if (!leu.ok || leu.codigo === undefined || leu.quantidade === undefined) {
          setErroCampo(leu.geral ?? "Código de barras não encontrado no sistema!");
          return;
        }
        const nova = { codigo: leu.codigo, descricao: leu.descricao ?? leu.codigo, quantidade: leu.quantidade };
        setLinhas((atuais) => {
          const i = atuais.findIndex((linha) => linha.codigo === nova.codigo);
          if (i < 0) return [...atuais, nova];
          const copia = atuais.slice();
          copia[i] = nova;
          return copia;
        });
        setErroCampo(undefined);
        setAviso(null);
      }
      form.reset();
    } catch (erro) {
      setErroCampo(mensagemDe(erro));
    } finally {
      setAcao(null);
    }
  }

  async function concluir() {
    if (pedido === null || !comando || ocupado) return;
    setAcao("concluir");
    try {
      const fim = await comando("concluir", pedido, { pedido, lidas: lidas() });
      if (fim.ok) {
        setPedido(null);
        setLinhas([]);
        setAviso({ tom: "sucesso", texto: "Conferência concluída." });
        // A ficha do pedido na Expedição nova: o mesmo passo do faturamento do Hardness, no shell.
        if (fim.abrir) hospede?.abrirFicha(fim.abrir.chave, fim.abrir.titulo, fim.abrir.rota);
        return;
      }
      setAviso({ tom: "atencao", texto: fim.geral ?? "Não foi possível finalizar a Conferência." });
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    } finally {
      setAcao(null);
    }
  }

  async function cancelar() {
    if (!comando || ocupado) return;
    setAcao("cancelar");
    try {
      await comando("cancelar", pedido ?? "", { pedido: pedido ?? "" });
      setPedido(null);
      setLinhas([]);
      setAviso(null);
      setErroCampo(undefined);
    } catch (erro) {
      setErroCampo(mensagemDe(erro));
    } finally {
      setAcao(null);
    }
  }

  return (
    <div data-fx-react="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper" aria-busy={ocupado}>
      <form className="tw:flex tw:items-end tw:gap-2 tw:border-b tw:border-line tw:bg-header tw:px-3 tw:py-2" onSubmit={ler}>
        <p className="tw:pb-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">Leitura</p>
        <Campo rotulo={pedido === null ? "Pedido" : "Código"} nome="leitura" erro={erroCampo} aoLado rotuloJunto className="tw:min-w-0 tw:flex-1">
          <Entrada
            key={pedido ?? ""}
            name="leitura"
            autoFocus
            autoComplete="off"
            placeholder={pedido === null ? "Leia o pedido para iniciar." : "Leia um código de barras..."}
          />
        </Campo>
        <Botao type="submit" variante={pedido === null ? "primario" : "padrao"} disabled={ocupado} motivo={ocupado ? "Aguarde a leitura." : undefined}>
          {acao === "ler" ? "Lendo…" : "Ler"}
        </Botao>
      </form>
      {aviso && (
        <div className="tw:px-3 tw:pt-2">
          <Aviso tom={aviso.tom}>{aviso.texto}</Aviso>
        </div>
      )}
      {linhas.length === 0 ? (
        <Vazio titulo={pedido === null ? "Nenhum pedido" : "Nenhuma leitura"} texto={pedido === null ? "Leia o pedido para iniciar a conferência." : "Leia um código de barras. A lista mostra só o que foi lido."} />
      ) : (
        <div className="tw:min-h-0 tw:flex-1 tw:overflow-auto">
          <table className="tw:w-full tw:border-collapse">
            <thead>
              <tr className="tw:border-b tw:border-line tw:bg-header tw:text-left">
                <th className="tw:px-2 tw:py-1 tw:font-medium">Código</th>
                <th className="tw:px-2 tw:py-1 tw:font-medium">Descrição</th>
                <th className="tw:px-2 tw:py-1 tw:text-right tw:font-medium">Lido</th>
              </tr>
            </thead>
            <tbody>
              {linhas.map((linha) => (
                <tr key={linha.codigo} className="tw:border-b tw:border-line">
                  <td className="tw:px-2 tw:py-1 tw:tabular-nums">{linha.codigo}</td>
                  <td className="tw:px-2 tw:py-1">{linha.descricao}</td>
                  <td className="tw:px-2 tw:py-1 tw:text-right tw:tabular-nums">{linha.quantidade}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
      <div className="tw:mt-auto tw:flex tw:justify-end tw:gap-2 tw:border-t tw:border-line tw:px-3 tw:py-2">
        <Botao
          type="button"
          disabled={ocupado || pedido === null}
          motivo={pedido === null ? "Leia o pedido para iniciar." : ocupado ? "Aguarde a leitura." : undefined}
          onClick={cancelar}
        >
          {acao === "cancelar" ? "Cancelando…" : "Cancelar"}
        </Botao>
        <Botao
          type="button"
          variante={pedido === null ? "padrao" : "primario"}
          disabled={ocupado || pedido === null}
          motivo={pedido === null ? "Leia o pedido para iniciar." : ocupado ? "Aguarde a leitura." : undefined}
          onClick={concluir}
        >
          {acao === "concluir" ? "Concluindo…" : "Concluir"}
        </Botao>
      </div>
    </div>
  );
}
