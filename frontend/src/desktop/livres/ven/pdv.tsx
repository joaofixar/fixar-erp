// PDV: a venda NFC-e do caixa. Abre ou retoma a venda do usuário, passa o item pelo teclado
// e mostra os totais. O servidor é backend/prog/ven/pdv.
import * as React from "react";
import * as z from "zod/mini";
import { ATALHOS } from "../../atalhos";
import { Aviso, type TomDoAviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Campo, Entrada } from "../../componentes/Campo";
import { Procura } from "../../componentes/Procura";
import { Vazio } from "../../componentes/Vazio";
import { mascaraDeValor } from "../../mascaras";
import { mensagemDe } from "../../tela/contrato";
import type { PropsDaTelaLivre } from "../registro";

const Item = z.object({
  id: z.string(),
  produto: z.string(),
  codigo: z.string(),
  descricao: z.string(),
  quantidade: z.string(),
  preco: z.string(),
  total: z.string(),
});

const Venda = z.object({
  ok: z.boolean(),
  geral: z.optional(z.string()),
  id: z.optional(z.string()),
  cliente: z.optional(z.string()),
  nome: z.optional(z.string()),
  itens: z.optional(z.array(Item)),
  totais: z.optional(z.object({ produtos: z.string(), total: z.string() })),
});

const Produtos = z.object({
  opcoes: z.array(
    z.object({
      valor: z.string(),
      rotulo: z.string(),
      unidade: z.optional(z.string()),
      preco: z.optional(z.string()),
      estoque: z.optional(z.string()),
      semEstoque: z.optional(z.string()),
    }),
  ),
});

type Venda = z.infer<typeof Venda>;

function dinheiro(valor: string): string {
  const n = Number(valor);
  return Number.isFinite(n) ? n.toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : valor;
}

const QUANTIDADE = mascaraDeValor(2);
const PRECO = mascaraDeValor(2);

function daLinha(campo: HTMLInputElement, nome: "quantidade" | "preco", reserva: string): string {
  const irmao = campo.closest("tr")?.querySelector<HTMLInputElement>(`[data-pdv="${nome}"]`);
  return irmao?.value ?? reserva;
}

