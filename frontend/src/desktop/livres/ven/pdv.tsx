// PDV: a venda NFC-e do caixa. Abre ou retoma a venda do usuário, passa o item pelo teclado,
// informa CPF ou CNPJ, aplica desconto, troca o vendedor e cancela a venda ainda aberta.
// O servidor é backend/prog/ven/pdv.
import * as React from "react";
import * as z from "zod/mini";
import { ATALHOS } from "../../atalhos";
import { Abas } from "../../componentes/Abas";
import { Aviso, type TomDoAviso } from "../../componentes/Aviso";
import { Barra } from "../../componentes/Barra";
import { Botao, NaBarraDeComandos } from "../../componentes/Botao";
import { Campo, Entrada } from "../../componentes/Campo";
import { Escolha } from "../../componentes/Escolha";
import { Janela } from "../../componentes/Janela";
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
  documento: z.optional(z.string()),
  vendedor: z.optional(z.string()),
  desconto: z.optional(z.string()),
  permiteCnpj: z.optional(z.string()),
  itens: z.optional(z.array(Item)),
  totais: z.optional(
    z.object({
      produtos: z.string(),
      semDesconto: z.optional(z.string()),
      desconto: z.optional(z.string()),
      total: z.string(),
    }),
  ),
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

const Vendedores = z.object({
  opcoes: z.array(z.object({ valor: z.string(), rotulo: z.string() })),
});

type Venda = z.infer<typeof Venda>;
type JanelaPdv = "documento" | "desconto" | "autorizar" | "vendedor" | "cancelar" | null;

function dinheiro(valor: string): string {
  const n = Number(valor);
  return Number.isFinite(n) ? n.toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : valor;
}

function numero(valor: string): number {
  const n = Number(valor.replace(/\./g, "").replace(",", "."));
  return Number.isFinite(n) ? n : 0;
}

const QUANTIDADE = mascaraDeValor(2);
const PRECO = mascaraDeValor(2);
const CANCELAR =
  "Deseja excluir a Nota Fiscal? Este processo irá excluir a nota fiscal e seus itens, assim como os títulos a receber, boletos e lançamentos no caixas e bancos referentes a esta nota.";

function daLinha(campo: HTMLInputElement, nome: "quantidade" | "preco", reserva: string): string {
  const irmao = campo.closest("tr")?.querySelector<HTMLInputElement>(`[data-pdv="${nome}"]`);
  return irmao?.value ?? reserva;
}

