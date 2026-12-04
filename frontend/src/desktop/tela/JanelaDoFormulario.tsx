// A janela de inclusão e edição de uma tela de lista: carrega o formulário, mostra o erro
// no campo e grava. Gravar é a ação principal da janela e responde ao atalho de gravar.
import * as React from "react";
import { ATALHOS } from "../atalhos";
import { Aviso } from "../componentes/Aviso";
import { Botao } from "../componentes/Botao";
import { AreaDeTexto, Campo, Entrada } from "../componentes/Campo";
import { Escolha } from "../componentes/Escolha";
import { Janela, useJanela } from "../componentes/Janela";
import { mensagemDe, type CampoDoFormulario, type Fonte, type Formulario } from "./contrato";

type Props = {
  fonte: Fonte;
  aberta: boolean;
  chave: string;
  titulo: string;
  largura?: number;
  aoFechar: () => void;
  aoGravar: (chave: string) => void;
};

function Controle({ campo, aoMudar }: { campo: CampoDoFormulario; aoMudar: () => void }) {
  if (campo.tipo === "escolha") {
    return (
      <Escolha
        opcoes={campo.opcoes ?? []}
        defaultValue={campo.valor}
        required={campo.obrigatorio}
        readOnly={campo.somenteLeitura}
        aoMudar={aoMudar}
      />
    );
  }
  if (campo.tipo === "area") {
    return (
      <AreaDeTexto
        defaultValue={campo.valor}
        required={campo.obrigatorio}
        readOnly={campo.somenteLeitura}
        onValueChange={aoMudar}
      />
    );
  }
  return (
    <Entrada
      defaultValue={campo.valor}
      numero={campo.tipo === "numero"}
      placeholder={campo.tipo === "data" ? "dd/mm/aaaa" : undefined}
      required={campo.obrigatorio}
      readOnly={campo.somenteLeitura}
      onValueChange={aoMudar}
    />
  );
}

function Cancelar() {
  const janela = useJanela();
  return <Botao onClick={janela.pedirFechamento}>Cancelar</Botao>;
}

export function JanelaDoFormulario({ fonte, aberta, chave, titulo, largura, aoFechar, aoGravar }: Props) {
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
        "input:not([type='hidden']):not([readonly]):not([disabled]), textarea:not([readonly]), [data-slot='select-trigger']:not([data-readonly])",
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
      setErros(resultado.erros);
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

  return (
    <Janela
      aberta={aberta}
      titulo={titulo}
      largura={largura}
      suja={suja}
      aoFechar={aoFechar}
      rodape={
        <>
          <Cancelar />
          <Botao
            type="submit"
            form={idDoFormulario}
            variante="primario"
            icone="gravar"
            atalho={ATALHOS.gravar}
            disabled={!dados || gravando || !podeGravar}
            motivo={dados && !podeGravar ? dados.gravar.motivo : undefined}
            aria-busy={gravando || undefined}
          >
            Gravar
          </Botao>
        </>
      }
    >
      {falha ? (
        <Aviso tom="erro">{falha}</Aviso>
      ) : !dados ? (
        <p aria-busy="true" className="tw:text-muted">
          Carregando…
        </p>
      ) : (
        <form ref={formulario} id={idDoFormulario} onSubmit={gravar} className="tw:flex tw:flex-col tw:gap-3">
          {geral && <Aviso tom="erro">{geral}</Aviso>}
          <div className="tw:grid tw:grid-cols-2 tw:gap-x-3 tw:gap-y-2">
            {dados.campos.map((campo) =>
              campo.tipo === "oculto" ? (
                <input key={campo.id} type="hidden" name={campo.id} defaultValue={campo.valor} />
              ) : (
                <Campo
                  key={campo.id}
                  nome={campo.id}
                  rotulo={campo.rotulo}
                  erro={erros[campo.id]}
                  descricao={campo.descricao}
                  className={campo.tipo === "numero" || campo.tipo === "data" || campo.tipo === "escolha" ? undefined : "tw:col-span-2"}
                >
                  <Controle campo={campo} aoMudar={() => mudou(campo.id)} />
                </Campo>
              ),
            )}
          </div>
        </form>
      )}
    </Janela>
  );
}
