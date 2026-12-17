// A janela "Enviar por e-mail" (docs/adr/0062): a mesma para todo documento. Quem a abre diz o
// modelo (orcamento, pedido, nfe, cotacao) e o id; o servidor (backend/prog/etc/email) devolve o e-mail
// padrão, a caixa que envia e os envios anteriores, e confere permissão e carteira.
//
// À esquerda o que a pessoa pode mudar: para, cópia, cópia oculta, assunto e o texto. À direita
// a prévia, o corpo como vai sair no tema do FX, e a aba dos envios anteriores.
import { keepPreviousData, useQuery } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { ATALHOS } from "../../atalhos";
import { Abas } from "../../componentes/Abas";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { AreaDeTexto, Campo, Entrada } from "../../componentes/Campo";
import { Carregando } from "../../componentes/Carregando";
import { Janela } from "../../componentes/Janela";
import { Vazio } from "../../componentes/Vazio";
import { Icone } from "../../icones";
import { mensagemDe, type Fonte } from "../../tela/contrato";
import { fonteHttp } from "../../tela/http";

export const ROTA_DO_EMAIL = "/fx/etc/email/";

export type ModeloDeEmail = "orcamento" | "pedido" | "nfe" | "cotacao";

const Envio = z.object({
  quando: z.string(),
  quem: z.string(),
  para: z.string(),
  assunto: z.string(),
  enviado: z.boolean(),
  erro: z.string(),
});

const Rascunho = z.object({
  modelo: z.string(),
  id: z.string(),
  documento: z.string(),
  titulo: z.string(),
  para: z.string(),
  cc: z.string(),
  assunto: z.string(),
  texto: z.string(),
  anexos: z.array(z.string()),
  avisos: z.array(z.string()),
  remetente: z.nullable(z.object({ endereco: z.string(), nome: z.string() })),
  semCaixa: z.string(),
  historico: z.array(Envio),
});
type Rascunho = z.infer<typeof Rascunho>;

const Previa = z.object({ html: z.string() });

type Props = {
  modelo: ModeloDeEmail;
  id: string;
  aoFechar: () => void;
  // Depois do envio aceito, com a frase do envio ("Orçamento 174688: e-mail enviado para …").
  aoEnviar?: (mensagem: string) => void;
  // A fonte do servidor; o mostruário passa a de exemplo.
  fonte?: Fonte;
};

type Campos = { para: string; cc: string; cco: string; assunto: string; texto: string };

const DO_SERVIDOR = fonteHttp(ROTA_DO_EMAIL);

function consultar<T>(fonte: Fonte, nome: string, dados: Record<string, string>, esquema: z.ZodMiniType<T>): Promise<T> {
  if (!fonte.consultar) throw new Error("A fonte do e-mail não consulta.");
  return fonte.consultar(nome, dados, esquema);
}

/** O valor que espera a pessoa parar de digitar antes de mudar (a prévia não pede a cada tecla). */
function useAtrasado<T>(valor: T, ms: number): T {
  const [atrasado, setAtrasado] = React.useState(valor);
  React.useEffect(() => {
    const espera = window.setTimeout(() => setAtrasado(valor), ms);
    return () => window.clearTimeout(espera);
  }, [valor, ms]);
  return atrasado;
}

export function JanelaDeEmail({ modelo, id, aoFechar, aoEnviar, fonte = DO_SERVIDOR }: Props) {
  const rascunho = useQuery({
    queryKey: [fonte.id, "email", modelo, id],
    queryFn: () => consultar(fonte, "rascunho", { modelo, id }, Rascunho),
    staleTime: 0,
    gcTime: 0,
  });
  const titulo = rascunho.data ? "Enviar " + rascunho.data.titulo + " por e-mail" : "Enviar por e-mail";
  return (
    <Janela aberta acima titulo={titulo} largura={1120} aoFechar={aoFechar} rodape={rascunho.data ? undefined : <Botao onClick={aoFechar}>Fechar</Botao>}>
      {rascunho.isPending ? (
        <Carregando area className="tw:h-80" />
      ) : rascunho.isError ? (
        <div className="tw:p-3">
          <Aviso tom="erro">{mensagemDe(rascunho.error)}</Aviso>
        </div>
      ) : (
        <Formulario rascunho={rascunho.data} modelo={modelo} id={id} aoFechar={aoFechar} aoEnviar={aoEnviar} fonte={fonte} />
      )}
    </Janela>
  );
}

