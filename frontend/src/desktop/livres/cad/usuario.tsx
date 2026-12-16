// A janela do usuário (ADR 0033): o cadastro de quem está na sessão, na janela que o shell abre
// pelo flutuante. Desde a revisão de 16/12/2026 tem o desenho da bancada (modelo F), como a ficha
// do usuário em Configuração: barra de comandos no topo (Gravar primeiro), a linha de quem é, os
// assuntos em blocos planos com o rótulo ao lado e, à direita, Meu acesso como inspetor.
//
// Os dados são os do formulário da rota (backend/prog/cad/usuario): ler e gravar passam pelo
// Formulario e pelas Regras de lá, com a validação, a caixa da Hostinger e a auditoria. O ciclo
// de edição é o da Ficha (useEdicao); só o desenho é daqui. O avatar (ADR 0032) fica no
// cabeçalho, com Trocar e Remover, que gravam na hora (avatar.tsx).
import { useQuery } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { ATALHOS, LugarDosAtalhosProvider, useEscopoDaTela } from "../../atalhos";
import { cx } from "../../classes";
import { Aviso } from "../../componentes/Aviso";
import { EsqueletoDaFicha } from "../../componentes/Esqueleto";
import { Botao, NaBarraDeComandos } from "../../componentes/Botao";
import { Campo } from "../../componentes/Campo";
import { Icone } from "../../icones";
import { mensagemDe, SecaoDoInspetor as SecaoDoAcesso, type CampoDoFormulario, type Comando, type Fonte, type Formulario } from "../../tela/contrato";
import { ControleDoCampo, dicaDoCampo } from "../../tela/ControleDoCampo";
import { SessaoTerminada } from "../../tela/http";
import { JanelaDoComando, reservarAbaDoComando } from "../../tela/JanelaDoComando";
import { SecaoDoInspetor } from "../../tela/regiao";
import { useEdicao } from "../../tela/useEdicao";
import type { PropsDaTelaLivre } from "../registro";
import { AvatarDoUsuario } from "./avatar";

const LOGIN = "C007_Login";
const DDD = "C007_DDD_Telefone";
const TELEFONE = "C007_Telefone";

// Onde cada campo fica, nas duas colunas do bloco. O telefone é um campo só na tela, com o DDD
// e o número lado a lado. Campo que a rota passar a mandar e não esteja aqui vai para o fim
// do cadastro: nada some sem aviso.
const CADASTRO: { id: string; colunas: string }[] = [
  { id: "C007_Nome", colunas: "tw:@3xl:col-span-2" },
  { id: TELEFONE, colunas: "" },
];
const CAIXA: { id: string; colunas: string }[] = [
  { id: "C007_Email", colunas: "" },
  { id: "C007_Email_SMTP_Senha", colunas: "" },
  { id: "C007_Email_Assinatura", colunas: "tw:@3xl:col-span-2" },
];
// Os comandos do avatar ficam no cabeçalho, junto da imagem, e não no rodapé.
const DO_AVATAR = new Set(["avatar", "semAvatar"]);
const POSICIONADOS = new Set([LOGIN, DDD, ...CADASTRO.map((item) => item.id), ...CAIXA.map((item) => item.id)]);

// Um assunto: bloco plano com o nome em maiúsculas e os campos em duas colunas (o Grupo da Ficha).
function Secao({ titulo, children }: { titulo: string; children: React.ReactNode }) {
  const id = React.useId();
  return (
    <section aria-labelledby={id} className="tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-3 tw:pt-2 tw:pb-2.5">
      <h2 id={id} className="tw:m-0 tw:mb-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
        {titulo}
      </h2>
      <div className="tw:grid tw:max-w-ficha tw:grid-cols-1 tw:items-start tw:gap-x-4 tw:gap-y-1 tw:@3xl:grid-cols-2">{children}</div>
    </section>
  );
}

type CorpoProps = {
  dados: Formulario;
  erros: Record<string, string>;
  fonte: Fonte;
  aoMudar: (id: string) => void;
};

