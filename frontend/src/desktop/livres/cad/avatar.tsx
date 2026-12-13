// O avatar na janela do usuário (ADR 0032): a imagem de quem está na sessão, ou a inicial do
// login, com Trocar e Remover. Cada um grava na hora, por um comando da rota, separado do
// Gravar do cadastro: trocar avatar não espera o cadastro, e o cadastro pendente não o segura.
//
// Trocar: a imagem escolhida tem de ser JPEG, PNG ou WebP de até 2 MB, ou é recusada antes de
// qualquer envio. A pessoa enquadra um quadrado (arrastar, as setas, a roda ou o zoom) e, ao
// confirmar, o navegador desenha esse quadrado em 256 px e envia o WebP. Cancelar não envia.
// O arquivo é privado: o endereço que a imagem mostra é temporário, e a janela pede outro à
// sessão quando a imagem não carrega. Cada endereço novo é outro (a assinatura muda): o novo
// pedido só sai de novo depois que uma imagem carregou, para a imagem que sempre falha não
// virar laço.
import { Avatar, AvatarFallback, AvatarImage } from "@ui-sdk/react/avatar";
import * as React from "react";
import * as z from "zod/mini";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Janela } from "../../componentes/Janela";
import { mensagemDe, type Comando, type Fonte } from "../../tela/contrato";
import type { Hospede } from "../../tela/hospede";

export const TIPOS_DO_AVATAR = ["image/jpeg", "image/png", "image/webp"];
export const TAMANHO_MAXIMO_DO_AVATAR = 2 * 1024 * 1024;
export const FORA_DO_FORMATO = "Escolha uma imagem JPEG, PNG ou WebP de até 2 MB.";
export const NAO_GRAVOU = "O avatar não foi gravado. A imagem anterior continua.";
const NAO_REMOVEU = "O avatar não foi removido. Tente de novo.";
const ILEGIVEL = "Não foi possível ler esta imagem. Escolha outra.";
const SEM_WEBP = "Este navegador não gerou o WebP.";
const SEM_AVATAR = "Não há avatar gravado.";

// O que se guarda: o quadrado em 256 px. O visor é o quadrado do enquadramento na janela do
// recorte, que tem a largura dele mais o respiro do corpo.
const LADO = 256;
const VISOR = 240;
const LARGURA_DO_RECORTE = VISOR + 48;
const ZOOM_MAXIMO = 4;
const PASSO_DA_SETA = 8;
const PASSO_DO_ZOOM = 0.1;

const Sessao = z.object({ avatar: z.optional(z.nullable(z.string())) });

type Medida = { largura: number; altura: number };
// x e y: onde fica o canto da imagem dentro do visor, em px (zero ou negativo).
type Enquadro = { zoom: number; x: number; y: number };

const limite = (valor: number, minimo: number, maximo: number) => Math.min(maximo, Math.max(minimo, valor));

// No zoom 1, o lado menor da imagem cobre o visor.
function escala(imagem: Medida, zoom: number): number {
  return (VISOR / Math.min(imagem.largura, imagem.altura)) * zoom;
}

// A imagem sempre cobre o visor inteiro: o quadrado nunca sai dela.
function limitar(imagem: Medida, enquadro: Enquadro): Enquadro {
  const zoom = limite(enquadro.zoom, 1, ZOOM_MAXIMO);
  const fator = escala(imagem, zoom);
  return {
    zoom,
    x: limite(enquadro.x, VISOR - imagem.largura * fator, 0),
    y: limite(enquadro.y, VISOR - imagem.altura * fator, 0),
  };
}

function centrado(imagem: Medida): Enquadro {
  const fator = escala(imagem, 1);
  return limitar(imagem, { zoom: 1, x: (VISOR - imagem.largura * fator) / 2, y: (VISOR - imagem.altura * fator) / 2 });
}

// O zoom muda em volta do centro do visor: o que está no meio continua no meio.
function aproximar(imagem: Medida, enquadro: Enquadro, zoom: number): Enquadro {
  const antes = escala(imagem, enquadro.zoom);
  const depois = escala(imagem, limite(zoom, 1, ZOOM_MAXIMO));
  const centroX = (VISOR / 2 - enquadro.x) / antes;
  const centroY = (VISOR / 2 - enquadro.y) / antes;
  return limitar(imagem, { zoom, x: VISOR / 2 - centroX * depois, y: VISOR / 2 - centroY * depois });
}

