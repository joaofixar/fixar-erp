// A ficha da equipe de vendas na bancada (revisão de 16/12/2026): nome, situação e a grade de
// membros. Quem entra, sai ou troca de papel fica pendente até o Gravar, que manda a equipe
// inteira (comando gravarEquipe; o servidor confere responsável e vendedor numa equipe só).
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { ATALHOS } from "../../atalhos";
import { Aviso } from "../../componentes/Aviso";
import { Botao } from "../../componentes/Botao";
import { Campo, Entrada } from "../../componentes/Campo";
import { Carregando } from "../../componentes/Carregando";
import { Escolha } from "../../componentes/Escolha";
import { Grade, type ColunaDaGrade } from "../../componentes/Grade";
import { Janela, useJanelaNaAba } from "../../componentes/Janela";
import { Procura } from "../../componentes/Procura";
import { Vazio } from "../../componentes/Vazio";
import { GUARDADO, Inspetor, SecaoDoInspetor, mensagemDe } from "../../tela/contrato";
import { RegioesDoRegistro } from "../../tela/RegioesDoRegistro";
import type { PropsDaJanelaLivre } from "../registro";

const Membro = z.object({
  usuario: z.string(),
  nome: z.string(),
  login: z.string(),
  papel: z.string(),
  ativo: z.boolean(),
  clientes: z.number(),
  orcamentos: z.number(),
});
type Membro = z.infer<typeof Membro>;

export const Equipe = z.object({
  id: z.string(),
  nome: z.string(),
  ativo: z.boolean(),
  virada: z.boolean(),
  aviso: z.string(),
  membros: z.array(Membro),
  usuarios: z.array(z.object({ valor: z.string(), rotulo: z.string() })),
  secoes: z.array(SecaoDoInspetor),
  tabelas: Inspetor.shape.tabelas,
});

const RESPONSAVEL = "responsavel";
const VENDEDOR = "vendedor";

const COLUNAS: ColunaDaGrade[] = [
  { id: "papel", rotulo: "Papel", estreita: true, tons: { Responsável: "info", Vendedor: "neutro" } },
  { id: "nome", rotulo: "Usuário" },
  { id: "login", rotulo: "Login", estreita: true },
  { id: "clientes", rotulo: "Clientes", estreita: true, alinhar: "direita", apagarZero: true },
  { id: "orcamentos", rotulo: "Orç. no mês", estreita: true, alinhar: "direita", apagarZero: true },
  { id: "situacao", rotulo: "", estreita: true, tons: { nova: "atencao", alterado: "atencao", inativo: "perigo" } },
];

const SITUACOES = [
  { valor: "1", rotulo: "Ativa" },
  { valor: "0", rotulo: "Inativa" },
];