// Os campos. Nasce de novo a cada leitura do servidor, com o que ele guardou.
function Corpo({ dados, erros, fonte, aoMudar }: CorpoProps) {
  const porId = new Map(dados.campos.map((campo) => [campo.id, campo]));
  const alteracao = dados.chave !== "";

  function campo(id: string, colunas: string): React.ReactNode {
    const doCampo = porId.get(id);
    if (!doCampo || doCampo.tipo === "oculto") return null;
    return (
      <div key={id} data-fx-campo={id} className={cx("tw:min-w-0", colunas)}>
        <Campo
          aoLado
          nome={id}
          rotulo={doCampo.rotulo}
          obrigatorio={doCampo.obrigatorio}
          erro={erros[id]}
          descricao={dicaDoCampo(doCampo, alteracao)}
        >
          <ControleDoCampo campo={doCampo} exigir={false} fonte={fonte} aoMudar={() => aoMudar(id)} />
        </Campo>
      </div>
    );
  }

  // DDD e número num campo só: cada um continua com o próprio nome no envio e o próprio erro.
  function telefone(colunas: string): React.ReactNode {
    const ddd = porId.get(DDD);
    const numero = porId.get(TELEFONE);
    if (!numero) return null;
    const erro = [ddd && erros[DDD], erros[TELEFONE]].filter(Boolean).join(" ");
    return (
      <div key={TELEFONE} className={cx("tw:min-w-0", colunas)}>
        <Campo aoLado nome={TELEFONE} rotulo={ddd?.rotulo || numero.rotulo || "Telefone"} erro={erro || undefined}>
          <div className="tw:flex tw:gap-1.5">
            {ddd && (
              <div data-fx-campo={DDD} className="tw:w-14 tw:shrink-0">
                <ControleDoCampo campo={ddd} exigir={false} placeholder="DDD" aoMudar={() => aoMudar(DDD)} />
              </div>
            )}
            <div data-fx-campo={TELEFONE} className="tw:min-w-0 tw:flex-1">
              <ControleDoCampo campo={numero} exigir={false} aoMudar={() => aoMudar(TELEFONE)} />
            </div>
          </div>
        </Campo>
      </div>
    );
  }

  const outros = dados.campos.filter((doCampo) => !POSICIONADOS.has(doCampo.id) && doCampo.tipo !== "oculto");
  const ocultos = dados.campos.filter((doCampo) => doCampo.tipo === "oculto");

  return (
    <>
      {ocultos.map((doCampo) => (
        <input key={doCampo.id} type="hidden" name={doCampo.id} defaultValue={doCampo.valor} />
      ))}
      <Secao titulo="Identificação">
        {CADASTRO.map((item) => (item.id === TELEFONE ? telefone(item.colunas) : campo(item.id, item.colunas)))}
        {outros.map((doCampo) => campo(doCampo.id, ""))}
      </Secao>
      <Secao titulo="E-mail">{CAIXA.map((item) => campo(item.id, item.colunas))}</Secao>
    </>
  );
}

const Acesso = z.object({ secoes: z.array(SecaoDoAcesso) });

// Meu acesso (ADR 0061): o que a pessoa tem, só leitura, no inspetor à direita, como na bancada.
// Quem muda perfil, equipe ou administrador é Configuração > Usuários.
function MeuAcesso({ fonte }: { fonte: Fonte }) {
  const acesso = useQuery({
    queryKey: [fonte.id, "acesso"],
    queryFn: () => {
      if (!fonte.consultar) throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar("acesso", {}, Acesso);
    },
  });
  return (
    <aside
      aria-label="Meu acesso"
      data-fx-meu-acesso=""
      className="tw:flex tw:w-72 tw:shrink-0 tw:flex-col tw:overflow-auto tw:border-0 tw:border-l tw:border-solid tw:border-line tw:bg-header"
    >
      <h2 className="tw:m-0 tw:px-2.5 tw:pt-3 tw:pb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">Meu acesso</h2>
      {acesso.error ? (
        <div className="tw:p-2.5">
          <Aviso tom="erro">{mensagemDe(acesso.error)}</Aviso>
        </div>
      ) : (
        acesso.data?.secoes.map((secao) => <SecaoDoInspetor key={secao.titulo} secao={secao} />)
      )}
    </aside>
  );
}

/** A ordem em que o desenho mostra os campos: o foco vai para o primeiro com erro. */
function ordemDosCampos(dados: Formulario | undefined): string[] {
  if (!dados) return [];
  const fixos = CADASTRO.flatMap((item) => (item.id === TELEFONE ? [DDD, TELEFONE] : [item.id]));
  const outros = dados.campos.map((doCampo) => doCampo.id).filter((id) => !POSICIONADOS.has(id));
  return [...fixos, ...outros, ...CAIXA.map((item) => item.id)];
}

function valorDe(dados: Formulario, id: string): string {
  return dados.campos.find((doCampo: CampoDoFormulario) => doCampo.id === id)?.valor ?? "";
}