function Formulario({ rascunho, modelo, id, aoFechar, aoEnviar, fonte }: { rascunho: Rascunho; fonte: Fonte } & Omit<Props, "fonte">) {
  const inicial = React.useMemo<Campos>(
    () => ({ para: rascunho.para, cc: rascunho.cc, cco: "", assunto: rascunho.assunto, texto: rascunho.texto }),
    [rascunho],
  );
  const [campos, setCampos] = React.useState<Campos>(inicial);
  const [comCco, setComCco] = React.useState(false);
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [geral, setGeral] = React.useState("");
  const [enviando, setEnviando] = React.useState(false);
  const [aba, setAba] = React.useState("previa");
  const suja = (Object.keys(inicial) as (keyof Campos)[]).some((campo) => campos[campo] !== inicial[campo]);
  const texto = useAtrasado(campos.texto, 400);
  const previa = useQuery({
    queryKey: [fonte.id, "email-previa", modelo, id, texto],
    queryFn: () => consultar(fonte, "previa", { modelo, id, texto }, Previa),
    placeholderData: keepPreviousData,
  });
  const semCaixa = rascunho.remetente === null;

  function mudar(campo: keyof Campos) {
    return (evento: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
      const valor = evento.target.value;
      setCampos((antes) => ({ ...antes, [campo]: valor }));
      if (erros[campo]) setErros(({ [campo]: _, ...resto }) => resto);
    };
  }

  async function enviar() {
    if (enviando || semCaixa) return;
    setEnviando(true);
    setGeral("");
    try {
      if (!fonte.comando) throw new Error("A fonte do e-mail não envia.");
      const resposta = await fonte.comando("enviar", id, { modelo, id, ...campos });
      if (resposta.ok) {
        aoEnviar?.(rascunho.titulo + ": e-mail enviado para " + campos.para.replace(/\s*;\s*/g, ", ").replace(/[;,\s]+$/, "") + ".");
        aoFechar();
        return;
      }
      setErros(resposta.erros ?? {});
      if (resposta.erros?.cco) setComCco(true);
      setGeral(resposta.geral ?? (resposta.erros ? "" : "O e-mail não foi enviado."));
    } catch (erro) {
      setGeral(mensagemDe(erro));
    } finally {
      setEnviando(false);
    }
  }

  const enviados = rascunho.historico.length;
  return (
    <form
      className="tw:flex tw:min-h-0 tw:flex-col"
      onSubmit={(evento) => {
        evento.preventDefault();
        void enviar();
      }}
    >
      <div className="tw:grid tw:min-h-0 tw:grid-cols-[minmax(0,26rem)_minmax(0,1fr)] tw:border-b tw:border-line">
        <div className="tw:flex tw:min-w-0 tw:flex-col tw:gap-2.5 tw:border-r tw:border-line tw:p-3">
          {semCaixa && <Aviso tom="erro">{rascunho.semCaixa}</Aviso>}
          {rascunho.avisos.map((aviso) => (
            <Aviso key={aviso} tom="atencao">
              {aviso}
            </Aviso>
          ))}
          {geral && <Aviso tom="erro">{geral}</Aviso>}
          <div className="tw:flex tw:items-baseline tw:gap-2 tw:text-cromado-rotulo">
            <span className="tw:w-10 tw:shrink-0 tw:font-medium tw:text-muted">De</span>
            <span className="tw:min-w-0 tw:truncate">
              {rascunho.remetente ? rascunho.remetente.nome + " <" + rascunho.remetente.endereco + ">" : "—"}
            </span>
            <span className="tw:ml-auto tw:font-mono tw:text-accent">{rascunho.documento}</span>
          </div>
          <Campo rotulo="Para" nome="para" erro={erros.para} obrigatorio descricao="Separe os endereços com ponto e vírgula.">
            <Entrada autoFocus value={campos.para} onChange={mudar("para")} />
          </Campo>
          <Campo
            rotulo="Cópia"
            nome="cc"
            erro={erros.cc}
            complemento={
              !comCco && (
                <Botao variante="discreto" className="tw:h-5 tw:self-start tw:px-0 tw:text-cromado-rotulo tw:text-accent" onClick={() => setComCco(true)}>
                  Cópia oculta
                </Botao>
              )
            }
          >
            <Entrada value={campos.cc} onChange={mudar("cc")} />
          </Campo>
          {comCco && (
            <Campo rotulo="Cópia oculta" nome="cco" erro={erros.cco}>
              <Entrada value={campos.cco} onChange={mudar("cco")} />
            </Campo>
          )}
          <Campo rotulo="Assunto" nome="assunto" erro={erros.assunto} obrigatorio>
            <Entrada value={campos.assunto} onChange={mudar("assunto")} />
          </Campo>
          <Campo rotulo="Mensagem" nome="texto" descricao="O resumo, os itens e a sua assinatura entram embaixo do texto.">
            <AreaDeTexto rows={8} value={campos.texto} onChange={mudar("texto")} />
          </Campo>
          <div className="tw:flex tw:flex-col tw:gap-1">
            <span className="tw:text-cromado-rotulo tw:font-medium tw:text-muted">Anexos</span>
            {rascunho.anexos.length === 0 ? (
              <span className="tw:text-cromado-rotulo tw:text-muted">Sem anexo.</span>
            ) : (
              <div className="tw:flex tw:flex-wrap tw:gap-1">
                {rascunho.anexos.map((anexo) => (
                  <span
                    key={anexo}
                    className="tw:inline-flex tw:h-[22px] tw:items-center tw:gap-1 tw:rounded-sm tw:border tw:border-line tw:px-1.5 tw:font-mono tw:text-cromado-rotulo"
                  >
                    <Icone nome="documento" />
                    {anexo}
                  </span>
                ))}
              </div>
            )}
          </div>
        </div>
        <div className="tw:flex tw:h-[34rem] tw:min-w-0 tw:flex-col">
          <Abas
            rotulo="Prévia e envios"
            plana
            maiusculas
            valor={aba}
            aoMudar={setAba}
            abas={[
              {
                id: "previa",
                rotulo: "Prévia",
                conteudo: previa.data ? (
                  <iframe
                    title={"Prévia do e-mail do " + rascunho.titulo}
                    sandbox=""
                    srcDoc={previa.data.html}
                    className={"tw:block tw:h-full tw:w-full tw:border-0 tw:bg-paper" + (previa.isFetching ? " tw:opacity-70" : "")}
                  />
                ) : previa.isError ? (
                  <div className="tw:p-3">
                    <Aviso tom="erro">{mensagemDe(previa.error)}</Aviso>
                  </div>
                ) : (
                  <Carregando area className="tw:h-full" />
                ),
              },
              {
                id: "enviados",
                rotulo: "Enviados (" + enviados + ")",
                conteudo: <Enviados envios={rascunho.historico} />,
              },
            ]}
          />
        </div>
      </div>
      <div className="tw:flex tw:shrink-0 tw:items-center tw:justify-end tw:gap-2 tw:bg-header tw:px-3 tw:py-2">
        <Botao onClick={aoFechar}>{suja ? "Descartar" : "Cancelar"}</Botao>
        <Botao
          type="submit"
          variante="primario"
          atalho={ATALHOS.enviar}
          disabled={enviando || semCaixa}
          motivo={semCaixa ? rascunho.semCaixa : enviando ? "Enviando…" : undefined}
        >
          {enviando ? "Enviando…" : "Enviar"}
        </Botao>
      </div>
    </form>
  );
}

