// A janela de um comando da ficha (Juntar...) ou da lista (Inativar as linhas marcadas). Pede os campos do comando, envia e mostra o
// que o servidor responde: o erro no campo, o erro geral, ou a pergunta de confirmação. Só
// quem confirma a pergunta grava: o mesmo envio vai de novo, com confirmado=S.
import * as React from "react";
import { Aviso } from "../componentes/Aviso";
import { Botao } from "../componentes/Botao";
import { Campo } from "../componentes/Campo";
import { Janela, useJanela } from "../componentes/Janela";
import { mensagemDe, type Comando, type Fonte } from "./contrato";
import { ControleDoCampo } from "./ControleDoCampo";

type Props = {
  fonte: Fonte;
  chave: string;
  // No comando da lista: as linhas marcadas e a aba em que ele está.
  chaves?: string[];
  aba?: string;
  // null: fechada.
  comando: Comando | null;
  aoFechar: () => void;
  // O comando gravou; a chave é o registro que a ficha passa a mostrar.
  aoConcluir: (chave: string) => void;
};

function Cancelar() {
  const janela = useJanela();
  return <Botao onClick={janela.pedirFechamento}>Cancelar</Botao>;
}

export function JanelaDoComando({ fonte, chave, chaves, aba, comando, aoFechar, aoConcluir }: Props) {
  const idDoFormulario = React.useId();
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [geral, setGeral] = React.useState("");
  const [pergunta, setPergunta] = React.useState("");
  const [enviando, setEnviando] = React.useState(false);
  // O que foi enviado e o servidor perguntou: a confirmação manda o mesmo.
  const enviado = React.useRef<Record<string, string>>({});

  async function enviar(dados: Record<string, string>) {
    if (!comando || !fonte.comando || enviando) return;
    setEnviando(true);
    setGeral("");
    try {
      const resultado = await fonte.comando(comando.nome, chave, aba ? { ...dados, aba } : dados, chaves);
      if (resultado.ok) {
        if (resultado.arquivo) {
          // A rota vale uma vez. O pedido seguinte passa pelo comando de novo.
          const abriu = window.open(resultado.arquivo.rota, "_blank");
          if (!abriu) {
            setGeral("O navegador bloqueou o arquivo. Permita a abertura e peça de novo.");
            setEnviando(false);
            return;
          }
        }
        aoConcluir(resultado.chave);
        return;
      }
      enviado.current = dados;
      setErros(resultado.erros ?? {});
      setGeral(resultado.geral ?? "");
      setPergunta(resultado.confirmar ?? "");
    } catch (erro) {
      setGeral(mensagemDe(erro));
    }
    setEnviando(false);
  }

  // Abriu de novo: nada da vez anterior vale. Comando sem campos vai direto ao servidor.
  React.useEffect(() => {
    setErros({});
    setGeral("");
    setPergunta("");
    setEnviando(false);
    if (comando && !comando.campos?.length) void enviar({});
    // enviar muda a cada desenho; só a abertura dispara.
  }, [comando]);

  function submeter(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    const dados: Record<string, string> = {};
    for (const [nome, valor] of new FormData(evento.currentTarget)) {
      if (typeof valor === "string") dados[nome] = valor;
    }
    void enviar(dados);
  }

  return (
    <Janela
      aberta={comando !== null}
      titulo={comando?.rotulo ?? ""}
      aoFechar={aoFechar}
      rodape={
        <>
          <Cancelar />
          {pergunta ? (
            <Botao
              autoFocus
              variante="perigo"
              disabled={enviando}
              aria-busy={enviando || undefined}
              onClick={() => void enviar({ ...enviado.current, confirmado: "S" })}
            >
              Confirmar
            </Botao>
          ) : (
            // Sem campos não há o que continuar: o envio já saiu ao abrir.
            comando?.campos?.length ? (
              <Botao type="submit" form={idDoFormulario} variante="primario" disabled={enviando} aria-busy={enviando || undefined}>
                Continuar
              </Botao>
            ) : null
          )}
        </>
      }
    >
      <form id={idDoFormulario} onSubmit={submeter} className="tw:flex tw:flex-col tw:gap-3">
        {geral && <Aviso tom="erro">{geral}</Aviso>}
        {pergunta ? (
          <Aviso tom="atencao">{pergunta}</Aviso>
        ) : (
          comando?.campos?.map((campo) => (
            <Campo key={campo.id} nome={campo.id} rotulo={campo.rotulo} erro={erros[campo.id]}>
              <ControleDoCampo
                campo={campo}
                aoMudar={() => setErros(({ [campo.id]: _corrigido, ...outros }) => outros)}
              />
            </Campo>
          ))
        )}
        {enviando && !comando?.campos?.length && !pergunta && <p className="tw:text-muted">Conferindo…</p>}
      </form>
    </Janela>
  );
}
