// A ficha: o registro inteiro numa aba do desktop, para o cadastro que não cabe numa janela.
// Em cima, uma faixa branca que não rola: quem é o registro, as ações à direita com a
// principal (Gravar) por último, e as seções em abas. Embaixo, sobre o fundo da área, um
// formulário só: cada assunto da seção é um cartão com os campos numa grade de 12 colunas, e
// tudo segue no mesmo envio. O conteúdo fica numa coluna centrada de largura máxima: em
// monitor largo o campo não estica até a borda.
//
// Quem diz o que está errado é o servidor, no campo: a seção com erro mostra quantos, a
// ficha vai para a primeira e o foco para o primeiro campo errado. O que foi digitado fica.
// Depois de gravar a ficha continua aberta, com o que o servidor guardou.
import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import { ATALHOS, LugarDosAtalhosProvider, useEscopoDaTela } from "../atalhos";
import { cx } from "../classes";
import { GrupoDeAbas, ListaDeAbas, PainelDeAba } from "../componentes/Abas";
import { Aviso } from "../componentes/Aviso";
import { Botao } from "../componentes/Botao";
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
  type Opcao,
  type Secao,
} from "./contrato";
import { ControleDoCampo, dicaDoCampo } from "./ControleDoCampo";
import type { Hospede } from "./hospede";
import { JanelaDoComando, reservarAbaDoComando } from "./JanelaDoComando";
import { ListaFilha } from "./ListaFilha";
import { SessaoTerminada } from "./http";

// As classes ficam escritas inteiras: o Tailwind só acha a classe que lê na fonte.
const LARGURAS: Record<number, string> = {
  1: "tw:col-span-1",
  2: "tw:col-span-2",
  3: "tw:col-span-3",
  4: "tw:col-span-4",
  5: "tw:col-span-5",
  6: "tw:col-span-6",
  7: "tw:col-span-7",
  8: "tw:col-span-8",
  9: "tw:col-span-9",
  10: "tw:col-span-10",
  11: "tw:col-span-11",
  12: "tw:col-span-12",
};

// A lupa entra: a chave mora num input oculto e o foco é o botão.
const EDITAVEL =
  "input:not([type='hidden']):not([readonly]):not([disabled]), textarea:not([readonly]), [data-slot='select-trigger']:not([data-readonly]), [data-fx-lupa]";

const SELO = "tw:shrink-0 tw:rounded-sm tw:bg-accent-soft tw:px-1.5 tw:text-cromado-rotulo tw:font-medium tw:text-accent";

// A coluna do conteúdo. O cabeçalho e o corpo usam a mesma, para começarem na mesma linha.
const COLUNA = "tw:mx-auto tw:w-full tw:max-w-ficha";
const CORPO = "tw:min-h-0 tw:flex-1 tw:overflow-auto tw:p-4";

// Um assunto da seção: um cartão com o nome dele e os campos na grade de 12 colunas.
function Grupo({ rotulo, children }: { rotulo: string; children: React.ReactNode }) {
  const id = React.useId();
  return (
    <div
      role="group"
      aria-labelledby={rotulo ? id : undefined}
      className="tw:rounded-lg tw:border tw:border-line tw:bg-paper tw:p-3 tw:shadow-campo"
    >
      {rotulo && (
        <h2 id={id} className="tw:mb-2 tw:font-semibold">
          {rotulo}
        </h2>
      )}
      <div className="tw:grid tw:grid-cols-12 tw:items-start tw:gap-x-3 tw:gap-y-2">{children}</div>
    </div>
  );
}

// Formulário sem seções: uma só, com os campos na ordem em que vieram.
function secoesDe(dados: Formulario): Secao[] {
  if (dados.secoes?.length) return dados.secoes;
  return [{ id: "campos", rotulo: "", grupos: [{ rotulo: "", campos: dados.campos.map((campo) => campo.id) }] }];
}