function Enviados({ envios }: { envios: z.infer<typeof Envio>[] }) {
  if (envios.length === 0) return <Vazio titulo="Nenhum envio ainda" texto="Os e-mails deste documento aparecem aqui, com quem enviou e para quem." />;
  return (
    <ul className="tw:m-0 tw:list-none tw:p-0">
      {envios.map((envio, i) => (
        <li
          key={envio.quando + i}
          className="tw:flex tw:gap-2 tw:border-b tw:border-line tw:px-2.5 tw:py-1.5 tw:text-cromado"
        >
          <span className={envio.enviado ? "tw:text-success" : "tw:text-danger"}>
            <Icone nome={envio.enviado ? "sucesso" : "erro"} />
          </span>
          <div className="tw:flex tw:min-w-0 tw:flex-col">
            <span className="tw:truncate">{envio.assunto}</span>
            <span className="tw:truncate tw:text-cromado-rotulo tw:text-muted">{"Para " + envio.para}</span>
            {!envio.enviado && <span className="tw:text-cromado-rotulo tw:text-danger">{envio.erro}</span>}
          </div>
          <span className="tw:ml-auto tw:shrink-0 tw:text-right tw:text-cromado-rotulo tw:text-muted tw:tabular-nums">
            {quando(envio.quando)}
            <br />
            {envio.quem}
          </span>
        </li>
      ))}
    </ul>
  );
}

/** 2026-12-16 14:03:22 → 16/12/2026 14:03 */
function quando(valor: string): string {
  const m = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/.exec(valor);
  return m ? m[3] + "/" + m[2] + "/" + m[1] + " " + m[4] + ":" + m[5] : valor;
}
