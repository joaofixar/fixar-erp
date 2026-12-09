// O layout único das telas de lista: barra de ações, filtro, grade, rodapé com o total e as
// páginas, e a inclusão e edição. O que muda de uma tela para outra é só o que a Fonte
// entrega (contrato.ts). O registro abre numa janela sobre a lista ou, quando a lista pede
// ficha e a tela tem hóspede, numa aba própria.
//
// A lista fica guardada pela fonte (react-query): quando uma ficha grava, toda lista da
// mesma fonte lê de novo, na aba em que estiver.
//
// O percurso inteiro se faz pelo teclado: a tela abre com o foco no filtro, Enter filtra e
// leva o foco para a grade, as setas andam, Enter abre a linha, Ctrl+S grava e o foco
// volta para a célula. Com comando nas linhas marcadas, Espaço marca a linha; a marcação
// vale para a página à vista e some quando o filtro, a página ou a ordem das linhas mudam.
// O arranjo (ordem das linhas, ordem das colunas, colunas escondidas, largura e a coluna
// congelada) fica nesta grade enquanto ela está aberta: esconder, mostrar, mover, soltar,
// ajustar a largura e congelar desenham na hora e gravam sem outra consulta. Congelar não
// muda a ordem: a presa é desenhada na esquerda. Ordenar grava e pede a lista de novo, na página 1.
import { keepPreviousData, useQuery, useQueryClient } from "@tanstack/react-query";
import { getCoreRowModel, useReactTable, type ColumnDef, type ColumnSizingState, type VisibilityState } from "@tanstack/react-table";
import * as React from "react";
import { ATALHOS, LugarDosAtalhosProvider, useAtalho, useEscopoDaTela } from "../atalhos";
import { Abas } from "../componentes/Abas";
import { Aviso } from "../componentes/Aviso";
import { Barra } from "../componentes/Barra";
import { Botao } from "../componentes/Botao";
import { Campo, Entrada } from "../componentes/Campo";
import { Intervalo } from "../componentes/Data";
import { Escolha } from "../componentes/Escolha";
import { Grade, type AcoesDaColuna, type ColunaDaGrade, type ControleDaGrade } from "../componentes/Grade";
import { Paginacao } from "../componentes/Paginacao";
import { Tecla } from "../componentes/Tecla";
import { Vazio } from "../componentes/Vazio";
import { TELAS_LIVRES, type CargaDaJanelaLivre } from "../livres/registro";
import { alternarOrdem, arranjoInicial, congelarColuna, definirLargura, descongelarColuna, esconderColuna, larguraDaTela, mostrarColuna, moverColuna, soltarColuna, type ArranjoLocal } from "./arranjo";
import { GUARDADO, mensagemDe, type CampoDoFiltro, type Coluna, type Comando, type Fonte, type Linha, type Lista, type ValoresDoFiltro } from "./contrato";
import type { Hospede } from "./hospede";
import { fonteHttp, SessaoTerminada } from "./http";
import { Lupa } from "./Lupa";
import { TelaLivre } from "./TelaLivre";
import { JanelaDoComando } from "./JanelaDoComando";
import { JanelaDoFormulario } from "./JanelaDoFormulario";
import { JanelaLivre } from "./JanelaLivre";

type Janela = { chave: string; titulo: string };

function colunaDaGrade(coluna: Coluna): ColunaDaGrade {
  return {
    id: coluna.id,
    rotulo: coluna.rotulo,
    alinhar: coluna.tipo === "numero" ? "direita" : "esquerda",
    estreita: coluna.estreita,
  };
}

function contagem(total: number): string {
  return total === 1 ? "1 registro" : total.toLocaleString("pt-BR") + " registros";
}

// A lista só marca que pede filtro. O vazio é o mesmo em toda tela; a frase que uma tela
// mandava deixou de existir.
function vazioDaLista(pedeFiltro: boolean | undefined, filtrado: boolean, limpar: () => void) {
  if (pedeFiltro && !filtrado) {
    return (
      <Vazio titulo="Utilize o filtro" texto="Preencha um campo do filtro e clique em Filtrar para ver os registros." />
    );
  }
  if (filtrado) {
    return (
      <Vazio titulo="Nenhum registro com este filtro" texto="Mude o filtro ou limpe para ver todos.">
        <Botao onClick={limpar}>Limpar filtro</Botao>
      </Vazio>
    );
  }
  return <Vazio titulo="Nenhum registro" texto="O primeiro aparece aqui depois de incluído." />;
}

