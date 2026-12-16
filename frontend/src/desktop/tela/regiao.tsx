// As peças leves das regiões da bancada (inspetor e painel, ADR 0049/0052): o nó da região e a
// seção do inspetor. Ficam à parte de RegioesDaLinha para a janela livre (o documento do C.R.M.)
// usar sem puxar a lista para o pedaço dela.
import { Dialog, DialogBackdrop, DialogContent, DialogTitle } from "@ui-sdk/react/dialog";
import * as React from "react";
import { cx } from "../classes";
import { Botao } from "../componentes/Botao";
import { Icone } from "../icones";
import type { Inspetor, SecaoDoInspetor as Secao } from "./contrato";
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


type Tabela = NonNullable<Inspetor["tabelas"]>[number];

const TOM_DA_LINHA: Record<string, string> = {
  sucesso: "tw:text-success",
  perigo: "tw:text-danger",
  atencao: "tw:text-atencao",
  info: "tw:text-accent",
  neutro: "tw:text-muted",
};

/** Uma tabela do painel (MOVIMENTOS, MOVIMENTAÇÕES): grade plana, só leitura, número à direita. */
export function TabelaDoPainel({ tabela }: { tabela: Tabela }) {
  if (tabela.linhas.length === 0) return <p className="tw:m-0 tw:px-2.5 tw:py-3 tw:text-muted">Nada registrado.</p>;
  const tons = tabela.tons;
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
        {tabela.linhas.map((linha, indice) => {
          // O tom da linha pinta a coluna que o decide e as quantidades (a operação do histórico).
          const tom = tons ? TOM_DA_LINHA[tons.valores[linha[tons.coluna] ?? ""] ?? ""] : undefined;
          return (
            <tr key={indice} className="tw:hover:bg-hover">
              {tabela.colunas.map((coluna, posicao) => (
                <td
                  key={coluna.rotulo}
                  className={
                    "tw:border-0 tw:border-r tw:border-b tw:border-solid tw:border-grid-line tw:p-(--fx-celula) tw:last:border-r-0 " +
                    (coluna.numero ? "tw:text-right tw:tabular-nums tw:whitespace-nowrap " : "") +
                    (tom && tons && (posicao === tons.coluna || posicao === tons.coluna + 1) ? tom + (posicao === tons.coluna ? " tw:font-semibold" : "") : "")
                  }
                >
                  {linha[posicao] ?? ""}
                </td>
              ))}
            </tr>
          );
        })}
      </tbody>
    </table>
  );
}

type Imagem = NonNullable<Inspetor["imagens"]>[number];

/**
 * O envio de fotos pelo inspetor da ficha (ADR 0058). enviar recebe o arquivo como a pessoa
 * escolheu e devolve a recusa, ou nada quando gravou; remover, o mesmo com o id da foto.
 */
export type EnvioDeFotos = {
  permitido: boolean;
  motivo?: string;
  enviar: (arquivo: File) => Promise<string | undefined>;
  remover: (id: string) => Promise<string | undefined>;
};

export const TIPOS_DA_FOTO = ["image/jpeg", "image/png", "image/webp"];
const TAMANHO_DA_ESCOLHA = 20 * 1024 * 1024;
const LADO_DA_FOTO = 1600;
export const FOTO_FORA_DO_FORMATO = "Escolha uma imagem JPG, PNG ou WebP de até 20 MB.";
const FOTO_ILEGIVEL = "Não foi possível ler esta imagem. Escolha outra.";
const SEM_WEBP = "Este navegador não gerou o WebP.";

/**
 * A foto escolhida reduzida a 1600 px no lado maior e convertida em WebP, no navegador: o envio
 * fica leve e o servidor não precisa decodificar imagem (o GD da produção não tem WebP).
 */
export async function fotoEmWebp(arquivo: File): Promise<File> {
  if (!TIPOS_DA_FOTO.includes(arquivo.type) || arquivo.size > TAMANHO_DA_ESCOLHA) throw new Error(FOTO_FORA_DO_FORMATO);
  let imagem: ImageBitmap;
  try {
    imagem = await createImageBitmap(arquivo);
  } catch {
    throw new Error(FOTO_ILEGIVEL);
  }
  const fator = Math.min(1, LADO_DA_FOTO / Math.max(imagem.width, imagem.height));
  const quadro = document.createElement("canvas");
  quadro.width = Math.max(1, Math.round(imagem.width * fator));
  quadro.height = Math.max(1, Math.round(imagem.height * fator));
  const contexto = quadro.getContext("2d");
  if (!contexto) throw new Error(SEM_WEBP);
  contexto.imageSmoothingQuality = "high";
  contexto.drawImage(imagem, 0, 0, quadro.width, quadro.height);
  imagem.close();
  const blob = await new Promise<Blob | null>((pronto) => quadro.toBlob(pronto, "image/webp", 0.85));
  if (!blob || blob.type !== "image/webp") throw new Error(SEM_WEBP);
  const nome = arquivo.name.replace(/\.[^.]*$/, "") || "foto";
  return new File([blob], nome + ".webp", { type: "image/webp" });
}

