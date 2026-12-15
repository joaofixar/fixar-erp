// A janela de inclusão e edição de uma tela de lista: carrega o formulário, mostra o erro
// no campo e grava. Gravar é a ação principal da janela e responde ao atalho de gravar.
// Na bancada (ADR 0050) o mesmo formulário vai para o inspetor, numa coluna só, no lugar da
// janela: EdicaoNoInspetor. A lógica de ler, gravar e marcar suja é a mesma (useFormulario).
import * as React from "react";
import { ATALHOS } from "../atalhos";
import { Aviso } from "../componentes/Aviso";
import { Carregando } from "../componentes/Carregando";
import { Botao } from "../componentes/Botao";
import { Campo } from "../componentes/Campo";
import { createPortal } from "react-dom";
import { Janela, useJanela } from "../componentes/Janela";
import { mensagemDe, type Fonte, type Formulario } from "./contrato";
import { ControleDoCampo, dicaDoCampo } from "./ControleDoCampo";

type Props = {
  fonte: Fonte;
  aberta: boolean;
  chave: string;
  titulo: string;
  largura?: number;
  aoFechar: () => void;
  aoGravar: (chave: string) => void;
};

function Cancelar() {
  const janela = useJanela();
  return <Botao onClick={janela.pedirFechamento}>Cancelar</Botao>;
}

function useFormulario(fonte: Fonte, aberta: boolean, chave: string, aoGravar: (chave: string) => void) {
  const idDoFormulario = React.useId();
  const [dados, setDados] = React.useState<Formulario | null>(null);
  const [falha, setFalha] = React.useState("");
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [geral, setGeral] = React.useState("");
  const [gravando, setGravando] = React.useState(false);
  const [suja, setSuja] = React.useState(false);

  React.useEffect(() => {
    if (!aberta) return;
    let vivo = true;
    setDados(null);
    setFalha("");
    setErros({});
    setGeral("");
    setGravando(false);
    setSuja(false);
    fonte.formulario(chave).then(
      (lidos) => vivo && setDados(lidos),
      (erro: unknown) => vivo && setFalha(mensagemDe(erro)),
    );
    return () => {
      vivo = false;
    };
  }, [fonte, aberta, chave]);

  // A janela abre antes de o formulário chegar. Quando ele chega, o foco vai para o
  // primeiro campo que se edita.
  const formulario = React.useRef<HTMLFormElement>(null);
  React.useEffect(() => {
    if (!dados) return;
    formulario.current
      ?.querySelector<HTMLElement>(
        "input:not([type='hidden']):not([readonly]):not([disabled]), textarea:not([readonly]), [data-slot='select-trigger']:not([data-readonly]), [data-fx-lupa]",
      )
      ?.focus();
  }, [dados]);

  async function gravar(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    if (!dados || gravando) return;
    setGravando(true);
    setGeral("");
    try {
      const resultado = await fonte.gravar(dados.chave, new FormData(evento.currentTarget));
      if (resultado.ok) {
        aoGravar(resultado.chave);
        return;
      }
      setErros(resultado.erros ?? {});
      setGeral(resultado.geral ?? "");
    } catch (erro) {
      setGeral(mensagemDe(erro));
    }
    setGravando(false);
  }

  function mudou(id: string) {
    setSuja(true);
    // Quem mexe no campo já está corrigindo: o erro do servidor sai dele.
    setErros((atuais) => {
      if (!(id in atuais)) return atuais;
      const { [id]: _corrigido, ...outros } = atuais;
      return outros;
    });
  }

  const podeGravar = dados?.gravar.permitido ?? false;
  return { idDoFormulario, dados, falha, erros, geral, gravando, suja, formulario, gravar, mudou, podeGravar };
}

type Formulando = ReturnType<typeof useFormulario>;