export default function JanelaDaEquipe({ fonte, chave, aoFechar }: PropsDaJanelaLivre) {
  const naAba = useJanelaNaAba();
  const guardado = useQueryClient();
  const consulta = useQuery({
    queryKey: [fonte.id, "equipe", chave],
    queryFn: () => {
      if (!fonte.consultar) throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar("equipe", { id: chave }, Equipe);
    },
  });
  const equipe = consulta.data;
  const [membros, setMembros] = React.useState<Membro[] | null>(null);
  const [nome, setNome] = React.useState<string | null>(null);
  const [ativo, setAtivo] = React.useState<boolean | null>(null);
  const [marcadas, setMarcadas] = React.useState<ReadonlySet<string>>(new Set());
  const [escolhido, setEscolhido] = React.useState("");
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [geral, setGeral] = React.useState("");
  const [versao, setVersao] = React.useState(0);

  const originais = React.useMemo(() => new Map((equipe?.membros ?? []).map((m) => [m.usuario, m.papel])), [equipe]);
  const atuais = membros ?? equipe?.membros ?? [];
  const nomeAtual = nome ?? equipe?.nome ?? "";
  const ativoAtual = ativo ?? equipe?.ativo ?? true;
  const membrosMudaram =
    membros !== null && (membros.length !== originais.size || membros.some((m) => originais.get(m.usuario) !== m.papel));
  const suja = membrosMudaram || (nome !== null && nome !== equipe?.nome) || (ativo !== null && ativo !== equipe?.ativo);

  function desfazer() {
    setMembros(null);
    setNome(null);
    setAtivo(null);
    setMarcadas(new Set());
    setErros({});
    setGeral("");
    setVersao((v) => v + 1);
  }

  function incluir(papel: string) {
    const usuario = equipe?.usuarios.find((u) => u.valor === escolhido);
    if (!usuario) return;
    const [nomeDele = "", login = ""] = usuario.rotulo.split(" · ");
    const sem = atuais.filter((m) => m.usuario !== usuario.valor);
    const antes = atuais.find((m) => m.usuario === usuario.valor);
    setMembros([...sem, antes ? { ...antes, papel } : { usuario: usuario.valor, nome: nomeDele, login, papel, ativo: true, clientes: 0, orcamentos: 0 }]);
    setEscolhido("");
    setVersao((v) => v + 1);
  }

  function trocarPapel(papel: string) {
    setMembros(atuais.map((m) => (marcadas.has(m.usuario) ? { ...m, papel } : m)));
  }

  function remover() {
    setMembros(atuais.filter((m) => !marcadas.has(m.usuario)));
    setMarcadas(new Set());
  }

  const gravar = useMutation({
    mutationFn: async () => {
      if (!fonte.comando) throw new Error("A tela não sabe gravar.");
      return fonte.comando("gravarEquipe", chave, {
        nome: nomeAtual,
        ativo: ativoAtual ? "1" : "0",
        membros: atuais.map((m) => m.usuario + ":" + m.papel).join(","),
      });
    },
    onSuccess: async (resultado) => {
      if (!resultado.ok) {
        setErros(resultado.erros ?? {});
        setGeral(resultado.geral ?? "");
        return;
      }
      void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
      if (!chave) {
        aoFechar();
        return;
      }
      await consulta.refetch();
      desfazer();
    },
    onError: (falha) => setGeral(mensagemDe(falha)),
  });

  const responsaveis = atuais.filter((m) => m.papel === RESPONSAVEL).length;
  const ordenados = [...atuais].sort((a, b) => (a.papel === b.papel ? a.nome.localeCompare(b.nome) : a.papel === RESPONSAVEL ? -1 : 1));
  const alterados = new Set(atuais.filter((m) => originais.get(m.usuario) !== m.papel).map((m) => m.usuario));
  const bloqueada = equipe ? !equipe.virada : true;

  const comandos = (
    <>
      <Botao
        variante="primario"
        icone="gravar"
        atalho={ATALHOS.gravar}
        disabled={!suja || gravar.isPending || bloqueada}
        motivo={bloqueada ? "Depois da virada do acesso." : !suja ? "Nada mudou." : undefined}
        onClick={() => gravar.mutate()}
      >
        Gravar
      </Botao>
      <Botao icone="desfazer" disabled={!suja} onClick={desfazer}>
        Desfazer
      </Botao>
      {suja ? <span className="tw:ms-auto tw:px-2 tw:text-atencao">● alterações não gravadas</span> : null}
    </>
  );

  const titulo = equipe ? (equipe.id ? equipe.id + " · " + (nomeAtual || equipe.nome) : "Equipe nova") : "Equipe de vendas";
  return (
    <Janela aberta titulo={titulo} largura={900} alta suja={suja} aoFechar={aoFechar} comandos={comandos} rodape={comandos}>
      {consulta.isPending ? (
        <Carregando area />
      ) : consulta.isError ? (
        <Aviso tom="erro">{mensagemDe(consulta.error)}</Aviso>
      ) : equipe ? (
        <div key={versao} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-2">
          {geral ? <Aviso tom="erro">{geral}</Aviso> : null}
          {equipe.aviso ? <Aviso tom="atencao">{equipe.aviso}</Aviso> : null}
          <section aria-label="Equipe" className="tw:flex tw:items-center tw:gap-x-4">
            <Campo nome="nome" rotulo="Equipe" obrigatorio aoLado rotuloJunto erro={erros.nome} className="tw:w-96">
              <Entrada defaultValue={nomeAtual} maxLength={60} onValueChange={(v) => setNome(v)} />
            </Campo>
            <Campo nome="ativo" rotulo="Situação" aoLado rotuloJunto className="tw:w-56">
              <Escolha opcoes={SITUACOES} defaultValue={ativoAtual ? "1" : "0"} aoMudar={(v) => setAtivo(v === "1")} />
            </Campo>
          </section>
          <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:border tw:border-solid tw:border-line">
            <div className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-2 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-2 tw:py-1">
              <span className="tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
                {"Membros · " + responsaveis + (responsaveis === 1 ? " responsável · " : " responsáveis · ") + (atuais.length - responsaveis) + " vendedores"}
              </span>
              <div className="tw:ms-auto tw:w-64">
                <Procura opcoes={equipe.usuarios} placeholder="Procurar usuário…" aoMudar={(v) => setEscolhido(v)} />
              </div>
              <Botao variante="comando" icone="incluir" disabled={!escolhido} onClick={() => incluir(VENDEDOR)}>
                Vendedor
              </Botao>
              <Botao variante="comando" icone="incluir" disabled={!escolhido} onClick={() => incluir(RESPONSAVEL)}>
                Responsável
              </Botao>
            </div>
            {marcadas.size ? (
              <div className="tw:flex tw:shrink-0 tw:items-center tw:gap-1 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:bg-selecao tw:px-2 tw:py-1">
                <span className="tw:me-2">{marcadas.size + (marcadas.size === 1 ? " marcado" : " marcados")}</span>
                <Botao variante="comando" onClick={() => trocarPapel(RESPONSAVEL)}>
                  Tornar responsável
                </Botao>
                <Botao variante="comando" onClick={() => trocarPapel(VENDEDOR)}>
                  Tornar vendedor
                </Botao>
                <Botao variante="comando" icone="excluir" onClick={remover}>
                  Tirar da equipe
                </Botao>
              </div>
            ) : null}
            <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
              <Grade
                rotulo="Membros da equipe"
                colunas={COLUNAS}
                linhas={ordenados.map((m) => ({
                  chave: m.usuario,
                  celulas: [
                    m.papel === RESPONSAVEL ? "Responsável" : "Vendedor",
                    m.nome,
                    m.login,
                    String(m.clientes),
                    String(m.orcamentos),
                    !originais.has(m.usuario) ? "nova" : alterados.has(m.usuario) ? "alterado" : m.ativo ? "" : "inativo",
                  ],
                }))}
                total={ordenados.length}
                destacadas={alterados}
                marcadas={marcadas}
                aoMarcar={(chaves, marcar) =>
                  setMarcadas((antes) => {
                    const proximo = new Set(antes);
                    for (const c of chaves) {
                      if (marcar) proximo.add(c);
                      else proximo.delete(c);
                    }
                    return proximo;
                  })
                }
                vazio={<Vazio titulo="Ninguém na equipe ainda." texto="Procure o usuário e inclua como responsável ou vendedor." />}
              />
            </div>
          </div>
          <p className="tw:m-0 tw:text-muted">
            O vendedor fica numa equipe só; o responsável pode estar em várias. O primeiro responsável vira o supervisor do vendedor nas telas antigas.
          </p>
          <RegioesDoRegistro
            hospede={naAba?.hospede}
            rotulo={equipe.id ? "Equipe · " + equipe.id : "Equipe nova"}
            titulo={nomeAtual || "Equipe nova"}
            secoes={equipe.secoes}
            tabelas={equipe.tabelas ?? []}
          />
        </div>
      ) : null}
    </Janela>
  );
}
