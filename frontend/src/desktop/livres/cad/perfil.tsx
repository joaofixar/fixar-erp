// A ficha do perfil na bancada (revisão de 16/12/2026; backend/prog/cad/perfis/Ficha.php): nome,
// o que o perfil vê das vendas e as permissões por módulo. Marcar não grava: as mudanças ficam
// pendentes (marcadas na grade e listadas no inspetor) até o Gravar, que manda só a diferença.
// Copiar de outro perfil traz a marcação dele para a tela, também pendente.
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import * as React from "react";
import * as z from "zod/mini";
import { ATALHOS } from "../../atalhos";
import { cx } from "../../classes";
import { GrupoDeAbas, ListaDeAbas } from "../../componentes/Abas";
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

const Opcao = z.object({ valor: z.string(), rotulo: z.string() });
const Permissao = z.object({ id: z.string(), rotulo: z.string(), tipo: z.string(), liberada: z.boolean() });
export const Perfil = z.object({
  id: z.string(),
  nome: z.string(),
  virada: z.boolean(),
  aviso: z.string(),
  visibilidade: z.string(),
  semLimite: z.boolean(),
  opcoesDeVisibilidade: z.array(Opcao),
  modulos: z.array(z.object({ nome: z.string(), permissoes: z.array(Permissao) })),
  perfis: z.array(Opcao),
  secoes: z.array(SecaoDoInspetor),
  tabelas: Inspetor.shape.tabelas,
});
type Perfil = z.infer<typeof Perfil>;

type Filtro = "todas" | "liberadas" | "bloqueadas";
const FILTROS: { id: Filtro; rotulo: string }[] = [
  { id: "todas", rotulo: "Todas" },
  { id: "liberadas", rotulo: "Liberadas" },
  { id: "bloqueadas", rotulo: "Bloqueadas" },
];

const COLUNAS: ColunaDaGrade[] = [
  { id: "liberada", rotulo: "Liberada", estreita: true, alinhar: "centro" },
  { id: "rotulo", rotulo: "Permissão" },
  { id: "tipo", rotulo: "Tipo", estreita: true },
  { id: "codigo", rotulo: "Código", estreita: true, alinhar: "direita" },
  { id: "situacao", rotulo: "", estreita: true, tons: { alterada: "atencao" } },
];

const SEM_PENDENTES: ReadonlyMap<string, boolean> = new Map();

/** A caixa de três estados do módulo: todas, algumas ou nenhuma liberada. */
function CaixaDoModulo({ marcadas, total, rotulo, aoMudar }: { marcadas: number; total: number; rotulo: string; aoMudar: (marcar: boolean) => void }) {
  const caixa = React.useRef<HTMLInputElement>(null);
  const parcial = marcadas > 0 && marcadas < total;
  React.useEffect(() => {
    if (caixa.current) caixa.current.indeterminate = parcial;
  }, [parcial]);
  return (
    <input
      ref={caixa}
      type="checkbox"
      aria-label={"Liberar tudo de " + rotulo}
      checked={total > 0 && marcadas === total}
      onChange={() => aoMudar(marcadas < total)}
      onClick={(evento) => evento.stopPropagation()}
      className="tw:block tw:size-3.5 tw:shrink-0 tw:cursor-pointer tw:accent-accent"
    />
  );
}

