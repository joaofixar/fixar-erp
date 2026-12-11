// A lista filha da ficha (Contatos do cliente, Acessos do perfil): a lista de outra tela, já
// recortada pelo registro, servida pela rota que o formulário do pai mandou. Com edicao
// 'janela', o registro filho abre numa janela sobre a lista. Com 'aoLado', o formulário fica
// ao lado da lista e se esvazia depois de gravar, pronto para o próximo. O comando do
// registro (Abrir arquivo em Documentos) fica nesse formulário e entrega o arquivo do mesmo
// jeito que o comando da ficha.
//
// Quando o servidor diz que o pai mudou (atualizarPai, os totais do pedido), a ficha é avisada.
import { useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import { Aviso } from "../componentes/Aviso";
import { Botao } from "../componentes/Botao";
import { Campo } from "../componentes/Campo";
import { GUARDADO, mensagemDe, type Comando, type Fonte, type Formulario, type Gravacao } from "./contrato";
import { ControleDoCampo, dicaDoCampo } from "./ControleDoCampo";
import { JanelaDoComando, reservarAbaDoComando } from "./JanelaDoComando";
import { TelaDeLista } from "./TelaDeLista";

export type Filha = NonNullable<Formulario["filhas"]>[number];

function avisandoOPai(filha: Fonte, aoMudarPai: () => void): Fonte {
  const avisar = (resultado: Gravacao) => {
    if (resultado.ok && resultado.atualizarPai) aoMudarPai();
    return resultado;
  };
  const comando = filha.comando;
  return {
    ...filha,
    gravar: (chave, dados) => filha.gravar(chave, dados).then(avisar),
    ...(comando ? { comando: (nome: string, chave: string, dados?: Record<string, string>, chaves?: string[]) => comando(nome, chave, dados, chaves).then(avisar) } : {}),
  };
}

type Props = {
  fonte: Fonte;
  filha: Filha;
  // Fica numa ref: a fonte da filha não nasce de novo a cada desenho da ficha.
  aoMudarPai: React.RefObject<() => void>;
};

export function ListaFilha({ fonte, filha, aoMudarPai }: Props) {
  const daFilha = React.useMemo(
    () => (fonte.daRota ? avisandoOPai(fonte.daRota(filha.rota), () => aoMudarPai.current()) : null),
    [fonte, filha.rota, aoMudarPai],
  );
  // O registro no formulário ao lado; a versão faz o formulário nascer vazio de novo.
  const [aoLado, setAoLado] = React.useState({ chave: "", versao: 0 });
  const abrirAoLado = (chave: string) => setAoLado((antes) => ({ chave, versao: antes.versao + 1 }));

  if (!daFilha) return <Aviso tom="erro">Esta tela não sabe abrir a lista {filha.rotulo}.</Aviso>;
  if (filha.edicao === "janela") return <TelaDeLista fonte={daFilha} tomarFoco={false} />;
  return (
    <div className="tw:flex tw:h-full tw:min-h-0 tw:gap-3">
      <div className="tw:min-w-0 tw:flex-1">
        <TelaDeLista fonte={daFilha} tomarFoco={false} aoAbrir={abrirAoLado} />
      </div>
      <FormularioAoLado key={aoLado.versao} fonte={daFilha} chave={aoLado.chave} aoTerminar={() => abrirAoLado("")} />
    </div>
  );
}

function FormularioAoLado({ fonte, chave, aoTerminar }: { fonte: Fonte; chave: string; aoTerminar: () => void }) {
  const guardado = useQueryClient();
  const consulta = useQuery({ queryKey: GUARDADO.formulario(fonte, chave), queryFn: () => fonte.formulario(chave), gcTime: 0 });
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [geral, setGeral] = React.useState("");
  const [gravando, setGravando] = React.useState(false);
  const [comandoAberto, setComandoAberto] = React.useState<Comando | null>(null);
  // Aba em branco do comando sem campos: nasce no clique, a janela aponta a rota ou a fecha.
  const [abaDoArquivo, setAbaDoArquivo] = React.useState<Window | null>(null);
  // Comando age sobre o registro gravado. Com alteração pendente, a pessoa grava ou descarta antes.
  const [suja, setSuja] = React.useState(false);
  const dados = consulta.data;
  React.useEffect(() => {
    setSuja(false);
  }, [chave]);

  async function gravar(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    if (!dados || gravando) return;
    setGravando(true);
    setGeral("");
    try {
      const resultado = await fonte.gravar(dados.chave, new FormData(evento.currentTarget));
      if (resultado.ok) {
        void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
        aoTerminar();
        return;
      }
      setErros(resultado.erros ?? {});
      setGeral(resultado.geral ?? "");
    } catch (erro) {
      setGeral(mensagemDe(erro));
    }
    setGravando(false);
  }

  const podeGravar = dados?.gravar.permitido ?? false;

  function concluirComando(outra: string) {
    setAbaDoArquivo(null);
    setComandoAberto(null);
    // Chave vazia: o registro saiu (Excluir). A lista se atualiza e o formulário volta à inclusão.
    if (outra === "") {
      void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
      aoTerminar();
    }
  }

  return (
    <section
      aria-label={chave ? "Alterar registro" : "Incluir registro"}
      className="tw:flex tw:w-80 tw:shrink-0 tw:flex-col tw:gap-3 tw:overflow-auto tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:p-3"
    >
      <h2 className="tw:font-semibold">{chave ? "Alterar" : "Incluir"}</h2>
      {consulta.error ? (
        <Aviso tom="erro">{mensagemDe(consulta.error)}</Aviso>
      ) : !dados ? (
        <p aria-busy="true" className="tw:text-muted">
          Carregando…
        </p>
      ) : (
        <form onSubmit={gravar} noValidate className="tw:flex tw:flex-col tw:gap-2">
          {geral && <Aviso tom="erro">{geral}</Aviso>}
          {dados.campos.map((campo) =>
            campo.tipo === "oculto" ? (
              <input key={campo.id} type="hidden" name={campo.id} defaultValue={campo.valor} />
            ) : (
              <Campo key={campo.id} nome={campo.id} rotulo={campo.rotulo} obrigatorio={campo.obrigatorio} erro={erros[campo.id]} descricao={dicaDoCampo(campo, dados.chave !== "")}>
                <ControleDoCampo
                  campo={campo}
                  fonte={fonte}
                  exigir={false}
                  // Quem mexe no campo já está corrigindo: o erro do servidor sai dele.
                  aoMudar={() => {
                    setSuja(true);
                    setErros(({ [campo.id]: _corrigido, ...outros }) => outros);
                  }}
                />
              </Campo>
            ),
          )}
          {chave && dados.comandos && dados.comandos.length > 0 && (
            <div role="group" aria-label="Ações" className="tw:flex tw:flex-wrap tw:gap-1.5">
              {dados.comandos.map((comando) => (
                <Botao
                  key={comando.nome}
                  type="button"
                  variante={comando.perigo ? "perigo" : "padrao"}
                  disabled={!comando.permitido.permitido || suja}
                  motivo={suja ? "Grave ou descarte as alterações antes." : comando.permitido.motivo}
                  onClick={() => {
                    setAbaDoArquivo(reservarAbaDoComando(comando));
                    setComandoAberto(comando);
                  }}
                >
                  {comando.rotulo}
                </Botao>
              ))}
            </div>
          )}
          <div className="tw:flex tw:justify-end tw:gap-1.5">
            {chave && <Botao type="button" onClick={aoTerminar}>Cancelar</Botao>}
            <Botao
              type="submit"
              variante="primario"
              disabled={gravando || !podeGravar}
              motivo={podeGravar ? undefined : dados.gravar.motivo}
              aria-busy={gravando || undefined}
            >
              Gravar
            </Botao>
          </div>
        </form>
      )}
      <JanelaDoComando
        fonte={fonte}
        chave={dados?.chave ?? chave}
        abaDoArquivo={abaDoArquivo}
        comando={comandoAberto}
        aoFechar={() => {
          setAbaDoArquivo(null);
          setComandoAberto(null);
        }}
        aoConcluir={concluirComando}
      />
    </section>
  );
}