/** O quadrado escolhido em 256 px, como WebP. Sem WebP no navegador, recusa. */
function desenhar(elemento: HTMLImageElement, imagem: Medida, enquadro: Enquadro): Promise<File> {
  const fator = escala(imagem, enquadro.zoom);
  const quadro = document.createElement("canvas");
  quadro.width = LADO;
  quadro.height = LADO;
  const contexto = quadro.getContext("2d");
  if (!contexto) return Promise.reject(new Error(SEM_WEBP));
  contexto.imageSmoothingQuality = "high";
  contexto.drawImage(elemento, -enquadro.x / fator, -enquadro.y / fator, VISOR / fator, VISOR / fator, 0, 0, LADO, LADO);
  return new Promise((pronto, falha) => {
    quadro.toBlob(
      (blob) => {
        if (!blob || blob.type !== "image/webp") falha(new Error(SEM_WEBP));
        else pronto(new File([blob], "avatar.webp", { type: "image/webp" }));
      },
      "image/webp",
      0.9,
    );
  });
}

type RecorteProps = {
  arquivo: File | null;
  aoCancelar: () => void;
  // Envia o quadrado. Devolve a mensagem de recusa, ou nada quando gravou.
  aoConfirmar: (imagem: File) => Promise<string | undefined>;
};

function Recorte({ arquivo, aoCancelar, aoConfirmar }: RecorteProps) {
  const [endereco, setEndereco] = React.useState("");
  const [medida, setMedida] = React.useState<Medida | null>(null);
  const [enquadro, setEnquadro] = React.useState<Enquadro>({ zoom: 1, x: 0, y: 0 });
  const [erro, setErro] = React.useState("");
  const [enviando, setEnviando] = React.useState(false);
  const elemento = React.useRef<HTMLImageElement>(null);
  const arrasto = React.useRef<{ x: number; y: number; enquadro: Enquadro } | null>(null);
  const dica = React.useId();

  React.useEffect(() => {
    setMedida(null);
    setErro("");
    setEnviando(false);
    if (!arquivo) return;
    const url = URL.createObjectURL(arquivo);
    setEndereco(url);
    return () => URL.revokeObjectURL(url);
  }, [arquivo]);

  function carregou() {
    const img = elemento.current;
    if (!img || !img.naturalWidth || !img.naturalHeight) return;
    const lida = { largura: img.naturalWidth, altura: img.naturalHeight };
    setMedida(lida);
    setEnquadro(centrado(lida));
  }

  const mover = (dx: number, dy: number) => medida && setEnquadro((atual) => limitar(medida, { ...atual, x: atual.x + dx, y: atual.y + dy }));
  const zoom = (valor: number) => medida && setEnquadro((atual) => aproximar(medida, atual, valor));

  function tecla(evento: React.KeyboardEvent) {
    const passo = evento.shiftKey ? PASSO_DA_SETA * 4 : PASSO_DA_SETA;
    const acoes: Record<string, () => void> = {
      // A seta leva o quadrado para aquele lado: a imagem anda ao contrário.
      ArrowLeft: () => mover(passo, 0),
      ArrowRight: () => mover(-passo, 0),
      ArrowUp: () => mover(0, passo),
      ArrowDown: () => mover(0, -passo),
      "+": () => zoom(enquadro.zoom + PASSO_DO_ZOOM),
      "=": () => zoom(enquadro.zoom + PASSO_DO_ZOOM),
      "-": () => zoom(enquadro.zoom - PASSO_DO_ZOOM),
    };
    const acao = acoes[evento.key];
    if (!acao) return;
    evento.preventDefault();
    acao();
  }

  async function confirmar() {
    const img = elemento.current;
    if (!img || !medida || enviando) return;
    setEnviando(true);
    setErro("");
    try {
      const recusa = await aoConfirmar(await desenhar(img, medida, enquadro));
      if (recusa) setErro(recusa);
    } catch (falha) {
      setErro(NAO_GRAVOU + " " + mensagemDe(falha));
    } finally {
      setEnviando(false);
    }
  }

  const fator = medida ? escala(medida, enquadro.zoom) : 1;

  return (
    <Janela
      aberta={arquivo !== null}
      titulo="Recortar avatar"
      largura={LARGURA_DO_RECORTE}
      aoFechar={aoCancelar}
      rodape={
        <>
          <Botao onClick={aoCancelar}>Cancelar</Botao>
          <Botao variante="primario" disabled={!medida || enviando} aria-busy={enviando || undefined} onClick={() => void confirmar()}>
            Confirmar
          </Botao>
        </>
      }
    >
      <div className="tw:flex tw:flex-col tw:items-center tw:gap-2">
        <div
          tabIndex={0}
          role="group"
          aria-label="Enquadramento"
          aria-describedby={dica}
          data-fx-recorte=""
          onKeyDown={tecla}
          onWheel={(evento) => zoom(enquadro.zoom + (evento.deltaY < 0 ? PASSO_DO_ZOOM : -PASSO_DO_ZOOM))}
          onPointerDown={(evento) => {
            evento.currentTarget.setPointerCapture(evento.pointerId);
            arrasto.current = { x: evento.clientX, y: evento.clientY, enquadro };
          }}
          onPointerMove={(evento) => {
            const inicio = arrasto.current;
            if (!inicio || !medida) return;
            setEnquadro(limitar(medida, { ...inicio.enquadro, x: inicio.enquadro.x + evento.clientX - inicio.x, y: inicio.enquadro.y + evento.clientY - inicio.y }));
          }}
          onPointerUp={() => (arrasto.current = null)}
          onPointerCancel={() => (arrasto.current = null)}
          style={{ width: VISOR, height: VISOR }}
          className="tw:relative tw:shrink-0 tw:cursor-move tw:touch-none tw:overflow-hidden tw:rounded-md tw:border tw:border-line-strong tw:bg-canvas tw:outline-none tw:focus-visible:shadow-foco"
        >
          {endereco && (
            <img
              ref={elemento}
              src={endereco}
              alt=""
              draggable={false}
              onLoad={carregou}
              onError={() => setErro(ILEGIVEL)}
              style={medida ? { width: medida.largura * fator, height: medida.altura * fator, transform: `translate(${enquadro.x}px, ${enquadro.y}px)` } : { visibility: "hidden" }}
              className="tw:absolute tw:top-0 tw:left-0 tw:max-w-none tw:origin-top-left tw:select-none"
            />
          )}
          {/* O avatar aparece redondo: o círculo mostra o que fica de fora. */}
          <span aria-hidden="true" className="tw:pointer-events-none tw:absolute tw:inset-0 tw:rounded-full tw:border tw:border-dashed tw:border-paper" />
        </div>
        <label className="tw:flex tw:w-full tw:items-center tw:gap-2 tw:text-muted">
          Zoom
          <input
            type="range"
            min={1}
            max={ZOOM_MAXIMO}
            step={0.01}
            value={enquadro.zoom}
            disabled={!medida}
            onChange={(evento) => zoom(Number(evento.currentTarget.value))}
            className="tw:min-w-0 tw:flex-1 tw:accent-accent"
          />
        </label>
        <p id={dica} className="tw:m-0 tw:text-center tw:text-muted">
          Arraste ou use as setas; + e − aproximam.
        </p>
        {erro && (
          <div className="tw:w-full">
            <Aviso tom="erro">{erro}</Aviso>
          </div>
        )}
      </div>
    </Janela>
  );
}