function ControleDoFiltro({ campo, valor, fontes }: { campo: CampoDoFiltro; valor: string; fontes?: Record<string, Fonte> }) {
  if (campo.tipo === "busca") {
    const rota = campo.busca?.rota ?? "";
    return <Lupa nome={campo.id} rotulo={campo.rotulo} valor={valor} texto="" rota={rota} fonte={fontes?.[rota]} />;
  }
  if (campo.tipo === "escolha") return <Escolha opcoes={campo.opcoes ?? []} defaultValue={valor} />;
  if (campo.tipo === "data") return <Intervalo nome={campo.id} />;
  return <Entrada defaultValue={valor} numero={campo.tipo === "numero"} />;
}

// O atalho do filtro leva o foco para o primeiro campo dele, de qualquer lugar da tela.
function AtalhoDoFiltro({ filtro }: { filtro: React.RefObject<HTMLElement | null> }) {
  useAtalho(
    ATALHOS.filtro,
    () => filtro.current?.querySelector<HTMLElement>("input, [data-slot='select-trigger']")?.focus(),
    "Ir para o filtro",
  );
  return <Tecla atalho={ATALHOS.filtro} />;
}

type Props = {
  fonte: Fonte;
  // A lista de uma aba ao lado da principal; vazia, a principal.
  aba?: string;
  // Aviso curto à direita da barra, como "Dados de exemplo".
  selo?: string;
  // A tela aberta numa aba toma o foco. Dentro de outra página, não.
  tomarFoco?: boolean;
  hospede?: Hospede;
  // O registro das janelas livres (edicao "livre"); o mostruário passa o dele.
  janelas?: Record<string, CargaDaJanelaLivre>;
  // Fontes já em memória, pelo id da rota. O mostruário usa no lugar do servidor.
  fontes?: Record<string, Fonte>;
  // A lupa: escolher a linha devolve o registro e não abre a edição. A faixa não entra.
  escolha?: (registro: { chave: string; titulo: string }) => void;
};

// A principal diz quais itens a faixa tem. Cada um carrega quando é aberto pela primeira vez e
// fica montado depois: o filtro e a página dele continuam lá na volta. O item com rota monta
// a outra tela neste painel; a aba do menu não muda.
export function TelaDeLista(props: Props) {
  if (props.escolha) return <ListaDaAba {...props} aba="" />;
  return <FaixaDaLista {...props} />;
}

function FaixaDaLista(props: Props) {
  const { fonte } = props;
  // A mesma consulta da primeira página da principal: a resposta vem do que já está guardado.
  const principal = useQuery({
    queryKey: [...GUARDADO.lista(fonte), "", {}, 1, "", 0],
    queryFn: () => fonte.lista({}, 1, ""),
  });
  const abas = principal.data?.abas ?? [];
  const [atual, setAtual] = React.useState("");
  const [abertas, setAbertas] = React.useState<string[]>([""]);
  function escolher(id: string) {
    setAtual(id);
    setAbertas((antes) => (antes.includes(id) ? antes : [...antes, id]));
  }
  if (abas.length < 2) return <ListaDaAba {...props} aba="" />;
  return (
    <div data-fx-react="" className="tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:bg-paper tw:px-2 tw:pt-2">
      <Abas
        rotulo="Listas da tela"
        // O componente de abas não aceita id vazio.
        valor={"aba:" + atual}
        manterMontadas
        aoMudar={(id) => escolher(id.slice(4))}
        abas={abas.map((aba) => ({
          id: "aba:" + aba.id,
          rotulo: aba.rotulo,
          conteudo: abertas.includes(aba.id) ? (
            aba.rota ? (
              <TelaMontada rota={aba.rota} fontes={props.fontes} hospede={props.hospede} janelas={props.janelas} tomarFoco={aba.id === atual} />
            ) : (
              <ListaDaAba {...props} aba={aba.id} naAba aoEscolherAba={escolher} tomarFoco={aba.id !== "" || props.tomarFoco} />
            )
          ) : null,
        }))}
      />
    </div>
  );
}

// A tela que o item da faixa aponta. A livre ocupa o painel sem faixa; a de lista traz a faixa dela.
function TelaMontada({ rota, fontes, hospede, janelas, tomarFoco }: { rota: string; fontes?: Record<string, Fonte>; hospede?: Hospede; janelas?: Record<string, CargaDaJanelaLivre>; tomarFoco?: boolean }) {
  const pelaRede = React.useMemo(() => fonteHttp(rota), [rota]);
  const fonte = fontes?.[rota] ?? pelaRede;
  if (TELAS_LIVRES[rota]) return <TelaLivre rota={rota} fonte={fonte} hospede={hospede} />;
  return <TelaDeLista fonte={fonte} fontes={fontes} hospede={hospede} janelas={janelas} tomarFoco={tomarFoco} />;
}