function hora(): string {
  return new Date().toLocaleTimeString("pt-BR", { hour: "2-digit", minute: "2-digit" });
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
      <div key={campo.id} data-fx-campo={campo.id} className={cx("tw:min-w-0", LARGURAS[campo.largura ?? 12])}>
        <Campo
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
      <div className={cx(COLUNA, "tw:flex tw:flex-col tw:gap-3")}>
        {daSecao.grupos.map((grupo, indice) => (
          <Grupo key={grupo.rotulo || indice} rotulo={grupo.rotulo}>
            {grupo.campos.map(desenhar)}
          </Grupo>
        ))}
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
  const formulario = React.useRef<HTMLFormElement>(null);
  const idDoFormulario = React.useId();
  const { lugar, aoFocar, aoDesfocar } = useEscopoDaTela(raiz);
  const guardado = useQueryClient();

  const [chave, setChave] = React.useState(chaveInicial);
  const [secao, setSecao] = React.useState("");
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [geral, setGeral] = React.useState("");
  const [situacao, setSituacao] = React.useState("");
  const [suja, setSuja] = React.useState(false);
  const [perguntando, setPerguntando] = React.useState(false);
  const [comandoAberto, setComandoAberto] = React.useState<Comando | null>(null);
  // Aba em branco do comando sem campos: nasce no clique, a janela aponta a rota ou a fecha.
  const [abaDoArquivo, setAbaDoArquivo] = React.useState<Window | null>(null);
  // O campo que recebe o foco quando a página se acertar: depois de ler, e depois de um erro.
  const focoPendente = React.useRef<string | null>(tomarFoco ? "" : null);
  const [focos, setFocos] = React.useState(0);

  const consulta = useQuery({
    queryKey: GUARDADO.formulario(fonte, chave),
    queryFn: () => fonte.formulario(chave),
    // A ficha só lê de novo quando grava ou troca de registro: nada some debaixo de quem edita.
    staleTime: Infinity,
    gcTime: 0,
    placeholderData: keepPreviousData,
  });
  const gravacao = useMutation({ mutationFn: (envio: FormData) => fonte.gravar(chave, envio) });
  const dados = consulta.data;
  // Enquanto o registro novo não chega a ficha mostra o anterior, sem refazer os campos.
  const ultimaLeitura = React.useRef(0);
  if (!consulta.isPlaceholderData) ultimaLeitura.current = consulta.dataUpdatedAt;
  const lidoEm = ultimaLeitura.current;
  const secoes = React.useMemo(() => (dados ? secoesDe(dados) : []), [dados]);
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
  const titulo = dados?.cabecalho?.titulo ?? "";

  // A aba da ficha acompanha o registro: ganha o nome dele depois de incluir, e o nome novo
  // depois de alterar.
  const chaveLida = dados?.chave ?? "";
  React.useEffect(() => {
    if (chaveLida && titulo) hospede?.identificar(chaveLida, titulo);
  }, [hospede, chaveLida, titulo]);

  React.useEffect(() => {
    const pendente = focoPendente.current;
    if (pendente === null || !formulario.current) return;
    focoPendente.current = null;
    const campo = pendente ? formulario.current.querySelector("[data-fx-campo='" + CSS.escape(pendente) + "']") : null;
    (campo ?? formulario.current).querySelector<HTMLElement>(EDITAVEL)?.focus();
  }, [lidoEm, focos]);

  React.useEffect(
    () =>
      hospede?.aoPedirFechamento(() => {
        if (!suja) return false;
        setPerguntando(true);
        return true;
      }),
    [hospede, suja],
  );

  // A filha gravou e o pai mudou (atualizarPai): a ficha lê de novo. Com alteração pendente
  // não lê, para não perder o digitado; a próxima gravação do pai lê.
  const aoMudarPai = React.useRef(() => {});
  aoMudarPai.current = () => {
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
    if (!suja) void consulta.refetch();
  };

  // Quem hospeda sabe se há o que perder aqui, sem precisar perguntar.
  React.useEffect(() => hospede?.marcarAlterada(suja), [hospede, suja]);

  function campoComFoco(): string {
    const comFoco = document.activeElement;
    return (comFoco instanceof Element && comFoco.closest("[data-fx-campo]")?.getAttribute("data-fx-campo")) || "";
  }

  async function gravar(evento: React.FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    if (!dados || gravacao.isPending) return;
    const comFoco = campoComFoco();
    setGeral("");
    setSituacao("");
    let resultado;
    try {
      resultado = await gravacao.mutateAsync(new FormData(evento.currentTarget));
    } catch (erro) {
      setGeral(mensagemDe(erro));
      return;
    }
    if (!resultado.ok) {
      const doCampo = resultado.erros ?? {};
      const ordem = secoes.flatMap((daSecao) => daSecao.grupos.flatMap((grupo) => grupo.campos.map((id) => ({ id, secao: daSecao.id }))));
      // Erro de um campo que a ficha não mostra não pode sumir: vai com o aviso geral.
      const semLugar = Object.keys(doCampo).filter(
        (id) => !formulario.current?.querySelector("[data-fx-campo='" + CSS.escape(id) + "']"),
      );
      setErros(doCampo);
      setGeral([resultado.geral, ...semLugar.map((id) => doCampo[id])].filter(Boolean).join(" "));
      const primeiro = ordem.find(({ id }) => id in doCampo && !semLugar.includes(id));
      if (primeiro) {
        setSecao(primeiro.secao);
        focoPendente.current = primeiro.id;
        setFocos((quantos) => quantos + 1);
      }
      return;
    }
    setErros({});
    setSuja(false);
    setPerguntando(false);
    setSituacao("Gravado às " + hora());
    // O foco volta para o campo em que estava. Se estava no botão, fica nele.
    focoPendente.current = comFoco || null;
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
    if (resultado.chave !== chave) setChave(resultado.chave);
    else void consulta.refetch();
  }

  function mudou(id: string) {
    setSuja(true);
    setSituacao("");
    // Quem mexe no campo já está corrigindo: o erro do servidor sai dele.
    setErros((atuais) => {
      if (!(id in atuais)) return atuais;
      const { [id]: _corrigido, ...outros } = atuais;
      return outros;
    });
  }

  // O registro que já existia ganhou o papel desta tela: a ficha passa a ser a dele.
  function trocarDeRegistro(outra: string) {
    setErros({});
    setGeral("");
    setSuja(false);
    setSituacao("");
    focoPendente.current = "";
    void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
    setChave(outra);
  }

  function pedirFechamento() {
    if (suja) setPerguntando(true);
    else hospede?.fechar();
  }

  function continuar() {
    setPerguntando(false);
    focoPendente.current = "";
    setFocos((quantos) => quantos + 1);
  }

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
          <p className="tw:text-muted">Carregando…</p>
        )}
      </div>
    );
  }

  const cabecalho = dados.cabecalho;
  const podeGravar = dados.gravar.permitido;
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
        className="tw:relative tw:h-full tw:min-h-0 tw:bg-canvas"
      >
        <GrupoDeAbas valor={secaoAberta} aoMudar={abrirAba} className="tw:flex tw:h-full tw:min-h-0 tw:flex-col">
          <header className={cx("tw:shrink-0 tw:border-b tw:border-line tw:bg-paper tw:px-4 tw:pt-3", !temAbas && "tw:pb-3")}>
            <div className={cx(COLUNA, "tw:flex tw:flex-wrap tw:items-start tw:gap-x-3 tw:gap-y-2")}>
              <div className="tw:min-w-0 tw:flex-1">
                {cabecalho && (
                  <>
                    <div className="tw:flex tw:items-center tw:gap-2">
                      <h1 className="tw:min-w-0 tw:truncate tw:text-ficha-titulo tw:font-semibold">{cabecalho.titulo}</h1>
                      {cabecalho.selos.map((selo) => (
                        <span key={selo} data-fx-selo="" className={SELO}>
                          {selo}
                        </span>
                      ))}
                    </div>
                    {cabecalho.resumo.length > 0 && (
                      <dl className="tw:flex tw:flex-wrap tw:gap-x-4 tw:text-muted">
                        {cabecalho.resumo.map((item) => (
                          <div key={item.rotulo} className="tw:flex tw:gap-1">
                            <dt>{item.rotulo}</dt>
                            <dd className="tw:font-medium tw:text-ink tw:tabular-nums">{item.valor}</dd>
                          </div>
                        ))}
                      </dl>
                    )}
                  </>
                )}
              </div>

              {perguntando ? (
                // As chaves separam os dois grupos: sem elas o React reaproveita o botão apertado.
                <div key="pergunta" role="alert" className="tw:flex tw:shrink-0 tw:items-center tw:gap-1.5">
                  <span className="tw:mr-0.5 tw:font-medium tw:text-atencao">Há alterações não gravadas.</span>
                  <Botao autoFocus onClick={continuar}>
                    Continuar editando
                  </Botao>
                  <Botao variante="perigo" onClick={() => hospede?.fechar()}>
                    Descartar e fechar
                  </Botao>
                </div>
              ) : (
                // A ação principal fica na ponta: é onde o olho termina a linha do registro.
                <div key="acoes" role="group" aria-label="Ações" className="tw:flex tw:shrink-0 tw:items-center tw:gap-1.5">
                  {situacao && (
                    <span role="status" className="tw:mr-1 tw:flex tw:items-center tw:gap-1 tw:text-success">
                      <Icone nome="sucesso" />
                      {situacao}
                    </span>
                  )}
                  {dados.comandos?.map((comando) => (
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
                  {hospede && <Botao onClick={pedirFechamento}>Fechar</Botao>}
                  <Botao
                    type="submit"
                    form={idDoFormulario}
                    variante="primario"
                    atalho={ATALHOS.gravar}
                    disabled={gravacao.isPending || !podeGravar}
                    motivo={podeGravar ? undefined : dados.gravar.motivo}
                    aria-busy={gravacao.isPending || undefined}
                  >
                    Gravar
                  </Botao>
                </div>
              )}
            </div>

            {temAbas && (
              <ListaDeAbas
                rotulo="Seções do cadastro"
                className={cx(COLUNA, "tw:mt-2")}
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
            <div className="tw:shrink-0 tw:px-4 tw:pt-3">
              <div className={COLUNA}>
                <Aviso tom="erro">{geral}</Aviso>
              </div>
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
            <PainelDeAba key={filha.id} id={"filha:" + filha.id} manterMontada className="tw:min-h-0 tw:flex-1 tw:p-4">
              <div className={cx(COLUNA, "tw:h-full tw:overflow-hidden tw:rounded-lg tw:border tw:border-line tw:bg-paper")}>
                {filha.habilitada && filhasAbertas.includes("filha:" + filha.id) && (
                  <ListaFilha key={filha.rota} fonte={fonte} filha={filha} aoMudarPai={aoMudarPai} />
                )}
              </div>
            </PainelDeAba>
          ))}
        </GrupoDeAbas>

        <JanelaDoComando
          fonte={fonte}
          chave={dados.chave}
          abaDoArquivo={abaDoArquivo}
          comando={comandoAberto}
          aoFechar={() => {
            setAbaDoArquivo(null);
            setComandoAberto(null);
          }}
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
