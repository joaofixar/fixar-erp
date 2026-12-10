// A célula editável da lista (ADR 0025): o controle do campo da ficha, no lugar do texto.
// Enter grava; na escolha, escolher grava. Grava na hora, sem passar pela ficha. Esc e Tab
// saem pela Grade, sem gravar.
import * as React from "react";
import { ControleDoCampo } from "./ControleDoCampo";
import { mensagemDe, type Coluna, type Fonte } from "./contrato";

type Props = {
  // O celula/ da Fonte.
  pedir: NonNullable<Fonte["celula"]>;
  aba: string;
  coluna: Coluna & { editavel: NonNullable<Coluna["editavel"]> };
  chave: string;
  // O que a célula mostra agora. Na escolha é o rótulo da opção.
  texto: string;
  sair: () => void;
  aoGravar: (celula: string) => void;
  aoFalhar: (erro: string) => void;
};

export function CelulaEditavel({ pedir, aba, coluna, chave, texto, sair, aoGravar, aoFalhar }: Props) {
  const { editavel } = coluna;
  const escolha = editavel.tipo === "escolha";
  const inicial = escolha ? (editavel.opcoes?.find((opcao) => opcao.rotulo === texto)?.valor ?? texto) : texto;
  const valor = React.useRef(inicial);
  const [gravando, setGravando] = React.useState(false);

  async function gravar(novo: string) {
    if (gravando) return;
    if (novo === inicial) return sair();
    setGravando(true);
    let erro: string;
    try {
      const resposta = await pedir(chave, coluna.id, novo, aba);
      if (resposta.ok) return aoGravar(resposta.celula);
      erro = resposta.erro;
    } catch (falha) {
      erro = mensagemDe(falha);
    }
    aoFalhar(erro);
  }

  return (
    <div
      role="group"
      aria-label={coluna.rotulo}
      aria-busy={gravando || undefined}
      onKeyDown={(evento) => {
        if (evento.key === "Enter" && !escolha) {
          evento.preventDefault();
          void gravar(valor.current);
        }
      }}
    >
      <ControleDoCampo
        campo={{
          id: coluna.id,
          rotulo: coluna.rotulo,
          tipo: editavel.tipo,
          valor: inicial,
          opcoes: editavel.opcoes,
          casas: editavel.casas,
          maximo: editavel.maximo,
          maiusculas: editavel.maiusculas,
          somenteLeitura: gravando,
        }}
        exigir={false}
        aoMudar={(novo) => {
          valor.current = novo;
          if (escolha) void gravar(novo);
        }}
      />
    </div>
  );
}
