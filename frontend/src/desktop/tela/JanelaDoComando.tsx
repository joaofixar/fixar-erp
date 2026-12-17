// A janela de um comando da ficha (Juntar...) ou da lista (Inativar as linhas marcadas). Pede os campos do comando, envia e mostra o
// que o servidor responde: o erro no campo, o erro geral, ou a pergunta de confirmação. Só
// quem confirma a pergunta grava: o mesmo envio vai de novo, com confirmado=S.
//
// Arquivo na resposta abre a rota numa aba do navegador. A aba nasce no clique que envia — sem
// campos, o botão do comando; com campos, Continuar — porque depois do await o navegador bloqueia.
// Sem arquivo, ou se o comando falha, a aba fecha e a rota de uso único não é pedida. Se o
// navegador não deu a aba, o nome do arquivo fica na resposta para abrir a mesma rota.
import * as React from "react";
import { Aviso } from "../componentes/Aviso";
import { Botao } from "../componentes/Botao";
import { Campo } from "../componentes/Campo";
import { Janela, useJanela } from "../componentes/Janela";
import { CONTINUACOES, type CargaDaContinuacao } from "../livres/continuacoes";
import { mensagemDe, type Comando, type Fonte } from "./contrato";
import { ControleDoCampo, dicaDoCampo } from "./ControleDoCampo";

type Props = {
  fonte: Fonte;
  chave: string;
  // No comando da lista: as linhas marcadas e a aba em que ele está.
  chaves?: string[];
  aba?: string;
  // Aberta no clique do comando sem campos. null: ainda não houve clique, o comando pede campos,
  // ou o navegador bloqueou.
  abaDoArquivo: Window | null;
  // null: fechada.
  comando: Comando | null;
  aoFechar: () => void;
  // O comando gravou; a chave é o registro que a ficha passa a mostrar.
  aoConcluir: (chave: string) => void;
  // O comando criou um registro de outra tela: abre a ficha dele.
  aoAbrir?: (abrir: { chave: string; titulo: string; rota: string }) => void;
  // As continuações no navegador; o teste troca.
  continuacoes?: Record<string, CargaDaContinuacao>;
};

// A continuação terminou: o texto fica na janela até a pessoa fechar.
type Desfecho = { ok: boolean; texto: string; chave: string };

type Entrega = { nome: string; rota: string; chave: string };

function prepararAba(aba: Window) {
  try {
    aba.document.title = "Aguarde…";
    aba.document.body.textContent = "Aguarde…";
  } catch {
    // A aba segue; o texto é só a espera.
  }
}

// Sem campos o clique já envia, então a aba tem de nascer nele. Com campos, nasce no Continuar.
// Só o comando que devolve arquivo reserva aba: nos outros ela abriria e fecharia em branco.
export function reservarAbaDoComando(comando: Comando): Window | null {
  if (!comando.arquivo || comando.campos?.length) return null;
  const aba = window.open("about:blank", "_blank");
  if (aba) prepararAba(aba);
  return aba;
}

function fecharSeEmBranco(aba: Window | null) {
  if (!aba || aba.closed) return;
  let emBranco = false;
  try {
    const href = aba.location.href;
    emBranco = href === "about:blank" || href === "";
  } catch {
    emBranco = false;
  }
  if (!emBranco) return;
  aba.close();
  window.focus();
}

// Na continuação, fechar no meio não para o que já saiu para o legado: o botão espera o fim.
function Cancelar({ rotulo = "Cancelar", disabled = false }: { rotulo?: string; disabled?: boolean }) {
  const janela = useJanela();
  return (
    <Botao onClick={janela.pedirFechamento} disabled={disabled}>
      {rotulo}
    </Botao>
  );
}