type Props = {
  fonte: Fonte;
  // O registro da janela: o de quem está na sessão.
  chave: string;
  login: string;
  comandos: Comando[] | undefined;
  hospede?: Hospede;
  // Quem está na sessão (o nome e o login), ao lado da imagem e acima de Trocar e Remover.
  children: React.ReactNode;
};

export function AvatarDoUsuario({ fonte, chave, login, comandos, hospede, children }: Props) {
  const [endereco, setEndereco] = React.useState("");
  const [escolhido, setEscolhido] = React.useState<File | null>(null);
  const [aviso, setAviso] = React.useState<{ tom: "erro" | "sucesso"; texto: string } | null>(null);
  const [removendo, setRemovendo] = React.useState(false);
  const seletor = React.useRef<HTMLInputElement>(null);
  const acoes = React.useRef<HTMLDivElement>(null);
  // Falso depois de pedir outro endereço, até uma imagem carregar.
  const podePedirDeNovo = React.useRef(true);
  const vivo = React.useRef(true);

  const nomes = new Set(comandos?.map((comando) => comando.nome));
  const podeTrocar = nomes.has("avatar");
  const removivel = nomes.has("semAvatar");

  const lerSessao = React.useCallback(async () => {
    if (!fonte.consultar) return;
    try {
      const sessao = await fonte.consultar("sessao", {}, Sessao);
      if (vivo.current) setEndereco(sessao.avatar ?? "");
    } catch {
      // Sem resposta, fica o que estava.
    }
  }, [fonte]);

  React.useEffect(() => {
    vivo.current = true;
    void lerSessao();
    return () => {
      vivo.current = false;
    };
  }, [lerSessao]);

  function mudou(texto: string) {
    setAviso({ tom: "sucesso", texto });
    void lerSessao();
    hospede?.avatarMudou?.();
  }

  function escolher(evento: React.ChangeEvent<HTMLInputElement>) {
    const arquivo = evento.currentTarget.files?.[0];
    // A mesma imagem pode ser escolhida de novo depois de cancelar.
    evento.currentTarget.value = "";
    if (!arquivo) return;
    if (!TIPOS_DO_AVATAR.includes(arquivo.type) || arquivo.size > TAMANHO_MAXIMO_DO_AVATAR) {
      setAviso({ tom: "erro", texto: FORA_DO_FORMATO });
      return;
    }
    setAviso(null);
    setEscolhido(arquivo);
  }

  async function enviar(imagem: File): Promise<string | undefined> {
    if (!fonte.comando) return NAO_GRAVOU;
    const resultado = await fonte.comando("avatar", chave, { imagem });
    if (!resultado.ok) return resultado.geral || resultado.erros?.["imagem"] || NAO_GRAVOU;
    // Ao fechar, o recorte devolve o foco ao Trocar avatar.
    setEscolhido(null);
    mudou("Avatar gravado.");
    return undefined;
  }

  async function remover() {
    if (!fonte.comando || removendo) return;
    setRemovendo(true);
    setAviso(null);
    try {
      const resultado = await fonte.comando("semAvatar", chave);
      if (resultado.ok) {
        // O Remover sai com a imagem: o foco fica no Trocar.
        acoes.current?.querySelector<HTMLElement>("[data-fx-trocar-avatar]")?.focus();
        mudou("Avatar removido.");
      } else setAviso({ tom: "erro", texto: resultado.geral || NAO_REMOVEU });
    } catch (falha) {
      setAviso({ tom: "erro", texto: NAO_REMOVEU + " " + mensagemDe(falha) });
    } finally {
      setRemovendo(false);
    }
  }

  return (
    <div className="tw:flex tw:min-w-0 tw:flex-1 tw:items-center tw:gap-3">
      <Avatar
        aria-hidden="true"
        data-fx-avatar-da-janela=""
        onLoadingStatusChange={(situacao) => {
          if (situacao === "loaded") podePedirDeNovo.current = true;
          // O endereço venceu, ou não carregou: pede outro à sessão, uma vez até carregar.
          if (situacao !== "error" || !endereco || !podePedirDeNovo.current) return;
          podePedirDeNovo.current = false;
          void lerSessao();
        }}
        className="tw:grid tw:size-14 tw:shrink-0 tw:place-items-center tw:overflow-hidden tw:rounded-full tw:bg-accent tw:text-ficha-titulo tw:font-semibold tw:uppercase tw:text-on-accent"
      >
        {endereco && <AvatarImage src={endereco} alt="" className="tw:size-full tw:object-cover" />}
        <AvatarFallback>{login.charAt(0)}</AvatarFallback>
      </Avatar>
      <div className="tw:min-w-0 tw:flex-1">
        {children}
        {podeTrocar && (
          <div ref={acoes} className="tw:-ml-2.5 tw:flex tw:flex-wrap tw:items-center">
            <input ref={seletor} type="file" accept={TIPOS_DO_AVATAR.join(",")} hidden tabIndex={-1} data-fx-avatar-arquivo="" onChange={escolher} />
            <Botao variante="discreto" data-fx-trocar-avatar="" onClick={() => seletor.current?.click()}>
              Trocar avatar
            </Botao>
            {removivel && (
              <Botao
                variante="discreto"
                disabled={!endereco || removendo}
                motivo={endereco ? undefined : SEM_AVATAR}
                aria-busy={removendo || undefined}
                onClick={() => void remover()}
              >
                Remover avatar
              </Botao>
            )}
          </div>
        )}
        {aviso && <Aviso tom={aviso.tom}>{aviso.texto}</Aviso>}
      </div>
      <Recorte arquivo={escolhido} aoCancelar={() => setEscolhido(null)} aoConfirmar={enviar} />
    </div>
  );
}