/** O primeiro arquivo de imagem que veio no arrasto, ou null. */
function arquivoDoArrasto(evento: React.DragEvent): File | null {
  return Array.from(evento.dataTransfer.files).find((arquivo) => arquivo.type.startsWith("image/")) ?? null;
}

/**
 * As fotos do registro no topo do inspetor (o produto: parafusos e fixadores se reconhecem de
 * olho). A primeira aparece grande; com mais de uma, as miniaturas trocam. Clicar amplia numa
 * janela por cima, com as setas para passar.
 *
 * Com envio (a ficha do produto), a pessoa adiciona: sem foto nenhuma, a área inteira chama
 * para adicionar (clicar ou arrastar a imagem); com fotos, a miniatura "+" e o arrasto sobre a
 * foto. A foto guardada no bucket (com id) sai pela janela ampliada.
 */
export function FotosDoRegistro({ imagens, titulo, compacta = false, envio }: { imagens: Imagem[]; titulo: string; compacta?: boolean; envio?: EnvioDeFotos }) {
  const [atual, setAtual] = React.useState(0);
  const [ampliada, setAmpliada] = React.useState(false);
  const [falhas, setFalhas] = React.useState<Record<string, boolean>>({});
  const [ocupado, setOcupado] = React.useState<"" | "enviando" | "removendo">("");
  const [erro, setErro] = React.useState("");
  const [sobre, setSobre] = React.useState(false);
  const [confirmarRemocao, setConfirmarRemocao] = React.useState(false);
  const escolha = React.useRef<HTMLInputElement>(null);
  const quantas = React.useRef(imagens.length);
  const podeEnviar = !!envio?.permitido;

  // A foto enviada vai para o fim: depois de gravar, ela aparece grande.
  React.useEffect(() => {
    if (imagens.length > quantas.current) setAtual(imagens.length - 1);
    quantas.current = imagens.length;
  }, [imagens.length]);

  async function enviar(arquivo: File | null | undefined) {
    if (!arquivo || !envio || !podeEnviar || ocupado) return;
    setErro("");
    setOcupado("enviando");
    try {
      const recusa = await envio.enviar(arquivo);
      if (recusa) setErro(recusa);
    } catch (falha) {
      setErro(falha instanceof Error ? falha.message : String(falha));
    } finally {
      setOcupado("");
      if (escolha.current) escolha.current.value = "";
    }
  }

  async function remover(id: string) {
    if (!envio || ocupado) return;
    setErro("");
    setOcupado("removendo");
    try {
      const recusa = await envio.remover(id);
      if (recusa) setErro(recusa);
      else {
        setAmpliada(false);
        setAtual(0);
      }
    } catch (falha) {
      setErro(falha instanceof Error ? falha.message : String(falha));
    } finally {
      setOcupado("");
      setConfirmarRemocao(false);
    }
  }

  // O arrasto vale na seção inteira quando a pessoa pode enviar.
  const arrasto = podeEnviar
    ? {
        onDragOver: (evento: React.DragEvent) => {
          if (!Array.from(evento.dataTransfer.types).includes("Files")) return;
          evento.preventDefault();
          evento.dataTransfer.dropEffect = "copy";
          setSobre(true);
        },
        onDragLeave: (evento: React.DragEvent) => {
          if (!evento.currentTarget.contains(evento.relatedTarget as Node | null)) setSobre(false);
        },
        onDrop: (evento: React.DragEvent) => {
          evento.preventDefault();
          setSobre(false);
          const arquivo = arquivoDoArrasto(evento);
          if (arquivo) void enviar(arquivo);
          else setErro(FOTO_FORA_DO_FORMATO);
        },
      }
    : {};

  const entrada = podeEnviar ? (
    <input
      ref={escolha}
      type="file"
      accept={TIPOS_DA_FOTO.join(",")}
      hidden
      data-fx-escolher-foto=""
      onChange={(evento) => void enviar(evento.target.files?.[0])}
    />
  ) : null;
  const aviso = erro ? (
    <p role="alert" className="tw:m-0 tw:px-2 tw:pb-2 tw:text-danger">
      {erro}
    </p>
  ) : null;

  const indice = Math.min(atual, imagens.length - 1);
  const imagem = imagens[indice];
  if (!imagem) {
    if (!envio) return null;
    return (
      <section data-fx-fotos="" aria-label="Fotos" className="tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:bg-paper tw:p-2" {...arrasto}>
        {entrada}
        <button
          type="button"
          data-fx-sem-foto=""
          disabled={!podeEnviar || !!ocupado}
          title={podeEnviar ? "Adicionar foto" : envio.motivo}
          onClick={() => escolha.current?.click()}
          className={cx(
            // Sem foto, uma faixa baixa: os quadros (estoque, custos, preço) ficam à vista.
            "tw:flex tw:h-16 tw:w-full tw:items-center tw:gap-3 tw:rounded-md tw:border tw:border-dashed tw:px-3 tw:text-left tw:outline-none tw:focus-visible:shadow-foco",
            sobre ? "tw:border-accent tw:bg-accent-soft tw:text-accent" : "tw:border-line tw:bg-header tw:text-muted",
            podeEnviar && !ocupado ? "tw:cursor-pointer tw:hover:border-accent tw:hover:text-accent" : "tw:cursor-default",
          )}
        >
          <span className="tw:flex tw:size-9 tw:shrink-0 tw:items-center tw:justify-center tw:rounded-full tw:border tw:border-solid tw:border-line tw:bg-paper tw:[&>svg]:size-5">
            <Icone nome={ocupado ? "carregando" : "foto"} className={ocupado ? "tw:animate-spin" : undefined} />
          </span>
          <span className="tw:flex tw:min-w-0 tw:flex-col">
            {ocupado ? (
              <span className="tw:font-semibold">Enviando foto…</span>
            ) : podeEnviar ? (
              <>
                <span className="tw:font-semibold tw:text-ink">Adicionar foto</span>
                <span className="tw:text-cromado-rotulo">Arraste ou clique · JPG, PNG ou WebP</span>
              </>
            ) : (
              <>
                <span className="tw:font-semibold">Sem foto</span>
                {envio.motivo ? <span className="tw:truncate tw:text-cromado-rotulo">{envio.motivo}</span> : null}
              </>
            )}
          </span>
        </button>
        {erro ? <p role="alert" className="tw:m-0 tw:pt-2 tw:text-danger">{erro}</p> : null}
      </section>
    );
  }
  const passar = (passo: number) => setAtual((indice + passo + imagens.length) % imagens.length);
  const nome = imagem.titulo || titulo;
  const miniaturas = !compacta && (imagens.length > 1 || podeEnviar);
  return (
    <section
      data-fx-fotos=""
      aria-label="Fotos"
      className={cx("tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:bg-paper", sobre && "tw:bg-accent-soft tw:shadow-[inset_0_0_0_2px_var(--color-accent)]")}
      {...arrasto}
    >
      {entrada}
      <button
        type="button"
        onClick={() => setAmpliada(true)}
        title="Ampliar a foto"
        className={cx(
          "tw:group tw:relative tw:flex tw:w-full tw:cursor-zoom-in tw:items-center tw:justify-center tw:border-0 tw:bg-paper tw:p-2 tw:outline-none tw:focus-visible:shadow-foco",
          compacta ? "tw:h-36" : "tw:aspect-[4/3]",
        )}
      >
        {falhas[imagem.url] ? (
          <span className="tw:text-muted">Foto indisponível</span>
        ) : (
          <img
            src={imagem.url}
            alt={nome}
            loading="lazy"
            onError={() => setFalhas((antes) => ({ ...antes, [imagem.url]: true }))}
            className="tw:max-h-full tw:max-w-full tw:object-contain"
          />
        )}
        <span className="tw:absolute tw:right-2 tw:bottom-1.5 tw:flex tw:items-center tw:gap-1 tw:rounded-sm tw:bg-paper/85 tw:px-1 tw:text-cromado-rotulo tw:text-muted tw:opacity-0 tw:group-hover:opacity-100 tw:group-focus-visible:opacity-100">
          <Icone nome="expandir" />
          {imagens.length > 1 ? indice + 1 + "/" + imagens.length + " · " : ""}ampliar
        </span>
      </button>
      {miniaturas ? (
        <div role="group" aria-label="Outras fotos" className="tw:flex tw:gap-1 tw:overflow-x-auto tw:px-2 tw:pb-2">
          {imagens.map((outra, posicao) => (
            <button
              key={outra.url}
              type="button"
              aria-label={"Foto " + (posicao + 1)}
              aria-pressed={posicao === indice}
              onClick={() => setAtual(posicao)}
              className={cx(
                "tw:flex tw:size-10 tw:shrink-0 tw:items-center tw:justify-center tw:overflow-hidden tw:rounded-sm tw:border tw:border-solid tw:bg-paper tw:p-0.5 tw:outline-none tw:focus-visible:shadow-foco",
                posicao === indice ? "tw:border-accent" : "tw:border-line",
              )}
            >
              <img src={outra.url} alt="" loading="lazy" className="tw:max-h-full tw:max-w-full tw:object-contain" />
            </button>
          ))}
          {podeEnviar ? (
            <button
              type="button"
              data-fx-adicionar-foto=""
              aria-label="Adicionar foto"
              title="Adicionar foto (ou arraste a imagem sobre a foto)"
              disabled={!!ocupado}
              onClick={() => escolha.current?.click()}
              className="tw:flex tw:size-10 tw:shrink-0 tw:cursor-pointer tw:items-center tw:justify-center tw:rounded-sm tw:border tw:border-dashed tw:border-line tw:bg-header tw:p-0 tw:text-muted tw:outline-none tw:hover:border-accent tw:hover:text-accent tw:focus-visible:shadow-foco"
            >
              <Icone nome={ocupado === "enviando" ? "carregando" : "incluir"} className={ocupado === "enviando" ? "tw:animate-spin" : undefined} />
            </button>
          ) : null}
        </div>
      ) : null}
      {aviso}
      <Dialog
        open={ampliada}
        onOpenChange={(aberta) => {
          setAmpliada(aberta);
          setConfirmarRemocao(false);
        }}
      >
        <DialogBackdrop className="tw:fixed tw:inset-0 tw:z-200000 tw:bg-side/60" />
        <DialogContent
          className="tw:fixed tw:inset-8 tw:z-200001 tw:m-0 tw:flex tw:flex-col tw:overflow-hidden tw:rounded-xl tw:border tw:border-solid tw:border-line tw:bg-paper tw:p-0 tw:text-ink tw:shadow-flutuante tw:outline-none"
          onKeyDown={(evento) => {
            if (imagens.length < 2) return;
            if (evento.key === "ArrowRight") passar(1);
            if (evento.key === "ArrowLeft") passar(-1);
          }}
        >
          <div className="tw:flex tw:shrink-0 tw:items-center tw:gap-2 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-header tw:px-3 tw:py-1.5">
            <DialogTitle className="tw:m-0 tw:min-w-0 tw:flex-1 tw:truncate tw:text-cromado-titulo tw:font-semibold">{titulo}</DialogTitle>
            {imagens.length > 1 ? <span className="tw:tabular-nums tw:text-muted">{indice + 1 + " de " + imagens.length}</span> : null}
            {imagens.length > 1 ? (
              <>
                <Botao variante="comando" onClick={() => passar(-1)}>Anterior</Botao>
                <Botao variante="comando" onClick={() => passar(1)}>Próxima</Botao>
              </>
            ) : null}
            {podeEnviar && imagem.id ? (
              <Botao
                variante="comandoPerigo"
                icone="excluir"
                disabled={!!ocupado}
                onClick={() => (confirmarRemocao ? void remover(imagem.id!) : setConfirmarRemocao(true))}
              >
                {ocupado === "removendo" ? "Removendo…" : confirmarRemocao ? "Confirmar remoção" : "Remover foto"}
              </Botao>
            ) : null}
            <Botao variante="comando" icone="fechar" onClick={() => setAmpliada(false)}>Fechar</Botao>
          </div>
          {erro ? <p role="alert" className="tw:m-0 tw:bg-danger-soft tw:px-3 tw:py-1 tw:text-danger">{erro}</p> : null}
          <div className="tw:flex tw:min-h-0 tw:flex-1 tw:items-center tw:justify-center tw:bg-paper tw:p-4">
            <img src={imagem.url} alt={nome} className="tw:max-h-full tw:max-w-full tw:object-contain" />
          </div>
        </DialogContent>
      </Dialog>
    </section>
  );
}