export function JanelaDoComando({ fonte, chave, chaves, aba, abaDoArquivo, comando, aoFechar, aoConcluir, aoAbrir, continuacoes = CONTINUACOES }: Props) {
  const idDoFormulario = React.useId();
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [geral, setGeral] = React.useState("");
  const [pergunta, setPergunta] = React.useState("");
  const [enviando, setEnviando] = React.useState(false);
  const [entrega, setEntrega] = React.useState<Entrega | null>(null);
  const [andamento, setAndamento] = React.useState("");
  const [desfecho, setDesfecho] = React.useState<Desfecho | null>(null);
  // O que foi enviado e o servidor perguntou: a confirmação manda o mesmo.
  const enviado = React.useRef<Record<string, string | File>>({});
  const abaAberta = React.useRef<Window | null>(null);
  // Sobe quando a janela fecha no meio do envio: a resposta atrasada não abre aba nem pinta erro velho.
  const pedido = React.useRef(0);

  function soltarAba() {
    const aberta = abaAberta.current;
    abaAberta.current = null;
    fecharSeEmBranco(aberta);
  }

  function tomarAba(abaDoClique: Window | null, doGesto: boolean) {
    if (abaAberta.current && !abaAberta.current.closed) return;
    const doClique = abaDoClique && !abaDoClique.closed ? abaDoClique : null;
    const nova = doClique ?? (doGesto && comando?.arquivo ? window.open("about:blank", "_blank") : null);
    if (nova && !doClique) prepararAba(nova);
    abaAberta.current = nova;
  }

  // A reservada já nasceu no clique: apontá-la para a rota não pede de novo se o navegador a bloqueou.
  function abrirRota(rota: string): boolean {
    const reservada = abaAberta.current;
    abaAberta.current = null;
    if (reservada && !reservada.closed) {
      try {
        reservada.location.href = rota;
        return true;
      } catch {
        fecharSeEmBranco(reservada);
      }
    } else {
      fecharSeEmBranco(reservada);
    }
    return window.open(rota, "_blank") !== null;
  }

  async function enviar(dados: Record<string, string | File>, abaDoClique: Window | null, doGesto: boolean) {
    if (!comando || !fonte.comando || (doGesto && enviando)) {
      fecharSeEmBranco(abaDoClique);
      return;
    }
    const id = ++pedido.current;
    tomarAba(abaDoClique, doGesto);
    setEnviando(true);
    setGeral("");
    setEntrega(null);
    try {
      const resultado = await fonte.comando(comando.nome, chave, aba ? { ...dados, aba } : dados, chaves);
      if (pedido.current !== id) return;
      if (resultado.ok) {
        const arquivo = resultado.arquivo;
        if (arquivo && arquivo.rota !== "") {
          if (abrirRota(arquivo.rota)) {
            aoConcluir(resultado.chave);
            return;
          }
          setEntrega({ nome: arquivo.nome, rota: arquivo.rota, chave: resultado.chave });
          setEnviando(false);
          return;
        }
        soltarAba();
        if (resultado.abrir) aoAbrir?.(resultado.abrir);
        const continuar = resultado.continuar;
        if (continuar) {
          await seguir(id, continuar.nome, continuar.chaves, resultado.chave);
          return;
        }
        if (resultado.mensagem) {
          // O resumo fica na janela; Fechar recarrega a lista.
          setDesfecho({ ok: true, texto: resultado.mensagem, chave: resultado.chave });
          setEnviando(false);
          return;
        }
        aoConcluir(resultado.chave);
        return;
      }
      soltarAba();
      enviado.current = dados;
      setErros(resultado.erros ?? {});
      setGeral(resultado.geral ?? "");
      setPergunta(resultado.confirmar ?? "");
    } catch (erro) {
      if (pedido.current !== id) return;
      soltarAba();
      setGeral(mensagemDe(erro));
    }
    setEnviando(false);
  }

  // O servidor conferiu e gravou; o resto roda aqui. A janela mostra o andamento e, no fim, o
  // que aconteceu; fechar recarrega a lista, porque a continuação mudou dados.
  async function seguir(id: number, nome: string, chavesDaContinuacao: string[], chaveDoComando: string) {
    const carga = continuacoes[nome];
    let fim: Desfecho;
    try {
      if (!carga) throw new Error("Esta versão do sistema não sabe continuar o comando. Atualize a página.");
      const continuacao = (await carga()).default;
      const r = await continuacao(chavesDaContinuacao, (texto) => {
        if (pedido.current === id) setAndamento(texto);
      });
      fim = { ...r, chave: chaveDoComando };
    } catch (erro) {
      fim = { ok: false, texto: mensagemDe(erro), chave: chaveDoComando };
    }
    if (pedido.current !== id) return;
    setAndamento("");
    setDesfecho(fim);
    setEnviando(false);
  }

  function fechar() {
    soltarAba();
    if (desfecho) aoConcluir(desfecho.chave);
    else if (entrega) aoConcluir(entrega.chave);
    else aoFechar();
  }

  function abrirPeloNome() {
    if (!entrega) return;
    if (window.open(entrega.rota, "_blank") === null) return;
    aoConcluir(entrega.chave);
  }

  // Abriu de novo: nada da vez anterior vale. Comando sem campos vai direto ao servidor.
  React.useEffect(() => {
    setErros({});
    setGeral("");
    setPergunta("");
    setEnviando(false);
    setEntrega(null);
    setAndamento("");
    setDesfecho(null);
    if (comando && !comando.campos?.length) void enviar({}, abaDoArquivo, false);
    return () => {
      pedido.current += 1;
      soltarAba();
    };
    // enviar muda a cada desenho; abaDoArquivo nasce no mesmo clique que abre o comando.
  }, [comando]);

  function submeter(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    const dados: Record<string, string | File> = {};
    for (const [nome, valor] of new FormData(evento.currentTarget)) {
      // O campo arquivo sem escolha vem como File vazio: não vai.
      if (typeof valor === "string") dados[nome] = valor;
      else if (valor.name !== "") dados[nome] = valor;
    }
    void enviar(dados, null, true);
  }

  return (
    <Janela
      aberta={comando !== null}
      titulo={comando?.rotulo ?? ""}
      aoFechar={fechar}
      rodape={
        <>
          <Cancelar rotulo={desfecho ? "Fechar" : "Cancelar"} disabled={andamento !== ""} />
          {entrega || desfecho ? null : pergunta ? (
            <Botao
              autoFocus
              variante="perigo"
              disabled={enviando}
              aria-busy={enviando || undefined}
              onClick={() => void enviar({ ...enviado.current, confirmado: "S" }, null, true)}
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
        {desfecho ? (
          <Aviso tom={desfecho.ok ? "info" : "erro"}>
            <span className="tw:whitespace-pre-line">{desfecho.texto}</span>
          </Aviso>
        ) : andamento ? (
          <p className="tw:text-muted" aria-live="polite">
            {andamento}
          </p>
        ) : entrega ? (
          <Aviso tom="info">
            <span className="tw:mb-2 tw:block">O navegador bloqueou a aba.</span>
            <Botao type="button" variante="primario" autoFocus onClick={abrirPeloNome}>
              {entrega.nome}
            </Botao>
          </Aviso>
        ) : (
          <>
            {geral && <Aviso tom="erro">{geral}</Aviso>}
            {pergunta ? (
              <Aviso tom="atencao">{pergunta}</Aviso>
            ) : (
              comando?.campos?.map((campo) => (
                <Campo key={campo.id} nome={campo.id} rotulo={campo.rotulo} erro={erros[campo.id]} descricao={dicaDoCampo(campo, chave !== "")}>
                  <ControleDoCampo
                    campo={campo}
                    fonte={fonte}
                    aoMudar={() => setErros(({ [campo.id]: _corrigido, ...outros }) => outros)}
                  />
                </Campo>
              ))
            )}
            {enviando && !comando?.campos?.length && !pergunta && <p className="tw:text-muted">Conferindo…</p>}
          </>
        )}
      </form>
    </Janela>
  );
}