export default function JanelaDoPerfil({ fonte, chave, aoFechar }: PropsDaJanelaLivre) {
  const naAba = useJanelaNaAba();
  const guardado = useQueryClient();
  const consulta = useQuery({
    queryKey: [fonte.id, "perfil", chave],
    queryFn: () => {
      if (!fonte.consultar) throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar("perfil", { id: chave }, Perfil);
    },
  });
  const perfil = consulta.data;
  // O que a pessoa mudou e ainda não gravou: C029 => liberada.
  const [mudancas, setMudancas] = React.useState<Map<string, boolean>>(new Map());
  const [nome, setNome] = React.useState<string | null>(null);
  const [visibilidade, setVisibilidade] = React.useState<string | null>(null);
  const [semLimite, setSemLimite] = React.useState<boolean | null>(null);
  const [modulo, setModulo] = React.useState("");
  const [filtro, setFiltro] = React.useState<Filtro>("todas");
  const [procura, setProcura] = React.useState("");
  const [erros, setErros] = React.useState<Record<string, string>>({});
  const [geral, setGeral] = React.useState("");
  const [versao, setVersao] = React.useState(0);

  const original = React.useMemo(() => {
    const mapa = new Map<string, { rotulo: string; liberada: boolean }>();
    for (const m of perfil?.modulos ?? []) for (const p of m.permissoes) mapa.set(p.id, { rotulo: p.rotulo, liberada: p.liberada });
    return mapa;
  }, [perfil]);
  const liberada = (id: string) => mudancas.get(id) ?? original.get(id)?.liberada ?? false;
  const nomeAtual = nome ?? perfil?.nome ?? "";
  const visibilidadeAtual = visibilidade ?? perfil?.visibilidade ?? "todos";
  const semLimiteAtual = semLimite ?? perfil?.semLimite ?? false;
  const alteracoes = [...mudancas].filter(([id, valor]) => original.get(id)?.liberada !== valor);
  const suja =
    alteracoes.length > 0 ||
    (nome !== null && nome !== perfil?.nome) ||
    (visibilidade !== null && visibilidade !== perfil?.visibilidade) ||
    (semLimite !== null && semLimite !== perfil?.semLimite);

  function desfazer() {
    setMudancas(new Map());
    setNome(null);
    setVisibilidade(null);
    setSemLimite(null);
    setErros({});
    setGeral("");
    setVersao((v) => v + 1);
  }

  function marcar(ids: string[], valor: boolean) {
    setMudancas((antes) => {
      const proximo = new Map(antes);
      for (const id of ids) {
        if (original.get(id)?.liberada === valor) proximo.delete(id);
        else proximo.set(id, valor);
      }
      return proximo;
    });
  }

  const copiar = useMutation({
    mutationFn: async (outro: string) => {
      if (!fonte.consultar) throw new Error("A tela não sabe consultar o servidor.");
      return fonte.consultar("perfil", { id: outro }, Perfil);
    },
    onSuccess: (outro) => {
      const novas = new Map<string, boolean>();
      for (const m of outro.modulos) for (const p of m.permissoes) if (original.get(p.id)?.liberada !== p.liberada) novas.set(p.id, p.liberada);
      setMudancas(novas);
      setGeral("");
    },
    onError: (falha) => setGeral(mensagemDe(falha)),
  });

  const gravar = useMutation({
    mutationFn: async () => {
      if (!fonte.comando) throw new Error("A tela não sabe gravar.");
      const liberar = alteracoes.filter(([, v]) => v).map(([id]) => id);
      const bloquear = alteracoes.filter(([, v]) => !v).map(([id]) => id);
      return fonte.comando("gravarPerfil", chave, {
        nome: nomeAtual,
        visibilidade: visibilidadeAtual,
        semLimite: semLimiteAtual ? "S" : "N",
        liberar: liberar.join(","),
        bloquear: bloquear.join(","),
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

  const modulos = perfil?.modulos ?? [];
  const moduloAtual = modulos.find((m) => m.nome === modulo) ?? modulos[0];
  const termo = procura.trim().toLowerCase();
  // Procurando, a busca vale em todos os módulos.
  const visiveis = (termo ? modulos.flatMap((m) => m.permissoes) : (moduloAtual?.permissoes ?? [])).filter((p) => {
    if (termo && !p.rotulo.toLowerCase().includes(termo) && p.id !== termo) return false;
    if (filtro === "liberadas") return liberada(p.id);
    if (filtro === "bloqueadas") return !liberada(p.id);
    return true;
  });
  const totalLiberadas = [...original.keys()].filter(liberada).length;
  const alteradas = new Set(alteracoes.map(([id]) => id));

  const comandos = (
    <>
      <Botao variante="primario" icone="gravar" atalho={ATALHOS.gravar} disabled={!suja || gravar.isPending} motivo={!suja ? "Nada mudou." : undefined} onClick={() => gravar.mutate()}>
        Gravar
      </Botao>
      <Botao icone="desfazer" disabled={!suja} onClick={desfazer}>
        Desfazer
      </Botao>
      {suja ? (
        <span className="tw:ms-auto tw:px-2 tw:text-atencao">● {alteracoes.length ? alteracoes.length + (alteracoes.length === 1 ? " permissão alterada" : " permissões alteradas") : "alterações"} não gravadas</span>
      ) : null}
    </>
  );

  const titulo = perfil ? (perfil.id ? perfil.id + " · " + (nomeAtual || perfil.nome) : "Perfil novo") : "Perfil";
  return (
    <Janela aberta titulo={titulo} largura={1100} alta suja={suja} aoFechar={aoFechar} comandos={comandos} rodape={comandos}>
      {consulta.isPending ? (
        <Carregando area />
      ) : consulta.isError ? (
        <Aviso tom="erro">{mensagemDe(consulta.error)}</Aviso>
      ) : perfil ? (
        <div key={versao} className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col tw:gap-2">
          {geral ? <Aviso tom="erro">{geral}</Aviso> : null}
          {perfil.aviso ? <Aviso tom="atencao">{perfil.aviso}</Aviso> : null}
          <section aria-label="Perfil" className="tw:flex tw:flex-wrap tw:items-center tw:gap-x-4 tw:gap-y-1">
            <Campo nome="nome" rotulo="Nome" obrigatorio aoLado rotuloJunto erro={erros.nome} className="tw:w-96">
              <Entrada defaultValue={nomeAtual} maxLength={50} className="tw:uppercase" onValueChange={(v) => setNome(v)} />
            </Campo>
            <Campo nome="visibilidade" rotulo="Clientes que vê" aoLado rotuloJunto className="tw:w-80" descricao={perfil.virada ? undefined : "Depois da virada."}>
              <Escolha opcoes={perfil.opcoesDeVisibilidade} defaultValue={visibilidadeAtual} disabled={!perfil.virada} aoMudar={(v) => setVisibilidade(v)} />
            </Campo>
            <label className={cx("tw:flex tw:items-center tw:gap-2 tw:whitespace-nowrap", !perfil.virada && "tw:text-muted")}>
              <input type="checkbox" checked={semLimiteAtual} disabled={!perfil.virada} onChange={(e) => setSemLimite(e.currentTarget.checked)} className="tw:size-3.5 tw:accent-accent" />
              Aprova qualquer alçada
            </label>
          </section>
          <div className="tw:flex tw:min-h-0 tw:flex-1 tw:border tw:border-solid tw:border-line">
            <nav aria-label="Módulos" className="tw:flex tw:w-56 tw:shrink-0 tw:flex-col tw:overflow-auto tw:border-0 tw:border-r tw:border-solid tw:border-line">
              <p className="tw:m-0 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-2.5 tw:py-1.5 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">
                {"Módulos · " + totalLiberadas + " de " + original.size}
              </p>
              {modulos.map((m) => {
                const marcadas = m.permissoes.filter((p) => liberada(p.id)).length;
                const ativo = !termo && m.nome === moduloAtual?.nome;
                return (
                  <div
                    key={m.nome}
                    role="button"
                    tabIndex={0}
                    aria-current={ativo || undefined}
                    data-fx-modulo={m.nome}
                    onClick={() => {
                      setModulo(m.nome);
                      setProcura("");
                    }}
                    onKeyDown={(e) => {
                      if (e.key === "Enter") setModulo(m.nome);
                    }}
                    className={cx(
                      "tw:flex tw:cursor-pointer tw:items-center tw:gap-2 tw:px-2.5 tw:py-1 tw:outline-none tw:hover:bg-hover tw:focus-visible:bg-hover",
                      ativo && "tw:bg-selecao tw:font-semibold",
                    )}
                  >
                    <CaixaDoModulo marcadas={marcadas} total={m.permissoes.length} rotulo={m.nome} aoMudar={(v) => marcar(m.permissoes.map((p) => p.id), v)} />
                    <span className="tw:flex-1 tw:truncate">{m.nome}</span>
                    <span className="tw:tabular-nums tw:text-muted">{marcadas + "/" + m.permissoes.length}</span>
                  </div>
                );
              })}
            </nav>
            <div className="tw:flex tw:min-w-0 tw:flex-1 tw:flex-col">
              <div className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-center tw:gap-2 tw:border-0 tw:border-b tw:border-solid tw:border-line tw:px-2 tw:py-1">
                <div className="tw:w-60">
                  <Entrada aria-label="Procurar permissão" placeholder="Procurar em todos os módulos…" defaultValue="" onValueChange={(v) => setProcura(v)} />
                </div>
                <GrupoDeAbas valor={filtro} aoMudar={(id) => setFiltro(id as Filtro)}>
                  <ListaDeAbas rotulo="Mostrar" abas={FILTROS} className="tw:gap-3" />
                </GrupoDeAbas>
                <span className="tw:ms-auto tw:flex tw:gap-0.5">
                  <Botao variante="comando" icone="confirmar" disabled={!visiveis.length} onClick={() => marcar(visiveis.map((p) => p.id), true)}>
                    Liberar as mostradas
                  </Botao>
                  <Botao variante="comando" icone="cancelar" disabled={!visiveis.length} onClick={() => marcar(visiveis.map((p) => p.id), false)}>
                    Bloquear as mostradas
                  </Botao>
                </span>
              </div>
              <div className="tw:flex tw:min-h-0 tw:flex-1 tw:flex-col">
                <Grade
                  rotulo={"Permissões de " + (termo ? "todos os módulos" : (moduloAtual?.nome ?? ""))}
                  colunas={COLUNAS.map((c) => (c.id === "liberada" ? { ...c, marcacao: { aoMarcar: (id: string, v: boolean) => marcar([id], v), pendentes: SEM_PENDENTES } } : c))}
                  linhas={visiveis.map((p) => ({ chave: p.id, celulas: [liberada(p.id) ? "S" : "N", p.rotulo, p.tipo, p.id, alteradas.has(p.id) ? "alterada" : ""] }))}
                  total={visiveis.length}
                  destacadas={alteradas}
                  vazio={<Vazio titulo={termo ? "Nenhuma permissão com esse texto." : "Nenhuma permissão aqui."} />}
                />
              </div>
            </div>
          </div>
          <div className="tw:flex tw:items-center tw:gap-2">
            <span className="tw:text-muted">Copiar as permissões de</span>
            <div className="tw:w-64">
              <Procura opcoes={perfil.perfis} placeholder="outro perfil…" aoMudar={(v) => v && copiar.mutate(v)} />
            </div>
            <span className="tw:text-muted">{copiar.isPending ? "Lendo…" : "Fica pendente até gravar."}</span>
          </div>
          <RegioesDoRegistro
            hospede={naAba?.hospede}
            rotulo={perfil.id ? "Perfil · " + perfil.id : "Perfil novo"}
            titulo={nomeAtual || "Perfil novo"}
            secoes={perfil.secoes}
            tabelas={perfil.tabelas ?? []}
            topo={
              alteracoes.length ? (
                <section className="tw:border-0 tw:border-b tw:border-solid tw:border-divisa tw:px-2.5 tw:py-2">
                  <h3 className="tw:m-0 tw:mb-1 tw:text-cromado-rotulo tw:font-semibold tw:uppercase tw:tracking-wide tw:text-muted">Alterações</h3>
                  <ul className="tw:m-0 tw:flex tw:list-none tw:flex-col tw:gap-0.5 tw:p-0">
                    {alteracoes.slice(0, 30).map(([id, v]) => (
                      <li key={id} className={v ? "tw:text-success" : "tw:text-danger"}>
                        {(v ? "+ " : "− ") + (original.get(id)?.rotulo ?? id)}
                      </li>
                    ))}
                    {alteracoes.length > 30 ? <li className="tw:text-muted">{"e mais " + (alteracoes.length - 30)}</li> : null}
                  </ul>
                  <p className="tw:m-0 tw:mt-1 tw:text-muted">Valem para quem usa o perfil ao gravar.</p>
                </section>
              ) : null
            }
          />
        </div>
      ) : null}
    </Janela>
  );
}