// A ordenação e o restaurar trocam as linhas. A próxima abertura usa outro número na chave
// da consulta, para não reaproveitar a página que foi pedida antes dessa gravação.
const versaoDaLista = new Map<string, number>();

function versaoAtual(fonte: Fonte, aba: string): number {
  return versaoDaLista.get(fonte.id + "\0" + aba) ?? 0;
}

function avancarVersao(fonte: Fonte, aba: string): void {
  versaoDaLista.set(fonte.id + "\0" + aba, versaoAtual(fonte, aba) + 1);
}

// A pré-leitura da principal usa "". A terceira ativação pede a ordem da tela e não
// reaproveita a página lida com a ordem gravada, então a chave dela é outra.
const CHAVE_DA_ORDEM_DA_TELA = "ordem-da-tela";

function chaveDaOrdem(ordem: string | undefined): string {
  if (ordem === undefined) return "";
  if (ordem === "") return CHAVE_DA_ORDEM_DA_TELA;
  return ordem;
}

function mesmasLarguras(um: Record<string, number>, outro: Record<string, number>): boolean {
  const chaves = Object.keys(um);
  return chaves.length === Object.keys(outro).length && chaves.every((chave) => um[chave] === outro[chave]);
}

function mesmoArranjo(um: ArranjoLocal | null, outro: ArranjoLocal): boolean {
  return (
    um !== null &&
    um.ordem === outro.ordem &&
    um.colunas.join("\0") === outro.colunas.join("\0") &&
    um.escondidas.join("\0") === outro.escondidas.join("\0") &&
    mesmasLarguras(um.larguras, outro.larguras) &&
    um.congelada === outro.congelada
  );
}

function enderecoDaExportacao(fonte: Fonte, aba: string, tipo: "csv" | "pdf", filtro: ValoresDoFiltro, ordem: string | undefined): string {
  const valores: Record<string, string> = { ...filtro };
  if (ordem !== undefined) valores.ordem = ordem;
  const consulta = new URLSearchParams(valores).toString();
  const caminho = fonte.id + (aba ? "lista/" + encodeURIComponent(aba) + "/" : "") + tipo + "/";
  return consulta ? caminho + "?" + consulta : caminho;
}

async function textoDaFalha(resposta: Response): Promise<string> {
  const tipo = resposta.headers.get("content-type") ?? "";
  if (tipo.includes("json")) {
    const dados: unknown = await resposta.json().catch(() => null);
    if (typeof dados === "object" && dados !== null && "erro" in dados && typeof dados.erro === "string") return dados.erro;
  }
  const texto = await resposta.text().catch(() => "");
  return texto.trim() || "O servidor respondeu " + resposta.status + ".";
}

function nomeDoArquivo(resposta: Response, reserva: string): string {
  const disposicao = resposta.headers.get("content-disposition") ?? "";
  const estrela = /filename\*=UTF-8''([^;]+)/i.exec(disposicao);
  if (estrela?.[1]) return decodeURIComponent(estrela[1]);
  const simples = /filename="([^"]+)"/.exec(disposicao);
  return simples?.[1] || reserva;
}

function baixar(blob: Blob, nome: string): void {
  const url = URL.createObjectURL(blob);
  const ancora = document.createElement("a");
  ancora.href = url;
  ancora.download = nome;
  ancora.click();
  URL.revokeObjectURL(url);
}