function percentualDoDesconto(venda: Venda | null, valor: string): string {
  const produtos = Number(venda?.totais?.produtos ?? 0);
  const sem = Number(venda?.totais?.semDesconto ?? produtos);
  const desconto = numero(valor);
  if (!(produtos > 0) || !(desconto > 0)) return "0,00";
  let pct = (desconto / produtos) * 100;
  if (sem > 0) pct += ((sem - produtos) / sem) * 100;
  return pct.toLocaleString("pt-BR", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

export default function Pdv({ fonte, tomarFoco = true }: PropsDaTelaLivre) {
  const consultar = fonte.consultar;
  const comando = fonte.comando;
  const raiz = React.useRef<HTMLDivElement>(null);
  const [venda, setVenda] = React.useState<Venda | null>(null);
  const [aviso, setAviso] = React.useState<{ tom: TomDoAviso; texto: string } | null>(null);
  const [erros, setErros] = React.useState<{ produto?: string; quantidade?: string; preco?: string; documento?: string; desconto?: string; vendedor?: string; login?: string }>({});
  const [produto, setProduto] = React.useState("");
  const [quantidade, setQuantidade] = React.useState("1");
  const [preco, setPreco] = React.useState("");
  const [acao, setAcao] = React.useState<string | null>(null);
  const [janela, setJanela] = React.useState<JanelaPdv>(null);
  const [abaDoc, setAbaDoc] = React.useState("cpf");
  const [documento, setDocumento] = React.useState("");
  const [desconto, setDesconto] = React.useState("");
  const [percentual, setPercentual] = React.useState("");
  const [login, setLogin] = React.useState("");
  const [senha, setSenha] = React.useState("");
  const [vendedor, setVendedor] = React.useState("");
  const [vendedores, setVendedores] = React.useState<{ valor: string; rotulo: string }[]>([]);
  const ocupado = acao !== null;
  const aberta = Boolean(venda?.ok);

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

  const abrir = React.useCallback(async () => {
    if (!comando) return;
    setAcao("abrir");
    try {
      const abriu = await comando("abrir", "");
      if (!abriu.ok) {
        setAviso({ tom: "atencao", texto: abriu.geral ?? "Não foi possível abrir a venda." });
        return;
      }
      await ler();
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    } finally {
      setAcao(null);
    }
  }, [comando, ler]);

  React.useEffect(() => {
    void abrir();
  }, [abrir]);

  React.useEffect(() => {
    if (!tomarFoco || !venda?.ok || janela) return;
    raiz.current?.querySelector("input")?.focus();
  }, [tomarFoco, venda?.ok, janela]);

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

  async function gravarDocumento(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    if (!comando || ocupado) return;
    if (documento.trim() === "") {
      setErros({ documento: abaDoc === "cnpj" ? "Informe o CNPJ." : "Informe o CPF." });
      return;
    }
    setAcao("documento");
    try {
      const gravou = await comando("documento", venda?.id ?? "", { documento });
      if (!gravou.ok) {
        setErros({ documento: gravou.geral ?? "Não foi possível gravar o documento." });
        return;
      }
      setJanela(null);
      await ler();
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    } finally {
      setAcao(null);
    }
  }

  async function gravarDesconto(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    if (!comando || ocupado) return;
    if (!(numero(desconto) > 0)) {
      setErros({ desconto: "Informe o desconto." });
      return;
    }
    setAcao("desconto");
    try {
      const gravou = await comando("desconto", venda?.id ?? "", { valor: desconto });
      if (!gravou.ok) {
        const geral = gravou.geral ?? "Não foi possível gravar o desconto.";
        if (geral.includes("maior que")) {
          setPercentual(percentualDoDesconto(venda, desconto));
          setErros({ desconto: geral });
          setJanela("autorizar");
          return;
        }
        setErros({ desconto: geral });
        return;
      }
      setJanela(null);
      await ler();
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    } finally {
      setAcao(null);
    }
  }

  async function gravarAutorizacao(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    if (!comando || ocupado) return;
    if (login.trim() === "" || senha === "") {
      setErros({ login: "Informe o login e a senha." });
      return;
    }
    setAcao("autorizar");
    try {
      const autorizou = await comando("autorizar", venda?.id ?? "", { login, senha, valor: desconto });
      if (!autorizou.ok) {
        setErros({ login: autorizou.geral ?? "Login ou senha inválidos" });
        return;
      }
      const gravou = await comando("desconto", venda?.id ?? "", { valor: desconto });
      if (!gravou.ok) {
        setAviso({ tom: "atencao", texto: gravou.geral ?? "Não foi possível gravar o desconto." });
        return;
      }
      setJanela(null);
      setSenha("");
      await ler();
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    } finally {
      setAcao(null);
    }
  }

  async function abrirVendedor() {
    if (!consultar) return;
    setJanela("vendedor");
    setVendedor(venda?.vendedor ?? "");
    try {
      const r = await consultar("vendedores", {}, Vendedores);
      setVendedores(r.opcoes);
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    }
  }

  async function gravarVendedor(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    if (!comando || ocupado) return;
    if (vendedor === "") {
      setErros({ vendedor: "Escolha o vendedor." });
      return;
    }
    setAcao("vendedor");
    try {
      const gravou = await comando("vendedor", venda?.id ?? "", { vendedor });
      if (!gravou.ok) {
        setErros({ vendedor: gravou.geral ?? "Não foi possível gravar o vendedor." });
        return;
      }
      setJanela(null);
      await ler();
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    } finally {
      setAcao(null);
    }
  }

  async function confirmarCancelar() {
    if (!comando || ocupado) return;
    setAcao("cancelar");
    try {
      const gravou = await comando("cancelar", venda?.id ?? "");
      if (!gravou.ok) {
        setAviso({ tom: "atencao", texto: gravou.geral ?? "Não foi possível cancelar a venda." });
        setJanela(null);
        return;
      }
      setJanela(null);
      await abrir();
    } catch (erro) {
      setAviso({ tom: "erro", texto: mensagemDe(erro) });
    } finally {
      setAcao(null);
    }
  }

  const itens = venda?.itens ?? [];
  const permiteCnpj = venda?.permiteCnpj === "S";

  return (
    <div ref={raiz} data-fx-react="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper" aria-busy={ocupado}>
      <NaBarraDeComandos value={true}>
        <Barra rotulo="Ações do PDV">
          <Botao type="button" variante="comando" atalho="f2" disabled={ocupado || !aberta} motivo={!aberta ? "Abra a venda." : ocupado ? "Aguarde." : undefined} onClick={() => { setDocumento(venda?.documento ?? ""); setAbaDoc("cpf"); setErros({}); setJanela("documento"); }}>
            CPF
          </Botao>
          <Botao type="button" variante="comando" atalho="f4" disabled={ocupado || !aberta} motivo={!aberta ? "Abra a venda." : ocupado ? "Aguarde." : undefined} onClick={() => { setDesconto(venda?.desconto && venda.desconto !== "0" ? venda.desconto : ""); setErros({}); setJanela("desconto"); }}>
            Desconto
          </Botao>
          <Botao type="button" variante="comando" atalho="f9" disabled={ocupado || !aberta} motivo={!aberta ? "Abra a venda." : ocupado ? "Aguarde." : undefined} onClick={() => void abrirVendedor()}>
            Vendedor
          </Botao>
          <Botao type="button" variante="comandoPerigo" atalho="f10" disabled={ocupado || !aberta} motivo={!aberta ? "Abra a venda." : ocupado ? "Aguarde." : undefined} onClick={() => setJanela("cancelar")}>
            Cancelar
          </Botao>
        </Barra>
      </NaBarraDeComandos>
      <div className="tw:flex tw:items-end tw:gap-3 tw:border-b tw:border-line tw:bg-header tw:px-3 tw:py-2">
        <p className="tw:pb-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">Venda</p>
        <p className="tw:min-w-0 tw:flex-1 tw:truncate tw:pb-1.5 tw:text-cromado">
          {venda?.id ? (
            <>
              <span className="tw:font-mono">NFC-e {venda.id}</span>
              {venda.nome ? " · " + venda.nome : ""}
              {venda.documento ? " · " + venda.documento : ""}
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
        <p className="tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Desconto</p>
        <p className="tw:tabular-nums">{dinheiro(venda?.totais?.desconto ?? venda?.desconto ?? "0")}</p>
        <p className="tw:text-cromado-rotulo tw:uppercase tw:tracking-wide tw:text-muted">Total</p>
        <p className="tw:tabular-nums tw:font-semibold">{dinheiro(venda?.totais?.total ?? "0")}</p>
      </div>

      <Janela
        aberta={janela === "documento"}
        titulo={permiteCnpj ? "CPF / CNPJ" : "CPF"}
        largura={420}
        aoFechar={() => setJanela(null)}
        rodape={
          <>
            <Botao type="button" onClick={() => setJanela(null)}>
              Fechar
            </Botao>
            <Botao type="submit" form="pdv-documento" variante="primario" atalho={ATALHOS.gravar} disabled={ocupado}>
              {acao === "documento" ? "Gravando…" : "Gravar"}
            </Botao>
          </>
        }
      >
        {permiteCnpj && (
          <Abas
            plana
            rotulo="Documento"
            valor={abaDoc}
            aoMudar={(id) => {
              setAbaDoc(id);
              setDocumento("");
              setErros({});
            }}
            abas={[
              { id: "cpf", rotulo: "CPF", conteudo: null },
              { id: "cnpj", rotulo: "CNPJ", conteudo: null },
            ]}
          />
        )}
        <form id="pdv-documento" className="tw:flex tw:flex-col tw:gap-2 tw:pt-2" onSubmit={gravarDocumento}>
          <Campo rotulo={abaDoc === "cnpj" && permiteCnpj ? "CNPJ" : "CPF"} nome="documento" erro={erros.documento} obrigatorio>
            <Entrada
              name="documento"
              value={documento}
              onChange={(e) => setDocumento(e.target.value)}
              mascara={abaDoc === "cnpj" && permiteCnpj ? "cnpj" : "cpf"}
              autoFocus
            />
          </Campo>
        </form>
      </Janela>

      <Janela
        aberta={janela === "desconto"}
        titulo="Desconto"
        largura={420}
        aoFechar={() => setJanela(null)}
        rodape={
          <>
            <Botao type="button" onClick={() => setJanela(null)}>
              Fechar
            </Botao>
            <Botao type="submit" form="pdv-desconto" variante="primario" atalho={ATALHOS.gravar} disabled={ocupado}>
              {acao === "desconto" ? "Gravando…" : "Gravar"}
            </Botao>
          </>
        }
      >
        <form id="pdv-desconto" className="tw:flex tw:flex-col tw:gap-2" onSubmit={gravarDesconto}>
          <Campo rotulo="Desconto" nome="desconto" erro={erros.desconto} obrigatorio>
            <Entrada name="desconto" value={desconto} onChange={(e) => setDesconto(e.target.value)} numero formato={PRECO} autoFocus />
          </Campo>
        </form>
      </Janela>

      <Janela
        aberta={janela === "autorizar"}
        titulo="Autorização"
        largura={420}
        aoFechar={() => setJanela(null)}
        rodape={
          <>
            <Botao type="button" onClick={() => setJanela("desconto")}>
              Voltar
            </Botao>
            <Botao type="submit" form="pdv-autorizar" variante="primario" atalho={ATALHOS.gravar} disabled={ocupado}>
              {acao === "autorizar" ? "Autorizando…" : "Autorizar"}
            </Botao>
          </>
        }
      >
        <form id="pdv-autorizar" className="tw:flex tw:flex-col tw:gap-2" onSubmit={gravarAutorizacao}>
          <Campo rotulo="Percentual" nome="percentual">
            <Entrada name="percentual" value={percentual} readOnly />
          </Campo>
          <Campo rotulo="Login" nome="login" erro={erros.login} obrigatorio>
            <Entrada name="login" value={login} onChange={(e) => setLogin(e.target.value)} autoFocus />
          </Campo>
          <Campo rotulo="Senha" nome="senha" obrigatorio>
            <Entrada name="senha" type="password" value={senha} onChange={(e) => setSenha(e.target.value)} />
          </Campo>
        </form>
      </Janela>

      <Janela
        aberta={janela === "vendedor"}
        titulo="Vendedor"
        largura={420}
        aoFechar={() => setJanela(null)}
        rodape={
          <>
            <Botao type="button" onClick={() => setJanela(null)}>
              Fechar
            </Botao>
            <Botao type="submit" form="pdv-vendedor" variante="primario" atalho={ATALHOS.gravar} disabled={ocupado}>
              {acao === "vendedor" ? "Gravando…" : "Gravar"}
            </Botao>
          </>
        }
      >
        <form id="pdv-vendedor" className="tw:flex tw:flex-col tw:gap-2" onSubmit={gravarVendedor}>
          <Campo rotulo="Vendedor" nome="vendedor" erro={erros.vendedor} obrigatorio>
            <Escolha opcoes={vendedores} defaultValue={vendedor} aoMudar={setVendedor} />
          </Campo>
        </form>
      </Janela>

      <Janela
        aberta={janela === "cancelar"}
        titulo="Cancelar venda"
        largura={480}
        aoFechar={() => setJanela(null)}
        rodape={
          <>
            <Botao type="button" onClick={() => setJanela(null)}>
              Não
            </Botao>
            <Botao type="button" variante="perigo" disabled={ocupado} onClick={() => void confirmarCancelar()}>
              {acao === "cancelar" ? "Cancelando…" : "Sim"}
            </Botao>
          </>
        }
      >
        <p className="tw:text-cromado">{CANCELAR}</p>
      </Janela>
    </div>
  );
}