export default function Pdv({ fonte, tomarFoco = true }: PropsDaTelaLivre) {
  const consultar = fonte.consultar;
  const comando = fonte.comando;
  const raiz = React.useRef<HTMLDivElement>(null);
  const [venda, setVenda] = React.useState<Venda | null>(null);
  const [aviso, setAviso] = React.useState<{ tom: TomDoAviso; texto: string } | null>(null);
  const [erros, setErros] = React.useState<{ produto?: string; quantidade?: string; preco?: string }>({});
  const [produto, setProduto] = React.useState("");
  const [quantidade, setQuantidade] = React.useState("1");
  const [preco, setPreco] = React.useState("");
  const [acao, setAcao] = React.useState<"abrir" | "item" | null>(null);
  const ocupado = acao !== null;

  const ler = React.useCallback(async () => {
    if (!consultar) return;
    const atual = await consultar("venda", {}, Venda);
    if (!atual.ok) {
      setVenda(null);
      setAviso({ tom: "atencao", texto: atual.geral ?? "Não há venda aberta." });
      return;
    }
    setVenda(atual);
    setAviso(null);
  }, [consultar]);

  React.useEffect(() => {
    let vivo = true;
    (async () => {
      if (!comando) return;
      setAcao("abrir");
      try {
        const abriu = await comando("abrir", "");
        if (!vivo) return;
        if (!abriu.ok) {
          setAviso({ tom: "atencao", texto: abriu.geral ?? "Não foi possível abrir a venda." });
          return;
        }
        await ler();
      } catch (erro) {
        if (vivo) setAviso({ tom: "erro", texto: mensagemDe(erro) });
      } finally {
        if (vivo) setAcao(null);
      }
    })();
    return () => {
      vivo = false;
    };
  }, [comando, ler]);

  React.useEffect(() => {
    if (!tomarFoco || !venda?.ok) return;
    raiz.current?.querySelector("input")?.focus();
  }, [tomarFoco, venda?.ok]);

  async function buscar(texto: string) {
    if (!consultar || texto.trim() === "") return [];
    try {
      const r = await consultar("produtos", { q: texto }, Produtos);
      return r.opcoes.map((o) => ({
        valor: o.valor,
        rotulo: o.rotulo,
        extras: [
          { texto: o.unidade ?? "" },
          { texto: o.estoque ?? "", perigo: o.semEstoque === "S" },
          { texto: o.preco ? dinheiro(o.preco) : "" },
        ],
        dados: { preco: o.preco ?? "", unidade: o.unidade ?? "" },
      }));
    } catch {
      return [];
    }
  }

  async function gravarItem(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    if (!comando || ocupado) return;
    const proximos: { produto?: string; quantidade?: string; preco?: string } = {};
    if (produto === "") proximos.produto = "Escolha o produto.";
    if (!(Number(quantidade.replace(",", ".")) > 0)) proximos.quantidade = "Informe a quantidade";
    if (!(Number(preco.replace(",", ".")) > 0)) proximos.preco = "Item sem preço";
    if (proximos.produto || proximos.quantidade || proximos.preco) {
      setErros(proximos);
      return;
    }
    setErros({});
    setAcao("item");
    try {
      const gravou = await comando("item", venda?.id ?? "", { acao: "incluir", produto, quantidade, preco });
      if (!gravou.ok) {
        const geral = gravou.geral ?? "Não foi possível gravar o item.";
        if (geral === "Informe a quantidade") setErros({ quantidade: geral });
        else if (geral === "Item sem preço") setErros({ preco: geral });
        else if (geral === "Produto não encontrado." || geral === "Escolha o produto.") setErros({ produto: geral });
        else setAviso({ tom: "atencao", texto: geral });
        return;
      }
      setProduto("");
      setQuantidade("1");
      setPreco("");
      await ler();
      raiz.current?.querySelector("input")?.focus();
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    } finally {
      setAcao(null);
    }
  }

  async function alterar(id: string, qtde: string, valor: string) {
    if (!comando || ocupado) return;
    setAcao("item");
    try {
      const gravou = await comando("item", venda?.id ?? "", { acao: "alterar", item: id, quantidade: qtde, preco: valor });
      if (!gravou.ok) {
        setAviso({ tom: "atencao", texto: gravou.geral ?? "Não foi possível gravar o item." });
        return;
      }
      await ler();
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    } finally {
      setAcao(null);
    }
  }

  async function excluir(id: string) {
    if (!comando || ocupado) return;
    setAcao("item");
    try {
      const gravou = await comando("item", venda?.id ?? "", { acao: "excluir", item: id });
      if (!gravou.ok) {
        setAviso({ tom: "atencao", texto: gravou.geral ?? "Não foi possível gravar o item." });
        return;
      }
      await ler();
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    } finally {
      setAcao(null);
    }
  }

  const itens = venda?.itens ?? [];

  return (
    <div ref={raiz} data-fx-react="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper" aria-busy={ocupado}>
      <div className="tw:flex tw:items-end tw:gap-3 tw:border-b tw:border-line tw:bg-header tw:px-3 tw:py-2">
        <p className="tw:pb-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">Venda</p>
        <p className="tw:min-w-0 tw:flex-1 tw:truncate tw:pb-1.5 tw:text-cromado">
          {venda?.id ? (
            <>
              <span className="tw:font-mono">NFC-e {venda.id}</span>
              {venda.nome ? " · " + venda.nome : ""}
            </>
          ) : (
            "Abrindo…"
          )}
        </p>
      </div>
      {aviso && (
        <div className="tw:px-3 tw:pt-2">
          <Aviso tom={aviso.tom}>{aviso.texto}</Aviso>
        </div>
      )}
      <form className="tw:flex tw:flex-wrap tw:items-end tw:gap-2 tw:border-b tw:border-line tw:px-3 tw:py-2" onSubmit={gravarItem}>
        <Campo rotulo="Produto" nome="produto" erro={erros.produto} aoLado rotuloJunto className="tw:min-w-0 tw:flex-1">
          <Procura
            opcoes={[]}
            aoBuscar={buscar}
            aoMudar={(valor, _rotulo, opcao) => {
              setProduto(valor);
              if (opcao?.dados?.preco) setPreco(opcao.dados.preco);
            }}
            placeholder="Código, barras ou descrição"
            disabled={ocupado || !venda?.ok}
          />
        </Campo>
        <Campo rotulo="Qtde" nome="quantidade" erro={erros.quantidade} aoLado rotuloJunto className="tw:w-24">
          <Entrada
            name="quantidade"
            value={quantidade}
            onChange={(e) => setQuantidade(e.target.value)}
            numero
            formato={QUANTIDADE}
            autoComplete="off"
            disabled={ocupado || !venda?.ok}
          />
        </Campo>
        <Campo rotulo="Preço" nome="preco" erro={erros.preco} aoLado rotuloJunto className="tw:w-28">
          <Entrada
            name="preco"
            value={preco}
            onChange={(e) => setPreco(e.target.value)}
            numero
            formato={PRECO}
            autoComplete="off"
            disabled={ocupado || !venda?.ok}
          />
        </Campo>
        <Botao type="submit" variante="primario" atalho={ATALHOS.incluir} disabled={ocupado || !venda?.ok} motivo={!venda?.ok ? "Abra a venda para passar o item." : ocupado ? "Aguarde." : undefined}>
          {acao === "item" ? "Gravando…" : "Incluir"}
        </Botao>
      </form>
      {itens.length === 0 ? (
        <Vazio titulo="Nenhum item" texto="Passe o produto, a quantidade e o preço." />
      ) : (
        <div className="tw:min-h-0 tw:flex-1 tw:overflow-auto">
          <table className="tw:w-full tw:border-collapse">
            <thead>
              <tr className="tw:border-b tw:border-line tw:bg-header tw:text-left">
                <th className="tw:px-2 tw:py-1.5 tw:font-medium">Código</th>
                <th className="tw:px-2 tw:py-1.5 tw:font-medium">Descrição</th>
                <th className="tw:px-2 tw:py-1.5 tw:text-right tw:font-medium">Qtde</th>
                <th className="tw:px-2 tw:py-1.5 tw:text-right tw:font-medium">Preço</th>
                <th className="tw:px-2 tw:py-1.5 tw:text-right tw:font-medium">Total</th>
                <th className="tw:px-2 tw:py-1.5 tw:font-medium"></th>
              </tr>
            </thead>
            <tbody>
              {itens.map((linha) => (
                <tr key={linha.id} className="tw:border-b tw:border-line">
                  <td className="tw:px-2 tw:py-1.5 tw:tabular-nums">{linha.codigo}</td>
                  <td className="tw:px-2 tw:py-1.5">{linha.descricao}</td>
                  <td className="tw:px-2 tw:py-1.5 tw:text-right">
                    <Entrada
                      aria-label={"Quantidade de " + linha.codigo}
                      data-pdv="quantidade"
                      defaultValue={linha.quantidade}
                      numero
                      formato={QUANTIDADE}
                      className="tw:w-20"
                      disabled={ocupado}
                      onBlur={(e) => {
                        const qtde = e.target.value;
                        const valor = daLinha(e.currentTarget, "preco", linha.preco);
                        if (qtde !== linha.quantidade || valor !== linha.preco) void alterar(linha.id, qtde, valor);
                      }}
                    />
                  </td>
                  <td className="tw:px-2 tw:py-1.5 tw:text-right">
                    <Entrada
                      aria-label={"Preço de " + linha.codigo}
                      data-pdv="preco"
                      defaultValue={linha.preco}
                      numero
                      formato={PRECO}
                      className="tw:w-24"
                      disabled={ocupado}
                      onBlur={(e) => {
                        const valor = e.target.value;
                        const qtde = daLinha(e.currentTarget, "quantidade", linha.quantidade);
                        if (qtde !== linha.quantidade || valor !== linha.preco) void alterar(linha.id, qtde, valor);
                      }}
                    />
                  </td>
                  <td className="tw:px-2 tw:py-1.5 tw:text-right tw:tabular-nums">{dinheiro(linha.total)}</td>
                  <td className="tw:px-2 tw:py-1.5 tw:text-right">
                    <Botao type="button" variante="perigo" disabled={ocupado} motivo={ocupado ? "Aguarde." : undefined} onClick={() => void excluir(linha.id)}>
                      Excluir
                    </Botao>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
      <div className="tw:mt-auto tw:flex tw:justify-end tw:gap-6 tw:border-t tw:border-line tw:px-3 tw:py-2">
        <p className="tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Produtos</p>
        <p className="tw:tabular-nums">{dinheiro(venda?.totais?.produtos ?? "0")}</p>
        <p className="tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Total</p>
        <p className="tw:tabular-nums tw:font-semibold">{dinheiro(venda?.totais?.total ?? "0")}</p>
      </div>
    </div>
  );
}