function CorpoDoFormulario({ fonte, f, colunas }: { fonte: Fonte; f: Formulando; colunas: 1 | 2 }) {
  const { falha, dados, formulario, idDoFormulario, gravar, geral, erros, mudou } = f;
  if (falha) return <Aviso tom="erro">{falha}</Aviso>;
  if (!dados) return <Carregando />;
  return (
    <form ref={formulario} id={idDoFormulario} onSubmit={gravar} className="tw:flex tw:flex-col tw:gap-3">
      {geral && <Aviso tom="erro">{geral}</Aviso>}
      <div className={colunas === 2 ? "tw:grid tw:grid-cols-2 tw:gap-x-3 tw:gap-y-2" : "tw:flex tw:flex-col tw:gap-2"}>
        {dados.campos.map((campo) =>
          campo.tipo === "oculto" ? (
            <input key={campo.id} type="hidden" name={campo.id} defaultValue={campo.valor} />
          ) : (
            <Campo
              key={campo.id}
              nome={campo.id}
              rotulo={campo.rotulo}
              erro={erros[campo.id]}
              descricao={dicaDoCampo(campo, dados.chave !== "")}
              aoLado={colunas === 1}
              className={colunas === 2 && (campo.tipo === "texto" || campo.tipo === "area" || campo.tipo === "busca") ? "tw:col-span-2" : undefined}
            >
              <ControleDoCampo campo={campo} fonte={fonte} aoMudar={() => mudou(campo.id)} />
            </Campo>
          ),
        )}
      </div>
    </form>
  );
}

function BotaoGravar({ f }: { f: Formulando }) {
  const { idDoFormulario, dados, gravando, podeGravar } = f;
  return (
    <Botao
      type="submit"
      form={idDoFormulario}
      variante="primario"
      atalho={ATALHOS.gravar}
      disabled={!dados || gravando || !podeGravar}
      motivo={dados && !podeGravar ? dados.gravar.motivo : undefined}
      aria-busy={gravando || undefined}
    >
      Gravar
    </Botao>
  );
}

export function JanelaDoFormulario({ fonte, aberta, chave, titulo, largura, aoFechar, aoGravar }: Props) {
  const f = useFormulario(fonte, aberta, chave, aoGravar);
  return (
    <Janela
      aberta={aberta}
      titulo={titulo}
      largura={largura}
      suja={f.suja}
      aoFechar={aoFechar}
      rodape={
        <>
          <Cancelar />
          <BotaoGravar f={f} />
        </>
      }
    >
      <CorpoDoFormulario fonte={fonte} f={f} colunas={2} />
    </Janela>
  );
}

/**
 * A edição na bancada: o formulário no inspetor da aba, numa coluna, com Gravar e Cancelar no
 * pé. Com alteração não gravada, Cancelar e Esc perguntam antes de descartar, como a janela.
 */
export function EdicaoNoInspetor({ fonte, no, chave, titulo, aoFechar, aoGravar }: Omit<Props, "aberta" | "largura"> & { no: HTMLElement }) {
  const f = useFormulario(fonte, true, chave, aoGravar);
  const [perguntando, setPerguntando] = React.useState(false);
  const pedirFechamento = () => (f.suja ? setPerguntando(true) : aoFechar());
  return createPortal(
    <div
      data-fx-edicao-no-inspetor={chave || "novo"}
      className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col"
      onKeyDown={(evento) => {
        if (evento.key !== "Escape") return;
        evento.stopPropagation();
        pedirFechamento();
      }}
    >
      <p className="tw:m-0 tw:truncate tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2 tw:font-semibold" title={titulo}>
        {titulo}
        {f.suja && (
          <span data-fx-alterada="" className="tw:ml-2 tw:inline-flex tw:items-center tw:gap-1 tw:text-cromado-rotulo tw:font-medium tw:text-atencao">
            <span aria-hidden className="tw:size-1.5 tw:rounded-full tw:bg-atencao" />
            alterada
          </span>
        )}
      </p>
      <div className="tw:min-h-0 tw:flex-1 tw:overflow-auto tw:px-2.5 tw:py-2">
        <CorpoDoFormulario fonte={fonte} f={f} colunas={1} />
      </div>
      <div className="tw:flex tw:flex-wrap tw:items-center tw:gap-1.5 tw:border-0 tw:border-t tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2">
        {perguntando ? (
          <>
            <span className="tw:mr-auto tw:text-muted">Descartar as alterações?</span>
            <Botao onClick={() => setPerguntando(false)}>Continuar editando</Botao>
            <Botao variante="perigo" onClick={aoFechar}>
              Descartar
            </Botao>
          </>
        ) : (
          <>
            <BotaoGravar f={f} />
            <Botao onClick={pedirFechamento}>Cancelar</Botao>
          </>
        )}
      </div>
    </div>,
    no,
  );
}