function ListaDaAba({ fonte, aba = "", naAba = false, selo, tomarFoco = true, hospede, janelas, fontes, escolha, aoEscolherAba }: Props & { naAba?: boolean; aoEscolherAba?: (id: string) => void }) {
  const raiz = React.useRef<HTMLDivElement>(null);
  const { lugar, aoFocar, aoDesfocar } = useEscopoDaTela(raiz);
  const formularioDoFiltro = React.useRef<HTMLDivElement>(null);
  const grade = React.useRef<ControleDaGrade>(null);
  // Para onde o foco vai quando a consulta em andamento chegar.
  const focoAoChegar = React.useRef<"filtro" | "grade" | null>(tomarFoco ? "filtro" : null);

  const [filtro, setFiltro] = React.useState<ValoresDoFiltro>({});
  const [pagina, setPagina] = React.useState(1);
  // undefined: o pedido não traz ordem, e vale a gravada ou a da tela. "" pede a ordem da
  // tela nesta leitura (a terceira ativação). Com coluna, o pedido usa essa.
  const [ordemPedida, setOrdemPedida] = React.useState<string | undefined>(undefined);
  const [versao, setVersao] = React.useState(() => versaoAtual(fonte, aba));
  const [arranjo, setArranjo] = React.useState<ArranjoLocal | null>(null);
  const [erroDoArranjo, setErroDoArranjo] = React.useState("");
  const filaDoArranjo = React.useRef(Promise.resolve());
  // Enquanto for falso, a resposta do servidor manda no arranjo. A primeira mudança da pessoa trava.
  const mexeu = React.useRef(false);
  // A gravação que a pessoa pediu por último. Uma anterior que termina depois não pede a lista de novo.
  const geracao = React.useRef(0);
  const [limpezas, setLimpezas] = React.useState(0);
  const [janela, setJanela] = React.useState<Janela | null>(null);
  const [aberta, setAberta] = React.useState(false);
  const [marcadas, setMarcadas] = React.useState<ReadonlySet<string>>(new Set());
  const [comandoAberto, setComandoAberto] = React.useState<Comando | null>(null);
  const [errosDaExportacao, setErrosDaExportacao] = React.useState<Partial<Record<"csv" | "pdf", string>>>({});
  const guardado = useQueryClient();

  // Outro filtro, outra página ou outra ordem das linhas: o que estava marcado não está mais à vista.
  React.useEffect(() => setMarcadas(new Set()), [filtro, pagina, ordemPedida, arranjo?.ordem]);

  function marcar(chaves: string[], marcar: boolean) {
    setMarcadas((antes) => {
      const depois = new Set(antes);
      for (const chave of chaves) {
        if (marcar) depois.add(chave);
        else depois.delete(chave);
      }
      return depois;
    });
  }

  const consulta = useQuery({
    queryKey: [...GUARDADO.lista(fonte), aba, filtro, pagina, chaveDaOrdem(ordemPedida), versao],
    queryFn: () => fonte.lista(filtro, pagina, aba, ordemPedida),
    // Enquanto a página nova não chega, a anterior continua na tela.
    placeholderData: keepPreviousData,
  });
  const lista = consulta.data ?? null;
  // Antes da pessoa mexer, a resposta manda: uma abertura reaproveita o que está guardado
  // e, se essa página estiver velha, a leitura nova corrige. Depois, a grade aberta manda.
  if (lista && !mexeu.current) {
    const proximo = arranjoInicial(lista);
    if (!mesmoArranjo(arranjo, proximo)) setArranjo(proximo);
  }
  const vigente = arranjo ?? (lista ? arranjoInicial(lista) : null);
  const ordemEmUso = mexeu.current ? (vigente?.ordem ?? "") : (ordemPedida ?? (vigente?.ordem || lista?.ordem || ""));
  const carregando = consulta.isFetching;
  const falha = consulta.error ? mensagemDe(consulta.error) : "";
  const atualizar = () => void consulta.refetch();

  // O foco anda depois que as linhas novas estão na página. Sem linha, vai para o filtro: a
  // tela continua em uso e os atalhos dela continuam valendo.
  const [retomadas, setRetomadas] = React.useState(0);
  React.useEffect(() => {
    if (carregando || !lista) return;
    const destino = focoAoChegar.current;
    focoAoChegar.current = null;
    if (destino === "grade" && lista.linhas.length > 0) grade.current?.focar();
    else if (destino) formularioDoFiltro.current?.querySelector<HTMLElement>("input, [data-slot='select-trigger']")?.focus();
  }, [carregando, lista, retomadas]);

  // Quem fechou a ficha volta para a linha em que estava.
  React.useEffect(
    () =>
      hospede?.aoRetomar(() => {
        focoAoChegar.current = "grade";
        setRetomadas((quantas) => quantas + 1);
      }),
    [hospede],
  );

  // Div, não form: a lupa abre esta lista dentro do formulário da ficha, e o navegador
  // descarta um form aninhado. O botão iria gravar a ficha em vez de filtrar.
  function aplicarFiltro(raiz: HTMLElement | null) {
    if (!raiz) return;
    const valores: ValoresDoFiltro = {};
    for (const campo of raiz.querySelectorAll("input, select, textarea")) {
      if (!(campo instanceof HTMLInputElement || campo instanceof HTMLSelectElement || campo instanceof HTMLTextAreaElement)) continue;
      if (!campo.name || campo.disabled) continue;
      if (campo instanceof HTMLInputElement && (!campo.checked && (campo.type === "checkbox" || campo.type === "radio"))) continue;
      if (campo instanceof HTMLInputElement && (campo.type === "submit" || campo.type === "button" || campo.type === "file")) continue;
      const valor = campo.value.trim();
      if (valor !== "") valores[campo.name] = valor;
    }
    focoAoChegar.current = "grade";
    // Filtrar de novo com o mesmo filtro também consulta: é o que a pessoa pediu.
    if (pagina === 1 && JSON.stringify(valores) === JSON.stringify(filtro)) atualizar();
    setFiltro(valores);
    setPagina(1);
  }

  function limpar() {
    focoAoChegar.current = "filtro";
    setFiltro({});
    setPagina(1);
    setLimpezas((quantas) => quantas + 1);
  }

  function abrir(chave: string) {
    if (!lista || escolha) return;
    const titulo = chave ? lista.janela.editar + " " + chave : lista.janela.incluir;
    if (lista.edicao === "ficha" && hospede) {
      const nome = lista.linhas.find((linha) => (linha.abre ?? linha.chave) === chave)?.titulo;
      hospede.abrirFicha(chave, nome || titulo, fonte.id);
      return;
    }
    setJanela({ chave, titulo });
    setAberta(true);
  }

  // A janela do PDF abre no clique, antes da espera: o navegador aceita porque a pessoa pediu.
  // A Promise volta ao botão: ele fica pendente e o resto da lista continua usável.
  function exportar(tipo: "csv" | "pdf"): Promise<void> | undefined {
    if (!lista) return;
    if (lista.pedeFiltro && Object.keys(filtro).length === 0) return;
    const janela = tipo === "pdf" ? window.open("", "_blank") : null;
    if (tipo === "pdf" && !janela) {
      setErrosDaExportacao((antes) => ({ ...antes, pdf: "O navegador bloqueou a abertura do PDF." }));
      return;
    }
    setErrosDaExportacao((antes) => ({ ...antes, [tipo]: undefined }));
    const ordem = ordemPedida !== undefined ? ordemPedida : ordemEmUso || undefined;
    return fetch(enderecoDaExportacao(fonte, aba, tipo, filtro, ordem), { credentials: "same-origin" })
      .then(async (resposta) => {
        if (!resposta.ok) throw new Error(await textoDaFalha(resposta));
        const blob = await resposta.blob();
        if (tipo === "pdf" && janela) {
          const url = URL.createObjectURL(blob);
          janela.location.href = url;
          window.setTimeout(() => URL.revokeObjectURL(url), 60_000);
          return;
        }
        baixar(blob, nomeDoArquivo(resposta, lista.titulo + "." + tipo));
      })
      .catch((erro: unknown) => {
        janela?.close();
        setErrosDaExportacao((antes) => ({ ...antes, [tipo]: mensagemDe(erro) }));
      });
  }

  function lembrar(corpo: ArranjoLocal | { restaurar: true }) {
    guardado.setQueriesData<Lista>({ queryKey: [...GUARDADO.lista(fonte), aba] }, (atual) => {
      if (!atual) return atual;
      if ("restaurar" in corpo) {
        const copia = { ...atual };
        delete copia.arranjo;
        delete copia.ordem;
        return copia;
      }
      return {
        ...atual,
        ordem: corpo.ordem || undefined,
        arranjo: {
          colunas: corpo.colunas,
          escondidas: corpo.escondidas,
          ...(corpo.ordem ? { ordem: corpo.ordem } : {}),
          ...(Object.keys(corpo.larguras).length > 0 ? { larguras: corpo.larguras } : {}),
          ...(corpo.congelada ? { congelada: corpo.congelada } : {}),
        },
      };
    });
  }

  // buscarDeNovo: ordenar e restaurar mudam as linhas. A próxima abertura não reusa a página anterior.
  function gravar(corpo: ArranjoLocal | { restaurar: true }, buscarDeNovo = false): Promise<boolean> {
    const pedido = fonte.gravarArranjo;
    const execucao = filaDoArranjo.current.then(async () => {
      if (!pedido) {
        if (buscarDeNovo) avancarVersao(fonte, aba);
        return true;
      }
      try {
        const resposta = await pedido(aba, corpo);
        if (!resposta.ok) {
          setErroDoArranjo(resposta.geral ?? "Não foi possível gravar o arranjo.");
          return false;
        }
        setErroDoArranjo("");
        lembrar(corpo);
        if (buscarDeNovo) avancarVersao(fonte, aba);
        return true;
      } catch (erro) {
        setErroDoArranjo(mensagemDe(erro));
        return false;
      }
    });
    filaDoArranjo.current = execucao.then(
      () => undefined,
      () => undefined,
    );
    return execucao;
  }

  function aplicar(proximo: ArranjoLocal | null) {
    if (!proximo) return;
    mexeu.current = true;
    geracao.current += 1;
    setArranjo(proximo);
    void gravar(proximo);
  }

  function ordenar(id: string) {
    if (!vigente || !lista?.colunas.some((coluna) => coluna.id === id && coluna.ordenavel)) return;
    const proximo = { ...vigente, ordem: alternarOrdem(ordemEmUso, id) };
    mexeu.current = true;
    geracao.current += 1;
    setArranjo(proximo);
    setOrdemPedida(proximo.ordem);
    setPagina(1);
    focoAoChegar.current = "grade";
    void gravar(proximo, true);
  }

  async function restaurar() {
    if (!lista) return;
    const esta = ++geracao.current;
    mexeu.current = true;
    setArranjo({ ordem: "", colunas: lista.colunas.map((coluna) => coluna.id), escondidas: [], larguras: {}, congelada: "" });
    focoAoChegar.current = "grade";
    const ok = await gravar({ restaurar: true }, true);
    if (!ok || geracao.current !== esta) return;
    setOrdemPedida(undefined);
    setPagina(1);
    setVersao(versaoAtual(fonte, aba));
  }

  const definicoes = React.useMemo<ColumnDef<Linha>[]>(
    () =>
      (lista?.colunas ?? []).map((coluna, indice) => ({
        id: coluna.id,
        accessorFn: (linha: Linha) => linha.celulas[indice] ?? "",
      })),
    [lista],
  );
  const visibilidade = React.useMemo<VisibilityState>(() => {
    const mapa: VisibilityState = {};
    for (const id of vigente?.colunas ?? []) mapa[id] = !vigente?.escondidas.includes(id);
    return mapa;
  }, [vigente]);
  const ordenacao = React.useMemo(
    () => (ordemEmUso ? [{ id: ordemEmUso.replace(/^-/, ""), desc: ordemEmUso.startsWith("-") }] : []),
    [ordemEmUso],
  );
  const dimensionamento = React.useMemo<ColumnSizingState>(() => vigente?.larguras ?? {}, [vigente]);
  const tabela = useReactTable({
    data: lista?.linhas ?? [],
    columns: definicoes,
    state: { columnOrder: vigente?.colunas ?? [], columnVisibility: visibilidade, sorting: ordenacao, columnSizing: dimensionamento },
    manualSorting: true,
    getCoreRowModel: getCoreRowModel(),
  });

  if (!lista || !vigente) {
    return (
      <div data-fx-react="" aria-busy={carregando} className="tw:flex tw:h-full tw:flex-col tw:gap-2 tw:bg-paper tw:p-3">
        {falha ? (
          <>
            <Aviso tom="erro">{falha}</Aviso>
            <div>
              {consulta.error instanceof SessaoTerminada ? (
                <Botao variante="primario" onClick={() => window.location.assign("/login")}>
                  Entrar de novo
                </Botao>
              ) : (
                <Botao onClick={atualizar}>
                  Tentar de novo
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

  const filtrado = Object.keys(filtro).length > 0;
  const folhas = tabela.getVisibleLeafColumns();
  const idsVisiveis = folhas.map((folha) => folha.id);
  // A presa sai da ordem só no desenho. As que rolam ficam na ordem gravada.
  const rolando = idsVisiveis.filter((id) => id !== vigente.congelada);
  const ordemVisual = idsVisiveis.includes(vigente.congelada) ? [vigente.congelada, ...rolando] : idsVisiveis;
  const porFolha = new Map(folhas.map((folha) => [folha.id, folha]));
  const folhasVisuais = ordemVisual.flatMap((id) => {
    const folha = porFolha.get(id);
    return folha ? [folha] : [];
  });
  const colunasDoPainel = vigente.colunas.flatMap((id) => {
    const coluna = lista.colunas.find((item) => item.id === id);
    return coluna ? [{ id, rotulo: coluna.rotulo, visivel: !vigente.escondidas.includes(id) }] : [];
  });
  const colunasDaGrade: ColunaDaGrade[] = folhasVisuais.flatMap((folha) => {
    const coluna = lista.colunas.find((item) => item.id === folha.id);
    if (!coluna) return [];
    const indice = rolando.indexOf(folha.id);
    const sentido = ordenacao.find((item) => item.id === folha.id);
    const acoes: AcoesDaColuna = {
      ordenavel: coluna.ordenavel === true,
      ordenada: sentido ? (sentido.desc ? "desc" : "asc") : undefined,
      aoOrdenar: () => ordenar(folha.id),
      podeEsconder: idsVisiveis.length > 1,
      aoEsconder: () => aplicar(esconderColuna(vigente, folha.id)),
      colunas: colunasDoPainel,
      aoAlternar: (id, visivel) => aplicar(visivel ? mostrarColuna(vigente, id) : esconderColuna(vigente, id)),
      podeMoverEsquerda: indice > 0,
      podeMoverDireita: indice >= 0 && indice < rolando.length - 1,
      aoMover: (direcao) => aplicar(moverColuna(vigente, folha.id, direcao)),
      aoCongelar: () => aplicar(congelarColuna(vigente, folha.id)),
      aoDescongelar: () => aplicar(descongelarColuna(vigente)),
      aoRestaurar: () => void restaurar(),
      aoAjustarLargura: (pixels) =>
        aplicar(pixels === null ? larguraDaTela(vigente, folha.id) : definirLargura(vigente, folha.id, pixels)),
    };
    return [{ ...colunaDaGrade(coluna), total: coluna.total, largura: vigente.larguras[folha.id], congelada: folha.id === vigente.congelada, acoes }];
  });
  const linhasDaGrade = tabela.getRowModel().rows.map((row) => ({
    chave: row.original.chave,
    celulas: folhasVisuais.map((folha) => String(row.getValue(folha.id) ?? "")),
  }));
  const comandos = lista.comandos ?? [];
  const marca = comandos.some((comando) => comando.onde === "selecao");
  // Só o que está na página que chegou: a linha que saiu numa atualização não vai junto.
  const marcadasAVista = lista.linhas.filter((linha) => marcadas.has(linha.chave)).map((linha) => linha.chave);

  return (
    <LugarDosAtalhosProvider value={lugar}>
      <div
        ref={raiz}
        data-fx-react=""
        data-fx-tela-de-lista=""
        aria-label={lista.titulo}
        role="region"
        onFocus={aoFocar}
        onBlur={aoDesfocar}
        className={"tw:relative tw:flex tw:h-full tw:min-h-0 tw:flex-col tw:gap-2 tw:bg-paper " + (naAba ? "tw:pb-1" : "tw:p-3")}
      >
        <Barra ladoDireito={selo && <span className="tw:rounded-sm tw:bg-accent-soft tw:px-1.5 tw:text-cromado-rotulo tw:text-accent">{selo}</span>}>
          {!escolha && (
            <Botao
              variante="primario"
              atalho={ATALHOS.incluir}
              disabled={!lista.incluir.permitido}
              motivo={lista.incluir.motivo}
              onClick={() => abrir("")}
            >
              Incluir
            </Botao>
          )}
          <Botao atalho={ATALHOS.atualizar} onClick={atualizar}>
            Atualizar
          </Botao>
          {!escolha && (
            <>
              <Botao
                atalho={ATALHOS.csv}
                pendingAnnouncement="Exportando"
                disabled={lista.pedeFiltro && !filtrado}
                motivo={lista.pedeFiltro && !filtrado ? "Preencha um campo do filtro e filtre para exportar." : undefined}
                onClick={() => exportar("csv")}
              >
                CSV
              </Botao>
              <Botao
                atalho={ATALHOS.pdf}
                pendingAnnouncement="Exportando"
                disabled={lista.pedeFiltro && !filtrado}
                motivo={lista.pedeFiltro && !filtrado ? "Preencha um campo do filtro e filtre para exportar." : undefined}
                onClick={() => exportar("pdf")}
              >
                PDF
              </Botao>
            </>
          )}
          {!escolha && comandos.map((comando) => {
            const naSelecao = comando.onde === "selecao";
            const semLinha = naSelecao && marcadasAVista.length === 0;
            return (
              <Botao
                key={comando.nome}
                variante={comando.perigo ? "perigo" : "padrao"}
                disabled={!comando.permitido.permitido || semLinha}
                motivo={!comando.permitido.permitido ? comando.permitido.motivo : "Marque as linhas na grade (Espaço)."}
                onClick={() => {
                  if (comando.aba !== undefined && aoEscolherAba) {
                    aoEscolherAba(comando.aba);
                    return;
                  }
                  setComandoAberto(comando);
                }}
              >
                {comando.rotulo + (naSelecao && marcadasAVista.length > 0 ? " (" + marcadasAVista.length + ")" : "")}
              </Botao>
            );
          })}
        </Barra>

        {lista.filtros.length > 0 && (
          <div
            key={limpezas}
            ref={formularioDoFiltro}
            role="form"
            aria-label="Filtro"
            onKeyDown={(evento) => {
              if (evento.key !== "Enter") return;
              evento.preventDefault();
              evento.stopPropagation();
              aplicarFiltro(formularioDoFiltro.current);
            }}
            className="tw:flex tw:shrink-0 tw:flex-wrap tw:items-end tw:gap-x-3 tw:gap-y-2 tw:rounded-lg tw:border tw:border-line tw:bg-header tw:px-2.5 tw:py-2"
          >
            {lista.filtros.map((campo) => (
              <Campo key={campo.id} nome={campo.id} rotulo={campo.rotulo} className={campo.tipo === "data" ? "tw:w-auto" : campo.tipo === "busca" ? "tw:w-80" : "tw:w-52"}>
                <ControleDoFiltro campo={campo} valor={filtro[campo.id] ?? ""} fontes={fontes} />
              </Campo>
            ))}
            <div className="tw:ml-auto tw:flex tw:items-center tw:gap-1.5">
              <AtalhoDoFiltro filtro={formularioDoFiltro} />
              <Botao type="button" onClick={() => aplicarFiltro(formularioDoFiltro.current)}>
                Filtrar
              </Botao>
              <Botao type="button" onClick={limpar} disabled={!filtrado} motivo="Nenhum filtro aplicado.">
                Limpar
              </Botao>
            </div>
          </div>
        )}

        {falha && <Aviso tom="erro">{falha}</Aviso>}
        {erroDoArranjo && <Aviso tom="erro">{erroDoArranjo}</Aviso>}
        {errosDaExportacao.csv && <Aviso tom="erro">{"CSV: " + errosDaExportacao.csv}</Aviso>}
        {errosDaExportacao.pdf && <Aviso tom="erro">{"PDF: " + errosDaExportacao.pdf}</Aviso>}

        <Grade
          controle={grade}
          rotulo={lista.titulo}
          colunas={colunasDaGrade}
          linhas={linhasDaGrade}
          total={lista.total}
          primeira={(lista.pagina - 1) * lista.porPagina}
          ocupada={carregando}
          aoAbrir={(linha) => {
            if (escolha) {
              const original = lista.linhas.find((lida) => lida.chave === linha.chave);
              escolha({ chave: linha.chave, titulo: original?.titulo || linha.chave });
              return;
            }
            abrir(lista.linhas.find((lida) => lida.chave === linha.chave)?.abre ?? linha.chave);
          }}
          marcadas={marca ? marcadas : undefined}
          aoMarcar={marca ? marcar : undefined}
          aoSoltar={(id, indice) => aplicar(soltarColuna(vigente, id, indice))}
          vazio={vazioDaLista(lista.pedeFiltro, filtrado, limpar)}
        />

        <div className="tw:flex tw:min-h-(--fx-campo) tw:shrink-0 tw:items-center tw:justify-between tw:gap-3">
          <span role="status" className="tw:tabular-nums tw:text-muted">
            {contagem(lista.total)}
          </span>
          {lista.total > lista.porPagina && (
            <Paginacao
              total={lista.total}
              porPagina={lista.porPagina}
              pagina={pagina}
              aoMudar={setPagina}
            />
          )}
        </div>

        {!escolha && (
          <>
            <JanelaDoComando
              fonte={fonte}
              chave=""
              chaves={comandoAberto?.onde === "selecao" ? marcadasAVista : undefined}
              aba={aba}
              comando={comandoAberto}
              aoFechar={() => setComandoAberto(null)}
              aoConcluir={() => {
                setComandoAberto(null);
                setMarcadas(new Set());
                focoAoChegar.current = "grade";
                // Todas as listas da tela: o que saiu desta aba pode entrar em outra.
                void guardado.invalidateQueries({ queryKey: GUARDADO.lista(fonte) });
              }}
            />

            {lista.edicao === "livre" ? (
              // A janela livre monta a própria Janela, então só entra na página enquanto está aberta.
              aberta &&
              janela && (
                <JanelaLivre
                  rota={fonte.id}
                  fonte={fonte}
                  chave={janela.chave}
                  aba={aba}
                  titulo={janela.titulo}
                  aoFechar={() => setAberta(false)}
                  janelas={janelas}
                />
              )
            ) : (
              <JanelaDoFormulario
                fonte={fonte}
                aberta={aberta}
                chave={janela?.chave ?? ""}
                titulo={janela?.titulo ?? ""}
                largura={lista.janela.largura}
                aoFechar={() => setAberta(false)}
                aoGravar={() => {
                  setAberta(false);
                  atualizar();
                }}
              />
            )}
          </>
        )}
      </div>
    </LugarDosAtalhosProvider>
  );
}