export default function JanelaDoUsuario({ fonte, hospede, chave = "", tomarFoco = true }: PropsDaTelaLivre) {
  const raiz = React.useRef<HTMLDivElement>(null);
  const { lugar, aoFocar, aoDesfocar } = useEscopoDaTela(raiz);
  const dadosAtuais = React.useRef<Formulario | undefined>(undefined);
  const edicao = useEdicao({ fonte, chave, hospede, tomarFoco, ordem: () => ordemDosCampos(dadosAtuais.current) });
  const { formulario, idDoFormulario, consulta, dados, lidoEm, erros, geral, situacao, suja, perguntando } = edicao;
  dadosAtuais.current = dados;
  const [comandoAberto, setComandoAberto] = React.useState<Comando | null>(null);
  const [abaDoArquivo, setAbaDoArquivo] = React.useState<Window | null>(null);


  if (!dados) {
    const falha = consulta.error;
    return (
      <div data-fx-react="" aria-busy={consulta.isFetching} className="tw:flex tw:flex-col tw:gap-2 tw:bg-paper tw:p-4">
        {falha ? (
          <>
            <Aviso tom="erro">{mensagemDe(falha)}</Aviso>
            <div className="tw:flex tw:gap-1.5">
              {falha instanceof SessaoTerminada ? (
                <Botao variante="primario" onClick={() => window.location.assign("/login")}>
                  Entrar de novo
                </Botao>
              ) : (
                <Botao onClick={() => void consulta.refetch()}>Tentar de novo</Botao>
              )}
              {hospede && <Botao onClick={() => hospede.fechar()}>Fechar</Botao>}
            </div>
          </>
        ) : (
          <EsqueletoDaFicha campos={6} />
        )}
      </div>
    );
  }

  const login = valorDe(dados, LOGIN);
  const podeGravar = dados.gravar.permitido;

  const comandosDaBarra = dados.comandos?.filter((comando) => !DO_AVATAR.has(comando.nome) && !comando.escondido) ?? [];

  return (
    <LugarDosAtalhosProvider value={lugar}>
      <div
        ref={raiz}
        data-fx-react=""
        data-fx-usuario-aberto={dados.chave}
        onFocus={aoFocar}
        onBlur={aoDesfocar}
        className="tw:relative tw:flex tw:max-h-full tw:min-h-0 tw:flex-col tw:bg-paper tw:text-ink"
      >
        {perguntando ? (
          // As chaves separam as duas barras: sem elas o React reaproveita o botão apertado.
          <div key="pergunta" role="alert" className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-1.5 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-header tw:px-2 tw:py-1">
            <span className="tw:mr-0.5 tw:font-medium tw:text-atencao">Há alterações não gravadas.</span>
            <Botao autoFocus onClick={edicao.continuar}>
              Continuar editando
            </Botao>
            <Botao variante="perigo" onClick={() => hospede?.fechar()}>
              Descartar e fechar
            </Botao>
          </div>
        ) : (
          // A barra de comandos da bancada: Gravar primeiro, os comandos, Fechar na ponta.
          <div key="acoes" role="toolbar" aria-label="Ações" className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-0.5 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-header tw:px-1.5 tw:py-1">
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
              {hospede && (
                <Botao icone="fechar" data-fx-janela-fechar="" onClick={edicao.pedirFechamento}>
                  Fechar
                </Botao>
              )}
            </NaBarraDeComandos>
          </div>
        )}

        <header className="tw:flex tw:shrink-0 tw:items-center tw:gap-3 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-3 tw:py-1.5">
          <AvatarDoUsuario fonte={fonte} chave={dados.chave} login={login} comandos={dados.comandos} hospede={hospede}>
            <h1 className="tw:m-0 tw:truncate tw:text-cromado-titulo tw:font-semibold">{edicao.titulo || login}</h1>
            {/* O login identifica a entrada no FX ERP: aparece aqui e não se troca por esta janela. */}
            <p className="tw:m-0 tw:truncate tw:text-muted">
              Login <span className="tw:font-medium tw:text-ink">{login}</span>
            </p>
          </AvatarDoUsuario>
        </header>

        {geral && (
          <div className="tw:shrink-0 tw:px-3 tw:pt-2">
            <Aviso tom="erro">{geral}</Aviso>
          </div>
        )}

        <div className="tw:flex tw:min-h-0 tw:flex-1">
          <form
            ref={formulario}
            id={idDoFormulario}
            onSubmit={edicao.gravar}
            noValidate
            aria-label="Cadastro do usuário"
            aria-busy={consulta.isFetching || undefined}
            className="tw:@container tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:overflow-auto"
          >
            <Corpo key={lidoEm} dados={dados} erros={erros} fonte={fonte} aoMudar={edicao.mudou} />
          </form>
          <MeuAcesso fonte={fonte} />
        </div>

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
            edicao.trocarDeRegistro(outra);
          }}
        />
      </div>
    </LugarDosAtalhosProvider>
  );
}
