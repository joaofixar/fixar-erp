// A ficha: o registro inteiro numa aba do desktop, no desenho do modelo F (ADR 0057). Em cima, a
// barra de comandos (Gravar primeiro, os comandos do registro, Fechar na ponta) e a linha de quem
// é o registro, com as seções em abas à direita. Embaixo, um formulário só: cada assunto da seção
// é um bloco plano com o nome em maiúsculas e os campos com o rótulo ao lado, em duas colunas.
// O que só se lê do registro (as fotos, os quadros de estoque e custo, o histórico) vem do
// inspetor da tela (GET inspetor/{chave}/) e vai para as regiões da bancada: as seções e as
// fotos no inspetor à direita, as tabelas no painel de baixo. Sem bancada (o mostruário), o
// inspetor fica numa coluna à direita da própria ficha.
//
// Quem diz o que está errado é o servidor, no campo: a seção com erro mostra quantos, a
// ficha vai para a primeira e o foco para o primeiro campo errado. O que foi digitado fica.
// Depois de gravar a ficha continua aberta, com o que o servidor guardou.
import { useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import { createPortal } from "react-dom";
import { ATALHOS, LugarDosAtalhosProvider, useEscopoDaTela } from "../atalhos";
import { cx } from "../classes";
import { Abas, GrupoDeAbas, ListaDeAbas, PainelDeAba } from "../componentes/Abas";
import { Aviso } from "../componentes/Aviso";
import { EsqueletoDaFicha } from "../componentes/Esqueleto";
import { Botao, NaBarraDeComandos } from "../componentes/Botao";
import { Campo } from "../componentes/Campo";
import { Icone } from "../icones";
import {
  GUARDADO,
  mensagemDe,
  type CampoDoFormulario,
  type Comando,
  type Conferencia,
  type Fonte,
  type Formulario,
  type Gravacao,
  type Inspetor,
  type Opcao,
  type Secao,
} from "./contrato";
import { ControleDoCampo, dicaDoCampo } from "./ControleDoCampo";
import type { Hospede } from "./hospede";
import { JanelaDoComando, reservarAbaDoComando } from "./JanelaDoComando";
import { ListaFilha } from "./ListaFilha";
import { fotoEmWebp, FotosDoRegistro, SecaoDoInspetor, TabelaDoPainel, useRegiao, type EnvioDeFotos } from "./regiao";
import { SessaoTerminada } from "./http";
import { EDITAVEL, useEdicao } from "./useEdicao";

const SELO = "tw:shrink-0 tw:rounded-sm tw:bg-accent-soft tw:px-1.5 tw:text-cromado-rotulo tw:font-medium tw:text-accent";

const CORPO = "tw:min-h-0 tw:flex-1 tw:overflow-auto";

// Duas colunas de campos com o rótulo ao lado (modelo F). O campo largo (largura 7 ou mais, na
// grade de 12 que o servidor manda) ocupa a linha inteira; a ficha estreita fica numa coluna só.
function larguraDoCampo(largura: number | undefined): string {
  return (largura ?? 12) >= 7 ? "tw:@3xl:col-span-2" : "";
}

// Um assunto da seção: um bloco plano com o nome em maiúsculas e os campos em duas colunas.
function Grupo({ rotulo, children }: { rotulo: string; children: React.ReactNode }) {
  const id = React.useId();
  return (
    <section
      role="group"
      aria-labelledby={rotulo ? id : undefined}
      data-fx-bloco={rotulo}
      className="tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-3 tw:pt-2 tw:pb-2.5"
    >
      {rotulo && (
        <h2 id={id} className="tw:m-0 tw:mb-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
          {rotulo}
        </h2>
      )}
      <div className="tw:grid tw:max-w-ficha tw:grid-cols-1 tw:items-start tw:gap-x-4 tw:gap-y-1 tw:@3xl:grid-cols-2">{children}</div>
    </section>
  );
}

// Formulário sem seções: uma só, com os campos na ordem em que vieram.
function secoesDe(dados: Formulario): Secao[] {
  if (dados.secoes?.length) return dados.secoes;
  return [{ id: "campos", rotulo: "", grupos: [{ rotulo: "", campos: dados.campos.map((campo) => campo.id) }] }];
}

type CorpoProps = {
  fonte: Fonte;
  dados: Formulario;
  secoes: Secao[];
  // As seções vão em abas: há mais de uma, ou há listas filhas ao lado delas.
  emAbas: boolean;
  erros: Record<string, string>;
  aoMudar: (id: string) => void;
  aoAbrirOutro: (chave: string, titulo: string) => void;
  aoTrocarDeRegistro: (chave: string) => void;
};

// Os campos, e o que só existe enquanto a pessoa edita: o valor dos campos de que outros
// dependem, as opções pedidas de novo e o que o servidor disse de um valor conferido.
// Nasce de novo a cada leitura do servidor.
function Corpo({ fonte, dados, secoes, emAbas, erros, aoMudar, aoAbrirOutro, aoTrocarDeRegistro }: CorpoProps) {
  const porId = React.useMemo(() => new Map(dados.campos.map((campo) => [campo.id, campo])), [dados]);
  const [valores, setValores] = React.useState<Record<string, string>>(() =>
    Object.fromEntries(dados.campos.map((campo) => [campo.id, campo.valor])),
  );
  // Por campo que depende de outro: as opções em vigor e quantas vezes foram trocadas.
  const [dependentes, setDependentes] = React.useState<Record<string, { opcoes: Opcao[]; versao: number }>>({});
  const [conferencias, setConferencias] = React.useState<Record<string, Conferencia>>({});
  const [falhaDoComando, setFalhaDoComando] = React.useState<Record<string, string>>({});
  const [comandando, setComandando] = React.useState(false);
  // O último valor conferido de cada campo: sair do campo sem mudar não pergunta de novo.
  const conferido = React.useRef<Record<string, string>>({});
  // O que o servidor calculou: o controle nasce de novo com o valor (versão nova).
  const [calculados, setCalculados] = React.useState<Record<string, { valor: string; versao: number }>>({});
  const [avisos, setAvisos] = React.useState<Record<string, string>>({});
  // Quantas vezes a pessoa mexeu em cada campo: o cálculo não troca o que ela mexeu enquanto ele vinha.
  const mexidas = React.useRef<Record<string, number>>({});
  // O campo calculado que tinha o foco: o controle nasce de novo e o foco precisa voltar.
  const refocar = React.useRef<string | null>(null);
  React.useEffect(() => {
    const id = refocar.current;
    if (id === null) return;
    refocar.current = null;
    const controle = document.querySelector("[data-fx-campo='" + CSS.escape(id) + "']")?.querySelector<HTMLElement>(EDITAVEL);
    controle?.focus();
    // Como o Tab faz: o texto vem selecionado, e o que a pessoa digitar troca o calculado.
    if (controle instanceof HTMLInputElement) controle.select();
  }, [calculados]);

  function visivel(campo: CampoDoFormulario): boolean {
    return !campo.quando || campo.quando.valores.includes(valores[campo.quando.campo] ?? "");
  }

  async function mudou(campo: CampoDoFormulario, valor: string) {
    aoMudar(campo.id);
    mexidas.current[campo.id] = (mexidas.current[campo.id] ?? 0) + 1;
    setValores((atuais) => ({ ...atuais, [campo.id]: valor }));
    if (campo.confere) {
      delete conferido.current[campo.id];
      setConferencias(({ [campo.id]: _antiga, ...outras }) => outras);
      setFalhaDoComando(({ [campo.id]: _antiga, ...outras }) => outras);
    }
    // Quem depende deste campo perde o valor e ganha as opções do valor novo.
    for (const dependente of dados.campos) {
      if (dependente.dependeDe !== campo.id) continue;
      setCalculados(({ [dependente.id]: _antigo, ...outros }) => outros);
      const trocar = (opcoes: Opcao[]) =>
        setDependentes((atuais) => ({
          ...atuais,
          [dependente.id]: { opcoes, versao: (atuais[dependente.id]?.versao ?? 0) + 1 },
        }));
      trocar([]);
      if (valor === "" || !fonte.opcoes) continue;
      try {
        trocar(await fonte.opcoes(dependente.id, valor));
      } catch {
        // Sem as opções o campo fica vazio; gravar diz o que falta.
      }
    }
  }

  async function conferir(campo: CampoDoFormulario, valor: string) {
    const digitado = valor.trim();
    if (!campo.confere || !fonte.conferir || digitado === "" || conferido.current[campo.id] === digitado) return;
    conferido.current[campo.id] = digitado;
    try {
      const resposta = await fonte.conferir(campo.confere, { campo: campo.id, valor: digitado, chave: dados.chave });
      // A resposta de um valor que a pessoa já trocou não vale mais.
      if (conferido.current[campo.id] !== digitado) return;
      setConferencias((atuais) => ({ ...atuais, [campo.id]: resposta }));
    } catch {
      // Sem a conferência o campo segue; a gravação confere de novo.
      delete conferido.current[campo.id];
    }
  }

  async function calcular(campo: CampoDoFormulario, valor: string) {
    if (!campo.calcula || !fonte.calcular) return;
    const antes = { ...mexidas.current };
    try {
      const resposta = await fonte.calcular(campo.id, { ...valores, [campo.id]: valor }, dados.chave);
      setAvisos(({ [campo.id]: _antigo, ...outros }) => (resposta.aviso ? { ...outros, [campo.id]: resposta.aviso } : outros));
      const trocar = Object.entries(resposta.valores).filter(([id]) => porId.has(id) && mexidas.current[id] === antes[id]);
      if (trocar.length === 0) return;
      // O Tab costuma levar ao campo calculado: ele recebe o valor e o foco volta para ele.
      refocar.current = trocar.find(([id]) => document.activeElement?.closest("[data-fx-campo='" + CSS.escape(id) + "']"))?.[0] ?? null;
      setValores((atuais) => ({ ...atuais, ...Object.fromEntries(trocar) }));
      setCalculados((atuais) => {
        const novos = { ...atuais };
        for (const [id, valor] of trocar) novos[id] = { valor, versao: (atuais[id]?.versao ?? 0) + 1 };
        return novos;
      });
      for (const [id] of trocar) aoMudar(id);
    } catch {
      // Sem o cálculo o campo segue como está; a gravação calcula de novo.
    }
  }

  async function agir(campo: CampoDoFormulario, conferencia: Conferencia) {
    const registro = conferencia.registro;
    const comando = conferencia.acao?.comando;
    if (!registro) return;
    if (!comando) {
      aoAbrirOutro(registro.chave, registro.titulo);
      return;
    }
    if (!fonte.comando || comandando) return;
    setComandando(true);
    try {
      const resultado = await fonte.comando(comando, registro.chave);
      if (resultado.ok) {
        aoTrocarDeRegistro(resultado.chave);
        return;
      }
      setFalhaDoComando((atuais) => ({ ...atuais, [campo.id]: resultado.geral ?? "O servidor recusou o pedido." }));
    } catch (erro) {
      setFalhaDoComando((atuais) => ({ ...atuais, [campo.id]: mensagemDe(erro) }));
    }
    setComandando(false);
  }

  function complemento(campo: CampoDoFormulario): React.ReactNode {
    const conferencia = conferencias[campo.id];
    const aviso = avisos[campo.id];
    if (aviso && (!conferencia || conferencia.tom === "ok")) {
      return (
        <p role="status" className="tw:flex tw:gap-1 tw:text-cromado-rotulo tw:text-atencao">
          <Icone nome="atencao" className="tw:mt-[0.1em]" />
          {aviso}
        </p>
      );
    }
    if (!conferencia || conferencia.tom === "ok") return null;
    return (
      <div data-fx-conferencia={conferencia.tom} className="tw:flex tw:flex-col tw:items-start tw:gap-1">
        {conferencia.tom === "atencao" && (
          <p role="status" className="tw:flex tw:gap-1 tw:text-cromado-rotulo tw:text-atencao">
            <Icone nome="atencao" className="tw:mt-[0.1em]" />
            {conferencia.mensagem}
          </p>
        )}
        {conferencia.registro && conferencia.acao && (
          <Botao disabled={comandando} onClick={() => void agir(campo, conferencia)}>
            {conferencia.acao.rotulo}
          </Botao>
        )}
        {falhaDoComando[campo.id] && (
          <p role="alert" className="tw:text-cromado-rotulo tw:text-danger">
            {falhaDoComando[campo.id]}
          </p>
        )}
      </div>
    );
  }

  function desenhar(id: string): React.ReactNode {
    const campo = porId.get(id);
    if (!campo || campo.tipo === "oculto" || !visivel(campo)) return null;
    const dependente = dependentes[campo.id];
    const calculado = calculados[campo.id];
    const conferencia = conferencias[campo.id];
    const pai = campo.dependeDe ? porId.get(campo.dependeDe) : undefined;
    const semPai = !!pai && (valores[pai.id] ?? "") === "";
    return (
      <div key={campo.id} data-fx-campo={campo.id} className={cx("tw:min-w-0", larguraDoCampo(campo.largura))}>
        <Campo
          aoLado
          nome={campo.id}
          rotulo={campo.rotulo}
          obrigatorio={campo.obrigatorio}
          erro={erros[campo.id] ?? (conferencia?.tom === "erro" ? conferencia.mensagem : undefined)}
          descricao={dicaDoCampo(campo, dados.chave !== "")}
          complemento={complemento(campo)}
        >
          <ControleDoCampo
            // Opções novas, controle novo: o valor antigo não vale para elas.
            key={(dependente?.versao ?? 0) + "-" + (calculado?.versao ?? 0)}
            campo={calculado ? { ...campo, valor: calculado.valor } : dependente ? { ...campo, valor: "" } : campo}
            opcoes={dependente?.opcoes}
            exigir={false}
            placeholder={semPai && pai ? "Escolha " + pai.rotulo + " primeiro" : undefined}
            fonte={fonte}
            aoMudar={(valor) => void mudou(campo, valor)}
            aoSair={
              campo.confere || campo.calcula
                ? (valor) => {
                    void conferir(campo, valor);
                    void calcular(campo, valor);
                  }
                : undefined
            }
          />
        </Campo>
      </div>
    );
  }

  function desenharSecao(daSecao: Secao): React.ReactNode {
    return (
      <div className="tw:@container tw:flex tw:flex-col">
        {daSecao.grupos.map((grupo, indice) => {
          // O assunto em que todo campo depende de outro (Compras só para o comprador) some inteiro.
          const campos = grupo.campos.map((id) => porId.get(id));
          if (campos.length && campos.every((campo) => campo && !visivel(campo))) return null;
          return (
            <Grupo key={grupo.rotulo || indice} rotulo={grupo.rotulo}>
              {grupo.campos.map(desenhar)}
            </Grupo>
          );
        })}
      </div>
    );
  }

  const ocultos = dados.campos.filter((campo) => campo.tipo === "oculto");

  return (
    <>
      {ocultos.map((campo) => (
        <input key={campo.id} type="hidden" name={campo.id} defaultValue={campo.valor} />
      ))}
      {emAbas
        ? // As seções de trás ficam na página: os campos delas vão no mesmo envio.
          secoes.map((daSecao) => (
            <PainelDeAba key={daSecao.id} id={daSecao.id} manterMontada className={CORPO}>
              {desenharSecao(daSecao)}
            </PainelDeAba>
          ))
        : secoes[0] && <div className={CORPO}>{desenharSecao(secoes[0])}</div>}
    </>
  );
}

type Props = {
  fonte: Fonte;
  // Vazia na inclusão.
  chave: string;
  hospede?: Hospede;
  // A ficha aberta numa aba toma o foco. Dentro de outra página, não.
  tomarFoco?: boolean;
};

export function Ficha({ fonte, chave: chaveInicial, hospede, tomarFoco = true }: Props) {
  const raiz = React.useRef<HTMLDivElement>(null);
  const { lugar, aoFocar, aoDesfocar } = useEscopoDaTela(raiz);
  const guardado = useQueryClient();

  const [secao, setSecao] = React.useState("");
  const [comandoAberto, setComandoAberto] = React.useState<Comando | null>(null);
  // Aba em branco do comando sem campos: nasce no clique, a janela aponta a rota ou a fecha.
  const [abaDoArquivo, setAbaDoArquivo] = React.useState<Window | null>(null);

  // A seção de cada campo, na ordem da ficha: o primeiro erro abre a seção dele.
  const secaoDoCampo = React.useRef(new Map<string, string>());
  const edicao = useEdicao({
    fonte,
    chave: chaveInicial,
    hospede,
    tomarFoco,
    ordem: () => [...secaoDoCampo.current.keys()],
    aoPrimeiroErro: (id) => setSecao(secaoDoCampo.current.get(id) ?? ""),
  });
  const { formulario, idDoFormulario, consulta, dados, lidoEm, titulo, erros, geral, situacao, suja, perguntando } = edicao;
  const { gravar, mudou, trocarDeRegistro, pedirFechamento, continuar } = edicao;

  const secoes = React.useMemo(() => (dados ? secoesDe(dados) : []), [dados]);
  secaoDoCampo.current = new Map(secoes.flatMap((daSecao) => daSecao.grupos.flatMap((grupo) => grupo.campos.map((id) => [id, daSecao.id] as const))));
  const filhas = dados?.filhas ?? [];
  // As listas filhas vêm em abas depois das seções, fora do formulário: cada uma grava sozinha.
  const idsDasAbas = [...secoes.map((daSecao) => daSecao.id), ...filhas.map((filha) => "filha:" + filha.id)];
  const secaoAberta = idsDasAbas.includes(secao) ? secao : (idsDasAbas[0] ?? "");
  const filhaAberta = secaoAberta.startsWith("filha:");
  // A filha carrega quando é aberta pela primeira vez e fica montada depois.
  const [filhasAbertas, setFilhasAbertas] = React.useState<string[]>([]);
  function abrirAba(id: string) {
    setSecao(id);
    if (id.startsWith("filha:")) setFilhasAbertas((antes) => (antes.includes(id) ? antes : [...antes, id]));
  }

  // A filha gravou e o pai mudou (atualizarPai): a ficha lê de novo. Com alteração pendente
  // não lê, para não perder o digitado; a próxima gravação do pai lê.
  const aoMudarPai = React.useRef(() => {});
  aoMudarPai.current = () => {
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
    if (!suja) void consulta.refetch();
  };

  if (!dados) {
    const falha = consulta.error;
    return (
      <div data-fx-react="" aria-busy={consulta.isFetching} className="tw:flex tw:h-full tw:flex-col tw:gap-2 tw:bg-paper tw:p-3">
        {falha ? (
          <>
            <Aviso tom="erro">{mensagemDe(falha)}</Aviso>
            <div className="tw:flex tw:gap-1.5">
              {falha instanceof SessaoTerminada ? (
                <Botao variante="primario" onClick={() => window.location.assign("/login")}>
                  Entrar de novo
                </Botao>
              ) : (
                <Botao onClick={() => void consulta.refetch()}>
                  Tentar de novo
                </Botao>
              )}
              {hospede && (
                <Botao onClick={() => hospede.fechar()}>
                  Fechar
                </Botao>
              )}
            </div>
          </>
        ) : (
          <EsqueletoDaFicha />
        )}
      </div>
    );
  }

  const cabecalho = dados.cabecalho;
  const podeGravar = dados.gravar.permitido;
  // Os escondidos (as fotos) são chamados pelo inspetor, não pela barra.
  const comandosDaBarra = (dados.comandos ?? []).filter((comando) => !comando.escondido);
  const temAbas = idsDasAbas.length > 1;

  return (
    <LugarDosAtalhosProvider value={lugar}>
      <div
        ref={raiz}
        data-fx-react=""
        data-fx-ficha-aberta={dados.chave}
        aria-label={titulo || "Ficha"}
        role="region"
        onFocus={aoFocar}
        onBlur={aoDesfocar}
        className="tw:relative tw:flex tw:h-full tw:min-h-0 tw:bg-paper tw:text-ink"
      >
        <GrupoDeAbas valor={secaoAberta} aoMudar={abrirAba} className="tw:flex tw:min-h-0 tw:min-w-0 tw:flex-1 tw:flex-col">
          {perguntando ? (
            // As chaves separam os dois grupos: sem elas o React reaproveita o botão apertado.
            <div key="pergunta" role="alert" className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-1.5 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-header tw:px-2 tw:py-1">
              <span className="tw:mr-0.5 tw:font-medium tw:text-atencao">Há alterações não gravadas.</span>
              <Botao autoFocus onClick={continuar}>
                Continuar editando
              </Botao>
              <Botao variante="perigo" onClick={() => hospede?.fechar()}>
                Descartar e fechar
              </Botao>
            </div>
          ) : (
            // A barra de comandos do modelo F: Gravar primeiro, os comandos do registro, Fechar na ponta.
            <div
              key="acoes"
              role="toolbar"
              aria-label="Ações"
              className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-0.5 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-header tw:px-1.5 tw:py-1"
            >
              <NaBarraDeComandos value>
                <Botao
                  type="submit"
                  form={idDoFormulario}
                  variante="primario"
                  icone="gravar"
                  atalho={ATALHOS.gravar}
                  disabled={edicao.gravando || !podeGravar}
                  motivo={podeGravar ? undefined : dados.gravar.motivo}
                  aria-busy={edicao.gravando || undefined}
                >
                  {edicao.gravando ? "Gravando…" : "Gravar"}
                </Botao>
                {comandosDaBarra.length ? <span aria-hidden className="tw:mx-1 tw:h-4 tw:w-px tw:bg-line" /> : null}
                {comandosDaBarra.map((comando) => (
                  <Botao
                    key={comando.nome}
                    variante={comando.perigo ? "perigo" : "padrao"}
                    // Comando age sobre o registro gravado: com alteração pendente, a pessoa decide antes.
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
                <span className="tw:ml-auto" />
                {situacao && (
                  <span role="status" className="tw:mr-1 tw:flex tw:items-center tw:gap-1 tw:text-success">
                    <Icone nome="sucesso" />
                    {situacao}
                  </span>
                )}
                {dados.chave !== "" && (
                  <Botao icone="atualizar" disabled={suja || consulta.isFetching} motivo={suja ? "Grave ou descarte as alterações antes." : undefined} onClick={() => void consulta.refetch()}>
                    Atualizar
                  </Botao>
                )}
                {hospede && (
                  <Botao icone="fechar" onClick={pedirFechamento}>
                    Fechar
                  </Botao>
                )}
              </NaBarraDeComandos>
            </div>
          )}

          <header className="tw:flex tw:min-h-8 tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-x-3 tw:gap-y-1 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-3">
            {cabecalho ? (
              <>
                <h1 className="tw:m-0 tw:min-w-0 tw:truncate tw:py-1 tw:text-cromado-titulo tw:font-semibold">{cabecalho.titulo}</h1>
                {cabecalho.selos.map((selo) => (
                  <span key={selo} data-fx-selo="" className={SELO}>
                    {selo}
                  </span>
                ))}
                {cabecalho.resumo.length > 0 && (
                  <dl className="tw:m-0 tw:flex tw:flex-wrap tw:gap-x-3 tw:text-muted">
                    {cabecalho.resumo.map((item) => (
                      <div key={item.rotulo} className="tw:flex tw:gap-1">
                        <dt>{item.rotulo}</dt>
                        <dd className="tw:m-0 tw:font-medium tw:text-ink tw:tabular-nums">{item.valor}</dd>
                      </div>
                    ))}
                  </dl>
                )}
              </>
            ) : (
              <h1 className="tw:m-0 tw:py-1 tw:text-cromado-titulo tw:font-semibold">{titulo || (dados.chave === "" ? "Inclusão" : "Ficha")}</h1>
            )}
            {temAbas && (
              <ListaDeAbas
                rotulo="Seções do cadastro"
                className="tw:ml-auto tw:self-end"
                abas={[
                  ...secoes.map((daSecao) => ({
                    id: daSecao.id,
                    rotulo: daSecao.rotulo,
                    erros: daSecao.grupos.flatMap((grupo) => grupo.campos).filter((id) => id in erros).length,
                  })),
                  // Na inclusão a filha aparece, desabilitada: só existe depois de gravar.
                  ...filhas.map((filha) => ({ id: "filha:" + filha.id, rotulo: filha.rotulo, desabilitada: !filha.habilitada })),
                ]}
              />
            )}
          </header>

          {geral && (
            <div className="tw:shrink-0 tw:px-3 tw:pt-2">
              <Aviso tom="erro">{geral}</Aviso>
            </div>
          )}

          <form
            ref={formulario}
            id={idDoFormulario}
            onSubmit={gravar}
            noValidate
            aria-busy={consulta.isFetching || undefined}
            className={cx("tw:flex tw:min-h-0 tw:flex-1 tw:flex-col", filhaAberta && "tw:hidden")}
          >
            <Corpo
              // O que o servidor leu de novo é a verdade: os campos nascem com ela.
              key={lidoEm}
              fonte={fonte}
              dados={dados}
              secoes={secoes}
              emAbas={temAbas}
              erros={erros}
              aoMudar={mudou}
              aoAbrirOutro={(outra, nome) => hospede?.abrirFicha(outra, nome)}
              aoTrocarDeRegistro={trocarDeRegistro}
            />
          </form>

          {filhas.map((filha) => (
            <PainelDeAba key={filha.id} id={"filha:" + filha.id} manterMontada className="tw:min-h-0 tw:flex-1 tw:overflow-hidden">
              {filha.habilitada && filhasAbertas.includes("filha:" + filha.id) && (
                <ListaFilha key={filha.rota} fonte={fonte} filha={filha} aoMudarPai={aoMudarPai} />
              )}
            </PainelDeAba>
          ))}
        </GrupoDeAbas>

        <RegioesDaFicha fonte={fonte} hospede={hospede} chave={dados.chave} lidoEm={lidoEm} titulo={cabecalho?.titulo || titulo} />

        <JanelaDoComando
          fonte={fonte}
          chave={dados.chave}
          abaDoArquivo={abaDoArquivo}
          comando={comandoAberto}
          aoFechar={() => {
            setAbaDoArquivo(null);
            setComandoAberto(null);
          }}
          aoAbrir={(abrir) => hospede?.abrirFicha(abrir.chave, abrir.titulo, abrir.rota)}
          aoConcluir={(outra) => {
            setAbaDoArquivo(null);
            setComandoAberto(null);
            // Sem chave: o registro foi excluído; a lista se atualiza e a ficha fecha (sem aba,
            // vira inclusão).
            trocarDeRegistro(outra);
            if (outra === "") hospede?.fechar();
          }}
        />
      </div>
    </LugarDosAtalhosProvider>
  );
}

type PropsDasRegioes = {
  fonte: Fonte;
  hospede?: Hospede;
  // Vazia na inclusão: ainda não há o que mostrar.
  chave: string;
  // Muda a cada leitura da ficha (depois de gravar): o inspetor lê de novo junto.
  lidoEm: number;
  titulo: string;
};

/**
 * O inspetor e o painel da ficha (modelo F, ADR 0057): o que a tela diz do registro no
 * GET inspetor/{chave}/ (as fotos, as seções, as tabelas). Na bancada vão para as regiões dela;
 * sem bancada, o inspetor fica numa coluna à direita e o painel não aparece.
 */
/**
 * O envio de fotos do inspetor (ADR 0058): converte no navegador e chama os comandos escondidos
 * da tela (foto, semFoto). Depois de gravar, o inspetor lê de novo e a foto aparece.
 */
function useEnvioDeFotos(fonte: Fonte, chave: string, fotos: Inspetor["fotos"], releu: () => unknown): EnvioDeFotos | undefined {
  return React.useMemo(() => {
    if (!fotos || !fonte.comando) return undefined;
    const comando = fonte.comando;
    const recusa = (resposta: Gravacao) =>
      resposta.ok ? undefined : resposta.geral || Object.values(resposta.erros ?? {})[0] || "A foto não foi gravada. Tente de novo.";
    return {
      permitido: fotos.permitido,
      motivo: fotos.motivo,
      async enviar(arquivo) {
        const resposta = await comando(fotos.enviar, chave, { imagem: await fotoEmWebp(arquivo) });
        await releu();
        return recusa(resposta);
      },
      async remover(id) {
        const resposta = await comando(fotos.remover, chave, { foto: id });
        await releu();
        return recusa(resposta);
      },
    };
  }, [fonte, chave, fotos, releu]);
}

function RegioesDaFicha({ fonte, hospede, chave, lidoEm, titulo }: PropsDasRegioes) {
  const pedir = chave !== "" && !!fonte.inspetor;
  const inspetor = useQuery({
    queryKey: [...GUARDADO.inspetor(fonte, "", chave), lidoEm],
    queryFn: () => fonte.inspetor!(chave, ""),
    enabled: pedir,
    staleTime: 30_000,
  });
  const dados: Inspetor | undefined = inspetor.data?.chave === chave ? inspetor.data : undefined;
  const envio = useEnvioDeFotos(fonte, chave, dados?.fotos, inspetor.refetch);
  const temInspetor = !!dados && (!!dados.secoes?.length || !!dados.imagens?.length || !!envio);
  const tabelas = dados?.tabelas ?? [];
  const noDoInspetor = useRegiao(hospede, "inspetor", temInspetor);
  const noDoPainel = useRegiao(hospede, "painel", tabelas.length > 0);
  const [abaDoPainel, setAbaDoPainel] = React.useState("");
  if (!pedir || !dados) return null;

  const corpoDoInspetor = temInspetor ? (
    <div data-fx-inspetor-da-ficha={chave} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-auto">
      {dados.imagens?.length || envio ? <FotosDoRegistro key={chave} imagens={dados.imagens ?? []} titulo={titulo} envio={envio} /> : null}
      {dados.secoes?.map((secao) => <SecaoDoInspetor key={secao.titulo} secao={secao} />)}
    </div>
  ) : null;

  const abas = tabelas.map((tabela) => ({
    id: tabela.id,
    rotulo: tabela.titulo + " (" + tabela.linhas.length + (tabela.linhas.length >= 100 ? "+" : "") + ")",
    conteudo: <TabelaDoPainel tabela={tabela} />,
  }));
  const abaVisivel = abas.some((aba) => aba.id === abaDoPainel) ? abaDoPainel : (abas[0]?.id ?? "");
  const corpoDoPainel = abas.length ? (
    <div data-fx-painel-da-ficha={chave} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
      <Abas plana maiusculas rotulo="Ligados ao registro" valor={abaVisivel} aoMudar={setAbaDoPainel} abas={abas} />
    </div>
  ) : null;

  // Na bancada, as regiões dela. Sem bancada (o mostruário), o inspetor numa coluna da ficha.
  if (!hospede?.regiao) {
    return corpoDoInspetor ? (
      <aside aria-label="Inspetor" className="tw:flex tw:w-80 tw:shrink-0 tw:flex-col tw:border-0 tw:border-l tw:border-solid tw:border-line tw:bg-header">
        {corpoDoInspetor}
      </aside>
    ) : null;
  }
  return (
    <>
      {noDoInspetor && corpoDoInspetor ? createPortal(corpoDoInspetor, noDoInspetor) : null}
      {noDoPainel && corpoDoPainel ? createPortal(corpoDoPainel, noDoPainel) : null}
    </>
  );
}
